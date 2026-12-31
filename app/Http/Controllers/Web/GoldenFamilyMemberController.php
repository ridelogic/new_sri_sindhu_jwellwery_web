<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilyCustomer;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Membership Management — a listing across every GFC membership, searchable
 * by the customer it belongs to. Creating a membership no longer has its own
 * page: it is a single POST from the customer's own profile
 * (GoldenFamilyCustomerController::show), per the redesigned workflow —
 * there is no "pick a customer from a big list" screen any more.
 */
class GoldenFamilyMemberController extends Controller
{
    public function index(Request $request)
    {
        $query = GoldenFamilyMember::with('customer');

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('membership_code', 'like', "%{$term}%")
                    ->orWhereHas('customer', function ($cq) use ($term) {
                        $cq->where('customer_name', 'like', "%{$term}%")
                            ->orWhere('mobile_number', 'like', "%{$term}%")
                            ->orWhere('customer_code', 'like', "%{$term}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status === '1');
        }

        $members = $query->latest('id')->paginate(20)->withQueryString();

        return view('admin.gfc.members.index', compact('members'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'golden_family_customer_id' => 'required|exists:golden_family_customers,id',
        ]);

        $existing = GoldenFamilyMember::where('golden_family_customer_id', $request->golden_family_customer_id)->first();
        if ($existing) {
            return redirect()
                ->route('admin.gfc.customers.show', $request->golden_family_customer_id)
                ->with('info', 'This customer already has a Golden Family Club membership.');
        }

        try {
            $member = DB::transaction(function () use ($request) {
                // Serializes concurrent membership creations so two requests
                // can never compute the same "next" membership code — a
                // plain SELECT ... FOR UPDATE with no WHERE clause locks the
                // table for the rest of this transaction.
                DB::table('golden_family_members')->lockForUpdate()->count();

                $member = GoldenFamilyMember::create([
                    'golden_family_customer_id' => $request->golden_family_customer_id,
                    'membership_code' => GoldenFamilyMember::nextMembershipCode(),
                    'status' => true,
                    'created_by' => session('admin.id'),
                ]);

                GoldenFamilyNotification::create([
                    'golden_family_member_id' => $member->id,
                    'event_type' => 'membership_created',
                    'title' => 'Membership Created',
                    'message' => "Golden Family Club membership {$member->membership_code} created.",
                ]);

                return $member;
            });
        } catch (\Illuminate\Database\QueryException $e) {
            // Race condition: another request created this membership
            // between our check above and this insert.
            $existing = GoldenFamilyMember::where('golden_family_customer_id', $request->golden_family_customer_id)->first();
            if ($existing) {
                return redirect()
                    ->route('admin.gfc.customers.show', $request->golden_family_customer_id)
                    ->with('info', 'This customer already has a Golden Family Club membership.');
            }
            throw $e;
        }

        return redirect()
            ->route('admin.gfc.customers.show', $request->golden_family_customer_id)
            ->with('success', "Membership {$member->membership_code} created successfully. Membership is free.");
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|boolean',
        ]);

        $member = GoldenFamilyMember::findOrFail($id);
        $member->update(['status' => $request->boolean('status')]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => true, 'message' => 'Membership status updated']);
        }

        return back()->with('success', 'Membership status updated');
    }
}
