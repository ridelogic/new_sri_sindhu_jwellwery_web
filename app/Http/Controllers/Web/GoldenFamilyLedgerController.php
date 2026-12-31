<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyPointsLedger;
use App\Support\CsvExporter;
use Illuminate\Http\Request;

class GoldenFamilyLedgerController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->filteredLedger($request);

        $totalCredited = (int) (clone $query)->where('transaction_type', 'credit')->sum('points');
        $totalDebitedOrAdjusted = (int) (clone $query)->whereIn('transaction_type', ['debit', 'adjustment'])->sum('points');

        // Available balance for the current filter: the latest balance_after
        // per member matched by the filter, summed — not a credit/debit sum,
        // so it stays correct regardless of how many members are in scope.
        $memberIds = (clone $query)->distinct()->pluck('golden_family_member_id')->all();
        $availableForFilter = array_sum(GoldenFamilyPointsLedger::latestBalancesFor($memberIds));

        $ledgerEntries = $query->with(['member.customer', 'purchase', 'redemption'])
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $members = GoldenFamilyMember::with('customer')->orderBy('membership_code')->get();

        return view('admin.gfc.ledger.index', compact(
            'ledgerEntries', 'members', 'totalCredited', 'totalDebitedOrAdjusted', 'availableForFilter'
        ));
    }

    /**
     * CSV export of the points ledger, honoring the same filters as the
     * page it was exported from.
     */
    public function export(Request $request)
    {
        $rows = $this->filteredLedger($request)
            ->with(['member.customer', 'purchase', 'redemption'])
            ->orderBy('created_at')
            ->cursor()
            ->map(fn (GoldenFamilyPointsLedger $entry) => [
                $entry->created_at->format('Y-m-d H:i:s'),
                $entry->member->membership_code,
                optional($entry->member->customer)->customer_name,
                optional($entry->purchase)->bill_number ?? optional($entry->redemption)->bill_reference,
                $entry->transaction_type,
                $entry->transaction_type === 'credit' ? $entry->points : '',
                $entry->transaction_type !== 'credit' ? $entry->points : '',
                $entry->balance_after,
            ]);

        return CsvExporter::stream('gfc-points-ledger.csv', [
            'Date', 'Membership ID', 'Customer Name', 'Bill Number',
            'Type', 'Credited', 'Debited/Adjusted', 'Balance After',
        ], $rows);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<GoldenFamilyPointsLedger>
     */
    private function filteredLedger(Request $request)
    {
        $query = GoldenFamilyPointsLedger::query();

        if ($request->filled('golden_family_member_id')) {
            $query->where('golden_family_member_id', $request->golden_family_member_id);
        }

        if ($request->filled('mobile_no')) {
            $query->whereHas('customer', function ($q) use ($request) {
                $q->where('mobile_number', 'like', '%' . $request->mobile_no . '%');
            });
        }

        return $query;
    }
}
