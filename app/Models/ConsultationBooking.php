<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\UserModel\User;
use App\Models\AstrologerModel\Astrologer;
use Carbon\Carbon;

class ConsultationBooking extends Model
{
    use HasFactory;

    protected $table = 'consultation_bookings';

    protected $fillable = [
        'user_id',
        'astrologer_id',
        'consultation_service_id',
        'is_reiki',
        'booking_date',
        'booking_time',
        'duration',
        'end_time',
        'amount',
        'gst',
        'coupon_discount',
        'total_amount',
        'coupon_code',
        'payment_method',
        'payment_id',
        'payment_status',
        'status',
        'practitioner_acceptance',
        'accepted_at',
        'rejection_reason',
        'session_status',
        'session_start_time',
        'session_end_time',
        'actual_duration',
        'session_channel',
        'channel_name',
        'call_initiated_at',
        'call_accepted_at',
        'customer_joined_at',
        'astrologer_joined_at',
        'call_attempts_count',
        'cancelled_by',
        'cancellation_reason',
        'cancelled_at',
        'refund_amount',
        'refund_status',
        'refund_method',
        'refund_txn_id',
        'commission_percentage',
        'commission_amount',
        'astrologer_earning',
        'settlement_status',
        'promo_code_id',
        'promo_code',
        'original_amount',
        'discount_amount',
    ];

    protected $appends = [
        'booking_status',
        'service_name',
        'images',
        'is_session_active',
        'is_slot_active',
        'availability_state',
        'can_initiate_call',
        'can_rejoin',
        'is_ringing',
        'is_ongoing',
        'expect_incoming_call',
        'can_join',
        'can_join_video',
        'can_join_call',
        'can_join_audio',
        'allow_video',
        'allow_call',
        'video_active',
        'call_active',
        'slot_status',
        'slot_start_datetime',
        'slot_end_datetime',
        'session_actions',
        'session_message',
        'astrologer_name',
        'astrologerName',
        'astrologer_profile_image',
        'astrologerProfileImage',
        'profileImage',
        'profile_image',
        'astrologerId',
    ];

    private $sessionStateCache = null;

