<?php

namespace Tests\Feature;

use App\Models\Scheme;
use App\Models\SchemePayment;
use App\Models\SiteInfo;
use App\Models\User;
use App\Models\UserScheme;
use App\Models\UserWallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class CustomerOnboardingTest extends TestCase
{
    use RefreshDatabase;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        SiteInfo::create([
            'gold_rate' => 6500,
            'silver_rate' => 80,
            'gold_selling_price' => 6500,
            'silver_selling_price' => 80,
        ]);
    }

    protected function adminSession(): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'admin'],
        ];
    }

    protected function makeActiveSavingScheme(array $overrides = []): Scheme
    {
        return Scheme::unguarded(function () use ($overrides) {
            return Scheme::create(array_merge([
                'plan_name' => 'Walk-in Gold Plan',
                'scheme_type' => 'Saving',
                'saving_frequency' => 'Monthly',
                'min_amount' => 500,
                'max_amount' => 50000,
                'plan_tenure' => 12,
                'plan_tenure_unit' => 'Months',
                'max_tenure' => 12,
                'output_type' => 'Gold',
                'early_exit_allowed' => 'No',
                'plan_status' => 'Active',
            ], $overrides));
        });
    }

    // Scenario A: create a new customer and enroll them without collecting payment.
    public function test_scenario_a_create_customer_and_enroll_without_payment(): void
    {
        $scheme = $this->makeActiveSavingScheme();

        $createResponse = $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Walkin',
            'last_name' => 'Customer',
            'mobile_no' => '9000000001',
            'email' => 'walkin1@example.com',
        ]);

        $user = User::where('mobile_no', '9000000001')->first();
        $this->assertNotNull($user);
        $createResponse->assertRedirect(route('admin.customers.enroll.form', ['user_id' => $user->id]));

        $enrollResponse = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
        ]);

        $enrollResponse->assertSessionHas('success');

        $userScheme = UserScheme::where('user_id', $user->id)->where('scheme_id', $scheme->id)->first();
        $this->assertNotNull($userScheme);
        $this->assertEquals(0, $userScheme->installments_paid);
        $this->assertEquals(0, $userScheme->total_paid);
        $this->assertEquals(0, SchemePayment::where('user_id', $user->id)->count());
    }

    // Scenario B: create, enroll and collect the first cash payment immediately.
    public function test_scenario_b_create_enroll_and_collect_first_payment(): void
    {
        $scheme = $this->makeActiveSavingScheme();

        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Walkin',
            'last_name' => 'Two',
            'mobile_no' => '9000000002',
        ]);
        $user = User::where('mobile_no', '9000000002')->first();

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
            'collect_payment_now' => '1',
        ]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();

        $payResponse = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'onboarding-scenario-b',
        ]);
        $payResponse->assertSessionHas('success');

        $payment = SchemePayment::where('user_id', $user->id)->first();
        $this->assertNotNull($payment);
        $this->assertEquals(1, $payment->payment_status);
        $this->assertGreaterThan(0, $payment->credited_grams);

        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertNotNull($wallet);
        $this->assertEquals((float) $payment->credited_grams, (float) $wallet->gold_balance);

        $userScheme->refresh();
        $this->assertEquals(1, $userScheme->installments_paid);
    }

    // Scenario C: record a later cash installment for the same enrollment.
    public function test_scenario_c_records_a_later_installment(): void
    {
        $scheme = $this->makeActiveSavingScheme();

        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Walkin',
            'last_name' => 'Three',
            'mobile_no' => '9000000003',
        ]);
        $user = User::where('mobile_no', '9000000003')->first();

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
        ]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'onboarding-scenario-c-first',
        ]);

        $secondResponse = $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1500,
            'idempotency_key' => 'onboarding-scenario-c-second',
        ]);
        $secondResponse->assertSessionHas('success');

        $this->assertEquals(2, SchemePayment::where('user_id', $user->id)->count());

        $userScheme->refresh();
        $this->assertEquals(2, $userScheme->installments_paid);
        $this->assertEquals(2500, (float) $userScheme->total_paid);

        $wallet = UserWallet::where('user_id', $user->id)->first();
        $totalGrams = SchemePayment::where('user_id', $user->id)->sum('credited_grams');
        $this->assertEquals(round($totalGrams, 6), round((float) $wallet->gold_balance, 6));
    }

    // Scenario F: an existing customer's phone number is entered again in the
    // Admin Panel; the system must identify the existing account instead of
    // creating a duplicate.
    public function test_scenario_f_duplicate_mobile_number_reuses_existing_customer(): void
    {
        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Original',
            'last_name' => 'Customer',
            'mobile_no' => '9000000004',
        ]);
        $this->assertEquals(1, User::where('mobile_no', '9000000004')->count());
        $originalId = User::where('mobile_no', '9000000004')->value('id');

        $secondResponse = $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Different Name Entered By Mistake',
            'mobile_no' => '9000000004',
        ]);

        // Still only one account for this mobile number.
        $this->assertEquals(1, User::where('mobile_no', '9000000004')->count());
        $secondResponse->assertRedirect(route('admin.customers.enroll.form', ['user_id' => $originalId]));
        $secondResponse->assertSessionHas('info');

        // Original customer's name was not overwritten.
        $this->assertEquals('Original', User::find($originalId)->first_name);
    }

    public function test_duplicate_scheme_enrollment_is_prevented(): void
    {
        $scheme = $this->makeActiveSavingScheme();

        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Walkin',
            'last_name' => 'Five',
            'mobile_no' => '9000000005',
        ]);
        $user = User::where('mobile_no', '9000000005')->first();

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
        ]);

        $secondEnroll = $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
        ]);

        $secondEnroll->assertSessionHas('error');
        $this->assertEquals(1, UserScheme::where('user_id', $user->id)->where('scheme_id', $scheme->id)->count());
    }

    public function test_enroll_form_and_cash_payment_form_are_reachable(): void
    {
        $this->withSession($this->adminSession())->get('/admin/customers/create')->assertOk();
        $this->withSession($this->adminSession())->get('/admin/customers/enroll')->assertOk();
        $this->withSession($this->adminSession())->get('/admin/customers/cash-payment')->assertOk();
    }

    // The cash payment entry page eager-loads the user relation on an
    // existing, non-empty enrollment — an empty list wouldn't catch a
    // missing/broken UserScheme::user() relation.
    public function test_cash_payment_form_renders_with_an_existing_enrollment(): void
    {
        $scheme = $this->makeActiveSavingScheme();

        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Render',
            'last_name' => 'Check',
            'mobile_no' => '9000000007',
        ]);
        $user = User::where('mobile_no', '9000000007')->first();

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
        ]);

        $this->withSession($this->adminSession())
            ->get('/admin/customers/cash-payment')
            ->assertOk()
            ->assertSee('Render');
    }

    // Scenario D + E: mobile app login identifies the existing admin-created
    // customer (no duplicate account), surfaces their enrollment, payment
    // history and wallet balance, and a normal self-registered mobile
    // customer can still sign up and log in without regressions.
    public function test_scenario_d_and_e_mobile_app_sees_existing_admin_created_customer(): void
    {
        $scheme = $this->makeActiveSavingScheme();

        $this->withSession($this->adminSession())->post('/admin/customers', [
            'first_name' => 'Mobile',
            'last_name' => 'Later',
            'mobile_no' => '9000000006',
        ]);
        $user = User::where('mobile_no', '9000000006')->first();

        $this->withSession($this->adminSession())->post('/admin/customers/enroll', [
            'user_id' => $user->id,
            'scheme_id' => $scheme->id,
        ]);
        $userScheme = UserScheme::where('user_id', $user->id)->first();

        $this->withSession($this->adminSession())->post('/admin/pay-by-shop', [
            'user_scheme_id' => $userScheme->id,
            'amount' => 1000,
            'idempotency_key' => 'onboarding-scenario-de',
        ]);

        // Customer installs the app and enters the same mobile number.
        $checkResponse = $this->postJson('/api/auth/check-mobile', ['mobile_no' => '9000000006']);
        $checkResponse->assertOk();
        $checkResponse->assertJsonPath('user_type', '1'); // existing user, not "new user"

        $otp = $checkResponse->json('otp');

        $verifyResponse = $this->postJson('/api/auth/verify-otp', [
            'mobile_no' => '9000000006',
            'otp' => $otp,
        ]);
        $verifyResponse->assertOk();
        $this->assertEquals($user->id, $verifyResponse->json('data.id'));

        // Still exactly one account for this number — no duplicate was created.
        $this->assertEquals(1, User::where('mobile_no', '9000000006')->count());

        // Existing enrollment and payment history are visible to the app.
        $mySchemes = $this->postJson('/api/my-schemes', ['user_id' => $user->id]);
        $mySchemes->assertOk();
        $mySchemes->assertJsonPath('data.0.scheme_id', $scheme->id);

        $history = $this->postJson('/api/payment-history', ['user_id' => $user->id]);
        $history->assertOk();
        $this->assertEquals(1, count($history->json('data')));

        $wallet = UserWallet::where('user_id', $user->id)->first();
        $this->assertGreaterThan(0, $wallet->gold_balance);

        // Scenario E: a brand new, self-registered mobile customer can still
        // sign up and verify OTP without any regression from this feature.
        $newCheck = $this->postJson('/api/auth/check-mobile', ['mobile_no' => '9111111111']);
        $newCheck->assertOk();
        $newCheck->assertJsonPath('user_type', '0'); // brand new

        $signup = $this->postJson('/api/auth/signup', [
            'mobile_no' => '9111111111',
            'first_name' => 'Brand',
            'last_name' => 'New',
        ]);
        $signup->assertOk();
        $newUserId = $signup->json('data.id');
        $this->assertNotNull($newUserId);

        $newOtp = $signup->json('data.otp');
        $newVerify = $this->postJson('/api/auth/verify-otp', [
            'mobile_no' => '9111111111',
            'otp' => $newOtp,
        ]);
        $newVerify->assertOk();
        $this->assertEquals($newUserId, $newVerify->json('data.id'));
    }
}
