<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldenFamilyPointsLedger extends Model
{
    protected $table = 'golden_family_points_ledger';

    protected $fillable = [
        'golden_family_member_id',
        'golden_family_customer_id',
        'golden_family_purchase_id',
        'golden_family_redemption_id',
        'transaction_type',
        'points',
        'balance_after',
        'description',
        'created_by',
    ];

    public function member()
    {
        return $this->belongsTo(GoldenFamilyMember::class, 'golden_family_member_id');
    }

    public function customer()
    {
        return $this->belongsTo(GoldenFamilyCustomer::class, 'golden_family_customer_id');
    }

    public function purchase()
    {
        return $this->belongsTo(GoldenFamilyPurchase::class, 'golden_family_purchase_id');
    }

    public function redemption()
    {
        return $this->belongsTo(GoldenFamilyRedemption::class, 'golden_family_redemption_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    /**
     * Current outstanding balance across every member, read as the sum of
     * each member's latest balance_after snapshot (not a credit-minus-debit
     * sum, which would silently ignore any future 'adjustment' entries).
     * One aggregate query; no N+1, no loading the ledger into memory.
     */
    public static function totalOutstandingBalance(): int
    {
        return (int) static::query()
            ->from('golden_family_points_ledger as l1')
            ->whereRaw('l1.id = (select max(l2.id) from golden_family_points_ledger as l2 where l2.golden_family_member_id = l1.golden_family_member_id)')
            ->sum('l1.balance_after');
    }

    /**
     * Latest balance_after per member, scoped to the given member ids —
     * one aggregate query for an entire report page, keyed for O(1) lookup.
     *
     * @param  array<int>  $memberIds
     * @return array<int, int> golden_family_member_id => balance
     */
    public static function latestBalancesFor(array $memberIds): array
    {
        if (empty($memberIds)) {
            return [];
        }

        return static::query()
            ->from('golden_family_points_ledger as l1')
            ->whereIn('l1.golden_family_member_id', $memberIds)
            ->whereRaw('l1.id = (select max(l2.id) from golden_family_points_ledger as l2 where l2.golden_family_member_id = l1.golden_family_member_id)')
            ->pluck('l1.balance_after', 'l1.golden_family_member_id')
            ->map(fn ($balance) => (int) $balance)
            ->all();
    }
}
