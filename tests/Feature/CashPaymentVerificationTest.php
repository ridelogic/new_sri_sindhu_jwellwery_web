<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\SchemePayment;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\UserWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class CashPaymentVerificationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        SiteInfo::create([
            'gold_rate' => 6500,
            'silver_rate' => 80,
            'gold_selling_price' => 6500,
            'silver_selling_price' => 80,
        ]);
    }

    protected function adminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
        ];
    }

    protected function superAdminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 2, 'name' => 'Super', 'email' => 'super@example.com', 'role' => 'super_admin'],
        ];
    }

    protected function makeUserScheme(): UserScheme
    {
        $scheme = Scheme::unguarded(function () {
            return Scheme::create([
                'plan_name' => 'Test Plan',
                'scheme_type' => 'Saving',
                'saving_frequency' => 'Monthly',
                'min_amount' => 500,
                'max_amount' => 50000,
                'plan_tenure' => 12,
                'plan_tenure_unit' => 'Months',
                'max_tenure' => 12,
                'output_type' => 'Gold',
                'early_exit_allowed' => 'No',
                'plan_status' => 'Active',
            ]);
        });

        $user = User::create([
            'first_name' => 'Cash', 'last_name' => 'Verify',
            'mobile_no' => '9' . random_int(100000000, 999999999),
            'verified_status' => 1, 'user_status' => 1,
        ]);

        return UserScheme::create([
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'join_amount' => 500,
            'saving_frequency' => 'Monthly',
            'plan_tenure' => 12,
            'plan_tenure_unit' => 'Months',
            'total_paid' => 0,
            'installments_paid' => 0,
            'status' => 0,
            'joined_at' => now(),
        ]);
    }

    public function test_cash_payment_credits_wallet_immediately_and_is_unverified_by_default(): void
    {
        $userScheme = $this->makeUserScheme();

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'cpv-immediate-credit',
        ]);

        $response->assertSessionHas('success');

        $payment = SchemePayment::first();
        $this->assertNotNull($payment);
        $this->assertEquals(1, $payment->payment_status);
        $this->assertFalse((bool) $payment->verified_status);
        $this->assertNull($payment->verified_by);

        $wallet = UserWallet::where('user_id', $userScheme->user_id)->first();
        $this->assertNotNull($wallet);
        $this->assertGreaterThan(0, $wallet->gold_balance);
    }

    public function test_plain_admin_cannot_verify_a_cash_payment(): void
    {
        $userScheme = $this->makeUserScheme();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'cpv-plain-admin-cannot-verify',
        ]);

        $payment = SchemePayment::first();

        $response = $this->withSession($this->adminSession())
            ->post("/admin/payments/{$payment->id}/verify", ['remarks' => 'looks fine']);

        $response->assertForbidden();
        $this->assertFalse((bool) $payment->fresh()->verified_status);
    }

    public function test_super_admin_can_verify_a_cash_payment_without_double_crediting(): void
    {
        $userScheme = $this->makeUserScheme();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'cpv-verify-no-double-credit',
        ]);

        $payment = SchemePayment::first();
        $wallet = UserWallet::where('user_id', $userScheme->user_id)->first();
        $balanceBeforeVerify = $wallet->gold_balance;
        $gramsBeforeVerify = $payment->fresh()->credited_grams;

        $response = $this->withSession($this->superAdminSession())
            ->post("/admin/payments/{$payment->id}/verify", ['remarks' => 'cash counted and confirmed']);

        $response->assertSessionHas('success');

        $payment->refresh();
        $wallet->refresh();

        $this->assertTrue((bool) $payment->verified_status);
        $this->assertEquals(2, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertEquals('cash counted and confirmed', $payment->verification_remarks);

        // Verification must never credit gold a second time.
        $this->assertEquals((float) $gramsBeforeVerify, (float) $payment->credited_grams);
        $this->assertEquals((float) $balanceBeforeVerify, (float) $wallet->gold_balance);
    }

    public function test_verifying_an_already_verified_payment_is_rejected(): void
    {
        $userScheme = $this->makeUserScheme();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'cpv-already-verified-rejected',
        ]);

        $payment = SchemePayment::first();

        $this->withSession($this->superAdminSession())
            ->post("/admin/payments/{$payment->id}/verify", ['remarks' => 'first pass']);

        $response = $this->withSession($this->superAdminSession())
            ->post("/admin/payments/{$payment->id}/verify", ['remarks' => 'second pass']);

        $response->assertSessionHas('error', 'Payment already verified');

        $payment->refresh();
        $this->assertEquals('first pass', $payment->verification_remarks);
    }
}
