<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    use HasFactory;

    protected $table = 'promo_codes';

    protected $fillable = [
        'code',
        'discount_percentage',
        'max_discount_amount',
        'min_order_amount',
        'total_usage_limit',
        'per_user_usage_limit',
        'applicable_services',
        'first_time_only',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'discount_percentage' => 'float',
        'max_discount_amount' => 'float',
        'min_order_amount' => 'float',
        'total_usage_limit' => 'integer',
        'per_user_usage_limit' => 'integer',
        'applicable_services' => 'array',
        'first_time_only' => 'boolean',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function usages(): HasMany
    {
        return $this->hasMany(PromoCodeUsage::class, 'promo_code_id');
    }

    public function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = strtoupper(trim($value));
    }
}

