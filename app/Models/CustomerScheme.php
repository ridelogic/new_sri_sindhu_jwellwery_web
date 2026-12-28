<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Scheme;
use Carbon\Carbon;


class CustomerScheme extends Model
{
    protected $table = 'user_schemes';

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
        'joined_at',
    ];
     public function scheme()
    {
        return $this->belongsTo(Scheme::class, 'scheme_id', 'id');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function getMaturityDateAttribute()
    {
        if (!$this->joined_at || !$this->scheme || !$this->scheme->max_tenure) {
            return null;
        }

        if (strtolower($this->scheme->plan_tenure_unit) === 'unlimited') {
            return 'Unlimited';
        }

        $date = Carbon::parse($this->joined_at)->copy();

        switch (strtolower($this->scheme->plan_tenure_unit)) {

            case 'months':
                return $date->addMonths($this->scheme->max_tenure)->format('d-m-Y');

            case 'weeks':
                return $date->addWeeks($this->scheme->max_tenure)->format('d-m-Y');

            case 'days':
                return $date->addDays($this->scheme->max_tenure)->format('d-m-Y');

            default:
                return null;
        }
    }
}
