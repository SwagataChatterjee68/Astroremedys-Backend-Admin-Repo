<?php

use App\Models\AdminModel\SystemFlag;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Session\Session;
use App\Models\Puja;
use App\Models\PujaOrder;
use App\Models\Pujapackage;
use App\Models\UserModel\OrderAddress;
use App\Models\UserModel\User;
use App\Models\UserModel\UserWallet;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Models\AstrologerModel\Astrologer;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Str;
use App\Models\UserModel\CallRequest;
use Illuminate\Http\Request;

/*
    * Get Config data
    * @return array.
    *-------------------------------------------------------- */

if (!function_exists('isAstrologerAccount')) {
    // Astrologer and customer accounts are separate users (an astrologer cannot log in to the customer app).
    function isAstrologerAccount($userId): bool
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return false;
        }
        $memo = request()->attributes;
        $key = 'is_astrologer_account_' . $userId;
        if (!$memo->has($key)) {
            $memo->set($key, DB::table('astrologers')->where('userId', $userId)->exists());
        }
        return $memo->get($key);
    }

    // Rupee accounts: Indian customers, and every astrologer whatever their country code.
    // Anything charged to an account must use the same rule as what the account is shown.
    function accountUsesRupees($userId): bool
    {
        return User::where('id', $userId)->where('countryCode', '+91')->exists() || isAstrologerAccount($userId);
    }

    // Same rule for the logged-in viewer whose country code is already known.
    function viewerUsesRupees($countryCode): bool
    {
        if ((string) $countryCode === '+91') {
            return true;
        }
        $viewer = authcheck() ?: Auth::guard('api')->user();
        return $viewer ? isAstrologerAccount($viewer->id) : false;
    }
}

if (!function_exists('authcheck')) {
function authcheck()
{
    $session = new Session();
    $token = $session->get('token');

    if ($token) {
        try {
            JWTAuth::setToken($token);
            $user = JWTAuth::authenticate();

            if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
                return false;
            }

            return $user;
        } catch (\Exception $e) {
            return false;
        }
    }

    return false;
}

}

function astroauthcheck()
{
    $session = new Session();
    $token = $session->get('astrotoken');

    if ($token) {
        try {
            JWTAuth::setToken($token);
            $user = JWTAuth::authenticate();

            if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
                return false;
            }

            $astrologer = DB::table('astrologers')
                ->where('astrologers.userId', '=', $user->id)
                ->where('astrologers.isDelete', '=', 0)
                ->whereNull('astrologers.deleted_at')
                ->select('astrologers.id as astrologerId')
                ->first();

            if (empty($astrologer)) {
                return false;
            }

            $user->astrologerId = $astrologer->astrologerId;

            return $user;
        } catch (\Exception $e) {
            return false;
        }
    }

    return false;
}



if (!function_exists('getConfig')) {
    function getConfig($item = null)

    {

        // print_r(PAY_PAGE_CONFIG);die;
        // try {
        // if (!@include_once(PAY_PAGE_CONFIG)) {
        //     throw new Exception('file does not exist');
        // } else {

        $paypagePayment = config('paypage-payment');

        $payments = $paypagePayment['techAppConfig']['payments']['gateway_configuration'];

        $paymentdata = DB::table('systemflag')
            ->join('flaggroup', 'flaggroup.id', '=', 'systemflag.flagGroupId')
            ->select('systemflag.*', 'flaggroup.flagGroupName', 'flaggroup.isActive as flaggroupisactive')
            ->where('flaggroup.parentFlagGroupId', 2)
            ->get();



        foreach ($paymentdata as $datas) {
            $provider = $datas->flagGroupName;
            $flaggroupisactive = $datas->flagGroupName;
            if (!isset($paypagePayment['techAppConfig']['payments']['gateway_configuration'][$provider])) {
                $paypagePayment['techAppConfig']['payments']['gateway_configuration'][$provider] = [];
            }

            // Assign the value to the appropriate key
            $paypagePayment['techAppConfig']['payments']['gateway_configuration'][$provider][$datas->name] = $datas->value;

            // Check if the current row contains currency, currency symbol, test mode, and isActive
            if ($datas->name === 'currency' . $datas->flagGroupId) {
                $paypagePayment['techAppConfig']['payments']['gateway_configuration'][$provider]['currency'] = $datas->value;
            } elseif ($datas->name === 'currencySymbol' . $datas->flagGroupId) {
                $paypagePayment['techAppConfig']['payments']['gateway_configuration'][$provider]['currencySymbol'] = $datas->value;
            } elseif ($datas->name === 'testMode' . $datas->flagGroupId) {
                $paypagePayment['techAppConfig']['payments']['gateway_configuration'][$provider]['testMode'] = $datas->value;
            } elseif ($datas->flaggroupisactive == 1) {
                $paypagePayment['techAppConfig']['payments']['gateway_configuration'][$provider]['enable'] = true;
            } elseif ($datas->flaggroupisactive == 0) {
                $paypagePayment['techAppConfig']['payments']['gateway_configuration'][$provider]['enable'] = false;
            }
        }

        return $paypagePayment;


        // }
        // } catch (\Exception $e) {
        //     throw new \Exception("PAY_PAGE_CONFIG - Missing config path constant", 1);
        // }
    }
}

