<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\AdminModel\SystemFlag;
use App\Models\AstrologerModel\Astrologer;
use App\Models\AstrologerModel\AstrologerCategory;
use Symfony\Component\HttpFoundation\Session\Session;
use Carbon\Carbon;
use App\Models\UserModel\UserWallet;

class AstrologerChatController extends Controller
{
    public function chatList(Request $request)
    {
        $userId = '';
        if (authcheck()) {
            $userId = authcheck()['id'];
        }

        $session = new Session();
        $token = $session->get('token');

        Artisan::call('cache:clear');

        $sortBy = $request->sortBy;
        $astrologerCategoryId = (int) $request->astrologerCategoryId;
        $astrologerType = $request->astrologerType;
        $searchTerm = $request->input('s');

        $getAstrologerCategory = AstrologerCategory::where('isActive', 1)->get();
        $getAstrologerType = DB::table('astrologer_types')->where('isActive', 1)->get();

        $getIntakeForm = Http::withoutVerifying()->post(url('/') . '/api/chatRequest/getIntakeForm', [
            'token' => $token,
        ])->json();

        // Check if user is eligible for free chat
        $isFreeChat = DB::table('systemflag')->where('name', 'FirstFreeChat')->select('value')->first();
        $isFreeAvailable = true;

        if ($isFreeChat->value == 1 && $userId) {
            $hasCompletedChat = DB::table('chatrequest')
                ->where('userId', $userId)
                ->where('chatStatus', 'Completed')
                ->exists();

            $hasCompletedCall = DB::table('callrequest')
                ->where('userId', $userId)
                ->where('callStatus', 'Completed')
                ->exists();

            $isFreeAvailable = !($hasCompletedChat || $hasCompletedCall);
        } else {
            $isFreeAvailable = false;
        }

        $boostCutoff = Carbon::now()->subHours(24);

        // Query to get astrologers
        $astrologerQuery = Astrologer::query()
            ->select('astrologers.*', DB::raw('
            (CASE WHEN abp.astrologer_id IS NOT NULL THEN 1 ELSE 0 END) as is_boosted,
            COALESCE(AVG(user_reviews.rating), 0) as rating
        '))
            ->leftJoin('astrologer_boosted_profiles as abp', function ($join) use ($boostCutoff) {
                $join->on('astrologers.id', '=', 'abp.astrologer_id')
                    ->where('abp.boosted_datetime', '>=', $boostCutoff);
            })
            ->leftJoin('user_reviews', 'astrologers.id', '=', 'user_reviews.astrologerId')
            ->where([
                ['astrologers.isActive', true],
                ['astrologers.isVerified', true],
                ['astrologers.isDelete', false]
            ])
            ->whereNotIn('astrologers.id', function ($query) use ($request) {
                $query->select('astrologerId')
                    ->from('blockastrologer')
                    ->where('userId', '=', $request->userId);
            })
            ->groupBy('astrologers.id');

        // Apply category filter
        if ($astrologerCategoryId) {
            $astrologerQuery->whereRaw("FIND_IN_SET(?, astrologers.astrologerCategoryId)", [$astrologerCategoryId]);
        }

        // Apply astrologer type filter
        if ($astrologerType && $astrologerType != '0') {
            $typeIds = DB::table('astrologer_types')->where('name', 'LIKE', "%{$astrologerType}%")->orWhere('id', $astrologerType)->pluck('id')->toArray();
            $typeNames = DB::table('astrologer_types')->where('name', 'LIKE', "%{$astrologerType}%")->orWhere('id', $astrologerType)->pluck('name')->toArray();

            $astrologerQuery->where(function($q) use ($astrologerType, $typeIds, $typeNames) {
                $q->where('astrologers.astrologer_type', $astrologerType)
                  ->orWhere('astrologers.astrologer_type', 'LIKE', "%{$astrologerType}%")
                  ->orWhereRaw("FIND_IN_SET(?, astrologers.astrologer_type)", [$astrologerType]);

                foreach ($typeIds as $tId) {
                    $q->orWhereRaw("FIND_IN_SET(?, astrologers.astrologer_type)", [$tId]);
                }
                foreach ($typeNames as $tName) {
                    $q->orWhereRaw("FIND_IN_SET(?, astrologers.astrologer_type)", [$tName]);
                }
            });
        }

        // Sorting without switch or case
        $sortBy = $request->sortBy;

        if ($sortBy === 'experienceHighToLow') {
            $astrologerQuery->orderBy('astrologers.experienceInYears', 'DESC');
        } elseif ($sortBy === 'experienceLowToHigh') {
            $astrologerQuery->orderBy('astrologers.experienceInYears', 'ASC');
        } elseif ($sortBy === 'priceHighToLow') {
            $astrologerQuery->orderBy('astrologers.charge', 'DESC');
        } elseif ($sortBy === 'priceLowToHigh') {
            $astrologerQuery->orderBy('astrologers.charge', 'ASC');
        } else {
            // Default random + boosted + online + rating order
            $astrologerQuery->orderByRaw('
            CASE
                WHEN abp.astrologer_id IS NOT NULL THEN 1
                ELSE 2
            END
        ')
                ->orderByRaw('
            CASE
                WHEN (astrologers.chatStatus = "Online" OR astrologers.callStatus = "Online") AND astrologers.last_seen_at >= NOW() - INTERVAL ' . config('app.astrologer_online_timeout', 180) . ' SECOND THEN 1
                ELSE 2
            END
        ')
                ->orderBy('rating', 'DESC');
        }

        // Search filter
        if ($s = trim($request->input('s'))) {
            $matchingSkillIds = DB::table('skills')->where('name', 'LIKE', "%{$s}%")->pluck('id')->toArray();
            $matchingCatIds = DB::table('astrologer_categories')->where('name', 'LIKE', "%{$s}%")->pluck('id')->toArray();
            $matchingLangIds = DB::table('languages')->where('languageName', 'LIKE', "%{$s}%")->pluck('id')->toArray();
            $matchingTypeIds = DB::table('astrologer_types')->where('name', 'LIKE', "%{$s}%")->pluck('id')->toArray();
            $matchingTypeNames = DB::table('astrologer_types')->where('name', 'LIKE', "%{$s}%")->pluck('name')->toArray();

            $astrologerQuery->where(function ($q) use ($s, $matchingSkillIds, $matchingCatIds, $matchingLangIds, $matchingTypeIds, $matchingTypeNames) {
                $q->where('astrologers.name', 'LIKE', "%{$s}%")
                  ->orWhere('astrologers.loginBio', 'LIKE', "%{$s}%")
                  ->orWhere('astrologers.primarySkill', 'LIKE', "%{$s}%")
                  ->orWhere('astrologers.allSkill', 'LIKE', "%{$s}%")
                  ->orWhere('astrologers.astrologerCategoryId', 'LIKE', "%{$s}%")
                  ->orWhere('astrologers.astrologer_type', 'LIKE', "%{$s}%")
                  ->orWhere('astrologers.languageKnown', 'LIKE', "%{$s}%");

                foreach ($matchingSkillIds as $skillId) {
                    $q->orWhereRaw("FIND_IN_SET(?, astrologers.primarySkill)", [$skillId])
                      ->orWhereRaw("FIND_IN_SET(?, astrologers.allSkill)", [$skillId]);
                }

                foreach ($matchingCatIds as $catId) {
                    $q->orWhereRaw("FIND_IN_SET(?, astrologers.astrologerCategoryId)", [$catId]);
                }

                foreach ($matchingLangIds as $langId) {
                    $q->orWhereRaw("FIND_IN_SET(?, astrologers.languageKnown)", [$langId]);
                }

                foreach ($matchingTypeIds as $tId) {
                    $q->orWhereRaw("FIND_IN_SET(?, astrologers.astrologer_type)", [$tId]);
                }

                foreach ($matchingTypeNames as $tName) {
                    $q->orWhereRaw("FIND_IN_SET(?, astrologers.astrologer_type)", [$tName]);
                }
            });
        }

        // Apply pagination
        $astrologer = $astrologerQuery->paginate(15);


        foreach ($astrologer as $astro) {
            $astro->isFreeAvailable = $isFreeAvailable;

            // Fetch and count reviews
            $reviewCount = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                ->where('astrologerId', $astro->id)
                ->count();
            $astro->reviews = $reviewCount;

            // Calculate average rating
            $astro->rating = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                ->where('astrologerId', $astro->id)
                ->avg('rating') ?? 0;

            // Convert comma-separated values into arrays
            $astrologerCategoryIds = array_map('intval', explode(',', $astro->astrologerCategoryId));
            $allSkillIds = array_map('intval', explode(',', $astro->allSkill));
            $primarySkillIds = array_map('intval', explode(',', $astro->primarySkill));
            $languageIds = array_map('intval', explode(',', $astro->languageKnown));

            // Fetch related data
            $astro->astrologerCategory = DB::table('astrologer_categories')
                ->whereIn('id', $astrologerCategoryIds)
                ->pluck('name')
                ->implode(',');

            $astro->allSkill = DB::table('skills')
                ->whereIn('id', $allSkillIds)
                ->pluck('name')
                ->implode(',');

            $astro->primarySkill = DB::table('skills')
                ->whereIn('id', $primarySkillIds)
                ->pluck('name')
                ->implode(',');

            $astro->languageKnown = DB::table('languages')
                ->whereIn('id', $languageIds)
                ->pluck('languageName')
                ->implode(',');
        }

        if ($request->ajax()) {
            return response()->json([
                'getAstrologer' => $astrologer,
            ]);
        }

        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
        $Chatsection = $getsystemflag->where('name', 'Chatsection')->first();
        $userWalletAmount = 0;
        if (authcheck()) {
            $userWalletAmount = UserWallet::where('userId', authcheck()['id'])->value('amount') ?? 0;
        }

        return view('frontend.pages.astrologer-chat-list', [
            'getAstrologer' => $astrologer,  // Kept as a paginated collection
            'getAstrologerCategory' => $getAstrologerCategory,
            'getAstrologerType' => $getAstrologerType,
            'sortBy' => $sortBy,
            'astrologerCategoryId' => $astrologerCategoryId,
            'astrologerType' => $astrologerType,
            'getIntakeForm' => $getIntakeForm,
            'isFreeAvailable' => $isFreeAvailable,
            'searchTerm' => $searchTerm,
            'currency' => $currency,
            'Chatsection' => $Chatsection,
            'userId' => $userId,
            'walletAmount' => $userWalletAmount
        ]);
    }


    public function chat(Request $request)
    {

        if (!authcheck())
            return redirect()->route('front.home');

        $chatId = $request->chatId;
        $chatrequest = null;

        if ($chatId) {
            $chatrequest = DB::table('chatrequest')
                ->where('userId', authcheck()['id'])
                ->where('id', $chatId)
                ->first();
        }

        if (!$chatrequest) {
            $chatrequest = DB::table('chatrequest')
                ->where('userId', authcheck()['id'])
                ->whereNotIn('chatStatus', ['Completed', 'Rejected', 'Cancelled'])
                ->orderBy('id', 'DESC')
                ->first();
        }

        if (!$chatrequest)
            return redirect()->route('front.home');

        $session = new Session();
        $token = $session->get('token');

        $astrologerId = $request->astrologerId ?? ($chatrequest->astrologerId ?? null);

        $getAstrologer = Http::withoutVerifying()->post(url('/') . '/api/getAstrologerById', [
            'astrologerId' => $astrologerId,
        ])->json();
        $userWalletAmount = 0;
        if (authcheck()) {
            $userWalletAmount = UserWallet::where('userId', authcheck()['id'])->value('amount') ?? 0;
        }
        return view('frontend.pages.chatpage', [
            'getAstrologer' => $getAstrologer,
            'chatrequest' => $chatrequest,
            'walletAmount' => $userWalletAmount
        ]);
    }


    public function getMyChat(Request $request)
    {
        Artisan::call('cache:clear');

        if (!authcheck())
            return redirect()->route('front.home');

        $session = new Session();
        $token = $session->get('token');

        $getUserById = Http::withoutVerifying()->post(url('/') . '/api/getUserById', [
            'userId' => authcheck()['id'],
            'token' => $token,
        ])->json();



        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile', [
            'token' => $token,
        ])->json();


        $getsystemflag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag', [
            'token' => $token,
        ])->json();

        $getsystemflag = collect($getsystemflag['recordList']);
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();



        return view('frontend.pages.my-chats', [
            'getUserById' => $getUserById,
            'getProfile' => $getProfile,
            'currency' => $currency,

        ]);
    }


