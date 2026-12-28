<?php

namespace App\Http\Controllers\frontend;
use App\Http\Controllers\Controller;
use App\Services\VedikaApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use App\Models\AstrologerModel\AstrologerStory;
use Carbon\Carbon;
use App\Models\UserModel\AstromallProduct;
use App\Models\AstrologerModel\Astrologer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\AdminModel\SystemFlag;
use App\Models\AdminModel\Banner;
use App\Models\AstrologerModel\AstrologyVideo;
use App\Models\AstrologerModel\Blog;
use App\Models\UserModel\AstrotalkInNews;
use App\Models\UserModel\ProductCategory;
use Symfony\Component\HttpFoundation\Session\Session;
use App\Models\Horosign;
use App\Models\WebHomeFaq;
use App\Models\UserModel\UserDeviceDetail;
use Illuminate\Support\Facades\Cache;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Models\AstrologerModel\AstrologerCategory;
use App\Models\UserModel\UserWallet;
use App\Models\PujaCategory;

class HomeController extends Controller
{
    public function home(Request $request)
    {
//    $session = new Session();
//      $token = $session->get('token');
//     JWTAuth::setToken($token);
//             $user = JWTAuth::authenticate();
//             // $user->load('wallet');
//             //  $user->totalWalletAmount = $user->wallet ? $user->wallet->amount : 0;
//         dd($user);
        $userId='';
        if(authcheck()){
        $userId=authcheck()['id'];
        }

        $session = new Session();
        $token = $session->get('token');

        $astrotalkInNews = AstrotalkInNews::query()->where('isActive', '=', '1')->orderBy('id', 'DESC')->limit(10)->get();
        $astrologyVideo = AstrologyVideo::query()->where('isActive', '=', '1')->orderBy('id', 'DESC')->limit(10)->get();


        $liveAstrologer = DB::table('liveastro')->join('astrologers', 'astrologers.id', '=', 'liveastro.astrologerId')->join('skills', function ($join) {
        $join->whereRaw('FIND_IN_SET(skills.id, astrologers.primarySkill)');})->where('liveastro.isActive', true)->select('astrologers.name','astrologers.profileImage',
        'liveastro.*','astrologers.charge','astrologers.videoCallRate',DB::raw('GROUP_CONCAT(skills.name) as skill_names'))->groupBy('liveastro.id','astrologers.name',
        'astrologers.profileImage','astrologers.charge','astrologers.videoCallRate')->orderBy('liveastro.id', 'DESC')->get();


        $horosign = Horosign::query()->where('isActive',1)->get();

        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
        $freekundali = $getsystemflag->where('name', 'FreeKundali')->first();
        $kundali_matching = $getsystemflag->where('name', 'KundaliMatching')->first();
        $panchang = $getsystemflag->where('name', 'TodayPanchang')->first();
        // $blog = $getsystemflag->where('name', 'Blog')->first();
        $blog = Blog::query()->where('isActive',1)->orderBy('created_at', 'desc')->take(3)->get();
        $shop = $getsystemflag->where('name', 'Astromall')->first();
        $daily_horoscope = $getsystemflag->where('name', 'DailyHoroscope')->first();
        $puja = $getsystemflag->where('name', 'Puja')->first();

        $webfaqs = WebHomeFaq::query()->get();
        // Stories
        $twentyFourHoursAgo = Carbon::now()->subHours(24);
        if (authcheck()) {
            $id = authcheck()['id'];
            $stories = AstrologerStory::join('astrologers', 'astrologers.id', '=', 'astrologer_stories.astrologerId')
                ->where('astrologer_stories.created_at', '>=', $twentyFourHoursAgo)
                ->where('astrologer_stories.created_at', '<=', Carbon::now())
                ->select(
                    'astrologer_stories.astrologerId',
                    'astrologers.name',
                    'astrologers.profileImage',
                    DB::raw('COUNT(astrologer_stories.id) as story_count'),
                    DB::raw('MAX(astrologer_stories.created_at) as latest_story_date'),
                    DB::raw(
                        '(CASE WHEN (select Count(story_view_counts.id) from story_view_counts inner join astrologer_stories as sub_story ON sub_story.id = story_view_counts.storyId where sub_story.astrologerId=astrologer_stories.astrologerId AND story_view_counts.userId="' . $id . ' ") = COUNT(astrologer_stories.id) THEN 1 ELSE 0 END) as allStoriesViewed'
                    )
                )
                ->groupBy('astrologer_stories.astrologerId', 'astrologers.name', 'astrologers.profileImage')
                ->orderBy('latest_story_date', 'DESC')
                ->get();
        } else {
            $stories = AstrologerStory::join('astrologers', 'astrologers.id', '=', 'astrologer_stories.astrologerId')
                ->where('astrologer_stories.created_at', '>=', $twentyFourHoursAgo)
                ->where('astrologer_stories.created_at', '<=', Carbon::now())
                ->select(
                    'astrologer_stories.astrologerId',
                    'astrologers.name',
                    'astrologers.profileImage',
                    DB::raw('COUNT(astrologer_stories.id) as story_count'),
                    DB::raw('MAX(astrologer_stories.created_at) as latest_story_date')
                )
                ->groupBy('astrologer_stories.astrologerId', 'astrologers.name', 'astrologers.profileImage')
                ->orderBy('latest_story_date', 'DESC')
                ->get();
        }
            $Productlist = AstromallProduct::query()->where('isActive',1)->orderBy('created_at', 'desc')->take(4)->get();
            $productRatings = \App\Services\ProductRatingService::forProducts($Productlist->pluck('id'));

            // Today's Panchang is loaded by the page itself from front.todayPanchang.

        if($request->ref){
            $session->set('referrel_token', $request->ref);
        }

        $sortBy = $request->sortBy;
        $astrologerCategoryId=(int)$request->astrologerCategoryId;
        $searchTerm = $request->input('s');

        // Read directly: calling our own API over HTTP ties up a second web worker for every visitor.
        $getIntakeForm = ['recordList' => [], 'default_time' => null];
        if ($userId) {
            $intake = DB::table('intakeform')->where('userId', $userId)->latest()->first();
            $getIntakeForm = [
                'recordList' => $intake ? [(array) $intake] : [],
                'default_time' => DB::table('systemflag')->where('name', 'defaultcalltime')->value('value'),
            ];
        }

        $isFreeChat = DB::table('systemflag')->where('name', 'FirstFreeChat')->select('value')->first();
        $isFreeAvailable=true;
        if ($isFreeChat->value == 1) {
            if ($userId) {
                $isChatRequest = DB::table('chatrequest')->where('userId', $userId)->where('chatStatus', '=', 'Completed')->first();
                $isCallRequest = DB::table('callrequest')->where('userId', $userId)->where('callStatus', '=', 'Completed')->first();
                if ($isChatRequest || $isCallRequest) {
                    $isFreeAvailable = false;
                } else {
                    $isFreeAvailable = true;
                }
            }
        } else {
            $isFreeAvailable = false;
        }


        $getAstrologerCategory = AstrologerCategory::where('isActive',1)->get();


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
            $timeout = config('app.astrologer_online_timeout', 180);
            $astrologerQuery->orderByRaw('
                CASE
                    WHEN abp.astrologer_id IS NOT NULL THEN 1
                    ELSE 2
                END
            ')
            ->orderByRaw('
                CASE
                    WHEN (astrologers.chatStatus = "Online" OR astrologers.callStatus = "Online")
                         AND astrologers.last_seen_at >= NOW() - INTERVAL ' . $timeout . ' SECOND THEN 1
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

            // Names of skills, languages and categories are only used by the JSON list
            if (!$request->ajax()) {
                continue;
            }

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
        $Callsection = $getsystemflag->where('name', 'Callsection')->first();
        $userWalletAmount = 0;
        if (authcheck()) {
            $userWalletAmount = UserWallet::where('userId', authcheck()->id)->value('amount') ?? 0;
        }

        $currentDatetime = \Carbon\Carbon::now();

        return view('frontend.pages.index', [
            'token' => $token,
            'astrotalkInNews'=>$astrotalkInNews,
            'astrologyVideo'=>$astrologyVideo,
            'liveAstrologer' => $liveAstrologer,
            'astrologer' => $astrologer,
            'currency' => $currency,
            'freekundali' => $freekundali,
            'kundali_matching' => $kundali_matching,
            'blog' => $blog,
            'shop' => $shop,
            'panchang' => $panchang,
            'daily_horoscope' => $daily_horoscope,
            'stories' => $stories,
            'puja' => $puja,
            'horosign' => $horosign,
            'Productlist' => $Productlist,
            'productRatings' => $productRatings,
            'webfaqs'=>$webfaqs,
            'getAstrologer' => $astrologer,
            'getAstrologerCategory' => $getAstrologerCategory,
            'sortBy' => $sortBy,
            'astrologerCategoryId' => $astrologerCategoryId,
            'getIntakeForm' => $getIntakeForm,
            'isFreeAvailable' => $isFreeAvailable,
            'searchTerm' => $searchTerm,
            'currency' => $currency,
            'Callsection' => $Callsection,
            'userId' => $userId,
            'walletAmount' => $userWalletAmount,
        ]);
    }

    /** Today's Panchang for New Delhi, for the card on the home page. Never sends made-up values. */
    public function todayPanchang()
    {
        $now = now('Asia/Kolkata');
        $key = 'home_panchang_' . $now->format('Y-m-d-H');
        $data = Cache::get($key);

        if ($data === null) {
            $result = (new \App\Services\JyotishamApiService())
                ->panchang($now->format('d/m/Y'), $now->format('H:i'), 28.6139, 77.2090, 5.5);
            $r = $result['response'] ?? null;
            $data = [];
            if ((int) ($result['status'] ?? 0) === 200 && !empty($r['tithi']['name'])) {
                $d = $r['advanced_details'] ?? [];
                $till = fn ($part) => empty($r[$part]['end']) ? null : 'till ' . $r[$part]['end'];
                $data = [
                    'sunrise' => $d['sun_rise'] ?? null,
                    'sunset' => $d['sun_set'] ?? null,
                    'moonrise' => $d['moon_rise'] ?? null,
                    'moonset' => $d['moon_set'] ?? null,
                    'month' => $d['masa']['amanta_name'] ?? null,
                    'samvat' => trim('Vikram ' . ($d['years']['vikram_samvaat'] ?? '') . ' - ' . ($d['years']['vikram_samvaat_name'] ?? ''), ' -'),
                    'tithi' => $r['tithi']['name'],
                    'tithi_end' => $till('tithi'),
                    'nakshatra' => $r['nakshatra']['name'] ?? null,
                    'nakshatra_end' => $till('nakshatra'),
                    'karana' => $r['karana']['name'] ?? null,
                    'karana_end' => $till('karana'),
                    'yoga' => $r['yoga']['name'] ?? null,
                    'yoga_end' => $till('yoga'),
                ];
            }
            // A failure is remembered briefly so a service that is down is not called for every visitor
            Cache::put($key, $data, $data ? now()->addHours(3) : now()->addMinutes(2));
        }

        return $data
            ? response()->json($data)
            : response()->json(['message' => 'Panchang is not available right now.'], 503);
    }


      private function getTimezoneOffset($timezone)
    {
        $time = new \DateTime('now', new \DateTimeZone($timezone));
        return $time->getOffset() / 3600; // Convert seconds to hours
    }

    public function getAstrologerStories($id)
    {
        $twentyFourHoursAgo = Carbon::now()->subHours(24);


        $stories = AstrologerStory::select('*', DB::raw('(Select Count(story_view_counts.id) as StoryViewCount from story_view_counts where storyId=astrologer_stories.id) as StoryViewCount'))
            ->where('created_at', '>=', $twentyFourHoursAgo)
            ->where('created_at', '<=', Carbon::now())
            ->where('astrologerId', $id)
            ->orderBy('created_at', 'DESC')
            ->get();


        return response()->json($stories);
    }



    public function viewstory(Request $req)
    {
        try {

            $id = authcheck()['id'] ? authcheck()['id'] : 0;
            // Check if the combination of userId and storyId already exists
            if (DB::table('story_view_counts')->where('userId', $id)->where('storyId', $req->storyId)->exists()) {
                return response()->json(['message' => 'Story already viewed', 'status' => 200], 200);
            }

            // Insert data into story_view_counts table
            $countview = DB::table('story_view_counts')->insert([
                'userId' => $id,
                'storyId' => $req->storyId,
            ]);

            if ($countview) {
                return response()->json(['message' => 'Story Viewed successfully', 'status' => 200], 200);
            } else {
                return response()->json(['error' => 'Failed to insert data', 'status' => 500], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


    public function storeSubscriptionId(Request $request){
        if(authcheck()){
            $userId = authcheck()['id'];
              // dd($userId);
          // Find the user's device details
              $userDeviceDetails = DB::table('user_device_details')->where('userId', $userId)->first();

              if($userDeviceDetails){
                   DB::table('user_device_details')
                  ->where('userId', $userId)
                   ->update([
                          'subscription_id_web' => $request->subscription_id_web,
                          'updated_at' => now()
                      ]);
              }else{
                   $userDeviceDetail = UserDeviceDetail::create([
                      'userId' => $userId,
                      'appId' => 1,
                      'subscription_id_web' => $request->subscription_id_web,
                      'created_at' => now(),
                      'updated_at' => now(),
                  ]);
              }

              return response()->json(['message' => 'Subscription ID stored successfully.'], 200);


          }

    }


    public function getStates($countryId)
    {
        $states = DB::table('states')->where('country_id', $countryId)->get();
        return response()->json($states);
    }

    public function getCities($stateId)
    {
        $cities =DB::table('cities')->where('state_id', $stateId)->get();
        return response()->json($cities);
    }


    public function getMyAppointment(Request $request)
    {

    }



    public function myAppointment(Request $request)
{
    if (!authcheck()) {
        return redirect()->route('front.home');
    }

    $userId = authcheck()['id']; // user id

    $appointments = DB::table('call_request_apoinments')
        ->join('callrequest', 'callrequest.id', '=', 'call_request_apoinments.callId')
        ->join('astrologers', 'astrologers.id', '=', 'call_request_apoinments.astrologerId')
        ->where('call_request_apoinments.userId', $userId)
        ->select(
            // ✅ call_request_apoinments se
            'call_request_apoinments.id as id',
            'call_request_apoinments.callId',
            'call_request_apoinments.astrologerId',
            'call_request_apoinments.userId',
            'call_request_apoinments.amount',
            'call_request_apoinments.call_duration',
            'call_request_apoinments.call_method',
            'call_request_apoinments.status as appointmentStatus',
            'call_request_apoinments.IsActive',
            'call_request_apoinments.created_at',
            'call_request_apoinments.updated_at',

            // ✅ callrequest se
            'callrequest.callStatus',
            'callrequest.IsSchedule',
            'callrequest.channelName',
            'callrequest.call_type',
            'callrequest.totalMin',
            'callrequest.schedule_date',
            'callrequest.schedule_time',

            // ✅ astrologer info
            'astrologers.name as astrologerName',
            'astrologers.profileImage'
        )
        ->orderBy('call_request_apoinments.id', 'DESC')
        ->get();

    return view('frontend.pages.my-appointment', compact('appointments'));
}




public function deleteAppointment($id)
{
    if (!authcheck()) {
        return redirect()->route('front.home')->with('error', 'Unauthorized Access');
    }

    $userId = authcheck()['id'];

    $appointment = DB::table('callrequest')
        ->where('id', $id)
        ->where('userId', $userId)
        ->first();

    if (!$appointment) {
        return redirect()->back()->with('error', 'Appointment not found.');
    }

    // Check schedule date & time
    if ($appointment->IsSchedule != 1 || !$appointment->schedule_date || !$appointment->schedule_time) {
        // Not scheduled, can delete
        DB::table('callrequest')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Appointment deleted successfully.');
    }

    $scheduleDateTime = \Carbon\Carbon::parse($appointment->schedule_date . ' ' . $appointment->schedule_time);
    $now = \Carbon\Carbon::now();
    $diffMinutes = $now->diffInMinutes($scheduleDateTime, false); // negative if past

    if ($diffMinutes < 0) {
        return redirect()->back()->with('info', 'Your appointment has already started or expired. You cannot delete it.');
    } elseif ($diffMinutes <= 5) {
        return redirect()->back()->with('warning', 'Your appointment starts soon. You cannot cancel it.');
    } else {
        DB::table('callrequest')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Appointment deleted successfully.');
    }
}



public function show($id)
{
    $news = AstrotalkInNews::findOrFail($id);

    $relatedServices = AstrotalkInNews::take(4)->get(); // Example
    $astrologers = Astrologer::inRandomOrder()->where('isVerified', '1')->take(15)->get();
    $recentBlogs = Blog::where('id', '!=', $id)->latest()->take(5)->get();
    $astrologyVideo = AstrologyVideo::query()->where('isActive', '=', '1')->orderBy('id', 'DESC')->limit(10)->get();

    return view('frontend.pages.newsdetails', compact('news', 'relatedServices', 'astrologers', 'recentBlogs', 'astrologyVideo'));
}



    public function showIntakeForm(Request $request)
    {
        $userId = Auth::check() ? Auth::id() : null;
        $existingData = null;

        if ($userId) {
            $existingData = Intakeform::where('userId', $userId)->first();
        }

        return view('intakeform', compact('existingData'));
    }

    public function storeOrUpdateIntakeForm(Request $request)
    {
        $userId = Auth::check() ? Auth::id() : null;

        if (!$userId) {
            return redirect()->back()->with('error', 'You must be logged in.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phoneNumber' => 'required|string|max:20',
            'countryCode' => 'nullable|string|max:10',
            'gender' => 'nullable|string|max:10',
            'birthDate' => 'nullable|date',
            'birthTime' => 'nullable|string|max:20',
            'birthPlace' => 'nullable|string|max:255',
            'maritalStatus' => 'nullable|string|max:50',
            'occupation' => 'nullable|string|max:100',
            'topicOfConcern' => 'nullable|string|max:255',
        ]);

        $existing = Intakeform::where('userId', $userId)->first();

        if ($existing) {
            $existing->update($validated);
            return redirect()->back()->with('success', 'Form updated successfully!');
        } else {
            $validated['userId'] = $userId;
            Intakeform::create($validated);
            return redirect()->back()->with('success', 'Form submitted successfully!');
        }
    }




 public function randomcall(Request $request)
    {

        if(!authcheck())
            return redirect()->route('front.home');

        $callrequest=DB::table('callrequest')->where('userId',authcheck()['id'])->where('id',$request->callId)->first();
        // dd($callrequest);

        if($callrequest->callStatus!='Confirmed')
            return redirect()->route('front.home');

            $session = new Session();
            $token = $session->get('token');

        Artisan::call('cache:clear');



        $getAstrologer = Http::withoutVerifying()->post(url('/') . '/api/getAstrologerById', [
            'astrologerId' => $request->astrologerId,
        ])->json();
        // dd($getAstrologer);

          $getSystemFlag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag',[
            'token' => $token,
        ])->json();
        // Convert the response JSON array to a collection
        $recordList = $getSystemFlag['recordList'];

        $agoraAppIdObject = null;
        foreach ($recordList as $item) {
            if ($item['name'] === 'AgoraAppId') {
                $agoraAppIdObject = $item;
                break;
            }
        }
        $agoraAppIdValue = $agoraAppIdObject['value'];


        return view('frontend.pages.callpage', [
            'getAstrologer' => $getAstrologer,
            'callrequest' => $callrequest,
            'agoraAppIdValue' => $agoraAppIdValue,
        ]);
    }


    public function randomgetMyCall(Request $request)
    {
        Artisan::call('cache:clear');

        if(!authcheck())
            return redirect()->route('front.home');

        $session = new Session();
        $token = $session->get('token');

        $getUserById = Http::withoutVerifying()->post(url('/') . '/api/getUserById',[
            'userId' => authcheck()['id'],
            'token' => $token,
        ])->json();

            // dd($getUserById);

        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile',[
            'token' => $token,

        ])->json();


          $getsystemflag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag',[
            'token' => $token,
        ])->json();

        $getsystemflag = collect($getsystemflag['recordList']);
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();






        return view('frontend.pages.my-calls', [
            'getUserById' => $getUserById,
            'getProfile' => $getProfile,
            'currency' => $currency,
        ]);
    }




