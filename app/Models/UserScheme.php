<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SchemePayment;
use App\Models\WalletTransaction;
use Carbon\Carbon;

class UserScheme extends Model
{
    protected $table = 'user_schemes';
    protected $appends = ['maturity_date','total_grams_saved'];

    protected $fillable = [
        'user_id',
        'scheme_id',
        'join_amount',
        'saving_frequency',
        'plan_tenure',
        'plan_tenure_unit',
        'total_paid',
        'installments_paid',
        'status',
        'exchange_status',
        'joined_at',
        'admin_remarks'
    ];

    // Relation with Scheme
    public function scheme()
    {
        return $this->belongsTo(Scheme::class, 'scheme_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getMaturityDateAttribute()
    {
        if (!$this->joined_at || !$this->scheme || !$this->scheme->max_tenure) {
            return null;
        }

        if (strtolower($this->scheme->plan_tenure_unit) === 'unlimited') {
            return 'Unlimited';
        }

        $date = \Carbon\Carbon::parse($this->joined_at)->copy();

        switch (strtolower($this->scheme->plan_tenure_unit)) {

            case 'months':
                return $date->addMonths($this->scheme->max_tenure)->format('d M Y');

            case 'weeks':
                return $date->addWeeks($this->scheme->max_tenure)->format('d M Y');

            case 'days':
                return $date->addDays($this->scheme->max_tenure)->format('d M Y');

            default:
                return null;
        }
    }
    public function getJoinedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('d M Y');
    }
    public function payments()
    {
        return $this->hasMany(SchemePayment::class, 'user_scheme_id');
    }
    public function getTotalGramsSavedAttribute()
    {
        return WalletTransaction::whereIn(
            'scheme_payment_id',
            $this->payments()->pluck('id')
        )->sum('grams');
    }
}
