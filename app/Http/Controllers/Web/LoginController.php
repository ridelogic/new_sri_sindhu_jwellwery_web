<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Admin\LoginServices;

class LoginController extends Controller
{
    protected $loginService;

    public function __construct(LoginServices $loginService)
    {
        $this->loginService = $loginService;
    }

    /**
     * Show login page
     */
    public function showLogin()
    {
        // If already logged in → redirect to admin dashboard
        if (session()->has('admin_logged_in')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    /**
     * Handle login form submission
     */
    public function doLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $result = $this->loginService->login(
            $request->email,
            $request->password
        );

        if (!$result['status']) {
            return back()->with('error', $result['message']);
        }

        $admin = $result['admin'];

        // Regenerate the session ID on login to prevent session fixation.
        $request->session()->regenerate();

        // Store admin session
        session([
            'admin_logged_in' => true,
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role,
            ]
        ]);

        return redirect()->route('admin.dashboard');
    }

    /**
     * Logout admin
     */
    public function logout(Request $request)
    {
        // Destroy all session data
        $request->session()->invalidate();

        // Regenerate CSRF + session ID
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('success', 'Logged out successfully');
    }



}
