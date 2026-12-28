<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\Banner;
use App\Models\AdminModel\AppHomeSection;
use App\Models\AstrologerModel\AstrologyVideo;
use App\Models\AstrologerModel\Blog;
use Illuminate\Http\Request;
use App\Models\UserModel\AstrotalkInNews;
use App\Models\UserModel\ProductCategory;
use Illuminate\Support\Facades\Auth;
use App\Services\OneSignalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;


class CustomerHomeController extends Controller
{



    public function getCustomerHome(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            $appLanguage = $user ? $user->appLanguage : ($req->appLanguage ?? 'en');

            // Helper closure to handle image URLs
            $formatImageUrl = function ($path) {
                if (empty($path)) return null;

                // If already a full URL (http/https), leave it as-is
                if (preg_match('/^https?:\/\//', $path)) {
                    return $path;
                }

                // Otherwise convert to full URL using asset()
                return asset($path);
            };

            // Banner Section
            $banner = Banner::query()
                ->join('banner_types', 'banner_types.id', 'banners.bannerTypeId')
                ->where('banners.isActive', '1')
                ->whereNotIn('banner_types.name', ['Remedy', Banner::WEBSITE_SHOP])
                ->whereDate('fromDate', '<=', Carbon::today())
                ->whereDate('ToDate', '>=', Carbon::today())
                ->limit(10)
                ->select('banners.*', 'banner_types.name as bannerType')
                ->orderBy('banners.id', 'DESC')
                ->get()
                ->map(function ($item) use ($formatImageUrl) {
                    $item->bannerImage = $formatImageUrl($item->bannerImage);
                    return $item;
                });

            // Blog Section
            $blog = Blog::query()
                ->where('isActive', '1')
                ->orderBy('id', 'DESC')
                ->limit(10)
                ->get()
                ->map(function ($item) use ($formatImageUrl, $appLanguage) {
                    $item->blogImage = $formatImageUrl($item->blogImage ?? null);
                    $item->previewImage = $formatImageUrl($item->previewImage ?? null);
                    $item->coverImage = $formatImageUrl($item->coverImage ?? null);
                    if ($appLanguage === 'bn' && !empty($item->title_bn)) {
                        $item->title = $item->title_bn;
                    }
                    if ($item->postedOn) {
                        $item->postedOn = date('M j, Y', strtotime($item->postedOn));
                    }
                    return $item;
                });

            // Product Category Section
            $productCategory = ProductCategory::query()
                ->where('isActive', '1')
                ->orderBy('id', 'DESC')
                ->limit(10)
                ->get()
                ->map(function ($item) use ($formatImageUrl, $appLanguage) {
                    $item->categoryImage = $formatImageUrl($item->categoryImage ?? null);
                    if ($appLanguage === 'bn' && !empty($item->name_bn)) {
                        $item->name = $item->name_bn;
                    }
                    return $item;
                });

            // Astrotalk In News Section
            $astrotalkInNews = AstrotalkInNews::query()
                ->where('isActive', '1')
                ->orderBy('id', 'DESC')
                ->limit(10)
                ->get()
                ->map(function ($item) use ($formatImageUrl) {
                    $item->coverImage = $formatImageUrl($item->coverImage ?? null);
                    $item->bannerImage = $formatImageUrl($item->bannerImage ?? null);
                    return $item;
                });

            // Astrology Video Section
            $astrologyVideo = AstrologyVideo::query()
                ->where('isActive', '1')
                ->orderBy('id', 'DESC')
                ->limit(10)
                ->get()
                ->map(function ($item) use ($formatImageUrl, $appLanguage) {
                    $item->previewImage = $formatImageUrl($item->previewImage ?? null);
                    $item->coverImage = $formatImageUrl($item->coverImage ?? null);
                    if ($appLanguage === 'bn' && !empty($item->videoTitle_bn)) {
                        $item->videoTitle = $item->videoTitle_bn;
                    }
                    return $item;
                });

            // App Home Sections
            $appHomeSections = AppHomeSection::where('is_active', 1)
                ->get()
                ->map(function ($item) use ($formatImageUrl, $appLanguage) {
                    $item->image_path = $formatImageUrl($item->image_path);
                    if ($appLanguage === 'bn' && !empty($item->title_bn)) {
                        $item->title = $item->title_bn;
                    }
                    return $item;
                });

            // If user not logged in
            if (!$user) {
            return response()->json([
                'banner' => $banner,
                'blog' => $blog,
                'productCategory' => $productCategory,
                'astrotalkInNews' => $astrotalkInNews,
                'astrologyVideo' => $astrologyVideo,
                'appHomeSections' => $appHomeSections,
                'status' => 200,
            ], 200);
        }

        // If logged in user
        $status = ['chat', 'call'];
        $id = $user->id;

        $topOrders = DB::table('order_request')
            ->join('astrologers', 'astrologers.id', '=', 'order_request.astrologerId')
            ->leftJoin('callrequest', function ($join) {
                $join->on('callrequest.id', '=', 'order_request.callId')
                     ->whereNotNull('order_request.callId');
            })
            ->where('order_request.userId', $id)
            ->whereIn('order_request.orderType', $status)
            ->select(
                'order_request.*',
                DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as astrologerName"),
                DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as name"),
                'astrologers.displayName',
                'astrologers.profileImage',
                'callrequest.call_type'
            )
            ->orderBy('order_request.id', 'DESC')
            ->limit(3)
            ->get()
            ->map(function ($item) use ($formatImageUrl) {
                $item->profileImage = $formatImageUrl($item->profileImage ?? null);
                return $item;
            });

        if ($topOrders && count($topOrders) > 0) {
            foreach ($topOrders as $top) {
                if ($top->chatId != null) {
                    $chatId = DB::table('chatrequest')->where('id', $top->chatId)->value('chatId');
                    $top->firebaseChatId = $chatId;
                } elseif ($top->callId != null) {
                    $callChatId = DB::table('callrequest')->where('id', $top->callId)->value('chatId');
                    if ($callChatId) $top->firebaseChatId = $callChatId;
                }
            }
        }

        $recentInteractions = collect();
        if ($id) {
            $chatRows = DB::table('chatrequest')
                ->where('userId', $id)
                ->whereIn('chatStatus', ['Confirmed', 'Completed'])
                ->select('astrologerId', DB::raw('MAX(COALESCE(updated_at, created_at)) as last_at'))
                ->groupBy('astrologerId')
                ->get();

            $callRows = DB::table('callrequest')
                ->where('userId', $id)
                ->whereIn('callStatus', ['Confirmed', 'Completed'])
                ->select('astrologerId', DB::raw('MAX(COALESCE(call_ended_at, updated_at, created_at)) as last_at'))
                ->groupBy('astrologerId')
                ->get();

            $bookingRows = DB::table('consultation_bookings')
                ->where('user_id', $id)
                ->where('status', 'completed')
                ->select('astrologer_id as astrologerId', DB::raw('MAX(COALESCE(session_end_time, updated_at, created_at)) as last_at'))
                ->groupBy('astrologer_id')
                ->get();

            $recentInteractions = $chatRows
                ->concat($callRows)
                ->concat($bookingRows)
                ->groupBy(fn ($r) => (int) $r->astrologerId)
                ->map(fn ($group) => $group->max('last_at'))
                ->sortDesc()
                ->take(10);
        }

        $astroIds = $recentInteractions->keys()->all();
        $usedFreeMap = \App\Services\ChatFreeTrialService::usedAstrologerMapForCustomer($id ? (int) $id : null);

        $myAstrologers = empty($astroIds)
            ? collect()
            : \App\Models\AstrologerModel\Astrologer::applyExcludeTestProfiles(
                DB::table('astrologers')
                    ->whereIn('id', $astroIds)
                    ->where('isDelete', 0)
            )
                ->select(
                    'astrologers.id',
                    DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as name"),
                    DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as astrologerName"),
                    'astrologers.displayName',
                    'astrologers.profileImage',
                    'astrologers.charge',
                    'astrologers.videoCallRate',
                    'astrologers.reportRate',
                    'astrologers.chatStatus',
                    'astrologers.callStatus',
                    'astrologers.isActive'
                )
                ->get()
                ->sortByDesc(fn ($a) => $recentInteractions->get((int) $a->id))
                ->values()
                ->map(function ($item) use ($formatImageUrl, $id, $usedFreeMap) {
                    $item->profileImage = $formatImageUrl($item->profileImage ?? null);
                    $item->isFreeAvailable = \App\Services\ChatFreeTrialService::isFreeAvailableForAstrologer($id ? (int) $id : null, (int) $item->id, $usedFreeMap);
                    return $item;
                });

        $myAiAstrologers = $id
            ? \App\Services\AiChatBillingService::getMyAiAstrologersForCustomer((int) $id)
            : [];

        return response()->json([
            'banner' => $banner,
            'blog' => $blog,
            'productCategory' => $productCategory,
            'astrotalkInNews' => $astrotalkInNews,
            'astrologyVideo' => $astrologyVideo,
            'appHomeSections' => $appHomeSections,
            'topOrders' => $topOrders,
            'myAstrologers' => $myAstrologers,
            'myAiAstrologers' => $myAiAstrologers,
            'status' => 200,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => true,
            'message' => $e->getMessage(),
            'status' => 500,
        ], 500);
    }
}



























