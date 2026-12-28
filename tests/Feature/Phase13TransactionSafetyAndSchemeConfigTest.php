<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 13 — Final Cash Transaction Safety & Scheme Configuration Fix.
 *
 * Task 1: payByShop()'s last two un-rolled-back/un-committed early returns
 * ("Scheme tenure already completed" and "Early exit not allowed for this
 * scheme") now leave the DB transaction in a clean state.
 *
 * Task 2: plan_tenure and saving_frequency are now configurable on the
 * Add/Edit Scheme forms, validated, and persisted — without touching
 * UserAuthController's mobile completion-gating logic (left untouched per
 * explicit decision: narrow scope, documented in the final report).
 */
class Phase13TransactionSafetyAndSchemeConfigTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();

        // Same test-only schema correction used in Phase 12 work: the real
        // MySQL schemes.saving_frequency is NOT NULL with no DEFAULT, but
        // MySQL silently stores 'Daily' for an omitted ENUM NOT NULL column
        // (a quirk sqlite does not replicate), and plan_tenure is nullable
        // in the real DB (confirmed via SHOW COLUMNS) matching the fix just
        // applied to the shared CreatesLegacyTables trait.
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

    protected function adminSession(string $role = 'super_admin'): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Admin', 'email' => 'admin@sindhu.local', 'role' => $role],
        ];
    }

    protected function makeSavingScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'Tx Safety Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Daily',
            'min_amount' => 100, 'max_amount' => 100000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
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
    // Task 1 — payByShop()'s last two transaction leaks
    // -----------------------------------------------------------------

    public function test_tenure_already_completed_commits_the_status_correction_and_does_not_leave_a_transaction_open(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        // max_tenure reached (12) but status never flipped to completed —
        // the exact "overpaid but not yet marked closed" edge case this
        // branch exists to correct.
        $scheme = $this->makeSavingScheme(['max_tenure' => 12]);
        $userScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 100,
            'saving_frequency' => 'Daily', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 1200, 'installments_paid' => 12, 'status' => 0, 'joined_at' => now(),
        ]);

        $levelBefore = DB::transactionLevel();

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'tenure-completed-1',
        ]);

        $response->assertSessionHas('error', 'Scheme tenure already completed');
        $this->assertSame($levelBefore, DB::transactionLevel());
        // The status correction itself must be committed, not discarded.
        $fresh = $userScheme->fresh();
        $this->assertSame(1, (int) $fresh->status);
        $this->assertNotNull($fresh->closed_at);
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_early_exit_not_allowed_rolls_back_and_does_not_leave_a_transaction_open(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['early_exit_allowed' => 'No']);
        $userScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 100,
            'saving_frequency' => 'Daily', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 200, 'installments_paid' => 2, 'status' => 0, 'joined_at' => now(),
        ]);

        $levelBefore = DB::transactionLevel();

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'early-exit-blocked-1',
            'early_exit' => 1,
        ]);

        $response->assertSessionHas('error', 'Early exit not allowed for this scheme');
        $this->assertSame($levelBefore, DB::transactionLevel());
        // Nothing should have changed — rejected before any write.
        $fresh = $userScheme->fresh();
        $this->assertSame(0, (int) $fresh->status);
        $this->assertNull($fresh->closed_at);
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_next_transaction_after_a_rejected_payment_works_normally(): void
    {
        // Proves the fix actually matters: run a rejected payment (leaking
        // branch) immediately followed by a legitimate one, in the same
        // test/connection, and confirm the second one is unaffected.
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $completedScheme = $this->makeSavingScheme(['max_tenure' => 1]);
        $completedUserScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $completedScheme->id, 'join_amount' => 100,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 100, 'installments_paid' => 1, 'status' => 0, 'joined_at' => now(),
        ]);

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $completedUserScheme->id, 'amount' => 650, 'idempotency_key' => 'next-tx-reject-1',
        ])->assertSessionHas('error', 'Scheme tenure already completed');

        $activeScheme = $this->makeSavingScheme(['max_tenure' => 12]);
        $activeUserScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $activeScheme->id, 'join_amount' => 100,
            'saving_frequency' => 'Daily', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $activeUserScheme->id, 'amount' => 650, 'idempotency_key' => 'next-tx-success-1',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('scheme_payments', 1);
    }

    public function test_early_exit_still_succeeds_normally_when_allowed(): void
    {
        // Regression guard: the new rollback on the "not allowed" branch
        // must not affect the legitimate early-exit success path.
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['early_exit_allowed' => 'Yes']);
        $userScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 100,
            'saving_frequency' => 'Daily', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 200, 'installments_paid' => 2, 'status' => 0, 'joined_at' => now(),
        ]);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'early-exit-ok-1',
            'early_exit' => 1,
        ]);

        $response->assertSessionHas('success', 'Scheme marked as Early Exit successfully');
        $this->assertSame(2, (int) $userScheme->fresh()->status);
    }

    // -----------------------------------------------------------------
    // Task 2 — plan_tenure / saving_frequency configuration
    // -----------------------------------------------------------------

    protected function validAddSchemePayload(array $overrides = []): array
    {
        return array_merge([
            'plan_name' => 'Tenure Config Plan',
            'scheme_type' => 'Saving',
            'saving_frequency' => 'Weekly',
            'min_amount' => 500,
            'max_amount' => 50000,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 6,
            'max_tenure' => 24,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'output_type' => 'Gold',
            'plan_status' => 'Active',
        ], $overrides);
    }

    public function test_add_saving_scheme_with_selected_tenure_and_frequency_persists_both(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $this->validAddSchemePayload());

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schemes', [
            'plan_name' => 'Tenure Config Plan',
            'saving_frequency' => 'Weekly',
            'plan_tenure' => 6,
        ]);
    }

    public function test_edit_saving_scheme_persists_updated_tenure_and_frequency(): void
    {
        $scheme = $this->makeSavingScheme(['saving_frequency' => 'Daily', 'plan_tenure' => 6]);

        $response = $this->withSession($this->adminSession())->put("/admin/schemes/update/{$scheme->id}", [
            'plan_name' => $scheme->plan_name,
            'scheme_type' => 'Saving',
            'output_type' => 'Gold',
            'saving_frequency' => 'Monthly',
            'min_amount' => $scheme->min_amount,
            'max_amount' => $scheme->max_amount,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 18,
            'max_tenure' => $scheme->max_tenure,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'plan_status' => 'Active',
        ]);

        $response->assertSessionHasNoErrors();
        $fresh = $scheme->fresh();
        $this->assertSame('Monthly', $fresh->saving_frequency);
        $this->assertSame(18, $fresh->plan_tenure);
    }

    public function test_edit_form_loads_existing_tenure_and_frequency_values(): void
    {
        $scheme = $this->makeSavingScheme(['saving_frequency' => 'Weekly', 'plan_tenure' => 9]);

        $response = $this->withSession($this->adminSession())->get("/admin/schemes/edit/{$scheme->id}");

        $response->assertOk();
        $response->assertSee('value="9"', false);
        $response->assertSee('Weekly', false);
    }

    public function test_editing_a_scheme_without_touching_tenure_fields_does_not_silently_change_other_schemes(): void
    {
        // Confirms editing one scheme never touches another scheme's
        // already-set tenure/frequency values.
        $untouched = $this->makeSavingScheme(['plan_name' => 'Untouched Plan', 'saving_frequency' => 'Daily', 'plan_tenure' => 6]);
        $edited = $this->makeSavingScheme(['plan_name' => 'Edited Plan', 'saving_frequency' => 'Daily', 'plan_tenure' => 6]);

        $this->withSession($this->adminSession())->put("/admin/schemes/update/{$edited->id}", [
            'plan_name' => $edited->plan_name,
            'scheme_type' => 'Saving',
            'output_type' => 'Gold',
            'saving_frequency' => 'Monthly',
            'min_amount' => $edited->min_amount,
            'max_amount' => $edited->max_amount,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 24,
            'max_tenure' => $edited->max_tenure,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'plan_status' => 'Active',
        ]);

        $this->assertSame('Daily', $untouched->fresh()->saving_frequency);
        $this->assertSame(6, $untouched->fresh()->plan_tenure);
    }

    public function test_add_scheme_rejects_invalid_saving_frequency(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $this->validAddSchemePayload([
            'saving_frequency' => 'Yearly', // not a real DB enum value
        ]));

        $response->assertSessionHasErrors('saving_frequency');
        $this->assertDatabaseMissing('schemes', ['plan_name' => 'Tenure Config Plan']);
    }

    public function test_add_scheme_rejects_missing_saving_frequency(): void
    {
        $payload = $this->validAddSchemePayload();
        unset($payload['saving_frequency']);

        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $payload);

        $response->assertSessionHasErrors('saving_frequency');
    }

    public function test_add_scheme_rejects_non_integer_plan_tenure(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $this->validAddSchemePayload([
            'plan_tenure' => 'six months',
        ]));

        $response->assertSessionHasErrors('plan_tenure');
    }

    public function test_add_scheme_requires_plan_tenure_unless_unlimited(): void
    {
        $payload = $this->validAddSchemePayload();
        unset($payload['plan_tenure']);

        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $payload);

        $response->assertSessionHasErrors('plan_tenure');
    }

    public function test_add_scheme_does_not_require_plan_tenure_when_unlimited(): void
    {
        $payload = $this->validAddSchemePayload(['plan_tenure_unit' => 'Unlimited', 'max_tenure' => null]);
        unset($payload['plan_tenure']);

        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $payload);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schemes', ['plan_name' => 'Tenure Config Plan', 'plan_tenure' => null]);
    }

    // -----------------------------------------------------------------
    // Exchange scheme behavior remains correct
    // -----------------------------------------------------------------

    public function test_add_exchange_scheme_still_works_with_saving_frequency_and_tenure(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', [
            'plan_name' => 'Exchange Tenure Plan',
            'scheme_type' => 'Exchange',
            'exchange_type' => 'Gold',
            'saving_frequency' => 'Monthly',
            'min_gold' => 2,
            'max_gold' => 50,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 3,
            'max_tenure' => 40,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'output_type' => 'Gold',
            'plan_status' => 'Active',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schemes', [
            'plan_name' => 'Exchange Tenure Plan',
            'scheme_type' => 'Exchange',
            'saving_frequency' => 'Monthly',
            'plan_tenure' => 3,
            'min_gold' => 2,
            'max_gold' => 50,
        ]);
    }

    public function test_add_exchange_scheme_with_unlimited_tenure_nulls_out_plan_tenure_and_max_tenure(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', [
            'plan_name' => 'Exchange Unlimited Plan',
            'scheme_type' => 'Exchange',
            'exchange_type' => 'Gold',
            'saving_frequency' => 'Daily',
            'min_gold' => 2,
            'max_gold' => 50,
            'plan_tenure_unit' => 'Unlimited',
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'output_type' => 'Gold',
            'plan_status' => 'Active',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schemes', [
            'plan_name' => 'Exchange Unlimited Plan',
            'plan_tenure' => null,
            'max_tenure' => null,
        ]);
    }
}
