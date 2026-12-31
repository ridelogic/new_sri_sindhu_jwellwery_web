<?php

namespace Tests\Feature;

use App\Models\GoldenFamilyCustomer;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyPurchase;
use App\Models\GoldenFamilyRedemptionRule;
use App\Models\GoldenFamilySetting;
use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Golden Family Club — Phase 3 admin panel coverage.
 *
 * GFC maintains its own independent customer database
 * (golden_family_customers), entirely separate from the Gold Savings
 * Scheme's users table. Fixtures here build GoldenFamilyCustomer records,
 * never User records, to match that architecture.
 *
 * NOTE: as instructed, this file is NOT a workaround for the pre-existing
 * sqlite test-database failure (see GoldenFamilyClubBaselineTest.php, which
 * documents and proves that failure in isolation). This file assumes the
 * schema is actually in place and exercises the Phase 3 testing items
 * against it; whether it can currently run is reported separately.
 */
class GoldenFamilyClubTest extends TestCase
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

    protected function makeCustomer(array $overrides = []): GoldenFamilyCustomer
    {
        return GoldenFamilyCustomer::create(array_merge([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'GFC Customer',
            'mobile_number' => '91000' . rand(10000, 99999),
            'status' => true,
        ], $overrides));
    }

    // --- Independent customer creation --------------------------------------

    public function test_gfc_customer_can_be_created_without_any_scheme_user(): void
    {
        $response = $this->withSession($this->adminSession())->post('/admin/gfc/customers', [
            'customer_name' => 'Independent Customer',
            'mobile_number' => '9876543210',
        ]);

        $response->assertSessionHas('success');
        $customer = GoldenFamilyCustomer::where('mobile_number', '9876543210')->first();
        $this->assertNotNull($customer);
        $this->assertStringStartsWith('GFC-CUST-', $customer->customer_code);
    }

    // --- Membership creation -----------------------------------------------

    public function test_membership_can_be_created_for_an_independently_created_customer(): void
    {
        $customer = $this->makeCustomer();

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/members', [
            'golden_family_customer_id' => $customer->id,
        ]);

        $response->assertSessionHas('success');
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();
        $this->assertNotNull($member);
        $this->assertStringStartsWith('SSJGM-GFC-', $member->membership_code);
        $this->assertTrue((bool) $member->status);
    }

    // --- Duplicate membership prevention -------------------------------------

    public function test_duplicate_membership_for_same_customer_is_prevented(): void
    {
        $customer = $this->makeCustomer();
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);

        $second = $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);

        $second->assertSessionHas('info');
        $this->assertEquals(1, GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->count());
    }

    // --- Duplicate GFC customer prevention -----------------------------------

    public function test_duplicate_gfc_customer_mobile_number_is_rejected(): void
    {
        $this->makeCustomer(['mobile_number' => '9123456780']);

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/customers', [
            'customer_name' => 'Another Person',
            'mobile_number' => '9123456780',
        ]);

        $response->assertSessionHasErrors('mobile_number');
        $this->assertEquals(1, GoldenFamilyCustomer::where('mobile_number', '9123456780')->count());
    }

    // --- Customer search (GFC Customer Management) ---------------------------

    public function test_customer_management_search_finds_customers_by_name_mobile_or_code(): void
    {
        $customer = $this->makeCustomer(['customer_name' => 'Searchable Person', 'mobile_number' => '9988776655']);

        $byName = $this->withSession($this->adminSession())->get('/admin/gfc/customers?search=Searchable');
        $byName->assertOk()->assertSee('Searchable Person');

        $byMobile = $this->withSession($this->adminSession())->get('/admin/gfc/customers?search=9988776655');
        $byMobile->assertOk()->assertSee('Searchable Person');

        $byCode = $this->withSession($this->adminSession())->get('/admin/gfc/customers?search=' . $customer->customer_code);
        $byCode->assertOk()->assertSee('Searchable Person');
    }

    // --- Reward percentage authorization -------------------------------------

    public function test_only_super_admin_can_view_or_update_reward_settings(): void
    {
        $asAdmin = $this->withSession($this->adminSession('admin'))->get('/admin/gfc/settings');
        $asAdmin->assertStatus(403);

        $asAdminUpdate = $this->withSession($this->adminSession('admin'))->put('/admin/gfc/settings', [
            'reward_percentage' => 5,
        ]);
        $asAdminUpdate->assertStatus(403);
        $this->assertNull(GoldenFamilySetting::currentRewardPercentage());

        $asSuperAdmin = $this->withSession($this->adminSession('super_admin'))->get('/admin/gfc/settings');
        $asSuperAdmin->assertOk();

        $asSuperAdminUpdate = $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', [
            'reward_percentage' => 5,
        ]);
        $asSuperAdminUpdate->assertSessionHas('success');
        $this->assertEquals(5, (float) GoldenFamilySetting::currentRewardPercentage());
    }

    // --- Purchase calculation -------------------------------------------------

    public function test_purchase_points_are_calculated_from_the_current_reward_percentage(): void
    {
        $customer = $this->makeCustomer();
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'BILL-0001',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 25000,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertSessionHas('success');
        $purchase = GoldenFamilyPurchase::where('bill_number', 'BILL-0001')->first();
        $this->assertNotNull($purchase);
        $this->assertEquals(10.0, (float) $purchase->reward_percentage_applied);
        $this->assertEquals(2500, $purchase->points_awarded); // floor(25000 * 10 / 100)
        $this->assertEquals($customer->id, $purchase->golden_family_customer_id);
    }

    public function test_purchase_is_rejected_when_reward_percentage_is_not_configured(): void
    {
        $customer = $this->makeCustomer();
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'BILL-NOREWARD',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 1000,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(0, GoldenFamilyPurchase::where('bill_number', 'BILL-NOREWARD')->count());
    }

    // --- Duplicate bill prevention --------------------------------------------

    public function test_duplicate_bill_number_is_rejected(): void
    {
        $customer = $this->makeCustomer();
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 5]);
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();

        $first = $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'DUP-BILL-1',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 1000,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $first->assertSessionHas('success');

        $second = $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'DUP-BILL-1',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 2000,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $second->assertSessionHasErrors('bill_number');
        $this->assertEquals(1, GoldenFamilyPurchase::where('bill_number', 'DUP-BILL-1')->count());
    }

    // --- Ledger balance ---------------------------------------------------------

    public function test_ledger_balance_accumulates_across_purchases(): void
    {
        $customer = $this->makeCustomer();
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();

        $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'LEDGER-1',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 1000,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'LEDGER-2',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 2000,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        // 10% of 1000 = 100, 10% of 2000 = 200, balance should be 300.
        $this->assertEquals(300, $member->pointsBalance());
    }

    // --- Redemption rules CRUD ----------------------------------------------

    public function test_redemption_rule_can_be_created_updated_and_toggled(): void
    {
        $create = $this->withSession($this->adminSession())->post('/admin/gfc/redemption-rules', [
            'points_required' => 500,
            'discount_amount' => 250,
        ]);
        $create->assertSessionHas('success');
        $rule = GoldenFamilyRedemptionRule::first();
        $this->assertNotNull($rule);
        $this->assertTrue((bool) $rule->is_active);

        $this->withSession($this->adminSession())->put('/admin/gfc/redemption-rules/' . $rule->id, [
            'points_required' => 600,
            'discount_amount' => 300,
        ])->assertSessionHas('success');
        $this->assertEquals(600, $rule->fresh()->points_required);
        $this->assertEquals(300, (float) $rule->fresh()->discount_amount);

        $this->withSession($this->adminSession())->post('/admin/gfc/redemption-rules/' . $rule->id . '/status')
            ->assertSessionHas('success');
        $this->assertFalse((bool) $rule->fresh()->is_active);
    }

    // --- Admin and Super Admin permission matrix ------------------------------

    public function test_permission_matrix_for_gfc_routes(): void
    {
        $customer = $this->makeCustomer();
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);

        $sharedRoutes = [
            ['GET', '/admin/gfc/dashboard'],
            ['GET', '/admin/gfc/customers'],
            ['GET', '/admin/gfc/customers/create'],
            ['GET', '/admin/gfc/customers/' . $customer->id],
            ['GET', '/admin/gfc/members'],
            ['GET', '/admin/gfc/purchases/create'],
            ['GET', '/admin/gfc/ledger'],
            ['GET', '/admin/gfc/redemption-rules'],
            ['GET', '/admin/gfc/reports'],
        ];

        foreach ($sharedRoutes as [$method, $uri]) {
            $guest = $this->call($method, $uri);
            $this->assertTrue(
                in_array($guest->getStatusCode(), [302, 401]),
                "Guest should be redirected from $uri, got {$guest->getStatusCode()}"
            );
        }

        foreach ($sharedRoutes as [$method, $uri]) {
            $asAdmin = $this->withSession($this->adminSession('admin'))->call($method, $uri);
            $this->assertEquals(200, $asAdmin->getStatusCode(), "Plain admin should reach $uri");
        }

        foreach ($sharedRoutes as [$method, $uri]) {
            $asSuper = $this->withSession($this->adminSession('super_admin'))->call($method, $uri);
            $this->assertEquals(200, $asSuper->getStatusCode(), "Super admin should reach $uri");
        }

        // Settings is super_admin-only — already covered in depth above, but
        // confirmed again here alongside the rest of the matrix for a single
        // consolidated permission report.
        $settingsAsAdmin = $this->withSession($this->adminSession('admin'))->get('/admin/gfc/settings');
        $this->assertEquals(403, $settingsAsAdmin->getStatusCode());

        $settingsAsSuper = $this->withSession($this->adminSession('super_admin'))->get('/admin/gfc/settings');
        $this->assertEquals(200, $settingsAsSuper->getStatusCode());
    }
}
