<?php

namespace App\Console\Commands;

use App\Http\Controllers\API\User\ConsultationBookingController;
use App\Models\ConsultationBooking;
use App\Services\CallBillingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProcessCallBilling extends Command
{
    protected $signature = 'calls:process-billing {--once : Run one pass and exit}';

    protected $description = 'Continuously validate wallet balances for active calls and expire scheduled bookings at slot end';

    public function handle(): int
    {
        $once = (bool) $this->option('once');
        $deadline = microtime(true) + 55.0;

        do {
            if (CallBillingService::hasLifecycleColumns()) {
                $activeCallIds = DB::table('callrequest')
                    ->whereIn('callStatus', ['Accepted', 'Confirmed'])
                    ->whereNotNull('call_started_at')
                    ->pluck('id');

                foreach ($activeCallIds as $callId) {
                    try {
                        CallBillingService::processActiveCall((int) $callId);
                    } catch (\Throwable $e) {
                        $this->error("Call {$callId} billing check error: {$e->getMessage()}");
                    }
                }
            }

            $this->processExpiredScheduledBookings();

            if ($once || microtime(true) >= $deadline) {
                break;
            }
            sleep(2);
        } while (true);

        return self::SUCCESS;
    }

    private function processExpiredScheduledBookings(): void
    {
        if (!Schema::hasTable('consultation_bookings')) {
            return;
        }

        $now = Carbon::now();
        $bookings = ConsultationBooking::query()
            ->where('practitioner_acceptance', 'accepted')
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->where(function ($q) {
                $q->where('session_status', 'in_progress')
                    ->orWhereNotNull('session_start_time');
            })
            ->whereBetween('booking_date', [$now->copy()->subDays(1)->toDateString(), $now->toDateString()])
            ->get();

        if ($bookings->isEmpty()) {
            return;
        }

        $controller = app(ConsultationBookingController::class);
        foreach ($bookings as $booking) {
            try {
                $endDt = $booking->computeSessionState()['end_dt'];
                $endedAgo = $endDt->diffInSeconds($now, false);
                if ($endedAgo >= 0 && $endedAgo <= 6 * 3600) {
                    $controller->completeSessionAtSlotEnd((int) $booking->id);
                }
            } catch (\Throwable $e) {
                $this->error("Booking {$booking->id} expiry check error: {$e->getMessage()}");
            }
        }
    }
}

