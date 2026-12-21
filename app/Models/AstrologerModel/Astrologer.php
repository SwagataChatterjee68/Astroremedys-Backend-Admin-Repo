<?php

namespace App\Models\AstrologerModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\User;

class Astrologer extends Model
{
    use HasFactory;
    protected $table = 'astrologers';
    protected $fillable = [
        'userId',
        'name',
        'displayName',
        'email',
        'contactNo',
        'gender',
        'birthDate',
        'primarySkill',
        'allSkill',
        'languageKnown',
        'profileImage',
        'charge',
        'experienceInYears',
        'dailyContribution',
        'hearAboutAstroguru',
        'isWorkingOnAnotherPlatform',
        'whyOnBoard',
        'interviewSuitableTime',
        'currentCity',
        'address',
        'mainSourceOfBusiness',
        'highestQualification',
        'degree',
        'college',
        'learnAstrology',
        'astrologerCategoryId',
        'instaProfileLink',
        'facebookProfileLink',
        'linkedInProfileLink',
        'youtubeChannelLink',
        'websiteProfileLink',
        'isAnyBodyRefer',
        'minimumEarning',
        'maximumEarning',
        'loginBio',
        'NoofforeignCountriesTravel',
        'currentlyworkingfulltimejob',
        'goodQuality',
        'biggestChallenge',
        'whatwillDo',
        'isVerified',
        'videoCallRate',
        'reportRate',
        'nameofplateform',
        'monthlyEarning',
        'referedPerson',
        'charge_usd',
        'videoCallRate_usd',
        'reportRate_usd',
        'country',
        'slug',
        'whatsappNo',
        'pancardNo',
        'aadharNo',
        'ifscCode',
        'bankBranch',
        'bankName',
        'accountType',
        'accountNumber',
        'upi',
        'accountHolderName',
        'emergency_chat_charge',
        'emergency_audio_charge',
        'emergency_video_charge',
        'emergencyCallStatus',
        'emergencyChatStatus',
        'chat_discount',
        'audio_discount',
        'video_discount',
        'isDiscountedPrice',
        'countryCode',
        'astrologer_type',
        'last_seen_at',
        'other_images',
        'aadhar_card',
        'aadhar_card_front_page',
        'aadhar_card_back_page',
        'aadhar_card_front',
        'aadhar_card_back',
        'pan_card',
        'certificate',
        'certificate_test'
    ];

    protected $casts = [
        'last_seen_at' => 'datetime'
    ];

      public function user(){
        return $this->belongsTo(User::class, 'userId');
    }

    public function scopeActuallyOnline($query)
    {
        $timeout = config('app.astrologer_online_timeout', 180);
        return $query->whereNotNull('astrologers.last_seen_at')
                     ->where('astrologers.last_seen_at', '>=', now()->subSeconds($timeout));
    }

    /**
     * Exclude internal test astrologer profile(s) from customer-facing queries.
     */
    public static function applyExcludeTestProfiles($query)
    {
        $testPhone = trim((string) config('otp.test_accounts.astrologer', ''));
        if ($testPhone === '') {
            return $query;
        }

        return $query->where(function ($q) use ($testPhone) {
            $q->whereNull('astrologers.contactNo')
              ->orWhere('astrologers.contactNo', '!=', $testPhone);
        });
    }

    public function scopeExcludeTestProfiles($query)
    {
        return static::applyExcludeTestProfiles($query);
    }

    public $appends=['charge','videoCallRate','reportRate','other_images'];

    public function getChargeAttribute($val)
    {
        /*
        $country = '';
        if(authcheck() || Auth::guard('api')->user()){
            $authCountry = isset(authcheck()['country'])?authcheck()['country']:Auth::guard('api')->user()->country;
            $country = strtolower($authCountry) == 'india' ? 'india' : 'international';
        }
        elseif(astroauthcheck() ){
            $astroCountry = isset(astroauthcheck()['country'])?astroauthcheck()['country']:Auth::guard('api')->user()->country;
            $country = strtolower($astroCountry) == 'india' ? 'india' : 'international';
        }
        return ($country=='international'?$this->charge_usd:$this->attributes['charge']);
        */

        $country = '';
        if(authcheck() || Auth::guard('api')->user()){
            $authCountryCode = isset(authcheck()['countryCode'])?authcheck()['countryCode']:Auth::guard('api')->user()->countryCode;
            $country = strtolower($authCountryCode) == '+91' ? 'india' : 'international';
        }
        elseif(astroauthcheck()){
            $astroCountryCode = isset(astroauthcheck()['countryCode'])?astroauthcheck()['countryCode']:Auth::guard('api')->user()->countryCode;
            $country = strtolower($astroCountryCode) == '+91' ? 'india' : 'international';
        }
         $amount = $country=='international' ? ($this->charge_usd ?? 0) : ($this->attributes['charge'] ?? 0);
        if(systemflag('walletType') == 'Coin'){
           $amount = $country =='international' ? convertusdtocoin($this->charge_usd ?? 0):convertinrtocoin($this->attributes['charge'] ?? 0);
        }
        return $amount;
    }



