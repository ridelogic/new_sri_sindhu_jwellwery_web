<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\UserWallet;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 12 — Transaction Safety & Scheme/Exchange Validation. Covers exactly
 * the 5 approved items from the Phase 12 brief:
 *  1. payByShop(): rollback on the "Scheme already completed" / "Scheme
 *     already early exited" early returns.
 *  2. ExchangeApprovalController::approve(): validates net_gold_weight,
 *     todays_gold_rate, purity_percentage, melting_deduction_percent.
 *  3. An already-approved/rejected exchange cannot be approved or rejected
 *     again (approved values can't be silently overwritten).
 *  4. SchemeinfoController::show() redirects to the real 'admin.schemes'
 *     route instead of crashing on a nonexistent route name.
 *  5. Scheme range validation: min_amount <= max_amount, min_gold <= max_gold.
 */
class Phase12TransactionSafetyValidationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();

        // Test-only schema correction (same fix already applied in
        // SchemeManagementAuditTest::setUp()): the shared CreatesLegacyTables
        // trait's schemes.saving_frequency has no DEFAULT, so sqlite enforces
        // NOT NULL strictly on insert. The real MySQL column is also NOT
        // NULL with no explicit DEFAULT, but MySQL silently stores 'Daily'
        // for an omitted ENUM NOT NULL column (a MySQL-specific implicit
        // ENUM default sqlite does not replicate). AddschemeServices::
        // createScheme() never reads/sets saving_frequency at all — a
        // separate, pre-existing, out-of-scope bug already reported in
        // Phase 10 — so this default lets Add Scheme tests reach the actual
        // range-validation behavior under test instead of an unrelated
        // sqlite-only 500.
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
            'plan_name' => 'Tx Safety Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Monthly',
            'min_amount' => 100, 'max_amount' => 100000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ], $overrides)));
    }

    protected function makeExchangeScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'Tx Safety Exchange Plan', 'scheme_type' => 'Exchange', 'saving_frequency' => 'Daily',
            'min_gold' => 1, 'max_gold' => 100, 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 1, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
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

    /** A real, minimal 1x1 PNG — avoids the GD dependency UploadedFile::fake()->image() needs. */
    protected function fakeImage(string $name): \Illuminate\Http\UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        return \Illuminate\Http\UploadedFile::fake()->createWithContent($name, $png);
    }

    // -----------------------------------------------------------------
    // 1. payByShop() rollback on "already completed" / "already early exited"
    // -----------------------------------------------------------------

    public function test_already_completed_scheme_rolls_back_and_does_not_leave_a_transaction_open(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();
        $userScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 100,
            'saving_frequency' => 'Monthly', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 1200, 'installments_paid' => 12, 'status' => 1, 'joined_at' => now(),
        ]);

        $levelBefore = DB::transactionLevel();

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'already-completed-1',
        ]);

        $response->assertSessionHas('error', 'Scheme already completed');
        $this->assertSame($levelBefore, DB::transactionLevel());
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_already_early_exited_scheme_rolls_back_and_does_not_leave_a_transaction_open(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();
        $userScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 100,
            'saving_frequency' => 'Monthly', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 500, 'installments_paid' => 5, 'status' => 2, 'joined_at' => now(),
        ]);

        $levelBefore = DB::transactionLevel();

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'already-exited-1',
        ]);

        $response->assertSessionHas('error', 'Scheme already early exited');
        $this->assertSame($levelBefore, DB::transactionLevel());
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_an_active_scheme_payment_still_works_normally(): void
    {
        // Regression guard: the two new rollbacks must not affect the normal
        // success path.
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();
        $userScheme = UserScheme::create([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 100,
            'saving_frequency' => 'Monthly', 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
        ]);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 650, 'idempotency_key' => 'still-works-1',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('scheme_payments', 1);
        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertEquals(0.1, round($wallet->gold_balance, 6));
    }

    // -----------------------------------------------------------------
    // 2. Exchange approval — validate numeric inputs
    // -----------------------------------------------------------------

    protected function makePendingExchange(Scheme $scheme, array $overrides = []): array
    {
        $user = $this->makeUser();
        $userScheme = UserScheme::create(array_merge([
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'join_amount' => 0,
            'saving_frequency' => 'Daily', 'plan_tenure' => 1, 'plan_tenure_unit' => 'Months',
            'total_paid' => 0, 'installments_paid' => 0, 'status' => 0, 'joined_at' => now(),
            'exchange_status' => 0,
        ], $overrides));

        return [$user, $userScheme];
    }

    public function test_approve_rejects_missing_numeric_exchange_fields(): void
    {
        $scheme = $this->makeExchangeScheme();
        [, $userScheme] = $this->makePendingExchange($scheme);

        $response = $this->withSession($this->adminSession())->post("/admin/exchange-approve/{$userScheme->id}", [
            'exchange_image' => $this->fakeImage('e.png'),
            // net_gold_weight, todays_gold_rate, purity_percentage, melting_deduction_percent all omitted
        ]);

        $response->assertSessionHasErrors([
            'net_gold_weight', 'todays_gold_rate', 'purity_percentage', 'melting_deduction_percent',
        ]);
        $this->assertSame(0, (int) $userScheme->fresh()->exchange_status);
        $this->assertNull($userScheme->fresh()->exchange_value);
    }

    public function test_approve_rejects_non_numeric_and_out_of_range_exchange_fields(): void
    {
        $scheme = $this->makeExchangeScheme();
        [, $userScheme] = $this->makePendingExchange($scheme);

        $response = $this->withSession($this->adminSession())->post("/admin/exchange-approve/{$userScheme->id}", [
            'exchange_image' => $this->fakeImage('e.png'),
            'net_gold_weight' => 'not-a-number',
            'todays_gold_rate' => -100,
            'purity_percentage' => 150, // over 100%
            'melting_deduction_percent' => -5,
        ]);

        $response->assertSessionHasErrors([
            'net_gold_weight', 'todays_gold_rate', 'purity_percentage', 'melting_deduction_percent',
        ]);
        $this->assertSame(0, (int) $userScheme->fresh()->exchange_status);
    }

    public function test_approve_still_requires_the_exchange_image(): void
    {
        $scheme = $this->makeExchangeScheme();
        [, $userScheme] = $this->makePendingExchange($scheme);

        $response = $this->withSession($this->adminSession())->post("/admin/exchange-approve/{$userScheme->id}", [
            'net_gold_weight' => 10, 'todays_gold_rate' => 6500, 'purity_percentage' => 91.6,
            'melting_deduction_percent' => 2,
        ]);

        $response->assertSessionHasErrors('exchange_image');
        $this->assertSame(0, (int) $userScheme->fresh()->exchange_status);
    }

    public function test_approve_succeeds_with_valid_numeric_inputs(): void
    {
        $scheme = $this->makeExchangeScheme();
        [, $userScheme] = $this->makePendingExchange($scheme);

        $response = $this->withSession($this->adminSession())->post("/admin/exchange-approve/{$userScheme->id}", [
            'exchange_image' => $this->fakeImage('e.png'),
            'net_gold_weight' => 10, 'todays_gold_rate' => 6500, 'purity_percentage' => 91.6,
            'melting_deduction_percent' => 2,
        ]);

        $response->assertSessionHas('success');
        $fresh = $userScheme->fresh();
        $this->assertSame(1, (int) $fresh->exchange_status);
        $this->assertGreaterThan(0, (float) $fresh->exchange_value);
    }

    // -----------------------------------------------------------------
    // 3. Already-decided exchange cannot be approved/rejected again
    // -----------------------------------------------------------------

    public function test_an_already_approved_exchange_cannot_be_approved_again(): void
    {
        $scheme = $this->makeExchangeScheme();
        [, $userScheme] = $this->makePendingExchange($scheme);

        $this->withSession($this->adminSession())->post("/admin/exchange-approve/{$userScheme->id}", [
            'exchange_image' => $this->fakeImage('e1.png'),
            'net_gold_weight' => 10, 'todays_gold_rate' => 6500, 'purity_percentage' => 91.6,
            'melting_deduction_percent' => 2,
        ]);
        $firstValue = $userScheme->fresh()->final_adjusted_amount;
        $firstApprovedAt = $userScheme->fresh()->approved_at;

        $response = $this->withSession($this->adminSession())->post("/admin/exchange-approve/{$userScheme->id}", [
            'exchange_image' => $this->fakeImage('e2.png'),
            'net_gold_weight' => 999, 'todays_gold_rate' => 9999, 'purity_percentage' => 99.9,
            'melting_deduction_percent' => 0,
        ]);

        $response->assertSessionHas('error');
        $fresh = $userScheme->fresh();
        $this->assertEquals($firstValue, $fresh->final_adjusted_amount, 'Approved values must not be overwritten by a second approval attempt.');
        $this->assertEquals($firstApprovedAt, $fresh->approved_at);
    }

    public function test_an_already_rejected_exchange_cannot_be_approved(): void
    {
        $scheme = $this->makeExchangeScheme();
        [, $userScheme] = $this->makePendingExchange($scheme);

        $this->withSession($this->adminSession())->post("/admin/exchange-reject/{$userScheme->id}");
        $this->assertSame(2, (int) $userScheme->fresh()->exchange_status);

        $response = $this->withSession($this->adminSession())->post("/admin/exchange-approve/{$userScheme->id}", [
            'exchange_image' => $this->fakeImage('e.png'),
            'net_gold_weight' => 10, 'todays_gold_rate' => 6500, 'purity_percentage' => 91.6,
            'melting_deduction_percent' => 2,
        ]);

        $response->assertSessionHas('error');
        $this->assertSame(2, (int) $userScheme->fresh()->exchange_status); // still rejected, not flipped to approved
        $this->assertNull($userScheme->fresh()->exchange_value);
    }

    public function test_an_already_approved_exchange_cannot_be_rejected(): void
    {
        $scheme = $this->makeExchangeScheme();
        [, $userScheme] = $this->makePendingExchange($scheme);

        $this->withSession($this->adminSession())->post("/admin/exchange-approve/{$userScheme->id}", [
            'exchange_image' => $this->fakeImage('e.png'),
            'net_gold_weight' => 10, 'todays_gold_rate' => 6500, 'purity_percentage' => 91.6,
            'melting_deduction_percent' => 2,
        ]);
        $approvedBy = $userScheme->fresh()->approved_by;
        $approvedAt = $userScheme->fresh()->approved_at;

        $response = $this->withSession($this->adminSession())->post("/admin/exchange-reject/{$userScheme->id}");

        $response->assertSessionHas('error');
        $fresh = $userScheme->fresh();
        $this->assertSame(1, (int) $fresh->exchange_status); // still approved, not flipped to rejected
        $this->assertEquals($approvedBy, $fresh->approved_by);
        $this->assertEquals($approvedAt, $fresh->approved_at);
    }

    public function test_a_pending_exchange_can_still_be_rejected_normally(): void
    {
        $scheme = $this->makeExchangeScheme();
        [, $userScheme] = $this->makePendingExchange($scheme);

        $response = $this->withSession($this->adminSession())->post("/admin/exchange-reject/{$userScheme->id}");

        $response->assertSessionHas('success');
        $this->assertSame(2, (int) $userScheme->fresh()->exchange_status);
    }

    // -----------------------------------------------------------------
    // 4. SchemeinfoController::show() redirect fix
    // -----------------------------------------------------------------

    public function test_viewing_a_nonexistent_scheme_redirects_instead_of_crashing(): void
    {
        $response = $this->withSession($this->adminSession())
            ->get(route('admin.schemes.view', ['id' => 999999]));

        $response->assertRedirect(route('admin.schemes'));
        $response->assertSessionHas('error', 'Scheme not found');
    }

    public function test_viewing_an_existing_scheme_still_works(): void
    {
        $scheme = $this->makeSavingScheme();

        $response = $this->withSession($this->adminSession())
            ->get(route('admin.schemes.view', ['id' => $scheme->id]));

        $response->assertOk();
        $response->assertSee($scheme->plan_name);
    }

    // -----------------------------------------------------------------
    // 5. Scheme range validation
    // -----------------------------------------------------------------

    protected function validAddSchemePayload(array $overrides = []): array
    {
        return array_merge([
            'plan_name' => 'Range Test Plan',
            'scheme_type' => 'Saving',
            'saving_frequency' => 'Monthly',
            'min_amount' => 500,
            'max_amount' => 50000,
            'plan_tenure_unit' => 'Months',
            'plan_tenure' => 12,
            'max_tenure' => 12,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'output_type' => 'Gold',
            'plan_status' => 'Active',
        ], $overrides);
    }

    public function test_add_scheme_rejects_min_amount_greater_than_max_amount(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $this->validAddSchemePayload([
            'min_amount' => 5000, 'max_amount' => 1000,
        ]));

        $response->assertSessionHasErrors('max_amount');
        $this->assertDatabaseCount('schemes', 0);
    }

    public function test_add_scheme_rejects_min_gold_greater_than_max_gold(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $this->validAddSchemePayload([
            'scheme_type' => 'Exchange', 'min_amount' => null, 'max_amount' => null,
            'min_gold' => 50, 'max_gold' => 10, 'exchange_type' => 'Gold',
        ]));

        $response->assertSessionHasErrors('max_gold');
        $this->assertDatabaseCount('schemes', 0);
    }

    public function test_add_scheme_accepts_equal_min_and_max_amount(): void
    {
        // gte allows equality — a fixed, single-amount plan is legitimate.
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $this->validAddSchemePayload([
            'min_amount' => 1000, 'max_amount' => 1000,
        ]));

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('schemes', 1);
    }

    public function test_add_scheme_with_valid_range_still_works_normally(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $this->validAddSchemePayload());

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schemes', ['plan_name' => 'Range Test Plan', 'min_amount' => 500, 'max_amount' => 50000]);
    }

    public function test_add_exchange_scheme_with_valid_gold_range_still_works_normally(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/schemes/store', $this->validAddSchemePayload([
            'scheme_type' => 'Exchange', 'min_amount' => null, 'max_amount' => null,
            'min_gold' => 2, 'max_gold' => 20, 'exchange_type' => 'Gold',
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('schemes', ['plan_name' => 'Range Test Plan', 'min_gold' => 2, 'max_gold' => 20]);
    }

    protected function validEditSchemePayload(Scheme $scheme, array $overrides = []): array
    {
        return array_merge([
            'plan_name' => $scheme->plan_name,
            'scheme_type' => $scheme->scheme_type,
            'output_type' => 'Gold',
            'min_amount' => $scheme->min_amount,
            'max_amount' => $scheme->max_amount,
            'min_gold' => $scheme->min_gold,
            'max_gold' => $scheme->max_gold,
            'saving_frequency' => $scheme->saving_frequency ?? 'Daily',
            'plan_tenure_unit' => $scheme->plan_tenure_unit ?? 'Months',
            'plan_tenure' => $scheme->plan_tenure ?? 6,
            'bonus_applicable' => 'No',
            'early_exit_allowed' => 'No',
            'plan_status' => 'Active',
        ], $overrides);
    }

    public function test_edit_scheme_rejects_min_amount_greater_than_max_amount(): void
    {
        $scheme = $this->makeSavingScheme();

        $response = $this->withSession($this->adminSession())->put("/admin/schemes/update/{$scheme->id}", $this->validEditSchemePayload($scheme, [
            'min_amount' => 9000, 'max_amount' => 100,
        ]));

        $response->assertSessionHasErrors('max_amount');
        $this->assertEquals(100, $scheme->fresh()->min_amount); // unchanged — original value preserved
    }

    public function test_edit_scheme_rejects_min_gold_greater_than_max_gold(): void
    {
        $scheme = $this->makeExchangeScheme();

        $response = $this->withSession($this->adminSession())->put("/admin/schemes/update/{$scheme->id}", $this->validEditSchemePayload($scheme, [
            'min_gold' => 80, 'max_gold' => 5,
        ]));

        $response->assertSessionHasErrors('max_gold');
        $this->assertEquals(1, $scheme->fresh()->min_gold); // unchanged — original value preserved
    }

    public function test_edit_scheme_does_not_apply_gold_range_check_to_a_saving_scheme(): void
    {
        // A Saving-type scheme's min_gold/max_gold are irrelevant legacy
        // nulls/zeros and must never block an otherwise-valid edit.
        $scheme = $this->makeSavingScheme(['min_gold' => null, 'max_gold' => null]);

        $response = $this->withSession($this->adminSession())->put("/admin/schemes/update/{$scheme->id}", $this->validEditSchemePayload($scheme, [
            'min_amount' => 200, 'max_amount' => 2000,
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertEquals(2000, (float) $scheme->fresh()->max_amount);
    }

    public function test_edit_scheme_with_valid_range_still_works_normally(): void
    {
        $scheme = $this->makeSavingScheme();

        $response = $this->withSession($this->adminSession())->put("/admin/schemes/update/{$scheme->id}", $this->validEditSchemePayload($scheme, [
            'min_amount' => 250, 'max_amount' => 75000,
        ]));

        $response->assertSessionHasNoErrors();
        $this->assertEquals(75000, (float) $scheme->fresh()->max_amount);
    }
}
