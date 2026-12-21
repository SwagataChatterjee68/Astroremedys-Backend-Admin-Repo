<?php

namespace App\Services;

use App\Models\PujaOrder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Push notification to the assigned Astrologer when a Puja booking is created.
 *
 * - Scheduled with DB::afterCommit(): runs immediately when no transaction is open, otherwise only
 *   after the outermost transaction commits; discarded if it rolls back.
 * - Primary channel: FCMService::send() (high priority, app_sound) to the Astrologer's active FCM tokens.
 * - Secondary channel: OneSignal (kept as before); failures are logged without keys or ids.
 * - At most one push per booking: an atomic Redis key derived from the payment / reservation / order.
 * Never logs tokens, subscription ids or credentials.
 */
class PujaBookingNotifier
{
    public const NOTIFICATION_TYPE = 31;
    public const EVENT = 'new_booking';
    public const DEDUPE_TTL = 86400;

    /** Test seam: callable(Collection $devices, array $notification). Null = FCMService::send. */
    public static $fcmSender = null;

    public static function scheduleNewBooking(PujaOrder $order, $astrologerUserId, ?string $startDatetime, array $req, string $oneSignalTitle, string $oneSignalDescription): void
    {
        if (!$order->id || empty($astrologerUserId)) {
            return;
        }

        $orderId = (int) $order->id;
        $pujaId = (int) $order->puja_id;
        $pujaName = (string) $order->puja_name;
        $dedupeKey = self::dedupeKey($order, $req);
        $bookingDate = $startDatetime ? \Carbon\Carbon::parse($startDatetime)->format('d M, h:i A') : null;
        $oneSignalData = [
            'order_id' => $orderId,
            'puja_id' => $pujaId,
            'puja_name' => $pujaName,
            'status' => 'assigned_to_pandit',
            'type' => 'puja_booking',
            'booking_date' => $req['booking_date'] ?? null,
            'booking_time' => $req['booking_time'] ?? null,
        ];

        DB::afterCommit(function () use ($orderId, $pujaId, $pujaName, $astrologerUserId, $bookingDate, $dedupeKey, $oneSignalTitle, $oneSignalDescription, $oneSignalData) {
            try {
                self::sendNewBooking($orderId, $pujaId, $pujaName, (int) $astrologerUserId, $bookingDate, $dedupeKey, $oneSignalTitle, $oneSignalDescription, $oneSignalData);
            } catch (\Throwable $e) {
                // A notification failure must never affect the committed booking.
                Log::error('Puja booking push failed', ['orderId' => $orderId, 'error' => class_basename($e)]);
            }
        });
    }

    public const ANDROID_CHANNEL = 'puja_booking_channel';

    /**
     * FCM notification array for FCMService::send() matching the Astrologer app contract.
     * Visible notification: title "New Puja Booking", body = the booked Puja's name only.
     */
    public static function buildFcmNotification(int $orderId, int $pujaId, string $pujaName, ?string $bookingDate): array
    {
        $pujaName = trim($pujaName) !== '' ? trim($pujaName) : 'Puja';

        return [
            'title' => 'New Puja Booking',
            'description' => 'Puja booking details',
            'android_channel_id' => self::ANDROID_CHANNEL,
            'body' => [
                'notificationType' => self::NOTIFICATION_TYPE,
                'event' => self::EVENT,
                'orderId' => $orderId,
                'pujaId' => $pujaId,
                'pujaName' => $pujaName,
                'bookingDate' => $bookingDate,
                'description' => $pujaName, // shown as the visible notification body
            ],
        ];
    }

