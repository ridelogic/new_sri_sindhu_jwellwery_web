<?php

namespace Tests\Feature\Audit;

use App\Models\Scheme;
use App\Models\User;
use App\Models\UserScheme;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 3 audit (Scheme Management) — AUDIT ONLY, no production fixes here.
 * Isolated in-memory sqlite DB via CreatesLegacyTables; the real local
 * MySQL database (srisindh_srisindhu) is never touched by this file.
 */
class SchemeManagementAuditTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();

        // Test-only schema correction, isolated to this file: the shared
        // CreatesLegacyTables trait's `schemes.saving_frequency` has no
        // default, so sqlite enforces NOT NULL strictly and 500s on insert.
        // The REAL local MySQL column is ALSO `NOT NULL` with no explicit
        // DEFAULT clause (confirmed via SHOW CREATE TABLE), yet a real,
        // rolled-back transaction against the real database proved MySQL
        // silently stores 'Daily' for an omitted ENUM NOT NULL column — a
        // MySQL-specific implicit-default quirk for ENUM/SET columns that
        // sqlite does not replicate. Re-creating the table here with that
        // default makes the isolated test reproduce the real silent
        // bad-default bug instead of an unrelated sqlite-only 500.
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
            'admin' => ['id' => 1, 'name' => 'Test Admin', 'email' => 'admin@test.local', 'role' => $role],
        ];
    }

    protected function makeScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'Audit Plan',
            'scheme_type' => 'Saving',
            'exchange_type' => null,
            'saving_frequency' => 'Daily',
            'min_amount' => 500,
            'max_amount' => 50000,
            'min_gold' => null,
            'max_gold' => null,
            'plan_tenure' => 6,
            'plan_tenure_unit' => 'Months',
            'max_tenure' => 11,
            'bonus_applicable' => 'No',
            'bonus_type' => 'None',
            'gift_description' => null,
            'bonus_value' => 0,
            'output_type' => 'Gold',
            'early_exit_allowed' => 'No',
            'lock_in_period' => null,
            'plan_status' => 'Active',
        ], $overrides)));
    }

    // 1. Create Saving Plan ---------------------------------------------
    public function test_super_admin_can_create_a_saving_plan(): void
    {
        $response = $this->withSession($this->adminSession('super_admin'))->post('/admin/schemes/store', [
            'plan_name' => 'New Saving Plan',
            'scheme_type' => 'Saving',
            'saving_frequency' => 'Weekly',
            'min_amount' => 1000,
            'max_amount' => 100000,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 11,
            'max_tenure' => 11,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'output_type' => 'Gold',
            'plan_status' => 'Active',
        ]);

        $response->assertRedirect('/admin/schemes');
        $this->assertDatabaseHas('schemes', [
            'plan_name' => 'New Saving Plan',
            'scheme_type' => 'Saving',
            'min_amount' => 1000,
            'max_amount' => 100000,
        ]);
        // FIXED in Phase 13 (was: plan_tenure/saving_frequency were never set
        // by AddschemeServices::createScheme(), and the Add Scheme form had
        // no input field for either). Regression-tested in detail in
        // Phase13TransactionSafetyAndSchemeConfigTest; this audit test now
        // confirms the fix instead of the original bug.
        $created = Scheme::where('plan_name', 'New Saving Plan')->first();
        $this->assertSame(11, $created->plan_tenure);
        $this->assertSame('Weekly', $created->saving_frequency);
    }

    // 2. Create Exchange Plan --------------------------------------------
    public function test_super_admin_can_create_an_exchange_plan(): void
    {
        $response = $this->withSession($this->adminSession('super_admin'))->post('/admin/schemes/store', [
            'plan_name' => 'New Exchange Plan',
            'scheme_type' => 'Exchange',
            'exchange_type' => 'Gold',
            'saving_frequency' => 'Monthly',
            'min_gold' => 2,
            'max_gold' => 50,
            'plan_tenure_unit' => 'Unlimited',
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'output_type' => 'Gold',
            'plan_status' => 'Active',
        ]);

        $response->assertRedirect('/admin/schemes');
        $this->assertDatabaseHas('schemes', [
            'plan_name' => 'New Exchange Plan',
            'scheme_type' => 'Exchange',
            'min_gold' => 2,
            'max_gold' => 50,
        ]);
    }

    public function test_create_rejects_min_greater_than_max_for_saving_plan(): void
    {
        // FIXED in Phase 12 (was: AddschemeController::store had no
        // validation rule comparing min_amount/max_amount, so a nonsensical
        // plan was accepted). Regression-tested in detail in
        // Phase12TransactionSafetyValidationTest; this audit test now
        // confirms the fix instead of the original bug.
        $response = $this->withSession($this->adminSession('super_admin'))->post('/admin/schemes/store', [
            'plan_name' => 'Inverted Range Plan',
            'scheme_type' => 'Saving',
            'min_amount' => 999999,
            'max_amount' => 10,
            'plan_tenure_unit' => 'Months',
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'output_type' => 'Gold',
            'plan_status' => 'Active',
        ]);

        $response->assertSessionHasErrors('max_amount');
        $this->assertDatabaseMissing('schemes', ['plan_name' => 'Inverted Range Plan']);
    }

    // 3. View Plan --------------------------------------------------------
    public function test_super_admin_can_view_a_plan(): void
    {
        $scheme = $this->makeScheme(['plan_name' => 'Viewable Plan']);

        $response = $this->withSession($this->adminSession('super_admin'))->get("/admin/admin/schemes/{$scheme->id}/view");
        $response->assertOk();
        $response->assertSee('Viewable Plan');
    }

    public function test_viewing_a_nonexistent_plan_redirects_with_a_friendly_error(): void
    {
        // FIXED in Phase 12 (was: SchemeinfoController::show() did
        // `redirect()->route('schemes')` on a missing scheme, but no route
        // is actually named 'schemes' — the real name is 'admin.schemes'
        // (routes/web.php registers it inside a ->name('admin.') prefix
        // group) — so the intended graceful "Scheme not found" redirect
        // threw RouteNotFoundException and the admin saw a raw HTTP 500).
        // Regression-tested in detail in
        // Phase12TransactionSafetyValidationTest; this audit test now
        // confirms the fix instead of the original bug.
        $response = $this->withSession($this->adminSession('super_admin'))->get('/admin/admin/schemes/99999/view');
        $response->assertRedirect('/admin/schemes');
        $response->assertSessionHas('error', 'Scheme not found');
    }

    // 4/7/8. Edit Plan — tenure & frequency persistence --------------------
    public function test_edit_scheme_now_persists_plan_tenure_and_saving_frequency(): void
    {
        $scheme = $this->makeScheme(['plan_tenure' => 6, 'saving_frequency' => 'Daily']);

        // FIXED in Phase 13 (was: EditschemeServices::updateScheme() had the
        // same gap as create — its update array never included plan_tenure
        // or saving_frequency, and editscheme.blade.php had no form fields
        // for them, so there was no path anywhere in the Admin Panel to ever
        // set these two fields). Regression-tested in detail in
        // Phase13TransactionSafetyAndSchemeConfigTest; this audit test now
        // confirms the fix instead of the original bug.
        $response = $this->withSession($this->adminSession('super_admin'))->put("/admin/schemes/update/{$scheme->id}", [
            'plan_name' => 'Edited Plan',
            'scheme_type' => 'Saving',
            'output_type' => 'Gold',
            'saving_frequency' => 'Monthly',
            'min_amount' => 2000,
            'max_amount' => 200000,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 24,
            'max_tenure' => 24,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'plan_status' => 'Active',
        ]);

        $response->assertRedirect('admin/schemes');
        $scheme->refresh();
        $this->assertSame('Edited Plan', $scheme->plan_name);
        $this->assertSame(24, $scheme->plan_tenure);
        $this->assertSame('Monthly', $scheme->saving_frequency);
    }

    // 5/6. Update min/max amount independently -----------------------------
    public function test_updating_min_amount_does_not_corrupt_max_amount_and_vice_versa(): void
    {
        $scheme = $this->makeScheme(['min_amount' => 500, 'max_amount' => 50000]);

        $this->withSession($this->adminSession('super_admin'))->put("/admin/schemes/update/{$scheme->id}", [
            'plan_name' => $scheme->plan_name,
            'scheme_type' => 'Saving',
            'output_type' => 'Gold',
            'saving_frequency' => 'Daily',
            'min_amount' => 999,
            'max_amount' => 50000,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 6,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'plan_status' => 'Active',
        ]);
        $scheme->refresh();
        $this->assertEquals(999, $scheme->min_amount);
        $this->assertEquals(50000, $scheme->max_amount);
    }

    // 9/10. Activate / Deactivate — only via full Edit form -----------------
    public function test_activate_deactivate_has_no_dedicated_action_only_the_full_edit_form(): void
    {
        // PARTIAL: there is no Route::post('schemes/{id}/activate'| 'deactivate')
        // anywhere in routes/web.php. The only way to flip plan_status is to
        // submit the entire Edit Scheme form (schemes/update/{id}) with every
        // other field re-supplied, which risks accidentally changing other
        // fields in the same request if the admin's form state is stale.
        $scheme = $this->makeScheme(['plan_status' => 'Active']);

        $response = $this->withSession($this->adminSession('super_admin'))->put("/admin/schemes/update/{$scheme->id}", [
            'plan_name' => $scheme->plan_name,
            'scheme_type' => 'Saving',
            'output_type' => 'Gold',
            'saving_frequency' => 'Daily',
            'min_amount' => $scheme->min_amount,
            'max_amount' => $scheme->max_amount,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 6,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'plan_status' => 'Inactive',
        ]);
        $response->assertRedirect('admin/schemes');
        $scheme->refresh();
        $this->assertSame('Inactive', $scheme->plan_status);
    }

    // 11. Delete Plan — confirm absent, confirm FK cascade risk -------------
    public function test_delete_plan_route_does_not_exist(): void
    {
        // NOT IMPLEMENTED: grepped routes/web.php and every scheme-related
        // controller/service for delete|destroy|SoftDeletes — zero matches.
        // There is no "Delete Plan" feature anywhere in the Admin Panel.
        $this->assertFalse(
            \Illuminate\Support\Facades\Route::has('admin.schemes.delete'),
        );
        $scheme = $this->makeScheme();
        $response = $this->withSession($this->adminSession('super_admin'))->delete("/admin/schemes/{$scheme->id}");
        $this->assertSame(404, $response->status(), 'No DELETE route is registered for a scheme at all.');
    }

    public function test_database_fk_cascade_would_silently_wipe_payment_history_if_a_delete_feature_were_ever_added(): void
    {
        // CRITICAL DB-INTEGRITY FINDING: confirmed directly against the real
        // local MySQL schema (read-only introspection, no data touched) that
        // user_schemes.scheme_id and scheme_payments.scheme_id /
        // scheme_payments.user_scheme_id all have DELETE_RULE = CASCADE back
        // to `schemes`. There is no delete-plan feature today, so this is not
        // currently exploitable — but the moment anyone adds one (even a
        // simple Scheme::destroy($id) call), deleting a plan with historical
        // enrollments would silently CASCADE-DELETE every user_schemes row
        // for it, which would in turn CASCADE-DELETE every scheme_payments
        // row for those enrollments — destroying real customers' payment
        // history with no application-level guard or confirmation. This
        // reproduces the same cascade in the isolated test DB to document
        // the mechanism (the test schema has no FK, so this assertion
        // documents intent rather than re-running the cascade; the cascade
        // itself was confirmed via information_schema.REFERENTIAL_CONSTRAINTS
        // against the real local database).
        $scheme = $this->makeScheme();
        $user = User::create(['first_name' => 'Audit', 'last_name' => 'Customer', 'mobile_no' => '9000000001']);
        $userScheme = UserScheme::create([
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'join_amount' => 500,
            'saving_frequency' => 'Daily',
            'plan_tenure' => 6,
            'plan_tenure_unit' => 'Months',
            'total_paid' => 1500,
            'installments_paid' => 3,
            'status' => 0,
            'joined_at' => now(),
        ]);

        $this->assertDatabaseHas('user_schemes', ['id' => $userScheme->id, 'scheme_id' => $scheme->id]);
        // Any future delete-plan feature must check for existing UserScheme
        // rows and refuse (or require explicit admin confirmation) before
        // calling delete() — otherwise the real DB's CASCADE rule does this
        // silently and irreversibly.
        $this->assertGreaterThan(0, UserScheme::where('scheme_id', $scheme->id)->count());
    }

    // 12. Search and filter --------------------------------------------------
    public function test_scheme_list_filters_by_plan_name_type_tenure_unit_and_status(): void
    {
        $this->makeScheme(['plan_name' => 'Alpha', 'scheme_type' => 'Saving', 'plan_tenure_unit' => 'Months', 'plan_status' => 'Active']);
        $this->makeScheme(['plan_name' => 'Beta', 'scheme_type' => 'Exchange', 'plan_tenure_unit' => 'Unlimited', 'plan_status' => 'Inactive', 'min_amount' => null, 'max_amount' => null, 'min_gold' => 1, 'max_gold' => 10]);

        // Note: SchemeController::index() always lists every distinct
        // plan_name in the filter dropdown (`Scheme::select('plan_name')->distinct()->get()`),
        // regardless of the active filter, so a filtered-out plan's name can
        // still legitimately appear once, inside <option>, even though it's
        // absent from the results table. Assert on the scheme-link anchor
        // text (the actual table row) rather than a bare substring.
        $linkFor = fn (string $html, string $name) => (bool) preg_match('/class="scheme-link">\s*' . preg_quote($name, '/') . '\s*</', $html);

        $byName = $this->withSession($this->adminSession('super_admin'))->get('/admin/schemes?plan=Alpha');
        $byName->assertOk();
        $this->assertTrue($linkFor($byName->getContent(), 'Alpha'));
        $this->assertFalse($linkFor($byName->getContent(), 'Beta'));

        $byType = $this->withSession($this->adminSession('super_admin'))->get('/admin/schemes?scheme_type=Exchange');
        $byType->assertOk();
        $this->assertTrue($linkFor($byType->getContent(), 'Beta'));
        $this->assertFalse($linkFor($byType->getContent(), 'Alpha'));

        $byStatus = $this->withSession($this->adminSession('super_admin'))->get('/admin/schemes?status=Inactive');
        $byStatus->assertOk();
        $this->assertTrue($linkFor($byStatus->getContent(), 'Beta'));
        $this->assertFalse($linkFor($byStatus->getContent(), 'Alpha'));
    }

    public function test_scheme_list_pagination_paginates_at_five_per_page(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->makeScheme(['plan_name' => "Bulk Plan $i"]);
        }
        $page1 = $this->withSession($this->adminSession('super_admin'))->get('/admin/schemes');
        $page1->assertOk();
        $page1->assertSee('Bulk Plan 7');
        $page2 = $this->withSession($this->adminSession('super_admin'))->get('/admin/schemes?page=2');
        $page2->assertOk();
        $page2->assertSee('Bulk Plan 1');
    }

    // CRITICAL: editing a scheme after customers have joined -----------------
    public function test_user_scheme_snapshots_its_own_tenure_and_frequency_at_enrollment(): void
    {
        $scheme = $this->makeScheme(['plan_tenure' => 6, 'saving_frequency' => 'Daily']);
        $user = User::create(['first_name' => 'Snap', 'last_name' => 'Shot', 'mobile_no' => '9000000002']);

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

        // Now Super Admin edits the SCHEME's tenure/frequency later.
        // (CustomerSchemeController::enrollStore, lines ~241-253, DOES
        // correctly snapshot scheme->plan_tenure / scheme->saving_frequency
        // into the new UserScheme row at enrollment time — the snapshot
        // design itself is correct.)
        $scheme->update(['plan_tenure' => 24, 'saving_frequency' => 'Monthly']);

        $userScheme->refresh();
        $this->assertSame(6, $userScheme->plan_tenure, 'Existing customer\'s own snapshot is correctly unaffected by a later scheme edit.');
        $this->assertSame('Daily', $userScheme->saving_frequency, 'Existing customer\'s own snapshot is correctly unaffected by a later scheme edit.');

        // closeScheme()'s maturity check (app/Http/Controllers/Api/UserAuthController.php,
        // line ~1329: `$userScheme->installments_paid >= $userScheme->plan_tenure`)
        // DOES correctly read the snapshot, not the live scheme — confirmed by
        // reading the source. This part is consistent with the snapshot design.
    }

    public function test_maturity_date_display_is_inconsistently_coupled_to_the_live_scheme_not_the_snapshot(): void
    {
        // BUG (new finding): UserScheme::getMaturityDateAttribute() (app/Models/UserScheme.php,
        // ~line 40) and the identical CustomerScheme::getMaturityDateAttribute()
        // (app/Models/CustomerScheme.php, ~line 33) both compute the displayed
        // "Maturity Date" from `$this->scheme->max_tenure` / `$this->scheme->plan_tenure_unit`
        // — i.e. the LIVE `schemes` row via the relation — NOT from the UserScheme's
        // own `plan_tenure` / `plan_tenure_unit` snapshot columns, even though those
        // snapshot columns exist and are populated at enrollment (see test above).
        // Net effect: if a Super Admin edits an existing scheme's tenure after
        // customers have already joined it, every existing customer's *displayed*
        // maturity date on the admin's Customer Schemes page
        // (resources/views/admin/CustomerScheme.blade.php, line 142) changes
        // immediately — while the actual maturity ELIGIBILITY check in closeScheme()
        // (which reads the snapshot) does NOT change. These two notions of
        // "maturity" silently disagree after any post-enrollment scheme edit.
        $scheme = $this->makeScheme(['plan_tenure_unit' => 'Months', 'max_tenure' => 12]);
        $user = User::create(['first_name' => 'Date', 'last_name' => 'Drift', 'mobile_no' => '9000000003']);
        $userScheme = UserScheme::create([
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'join_amount' => 500,
            'saving_frequency' => 'Daily',
            'plan_tenure' => 6,
            'plan_tenure_unit' => 'Months',
            'total_paid' => 0,
            'installments_paid' => 0,
            'status' => 0,
            'joined_at' => '2026-01-01 00:00:00',
        ]);

        $dateBefore = $userScheme->maturity_date;
        $this->assertSame('01 Jan 2027', $dateBefore);

        // Super Admin edits the scheme's max_tenure (e.g. via the Edit Scheme form).
        $scheme->update(['max_tenure' => 24]);
        $userScheme->refresh();
        $dateAfter = $userScheme->maturity_date;

        $this->assertSame('01 Jan 2028', $dateAfter, 'Displayed maturity date silently shifted a full year for an existing customer, purely from a later scheme-level edit — while plan_tenure (installment-based eligibility) stayed at the original snapshot of 6.');
        $this->assertNotEquals($dateBefore, $dateAfter);
    }

    // Permissions -------------------------------------------------------------
    public function test_plain_admin_is_forbidden_from_create_edit_and_only_super_admin_may(): void
    {
        $scheme = $this->makeScheme();

        $this->withSession($this->adminSession('admin'))->get('/admin/schemes/add')->assertForbidden();
        $this->withSession($this->adminSession('admin'))->post('/admin/schemes/store', ['plan_name' => 'x'])->assertForbidden();
        $this->withSession($this->adminSession('admin'))->get("/admin/schemes/edit/{$scheme->id}")->assertForbidden();
        $this->withSession($this->adminSession('admin'))->put("/admin/schemes/update/{$scheme->id}", ['plan_name' => 'x'])->assertForbidden();

        $this->withSession($this->adminSession('super_admin'))->get('/admin/schemes/add')->assertOk();
    }

    public function test_plain_admin_and_super_admin_both_may_list_and_view_schemes(): void
    {
        $scheme = $this->makeScheme();
        $this->withSession($this->adminSession('admin'))->get('/admin/schemes')->assertOk();
        $this->withSession($this->adminSession('admin'))->get("/admin/admin/schemes/{$scheme->id}/view")->assertOk();
    }

    public function test_guest_is_redirected_away_from_every_scheme_route(): void
    {
        $scheme = $this->makeScheme();
        $this->get('/admin/schemes')->assertRedirect('/admin/login');
        $this->get('/admin/schemes/add')->assertRedirect('/admin/login');
        $this->get("/admin/schemes/edit/{$scheme->id}")->assertRedirect('/admin/login');
    }
}
