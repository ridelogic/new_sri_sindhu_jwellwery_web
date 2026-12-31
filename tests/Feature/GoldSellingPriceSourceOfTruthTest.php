<?php

namespace Tests\Feature;

use App\Models\PaymentGateway;
use App\Models\Scheme;
use App\Models\SchemePayment;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\UserWallet;
use Tests\Concerns\CreatesIsolatedPaymentSchema;
use Tests\Concerns\CreatesIsolatedSiteInfoSchema;
use Tests\TestCase;

/**
 * Covers the Gold Selling Price source-of-truth consolidation: the
 * dashboard warning, and every cash/UPI/Razorpay payment flow that credits
 * gold, must all read SiteInfo::effectiveGoldSellingPrice() (gold_rate_22k)
 * instead of the old, independent gold_selling_price column — so a payment
 * is never blocked, and the dashboard never warns, just because that
 * legacy column was left unconfigured. See SiteInfo::effectiveGoldSellingPrice()
 * and effectiveSilverSellingPrice() for the single source of truth itself,
 * and GoldSellingPriceGuardTest for the companion "still blocked when truly
 * missing" coverage.
 *
 * Uses the isolated SQLite schema established for BannerPermissionTest /
 * MobileGoldRateSourceOfTruthTest (CreatesIsolatedSiteInfoSchema), extended
 * here with CreatesIsolatedPaymentSchema for the scheme/payment/wallet
 * tables the cash and Razorpay flows also need — see that trait for exactly
 * which migrations it mirrors and why a real `artisan migrate` can never
 * complete against SQLite in this project. Neither trait calls
 * `artisan migrate` or touches RefreshDatabaseState::$migrated, so neither
 * can affect any other test class.
 */
