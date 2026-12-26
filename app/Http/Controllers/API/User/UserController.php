<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\DefaultProfile;
use App\Models\AstrologerModel\AstrologerGift;
use App\Models\ReferralSetting;
use App\Models\UserModel\CallRequest;
use App\Models\UserModel\ChatRequest;
use App\Models\UserModel\User;
use App\Models\UserModel\UserDeviceDetail;
use App\Models\UserModel\UserOrder;
use App\Models\UserModel\UserReport;
use App\Models\UserModel\UserRole;
use App\Models\UserModel\UserWallet;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use Exception;
use App\Helpers\StorageHelper;



define('DESTINATIONPATH', 'public/storage/images/');

class UserController extends Controller
{

    public function __construct()
    {
        $this->middleware(
            'auth:api',
            [
                'except' => [
                    'loginUser',
                    'addUser',
                    'profile',
                    'refreshToken',
                    'forgotPassword',
                    'loginAppUser',
                    'sendCustomerOtp',
                    'verifyCustomerOtpAndLogin',
                    'updateUser',
                    'updateUserProfile',
                ],
            ]
        );
    }



    //Add User

    public function addUser(Request $req)
    {
    try {
        DB::beginTransaction();

        $data = $req->only(
            'name',
            'contactNo',
            'email',
            'password',
            'birthDate',
            'birthTime',
            'profile',
            'birthPlace',
            'addressLine1',
            'location',
            'pincode',
            'gender',
            'countryCode'
        );

        //Validate the data
        $validator = Validator::make($data, [
            'contactNo' => [
                'required',
                'max:10',
                function ($attribute, $value, $fail) {
                    if (\App\Support\PhoneAccountLookup::customerContactExists((string) $value)) {
                        $fail('The contact no has already been taken.');
                    }
                },
            ],
            'email' => 'unique:users,email',
        ]);

        if ($validator->fails()) {
            DB::rollback();
            return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
        }

        $countryCode = !empty($req->countryCode) ? $req->countryCode : '+91';

        //Create a new user
        $user = User::create([
            'name' => $req->name,
            'contactNo' => $req->contactNo,
            'email' => $req->email,
            'password' => Hash::make($req->password),
            'birthDate' => $req->birthDate,
            'birthTime' => $req->birthTime,
            'birthPlace' => $req->birthPlace,
            'addressLine1' => $req->addressLine1,
            'location' => $req->location,
            'pincode' => $req->pincode,
            'gender' => $req->gender,
            'countryCode' => $countryCode,
            'country' => $countryCode == '+91' ? 'india' : $req->country,
        ]);

        // Handle profile image via StorageHelper
        $path = null;
        if ($req->profile) {
            if (Str::contains($req->profile, 'storage')) {
                $path = $req->profile;
            } else {
                $time = Carbon::now()->timestamp;
                $imageName = 'profile_' . $user->id . '_' . $time . '.png';
                try {
                    $path = StorageHelper::uploadToActiveStorage(base64_decode($req->profile), $imageName, 'profile');
                } catch (Exception $ex) {
                    DB::rollback();
                    return response()->json(['error' => $ex->getMessage(), 'status' => 500], 500);
                }
            }
        }

        $user->profile = $path;
        $user->update();
		
        /* ---------------- DEVICE DETAILS ---------------- */
        if ($req->userDeviceDetails) {
            UserDeviceDetail::updateOrCreate(
                ['userId' => $user->id],
                [
                    'appId' => $req->userDeviceDetails['appId'] ?? null,
                    'deviceId' => $req->userDeviceDetails['deviceId'] ?? null,
                    'fcmToken' => $req->userDeviceDetails['fcmToken'] ?? null,
                    'deviceLocation' => $req->userDeviceDetails['deviceLocation'] ?? null,
                    'deviceManufacturer' => $req->userDeviceDetails['deviceManufacturer'] ?? null,
                    'deviceModel' => $req->userDeviceDetails['deviceModel'] ?? null,
                    'appVersion' => $req->userDeviceDetails['appVersion'] ?? null,
                    'subscription_id' => $req->userDeviceDetails['subscription_id'] ?? null,
                ]
            );
        }
      
        UserRole::create([
            'userId' => $user->id,
            'roleId' => 3,
        ]);

        DB::commit();

        return response()->json([
            'success' => true,
            'token_type' => 'Bearer',
            'status' => 200,
            'message' => 'User added successfully',
            'recordList' => ['id' => $user->id],
        ], 200);

    } catch (Exception $e) {
        DB::rollback();
        return response()->json([
            'error' => false,
            'message' => $e->getMessage(),
            'status' => 500,
        ], 500);
    }
    }



    //Get user details
    public function getUsers(Request $req)
{
    try {
        $user = DB::table('users')
            ->join('user_roles', 'user_roles.userId', '=', 'users.id')
            ->where('users.isActive', '=', true)
            ->where('users.isDelete', '=', false)
            ->where('user_roles.roleId', '=', 3)
            ->select('users.*', 'user_roles.roleId')
            ->orderBy('users.id', 'DESC');

        if ($req->searchString) {
            $user->where('users.name', 'like', '%' . $req->searchString . '%');
        }

        if ($req->startIndex >= 0 && $req->fetchRecord) {
            $user->skip($req->startIndex);
            $user->limit($req->fetchRecord);
        }

        $userCount = DB::table('users')
            ->join('user_roles', 'user_roles.userId', '=', 'users.id')
            ->where('users.isActive', '=', true)
            ->where('users.isDelete', '=', false)
            ->where('user_roles.roleId', '=', 3);

        if ($req->searchString) {
            $userCount->where('users.name', 'like', '%' . $req->searchString . '%');
        }

        $recordList = $user->get();

        // Convert profile field to full accessible URL
        foreach ($recordList as $u) {
            // Never expose credentials
            unset($u->password, $u->remember_token);
            if (!empty($u->profile)) {
                if (Str::startsWith($u->profile, ['http://', 'https://'])) {
                    $u->profile = $u->profile;
                } else {
                    $u->profile = asset($u->profile);
                }
            } else {
                $u->profile = asset('default/profile.png');
            }
        }

        return response()->json([
            'recordList' => $recordList,
            'status' => 200,
            'totalRecords' => $userCount->count(),
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'error' => false,
            'message' => $e->getMessage(),
            'status' => 500,
        ], 500);
    }
}



