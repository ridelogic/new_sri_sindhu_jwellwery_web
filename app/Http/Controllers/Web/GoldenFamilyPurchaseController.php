<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyNotification;
use App\Models\GoldenFamilyPointsLedger;
use App\Models\GoldenFamilyPurchase;
use App\Models\GoldenFamilySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GoldenFamilyPurchaseController extends Controller
{
    public function create(Request $request)
    {
        // Only active memberships are offered — inactive ones are blocked
        // again server-side in store(), this is just to steer staff away
        // from picking one that will bounce back with an error. Searches
        // only GFC's own customers — the Scheme's users table is never
        // queried here.
        $members = GoldenFamilyMember::with('customer')
            ->where('status', true)
            ->get();

        $rewardPercentage = GoldenFamilySetting::currentRewardPercentage();
        $selectedMemberId = $request->integer('golden_family_member_id') ?: null;

        return view('admin.gfc.purchases.create', compact('members', 'rewardPercentage', 'selectedMemberId'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'golden_family_member_id' => 'required|exists:golden_family_members,id',
            'bill_number' => 'required|string|max:100|unique:golden_family_purchases,bill_number',
            'purchase_date' => 'required|date',
            'purchase_amount' => 'required|numeric|min:1',
            'idempotency_key' => 'required|string|max:36',
        ]);

        // Duplicate-submit guard, same convention as payByShop/upiPaymentStore:
        // checked before the transaction, and again in the catch block below.
        if (GoldenFamilyPurchase::where('idempotency_key', $request->idempotency_key)->exists()) {
            return back()->with('success', 'Purchase already recorded — this looks like a duplicate submission, so it was not processed twice.');
        }

        DB::beginTransaction();

        try {
            $member = GoldenFamilyMember::lockForUpdate()->findOrFail($request->golden_family_member_id);

            if (!$member->status) {
                DB::rollBack();
                return back()->with('error', 'This membership is inactive. Reactivate it before recording a purchase.')->withInput();
            }

            $rewardPercentage = GoldenFamilySetting::currentRewardPercentage();
            if ($rewardPercentage === null) {
                DB::rollBack();
                return back()->with('error', 'Global reward percentage has not been configured yet. Ask the Super Admin to set it under Reward Settings.')->withInput();
            }

            $pointsAwarded = (int) floor(((float) $request->purchase_amount) * $rewardPercentage / 100);

            $purchase = GoldenFamilyPurchase::create([
                'golden_family_member_id' => $member->id,
                'golden_family_customer_id' => $member->golden_family_customer_id,
                'bill_number' => $request->bill_number,
                'purchase_date' => $request->purchase_date,
                'purchase_amount' => $request->purchase_amount,
                // Snapshots — never recalculated later, so a later change to
                // the global percentage never rewrites this purchase's history.
                'reward_percentage_applied' => $rewardPercentage,
                'points_awarded' => $pointsAwarded,
                'idempotency_key' => $request->idempotency_key,
                'entered_by' => session('admin.id'),
            ]);

            // $member is locked above for the life of this transaction, which
            // serializes every writer of this member's balance — reading the
            // latest balance here is safe without a second lock.
            $previousBalance = (int) ($member->ledgerEntries()->latest('id')->value('balance_after') ?? 0);
            $newBalance = $previousBalance + $pointsAwarded;

            GoldenFamilyPointsLedger::create([
                'golden_family_member_id' => $member->id,
                'golden_family_customer_id' => $member->golden_family_customer_id,
                'golden_family_purchase_id' => $purchase->id,
                'transaction_type' => 'credit',
                'points' => $pointsAwarded,
                'balance_after' => $newBalance,
                'description' => "Points for bill {$request->bill_number}",
                'created_by' => session('admin.id'),
            ]);

            GoldenFamilyNotification::create([
                'golden_family_member_id' => $member->id,
                'event_type' => 'purchase_recorded',
                'title' => 'Purchase Recorded',
                'message' => 'Purchase of amount Rs.' . number_format((float) $request->purchase_amount, 2)
                    . " recorded for bill {$request->bill_number}.",
            ]);

            GoldenFamilyNotification::create([
                'golden_family_member_id' => $member->id,
                'event_type' => 'points_credited',
                'title' => 'Points Credited',
                'message' => "{$pointsAwarded} points credited for bill {$request->bill_number}.",
            ]);

            DB::commit();

            return redirect()
                ->route('admin.gfc.customers.show', $member->golden_family_customer_id)
                ->with('success', "Purchase recorded. {$pointsAwarded} points credited.");

        } catch (\Exception $e) {
            DB::rollBack();

            if (GoldenFamilyPurchase::where('idempotency_key', $request->idempotency_key)->exists()) {
                return back()->with('success', 'Purchase already recorded — this looks like a duplicate submission, so it was not processed twice.');
            }

            \Log::error('GFC Purchase Entry Error', ['error' => $e->getMessage()]);

            return back()->with('error', 'Something went wrong')->withInput();
        }
    }
}
