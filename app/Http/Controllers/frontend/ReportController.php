<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\SystemFlag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Models\AstrologerModel\Astrologer;
use App\Models\AstrologerModel\AstrologerCategory;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use App\Models\UserModel\UserWallet;
use Symfony\Component\HttpFoundation\Session\Session;

class ReportController extends Controller
{
    public function reportList(Request $request)
    {

        $userId='';
		if(authcheck()){
		$userId=authcheck()['id'];
		}

        $session = new Session();
        $token = $session->get('token');

        Artisan::call('cache:clear');
        $sortBy = $request->sortBy;
        $astrologerCategoryId=(int)$request->astrologerCategoryId;
        $searchTerm = $request->input('s');

        // dd( $getAstrologer);
        $getAstrologerCategory = AstrologerCategory::where('isActive',1)->get();
        $getReportType = Http::withoutVerifying()->post(url('/') . '/api/getReportType')->json();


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
        
        // Sorting options — placed at the END to override any earlier ordering
        $sortOptions = [
            'experienceHighToLow' => ['astrologers.experienceInYears', 'DESC'],
            'experienceLowToHigh' => ['astrologers.experienceInYears', 'ASC'],
            'priceHighToLow' => ['astrologers.reportRate', 'DESC'],
            'priceLowToHigh' => ['astrologers.reportRate', 'ASC']
        ];
        
        if ($request->sortBy && isset($sortOptions[$request->sortBy])) {
            [$column, $direction] = $sortOptions[$request->sortBy];
            $astrologerQuery->orderBy($column, $direction);
        } else {
            // Default random + boosted + online + rating order if no sorting is applied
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
    

        $getsystemflag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag')->json();
        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
        $walletAmount = auth()->check() ? UserWallet::where('userId', auth()->id())->value('amount') ?? 0 : 0;


        $reportProducts = \App\Models\ReportProduct::all();

        return view('frontend.pages.astrologer-report-list', [
            'getAstrologer' => $astrologer,
            'getAstrologerCategory' => $getAstrologerCategory,
            'sortBy' => $sortBy,
            'astrologerCategoryId' => $astrologerCategoryId,
            'searchTerm' => $searchTerm,
            'currency' => $currency,
            'getReportType' => $getReportType,
            'reportProducts' => $reportProducts,
            'userId' => $userId,
            'walletAmount' => $walletAmount

        ]);

    }


    public function getMyReport(Request $request)
    {
        if (!authcheck()) {
            return redirect()->route('front.home');
        }

        $session = new Session();
        $token = $session->get('token');
        $userId = authcheck()['id'];

        // Direct DB Query to guarantee instant & accurate display of all user reports
        $directReports = DB::table('user_reports')
            ->leftJoin('astrologers', 'astrologers.id', '=', 'user_reports.astrologerId')
            ->leftJoin('report_types', 'report_types.id', '=', 'user_reports.reportType')
            ->leftJoin('report_plans', 'report_plans.id', '=', 'user_reports.reportType')
            ->where('user_reports.userId', '=', $userId)
            ->where('user_reports.isDelete', '=', 0)
            ->select(
                'user_reports.*',
                'astrologers.name as astrologerName',
                DB::raw("COALESCE(report_plans.title, report_types.title, user_reports.comments, 'Astrology Report') as displayTitle")
            )
            ->orderBy('user_reports.id', 'DESC')
            ->get();

        // Ready-made PDFs (remedies etc.) bought on the website or in the app
        $purchases = \App\Models\ReportPurchase::with('reportProduct')
            ->where('user_id', $userId)->where('payment_status', 'success')->get()
            ->filter(fn ($p) => $p->reportProduct)
            ->map(fn ($p) => (object) [
                'displayTitle' => $p->reportProduct->title,
                'reportFile' => $p->reportProduct->pdf_file_path[0] ?? null,
                'files' => $p->reportProduct->pdf_file_path,
                'reportRate' => $p->amount_paid,
                'created_at' => (string) $p->created_at,
            ]);
        $directReports = $directReports->concat($purchases)->sortByDesc('created_at')->values();

        $getUserById = null;
        $getProfile = null;
        $currency = null;

        try {
            $getUserById = Http::withoutVerifying()->timeout(3)->post(url('/') . '/api/getUserById', [
                'userId' => $userId,
                'token' => $token,
            ])->json();
        } catch (\Exception $e) {}

        try {
            $getProfile = Http::withoutVerifying()->timeout(3)->post(url('/') . '/api/getProfile', [
                'token' => $token,
            ])->json();
        } catch (\Exception $e) {}

        try {
            $getsystemflag = Http::withoutVerifying()->timeout(3)->post(url('/') . '/api/getSystemFlag', [
                'token' => $token,
            ])->json();
            if (isset($getsystemflag['recordList'])) {
                $flags = collect($getsystemflag['recordList']);
                $currency = $flags->where('name', 'walletType')->first();
            }
        } catch (\Exception $e) {}

        return view('frontend.pages.my-report', [
            'getUserById' => $getUserById,
            'getProfile' => $getProfile,
            'currency' => $currency,
            'directReports' => $directReports,
        ]);
    }

}
