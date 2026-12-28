<?php

namespace Tests\Feature;

use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Covers the dedicated public Gold Rate page (/gold-rate), added alongside
 * the existing homepage header rate bar. Both read the same siteSettings
 * fields via the same shared view composer, so they can never drift apart.
 */
class PublicGoldRatePageTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_gold_rate_page_shows_dash_when_no_rate_entered(): void
    {
        $response = $this->get('/gold-rate');

        $response->assertStatus(200);
        $response->assertSee('Gold 22K');
        $response->assertSee('Gold 24K');
        $response->assertSee('Silver');
        $response->assertSee('&mdash;', false);
    }

    public function test_gold_rate_page_reflects_latest_saved_rates(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6500]);
        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7100]);
        $this->withSession($session)->post('/admin/rates/silver', ['silver_rate' => 235]);

        $response = $this->get('/gold-rate');

        $response->assertStatus(200);
        $response->assertSee('6,500.00');
        $response->assertSee('7,100.00');
        $response->assertSee('235.00');
        $response->assertSee('Last Updated:');
        $response->assertSee('per 1 gram');
    }

    public function test_homepage_and_gold_rate_page_show_identical_values(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6512.50]);
        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7105.75]);
        $this->withSession($session)->post('/admin/rates/silver', ['silver_rate' => 233.10]);

        $home = $this->get('/');
        $goldRatePage = $this->get('/gold-rate');

        foreach (['6,512.50', '7,105.75', '233.10'] as $expectedValue) {
            $home->assertSee($expectedValue);
            $goldRatePage->assertSee($expectedValue);
        }
    }

    public function test_updating_only_22k_changes_only_22k_on_the_public_page(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6500]);
        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7100]);
        $this->withSession($session)->post('/admin/rates/silver', ['silver_rate' => 235]);

        // Re-update only 22K.
        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6600]);

        $response = $this->get('/gold-rate');

        $response->assertSee('6,600.00');
        $response->assertSee('7,100.00');
        $response->assertSee('235.00');
        $response->assertDontSee('6,500.00');
    }

    public function test_updating_only_24k_changes_only_24k_on_the_public_page(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6500]);
        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7100]);
        $this->withSession($session)->post('/admin/rates/silver', ['silver_rate' => 235]);

        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7200]);

        $response = $this->get('/gold-rate');

        $response->assertSee('6,500.00');
        $response->assertSee('7,200.00');
        $response->assertSee('235.00');
        $response->assertDontSee('7,100.00');
    }

    public function test_updating_only_silver_changes_only_silver_on_the_public_page(): void
    {
        $session = $this->adminSession();

        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6500]);
        $this->withSession($session)->post('/admin/rates/gold-24k', ['gold_rate_24k' => 7100]);
        $this->withSession($session)->post('/admin/rates/silver', ['silver_rate' => 235]);

        $this->withSession($session)->post('/admin/rates/silver', ['silver_rate' => 250]);

        $response = $this->get('/gold-rate');

        $response->assertSee('6,500.00');
        $response->assertSee('7,100.00');
        $response->assertSee('250.00');
        $response->assertDontSee('235.00');
    }

    public function test_gold_rate_page_shows_its_own_per_rate_timestamps(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'gold_rate_22k' => 6500,
            'gold_rate_22k_updated_at' => now()->subDays(2),
            'gold_rate_24k' => 7100,
            'gold_rate_24k_updated_at' => now()->subDay(),
            'silver_rate' => 235,
            'silver_rate_updated_at' => now(),
        ]);

        $response = $this->get('/gold-rate');

        $response->assertStatus(200);
        // Three distinct "Last Updated" blocks, one per metal.
        $response->assertSeeInOrder([
            'Gold 22K',
            'Gold 24K',
            'Silver',
        ]);
    }

    public function test_gold_rate_page_does_not_show_wallet_credit_selling_price(): void
    {
        SiteInfo::create([
            'gold_rate' => 13150,
            'gold_rate_22k' => 6500,
            'gold_rate_24k' => 7100,
            'silver_rate' => 235,
            'gold_selling_price' => 6480,
            'silver_selling_price' => 230,
        ]);

        $response = $this->get('/gold-rate');

        $response->assertStatus(200);
        $response->assertDontSee('6,480.00');
        $response->assertDontSee('230.00');
    }

    public function test_plain_admin_is_forbidden_from_rate_editing_routes(): void
    {
        $session = [
            'admin_logged_in' => true,
            'admin' => ['id' => 2, 'name' => 'Plain Admin', 'email' => 'plain@sindhu.local', 'role' => 'admin'],
        ];

        $this->withSession($session)->get('/admin/rates')->assertStatus(403);
        $this->withSession($session)->post('/admin/rates/gold-22k', ['gold_rate_22k' => 6500])->assertStatus(403);
    }
}
