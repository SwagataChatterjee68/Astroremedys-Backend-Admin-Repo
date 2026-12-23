<?php

namespace App\Services;

use App\Services\FCMService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sends silent data-only FCM lifecycle events so Customer and Astrologer apps stay
 * synchronized without triggering duplicate ringing/incoming-call notifications.
 */
class CallEventNotifier
{
    /** Test seam: callable(object $devices, array $payload): void */
    public static $sender = null;

    public static function notifyCustomerAccepted(object $call, ?string $customerToken, ?object $astrologer = null): void
    {
        $devices = self::customerDevices((int) $call->userId);
        if ($devices->isEmpty()) {
            return;
        }

        $callType = (int) $call->call_type === 11 ? 'video' : 'audio';
        $startedAt = !empty($call->call_started_at)
            ? \Carbon\Carbon::parse($call->call_started_at)->toIso8601String()
            : now()->toIso8601String();

        self::dispatch($devices, [
            'title' => 'Call accepted',
            'description' => 'Call connected',
            'data_only' => true,
            'ttl_seconds' => 60,
            'body' => [
                'event' => 'call.accepted',
                'notificationType' => 1,
                'callId' => (int) $call->id,
                'callRequestId' => (int) $call->id,
                'requestId' => (int) $call->id,
                'callStatus' => (string) $call->callStatus,
                'requestType' => $callType,
                'call_type' => (int) $call->call_type,
                'call_method' => (string) ($call->call_method ?? 'agora'),
                'channelName' => (string) ($call->channelName ?? ''),
                'token' => $customerToken,
                'customerId' => (int) $call->userId,
                'astrologerId' => (int) $call->astrologerId,
                'astrologerName' => $astrologer->name ?? 'Astrologer',
                'callStartedAt' => $startedAt,
                'serverTime' => now()->toIso8601String(),
                'call_duration' => (int) ($call->call_duration ?? 0),
                'description' => 'Call accepted',
            ],
        ]);
    }

    public static function notifyCustomerRejected(object $call): void
    {
        $devices = self::customerDevices((int) $call->userId);
        if ($devices->isEmpty()) {
            return;
        }

        self::dispatch($devices, [
            'title' => 'Call rejected',
            'description' => 'Astrologer is unavailable right now.',
            'data_only' => true,
            'ttl_seconds' => 60,
            'body' => [
                'event' => 'call.rejected',
                'notificationType' => 8,
                'callId' => (int) $call->id,
                'callStatus' => 'Rejected',
                'terminationReason' => 'rejected',
                'endedBy' => 'astrologer',
                'requestType' => (int) $call->call_type === 11 ? 'video' : 'audio',
                'call_type' => (int) $call->call_type,
                'serverTime' => now()->toIso8601String(),
                'description' => 'Call request was rejected.',
            ],
        ]);
    }

    public static function notifyAstrologerAccepted(object $call): void
    {
        $devices = self::astrologerDevices((int) $call->astrologerId);
        if ($devices->isEmpty()) {
            return;
        }

        self::dispatch($devices, [
            'title' => 'Call accepted',
            'description' => 'Call accepted',
            'data_only' => true,
            'ttl_seconds' => 30,
            'body' => [
                'event' => 'call.accepted',
                'notificationType' => 8,
                'callId' => (int) $call->id,
                'callRequestId' => (int) $call->id,
                'requestId' => (int) $call->id,
                'callStatus' => 'Accepted',
                'requestType' => (int) $call->call_type === 11 ? 'video' : 'audio',
                'call_type' => (int) $call->call_type,
                'serverTime' => now()->toIso8601String(),
                'description' => 'Call accepted',
            ],
        ]);
    }

    public static function notifyAstrologerCancelled(object $call): void
    {
        $devices = self::astrologerDevices((int) $call->astrologerId);
        if ($devices->isEmpty()) {
            return;
        }

        self::dispatch($devices, [
            'title' => 'Call cancelled',
            'description' => 'Customer cancelled the call.',
            'data_only' => true,
            'ttl_seconds' => 60,
            'body' => [
                'event' => 'call.cancelled',
                'notificationType' => 8,
                'callId' => (int) $call->id,
                'callStatus' => 'Rejected',
                'terminationReason' => 'cancelled',
                'endedBy' => 'customer',
                'requestType' => (int) $call->call_type === 11 ? 'video' : 'audio',
                'call_type' => (int) $call->call_type,
                'serverTime' => now()->toIso8601String(),
                'description' => 'Call cancelled by customer.',
            ],
        ]);
    }

    public static function notifyCallEnded(object $call, string $terminationReason, string $endedBy, float $totalCharged = 0.0, int $connectedSeconds = 0): void
    {
        $event = $terminationReason === 'insufficient_balance' ? 'call.insufficient_balance' : 'call.completed';
        $message = $terminationReason === 'insufficient_balance'
            ? 'Call ended due to insufficient wallet balance.'
            : 'Call ended.';

        $payload = [
            'title' => 'Call ended',
            'description' => $message,
            'data_only' => true,
            'ttl_seconds' => 60,
            'body' => [
                'event' => $event,
                'notificationType' => 8,
                'callId' => (int) $call->id,
                'channelName' => (string) ($call->channelName ?? ''),
                'channel_name' => (string) ($call->channelName ?? ''),
                'callStatus' => 'Completed',
                'terminationReason' => $terminationReason,
                'endedBy' => $endedBy,
                'leaveChannel' => true,
                'requestType' => (int) $call->call_type === 11 ? 'video' : 'audio',
                'call_type' => (int) $call->call_type,
                'connectedSeconds' => $connectedSeconds,
                'durationSeconds' => $connectedSeconds,
                'totalChargedAmount' => round($totalCharged, 2),
                'callStartedAt' => !empty($call->call_started_at) ? \Carbon\Carbon::parse($call->call_started_at)->toIso8601String() : null,
                'callEndedAt' => !empty($call->call_ended_at) ? \Carbon\Carbon::parse($call->call_ended_at)->toIso8601String() : now()->toIso8601String(),
                'serverTime' => now()->toIso8601String(),
                'description' => $message,
            ],
        ];

        $custDevices = self::customerDevices((int) $call->userId);
        if ($custDevices->isNotEmpty()) {
            self::dispatch($custDevices, $payload);
        }

        $astroDevices = self::astrologerDevices((int) $call->astrologerId);
        if ($astroDevices->isNotEmpty()) {
            self::dispatch($astroDevices, $payload);
        }
    }

    private static function customerDevices(int $userId)
    {
        return DB::table('user_device_details')
            ->where('userId', $userId)
            ->where('isActive', 1)
            ->whereNotNull('fcmToken')
            ->where('fcmToken', '!=', '')
            ->get();
    }

    private static function astrologerDevices(int $astrologerId)
    {
        $astroUserId = DB::table('astrologers')->where('id', $astrologerId)->value('userId');
        if (!$astroUserId) {
            return collect();
        }
        return self::customerDevices((int) $astroUserId);
    }

    private static function dispatch($devices, array $payload): void
    {
        try {
            if (self::$sender) {
                call_user_func(self::$sender, $devices, $payload);
                return;
            }
            FCMService::send($devices, $payload);
        } catch (\Throwable $e) {
            Log::warning('CallEventNotifier dispatch failed', [
                'event' => $payload['body']['event'] ?? null,
                'callId' => $payload['body']['callId'] ?? null,
                'error' => class_basename($e),
            ]);
        }
    }
}

