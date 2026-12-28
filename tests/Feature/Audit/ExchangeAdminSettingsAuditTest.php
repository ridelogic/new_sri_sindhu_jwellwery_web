<?php

namespace Tests\Feature\Audit;

use App\Models\Admin;
use App\Models\Scheme;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\UserWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Audit-only coverage for the full admin-panel QA brief's parts not owned by
 * another fork this session: Exchange Approval workflow, Admin (account)
 * Management, and Website Settings. No bug found here is fixed — this file
 * only reproduces and documents behaviour.
 */
class ExchangeAdminSettingsAuditTest extends TestCase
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
            'admin' => ['id' => 1, 'name' => 'Super Admin', 'email' => 'super@sindhu.local', 'role' => 'super_admin'],
        ];
    }

    protected function adminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 2, 'name' => 'Plain Admin', 'email' => 'admin@sindhu.local', 'role' => 'admin'],
        ];
    }

    /**
     * A real, minimal 1x1 PNG so the 'image' validation rule passes without
     * the GD extension (not installed in this PHP build) that
     * UploadedFile::fake()->image() would require.
     */
    protected function fakeImage(string $name): \Illuminate\Http\UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        return \Illuminate\Http\UploadedFile::fake()->createWithContent($name, $png);
    }

    protected function makeExchangeScheme(): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create([
            'plan_name' => 'Exchange Audit Plan', 'scheme_type' => 'Exchange', 'saving_frequency' => 'Daily',
            'min_gold' => 1, 'max_gold' => 100, 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 1, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ]));
    }

    // ---------------------------------------------------------------
    // EXCHANGE APPROVAL
    // ---------------------------------------------------------------

    public function test_exchange_approval_queue_lists_pending_exchange_requests(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = User::create(['first_name' => 'Ex', 'last_name' => 'Change', 'mobile_no' => '9100000001', 'verified_status' => 1, 'user_status' => 1]);
        UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
            'exchange_status' => 0,
        ]);

        $response = $this->withSession($this->superAdminSession())->get('/admin/exchange-approval');

        $response->assertOk();
        $response->assertSee('Ex');
    }

    public function test_case_sensitivity_of_scheme_type_exchange_filter_pass_or_fail(): void
    {
        // FIXED in Phase 18 (was: ExchangeApprovalController::index() filtered
        // scheme_type === 'exchange' lowercase, but every real/seeded scheme
        // uses scheme_type = 'Exchange' capital E. This only matched on real
        // MySQL by accident, via its case-insensitive collation; sqlite's
        // case-sensitive comparison exposed it as a silently-dropped row).
        // The controller now compares against the correct 'Exchange' case, so
        // the row appears under both collations.
        $scheme = $this->makeExchangeScheme();
        $this->assertSame('Exchange', $scheme->scheme_type);

        $user = User::create(['first_name' => 'Case', 'last_name' => 'Test', 'mobile_no' => '9100000002', 'verified_status' => 1, 'user_status' => 1]);
        UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $response = $this->withSession($this->superAdminSession())->get('/admin/exchange-approval');
        $response->assertOk();
        $response->assertSee('Case');
    }

    public function test_approve_rejects_without_required_exchange_image(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = User::create(['first_name' => 'No', 'last_name' => 'Image', 'mobile_no' => '9100000003', 'verified_status' => 1, 'user_status' => 1]);
        $us = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $response = $this->withSession($this->superAdminSession())->post("/admin/exchange-approve/{$us->id}", [
            'net_gold_weight' => 10, 'todays_gold_rate' => 6500, 'purity_percentage' => 91.6,
            'melting_deduction_percent' => 2,
        ]);

        $response->assertSessionHasErrors('exchange_image');
        $this->assertSame(0, $us->fresh()->exchange_status);
    }

    public function test_approve_rejects_missing_numeric_fields_instead_of_silently_miscalculating(): void
    {
        // FIXED in Phase 12 (was: approve() validated ONLY exchange_image,
        // using net_gold_weight/todays_gold_rate/purity_percentage/
        // melting_deduction_percent directly in arithmetic with zero
        // validation). Regression-tested in detail in
        // Phase12TransactionSafetyValidationTest; this audit test now
        // confirms the fix instead of the original bug.
        $scheme = $this->makeExchangeScheme();
        $user = User::create(['first_name' => 'Bad', 'last_name' => 'Calc', 'mobile_no' => '9100000004', 'verified_status' => 1, 'user_status' => 1]);
        $us = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $file = $this->fakeImage('exchange.jpg');

        $response = $this->withSession($this->superAdminSession())->post("/admin/exchange-approve/{$us->id}", [
            'exchange_image' => $file,
            // net_gold_weight, todays_gold_rate, purity_percentage, melting_deduction_percent deliberately omitted
        ]);

        $response->assertSessionHasErrors([
            'net_gold_weight', 'todays_gold_rate', 'purity_percentage', 'melting_deduction_percent',
        ]);
        $fresh = $us->fresh();
        $this->assertSame(0, (int) $fresh->exchange_status); // still pending, not approved
        $this->assertNull($fresh->exchange_value);
    }

    public function test_approve_twice_no_longer_overwrites_an_already_closed_exchange(): void
    {
        // FIXED in Phase 12 (was: approve() had no guard against re-approving
        // a record whose exchange_status/status was already 1 (approved/
        // closed), so calling it twice with different figures just
        // overwrote the first outcome). Regression-tested in detail in
        // Phase12TransactionSafetyValidationTest; this audit test now
        // confirms the fix instead of the original bug.
        $scheme = $this->makeExchangeScheme();
        $user = User::create(['first_name' => 'Re', 'last_name' => 'Approve', 'mobile_no' => '9100000005', 'verified_status' => 1, 'user_status' => 1]);
        $us = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $file1 = $this->fakeImage('e1.jpg');
        $this->withSession($this->superAdminSession())->post("/admin/exchange-approve/{$us->id}", [
            'exchange_image' => $file1, 'net_gold_weight' => 10, 'todays_gold_rate' => 6500,
            'purity_percentage' => 91.6, 'melting_deduction_percent' => 2,
        ]);
        $firstValue = $us->fresh()->final_adjusted_amount;

        $file2 = $this->fakeImage('e2.jpg');
        $response = $this->withSession($this->superAdminSession())->post("/admin/exchange-approve/{$us->id}", [
            'exchange_image' => $file2, 'net_gold_weight' => 50, 'todays_gold_rate' => 7000,
            'purity_percentage' => 99.9, 'melting_deduction_percent' => 0,
        ]);

        $response->assertSessionHas('error'); // blocked — already approved
        $secondValue = $us->fresh()->final_adjusted_amount;
        $this->assertEquals($firstValue, $secondValue); // original approved value preserved
    }

    public function test_approving_an_exchange_never_credits_any_wallet_or_payment_record(): void
    {
        // Confirms: the computed final_adjusted_amount is stored on the row
        // but NEVER paid out. No WalletTransaction, no UserWallet credit, no
        // SchemePayment row is created anywhere in ExchangeApprovalController
        // or ExchangeService. "Settle customer in cash" / "Settle customer in
        // gold" (Phase 5) are NOT IMPLEMENTED for the Exchange feature either.
        $scheme = $this->makeExchangeScheme();
        $user = User::create(['first_name' => 'Settle', 'last_name' => 'Check', 'mobile_no' => '9100000006', 'verified_status' => 1, 'user_status' => 1]);
        UserWallet::create(['user_id' => $user->id, 'gold_balance' => 0]);
        $us = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $file = $this->fakeImage('e.jpg');
        $this->withSession($this->superAdminSession())->post("/admin/exchange-approve/{$us->id}", [
            'exchange_image' => $file, 'net_gold_weight' => 10, 'todays_gold_rate' => 6500,
            'purity_percentage' => 91.6, 'melting_deduction_percent' => 2,
        ]);

        $fresh = $us->fresh();
        $this->assertGreaterThan(0, (float) $fresh->final_adjusted_amount); // a value WAS computed...
        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertEquals(0, $wallet->gold_balance); // ...but never paid out anywhere
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_reject_requires_no_input_and_always_succeeds(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = User::create(['first_name' => 'Rej', 'last_name' => 'Ect', 'mobile_no' => '9100000007', 'verified_status' => 1, 'user_status' => 1]);
        $us = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $response = $this->withSession($this->superAdminSession())->post("/admin/exchange-reject/{$us->id}");

        $response->assertRedirect();
        $this->assertSame(2, (int) $us->fresh()->exchange_status);
        // No admin_remarks is even accepted/required on reject — the
        // reason-for-rejection requirement implied by the brief isn't captured.
    }

    public function test_exchange_approve_and_reject_are_super_admin_only(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = User::create(['first_name' => 'Perm', 'last_name' => 'Check', 'mobile_no' => '9100000008', 'verified_status' => 1, 'user_status' => 1]);
        $us = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $asAdmin = $this->withSession($this->adminSession())->post("/admin/exchange-reject/{$us->id}");
        $asAdmin->assertForbidden();

        $asSuperAdmin = $this->withSession($this->superAdminSession())->get('/admin/exchange-approval');
        $asSuperAdmin->assertOk(); // queue viewing is shared, per routes/web.php comment

        $asAdminView = $this->withSession($this->adminSession())->get('/admin/exchange-approval');
        $asAdminView->assertOk(); // confirmed shared per route grouping (not in role:super_admin group)
    }

    public function test_exchange_service_calculate_is_dead_code_never_called(): void
    {
        // ExchangeService::calculate() duplicates the exact formula that
        // ExchangeApprovalController::approve() repeats inline. The service
        // method itself is never invoked by the controller — pure duplication,
        // not a functional bug, but worth flagging for cleanup.
        $controllerSource = file_get_contents(app_path('Http/Controllers/Web/ExchangeApprovalController.php'));
        $this->assertStringNotContainsString('ExchangeService', $controllerSource);
    }

    // ---------------------------------------------------------------
    // ADMIN MANAGEMENT
    // ---------------------------------------------------------------

    public function test_super_admin_can_create_a_new_admin_account(): void
    {
        $response = $this->withSession($this->superAdminSession())->post('/admin/admins', [
            'name' => 'New Admin', 'email' => 'newadmin@sindhu.local', 'password' => 'password123', 'role' => 'admin',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('admins', ['email' => 'newadmin@sindhu.local', 'role' => 'admin', 'status' => 1]);
    }

    public function test_duplicate_admin_email_is_rejected(): void
    {
        Admin::create(['name' => 'Existing', 'email' => 'dupe@sindhu.local', 'password' => bcrypt('x'), 'role' => 'admin', 'status' => 1]);

        $response = $this->withSession($this->superAdminSession())->post('/admin/admins', [
            'name' => 'Another', 'email' => 'dupe@sindhu.local', 'password' => 'password123', 'role' => 'admin',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_admin_management_add_and_toggle_are_super_admin_only(): void
    {
        $response = $this->withSession($this->adminSession())->get('/admin/admins');
        $response->assertForbidden();

        $response = $this->withSession($this->adminSession())->post('/admin/admins', [
            'name' => 'X', 'email' => 'x@sindhu.local', 'password' => 'password123', 'role' => 'admin',
        ]);
        $response->assertForbidden();
    }

    public function test_an_admin_cannot_deactivate_their_own_account(): void
    {
        $self = Admin::create(['name' => 'Self', 'email' => 'self@sindhu.local', 'password' => bcrypt('x'), 'role' => 'super_admin', 'status' => 1]);

        $session = ['admin_logged_in' => true, 'admin' => ['id' => $self->id, 'name' => 'Self', 'email' => 'self@sindhu.local', 'role' => 'super_admin']];
        $response = $this->withSession($session)->post("/admin/admins/{$self->id}/status", ['status' => 0]);

        $response->assertSessionHas('error');
        $this->assertSame(1, (int) $self->fresh()->status);
    }

    public function test_deactivating_another_admin_does_not_delete_their_account_or_history(): void
    {
        // Create the acting super admin's own row FIRST so its id can never
        // collide with $other's auto-incremented id (both start at 1 on a
        // fresh sqlite DB, which would wrongly trip the self-deactivation guard).
        $acting = Admin::create(['name' => 'Acting Super', 'email' => 'acting@sindhu.local', 'password' => bcrypt('x'), 'role' => 'super_admin', 'status' => 1]);
        $other = Admin::create(['name' => 'Other', 'email' => 'other@sindhu.local', 'password' => bcrypt('x'), 'role' => 'admin', 'status' => 1]);

        $session = ['admin_logged_in' => true, 'admin' => ['id' => $acting->id, 'name' => 'Acting Super', 'email' => 'acting@sindhu.local', 'role' => 'super_admin']];
        $this->withSession($session)->post("/admin/admins/{$other->id}/status", ['status' => 0]);

        $fresh = $other->fresh();
        $this->assertNotNull($fresh); // row still exists
        $this->assertSame(0, (int) $fresh->status);
    }

    public function test_no_edit_route_exists_to_change_an_existing_admins_name_email_or_password(): void
    {
        // NOT IMPLEMENTED: AdminManagementController only has index/store/
        // updateStatus. There is no route or method to rename an admin,
        // change their email, or reset their password once created — only
        // activate/deactivate and create-new are possible.
        $source = file_get_contents(app_path('Http/Controllers/Web/AdminManagementController.php'));
        $this->assertStringNotContainsString('function update(', $source);
        $this->assertStringNotContainsString('function edit(', $source);
    }

    // ---------------------------------------------------------------
    // WEBSITE SETTINGS
    // ---------------------------------------------------------------

    public function test_website_settings_update_saves_valid_fields(): void
    {
        $response = $this->withSession($this->superAdminSession())->put('/admin/website-settings', [
            'company_name' => 'Sri Sindhu Jewellery',
            'email' => 'contact@sindhu.local',
            'primary_mobile' => '9876543210',
        ]);

        $response->assertRedirect();
        $this->assertSame('Sri Sindhu Jewellery', SiteInfo::first()->company_name);
    }

    public function test_website_settings_rejects_invalid_phone_and_url_formats(): void
    {
        $response = $this->withSession($this->superAdminSession())->put('/admin/website-settings', [
            'primary_mobile' => 'not-a-phone-number-at-all-way-too-long',
            'maps_url' => 'not a url',
        ]);

        $response->assertSessionHasErrors(['primary_mobile', 'maps_url']);
    }

    public function test_website_settings_is_reachable_by_plain_admin_not_just_super_admin(): void
    {
        // Confirmed by routes/web.php: 'website-settings' sits inside the
        // admin.auth group but OUTSIDE role:super_admin — a plain Admin can
        // change the public site's contact info, social links and logo.
        // Not necessarily a bug, but worth surfacing as a permission decision
        // to confirm is intentional.
        $response = $this->withSession($this->adminSession())->get('/admin/website-settings');
        $response->assertOk();

        $response = $this->withSession($this->adminSession())->put('/admin/website-settings', [
            'company_name' => 'Changed By Plain Admin',
        ]);
        $response->assertRedirect();
        $this->assertSame('Changed By Plain Admin', SiteInfo::first()->company_name);
    }
}
