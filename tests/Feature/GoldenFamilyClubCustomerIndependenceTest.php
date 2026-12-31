<?php

namespace Tests\Feature;

use App\Models\GoldenFamilyCustomer;
use App\Models\GoldenFamilyMember;
use App\Models\SiteInfo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Golden Family Club — customer-database independence (Phase 10 of the
 * "Redesign GFC Customer Management and Membership Architecture" request).
 *
 * Covers the specific claim at the heart of that request: GFC maintains its
 * OWN customer database (golden_family_customers), fully decoupled from the
 * Gold Savings Scheme's users table. A Scheme customer must never surface in
 * GFC customer search, a GFC customer must never surface in Scheme customer
 * management, and a GFC customer/membership must never require an existing
 * Scheme user account.
 *
 * Same baseline caveat as the other GoldenFamilyClub* test files: blocked by
 * the pre-existing scheme_payments sqlite migration failure. Written and
 * ready to run once that's fixed; see the final report for the live-tinker
 * verification substituted against the real local MySQL database instead.
 */
class GoldenFamilyClubCustomerIndependenceTest extends TestCase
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

    protected function adminSession(string $role = 'admin'): array
    {
        return [
            'admin_logged_in' => true,
            'admin' => ['id' => 1, 'name' => 'Admin', 'email' => 'admin@example.com', 'role' => $role],
        ];
    }

    // 1. GFC customer can be created without any Scheme customer existing.
    public function test_gfc_customer_is_created_without_any_scheme_customer(): void
    {
        $this->assertEquals(0, User::count());

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/customers', [
            'customer_name' => 'No Scheme Account',
            'mobile_number' => '9000000001',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals(1, GoldenFamilyCustomer::count());
        $this->assertEquals(0, User::count());
    }

    // 2. A GFC customer never appears in Scheme Customer Management.
    public function test_gfc_customer_does_not_appear_in_scheme_customer_management(): void
    {
        $this->withSession($this->adminSession())->post('/admin/gfc/customers', [
            'customer_name' => 'GFC Only Person',
            'mobile_number' => '9000000002',
        ]);

        $response = $this->withSession($this->adminSession())->get('/admin/reports/users');

        $response->assertOk()->assertDontSee('GFC Only Person');
    }

    // 3. A Scheme customer never appears in GFC customer search.
    public function test_scheme_customer_does_not_appear_in_gfc_customer_search(): void
    {
        User::create([
            'first_name' => 'Scheme',
            'last_name' => 'OnlyPerson',
            'mobile_no' => '9000000003',
            'user_status' => 1,
            'verified_status' => 1,
        ]);

        $response = $this->withSession($this->adminSession())->get('/admin/gfc/customers?search=Scheme');

        $response->assertOk()->assertDontSee('OnlyPerson');
    }

    // 4. Membership creation for an independently-created customer.
    public function test_membership_created_for_independent_customer_references_gfc_customer_not_user(): void
    {
        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'Standalone Member',
            'mobile_number' => '9000000004',
            'status' => true,
        ]);

        $this->withSession($this->adminSession())->post('/admin/gfc/members', [
            'golden_family_customer_id' => $customer->id,
        ])->assertSessionHas('success');

        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();
        $this->assertNotNull($member);
        $this->assertEquals($customer->id, $member->golden_family_customer_id);
    }

    // 5. One customer can have only one membership (duplicate prevented).
    public function test_one_gfc_customer_can_have_only_one_membership(): void
    {
        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'Single Member',
            'mobile_number' => '9000000005',
            'status' => true,
        ]);

        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $second = $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);

        $second->assertSessionHas('info');
        $this->assertEquals(1, GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->count());
    }

    // 6. Duplicate GFC customer (same mobile number) is rejected.
    public function test_duplicate_gfc_customer_mobile_is_rejected(): void
    {
        GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'First',
            'mobile_number' => '9000000006',
            'status' => true,
        ]);

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/customers', [
            'customer_name' => 'Second',
            'mobile_number' => '9000000006',
        ]);

        $response->assertSessionHasErrors('mobile_number');
        $this->assertEquals(1, GoldenFamilyCustomer::where('mobile_number', '9000000006')->count());
    }

    // 7. Purchase Entry's member picker is built only from GFC members/customers.
    public function test_purchase_entry_picker_is_scoped_to_gfc_customers_only(): void
    {
        User::create([
            'first_name' => 'Scheme',
            'last_name' => 'NotAMember',
            'mobile_no' => '9000000007',
            'user_status' => 1,
            'verified_status' => 1,
        ]);

        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'Purchase Picker Target',
            'mobile_number' => '9000000008',
            'status' => true,
        ]);
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);

        $response = $this->withSession($this->adminSession())->get('/admin/gfc/purchases/create');

        $response->assertOk()
            ->assertSee('Purchase Picker Target')
            ->assertDontSee('NotAMember');
    }

    // 8. A GFC customer does not need a Gold Savings Scheme account to join GFC.
    public function test_gfc_membership_does_not_require_a_scheme_account(): void
    {
        $this->assertEquals(0, User::count());

        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'No Scheme Needed',
            'mobile_number' => '9000000009',
            'status' => true,
        ]);

        $this->withSession($this->adminSession())->post('/admin/gfc/members', [
            'golden_family_customer_id' => $customer->id,
        ])->assertSessionHas('success');

        $this->assertEquals(0, User::count());
        $this->assertEquals(1, GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->count());
    }

    // 9. The customer profile page shows membership status, code and history.
    public function test_customer_profile_shows_membership_and_purchase_history(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);

        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'Profile View Target',
            'mobile_number' => '9000000010',
            'status' => true,
        ]);
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();

        $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'PROFILE-BILL-1',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 1000,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response = $this->withSession($this->adminSession())->get('/admin/gfc/customers/' . $customer->id);

        $response->assertOk()
            ->assertSee($member->membership_code)
            ->assertSee('PROFILE-BILL-1');
    }

    // 10. Existing Scheme functionality (customer listing) is unaffected by GFC.
    public function test_scheme_customer_management_still_lists_scheme_customers(): void
    {
        User::create([
            'first_name' => 'Still',
            'last_name' => 'ThereScheme',
            'mobile_no' => '9000000011',
            'user_status' => 1,
            'verified_status' => 1,
        ]);

        $response = $this->withSession($this->adminSession())->get('/admin/reports/users');

        $response->assertOk()->assertSee('ThereScheme');
    }

    // 11. There is no separate GFC login/authentication route.
    public function test_no_separate_gfc_authentication_route_exists(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('gfc.login'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.gfc.login'));

        $guest = $this->get('/admin/gfc/customers');
        $guest->assertRedirect(route('admin.login'));
    }
}
