<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * Applied only to the new Golden Family Club customer routes — every other
 * existing API route is unchanged and still trusts a plain user_id in the
 * request body (pre-existing, out of scope). Resolves the real, verified
 * customer from a bearer token issued at the existing OTP-verify step
 * (UserAuthController::verifyOtp()), never from any client-supplied
 * user_id/customer_id/membership_id — the whole point of this middleware is
 * that a GFC endpoint can no longer be pointed at someone else's account by
 * changing a request parameter.
 */
class AuthenticateCustomerToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'status' => 0,
                'message' => 'Authentication required. Please log in again.',
            ], 401);
        }

        $user = User::where('api_token', $token)->first();

        if (!$user) {
            return response()->json([
                'status' => 0,
                'message' => 'Session expired or invalid. Please log in again.',
            ], 401);
        }

        if ($user->isBlocked()) {
            return response()->json([
                'status' => 0,
                'message' => 'This customer account is blocked. Please contact support.',
            ], 403);
        }

        // Available to controllers as $request->attributes->get('authenticated_user').
        // Not request->merge('user_id', ...): that would silently shadow a
        // client-supplied user_id field instead of making the authenticated
        // identity visibly distinct from anything the client sent.
        $request->attributes->set('authenticated_user', $user);

        return $next($request);
    }
}
