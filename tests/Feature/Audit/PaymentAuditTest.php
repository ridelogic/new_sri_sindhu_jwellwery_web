<?php

namespace Tests\Feature\Audit;

use App\Models\PaymentGateway;
use App\Models\Scheme;
use App\Models\SchemePayment;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\UserWallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * AUDIT ONLY — Phase 4 (Payment Testing) of the full admin-panel QA audit.
 * Isolated in-memory sqlite DB only. No fixes applied here, findings only.
 */
class PaymentAuditTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();

        // payment_gateways has no migration in this project either (same
        // legacy-table situation as admins/schemes); create it locally here
        // rather than touching the shared CreatesLegacyTables trait, since
        // other audit forks may be using it concurrently.
        if (!\Illuminate\Support\Facades\Schema::hasTable('payment_gateways')) {
            \Illuminate\Support\Facades\Schema::create('payment_gateways', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('gateway_name')->nullable();
                $table->string('payment_method', 5)->nullable();
                $table->string('test_key')->nullable();
                $table->string('test_secret')->nullable();
                $table->string('live_key')->nullable();
                $table->string('live_secret')->nullable();
                $table->boolean('is_default')->default(0);
                $table->boolean('status')->default(1);
                $table->timestamps();
            });
        }
    }

    protected function adminSession(string $role = 'admin'): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Test Admin', 'email' => 'admin@test.local', 'role' => $role],
        ];
    }

    protected function makeUserSchemeWithUser(array $schemeOverrides = [], array $userSchemeOverrides = []): UserScheme
    {
        $user = User::create(['first_name' => 'Cust', 'mobile_no' => '9000000001']);
        $scheme = Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'Audit Plan',
            'scheme_type' => 'Saving',
            'saving_frequency' => 'Daily',
            'min_amount' => 100,
            'max_amount' => 100000,
            'plan_tenure' => 100,
            'plan_tenure_unit' => 'Days',
            'max_tenure' => 100,
            'output_type' => 'Gold',
            'plan_status' => 'Active',
        ], $schemeOverrides)));

        $userScheme = UserScheme::create(array_merge([
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'join_amount' => 500,
            'saving_frequency' => 'Daily',
            'plan_tenure' => 100,
            'plan_tenure_unit' => 'Days',
            'total_paid' => 0,
            'installments_paid' => 0,
            'status' => 0,
        ], $userSchemeOverrides));

        return $userScheme;
    }

    // --- 1. Amount validation ---
    public function test_pay_by_shop_rejects_zero_and_negative_amount(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);
        $userScheme = $this->makeUserSchemeWithUser();

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 0,
        ]);
        $response->assertSessionHasErrors('amount');

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => -500,
        ]);
        $response->assertSessionHasErrors('amount');
    }

    // --- 2. Gold calculation precision ---
    public function test_pay_by_shop_calculates_credited_grams_rounded_to_six_decimals(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500.1234]);
        $userScheme = $this->makeUserSchemeWithUser();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'audit-grams-precision',
        ]);

        $payment = SchemePayment::first();
        $expected = round(1000 / 6500.1234, 6);
        $this->assertEquals($expected, (float) $payment->credited_grams);
    }

    // --- 3 & 4. Wallet + WalletTransaction created on cash payment ---
    public function test_pay_by_shop_credits_wallet_and_creates_transaction_immediately(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);
        $userScheme = $this->makeUserSchemeWithUser();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 650,
            'idempotency_key' => 'audit-wallet-credit',
        ]);

        $wallet = UserWallet::where('user_id', $userScheme->user_id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals(0.1, (float) $wallet->gold_balance);

        $txn = WalletTransaction::where('user_id', $userScheme->user_id)->first();
        $this->assertNotNull($txn);
        $this->assertEquals('credit', $txn->type);
        $this->assertEquals(0.1, (float) $txn->grams);

        // CRITICAL: this proves cash payments credit the wallet IMMEDIATELY,
        // with NO super-admin gate beforehand — verifyPayment (below) is a
        // review-only step that cannot stop or reverse this credit.
    }

    // --- Confirms metal_type / rate_per_gram are silently dropped (not in $fillable) ---
    public function test_metal_type_and_rate_per_gram_are_silently_not_persisted(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);
        $userScheme = $this->makeUserSchemeWithUser();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 650,
            'idempotency_key' => 'audit-metal-type-dropped',
        ]);

        $payment = SchemePayment::first();
        // These attributes are set in the controller's create() call, but
        // SchemePayment::$fillable does not include them, so Eloquent mass
        // assignment silently discards them — no column, no error, no value.
        $this->assertArrayNotHasKey('metal_type', $payment->getAttributes());
        $this->assertArrayNotHasKey('rate_per_gram', $payment->getAttributes());
    }

    // --- 6 & 9. Verify step is review-only; cannot double-credit ---
    public function test_verify_payment_does_not_touch_wallet_and_is_guarded_against_repeat(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);
        $userScheme = $this->makeUserSchemeWithUser();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 650,
            'idempotency_key' => 'audit-verify-review-only',
        ]);
        $payment = SchemePayment::first();
        $walletBefore = UserWallet::where('user_id', $userScheme->user_id)->first()->gold_balance;

        $super = $this->adminSession('super_admin');
        $this->withSession($super)->post("/admin/payments/{$payment->id}/verify", ['remarks' => 'ok']);

        $walletAfter = UserWallet::where('user_id', $userScheme->user_id)->first()->gold_balance;
        $this->assertEquals((float) $walletBefore, (float) $walletAfter, 'Verify step must not change wallet balance');
        $this->assertEquals(1, $payment->fresh()->verified_status);

        // Second verify attempt is rejected, not silently re-applied
        $response = $this->withSession($super)->post("/admin/payments/{$payment->id}/verify", ['remarks' => 'again']);
        $response->assertSessionHas('error', 'Payment already verified');
    }

    // --- 7. No reject feature exists ---
    public function test_no_reject_route_exists_for_cash_payments(): void
    {
        $this->assertFalse(
            \Illuminate\Support\Facades\Route::has('admin.payments.reject'),
            'A payments reject route should not exist yet — confirms NOT IMPLEMENTED finding'
        );
    }

    // --- 8. Duplicate cash payment — FIXED in Phase 11 (see Phase11SecurityFixesTest) ---
    public function test_duplicate_identical_cash_payment_is_now_prevented(): void
    {
        // This test originally documented the Phase 10 finding that no
        // idempotency guard existed. Phase 11 added one (an idempotency_key
        // issued per Cash Payment Entry form render); this test is updated
        // to confirm the fix rather than the bug it replaced. Full coverage
        // of the new behavior (including the concurrent-insert race) lives
        // in tests/Feature/Phase11SecurityFixesTest.php.
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);
        $userScheme = $this->makeUserSchemeWithUser();

        $payload = ['user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'audit-duplicate-check'];
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', $payload);
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', $payload);

        $this->assertEquals(1, SchemePayment::count());
        $wallet = UserWallet::where('user_id', $userScheme->user_id)->first();
        $this->assertEquals(0.1, (float) $wallet->gold_balance);
    }

    // --- Permission: pay-by-shop is reachable by plain admin, not just super_admin ---
    public function test_pay_by_shop_is_allowed_for_plain_admin_role(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);
        $userScheme = $this->makeUserSchemeWithUser();

        $response = $this->withSession($this->adminSession('admin'))->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 650,
            'idempotency_key' => 'audit-plain-admin-allowed',
        ]);
        $response->assertSessionHas('success');
    }

    public function test_verify_payment_is_forbidden_for_plain_admin_role(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);
        $userScheme = $this->makeUserSchemeWithUser();
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 650,
            'idempotency_key' => 'audit-verify-forbidden-setup',
        ]);
        $payment = SchemePayment::first();

        $response = $this->withSession($this->adminSession('admin'))
            ->post("/admin/payments/{$payment->id}/verify", ['remarks' => 'x']);
        $response->assertForbidden();
    }

    // --- 10 & 11. Razorpay order creation guard ---
    public function test_razorpay_order_creation_blocked_when_selling_price_unset(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80]); // gold_selling_price null/0
        $userScheme = $this->makeUserSchemeWithUser();

        $response = $this->postJson('/api/razorpay/order', [
            'user_id' => $userScheme->user_id,
            'scheme_id' => $userScheme->scheme_id,
            'amount' => 650,
        ]);

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Gold selling price is not configured. Please try again later.']);
    }

    // --- 12, 13, 14. Signature verification (fake secret, no real network/keys) ---
    protected function makeGatewayAndOrder(float $sellingPrice, UserScheme $userScheme, string $secret = 'fake_test_secret'): SchemePayment
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => $sellingPrice]);
        PaymentGateway::create([
            'gateway_name' => 'Razorpay',
            'payment_method' => 'T',
            'test_key' => 'rzp_test_fake',
            'test_secret' => $secret,
            'is_default' => 1,
            'status' => 1,
        ]);

        return SchemePayment::create([
            'user_scheme_id' => $userScheme->id,
            'user_id' => $userScheme->user_id,
            'scheme_id' => $userScheme->scheme_id,
            'amount' => 650,
            'payment_type' => 'razorpay',
            'payment_status' => 0,
            'razorpay_order_id' => 'order_fake123',
        ]);
    }

    public function test_razorpay_verify_rejects_forged_signature(): void
    {
        $userScheme = $this->makeUserSchemeWithUser();
        $this->makeGatewayAndOrder(6500, $userScheme);

        $response = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => 'order_fake123',
            'razorpay_payment_id' => 'pay_fake123',
            'razorpay_signature' => 'totally_wrong_signature',
        ]);

        $response->assertStatus(400);
        $response->assertJsonFragment(['message' => 'Invalid payment signature']);
        $this->assertEquals(0, SchemePayment::first()->payment_status);
        $this->assertEquals(0, UserWallet::count(), 'No wallet row should be created on failed verification');

        // Originally this test needed a manual DB::rollBack() here as a
        // test-only workaround for an open-transaction bug in
        // UserAuthController::verifyPayment() (its "Invalid payment
        // signature", "Order not found" and "Payment already verified"
        // early returns never closed the transaction DB::beginTransaction()
        // opened). That bug is now fixed in Phase 11 (see
        // tests/Feature/Phase11SecurityFixesTest.php for the dedicated
        // regression coverage), so no workaround is needed here any more —
        // adding one would now wrongly roll back this test's own outer
        // RefreshDatabase transaction.
    }

    public function test_razorpay_verify_accepts_correct_signature_and_credits_wallet(): void
    {
        $userScheme = $this->makeUserSchemeWithUser();
        $this->makeGatewayAndOrder(6500, $userScheme, 'fake_test_secret');

        $orderId = 'order_fake123';
        $paymentId = 'pay_fake123';
        $signature = hash_hmac('sha256', $orderId . '|' . $paymentId, 'fake_test_secret');

        $response = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', 1);
        $payment = SchemePayment::first();
        $this->assertEquals(1, $payment->payment_status);
        $this->assertEquals(round(650 / 6500, 6), (float) $payment->credited_grams);

        $wallet = UserWallet::where('user_id', $userScheme->user_id)->first();
        $this->assertEquals(round(650 / 6500, 6), (float) $wallet->gold_balance);
    }

    // --- 15. THE critical check: duplicate verify callback must not double-credit ---
    public function test_razorpay_duplicate_verify_callback_does_not_double_credit_wallet(): void
    {
        $userScheme = $this->makeUserSchemeWithUser();
        $this->makeGatewayAndOrder(6500, $userScheme, 'fake_test_secret');

        $orderId = 'order_fake123';
        $paymentId = 'pay_fake123';
        $signature = hash_hmac('sha256', $orderId . '|' . $paymentId, 'fake_test_secret');

        $payload = [
            'razorpay_order_id' => $orderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ];

        $first = $this->postJson('/api/razorpay/verify', $payload);
        $first->assertOk();

        $second = $this->postJson('/api/razorpay/verify', $payload);
        $second->assertOk();
        $second->assertJsonFragment(['message' => 'Payment already verified']);
        // The matching open-transaction bug on this "already verified"
        // branch is fixed in Phase 11 — no test-only workaround needed here
        // any more (see the note in test_razorpay_verify_rejects_forged_signature).

        // PASS: guarded by payment_status==1 check before any wallet mutation.
        $wallet = UserWallet::where('user_id', $userScheme->user_id)->first();
        $this->assertEquals(round(650 / 6500, 6), (float) $wallet->gold_balance, 'Wallet must only be credited once');
        $this->assertEquals(1, SchemePayment::count());
        $this->assertEquals(1, \App\Models\WalletTransaction::count());
    }
}
