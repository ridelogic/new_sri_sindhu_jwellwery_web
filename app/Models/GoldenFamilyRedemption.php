<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldenFamilyRedemption extends Model
{
    protected $table = 'golden_family_redemptions';

    protected $fillable = [
        'golden_family_member_id',
        'golden_family_customer_id',
        'golden_family_redemption_rule_id',
        'points_redeemed',
        'discount_amount',
        'bill_reference',
        'bill_amount',
        'payable_amount',
        'idempotency_key',
        'created_by',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:2',
        'bill_amount' => 'decimal:2',
        'payable_amount' => 'decimal:2',
    ];

    public function member()
    {
        return $this->belongsTo(GoldenFamilyMember::class, 'golden_family_member_id');
    }

    public function customer()
    {
        return $this->belongsTo(GoldenFamilyCustomer::class, 'golden_family_customer_id');
    }

    public function rule()
    {
        return $this->belongsTo(GoldenFamilyRedemptionRule::class, 'golden_family_redemption_rule_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function ledgerEntry()
    {
        return $this->hasOne(GoldenFamilyPointsLedger::class, 'golden_family_redemption_id');
    }
}
