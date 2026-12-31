<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldenFamilyPurchase extends Model
{
    protected $table = 'golden_family_purchases';

    protected $fillable = [
        'golden_family_member_id',
        'golden_family_customer_id',
        'bill_number',
        'purchase_date',
        'purchase_amount',
        'reward_percentage_applied',
        'points_awarded',
        'idempotency_key',
        'entered_by',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'purchase_amount' => 'decimal:2',
        'reward_percentage_applied' => 'decimal:2',
    ];

    public function member()
    {
        return $this->belongsTo(GoldenFamilyMember::class, 'golden_family_member_id');
    }

    public function customer()
    {
        return $this->belongsTo(GoldenFamilyCustomer::class, 'golden_family_customer_id');
    }

    public function enteredBy()
    {
        return $this->belongsTo(Admin::class, 'entered_by');
    }

    public function ledgerEntry()
    {
        return $this->hasOne(GoldenFamilyPointsLedger::class, 'golden_family_purchase_id');
    }
}
