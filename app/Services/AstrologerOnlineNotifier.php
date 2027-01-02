<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * Global "{Astrologer} is Now Online!" push to every Customer app (FCM topic, config/astrologer_online.php).
 *
 * Used by ChatRequestController::addChatStatus and CallRequestController::addCallStatus. The astrologers row is
 * updated exactly as before; when the feature is enabled the notifier also:
 *  1. reads the previous chatStatus/callStatus under a row lock (concurrent chat + call toggles are serialised);
 *  2. treats it as "came online" only when, before the update, neither service was Online or Busy and after it
 *     at least one is Online (so Online→Online and Busy→Online after a session never notify);
 *  3. broadcasts only when the request is authenticated as that same astrologer: an astrologer JWT (app) or the
 *     website astrologer session (astroauthcheck). Unauthenticated status updates still work but never broadcast;
 *  4. after commit, claims a per-astrologer cooldown key (Redis SET NX EX on the default connection, which
 *     cache:clear does not flush) and sends ONE push per phone: to the device tokens, or to the FCM topic;
 *  5. never lets a notification problem affect the status update or the API response.
 * Logs never contain tokens or credentials.
 */
class AstrologerOnlineNotifier
{
    /** Test seam: callable(string $topic, array $notification): array{ok: bool, ...}. Null = FCMService::sendToTopic. */
    public static $topicSender = null;

    private const COOLDOWN_KEY = 'astro_online_push:';

