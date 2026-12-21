<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReferralSettingAudit extends Model
{
    use HasFactory;

    protected $table = 'referral_setting_audits';

    protected $fillable = [
        'admin_id',
        'admin_name',
        'old_is_active',
        'new_is_active',
        'old_amount',
        'new_amount',
        'old_max_user_limit',
        'new_max_user_limit',
    ];

    protected $casts = [
        'old_is_active' => 'boolean',
        'new_is_active' => 'boolean',
        'old_amount' => 'float',
        'new_amount' => 'float',
        'old_max_user_limit' => 'integer',
        'new_max_user_limit' => 'integer',
    ];
}

