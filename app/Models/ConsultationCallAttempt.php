<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConsultationCallAttempt extends Model
{
    use HasFactory;

    protected $table = 'consultation_call_attempts';

    protected $fillable = [
        'booking_id',
        'attempt_number',
        'channel_name',
        'call_type',
        'status',
        'initiated_at',
        'accepted_at',
        'customer_joined_at',
        'astrologer_joined_at',
        'connected_at',
        'ended_at',
        'duration_seconds',
        'end_reason',
        'agora_events',
    ];

    protected $casts = [
        'attempt_number' => 'integer',
        'duration_seconds' => 'integer',
        'initiated_at' => 'datetime',
        'accepted_at' => 'datetime',
        'customer_joined_at' => 'datetime',
        'astrologer_joined_at' => 'datetime',
        'connected_at' => 'datetime',
        'ended_at' => 'datetime',
        'agora_events' => 'array',
    ];

    public function booking()
    {
        return $this->belongsTo(ConsultationBooking::class, 'booking_id');
    }

    /**
     * Append an Agora event to the attempt's audit log.
     */
    public function logAgoraEvent(string $eventType, array $payload = []): void
    {
        $events = $this->agora_events ?: [];
        $events[] = [
            'event' => $eventType,
            'payload' => $payload,
            'timestamp' => now()->toIso8601String(),
        ];
        $this->agora_events = $events;
        $this->save();
    }
}

