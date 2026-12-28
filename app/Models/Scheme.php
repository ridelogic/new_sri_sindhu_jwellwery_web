<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Scheme extends Model
{
    protected $table = 'schemes';

    protected $fillable = [
        'plan_name',
        'plan_tenure_unit',
        'max_tenure',
        'min_amount',
        'max_amount',
        'bonus_applicable',
        'bonus_type',
        'bonus_value',
        'early_exit_allowed',
        'lock_in_period',
        'plan_status',
    ];
}