    /**
     * A chat or call is over: the astrologer can take the next one. Done here directly; asking our own API over HTTP
     * ties up a second server process and stalls when the server is busy. Never stops the caller.
     */
    public static function markAvailable(Request $request, $astrologerId): void
    {
        try {
            self::updateStatus(new Request(['token' => $request->token]), $astrologerId, [
                'chatStatus' => 'Online', 'chatWaitTime' => null, 'callStatus' => 'Online', 'callWaitTime' => null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Astrologer status reset failed', ['astrologerId' => self::idForLog($astrologerId), 'error' => class_basename($e)]);
        }
    }

    /**
     * @param mixed $astrologerId the raw request value, used for the update exactly as before
     * @param array $status       the same ['chatStatus'|'callStatus' => ..., '*WaitTime' => ...] the controller built
     */
    public static function updateStatus(Request $request, $astrologerId, array $status): void
    {
        if (!config('astrologer_online.enabled', false)) {
            DB::table('astrologers')->where('id', '=', $astrologerId)->update($status);
            self::debug('feature disabled: status updated, no broadcast check', [
                'astrologerId' => self::idForLog($astrologerId),
                'change' => self::statusForLog($status),
            ]);
            return;
        }

        $cameOnline = null;
        $trace = null;
        DB::transaction(function () use ($astrologerId, $status, &$cameOnline, &$trace) {
            $before = DB::table('astrologers')->where('id', '=', $astrologerId)->lockForUpdate()->first(['id', 'chatStatus', 'callStatus']);
            DB::table('astrologers')->where('id', '=', $astrologerId)->update($status);
            $beforeStatus = $before ? ['chatStatus' => $before->chatStatus, 'callStatus' => $before->callStatus] : null;
            $afterStatus = $before ? ['chatStatus' => $status['chatStatus'] ?? $before->chatStatus, 'callStatus' => $status['callStatus'] ?? $before->callStatus] : null;
            if ($before && self::isComingOnline($beforeStatus, $afterStatus)) {
                $cameOnline = (int) $before->id;
            }
            $trace = [
                'astrologerId' => self::idForLog($astrologerId),
                'found' => (bool) $before,
                'before' => $beforeStatus ? self::statusForLog($beforeStatus) : null,
                'after' => $afterStatus ? self::statusForLog($afterStatus) : null,
                'came_online' => (bool) $cameOnline,
            ];
        });
        self::debug('status change evaluated', $trace ?? []);

        if (!$cameOnline) {
            return;
        }
        try {
            [$actorAstrologerId, $via] = self::authenticatedAstrologerId($request);
            self::debug('identity check', [
                'astrologerId' => $cameOnline,
                'auth' => $via,
                'authenticated_astrologer_id' => $actorAstrologerId,
                'matches' => $actorAstrologerId === $cameOnline,
            ]);
            if ($actorAstrologerId !== $cameOnline) {
                Log::warning('Astrologer online broadcast skipped: request not authenticated as this astrologer', [
                    'astrologerId' => $cameOnline,
                    'auth' => $via,
                ]);
                return;
            }
            DB::afterCommit(function () use ($cameOnline, $via) {
                self::broadcast($cameOnline, $via);
            });
        } catch (\Throwable $e) {
            Log::error('Astrologer online broadcast failed before sending', ['astrologerId' => $cameOnline, 'error' => class_basename($e)]);
        }
    }

    /** Before: no service Online or Busy. After: at least one service Online. */
    public static function isComingOnline(array $before, array $after): bool
    {
        $norm = fn($v) => strtolower(trim((string) $v));
        $wasAvailable = false;
        foreach (['chatStatus', 'callStatus'] as $k) {
            if (in_array($norm($before[$k] ?? ''), ['online', 'busy'], true)) {
                $wasAvailable = true;
            }
        }
        $isOnline = $norm($after['chatStatus'] ?? '') === 'online' || $norm($after['callStatus'] ?? '') === 'online';
        return !$wasAvailable && $isOnline;
    }

    /**
     * Astrologer id the request is authenticated as, or null.
     * 1. Bearer JWT (or "token" field) of an astrologer account (Astrologer app).
     * 2. Website astrologer panel: the PHP session that holds the astrologer's JWT (astroauthcheck), only when the
     *    request carries that session cookie (no session is started for app requests).
     * @return array{0: ?int, 1: string}
     */
    public static function authenticatedAstrologerId(Request $request): array
    {
        $token = $request->bearerToken();
        if (!$token && is_string($request->input('token')) && $request->input('token') !== '') {
            $token = $request->input('token');
        }
        if ($token) {
            try {
                $user = \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->authenticate();
                if ($user) {
                    $id = DB::table('astrologers')->where('userId', $user->id)->where('isDelete', 0)->value('id');
                    return [$id ? (int) $id : null, $id ? 'jwt' : 'jwt_not_astrologer'];
                }
            } catch (\Throwable $e) {
                return [null, 'jwt_invalid'];
            }
            return [null, 'jwt_invalid'];
        }

        $sessionCookie = ini_get('session.name') ?: 'PHPSESSID';
        if ($request->cookies->has($sessionCookie) && function_exists('astroauthcheck')) {
            try {
                $user = astroauthcheck();
                if ($user && !empty($user->astrologerId)) {
                    return [(int) $user->astrologerId, 'web_session'];
                }
            } catch (\Throwable $e) {
                // fall through
            }
            return [null, 'web_session_invalid'];
        }
        return [null, 'none'];
    }

    /** Cooldown claim + one topic message. Called after commit. */
    public static function broadcast(int $astrologerId, string $via = 'n/a'): void
    {
        $key = self::COOLDOWN_KEY . $astrologerId;
        $claimed = false;
        try {
            $astro = DB::table('astrologers')->where('id', $astrologerId)
                ->first(['id', 'name', 'displayName', 'profileImage', 'chatStatus', 'callStatus', 'isActive', 'isDelete', 'isVerified']);
            if (!$astro || (int) $astro->isDelete !== 0 || (int) $astro->isActive !== 1 || (int) $astro->isVerified !== 1) {
                Log::warning('Astrologer online broadcast skipped: astrologer not active/verified', ['astrologerId' => $astrologerId]);
                return;
            }

            $cooldown = max(60, (int) config('astrologer_online.cooldown_minutes', 30) * 60);
            if (!self::claim($key, $cooldown)) {
                self::debug('cooldown refused', ['astrologerId' => $astrologerId, 'key' => $key, 'remaining_seconds' => self::ttl($key)]);
                Log::log(self::successLevel(), 'Astrologer online broadcast skipped: cooldown', ['astrologerId' => $astrologerId]);
                return;
            }
            $claimed = true;
            self::debug('cooldown claimed', ['astrologerId' => $astrologerId, 'key' => $key, 'ttl_seconds' => $cooldown]);

            $name = trim((string) ($astro->displayName ?? '')) ?: (trim((string) ($astro->name ?? '')) ?: 'Astrologer');
            $notification = [
                'title' => "{$name} is Now Online!",
                'body' => [
                    'notificationType' => (int) config('astrologer_online.notification_type', 41),
                    'event' => 'astrologer_online',
                    'astrologerId' => (int) $astro->id,
                    'astrologerName' => $name,
                    'profileImage' => $astro->profileImage,
                    'chatStatus' => $astro->chatStatus,
                    'callStatus' => $astro->callStatus,
                    'description' => "{$name} is now available for consultation. Connect now!",
                ],
                'android_channel_id' => config('astrologer_online.android_channel', 'high_importance_notifications'),
                'android_sound' => config('astrologer_online.android_sound', 'default'),
                'apns_sound' => config('astrologer_online.apns_sound', 'default'),
            ];
            $topic = (string) config('astrologer_online.topic', 'astrologer_online');

            self::debug('sending topic message', [
                'astrologerId' => $astrologerId,
                'topic' => $topic,
                'notificationType' => $notification['body']['notificationType'],
                'event' => $notification['body']['event'],
                'android_channel' => $notification['android_channel_id'],
                'title' => $notification['title'],
            ]);
            $result = self::deliver($topic, $notification, $astrologerId);
            self::debug('FCM response', [
                'astrologerId' => $astrologerId,
                'topic' => $topic,
                'ok' => !empty($result['ok']),
                'http_status' => $result['http_status'] ?? null,
                'message_id' => $result['message_id'] ?? null,
                'error_code' => $result['error_code'] ?? null,
                'error_message' => $result['error_message'] ?? null,
            ]);

            if (!empty($result['ok'])) {
                Log::log(self::successLevel(), 'Astrologer online broadcast sent', [
                    'astrologerId' => $astrologerId,
                    'topic' => $topic,
                    'message_id' => $result['message_id'] ?? null,
                    'auth' => $via,
                ]);
                return;
            }
            self::release($key); // a later genuine transition may retry
            Log::warning('Astrologer online broadcast failed', [
                'astrologerId' => $astrologerId,
                'topic' => $topic,
                'http_status' => $result['http_status'] ?? null,
                'error_code' => $result['error_code'] ?? null,
                'error_message' => $result['error_message'] ?? null,
            ]);
            self::debug('cooldown released after failed send', ['astrologerId' => $astrologerId, 'key' => $key]);
        } catch (\Throwable $e) {
            if ($claimed) {
                self::release($key);
            }
            Log::error('Astrologer online broadcast failed', ['astrologerId' => $astrologerId, 'error' => class_basename($e)]);
        }
    }

    /**
     * "{Astrologer} is Live Now!" push to every Customer app (same FCM topic as the online push, notificationType 42).
     * Called by LiveAstroController after the live session row is saved and ownership is verified.
     * Own cooldown key, so going online and going live are independent. Never throws.
     */
    public static function broadcastLive(int $astrologerId, ?string $channelName = null): void
    {
        if (!config('astrologer_online.live_enabled', false)) {
            return;
        }
        $key = 'astro_live_push:' . $astrologerId;
        $claimed = false;
        try {
            $astro = DB::table('astrologers')->where('id', $astrologerId)
                ->first(['id', 'name', 'displayName', 'profileImage', 'isActive', 'isDelete', 'isVerified']);
            if (!$astro || (int) $astro->isDelete !== 0 || (int) $astro->isActive !== 1 || (int) $astro->isVerified !== 1) {
                Log::warning('Astrologer live broadcast skipped: astrologer not active/verified', ['astrologerId' => $astrologerId]);
                return;
            }

            $cooldown = max(60, (int) config('astrologer_online.live_cooldown_minutes', 10) * 60);
            if (!self::claim($key, $cooldown)) {
                Log::log(self::successLevel(), 'Astrologer live broadcast skipped: cooldown', ['astrologerId' => $astrologerId]);
                return;
            }
            $claimed = true;

            $name = trim((string) ($astro->displayName ?? '')) ?: (trim((string) ($astro->name ?? '')) ?: 'Astrologer');
            $notification = [
                'title' => "{$name} is Live Now!",
                'body' => [
                    'notificationType' => (int) config('astrologer_online.live_notification_type', 42),
                    'event' => 'astrologer_live',
                    'astrologerId' => (int) $astro->id,
                    'astrologerName' => $name,
                    'profileImage' => $astro->profileImage,
                    'channelName' => $channelName,
                    'description' => "{$name} has started a live session. Join now!",
                ],
                'android_channel_id' => config('astrologer_online.android_channel', 'high_importance_notifications'),
                'android_sound' => config('astrologer_online.android_sound', 'default'),
                'apns_sound' => config('astrologer_online.apns_sound', 'default'),
            ];
            $topic = (string) config('astrologer_online.topic', 'astrologer_online');

            $result = self::deliver($topic, $notification, $astrologerId);

            if (!empty($result['ok'])) {
                Log::log(self::successLevel(), 'Astrologer live broadcast sent', [
                    'astrologerId' => $astrologerId,
                    'topic' => $topic,
                    'message_id' => $result['message_id'] ?? null,
                ]);
                return;
            }
            self::release($key);
            Log::warning('Astrologer live broadcast failed', [
                'astrologerId' => $astrologerId,
                'topic' => $topic,
                'http_status' => $result['http_status'] ?? null,
                'error_code' => $result['error_code'] ?? null,
                'error_message' => $result['error_message'] ?? null,
            ]);
        } catch (\Throwable $e) {
            if ($claimed) {
                self::release($key);
            }
            Log::error('Astrologer live broadcast failed', ['astrologerId' => $astrologerId, 'error' => class_basename($e)]);
        }
    }

    /**
     * One push per phone. The Customer app is subscribed to the topic AND has a device token, so sending both ways
     * showed the same notification twice: use the device tokens, or the topic when device_fanout is off.
     */
    private static function deliver(string $topic, array $notification, int $astrologerId): array
    {
        if (config('astrologer_online.device_fanout', true)) {
            self::fanoutToCustomerDevices($notification, $astrologerId);
            return ['ok' => true];
        }
        return self::$topicSender
            ? call_user_func(self::$topicSender, $topic, $notification)
            : \App\Services\FCMService::sendToTopic($topic, $notification);
    }

    /** Test seam: callable(Collection $devices, array $notification). Null = FCMService::send. */
    public static $deviceSender = null;

    /**
     * Deliver the push straight to every active Customer device token (the same way call/chat pushes reach them).
     * Runs after the HTTP response is sent, so the astrologer's toggle / Go Live stays fast. Never throws.
     */
    private static function fanoutToCustomerDevices(array $notification, int $astrologerId): void
    {
        if (!config('astrologer_online.device_fanout', true)) {
            return;
        }
        $job = function () use ($notification, $astrologerId) {
            try {
                $astrologerUserIds = DB::table('astrologers')->pluck('userId');
                $devices = DB::table('user_device_details')
                    ->join('user_roles', 'user_roles.userId', '=', 'user_device_details.userId')
                    ->where('user_roles.roleId', 3)
                    ->where('user_device_details.isActive', 1)
                    ->whereNotNull('user_device_details.fcmToken')
                    ->where('user_device_details.fcmToken', '!=', '')
                    ->whereNotIn('user_device_details.userId', $astrologerUserIds)
                    ->select('user_device_details.fcmToken', 'user_device_details.isActive')
                    ->get()
                    ->unique('fcmToken')
                    ->values();
                foreach ($devices->chunk(100) as $chunk) {
                    self::$deviceSender
                        ? call_user_func(self::$deviceSender, $chunk, $notification)
                        : \App\Services\FCMService::send($chunk, $notification);
                }
                Log::log(self::successLevel(), 'Astrologer push sent to customer devices', [
                    'astrologerId' => $astrologerId,
                    'event' => $notification['body']['event'] ?? null,
                    'devices' => $devices->count(),
                ]);
            } catch (\Throwable $e) {
                Log::error('Astrologer push to customer devices failed', ['astrologerId' => $astrologerId, 'error' => class_basename($e)]);
            }
        };
        if (app()->runningInConsole() || self::$deviceSender) {
            $job(); // CLI (scheduler/tests): nothing to wait for
        } else {
            app()->terminating($job); // after the response has been sent (PHP-FPM)
        }
    }

    private static function claim(string $key, int $ttl): bool
    {
        try {
            return (bool) Redis::connection('default')->set($key, 1, 'EX', $ttl, 'NX');
        } catch (\Throwable $e) {
            Log::warning('Astrologer online broadcast: Redis unavailable, using file store for cooldown', ['error' => class_basename($e)]);
            // Not the default store: the website runs cache:clear on many pages, which would end the cooldown early.
            return \Illuminate\Support\Facades\Cache::store('notification_cooldown')->add($key, 1, $ttl);
        }
    }

    private static function release(string $key): void
    {
        try {
            Redis::connection('default')->del($key);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Cache::store('notification_cooldown')->forget($key);
        }
    }

    private static function ttl(string $key): ?int
    {
        try {
            return (int) Redis::connection('default')->ttl($key);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Diagnostic trace (config astrologer_online.debug_log), at "warning" so it is kept with LOG_LEVEL=warning.
     * Callers pass only ids, statuses, auth method names, topic, HTTP status and FCM error codes: never JWTs,
     * device tokens, credentials or OAuth tokens. Never throws.
     */
    private static function debug(string $message, array $context): void
    {
        try {
            if (config('astrologer_online.debug_log', false)) {
                Log::warning('[astro-online debug] ' . $message, $context);
            }
        } catch (\Throwable $e) {
            // logging must never affect the status update
        }
    }

    /** Request value as logged: integer id when numeric, otherwise a short marker (never echo arbitrary input). */
    private static function idForLog($value)
    {
        return is_numeric($value) ? (int) $value : ($value === null || $value === '' ? null : 'non-numeric');
    }

    /** Only the status fields, each cut to 20 characters. */
    private static function statusForLog(array $status): array
    {
        $out = [];
        foreach (['chatStatus', 'callStatus', 'chatWaitTime', 'callWaitTime'] as $k) {
            if (array_key_exists($k, $status)) {
                $out[$k] = $status[$k] === null ? null : (is_scalar($status[$k]) ? mb_substr((string) $status[$k], 0, 20) : 'non-scalar');
            }
        }
        return $out;
    }

    private static function successLevel(): string
    {
        $level = strtolower((string) config('astrologer_online.success_log_level', 'info'));
        return in_array($level, ['debug', 'info', 'notice', 'warning', 'error'], true) ? $level : 'info';
    }
}
