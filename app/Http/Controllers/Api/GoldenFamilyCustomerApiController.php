<?php

namespace App\Http\Controllers\Api;

use App\Models\GoldenFamilyCustomer;
use App\Models\GoldenFamilyMember;
use App\Models\GoldenFamilyNotification;
use App\Models\GoldenFamilyPointsLedger;
use App\Models\GoldenFamilyRedemption;
use App\Models\GoldenFamilyRedemptionRule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Customer-facing Golden Family Club API. Every method resolves the GFC
 * member from the authenticated customer's own identity
 * (AuthenticateCustomerToken middleware) — never from a client-supplied
 * user_id, customer_id or membership_id. GFC is intentionally independent
 * of the Gold Savings Scheme's users table (see GoldenFamilyCustomer's own
 * doc comment); the only link between the two is the mobile number, used
 * here purely to look up which (if any) golden_family_customers row
 * belongs to the authenticated users row — never to grant write access
 * across the two systems.
 */
class GoldenFamilyCustomerApiController extends ApiController
{
    /**
     * Resolves the authenticated customer's own GoldenFamilyMember (with its
     * customer), or null if this mobile number has no GFC account at all.
     * Every public method below must go through this — none may accept an
     * id from the request.
     */
    private function resolveOwnMember(Request $request): ?GoldenFamilyMember
    {
        /** @var User $user */
        $user = $request->attributes->get('authenticated_user');

        $customer = GoldenFamilyCustomer::where('mobile_number', $user->mobile_no)->first();

        if (!$customer) {
            return null;
        }

        return GoldenFamilyMember::with('customer')
            ->where('golden_family_customer_id', $customer->id)
            ->first();
    }

    private function notAMemberResponse()
    {
        return response()->json([
            'status' => 0,
            'is_member' => false,
            'message' => 'Golden Family Club membership is not available for your account yet. Please contact Sri Sindhu Jewellery.',
        ]);
    }

    public function membership(Request $request)
    {
        $member = $this->resolveOwnMember($request);

        if (!$member) {
            return $this->notAMemberResponse();
        }

        $totalPurchaseValue = $member->purchases()->sum('purchase_amount');
        $totalPointsEarned = (int) $member->ledgerEntries()->where('transaction_type', 'credit')->sum('points');
        $totalPointsRedeemed = (int) $member->ledgerEntries()->where('transaction_type', 'debit')->sum('points');

        return response()->json([
            'status' => 1,
            'is_member' => true,
            'data' => [
                'membership_id' => $member->membership_code,
                'customer_name' => $member->customer->customer_name,
                'membership_status' => $member->status ? 'Active' : 'Inactive',
                'activation_date' => $member->created_at->toDateString(),
                'total_eligible_purchase_value' => (float) $totalPurchaseValue,
                'total_points_earned' => $totalPointsEarned,
                'total_points_redeemed' => $totalPointsRedeemed,
                'available_points' => $member->pointsBalance(),
            ],
        ]);
    }

    public function pointsBalance(Request $request)
    {
        $member = $this->resolveOwnMember($request);

        if (!$member) {
            return $this->notAMemberResponse();
        }

        return response()->json([
            'status' => 1,
            'is_member' => true,
            'available_points' => $member->pointsBalance(),
        ]);
    }

    public function purchases(Request $request)
    {
        $member = $this->resolveOwnMember($request);

        if (!$member) {
            return $this->notAMemberResponse();
        }

        $purchases = $member->purchases()
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->get()
            ->map(function ($p) {
                // The redemption discount applied against this specific
                // bill, if any — looked up by bill_reference, since a
                // redemption is not a foreign key of a purchase (an admin
                // can apply a redemption against a bill never recorded as a
                // GFC purchase here; see golden_family_redemptions schema).
                $redemption = GoldenFamilyRedemption::where('golden_family_member_id', $p->golden_family_member_id)
                    ->where('bill_reference', $p->bill_number)
                    ->first();

                return [
                    'bill_number' => $p->bill_number,
                    'purchase_date' => $p->purchase_date->toDateString(),
                    'purchase_amount' => (float) $p->purchase_amount,
                    'reward_percentage_applied' => (float) $p->reward_percentage_applied,
                    'points_awarded' => (int) $p->points_awarded,
                    'redemption_discount' => $redemption ? (float) $redemption->discount_amount : null,
                ];
            });

        return response()->json([
            'status' => 1,
            'is_member' => true,
            'data' => $purchases,
        ]);
    }

