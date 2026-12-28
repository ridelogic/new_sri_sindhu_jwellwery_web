<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SchemePayment;

class WalletTransaction extends Model
{
    protected $fillable = [
        'user_id',
        'scheme_payment_id',
        'metal_type',
        'grams',
        'type',
        'remarks'
    ];
     public function schemePayment()
    {
        return $this->belongsTo(SchemePayment::class, 'scheme_payment_id');
    }
}