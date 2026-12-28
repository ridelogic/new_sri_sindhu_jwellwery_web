<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerManagementController extends Controller
{
    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'mobile_no' => 'required|digits:10',
            'email' => 'nullable|email|max:150|unique:users,email',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'landmark' => 'nullable|string|max:150',
        ]);

        $existing = User::where('mobile_no', $request->mobile_no)->first();

        if ($existing) {
            return redirect()
                ->route('admin.customers.enroll.form', ['user_id' => $existing->id])
                ->with('info', 'A customer with this mobile number already exists: ' . trim($existing->first_name . ' ' . $existing->last_name) . '. Showing their existing account.');
        }

        try {
            $user = User::create([
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'mobile_no' => $request->mobile_no,
                'email' => $request->email,
                'address' => $request->address,
                'city' => $request->city,
                'state' => $request->state,
                'landmark' => $request->landmark,
                'verified_status' => 1,
                'user_status' => 1,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Race condition: another request created this mobile number
            // between our check above and this insert.
            $existing = User::where('mobile_no', $request->mobile_no)->first();
            if ($existing) {
                return redirect()
                    ->route('admin.customers.enroll.form', ['user_id' => $existing->id])
                    ->with('info', 'A customer with this mobile number already exists. Showing their existing account.');
            }
            throw $e;
        }

        return redirect()
            ->route('admin.customers.enroll.form', ['user_id' => $user->id])
            ->with('success', 'Customer created successfully. You can enroll them in a scheme now, or do it later from the Customer List.');
    }
}
