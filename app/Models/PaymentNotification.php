<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentNotification extends Model
{
    protected $fillable = [
        'scheme_payment_id',
        'user_id',
        'user_scheme_id',
        'scheme_id',
        'customer_name',
        'customer_mobile',
        'plan_name',
        'amount',
        'gateway_fee',
        'gateway_gst',
        'credited_amount',
        'credited_grams',
        'payment_reference',
        'paid_at',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'read_at' => 'datetime',
        'is_read' => 'boolean',
        'amount' => 'decimal:2',
        'gateway_fee' => 'decimal:2',
        'gateway_gst' => 'decimal:2',
        'credited_amount' => 'decimal:2',
        'credited_grams' => 'decimal:6',
    ];
}
