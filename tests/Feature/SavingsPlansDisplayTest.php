<?php

namespace Tests\Feature;

use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class SavingsPlansDisplayTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        \DB::table('schemes')->insert([
            'plan_name' => 'Golden Future Plan',
            'scheme_type' => 'Saving',
            'exchange_type' => null,
            'saving_frequency' => 'Monthly',
            'min_amount' => 1000,
            'max_amount' => 5000,
            'min_gold' => null,
            'max_gold' => null,
            'plan_tenure' => 12,
            'plan_tenure_unit' => 'Months',
            'max_tenure' => null,
            'bonus_applicable' => 'Yes',
            'bonus_type' => 'Gift',
            'gift_description' => null,
            'bonus_value' => null,
            'output_type' => 'Gold',
            'early_exit_allowed' => 'No',
            'lock_in_period' => 6,
            'plan_status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_play_store_badge_appears_when_url_configured(): void
    {
        SiteInfo::create([
            'gold_rate' => 100,
            'silver_rate' => 10,
            'playstore_url' => 'https://play.google.com/store/apps/details?id=com.srisindhu.app',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('class="plan-playstore-badge"', false);
        $response->assertSee('https://play.google.com/store/apps/details?id=com.srisindhu.app', false);
    }

    public function test_play_store_badge_links_to_configured_url(): void
    {
        SiteInfo::create([
            'gold_rate' => 100,
            'silver_rate' => 10,
            'playstore_url' => 'https://play.google.com/store/apps/details?id=com.example.unique123',
        ]);

        $response = $this->get('/');
        $content = $response->getContent();

        $this->assertStringContainsString(
            'href="https://play.google.com/store/apps/details?id=com.example.unique123"',
            $content
        );
    }

    public function test_play_store_badge_hides_gracefully_when_url_empty(): void
    {
        SiteInfo::create([
            'gold_rate' => 100,
            'silver_rate' => 10,
            'playstore_url' => null,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('class="plan-playstore-badge"', false);
        // The plan itself must still render even with no store link.
        $response->assertSee('Golden Future Plan');
    }

    public function test_no_apple_app_store_badge_inside_savings_plans_section(): void
    {
        SiteInfo::create([
            'gold_rate' => 100,
            'silver_rate' => 10,
            'playstore_url' => 'https://play.google.com/store/apps/details?id=com.srisindhu.app',
            'appstore_url' => null,
        ]);

        $response = $this->get('/');
        $content = $response->getContent();

        // Isolate the Savings Plans section and confirm no Apple references
        // leak into it (the #app section/footer may show one elsewhere, but
        // not here, and in this scenario appstore_url is unset anyway).
        $start = strpos($content, 'id="plans"');
        $end = strpos($content, '</section>', $start);
        $plansSectionHtml = substr($content, $start, $end - $start);

        $this->assertStringNotContainsString('App Store', $plansSectionHtml);
        $this->assertStringNotContainsString('appstore_url', $plansSectionHtml);
    }

    public function test_plan_name_and_description_are_dynamic_not_hardcoded(): void
    {
        SiteInfo::create(['gold_rate' => 100, 'silver_rate' => 10]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Golden Future Plan');
        $response->assertSee('monthly savings plan with gold payout', false);
    }
}
