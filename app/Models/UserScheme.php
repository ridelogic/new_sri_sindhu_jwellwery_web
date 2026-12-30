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
        if (strtolower(optional($this->scheme)->plan_tenure_unit ?? '') === 'unlimited') {
            return 'Unlimited';
        }

        $date = $this->maturityCarbonDate();

        return $date ? $date->format('d M Y') : null;
    }

    /**
     * The actual calendar date this membership matures on (joined_at +
     * scheme->max_tenure, in plan_tenure_unit units), or null if it can't be
     * computed (no join date, no scheme, an Unlimited-duration scheme, or an
     * unrecognised unit). This is the one place that date is computed, so
     * display (maturity_date above) and enforcement (isMatured() below)
     * never disagree with each other.
     */
    private function maturityCarbonDate(): ?Carbon
    {
        if (!$this->joined_at || !$this->scheme || !$this->scheme->max_tenure) {
            return null;
        }

        if (strtolower($this->scheme->plan_tenure_unit) === 'unlimited') {
            return null;
        }

        $date = Carbon::parse($this->joined_at)->copy();

        switch (strtolower($this->scheme->plan_tenure_unit)) {
            case 'months':
                return $date->addMonths($this->scheme->max_tenure);
            case 'weeks':
                return $date->addWeeks($this->scheme->max_tenure);
            case 'days':
                return $date->addDays($this->scheme->max_tenure);
            default:
                return null;
        }
    }

    /**
     * Whether this membership has reached its actual configured maturity
     * date. Never based on how many payments have been made — a customer
     * can make any number of payments before maturity, so installment count
     * must never be used as a proxy for "has this scheme matured".
     */
    public function isMatured(): bool
    {
        $maturityDate = $this->maturityCarbonDate();
        return $maturityDate !== null && now()->greaterThanOrEqualTo($maturityDate);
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
        // Always a decimal string (never a bare JSON number) — the Android
        // client's ResponseGetMySavedsScheme.Data.total_grams_saved field is
        // a non-null String, and sum() returns a plain PHP int(0), not a
        // string, when there are no matching wallet_transactions rows,
        // which Gson cannot deserialize into a String and throws on.
        $sum = WalletTransaction::whereIn(
            'scheme_payment_id',
            $this->payments()->pluck('id')
        )->sum('grams');

        return number_format((float) $sum, 6, '.', '');
    }
}
