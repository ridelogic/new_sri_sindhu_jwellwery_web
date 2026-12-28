<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exchangeapproval extends Model
{
    protected $table = 'user_schemes';

    protected $fillable = [
        'exchange_status',
        'status',
        'closed_at',
        'approved_by',
        'approved_at',
        'purity_karat',
        'bis_hallmark',
        'purity_percentage',
        'gross_weight',
        'net_gold_weight',
        'todays_gold_rate',
        'melting_deduction_percent',
        'deduction_amount',
        'exchange_value',
        'exchange_type',
        'making_charges',
        'gst_amount',
        'stone_charges',
        'final_adjusted_amount',
        'exchange_image',
        'admin_remarks'
    ];

    // Relationship with Users table
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relationship with Schemes table
    public function scheme()
    {
        return $this->belongsTo(Scheme::class, 'scheme_id');
    }
}