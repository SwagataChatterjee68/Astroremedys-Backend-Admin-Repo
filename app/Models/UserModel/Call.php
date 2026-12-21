<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Call extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'astrologer_id',
        'channel_name',
        'agora_token',
        'type',
        'status',
        'duration',
        'rate_per_min',
        'total_amount',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'duration' => 'integer',
        'rate_per_min' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function astrologer()
    {
        return $this->belongsTo(\App\Models\AstrologerModel\Astrologer::class, 'astrologer_id');
    }
}
