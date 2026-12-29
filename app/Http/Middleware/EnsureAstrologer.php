<?php

namespace App\Http\Middleware;

use App\Services\AstrologerOnlineNotifier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Needs a logged-in astrologer (app token or website astrologer login).
 * "astrologer:own" also replaces the astrologerId that was sent with the logged-in astrologer's own id.
 */
class EnsureAstrologer
{
    public function handle(Request $request, Closure $next, ?string $own = null)
    {
        [$id] = AstrologerOnlineNotifier::authenticatedAstrologerId($request);
        if (!$id) {
            // Also accepts a token that has just expired, like the other app endpoints
            $user = resolveUserAndToken($request)['user'] ?? null;
            $id = $user ? DB::table('astrologers')->where('userId', $user->id)->where('isDelete', 0)->value('id') : null;
        }
        if (!$id) {
            return response()->json(['status' => 401, 'message' => 'Please login as an astrologer.'], 401);
        }

        $request->attributes->set('astrologer_id', (int) $id);
        if ($own) {
            $request->merge(['astrologerId' => (int) $id]);
        }

        return $next($request);
    }
}