/*
      * Get the technical items from tech items
      *
      *
      * @return mixed
      *-------------------------------------------------------- */

if (!function_exists('configItem')) {
    function configItem()
    {
        $getConfig  = getConfig();
        $getItem    = $getConfig['techAppConfig'];
        return $getItem;
    }
}

/*
      * Get the technical items from tech items
      *
      *
      * @return mixed
      *-------------------------------------------------------- */

if (!function_exists('configItemData')) {
    function configItemData($key, $default = null)
    {
        $getConfig  = getConfig();
        $data    = $getConfig['techAppConfig'];
        return getArrayItem($data, $key, $default);
    }
}

/*
      * Get the technical items from tech items
      *
      *
      * @return mixed
      *-------------------------------------------------------- */

if (!function_exists('getPublicConfigItem')) {
    function getPublicConfigItem()
    {
        $getConfig  = getConfig();
        $getItem    = $getConfig['techAppConfig']['payments']['gateway_configuration'];

        foreach ($getItem as $itemKey => $item) {
            if (!empty($item['privateItems'])) {
                foreach ($item['privateItems'] as $privateItem) {
                    if (isset($getItem[$itemKey][$privateItem])) {
                        unset($getItem[$itemKey][$privateItem]);
                        unset($getItem[$itemKey]['privateItems']);
                    }
                }
            }
        }
        $configItem['payments']['gateway_configuration'] = $getItem;
        return $configItem;
    }
}

/*
      * Get the paytm merchant
      *
      * @param string   $paymentData
      *
      * @return mixed
      *-------------------------------------------------------- */

if (!function_exists('getPaytmMerchantForm')) {
    function getPaytmMerchantForm($paymentData)
    {
        ob_start();
        echo view('payment.paytm-merchant-form', ['paymentData' => $paymentData]);
        $html_content = ob_get_contents();
        ob_end_clean();
        return $html_content;
    }
}

/*
    * Get the payU merchant
    *
    * @param string   $paymentData
    *
    * @return mixed
    *-------------------------------------------------------- */
if (!function_exists('getPayUmoneyMerchantForm')) {
    function getPayUmoneyMerchantForm($paymentData)
    {
        ob_start();
        echo view('payment.payu-merchant-form', ['paymentData' => $paymentData]);
        $html_content = ob_get_contents();
        ob_end_clean();
        return $html_content;
    }
}

/*
      * Get App Url
      *
      * @param string   $paymentData
      *
      * @return mixed
      *-------------------------------------------------------- */

if (!function_exists('getAppUrl')) {
    function getAppUrl($item = null, $path = '')
    {
        $configData = getConfig();
        $basePath = $configData['techAppConfig']['base_url'];

        if (!empty($item)) {
            return $basePath . $path . $item;
        } else {
            return $basePath . $path;
        }
    }
}


/**
 * Redirect using post
 *
 * @param  string // https://www.codexworld.com/how-to/get-user-ip-address-php/
 * @param  array postData data to post
 *-------------------------------------------------------- */
if (!function_exists('getUserIpAddr')) {
    function getUserIpAddr()
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            //ip from share internet
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            //ip pass from proxy
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return $ip;
    }
}

/*
      * Get the technical items from tech items
      *
      *
      * @return mixed
      *-------------------------------------------------------- */

