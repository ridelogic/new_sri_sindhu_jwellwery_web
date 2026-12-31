<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * GFC's own, independent customer record — deliberately NOT the Gold
 * Savings Scheme's users table. A GFC customer never needs a Scheme
 * account, and a Scheme customer is never auto-visible here.
 */
class GoldenFamilyCustomer extends Model
{
    protected $table = 'golden_family_customers';

    protected $fillable = [
        'customer_code',
        'customer_name',
        'mobile_number',
        'alternate_mobile',
        'email',
        'address',
        'date_of_birth',
        'gender',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => 'boolean',
        'date_of_birth' => 'date',
    ];

    public function membership()
    {
        return $this->hasOne(GoldenFamilyMember::class, 'golden_family_customer_id');
    }

    public function purchases()
    {
        return $this->hasMany(GoldenFamilyPurchase::class, 'golden_family_customer_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(GoldenFamilyPointsLedger::class, 'golden_family_customer_id');
    }

    public function redemptions()
    {
        return $this->hasMany(GoldenFamilyRedemption::class, 'golden_family_customer_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }

    /**
     * Next sequential customer code (GFC-CUST-000001, ...000002, ...).
     * Callers should generate this inside the same transaction that inserts
     * the customer row, to avoid a race between two simultaneous creations —
     * same convention as GoldenFamilyMember::nextMembershipCode().
     */
    public static function nextCustomerCode(): string
    {
        $lastSeq = self::query()
            ->selectRaw("MAX(CAST(SUBSTRING(customer_code, -6) AS UNSIGNED)) as max_seq")
            ->value('max_seq');

        return 'GFC-CUST-' . str_pad((string) ((int) $lastSeq + 1), 6, '0', STR_PAD_LEFT);
    }
}
