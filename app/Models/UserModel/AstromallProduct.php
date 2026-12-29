<?php

namespace App\Models\UserModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AstromallProduct extends Model
{
    use HasFactory;
    protected $table = 'astromall_products';
    protected $fillable = [
        'name',
        'features',
        'productImage',
        'other_images',
        'productCategoryId',
        'productSubCategoryId',
        'amount',
        'usd_amount',
        'delivery_charge',
        'description',
        'createdBy',
        'modifiedBy',
        'slug',
        'is_best_selling',
    ];

    public function productSubCategory()
    {
        return $this->belongsTo(ProductSubCategory::class, 'productSubCategoryId', 'id');
    }


    public function getAmountAttribute($val)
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
        return ($country=='international'?$this->usd_amount:$val);
        */

        $val = $val ?? ($this->attributes['amount'] ?? 0);
        $country = '';
        if(authcheck() || Auth::guard('api')->user()){
            $authCountryCode = isset(authcheck()['countryCode'])?authcheck()['countryCode']:Auth::guard('api')->user()->countryCode;
            $country = viewerUsesRupees($authCountryCode) ? 'india' : 'international';
        }
        elseif(astroauthcheck()){
            $country = 'india';
        }
        $amount = $country=='international' ? ($this->usd_amount ?: $val) : $val;
        if(systemflag('walletType') == 'Coin'){
           $amount = $country =='international' ? convertusdtocoin($this->usd_amount):convertinrtocoin($val);
        }
        return $amount;

    }

    public $appends = ['other_images', 'old_price'];

    /** Actual price for the app, shown crossed out next to "amount". Null when there is no discount. */
    public function getOldPriceAttribute(): ?float
    {
        return (float) ($this->attributes['mrp'] ?? 0) > 0
            ? \App\Services\ShopProductService::oldPrice($this, (float) $this->amount, systemflag('walletType'))
            : null;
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

