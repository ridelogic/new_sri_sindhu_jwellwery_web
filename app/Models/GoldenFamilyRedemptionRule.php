<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldenFamilyRedemptionRule extends Model
{
    protected $table = 'golden_family_redemption_rules';

    protected $fillable = [
        'points_required',
        'discount_amount',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'discount_amount' => 'decimal:2',
    ];

    public function createdBy()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
}
