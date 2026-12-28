<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\User;
use App\Models\UserScheme;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 17 — "Enroll in Scheme" feature: the Customer Profile page gains an
 * Enroll action and an enrolled-schemes list, the enrollment form gains a
 * Remarks field (reusing the existing user_schemes.admin_remarks column)
 * and an "eligible schemes" filter, and the duplicate-mobile redirect's
 * info message is now actually shown. enrollStore()'s business logic
 * (duplicate-scheme guard, blocked-customer guard, permissions) is reused
 * untouched.
 */
class Phase17EnrollInSchemeTest extends TestCase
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
            'plan_name' => 'Enroll Feature Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Daily',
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

    // -----------------------------------------------------------------
    // Customer Profile page: Enroll action + enrolled-schemes list
    // -----------------------------------------------------------------

    public function test_profile_page_shows_enroll_in_scheme_action(): void
    {
        $user = $this->makeUser();

        $response = $this->withSession($this->adminSession())->get("/admin/users/{$user->id}/profile");

        $response->assertOk();
        $response->assertSee('Enroll in Scheme');
        $response->assertSee(route('admin.customers.enroll.form', ['user_id' => $user->id]), false);
    }

    public function test_profile_page_shows_no_schemes_message_when_customer_has_none(): void
    {
        $user = $this->makeUser();

        $response = $this->withSession($this->adminSession())->get("/admin/users/{$user->id}/profile");

        $response->assertOk();
        $response->assertSee('not enrolled in any scheme yet');
    }

    public function test_profile_page_lists_enrolled_schemes_and_offers_another_enrollment(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['plan_name' => 'Visible Plan']);

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'admin_remarks' => 'Walk-in enrollment',
        ]);

        $response = $this->withSession($this->adminSession())->get("/admin/users/{$user->id}/profile");

        $response->assertOk();
        $response->assertSee('Visible Plan');
        $response->assertSee('Walk-in enrollment');
        $response->assertSee('Enroll in Another Scheme');
    }

    // -----------------------------------------------------------------
    // Enrollment form: Remarks field persists via existing admin_remarks
    // -----------------------------------------------------------------

    public function test_enrollment_remarks_are_persisted(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'admin_remarks' => 'Collected KYC in person',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('user_schemes', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'admin_remarks' => 'Collected KYC in person',
        ]);
    }

    public function test_enrollment_without_remarks_still_works(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();

        $response = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('user_schemes', ['user_id' => $user->id, 'scheme_id' => $scheme->id]);
    }

    // -----------------------------------------------------------------
    // Eligible-schemes filtering data + duplicate-mobile info message
    // -----------------------------------------------------------------

    public function test_enroll_form_exposes_customers_existing_enrollment_for_eligibility_filtering(): void
    {
        $user = $this->makeUser();
        $schemeA = $this->makeSavingScheme(['plan_name' => 'Plan A']);
        $schemeB = $this->makeSavingScheme(['plan_name' => 'Plan B']);

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $schemeA->id,
        ]);

        $response = $this->withSession($this->adminSession())->get('/admin/customers/enroll');

        $response->assertOk();
        // The user's already-enrolled scheme id must appear in the JS data
        // the view emits, so the dropdown can hide it client-side.
        $response->assertSee('"' . $user->id . '":[' . $schemeA->id . ']', false);
    }

    public function test_duplicate_mobile_info_message_is_displayed_on_enroll_page(): void
    {
        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Original', 'last_name' => 'Person', 'mobile_no' => '9123456780',
        ]);

        $response = $this->withSession($this->adminSession())->from('/admin/customers/create')->post('/admin/customers', [
            'first_name' => 'Duplicate Attempt', 'mobile_no' => '9123456780',
        ]);

        $followed = $this->withSession($this->adminSession())->get($response->headers->get('Location'));

        $followed->assertOk();
        $followed->assertSee('already exists');
    }

    // -----------------------------------------------------------------
    // Regression: existing duplicate/invalid enrollment protections
    // -----------------------------------------------------------------

    public function test_duplicate_scheme_enrollment_still_blocked(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $second = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $second->assertSessionHas('error', 'This customer is already enrolled in this scheme.');
        $this->assertSame(1, UserScheme::where('user_id', $user->id)->where('scheme_id', $scheme->id)->count());
    }

    public function test_blocked_customer_cannot_be_enrolled(): void
    {
        $user = $this->makeUser(['user_status' => 0]);
        $scheme = $this->makeSavingScheme();

        $response = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $response->assertSessionHas('error', 'This customer is blocked and cannot be enrolled in a new scheme.');
        $this->assertDatabaseCount('user_schemes', 0);
    }

    public function test_invalid_scheme_id_is_rejected(): void
    {
        $user = $this->makeUser();

        $response = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => 999999,
        ]);

        $response->assertSessionHasErrors('scheme_id');
        $this->assertDatabaseCount('user_schemes', 0);
    }

    public function test_customer_can_enroll_in_a_second_different_scheme(): void
    {
        $user = $this->makeUser();
        $schemeA = $this->makeSavingScheme(['plan_name' => 'First Plan']);
        $schemeB = $this->makeSavingScheme(['plan_name' => 'Second Plan']);

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $schemeA->id,
        ])->assertSessionHas('success');

        $second = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $schemeB->id,
        ]);

        $second->assertSessionHas('success');
        $this->assertSame(2, UserScheme::where('user_id', $user->id)->count());
    }

    // -----------------------------------------------------------------
    // Permissions preserved — both Admin and Super Admin can enroll
    // -----------------------------------------------------------------

    public function test_plain_admin_can_enroll_a_customer(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();

        $response = $this->withSession($this->adminSession('admin'))->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $response->assertSessionHas('success');
    }

    public function test_super_admin_can_enroll_a_customer(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();

        $response = $this->withSession($this->adminSession('super_admin'))->post('/admin/customers/enroll', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $response->assertSessionHas('success');
    }

    public function test_guest_cannot_access_enroll_form(): void
    {
        $this->get('/admin/customers/enroll')->assertRedirect('/admin/login');
    }
}