if (!function_exists('getArrayItem')) {
    function getArrayItem($array, $key, $default = null)
    {
        // @assert $key is a non-empty string
        // @assert $array is a loopable array
        // @otherwise return $default value
        if (!is_string($key) || empty($key) || !count($array)) {
            return $default;
        }

        // @assert $key contains a dot notated string
        if (strpos($key, '.') !== false) {
            $keys = explode('.', $key);

            foreach ($keys as $innerKey) {
                // @assert $array[$innerKey] is available to continue
                // @otherwise return $default value
                if (!array_key_exists($innerKey, $array)) {
                    return $default;
                }

                $array = $array[$innerKey];
            }

            return $array;
        }

        // @fallback returning value of $key in $array or $default value
        return array_key_exists($key, $array) ? $array[$key] : $default;
    }
}

/**
 * Debugging function for debugging javascript side.
 *
 * @param  N numbers of params can be sent
 *-------------------------------------------------------- */
if (!function_exists('__dd')) {
    function __dd()
    {
        $args = func_get_args();

        if (empty($args)) {
            throw new Exception('__dd() No arguments are passed!!');
        }

        $backtrace = debug_backtrace();

        if (isset($backtrace[0])) {
            $args['debug_backtrace'] = str_replace(__DIR__, '', $backtrace[0]['file']) . ':' . $backtrace[0]['line'];
        }

        echo "";
        // Editors Supported: "phpstorm", "vscode", "vscode-insiders","sublime", "atom"
        $editor = 'vscode';
        echo '</pre><br/><a style="background: lightcoral;font-family: monospace;padding: 4px 8px;border-radius: 4px;font-size: 12px;color: white;text-decoration: none;" href="' . $editor . '://file' . $backtrace[0]['file'] . ':' . $backtrace[0]['line'] . '">Open in Editor</a><br/><br/>';

        echo '<pre>';

        array_map(function ($argument) {
            print_r($argument, false);
            echo "<br/><br/>";
        }, $args);
        echo '</pre>';
        exit();
    }
}

/*
    * Debugging function for debugging javascript as well as PHP side, work as likely print_r but accepts unlimited parameters
    *
    * @param  N numbers of params can be sent
    * @return void
    *-------------------------------------------------------- */

if (!function_exists('__pr')) {
    function __pr()
    {
        $args = func_get_args();

        if (empty($args)) {
            throw new Exception('__pr() No arguments are passed!!');
        }

        $backtrace = debug_backtrace();

        // print_r($backtrace);
        // exit();

        echo "";
        // Editors Supported: "phpstorm", "vscode", "vscode-insiders","sublime", "atom"
        $editor = 'vscode';
        echo '</pre><br/><a style="background: lightcoral;font-family: monospace;padding: 4px 8px;border-radius: 4px;font-size: 12px;color: white;text-decoration: none;" href="' . $editor . '://file' . $backtrace[0]['file'] . ':' . $backtrace[0]['line'] . '">' . $backtrace[0]['file'] . ':' . $backtrace[0]['line'] . '</a><br/><br/>';

        echo '<pre>';

        return array_map(function ($argument) {
            print_r($argument, false);
            echo "<br/><br/>";
        }, $args);
    }
}

if (!function_exists('__logDebug')) {
    /**
     * Log helper
     * Writes data in php log file
     *-------------------------------------------------------- */
    function __logDebug()
    {
        $args = func_get_args();
        $backtrace = debug_backtrace();
        $log_file_path = dirname(__DIR__, 1) . '/php.log';
        $log_message = date('Y-m-d H:i:s') . "\n";
        array_map(function ($argument) use (&$log_message, $args) {
            $log_message .= print_r($argument, true) . "\n";
        }, $args);

        $log_message .= 'vscode://file/' . $backtrace[0]['file'] . ':' . $backtrace[0]['line'] . "\n";
        return file_put_contents($log_file_path, $log_message, FILE_APPEND);
    }
}

if (!function_exists('lw_current_func')) {
    function lw_current_func($item)
    {
        if (is_object($item)) {
            if (function_exists('get_mangled_object_vars')) {
                return current(get_mangled_object_vars($item));
            }
        }
        return current($item);
    }
}



