<?php

namespace App\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * How many requests one visitor may send per minute. A logged-in user is counted by account, others by IP address.
 * Many phones can share one mobile-network address, so the limits per address are kept generous.
 */
class RequestLimits
{
    private const API = 300;
    private const API_CALL_STATUS = 600;
    private const SITE = 600;

    /** Costly or sensitive actions (not page views): name => [requests per minute, addresses]. They count on top of the general limit. */
    private const SENSITIVE = [
        'login' => [20, ['api/loginAppAstrologer', 'verifyOTL', 'verifyOTLAstro', 'userSignUp', 'astrologer/registration', 'delete-account/*', 'admin/changePassword']],
        'ai' => [20, ['api/ask-chatgpt', 'api/ask-master', 'api/master-ai-response', 'admin/ask-chatgpt', 'admin/ask-master']],
        'payment' => [20, ['api/createRazorpayOrder*', 'api/addpayment', 'api/purchaseReport', 'api/placedPujaOrder', 'api/userOrder/add',
            'api/bookConsultation', 'buy-match-report-pdf', 'buy-single-kundali-pdf', 'order-report-plan', 'userPujaOrder/add']],
        'upload' => [30, ['api/files/upload']],
        'message' => [5, ['savecontactUS', 'astrologer/savecontactUS']],
    ];

    /** @return Limit[] */
    public static function api(Request $request): array
    {
        $callStatus = $request->is('api/callRequest/*', 'api/generateRtcToken', 'api/getIncomingScheduledCalls', 'api/addCallStatus', 'api/addStatus');

        return self::limits($request, $callStatus ? 'api-call' : 'api', $callStatus ? self::API_CALL_STATUS : self::API);
    }

    /** Website and admin panel. @return Limit[] */
    public static function site(Request $request): array
    {
        $limits = self::limits($request, 'site', self::SITE);
        if ($request->isMethod('POST') && $request->is('admin/loginApi', 'admin/login')) {
            $email = is_string($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : '';
            $limits[] = self::limit(5, 'admin-login|' . sha1($email) . '|' . $request->ip());
            $limits[] = self::limit(20, 'admin-login|' . $request->ip());
        }

        return $limits;
    }

    private static function limits(Request $request, string $name, int $perMinute): array
    {
        $who = self::visitor($request);
        $limits = [self::limit($perMinute, "$name|$who")];
        if (!$request->isMethod('GET')) {
            foreach (self::SENSITIVE as $group => [$max, $paths]) {
                if ($request->is(...$paths)) {
                    $limits[] = self::limit($max, "$group|$who");
                }
            }
        }

        return $limits;
    }

    private static function limit(int $perMinute, string $key): Limit
    {
        return Limit::perMinute($perMinute)->by($key)->response(function (Request $request, array $headers) {
            $message = 'Too many requests. Please wait a minute and try again.';
            if ($request->is('api/*') || $request->expectsJson() || !$request->isMethod('GET')) {
                return response()->json(['status' => 429, 'success' => false, 'message' => $message, 'error' => ['password' => [$message]]], 429, $headers);
            }

            return response($message, 429, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
        });
    }

    /** Only a verified login counts as an account: a made-up token or user id must not give a fresh limit. */
    private static function visitor(Request $request): string
    {
        try {
            $id = $request->is('api/*')
                ? ($request->bearerToken() ? Auth::guard('api')->payload()->get('sub') : null)
                : ($request->hasSession() ? Auth::guard('web')->user()?->id : null);
        } catch (\Throwable) {
            $id = null;
        }

        return $id ? 'user:' . $id : 'ip:' . $request->ip();
    }
}
