<?php

namespace Tests\Feature;

use App\Models\GoldenFamilyCustomer;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyRedemption;
use App\Models\GoldenFamilyRedemptionRule;
use App\Models\GoldenFamilySetting;
use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * GFC — single-auth integration and actual points redemption.
 *
 * Same baseline caveat as the other GoldenFamilyClub* test files: blocked by
 * the pre-existing scheme_payments sqlite migration failure (see the final
 * report for this phase). Written and ready to run once that's fixed.
 */
class GoldenFamilyClubRedemptionTest extends TestCase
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

    protected function makeMemberWithBalance(string $mobile, float $purchaseAmount): GoldenFamilyMember
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'RedeemFeature',
            'mobile_number' => $mobile,
            'status' => true,
        ]);
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();
        $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'RDM-' . $mobile,
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => $purchaseAmount,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        return $member->fresh();
    }

    // --- Single auth system ---------------------------------------------------

    public function test_existing_admin_and_super_admin_sessions_reach_gfc_with_no_separate_login(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('gfc.login'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.gfc.login'));

        $this->withSession($this->adminSession('admin'))->get('/admin/gfc')->assertOk();
        $this->withSession($this->adminSession('super_admin'))->get('/admin/gfc')->assertOk();

        $guest = $this->get('/admin/gfc');
        $guest->assertRedirect(route('admin.login'));
    }

    // --- Redemption rules: both roles --------------------------------------------

    public function test_both_admin_and_super_admin_can_configure_redemption_rules(): void
    {
        $asAdmin = $this->withSession($this->adminSession('admin'))->post('/admin/gfc/redemption-rules', [
            'points_required' => 500, 'discount_amount' => 100,
        ]);
        $asAdmin->assertSessionHas('success');

        $asSuper = $this->withSession($this->adminSession('super_admin'))->post('/admin/gfc/redemption-rules', [
            'points_required' => 1000, 'discount_amount' => 250,
        ]);
        $asSuper->assertSessionHas('success');

        $this->assertEquals(2, GoldenFamilyRedemptionRule::count());
    }

    // --- Core redemption workflow ---------------------------------------------

    public function test_redemption_deducts_points_and_creates_an_immutable_ledger_entry(): void
    {
        $member = $this->makeMemberWithBalance('9155500001', 5000); // 500 points
        $this->withSession($this->adminSession())->post('/admin/gfc/redemption-rules', [
            'points_required' => 300, 'discount_amount' => 75,
        ]);
        $rule = GoldenFamilyRedemptionRule::first();

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/redemption', [
            'golden_family_member_id' => $member->id,
            'golden_family_redemption_rule_id' => $rule->id,
            'bill_reference' => 'BILL-X',
            'bill_amount' => 1000,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertSessionHas('success');
        $redemption = GoldenFamilyRedemption::first();
        $this->assertNotNull($redemption);
        $this->assertEquals(300, $redemption->points_redeemed);
        $this->assertEquals(75.00, (float) $redemption->discount_amount);
        $this->assertEquals(925.00, (float) $redemption->payable_amount);
        $this->assertEquals(200, $member->fresh()->pointsBalance());
    }

    public function test_redemption_above_available_balance_is_rejected_and_balance_unchanged(): void
    {
        $member = $this->makeMemberWithBalance('9155500002', 1000); // 100 points
        $this->withSession($this->adminSession())->post('/admin/gfc/redemption-rules', [
            'points_required' => 300, 'discount_amount' => 75,
        ]);
        $rule = GoldenFamilyRedemptionRule::first();

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/redemption', [
            'golden_family_member_id' => $member->id,
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(0, GoldenFamilyRedemption::count());
        $this->assertEquals(100, $member->fresh()->pointsBalance());
    }

    public function test_inactive_membership_cannot_redeem_points(): void
    {
        $member = $this->makeMemberWithBalance('9155500003', 5000);
        $member->update(['status' => false]);
        $this->withSession($this->adminSession())->post('/admin/gfc/redemption-rules', [
            'points_required' => 100, 'discount_amount' => 25,
        ]);
        $rule = GoldenFamilyRedemptionRule::first();

        $response = $this->withSession($this->adminSession())->post('/admin/gfc/redemption', [
            'golden_family_member_id' => $member->id,
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(0, GoldenFamilyRedemption::count());
    }

    public function test_duplicate_redemption_request_is_blocked_by_idempotency_key(): void
    {
        $member = $this->makeMemberWithBalance('9155500004', 10000); // 1000 points
        $this->withSession($this->adminSession())->post('/admin/gfc/redemption-rules', [
            'points_required' => 200, 'discount_amount' => 50,
        ]);
        $rule = GoldenFamilyRedemptionRule::first();
        $key = (string) Str::uuid();

        $this->withSession($this->adminSession())->post('/admin/gfc/redemption', [
            'golden_family_member_id' => $member->id,
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => $key,
        ]);
        $second = $this->withSession($this->adminSession())->post('/admin/gfc/redemption', [
            'golden_family_member_id' => $member->id,
            'golden_family_redemption_rule_id' => $rule->id,
            'idempotency_key' => $key,
        ]);

        $second->assertSessionHas('success');
        $this->assertEquals(1, GoldenFamilyRedemption::count());
        $this->assertEquals(800, $member->fresh()->pointsBalance());
    }

    // --- Permission: reward percentage is Super Admin only ---------------------

    public function test_admin_cannot_change_reward_percentage_super_admin_can(): void
    {
        $asAdmin = $this->withSession($this->adminSession('admin'))->put('/admin/gfc/settings', ['reward_percentage' => 15]);
        $asAdmin->assertStatus(403);
        $this->assertNull(GoldenFamilySetting::currentRewardPercentage());

        $asSuper = $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 15]);
        $asSuper->assertSessionHas('success');
        $this->assertEquals(15.0, GoldenFamilySetting::currentRewardPercentage());
    }

    // --- Permission matrix for redemption routes --------------------------------

    public function test_permission_matrix_for_redemption_routes(): void
    {
        $member = $this->makeMemberWithBalance('9155500005', 5000);

        $routes = [
            ['GET', '/admin/gfc/redemption'],
            ['GET', '/admin/gfc/redemption/member/' . $member->id],
        ];

        foreach ($routes as [$method, $uri]) {
            $guest = $this->call($method, $uri);
            $this->assertTrue(in_array($guest->getStatusCode(), [302, 401]), "Guest should be redirected from $uri");
        }

        foreach ($routes as [$method, $uri]) {
            $asAdmin = $this->withSession($this->adminSession('admin'))->call($method, $uri);
            $this->assertEquals(200, $asAdmin->getStatusCode(), "Plain admin should reach $uri");
        }

        foreach ($routes as [$method, $uri]) {
            $asSuper = $this->withSession($this->adminSession('super_admin'))->call($method, $uri);
            $this->assertEquals(200, $asSuper->getStatusCode(), "Super admin should reach $uri");
        }
    }
}
