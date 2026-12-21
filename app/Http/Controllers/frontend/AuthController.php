<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\UserModel\UserDeviceDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Session\Session;

class AuthController extends Controller
{
    public function logout(Request $request)
    {

        if(!authcheck())
        return redirect()->route('front.home');


        $session = new Session();
        $token = $session->get('token');
        $logout = Http::withoutVerifying()->post(url('/') . '/api/logout', [
            'token' => $token,
        ])->json();

        $userDeviceDetail = UserDeviceDetail::where('userId', authcheck()['id'])->first();
        if ($userDeviceDetail) {
            $userDeviceDetail->subscription_id_web = null;
            $userDeviceDetail->fcmToken = null;
            $userDeviceDetail->updated_at = Carbon::now()->timestamp;
            $userDeviceDetail->update();
        }
        $session = new Session();
        $session->remove('token');

        return response()->json([
            "message" => "Logout User Successfully",
        ], 200);
    }

    public function userLogin(Request $request)
    {

       return view('frontend.pages.user-login');
    }


    public function userSignUp(Request $request)
    {
        // Phase 2A: the phone number must be verified server-side (purpose web_signup) before an
        // account or login session is created.
        if (!$request->filled('otp')) {
            return response()->json([
                'status' => 400,
                'message' => 'Please verify your mobile number with OTP. If you do not see the OTP field, refresh the page.',
            ], 400);
        }
        $otpResult = \App\Services\OtpService::verify($request->contactNo, $request->otp, 'web_signup');
        if ($otpResult !== 'ok') {
            return response()->json([
                'status' => 400,
                'message' => \App\Services\OtpService::message($otpResult),
            ], 400);
        }

        $session = new Session();
        $reftoken = $session->get('referrel_token');
        $countryCode = !empty($request->countryCode) ? $request->countryCode : '+91';

        $payload = [
            'name' => $request->name,
            'email' => $request->email,
            'contactNo' => $request->contactNo,
            'password' => $request->password, // addAppUser ignores this and sets a random password
            'birthDate' => $request->birthDate,
            'birthTime' => $request->birthTime,
            'birthPlace' => $request->birthPlace,
            'addressLine1' => $request->addressLine1,
            'location' => $request->location,
            'pincode' => $request->pincode,
            'gender' => $request->gender,
            'countryCode' => $countryCode,
            'country' => $countryCode == '+91' ? 'india' : $request->country,
            'referral_token' => $request->referral_code ?? $reftoken,
        ];

        if ($request->hasFile('profile')) {
            $image = $request->file('profile');
            $base64 = base64_encode(file_get_contents($image->getRealPath()));
            $payload['profile'] = $base64;
        }

        $apiRequest = new Request($payload);
        $userController = new \App\Http\Controllers\API\User\UserController();
        $apiResponse = $userController->addAppUser($apiRequest);
        $res = json_decode($apiResponse->getContent(), true);

        if (isset($res['status']) && $res['status'] == 200 && !empty($res['token'])) {
            $session->set('token', $res['token']);
            return response()->json([
                'status' => 200,
                'message' => 'Registration Successfully',
            ], 200);
        } else {
            $msg = 'Registration Failed';
            if (!empty($res['error'])) {
                if (is_array($res['error'])) {
                    $firstErr = reset($res['error']);
                    $msg = is_array($firstErr) ? $firstErr[0] : $firstErr;
                } else {
                    $msg = $res['error'];
                }
            } elseif (!empty($res['message'])) {
                $msg = $res['message'];
            }

            return response()->json([
                'status' => 400,
                'message' => $msg,
            ], 400);
        }
    }

    public function verifyOTL(Request $request)
    {
        // dd("fdsf");
        if(!empty($request->fromWeb)) {
            
            $countryCode = !empty($request->countryCode) ? $request->countryCode : '+91';
            $session = new Session();
            $reftoken = $session->get('referrel_token');
            
            if (!empty($request->isGoogleLogin)) {

                // Phase 2A: identity comes only from a server-verified Firebase ID token (no email-only path).
                $google = \App\Services\FirebaseIdTokenVerifier::verify($request->idToken);
                if (!$google) {
                    return response()->json([
                        'status' => 400,
                        'message' => 'Google sign-in could not be verified. Please refresh the page and try again.',
                    ], 400);
                }

                $userController = new \App\Http\Controllers\API\User\UserController();
                $loginResponse = $userController->loginAppUserVerified(new Request([
                    'email' => $google['email'],
                    'name' => $request->name,
                ]));
                $login = json_decode($loginResponse->getContent(), true);

                if(!empty($login['token']) && isset($login['status']) && $login['status'] == 200){
                    $session = new Session();
                    $session->set('token',$login['token']);
                    return response()->json([
                        'status' => 200,
                        'message' => "Login Successfully",
                    ], 200);
                }else{
                    $errorMsg = "Google Login Failed";
                    if (!empty($login['message'])) {
                        $errorMsg = $login['message'];
                    } elseif (!empty($login['error']['email'][0])) {
                        $errorMsg = $login['error']['email'][0];
                    }
                    return response()->json([
                        'status' => 400,
                        'message' => $errorMsg,
                    ], 400);
                }

            } else {
                $countryCode = ltrim($request->countryCode, '+');
                // Server-side OTP check (purpose web_login) against the HMAC recorded when the OTP was sent
                // (checkContactNoExistForUser / resendOtp). No fixed OTP and no client-side comparison.
                $otpResult = \App\Services\OtpService::verify($request->contactNo, $request->otp, 'web_login');
                $otpVerified = $otpResult === 'ok';

                if ($otpVerified) {
                // Internal login (no HTTP call to the public, now OTP-protected, /api/loginAppUser).
                $loginResponse = (new \App\Http\Controllers\API\User\UserController())->loginAppUserVerified(new Request([
                        'contactNo' => $request->contactNo,
                        'countryCode' => $countryCode,
                        'country'=> $countryCode == '+91' ? 'india' : $request->country,
                        'referral_token' => $reftoken,
                    ]));
                $login = json_decode($loginResponse->getContent(), true);

                if(($login['status'] ?? 400) == 200 && !empty($login['token'])){
                    $session = new Session();
                    $session->set('token',$login['token']);
                    // return redirect()->back();
                    return response()->json([
                        'status' => 200,
                        'message' => "Login Successfully",
                    ], 200);
                }else{
                    // return redirect()->route('front.home', ['error' => $login['error']['contactNo'][0]]);
                    return response()->json([
                        'status' => 400,
                        'message' => $login['error']['contactNo'][0] ?? ($login['message'] ?? 'Login failed. Please try again.'),
                    ], 400);
                }
                }else {
                    return response()->json([
                        'status' => 400,
                        'message' => \App\Services\OtpService::message($otpResult),
                    ], 400);
                }
            }
                
        } 

    }


}