    public function getVideoCallRateAttribute($val)
    {
        /*
        $country = '';
        if(authcheck() || Auth::guard('api')->user()){
            $authCountry = isset(authcheck()['country'])?authcheck()['country']:Auth::guard('api')->user()->country;
            $country = strtolower($authCountry) == 'india' ? 'india' : 'international';
        }
        elseif(astroauthcheck()){
            $astroCountry = isset(astroauthcheck()['country'])?astroauthcheck()['country']:Auth::guard('api')->user()->country;
            $country = strtolower($astroCountry) == 'india' ? 'india' : 'international';
        }
        return ($country=='international'?$this->videoCallRate_usd:$this->attributes['videoCallRate']);
        */

        $country = '';
        if(authcheck() || Auth::guard('api')->user()){
            $authCountryCode = isset(authcheck()['countryCode'])?authcheck()['countryCode']:Auth::guard('api')->user()->countryCode;
            $country = strtolower($authCountryCode) == '+91' ? 'india' : 'international';
        }
        elseif(astroauthcheck()){
            $astroCountryCode = isset(astroauthcheck()['countryCode'])?astroauthcheck()['countryCode']:Auth::guard('api')->user()->countryCode;
            $country = strtolower($astroCountryCode) == '+91' ? 'india' : 'international';
        }

        $amount = $country=='international' ? ($this->videoCallRate_usd ?? $this->charge_usd ?? 0) : ($this->attributes['videoCallRate'] ?? $this->attributes['charge'] ?? 0);
        if(systemflag('walletType') == 'Coin'){
           $amount = $country =='international' ? convertusdtocoin($this->videoCallRate_usd ?? $this->charge_usd ?? 0):convertinrtocoin($this->attributes['videoCallRate'] ?? $this->attributes['charge'] ?? 0);
        }
        return $amount;
    }

    public function getReportRateAttribute($val)
    {
        /*
        $country = '';
        if(authcheck() || Auth::guard('api')->user()){
            $authCountry = isset(authcheck()['country'])?authcheck()['country']:Auth::guard('api')->user()->country;
            $country = strtolower($authCountry) == 'india' ? 'india' : 'international';
        }
        elseif(astroauthcheck()){
            $astroCountry = isset(astroauthcheck()['country'])?astroauthcheck()['country']:Auth::guard('api')->user()->country;
            $country = strtolower($astroCountry) == 'india' ? 'india' : 'international';
        }
        return ($country=='international'?$this->reportRate_usd:$this->attributes['reportRate']);
        */

        $country = '';
        if(authcheck() || Auth::guard('api')->user()){
            $authCountryCode = isset(authcheck()['countryCode'])?authcheck()['countryCode']:Auth::guard('api')->user()->countryCode;
            $country = strtolower($authCountryCode) == '+91' ? 'india' : 'international';
        }
        elseif(astroauthcheck()){
            $astroCountryCode = isset(astroauthcheck()['countryCode'])?astroauthcheck()['countryCode']:Auth::guard('api')->user()->countryCode;
            $country = strtolower($astroCountryCode) == '+91' ? 'india' : 'international';
        }
         $amount = $country=='international' ? ($this->reportRate_usd ?? $this->charge_usd ?? 0) : ($this->attributes['reportRate'] ?? $this->attributes['charge'] ?? 0);
        if(systemflag('walletType') == 'Coin'){
           $amount = $country =='international' ? convertusdtocoin($this->reportRate_usd ?? $this->charge_usd ?? 0):convertinrtocoin($this->attributes['reportRate'] ?? $this->attributes['charge'] ?? 0);
        }
        return $amount;
    }

    public function getDisplayNameAttribute($val)
    {
        return !empty($val) ? $val : ($this->attributes['name'] ?? null);
    }

    public function getOtherImagesAttribute($val)
    {
        $raw = $this->attributes['other_images'] ?? $val;
        if (empty($raw)) {
            return [];
        }
        $items = is_array($raw) ? $raw : json_decode($raw, true);
        if (!is_array($items)) {
            return [];
        }
        return array_values(array_filter(array_map(function ($item) {
            if (empty($item)) return null;
            if (is_string($item)) {
                $url = Str::startsWith($item, ['http://', 'https://']) ? $item : asset($item);
                $ext = strtolower(pathinfo(parse_url($item, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                $type = in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image';
                return [
                    'url' => $url,
                    'path' => $item,
                    'type' => $type,
                ];
            }
            if (is_array($item)) {
                $path = $item['url'] ?? $item['path'] ?? '';
                $url = Str::startsWith($path, ['http://', 'https://']) ? $path : asset($path);
                $ext = strtolower(pathinfo(parse_url($path, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                $type = $item['type'] ?? (in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image');
                return [
                    'url' => $url,
                    'path' => $path,
                    'type' => $type,
                ];
            }
            return null;
        }, $items)));
    }
}
