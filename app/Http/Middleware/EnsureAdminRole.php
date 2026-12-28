<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdminRole
{
    /**
     * Gate a route to a specific admin role. A super_admin always passes,
     * regardless of which role is required, since super_admin has every
     * permission an admin has plus the restricted actions.
     */
    public function handle(Request $request, Closure $next, string $role)
    {
        $actualRole = session('admin.role', 'admin');

        if ($actualRole === 'super_admin') {
            return $next($request);
        }

        if ($actualRole !== $role) {
            abort(403, 'You do not have permission to access this page.');
        }

        return $next($request);
    }
}
