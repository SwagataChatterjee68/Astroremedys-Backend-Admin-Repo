<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ChatRequest extends Model
{
    use HasFactory;
    protected $table = 'chatrequest';
    public $timestamps = false;
    protected $fillable = [
        'astrologerId',
        'chatStatus',
        'userId',
        'chatRate',
        'totalMin',
        'deductionFromAstrologer',
        'deduction',
        'isFreeSession',
        'is_emergency',
        'chat_duration',
        'senderId',
        'receiverId',
        'chatId',
        'channelName',
        'created_at',
        'updated_at'
    ];

    public $appends = ['deduction', 'chatRate'];

    private static function isInternationalViewer(): bool
    {
        $countryCode = null;
        if (authcheck() || Auth::guard('api')->user()) {
            $authUser = authcheck();
            $countryCode = is_array($authUser)
                ? ($authUser['countryCode'] ?? null)
                : ($authUser->countryCode ?? Auth::guard('api')->user()?->countryCode ?? null);
        } elseif (astroauthcheck()) {
            $astroUser = astroauthcheck();
            $countryCode = is_array($astroUser)
                ? ($astroUser['countryCode'] ?? null)
                : ($astroUser->countryCode ?? Auth::guard('api')->user()?->countryCode ?? null);
        } elseif (Auth::guard('web')->user()) {
            return false;
        } else {
            return false;
        }

        $normalized = ltrim(trim((string) $countryCode), '+');
        if ($normalized === '' || $normalized === '91') {
            return false;
        }

        return true;
    }

    public function getDeductionAttribute($val)
    {
        $raw = $this->attributes['deduction'] ?? $val ?? 0;
        $isIntl = self::isInternationalViewer();
        $usdValue = convertinrtousd($raw, $this->inr_usd_conversion_rate ?: 1);

        $amount = $isIntl ? $usdValue : $raw;
        if (systemflag('walletType') == 'Coin') {
            $amount = $isIntl ? convertusdtocoin($usdValue) : convertinrtocoin($raw);
        }
        return $amount;
    }

    public function getChatRateAttribute($val)
    {
        $raw = $this->attributes['chatRate'] ?? $val ?? 0;
        $isIntl = self::isInternationalViewer();
        $usdValue = convertinrtousd($raw, $this->inr_usd_conversion_rate ?: 1);

        $amount = $isIntl ? $usdValue : $raw;
        if (systemflag('walletType') == 'Coin') {
            $amount = $isIntl ? convertusdtocoin($usdValue) : convertinrtocoin($raw);
        }
        return $amount;
    }
}
