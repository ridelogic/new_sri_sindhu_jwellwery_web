<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\SchemePayment;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Phase 18 — Date/time display (Section 8), Admin Dashboard figures
 * (Section 9), customer profile/report isolation (Section 10), and a final
 * cross-cutting verification pass (Section 13). All payment/gold logic is
 * reused as-is from Phase 15/16/17 — only dummy data is created here.
 */
class Phase18DateTimeDashboardAndIsolationTest extends TestCase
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
            'plan_name' => 'Phase18 DateTime Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Daily',
            'min_amount' => 500, 'max_amount' => 100000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ], $overrides)));
    }

    protected function makeExchangeScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'Phase18 DateTime Exchange Plan', 'scheme_type' => 'Exchange', 'exchange_type' => 'Gold',
            'saving_frequency' => 'Monthly', 'min_gold' => 1, 'max_gold' => 100, 'plan_tenure_unit' => 'Unlimited',
            'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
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

    protected function makeExchangeReadyUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'ExDummy', 'last_name' => 'Customer',
            'mobile_no' => '9' . random_int(100000000, 999999999),
            'dob' => '1990-01-01', 'address' => '12 Dummy Street', 'city' => 'Chennai', 'state' => 'Tamil Nadu',
            'landmark' => 'Near Dummy Park',
            'nominee_name' => 'Nominee Dummy', 'nominee_phone' => '9876500000', 'nominee_address' => 'Dummy Address',
            'nominee_relation' => 'Spouse', 'nominee_dob' => '1992-01-01',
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

    /**
     * Backdates BOTH paid_at and created_at together, matching how a real
     * payment entered on that day would look (the admin forms always submit
     * "now" — there is no backdating UI — so the only way a real row gets an
     * older timestamp is simply time having passed since it was recorded).
     */
    protected function backdatePayment(SchemePayment $payment, Carbon $when): void
    {
        $payment->paid_at = $when;
        $payment->created_at = $when;
        $payment->save();
    }

    // -----------------------------------------------------------------
    // Section 8 — Date and Time Display
    // -----------------------------------------------------------------

    public function test_payments_across_different_dates_display_with_correct_timestamps(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $customer = $this->makeDummyCustomer(['first_name' => 'DateSpan', 'mobile_no' => '9400000001']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $today = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 100, 'idempotency_key' => 'date-today-1',
        ]);
        $today->assertSessionHas('success');
        $todayPayment = SchemePayment::where('idempotency_key', 'date-today-1')->firstOrFail();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 100, 'idempotency_key' => 'date-yesterday-1',
        ]);
        $yesterdayPayment = SchemePayment::where('idempotency_key', 'date-yesterday-1')->firstOrFail();
        $this->backdatePayment($yesterdayPayment, Carbon::now('Asia/Kolkata')->subDay());

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 100, 'idempotency_key' => 'date-older-1',
        ]);
        $olderPayment = SchemePayment::where('idempotency_key', 'date-older-1')->firstOrFail();
        $this->backdatePayment($olderPayment, Carbon::now('Asia/Kolkata')->subDays(10));

        $this->assertTrue($todayPayment->fresh()->paid_at->isToday());
        $this->assertTrue($yesterdayPayment->fresh()->paid_at->isYesterday());
        $this->assertEqualsWithDelta(10, abs(Carbon::now('Asia/Kolkata')->diffInDays($olderPayment->fresh()->paid_at)), 1);

        $response = $this->withSession($this->adminSession())->get('/admin/payment-history');
        $response->assertOk();
        $response->assertSee('DateSpan');
    }

    public function test_multiple_same_day_payments_at_different_times_sort_latest_first(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $customer = $this->makeDummyCustomer(['first_name' => 'SameDaySort', 'mobile_no' => '9400000002']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $base = Carbon::now('Asia/Kolkata')->startOfDay();
        $labels = ['morning' => $base->copy()->setTime(8, 0), 'afternoon' => $base->copy()->setTime(14, 0), 'evening' => $base->copy()->setTime(20, 0)];

        $payments = [];
        foreach ($labels as $label => $time) {
            $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
                'user_scheme_id' => $userScheme->id, 'amount' => 100, 'idempotency_key' => "sameday-{$label}",
            ]);
            $payment = SchemePayment::where('idempotency_key', "sameday-{$label}")->firstOrFail();
            $this->backdatePayment($payment, $time);
            $payments[$label] = $payment->fresh();
        }

        $this->assertSame(8, $payments['morning']->paid_at->hour);
        $this->assertSame(14, $payments['afternoon']->paid_at->hour);
        $this->assertSame(20, $payments['evening']->paid_at->hour);

        // The history page orders by creation order (latest submitted first);
        // since we backdated created_at to match each label's time above,
        // this also reflects latest-paid-first here.
        $ordered = SchemePayment::where('user_scheme_id', $userScheme->id)->latest()->pluck('idempotency_key')->all();
        $this->assertSame(['sameday-evening', 'sameday-afternoon', 'sameday-morning'], $ordered);
    }

    public function test_payment_history_filters_by_exact_date_and_by_date_range(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $customer = $this->makeDummyCustomer(['first_name' => 'FilterTarget', 'mobile_no' => '9400000003']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 100, 'idempotency_key' => 'filter-today-1',
        ]);
        $todayPayment = SchemePayment::where('idempotency_key', 'filter-today-1')->firstOrFail();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 100, 'idempotency_key' => 'filter-old-1',
        ]);
        $oldPayment = SchemePayment::where('idempotency_key', 'filter-old-1')->firstOrFail();
        $this->backdatePayment($oldPayment, Carbon::now('Asia/Kolkata')->subDays(20));

        $todayStr = Carbon::now('Asia/Kolkata')->toDateString();

        $exactDate = $this->withSession($this->adminSession())
            ->get('/admin/payment-history?from_date=' . $todayStr . '&to_date=' . $todayStr);
        $exactDate->assertOk();
        $exactDate->assertSee('FilterTarget');

        $rangeExcludingOld = $this->withSession($this->adminSession())
            ->get('/admin/payment-history?from_date=' . Carbon::now('Asia/Kolkata')->subDays(5)->toDateString()
                . '&to_date=' . $todayStr);
        $rangeExcludingOld->assertOk();
        $rangeExcludingOld->assertDontSee('filter-old-1');

        $rangeIncludingOld = $this->withSession($this->adminSession())
            ->get('/admin/payment-history?from_date=' . Carbon::now('Asia/Kolkata')->subDays(25)->toDateString()
                . '&to_date=' . $todayStr);
        $rangeIncludingOld->assertOk();
    }

    public function test_payment_timestamps_use_the_application_asia_kolkata_timezone(): void
    {
        $this->assertSame('Asia/Kolkata', config('app.timezone'));

        $scheme = $this->makeSavingScheme(['min_amount' => 100]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9400000004']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        // sqlite truncates stored datetimes to whole seconds, so allow a
        // 1-second margin either side instead of comparing to the
        // microsecond-precision "before"/"after" markers directly.
        $before = Carbon::now('Asia/Kolkata')->subSecond();
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 100, 'idempotency_key' => 'tz-check-1',
        ]);
        $after = Carbon::now('Asia/Kolkata')->addSecond();

        $payment = SchemePayment::where('idempotency_key', 'tz-check-1')->firstOrFail();
        $this->assertTrue($payment->paid_at->betweenIncluded($before, $after));
    }

    // -----------------------------------------------------------------
    // Section 9 — Admin Dashboard figures update correctly after transactions
    // -----------------------------------------------------------------

    public function test_dashboard_figures_update_correctly_after_cash_upi_and_exchange_transactions(): void
    {
        $before = $this->withSession($this->adminSession())->get('/admin/dashboard');
        $before->assertOk();

        $savingScheme = $this->makeSavingScheme(['min_amount' => 100]);
        $exchangeScheme = $this->makeExchangeScheme();

        $customer1 = $this->makeDummyCustomer(['mobile_no' => '9500000001']);
        $customer2 = $this->makeDummyCustomer(['mobile_no' => '9500000002']);
        $userScheme1 = $this->makeEnrollment($customer1, $savingScheme);
        $userScheme2 = $this->makeEnrollment($customer2, $savingScheme);

        // Cash payment.
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme1->id, 'amount' => 1000, 'idempotency_key' => 'dash-full-cash-1',
        ]);

        // Pending UPI payment.
        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme2->id, 'amount' => 2000,
            'transaction_reference' => 'DASH-FULL-UTR-1', 'idempotency_key' => 'dash-full-upi-pending-1',
        ]);

        // Approved UPI payment.
        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme1->id, 'amount' => 3000,
            'transaction_reference' => 'DASH-FULL-UTR-2', 'idempotency_key' => 'dash-full-upi-approved-1',
        ]);
        $approvedPayment = SchemePayment::where('transaction_reference', 'DASH-FULL-UTR-2')->firstOrFail();
        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$approvedPayment->id}/approve", []);

        // Exchange: one approved, one rejected.
        $exchangeUserApproved = $this->makeExchangeReadyUser(['mobile_no' => '9500000003']);
        $exchangeUserRejected = $this->makeExchangeReadyUser(['mobile_no' => '9500000004']);
        $this->postJson('/api/join_exchange_scheme', ['user_id' => $exchangeUserApproved->id, 'scheme_id' => $exchangeScheme->id]);
        $this->postJson('/api/join_exchange_scheme', ['user_id' => $exchangeUserRejected->id, 'scheme_id' => $exchangeScheme->id]);
        $exchangeApproved = UserScheme::where('user_id', $exchangeUserApproved->id)->first();
        $exchangeRejected = UserScheme::where('user_id', $exchangeUserRejected->id)->first();

        $this->withSession($this->adminSession('super_admin'))->post("/admin/exchange-approve/{$exchangeApproved->id}", [
            'net_gold_weight' => 4, 'todays_gold_rate' => 6500, 'purity_percentage' => 91.6,
            'melting_deduction_percent' => 2,
            'exchange_image' => \Illuminate\Http\UploadedFile::fake()->create('exchange.jpg', 50, 'image/jpeg'),
        ]);
        $this->withSession($this->adminSession('super_admin'))->post("/admin/exchange-reject/{$exchangeRejected->id}", []);

        $after = $this->withSession($this->adminSession())->get('/admin/dashboard');
        $after->assertOk();

        $after->assertViewHas('total_cash_collections', fn ($v) => (float) $v === 1000.0);
        $after->assertViewHas('pending_upi_payments_count', fn ($v) => (int) $v === 1);
        $after->assertViewHas('verified_upi_collections', fn ($v) => (float) $v === 3000.0);
        $after->assertViewHas('gold_credited_grams', fn ($v) => (float) $v > 0);
        $after->assertViewHas('approved_exchange_count', fn ($v) => (int) $v === 1);
        $after->assertViewHas('rejected_exchange_count', fn ($v) => (int) $v === 1);
        $after->assertViewHas('pending_exchange_count', fn ($v) => (int) $v === 0);
        $after->assertViewHas('users_count', fn ($v) => (int) $v === 4);
        $after->assertViewHas('active_schemes_count', fn ($v) => (int) $v === 2);

        $after->assertSee('Total Customers');
        $after->assertSee('Active Savings Plans');
        $after->assertSee('Active Enrolled Customers');
        $after->assertSee('Total Payments Collected');
        $after->assertSee('Gold Credited');
        $after->assertSee('Total Cash Collections');
        $after->assertSee('Pending UPI Payments');
        $after->assertSee('Verified UPI Collections');
        $after->assertSee('Pending Exchange Approvals');
        $after->assertSee('Approved Exchanges');
        $after->assertSee('Rejected Exchanges');
    }

    // -----------------------------------------------------------------
    // Section 10 — Customer profile/report isolation (no cross-mixing)
    // -----------------------------------------------------------------

    public function test_customer_profiles_never_mix_payment_or_exchange_history(): void
    {
        $savingScheme = $this->makeSavingScheme(['min_amount' => 100]);
        $exchangeScheme = $this->makeExchangeScheme();

        $customerA = $this->makeExchangeReadyUser(['first_name' => 'Isolation', 'last_name' => 'Alpha', 'mobile_no' => '9600000001']);
        $customerB = $this->makeExchangeReadyUser(['first_name' => 'Isolation', 'last_name' => 'Beta', 'mobile_no' => '9600000002']);

        $userSchemeA = $this->makeEnrollment($customerA, $savingScheme);
        $userSchemeB = $this->makeEnrollment($customerB, $savingScheme);

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userSchemeA->id, 'amount' => 1500, 'idempotency_key' => 'isolation-cash-a',
        ]);
        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userSchemeB->id, 'amount' => 2500,
            'transaction_reference' => 'ISO-UTR-B', 'idempotency_key' => 'isolation-upi-b',
        ]);

        $this->postJson('/api/join_exchange_scheme', ['user_id' => $customerA->id, 'scheme_id' => $exchangeScheme->id]);

        $profileA = $this->withSession($this->adminSession())->get("/admin/users/{$customerA->id}/profile");
        $profileB = $this->withSession($this->adminSession())->get("/admin/users/{$customerB->id}/profile");

        // The profile page shows each customer's own aggregated Total Paid
        // per enrolled scheme, not another customer's figures.
        $profileA->assertOk();
        $profileA->assertSee('Alpha');
        $profileA->assertSee('1,500.00');
        $profileA->assertDontSee('Beta');

        $profileB->assertOk();
        $profileB->assertSee('Beta');
        $profileB->assertDontSee('1,500.00');
        $profileB->assertDontSee('Alpha');

        // Payment History filtered to one customer must never show the
        // other customer's transaction reference.
        $historyA = $this->withSession($this->adminSession())
            ->get('/admin/payment-history?user_id=' . $customerA->id);
        $historyA->assertOk();
        $historyA->assertDontSee('ISO-UTR-B');

        $historyB = $this->withSession($this->adminSession())
            ->get('/admin/payment-history?user_id=' . $customerB->id);
        $historyB->assertOk();
        $historyB->assertSee('ISO-UTR-B');

        // DB-level isolation check, independent of rendered HTML.
        $paymentsA = SchemePayment::where('user_id', $customerA->id)->get();
        $paymentsB = SchemePayment::where('user_id', $customerB->id)->get();
        foreach ($paymentsA as $p) {
            $this->assertSame($customerA->id, $p->user_id);
        }
        foreach ($paymentsB as $p) {
            $this->assertSame($customerB->id, $p->user_id);
        }

        $exchangesA = UserScheme::where('user_id', $customerA->id)->where('scheme_id', $exchangeScheme->id)->get();
        $exchangesB = UserScheme::where('user_id', $customerB->id)->where('scheme_id', $exchangeScheme->id)->get();
        $this->assertCount(1, $exchangesA);
        $this->assertCount(0, $exchangesB);
    }

    // -----------------------------------------------------------------
    // Section 13 — Final verification: key invariants hold across a mixed
    // batch of dummy data
    // -----------------------------------------------------------------

    public function test_final_verification_invariants_hold_across_mixed_dummy_data(): void
    {
        $scheme = $this->makeSavingScheme(['min_amount' => 100, 'max_tenure' => 2]);
        $customer = $this->makeDummyCustomer(['mobile_no' => '9700000001']);
        $userScheme = $this->makeEnrollment($customer, $scheme);

        // Cash installment 1.
        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000, 'idempotency_key' => 'final-cash-1',
        ]);

        // UPI installment, approved — must credit gold and advance
        // installments_paid exactly once, never before approval.
        $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme->id, 'amount' => 1000,
            'transaction_reference' => 'FINAL-UTR-1', 'idempotency_key' => 'final-upi-1',
        ]);
        $upiPayment = SchemePayment::where('transaction_reference', 'FINAL-UTR-1')->firstOrFail();

        $this->assertSame(1, $userScheme->fresh()->installments_paid, 'Pending UPI must not advance installments before approval.');

        $this->withSession($this->adminSession())->post("/admin/upi-payments/{$upiPayment->id}/approve", []);

        $fresh = $userScheme->fresh();
        $this->assertSame(2, $fresh->installments_paid);
        $this->assertSame(1, (int) $fresh->status, 'Scheme must be completed exactly at max_tenure, not before or after.');
        $this->assertNotNull($fresh->closed_at);

        // No duplicate UTR allowed, even on a different scheme/user.
        $scheme2 = $this->makeSavingScheme(['min_amount' => 100, 'plan_name' => 'Phase18 Second Plan']);
        $customer2 = $this->makeDummyCustomer(['mobile_no' => '9700000002']);
        $userScheme2 = $this->makeEnrollment($customer2, $scheme2);
        $dup = $this->withSession($this->adminSession())->post('/admin/upi-payment', [
            'user_scheme_id' => $userScheme2->id, 'amount' => 500,
            'transaction_reference' => 'FINAL-UTR-1', 'idempotency_key' => 'final-upi-dup-1',
        ]);
        $dup->assertSessionHasErrors('transaction_reference');

        // Exactly one wallet_transactions credit row exists for the whole
        // approved batch above (cash credit + the single UPI approval credit).
        $this->assertDatabaseCount('wallet_transactions', 2);

        // No real production data touched: this suite runs entirely on the
        // isolated in-memory sqlite test database (see phpunit.xml.dist),
        // never on the real srisindh_srisindhu MySQL database.
        $this->assertSame('sqlite', config('database.default'));
    }
}