    private static function sendNewBooking(int $orderId, int $pujaId, string $pujaName, int $astrologerUserId, ?string $bookingDate, string $dedupeKey, string $osTitle, string $osDescription, array $osData): void
    {
        // Only for a committed, existing order; the Puja name is read from that booked order.
        $committedName = PujaOrder::whereKey($orderId)->value('puja_name');
        if ($committedName === null && !PujaOrder::whereKey($orderId)->exists()) {
            return;
        }
        $pujaName = (string) ($committedName ?? $pujaName);

        // Recipient must be an Astrologer account.
        if (!DB::table('astrologers')->where('userId', $astrologerUserId)->exists()) {
            Log::warning('Puja booking push skipped: recipient is not an astrologer', ['orderId' => $orderId]);
            return;
        }

        // One push per booking (retries / duplicate orders for the same payment do not re-notify).
        if (!Cache::add('puja_push:' . hash('sha256', $dedupeKey), $orderId, self::DEDUPE_TTL)) {
            Log::warning('Puja booking push skipped: already sent for this booking', ['orderId' => $orderId]);
            return;
        }

        $devices = DB::table('user_device_details')
            ->where('userId', $astrologerUserId)
            ->where('isActive', 1)
            ->whereNotNull('fcmToken')
            ->where('fcmToken', '<>', '')
            ->get(['id', 'userId', 'fcmToken', 'subscription_id', 'subscription_id_web'])
            // Never use a token that is also registered to another user (e.g. a Customer).
            ->filter(fn ($d) => !DB::table('user_device_details')
                ->where('fcmToken', $d->fcmToken)
                ->where('userId', '<>', $astrologerUserId)
                ->exists())
            ->unique('fcmToken')
            ->values();

        if ($devices->isEmpty()) {
            Log::warning('Puja booking push skipped: no active astrologer FCM token', ['orderId' => $orderId]);
        } else {
            $notification = self::buildFcmNotification($orderId, $pujaId, $pujaName, $bookingDate);
            $responses = self::$fcmSender
                ? call_user_func(self::$fcmSender, $devices, $notification)
                : \App\services\FCMService::send($devices, $notification);

            $sent = collect((array) $responses)->filter(fn ($r) => is_array($r) && !empty($r['name']))->count();
            $failed = $devices->count() - $sent;
            if ($failed > 0) {
                // FCMService already logs each rejection (token hashed) and deactivates UNREGISTERED tokens.
                Log::warning('Puja booking FCM push: some devices failed', ['orderId' => $orderId, 'sent' => $sent, 'failed' => $failed]);
            } else {
                Log::info('Puja booking FCM push sent', ['orderId' => $orderId, 'sent' => $sent]);
            }
        }

        self::sendOneSignal($orderId, $astrologerUserId, $osTitle, $osDescription, $osData);
    }

    /** Secondary channel, unchanged recipients (OneSignal ids of the Astrologer). Failures logged safely. */
    private static function sendOneSignal(int $orderId, int $astrologerUserId, string $title, string $description, array $data): void
    {
        try {
            $rows = DB::table('user_device_details')->where('userId', $astrologerUserId)->get(['subscription_id', 'subscription_id_web']);
            $playerIds = $rows->pluck('subscription_id')->merge($rows->pluck('subscription_id_web'))
                ->filter()->unique()->values()->toArray();
            if (empty($playerIds)) {
                return;
            }

            $result = (new \App\services\OneSignalService())->sendNotification($playerIds, [
                'title' => $title,
                'body' => ['description' => $description],
                'data' => $data,
            ]);

            if (!is_array($result) || !empty($result['errors'])) {
                $errors = is_array($result) ? (array) ($result['errors'] ?? []) : ['no response'];
                $first = is_string(reset($errors)) ? reset($errors) : json_encode(reset($errors));
                Log::warning('Puja booking OneSignal push failed', [
                    'orderId' => $orderId,
                    'error' => mb_substr((string) $first, 0, 120),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Puja booking OneSignal push failed', ['orderId' => $orderId, 'error' => class_basename($e)]);
        }
    }

    /**
     * Stable identity of a booking, so a retried request (which can create a second order for the
     * same payment) does not notify twice:
     *   1. gateway payment id (Razorpay "pay_..." — globally unique),
     *   2. slot reservation token,
     *   3. otherwise the order itself.
     * Server-generated placeholders such as 'wallet' or 'wallet_<unix time>' are NOT unique and are never used.
     */
    private static function dedupeKey(PujaOrder $order, array $req): string
    {
        foreach ([$order->payment_id ?? null, $req['razorpay_payment_id'] ?? null, $req['payment_id'] ?? null] as $value) {
            $value = is_scalar($value) ? trim((string) $value) : '';
            if (str_starts_with($value, 'pay_')) {
                return 'pay:' . $value;
            }
        }
        $reservation = is_scalar($req['reservation_token'] ?? null) ? trim((string) $req['reservation_token']) : '';
        if ($reservation !== '') {
            return 'res:' . $reservation;
        }
        return 'order:' . $order->id;
    }
}