    public function getChatHistory(Request $request)
    {

        if (!authcheck())
            return redirect()->route('front.home');


        $session = new Session();
        $token = $session->get('token');

        Artisan::call('cache:clear');


        $getUserNotification = Http::withoutVerifying()->post(url('/') . '/api/getUserNotification', [
            'token' => $token,
        ])->json();

        $getAstrologer = Http::withoutVerifying()->post(url('/') . '/api/getAstrologerById', [
            'astrologerId' => $request->astrologerId,
        ])->json();

        $getUserHistoryReview = Http::withoutVerifying()->post(url('/') . '/api/getUserHistoryReview', [
            'userId' => authcheck()['id'],
            'astrologerId' => $request->astrologerId,
        ])->json();




        return view('frontend.pages.chat-history', [
            'getAstrologer' => $getAstrologer,
            'getUserNotification' => $getUserNotification,
            'getUserHistoryReview' => $getUserHistoryReview,
        ]);
    }


    public function getDateTime(Request $request)
    {
        return Carbon::now()->format('Y-m-d H:i:s');
    }

    public function getMyAiChat(Request $request)
    {
        Artisan::call('cache:clear');

        if (!authcheck())
            return redirect()->route('front.home');

        $session = new Session();
        $token = $session->get('token');

        $getUserById = Http::withoutVerifying()->post(url('/') . '/api/getUserById', [
            'userId' => authcheck()['id'],
            'token' => $token,
        ])->json();

        // dd($getUserById);

        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile', [
            'token' => $token,

        ])->json();


        $getsystemflag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag', [
            'token' => $token,
        ])->json();

        $getsystemflag = collect($getsystemflag['recordList']);
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();


        return view('frontend.pages.my-aichats', [
            'getUserById' => $getUserById,
            'getProfile' => $getProfile,
            'currency' => $currency,

        ]);
    }

    public function checkChatStatus(Request $request)
    {
        $chatId = $request->query('chatId');
        if (!$chatId) {
            return response()->json(['chatStatus' => null, 'status' => 400]);
        }
        $chat = DB::table('chatrequest')->where('id', $chatId)->first();
        return response()->json([
            'chatStatus' => $chat ? $chat->chatStatus : null,
            'chatId' => $chatId,
            'astrologerId' => $chat ? $chat->astrologerId : null,
            'status' => 200
        ]);
    }
}
