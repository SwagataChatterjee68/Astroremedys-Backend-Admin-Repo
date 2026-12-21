<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class ScheduledSlotReservation extends Model
{
    use HasFactory;

    protected $table = 'scheduled_slot_reservations';

    protected $fillable = [
        'astrologer_id',
        'booking_date',
        'booking_time',
        'end_time',
        'user_id',
        'is_reiki',
        'token',
        'status',
        'expires_at',
    ];

    protected $dates = [
        'booking_date',
        'expires_at',
    ];

    /**
     * Scope for active reservations
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'reserved')
                     ->where('expires_at', '>', Carbon::now());
    }

    public function astrologer()
    {
        return $this->belongsTo(\App\Models\AstrologerModel\Astrologer::class, 'astrologer_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\UserModel\User::class, 'user_id');
    }
}

