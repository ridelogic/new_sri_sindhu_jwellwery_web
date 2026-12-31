<?php

namespace Tests\Feature;

use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class GoldRateTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        // 'siteinfo' is covered by its own migration
        // (2026_12_23_000002_create_siteinfo_table.php).
        $this->createLegacyTables();
    }

    protected function adminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => [
                'id' => 1,
                'name' => 'Super Admin',
                'email' => 'srisindhu@gmail.com',
                'role' => 'super_admin',
            ],
        ];
    }

    public function test_guest_is_redirected_from_rates_admin_page(): void
    {
        $response = $this->get('/admin/rates');

        $response->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_can_view_rates_page(): void
    {
        $response = $this->withSession($this->adminSession())->get('/admin/rates');

        $response->assertStatus(200);
        $response->assertSee('Gold 22K Rate');
        $response->assertSee('Gold 24K Rate');
        $response->assertSee('Silver Rate');
        $response->assertSee('Not Updated');
    }

    public function test_admin_can_update_gold_22k_independently(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/rates/gold-22k', [
            'gold_rate_22k' => 6500,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $siteInfo = SiteInfo::first();

        $this->assertEquals(6500, $siteInfo->gold_rate_22k);
        $this->assertNotNull($siteInfo->gold_rate_22k_updated_at);
    }

    public function test_admin_can_update_gold_24k_independently(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/rates/gold-24k', [
            'gold_rate_24k' => 7100,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $siteInfo = SiteInfo::first();

        $this->assertEquals(7100, $siteInfo->gold_rate_24k);
        $this->assertNotNull($siteInfo->gold_rate_24k_updated_at);
    }

    public function test_admin_can_update_silver_rate_independently(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/rates/silver', [
            'silver_rate' => 240,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $siteInfo = SiteInfo::first();

        $this->assertEquals(240, $siteInfo->silver_rate);
        $this->assertNotNull($siteInfo->silver_rate_updated_at);
    }

    public function test_updating_one_rate_does_not_change_the_others(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6500]);
        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7100]);
        $this->withSession($session)->post('/admin/rates/silver', ['silver_rate' => 235]);

        // Re-update just the 22K rate.
        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6600]);

        $siteInfo = SiteInfo::first();

        $this->assertEquals(6600, $siteInfo->gold_rate_22k);
        $this->assertEquals(7100, $siteInfo->gold_rate_24k);
        $this->assertEquals(235, $siteInfo->silver_rate);
    }

    public function test_invalid_gold_22k_value_is_rejected(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/rates/gold-22k', [
            'gold_rate_22k' => -5,
        ]);

        $response->assertSessionHasErrors(['gold_rate_22k']);
    }

    public function test_invalid_gold_24k_value_is_rejected(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/rates/gold-24k', [
            'gold_rate_24k' => 0,
        ]);

        $response->assertSessionHasErrors(['gold_rate_24k']);
    }

    public function test_invalid_silver_rate_value_is_rejected(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/rates/silver', [
            'silver_rate' => 0,
        ]);

        $response->assertSessionHasErrors(['silver_rate']);
    }

    public function test_header_rate_bar_shows_dash_when_no_rate_entered(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Gold 22K', false);
        $response->assertSee('Gold 24K', false);
        $response->assertSee('&mdash;', false);
    }

    public function test_header_rate_bar_reflects_latest_saved_rates(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6500]);
        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7100]);
        $this->withSession($session)->post('/admin/rates/silver', ['silver_rate' => 235]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('6,500.00');
        $response->assertSee('7,100.00');
        $response->assertSee('235.00');
        $response->assertSee('Last Updated:');
    }

    public function test_old_duplicated_homepage_rate_section_is_removed(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('id="gold-rate"', false);
        $response->assertDontSee('Rate History');
    }

    public function test_mobile_gold_rate_api_mirrors_22k_once_it_is_set(): void
    {
        // The Website Daily Rates page is the single source of truth: once
        // gold_rate_22k is set, the mobile API's legacy "gold_rate" key
        // mirrors it automatically — no separate mobile-only entry.
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_rate_22k' => 6500,
            'gold_rate_24k' => 7100,
            'gold_selling_price' => 13200,
            'silver_selling_price' => 240,
        ]);

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 1,
            'data' => [
                'gold_rate' => '6500.00',
                'silver_rate' => '235.00',
                // Selling price always mirrors its corresponding rate now —
                // not the independent DB column (13200/240 stored on the row).
                'gold_selling_price' => '6500.00',
                'silver_selling_price' => '235.00',
            ],
        ]);
    }

    public function test_mobile_gold_rate_api_falls_back_to_legacy_value_when_22k_never_set(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235]);

        $response = $this->getJson('/api/gold-rate');

        $response->assertJson(['data' => ['gold_rate' => '13150.00']]);
    }

    public function test_updating_22k_updates_mobile_gold_rate_but_24k_does_not(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_selling_price' => 13200,
            'silver_selling_price' => 240,
        ]);

        $session = $this->adminSession();
        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6600]);
        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7200]);

        $siteInfo = SiteInfo::first();

        $this->assertEquals(6600, $siteInfo->gold_rate_22k);
        $this->assertEquals(7200, $siteInfo->gold_rate_24k);
        // The legacy gold_rate DB column itself is still never written by
        // either admin form — only the API's read-side mapping changed.
        $this->assertEquals(13150, $siteInfo->gold_rate);
        $this->assertEquals(13200, $siteInfo->gold_selling_price);
        $this->assertEquals(240, $siteInfo->silver_selling_price);

        $response = $this->getJson('/api/gold-rate');
        $response->assertJson(['data' => [
            // Mirrors 22K, not 24K and not the frozen legacy column.
            'gold_rate' => '6600.00',
            'gold_rate_22k' => '6600.00',
            'gold_rate_24k' => '7200.00',
        ]]);
    }
}
