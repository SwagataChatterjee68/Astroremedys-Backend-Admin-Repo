<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashbackSetting extends Model
{
    protected $table = 'cashback_settings';

    protected $fillable = [
        'service_key',
        'service_label',
        'is_enabled',
        'percentage',
        'min_order_amount',
        'updated_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'percentage' => 'float',
        'min_order_amount' => 'float',
    ];
}

