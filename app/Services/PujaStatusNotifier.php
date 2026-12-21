<?php

namespace App\Services;

use App\Models\PujaOrder;
use App\Support\PujaOrderPresenter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * FCM push to the Customer when a Puja booking is accepted, rejected, started or completed.
 * - Scheduled with DB::afterCommit(): only after the status update commits; dropped on rollback.
 * - One push per (order, action, astrologer): atomic Redis key.
 * - Only the order owner's active FCM tokens; tokens shared with another user are skipped.
 * - Payload carries no personal data (ids, puja name, astrologer display name, status only).
 */
class PujaStatusNotifier
{
    public const NOTIFICATION_TYPE = 32;
    public const DEDUPE_TTL = 604800; // 7 days

    /** Test seam: callable(Collection $devices, array $notification). Null = FCMService::send. */
    public static $fcmSender = null;

    public static function schedule(int $orderId, string $action, int $astrologerId, ?string $astrologerName, bool $oneSignalSecondary = false): void
    {
        if (!isset(self::EVENTS[$action]) || $astrologerId <= 0) {
            return;
        }
        DB::afterCommit(function () use ($orderId, $action, $astrologerId, $astrologerName, $oneSignalSecondary) {
            try {
                self::send($orderId, $action, $astrologerId, $astrologerName, $oneSignalSecondary);
            } catch (\Throwable $e) {
                Log::error('Puja status push failed', ['orderId' => $orderId, 'action' => $action, 'error' => class_basename($e)]);
            }
        });
    }

    /** Customer-facing events (all notificationType 32). */
    public const EVENTS = [
        'accept'   => ['event' => 'puja_accepted',  'status' => 'accepted',    'title' => 'Puja Booking Accepted'],
        'reject'   => ['event' => 'puja_rejected',  'status' => 'rejected',    'title' => 'Puja Booking Rejected'],
        'start'    => ['event' => 'puja_started',   'status' => 'in_progress', 'title' => 'Puja Started'],
        'complete' => ['event' => 'puja_completed', 'status' => 'completed',   'title' => 'Puja Completed'],
    ];

    public static function buildNotification(PujaOrder $order, string $action, int $astrologerId, string $astrologerName): array
    {
        $meta = self::EVENTS[$action] ?? null;
        if ($meta === null) {
            throw new \InvalidArgumentException('Unknown Puja status action');
        }
        $pujaName = trim((string) $order->getRawOriginal('puja_name')) ?: 'Puja';

        $text = [
            'accept'   => 'Your Puja booking has been accepted by ' . $astrologerName . '.',
            'reject'   => 'Your Puja booking has been rejected by ' . $astrologerName . '.',
            'start'    => 'Your ' . $pujaName . ' has started with ' . $astrologerName . '.',
            'complete' => 'Your ' . $pujaName . ' has been completed by ' . $astrologerName . '.',
        ][$action];

        return [
            'title' => $meta['title'],
            'android_channel_id' => 'high_importance_notifications',
            'body' => [
                'notificationType' => self::NOTIFICATION_TYPE,
                'event' => $meta['event'],
                'orderId' => (int) $order->id,
                'pujaId' => (int) $order->getRawOriginal('puja_id'),
                'pujaName' => $pujaName,
                'astrologerId' => $astrologerId,
                'astrologerName' => $astrologerName,
                'status' => $meta['status'],
                'description' => $text, // visible notification body
            ],
        ];
    }

    private static function send(int $orderId, string $action, int $astrologerId, ?string $astrologerName, bool $oneSignalSecondary): void
    {
        $order = PujaOrder::find($orderId);
        if (!$order) {
            return;
        }
        $customerId = (int) $order->getRawOriginal('user_id');
        $astrologerName = $astrologerName ?: (PujaOrderPresenter::displayName(DB::table('astrologers')->where('id', $astrologerId)->first(['name', 'displayName'])) ?? 'your astrologer');

        if (!Cache::add('puja_status_push:' . $orderId . ':' . $action . ':' . $astrologerId, 1, self::DEDUPE_TTL)) {
            Log::warning('Puja status push skipped: already sent', ['orderId' => $orderId, 'action' => $action]);
            return;
        }

        $notification = self::buildNotification($order, $action, $astrologerId, $astrologerName);

        $devices = DB::table('user_device_details')
            ->where('userId', $customerId)
            ->where('isActive', 1)
            ->whereNotNull('fcmToken')
            ->where('fcmToken', '<>', '')
            ->get(['id', 'userId', 'fcmToken'])
            ->filter(fn ($d) => !DB::table('user_device_details')
                ->where('fcmToken', $d->fcmToken)
                ->where('userId', '<>', $customerId)
                ->exists())
            ->unique('fcmToken')
            ->values();

        if ($devices->isEmpty()) {
            Log::warning('Puja status push skipped: no active customer FCM token', ['orderId' => $orderId, 'action' => $action]);
        } else {
            $responses = self::$fcmSender
                ? call_user_func(self::$fcmSender, $devices, $notification)
                : \App\services\FCMService::send($devices, $notification);
            $sent = collect((array) $responses)->filter(fn ($r) => is_array($r) && !empty($r['name']))->count();
            if ($sent < $devices->count()) {
                Log::warning('Puja status FCM push: some devices failed', ['orderId' => $orderId, 'action' => $action, 'sent' => $sent, 'failed' => $devices->count() - $sent]);
            }
        }

        if ($oneSignalSecondary) {
            self::sendOneSignal($orderId, $customerId, $notification['title'], $notification['body']['description']);
        }
    }

    /** Existing secondary channel (kept for accept, as before). Failures logged without keys or ids. */
    private static function sendOneSignal(int $orderId, int $customerId, string $title, string $description): void
    {
        try {
            $rows = DB::table('user_device_details')->where('userId', $customerId)->get(['subscription_id', 'subscription_id_web']);
            $playerIds = $rows->pluck('subscription_id')->merge($rows->pluck('subscription_id_web'))->filter()->values()->toArray();
            if (empty($playerIds)) {
                return;
            }
            $result = (new \App\services\OneSignalService())->sendNotification($playerIds, [
                'title' => $title,
                'body' => ['description' => $description],
            ]);
            if (!is_array($result) || !empty($result['errors'])) {
                $errors = is_array($result) ? (array) ($result['errors'] ?? []) : ['no response'];
                $first = is_string(reset($errors)) ? reset($errors) : json_encode(reset($errors));
                Log::warning('Puja status OneSignal push failed', ['orderId' => $orderId, 'error' => mb_substr((string) $first, 0, 120)]);
            }
        } catch (\Throwable $e) {
            Log::warning('Puja status OneSignal push failed', ['orderId' => $orderId, 'error' => class_basename($e)]);
        }
    }
}
