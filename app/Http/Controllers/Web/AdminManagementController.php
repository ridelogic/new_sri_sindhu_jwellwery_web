<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminManagementController extends Controller
{
    public function index()
    {
        $admins = Admin::orderBy('created_at', 'desc')->get();

        return view('admin.admin-management', compact('admins'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:admins,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,super_admin',
        ]);

        Admin::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'status' => 1,
        ]);

        return back()->with('success', 'Admin account created successfully.');
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|boolean',
        ]);

        $admin = Admin::findOrFail($id);

        // An admin cannot deactivate their own currently logged-in account.
        if ((int) $admin->id === (int) session('admin.id') && !$request->status) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $admin->update(['status' => $request->status]);

        return back()->with('success', 'Admin status updated successfully.');
    }
}