    //Update user
    public function updateUser(Request $req, $id)
    {
    try {
        $auth = resolveUserAndToken($req);
        if (!($auth['status'] ?? false)) {
            return response()->json([
                'message' => 'Unauthenticated',
                'status' => 401,
            ], 401);
        }

        // A user may only update their own record
        if ((int) $auth['user']->id !== (int) $id) {
            return response()->json(['message' => 'Forbidden', 'status' => 403], 403);
        }
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'No user found', 'status' => 404], 404);
        }

        $validator = Validator::make($req->all(), [
            'contactNo' => [
                'nullable',
                function ($attribute, $value, $fail) use ($user) {
                    if (!empty($value) && \App\Support\PhoneAccountLookup::customerContactExists((string) $value, (int) $user->id)) {
                        $fail('The contact no has already been taken.');
                    }
                },
            ],
            'email' => [
                'nullable',
                'email',
                Rule::unique('users', 'email')->ignore($user->getKey())->withoutTrashed(),
            ],
            'gender' => 'required',
            'birthTime' => 'required',
            'birthDate' => 'required',
            'birthPlace' => 'required',
            'addressLine1' => 'required',
            'pincode' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors(), 'status' => 400], 400);
        }

            $time = Carbon::now()->timestamp;

            // Handle profile image via StorageHelper
            $path = $user->profile;
            if ($req->profile) {
                if (Str::contains($req->profile, 'storage')) {
                    $path = $req->profile;
                } else {
                    $imageName = 'user_' . $user->id . '_' . $time . '.png';
                    try {
                        $path = StorageHelper::uploadToActiveStorage(base64_decode($req->profile), $imageName, 'profile');
                        \App\Helpers\MediaStorage::delete($user->profile);
                    } catch (Exception $ex) {
                        return response()->json(['error' => $ex->getMessage(), 'status' => 500], 500);
                    }
                }
            }

            // For Web file upload
            if ($req->hasFile('profilepic')) {
                $file = $req->file('profilepic');
                $imageName = 'user_' . $user->id . '_' . $time . '.' . $file->getClientOriginalExtension();
                try {
                    $path = StorageHelper::uploadToActiveStorage(file_get_contents($file->getRealPath()), $imageName, 'profile');
                } catch (Exception $ex) {
                    return response()->json(['error' => $ex->getMessage(), 'status' => 500], 500);
                }
            }

            // Update user fields
            $user->name = $req->name ?? $user->name;
            $user->contactNo = $req->contactNo ?? $user->contactNo;
            $user->password = $req->password ? Hash::make($req->password) : $user->password;
            $user->birthDate = date('Y-m-d', strtotime($req->birthDate)) ?? $user->birthDate;
            $user->birthTime = date('H:i:s', strtotime($req->birthTime)) ?? $user->birthTime;
            $user->birthPlace = $req->birthPlace ?? $user->birthPlace;
            $user->addressLine1 = $req->addressLine1 ?? $user->addressLine1;
            $user->location = $req->location ?? $user->location;
            $user->pincode = $req->pincode ?? $user->pincode;
            $user->gender = $req->gender ?? $user->gender;
            $user->email = $req->email ?? $user->email;
            $user->countryCode = $req->countryCode ?? $user->countryCode;
            $user->profile = $path;
            $user->isProfileComplete = 1;

            $user->update();

            return response()->json([
                'message' => 'User updated successfully',
                'isProfileComplete' => $user->isProfileComplete,
                'status' => 200
            ], 200);

    } catch (Exception $e) {
        return response()->json([
            'error' => false,
            'message' => $e->getMessage(),
            'status' => 500,
        ], 500);
    }
    }

    //Login admin
    public function loginUser(Request $req)
    {
// dd('hello');
        try {
            $data = $req->only('email', 'password');

            //Valid credential
            $validator = Validator::make($data, [
                'email' => 'required',
                'password' => 'required|string|min:6|max:50',
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors(), 'status' => 400], 400);
            }

            //Create token
            try {
                if (!$token = Auth::guard('api')->attempt($data)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Login credentials are invalid.',
                    ], 400);
                }
            } catch (JWTException $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Could not create token.',
                ], 500);
            }
            if ($token) {
                $data = array(
                    'token' => $token,
                    'expirationDate' => Carbon::now()->addMonth(),
                );
                DB::table('users')->where('email', '=', $req->email)->update($data);
            }
            //Json response
            return response()->json([
                'success' => true,
                'token' => $token,
                'token_type' => 'Bearer',
                'status' => 200,
                'userId' => Auth::guard('api')->user()->id,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,

            ], 500);
        }
    }

    //Generate token
    protected function respondWithToken($token)
    {
        try {
            return response()->json([
                'success' => true,
                'token' => $token,
                'token_type' => 'Bearer',
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getProfile(Request $req)
{
    try {
        $id = $req->id;
        
        // If ID is not in request, try to get it from authenticated session
        if (!$id) {
            $authUser = auth('api')->user();
            if ($authUser) {
                $id = $authUser->id;
            }
        }

        if (!$id) {
            return response()->json([
                'error' => 'User ID is required',
                'status' => 400
            ], 400);
        }

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'error' => 'User not found',
                'status' => 404
            ], 404);
        }

        // Wallet info
        $balances = \App\Services\WalletBalanceService::getBalances((int) $id);
        $rawAmount = $balances['wallet_balance'];
        $isIndiaUser = in_array(ltrim(trim((string) ($user->countryCode ?? '')), '+'), ['91'], true) || isAstrologerAccount($user->id);
        $convertOut = function ($val) use ($isIndiaUser) {
            return $isIndiaUser ? $val : (function_exists('convertinrtousd') ? convertinrtousd($val) : $val);
        };

        $user->totalWalletAmount = $convertOut($rawAmount);
        $user->wallet_balance = $convertOut($balances['wallet_balance']);
        $user->customer_funded_balance = $convertOut($balances['customer_funded_balance']);
        $user->cashback_balance = $convertOut($balances['cashback_balance']);

        // Profile image full URL
        if (!empty($user->profile)) {
            // Ensure image path exists in public directory
            $profilePath = str_replace('\\', '/', $user->profile);
            $user->profile = asset($profilePath);
        } else {
            $user->profile = asset('build/assets/images/person.png'); // default image
        }

        if (empty($user->countryCode)) {
            $astroCode = DB::table('astrologers')->where('userId', $user->id)->value('countryCode');
            if (!empty($astroCode)) {
                $user->countryCode = $astroCode;
            } elseif (strtolower(trim((string) ($user->country ?? ''))) === 'india') {
                $user->countryCode = '+91';
            }
        }

        // Get system flags
        $systemFlag = DB::table('systemflag')->get();
        $modifiedSystemFlag = $systemFlag->map(function ($flag) use ($user) {
            // Currency symbol adjustment
            if ($flag->name === 'currencySymbol') {
                $normCc = ltrim(trim((string) ($user->countryCode ?? '')), '+');
                $flag->value = ($normCc === '' || $normCc === '91' || isAstrologerAccount($user->id)) ? '₹' : '$';
            }

            // Make file URLs absolute
            if (isset($flag->valueType) && strtolower($flag->valueType) === 'file' && !empty($flag->value)) {
                $flag->value = asset(str_replace('\\', '/', $flag->value));
            }

            return $flag;
        });

        $user->systemFlagNameList = $modifiedSystemFlag;

        return response()->json([
            'success' => true,
            'data' => $user,
            'status' => 200
        ], 200);

    } catch (\Exception $e) {
        // Log the actual error for debugging
        Log::error('getProfile error: ' . $e->getMessage());

        return response()->json([
            'error' => true,
            'message' => $e->getMessage(),
            'status' => 500
        ], 500);
    }
}



    //Active/InActive user
    public function activeUser(Request $req, $id)
    {
        try {
            if ((int) Auth::guard('api')->id() !== (int) $id) {
                return response()->json(['message' => 'Forbidden', 'status' => 403], 403);
            }
            $user = User::find($id);
            if ($user) {
                $user->isActive = $req->isActive;
                $user->update();
                return response()->json([
                    'message' => 'User status change sucessfully',
                    'user' => $user,
                    'status' => 200,
                ], 200);
            } else {
                return response()->json(['message' => 'User status not change.', 'status' => 404], 404);
            }
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Delete user
    public function deleteUser(Request $req)
    {
        try {
            $authUser = Auth::guard('api')->user();
            if (!$authUser) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $result = app(\App\Services\AccountDeletionService::class)
                ->deleteCustomer((int) $authUser->id, $req->bearerToken(), false);

            if (empty($result['success'])) {
                return response()->json(['message' => 'No user found', 'status' => 404], 404);
            }

            return response()->json(['message' => 'User delete Sucessfully', 'status' => 200], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Login customer

//  public function loginAppUser(Request $req)
// {
//     try {
//         $dummyPassword = 'dummy@123';
//         $credentials = $req->only('contactNo','email');

//         //Valid credential
//         if($req->contactNo){
//             $validator = Validator::make($credentials, [
//                 'contactNo' => 'required',
//             ]);
//         }elseif($req->email){
//             $validator = Validator::make($credentials, [
//                 'email' => 'required',
//             ]);
//         }

//         if($req->contactNo){
//             $credentials = [
//                 'contactNo' => $req->contactNo,
//                 'password' => $dummyPassword,
//             ];
//             $id = DB::table('users')
//                 ->join('user_roles', 'users.id', '=', 'user_roles.userId')
//                 ->where('contactNo', '=', $req->contactNo)
//                 ->where('user_roles.roleId', '=', $req->roleId = 3)
//                 ->select('users.id')
//                 ->get();
//             $usrCheckPass = DB::table('users')->where('contactNo',$req->contactNo)->first();
//         }elseif($req->email){
//             $credentials = [
//                 'email' => $req->email,
//                 'password' => $dummyPassword,
//             ];
//             $id = DB::table('users')
//                 ->join('user_roles', 'users.id', '=', 'user_roles.userId')
//                 ->where('email', '=', $req->email)
//                 ->where('user_roles.roleId', '=', $req->roleId = 3)
//                 ->select('users.id')
//                 ->get();
//             $usrCheckPass = DB::table('users')->where('email',$req->email)->first();
//         }

//         if (count($id) > 0) {

//             if ($validator->fails()) {
//                 return response()->json([
//                     'error' => $validator->errors(),
//                     'status' => 400,
//                 ], 400);
//             }

//             if(!$usrCheckPass->password){
//                 DB::table('users')->where('id',$usrCheckPass->id)->update(['password' => Hash::make($dummyPassword)]);
//             }
//             print_r(Auth::guard('api')->attempt($credentials)); die;

//             if (!$token = Auth::guard('api')->attempt($credentials)) {
//                 return response()->json([
//                     'error' => false,
//                     'message' => 'Contact number is incorrect',
//                     'status' => 401,
//                     'recordList' => $id,
//                 ], 401);
//             } else {
//                 if ($req->userDeviceDetails) {

//                     if($req->contactNo){
//                         $userDeviceDetail = DB::table('user_device_details')
//                             ->join('users', 'users.id', '=', 'user_device_details.userId')
//                             ->where('users.contactNo', '=', $req->contactNo)
//                             ->select('user_device_details.*')
//                             ->get();
//                     }

//                     if($req->email){
//                         $userDeviceDetail = DB::table('user_device_details')
//                             ->join('users', 'users.id', '=', 'user_device_details.userId')
//                             ->where('users.email', '=', $req->email)
//                             ->select('user_device_details.*')
//                             ->get();
//                     }

//                     if ($userDeviceDetail->isEmpty()) {
//                         $userDeviceDetail = UserDeviceDetail::create([
//                             'userId' => $id[0]->id,
//                             'appId' => $req->userDeviceDetails['appId'],
//                             'deviceId' => $req->userDeviceDetails['deviceId'],
//                             'fcmToken' => $req->userDeviceDetails['fcmToken'],
//                             'deviceLocation' => $req->userDeviceDetails['deviceLocation'],
//                             'deviceManufacturer' => $req->userDeviceDetails['deviceManufacturer'],
//                             'deviceModel' => $req->userDeviceDetails['deviceModel'],
//                             'appVersion' => $req->userDeviceDetails['appVersion'],
//                             'subscription_id' => $req->userDeviceDetails['subscription_id'],
//                         ]);
//                     } else {
//                         $userDeviceDetail = UserDeviceDetail::find($userDeviceDetail[0]->id);
//                         if ($userDeviceDetail) {
//                             $userDeviceDetail->appId = $req->userDeviceDetails['appId'];
//                             $userDeviceDetail->deviceId = $req->userDeviceDetails['deviceId'];
//                             $userDeviceDetail->fcmToken = $req->userDeviceDetails['fcmToken'];
//                             $userDeviceDetail->deviceLocation = $req->userDeviceDetails['deviceLocation'];
//                             $userDeviceDetail->deviceManufacturer = $req->userDeviceDetails['deviceManufacturer'];
//                             $userDeviceDetail->deviceModel = $req->userDeviceDetails['deviceModel'];
//                             $userDeviceDetail->appVersion = $req->userDeviceDetails['appVersion'];
//                             $userDeviceDetail->subscription_id = $req->userDeviceDetails['subscription_id'];
//                             $userDeviceDetail->updated_at = Carbon::now()->timestamp;
//                             $userDeviceDetail->update();
//                         }
//                     }
//                 }
//             }

//             // ✅ Get default call time from systemflag table
//             $defaultCallTime = DB::table('systemflag')->where('name', 'defaultcalltime')->value('value');

//             // ✅ Go to token generation (added time in response)
//             $response = $this->respondWithTokenApp($token, $id);
//             $data = $response->getData(true);
//             $data['defaultCallTime'] = (int) $defaultCallTime;

//             return response()->json($data, 200);

//         } else {
//             return $this->addAppUser($req, $id);
//         }

//     } catch (\Exception $e) {
//         return response()->json([
//             'error' => false,
//             'message' => $e->getMessage(),
//             'status' => 500,
//         ], 500);
//     }
// }
/**
 * Public POST /api/loginAppUser. Phase 2A: requires a server-verified otp or otp_token
 * (purpose customer_login). No phone-only login. Response format unchanged on success.
 */
public function loginAppUser(Request $req)
{
    if (config('otp.login_app_user_require_otp', true)) {
        $verified = false;
        if ($req->filled('otp_token')) {
            $verified = \App\Services\OtpService::consumeToken($req->otp_token, $req->contactNo, 'customer_login');
        } elseif ($req->filled('otp')) {
            $verified = \App\Services\OtpService::verify($req->contactNo, $req->otp, 'customer_login') === 'ok';
        } else {
            Log::warning('loginAppUser refused: no OTP proof supplied');
        }
        if (!$verified) {
            return response()->json([
                'status'  => 400,
                'message' => 'OTP verification is required. Please verify your mobile number.',
            ], 400);
        }
    }

    return $this->loginAppUserVerified($req);
}

/**
 * Customer-app / website customer login is for customer accounts (roleId 3) only.
 * Roles are read from user_roles, never from the request. The astrologer role (2) always wins,
 * even when the account also has the customer role. Returns a 403 response, or null to allow.
 */
private function customerLoginRejection($user)
{
    $roleIds = DB::table('user_roles')->where('userId', $user->id)->pluck('roleId')->map(fn ($r) => (int) $r)->all();

    if (in_array(2, $roleIds, true)) {
        Log::info('Customer login refused: astrologer account', ['userId' => $user->id]);
        return response()->json([
            'status'     => 403,
            'error_code' => 'ASTROLOGER_ACCOUNT',
            'message'    => 'This number is registered as an astrologer. Please use the AstroRemedys Astrologer App.',
        ], 403);
    }

    if (!in_array(3, $roleIds, true)) {
        Log::info('Customer login refused: not a customer account', ['userId' => $user->id]);
        return response()->json([
            'status'     => 403,
            'error_code' => 'NOT_CUSTOMER_ACCOUNT',
            'message'    => 'This number is not registered as a customer account. Please contact support.',
        ], 403);
    }

    return null;
}

/**
 * Internal login for a customer whose identity the caller has ALREADY verified server-side
 * (website OTP via OtpService, or website Google via a verified Firebase ID token).
 * Not routed. Body is the former loginAppUser implementation.
 */
public function loginAppUserVerified(Request $req)
{
    try {

        // ── Customer app: mobile number login ONLY ──
        if (!$req->contactNo) {
            return response()->json([
                'status'  => 400,
                'message' => 'Mobile number is required. Email login is not supported for the customer app.',
            ], 400);
        }

        // 🔍 Find customer user by mobile number (roleId = 3; astrologers may share the same number)
        $user = \App\Support\PhoneAccountLookup::findCustomerByContactNo((string) $req->contactNo);

        // ❌ If user not found, auto-register with mobile number
        if (!$user) {
            return $this->addAppUser($req);
        }

        if ($req->filled('referral_token')) {
            return response()->json([
                'status'  => 422,
                'message' => 'Referral code can only be used by new customers.',
            ], 422);
        }

        // Customer accounts only: checked before any token is issued or record updated.
        if ($rejection = $this->customerLoginRejection($user)) {
            return $rejection;
        }

        /* ---------------- LOGIN ---------------- */
        if (!$token = auth('api')->login($user)) {
            return response()->json([
                'status'  => 401,
                'message' => 'Authentication failed',
            ], 401);
        }

        /* ---------------- DEVICE DETAILS ---------------- */
        if ($req->userDeviceDetails) {
            UserDeviceDetail::updateOrCreate(
                ['userId' => $user->id],
                [
                    'appId'              => $req->userDeviceDetails['appId'] ?? null,
                    'deviceId'           => $req->userDeviceDetails['deviceId'] ?? null,
                    'fcmToken'           => $req->userDeviceDetails['fcmToken'] ?? null,
                    'deviceLocation'     => $req->userDeviceDetails['deviceLocation'] ?? null,
                    'deviceManufacturer' => $req->userDeviceDetails['deviceManufacturer'] ?? null,
                    'deviceModel'        => $req->userDeviceDetails['deviceModel'] ?? null,
                    'appVersion'         => $req->userDeviceDetails['appVersion'] ?? null,
                    'subscription_id'    => $req->userDeviceDetails['subscription_id'] ?? null,
                ]
            );
        }

        /* ---------------- EXTRA DATA ---------------- */
        $defaultCallTime = DB::table('systemflag')
            ->where('name', 'defaultcalltime')
            ->value('value');

        $response = $this->respondWithTokenApp(
            $token,
            collect([(object)['id' => $user->id]])
        );

        $data = $response->getData(true);
        $data['defaultCallTime'] = (int) $defaultCallTime;

        return response()->json($data, 200);

    } catch (\Exception $e) {
        return response()->json([
            'status'  => 500,
            'message' => $e->getMessage(),
        ], 500);
    }
}




 

    //Generate token
    protected function respondWithTokenApp($token, $id)
    {
        try {
            $isFreeChat = DB::table('systemflag')->where('name', 'FirstFreeChat')->select('value')->first();
            $isFreeAvailable=true;
            if ($isFreeChat->value == 1) {
                if ($id) {
                    $isChatRequest = DB::table('chatrequest')->where('userId', $id[0]->id)->where('chatStatus', '=', 'Completed')->first();
                    $isCallRequest = DB::table('callrequest')->where('userId', $id[0]->id)->where('callStatus', '=', 'Completed')->first();
                    if ($isChatRequest || $isCallRequest) {
                        $isFreeAvailable = false;
                    } else {
                        $isFreeAvailable = true;
                    }
                }
            } else {
                $isFreeAvailable = false;
            }
            return response()->json([
                'success' => true,
                'token' => $token,
                'token_type' => 'Bearer',
                'status' => 200,
                'is_freechat' => $isFreeAvailable,
                'recordList' => $id[0],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getUserById(Request $req)
    {
        try {

            $data = $req->only([
                'userId',
            ]);
            $validator = Validator::make($data, [
                'userId' => 'required',
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->errors(), 'status' => 400], 400);
            }

            // Only the user themself or an astrologer may view a customer profile
            $caller = resolveUserAndToken($req);
            if (empty($caller['status'])) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            if ((int) $caller['user']->id !== (int) $req->userId
                && !DB::table('astrologers')->where('userId', $caller['user']->id)->exists()) {
                return response()->json(['error' => 'Forbidden', 'status' => 403], 403);
            }

            $user = DB::table('users')
                ->where('id', '=', $req->userId)
                ->get()
                ->map(function ($u) {
                    unset($u->password, $u->remember_token);
                    return $u;
                });
            if ($user) {
                $follower = DB::table('astrologer_followers')
                    ->join('astrologers', 'astrologer_followers.astrologerId', '=', 'astrologers.id')
                    ->where('astrologer_followers.userId', '=', $req->userId)
                    ->select('astrologers.*', 'astrologer_followers.created_at as followingDate')
                    ->orderBy('astrologer_followers.id', 'DESC')
                    ->get();
                if ($follower && count($follower) > 0) {
                    foreach ($follower as $follow) {
                        $languages = DB::table('languages')
                            ->whereIn('id', explode(',', $follow->languageKnown))
                            ->select('languageName')
                            ->get();

                        $allSkill = DB::table('skills')
                            ->whereIn('id', explode(',', $follow->languageKnown))
                            ->get('name');
                        $follow->languageKnown = $languages;
                        $follow->allSkill = $allSkill;
                    }
                }
                       $orderRequest = UserOrder::leftjoin('product_categories', 'product_categories.id', '=', 'order_request.productCategoryId')
                    ->leftjoin('astromall_products', 'astromall_products.id', '=', 'order_request.productId')
                    ->leftjoin('order_addresses', 'order_addresses.id', '=', 'order_request.orderAddressId')
                    ->where('order_request.userId', '=', $req->userId)
                    ->whereIn('order_request.orderType', ['astromall', 'product', 'mall', 'item', 'order', 'goods', 'Astromall']);

                $orderRequestCount = $orderRequest->count();
                $orderRequest->select('order_request.*', 'product_categories.name as productCategory',
                    'astromall_products.productImage', 'astromall_products.amount as productAmount',
                    'astromall_products.description', 'order_addresses.name as orderAddressName',
                    'order_addresses.phoneNumber', 'order_addresses.flatNo', 'order_addresses.locality',
                    'order_addresses.landmark', 'order_addresses.city', 'order_addresses.state',
                    'order_addresses.country', 'order_addresses.pincode', 'astromall_products.name as productName'
                );
                $orderRequest->orderBy('order_request.id', 'DESC');
                if ($req->startIndex && $req->fetchRecord) {
                    $orderRequest->skip($req->startIndex);
                    $orderRequest->take($req->fetchRecord);
                }
                $orderRequest = $orderRequest->get();

                $giftList = AstrologerGift::join('gifts', 'gifts.id', 'astrologer_gifts.giftId')
                    ->join('astrologers as astro', 'astro.id', '=', 'astrologer_gifts.astrologerId')
                    ->where('astrologer_gifts.userId', '=', $req->userId);

                $giftListCount = $giftList->count();
                $giftList->select('gifts.name as giftName', 'astrologer_gifts.*', 'astro.id as astrologerId', 'astro.name as astrolgoerName', 'astro.contactNo');

                $giftList->orderBy('astrologer_gifts.id', 'DESC');
                if ($req->startIndex && $req->fetchRecord) {
                    $giftList->skip($req->startIndex);
                    $giftList->take($req->fetchRecord);
                }
                $giftList = $giftList->get();

                $chatHistory = ChatRequest::leftJoin('astrologers as astro', 'astro.id', '=', 'chatrequest.astrologerId')
                    ->where('chatrequest.userId', '=', $req->userId)
                    ->whereIn('chatrequest.chatStatus', ['Completed', 'Confirmed', 'Ended', 'Finished', 'Accepted', 'Approved']);

                $chatHistoryCount = $chatHistory->count();
                $chatHistory->select('chatrequest.*', 'astro.id as astrologerId', DB::raw("COALESCE(NULLIF(astro.displayName, ''), astro.name) as astrologerName"), 'astro.contactNo', 'astro.profileImage', 'astro.charge');
                $chatHistory->orderBy('chatrequest.id', 'DESC');
                if ($req->startIndex && $req->fetchRecord) {
                    $chatHistory->skip($req->startIndex);
                    $chatHistory->take($req->fetchRecord);
                }
                $chatHistory = $chatHistory->get();

                $callHistory = CallRequest::leftJoin('astrologers', 'astrologers.id', '=', 'callrequest.astrologerId')
                    ->where('callrequest.userId', '=', $req->userId)
                    ->whereIn('callrequest.callStatus', ['Completed', 'Confirmed', 'Ended', 'Finished', 'Accepted']);
                $callHistoryCount = $callHistory->count();
                $callHistory->select('callrequest.*', 'astrologers.id as astrologerId', DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as astrologerName"), 'astrologers.contactNo', 'astrologers.profileImage', 'astrologers.charge');
                $callHistory->orderBy('callrequest.id', 'DESC');

                if ($req->startIndex && $req->fetchRecord) {
                    $callHistory->skip($req->startIndex);
                    $callHistory->take($req->fetchRecord);
                }
                $callHistory = $callHistory->get();

                $Pendingcall = CallRequest::leftJoin('astrologers', 'astrologers.id', '=', 'callrequest.astrologerId')
                    ->where('callrequest.userId', '=', $req->userId)
                    ->where('callrequest.callStatus', '=', 'Pending');
                $PendingcallCount = $Pendingcall->count();
                $Pendingcall->select('callrequest.*', 'astrologers.id as astrologerId', DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as astrologerName"), 'astrologers.contactNo', 'astrologers.profileImage', 'astrologers.charge');
                $Pendingcall->orderBy('callrequest.id', 'DESC');

                if ($req->startIndex && $req->fetchRecord) {
                    $Pendingcall->skip($req->startIndex);
                    $Pendingcall->take($req->fetchRecord);
                }
                $Pendingcall = $Pendingcall->get();

                // 1. Fetch Kundli Reports (from user_reports)
                $kundliReports = UserReport::leftJoin('astrologers as astro', 'astro.id', '=', 'user_reports.astrologerId')
                    ->leftJoin('report_types', 'report_types.id', '=', 'user_reports.reportType')
                    ->leftJoin('report_plans', 'report_plans.id', '=', 'user_reports.reportType')
                    ->where('user_reports.userId', '=', $req->userId)
                    ->select(
                        'user_reports.*',
                        DB::raw("CONVERT_TZ(user_reports.created_at, '+00:00', '+05:30') as created_at"),
                        'astro.id as astrologerId',
                        DB::raw("COALESCE(NULLIF(astro.displayName, ''), astro.name, 'Astrologer') as astrologerName"),
                        'astro.contactNo',
                        'astro.profileImage',
                        'astro.reportRate as reportPrice',
                        'report_plans.title as plan_title',
                        'report_types.title as type_title'
                    )
                    ->orderBy('user_reports.id', 'DESC')
                    ->get();

                $formattedKundli = [];
                foreach ($kundliReports as $kr) {
                    $exactName = $kr->plan_title ?: ($kr->type_title ?: ($kr->comments ?: 'Kundli Report'));
                    if (preg_match('/^Report:\s*([^|]+)/i', $exactName, $matches)) {
                        $exactName = trim($matches[1]);
                    }

                    $isMatchMaking = (
                        $kr->reportType == 8 ||
                        $kr->reportType == 23 ||
                        $kr->reportType == 24 ||
                        $kr->reportType == 27 ||
                        $kr->reportType == 28 ||
                        stripos($exactName, 'Match Making') !== false ||
                        stripos($exactName, 'Kundli Matching') !== false ||
                        stripos($exactName, 'Compatibility') !== false ||
                        stripos($kr->comments ?? '', 'Match Making') !== false ||
                        stripos($kr->comments ?? '', 'Kundli Matching') !== false
                    );

                    $reportCategory = $isMatchMaking ? 'Match Making Report' : 'Kundli PDF';
                    $reportTypeCategory = $isMatchMaking ? 'Match Making Report' : 'Kundli PDF';
                    $reportKind = $isMatchMaking ? 'matchmaking' : 'kundli';
                    $pendingName = $isMatchMaking ? 'Match Making Report (Pending)' : 'Kundli Report (Pending)';

                    $hasFile = !empty($kr->reportFile);
                    $krPdfUrl = $hasFile ? (Str::startsWith($kr->reportFile, ['http://', 'https://']) ? $kr->reportFile : asset($kr->reportFile)) : null;
                    $krPdfName = $hasFile ? basename($kr->reportFile) : $pendingName;

                    $kRate = $kr->reportRate ?: ($kr->reportPrice ?: 0);
                    $kRateFloat = (float) $kRate;
                    $kRateFormatted = (floor($kRateFloat) == $kRateFloat) ? (string) ((int) $kRateFloat) : (string) $kRateFloat;

                    $item = (object) [
                        'id' => $kr->id,
                        'userId' => $kr->userId,
                        'report_type_category' => $reportTypeCategory,
                        'report_category' => $reportCategory,
                        'report_kind' => $reportKind,
                        'is_kundli_pdf' => !$isMatchMaking,
                        'is_matchmaking' => $isMatchMaking,
                        'is_remedies_pdf' => false,
                        'exact_name' => $exactName,
                        'report_name' => $exactName,
                        'title' => $exactName,
                        'reportTypeName' => $isMatchMaking ? $exactName : ('Kundli PDF - ' . $exactName),
                        'actual_pdf_name' => $krPdfName,
                        'pdf_name' => $krPdfName,
                        'pdf_url' => $krPdfUrl,
                        'reportFile' => $krPdfUrl,
                        'isFileUpload' => $hasFile,
                        'status' => $hasFile ? 'Completed' : 'Pending',
                        'reportRate' => $kRateFormatted,
                        'reportPrice' => $kRateFormatted,
                        'amount' => $kRateFormatted,
                        'charge' => $kRateFormatted,
                        'price' => $kRateFormatted,
                        'payableAmount' => $kRateFormatted,
                        'totalPayable' => $kRateFormatted,
                        'firstName' => $kr->firstName,
                        'lastName' => $kr->lastName,
                        'userName' => trim(($kr->firstName ?? '') . ' ' . ($kr->lastName ?? '')),
                        'astrologerName' => $kr->astrologerName,
                        'comments' => $kr->comments,
                        'birthDate' => $kr->birthDate,
                        'birthTime' => $kr->birthTime,
                        'birthPlace' => $kr->birthPlace,
                        'created_at' => $kr->created_at,
                        'timestamp' => strtotime($kr->created_at),
                    ];
                    $formattedKundli[] = $item;
                }

                // 2. Fetch Purchased Remedies Reports (from report_purchases & report_products)
                $remediesPurchases = DB::table('report_purchases')
                    ->join('report_products', 'report_products.id', '=', 'report_purchases.report_product_id')
                    ->where('report_purchases.user_id', '=', $req->userId)
                    ->whereIn(DB::raw('LOWER(report_purchases.payment_status)'), ['success', 'paid'])
                    ->select(
                        'report_purchases.*',
                        DB::raw("CONVERT_TZ(report_purchases.created_at, '+00:00', '+05:30') as created_at"),
                        'report_products.title as product_title',
                        'report_products.price as product_price',
                        'report_products.pdf_file_path',
                        'report_products.image as product_image'
                    )
                    ->orderBy('report_purchases.id', 'DESC')
                    ->get();

                $formattedRemedies = [];
                foreach ($remediesPurchases as $rp) {
                    $rawPdfs = $rp->pdf_file_path;
                    if (is_string($rawPdfs)) {
                        $decoded = json_decode($rawPdfs, true);
                        $rawPdfs = is_array($decoded) ? $decoded : [$rawPdfs];
                    }
                    if (!is_array($rawPdfs)) {
                        $rawPdfs = [];
                    }
                    $firstPdfPath = !empty($rawPdfs) ? $rawPdfs[0] : null;
                    $actualPdfName = $firstPdfPath ? basename($firstPdfPath) : 'Remedies PDF';
                    $pdfUrl = $firstPdfPath ? (Str::startsWith($firstPdfPath, ['http://', 'https://']) ? $firstPdfPath : asset($firstPdfPath)) : null;

                    $amtPaid = $rp->amount_paid ?: ($rp->product_price ?? 51);
                    $amtFloat = (float) $amtPaid;
                    $amtFormatted = (floor($amtFloat) == $amtFloat) ? (string) ((int) $amtFloat) : (string) $amtFloat;

                    $cleanTitle = trim($rp->product_title);
                    $displayPdfName = $cleanTitle . '.pdf';
                    $pdfCount = count($rawPdfs);
                    $isMulti = $pdfCount > 1;
                    $countBadge = $isMulti ? ($pdfCount . ' PDFs Bundle') : ($pdfCount . ' PDF');
                    $countText = $isMulti ? ($pdfCount . ' PDFs Included') : '1 PDF Included';

                    $item = (object) [
                        'id' => $rp->id,
                        'userId' => $rp->user_id,
                        'report_product_id' => $rp->report_product_id,
                        'report_type_category' => 'Remedies PDF',
                        'report_category' => 'Remedies PDF',
                        'report_kind' => 'remedies',
                        'is_kundli_pdf' => false,
                        'is_matchmaking' => false,
                        'is_remedies_pdf' => true,
                        'total_pdfs' => $pdfCount,
                        'total_files' => $pdfCount,
                        'pdf_count' => $pdfCount,
                        'file_count' => $pdfCount,
                        'totalPdfs' => $pdfCount,
                        'totalFiles' => $pdfCount,
                        'pdf_count_text' => $countText,
                        'badge_text' => $countBadge,
                        'is_bundle' => $isMulti,
                        'has_multiple_pdfs' => $isMulti,
                        'exact_name' => $rp->product_title,
                        'report_name' => $rp->product_title,
                        'title' => $rp->product_title,
                        'product_name' => $rp->product_title,
                        'download_name' => $displayPdfName,
                        'file_name' => $displayPdfName,
                        'actual_pdf_name' => $displayPdfName,
                        'pdf_name' => $displayPdfName,
                        'suggested_filename' => $displayPdfName,
                        'notification_title' => 'Download Complete',
                        'notification_body' => 'Click to open the ' . $rp->product_title,
                        'notification_subtitle' => 'Click to open the Remedies Report',
                        'reportTypeName' => 'Remedies PDF - ' . $rp->product_title,
                        'pdf_url' => $pdfUrl,
                        'reportFile' => $pdfUrl,
                        'isFileUpload' => !empty($pdfUrl),
                        'status' => 'Purchased',
                        'reportRate' => $amtFormatted,
                        'reportPrice' => $amtFormatted,
                        'amount' => $amtFormatted,
                        'price' => $amtFormatted,
                        'charge' => $amtFormatted,
                        'amount_paid' => $amtFormatted,
                        'payableAmount' => $amtFormatted,
                        'totalPayable' => $amtFormatted,
                        'firstName' => $user[0]->name ?? 'Self',
                        'lastName' => '',
                        'userName' => $user[0]->name ?? 'Self',
                        'astrologerName' => 'Remedies Report',
                        'comments' => 'Purchased Remedies PDF',
                        'created_at' => $rp->created_at,
                        'timestamp' => strtotime($rp->created_at),
                    ];
                    $formattedRemedies[] = $item;
                }

                // 3. Merge and Sort descending by timestamp
                $mergedReports = array_merge($formattedKundli, $formattedRemedies);
                usort($mergedReports, function($a, $b) {
                    return $b->timestamp <=> $a->timestamp;
                });

                $reportHistoryCount = count($mergedReports);

                // Apply pagination slice
                $startIndex = (int) ($req->startIndex ?? 0);
                $fetchRecord = (int) ($req->fetchRecord ?? 20);
                if ($fetchRecord > 0) {
                    $reportHistory = array_slice($mergedReports, $startIndex, $fetchRecord);
                } else {
                    $reportHistory = $mergedReports;
                }

                $aiChatHistory = DB::table('ai_chat_histories')
                    ->leftJoin('aiastrologers as astro', 'astro.id', '=', 'ai_chat_histories.ai_astrologer_id')
                    ->where('ai_chat_histories.user_id', '=', $req->userId);
                $aiChatHistoryCount = $aiChatHistory->count();
                $aiChatHistory->select('ai_chat_histories.*', 'astro.id as astrologerId', 'astro.name as astrologerName', 'astro.image as profileImage');
                $aiChatHistory->orderBy('ai_chat_histories.id', 'DESC');
                if ($req->startIndex && $req->fetchRecord) {
                    $aiChatHistory->skip($req->startIndex);
                    $aiChatHistory->take($req->fetchRecord);
                }
                $aiChatHistory = $aiChatHistory->get();

                $wallet = WalletTransaction::leftjoin('order_request', 'order_request.id', '=', 'wallettransaction.orderId')
                    ->leftjoin('astrologers', 'astrologers.id', '=', 'wallettransaction.astrologerId')
                    ->where('wallettransaction.userId', '=', $req->userId);
                $walletCount = $wallet->count();
                $wallet->select('wallettransaction.*', 'astrologers.name', 'order_request.totalMin');
                $wallet->orderBy('wallettransaction.id', 'DESC');
                if ($req->startIndex && $req->fetchRecord) {
                    $wallet->skip($req->startIndex);
                    $wallet->take($req->fetchRecord);
                }
                $wallet = $wallet->get();

                $payment = DB::table('payment')
                    ->where('userId', '=', $req->userId)
                    ->orderBy('id', 'DESC');
                $paymentCount = $payment->count();
                if ($req->startIndex && $req->fetchRecord) {
                    $payment->skip($req->startIndex);
                    $payment->take($req->fetchRecord);
                }
                $payment = $payment->get();

                $orderRequests = array(
                    'totalCount' => $orderRequestCount,
                    'order' => $orderRequest,
                );
                $giftLists = array(
                    'totalCount' => $giftListCount,
                    'gifts' => $giftList,
                );
                $chatHistorys = array(
                    'totalCount' => $chatHistoryCount,
                    'chatHistory' => $chatHistory,
                );
                $Pendingcalls = array(
                    'totalCount' => $PendingcallCount,
                    'Pendingcall' => $Pendingcall,
                );
                $callHistorys = array(
                    'totalCount' => $callHistoryCount,
                    'callHistory' => $callHistory,
                );
                $reportHistorys = array(
                    'totalCount' => $reportHistoryCount,
                    'reportHistory' => $reportHistory,
                );
                $wallets = array(
                    'totalCount' => $walletCount,
                    'wallet' => $wallet,
                );
                $payments = array(
                    'totalCount' => $paymentCount,
                    'payment' => $payment,
                );

                $aiChatRequests = array(
                    'totalCount' => $aiChatHistoryCount,
                    'chatHistory' => $aiChatHistory,
                );

                $user[0]->follower = $follower;
                $user[0]->orders = $orderRequests;
                $user[0]->sendGifts = $giftLists;
                $user[0]->chatRequest = $chatHistorys;
                $user[0]->callRequest = $callHistorys;
                $user[0]->reportRequest = $reportHistorys;
                $user[0]->AichatRequest = $aiChatRequests;
                $user[0]->walletTransaction = $wallets;
                $user[0]->paymentLogs = $payments;
                $user[0]->Pendingcall = $Pendingcalls;

                return response()->json([
                    "message" => "Get User Successfully",
                    "status" => 200,
                    "recordList" => $user,
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


    public function addAppUser(Request $req)
    {

        try {
            DB::beginTransaction();

            // ── Customer app: mobile number registration ONLY ──
            if (!$req->contactNo) {
                DB::rollback();
                return response()->json([
                    'status'  => 400,
                    'message' => 'Mobile number is required to create an account.',
                ], 400);
            }

            $data = $req->only('contactNo');
            $validator = Validator::make($data, [
                'contactNo' => [
                    'required',
                    'max:10',
                    function ($attribute, $value, $fail) {
                        if (\App\Support\PhoneAccountLookup::customerContactExists((string) $value)) {
                            $fail('The contact no has already been taken.');
                        }
                    },
                ],
            ]);
            // OTP-only account: random per-account password, used once below to issue the token.
            $randomPassword = Str::random(64);
            $credentials = [
                'contactNo' => $req->contactNo,
                'password'  => $randomPassword,
            ];
    
            if ($validator->fails()) {
                DB::rollback();
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
    
            $referralToken = trim((string) ($req->referral_token ?? ''));
            $referralValidation = null;
            if ($referralToken !== '') {
                $referralValidation = app(\App\Services\ReferralService::class)
                    ->validateReferralCode($referralToken, (string) $req->contactNo);
                if (empty($referralValidation['valid'])) {
                    DB::rollback();
                    return response()->json([
                        'status' => 422,
                        'message' => $referralValidation['message'],
                    ], 422);
                }
            }
    
            $countryCode = !empty($req->countryCode) ? $req->countryCode : '+91';
    
            // Create new user
            $user = User::create([
                'name' => $req->name ?? 'Dummy User',
                'contactNo' => $req->contactNo,
                'email' => $req->email ?? 'dummy_user@gmail.com',
                'password' => Hash::make($randomPassword),
                'birthDate' => $req->birthDate,
                'birthTime' => !empty($req->birthTime) ? $req->birthTime : '00:00',
                'birthPlace' => $req->birthPlace ?? "Dummy",
                'addressLine1' => $req->addressLine1,
                'location' => $req->location,
                'pincode' => $req->pincode,
                'gender' => $req->gender,
                'countryCode' => $countryCode,
                'country' => $countryCode == '+91' ? 'india' : $req->country,
                'referral_token' => '',
                'referrer_id' => 0,
            ]);
    
            // Handle profile image via StorageHelper
            $path = null;
            if ($req->profile) {
                if (Str::contains($req->profile, 'storage')) {
                    $path = $req->profile;
                } else {
                    $time = Carbon::now()->timestamp;
                    $imageName = 'user_' . $user->id . '_' . $time . '.png';
                    try {
                        $path = StorageHelper::uploadToActiveStorage(base64_decode($req->profile), $imageName, 'profile');
                    } catch (Exception $ex) {
                        DB::rollback();
                        return response()->json(['error' => $ex->getMessage(), 'status' => 500], 500);
                    }
                }
            }
    
            $user->profile = $path;
            $user->update();
    
            // Generate referral token
            $referral_token = "REF" . numberToCharacterString($user->id);
            $user->update(['referral_token' => $referral_token]);
    
            // Assign role
            UserRole::create([
                'userId' => $user->id,
                'roleId' => 3,
            ]);
    
            // Handle device details
            if ($req->userDeviceDetails && $req->userDeviceDetails['fcmToken']) {
                UserDeviceDetail::create([
                    'userId' => $user->id,
                    'appId' => 1,
                    'deviceId' => $req->userDeviceDetails['deviceId'] ?? '',
                    'fcmToken' => $req->userDeviceDetails['fcmToken'] ?? '',
                    'deviceLocation' => $req->userDeviceDetails['deviceLocation'] ?? '',
                    'deviceManufacturer' => $req->userDeviceDetails['deviceManufacturer'] ?? '',
                    'deviceModel' => $req->userDeviceDetails['deviceModel'] ?? '',
                    'appVersion' => $req->userDeviceDetails['appVersion'] ?? '',
                    'subscription_id' => $req->userDeviceDetails['subscription_id'] ?? '',
                ]);
            } else {
                UserDeviceDetail::create([
                    'userId' => $user->id,
                    'appId' => 1,
                ]);
            }
    
            // Handle referral wallet logic atomically via ReferralService
            if ($referralValidation && !empty($referralValidation['valid'])) {
                app(\App\Services\ReferralService::class)->attributeAndRewardReferral(
                    $referralValidation['referrer'],
                    $user,
                    $referralToken
                );
            }
    
            // Create token directly from $user (not attempt() by contactNo, which can collide with an astrologer row)
            try {
                if (!$token = Auth::guard('api')->login($user)) {
                    DB::rollback();
                    return response()->json([
                        'success' => false,
                        'message' => 'Login credentials are invalid.',
                        'data' => $data,
                    ], 400);
                }
            } catch (JWTException $e) {
                DB::rollback();
                return response()->json([
                    'success' => false,
                    'message' => 'Could not create token.',
                ], 500);
            }
    
            DB::commit();
    
            // return response()->json([
            //     'success' => true,
            //     'token' => $token,
            //     'token_type' => 'Bearer',
            //     'status' => 200,
            //     'message' => 'User added successfully',
            //     'recordList' => ['id' => $user->id],
            //     'is_freechat' => true,
            // ], 200);

            // ✅ Get default call time
$defaultCallTime = DB::table('systemflag')
    ->where('name', 'defaultcalltime')
    ->value('value');

// Prepare id structure same as login
$id = collect([ (object) ['id' => $user->id] ]);

// Generate standard response
$response = $this->respondWithTokenApp($token, $id);
$data = $response->getData(true);

// Add extra fields expected by Flutter
$data['is_freechat'] = true;
$data['defaultCallTime'] = (int) $defaultCallTime;

return response()->json($data, 200);
    
        } catch (Exception $e) {
            DB::rollback();
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


    public function logout(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $id=Auth::guard('api')->user()->id;
            // Clear push tokens on every device row of this user so the signed-out account stops receiving notifications.
            UserDeviceDetail::where('userId', $id)->update([
                'subscription_id' => null,
                'fcmToken' => null,
                'updated_at' => Carbon::now(),
            ]);

            return response()->json([
                "message" => "Logout User Successfully",
                "status" => 200,
                "recordList" => [],
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function updateUserProfile(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            if (!($auth['status'] ?? false)) {
                return response()->json([
                    'error' => 'Unauthorized',
                    'status' => 401,
                ], 401);
            }

            $id = $auth['user']->id;

            // Handle profile upload
            $path = null;
            $time = Carbon::now()->timestamp;
    
            if ($req->hasFile('profile')) {
                $imageContent = file_get_contents($req->file('profile')->getRealPath());
                $extension = $req->file('profile')->getClientOriginalExtension() ?? 'png';
                $imageName = 'user_' . $id . '_' . $time . '.' . $extension;
    
                try {
                    // Upload to active storage (local / external)
                    $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'profile');
                } catch (Exception $ex) {
                    return response()->json(['error' => $ex->getMessage()]);
                }
            }
            $data = array(
                'profile' => $path,
            );
            DB::table('users')->where('id', '=', $id)->update($data);
            return response()->json([
                'status' => 200,
                "message" => "Update Profile Successfully",
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function updateAppLanguage(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            
            $id = Auth::guard('api')->user()->id;
            $user = User::find($id);
            
            if ($user) {
                $user->appLanguage = $req->appLanguage;
                $user->save();
                
                return response()->json([
                    'status' => 200,
                    'message' => 'App language updated successfully',
                ], 200);
            }
            
            return response()->json(['error' => 'User not found', 'status' => 404], 404);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


    // ─────────────────────────────────────────────────────────────────────────
    //  CUSTOMER APP : Mobile OTP Login / Signup
    //  Step 1 ─ Send OTP to mobile number via Fast2SMS
    // ─────────────────────────────────────────────────────────────────────────
    public function sendCustomerOtp(Request $req)
    {
        try {
            $validator = Validator::make($req->all(), [
                'contactNo' => 'required|digits:10',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 400,
                    'message' => $validator->errors()->first(),
                ], 400);
            }

            $mobile = $req->contactNo;
            $pendingReferralToken = null;

            if ($req->filled('referral_token')) {
                if (\App\Support\PhoneAccountLookup::findCustomerByContactNo((string) $mobile)) {
                    return response()->json([
                        'status'  => 422,
                        'message' => 'Referral code can only be used by new customers.',
                    ], 422);
                }

                $refVal = app(\App\Services\ReferralService::class)
                    ->validateReferralCode((string) $req->referral_token, (string) $mobile);
                if (empty($refVal['valid'])) {
                    return response()->json([
                        'status'  => 422,
                        'message' => $refVal['message'],
                    ], 422);
                }
                $pendingReferralToken = trim((string) $req->referral_token);
            } else {
                \Illuminate\Support\Facades\Cache::forget('referral:pending:' . $mobile);
            }

            // ── Per-phone send limits (Phase 2A) ──
            if ($limitMessage = \App\Services\OtpService::hitSendLimit($mobile)) {
                return response()->json(['status' => 429, 'message' => $limitMessage], 429);
            }

            // ── Generate and send OTP (predefined test OTP for fixed test number; random otherwise) ──
            $otp = \App\Services\OtpService::generate($mobile, 'customer_login');
            $sms = \App\Services\OtpService::sendSms($mobile, $otp, 'customer_login');

            if ($sms['reason'] === 'config') {
                return response()->json([
                    'status'  => 500,
                    'message' => 'SMS gateway credentials are not configured.',
                ], 500);
            }
            if ($sms['reason'] === 'transport') {
                return response()->json([
                    'status'  => 500,
                    'message' => 'Failed to send OTP. Please try again.',
                ], 500);
            }
            if (!$sms['ok']) {
                return response()->json([
                    'status'  => 400,
                    'message' => 'Failed to send OTP. Please try again.',
                    'data'    => $sms['data'],
                ], 400);
            }

            // ── Server-side record (HMAC only, purpose-bound) ──
            \App\Services\OtpService::record($mobile, $otp, 'customer_login');
            if ($pendingReferralToken !== null) {
                \Illuminate\Support\Facades\Cache::put(
                    'referral:pending:' . $mobile,
                    $pendingReferralToken,
                    (int) config('otp.ttl', 300)
                );
            }

            $payload = [
                'status'  => 200,
                'message' => 'OTP sent successfully',
            ];
            if (\App\Services\OtpService::mayReturnOtp($mobile, ['customer_login'])) {
                $payload['otp'] = $otp; // Phase 2A compatibility only; removed in Phase 2C
            }
            return response()->json($payload, 200);

        } catch (Exception $e) {
            Log::error('sendCustomerOtp exception: ' . $e->getMessage());
            return response()->json([
                'status'  => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  CUSTOMER APP : Mobile OTP Login / Signup
    //  Step 2 ─ Verify OTP then login (or auto-register) the customer
    // ─────────────────────────────────────────────────────────────────────────
    public function verifyCustomerOtpAndLogin(Request $req)
    {
        try {
            $enforce = config('otp.customer_verify_mode', 'shadow') === 'enforce';
            $isTestCustomer = \App\Services\OtpService::isTestAccount((string) $req->contactNo, 'customer_login');

            $validator = Validator::make($req->all(), [
                'contactNo' => 'required|digits:10',
                'otp'       => 'required|digits:6',
                // Enforce mode never uses sentOtp; shadow mode keeps the legacy contract.
                'sentOtp'   => ($enforce || $isTestCustomer) ? 'nullable' : 'required|digits:6',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 400,
                    'message' => $validator->errors()->first(),
                ], 400);
            }

            // ── OTP Verification ──
            // Server-side check against the HMAC recorded by customer/sendOtp (purpose customer_login).
            $serverResult = \App\Support\OtpStore::verify($req->contactNo, $req->otp, 'customer_login');

            if ($enforce || \App\Services\OtpService::isTestAccount((string) $req->contactNo, 'customer_login')) {
                if ($serverResult !== 'ok') {
                    Log::warning('Customer OTP rejected (enforce)', ['result' => $serverResult]);
                    $http = $serverResult === 'locked' ? 429 : 400;
                    return response()->json([
                        'status'  => $http,
                        'message' => \App\Services\OtpService::message($serverResult),
                    ], $http);
                }
            } else {
                // Shadow mode (48 h): legacy client comparison still decides; log the server result only.
                $clientMatch = (string) $req->otp === (string) $req->sentOtp;
                Log::warning('Customer OTP shadow check', [
                    'server_result' => $serverResult,
                    'client_match'  => $clientMatch,
                    'agree'         => ($serverResult === 'ok') === $clientMatch,
                    'appVersion'    => is_array($req->userDeviceDetails) ? ($req->userDeviceDetails['appVersion'] ?? null) : null,
                ]);
                if (!$clientMatch) {
                    return response()->json([
                        'status'  => 400,
                        'message' => 'Invalid OTP. Please try again.',
                    ], 400);
                }
            }

            $mobile = $req->contactNo;

            // ── Check if customer user exists (roleId = 3; astrologers may share the same number) ──
            $user = \App\Support\PhoneAccountLookup::findCustomerByContactNo((string) $mobile);
            $isNewUser = !$user;

            if ($user) {
                \Illuminate\Support\Facades\Cache::forget('referral:pending:' . $mobile);
                if ($req->filled('referral_token')) {
                    return response()->json([
                        'status'  => 422,
                        'message' => 'Referral code can only be used by new customers.',
                    ], 422);
                }

                // Customer accounts only: checked before any token is issued or record updated.
                if ($rejection = $this->customerLoginRejection($user)) {
                    return $rejection;
                }

                // ── EXISTING USER: Log in directly ──
                if (!$token = auth('api')->login($user)) {
                    return response()->json([
                        'status'  => 401,
                        'message' => 'Authentication failed. Please try again.',
                    ], 401);
                }
            } else {
                // ── NEW USER: Auto-register with mobile number ──
                $referralToken = trim((string) ($req->input('referral_token') ?: \Illuminate\Support\Facades\Cache::pull('referral:pending:' . $mobile, '')));
                $referralValidation = null;
                if ($referralToken !== '') {
                    $referralValidation = app(\App\Services\ReferralService::class)
                        ->validateReferralCode($referralToken, (string) $mobile);
                    if (empty($referralValidation['valid'])) {
                        return response()->json([
                            'status'  => 422,
                            'message' => $referralValidation['message'],
                        ], 422);
                    }
                }

                DB::beginTransaction();
                try {
                    $countryCode = !empty($req->countryCode) ? $req->countryCode : '+91';

                    $user = User::create([
                        'name'        => $req->name ?? 'User',
                        'contactNo'   => $mobile,
                        'email'       => null,
                        'password'    => Hash::make(Str::random(64)), // OTP-only account: unusable random password
                        'birthDate'   => $req->birthDate ?? null,
                        'birthTime'   => !empty($req->birthTime) ? $req->birthTime : '00:00',
                        'birthPlace'  => $req->birthPlace ?? null,
                        'addressLine1'=> $req->addressLine1 ?? null,
                        'location'    => $req->location ?? null,
                        'pincode'     => $req->pincode ?? null,
                        'gender'      => $req->gender ?? null,
                        'countryCode' => $countryCode,
                        'country'     => $countryCode === '+91' ? 'india' : ($req->country ?? null),
                        'referral_token' => '',
                        'referrer_id' => 0,
                    ]);

                    // Generate referral token
                    if (function_exists('numberToCharacterString')) {
                        $user->update(['referral_token' => 'REF' . numberToCharacterString($user->id)]);
                    }

                    // Assign customer role
                    UserRole::create([
                        'userId' => $user->id,
                        'roleId' => 3,
                    ]);

                    // Handle device details
                    if (!empty($req->userDeviceDetails)) {
                        UserDeviceDetail::create([
                            'userId'             => $user->id,
                            'appId'              => 1,
                            'deviceId'           => $req->userDeviceDetails['deviceId'] ?? null,
                            'fcmToken'           => $req->userDeviceDetails['fcmToken'] ?? null,
                            'deviceLocation'     => $req->userDeviceDetails['deviceLocation'] ?? null,
                            'deviceManufacturer' => $req->userDeviceDetails['deviceManufacturer'] ?? null,
                            'deviceModel'        => $req->userDeviceDetails['deviceModel'] ?? null,
                            'appVersion'         => $req->userDeviceDetails['appVersion'] ?? null,
                            'subscription_id'    => $req->userDeviceDetails['subscription_id'] ?? null,
                        ]);
                    } else {
                        UserDeviceDetail::create(['userId' => $user->id, 'appId' => 1]);
                    }

                    // Attribute and reward referral atomically after OTP verification
                    if ($referralValidation && !empty($referralValidation['valid'])) {
                        app(\App\Services\ReferralService::class)->attributeAndRewardReferral(
                            $referralValidation['referrer'],
                            $user,
                            $referralToken
                        );
                    }

                    DB::commit();

                } catch (Exception $ex) {
                    DB::rollback();
                    return response()->json([
                        'status'  => 500,
                        'message' => 'Account creation failed: ' . $ex->getMessage(),
                    ], 500);
                }

                // Login the newly created user
                if (!$token = auth('api')->login($user)) {
                    return response()->json([
                        'status'  => 401,
                        'message' => 'Authentication failed after registration.',
                    ], 401);
                }
            }

            // ── Update device details on subsequent logins ──
            if (!empty($req->userDeviceDetails) && is_array($req->userDeviceDetails)) {
                \App\Services\DeviceTokenService::register($user->id, $req->userDeviceDetails);
            }

            // ── Build response identical to loginAppUser ──
            $defaultCallTime = DB::table('systemflag')
                ->where('name', 'defaultcalltime')
                ->value('value');

            $idCollection = collect([(object) ['id' => $user->id]]);
            $response = $this->respondWithTokenApp($token, $idCollection);
            $data = $response->getData(true);
            $data['defaultCallTime'] = (int) $defaultCallTime;
            $data['isNewUser']       = $isNewUser;

            return response()->json($data, 200);

        } catch (Exception $e) {
            Log::error('verifyCustomerOtpAndLogin exception: ' . $e->getMessage());
            return response()->json([
                'status'  => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /api/deviceDetails (api.auth)
     * Register / refresh the FCM token and OneSignal subscription id of the authenticated
     * Customer or Astrologer. Accepts either a `userDeviceDetails` object or the same fields
     * at the top level. Any userId in the body is ignored.
     */
    public function addDeviceDetails(Request $req)
    {
        try {
            $user = $req->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
            }

            // Role from the database, not from the client-supplied appId.
            $roleIds = UserRole::where('userId', $user->id)->pluck('roleId')->map(fn ($r) => (int) $r)->all();
            if (!array_intersect($roleIds, [2, 3])) {
                return response()->json(['message' => 'Device registration is only available for customers and astrologers', 'status' => 403], 403);
            }

            $details = is_array($req->userDeviceDetails) ? $req->userDeviceDetails : $req->only([
                'appId', 'deviceId', 'fcmToken', 'deviceLocation', 'deviceManufacturer', 'deviceModel', 'appVersion', 'subscription_id',
            ]);

            $validator = Validator::make($details, [
                'fcmToken' => 'nullable|string|max:255',
                'subscription_id' => 'nullable|string|max:255',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first(), 'status' => 400], 400);
            }
            if (empty($details['fcmToken']) && empty($details['subscription_id'])) {
                return response()->json(['message' => 'fcmToken or subscription_id is required', 'status' => 400], 400);
            }

            \App\Services\DeviceTokenService::register($user->id, $details);

            return response()->json([
                'message' => 'Device details saved successfully',
                'status' => 200,
            ], 200);
        } catch (Exception $e) {
            Log::error('addDeviceDetails failed', ['userId' => $user->id ?? null, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Unable to save device details', 'status' => 500], 500);
        }
    }
}
