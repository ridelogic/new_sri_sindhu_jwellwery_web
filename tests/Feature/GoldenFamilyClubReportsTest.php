<?php

namespace Tests\Feature;

use App\Models\GoldenFamilyCustomer;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyPurchase;
use App\Models\SiteInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

/**
 * Golden Family Club — Phase 5 reports, dashboard and export coverage.
 *
 * Fixtures build GoldenFamilyCustomer records (GFC's own, independent
 * customer database), never User records, matching the customer-independent
 * architecture.
 *
 * Same baseline caveat as GoldenFamilyClubTest.php: this file cannot
 * currently execute under RefreshDatabase because of the pre-existing
 * scheme_payments sqlite migration failure (see the Phase 5 final report
 * for the isolated proof and root cause). It is written and ready to run
 * once that baseline is fixed elsewhere.
 */
class GoldenFamilyClubReportsTest extends TestCase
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

    protected function makeMemberWithPurchases(string $name, string $mobile, array $amounts): GoldenFamilyMember
    {
        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => $name,
            'mobile_number' => $mobile,
            'status' => true,
        ]);
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();

        foreach ($amounts as $i => $amount) {
            $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
                'golden_family_member_id' => $member->id,
                'bill_number' => "RPT-{$name}-{$i}",
                'purchase_date' => now()->toDateString(),
                'purchase_amount' => $amount,
                'idempotency_key' => (string) Str::uuid(),
            ]);
        }

        return $member->fresh();
    }

    // --- Dashboard totals -------------------------------------------------

    public function test_dashboard_shows_database_driven_totals(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $this->makeMemberWithPurchases('Dash', '9177700001', [1000, 2000]);

        $response = $this->withSession($this->adminSession())->get('/admin/gfc');

        $response->assertOk();
        $response->assertViewHas('totalMembers', fn ($v) => $v >= 1);
        $response->assertViewHas('totalPointsCredited', fn ($v) => $v >= 300);
        $response->assertViewHas('totalAvailablePoints', fn ($v) => $v >= 300);
        $response->assertViewHas('totalPurchaseTransactions', fn ($v) => $v >= 2);
    }

    // --- Member-wise report -------------------------------------------------

    public function test_member_report_shows_per_member_aggregates_and_supports_search(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $alpha = $this->makeMemberWithPurchases('RptAlpha', '9177700002', [1000, 2000]);
        $this->makeMemberWithPurchases('RptBeta', '9177700003', [500]);

        $response = $this->withSession($this->adminSession())->get('/admin/gfc/reports/members');
        $response->assertOk()->assertSee('RptAlpha')->assertSee('RptBeta');

        $byMobile = $this->withSession($this->adminSession())->get('/admin/gfc/reports/members?mobile_no=9177700002');
        $byMobile->assertOk()->assertSee('RptAlpha')->assertDontSee('RptBeta');

        $byCode = $this->withSession($this->adminSession())->get('/admin/gfc/reports/members?membership_code=' . $alpha->membership_code);
        $byCode->assertOk()->assertSee('RptAlpha');
    }

    // --- Purchase report filters ---------------------------------------------

    public function test_purchase_report_filters_by_membership_id_mobile_and_bill_number(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $member = $this->makeMemberWithPurchases('RptGamma', '9177700004', [1500]);

        $byMember = $this->withSession($this->adminSession())
            ->get('/admin/gfc/reports?golden_family_member_id=' . $member->id);
        $byMember->assertOk()->assertSee('RptGamma');

        $byBill = $this->withSession($this->adminSession())->get('/admin/gfc/reports?bill_number=RPT-RptGamma-0');
        $byBill->assertOk()->assertSee('RptGamma');

        $byMobile = $this->withSession($this->adminSession())->get('/admin/gfc/reports?mobile_no=9177700004');
        $byMobile->assertOk()->assertSee('RptGamma');
    }

    // --- Points ledger calculations -------------------------------------------

    public function test_points_ledger_report_totals_match_filtered_scope(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $member = $this->makeMemberWithPurchases('RptDelta', '9177700005', [1000, 1000]);

        $response = $this->withSession($this->adminSession())
            ->get('/admin/gfc/ledger?golden_family_member_id=' . $member->id);

        $response->assertOk();
        $response->assertViewHas('totalCredited', 200);
        $response->assertViewHas('availableForFilter', 200);
    }

    // --- Date filtering -----------------------------------------------------

    public function test_purchase_report_date_range_filter_excludes_out_of_range_purchases(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $customer = GoldenFamilyCustomer::create([
            'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
            'customer_name' => 'DateFilter',
            'mobile_number' => '9177700006',
            'status' => true,
        ]);
        $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        $member = GoldenFamilyMember::where('golden_family_customer_id', $customer->id)->first();

        $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'DATE-OLD',
            'purchase_date' => now()->subYear()->toDateString(),
            'purchase_amount' => 1000,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $this->withSession($this->adminSession())->post('/admin/gfc/purchases', [
            'golden_family_member_id' => $member->id,
            'bill_number' => 'DATE-NEW',
            'purchase_date' => now()->toDateString(),
            'purchase_amount' => 2000,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $filtered = $this->withSession($this->adminSession())
            ->get('/admin/gfc/reports?from_date=' . now()->subDays(1)->toDateString());

        $filtered->assertOk()->assertSee('DATE-NEW')->assertDontSee('DATE-OLD');
    }

    // --- Export accuracy ---------------------------------------------------

    public function test_member_report_export_contains_filtered_rows_only(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $this->makeMemberWithPurchases('ExportKeep', '9177700007', [1000]);
        $this->makeMemberWithPurchases('ExportDrop', '9177700008', [1000]);

        $response = $this->withSession($this->adminSession())
            ->get('/admin/gfc/reports/members/export?name=ExportKeep');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('ExportKeep', $csv);
        $this->assertStringNotContainsString('ExportDrop', $csv);
    }

    public function test_purchase_report_export_respects_filters(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);
        $member = $this->makeMemberWithPurchases('ExportBill', '9177700009', [3000]);

        $response = $this->withSession($this->adminSession())
            ->get('/admin/gfc/reports/export?golden_family_member_id=' . $member->id);

        $response->assertOk();
        $this->assertStringContainsString('RPT-ExportBill-0', $response->streamedContent());
    }

    // --- Role permissions for every new Phase 5 route ------------------------

    public function test_permission_matrix_for_phase5_report_routes(): void
    {
        $routes = [
            ['GET', '/admin/gfc/reports/members'],
            ['GET', '/admin/gfc/reports/members/export'],
            ['GET', '/admin/gfc/reports/export'],
            ['GET', '/admin/gfc/ledger/export'],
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

    // --- Large-data pagination -------------------------------------------------

    public function test_member_report_paginates_instead_of_loading_everything(): void
    {
        $this->withSession($this->adminSession('super_admin'))->put('/admin/gfc/settings', ['reward_percentage' => 10]);

        for ($i = 0; $i < 25; $i++) {
            $customer = GoldenFamilyCustomer::create([
                'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
                'customer_name' => "Page{$i}",
                'mobile_number' => '91888' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'status' => true,
            ]);
            $this->withSession($this->adminSession())->post('/admin/gfc/members', ['golden_family_customer_id' => $customer->id]);
        }

        $page1 = $this->withSession($this->adminSession())->get('/admin/gfc/reports/members');
        $page1->assertOk();
        $page1->assertViewHas('members', fn ($members) => $members->count() === 20 && $members->total() === 25);

        $page2 = $this->withSession($this->adminSession())->get('/admin/gfc/reports/members?page=2');
        $page2->assertOk();
        $page2->assertViewHas('members', fn ($members) => $members->count() === 5);
    }
}
