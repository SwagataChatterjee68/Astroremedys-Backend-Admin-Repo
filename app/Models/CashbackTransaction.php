<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashbackTransaction extends Model
{
    protected $table = 'cashback_transactions';

    protected $fillable = [
        'user_id',
        'service_type',
        'reference_id',
        'eligible_amount',
        'cashback_percentage',
        'cashback_amount',
        'reversed_amount',
        'status',
        'idempotency_key',
        'credited_at',
        'reversed_at',
    ];

    protected $casts = [
        'eligible_amount' => 'float',
        'cashback_percentage' => 'float',
        'cashback_amount' => 'float',
        'reversed_amount' => 'float',
        'credited_at' => 'datetime',
        'reversed_at' => 'datetime',
    ];
}

