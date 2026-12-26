<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Admin panel actions on bookings: only for an admin (user_roles.roleId = 1) logged in to the panel.
 * Demo admins, team members, astrologers and customers are refused.
 */
class EnsureAdminPanelLogin
{
    public function handle(Request $request, Closure $next)
    {
        $userId = Auth::guard('web')->user()?->id;
        if ($userId && EnsureApiAdmin::isAdmin($userId)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax() || !$request->isMethod('GET')) {
            return $userId
                ? response()->json(['success' => false, 'message' => 'Only an admin can do this.'], 403)
                : response()->json(['success' => false, 'message' => 'Please login to the admin panel.'], 401);
        }

        return $userId ? redirect()->route('no.permission') : redirect('/admin/login');
    }
}
