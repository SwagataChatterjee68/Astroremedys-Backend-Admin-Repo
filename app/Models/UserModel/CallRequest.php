<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CallRequest extends Model
{
    use HasFactory;
    protected $table = 'callrequest';
    public $timestamps = false;
    protected $fillable = [
        'astrologerId',
        'callStatus',
        'userId',
        'totalMin',
        'callRate',
        'deductionFromAstrologer',
        'deduction',
        'sId',
        'channelName',
        'chatId',
        'created_at',
        'sId1',
		'isFreeSession',
        'call_type',
		'call_duration',
		'call_method',
		'validated_till',
		'is_emergency',
		'IsSchedule',
		'schedule_date',
		'schedule_time',
        'inr_usd_conversion_rate',
    ];

    public $appends=['deduction','callRate'];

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

    public function getCallRateAttribute($val)
    {
        $raw = $this->attributes['callRate'] ?? $val ?? 0;
        $isIntl = self::isInternationalViewer();
        $usdValue = convertinrtousd($raw, $this->inr_usd_conversion_rate ?: 1);

        $amount = $isIntl ? $usdValue : $raw;
        if (systemflag('walletType') == 'Coin') {
            $amount = $isIntl ? convertusdtocoin($usdValue) : convertinrtocoin($raw);
        }
        return $amount;
    }
}
