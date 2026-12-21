<?php

namespace App\Models;

use App\Models\UserModel\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    use HasFactory;

    protected $table = 'referrals';

    protected $fillable = [
        'referrer_user_id',
        'referred_user_id',
        'referral_code',
        'status',
        'reward_amount',
        'wallet_transaction_id',
        'wallet_ledger_ref',
        'credited_at',
        'failure_reason',
    ];

    protected $casts = [
        'reward_amount' => 'float',
        'credited_at' => 'datetime',
    ];

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_user_id');
    }

    public function referred()
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }
}