    public function computeSessionState()
    {
        if ($this->sessionStateCache !== null) {
            return $this->sessionStateCache;
        }

        $duration = (int) ($this->duration ?: 0);
        if ($duration <= 0) {
            if ($this->is_reiki) {
                $service = \App\Models\ReikiService::find($this->consultation_service_id);
                $duration = $service && $service->duration ? (int)$service->duration : 30;
            } else {
                $acs = \App\Models\AstrologerConsultationService::where('astrologer_id', $this->astrologer_id)
                    ->where('consultation_service_id', $this->consultation_service_id)
                    ->first();
                $duration = $acs && $acs->duration ? (int)$acs->duration : 30;
            }
        }
        if ($duration <= 0) $duration = 30;

        $bookingDate = $this->booking_date ? \Carbon\Carbon::parse($this->booking_date)->toDateString() : \Carbon\Carbon::today()->toDateString();
        $bookingTime = $this->booking_time ?: '00:00:00';

        $startDt = \Carbon\Carbon::parse($bookingDate . ' ' . $bookingTime);
        $endDt = !empty($this->end_time)
            ? \Carbon\Carbon::parse($bookingDate . ' ' . $this->end_time)
            : $startDt->copy()->addMinutes($duration);

        if ($endDt->lessThanOrEqualTo($startDt)) {
            $endDt = $endDt->addDay();
        }

        $now = \Carbon\Carbon::now();
        // The call window is exactly the booked slot [start, end) in app time (Asia/Kolkata). The former
        // ConsultationEarlyJoinMinutes (calls up to 5 min early) and ConsultationLateGraceMinutes (calls up to
        // 15 min after the slot) allowances no longer apply; both are reported as 0.
        $preJoinBufferMinutes = 0;
        $lateGraceMinutes = 0;
        $ringingTimeoutSeconds = (int) (\Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'ConsultationRingingTimeoutSeconds')->value('value') ?? 60);
        $maxCallAttempts = (int) (\Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'ConsultationMaxCallAttempts')->value('value') ?? 5);
        $extendOnLateJoin = (int) (\Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'ConsultationExtendOnLateJoin')->value('value') ?? 0);

        $joinStart = $startDt->copy()->subMinutes($preJoinBufferMinutes);
        $joinEnd = $endDt->copy()->addMinutes($lateGraceMinutes);

        $statusLower = strtolower((string)$this->status);
        $acceptanceLower = strtolower((string)($this->practitioner_acceptance ?? 'pending'));
        $sessionStatusLower = strtolower((string)($this->session_status ?? 'not_started'));
        $paymentStatusLower = strtolower((string)($this->payment_status ?? ''));
        $isPaid = in_array($paymentStatusLower, ['paid', 'success', 'successful']) || (float)$this->total_amount <= 0;

        $isConfirmedOrInProgress = in_array($statusLower, ['confirmed', 'in_progress'])
            && $acceptanceLower === 'accepted'
            && !in_array($statusLower, ['cancelled', 'completed', 'failed'])
            && !in_array($sessionStatusLower, ['completed', 'missed']);

        // Inside the slot (start inclusive, end exclusive). A connected (in_progress) session is NOT active after
        // the slot end: it is over and can no longer be joined or rejoined.
        $isTimeActive = $now->greaterThanOrEqualTo($joinStart) && $now->lessThan($joinEnd);
        $slotOver = $now->greaterThanOrEqualTo($endDt);
        $wasConnected = $sessionStatusLower === 'in_progress' || !empty($this->session_start_time);

        $isActive = $isConfirmedOrInProgress && $isTimeActive;

        // Check if ringing has timed out
        $isRingingTimedOut = false;
        if ($sessionStatusLower === 'ringing' && $this->call_initiated_at) {
            $secondsSinceCall = Carbon::parse($this->call_initiated_at)->diffInSeconds($now, false);
            if ($secondsSinceCall > $ringingTimeoutSeconds) {
                $isRingingTimedOut = true;
            }
        }

        // Determine granular availability_state
        if (in_array($statusLower, ['cancelled', 'failed'])) {
            $availabilityState = 'cancelled';
            $slotStatus = 'cancelled';
            $sessionMessage = 'Appointment is cancelled.';
        } elseif ($statusLower === 'completed' || $sessionStatusLower === 'completed') {
            $availabilityState = 'completed';
            $slotStatus = 'completed';
            $sessionMessage = 'Appointment session completed.';
        } elseif ($sessionStatusLower === 'missed') {
            $availabilityState = 'missed';
            $slotStatus = 'missed';
            $sessionMessage = 'Appointment session was missed.';
        } elseif ($acceptanceLower !== 'accepted') {
            $availabilityState = 'pending_acceptance';
            $slotStatus = 'pending_acceptance';
            $sessionMessage = 'Waiting for practitioner acceptance.';
        } elseif ($slotOver && $wasConnected) {
            // Slot ended after a successful connection: the session is over (finalised as completed by the
            // slot-end processing; shown as completed even before that runs).
            $availabilityState = 'completed';
            $slotStatus = 'completed';
            $sessionMessage = 'Session ended at the scheduled time (' . $endDt->format('h:i A') . ').';
        } elseif ($slotOver) {
            $availabilityState = 'expired';
            $slotStatus = 'missed';
            $sessionMessage = 'The scheduled slot ended at ' . $endDt->format('h:i A') . ' without a connected session.';
        } elseif ($sessionStatusLower === 'in_progress') {
            $availabilityState = 'ongoing';
            $slotStatus = 'active';
            $sessionMessage = 'Session is ongoing.';
        } elseif ($sessionStatusLower === 'ringing' && !$isRingingTimedOut) {
            $availabilityState = 'ringing';
            $slotStatus = 'active';
            $sessionMessage = 'Call is ringing. Waiting for practitioner to connect.';
        } elseif ($now->lessThan($joinStart)) {
            $availabilityState = 'too_early';
            $slotStatus = 'upcoming';
            $sessionMessage = 'Scheduled session has not started yet. It starts at ' . $startDt->format('h:i A') . ' on ' . $startDt->format('d M, Y') . '.';
        } else {
            $availabilityState = 'ready';
            $slotStatus = 'active';
            $sessionMessage = 'Session is ready. You can initiate the call.';
        }

        $attemptsCount = (int) ($this->call_attempts_count ?? 0);
        $attemptsAvailable = $attemptsCount < $maxCallAttempts;

        $canInitiateCall = $isConfirmedOrInProgress
            && in_array($availabilityState, ['ready', 'ringing'])
            && ($availabilityState !== 'ringing' || $isRingingTimedOut)
            && $isPaid
            && $attemptsAvailable;

        // Rejoin = connected session, accepted, still inside the slot (dropped call / app closed / backgrounded).
        // Rejoining never extends the slot: credentials and the session still end at the slot end.
        $canRejoin = $isConfirmedOrInProgress && $availabilityState === 'ongoing' && $isTimeActive;

        $secondsUntilOpens = $now->lessThan($joinStart) ? max(0, $now->diffInSeconds($joinStart, false)) : 0;
        $secondsUntilExpires = $now->lessThan($joinEnd) ? max(0, $now->diffInSeconds($joinEnd, false)) : 0;

        $this->sessionStateCache = [
            'duration' => $duration,
            'start_dt' => $startDt,
            'end_dt' => $endDt,
            'join_start' => $joinStart,
            'join_end' => $joinEnd,
            'is_active' => $isActive,
            'slot_status' => $slotStatus,
            'availability_state' => $availabilityState,
            'session_message' => $sessionMessage,
            'can_initiate_call' => $canInitiateCall,
            'can_rejoin' => $canRejoin,
            'slot_over' => $slotOver,
            'was_connected' => $wasConnected,
            'is_ringing' => ($availabilityState === 'ringing'),
            'is_ongoing' => ($availabilityState === 'ongoing'),
            'expect_incoming_call' => ($availabilityState === 'ringing'),
            'seconds_until_window_opens' => $secondsUntilOpens,
            'seconds_until_window_expires' => $secondsUntilExpires,
            'early_join_minutes' => $preJoinBufferMinutes,
            'late_grace_minutes' => $lateGraceMinutes,
            'ringing_timeout_seconds' => $ringingTimeoutSeconds,
            'call_attempts_count' => $attemptsCount,
            'max_call_attempts' => $maxCallAttempts,
            'extend_on_late_join' => $extendOnLateJoin,
        ];

        return $this->sessionStateCache;
    }

    /**
     * Progress text of the astrologer's booking list. Follows booking_status: a slot that
     * is over does not make a rejected, cancelled or missed booking "Completed".
     */
    public function progressStatus(): string
    {
        return [
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'rejected' => 'Cancelled',
            'missed' => 'Missed',
            'ready' => 'In Progress',
            'ringing' => 'In Progress',
            'in_progress' => 'In Progress',
        ][$this->booking_status] ?? 'Not Started';
    }

    /**
     * Normalized status shared by the Customer and Astrologer apps:
     * pending | upcoming | ready | ringing | in_progress | completed | missed | rejected | cancelled
     */
    public function getBookingStatusAttribute(): string
    {
        $status = strtolower((string) $this->getRawOriginal('status'));
        $acceptance = strtolower((string) ($this->getRawOriginal('practitioner_acceptance') ?? 'pending'));
        $session = strtolower((string) $this->getRawOriginal('session_status'));

        if ($acceptance === 'rejected') {
            return 'rejected';
        }
        if (in_array($status, ['cancelled', 'failed'], true)) {
            return 'cancelled';
        }
        if ($status === 'completed' || $session === 'completed') {
            return 'completed';
        }
        if ($session === 'missed') {
            return 'missed';
        }
        if ($acceptance !== 'accepted') {
            return 'pending';
        }
        if ($session === 'in_progress' || $status === 'in_progress') {
            // Connected session whose slot has ended is over even before slot-end processing stores it.
            return $this->computeSessionState()['availability_state'] === 'completed' ? 'completed' : 'in_progress';
        }
        $state = $this->computeSessionState()['availability_state'];
        return [
            'ringing' => 'ringing',
            'ongoing' => 'in_progress',
            'ready' => 'ready',
            'expired' => 'missed',
            'missed' => 'missed',
            'completed' => 'completed',
            'cancelled' => 'cancelled',
        ][$state] ?? 'upcoming';
    }

    /** Agora token expiry for this session: slot end + grace (config), never sooner than 2 minutes from now. */
    public function sessionTokenExpiresAt(): int
    {
        if (!config('consultation.token_expire_at_slot_end', true)) {
            return \Carbon\Carbon::now()->timestamp + 7200;
        }
        $end = $this->computeSessionState()['end_dt'];
        $expiry = $end->copy()->addSeconds((int) config('consultation.slot_end_grace_seconds', 60))->timestamp;
        return max(\Carbon\Carbon::now()->timestamp + 120, $expiry);
    }

    public function getSessionStatusAttribute($value)
    {
        $valLower = strtolower((string)$value);
        if (in_array($valLower, ['', 'pending', 'not_started'])) {
            $state = $this->computeSessionState();
            if ($state['availability_state'] === 'ready') {
                return 'ready';
            }
        }
        // A connected session is never reported as in_progress after its slot has ended.
        if ($valLower === 'in_progress' && $this->computeSessionState()['availability_state'] === 'completed') {
            return 'completed';
        }
        return $value ?: 'pending';
    }

    public function getCanRejoinAttribute()
    {
        return $this->computeSessionState()['can_rejoin'];
    }

    /** Drop the per-instance session-state cache (after the row was changed elsewhere and refreshed). */
    public function forgetSessionState(): void
    {
        $this->sessionStateCache = null;
    }

    public function getAvailabilityStateAttribute()
    {
        return $this->computeSessionState()['availability_state'];
    }

    public function getCanInitiateCallAttribute()
    {
        return $this->computeSessionState()['can_initiate_call'];
    }

    public function getIsRingingAttribute()
    {
        return $this->computeSessionState()['is_ringing'];
    }

    public function getIsOngoingAttribute()
    {
        return $this->computeSessionState()['is_ongoing'];
    }

    public function getExpectIncomingCallAttribute()
    {
        return $this->computeSessionState()['expect_incoming_call'];
    }

    public function getSecondsUntilWindowOpensAttribute()
    {
        return $this->computeSessionState()['seconds_until_window_opens'];
    }

    public function getSecondsUntilWindowExpiresAttribute()
    {
        return $this->computeSessionState()['seconds_until_window_expires'];
    }

    public function getIsSessionActiveAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getIsSlotActiveAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getCanJoinAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getCanJoinVideoAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getCanJoinCallAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getCanJoinAudioAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getAllowVideoAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getAllowCallAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getVideoActiveAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getCallActiveAttribute()
    {
        return $this->computeSessionState()['is_active'];
    }

    public function getSlotStatusAttribute()
    {
        return $this->computeSessionState()['slot_status'];
    }

    public function getSessionMessageAttribute()
    {
        return $this->computeSessionState()['session_message'];
    }

    public function getSlotStartDatetimeAttribute()
    {
        return $this->computeSessionState()['start_dt']->toDateTimeString();
    }

    public function getSlotEndDatetimeAttribute()
    {
        return $this->computeSessionState()['end_dt']->toDateTimeString();
    }

    public function getSessionActionsAttribute()
    {
        $isActive = $this->is_session_active;
        return [
            [
                'type' => 'video',
                'call_type' => 11,
                'label' => 'Join Video Session',
                'title' => 'Join Video Session',
                'session_channel' => 'agora_video',
                'is_active' => $isActive,
                'enabled' => $isActive,
                'icon' => 'videocam',
            ],
            [
                'type' => 'call',
                'call_type' => 10,
                'label' => 'Join Call',
                'title' => 'Join Call',
                'session_channel' => 'agora_call',
                'is_active' => $isActive,
                'enabled' => $isActive,
                'icon' => 'call',
            ]
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function astrologer()
    {
        return $this->belongsTo(Astrologer::class, 'astrologer_id');
    }

    public function histories()
    {
        return $this->hasMany(ScheduledBookingHistory::class, 'booking_id')->orderBy('id', 'desc');
    }

    public function callAttempts()
    {
        return $this->hasMany(ConsultationCallAttempt::class, 'booking_id')->orderBy('id', 'asc');
    }

    public function latestCallAttempt()
    {
        return $this->hasOne(ConsultationCallAttempt::class, 'booking_id')->latestOfMany();
    }

    public function logHistory($action, $performedByType = 'system', $performedById = null, $reason = null, $newStatus = null, $metadata = null)
    {
        return ScheduledBookingHistory::create([
            'booking_id' => $this->id,
            'action' => $action,
            'old_status' => $this->status,
            'new_status' => $newStatus ?? $this->status,
            'performed_by' => $performedById,
            'performed_by_type' => $performedByType,
            'reason' => $reason,
            'metadata' => $metadata,
        ]);
    }

    public function checkAndMarkMissed(): bool
    {
        // Slot-end processing without a scheduler: a slot that ended recently (same window as
        // consultation:process-sessions) is finalised on access, connected -> completed + settled once,
        // never connected -> missed, with the existing de-duplicated notifications.
        try {
            if (app(\App\Http\Controllers\API\User\ConsultationBookingController::class)->settleIfSlotEnded($this)) {
                $this->refresh();
                $this->forgetSessionState();
                return true;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Consultation slot-end settle on access failed', ['bookingId' => $this->id, 'error' => class_basename($e)]);
        }

        $statusLower = strtolower((string)$this->status);
        // Raw value: the accessor reports a past slot as missed/completed, which must not hide it here.
        $sessionStatusLower = strtolower((string)($this->getRawOriginal('session_status') ?? ''));

        if ($statusLower === 'confirmed' && in_array($sessionStatusLower, ['not_started', 'pending', '']) && $this->practitioner_acceptance === 'accepted') {
            $state = $this->computeSessionState();
            if ($state['slot_status'] === 'missed') {
                $this->session_status = 'missed';
                $this->save();
                $this->logHistory(
                    'missed',
                    'system',
                    null,
                    'Appointment marked missed because the scheduled session window expired without call initiation.',
                    $this->status,
                    [
                        'scheduled_start' => $state['start_dt']->toDateTimeString(),
                        'scheduled_end' => $state['end_dt']->toDateTimeString(),
                        'grace_end' => $state['join_end']->toDateTimeString(),
                    ]
                );
                return true;
            }
        }
        return false;
    }

    public function getServiceNameAttribute()
    {
        if ($this->is_reiki) {
            $reiki = \App\Models\ReikiService::find($this->consultation_service_id);
            if ($reiki && !empty($reiki->title)) return $reiki->title;
            return 'Reiki Healing Service';
        } else {
            $service = \App\Models\AstrologerType::find($this->consultation_service_id);
            if ($service && !empty($service->name)) return $service->name;
            return 'Consultation with Expert';
        }
    }

    public function getImagesAttribute()
    {
        $image = null;
        if ($this->is_reiki) {
            $reiki = \App\Models\ReikiService::find($this->consultation_service_id);
            if ($reiki && $reiki->image) {
                $image = asset($reiki->image);
            }
        } else {
            $service = \App\Models\AstrologerType::find($this->consultation_service_id);
            if ($service && $service->image) {
                $image = asset($service->image);
            }
        }
        
        return $image ? [$image] : [];
    }

    /**
     * The astrologer model behind this booking. Lists may replace the `astrologer` field with the astrologer's
     * name (string), so the loaded relation is used only when it really is an Astrologer.
     */
    private function astrologerModel(): ?Astrologer
    {
        $astro = $this->relationLoaded('astrologer') ? $this->getRelation('astrologer') : null;
        if ($astro instanceof Astrologer) {
            return $astro;
        }
        $id = (int) ($this->attributes['astrologer_id'] ?? 0);
        return $id > 0 ? Astrologer::find($id) : null;
    }

    public function getAstrologerNameAttribute()
    {
        $astro = $this->astrologerModel();
        if (!$astro && !empty($this->astrologer_id)) {
            $astro = Astrologer::find($this->astrologer_id);
        }
        if ($astro) {
            return !empty($astro->displayName) ? $astro->displayName : (!empty($astro->name) ? $astro->name : 'Expert');
        }
        return 'Expert';
    }

    public function getAstrologerProfileImageAttribute()
    {
        $astro = $this->astrologerModel();
        if (!$astro && !empty($this->astrologer_id)) {
            $astro = Astrologer::find($this->astrologer_id);
        }
        return $astro && !empty($astro->profileImage) ? $astro->profileImage : null;
    }

    public function getProfileImageAttribute()
    {
        return $this->getAstrologerProfileImageAttribute();
    }

    public function getProfileImageUrlAttribute()
    {
        return $this->getAstrologerProfileImageAttribute();
    }

    public function getAstrologerIdAttribute()
    {
        return (int) ($this->attributes['astrologer_id'] ?? 0);
    }
}
