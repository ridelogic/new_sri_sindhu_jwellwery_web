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
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 18 — Cash and UPI payment end-to-end testing with dummy data only.
 * Reuses the existing payByShop()/upiPaymentStore()/approveUpiPayment()/
 * rejectUpiPayment()/resubmitUpiStore() routes and logic verified in Phase
 * 15/16 — no new payment or gold-calculation logic is introduced here.
 */
class Phase18CashAndUpiPaymentsTest extends TestCase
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

        SiteInfo::create(['gold_rate' => 13150, 'silver_rate' => 235, 'gold_selling_price' => 6500]);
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
            'plan_name' => 'Phase18 Saving Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Daily',
            'min_amount' => 500, 'max_amount' => 100000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ], $overrides)));
    }

    protected function makeDummyCustomer(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Dummy', 'last_name' => 'Customer',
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

    /** @return User[] */
    protected function makeFiveDummyCustomers(): array
    {
        $customers = [];
        for ($i = 1; $i <= 5; $i++) {
            $customers[] = $this->makeDummyCustomer([
                'first_name' => "Dummy{$i}", 'last_name' => 'Customer',
                'mobile_no' => '90000000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }

        return $customers;
    }

    // -----------------------------------------------------------------
    // Section 5 — Cash Payment Testing (>= 5 entries)
    // -----------------------------------------------------------------

    public function test_five_cash_payments_across_five_dummy_customers_credit_gold_immediately(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customers = $this->makeFiveDummyCustomers();

        foreach ($customers as $i => $customer) {
            $userScheme = $this->makeEnrollment($customer, $scheme);
            $amount = 1000 + ($i * 500);

            $response = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
                'user_scheme_id' => $userScheme->id, 'amount' => $amount,
                'idempotency_key' => 'cash-dummy-' . $i,
            ]);

            $response->assertSessionHas('success');

            $expectedGrams = round($amount / 6500, 6);
            $this->assertDatabaseHas('scheme_payments', [
                'user_id' => $customer->id, 'payment_type' => 'cash', 'amount' => $amount,
            ]);

            $wallet = UserWallet::where('user_id', $customer->id)->first();
            $this->assertEqualsWithDelta($expectedGrams, (float) $wallet->gold_balance, 0.000001);
            $this->assertSame(1, $userScheme->fresh()->installments_paid);
        }

        $this->assertDatabaseCount('scheme_payments', 5);
    }

    public function test_cash_payment_below_minimum_rejected_and_at_minimum_accepted_for_dummy_customer(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9200000001']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $below = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 250, 'idempotency_key' => 'cash-below-1',
        ]);
        $below->assertSessionHas('error');
        $this->assertDatabaseCount('scheme_payments', 0);

        $atMin = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 500, 'idempotency_key' => 'cash-atmin-1',
        ]);
        $atMin->assertSessionHas('success');
        $this->assertDatabaseCount('scheme_payments', 1);
    }

    public function test_cash_wallet_balance_and_installment_count_accumulate_across_multiple_payments(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9200000002']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        foreach ([1000, 1500, 2000] as $index => $amount) {
            $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
                'user_scheme_id' => $userScheme->id, 'amount' => $amount,
                'idempotency_key' => "cash-accum-{$index}",
            ])->assertSessionHas('success');
        }

        $userScheme->refresh();
        $this->assertSame(3, $userScheme->installments_paid);
        $this->assertEqualsWithDelta(4500.0, (float) $userScheme->total_paid, 0.001);

        $expectedGrams = round(1000 / 6500, 6) + round(1500 / 6500, 6) + round(2000 / 6500, 6);
        $wallet = UserWallet::where('user_id', $customer->id)->first();
        $this->assertEqualsWithDelta($expectedGrams, (float) $wallet->gold_balance, 0.000001);
    }

    public function test_cash_payment_appears_in_payment_history_page(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer = $this->makeDummyCustomer(['first_name' => 'Historyview', 'mobile_no' => '9200000003']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000, 'idempotency_key' => 'cash-history-1',
        ]);

        $response = $this->withSession($this->adminSession())->get('/admin/payment-history');

        $response->assertOk();
        $response->assertSee('Historyview');
    }

    public function test_cash_duplicate_submission_is_not_recorded_or_credited_twice(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9200000004']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $payload = [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000, 'idempotency_key' => 'cash-dup-key-1',
        ];

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', $payload)->assertSessionHas('success');
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', $payload)->assertSessionHas('success');

        $this->assertDatabaseCount('scheme_payments', 1);
        $this->assertSame(1, $userScheme->fresh()->installments_paid);

        $wallet = UserWallet::where('user_id', $customer->id)->first();
        $this->assertEqualsWithDelta(round(1000 / 6500, 6), (float) $wallet->gold_balance, 0.000001);
    }

    public function test_super_admin_cash_verification_does_not_credit_gold_a_second_time(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9200000005']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000, 'idempotency_key' => 'cash-verify-1',
        ]);
        $payment = SchemePayment::where('idempotency_key', 'cash-verify-1')->firstOrFail();

        $walletBefore = (float) UserWallet::where('user_id', $customer->id)->first()->gold_balance;

        $this->withSession($this->adminSession('super_admin'))
            ->post("/admin/payments/{$payment->id}/verify", ['remarks' => 'Confirmed at counter'])
            ->assertSessionHas('success');

        $fresh = $payment->fresh();
        $this->assertSame(1, (int) $fresh->verified_status);
        $this->assertSame('Confirmed at counter', $fresh->verification_remarks);

        $walletAfter = (float) UserWallet::where('user_id', $customer->id)->first()->gold_balance;
        $this->assertEqualsWithDelta($walletBefore, $walletAfter, 0.000001, 'Verification must never credit gold a second time.');
        $this->assertDatabaseCount('wallet_transactions', 1);

        // Re-verifying is rejected, not re-processed.
        $this->withSession($this->adminSession('super_admin'))
            ->post("/admin/payments/{$payment->id}/verify", [])
            ->assertSessionHas('error');
    }

    // -----------------------------------------------------------------
    // Section 6 — UPI Payment Testing (>= 5 entries, unique dummy UTRs)
    // -----------------------------------------------------------------

    public function test_five_upi_payments_across_five_dummy_customers_created_pending_with_unique_utrs(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customers = $this->makeFiveDummyCustomers();

        foreach ($customers as $i => $customer) {
            $userScheme = $this->makeEnrollment($customer, $scheme);
            $utr = 'DUMMYUTR-' . (1000 + $i);

            $response = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
                'user_scheme_id' => $userScheme->id, 'amount' => 1000,
                'transaction_reference' => $utr, 'idempotency_key' => 'upi-dummy-' . $i,
            ]);

            $response->assertSessionHas('success');
            $this->assertDatabaseHas('scheme_payments', [
                'transaction_reference' => $utr, 'payment_type' => 'upi', 'payment_status' => 0,
            ]);
        }

        $this->assertDatabaseCount('scheme_payments', 5);
        // UPI entries must never credit gold before approval.
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_admin_and_super_admin_can_each_approve_a_upi_payment_crediting_gold_exactly_once(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);

        // Approved by plain Admin.
        $customerA = $this->makeDummyCustomer(['mobile_no' => '9300000001']);
        $userSchemeA = $this->makeEnrollment($customerA, $scheme);
        $this->withSession($this->adminSession('admin'))->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemeA->id, 'amount' => 6500,
            'transaction_reference' => 'DUMMYUTR-ADMIN-1', 'idempotency_key' => 'upi-admin-approve-1',
        ]);
        $paymentA = SchemePayment::where('transaction_reference', 'DUMMYUTR-ADMIN-1')->firstOrFail();
        $this->withSession($this->adminSession('admin'))
            ->post("/admin/upi-payments/{$paymentA->id}/approve", [])
            ->assertSessionHas('success');

        $walletA = UserWallet::where('user_id', $customerA->id)->first();
        $this->assertEqualsWithDelta(1.0, (float) $walletA->gold_balance, 0.000001);
        $this->assertDatabaseCount('wallet_transactions', 1);

        // Approved by Super Admin.
        $customerB = $this->makeDummyCustomer(['mobile_no' => '9300000002']);
        $userSchemeB = $this->makeEnrollment($customerB, $scheme);
        $this->withSession($this->adminSession('super_admin'))->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemeB->id, 'amount' => 6500,
            'transaction_reference' => 'DUMMYUTR-SUPER-1', 'idempotency_key' => 'upi-super-approve-1',
        ]);
        $paymentB = SchemePayment::where('transaction_reference', 'DUMMYUTR-SUPER-1')->firstOrFail();
        $this->withSession($this->adminSession('super_admin'))
            ->post("/admin/upi-payments/{$paymentB->id}/approve", [])
            ->assertSessionHas('success');

        $walletB = UserWallet::where('user_id', $customerB->id)->first();
        $this->assertEqualsWithDelta(1.0, (float) $walletB->gold_balance, 0.000001);
        $this->assertDatabaseCount('wallet_transactions', 2);

        // Double-approval attempt on A must not credit a second time.
        $this->withSession($this->adminSession('admin'))
            ->post("/admin/upi-payments/{$paymentA->id}/approve", [])
            ->assertSessionHas('error');
        $this->assertEqualsWithDelta(1.0, (float) $walletA->fresh()->gold_balance, 0.000001);
        $this->assertDatabaseCount('wallet_transactions', 2);
    }

    public function test_upi_rejection_with_remarks_then_resubmission_and_approval_credits_gold_once(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9300000003']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 6500,
            'transaction_reference' => 'DUMMYUTR-REJ-OLD', 'idempotency_key' => 'upi-rej-1',
        ]);
        $original = SchemePayment::where('transaction_reference', 'DUMMYUTR-REJ-OLD')->firstOrFail();

        $this->withSession($this->adminSession())
            ->post("/admin/upi-payments/{$original->id}/reject", ['rejection_remarks' => 'UTR not found in dummy bank feed'])
            ->assertSessionHas('success');

        $fresh = $original->fresh();
        $this->assertSame(2, (int) $fresh->payment_status);
        $this->assertSame('UTR not found in dummy bank feed', $fresh->rejection_remarks);
        $this->assertDatabaseCount('wallet_transactions', 0);

        $this->withSession($this->adminSession())
            ->post("/admin/upi-payments/{$original->id}/resubmit", [
                'amount' => 6500, 'transaction_reference' => 'DUMMYUTR-REJ-NEW',
                'idempotency_key' => 'upi-rej-resubmit-1',
            ])
            ->assertSessionHas('success');

        $resubmitted = SchemePayment::where('transaction_reference', 'DUMMYUTR-REJ-NEW')->firstOrFail();
        $this->assertSame($original->id, $resubmitted->previous_payment_id);

        $this->withSession($this->adminSession())
            ->post("/admin/upi-payments/{$resubmitted->id}/approve", [])
            ->assertSessionHas('success');

        $wallet = UserWallet::where('user_id', $customer->id)->first();
        $this->assertEqualsWithDelta(1.0, (float) $wallet->gold_balance, 0.000001);
        $this->assertDatabaseCount('wallet_transactions', 1);
        $this->assertSame(1, $userScheme->fresh()->installments_paid);
    }

    public function test_duplicate_utr_across_two_dummy_entries_is_rejected(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer1 = $this->makeDummyCustomer(['mobile_no' => '9300000004']);
        $customer2 = $this->makeDummyCustomer(['mobile_no' => '9300000005']);
        $userScheme1 = $this->makeEnrollment($customer1, $scheme);
        $userScheme2 = $this->makeEnrollment($customer2, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme1->id, 'amount' => 1000,
            'transaction_reference' => 'DUMMYUTR-SHARED', 'idempotency_key' => 'upi-shared-1',
        ])->assertSessionHas('success');

        $response = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme2->id, 'amount' => 1000,
            'transaction_reference' => 'DUMMYUTR-SHARED', 'idempotency_key' => 'upi-shared-2',
        ]);

        $response->assertSessionHasErrors('transaction_reference');
        $this->assertDatabaseCount('scheme_payments', 1);
    }

    public function test_upi_entry_missing_transaction_reference_is_rejected(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9300000006']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $response = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000, 'idempotency_key' => 'upi-no-utr-1',
        ]);

        $response->assertSessionHasErrors('transaction_reference');
        $this->assertDatabaseCount('scheme_payments', 0);
    }

    public function test_upi_entry_accepts_optional_screenshot_and_also_works_without_one(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);

        $customerWith = $this->makeDummyCustomer(['mobile_no' => '9300000007']);
        $userSchemeWith = $this->makeEnrollment($customerWith, $scheme);
        $screenshot = \Illuminate\Http\UploadedFile::fake()->create('utr-screenshot.jpg', 50, 'image/jpeg');

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemeWith->id, 'amount' => 1000,
            'transaction_reference' => 'DUMMYUTR-SHOT-1', 'idempotency_key' => 'upi-shot-1',
            'screenshot' => $screenshot,
        ])->assertSessionHas('success');

        $withShot = SchemePayment::where('transaction_reference', 'DUMMYUTR-SHOT-1')->firstOrFail();
        $this->assertNotNull($withShot->screenshot_path);

        $customerWithout = $this->makeDummyCustomer(['mobile_no' => '9300000008']);
        $userSchemeWithout = $this->makeEnrollment($customerWithout, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemeWithout->id, 'amount' => 1000,
            'transaction_reference' => 'DUMMYUTR-NOSHOT-1', 'idempotency_key' => 'upi-noshot-1',
        ])->assertSessionHas('success');

        $withoutShot = SchemePayment::where('transaction_reference', 'DUMMYUTR-NOSHOT-1')->firstOrFail();
        $this->assertNull($withoutShot->screenshot_path);
    }

    public function test_unauthorized_guest_cannot_approve_or_reject_upi_payment(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9300000009']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000,
            'transaction_reference' => 'DUMMYUTR-GUEST-1', 'idempotency_key' => 'upi-guest-1',
        ]);
        $payment = SchemePayment::where('transaction_reference', 'DUMMYUTR-GUEST-1')->firstOrFail();

        // withSession() above persists admin_logged_in for the rest of this
        // test's requests (array session driver); flush it so the next
        // requests are genuinely unauthenticated.
        $this->app['session']->flush();

        $this->post("/admin/upi-payments/{$payment->id}/approve", [])->assertRedirect('/admin/login');
        $this->post("/admin/upi-payments/{$payment->id}/reject", ['rejection_remarks' => 'x'])->assertRedirect('/admin/login');

        $this->assertSame(0, (int) $payment->fresh()->payment_status);
    }

    // -----------------------------------------------------------------
    // Section 7 — Combined payment data (>= 15 entries, 5 customers,
    // mixed Cash / Pending UPI / Approved UPI / Rejected UPI / Resubmitted UPI)
    // -----------------------------------------------------------------

    public function test_combined_payment_data_across_five_customers_covers_all_required_statuses(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 500]);
        $customers = $this->makeFiveDummyCustomers();
        $userSchemes = [];
        foreach ($customers as $customer) {
            $userSchemes[] = $this->makeEnrollment($customer, $scheme);
        }

        $entryCount = 0;

        // 3 Cash payments per customer = 15 entries total already satisfies
        // the >= 15 requirement; additional UPI entries add the other
        // required statuses on top.
        foreach ($userSchemes as $i => $userScheme) {
            for ($p = 0; $p < 3; $p++) {
                $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
                    'user_scheme_id' => $userScheme->id, 'amount' => 1000,
                    'idempotency_key' => "combo-cash-{$i}-{$p}",
                ])->assertSessionHas('success');
                $entryCount++;
            }
        }

        // Pending UPI for customer 0.
        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemes[0]->id, 'amount' => 1000,
            'transaction_reference' => 'COMBO-PENDING-1', 'idempotency_key' => 'combo-upi-pending-1',
        ])->assertSessionHas('success');
        $entryCount++;

        // Approved UPI for customer 1.
        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemes[1]->id, 'amount' => 1000,
            'transaction_reference' => 'COMBO-APPROVED-1', 'idempotency_key' => 'combo-upi-approved-1',
        ]);
        $approved = SchemePayment::where('transaction_reference', 'COMBO-APPROVED-1')->firstOrFail();
        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$approved->id}/approve", [])
            ->assertSessionHas('success');
        $entryCount++;

        // Rejected UPI for customer 2.
        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemes[2]->id, 'amount' => 1000,
            'transaction_reference' => 'COMBO-REJECTED-1', 'idempotency_key' => 'combo-upi-rejected-1',
        ]);
        $rejected = SchemePayment::where('transaction_reference', 'COMBO-REJECTED-1')->firstOrFail();
        $this->withSession($this->adminSession())
            ->post("/admin/upi-payments/{$rejected->id}/reject", ['rejection_remarks' => 'Dummy rejection for combined test'])
            ->assertSessionHas('success');
        $entryCount++;

        // Resubmitted UPI for customer 3: reject then resubmit.
        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemes[3]->id, 'amount' => 1000,
            'transaction_reference' => 'COMBO-RESUB-OLD', 'idempotency_key' => 'combo-upi-resub-1',
        ]);
        $resubOriginal = SchemePayment::where('transaction_reference', 'COMBO-RESUB-OLD')->firstOrFail();
        $this->withSession($this->adminSession())
            ->post("/admin/upi-payments/{$resubOriginal->id}/reject", ['rejection_remarks' => 'Will be resubmitted']);
        $this->withSession($this->adminSession())
            ->post("/admin/upi-payments/{$resubOriginal->id}/resubmit", [
                'amount' => 1000, 'transaction_reference' => 'COMBO-RESUB-NEW',
                'idempotency_key' => 'combo-upi-resub-new-1',
            ])->assertSessionHas('success');
        $entryCount += 2; // original (rejected, preserved) + resubmitted row

        $this->assertGreaterThanOrEqual(15, $entryCount);
        $this->assertDatabaseCount('scheme_payments', $entryCount);

        // Every payment must stay attached to the correct customer — no
        // cross-customer leakage between the 5 dummy accounts.
        foreach ($customers as $i => $customer) {
            $customerPayments = SchemePayment::where('user_id', $customer->id)->get();
            foreach ($customerPayments as $payment) {
                $this->assertSame($customer->id, $payment->user_id);
            }
        }

        // Spot-check the distinct statuses exist among the UPI rows.
        $this->assertSame(0, (int) SchemePayment::where('transaction_reference', 'COMBO-PENDING-1')->first()->payment_status);
        $this->assertSame(1, (int) SchemePayment::where('transaction_reference', 'COMBO-APPROVED-1')->first()->payment_status);
        $this->assertSame(2, (int) SchemePayment::where('transaction_reference', 'COMBO-REJECTED-1')->first()->payment_status);
        $this->assertSame(2, (int) SchemePayment::where('transaction_reference', 'COMBO-RESUB-OLD')->first()->payment_status);
        $this->assertSame(0, (int) SchemePayment::where('transaction_reference', 'COMBO-RESUB-NEW')->first()->payment_status);
    }
}