    public function courseDetails($id)
    {
        $course = \App\Models\Course::where('id', $id)->first();
        if (!$course) {
            return redirect()->route('front.astroEducation')->with('error', 'Course not found.');
        }

        $chapters = \App\Models\CourseChapter::where('course_id', $id)->where('isActive', 1)->get();
        
        $userId = authcheck() ? authcheck()['id'] : null;
        $isPurchased = false;
        if ($userId) {
            $isPurchased = \Illuminate\Support\Facades\DB::table('course_orders')
                ->where('course_id', $id)
                ->where('astrologerId', $userId)
                ->exists();
        }

        $otherCourses = \App\Models\Course::where('id', '!=', $id)->where('isActive', 1)->take(4)->get();
        $session = new \Symfony\Component\HttpFoundation\Session\Session();
        $token = $session->get('token');

        return view('frontend.pages.course-details', compact('course', 'chapters', 'isPurchased', 'otherCourses', 'token'));
    }

    public function userCourseList(Request $request)
    {
        if (!authcheck()) {
            return redirect()->route('front.home');
        }

        $userId = authcheck()['id'];
        $purchasedCourses = \Illuminate\Support\Facades\DB::table('course_orders')
            ->join('courses', 'courses.id', '=', 'course_orders.course_id')
            ->where('course_orders.astrologerId', $userId)
            ->select('courses.*', 'course_orders.id as order_id', 'course_orders.course_order_status', 'course_orders.course_completion_status', 'course_orders.created_at as purchase_date')
            ->get();

        return view('frontend.pages.user-course-list', compact('purchasedCourses'));
    }
}