class GoldSellingPriceSourceOfTruthTest extends TestCase
{
    use CreatesIsolatedSiteInfoSchema;
    use CreatesIsolatedPaymentSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rebuildSiteInfoTestSchema();
        $this->rebuildPaymentTestSchema();
    }

    protected function adminSession(string $role = 'admin'): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'role' => $role],
        ];
    }

    protected function makeActiveSavingScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(function () use ($overrides) {
            return Scheme::create(array_merge([
                'plan_name' => 'Walk-in Gold Plan',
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
            ], $overrides));
        });
    }

    protected function makeEnrolledUser(Scheme $scheme): array
    {
        $user = User::create([
            'first_name' => 'Walkin',
            'last_name' => 'Customer',
            'mobile_no' => '9000000001',
            'verified_status' => 1,
            'user_status' => 1,
        ]);

        $userScheme = UserScheme::create([
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'join_amount' => $scheme->min_amount,
            'saving_frequency' => $scheme->saving_frequency,
            'plan_tenure' => $scheme->plan_tenure,
            'plan_tenure_unit' => $scheme->plan_tenure_unit,
            'total_paid' => 0,
            'installments_paid' => 0,
            'status' => 0,
            'joined_at' => now(),
        ]);

        return [$user, $userScheme];
    }

    protected function makeDefaultGateway(): PaymentGateway
    {
        return PaymentGateway::create([
            'gateway_name' => 'Razorpay',
            'payment_method' => 'T',
            'test_key' => 'rzp_test_key',
            'test_secret' => 'rzp_test_secret',
            'is_default' => 1,
            'status' => 1,
        ]);
    }

    /** 1. Dashboard warns only when gold_rate_22k is missing, not when the legacy column is. */
    public function test_dashboard_does_not_show_not_set_warning_when_22k_rate_exists(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80]); // gold_rate_22k left unset

        $missing = $this->withSession($this->adminSession('super_admin'))->get('/admin/dashboard');
        $missing->assertOk();
        $missing->assertSee('Gold rate is not set');

        SiteInfo::query()->update(['gold_rate_22k' => 6600]); // legacy gold_selling_price still never set

        $configured = $this->withSession($this->adminSession('super_admin'))->get('/admin/dashboard');
        $configured->assertOk();
        $configured->assertDontSee('Gold rate is not set');
        $configured->assertSee('₹6,600.00');
    }

    /** 2. Cash payment calculates gold credit using 22K when the legacy selling-price column is NULL. */
    public function test_cash_payment_credits_gold_using_22k_rate_with_legacy_column_null(): void
    {
        SiteInfo::create(['gold_rate' => 9999, 'silver_rate' => 80, 'gold_rate_22k' => 6500]);
        $this->assertNull(SiteInfo::first()->gold_selling_price);

        $scheme = $this->makeActiveSavingScheme();
        [, $userScheme] = $this->makeEnrolledUser($scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 6500,
            'idempotency_key' => 'sot-cash-22k',
        ]);

        $response->assertSessionHas('success');

        $payment = SchemePayment::sole();
        // 6500 / 6500 = 1 gram — proves the 22K rate (not the never-set
        // legacy column) was the divisor actually used.
        $this->assertEquals(1.0, round((float) $payment->credited_grams, 6));

        $wallet = UserWallet::where('user_id', $userScheme->user_id)->first();
        $this->assertEquals(1.0, round((float) $wallet->gold_balance, 6));

        // The legacy column was never written to by this flow.
        $this->assertNull(SiteInfo::first()->gold_selling_price);
    }

    /**
     * 3. Razorpay payment calculates gold credit using 22K when the legacy
     * selling-price column is NULL. getOrderId()'s own price gate is
     * already exercised, for the "still blocked" direction, by
     * GoldSellingPriceGuardTest — the actual gold-credit arithmetic happens
     * in verifyPayment() below, tested directly (and safely, with no real
     * network call to Razorpay) by freezing calculation_mode to
     * EXTRA_COLLECTION, which verifyPayment() credits on the base amount
     * without ever calling RazorpayService::fetchActualFeeAndTax().
     */
    public function test_razorpay_verify_payment_credits_gold_using_22k_rate_with_legacy_column_null(): void
    {
        SiteInfo::create(['gold_rate' => 9999, 'silver_rate' => 80, 'gold_rate_22k' => 6500]);
        $this->assertNull(SiteInfo::first()->gold_selling_price);

        $gateway = $this->makeDefaultGateway();
        $scheme = $this->makeActiveSavingScheme();
        [$user, $userScheme] = $this->makeEnrolledUser($scheme);

        $payment = SchemePayment::create([
            'user_scheme_id' => $userScheme->id,
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'amount' => 6500,
            'payment_type' => 'razorpay',
            // No fee rate is marked default/active, so verifyPayment() never
            // tries to reach Razorpay's API for fee/tax — gold is credited
            // on the base amount exactly as before this consolidation.
            'calculation_mode' => 'EXTRA_COLLECTION',
            'payment_status' => 0,
            'razorpay_order_id' => 'order_sot_test_1',
        ]);

        $signature = hash_hmac('sha256', 'order_sot_test_1|pay_sot_test_1', $gateway->test_secret);

        $response = $this->postJson('/api/razorpay/verify', [
            'razorpay_order_id' => 'order_sot_test_1',
            'razorpay_payment_id' => 'pay_sot_test_1',
            'razorpay_signature' => $signature,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['status' => 1]);
        $this->assertEquals(6500.0, $response->json('data.gold_rate_used'));
        $this->assertEquals(1.0, round($response->json('data.credited_grams'), 6));

        $this->assertNull(SiteInfo::first()->gold_selling_price);
    }

    /** 4. Gold credit arithmetic (amount / price-per-gram) is unchanged by the source-of-truth switch. */
    public function test_gold_credit_arithmetic_is_unchanged(): void
    {
        SiteInfo::create(['gold_rate' => 1, 'silver_rate' => 80, 'gold_rate_22k' => 6512]);

        $scheme = $this->makeActiveSavingScheme();
        [, $userScheme] = $this->makeEnrolledUser($scheme);

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'sot-arithmetic',
        ])->assertSessionHas('success');

        $payment = SchemePayment::sole();
        $this->assertEquals(round(1000 / 6512, 6), round((float) $payment->credited_grams, 6));
    }

    /** 5. Missing 22K rate is still handled safely: no crash, a clear block, nothing written. */
    public function test_missing_22k_rate_is_handled_safely_not_a_crash(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80]); // gold_rate_22k left unset

        $scheme = $this->makeActiveSavingScheme();
        [, $userScheme] = $this->makeEnrolledUser($scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 500,
            'idempotency_key' => 'sot-missing-22k',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Gold selling price is not configured', session('error'));
        $this->assertSame(0, SchemePayment::count());
        $this->assertSame(0, UserWallet::count());
    }

    /** 6. Existing API mappings (gold_rate, selling prices, 24K) remain correct alongside this change. */
    public function test_api_mappings_and_24k_rate_remain_correct(): void
    {
        SiteInfo::create([
            'gold_rate' => 9999,
            'silver_rate' => 235,
            'gold_rate_22k' => 6500,
            'gold_rate_24k' => 7100,
        ]);

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson(['data' => [
            'gold_rate' => '6500.00',
            'gold_selling_price' => '6500.00',
            'silver_rate' => '235.00',
            'silver_selling_price' => '235.00',
            'gold_rate_24k' => '7100.00',
        ]]);
    }
}
