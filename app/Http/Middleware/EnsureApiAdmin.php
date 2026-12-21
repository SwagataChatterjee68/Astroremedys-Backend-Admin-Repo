<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Admin-only API access. Must run after `api.auth`, which identifies the caller.
 * Authorisation is decided from the database (user_roles.roleId = 1), never from request input.
 * Demo admins (roleId 5) are intentionally excluded.
 */
class EnsureApiAdmin
{
    public const ADMIN_ROLE_ID = 1;

    public function handle(Request $request, Closure $next)
    {
        $user = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();

        if (!$user || empty($user->id)) {
            return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
        }

        if (!self::isAdmin($user->id)) {
            Log::warning('Admin-only API endpoint refused', ['userId' => $user->id, 'path' => $request->path()]);
            return response()->json(['message' => 'Forbidden', 'status' => 403], 403);
        }

        return $next($request);
    }

    public static function isAdmin($userId): bool
    {
        if (empty($userId)) {
            return false;
        }

        return DB::table('user_roles')
            ->join('users', 'users.id', '=', 'user_roles.userId')
            ->where('user_roles.userId', $userId)
            ->where('user_roles.roleId', self::ADMIN_ROLE_ID)
            ->whereNull('users.deleted_at')
            ->where(function ($q) {
                $q->whereNull('users.isDelete')->orWhere('users.isDelete', 0);
            })
            ->exists();
    }
}
