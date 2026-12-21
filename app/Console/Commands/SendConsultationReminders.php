<?php

namespace App\Console\Commands;

use App\Models\ConsultationBooking;
use App\Services\ConsultationNotifier;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Slot reminders for Consultation (is_reiki=0) and Reiki (is_reiki=1) bookings.
 * - consultation_reminder: N minutes before the slot (config consultation.reminder_minutes_before), to both parties.
 * - consultation_starting: during the first 5 minutes of the slot, to both parties.
 * Only accepted, paid, not-yet-started bookings. Each push is sent at most once (ConsultationNotifier dedupe),
 * so running every minute is safe. Requires the Laravel scheduler (cron) to run automatically.
 */
class SendConsultationReminders extends Command
{
    protected $signature = 'consultation:send-reminders';
    protected $description = 'Send slot reminder and slot-starting notifications for Consultation and Reiki bookings';

    public function handle(): int
    {
        $now = Carbon::now();
        $before = (int) config('consultation.reminder_minutes_before', 10);
        $sent = 0;

        $candidates = ConsultationBooking::query()
            ->where('status', 'confirmed')
            ->where('practitioner_acceptance', 'accepted')
            ->whereBetween('booking_date', [$now->copy()->subDay()->toDateString(), $now->copy()->addDay()->toDateString()])
            ->where(function ($q) {
                $q->whereNull('session_status')->orWhereIn('session_status', ['', 'pending', 'not_started', 'ready']);
            })
            ->get();

        foreach ($candidates as $booking) {
            $paid = in_array(strtolower((string) $booking->payment_status), ['paid', 'success', 'successful'], true)
                || (float) $booking->total_amount <= 0;
            if (!$paid) {
                continue;
            }
            $start = Carbon::parse(substr((string) $booking->getRawOriginal('booking_date'), 0, 10) . ' ' . $booking->getRawOriginal('booking_time'));

            // De-dup per slot start: a rescheduled booking gets reminders again for its new slot.
            $slotKey = ['dedupe_suffix' => 'slot' . $start->format('YmdHi')];
            if ($now->greaterThanOrEqualTo($start->copy()->subMinutes($before)) && $now->lessThan($start)) {
                foreach (['customer', 'astrologer'] as $who) {
                    ConsultationNotifier::notify((int) $booking->id, 'consultation_reminder', $who, [
                        'minutesBefore' => $before,
                    ], $slotKey);
                }
                $sent++;
            } elseif ($now->greaterThanOrEqualTo($start) && $now->lessThanOrEqualTo($start->copy()->addMinutes(5))) {
                foreach (['customer', 'astrologer'] as $who) {
                    ConsultationNotifier::notify((int) $booking->id, 'consultation_starting', $who, [], $slotKey);
                }
                $sent++;
            }
        }

        $this->info("Consultation reminders processed: {$sent} booking(s).");
        return self::SUCCESS;
    }
}
