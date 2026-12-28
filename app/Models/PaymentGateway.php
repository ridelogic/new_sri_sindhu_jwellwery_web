<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentGateway extends Model
{
    protected $fillable = [
        'gateway_name',
        'payment_method',
        'test_key',
        'test_secret',
        'live_key',
        'live_secret',
        'is_default',
        'status'
    ];
}
