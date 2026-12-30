<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchemePayment extends Model
{
    protected $table = 'scheme_payments';

    protected $fillable = [
        'user_scheme_id',
        'user_id',
        'entered_by',
        'entry_remarks',
        'scheme_id',
        'amount',
        'payment_type',
        'payment_mode',
        'calculation_mode',
        'gateway_fee',
        'gateway_gst',
        'total_charged_amount',
        'credited_amount',
        'reconciliation_status',
        'fee_is_estimated',
        'transaction_reference',
        'screenshot_path',
        'idempotency_key',
        'credited_grams',
        'payment_status',
        'verified_status',
        'verified_by',
        'verified_at',
        'verification_remarks',
        'rejected_by',
        'rejected_at',
        'rejection_remarks',
        'previous_payment_id',
        'razorpay_order_id',
        'razorpay_payment_id',
        'paid_at'
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'verified_at' => 'datetime',
        'verified_status' => 'boolean',
        'rejected_at' => 'datetime',
        'fee_is_estimated' => 'boolean',
        'gateway_fee' => 'float',
        'gateway_gst' => 'float',
        'total_charged_amount' => 'float',
        'credited_amount' => 'float',
    ];

     public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scheme()
    {
        return $this->belongsTo(Scheme::class, 'scheme_id');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(Admin::class, 'verified_by');
    }

    public function rejectedBy()
    {
        return $this->belongsTo(Admin::class, 'rejected_by');
    }

    public function enteredBy()
    {
        return $this->belongsTo(Admin::class, 'entered_by');
    }

    public function previousPayment()
    {
        return $this->belongsTo(self::class, 'previous_payment_id');
    }

    public function resubmission()
    {
        return $this->hasOne(self::class, 'previous_payment_id');
    }
}
