<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledBookingHistory extends Model
{
    use HasFactory;

    protected $table = 'scheduled_booking_histories';

    protected $fillable = [
        'booking_id',
        'action',
        'old_status',
        'new_status',
        'performed_by',
        'performed_by_type',
        'reason',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function booking()
    {
        return $this->belongsTo(ConsultationBooking::class, 'booking_id');
    }
}

