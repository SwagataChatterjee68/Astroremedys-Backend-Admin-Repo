<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoCodeUsage extends Model
{
    use HasFactory;

    public const STATUS_RESERVED = 'RESERVED';
    public const STATUS_USED = 'USED';
    public const STATUS_RELEASED = 'RELEASED';

    protected $table = 'promo_code_usages';

    protected $fillable = [
        'promo_code_id',
        'user_id',
        'service_type',
        'booking_id',
        'order_id',
        'payment_reference',
        'original_amount',
        'discount_amount',
        'final_amount',
        'status',
        'reservation_expires_at',
    ];

    protected $casts = [
        'promo_code_id' => 'integer',
        'user_id' => 'integer',
        'booking_id' => 'integer',
        'order_id' => 'integer',
        'original_amount' => 'float',
        'discount_amount' => 'float',
        'final_amount' => 'float',
        'reservation_expires_at' => 'datetime',
    ];

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class, 'promo_code_id');
    }
}