function PlacePujaOrder($req, $user_id)
{
    // Initialize request data as an array
    $req = collect($req)->toArray();
    // dd($req);
    // Fetch necessary details from the database
    $pujaDetails = Puja::findOrFail($req['pujaId']);
    $pujaPackage = null;
    if (!empty($req['packageId'])) {
        $pujaPackage = Pujapackage::findOrFail($req['packageId']);
    }

    $orderAddress = null;
    $addressId = $req['orderAddressId'] ?? $req['address_id'] ?? $req['addressId'] ?? null;
    if (!empty($addressId)) {
        $orderAddress = OrderAddress::find($addressId);
    }

    if (!$orderAddress && $user_id) {
        $orderAddress = OrderAddress::where('userId', $user_id)->latest('id')->first();
    }

    // Resolve Gotra from request, address record, or user profile
    $gotra = $req['gotra'] ?? ($orderAddress ? $orderAddress->gotra : null);
    if (empty($gotra) && $user_id) {
        $gotra = DB::table('users')->where('id', $user_id)->value('gotra');
    }

    // Auto-create address if address fields were passed inline without an existing record
    if (!$orderAddress && (!empty($req['name']) || !empty($req['billing_name']))) {
        try {
            $orderAddress = OrderAddress::create([
                'userId' => $user_id,
                'name' => $req['name'] ?? $req['billing_name'] ?? '',
                'gotra' => $gotra,
                'phoneNumber' => $req['phoneNumber'] ?? $req['mobile_number'] ?? '',
                'email' => $req['email'] ?? null,
                'flatNo' => $req['flatNo'] ?? $req['flat_no'] ?? '',
                'locality' => $req['locality'] ?? '',
                'landmark' => $req['landmark'] ?? '',
                'city_state_country' => $req['city_state_country'] ?? null,
                'city' => $req['city'] ?? null,
                'state' => $req['state'] ?? null,
                'country' => $req['country'] ?? null,
                'pincode' => $req['pincode'] ?? '',
                'createdBy' => $user_id,
                'modifiedBy' => $user_id,
            ]);
        } catch (\Throwable $e) {}
    }

    if ($orderAddress && !empty($gotra) && empty($orderAddress->gotra)) {
        try {
            $orderAddress->update(['gotra' => $gotra]);
        } catch (\Throwable $e) {}
    }

    // $user_country=User::where('id',$user_id)->where('country','India')->first(); // commented
    $user_country = User::where('id', $user_id)->where('countryCode', '+91')->first();    // added
    $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();

    $pujarefComm = DB::table('systemflag')->where('name', 'pujaRefCommission')->first();
    $pujarefComminrs = ($pujarefComm->value * $req['totalPayable']) / 100;


    if (isset($req['puja_recommend_id'])) {
        $puja_reccommend = DB::table('puja_recommends')->where('id', $req['puja_recommend_id'])->where('isPurchased', '0')->first();
    } else {

        $puja_reccommend = DB::table('puja_recommends')->where('userId', $user_id)->where('puja_id', $req['pujaId'])->where('recommDateTime', '>=', Carbon::now()->subDay())->where('isPurchased', '0')->latest()->first();
    }

    // dd($puja_reccommend);
    if ($puja_reccommend) {
        $astrologerId = $puja_reccommend->astrologerId;
        //  $astrologercountry=Astrologer::where('id', $astrologerId)->where('country','India')->first();   // commented
        $astrologercountry = Astrologer::where('id', $astrologerId)->where('countryCode', '+91')->first();   // added
        $astrologerUserId = DB::table('astrologers')
            ->where('id', '=', $astrologerId)
            ->selectRaw('userId,name')
            ->get();
        $astrologerWallet = DB::table('user_wallets')
            ->where('userId', '=', $astrologerUserId[0]->userId)
            ->get();

        $astrologerWalletData = array(
            // 'amount' => $astrologerWallet && count($astrologerWallet) > 0 ? $astrologerWallet[0]->amount + ($astrologercountry ? ($pujarefComminrs * $inr_usd_conv_rate->value) : $pujarefComminrs) : ($astrologercountry ? ($pujarefComminrs * $inr_usd_conv_rate->value) : $pujarefComminrs),
            'amount' => $astrologerWallet && count($astrologerWallet) > 0 ? $astrologerWallet[0]->amount + $pujarefComminrs : $pujarefComminrs,
            'userId' => $astrologerUserId[0]->userId,
            'createdBy' => $astrologerUserId[0]->userId,
            'modifiedBy' => $astrologerUserId[0]->userId,
        );

        if ($astrologerWallet && count($astrologerWallet) > 0) {
            DB::Table('user_wallets')
                ->where('userId', '=', $astrologerUserId[0]->userId)
                ->update($astrologerWalletData);
        } else {
            DB::Table('user_wallets')->insert($astrologerWalletData);
        }

        $astrologerWalletTransaction = array(
            'amount' => $pujarefComminrs,
            'userId' => $astrologerUserId[0]->userId,
            'createdBy' => $astrologerUserId[0]->userId,
            'modifiedBy' => $astrologerUserId[0]->userId,
            'isCredit' => true,
            'transactionType' => 'PujaRefCommission',
            'puja_recommend_id' => $puja_reccommend->id,
            "astrologerId" => $astrologerId,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
            'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
        );
        DB::table('wallettransaction')->insert($astrologerWalletTransaction);

        DB::table('puja_recommends')
            ->where('id', $puja_reccommend->id)
            ->update(['isPurchased' => '1']);
    }

    $astroInput = $req['astrologer_id'] ?? $req['astrologerId'] ?? $req['astrologerID'] ?? $req['astro_id'] ?? $req['pandit_id'] ?? ($pujaDetails->astrologerId ?: null);
    $astrologerRecord = null;
    if (!empty($astroInput)) {
        $astrologerRecord = DB::table('astrologers')
            ->where('id', $astroInput)
            ->orWhere('userId', $astroInput)
            ->first();
    }

    $astrologer_id = $astrologerRecord ? $astrologerRecord->id : null;
    $astrologerUserId = $astrologerRecord ? $astrologerRecord->userId : null;
    $astrologerName = $astrologerRecord ? ($astrologerRecord->displayName ?: $astrologerRecord->name) : 'Pandit';

    $existingPuja = null;

    if ($astrologer_id) {
        $existingPuja = DB::table('user_pujarequest_by_astrologers')
            ->where(function ($q) use ($astrologer_id, $astrologerUserId) {
                $q->where('astrologerId', $astrologer_id);
                if ($astrologerUserId) {
                    $q->orWhere('astrologerId', $astrologerUserId);
                }
            })
            ->where('userId', $user_id)
            ->where('puja_id', $req['pujaId'])
            ->first();
    }

    if ($existingPuja) {
        DB::table('user_pujarequest_by_astrologers')
            ->where('id', $existingPuja->id) // assuming there's an 'id' column
            ->delete();
    }



    // Resolve scheduled puja start/end datetime and duration when booking_date/booking_time or puja_start_datetime is provided
    $pujaStartDatetime = $pujaDetails->puja_start_datetime;
    $pujaEndDatetime = $pujaDetails->puja_end_datetime;
    $resolvedDuration = (int) ($pujaDetails->puja_duration ?: 30);

    if ($astrologer_id && class_exists(\App\Services\ScheduledAppointmentSlotService::class)) {
        $resolvedDuration = app(\App\Services\ScheduledAppointmentSlotService::class)->resolveDuration(
            (int) $astrologer_id,
            (int) $req['pujaId'],
            2,
            !empty($req['duration']) ? (int) $req['duration'] : null
        );
    } elseif (!empty($req['duration']) && (int) $req['duration'] > 0) {
        $resolvedDuration = (int) $req['duration'];
    }

    if (!empty($req['booking_date']) && !empty($req['booking_time'])) {
        $startDt = Carbon::parse($req['booking_date'] . ' ' . $req['booking_time']);
        $pujaStartDatetime = $startDt->format('Y-m-d H:i:s');
        $pujaEndDatetime = $startDt->copy()->addMinutes($resolvedDuration)->format('Y-m-d H:i:s');
    } elseif (!empty($req['puja_start_datetime'])) {
        $startDt = Carbon::parse($req['puja_start_datetime']);
        $pujaStartDatetime = $startDt->format('Y-m-d H:i:s');
        $pujaEndDatetime = $startDt->copy()->addMinutes($resolvedDuration)->format('Y-m-d H:i:s');
    }

    // Prepare order data as an array
    $orderData = [
        'user_id' => $user_id,
        'astrologer_id' => $astrologer_id,
        'puja_id' => $req['pujaId'],
        'puja_name' => $pujaDetails->puja_title,
        'package_id' => isset($req['packageId']) ? $req['packageId'] : 0,
        'package_name' => $pujaPackage ? $pujaPackage->title : null,
        'package_person' => $pujaPackage ? $pujaPackage->person : null,
        'puja_start_datetime' => $pujaStartDatetime,
        'puja_end_datetime' => $pujaEndDatetime,
        'address_id' => $orderAddress ? $orderAddress->id : ($req['orderAddressId'] ?? null),
        'address_name' => $orderAddress ? $orderAddress->name : ($req['name'] ?? null),
        'gotra' => $gotra,
        'address_number' => $orderAddress ? $orderAddress->phoneNumber : ($req['phoneNumber'] ?? null),
        'address_flatno' => $orderAddress ? $orderAddress->flatNo : ($req['flatNo'] ?? null),
        'address_locality' => $orderAddress ? $orderAddress->locality : ($req['locality'] ?? null),
        'address_city' => $orderAddress ? $orderAddress->city : ($req['city'] ?? null),
        'address_state' => $orderAddress ? $orderAddress->state : ($req['state'] ?? null),
        'address_country' => $orderAddress ? $orderAddress->country : ($req['country'] ?? null),
        'address_pincode' => $orderAddress ? $orderAddress->pincode : ($req['pincode'] ?? null),
        'address_landmark' => $orderAddress ? $orderAddress->landmark : ($req['landmark'] ?? null),
        'order_price' => $req['payableAmount'],
        // 'order_gst_amount' => $req['gstPercent'],
        'order_total_price' => $req['totalPayable'],
        'payment_type' => $req['payment_type'],
        'payment_id' => $req['payment_id'] ?? null,
        'payment_status' => 'Paid',
        'refund_status' => 'Not Applicable',
        'refund_amount' => 0.00,
        'puja_order_status' => 'placed',
        'status' => $astrologer_id ? 'assigned_to_pandit' : 'placed',
        'pandit_acceptance' => 'pending',
        'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
        'puja_duration' => $resolvedDuration,
        'created_at' => Carbon::now(),
        'updated_at' => Carbon::now()
    ];

    // Create order and return the result
    $order = PujaOrder::create($orderData);

    if ($order && !empty($req['reservation_token']) && class_exists(\App\Services\ScheduledAppointmentSlotService::class)) {
        try {
            app(\App\Services\ScheduledAppointmentSlotService::class)->releaseReservation($req['reservation_token'], 'booked');
        } catch (\Throwable $e) {
            // Do not fail order creation if reservation cleanup fails
        }
    }

    if ($order && $astrologer_id && method_exists($order, 'logHistory')) {
        try {
            $order->logHistory('assigned_to_pandit', 'user', $user_id, 'Booked directly with astrologer (ID: ' . $astrologer_id . ')', 'assigned_to_pandit');
        } catch (\Throwable $e) {
            // Do not fail order creation if history logging fails
        }
    }

    if ($order && $astrologer_id && $astrologerUserId) {
        $formattedDate = $pujaStartDatetime ? Carbon::parse($pujaStartDatetime)->format('d M Y, h:i A') : null;
        $title = 'Hey ' . $astrologerName . ', puja has been assigned to you';
        $description = 'New puja booking for ' . $order->puja_name . ($formattedDate ? ' on ' . $formattedDate : '') . '. Order #' . $order->id;

        // 1. In-app notification bell (ALWAYS guaranteed for astrologer user account)
        try {
            DB::table('user_notifications')->insert([
                'userId' => $astrologerUserId,
                'title' => $title,
                'description' => $description,
                'notificationId' => null,
                'createdBy' => $astrologerUserId,
                'modifiedBy' => $astrologerUserId,
                'notification_type' => 0,
                'is_read' => 0,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error inserting user_notification for astrologer: ' . $e->getMessage());
        }

        // 2. Push to the assigned Astrologer: FCM (primary, notificationType 31 / event new_booking)
        //    plus OneSignal (secondary). Sent only after the booking transaction commits, once per booking.
        try {
            \App\Services\PujaBookingNotifier::scheduleNewBooking($order, $astrologerUserId, $pujaStartDatetime, $req, $title, $description);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error scheduling puja booking push', ['orderId' => $order->id, 'error' => class_basename($e)]);
        }
    }



    return $order;
}

#function for convert the value in encrypt mode
function encrypt_to($value = NULL, $type = NULL)
{
    $new_value = trim($value);
    $value = encryptvalue($new_value);
    return trim($value);
}

#function for convert the value in decrypt mode
function decrypt_to($value = NULL, $type = NULL)
{
    if (empty($value))
        return NULL;

    $new_value = decryptvalue($value);
    return trim($new_value);
}

#function for encrypt the passing paramter
function encryptvalue($string = NULL)
{
    $key = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz";

    $result = '';
    for ($i = 0; $i < strlen($string); $i++) {
        $char = substr($string, $i, 1);
        $keychar = substr($key, ($i % strlen($key)) - 1, 1);
        $char = chr(ord($char) + ord($keychar));
        $result .= $char;
    }
    return urlencode(base64_encode($result));
}

#function for decrypt the passing paramter
function decryptvalue($string = NULL)
{
    $key = "0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz";

    $result = '';
    $string = base64_decode(urldecode($string));
    for ($i = 0; $i < strlen($string); $i++) {
        $char = substr($string, $i, 1);
        $keychar = substr($key, ($i % strlen($key)) - 1, 1);
        $char = chr(ord($char) - ord($keychar));
        $result .= $char;
    }
    return $result;
}


/*
function convertinrtousd($amount= NULL)
{
    $conversion=SystemFlag::where('name','UsdtoInr')->first();
    if (!empty($conversion)) {
        $inr_to_usd = $conversion->value;
        $usd_amount = $amount / $inr_to_usd;
        return $usd_amount;
    }
}
*/
// updated by bhushan borse on 03 june 2025 -----
function convertinrtousd($amount = NULL, $conversion = NULL)
{
    if (is_null($conversion) || $conversion <= 0) {
        $conversion = SystemFlag::where('name', 'UsdtoInr')->first();
        if (!empty($conversion)) {
            $inr_to_usd = $conversion->value;
            $usd_amount = $amount / $inr_to_usd;
            return $usd_amount;
        }
    } else {
        $usd_amount = $amount / $conversion;
        return $usd_amount;
    }
}
// -----

/*
function convertusdtoinr($amount= NULL,$conversion=0)
{
    $conversion=SystemFlag::where('name','UsdtoInr')->first();
    if (!empty($conversion)) {
        $inr_to_usd = $conversion->value;
        $inr_amount = $amount * $inr_to_usd;
        return $inr_amount;
    }
}
*/

// updated by bhushan borse on 03 june 2025 -----
function convertusdtoinr($amount = NULL, $conversion = 0)
{

    if (is_null($conversion) || $conversion <= 0) {
        $conversion = SystemFlag::where('name', 'UsdtoInr')->first();
        if (!empty($conversion)) {
            $inr_to_usd = $conversion->value;
            $inr_amount = $amount * $inr_to_usd;
            return $inr_amount;
        }
    } else {
        $inr_amount = $amount * $conversion;
        return $inr_amount;
    }
}

function numberToCharacterString($number)
{
    $numberStr = strval($number);
    $result = '';
    for ($i = 0; $i < strlen($numberStr); $i++) {
        $digit = intval($numberStr[$i]);
        if ($digit >= 0  && $digit <= 26) {
            // Assuming you want to convert 1 to 'A', 2 to 'B', and so on
            $result .= chr(ord('A') + $digit);
        }
    }
    return $result;
}

function systemflag($name)
{
    $value = SystemFlag::where('name', $name)->pluck('value')->first();

    if ($value) {
        return $value;
    }
    return false;
}

function hmsGenerateManagementToken(): string
{
    $appAccessKey = systemflag('hmsAccessKey');
    $appSecret = systemflag('hmsSecretKey');

    $header = [
        'alg' => 'HS256',
        'typ' => 'JWT'
    ];

    $currentTime = time();
    $payload = [
        'access_key' => $appAccessKey,
        'type' => 'management',
        'version' => 2,
        'iat' => $currentTime,
        'nbf' => $currentTime,
        'exp' => $currentTime + 86400, // 24 hours expiry
        'jti' => Str::uuid()->toString() // Required JWT ID
    ];

    $headerEncoded = hmsbase64url_encode(json_encode($header));
    $payloadEncoded = hmsbase64url_encode(json_encode($payload));

    $signature = hash_hmac('sha256', $headerEncoded . '.' . $payloadEncoded, $appSecret, true);
    $signatureEncoded = hmsbase64url_encode($signature);

    return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
}
function hmsbase64url_encode($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}
if (!function_exists('flagGroup')) {
    function flagGroup($name)
    {
        $value = DB::table('flaggroup')->where('flagGroupName', $name)->pluck('isActive')->first();

        if ($value) {
            return $value ? true : false;
        }
        return false;
    }
}
if (!function_exists('getCallMethod')) {
      function getCallMethod()
    {
        $callMethosArr = [
            'agora'     => flagGroup('Agora'),
            'zegocloud' => flagGroup('Zegocloud'),
            'hms'       => flagGroup('100MS'),
        ];

        $lastCallMethod = CallRequest::orderBy('id', 'desc')->value('call_method');

        $filtered = collect($callMethosArr)->filter(fn($value) => $value === true);

        if ($lastCallMethod && $filtered->count() > 1) {
        $filtered = $filtered->forget($lastCallMethod);
    }

        $call_method = strtolower($filtered->keys()->random());

        return $call_method;
    }

}

if (!function_exists('convertinrtocoin')) {
    function convertinrtocoin($amount = NULL, $conversion = NULL)
    {
        if (is_null($conversion) || $conversion <= 0) {
            $conversion = SystemFlag::where('name', 'InrToCoin')->select('value')->first();
            if (!empty($conversion)) {
                $inr_to_coin = $conversion->value;
                $coin = $amount * $inr_to_coin;
                return round($coin);
            }
        }
    }
}
if (!function_exists('convertusdtocoin')) {
    function convertusdtocoin($amount = NULL, $conversion = NULL)
    {
        if (is_null($conversion) || $conversion <= 0) {
            $conversion = SystemFlag::where('name', 'UsdToCoin')->select('value')->first();
            if (!empty($conversion)) {
                $inr_to_coin = $conversion->value;
                $coin = $amount * $inr_to_coin;
                return round($coin);
            }
        }
    }
}

if (!function_exists('resolveUserAndToken')) {
  function resolveUserAndToken(Request $req)
    {
        $user = null;
        $token = $req->bearerToken() ?? $req->token ?? $req->get('token');

        // 1️⃣ Try token authentication first
        if ($token) {
            try {
                if (\Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->check()) {
                    $user = \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->toUser();
                } else {
                    try {
                        $refreshedToken = \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->refresh();
                        if ($refreshedToken) {
                            $user = \Tymon\JWTAuth\Facades\JWTAuth::setToken($refreshedToken)->toUser();
                            $token = $refreshedToken;
                        }
                    } catch (\Throwable $re) {}
                }
            } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $te) {
                try {
                    $refreshedToken = \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->refresh();
                    if ($refreshedToken) {
                        $user = \Tymon\JWTAuth\Facades\JWTAuth::setToken($refreshedToken)->toUser();
                        $token = $refreshedToken;
                    }
                } catch (\Throwable $re) {}
            } catch (\Throwable $e) {}
        }

        // 2️⃣ API guard check
        if (!$user && \Illuminate\Support\Facades\Auth::guard('api')->check()) {
            $user = \Illuminate\Support\Facades\Auth::guard('api')->user();
        }

        // 3️⃣ Web Customer Session
        if (!$user && function_exists('authcheck') && authcheck() && isset(authcheck()['id'])) {
            $user = User::find(authcheck()['id']);
        }

        // 4️⃣ Web Astrologer Session
        if (!$user && function_exists('astroauthcheck') && astroauthcheck() && isset(astroauthcheck()['userId'])) {
            $user = User::find(astroauthcheck()['userId']);
        }

        // NOTE: never authenticate from a client-supplied userId / astrologer_id (impersonation).

        if (!$user) {
            return [
                'status' => false,
                'message' => 'User or Astrologer not found'
            ];
        }

        // Session-authenticated website users have no bearer token: issue one for that verified user only
        if (!$token) {
            $token = auth('api')->login($user);
        }

        if (!$token) {
            return [
                'status' => false,
                'message' => 'Unauthorized'
            ];
        }

        return [
            'status' => true,
            'user' => $user,
            'token' => $token
        ];
    }
}


function getLatLongFromCity($city)
{
    if (empty($city)) return null;

    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($city);

    $opts = [
        "http" => [
            "header" => "User-Agent: AstrowayApp/1.0\r\n"
        ]
    ];

    $context = stream_context_create($opts);
    $response = file_get_contents($url, false, $context);

    if ($response) {
        $data = json_decode($response, true);

        if (!empty($data)) {
            return [
                'lat' => $data[0]['lat'],
                'lon' => $data[0]['lon']
            ];
        }
    }

    return null;
}
