<?php

namespace App\Services;

use App\Models\ConsultationBooking;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * FCM pushes for Consultation with Expert (is_reiki=0) and Reiki (is_reiki=1) bookings.
 *
 * - Scheduled with DB::afterCommit(): runs immediately outside a transaction, otherwise only after the outermost
 *   commit; dropped on rollback.
 * - At most one push per (booking, event, recipient[, suffix]) — atomic Redis key (7 days).
 * - Only the recipient's active FCM tokens; a token also registered to another user is never used.
 * - Numeric notificationType per event group from config/consultation.php; Android channel high_importance_notifications.
 * - data.body (JSON string) carries ids, names, schedule and normalized status — never phone, email or address.
 * Never logs tokens.
 */
class ConsultationNotifier
{
    public const DEDUPE_TTL = 604800;

    /** event => [type group, title template, [recipient => description template]] */
    private const EVENTS = [
        'consultation_requested' => ['booking_request', 'New {S} Booking', ['astrologer' => '{C} booked a {N}-min {S} session for {D}. Please accept or reject.']],
        'consultation_booked' => ['booking_update', '{S} Booking Received', ['customer' => 'Your {S} booking with {A} for {D} is waiting for confirmation.']],
        'consultation_accepted' => ['booking_update', '{S} Booking Accepted', ['customer' => '{A} accepted your {S} booking for {D}.']],
        'consultation_rejected' => ['booking_update', '{S} Booking Rejected', ['customer' => '{A} could not accept your {S} booking for {D}.']],
        'consultation_cancelled' => ['booking_update', '{S} Booking Cancelled', [
            'customer' => 'Your {S} booking with {A} for {D} has been cancelled.',
            'astrologer' => 'The {S} booking with {C} for {D} has been cancelled.',
        ]],
        'consultation_rescheduled' => ['booking_update', '{S} Booking Rescheduled', [
            'customer' => 'Your {S} booking with {A} is now scheduled for {D}.',
            'astrologer' => 'Your {S} booking with {C} is now scheduled for {D}.',
        ]],
        'consultation_reminder' => ['reminder', '{S} Session Reminder', [
            'customer' => 'Your {S} session with {A} starts at {T}.',
            'astrologer' => 'Your {S} session with {C} starts at {T}.',
        ]],
        'consultation_starting' => ['reminder', '{S} Session Starting Now', [
            'customer' => 'Your {S} session with {A} is starting. Tap to start the call.',
            'astrologer' => 'Your {S} session with {C} is starting. Keep the app ready to receive the call.',
        ]],
        'incoming_call' => ['incoming_call', 'Incoming {S} Call', ['astrologer' => 'Incoming {S} call from {C}']],
        'call_accepted' => ['call_update', 'Call Accepted', ['customer' => '{A} accepted your call. Connecting now.']],
        'call_declined' => ['call_update', 'Call Declined', ['customer' => '{A} was unable to take your call. You can try again within your slot.']],
        'call_unanswered' => ['call_update', 'No Answer', ['customer' => '{A} did not answer. You can try again within your slot.']],
        'call_missed' => ['call_update', 'Missed {S} Call', ['astrologer' => 'You missed a {S} call from {C}.']],
        'session_connected' => ['session', '{S} Session Connected', [
            'customer' => 'You are connected with {A}. Your session timer is running.',
            'astrologer' => 'You are connected with {C}. The session timer is running.',
        ]],
        'session_ended' => ['session', '{S} Session Ended', [
            'customer' => 'Your {S} session with {A} has ended.',
            'astrologer' => 'Your {S} session with {C} has ended.',
        ]],
        'consultation_completed' => ['outcome', '{S} Session Completed', [
            'customer' => 'Your {S} session with {A} is complete. Thank you for choosing AstroRemedys!',
            'astrologer' => 'Your {S} session with {C} is complete.',
        ]],
        'consultation_missed' => ['outcome', '{S} Session Missed', [
            'customer' => 'Your {S} session with {A} scheduled for {D} was missed.',
            'astrologer' => 'Your {S} session with {C} scheduled for {D} was missed.',
        ]],
    ];

    /** Test seam: callable(Collection $devices, array $notification). Null = FCMService::send. */
    public static $fcmSender = null;

    /**
     * @param array $extra    extra data.body fields (may override 'description')
     * @param array $options  data_only (bool), ttl_seconds (int), dedupe_suffix (string)
     */
    public static function notify(int $bookingId, string $event, string $recipient, array $extra = [], array $options = []): void
    {
        if (!isset(self::EVENTS[$event]) || !isset(self::EVENTS[$event][2][$recipient])) {
            Log::warning('ConsultationNotifier: unknown event/recipient', ['event' => $event, 'recipient' => $recipient]);
            return;
        }
        DB::afterCommit(function () use ($bookingId, $event, $recipient, $extra, $options) {
            try {
                self::send($bookingId, $event, $recipient, $extra, $options);
            } catch (\Throwable $e) {
                Log::error('Consultation push failed', ['bookingId' => $bookingId, 'event' => $event, 'error' => class_basename($e)]);
            }
        });
    }

