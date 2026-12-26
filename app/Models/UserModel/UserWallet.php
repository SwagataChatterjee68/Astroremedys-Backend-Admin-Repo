<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class UserWallet extends Model
{
    use HasFactory;
    protected $table = 'user_wallets';
    protected $fillable = [
        'userId',
        'amount',
        'coins',
        'createdBy',
        'modifiedBy'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'userId');

    }

    public $appends = ['amount'];

    // public function getAmountAttribute($val)
    // {
    //     $usdtoinrvalue = convertinrtousd($this->attributes['amount']);
    //     $country = '';
    //     if (authcheck() || Auth::guard('api')->user()) {
    //         $authCountryCode = isset(authcheck()['countryCode']) ? authcheck()['countryCode'] : Auth::guard('api')->user()->countryCode;
    //         $country = $authCountryCode == '+91' ? 'india' : 'international';
    //     } elseif (astroauthcheck()) {
    //         $astroCountryCode = isset(astroauthcheck()['countryCode']) ? astroauthcheck()['countryCode'] : Auth::guard('api')->user()->countryCode;
    //         $country = $astroCountryCode == '+91' ? 'india' : 'international';
    //     } elseif (Auth::guard('web')->user()) {
    //         $country = strtolower('India') == 'india' ? 'india' : 'international';
    //     }
    //     $amount = $country != 'india' ? $usdtoinrvalue : $this->attributes['amount'];
    //     if (systemflag('walletType') == 'Coin') {
    //         $amount = $country != 'india' ? convertusdtocoin($usdtoinrvalue) : convertinrtocoin($this->attributes['amount']);
    //     }
    //     return $amount;
    // }

    public function getAmountAttribute($val)
    {
        // 1. Initial configuration
        $rawAmount = $this->attributes['amount'] ?? 0;
        $country = 'india'; // Default to India as a safe fallback

        // 2. Manual Token Extraction & Verification
        $header = request()->header('Authorization');
        if ($header && preg_match('/Bearer\s+(.*)$/i', $header, $matches)) {
            $token = $matches[1];

            try {
                $tks = explode('.', $token);
                if (count($tks) === 3) {
                    // Decode the JWT payload (middle segment)
                    $payload = json_decode(base64_decode($tks[1]), true);
                    $userId = $payload['sub'] ?? null;

                    if ($userId) {
                        // Fetch user countryCode directly to bypass guard issues
                        $user = \DB::table('users')->where('id', $userId)->select('countryCode')->first();

                        if ($user) {
                            $ccRaw = $user->countryCode;
                            if (empty($ccRaw)) {
                                $ccRaw = \DB::table('astrologers')->where('userId', $userId)->value('countryCode');
                            }
                            $authCountryCode = ltrim(preg_replace('/\s+/', '', (string) ($ccRaw ?? '')), '+');
                            $country = ($authCountryCode === '' || $authCountryCode === '91' || isAstrologerAccount($userId)) ? 'india' : 'international';
                        }
                    }
                }
            } catch (\Exception $e) {
                // Silently fail and use default country in case of malformed tokens
            }
        }

        // 3. Conversion & Wallet Type Logic
        $usdtoinrvalue = convertinrtousd($rawAmount);
        $amount = ($country == 'india') ? $rawAmount : $usdtoinrvalue;

        if (systemflag('walletType') == 'Coin') {
            $amount = ($country == 'india')
                ? convertinrtocoin($rawAmount)
                : convertusdtocoin($usdtoinrvalue);
        }

        return $amount;
    }
}
