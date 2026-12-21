<?php

namespace App\Models\UserModel;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AiReadingOrder extends Model
{
    use HasFactory;

    protected $table = 'ai_reading_orders';

    protected $fillable = [
        'user_id',
        'reading_type',
        'right_hand_image',
        'left_hand_image',
        'face_image',
        'amount',
        'wallet_transaction_id',
        'status',
        'ai_response_json',
        'pdf_url',
        'failure_reason',
    ];

    protected $casts = [
        'ai_response_json' => 'array',
        'amount' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function walletTransaction()
    {
        return $this->belongsTo(WalletTransaction::class, 'wallet_transaction_id');
    }

    public function getRightHandImageUrlAttribute()
    {
        if (empty($this->right_hand_image)) return null;
        if (Str::startsWith($this->right_hand_image, ['http://', 'https://'])) {
            return $this->right_hand_image;
        }
        $clean = ltrim($this->right_hand_image, '/');
        return Str::startsWith($clean, 'public/') ? asset($clean) : asset('public/' . $clean);
    }

    public function getLeftHandImageUrlAttribute()
    {
        if (empty($this->left_hand_image)) return null;
        if (Str::startsWith($this->left_hand_image, ['http://', 'https://'])) {
            return $this->left_hand_image;
        }
        $clean = ltrim($this->left_hand_image, '/');
        return Str::startsWith($clean, 'public/') ? asset($clean) : asset('public/' . $clean);
    }

    public function getFaceImageUrlAttribute()
    {
        if (empty($this->face_image)) return null;
        if (Str::startsWith($this->face_image, ['http://', 'https://'])) {
            return $this->face_image;
        }
        $clean = ltrim($this->face_image, '/');
        return Str::startsWith($clean, 'public/') ? asset($clean) : asset('public/' . $clean);
    }
}

