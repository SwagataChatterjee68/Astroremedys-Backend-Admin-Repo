<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class PujaOrder extends Model
{
    use HasFactory;

    protected $table = 'puja_orders';
    public $timestamps = false;
    protected $fillable = [
        'astrologer_id',
        'user_id',
        'puja_id',
        'puja_name',
        'package_id',
        'package_name',
        'package_person',
        'address_id',
        'address_name',
        'gotra',
        'address_number',
        'address_flatno',
        'address_ locality',
        'address_city',
        'address_state',
        'address_country',
        'address_pincode',
        'order_price',
        'order_gst_amount',
        'order_total_price',
        'payment_type',
        'payment_id',
        'payment_status',
        'address_landmark',
        'puja_order_status',
        'puja_video',
        'puja_start_datetime',
        'puja_end_datetime',
        'astrologer_joined_at',
        'is_puja_approved',
        'inr_usd_conversion_rate',
        'reminder_sent',
        'puja_duration',
        'puja_refund_status',
        'refund_status',
        'status',
        'pandit_acceptance',
        'pandit_accepted_at',
        'pandit_rejection_reason',
        'actual_start_time',
        'actual_end_time',
        'cancelled_by',
        'cancellation_reason',
        'cancelled_at',
        'refund_amount',
        'refund_method',
        'refund_txn_id',
        'completion_photos',
        'completion_videos',
        'completion_notes',
        'proof_uploaded_at'
    ];

    public function histories()
    {
        return $this->hasMany(PujaOrderHistory::class, 'puja_order_id')->orderBy('id', 'desc');
    }

    public function logHistory($action, $performedByType = 'system', $performedById = null, $notes = null, $newStatus = null)
    {
        return PujaOrderHistory::create([
            'puja_order_id' => $this->id,
            'action' => $action,
            'performed_by_type' => $performedByType,
            'performed_by_id' => $performedById,
            'previous_status' => $this->status ?? $this->puja_order_status,
            'new_status' => $newStatus ?? $this->status ?? $this->puja_order_status,
            'notes' => $notes,
        ]);
    }


    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function package()
    {
        return $this->belongsTo(Pujapackage::class, 'package_id');
    }

    public function puja()
    {
        return $this->belongsTo(Puja::class, 'puja_id');
    }

    public function astrologer()
    {
        return $this->belongsTo(Astrologer::class, 'astrologer_id');
    }

    public function orderAddress()
    {
        return $this->belongsTo(\App\Models\UserModel\OrderAddress::class, 'address_id');
    }

    /**
     * Enriches the PujaOrder instance with all customer form fields, address details,
     * payment status, schedule formatting, and completion proofs for mobile and web views.
     * When $hidePhoneNumber is true (e.g. for Astrologer views), phone/contact numbers are stripped.
     */
    public function enrichWithFormAndCustomerDetails($hidePhoneNumber = false)
    {
        $address = $this->orderAddress;
        if (!$address && !empty($this->address_id)) {
            $address = \App\Models\UserModel\OrderAddress::find($this->address_id);
        }
        if (!$address && !empty($this->user_id)) {
            $address = \App\Models\UserModel\OrderAddress::where('userId', $this->user_id)->latest('id')->first();
        }

        $user = $this->user;
        if (!$user && !empty($this->user_id)) {
            $user = \App\Models\User::find($this->user_id);
        }

        // 1. Gotra
        $gotra = $this->gotra;
        if (empty($gotra) && $address && !empty($address->gotra)) {
            $gotra = $address->gotra;
        }
        if (empty($gotra) && $user && !empty($user->gotra)) {
            $gotra = $user->gotra;
        }
        $gotra = $gotra ?: 'N/A';
        $this->gotra = $gotra;
        $this->userGotra = $gotra;

        // 2. Names
        $billingName = $this->address_name ?: ($address ? $address->name : ($user ? $user->name : ''));
        $customerName = ($user ? $user->name : '') ?: $billingName;
        $this->billing_name = $billingName;
        $this->billingName = $billingName;
        $this->customer_name = $customerName;
        $this->customerName = $customerName;
        $this->userName = $customerName;
        if (empty($this->address_name)) {
            $this->address_name = $billingName;
        }

        // 3. Contact Number (Hidden for Astrologers)
        $phoneNumber = $hidePhoneNumber ? null : ($this->address_number ?: ($address ? $address->phoneNumber : ($user ? $user->contactNo : null)));
        $this->mobile_number = $phoneNumber;
        $this->mobileNumber = $phoneNumber;
        $this->phoneNumber = $phoneNumber;
        $this->phone_number = $phoneNumber;
        $this->contact_number = $phoneNumber;
        $this->contactNo = $phoneNumber;
        $this->userContactNo = $phoneNumber;
        $this->address_number = $phoneNumber;

        if ($hidePhoneNumber) {
            if ($this->relationLoaded('orderAddress') && $this->orderAddress) {
                $this->orderAddress->phoneNumber = null;
            }
            if ($this->relationLoaded('user') && $this->user) {
                $this->user->contactNo = null;
            }
            if ($address) {
                $address->phoneNumber = null;
            }
            if ($user) {
                $user->contactNo = null;
            }
        }

        // 4. Email
        $email = ($address ? $address->email : null) ?: ($user ? $user->email : null);
        $this->email = $email;
        $this->user_email = $email;
        $this->userEmail = $email;

        // 5. Address Components
        $flatNo = $this->address_flatno ?: ($address ? $address->flatNo : '');
        $locality = ($address ? $address->locality : null) ?: ($this->address_locality ?: ($this->{'address_ locality'} ?? ''));
        $landmark = $this->address_landmark ?: ($address ? $address->landmark : '');
        $city = $this->address_city ?: ($address ? $address->city : '');
        $state = $this->address_state ?: ($address ? $address->state : '');
        $country = $this->address_country ?: ($address ? $address->country : 'India');
        $pincode = $this->address_pincode ?: ($address ? $address->pincode : '');

        $this->flat_no = $flatNo;
        $this->flatNo = $flatNo;
        $this->building = $flatNo;
        $this->address_flatno = $flatNo;

        $this->locality = $locality;
        $this->street = $locality;
        $this->address_locality = $locality;

        $this->landmark = $landmark;
        $this->address_landmark = $landmark;

        $this->city = $city;
        $this->address_city = $city;

        $this->state = $state;
        $this->address_state = $state;

        $this->country = $country;
        $this->address_country = $country;

        $this->pincode = $pincode;
        $this->pin_code = $pincode;
        $this->address_pincode = $pincode;

        $cityStateCountry = ($address ? $address->city_state_country : null) ?: implode(', ', array_filter([$city, $state, $country]));
        $this->city_state_country = $cityStateCountry;

        $fullAddrParts = array_filter([$flatNo, $locality, $landmark, $city, $state, $country, $pincode]);
        $fullAddress = implode(', ', $fullAddrParts);
        $this->address = $fullAddress;
        $this->full_address = $fullAddress;
        $this->fullAddress = $fullAddress;
        $this->formatted_address = $fullAddress;

        // 6. Structured customer_details & form_details object
        $formDetails = [
            'billing_name' => $billingName,
            'customer_name' => $customerName,
            'mobile_number' => $phoneNumber,
            'email' => $email,
            'gotra' => $gotra,
            'flat_building' => $flatNo,
            'street_locality' => $locality,
            'landmark' => $landmark,
            'pincode' => $pincode,
            'city' => $city,
            'state' => $state,
            'country' => $country,
            'city_state_country' => $cityStateCountry,
            'full_address' => $fullAddress,
        ];
        $this->form_details = $formDetails;
        $this->formDetails = $formDetails;
        $this->customer_details = $formDetails;
        $this->customerDetails = $formDetails;

        // 7. Order Address Model/Object
        $this->order_address = [
            'id' => $address ? $address->id : $this->address_id,
            'userId' => $this->user_id,
            'name' => $billingName,
            'gotra' => $gotra,
            'phoneNumber' => $phoneNumber,
            'email' => $email,
            'flatNo' => $flatNo,
            'locality' => $locality,
            'landmark' => $landmark,
            'city' => $city,
            'state' => $state,
            'country' => $country,
            'city_state_country' => $cityStateCountry,
            'pincode' => $pincode,
            'fullAddress' => $fullAddress,
        ];
        $this->orderAddress = $this->order_address;

        // 8. Schedule
        if (!empty($this->puja_start_datetime)) {
            try {
                $startCarbon = \Carbon\Carbon::parse($this->puja_start_datetime);
                $this->booking_date = $startCarbon->format('Y-m-d');
                $this->booking_time = $startCarbon->format('h:i A');
                $this->schedule_display = $startCarbon->format('D, d M Y, h:i a');
            } catch (\Throwable $e) {}
        }
        $this->duration = ((int)($this->puja_duration ?: 30)) . ' mins';

        // 9. Payment
        $paymentStatus = !empty($this->payment_status) ? $this->payment_status : 'Paid';
        $this->payment_status = $paymentStatus;
        $this->paymentStatus = $paymentStatus;
        $paymentMethod = !empty($this->payment_type) ? $this->payment_type : 'online';
        $this->payment_method = $paymentMethod;
        $this->paymentMethod = $paymentMethod;

        $rawAmount = $this->getRawOriginal('order_total_price') ?: $this->getRawOriginal('order_price') ?: ($this->attributes['order_total_price'] ?? ($this->attributes['order_price'] ?? 0));
        $amount = number_format((float)$rawAmount, 2, '.', '');
        $this->amount = $amount;
        $this->total_amount = $amount;
        $this->order_total_price = (float)$amount;
        $this->order_price = (float)($this->getRawOriginal('order_price') ?: $amount);

        // 10. Refund
        $refundAmount = number_format((float)($this->refund_amount ?: 0), 2, '.', '');
        $this->refund_amount = $refundAmount;
        $this->refundAmount = $refundAmount;
        $refundStatus = $this->refund_status;
        if (empty($refundStatus)) {
            $refundStatus = ($this->puja_refund_status || (float)$refundAmount > 0) ? 'Refunded' : 'Not Applicable';
        }
        $this->refund_status = $refundStatus;
        $this->refundStatus = $refundStatus;

        // 11. Completion Proofs
        $formatMediaUrl = function($path) {
            if (empty($path)) return '';
            if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) {
                if (str_contains($path, '/storage/uploads/') && !str_contains($path, '/public/storage/uploads/')) {
                    return str_replace('/storage/uploads/', '/public/storage/uploads/', $path);
                }
                return $path;
            }
            $clean = ltrim($path, '/');
            if (!\Illuminate\Support\Str::startsWith($clean, 'public/')) {
                $clean = 'public/' . $clean;
            }
            return asset($clean);
        };

        $photos = !empty($this->completion_photos) ? (is_array($this->completion_photos) ? $this->completion_photos : json_decode($this->completion_photos, true)) : [];
        $this->completion_photos = array_map($formatMediaUrl, $photos ?: []);
        $videos = !empty($this->completion_videos) ? (is_array($this->completion_videos) ? $this->completion_videos : json_decode($this->completion_videos, true)) : [];
        $this->completion_videos = array_map($formatMediaUrl, $videos ?: []);

        $hasPhotos = !empty($this->completion_photos) && count($this->completion_photos) > 0;
        $this->proof_status = $hasPhotos ? 'Available' : 'Not submitted';
        $this->proofStatus = $this->proof_status;

        return $this;
    }

    public function getImagesAttribute()
    {
        $puja = \App\Models\Puja::find($this->puja_id);
        return $puja ? $puja->puja_images : [];
    }



    //   public function Pujabroadcast($userid = 0, $returnHtml = true)
    //     {
    //         $currentDatetime = \Carbon\Carbon::now();
    //         $roomId = "puja_" . encrypt_to($this->id);
    //         $userid = $userid > 0 ? $userid : $this->user_id;

    //         if ($this->puja_start_datetime <= $currentDatetime && $this->puja_end_datetime >= $currentDatetime) {
    //             if ($returnHtml) {
    //                 // Return the full HTML link
    //                 return '<a href="' . route('broadcast.view', [$roomId, encrypt_to($userid)]) . '" class="puja-brodcast-btn">Join <span class="blinking-text">Live</span></a>';
    //             } else {
    //                 // Return only the URL
    //                 return route('broadcast.view', [$roomId, encrypt_to($userid)]);
    //             }
    //         } elseif ($this->puja_start_datetime > $currentDatetime) {
    //             return 'Link will be available soon';
    //         } else {
    //             return 'Completed';
    //         }
    //     }

    public function Pujabroadcast($userid = 0, $returnHtml = true)
    {
        $currentDatetime = \Carbon\Carbon::now();
        $roomId = "puja_" . encrypt_to($this->id);
        $userid = $userid > 0 ? $userid : $this->user_id;

        $pujaEndDatetime = \Carbon\Carbon::parse($this->puja_end_datetime);
        $pujaEndGraceTime = $pujaEndDatetime->copy()->addHours(2); // 2 hours after puja_end_datetime

        $puja_ended=\App\Models\Puja::where('id',$this->puja_id)->first();
        // First, if puja is manually ended
        if ($puja_ended && $puja_ended->isPujaEnded) {
            return 'Completed';
        }

        // If current time is between start and end + 2 hours
        if ($this->puja_start_datetime <= $currentDatetime && $currentDatetime <= $pujaEndGraceTime) {

            if ($returnHtml) {
                return '<a href="' . route('broadcast.view', [$roomId, encrypt_to($userid)]) . '" class="puja-brodcast-btn">Join <span class="blinking-text">Live</span></a>';
            } else {
                return route('broadcast.view', [$roomId, encrypt_to($userid)]);
            }
        }

        // If puja has not started yet
        if ($this->puja_start_datetime > $currentDatetime) {
            return 'Link will be available soon';
        }

        // Otherwise completed
        return 'Incomplete Puja';
    }

    public function getPujabroadcastAttribute()
    {
        return $this->Pujabroadcast($this->user_id);
    }


     public function getOrderPriceAttribute($val)
     {
         $rawPrice = $this->attributes['order_price'] ?? 0;
         $country = 'india';

         if (authcheck() || Auth::guard('api')->user()) {
             $authCountryCode = isset(authcheck()['countryCode']) ? authcheck()['countryCode'] : (Auth::guard('api')->user()->countryCode ?? '+91');
             $country = strtolower((string)$authCountryCode) == '+91' ? 'india' : 'international';
         } elseif (astroauthcheck()) {
             $astroCountryCode = isset(astroauthcheck()['countryCode']) ? astroauthcheck()['countryCode'] : '+91';
             $country = strtolower((string)$astroCountryCode) == '+91' ? 'india' : 'international';
         } elseif (Auth::guard('web')->user()) {
             $country = 'india';
         } elseif (!empty($this->address_country) || !empty($this->addressCountryCode)) {
             $c = strtolower((string)($this->address_country ?? ''));
             $code = strtolower((string)($this->addressCountryCode ?? ''));
             if ($c === 'india' || $code === '+91' || $code === '91') {
                 $country = 'india';
             } elseif (!empty($c) || !empty($code)) {
                 $country = 'international';
             }
         }

         if ($country === 'international') {
             $usdtoinrvalue = convertinrtousd($rawPrice, $this->inr_usd_conversion_rate ?: 1);
             return systemflag('walletType') == 'Coin' ? convertusdtocoin($usdtoinrvalue) : $usdtoinrvalue;
         }

         return systemflag('walletType') == 'Coin' ? convertinrtocoin($rawPrice) : (float)$rawPrice;
     }

     public function getOrderTotalPriceAttribute($val)
     {
         $rawPrice = $this->attributes['order_total_price'] ?? ($this->attributes['order_price'] ?? 0);
         $country = 'india';

         if (authcheck() || Auth::guard('api')->user()) {
             $authCountryCode = isset(authcheck()['countryCode']) ? authcheck()['countryCode'] : (Auth::guard('api')->user()->countryCode ?? '+91');
             $country = strtolower((string)$authCountryCode) == '+91' ? 'india' : 'international';
         } elseif (astroauthcheck()) {
             $astroCountryCode = isset(astroauthcheck()['countryCode']) ? astroauthcheck()['countryCode'] : '+91';
             $country = strtolower((string)$astroCountryCode) == '+91' ? 'india' : 'international';
         } elseif (Auth::guard('web')->user()) {
             $country = 'india';
         } elseif (!empty($this->address_country) || !empty($this->addressCountryCode)) {
             $c = strtolower((string)($this->address_country ?? ''));
             $code = strtolower((string)($this->addressCountryCode ?? ''));
             if ($c === 'india' || $code === '+91' || $code === '91') {
                 $country = 'india';
             } elseif (!empty($c) || !empty($code)) {
                 $country = 'international';
             }
         }

         if ($country === 'international') {
             $usdtoinrvalue = convertinrtousd($rawPrice, $this->inr_usd_conversion_rate ?: 1);
             return systemflag('walletType') == 'Coin' ? convertusdtocoin($usdtoinrvalue) : $usdtoinrvalue;
         }

         return systemflag('walletType') == 'Coin' ? convertinrtocoin($rawPrice) : (float)$rawPrice;
     }
}