    /** Builds the FCMService notification array (exposed for tests and payload inspection). */
    public static function build(ConsultationBooking $booking, string $event, string $recipient, array $extra = [], array $options = []): array
    {
        [$group, $titleTpl, $descTpls] = self::EVENTS[$event];
        $service = $booking->is_reiki ? 'Reiki' : 'Consultation';
        $astroName = self::astrologerName($booking);
        $customerName = trim((string) optional($booking->user)->name) ?: 'Customer';
        $start = self::startAt($booking);
        $vars = [
            '{S}' => $service,
            '{A}' => $astroName,
            '{C}' => $customerName,
            '{N}' => (string) ((int) ($booking->duration ?: 0) ?: 30),
            '{D}' => $start ? $start->format('d M, h:i A') : '',
            '{T}' => $start ? $start->format('h:i A') : '',
        ];
        $title = strtr($titleTpl, $vars);
        $description = $extra['description'] ?? strtr($descTpls[$recipient], $vars);

        $body = array_merge([
            'notificationType' => (int) config('consultation.notification_types.' . $group),
            'event' => $event,
            'bookingId' => (int) $booking->id,
            'booking_id' => (int) $booking->id,
            'isReiki' => (int) $booking->is_reiki,
            'serviceName' => $service,
            'astrologerId' => (int) $booking->astrologer_id,
            'astrologerName' => $astroName,
            'customerName' => $customerName,
            'bookingDate' => $start ? $start->format('d M, h:i A') : null,
            'slotStart' => $start ? $start->toDateTimeString() : null,
            'duration' => (int) ($booking->duration ?: 0) ?: null,
            'status' => $booking->booking_status,
        ], $extra);
        $body['description'] = $description;

        $notification = ['title' => $title, 'body' => $body];
        if (!empty($options['data_only'])) {
            $notification['data_only'] = true;
            if (!empty($options['ttl_seconds'])) {
                $notification['ttl_seconds'] = (int) $options['ttl_seconds'];
            }
        } else {
            $notification['android_channel_id'] = config('consultation.android_channel', 'high_importance_notifications');
        }
        return $notification;
    }

    private static function send(int $bookingId, string $event, string $recipient, array $extra, array $options): void
    {
        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($bookingId);
        if (!$booking) {
            return;
        }

        $recipientUserId = $recipient === 'customer'
            ? (int) $booking->user_id
            : (int) DB::table('astrologers')->where('id', $booking->astrologer_id)->value('userId');
        if ($recipientUserId <= 0) {
            Log::warning('Consultation push skipped: recipient not found', ['bookingId' => $bookingId, 'event' => $event]);
            return;
        }

        $key = 'consult_push:' . $bookingId . ':' . $event . ':' . $recipient . (isset($options['dedupe_suffix']) ? ':' . $options['dedupe_suffix'] : '');
        if (!self::claim($key)) {
            return; // already sent for this booking/event/recipient
        }

        $devices = DB::table('user_device_details')
            ->where('userId', $recipientUserId)
            ->where('isActive', 1)
            ->whereNotNull('fcmToken')
            ->where('fcmToken', '<>', '')
            ->get(['id', 'userId', 'fcmToken'])
            ->filter(fn ($d) => !DB::table('user_device_details')
                ->where('fcmToken', $d->fcmToken)
                ->where('userId', '<>', $recipientUserId)
                ->exists())
            ->unique('fcmToken')
            ->values();

        if ($devices->isEmpty()) {
            Log::warning('Consultation push skipped: no active FCM token', ['bookingId' => $bookingId, 'event' => $event, 'recipient' => $recipient]);
            return;
        }

        $notification = self::build($booking, $event, $recipient, $extra, $options);
        $responses = self::$fcmSender
            ? call_user_func(self::$fcmSender, $devices, $notification)
            : \App\Services\FCMService::send($devices, $notification);
        $sent = collect((array) $responses)->filter(fn ($r) => is_array($r) && !empty($r['name']))->count();
        if ($sent < $devices->count()) {
            Log::warning('Consultation push: some devices failed', ['bookingId' => $bookingId, 'event' => $event, 'sent' => $sent, 'failed' => $devices->count() - $sent]);
        }
    }

    /**
     * Atomic "send once" marker. Stored on the default Redis connection (DB 0), not in the cache store (DB 1),
     * so `cache:clear` (still called by several website controllers) cannot erase it and cause duplicate pushes.
     * Falls back to the cache store if that connection is unavailable.
     */
    public static function claim(string $key): bool
    {
        try {
            return (bool) \Illuminate\Support\Facades\Redis::connection('default')->set($key, 1, 'EX', self::DEDUPE_TTL, 'NX');
        } catch (\Throwable $e) {
            Log::warning('Consultation push de-dup: Redis default connection unavailable, using cache store', ['error' => class_basename($e)]);
            return Cache::add($key, 1, self::DEDUPE_TTL);
        }
    }

    private static function astrologerName(ConsultationBooking $booking): string
    {
        $a = $booking->astrologer;
        $name = $a ? (trim((string) ($a->displayName ?? '')) ?: trim((string) ($a->name ?? ''))) : '';
        return $name !== '' ? $name : 'Expert';
    }

    private static function startAt(ConsultationBooking $booking): ?\Carbon\Carbon
    {
        $date = $booking->getRawOriginal('booking_date');
        $time = $booking->getRawOriginal('booking_time');
        if (!$date || !$time) {
            return null;
        }
        return \Carbon\Carbon::parse(substr((string) $date, 0, 10) . ' ' . $time);
    }
}
