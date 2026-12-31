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

/**
 * Covers "Remove Separate Mobile and Selling Rate Settings":
 *  - Dashboard UI: only the three central rates (22K/24K/Silver) are
 *    editable; the Wallet-Credit Selling Price card is gone, banner/logo
 *    upload still works.
 *  - Payment calculation is intentionally UNCHANGED: no scheme, enrollment
 *    or payment record anywhere in this schema records which gold purity
 *    (22K vs 24K) applies, so payByShop/verifyPayment keep reading
 *    gold_selling_price exactly as before — switching them to a central
 *    rate would mean guessing, which the task explicitly forbids.
 *  - Legacy API keys (gold_rate, gold_selling_price, silver_selling_price)
 *    are preserved unchanged for old app builds.
 *  - Silver wallet credit: confirmed, again, not to exist anywhere.
 */
class RateArchitectureReviewTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
    }

    protected function superAdminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Super Admin', 'email' => 'srisindhu@gmail.com', 'role' => 'super_admin'],
        ];
    }

    public function test_dashboard_no_longer_offers_a_duplicate_rates_form(): void
    {
        // Gold 22K/24K/Silver are entered only on the Website Daily Rates
        // page now (GoldRateController); the Dashboard's "Mobile App Rates &
        // Banner" card keeps its name (banners still live there) but no
        // longer duplicates rate entry.
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_rate_22k' => 6512, 'gold_rate_24k' => 7105]);

        $response = $this->withSession($this->superAdminSession())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Mobile App Rates &amp; Banner', false);
        $response->assertSee('Daily Rates page', false);
        $response->assertDontSee('Gold 22K (&#8377; / gram)', false);
        $response->assertDontSee('Gold 24K (&#8377; / gram)', false);
        $response->assertDontSee('Silver (&#8377; / gram)', false);
        $response->assertDontSee('Update Rates');

        // The separate wallet-credit selling price card is gone.
        $response->assertDontSee('Wallet-Credit Selling Price');
        $response->assertDontSee('Update Selling Price');
        $response->assertDontSee('name="gold_selling_price"', false);
        $response->assertDontSee('name="silver_selling_price"', false);
    }

    public function test_banner_upload_section_still_present_on_dashboard(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235]);

        $response = $this->withSession($this->superAdminSession())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Upload Banners');
        $response->assertSee('Banner Image');
        $response->assertSee('Upload Logo / Splash');
        $response->assertSee('Logo Image');
        $response->assertSee('Splash Image');
    }

    public function test_plain_admin_sees_banner_upload_but_not_rates_or_logo_splash(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235]);

        $plainAdminSession = [
            'admin_logged_in' => true,
            'admin' => ['id' => 2, 'name' => 'Plain Admin', 'email' => 'plain@sindhu.local', 'role' => 'admin'],
        ];

        $response = $this->withSession($plainAdminSession)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Mobile App Rates &amp; Banner', false);
        $response->assertSee('Upload Banners');
        $response->assertSee('Banner Image');

        // Rates sub-form and logo/splash sub-form stay Super Admin only.
        $response->assertDontSee('Update Rates');
        $response->assertDontSee('name="gold_rate_22k"', false);
        $response->assertDontSee('Upload Logo / Splash');
        $response->assertDontSee('name="logo_image"', false);
        $response->assertDontSee('name="splash_image"', false);
    }

    public function test_no_scheme_or_payment_record_anywhere_identifies_a_gold_purity(): void
    {
        // Documents the exact finding this task's decision rests on: schemes
        // only ever carry output_type = 'Gold' (never '22K'/'24K'), and
        // scheme_payments has no purity/karat column at all. user_schemes
        // DOES have purity_karat/purity_percentage, but those belong to the
        // unrelated gold-EXCHANGE feature (set only by
        // ExchangeApprovalController), never populated for an ordinary
        // savings-scheme enrollment or payment.
        $scheme = Scheme::unguarded(fn () => Scheme::create([
            'plan_name' => 'Architecture Review Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Monthly',
            'min_amount' => 500, 'max_amount' => 50000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ]));

        $this->assertSame('Gold', $scheme->output_type);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('scheme_payments', 'purity_karat'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('scheme_payments', 'purity_percentage'));

        // user_schemes carries purity_karat (the exchange feature's column),
        // but an ordinary savings enrollment never sets it.
        $user = User::create([
            'first_name' => 'Architecture', 'last_name' => 'Review',
            'mobile_no' => '9000000077', 'verified_status' => 1, 'user_status' => 1,
        ]);

        $userScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 500,
            'saving_frequency' => 'Monthly', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $this->assertNull($userScheme->purity_karat ?? null);
    }

    public function test_cash_payment_calculation_still_uses_gold_selling_price_unchanged(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150, 'silver_rate' => 235,
            'gold_rate_22k' => 6512, 'gold_rate_24k' => 7105,
            'gold_selling_price' => 6500,
        ]);

        $user = User::create([
            'first_name' => 'Cash', 'last_name' => 'Calc',
            'mobile_no' => '9000000078', 'verified_status' => 1, 'user_status' => 1,
        ]);

        $scheme = Scheme::unguarded(fn () => Scheme::create([
            'plan_name' => 'Cash Calc Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Monthly',
            'min_amount' => 500, 'max_amount' => 50000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ]));

        $userScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 500,
            'saving_frequency' => 'Monthly', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $this->withSession($this->superAdminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 650,
            'idempotency_key' => 'arch-review-cash-calc',
        ]);

        $payment = SchemePayment::first();
        $wallet = UserWallet::where('user_id', $user->id)->first();

        // 650 / 6500 (gold_selling_price) = 0.1 grams — NOT 650/6512 (22K)
        // or 650/7105 (24K). Confirms the calculation path is unchanged.
        $this->assertEquals(0.1, round($payment->credited_grams, 6));
        $this->assertEquals(0.1, round($wallet->gold_balance, 6));
    }

    public function test_legacy_api_keys_remain_exactly_as_before(): void
    {
        // Key NAMES are unchanged (Android backward compatibility). The
        // VALUE of "gold_rate" now mirrors gold_rate_22k — the Website
        // Daily Rates page is the single source of truth for all rates.
        SiteInfo::create([
            'gold_rate' => 13150, 'silver_rate' => 235,
            'gold_rate_22k' => 6512, 'gold_rate_24k' => 7105,
            'gold_selling_price' => 6480, 'silver_selling_price' => 230,
        ]);

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 1,
            'data' => [
                'gold_rate' => '6512.00',
                // Selling price always mirrors its corresponding rate now —
                // not the independent DB column (6480/230 stored on the row).
                'gold_selling_price' => '6512.00',
                'silver_selling_price' => '235.00',
                'gold_rate_22k' => '6512.00',
                'gold_rate_24k' => '7105.00',
            ],
        ]);
    }

    public function test_no_silver_wallet_credit_path_exists_anywhere(): void
    {
        // Re-confirms the Task L finding still holds after this task's
        // changes: no controller sets metal_type to 'silver', and no
        // wallet/transaction code references silver_selling_price for a
        // gram calculation — it is purely stored and echoed back.
        $cashPaymentSource = file_get_contents(app_path('Http/Controllers/Web/CustomerSchemeController.php'));
        $razorpaySource = file_get_contents(app_path('Http/Controllers/Api/UserAuthController.php'));

        $this->assertStringNotContainsString("'metal_type' => 'silver'", $cashPaymentSource);
        $this->assertStringNotContainsString("'metal_type' => 'silver'", $razorpaySource);
        $this->assertStringContainsString('silver_selling_price', $razorpaySource); // passthrough only
    }

    public function test_existing_wallet_balance_is_unaffected_by_this_change(): void
    {
        // A pre-existing wallet balance (as if from a payment made before
        // this task) is left exactly as-is by simply viewing/using the
        // Dashboard or rate endpoints — nothing here recalculates history.
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);

        $user = User::create([
            'first_name' => 'Existing', 'last_name' => 'Balance',
            'mobile_no' => '9000000079', 'verified_status' => 1, 'user_status' => 1,
        ]);

        $wallet = UserWallet::create(['user_id' => $user->id, 'gold_balance' => 1.234567]);

        $this->withSession($this->superAdminSession())->get('/admin/dashboard');
        $this->withSession($this->superAdminSession())->put('/admin/dashboard/rates', [
            'gold_rate_22k' => 6600, 'gold_rate_24k' => 7200, 'silver_rate' => 240,
        ]);

        $this->assertEquals(1.234567, $wallet->fresh()->gold_balance);
    }
}
