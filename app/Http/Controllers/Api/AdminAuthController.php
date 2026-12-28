<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Admin;
use GrahamCampbell\ResultType\Success;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends ApiController
{
     public function login(Request $request)
    {
         $validator = \Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'Error',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
                'data' => (object)[]
            ], 422);
        }
        $admin = Admin::where('email', $request->email)
            ->where('status', 1)
            ->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        return response()->json([
            'status' => true,
            'message' => 'Admin login successful',
            'admin' => $admin
        ]);
    }
}
