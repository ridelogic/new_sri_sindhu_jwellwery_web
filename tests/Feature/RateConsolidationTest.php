<?php

namespace Tests\Feature;

use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Covers the "Consolidate All Public Rates in Mobile App Rates & Banner" task:
 * the Dashboard's rate form now saves only gold_rate_22k/gold_rate_24k/silver_rate
 * (the same single source of truth as the website and mobile API), banner/logo
 * images save independently, and the wallet-credit selling price lives in its
 * own separate form/route — none of the three can touch another.
 */
class RateConsolidationTest extends TestCase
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

    protected function plainAdminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 2, 'name' => 'Plain Admin', 'email' => 'plain@sindhu.local', 'role' => 'admin'],
        ];
    }

    public function test_dashboard_rates_form_saves_all_three_public_rates(): void
    {
        $response = $this->withSession($this->superAdminSession())->put('/admin/dashboard/rates', [
            'gold_rate_22k' => 6512,
            'gold_rate_24k' => 7105,
            'silver_rate' => 235,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $siteInfo = SiteInfo::first();

        $this->assertEquals(6512, $siteInfo->gold_rate_22k);
        $this->assertEquals(7105, $siteInfo->gold_rate_24k);
        $this->assertEquals(235, $siteInfo->silver_rate);
        $this->assertNotNull($siteInfo->gold_rate_22k_updated_at);
        $this->assertNotNull($siteInfo->gold_rate_24k_updated_at);
        $this->assertNotNull($siteInfo->silver_rate_updated_at);
    }

    public function test_dashboard_rates_form_validation_rejects_zero_or_missing_values(): void
    {
        $response = $this->withSession($this->superAdminSession())->put('/admin/dashboard/rates', [
            'gold_rate_22k' => 0,
            'gold_rate_24k' => 7105,
            'silver_rate' => 235,
        ]);

        $response->assertSessionHasErrors(['gold_rate_22k']);
        $this->assertNull(SiteInfo::first());
    }

    public function test_updating_rates_does_not_touch_wallet_credit_selling_price(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 100,
            'gold_selling_price' => 6480,
            'silver_selling_price' => 230,
        ]);

        $this->withSession($this->superAdminSession())->put('/admin/dashboard/rates', [
            'gold_rate_22k' => 6512,
            'gold_rate_24k' => 7105,
            'silver_rate' => 235,
        ]);

        $siteInfo = SiteInfo::first();

        $this->assertEquals(6480, $siteInfo->gold_selling_price);
        $this->assertEquals(230, $siteInfo->silver_selling_price);
        // Legacy single mobile rate is untouched by the new rates form too.
        $this->assertEquals(13150, $siteInfo->gold_rate);
    }

    public function test_selling_price_form_saves_independently_of_public_rates(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_rate_22k' => 6512,
            'gold_rate_24k' => 7105,
        ]);

        $response = $this->withSession($this->superAdminSession())->put('/admin/dashboard/selling-price', [
            'gold_selling_price' => 6480,
            'silver_selling_price' => 230,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $siteInfo = SiteInfo::first();

        $this->assertEquals(6480, $siteInfo->gold_selling_price);
        $this->assertEquals(230, $siteInfo->silver_selling_price);
        // Public rates untouched.
        $this->assertEquals(6512, $siteInfo->gold_rate_22k);
        $this->assertEquals(7105, $siteInfo->gold_rate_24k);
        $this->assertEquals(235, $siteInfo->silver_rate);
    }

    public function test_banner_image_form_no_longer_requires_rate_fields(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_rate_22k' => 6512,
            'gold_rate_24k' => 7105,
        ]);

        // No gold_rate/silver_rate/rate fields sent at all — just a PUT with
        // no files, simulating a request that touches only the banner form.
        $response = $this->withSession($this->superAdminSession())->put('/admin/dashboard/siteinfo', []);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $siteInfo = SiteInfo::first();

        // Nothing was touched or wiped.
        $this->assertEquals(6512, $siteInfo->gold_rate_22k);
        $this->assertEquals(7105, $siteInfo->gold_rate_24k);
        $this->assertEquals(235, $siteInfo->silver_rate);
    }

    public function test_plain_admin_cannot_update_public_rates_or_selling_price(): void
    {
        $session = $this->plainAdminSession();

        $this->withSession($session)->put('/admin/dashboard/rates', [
            'gold_rate_22k' => 6512,
            'gold_rate_24k' => 7105,
            'silver_rate' => 235,
        ])->assertStatus(403);

        $this->withSession($session)->put('/admin/dashboard/selling-price', [
            'gold_selling_price' => 6480,
        ])->assertStatus(403);

        $this->assertNull(SiteInfo::first());
    }

    public function test_super_admin_can_update_public_rates(): void
    {
        $this->withSession($this->superAdminSession())->put('/admin/dashboard/rates', [
            'gold_rate_22k' => 6512,
            'gold_rate_24k' => 7105,
            'silver_rate' => 235,
        ])->assertRedirect();

        $this->assertNotNull(SiteInfo::first()->gold_rate_22k);
    }

    public function test_mobile_rate_api_returns_new_22k_24k_keys_alongside_legacy_keys(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_rate_22k' => 6512,
            'gold_rate_22k_updated_at' => now(),
            'gold_rate_24k' => 7105,
            'gold_rate_24k_updated_at' => now(),
            'gold_selling_price' => 6480,
            'silver_selling_price' => 230,
        ]);

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 1,
            'data' => [
                // Legacy key NAMES, unchanged. gold_rate's VALUE now mirrors
                // gold_rate_22k (the Website Daily Rates page is the single
                // source of truth), so it is 6512.00, not the frozen 13150.
                'gold_rate' => '6512.00',
                'silver_rate' => '235.00',
                // Selling price always mirrors its corresponding rate now —
                // not the independent DB column (6480/230 stored on the row).
                'gold_selling_price' => '6512.00',
                'silver_selling_price' => '235.00',
                // New keys.
                'gold_rate_22k' => '6512.00',
                'gold_rate_24k' => '7105.00',
            ],
        ]);
        $response->assertJsonStructure([
            'data' => ['gold_rate_22k_updated_at', 'gold_rate_24k_updated_at', 'silver_rate_updated_at'],
        ]);
    }

    public function test_mobile_rate_api_22k_24k_values_match_website_after_dashboard_update(): void
    {
        $this->withSession($this->superAdminSession())->put('/admin/dashboard/rates', [
            'gold_rate_22k' => 6600,
            'gold_rate_24k' => 7200,
            'silver_rate' => 240,
        ]);

        $apiResponse = $this->getJson('/api/gold-rate');
        $homeResponse = $this->get('/');
        $goldRatePageResponse = $this->get('/gold-rate');

        $apiResponse->assertJson(['data' => [
            'gold_rate_22k' => '6600.00',
            'gold_rate_24k' => '7200.00',
            'silver_rate' => '240.00',
        ]]);
        $homeResponse->assertSee('6,600.00');
        $homeResponse->assertSee('7,200.00');
        $homeResponse->assertSee('240.00');
        $goldRatePageResponse->assertSee('6,600.00');
        $goldRatePageResponse->assertSee('7,200.00');
        $goldRatePageResponse->assertSee('240.00');
    }

    public function test_payment_calculation_still_uses_only_gold_selling_price(): void
    {
        // A full gold-selling-price guard + payment flow regression check,
        // confirming this task's UI/API changes left payment math untouched.
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_rate_22k' => 6512,
            'gold_rate_24k' => 7105,
            'gold_selling_price' => 6500,
        ]);

        $user = \App\Models\User::create([
            'first_name' => 'Rate', 'last_name' => 'Consolidation',
            'mobile_no' => '9000000099', 'verified_status' => 1, 'user_status' => 1,
        ]);

        $scheme = \App\Models\Scheme::unguarded(fn () => \App\Models\Scheme::create([
            'plan_name' => 'Consolidation Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Monthly',
            'min_amount' => 500, 'max_amount' => 50000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ]));

        $userScheme = \App\Models\UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 500,
            'saving_frequency' => 'Monthly', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $this->withSession($this->superAdminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 650,
            'idempotency_key' => 'rate-consolidation-payment-calc',
        ]);

        $payment = \App\Models\SchemePayment::first();

        $this->assertNotNull($payment);
        $this->assertEquals(0.1, round($payment->credited_grams, 6));
    }
}
