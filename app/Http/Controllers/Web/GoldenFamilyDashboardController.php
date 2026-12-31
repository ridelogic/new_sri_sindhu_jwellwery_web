<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyPointsLedger;
use App\Models\GoldenFamilyPurchase;
use App\Support\CsvExporter;
use Illuminate\Http\Request;

class GoldenFamilyDashboardController extends Controller
{
    public function index()
    {
        $totalMembers = GoldenFamilyMember::count();
        $activeMembers = GoldenFamilyMember::where('status', true)->count();
        $inactiveMembers = $totalMembers - $activeMembers;

        $totalPurchaseValue = (float) GoldenFamilyPurchase::sum('purchase_amount');
        $totalPurchaseTransactions = GoldenFamilyPurchase::count();

        // Every points figure is sourced from the ledger, never from
        // golden_family_purchases.points_awarded, so a future non-purchase
        // credit/adjustment source is reflected here automatically.
        $totalPointsCredited = (int) GoldenFamilyPointsLedger::where('transaction_type', 'credit')->sum('points');
        $totalPointsAdjusted = (int) GoldenFamilyPointsLedger::where('transaction_type', 'adjustment')->sum('points');

        // Outstanding points = sum of every member's latest balance_after
        // snapshot — correct even if 'adjustment' entries exist, unlike a
        // plain credit-minus-debit sum.
        $totalAvailablePoints = GoldenFamilyPointsLedger::totalOutstandingBalance();

        $recentMembers = GoldenFamilyMember::with('customer')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $recentPurchases = GoldenFamilyPurchase::with(['member.customer'])
            ->latest('created_at')
            ->limit(10)
            ->get();

        $recentLedgerEntries = GoldenFamilyPointsLedger::with(['member.customer'])
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('admin.gfc.dashboard', compact(
            'totalMembers',
            'activeMembers',
            'inactiveMembers',
            'totalPurchaseValue',
            'totalPurchaseTransactions',
            'totalPointsCredited',
            'totalPointsAdjusted',
            'totalAvailablePoints',
            'recentMembers',
            'recentPurchases',
            'recentLedgerEntries'
        ));
    }

    /**
     * Purchase-level report with filters — distinct from the Dashboard's
     * live snapshot and the full Points Ledger list.
     */
    public function reports(Request $request)
    {
        $query = $this->filteredPurchases($request);

        $totalAmount = (clone $query)->sum('purchase_amount');
        $totalPoints = (clone $query)->sum('points_awarded');

        $purchases = $query->with(['member.customer', 'enteredBy'])
            ->latest('purchase_date')
            ->paginate(20)
            ->withQueryString();

        $members = GoldenFamilyMember::with('customer')->orderBy('membership_code')->get();

        return view('admin.gfc.reports', compact('purchases', 'totalAmount', 'totalPoints', 'members'));
    }

    /**
     * CSV export for the purchase report, honoring the same filters as the
     * page it was exported from. Streamed row-by-row via a cursor, so the
     * whole result set is never held in memory at once.
     */
    public function exportPurchases(Request $request)
    {
        $rows = $this->filteredPurchases($request)
            ->with(['member.customer', 'enteredBy'])
            ->orderBy('purchase_date')
            ->cursor()
            ->map(fn (GoldenFamilyPurchase $purchase) => [
                $purchase->purchase_date?->format('Y-m-d'),
                $purchase->member->membership_code,
                optional($purchase->member->customer)->customer_name,
                optional($purchase->member->customer)->mobile_number,
                $purchase->bill_number,
                $purchase->purchase_amount,
                $purchase->reward_percentage_applied,
                $purchase->points_awarded,
                optional($purchase->enteredBy)->name,
            ]);

        return CsvExporter::stream('gfc-purchase-report.csv', [
            'Purchase Date', 'Membership ID', 'Customer Name', 'Mobile Number',
            'Bill Number', 'Purchase Amount', 'Reward %', 'Points Awarded', 'Entered By',
        ], $rows);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<GoldenFamilyPurchase>
     */
    private function filteredPurchases(Request $request)
    {
        $query = GoldenFamilyPurchase::query();

        if ($request->filled('from_date')) {
            $query->whereDate('purchase_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('purchase_date', '<=', $request->to_date);
        }

        if ($request->filled('golden_family_member_id')) {
            $query->where('golden_family_member_id', $request->golden_family_member_id);
        }

        if ($request->filled('bill_number')) {
            $query->where('bill_number', 'like', '%' . $request->bill_number . '%');
        }

        if ($request->filled('mobile_no')) {
            $query->whereHas('customer', function ($q) use ($request) {
                $q->where('mobile_number', 'like', '%' . $request->mobile_no . '%');
            });
        }

        return $query;
    }
}
