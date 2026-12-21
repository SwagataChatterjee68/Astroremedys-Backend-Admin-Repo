<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\ConsultationBooking;
use App\Models\ConsultationCallAttempt;

class AgoraWebhookController extends Controller
{
    /**
     * Handle Agora Message Notification Service Webhooks.
     * Securely validates webhook signature, matches channel and UID,
     * updates authoritative connection events, starts session timer when both connect,
     * and guarantees idempotency.
     */
    public function handleWebhook(Request $request)
    {
        $rawPayload = $request->getContent();
        $headers = $request->headers->all();

        // 1. Signature Verification
        $signature = $request->header('Agora-Signature')
            ?? $request->header('HTTP_AGORA_SIGNATURE')
            ?? $request->header('x-agora-signature')
            ?? $request->header('Signature');

        // Dedicated Agora NCS secret only (the App Certificate is not what Agora signs webhooks with).
        $webhookSecret = env('AGORA_WEBHOOK_SECRET')
            ?: DB::table('systemflag')->where('name', 'AgoraWebhookSecret')->value('value');

        // Unsigned or unverifiable requests are refused: this endpoint can mark sessions connected.
        if (!$webhookSecret || !$signature) {
            Log::warning('Agora Webhook: refused (' . (!$webhookSecret ? 'no AGORA_WEBHOOK_SECRET configured' : 'missing signature') . ')', ['ip' => $request->ip()]);
            return response()->json([
                'status' => 401,
                'message' => 'Agora webhook signature required.'
            ], 401);
        }

        if ($signature && $webhookSecret) {
            $expectedSha1 = hash_hmac('sha1', $rawPayload, $webhookSecret);
            $expectedSha256 = hash_hmac('sha256', $rawPayload, $webhookSecret);

            if (!hash_equals($expectedSha1, $signature) && !hash_equals($expectedSha256, $signature)) {
                Log::warning('Agora Webhook: Invalid signature received', [
                    'signature' => $signature,
                    'ip' => $request->ip()
                ]);
                return response()->json([
                    'status' => 401,
                    'message' => 'Invalid Agora webhook signature.'
                ], 401);
            }
        }

        // 2. Parse Payload
        $data = $request->json()->all() ?: json_decode($rawPayload, true) ?: $request->all();
        if (empty($data)) {
            return response()->json(['status' => 400, 'message' => 'Empty webhook payload.'], 400);
        }

        $noticeId = $data['noticeId'] ?? $data['notice_id'] ?? null;
        $eventType = $data['eventType'] ?? $data['event_type'] ?? $data['event'] ?? null;

        // Flatten payload if nested
        $payload = $data['payload'] ?? [];
        $channelName = $payload['channelName'] ?? $payload['channel_name'] ?? $data['channelName'] ?? $data['channel_name'] ?? null;
        $uid = (int) ($payload['uid'] ?? $data['uid'] ?? 0);

        if (!$channelName) {
            return response()->json(['status' => 200, 'message' => 'Ignored: No channelName in event.'], 200);
        }

        // 3. Locate Consultation Booking and Active Call Attempt
        $booking = ConsultationBooking::where('channel_name', $channelName)->first();
        if (!$booking) {
            $attempt = ConsultationCallAttempt::where('channel_name', $channelName)->latest()->first();
            if ($attempt) {
                $booking = ConsultationBooking::find($attempt->booking_id);
            }
        }

        if (!$booking) {
            // Not a consultation booking channel (could be instant call, live stream, etc.)
            return response()->json(['status' => 200, 'message' => 'Channel does not belong to a scheduled consultation.'], 200);
        }

        $attemptRecord = ConsultationCallAttempt::where('booking_id', $booking->id)
            ->where('channel_name', $channelName)
            ->latest()
            ->first();

        // 4. Dispatch Event Types
        // Agora RTC events:
        // 101 / 'channel_destroy' : Channel Destroyed
        // 102 / 'channel_create'  : Channel Created
        // 103 / 1 / 'broadcaster_joined' / 'join' : Broadcaster joined channel
        // 104 / 2 / 'broadcaster_left' / 'leave' : Broadcaster left channel
        $isJoinEvent = in_array($eventType, [103, '103', 1, '1', 'broadcaster_joined', 'join_channel', 'user_joined']);
        $isLeaveEvent = in_array($eventType, [104, '104', 2, '2', 'broadcaster_left', 'leave_channel', 'user_left']);
        $isDestroyEvent = in_array($eventType, [101, '101', 'channel_destroy', 'channel_dismissed']);

        $now = Carbon::now();

        if ($isJoinEvent) {
            return DB::transaction(function () use ($booking, $attemptRecord, $uid, $channelName, $eventType, $payload, $now) {
                $lockedBooking = ConsultationBooking::with(['user', 'astrologer'])
                    ->where('id', $booking->id)
                    ->lockForUpdate()
                    ->first();

                $customerUid = (int) $lockedBooking->user_id;
                $astrologerUid = ((int) $lockedBooking->astrologer_id) + 500000;
                $astrologerDirectUid = (int) $lockedBooking->astrologer_id;

                $participantType = null;
                if ($uid === $customerUid) {
                    $participantType = 'customer';
                    $lockedBooking->customer_joined_at = $now;
                    if ($attemptRecord) {
                        $attemptRecord->customer_joined_at = $now;
                    }
                } elseif ($uid === $astrologerUid || $uid === $astrologerDirectUid) {
                    $participantType = 'astrologer';
                    $lockedBooking->astrologer_joined_at = $now;
                    if ($attemptRecord) {
                        $attemptRecord->astrologer_joined_at = $now;
                    }
                }

                if ($attemptRecord) {
                    $attemptRecord->logAgoraEvent('broadcaster_joined', [
                        'uid' => $uid,
                        'participant_type' => $participantType,
                        'payload' => $payload,
                    ]);
                }

                $bothConnected = !empty($lockedBooking->customer_joined_at) && !empty($lockedBooking->astrologer_joined_at);

                // Authoritative Media Connection: Start Official Session Timer
                if ($bothConnected && $lockedBooking->session_status !== 'in_progress') {
                    $lockedBooking->session_status = 'in_progress';
                    // Preserve status = 'confirmed' during ongoing session (Issue 2)
                    if ($lockedBooking->status !== 'confirmed') {
                        $lockedBooking->status = 'confirmed';
                    }

                    if (!$lockedBooking->session_start_time) {
                        $lockedBooking->session_start_time = $now;
                    }

                    if ($attemptRecord) {
                        $attemptRecord->status = 'connected';
                        $attemptRecord->connected_at = $now;
                        $attemptRecord->save();
                    }

                    $lockedBooking->logHistory(
                        'session_connected',
                        'system',
                        null,
                        'Verified Agora media connection established. Official session timer started.',
                        'confirmed',
                        [
                            'channel_name' => $channelName,
                            'customer_joined_at' => $lockedBooking->customer_joined_at ? Carbon::parse($lockedBooking->customer_joined_at)->toDateTimeString() : null,
                            'astrologer_joined_at' => $lockedBooking->astrologer_joined_at ? Carbon::parse($lockedBooking->astrologer_joined_at)->toDateTimeString() : null,
                            'session_start_time' => $lockedBooking->session_start_time ? Carbon::parse($lockedBooking->session_start_time)->toDateTimeString() : null,
                            'verified_by' => 'agora_server_webhook',
                        ]
                    );

                    // session_connected (Type 38) to both, after commit; same de-dup key as joinScheduledSession,
                    // so the webhook and the app join call never produce two pushes.
                    foreach (['customer', 'astrologer'] as $who) {
                        \App\Services\ConsultationNotifier::notify((int) $lockedBooking->id, 'session_connected', $who, [
                            'legacyType' => 'session_timer_started',
                            'session_start_time' => Carbon::parse($lockedBooking->session_start_time)->toDateTimeString(),
                            'sessionEndAt' => $lockedBooking->computeSessionState()['end_dt']->toDateTimeString(),
                        ]);
                    }
                }

                $lockedBooking->save();
                if ($attemptRecord) {
                    $attemptRecord->save();
                }

                return response()->json([
                    'status' => 200,
                    'message' => 'Broadcaster join processed.',
                    'data' => [
                        'booking_id' => $lockedBooking->id,
                        'uid' => $uid,
                        'participant_type' => $participantType,
                        'is_connected' => $bothConnected,
                        'session_status' => $lockedBooking->session_status,
                    ]
                ], 200);
            });
        }

        if ($isLeaveEvent) {
            if ($attemptRecord) {
                $attemptRecord->logAgoraEvent('broadcaster_left', [
                    'uid' => $uid,
                    'payload' => $payload,
                ]);
            }

            return response()->json([
                'status' => 200,
                'message' => 'Broadcaster leave recorded.',
                'data' => ['booking_id' => $booking->id, 'uid' => $uid]
            ], 200);
        }

        if ($isDestroyEvent) {
            if ($attemptRecord) {
                $attemptRecord->logAgoraEvent('channel_destroyed', [
                    'payload' => $payload,
                ]);
            }

            return response()->json([
                'status' => 200,
                'message' => 'Channel destroy recorded.',
                'data' => ['booking_id' => $booking->id, 'channel_name' => $channelName]
            ], 200);
        }

        // Generic event logging
        if ($attemptRecord) {
            $attemptRecord->logAgoraEvent('generic_agora_event', [
                'event_type' => $eventType,
                'payload' => $payload,
            ]);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Agora event processed.',
            'event_type' => $eventType
        ], 200);
    }
}

