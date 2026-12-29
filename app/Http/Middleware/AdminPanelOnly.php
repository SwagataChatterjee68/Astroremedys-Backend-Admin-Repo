<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Every /admin address needs an admin panel login, so a page whose controller forgets to check is still closed.
 * Only the addresses in PUBLIC_PATHS are open: the login itself, and pages the website and the apps use.
 */
class AdminPanelOnly
{
    private const PUBLIC_PATHS = [
        'admin', 'admin/login', 'admin/login-page', 'admin/loginApi', 'admin/logout', 'admin/no-permission',
        'admin/privacy-policy', 'admin/tnc',
        // AI chat of the website; these check the customer's own login
        'admin/check-user-balance', 'admin/master-chat-page', 'admin/store-master-ai-chat-history', 'admin/ask-master', 'admin/ask-chatgpt',
        'admin/ai-chat-list', 'admin/ai-chat-page', 'admin/ai-chatting-page', 'admin/store-ai-chat-history',
    ];

    private const ADMIN_ROLES = [1, 5]; // admin, demo-admin

    public function handle(Request $request, Closure $next)
    {
        if ($request->is(...self::PUBLIC_PATHS)
            || in_array('cron.secret', (array) $request->route()->middleware(), true) // has its own secret
            || ($request->routeIs('order.invoice') && $request->hasValidSignature(false))) { // customer's own invoice link
            return $next($request);
        }

        $userId = Auth::guard('web')->user()?->id; // id() gives the phone number for some user models
        if ($userId && self::isStaff($userId)) {
            return $next($request);
        }
        if ($userId) {
            Log::warning('Admin panel refused: not an admin or team member', ['userId' => $userId, 'path' => $request->path()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $userId ? 'Only an admin can do this.' : 'Please login to the admin panel.'], $userId ? 403 : 401);
        }

        return $userId ? redirect()->route('no.permission') : redirect('/admin/login');
    }

    /** Admin, demo admin or a current team member. */
    public static function isStaff($userId): bool
    {
        $user = DB::table('users')->where('id', $userId)->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('isDelete')->orWhere('isDelete', 0))->first(['id', 'email']);
        if (!$user) {
            return false;
        }

        // The e-mail is compared too: old team rows point to deleted users, whose id must not give access to anyone else
        return DB::table('user_roles')->where('userId', $user->id)->whereIn('roleId', self::ADMIN_ROLES)->exists()
            || DB::table('teammember')->where('userId', $user->id)->where('email', $user->email)
                ->where(fn ($q) => $q->whereNull('isDelete')->orWhere('isDelete', 0))->exists();
    }
}
