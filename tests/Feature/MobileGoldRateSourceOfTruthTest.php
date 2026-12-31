<?php

namespace Tests\Feature;

use App\Models\SiteInfo;
use Tests\Concerns\CreatesIsolatedSiteInfoSchema;
use Tests\TestCase;

/**
 * Covers "Website Daily Rates page becomes the single source of truth for
 * Gold and Silver rates": gold_rate_22k drives the mobile API's legacy
 * gold_rate field, gold_rate_24k stays website-only, silver_rate stays
 * shared, and banner management (independent of all of this) keeps working
 * for both Admin and Super Admin.
 *
 * Uses CreatesIsolatedSiteInfoSchema (the same isolated SQLite schema
 * established for BannerPermissionTest) instead of RefreshDatabase: every
 * route exercised here (admin.auth, role:super_admin) checks only the
 * session, and every assertion only reads/writes `siteinfo` — see that
 * trait for why a real `artisan migrate` can never complete on SQLite in
 * this project, and why this isolated schema cannot affect any other test
 * class.
 */
class MobileGoldRateSourceOfTruthTest extends TestCase
{
    use CreatesIsolatedSiteInfoSchema;

    protected function adminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 2, 'name' => 'Plain Admin', 'email' => 'plain@sindhu.local', 'role' => 'admin'],
        ];
    }

    protected function superAdminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Super Admin', 'email' => 'srisindhu@gmail.com', 'role' => 'super_admin'],
        ];
    }

    /** 1. Updating the website 22K rate changes the API's mobile gold_rate. */
    public function test_updating_22k_rate_on_daily_rates_page_updates_mobile_gold_rate(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235]);

        $this->withSession($this->superAdminSession())
            ->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6600])
            ->assertRedirect();

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson(['data' => [
            'gold_rate' => '6600.00',
            'gold_rate_22k' => '6600.00',
        ]]);
    }

    /** 2. Updating the website 24K rate does not change mobile gold_rate. */
    public function test_updating_24k_rate_does_not_change_mobile_gold_rate(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_rate_22k' => 6600]);

        $this->withSession($this->superAdminSession())
            ->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7200])
            ->assertRedirect();

        $siteInfo = SiteInfo::first();
        $this->assertEquals(6600, $siteInfo->gold_rate_22k, 'gold_rate_22k must be untouched by a 24K update');
        $this->assertEquals(7200, $siteInfo->gold_rate_24k);

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson(['data' => [
            'gold_rate' => '6600.00',
            'gold_rate_24k' => '7200.00',
        ]]);
    }

    /** 3. Updating Silver Rate on the Daily Rates page changes the API's silver_rate. */
    public function test_updating_silver_rate_changes_api_silver_rate(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 100]);

        $this->withSession($this->superAdminSession())
            ->post('/admin/rates/silver', ['silver_rate' => 245])
            ->assertRedirect();

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson(['data' => ['silver_rate' => '245.00']]);
    }

    /** 4. Banner uploads and removals continue working independently of rates. */
    public function test_banner_removal_is_unaffected_by_and_does_not_affect_rates(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_rate_22k' => 6600,
            'gold_rate_24k' => 7200,
            'banner_image' => 'images/__test_fixture_gr_banner.png',
        ]);
        file_put_contents(public_path('images/__test_fixture_gr_banner.png'), 'fixture');

        try {
            $this->withSession($this->superAdminSession())
                ->put('/admin/dashboard/banners', ['remove_banner_image' => '1'])
                ->assertRedirect();

            $siteInfo = SiteInfo::first();
            $this->assertNull($siteInfo->banner_image);
            // Rates untouched by a banner-only update.
            $this->assertEquals(6600, $siteInfo->gold_rate_22k);
            $this->assertEquals(7200, $siteInfo->gold_rate_24k);
            $this->assertEquals(235, $siteInfo->silver_rate);
        } finally {
            @unlink(public_path('images/__test_fixture_gr_banner.png'));
        }
    }

    /** 5. Admin and Super Admin banner permissions remain correct. */
    public function test_admin_and_super_admin_can_both_upload_banners_but_only_super_admin_edits_rates(): void
    {
        $this->withSession($this->adminSession())
            ->put('/admin/dashboard/banners', [])
            ->assertStatus(302)
            ->assertSessionHasNoErrors();

        $this->withSession($this->superAdminSession())
            ->put('/admin/dashboard/banners', [])
            ->assertStatus(302)
            ->assertSessionHasNoErrors();

        // Rate-editing routes remain Super Admin only.
        $this->withSession($this->adminSession())
            ->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6600])
            ->assertStatus(403);
    }

    /** 6. Existing Android API response keys remain backward compatible. */
    public function test_android_api_response_keys_remain_backward_compatible(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_rate_22k' => 6600,
            'gold_rate_24k' => 7200,
            'gold_selling_price' => 6480,
            'silver_selling_price' => 230,
            'banner_image' => 'images/banner_image.png',
        ]);

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status', 'message',
            'data' => [
                'gold_rate', 'silver_rate', 'gold_selling_price', 'silver_selling_price',
                'banner_image', 'banner_image1', 'banner_image2', 'banner_image3',
                'updated_date',
                'gold_rate_22k', 'gold_rate_22k_updated_at',
                'gold_rate_24k', 'gold_rate_24k_updated_at',
                'silver_rate_updated_at',
            ],
        ]);
        $response->assertJson(['data' => [
            'banner_image' => url('images/banner_image.png'),
            'banner_image1' => '',
            'banner_image2' => '',
            'banner_image3' => '',
        ]]);
    }

    /**
     * Covers "Gold Rate and Gold Selling Price must always return the same
     * value; Silver Rate and Silver Selling Price must always return the
     * same value" — using the task's own worked example (Gold 22K =
     * 11570.00, Silver = 180.00), with the DB's own, independent
     * gold_selling_price/silver_selling_price columns deliberately set to
     * different values, to prove the API ignores them entirely.
     */
    public function test_selling_price_fields_always_mirror_their_rate_not_the_db_column(): void
    {
        SiteInfo::create([
            'gold_rate' => 9999,
            'silver_rate' => 180,
            'gold_rate_22k' => 11570,
            'gold_rate_24k' => 12600,
            // Deliberately different from the rates, to prove the API
            // response never reads these columns anymore.
            'gold_selling_price' => 7777,
            'silver_selling_price' => 8888,
        ]);

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson(['data' => [
            'gold_rate' => '11570.00',
            'gold_selling_price' => '11570.00',
            'silver_rate' => '180.00',
            'silver_selling_price' => '180.00',
        ]]);
    }

    /** Selling-price fields are never null, even with no selling-price configuration at all. */
    public function test_selling_price_fields_are_never_null_even_when_never_configured(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'silver_rate' => 235,
            'gold_rate_22k' => 6600,
            // gold_selling_price / silver_selling_price never set at all.
        ]);

        $response = $this->getJson('/api/gold-rate');

        $response->assertStatus(200);
        $response->assertJson(['data' => [
            'gold_rate' => '6600.00',
            'gold_selling_price' => '6600.00',
            'silver_rate' => '235.00',
            'silver_selling_price' => '235.00',
        ]]);

        $data = $response->json('data');
        $this->assertNotNull($data['gold_selling_price']);
        $this->assertNotNull($data['silver_selling_price']);
    }

    /** Updating 22K on the Daily Rates page keeps gold_selling_price in lockstep automatically. */
    public function test_updating_22k_rate_keeps_gold_selling_price_in_sync_without_separate_config(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235]);

        $this->withSession($this->superAdminSession())
            ->post('/admin/rates/gold-22k', ['gold_rate_22k' => 11570])
            ->assertRedirect();

        // The DB's own gold_selling_price column was never written to.
        $this->assertNull(SiteInfo::first()->gold_selling_price);

        $response = $this->getJson('/api/gold-rate');
        $response->assertJson(['data' => [
            'gold_rate' => '11570.00',
            'gold_selling_price' => '11570.00',
        ]]);
    }
}
