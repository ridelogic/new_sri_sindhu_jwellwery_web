<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentFeeRate extends Model
{
    protected $fillable = [
        'method',
        'fee_percent',
        'gst_percent',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'fee_percent' => 'float',
        'gst_percent' => 'float',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];
}
