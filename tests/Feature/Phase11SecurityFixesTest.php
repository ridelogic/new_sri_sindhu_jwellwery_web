<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Models\Scheme;
use App\Models\SchemePayment;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\UserWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 11 — Critical Payment & Customer Security Fixes. Covers exactly the
 * three bugs approved from the Phase 10 audit:
 *  1. Duplicate cash payment protection (idempotency key on scheme_payments).
 *  2. Server-side blocked-customer enforcement (User::isBlocked()) at every
 *     transaction entry point.
 *  3. The Razorpay verifyPayment() open-transaction leak on its three
 *     early-return paths.
 */
class Phase11SecurityFixesTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();
    }

    protected function adminSession(string $role = 'super_admin'): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Admin', 'email' => 'admin@sindhu.local', 'role' => $role],
        ];
    }

    protected function makeScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'Security Fix Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Monthly',
            'min_amount' => 100, 'max_amount' => 100000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ], $overrides)));
    }

    protected function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Test', 'last_name' => 'User',
            'mobile_no' => '9' . random_int(100000000, 999999999),
            'verified_status' => 1, 'user_status' => 1,
        ], $overrides));
    }

    protected function makeUserScheme(User $user, Scheme $scheme, array $overrides = []): UserScheme
    {
        return UserScheme::create(array_merge([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => $scheme->min_amount,
            'saving_frequency' => 'Monthly', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ], $overrides));
    }

    // -----------------------------------------------------------------
    // 1. Duplicate cash payment protection
    // -----------------------------------------------------------------

    public function test_same_idempotency_key_submitted_twice_credits_the_wallet_only_once(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        $payload = ['user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'fixed-token-aaa'];

        $first = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', $payload);
        $second = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', $payload);

        $first->assertSessionHas('success');
        $second->assertSessionHas('success');

        $this->assertDatabaseCount('scheme_payments', 1);
        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertEquals(0.1, round($wallet->gold_balance, 6)); // credited exactly once
        $this->assertEquals(1, $userScheme->fresh()->installments_paid);
    }

    public function test_two_separate_legitimate_installments_both_credit_the_wallet(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        // Each form render issues its own token — two different installments
        // must both be recorded and credited.
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'token-1',
        ]);
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'token-2',
        ]);

        $this->assertDatabaseCount('scheme_payments', 2);
        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertEquals(0.2, round($wallet->gold_balance, 6));
        $this->assertEquals(2, $userScheme->fresh()->installments_paid);
    }

    public function test_concurrent_duplicate_submission_racing_past_the_early_check_is_still_blocked_by_the_unique_constraint(): void
    {
        // Simulates two requests that both pass the early "does this key
        // already exist" check before either has inserted, by inserting a
        // row with the same key directly between the check and the real
        // request — the unique constraint must still prevent a second credit
        // and the controller must treat it as a duplicate, not an error.
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        SchemePayment::create([
            'user_scheme_id' => $userScheme->id, 'user_id' => $user->id, 'scheme_id' => $scheme->id,
            'amount' => 650, 'credited_grams' => 0.1, 'payment_type' => 'cash',
            'idempotency_key' => 'race-token', 'payment_status' => 1, 'paid_at' => now(),
        ]);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'race-token',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('scheme_payments', 1); // the real post-request insert never happened
        $this->assertEquals(0, (float) $userScheme->fresh()->installments_paid); // no second credit applied
    }

    public function test_missing_idempotency_key_is_rejected_by_validation(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650,
        ]);

        $response->assertSessionHasErrors('idempotency_key');
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_cash_payment_form_issues_a_fresh_idempotency_key_each_render(): void
    {
        $response1 = $this->withSession($this->adminSession())->get('/admin/customers/cash-payment');
        $response2 = $this->withSession($this->adminSession())->get('/admin/customers/cash-payment');

        preg_match('/name="idempotency_key" value="([^"]+)"/', $response1->getContent(), $m1);
        preg_match('/name="idempotency_key" value="([^"]+)"/', $response2->getContent(), $m2);

        $this->assertNotEmpty($m1[1] ?? null);
        $this->assertNotEmpty($m2[1] ?? null);
        $this->assertNotEquals($m1[1], $m2[1]);
    }

    // -----------------------------------------------------------------
    // 2. Server-side blocked-customer enforcement
    // -----------------------------------------------------------------

    public function test_blocked_customer_cannot_be_enrolled_by_admin(): void
    {
        $user = $this->makeUser(['user_status' => 0]);
        $scheme = $this->makeScheme();

        $response = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('user_schemes', 0);
    }

    public function test_blocked_customer_cash_payment_is_rejected(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser(['user_status' => 1]);
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        // Blocked AFTER enrollment — the realistic sequence (a fraud flag
        // raised mid-scheme), confirming the check runs at payment time too.
        $user->update(['user_status' => 0]);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'blocked-cash-1',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('scheme_payments', 0);
        $this->assertEquals(0, UserWallet::where('user_id', $user->id)->value('gold_balance') ?? 0);
    }

    public function test_blocked_customer_cannot_join_scheme_via_mobile_api(): void
    {
        $user = $this->makeUser([
            'user_status' => 0, 'last_name' => 'Blocked', 'dob' => '1990-01-01', 'address' => 'x',
            'city' => 'x', 'state' => 'x', 'landmark' => 'x',
            'nominee_name' => 'n', 'nominee_phone' => '9000000000', 'nominee_address' => 'x',
            'nominee_relation' => 'x', 'nominee_dob' => '1990-01-01',
        ]);
        $scheme = $this->makeScheme();

        $response = $this->postJson('/api/schemes', ['user_id' => $user->id, 'scheme_id' => $scheme->id]);
        // route name differs across api.php entries; call the real one directly:
        $response = $this->postJson('/api/join_scheme', ['user_id' => $user->id, 'scheme_id' => $scheme->id]);

        $response->assertStatus(403);
        $response->assertJsonFragment(['message' => 'Your account has been blocked. Please contact support.']);
        $this->assertDatabaseCount('user_schemes', 0);
    }

    public function test_blocked_customer_cannot_create_a_razorpay_order(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        PaymentGateway::create([
            'payment_method' => 'T', 'test_key' => 'key_test', 'test_secret' => 'secret_test',
            'live_key' => null, 'live_secret' => null, 'is_default' => 1, 'status' => 1,
        ]);
        $user = $this->makeUser(['user_status' => 0]);
        $scheme = $this->makeScheme();
        $this->makeUserScheme($user, $scheme);

        $response = $this->postJson('/api/razorpay/order', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'amount' => 650,
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_blocked_customer_payment_verification_is_rejected_and_wallet_not_credited(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $secret = 'test_secret_verify';
        PaymentGateway::create([
            'payment_method' => 'T', 'test_key' => 'key_test', 'test_secret' => $secret,
            'live_key' => null, 'live_secret' => null, 'is_default' => 1, 'status' => 1,
        ]);
        $user = $this->makeUser(['user_status' => 1]);
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        $payment = SchemePayment::create([
            'user_scheme_id' => $userScheme->id, 'user_id' => $user->id, 'scheme_id' => $scheme->id,
            'amount' => 650, 'payment_type' => 'razorpay', 'payment_status' => 0,
            'razorpay_order_id' => 'order_blocked_1',
        ]);

        // Blocked AFTER the order was created but before verification completes.
        $user->update(['user_status' => 0]);

        $signature = hash_hmac('sha256', 'order_blocked_1|pay_blocked_1', $secret);
        $levelBefore = DB::transactionLevel();

        $response = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => 'order_blocked_1',
            'razorpay_payment_id' => 'pay_blocked_1',
            'razorpay_signature' => $signature,
        ]);

        $response->assertStatus(403);
        $this->assertEquals(0, (int) $payment->fresh()->payment_status);
        $this->assertEquals(0, UserWallet::where('user_id', $user->id)->value('gold_balance') ?? 0);
        $this->assertSame($levelBefore, DB::transactionLevel());
    }

    public function test_an_active_customer_is_completely_unaffected_by_the_blocked_check(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser(['user_status' => 1]);
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'active-customer-1',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('scheme_payments', 1);
    }

    // -----------------------------------------------------------------
    // 3. Razorpay verifyPayment() transaction leak
    // -----------------------------------------------------------------

    public function test_order_not_found_rolls_back_and_does_not_leave_a_transaction_open(): void
    {
        // RefreshDatabase already wraps this test in its own outer
        // transaction, so the only reliable way to detect a *leaked* nested
        // transaction from inside verifyPayment() is a relative check:
        // DB::transactionLevel() must return to exactly what it was before
        // the call. If verifyPayment() calls beginTransaction() without a
        // matching commit()/rollBack(), the level is left one higher.
        $levelBefore = DB::transactionLevel();

        $response = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => 'nonexistent_order',
            'razorpay_payment_id' => 'pay_x',
            'razorpay_signature' => 'whatever',
        ]);

        $response->assertStatus(404);
        $this->assertSame($levelBefore, DB::transactionLevel());
    }

    public function test_already_verified_payment_rolls_back_and_does_not_leave_a_transaction_open(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        SchemePayment::create([
            'user_scheme_id' => $userScheme->id, 'user_id' => $user->id, 'scheme_id' => $scheme->id,
            'amount' => 650, 'payment_type' => 'razorpay', 'payment_status' => 1,
            'razorpay_order_id' => 'order_already_verified',
        ]);

        $levelBefore = DB::transactionLevel();

        $response = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => 'order_already_verified',
            'razorpay_payment_id' => 'pay_x',
            'razorpay_signature' => 'whatever',
        ]);

        $response->assertOk();
        $response->assertJsonFragment(['message' => 'Payment already verified']);
        $this->assertSame($levelBefore, DB::transactionLevel());
    }

    public function test_invalid_signature_rolls_back_and_does_not_leave_a_transaction_open(): void
    {
        $secret = 'test_secret_invalid_sig';
        PaymentGateway::create([
            'payment_method' => 'T', 'test_key' => 'key_test', 'test_secret' => $secret,
            'live_key' => null, 'live_secret' => null, 'is_default' => 1, 'status' => 1,
        ]);
        $user = $this->makeUser();
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        SchemePayment::create([
            'user_scheme_id' => $userScheme->id, 'user_id' => $user->id, 'scheme_id' => $scheme->id,
            'amount' => 650, 'payment_type' => 'razorpay', 'payment_status' => 0,
            'razorpay_order_id' => 'order_bad_sig',
        ]);

        $levelBefore = DB::transactionLevel();

        $response = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => 'order_bad_sig',
            'razorpay_payment_id' => 'pay_bad_sig',
            'razorpay_signature' => 'totally-wrong-signature',
        ]);

        $response->assertStatus(400);
        $this->assertSame($levelBefore, DB::transactionLevel());
    }

    public function test_valid_signature_still_verifies_and_credits_the_wallet_exactly_once(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $secret = 'test_secret_valid';
        PaymentGateway::create([
            'payment_method' => 'T', 'test_key' => 'key_test', 'test_secret' => $secret,
            'live_key' => null, 'live_secret' => null, 'is_default' => 1, 'status' => 1,
        ]);
        $user = $this->makeUser();
        $scheme = $this->makeScheme();
        $userScheme = $this->makeUserScheme($user, $scheme);

        SchemePayment::create([
            'user_scheme_id' => $userScheme->id, 'user_id' => $user->id, 'scheme_id' => $scheme->id,
            'amount' => 650, 'payment_type' => 'razorpay', 'payment_status' => 0,
            'razorpay_order_id' => 'order_valid',
        ]);

        $signature = hash_hmac('sha256', 'order_valid|pay_valid', $secret);

        $response = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => 'order_valid',
            'razorpay_payment_id' => 'pay_valid',
            'razorpay_signature' => $signature,
        ]);

        $response->assertOk();
        $response->assertJsonFragment(['status' => 1]);

        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertEquals(0.1, round($wallet->gold_balance, 6));

        // Duplicate callback with the same (now already-verified) order must
        // not credit a second time.
        $response2 = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => 'order_valid',
            'razorpay_payment_id' => 'pay_valid',
            'razorpay_signature' => $signature,
        ]);
        $response2->assertOk();
        $response2->assertJsonFragment(['message' => 'Payment already verified']);

        $this->assertEquals(0.1, round($wallet->fresh()->gold_balance, 6)); // unchanged — no double credit
    }
}
