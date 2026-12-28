<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\SchemePayment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 16 — Header quick actions (+ Add Customer, + Add Payment) and the
 * unified Add Payment screen that replaces the separate Cash/UPI entry
 * screens for staff. Both header buttons and the unified form reuse the
 * existing customers.create / payByShop / upiPaymentStore routes and
 * controller logic untouched — no payment or gold-credit logic is
 * duplicated here.
 */
class Phase16UnifiedPaymentAndHeaderActionsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();

        Schema::dropIfExists('schemes');
        Schema::create('schemes', function (Blueprint $table) {
            $table->id();
            $table->string('plan_name');
            $table->enum('scheme_type', ['Saving', 'Exchange'])->default('Saving');
            $table->enum('exchange_type', ['Gold', 'Amount', 'Both'])->nullable();
            $table->enum('saving_frequency', ['Daily', 'Weekly', 'Monthly'])->default('Daily');
            $table->decimal('min_amount', 12, 2)->nullable();
            $table->decimal('max_amount', 12, 2)->nullable();
            $table->decimal('min_gold', 10, 3)->nullable();
            $table->decimal('max_gold', 10, 3)->nullable();
            $table->unsignedInteger('plan_tenure')->nullable()->default(6);
            $table->enum('plan_tenure_unit', ['Days', 'Weeks', 'Months', 'Years', 'Unlimited'])->default('Months');
            $table->unsignedInteger('max_tenure')->nullable();
            $table->enum('bonus_applicable', ['Yes', 'No'])->default('No');
            $table->enum('bonus_type', ['Gift', 'Discount on Wastage', 'Both', 'None'])->default('None');
            $table->string('gift_description')->nullable();
            $table->decimal('bonus_value', 12, 2)->nullable();
            $table->string('output_type', 20);
            $table->enum('early_exit_allowed', ['Yes', 'No'])->nullable();
            $table->unsignedInteger('lock_in_period')->nullable();
            $table->enum('plan_status', ['Active', 'Inactive'])->default('Active');
            $table->timestamps();
        });
    }

    protected function adminSession(string $role = 'admin'): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Admin', 'email' => 'admin@sindhu.local', 'role' => $role],
        ];
    }

    protected function makeSavingScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'Unified Form Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Daily',
            'min_amount' => 500, 'max_amount' => 100000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ], $overrides)));
    }

    protected function makeUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Test', 'last_name' => 'User',
            'mobile_no' => '9' . random_int(100000000, 999999999),
            'verified_status' => 1, 'user_status' => 1,
        ], $overrides));
    }

    protected function makeEnrollment(User $user, Scheme $scheme, array $overrides = []): UserScheme
    {
        return UserScheme::create(array_merge([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => $scheme->min_amount,
            'saving_frequency' => 'Daily', 'plan_tenure' => $scheme->plan_tenure, 'plan_tenure_unit' => $scheme->plan_tenure_unit,
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ], $overrides));
    }

    // -----------------------------------------------------------------
    // Header quick actions
    // -----------------------------------------------------------------

    public function test_header_shows_add_customer_and_add_payment_buttons(): void
    {
        $response = $this->withSession($this->adminSession())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Add Customer');
        $response->assertSee('Add Payment');
        $response->assertSee(route('admin.customers.create'), false);
        $response->assertSee(route('admin.payments.add.form'), false);
    }

    public function test_add_customer_button_target_opens_existing_add_customer_page(): void
    {
        $response = $this->withSession($this->adminSession())->get(route('admin.customers.create'));

        $response->assertOk();
    }

    public function test_add_payment_button_target_opens_unified_form(): void
    {
        $response = $this->withSession($this->adminSession())->get(route('admin.payments.add.form'));

        $response->assertOk();
        $response->assertSee('Add Payment');
        $response->assertSee('Payment Method');
    }

    public function test_sidebar_no_longer_shows_separate_cash_and_upi_entry_links(): void
    {
        $response = $this->withSession($this->adminSession())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertDontSee('Cash Payment Entry');
        $response->assertDontSee('UPI Payment Entry');
        $response->assertSee('Add Payment');
        $response->assertSee('UPI Verification');
        // Unrelated sidebar items are untouched.
        $response->assertSee('Scheme Management');
        $response->assertSee('Website Settings');
        $response->assertSee('Customer Schemes List');
    }

    // -----------------------------------------------------------------
    // Unified form pre-selection
    // -----------------------------------------------------------------

    public function test_unified_form_preselects_enrollment_via_user_scheme_id(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())
            ->get(route('admin.payments.add.form', ['user_scheme_id' => $userScheme->id]));

        $response->assertOk();
        $response->assertSee('value="' . $userScheme->id . '"', false);
    }

    public function test_unified_form_preselects_enrollment_via_user_id(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())
            ->get(route('admin.payments.add.form', ['user_id' => $user->id]));

        $response->assertOk();
        $response->assertSee('value="' . $userScheme->id . '"', false);
    }

    // -----------------------------------------------------------------
    // Submission reuses the existing Cash/UPI routes and logic exactly
    // -----------------------------------------------------------------

    public function test_cash_submission_from_unified_form_credits_gold_and_saves_remarks(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000,
            'idempotency_key' => 'unified-cash-1', 'entry_remarks' => 'Collected at counter',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('scheme_payments', [
            'idempotency_key' => 'unified-cash-1', 'payment_type' => 'cash',
            'payment_status' => 1, 'entry_remarks' => 'Collected at counter',
        ]);
        $this->assertSame(1, $userScheme->fresh()->installments_paid);
    }

    public function test_upi_submission_from_unified_form_is_pending_and_saves_remarks(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000,
            'transaction_reference' => 'UTR-UNIFIED-1', 'idempotency_key' => 'unified-upi-1',
            'entry_remarks' => 'Customer paid via GPay',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('scheme_payments', [
            'transaction_reference' => 'UTR-UNIFIED-1', 'payment_type' => 'upi',
            'payment_status' => 0, 'entry_remarks' => 'Customer paid via GPay',
        ]);
        $this->assertSame(0, $userScheme->fresh()->installments_paid);
    }

    // -----------------------------------------------------------------
    // Downstream links updated to the unified screen
    // -----------------------------------------------------------------

    public function test_enroll_and_collect_payment_now_redirects_to_unified_form(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();

        $response = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'collect_payment_now' => 1,
        ]);

        $userScheme = UserScheme::where('user_id', $user->id)->where('scheme_id', $scheme->id)->firstOrFail();

        $response->assertRedirect(route('admin.payments.add.form', ['user_scheme_id' => $userScheme->id]));
    }

    public function test_customer_list_collect_payment_link_points_to_unified_form(): void
    {
        $user = $this->makeUser();

        $response = $this->withSession($this->adminSession())->get('/admin/reports/users');

        $response->assertOk();
        $response->assertSee(route('admin.payments.add.form', ['user_id' => $user->id]), false);
    }

    // -----------------------------------------------------------------
    // Backward compatibility — old standalone routes still resolve
    // (not linked anywhere in the UI anymore, but not deleted either).
    // -----------------------------------------------------------------

    public function test_old_standalone_cash_and_upi_entry_routes_still_resolve(): void
    {
        $this->withSession($this->adminSession())->get(route('admin.customers.cash-payment.form'))->assertOk();
        $this->withSession($this->adminSession())->get(route('admin.customers.upi-payment.form'))->assertOk();
    }
}
