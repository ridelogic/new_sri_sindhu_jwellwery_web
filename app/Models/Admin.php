<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    protected $table = 'admins';

    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'role'
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    protected $hidden = [
        'password'
    ];
}
