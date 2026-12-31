<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'mobile_no',
        'device_token',
        'otp',
        'api_token',
        'verified_status',
        'user_status',
        'pan_image',
        'aadhar_front_image',
        'aadhar_back_image',
        'address',
        'city',
        'state',
        'landmark',
        'dob',
        'nominee_name',
        'nominee_phone',
        'nominee_address',
        'nominee_relation',
        'nominee_dob',
        'nominee_pan_image',
        'nominee_aadhar_front',
        'nominee_aadhar_back_image',
        'profile_image'
    ];

    protected $hidden = ['otp', 'api_token'];

    public static function requiredProfileFields()
    {
        return [
            'first_name',
            'last_name',
            'email',
            'mobile_no',
            'dob',
            'address',
            'city',
            'state',
            'landmark',
            'profile_image',
            'pan_image',
            'aadhar_front_image',
            'aadhar_back_image',
        ];
    }

    public static function requiredNomineeFields()
    {
        return [
            'nominee_name',
            'nominee_phone',
            'nominee_address',
            'nominee_relation',
            'nominee_dob',
            'nominee_pan_image',
            'nominee_aadhar_front',
            'nominee_aadhar_back_image',
        ];
    }
    public function wallet()
    {
        return $this->hasOne(UserWallet::class, 'user_id');
    }

    /**
     * Single source of truth for the "blocked customer" rule: user_status
     * defaults to 1 (active) and is flipped to 0 by an admin via
     * UserReportController::updateStatus(). Anything other than 1 (0, or an
     * unexpected null) is treated as blocked, so transaction entry points
     * fail closed rather than open.
     */
    public function isBlocked(): bool
    {
        return (int) $this->user_status !== 1;
    }
}