public function deleteAppointmentApi(Request $request)
    {
        try {
            // 🔹 Authentication check
            $user = Auth::guard('api')->user();
            if (!$user) {
                return response()->json([
                    'status' => 401,
                    'error' => true,
                    'message' => 'Unauthorized'
                ], 401);
            }

            // 🔹 Validate request
            $validator = Validator::make($request->all(), [
                'id' => 'required|integer'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 400,
                    'error' => true,
                    'message' => $validator->errors()->first()
                ], 400);
            }

            $userId = $user->id;
            $id = $request->id;

            // 🔹 Find appointment
            $appointment = DB::table('callrequest')
                ->where('id', $id)
                ->where('userId', $userId)
                ->first();

            if (!$appointment) {
                return response()->json([
                    'status' => 404,
                    'error' => true,
                    'message' => 'Appointment not found.'
                ], 404);
            }

            // 🔹 Check schedule restrictions
            if ($appointment->IsSchedule == 1 && $appointment->schedule_date && $appointment->schedule_time) {
                $scheduleDateTime = Carbon::parse($appointment->schedule_date . ' ' . $appointment->schedule_time);

                // Current time >= schedule time - 5 minutes
                if (Carbon::now()->greaterThanOrEqualTo($scheduleDateTime->subMinutes(5))) {
                    return response()->json([
                        'status' => 403,
                        'error' => true,
                        'message' => 'You cannot delete the appointment within 5 minutes of the scheduled time or after it.'
                    ], 403);
                }
            }

            // 🔹 Delete appointment
            DB::table('callrequest')->where('id', $id)->delete();

            return response()->json([
                'status' => 200,
                'error' => false,
                'message' => 'Appointment deleted successfully.'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }



}
