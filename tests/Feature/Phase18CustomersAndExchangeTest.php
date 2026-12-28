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
 * Phase 18 — End-to-end testing, part 1: dummy customers, scheme variety,
 * and the full Gold Exchange workflow (submission via the existing mobile
 * API endpoint, admin approval/rejection, history, duplicate-approval
 * prevention). Runs entirely against the isolated in-memory sqlite test
 * database (phpunit.xml.dist: DB_CONNECTION=sqlite, DB_DATABASE=:memory:)
 * — the real srisindh_srisindhu MySQL database is never touched.
 */
class Phase18CustomersAndExchangeTest extends TestCase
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
            'plan_name' => 'E2E Saving Plan', 'scheme_type' => 'Saving', 'saving_frequency' => 'Daily',
            'min_amount' => 500, 'max_amount' => 100000, 'plan_tenure' => 12, 'plan_tenure_unit' => 'Months',
            'max_tenure' => 12, 'output_type' => 'Gold', 'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ], $overrides)));
    }

    protected function makeExchangeScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(fn () => Scheme::create(array_merge([
            'plan_name' => 'E2E Exchange Plan', 'scheme_type' => 'Exchange', 'exchange_type' => 'Gold',
            'saving_frequency' => 'Monthly', 'min_gold' => 1, 'max_gold' => 100,
            'plan_tenure_unit' => 'Unlimited', 'output_type' => 'Gold',
            'early_exit_allowed' => 'No', 'plan_status' => 'Active',
        ], $overrides)));
    }

    /** A user with every field joinExchangeScheme() requires already filled. */
    protected function makeExchangeReadyUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'first_name' => 'Dummy', 'last_name' => 'Customer',
            'mobile_no' => '9' . random_int(100000000, 999999999),
            'dob' => '1990-01-01', 'address' => '12 Test Street', 'city' => 'Chennai',
            'state' => 'Tamil Nadu', 'landmark' => 'Near Temple',
            'nominee_name' => 'Nominee Name', 'nominee_phone' => '9888877766',
            'nominee_address' => '12 Test Street', 'nominee_relation' => 'Spouse',
            'nominee_dob' => '1992-01-01',
            'verified_status' => 1, 'user_status' => 1,
        ], $overrides));
    }

    // -----------------------------------------------------------------
    // 2. Customer testing — 5 dummy customers
    // -----------------------------------------------------------------

    public function test_five_dummy_customers_can_be_created_via_add_customer(): void
    {
        $mobiles = ['9100000001', '9100000002', '9100000003', '9100000004', '9100000005'];

        foreach ($mobiles as $i => $mobile) {
            $response = $this->withSession($this->adminSession())->post('/admin/customers', [
                'first_name' => 'Dummy' . $i, 'last_name' => 'Customer', 'mobile_no' => $mobile,
            ]);
            $response->assertRedirect();
        }

        $this->assertSame(5, User::whereIn('mobile_no', $mobiles)->count());
    }

    public function test_customer_list_shows_created_customers_and_search_finds_them(): void
    {
        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Findable', 'last_name' => 'Person', 'mobile_no' => '9100000006',
        ]);

        $listResponse = $this->withSession($this->adminSession())->get('/admin/reports/users');
        $listResponse->assertOk();
        $listResponse->assertSee('Findable');

        $searchResponse = $this->withSession($this->adminSession())->get('/admin/reports/users?user_id=' . User::where('mobile_no', '9100000006')->value('id'));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Findable');
    }

    public function test_customer_profile_displays_personal_details(): void
    {
        $user = $this->makeExchangeReadyUser(['first_name' => 'ProfileCheck', 'mobile_no' => '9100000007']);

        $response = $this->withSession($this->adminSession())->get("/admin/users/{$user->id}/profile");

        $response->assertOk();
        $response->assertSee('ProfileCheck');
        $response->assertSee('9100000007');
        $response->assertSee('Chennai');
    }

    public function test_customer_can_enroll_in_multiple_schemes(): void
    {
        $user = $this->makeExchangeReadyUser(['mobile_no' => '9100000008']);
        $schemeA = $this->makeSavingScheme(['plan_name' => 'Daily Plan A', 'saving_frequency' => 'Daily']);
        $schemeB = $this->makeSavingScheme(['plan_name' => 'Monthly Plan B', 'saving_frequency' => 'Monthly']);
        $schemeC = $this->makeSavingScheme(['plan_name' => 'Weekly Plan C', 'saving_frequency' => 'Weekly']);

        foreach ([$schemeA, $schemeB, $schemeC] as $scheme) {
            $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
                'user_id' => $user->id, 'scheme_id' => $scheme->id,
            ])->assertSessionHas('success');
        }

        $this->assertSame(3, UserScheme::where('user_id', $user->id)->count());

        $profile = $this->withSession($this->adminSession())->get("/admin/users/{$user->id}/profile");
        $profile->assertSee('Daily Plan A');
        $profile->assertSee('Monthly Plan B');
        $profile->assertSee('Weekly Plan C');
    }

    public function test_duplicate_customer_mobile_is_rejected_and_reuses_existing_account(): void
    {
        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'First', 'mobile_no' => '9100000009',
        ]);
        $this->assertSame(1, User::where('mobile_no', '9100000009')->count());

        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Second Attempt', 'mobile_no' => '9100000009',
        ])->assertSessionHas('info');

        $this->assertSame(1, User::where('mobile_no', '9100000009')->count());
        $this->assertSame('First', User::where('mobile_no', '9100000009')->value('first_name'));
    }

    // -----------------------------------------------------------------
    // 3. Scheme testing — different scheme types/frequencies
    // -----------------------------------------------------------------

    public function test_enrolling_customers_into_different_scheme_frequencies_shows_correct_details(): void
    {
        $daily = $this->makeSavingScheme(['plan_name' => 'Daily Scheme', 'saving_frequency' => 'Daily', 'plan_tenure_unit' => 'Months', 'max_tenure' => 6]);
        $weekly = $this->makeSavingScheme(['plan_name' => 'Weekly Scheme', 'saving_frequency' => 'Weekly', 'plan_tenure_unit' => 'Weeks', 'max_tenure' => 20]);
        $monthly = $this->makeSavingScheme(['plan_name' => 'Monthly Scheme', 'saving_frequency' => 'Monthly', 'plan_tenure_unit' => 'Months', 'max_tenure' => 12]);

        $userA = $this->makeExchangeReadyUser(['mobile_no' => '9100000010']);
        $userB = $this->makeExchangeReadyUser(['mobile_no' => '9100000011']);
        $userC = $this->makeExchangeReadyUser(['mobile_no' => '9100000012']);

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', ['user_id' => $userA->id, 'scheme_id' => $daily->id]);
        $this->withSession($this->adminSession())->post('/admin/customers/enroll', ['user_id' => $userB->id, 'scheme_id' => $weekly->id]);
        $this->withSession($this->adminSession())->post('/admin/customers/enroll', ['user_id' => $userC->id, 'scheme_id' => $monthly->id]);

        $usA = UserScheme::where('user_id', $userA->id)->first();
        $usB = UserScheme::where('user_id', $userB->id)->first();
        $usC = UserScheme::where('user_id', $userC->id)->first();

        $this->assertSame('Daily', $usA->saving_frequency);
        $this->assertSame('Weekly', $usB->saving_frequency);
        $this->assertSame('Monthly', $usC->saving_frequency);
        $this->assertSame(0, (int) $usA->status);
        $this->assertSame(0, (int) $usB->status);
        $this->assertSame(0, (int) $usC->status);

        // Customer-schemes list (admin.CustomerScheme) shows all three distinctly.
        $listResponse = $this->withSession($this->adminSession())->get('/admin/customer-schemes');
        $listResponse->assertOk();
        $listResponse->assertSee('Daily Scheme');
        $listResponse->assertSee('Weekly Scheme');
        $listResponse->assertSee('Monthly Scheme');
    }

    // -----------------------------------------------------------------
    // 4. Gold Exchange testing
    // -----------------------------------------------------------------

    public function test_exchange_submission_via_existing_mobile_api_creates_pending_request(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = $this->makeExchangeReadyUser(['mobile_no' => '9100000020']);

        $response = $this->postJson('/api/join_exchange_scheme', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $response->assertOk();
        $response->assertJsonPath('status', 1);
        $response->assertJsonPath('data.exchange_status', 'Pending');

        $this->assertDatabaseHas('user_schemes', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id, 'exchange_status' => 0,
        ]);
    }

    public function test_exchange_submission_rejects_incomplete_profile(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = User::create([
            'first_name' => 'Incomplete', 'mobile_no' => '9100000021',
            'verified_status' => 1, 'user_status' => 1,
        ]);

        $response = $this->postJson('/api/join_exchange_scheme', [
            'user_id' => $user->id, 'scheme_id' => $scheme->id,
        ]);

        $response->assertStatus(400);
        $response->assertJsonPath('status', 0);
        $this->assertDatabaseCount('user_schemes', 0);
    }

    public function test_admin_approves_exchange_with_4_gram_quantity_using_existing_calculation(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = $this->makeExchangeReadyUser(['mobile_no' => '9100000022']);
        $this->postJson('/api/join_exchange_scheme', ['user_id' => $user->id, 'scheme_id' => $scheme->id]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();

        $file = \Illuminate\Http\UploadedFile::fake()->create('exchange.jpg', 50, 'image/jpeg');

        $response = $this->withSession($this->adminSession('super_admin'))->post(
            "/admin/exchange-approve/{$userScheme->id}",
            [
                'purity_karat' => '22K', 'purity_percentage' => 91.6, 'gross_weight' => 4.2,
                'net_gold_weight' => 4, 'todays_gold_rate' => 6500, 'melting_deduction_percent' => 2,
                'making_charges' => 100, 'gst_amount' => 50, 'stone_charges' => 0,
                'exchange_image' => $file,
            ]
        );

        $response->assertSessionHas('success');

        $fresh = $userScheme->fresh();
        $this->assertSame(1, (int) $fresh->exchange_status);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertNotNull($fresh->closed_at);

        // Existing calculation, reproduced only to confirm it was not altered:
        // exchangeValue = net_gold_weight * rate * purity% ; minus deduction% ; minus charges.
        $expectedExchangeValue = 4 * 6500 * (91.6 / 100);
        $expectedDeduction = $expectedExchangeValue * (2 / 100);
        $expectedFinal = ($expectedExchangeValue - $expectedDeduction) - 100 - 50 - 0;

        $this->assertEqualsWithDelta($expectedExchangeValue, (float) $fresh->exchange_value, 0.01);
        $this->assertEqualsWithDelta($expectedFinal, (float) $fresh->final_adjusted_amount, 0.01);
    }

    public function test_admin_approves_exchange_with_10_gram_quantity_using_existing_calculation(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = $this->makeExchangeReadyUser(['mobile_no' => '9100000023']);
        $this->postJson('/api/join_exchange_scheme', ['user_id' => $user->id, 'scheme_id' => $scheme->id]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();

        $file = \Illuminate\Http\UploadedFile::fake()->create('exchange.jpg', 50, 'image/jpeg');

        $this->withSession($this->adminSession('super_admin'))->post(
            "/admin/exchange-approve/{$userScheme->id}",
            [
                'purity_karat' => '22K', 'purity_percentage' => 91.6, 'gross_weight' => 10.5,
                'net_gold_weight' => 10, 'todays_gold_rate' => 6500, 'melting_deduction_percent' => 2,
                'making_charges' => 200, 'gst_amount' => 100, 'stone_charges' => 0,
                'exchange_image' => $file,
            ]
        )->assertSessionHas('success');

        $fresh = $userScheme->fresh();
        $expectedExchangeValue = 10 * 6500 * (91.6 / 100);
        $this->assertEqualsWithDelta($expectedExchangeValue, (float) $fresh->exchange_value, 0.01);
    }

    public function test_exchange_rejection_with_remarks(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = $this->makeExchangeReadyUser(['mobile_no' => '9100000024']);
        $this->postJson('/api/join_exchange_scheme', ['user_id' => $user->id, 'scheme_id' => $scheme->id]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();

        $response = $this->withSession($this->adminSession('super_admin'))
            ->post("/admin/exchange-reject/{$userScheme->id}", [
                'admin_remarks' => 'Gold purity could not be verified at the counter.',
            ]);

        $response->assertSessionHas('success');

        $fresh = $userScheme->fresh();
        $this->assertSame(2, (int) $fresh->exchange_status);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame('Gold purity could not be verified at the counter.', $fresh->admin_remarks);
    }

    public function test_exchange_history_and_status_display_on_admin_page(): void
    {
        $scheme = $this->makeExchangeScheme();
        $pendingUser = $this->makeExchangeReadyUser(['mobile_no' => '9100000025']);
        $this->postJson('/api/join_exchange_scheme', ['user_id' => $pendingUser->id, 'scheme_id' => $scheme->id]);

        $response = $this->withSession($this->adminSession())->get('/admin/exchange-approval');

        $response->assertOk();
        $response->assertSee('Pending');
    }

    public function test_duplicate_exchange_approval_is_prevented(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = $this->makeExchangeReadyUser(['mobile_no' => '9100000026']);
        $this->postJson('/api/join_exchange_scheme', ['user_id' => $user->id, 'scheme_id' => $scheme->id]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();

        $file = \Illuminate\Http\UploadedFile::fake()->create('exchange.jpg', 50, 'image/jpeg');
        $approvalPayload = [
            'purity_karat' => '22K', 'purity_percentage' => 91.6, 'gross_weight' => 5,
            'net_gold_weight' => 5, 'todays_gold_rate' => 6500, 'melting_deduction_percent' => 2,
            'exchange_image' => $file,
        ];

        $this->withSession($this->adminSession('super_admin'))
            ->post("/admin/exchange-approve/{$userScheme->id}", $approvalPayload)
            ->assertSessionHas('success');

        $secondAttempt = $this->withSession($this->adminSession('super_admin'))
            ->post("/admin/exchange-approve/{$userScheme->id}", $approvalPayload);

        $secondAttempt->assertSessionHas('error');
        // Still exactly one approval's worth of figures — not recomputed/overwritten.
        $this->assertSame(1, (int) $userScheme->fresh()->exchange_status);
    }

    public function test_plain_admin_cannot_approve_or_reject_exchange(): void
    {
        $scheme = $this->makeExchangeScheme();
        $user = $this->makeExchangeReadyUser(['mobile_no' => '9100000027']);
        $this->postJson('/api/join_exchange_scheme', ['user_id' => $user->id, 'scheme_id' => $scheme->id]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();

        $file = \Illuminate\Http\UploadedFile::fake()->create('exchange.jpg', 50, 'image/jpeg');

        $this->withSession($this->adminSession('admin'))->post("/admin/exchange-approve/{$userScheme->id}", [
            'purity_karat' => '22K', 'purity_percentage' => 91.6, 'gross_weight' => 5,
            'net_gold_weight' => 5, 'todays_gold_rate' => 6500, 'melting_deduction_percent' => 2,
            'exchange_image' => $file,
        ])->assertForbidden();

        $this->withSession($this->adminSession('admin'))
            ->post("/admin/exchange-reject/{$userScheme->id}")
            ->assertForbidden();

        $this->assertSame(0, (int) $userScheme->fresh()->exchange_status);
    }
}
