<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyPointsLedger;
use App\Models\GoldenFamilyPurchase;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Enumerable;

/**
 * Member-wise GFC report: purchase totals, points earned/adjusted and the
 * current balance per member, searchable by mobile, name or membership ID.
 *
 * Every per-member figure here is computed with aggregate SQL grouped by
 * member id, scoped to only the current page's member ids — never a loop
 * issuing one query per row, and never a full-table load into memory.
 */
class GoldenFamilyReportController extends Controller
{
    public function members(Request $request)
    {
        $query = GoldenFamilyMember::with('customer');

        if ($request->filled('mobile_no')) {
            $query->whereHas('customer', fn ($q) => $q->where('mobile_number', 'like', '%' . $request->mobile_no . '%'));
        }

        if ($request->filled('name')) {
            $query->whereHas('customer', function ($q) use ($request) {
                $q->where('customer_name', 'like', '%' . $request->name . '%');
            });
        }

        if ($request->filled('membership_code')) {
            $query->where('membership_code', 'like', '%' . $request->membership_code . '%');
        }

        $members = $query->orderBy('membership_code')->paginate(20)->withQueryString();

        $this->attachAggregates($members->getCollection());

        return view('admin.gfc.reports.members', compact('members'));
    }

    public function exportMembers(Request $request)
    {
        $query = GoldenFamilyMember::with('customer');

        if ($request->filled('mobile_no')) {
            $query->whereHas('customer', fn ($q) => $q->where('mobile_number', 'like', '%' . $request->mobile_no . '%'));
        }

        if ($request->filled('name')) {
            $query->whereHas('customer', function ($q) use ($request) {
                $q->where('customer_name', 'like', '%' . $request->name . '%');
            });
        }

        if ($request->filled('membership_code')) {
            $query->where('membership_code', 'like', '%' . $request->membership_code . '%');
        }

        return CsvExporter::stream('gfc-member-report.csv', [
            'Membership ID', 'Customer Name', 'Mobile Number', 'Status',
            'Total Purchase Value', 'Points Earned', 'Points Adjusted', 'Available Balance', 'Last Purchase Date',
        ], $this->memberExportRows($query));
    }

    /**
     * @return \Generator<array<int, mixed>>
     */
    private function memberExportRows($query)
    {
        foreach ($query->orderBy('membership_code')->cursor()->chunk(200) as $page) {
            $this->attachAggregates($page);
            foreach ($page as $member) {
                yield [
                    $member->membership_code,
                    optional($member->customer)->customer_name,
                    optional($member->customer)->mobile_number,
                    $member->status ? 'Active' : 'Inactive',
                    $member->total_purchase_value,
                    $member->points_earned,
                    $member->points_adjusted,
                    $member->available_balance,
                    $member->last_purchase_date?->format('Y-m-d') ?? '—',
                ];
            }
        }
    }

    /**
     * Compute and attach report columns to a page of members using three
     * aggregate queries total (one per metric group), each scoped with
     * whereIn to just this page's member ids.
     */
    private function attachAggregates(Enumerable $members): void
    {
        $ids = $members->pluck('id')->all();
        if (empty($ids)) {
            return;
        }

        $purchaseTotals = GoldenFamilyPurchase::query()
            ->selectRaw('golden_family_member_id, SUM(purchase_amount) as total_value, COUNT(*) as total_count, MAX(purchase_date) as last_date')
            ->whereIn('golden_family_member_id', $ids)
            ->groupBy('golden_family_member_id')
            ->get()
            ->keyBy('golden_family_member_id');

        $pointsTotals = GoldenFamilyPointsLedger::query()
            ->selectRaw("golden_family_member_id,
                SUM(CASE WHEN transaction_type = 'credit' THEN points ELSE 0 END) as earned,
                SUM(CASE WHEN transaction_type = 'adjustment' THEN points ELSE 0 END) as adjusted")
            ->whereIn('golden_family_member_id', $ids)
            ->groupBy('golden_family_member_id')
            ->get()
            ->keyBy('golden_family_member_id');

        $balances = GoldenFamilyPointsLedger::latestBalancesFor($ids);

        foreach ($members as $member) {
            $purchase = $purchaseTotals->get($member->id);
            $points = $pointsTotals->get($member->id);

            $member->total_purchase_value = (float) ($purchase->total_value ?? 0);
            $member->total_purchase_count = (int) ($purchase->total_count ?? 0);
            $member->last_purchase_date = $purchase?->last_date ? \Carbon\Carbon::parse($purchase->last_date) : null;
            $member->points_earned = (int) ($points->earned ?? 0);
            $member->points_adjusted = (int) ($points->adjusted ?? 0);
            $member->available_balance = $balances[$member->id] ?? 0;
        }
    }
}
