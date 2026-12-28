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
 * Covers the Gold Selling Price audit: gold_selling_price is the only field
 * that actually calculates credited grams for cash and Razorpay payments.
 * These tests confirm that when it is missing/invalid, no payment is ever
 * silently processed with a guessed rate, money is never captured before
 * the rate is confirmed usable, and the admin gets a clear explanation
 * instead of a generic error.
 */
class GoldSellingPriceGuardTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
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

    public function test_cash_payment_is_blocked_with_clear_message_when_gold_selling_price_is_null(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80]); // selling price left null

        $scheme = $this->makeActiveSavingScheme();
        [, $userScheme] = $this->makeEnrolledUser($scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 500,
            'idempotency_key' => 'guard-null-selling-price',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString(
            'Gold selling price is not configured',
            session('error')
        );
        $this->assertStringNotContainsString('Something went wrong', session('error'));

        $this->assertSame(0, SchemePayment::count());
        $this->assertSame(0, UserWallet::count());
        $this->assertEquals(0, $userScheme->fresh()->installments_paid);
    }

    public function test_cash_payment_is_blocked_when_gold_selling_price_is_zero(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 0]);

        $scheme = $this->makeActiveSavingScheme();
        [, $userScheme] = $this->makeEnrolledUser($scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 500,
            'idempotency_key' => 'guard-zero-selling-price',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Gold selling price is not configured', session('error'));
        $this->assertSame(0, SchemePayment::count());
    }

    public function test_razorpay_order_creation_is_blocked_when_gold_selling_price_missing(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80]); // selling price left null

        $scheme = $this->makeActiveSavingScheme();
        [$user, $userScheme] = $this->makeEnrolledUser($scheme);

        $response = $this->postJson('/api/razorpay/order', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'amount' => 500,
        ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => 0]);
        $this->assertStringContainsString(
            'Gold selling price is not configured',
            $response->json('message')
        );

        // No order/payment row is created and no gateway call is attempted —
        // money must never be captured before the rate is confirmed usable.
        $this->assertSame(0, SchemePayment::count());
    }

    public function test_razorpay_installment_order_creation_is_blocked_when_gold_selling_price_missing(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 0]);

        $scheme = $this->makeActiveSavingScheme();
        [$user, $userScheme] = $this->makeEnrolledUser($scheme);

        $response = $this->postJson('/api/razorpay/createorderid', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'amount' => 500,
        ]);

        $response->assertStatus(400);
        $response->assertJson(['status' => 0]);
        $this->assertStringContainsString(
            'Gold selling price is not configured',
            $response->json('message')
        );
        $this->assertSame(0, SchemePayment::count());
    }

    public function test_dashboard_shows_warning_when_gold_selling_price_missing(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80]);

        $response = $this->withSession($this->adminSession())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Gold Selling Price is not set');
    }

    public function test_dashboard_does_not_show_warning_when_gold_selling_price_configured(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);

        $response = $this->withSession($this->adminSession())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertDontSee('Gold Selling Price is not set');
    }

    public function test_dashboard_no_longer_exposes_an_editable_gold_selling_price_field(): void
    {
        // Following "Remove Separate Mobile and Selling Rate Settings": the
        // Wallet-Credit Selling Price card was removed from the Dashboard UI
        // pending a business decision on which gold purity it should apply
        // to (see RateArchitectureReviewTest). The warning still explains
        // why payments are blocked, but no longer points at a Dashboard field.
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80]);

        $response = $this->withSession($this->adminSession('super_admin'))->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Gold Selling Price is not set');
        $response->assertSee('not editable from this Dashboard right now');
        $response->assertDontSee('Update Selling Price');
        $response->assertDontSee('Wallet-Credit Selling Price');
    }

    public function test_cash_payment_form_warns_and_disables_submit_when_gold_selling_price_missing(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80]);

        $response = $this->withSession($this->adminSession())->get('/admin/customers/cash-payment');

        $response->assertOk();
        $response->assertSee('Gold Selling Price is not configured');
        $response->assertSee('submitPaymentBtn" disabled', false);
    }

    public function test_cash_payment_form_does_not_warn_when_gold_selling_price_configured(): void
    {
        SiteInfo::create(['gold_rate' => 6500, 'silver_rate' => 80, 'gold_selling_price' => 6500]);

        $response = $this->withSession($this->adminSession())->get('/admin/customers/cash-payment');

        $response->assertOk();
        $response->assertDontSee('Gold Selling Price is not configured');
    }
}
