<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashbackSettingAudit extends Model
{
    protected $table = 'cashback_setting_audits';

    protected $fillable = [
        'service_key',
        'old_enabled',
        'new_enabled',
        'old_percentage',
        'new_percentage',
        'old_min_amount',
        'new_min_amount',
        'changed_by',
        'changed_by_name',
    ];

    protected $casts = [
        'old_enabled' => 'boolean',
        'new_enabled' => 'boolean',
        'old_percentage' => 'float',
        'new_percentage' => 'float',
        'old_min_amount' => 'float',
        'new_min_amount' => 'float',
    ];
}

