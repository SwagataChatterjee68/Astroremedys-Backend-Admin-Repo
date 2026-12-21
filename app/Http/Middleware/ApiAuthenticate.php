<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Requires a verified identity: a valid JWT bearer token (mobile apps) or a
 * logged-in website session (customer / astrologer / admin). Never trusts
 * ids sent in the request body.
 */
class ApiAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        $auth = resolveUserAndToken($request);

        if ($auth['status'] ?? false) {
            if ($auth['user']) {
                Auth::guard('api')->setUser($auth['user']);
                Auth::setUser($auth['user']);
            }
            $request->attributes->set('authenticated_user', $auth['user']);
        } else {
            // Allow KundaliMatching endpoints to proceed as guest if user token is absent/expired
            if ($request->is('*KundaliMatching*') || $request->is('*kundalimatching*')) {
                return $next($request);
            }
            return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
        }

        return $next($request);
    }
}
