<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilyCustomer;
use App\Models\GoldenFamilyPointsLedger;
use App\Models\GoldenFamilyPurchase;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * GFC's OWN customer management — deliberately independent of the Gold
 * Savings Scheme's customer screens (UserReportController / users table).
 * A GFC customer is created here directly; it is never picked from, or
 * auto-visible to, Scheme customer management, and vice versa.
 */
class GoldenFamilyCustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = GoldenFamilyCustomer::with('membership');

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('customer_name', 'like', "%{$term}%")
                    ->orWhere('mobile_number', 'like', "%{$term}%")
                    ->orWhere('customer_code', 'like', "%{$term}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status === '1');
        }

        $customers = $query->latest('id')->paginate(20)->withQueryString();

        $this->attachAggregates($customers->getCollection());

        return view('admin.gfc.customers.index', compact('customers'));
    }

    public function create()
    {
        return view('admin.gfc.customers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'mobile_number' => 'required|string|max:20|unique:golden_family_customers,mobile_number',
            'alternate_mobile' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string|max:20',
        ]);

        $customer = DB::transaction(function () use ($request) {
            // Serializes concurrent customer creations so two requests can
            // never compute the same "next" customer code — same pattern as
            // GoldenFamilyMemberController's membership-code lock.
            DB::table('golden_family_customers')->lockForUpdate()->count();

            return GoldenFamilyCustomer::create([
                'customer_code' => GoldenFamilyCustomer::nextCustomerCode(),
                'customer_name' => $request->customer_name,
                'mobile_number' => $request->mobile_number,
                'alternate_mobile' => $request->alternate_mobile,
                'email' => $request->email,
                'address' => $request->address,
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'status' => true,
                'created_by' => session('admin.id'),
                'updated_by' => session('admin.id'),
            ]);
        });

        return redirect()
            ->route('admin.gfc.customers.show', $customer->id)
            ->with('success', "GFC customer {$customer->customer_code} created. You can now create a membership from this profile.");
    }

    public function show($id)
    {
        $customer = GoldenFamilyCustomer::with(['membership', 'createdBy'])->findOrFail($id);

        $purchases = $customer->purchases()->with('enteredBy')->latest('purchase_date')->get();
        $redemptions = $customer->redemptions()->with(['rule', 'createdBy'])->latest('created_at')->get();
        $ledgerEntries = $customer->ledgerEntries()->with(['purchase', 'redemption', 'createdBy'])->latest('created_at')->get();
        $pointsBalance = $customer->membership ? $customer->membership->pointsBalance() : 0;

        return view('admin.gfc.customers.show', compact('customer', 'purchases', 'redemptions', 'ledgerEntries', 'pointsBalance'));
    }

    public function edit($id)
    {
        $customer = GoldenFamilyCustomer::findOrFail($id);

        return view('admin.gfc.customers.edit', compact('customer'));
    }

    public function update(Request $request, $id)
    {
        $customer = GoldenFamilyCustomer::findOrFail($id);

        $request->validate([
            'customer_name' => 'required|string|max:255',
            'mobile_number' => 'required|string|max:20|unique:golden_family_customers,mobile_number,' . $customer->id,
            'alternate_mobile' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'date_of_birth' => 'nullable|date',
            'gender' => 'nullable|string|max:20',
        ]);

        $customer->update([
            'customer_name' => $request->customer_name,
            'mobile_number' => $request->mobile_number,
            'alternate_mobile' => $request->alternate_mobile,
            'email' => $request->email,
            'address' => $request->address,
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
            'updated_by' => session('admin.id'),
        ]);

        return redirect()
            ->route('admin.gfc.customers.show', $customer->id)
            ->with('success', 'Customer details updated.');
    }

    public function toggleStatus(Request $request, $id)
    {
        $request->validate(['status' => 'required|boolean']);

        $customer = GoldenFamilyCustomer::findOrFail($id);
        $customer->update(['status' => $request->boolean('status'), 'updated_by' => session('admin.id')]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => true, 'message' => 'Customer status updated']);
        }

        return back()->with('success', 'Customer status updated');
    }

    /**
     * Membership status, available points and total purchase value for a
     * page of customers — 2 grouped aggregate queries scoped to just this
     * page's ids, never one query per row.
     */
    private function attachAggregates(Collection $customers): void
    {
        $ids = $customers->pluck('id')->all();
        if (empty($ids)) {
            return;
        }

        $purchaseTotals = GoldenFamilyPurchase::query()
            ->selectRaw('golden_family_customer_id, SUM(purchase_amount) as total_value')
            ->whereIn('golden_family_customer_id', $ids)
            ->groupBy('golden_family_customer_id')
            ->get()
            ->keyBy('golden_family_customer_id');

        $memberIds = $customers->pluck('membership.id')->filter()->all();
        $balances = GoldenFamilyPointsLedger::latestBalancesFor($memberIds);

        foreach ($customers as $customer) {
            $customer->total_purchase_value = (float) ($purchaseTotals->get($customer->id)->total_value ?? 0);
            $customer->available_points = $customer->membership ? ($balances[$customer->membership->id] ?? 0) : 0;
        }
    }
}
