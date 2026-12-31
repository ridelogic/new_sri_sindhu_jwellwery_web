<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldenFamilyMember extends Model
{
    protected $table = 'golden_family_members';

    protected $fillable = [
        'golden_family_customer_id',
        'membership_code',
        'status',
        'created_by',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function customer()
    {
        return $this->belongsTo(GoldenFamilyCustomer::class, 'golden_family_customer_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function purchases()
    {
        return $this->hasMany(GoldenFamilyPurchase::class, 'golden_family_member_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(GoldenFamilyPointsLedger::class, 'golden_family_member_id');
    }

    public function redemptions()
    {
        return $this->hasMany(GoldenFamilyRedemption::class, 'golden_family_member_id');
    }

    public function notifications()
    {
        return $this->hasMany(GoldenFamilyNotification::class, 'golden_family_member_id');
    }

    /**
     * Current points balance, derived from the ledger's running
     * balance_after — the ledger stays the source of truth, this is only a
     * cheap read of its latest snapshot.
     */
    public function pointsBalance(): int
    {
        return (int) ($this->ledgerEntries()->latest('id')->value('balance_after') ?? 0);
    }

    /**
     * Next sequential membership code (SSJGM-GFC-000001, ...000002, ...).
     * Callers should generate this inside the same transaction that inserts
     * the member row, to avoid a race between two simultaneous creations.
     */
    public static function nextMembershipCode(): string
    {
        $lastSeq = self::query()
            ->selectRaw("MAX(CAST(SUBSTRING(membership_code, -6) AS UNSIGNED)) as max_seq")
            ->value('max_seq');

        return 'SSJGM-GFC-' . str_pad((string) ((int) $lastSeq + 1), 6, '0', STR_PAD_LEFT);
    }
}
