<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ConsultationBooking;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class MarkMissedConsultationBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'consultation:mark-missed';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scan scheduled consultation and reiki bookings and transition expired uninitiated sessions to missed';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();
        $today = $now->toDateString();

        $lateGraceMinutes = (int) (\Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'ConsultationLateGraceMinutes')->value('value') ?? 15);

        // Fetch bookings eligible for missed evaluation:
        // Confirmed, accepted, session not started or ringing, and booking date <= today
        $candidates = ConsultationBooking::with(['user', 'astrologer'])
            ->where('status', 'confirmed')
            ->where('practitioner_acceptance', 'accepted')
            ->whereIn('session_status', ['not_started', 'pending', 'ringing', ''])
            ->where('booking_date', '<=', $today)
            ->get();

        $markedCount = 0;

        foreach ($candidates as $booking) {
            try {
                if ($booking->checkAndMarkMissed()) {
                    $markedCount++;
                    $this->info("Booking #{$booking->id} marked as missed.");
                }
            } catch (\Exception $e) {
                Log::warning("Error marking booking #{$booking->id} as missed: " . $e->getMessage());
            }
        }

        $this->info("Marked {$markedCount} expired bookings as missed.");
        return 0;
    }
}
