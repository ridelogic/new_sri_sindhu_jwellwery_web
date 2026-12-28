<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\SchemePayment;
use App\Models\UserWallet;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 15 — Minimum payment rule, Cash entered_by tracking, and the new
 * UPI entry / verification / rejection / resubmission workflow. Razorpay
 * and the mobile API are untouched by this phase — only the Admin Panel's
 * Cash and UPI paths are covered here.
 */
class Phase15UpiPaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createLegacyTables();

        // Same test-only schema correction used in Phases 12/13: the real
        // MySQL schemes.saving_frequency is NOT NULL with no DEFAULT, which
        // sqlite does not replicate on its own.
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
            'plan_name' => 'UPI Test Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Daily',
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
    // Minimum payment rule (Cash)
    // -----------------------------------------------------------------

    public function test_cash_payment_below_minimum_is_rejected(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 200, 'idempotency_key' => 'min-reject-1',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Amount must be at least', session('error'));
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_cash_payment_at_exactly_minimum_is_accepted(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500, 'idempotency_key' => 'min-accept-1',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('scheme_payments', 1);
    }

    public function test_cash_payment_well_above_minimum_is_accepted_no_maximum_enforced(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 50000, 'idempotency_key' => 'min-accept-2',
        ]);

        $response->assertSessionHas('success');
    }

    public function test_cash_payment_records_entered_by_from_session_admin(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme();
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500, 'idempotency_key' => 'entered-by-1',
        ]);

        $this->assertDatabaseHas('scheme_payments', ['idempotency_key' => 'entered-by-1', 'entered_by' => 1]);
    }

    // -----------------------------------------------------------------
    // Regression: Unlimited scheme (max_tenure = NULL) must accept its
    // first cash payment instead of being immediately "completed".
    // -----------------------------------------------------------------

    public function test_unlimited_scheme_cash_payment_is_not_immediately_completed(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['plan_tenure_unit' => 'Unlimited', 'plan_tenure' => null, 'max_tenure' => null, 'min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme, ['plan_tenure' => null, 'plan_tenure_unit' => 'Unlimited']);

        $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500, 'idempotency_key' => 'unlimited-1',
        ]);

        $response->assertSessionHas('success');
        $fresh = $userScheme->fresh();
        $this->assertSame(0, (int) $fresh->status, 'Unlimited scheme must stay Active, not be auto-completed on its first payment.');
        $this->assertNull($fresh->closed_at);
        $this->assertSame(1, $fresh->installments_paid);
    }

    // -----------------------------------------------------------------
    // UPI entry
    // -----------------------------------------------------------------

    public function test_upi_entry_creates_pending_payment_without_crediting_gold(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000,
            'transaction_reference' => 'UTR-100001', 'idempotency_key' => 'upi-entry-1',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('scheme_payments', [
            'transaction_reference' => 'UTR-100001', 'payment_type' => 'upi', 'payment_status' => 0,
        ]);
        $this->assertSame(0, $userScheme->fresh()->installments_paid);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_upi_entry_below_minimum_is_rejected(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 100,
            'transaction_reference' => 'UTR-100002', 'idempotency_key' => 'upi-entry-2',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_upi_entry_rejects_duplicate_transaction_reference(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-DUP', 'idempotency_key' => 'upi-entry-dup-1',
        ])->assertSessionHas('success');

        $response = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-DUP', 'idempotency_key' => 'upi-entry-dup-2',
        ]);

        $response->assertSessionHasErrors('transaction_reference');
        $this->assertDatabaseCount('scheme_payments', 1);
    }

    public function test_upi_entry_duplicate_form_submission_is_not_recorded_twice(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $payload = [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-RESEND', 'idempotency_key' => 'upi-entry-resend-1',
        ];

        $this->withSession($this->adminSession())->post('/admin/upi-payment', $payload)->assertSessionHas('success');
        $this->withSession($this->adminSession())->post('/admin/upi-payment', $payload)->assertSessionHas('success');

        $this->assertDatabaseCount('scheme_payments', 1);
    }

    public function test_upi_entry_blocked_for_blocked_customer(): void
    {
        $user = $this->makeUser(['user_status' => 0]); // blocked
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-BLOCKED', 'idempotency_key' => 'upi-entry-blocked-1',
        ]);

        $response->assertSessionHas('error', 'This customer is blocked and cannot receive new payments.');
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    // -----------------------------------------------------------------
    // UPI approval — credits gold exactly once
    // -----------------------------------------------------------------

    public function test_upi_approval_credits_gold_exactly_once(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 6500,
            'transaction_reference' => 'UTR-APPROVE-1', 'idempotency_key' => 'upi-approve-1',
        ]);

        $payment = SchemePayment::where('transaction_reference', 'UTR-APPROVE-1')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$payment->id}/approve", [
            'remarks' => 'Confirmed in bank statement',
        ])->assertSessionHas('success');

        $payment->refresh();
        $this->assertSame(1, (int) $payment->payment_status);
        $this->assertSame(1, (int) $payment->verified_status);
        $this->assertSame(1, (int) $payment->verified_by);
        $this->assertEqualsWithDelta(1.0, (float) $payment->credited_grams, 0.000001);

        $userScheme->refresh();
        $this->assertSame(1, $userScheme->installments_paid);

        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertEqualsWithDelta(1.0, (float) $wallet->gold_balance, 0.000001);
        $this->assertDatabaseCount('wallet_transactions', 1);

        // Approving again must never double-credit.
        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$payment->id}/approve", [])
            ->assertSessionHas('error');

        $wallet->refresh();
        $this->assertEqualsWithDelta(1.0, (float) $wallet->gold_balance, 0.000001);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    public function test_upi_approval_completes_scheme_when_max_tenure_reached(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100, 'max_tenure' => 1]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 6500,
            'transaction_reference' => 'UTR-COMPLETE-1', 'idempotency_key' => 'upi-complete-1',
        ]);
        $payment = SchemePayment::where('transaction_reference', 'UTR-COMPLETE-1')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$payment->id}/approve", []);

        $fresh = $userScheme->fresh();
        $this->assertSame(1, (int) $fresh->status);
        $this->assertNotNull($fresh->closed_at);
    }

    public function test_upi_approval_on_unlimited_scheme_does_not_auto_complete(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['plan_tenure_unit' => 'Unlimited', 'plan_tenure' => null, 'max_tenure' => null, 'min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme, ['plan_tenure' => null, 'plan_tenure_unit' => 'Unlimited']);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 6500,
            'transaction_reference' => 'UTR-UNLIMITED-1', 'idempotency_key' => 'upi-unlimited-1',
        ]);
        $payment = SchemePayment::where('transaction_reference', 'UTR-UNLIMITED-1')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$payment->id}/approve", []);

        $fresh = $userScheme->fresh();
        $this->assertSame(0, (int) $fresh->status);
        $this->assertNull($fresh->closed_at);
    }

    // -----------------------------------------------------------------
    // UPI rejection — never credits gold, requires remarks
    // -----------------------------------------------------------------

    public function test_upi_rejection_requires_remarks(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-REJECT-1', 'idempotency_key' => 'upi-reject-1',
        ]);
        $payment = SchemePayment::where('transaction_reference', 'UTR-REJECT-1')->firstOrFail();

        $response = $this->withSession($this->adminSession())->post("/admin/upi-payments/{$payment->id}/reject", []);

        $response->assertSessionHasErrors('rejection_remarks');
        $this->assertSame(0, (int) $payment->fresh()->payment_status);
    }

    public function test_upi_rejection_sets_rejected_state_without_crediting_gold(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-REJECT-2', 'idempotency_key' => 'upi-reject-2',
        ]);
        $payment = SchemePayment::where('transaction_reference', 'UTR-REJECT-2')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$payment->id}/reject", [
            'rejection_remarks' => 'UTR not found in bank statement',
        ])->assertSessionHas('success');

        $fresh = $payment->fresh();
        $this->assertSame(2, (int) $fresh->payment_status);
        $this->assertSame(1, (int) $fresh->rejected_by);
        $this->assertSame('UTR not found in bank statement', $fresh->rejection_remarks);
        $this->assertSame(0, $userScheme->fresh()->installments_paid);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    // -----------------------------------------------------------------
    // Resubmission — preserves rejected row, creates a new linked one
    // -----------------------------------------------------------------

    public function test_resubmission_creates_new_linked_payment_and_preserves_original(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-OLD', 'idempotency_key' => 'upi-resubmit-1',
        ]);
        $original = SchemePayment::where('transaction_reference', 'UTR-OLD')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$original->id}/reject", [
            'rejection_remarks' => 'Wrong UTR entered',
        ]);

        $response = $this->withSession($this->adminSession())->post("/admin/upi-payments/{$original->id}/resubmit", [
            'amount' => 500, 'transaction_reference' => 'UTR-NEW',
            'idempotency_key' => 'upi-resubmit-new-1',
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseCount('scheme_payments', 2);

        $original->refresh();
        $this->assertSame(2, (int) $original->payment_status, 'Original rejected row must remain rejected, never edited.');
        $this->assertSame('UTR-OLD', $original->transaction_reference, 'Original transaction reference must be preserved as history.');
        $this->assertSame('Wrong UTR entered', $original->rejection_remarks);

        $resubmitted = SchemePayment::where('transaction_reference', 'UTR-NEW')->firstOrFail();
        $this->assertSame($original->id, $resubmitted->previous_payment_id);
        $this->assertSame(0, (int) $resubmitted->payment_status);
    }

    public function test_resubmit_form_renders_for_a_rejected_payment(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-FORM-1', 'idempotency_key' => 'upi-form-1',
        ]);
        $payment = SchemePayment::where('transaction_reference', 'UTR-FORM-1')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$payment->id}/reject", [
            'rejection_remarks' => 'Needs correction',
        ]);

        $response = $this->withSession($this->adminSession())->get("/admin/upi-payments/{$payment->id}/resubmit");

        $response->assertOk();
        $response->assertSee('UTR-FORM-1');
        $response->assertSee('Needs correction');
    }

    public function test_rejected_payment_cannot_be_resubmitted_twice(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-TWICE-OLD', 'idempotency_key' => 'upi-twice-1',
        ]);
        $original = SchemePayment::where('transaction_reference', 'UTR-TWICE-OLD')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$original->id}/reject", [
            'rejection_remarks' => 'Bad reference',
        ]);

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$original->id}/resubmit", [
            'amount' => 500, 'transaction_reference' => 'UTR-TWICE-NEW-1',
            'idempotency_key' => 'upi-twice-new-1',
        ])->assertSessionHas('success');

        $response = $this->withSession($this->adminSession())->post("/admin/upi-payments/{$original->id}/resubmit", [
            'amount' => 500, 'transaction_reference' => 'UTR-TWICE-NEW-2',
            'idempotency_key' => 'upi-twice-new-2',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('scheme_payments', 2);
    }

    public function test_approving_a_resubmitted_payment_credits_gold_exactly_once(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 6500,
            'transaction_reference' => 'UTR-CYCLE-OLD', 'idempotency_key' => 'upi-cycle-1',
        ]);
        $original = SchemePayment::where('transaction_reference', 'UTR-CYCLE-OLD')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$original->id}/reject", [
            'rejection_remarks' => 'Typo in UTR',
        ]);

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$original->id}/resubmit", [
            'amount' => 6500, 'transaction_reference' => 'UTR-CYCLE-NEW',
            'idempotency_key' => 'upi-cycle-new-1',
        ]);
        $resubmitted = SchemePayment::where('transaction_reference', 'UTR-CYCLE-NEW')->firstOrFail();

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$resubmitted->id}/approve", [])
            ->assertSessionHas('success');

        $this->assertSame(1, $userScheme->fresh()->installments_paid);
        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertEqualsWithDelta(1.0, (float) $wallet->gold_balance, 0.000001);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    // -----------------------------------------------------------------
    // Permissions — plain Admin (not just Super Admin) can verify/reject UPI,
    // unlike existing Cash verification which stays Super-Admin-only.
    // -----------------------------------------------------------------

    public function test_plain_admin_can_approve_upi_payment(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession('admin'))->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-PERM-1', 'idempotency_key' => 'upi-perm-1',
        ]);
        $payment = SchemePayment::where('transaction_reference', 'UTR-PERM-1')->firstOrFail();

        $this->withSession($this->adminSession('admin'))->post("/admin/upi-payments/{$payment->id}/approve", [])
            ->assertSessionHas('success');

        $this->assertSame(1, (int) $payment->fresh()->payment_status);
    }

    public function test_plain_admin_can_reject_upi_payment(): void
    {
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession('admin'))->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500,
            'transaction_reference' => 'UTR-PERM-2', 'idempotency_key' => 'upi-perm-2',
        ]);
        $payment = SchemePayment::where('transaction_reference', 'UTR-PERM-2')->firstOrFail();

        $this->withSession($this->adminSession('admin'))->post("/admin/upi-payments/{$payment->id}/reject", [
            'rejection_remarks' => 'Not matching',
        ])->assertSessionHas('success');

        $this->assertSame(2, (int) $payment->fresh()->payment_status);
    }

    public function test_guest_cannot_access_upi_verification_queue(): void
    {
        $response = $this->get('/admin/upi-verifications');
        $response->assertRedirect('/admin/login');
    }

    // -----------------------------------------------------------------
    // Dashboard figures
    // -----------------------------------------------------------------

    public function test_dashboard_shows_split_cash_and_upi_figures(): void
    {
        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
        $user = $this->makeUser();
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $userScheme = $this->makeEnrollment($user, $scheme);

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000, 'idempotency_key' => 'dash-cash-1',
        ]);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 2000,
            'transaction_reference' => 'UTR-DASH-1', 'idempotency_key' => 'dash-upi-1',
        ]);

        $response = $this->withSession($this->adminSession())->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Total Cash Collections');
        $response->assertSee('Pending UPI Payments');
        $response->assertSee('Verified UPI Collections');
        $response->assertViewHas('total_cash_collections', fn ($value) => (float) $value === 1000.0);
        $response->assertViewHas('pending_upi_payments_count', fn ($value) => (int) $value === 1);
        $response->assertViewHas('verified_upi_collections', fn ($value) => (float) $value === 0.0);
    }
}
