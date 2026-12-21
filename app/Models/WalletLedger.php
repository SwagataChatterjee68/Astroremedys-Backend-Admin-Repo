<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletLedger extends Model
{
    protected $table = 'wallet_ledger';

    protected $fillable = [
        'user_id',
        'transaction_ref',
        'transaction_type',
        'direction',
        'funding_source',
        'amount',
        'balance_before',
        'balance_after',
        'service_type',
        'reference_id',
        'description',
    ];

    protected $casts = [
        'amount' => 'float',
        'balance_before' => 'float',
        'balance_after' => 'float',
    ];
}

