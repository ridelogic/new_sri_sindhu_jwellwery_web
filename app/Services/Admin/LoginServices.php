<?php

namespace App\Services\Admin;

use App\Models\Admin;
use Illuminate\Support\Facades\Hash;

class LoginServices
{
    /**
     * Admin login against the local 'admins' table — no outbound call to
     * any remote host, so this works fully offline.
     */
    public function login($email, $password)
    {
        $admin = Admin::where('email', $email)
            ->where('status', 1)
            ->first();

        if (!$admin || !Hash::check($password, $admin->password)) {
            return [
                'status'  => false,
                'message' => 'Invalid credentials'
            ];
        }

        return [
            'status' => true,
            'admin'  => $admin
        ];
    }
}
