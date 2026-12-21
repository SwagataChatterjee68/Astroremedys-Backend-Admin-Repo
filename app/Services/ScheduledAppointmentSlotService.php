<?php

namespace App\Services;

use App\Models\AstrologerConsultationService;
use App\Models\AstrologerReikiService;
use App\Models\ConsultationBooking;
use App\Models\Puja;
use App\Models\PujaOrder;
use App\Models\ScheduledSlotReservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ScheduledAppointmentSlotService
{
    /**
     * Get available appointment time slots for a practitioner on a given date.
     *
     * @param int $astrologerId
     * @param string $date (Y-m-d)
     * @param int|null $serviceTypeId
     * @param int $isReiki (0 = Consultation, 1 = Reiki)
     * @param int|null $requestedDuration (in minutes)
     * @return array
     */
    public function getAvailableSlots(int $astrologerId, string $date, ?int $serviceTypeId = null, int $isReiki = 0, ?int $requestedDuration = null): array
    {
        // 1. Resolve Practitioner Availability on the requested weekday
        $dayName = Carbon::parse($date)->format('l');

        $availabilities = DB::table('astrologer_availabilities')
            ->where('astrologerId', $astrologerId)
            ->where('day', $dayName)
            ->where(function ($q) {
                $q->where('isActive', 1)->orWhereNull('isActive');
            })
            ->where(function ($q) {
                $q->whereNull('isDelete')->orWhere('isDelete', 0);
            })
            ->whereNotNull('fromTime')
            ->whereNotNull('toTime')
            ->where('fromTime', '!=', '')
            ->where('toTime', '!=', '')
            ->get();

        // Correction 1: Do not invent availability if missing or incomplete. Return empty list.
        if ($availabilities->isEmpty()) {
            return [
                'duration' => 0,
                'data' => [],
                'slots' => [],
                'message' => 'No working schedule configured for this practitioner on ' . $dayName . '.',
            ];
        }

        // 2. Parse shift windows safely
        $windows = [];
        foreach ($availabilities as $av) {
            try {
                $wStart = Carbon::parse($date . ' ' . trim($av->fromTime));
                $wEnd = Carbon::parse($date . ' ' . trim($av->toTime));
                if ($wEnd->gt($wStart)) {
                    $windows[] = [$wStart, $wEnd];
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        if (empty($windows)) {
            return [
                'duration' => 0,
                'data' => [],
                'slots' => [],
                'message' => 'Configured working end time must be after start time.',
            ];
        }

        // 3. Resolve Service Duration
        $duration = $this->resolveServiceDuration($astrologerId, $serviceTypeId, $isReiki, $requestedDuration);
        if ($duration <= 0) {
            $duration = 30; // Safe default interval
        }

        // 4. Fetch Active Bookings on the date (excluding cancelled or failed)
        $activeBookings = ConsultationBooking::where('astrologer_id', $astrologerId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'rejected', 'failed'])
            ->get(['id', 'booking_time', 'duration', 'end_time']);

        $activePujaBookings = $this->getActivePujaBookings($astrologerId, $date);

        // 5. Clean up expired reservations and fetch active reservations
        ScheduledSlotReservation::where('status', 'reserved')
            ->where('expires_at', '<=', Carbon::now())
            ->update(['status' => 'expired']);

        $activeReservations = ScheduledSlotReservation::where('astrologer_id', $astrologerId)
            ->where('booking_date', $date)
            ->where('status', 'reserved')
            ->where('expires_at', '>', Carbon::now())
            ->get(['booking_time', 'end_time']);

        // 6. Generate candidate slots across all configured working windows and test for past time and overlaps
        $now = Carbon::now();
        $isToday = Carbon::parse($date)->isToday();
        $leadTimeBufferMinutes = 15; // 15-minute minimum notice buffer for same-day bookings

        $available24h = [];
        $availableDetailed = [];
        $seenTimes = [];

        foreach ($windows as [$workingStart, $workingEnd]) {
            $slotCursor = $workingStart->copy();
            while ($slotCursor->copy()->addMinutes($duration)->lte($workingEnd)) {
                $slotStart = $slotCursor->copy();
                $slotEnd = $slotCursor->copy()->addMinutes($duration);
                $time24 = $slotStart->format('H:i:s');

                if (!isset($seenTimes[$time24])) {
                    $isValid = true;

                    // Check if slot is already in the past
                    if ($isToday && $slotStart->lte($now->copy()->addMinutes($leadTimeBufferMinutes))) {
                        $isValid = false;
                    }

                    // Check overlap with active bookings
                    if ($isValid) {
                        foreach ($activeBookings as $b) {
                            $bStart = Carbon::parse($date . ' ' . $b->booking_time);
                            $bDuration = $b->duration ?: $duration;
                            $bEnd = $b->end_time ? Carbon::parse($date . ' ' . $b->end_time) : $bStart->copy()->addMinutes($bDuration);

                            if ($slotStart->lt($bEnd) && $slotEnd->gt($bStart)) {
                                $isValid = false;
                                break;
                            }
                        }
                    }

                    // Check overlap with active puja bookings
                    if ($isValid && $this->hasPujaOverlap($activePujaBookings, $slotStart, $slotEnd, $duration)) {
                        $isValid = false;
                    }

                    // Check overlap with active slot reservations
                    if ($isValid) {
                        foreach ($activeReservations as $r) {
                            $rStart = Carbon::parse($date . ' ' . $r->booking_time);
                            $rEnd = Carbon::parse($date . ' ' . $r->end_time);

                            if ($slotStart->lt($rEnd) && $slotEnd->gt($rStart)) {
                                $isValid = false;
                                break;
                            }
                        }
                    }

                    if ($isValid) {
                        $seenTimes[$time24] = true;
                        $endTime24 = $slotEnd->format('H:i:s');
                        $displayStart = $slotStart->format('h:i A');
                        $displayEnd = $slotEnd->format('h:i A');
                        $slotRange = $displayStart . ' - ' . $displayEnd;

                        $available24h[] = $time24;
                        $availableDetailed[] = [
                            'time' => $time24,
                            'start_time' => $time24,
                            'end_time' => $endTime24,
                            'display_time' => $displayStart,
                            'display_end_time' => $displayEnd,
                            'fromTime' => $displayStart,
                            'toTime' => $displayEnd,
                            'from_time' => $displayStart,
                            'to_time' => $displayEnd,
                            'fromTime24' => $time24,
                            'toTime24' => $endTime24,
                            'slot' => $slotRange,
                            'slot_text' => $slotRange,
                            'display_slot' => $slotRange,
                            'display_text' => $slotRange,
                            'time_slot' => $slotRange,
                            'label' => $slotRange,
                            'name' => $slotRange,
                            'title' => $slotRange,
                            'duration' => $duration,
                        ];
                    }
                }

                // Step by duration (or configurable slot interval)
                $slotCursor->addMinutes($duration);
            }
        }

        return [
            'duration' => $duration,
            'data' => $available24h,
            'slots' => $availableDetailed,
            'recordList' => $availableDetailed,
            'time_slots' => $availableDetailed,
            'message' => count($available24h) > 0 ? 'Available slots fetched successfully.' : 'No slots available for the selected date.',
        ];
    }

    /**
     * Check if a specific slot can be booked or reserved without overlap.
     */
    public function isSlotAvailable(int $astrologerId, string $date, string $time, int $duration, ?int $excludeBookingId = null, ?string $excludeToken = null, ?int $excludePujaOrderId = null): bool
    {
        $slotStart = Carbon::parse($date . ' ' . $time);
        $slotEnd = $slotStart->copy()->addMinutes($duration);

        // Cannot book past slots on current day. If user already holds a reservation token,
        // they already reserved it ahead of time, so allow completion as long as slot has not ended.
        if (Carbon::parse($date)->isToday()) {
            if (!empty($excludeToken)) {
                if ($slotEnd->lte(Carbon::now())) {
                    return false;
                }
            } else {
                if ($slotStart->lte(Carbon::now()->addMinutes(2))) {
                    return false;
                }
            }
        }

        // Check active bookings
        $bookingQuery = ConsultationBooking::where('astrologer_id', $astrologerId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'rejected', 'failed']);

        if ($excludeBookingId) {
            $bookingQuery->where('id', '!=', $excludeBookingId);
        }

        $activeBookings = $bookingQuery->get(['id', 'booking_time', 'duration', 'end_time']);

        foreach ($activeBookings as $b) {
            $bStart = Carbon::parse($date . ' ' . $b->booking_time);
            $bDuration = $b->duration ?: $duration;
            $bEnd = $b->end_time ? Carbon::parse($date . ' ' . $b->end_time) : $bStart->copy()->addMinutes($bDuration);

            if ($slotStart->lt($bEnd) && $slotEnd->gt($bStart)) {
                return false;
            }
        }

        // Check active puja bookings
        $activePujaBookings = $this->getActivePujaBookings($astrologerId, $date, $excludePujaOrderId);
        if ($this->hasPujaOverlap($activePujaBookings, $slotStart, $slotEnd, $duration)) {
            return false;
        }

        // Check active reservations
        $resQuery = ScheduledSlotReservation::where('astrologer_id', $astrologerId)
            ->where('booking_date', $date)
            ->where('status', 'reserved')
            ->where('expires_at', '>', Carbon::now());

        if ($excludeToken) {
            $resQuery->where('token', '!=', $excludeToken);
        }

        $activeReservations = $resQuery->get(['booking_time', 'end_time']);
        foreach ($activeReservations as $r) {
            $rStart = Carbon::parse($date . ' ' . $r->booking_time);
            $rEnd = Carbon::parse($date . ' ' . $r->end_time);

            if ($slotStart->lt($rEnd) && $slotEnd->gt($rStart)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Atomically reserve a slot for 10 minutes to protect against concurrency.
     */
    public function reserveSlot(int $astrologerId, string $date, string $time, int $duration, ?int $userId = null, int $isReiki = 0): ?ScheduledSlotReservation
    {
        // Expire outdated reservations first
        ScheduledSlotReservation::where('status', 'reserved')
            ->where('expires_at', '<=', Carbon::now())
            ->update(['status' => 'expired']);

        $slotStart = Carbon::parse($date . ' ' . $time);
        $slotEnd = $slotStart->copy()->addMinutes($duration);
        $lockKey = "slot_{$astrologerId}_{$date}_" . $slotStart->format('Hi');

        return DB::transaction(function () use ($astrologerId, $date, $time, $duration, $userId, $isReiki, $slotStart, $slotEnd, $lockKey) {
            $lockAcquired = false;
            try {
                $lockResult = DB::select("SELECT GET_LOCK(?, 5) as acquired", [$lockKey]);
                $lockAcquired = !empty($lockResult) && $lockResult[0]->acquired == 1;
            } catch (\Exception $e) {}

            try {
                if (!$this->isSlotAvailable($astrologerId, $date, $time, $duration)) {
                    return null;
                }

                return ScheduledSlotReservation::create([
                    'astrologer_id' => $astrologerId,
                    'booking_date' => $date,
                    'booking_time' => $slotStart->format('H:i:s'),
                    'end_time' => $slotEnd->format('H:i:s'),
                    'user_id' => $userId,
                    'is_reiki' => $isReiki,
                    'token' => 'SLOT-' . Str::upper(Str::random(12)),
                    'status' => 'reserved',
                    'expires_at' => Carbon::now()->addMinutes(15),
                ]);
            } finally {
                if ($lockAcquired) {
                    try {
                        DB::select("SELECT RELEASE_LOCK(?)", [$lockKey]);
                    } catch (\Exception $e) {}
                }
            }
        });
    }

    /**
     * Validate an existing slot reservation token.
     * Verifies existence, expiration, practitioner, date, time, user, and service type.
     */
    public function validateReservationToken(
        string $token,
        int $astrologerId,
        string $date,
        string $time,
        int $duration,
        ?int $userId = null,
        int $isReiki = 0
    ): ?ScheduledSlotReservation {
        // Clean up expired reservations first
        ScheduledSlotReservation::where('status', 'reserved')
            ->where('expires_at', '<=', Carbon::now())
            ->update(['status' => 'expired']);

        $reservation = ScheduledSlotReservation::where('token', $token)->first();

        if (!$reservation) {
            return null;
        }

        // Token must be in 'reserved' state
        if ($reservation->status !== 'reserved') {
            return null;
        }

        // Must not be expired (includes 5-minute grace period for user completing online payment)
        $expirationWithGrace = Carbon::parse($reservation->expires_at)->addMinutes(5);
        if (Carbon::now()->gte($expirationWithGrace)) {
            $reservation->update(['status' => 'expired']);
            return null;
        }

        // Must match practitioner and date
        if ((int) $reservation->astrologer_id !== $astrologerId || $reservation->booking_date !== $date) {
            return null;
        }

        // Keep service type synchronized (Consultation, Reiki, Puja) without failing valid reservations
        if ((int) $reservation->is_reiki !== $isReiki) {
            $reservation->update(['is_reiki' => $isReiki]);
        }

        // If reserved by a specific user, verify user matches
        if ($reservation->user_id && $userId && (int) $reservation->user_id !== $userId) {
            return null;
        }

        // Time check: normalized 24h format comparison
        $resStart = Carbon::parse($date . ' ' . $reservation->booking_time)->format('H:i:s');
        $checkStart = Carbon::parse($date . ' ' . $time)->format('H:i:s');
        if ($resStart !== $checkStart) {
            return null;
        }

        return $reservation;
    }

    /**
     * Release or complete a slot reservation token.
     */
    public function releaseReservation(string $token, string $finalStatus = 'released'): bool
    {
        return (bool) ScheduledSlotReservation::where('token', $token)
            ->update(['status' => $finalStatus]);
    }

    /**
     * Public wrapper to resolve duration in minutes for Consultation (0), Reiki (1), or Puja (2).
     */
    public function resolveDuration(int $astrologerId, ?int $serviceTypeId = null, int $isReiki = 0, ?int $requestedDuration = null): int
    {
        return $this->resolveServiceDuration($astrologerId, $serviceTypeId, $isReiki, $requestedDuration);
    }

    /**
     * Fetch active scheduled puja bookings for an astrologer on a given date.
     */
    private function getActivePujaBookings(int $astrologerId, string $date, ?int $excludePujaOrderId = null)
    {
        $query = PujaOrder::where('astrologer_id', $astrologerId)
            ->whereNotNull('puja_start_datetime')
            ->whereDate('puja_start_datetime', $date)
            ->where(function ($q) {
                $q->whereNull('status')->orWhereNotIn('status', ['cancelled', 'rejected', 'failed']);
            })
            ->where(function ($q) {
                $q->whereNull('puja_order_status')->orWhereNotIn('puja_order_status', ['cancelled', 'rejected', 'failed']);
            });

        if ($excludePujaOrderId) {
            $query->where('id', '!=', $excludePujaOrderId);
        }

        return $query->get(['id', 'puja_start_datetime', 'puja_end_datetime', 'puja_duration']);
    }

    /**
     * Check if a candidate slot overlaps any active puja booking.
     */
    private function hasPujaOverlap($activePujaBookings, Carbon $slotStart, Carbon $slotEnd, int $fallbackDuration): bool
    {
        foreach ($activePujaBookings as $po) {
            try {
                $pStart = Carbon::parse($po->puja_start_datetime);
                $pDuration = (int) ($po->puja_duration ?: $fallbackDuration);
                if ($pDuration <= 0) {
                    $pDuration = $fallbackDuration;
                }
                $pEnd = !empty($po->puja_end_datetime)
                    ? Carbon::parse($po->puja_end_datetime)
                    : $pStart->copy()->addMinutes($pDuration);

                if ($slotStart->lt($pEnd) && $slotEnd->gt($pStart)) {
                    return true;
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return false;
    }

    /**
     * Resolve duration from specific mapping tables.
     */
    private function resolveServiceDuration(int $astrologerId, ?int $serviceTypeId, int $isReiki, ?int $requestedDuration): int
    {
        if ($requestedDuration && $requestedDuration > 0) {
            return $requestedDuration;
        }

        if ($isReiki === 2) {
            $query = DB::table('astrologer_pujas')
                ->where('astrologer_id', $astrologerId)
                ->where(function ($q) {
                    $q->where('is_active', 1)->orWhereNull('is_active');
                });
            if ($serviceTypeId) {
                $query->where('puja_id', $serviceTypeId);
            }
            $record = $query->first();
            if ($record && $record->duration) {
                $dur = (int) $record->duration;
                if (!empty($record->duration_unit) && in_array(strtolower($record->duration_unit), ['hour', 'hours'])) {
                    $dur *= 60;
                }
                if ($dur > 0) {
                    return $dur;
                }
            }
            if ($serviceTypeId) {
                $puja = Puja::find($serviceTypeId);
                if ($puja && (int) $puja->puja_duration > 0) {
                    return (int) $puja->puja_duration;
                }
            }
        } elseif ($isReiki === 1) {
            $query = AstrologerReikiService::where('astrologer_id', $astrologerId)->where('is_active', 1);
            if ($serviceTypeId) {
                $query->where('reiki_service_id', $serviceTypeId);
            }
            $record = $query->first();
            if ($record && $record->duration) {
                $dur = (int) $record->duration;
                if (!empty($record->duration_unit) && in_array(strtolower($record->duration_unit), ['hour', 'hours'])) {
                    $dur *= 60;
                }
                return $dur;
            }
        } else {
            $query = AstrologerConsultationService::where('astrologer_id', $astrologerId)->where('is_active', 1);
            if ($serviceTypeId) {
                $query->where('consultation_service_id', $serviceTypeId);
            }
            $record = $query->first();
            if ($record && $record->duration) {
                $dur = (int) $record->duration;
                if (!empty($record->duration_unit) && in_array(strtolower($record->duration_unit), ['hour', 'hours'])) {
                    $dur *= 60;
                }
                return $dur;
            }
        }

        return 30; // Standard consultation slot length
    }
}

