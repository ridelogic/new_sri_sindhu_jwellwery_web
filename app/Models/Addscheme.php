<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Addscheme extends Model
{
    use HasFactory;

    protected $table = 'schemes'; // your DB table

    protected $fillable = [
        'plan_name',
        'scheme_type',
        'exchange_type',
        'min_amount',
        'max_amount',
        'min_gold',
        'max_gold',
        'saving_frequency',
        'plan_tenure',
        'plan_tenure_unit',
        'max_tenure',
        'bonus_applicable',
        'bonus_type',
        'bonus_value',
        'gift_description',
        'output_type',
        'early_exit_allowed',
        'lock_in_period',
        'plan_status',
    ];


}
