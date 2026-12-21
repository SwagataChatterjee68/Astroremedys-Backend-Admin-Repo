<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Protects cron-style endpoints. Allowed when called from the server itself
 * or when the request carries the CRON_SECRET (?key=... or X-Cron-Key header).
 */
class CronSecret
{
    public function handle(Request $request, Closure $next)
    {
        $secret = (string) env('CRON_SECRET');
        $given = (string) ($request->header('X-Cron-Key') ?: $request->query('key'));

        $local = in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && !$request->hasHeader('X-Forwarded-For');

        if ($local || ($secret !== '' && hash_equals($secret, $given))) {
            return $next($request);
        }

        abort(403);
    }
}
