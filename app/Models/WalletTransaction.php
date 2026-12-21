<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class WalletTransaction extends Model
{
    use HasFactory;
    protected $table = 'wallettransaction';
    public $timestamps = false;

    public $appends = ['amount'];

    /**
     * When true, getAmountAttribute() returns the stored INR amount without
     * applying authentication-based USD conversion (used by astrologer wallet APIs).
     */
    public bool $preserveInr = false;

    public function asInr(): self
    {
        $this->preserveInr = true;
        return $this;
    }

    public function getInrAmountAttribute(): float
    {
        return round((float) ($this->attributes['amount'] ?? 0), 2);
    }

    protected $fillable = [
        'callId',
        'inr_usd_conversion_rate',
        'amount',
        'coin',
        'userId',
        'transactionType',
        'orderId',
        'puja_recommend_id',
        'created_at',
        'updated_at',
        'createdBy',
        'modifiedBy',
        'isCredit',
        'walletType',
        'astrologerId',
        'aiAstrologerId',
    ];


    public function getAmountAttribute($val)
    {
        $rawAmount = (float) ($this->attributes['amount'] ?? 0);
        if ($this->preserveInr) {
            return $rawAmount;
        }

        $usdtoinrvalue = convertinrtousd($rawAmount, $this->inr_usd_conversion_rate ?: 1);
        $country = '';
        if (authcheck() || Auth::guard('api')->user()) {
            $authCountryCode = isset(authcheck()['countryCode']) ? authcheck()['countryCode'] : Auth::guard('api')->user()->countryCode;
            $normalizedCode = ltrim(trim((string) ($authCountryCode ?? '')), '+');
            $country = $normalizedCode === '91' ? 'india' : 'international';
        } elseif (astroauthcheck()) {
            $astroCountryCode = isset(astroauthcheck()['countryCode']) ? astroauthcheck()['countryCode'] : (Auth::guard('api')->user()->countryCode ?? '');
            $normalizedCode = ltrim(trim((string) ($astroCountryCode ?? '')), '+');
            $country = $normalizedCode === '91' ? 'india' : 'international';
        } elseif (Auth::guard('web')->user()) {
            $country = 'india';
        }
        $amount = $country != 'india' ? $usdtoinrvalue : $rawAmount;
        if (systemflag('walletType') == 'Coin') {
            $amount = $country != 'india' ? convertusdtocoin($usdtoinrvalue) : convertinrtocoin($rawAmount);
        }
        return $amount;
    }
}
