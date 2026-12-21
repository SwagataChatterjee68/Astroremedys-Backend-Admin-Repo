<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\SystemFlag;
use App\Models\ReferralSetting;
use App\Services\AccountDeletionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Session\Session;

class AccountController extends Controller
{
    public function getMyAccount(Request $request)
    {
        $user = authcheck();
        if (!$user) {
            return redirect()->route('front.home');
        }

        $userData = is_array($user) ? $user : $user->toArray();
        $userWallet = DB::table('user_wallets')->where('userId', $userData['id'] ?? 0)->value('amount') ?? 0;
        $userData['totalWalletAmount'] = $userWallet;

        $getuserdetails = [
            'status' => 200,
            'message' => 'Get Profile Successfully',
            'userDetails' => $userData
        ];

        $referral_settings = ReferralSetting::first();
        $currency = SystemFlag::where('name', 'currencySymbol')->first();

        return view('frontend.pages.my-account', [
            'getuserdetails' => $getuserdetails,
            'referral_settings' => $referral_settings,
            'currency' => $currency,
        ]);
    }

    public function deleteAccount(Request $req)
    {
        return authcheck()
            ? redirect()->route('front.getMyAccount')
            : redirect()->route('front.home');
    }

    public function destroyCustomerAccount(Request $request, AccountDeletionService $deletionService)
    {
        $authUser = authcheck();
        if (!$authUser || empty($authUser['id'])) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 401,
                    'message' => 'Unauthorized',
                ], 401);
            }
            return redirect()->route('front.home');
        }

        $session = new Session();
        $token = $session->get('token');
        $result = $deletionService->deleteCustomer((int) $authUser['id'], $token, true);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $result['status'],
                'message' => $result['message'],
            ], $result['status']);
        }

        if (empty($result['success'])) {
            return redirect()->route('front.getMyAccount')->with('error', $result['message']);
        }

        return redirect()->route('front.home')->with('success', $result['message']);
    }


    public function getMyFollowing(Request $request)
    {


        if(!authcheck())
            return redirect()->route('front.home');

            Artisan::call('cache:clear');
        $session = new Session();
        $token = $session->get('token');

        $getfollowing = Http::withoutVerifying()->post(url('/') . '/api/getFollower', [
            'userId' => authcheck()['id'],
            'token' => $token,
        ])->json();
            // dd($getfollowing);
        $getsystemflag = SystemFlag::all();
        $Chatsection = $getsystemflag->where('name', 'Chatsection')->first();

        $getsystemflag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag',[
            'token' => $token,
        ])->json();
        $getsystemflag = collect($getsystemflag['recordList']);
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();

        // dd($getfollowing);


        return view('frontend.pages.my-following', [
            'getfollowing'=>$getfollowing,
            'currency' => $currency,
            'Chatsection'=>$Chatsection,

        ]);
    }

    #------------------------blocked astrologer--------------------------------
    public function getblockAstrologer(Request $request)
    {


        if(!authcheck())
            return redirect()->route('front.home');

            Artisan::call('cache:clear');
        $session = new Session();
        $token = $session->get('token');

        $getblockastro = Http::withoutVerifying()->post(url('/') . '/api/getBlockAstrologer', [
            'token' => $token,
        ])->json();

        // dd($getblockastro);


        $getsystemflag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag')->json();
        $getsystemflag = collect($getsystemflag['recordList']);
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();

        // dd($getfollowing);


        return view('frontend.pages.blocked-astrologer', [
            'getblockastro'=>$getblockastro,
            'currency' => $currency,

        ]);
    }

}
