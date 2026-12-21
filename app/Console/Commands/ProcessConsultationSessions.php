<?php

namespace App\Console\Commands;

use App\Http\Controllers\API\User\ConsultationBookingController;
use App\Models\ConsultationBooking;
use App\Models\ConsultationCallAttempt;
use App\Services\ConsultationNotifier;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Server-side lifecycle for Consultation (is_reiki=0) and Reiki (is_reiki=1) scheduled sessions. Every minute:
 *  1. Ringing timeout: ringing attempts older than ConsultationRingingTimeoutSeconds -> unanswered, booking back to
 *     ready (if still ringing); Customer gets call_unanswered, Astrologer gets call_missed.
 *  2. Slot end: connected sessions past slot end (+ grace) -> completed via the existing completion/settlement logic,
 *     both get session_ended + consultation_completed. (Agora tokens already expire at slot end, so Agora drops
 *     the participants even if the apps are closed.)
 *  3. Missed: accepted sessions that never connected, past the late-grace window -> missed, both notified.
 * Only recent records are processed (attempts < 30 min old, slots ended < 6 h ago) so enabling the scheduler does not
 * touch stale historical data. Notifications are de-duplicated (ConsultationNotifier).
 */
class ProcessConsultationSessions extends Command
{
    protected $signature = 'consultation:process-sessions';
    protected $description = 'Ringing timeout, automatic end at slot end and missed handling for Consultation and Reiki sessions';

    private const ATTEMPT_LOOKBACK_MINUTES = 30;
    private const SLOT_LOOKBACK_HOURS = 6;

    public function handle(): int
    {
        $timedOut = $this->expireRinging();
        [$completed, $missed] = $this->processSlotEnds();
        $this->info("Consultation sessions: {$timedOut} unanswered, {$completed} completed at slot end, {$missed} missed.");
        return self::SUCCESS;
    }

    private function expireRinging(): int
    {
        $timeout = (int) (DB::table('systemflag')->where('name', 'ConsultationRingingTimeoutSeconds')->value('value') ?? 60);
        $now = Carbon::now();
        $count = 0;

        $attempts = ConsultationCallAttempt::where('status', 'ringing')
            ->where('initiated_at', '>=', $now->copy()->subMinutes(self::ATTEMPT_LOOKBACK_MINUTES))
            ->where('initiated_at', '<=', $now->copy()->subSeconds($timeout))
            ->get(['id', 'booking_id']);

        foreach ($attempts as $a) {
            $changed = DB::transaction(function () use ($a, $now) {
                $attempt = ConsultationCallAttempt::where('id', $a->id)->lockForUpdate()->first();
                if (!$attempt || $attempt->status !== 'ringing') {
                    return false;
                }
                $attempt->update(['status' => 'unanswered', 'end_reason' => 'ringing_timeout', 'ended_at' => $now]);
                $booking = ConsultationBooking::where('id', $attempt->booking_id)->lockForUpdate()->first();
                if ($booking && strtolower((string) $booking->getRawOriginal('session_status')) === 'ringing'
                    && $booking->channel_name === $attempt->channel_name) {
                    $booking->session_status = 'ready';
                    $booking->save();
                    $booking->logHistory('call_unanswered', 'system', null, 'Call attempt #' . $attempt->id . ' was not answered within the ringing timeout.', $booking->status, ['attempt_id' => $attempt->id]);
                }
                ConsultationNotifier::notify((int) $attempt->booking_id, 'call_unanswered', 'customer', ['attempt_id' => (int) $attempt->id], ['dedupe_suffix' => 'att' . $attempt->id]);
                ConsultationNotifier::notify((int) $attempt->booking_id, 'call_missed', 'astrologer', ['attempt_id' => (int) $attempt->id], ['dedupe_suffix' => 'att' . $attempt->id]);
                return true;
            });
            $count += $changed ? 1 : 0;
        }
        return $count;
    }

    private function processSlotEnds(): array
    {
        $now = Carbon::now();
        $grace = (int) config('consultation.slot_end_grace_seconds', 60);
        $completed = 0;
        $missed = 0;

        $bookings = ConsultationBooking::query()
            ->where('practitioner_acceptance', 'accepted')
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->whereBetween('booking_date', [$now->copy()->subDays(1)->toDateString(), $now->toDateString()])
            ->get();

        foreach ($bookings as $booking) {
            $state = $booking->computeSessionState();
            $session = strtolower((string) $booking->getRawOriginal('session_status'));
            $endedAgo = $state['end_dt']->diffInSeconds($now, false);
            if ($endedAgo < 0 || $endedAgo > self::SLOT_LOOKBACK_HOURS * 3600) {
                continue; // slot not over yet, or too old to touch automatically
            }

            // 2. Connected session past slot end -> completed
            if (($session === 'in_progress' || $booking->session_start_time) && $endedAgo >= $grace) {
                try {
                    $outcome = app(ConsultationBookingController::class)->completeSessionAtSlotEnd((int) $booking->id);
                    if ($outcome === 'completed') {
                        $completed++;
                    }
                } catch (\Throwable $e) {
                    Log::error('Consultation slot-end completion failed', ['bookingId' => $booking->id, 'error' => class_basename($e)]);
                }
                continue;
            }

            // 3. Never connected, past the late-grace window -> missed
            // (join_end is the slot end: there is no late-join window any more.)
            if (!$booking->session_start_time && in_array($session, ['', 'pending', 'not_started', 'ready', 'ringing', 'missed'], true)
                && $now->greaterThanOrEqualTo($state['join_end'])) {
                // Shared with the on-access slot-end processing; also notifies bookings already marked missed
                // (e.g. by consultation:mark-missed), de-duplicated per booking.
                $wasMarked = app(ConsultationBookingController::class)->markMissedAtSlotEnd((int) $booking->id);
                $missed += $wasMarked ? 1 : 0;
            }
        }
        return [$completed, $missed];
    }
}