    public function pointsLedger(Request $request)
    {
        $member = $this->resolveOwnMember($request);

        if (!$member) {
            return $this->notAMemberResponse();
        }

        $entries = $member->ledgerEntries()
            ->orderByDesc('id')
            ->get()
            ->map(fn ($e) => [
                'transaction_type' => $e->transaction_type,
                'points' => (int) $e->points,
                'balance_after' => (int) $e->balance_after,
                'description' => $e->description,
                'date' => $e->created_at->toDateTimeString(),
            ]);

        return response()->json([
            'status' => 1,
            'is_member' => true,
            'data' => $entries,
        ]);
    }

    public function redemptionRules(Request $request)
    {
        $member = $this->resolveOwnMember($request);

        if (!$member) {
            return $this->notAMemberResponse();
        }

        // Read-only for the customer — the actual conversion rules, never a
        // formula the client could compute itself. Ordered so the Android
        // app can show smallest-first without reordering client-side.
        $rules = GoldenFamilyRedemptionRule::where('is_active', true)
            ->orderBy('points_required')
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'points_required' => (int) $r->points_required,
                'discount_amount' => (float) $r->discount_amount,
            ]);

        return response()->json([
            'status' => 1,
            'is_member' => true,
            'available_points' => $member->pointsBalance(),
            'data' => $rules,
        ]);
    }

    public function redemptions(Request $request)
    {
        $member = $this->resolveOwnMember($request);

        if (!$member) {
            return $this->notAMemberResponse();
        }

        $redemptions = $member->redemptions()
            ->orderByDesc('id')
            ->get()
            ->map(fn ($r) => [
                'redemption_reference' => 'GFC-RDM-' . str_pad((string) $r->id, 6, '0', STR_PAD_LEFT),
                'redemption_date' => $r->created_at->toDateTimeString(),
                'points_redeemed' => (int) $r->points_redeemed,
                'discount_value' => (float) $r->discount_amount,
                // The schema has no status column on this table at all (see
                // 2026_12_31_000007_create_golden_family_redemptions_table.php)
                // — every row is a completed redemption, full stop. Reporting
                // a fixed "Completed" status (not pending/cancelled, which
                // the backend does not support) rather than inventing states
                // the data has no way to represent.
                'redemption_status' => 'Completed',
            ]);

        return response()->json([
            'status' => 1,
            'is_member' => true,
            'data' => $redemptions,
        ]);
    }

    /**
     * Mirrors GoldenFamilyRedemptionController::store()'s exact validated
     * algorithm (lock, status check, balance check, snapshot, atomic ledger
     * write, idempotency) — the only structural difference is that $member
     * is resolved from the authenticated customer, never from a request
     * parameter, so a customer can only ever redeem their own points.
     */
    public function redeem(Request $request)
    {
        $member = $this->resolveOwnMember($request);

        if (!$member) {
            return $this->notAMemberResponse();
        }

        $request->validate([
            'golden_family_redemption_rule_id' => 'required|exists:golden_family_redemption_rules,id',
            'idempotency_key' => 'required|string|max:36',
        ]);

        if (GoldenFamilyRedemption::where('idempotency_key', $request->idempotency_key)->exists()) {
            $existing = GoldenFamilyRedemption::where('idempotency_key', $request->idempotency_key)->first();

            return response()->json([
                'status' => 1,
                'message' => 'Redemption already processed.',
                'duplicate' => true,
                'data' => [
                    'redemption_reference' => 'GFC-RDM-' . str_pad((string) $existing->id, 6, '0', STR_PAD_LEFT),
                    'points_redeemed' => (int) $existing->points_redeemed,
                    'discount_value' => (float) $existing->discount_amount,
                    'available_points' => $member->pointsBalance(),
                ],
            ]);
        }

        DB::beginTransaction();

        try {
            // Re-lock the member row fresh inside the transaction — the
            // instance resolved above (before the transaction opened) is not
            // re-used for the balance check, so a concurrent redemption
            // cannot race past a stale read.
            $lockedMember = GoldenFamilyMember::lockForUpdate()->findOrFail($member->id);

            if (!$lockedMember->status) {
                DB::rollBack();
                return response()->json([
                    'status' => 0,
                    'message' => 'This membership is inactive. Inactive memberships cannot redeem points.',
                ], 422);
            }

            $rule = GoldenFamilyRedemptionRule::find($request->golden_family_redemption_rule_id);

            if (!$rule || !$rule->is_active) {
                DB::rollBack();
                return response()->json([
                    'status' => 0,
                    'message' => 'This redemption rule is no longer active. Please refresh and pick a currently active rule.',
                ], 422);
            }

            $currentBalance = (int) ($lockedMember->ledgerEntries()->latest('id')->value('balance_after') ?? 0);

            if ($currentBalance < $rule->points_required) {
                DB::rollBack();
                return response()->json([
                    'status' => 0,
                    'message' => "Insufficient points. Available balance is {$currentBalance}, this rule requires {$rule->points_required}.",
                ], 422);
            }

            $newBalance = $currentBalance - $rule->points_required;

            if ($newBalance < 0) {
                DB::rollBack();
                return response()->json([
                    'status' => 0,
                    'message' => 'Redemption would result in a negative points balance and was rejected.',
                ], 422);
            }

            $redemption = GoldenFamilyRedemption::create([
                'golden_family_member_id' => $lockedMember->id,
                'golden_family_customer_id' => $lockedMember->golden_family_customer_id,
                'golden_family_redemption_rule_id' => $rule->id,
                'points_redeemed' => $rule->points_required,
                'discount_amount' => $rule->discount_amount,
                'idempotency_key' => $request->idempotency_key,
            ]);

            GoldenFamilyPointsLedger::create([
                'golden_family_member_id' => $lockedMember->id,
                'golden_family_customer_id' => $lockedMember->golden_family_customer_id,
                'golden_family_redemption_id' => $redemption->id,
                'transaction_type' => 'debit',
                'points' => $rule->points_required,
                'balance_after' => $newBalance,
                'description' => 'Redeemed ' . $rule->points_required . ' points for Rs.' . number_format((float) $rule->discount_amount, 2) . ' discount via Android app',
            ]);

            GoldenFamilyNotification::create([
                'golden_family_member_id' => $lockedMember->id,
                'event_type' => 'points_redeemed',
                'title' => 'Points Redeemed',
                'message' => "{$rule->points_required} points redeemed for Rs." . number_format((float) $rule->discount_amount, 2) . ' discount.',
            ]);

            DB::commit();

            return response()->json([
                'status' => 1,
                'message' => 'Redemption successful.',
                'duplicate' => false,
                'data' => [
                    'redemption_reference' => 'GFC-RDM-' . str_pad((string) $redemption->id, 6, '0', STR_PAD_LEFT),
                    'points_redeemed' => (int) $rule->points_required,
                    'discount_value' => (float) $rule->discount_amount,
                    'available_points' => $newBalance,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            if (GoldenFamilyRedemption::where('idempotency_key', $request->idempotency_key)->exists()) {
                $existing = GoldenFamilyRedemption::where('idempotency_key', $request->idempotency_key)->first();

                return response()->json([
                    'status' => 1,
                    'message' => 'Redemption already processed.',
                    'duplicate' => true,
                    'data' => [
                        'redemption_reference' => 'GFC-RDM-' . str_pad((string) $existing->id, 6, '0', STR_PAD_LEFT),
                        'points_redeemed' => (int) $existing->points_redeemed,
                        'discount_value' => (float) $existing->discount_amount,
                        'available_points' => $member->pointsBalance(),
                    ],
                ]);
            }

            \Log::error('GFC Customer Redemption Error', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => 0,
                'message' => 'Something went wrong. Please try again.',
            ], 500);
        }
    }
}
