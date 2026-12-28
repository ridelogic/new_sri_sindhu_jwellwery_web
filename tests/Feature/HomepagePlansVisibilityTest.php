<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Covers "Fix Homepage to Display All Active Savings and Exchange Plans":
 * the homepage now shows every Active plan regardless of scheme_type or
 * whether its name contains "test" — only plan_status controls visibility.
 */
class HomepagePlansVisibilityTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        SiteInfo::create(['gold_rate' => 100, 'silver_rate' => 10]);
    }

    protected function makeScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'Sample Plan',
            'scheme_type' => 'Saving',
            'saving_frequency' => 'Monthly',
            'min_amount' => 1000,
            'max_amount' => 5000,
            'plan_tenure' => 12,
            'plan_tenure_unit' => 'Months',
            'max_tenure' => 12,
            'output_type' => 'Gold',
            'early_exit_allowed' => 'No',
            'plan_status' => 'Active',
        ], $overrides)));
    }

    public function test_all_four_named_plans_from_the_investigation_appear_on_the_homepage(): void
    {
        $this->makeScheme(['plan_name' => 'THANGAMAGAL', 'scheme_type' => 'Saving']);
        $this->makeScheme(['plan_name' => 'SRI LAKSHMI', 'scheme_type' => 'Saving']);
        $this->makeScheme(['plan_name' => 'Test plan 3', 'scheme_type' => 'Saving', 'min_amount' => 10, 'max_amount' => 20]);
        $this->makeScheme([
            'plan_name' => 'Thangamalamdmdm', 'scheme_type' => 'Exchange', 'exchange_type' => 'Gold',
            'min_amount' => null, 'max_amount' => null, 'min_gold' => 4, 'max_gold' => 44,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('THANGAMAGAL');
        $response->assertSee('SRI LAKSHMI');
        $response->assertSee('Test plan 3');
        $response->assertSee('Thangamalamdmdm');
    }

    public function test_a_plan_with_test_in_its_name_is_no_longer_excluded(): void
    {
        $this->makeScheme(['plan_name' => 'My Test Plan', 'scheme_type' => 'Saving']);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('My Test Plan');
    }

    public function test_an_exchange_plan_is_no_longer_excluded(): void
    {
        $this->makeScheme([
            'plan_name' => 'Exchange Only Plan', 'scheme_type' => 'Exchange', 'exchange_type' => 'Gold',
            'min_amount' => null, 'max_amount' => null, 'min_gold' => 2, 'max_gold' => 50,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Exchange Only Plan');
    }

    public function test_newly_created_active_exchange_plan_appears_after_homepage_refresh(): void
    {
        // Simulates the exact scenario from the investigation: a brand new
        // Exchange plan, created after the homepage was first loaded, must
        // appear on the very next refresh with no caching/stale-data gap.
        $before = $this->get('/');
        $before->assertDontSee('Freshly Added Exchange Plan');

        $this->makeScheme([
            'plan_name' => 'Freshly Added Exchange Plan', 'scheme_type' => 'Exchange', 'exchange_type' => 'Gold',
            'min_amount' => null, 'max_amount' => null, 'min_gold' => 5, 'max_gold' => 60,
        ]);

        $after = $this->get('/');
        $after->assertStatus(200);
        $after->assertSee('Freshly Added Exchange Plan');
    }

    public function test_inactive_plan_does_not_appear(): void
    {
        $this->makeScheme(['plan_name' => 'Hidden Inactive Plan', 'plan_status' => 'Inactive']);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertDontSee('Hidden Inactive Plan');
    }

    public function test_exchange_plan_shows_gold_gram_range_not_rupee_amount(): void
    {
        $this->makeScheme([
            'plan_name' => 'Gram Range Plan', 'scheme_type' => 'Exchange', 'exchange_type' => 'Gold',
            'min_amount' => null, 'max_amount' => null, 'min_gold' => 4, 'max_gold' => 44,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Gold Weight Range');
        $response->assertSee('4.00g');
        $response->assertSee('44.00g');
        $response->assertDontSee('&#8377;0', false);
        $response->assertDontSee('₹0 – ₹0', false);
    }

    public function test_exchange_plan_with_null_gold_weight_does_not_show_rupee_zero(): void
    {
        $this->makeScheme([
            'plan_name' => 'No Weight Set Plan', 'scheme_type' => 'Exchange', 'exchange_type' => 'Gold',
            'min_amount' => null, 'max_amount' => null, 'min_gold' => null, 'max_gold' => null,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Gold Weight Range');
        $response->assertSee('0.00g');
        $response->assertDontSee('&#8377;0', false);
    }

    public function test_saving_plan_still_shows_rupee_amount_range_as_before(): void
    {
        $this->makeScheme(['plan_name' => 'Rupee Range Plan', 'scheme_type' => 'Saving', 'min_amount' => 500, 'max_amount' => 25000]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Savings Range');
        $response->assertSee('500');
        $response->assertSee('25,000');
    }

    public function test_homepage_has_no_fixed_limit_on_plan_count(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->makeScheme(['plan_name' => "Bulk Plan {$i}"]);
        }

        $response = $this->get('/');

        $response->assertStatus(200);
        for ($i = 1; $i <= 7; $i++) {
            $response->assertSee("Bulk Plan {$i}");
        }
    }
}
