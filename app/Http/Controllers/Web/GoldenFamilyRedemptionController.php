<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyNotification;
use App\Models\GoldenFamilyPointsLedger;
use App\Models\GoldenFamilyRedemption;
use App\Models\GoldenFamilyRedemptionRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Actual points redemption — distinct from GoldenFamilyRedemptionRuleController,
 * which only manages the configurable rules (min points / discount amount).
 * Both Admin and Super Admin can process a redemption; only the global
 * reward percentage (GoldenFamilySettingController) is Super Admin only.
 */
class GoldenFamilyRedemptionController extends Controller
{
    public function create(Request $request)
    {
        // Searches only GFC's own customers — the Scheme's users table is never queried here.
        $members = GoldenFamilyMember::with('customer')
            ->where('status', true)
            ->get();

        $rules = GoldenFamilyRedemptionRule::where('is_active', true)
            ->orderBy('points_required')
            ->get();

        $selectedMemberId = $request->integer('golden_family_member_id') ?: null;

        return view('admin.gfc.redemption.create', compact('members', 'rules', 'selectedMemberId'));
    }

    /**
     * Live lookup used by the redemption form's JS to show the member's
     * current balance and which rules they're eligible for before they
     * submit — display only, never trusted: store() revalidates everything
     * itself under a lock.
     */
    public function memberInfo(GoldenFamilyMember $member)
    {
        return response()->json([
            'membership_code' => $member->membership_code,
            'status' => (bool) $member->status,
            'customer_name' => optional($member->customer)->customer_name,
            'mobile_no' => optional($member->customer)->mobile_number,
            'balance' => $member->pointsBalance(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'golden_family_member_id' => 'required|exists:golden_family_members,id',
            'golden_family_redemption_rule_id' => 'required|exists:golden_family_redemption_rules,id',
            'bill_reference' => 'nullable|string|max:100',
            'bill_amount' => 'nullable|numeric|min:0',
            'idempotency_key' => 'required|string|max:36',
        ]);

        // Duplicate-submit guard, same convention as the purchase flow:
        // checked before the transaction, and again in the catch block below.
        if (GoldenFamilyRedemption::where('idempotency_key', $request->idempotency_key)->exists()) {
            return back()->with('success', 'Redemption already processed — this looks like a duplicate submission, so it was not processed twice.');
        }

        DB::beginTransaction();

        try {
            // Locking the member row serializes every concurrent writer of
            // this member's balance (purchases, redemptions, any future
            // adjustment) — the same pattern GoldenFamilyPurchaseController
            // uses, so a purchase and a redemption racing each other can
            // never read a stale balance.
            $member = GoldenFamilyMember::lockForUpdate()->findOrFail($request->golden_family_member_id);

            if (!$member->status) {
                DB::rollBack();
                return back()->with('error', 'This membership is inactive. Inactive memberships cannot redeem points.')->withInput();
            }

            $rule = GoldenFamilyRedemptionRule::find($request->golden_family_redemption_rule_id);

            if (!$rule || !$rule->is_active) {
                DB::rollBack();
                return back()->with('error', 'This redemption rule is no longer active. Pick a currently active rule.')->withInput();
            }

            $currentBalance = (int) ($member->ledgerEntries()->latest('id')->value('balance_after') ?? 0);

            if ($currentBalance < $rule->points_required) {
                DB::rollBack();
                return back()->with('error', "Insufficient points. Available balance is {$currentBalance}, this rule requires {$rule->points_required}.")->withInput();
            }

            $newBalance = $currentBalance - $rule->points_required;
            // Belt-and-braces: the check above already guarantees this, but
            // a negative balance must never be written under any code path.
            if ($newBalance < 0) {
                DB::rollBack();
                return back()->with('error', 'Redemption would result in a negative points balance and was rejected.')->withInput();
            }

            $billAmount = $request->filled('bill_amount') ? (float) $request->bill_amount : null;
            $payableAmount = $billAmount !== null ? max($billAmount - (float) $rule->discount_amount, 0) : null;

            $redemption = GoldenFamilyRedemption::create([
                'golden_family_member_id' => $member->id,
                'golden_family_customer_id' => $member->golden_family_customer_id,
                'golden_family_redemption_rule_id' => $rule->id,
                // Snapshots of the rule at redemption time — a later edit to
                // the rule's points/discount must never rewrite this record.
                'points_redeemed' => $rule->points_required,
                'discount_amount' => $rule->discount_amount,
                'bill_reference' => $request->bill_reference,
                'bill_amount' => $billAmount,
                'payable_amount' => $payableAmount,
                'idempotency_key' => $request->idempotency_key,
                'created_by' => session('admin.id'),
            ]);

            // Append-only debit entry — the ledger itself is never edited,
            // the same principle already used for purchase credits.
            GoldenFamilyPointsLedger::create([
                'golden_family_member_id' => $member->id,
                'golden_family_customer_id' => $member->golden_family_customer_id,
                'golden_family_redemption_id' => $redemption->id,
                'transaction_type' => 'debit',
                'points' => $rule->points_required,
                'balance_after' => $newBalance,
                'description' => 'Redeemed ' . $rule->points_required . ' points for Rs.' . number_format((float) $rule->discount_amount, 2) . ' discount'
                    . ($request->bill_reference ? " (bill {$request->bill_reference})" : ''),
                'created_by' => session('admin.id'),
            ]);

            GoldenFamilyNotification::create([
                'golden_family_member_id' => $member->id,
                'event_type' => 'points_redeemed',
                'title' => 'Points Redeemed',
                'message' => "{$rule->points_required} points redeemed for Rs." . number_format((float) $rule->discount_amount, 2) . ' discount.',
            ]);

            DB::commit();

            return redirect()
                ->route('admin.gfc.customers.show', $member->golden_family_customer_id)
                ->with('success', "Redeemed {$rule->points_required} points for Rs." . number_format((float) $rule->discount_amount, 2) . ' discount. Remaining balance: ' . $newBalance . '.');

        } catch (\Exception $e) {
            DB::rollBack();

            if (GoldenFamilyRedemption::where('idempotency_key', $request->idempotency_key)->exists()) {
                return back()->with('success', 'Redemption already processed — this looks like a duplicate submission, so it was not processed twice.');
            }

            \Log::error('GFC Redemption Error', ['error' => $e->getMessage()]);

            return back()->with('error', 'Something went wrong')->withInput();
        }
    }
}
