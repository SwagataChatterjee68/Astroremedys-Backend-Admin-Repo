<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\UserModel\Kundali;
use App\Models\ReportPlan;
use App\Models\ReportProduct;
use App\Models\UserModel\UserReport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Session\Session;


class KundaliController extends Controller
{
    
     public function getPanchang(Request $request)
{
    Artisan::call('cache:clear');

    $panchangDate = $request->panchangDate ?: Carbon::now();

    $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
    
    $reqLat = $request->latitude;
    $reqLon = $request->longitude;
    
    if ($reqLat && $reqLon) {
        $latitude = (float) $reqLat;
        $longitude = (float) $reqLon;
        $reqTz = $request->timezone;
        
        if (is_numeric($reqTz)) {
            $tzOffset = (float) $reqTz;
            $timezoneStr = timezone_name_from_abbr("", (int)($tzOffset * 3600), 0) ?: 'Asia/Kolkata';
            try {
                $time = Carbon::now($timezoneStr)->format('H:i');
            } catch (\Exception $e) {
                $time = Carbon::now('Asia/Kolkata')->format('H:i');
            }
        } else if (is_string($reqTz) && $reqTz !== '') {
            try {
                $time = Carbon::now($reqTz)->format('H:i');
                $tzOffset = $this->getTimezoneOffset($reqTz);
            } catch (\Exception $e) {
                $time = Carbon::now('Asia/Kolkata')->format('H:i');
                $tzOffset = 5.5;
            }
        } else {
            $time = Carbon::now('Asia/Kolkata')->format('H:i');
            $tzOffset = 5.5;
        }
    } else {
        $ip = $request->ip();
        if ($ip === '127.0.0.1' || $ip === '::1' || !$ip) {
            $ip = '103.238.108.209';
        }
        
        $geoResponse = Http::get("http://ip-api.com/json/{$ip}");
        $geoData = $geoResponse->json();
        $latitude = $geoData['lat'] ?? 28.6139;
        $longitude = $geoData['lon'] ?? 77.2090;
        $timezone = $geoData['timezone'] ?? 'Asia/Kolkata';
        
        $time = Carbon::now($timezone)->format('H:i');
        $tzOffset = $this->getTimezoneOffset($timezone);
    }

    $date = date('d/m/Y');
    if ($request->panchangDate) {
        $date = date('d/m/Y', strtotime($request->panchangDate));
    }

    // Convert old-style date/time/tz to ISO 8601 required by Vedika v2
    $datetime  = \App\Services\VedikaApiService::toISO8601($date, $time, $tzOffset);

    $vedikaService = new \App\Services\VedikaApiService();
    $getPanchang = $vedikaService->panchang($datetime, $latitude, $longitude);

// dd($getPanchang);
    return view('frontend.pages.panchang', [
        'getPanchang' => $getPanchang,
    ]);
}
    
     private function getTimezoneOffset($timezone)
    {
        $time = new \DateTime('now', new \DateTimeZone($timezone));
        return $time->getOffset() / 3600; // Convert seconds to hours
    }

    public function getkundali(Request $request)
    {
        Artisan::call('cache:clear');

        $session = new Session();
        $token = $session->get('token');


        $getkundaliprice = Http::withoutVerifying()->post(url('/') . '/api/pdf/price', [
            'token' => $token,
        ])->json();

        if (!is_array($getkundaliprice)) {
            $getkundaliprice = ['isFreeSession' => true, 'recordList' => []];
        }

        $getkundali = Http::withoutVerifying()->post(url('/') . '/api/getkundali', [
            'token' => $token,
        ])->json();

         $getsystemflag = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag',[
            'token' => $token,
        ])->json();
        $getsystemflag = collect($getsystemflag['recordList']);
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();
            // dd( $getkundaliprice);

        return view('frontend.pages.kundali', [
            'getkundali' => $getkundali,
            'getkundaliprice' => $getkundaliprice,
            'currency' => $currency,

        ]);
    }

    public function kundaliMatch(Request $request)
    {

        return view('frontend.pages.kundali-matching', [


        ]);
    }

    public function kundaliMatchReport(Request $request)
    {
        $KundaliMatching = Http::withoutVerifying()->post(url('/') . '/api/KundaliMatching/report', [
            'male_kundli_id' => $request->male_kundli_id,
            'female_kundli_id' => $request->female_kundli_id,
        ])->json();

        $kundalimale = Kundali::where('id', $request->male_kundli_id)->first();
        $kundalifemale = Kundali::where('id', $request->female_kundli_id)->first();
       

        // dd($kundalimale);
        // return $KundaliMatching;
        return view('frontend.pages.kundali-match-report', [
            'KundaliMatching' => $KundaliMatching,
            'kundalimale' => $kundalimale,
            'kundalifemale' => $kundalifemale,

        ]);
    }


    public function kundaliReport(Request $request)
    {
        $kundaliId = $request->kundali_id ?? $request->id;
        if (!$kundaliId) {
            return redirect()->route('front.getkundali')->with('error', 'Please select a Kundali.');
        }

        // Initialize session
        $session = new Session();
 
        // Create unique session key based on request parameters
        $sessionKey = 'kundali_report_' . $kundaliId . '_' . ($request->lang ?? 'en');
        if ($session->has($sessionKey)) {
            $KundaliReport = $session->get($sessionKey);
        } else {
            try {
                $apiController = app(\App\Http\Controllers\API\User\KundaliMatchingController::class);
                $apiReq = new Request([
                    'kundali_id' => $kundaliId,
                    'lang' => $request->lang ?? 'en',
                    'userId' => authcheck() ? authcheck()['id'] : null
                ]);
                $response = $apiController->getKundaliReport($apiReq);
                $KundaliReport = $response->getData(true);
            } catch (\Exception $e) {
                $KundaliReport = Http::withoutVerifying()->post(url('/') . '/api/kundali/getKundaliReport', [
                    'kundali_id' => $kundaliId,
                    'lang' => $request->lang ?? 'en',
                    'userId' => authcheck() ? authcheck()['id'] : null
                ])->json();
            }
    
            if ($KundaliReport && is_array($KundaliReport) && ($KundaliReport['status'] ?? 0) == 200) {
                $session->set($sessionKey, $KundaliReport);
            }
        }
    
        return view('frontend.pages.kundali-report', compact('KundaliReport', 'kundaliId'));
    }


    public function buyMatchReportPdf(Request $request)
    {
        if (!authcheck()) {
            return response()->json(['status' => 401, 'message' => 'Unauthorized. Please login to continue.'], 401);
        }

        $userId = authcheck()['id'];
        $quantity = max(1, (int) ($request->quantity ?? 1));
        $amount = (float) ($request->amount ?? 50) * $quantity;

        $wallet = DB::table('user_wallets')->where('userId', $userId)->first();
        if (!$wallet || $wallet->amount < $amount) {
            return response()->json([
                'status' => 400,
                'message' => 'Insufficient wallet balance. Please recharge your wallet to purchase this report.'
            ], 400);
        }

        // Deduct from wallet
        $newBalance = $wallet->amount - $amount;
        DB::table('user_wallets')->where('userId', $userId)->update(['amount' => $newBalance]);

        // Add wallet transaction
        DB::table('wallettransaction')->insert([
            'userId'          => $userId,
            'amount'          => $amount,
            'isCredit'        => false,
            'transactionType' => 'KundaliMatchReportPDF' . ($quantity > 1 ? ' (Qty: ' . $quantity . ')' : ''),
            'created_at'      => now(),
            'updated_at'      => now()
        ]);

        $maleKundali = Kundali::find($request->male_kundli_id);
        $femaleKundali = Kundali::find($request->female_kundli_id);

        $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->value('value');
        $company_name = DB::table('systemflag')->where('name', 'AppName')->value('value') ?? 'Astroremedys';
        $company_email = DB::table('systemflag')->where('name', 'siteemail')->value('value') ?? '';
        $company_address = DB::table('systemflag')->where('name', 'siteaddress')->value('value') ?? '';
        $company_number = DB::table('systemflag')->where('name', 'sitenumber')->value('value') ?? '';

        $pdfUrl = null;
        if ($maleKundali && $femaleKundali && $api_key) {
            try {
                $formattedBoyDob = date('d/m/Y', strtotime($maleKundali->birthDate));
                $formattedGirlDob = date('d/m/Y', strtotime($femaleKundali->birthDate));
                $apiUrl = 'https://api.vedicastroapi.com/v3-json/pdf/matching-queue?';

                $queryParams = http_build_query([
                    'boy_name' => $maleKundali->name,
                    'boy_dob' => $formattedBoyDob,
                    'boy_tob' => $maleKundali->birthTime ?? '12:00',
                    'boy_lat' => $maleKundali->latitude ?? 28.6139,
                    'boy_lon' => $maleKundali->longitude ?? 77.2090,
                    'boy_tz' => 5.5,
                    'boy_pob' => $maleKundali->birthPlace,
                    'girl_name' => $femaleKundali->name,
                    'girl_dob' => $formattedGirlDob,
                    'girl_tob' => $femaleKundali->birthTime ?? '12:00',
                    'girl_lat' => $femaleKundali->latitude ?? 28.6139,
                    'girl_lon' => $femaleKundali->longitude ?? 77.2090,
                    'girl_tz' => 5.5,
                    'girl_pob' => $femaleKundali->birthPlace,
                    'api_key' => $api_key,
                    'lang' => $request->lang ?? 'en',
                    'style' => 'north',
                    'color' => '140',
                    'pdf_type' => $request->pdf_type ?? 'medium',
                    'company_name' => $company_name,
                    'address' => $company_address,
                    'website' => url('/'),
                    'email' => $company_email,
                    'phone' => $company_number,
                ]);

                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => $apiUrl . $queryParams,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                ));
                $response = curl_exec($curl);
                $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
                curl_close($curl);

                if ($httpCode == 200) {
                    $resObj = json_decode($response);
                    if (isset($resObj->response)) {
                        $pdfUrl = $resObj->response;
                    }
                }
            } catch (\Exception $e) {
                // Fallback URL
            }
        }

        if (!$pdfUrl) {
            $pdfUrl = route('front.kundaliMatchReport') . '?male_kundli_id=' . $request->male_kundli_id . '&female_kundli_id=' . $request->female_kundli_id . '&pdf=1';
        }

        return response()->json([
            'status' => 200,
            'message' => 'Matchmaking PDF Report purchased successfully!',
            'pdf_url' => $pdfUrl
        ], 200);
    }

    public function buySingleKundaliPdf(Request $request)
    {
        if (!authcheck()) {
            return response()->json(['status' => 401, 'message' => 'Unauthorized. Please login to continue.'], 401);
        }

        $session = new Session();
        $token = $session->get('token');
        $response = Http::withoutVerifying()->post(url('/') . '/api/get-kundali-report-pdf', [
            'token' => $token,
            'id' => $request->input('kundali_id'),
            'language' => $request->input('lang', 'en'),
            'pdf_type' => $request->input('pdf_type', 'medium'),
        ]);

        return response()->json($response->json(), $response->status());
    }

    public function orderReportPlan(Request $request)
    {
        if (!authcheck()) {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthorized. Please login to purchase.'
            ], 401);
        }

        $userId = authcheck()['id'];
        $planId = $request->plan_id;
        $quantity = max(1, (int) ($request->quantity ?? 1));
        
        // 1. Handle Course Purchase directly
        if (is_string($planId) && str_starts_with($planId, 'course_')) {
            $courseId = (int) str_replace('course_', '', $planId);
            $course = \App\Models\Course::where('id', $courseId)->first();
            if (!$course) {
                return response()->json(['status' => 404, 'message' => 'Course not found.'], 404);
            }
            $amount = (float) ($course->course_price ?? 999) * $quantity;
            $planTitle = $course->name;

            // Check wallet balance
            $wallet = DB::table('user_wallets')->where('userId', $userId)->first();
            if ($amount > 0 && (!$wallet || (float)$wallet->amount < $amount)) {
                return response()->json([
                    'status' => 400,
                    'insufficient_wallet' => true,
                    'amount' => $amount,
                    'message' => 'Insufficient wallet balance (Required: ₹' . number_format($amount, 2) . ', Available: ₹' . number_format($wallet->amount ?? 0, 2) . '). Redirecting to recharge...'
                ], 400);
            }

            if ($amount > 0) {
                $newBalance = (float)$wallet->amount - $amount;
                DB::table('user_wallets')->where('userId', $userId)->update(['amount' => $newBalance]);
                DB::table('wallettransaction')->insert([
                    'userId' => $userId,
                    'amount' => $amount,
                    'isCredit' => false,
                    'transactionType' => 'Course: ' . $planTitle,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            \App\Models\CourseOrder::create([
                'astrologerId' => $userId,
                'course_id' => $course->id,
                'course_price' => $amount,
                'course_gst_amount' => 0,
                'course_total_price' => $amount,
                'payment_type' => 'wallet',
                'course_order_status' => 'Pending',
                'course_completion_status' => 'Pending'
            ]);

            return response()->json([
                'status' => 200,
                'message' => 'Course "' . $planTitle . '" enrolled successfully!',
                'type' => 'course',
                'view_url' => url('/course-details/' . $course->id)
            ], 200);
        }

        $planTitle = '';
        $planDuration = 'Standard Plan';
        $reportTypeStr = 'Remedies';
        $planDbId = null;
        $attachedFile = null;

        if (is_string($planId) && (str_starts_with($planId, 'static_') || str_starts_with($planId, 'product_'))) {
            $staticId = (int) str_replace(['static_', 'product_'], '', $planId);
            $product = ReportProduct::where('id', $staticId)->where('is_active', 1)->first();
            if (!$product) {
                return response()->json(['status' => 404, 'message' => 'Report product not found.'], 404);
            }
            $amount = (float) $product->price * $quantity;
            $planTitle = $product->title;
            $planDuration = 'PDF Report';
            $reportTypeStr = 'Remedies';
            $planDbId = $product->id;
            $attachedFile = !empty($product->pdf_file_path) ? $product->pdf_file_path : null;
        } else {
            $plan = ReportPlan::where('id', $planId)->where('isActive', 1)->where('isDelete', 0)->first();
            if (!$plan) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Report plan not found or currently unavailable.'
                ], 404);
            }
            $amount = (float) $plan->price * $quantity;
            $planTitle = $plan->title;
            $planDuration = $plan->plan;
            $reportTypeStr = ucfirst($plan->report_type);
            $planDbId = $plan->id;
            $attachedFile = !empty($plan->pdf_file) ? $plan->pdf_file : null;
        }

        // Check wallet balance
        $wallet = DB::table('user_wallets')->where('userId', $userId)->first();
        if ($amount > 0 && (!$wallet || (float)$wallet->amount < $amount)) {
            return response()->json([
                'status' => 400,
                'insufficient_wallet' => true,
                'amount' => $amount,
                'message' => 'Insufficient wallet balance (Required: ₹' . number_format($amount, 2) . ', Available: ₹' . number_format($wallet->amount ?? 0, 2) . '). Redirecting to recharge...'
            ], 400);
        }

        if ($amount > 0) {
            // Deduct from wallet
            $newBalance = (float)$wallet->amount - $amount;
            DB::table('user_wallets')->where('userId', $userId)->update(['amount' => $newBalance]);

            // Add wallet transaction
            DB::table('wallettransaction')->insert([
                'userId'          => $userId,
                'amount'          => $amount,
                'isCredit'        => false,
                'transactionType' => 'Report: ' . $planTitle . ' (' . $planDuration . ')' . ($quantity > 1 ? ' (Qty: ' . $quantity . ')' : ''),
                'created_at'      => now(),
                'updated_at'      => now()
            ]);
        }

        // Create Report Request in user_reports
        $userReport = UserReport::create([
            'userId' => $userId,
            'firstName' => $request->firstName ?? (authcheck()['name'] ?? 'Valued Customer'),
            'lastName' => $request->lastName ?? '',
            'contactNo' => $request->contactNo ?? (authcheck()['contactNo'] ?? ''),
            'whatsapp_no' => $request->whatsapp_no ?? (authcheck()['contactNo'] ?? null),
            'email' => $request->email ?? (authcheck()['email'] ?? null),
            'gender' => $request->gender ?? 'Male',
            'birthDate' => $request->birthDate ?? now()->format('Y-m-d'),
            'birthTime' => $request->birthTime ?? '12:00',
            'birthPlace' => $request->birthPlace ?? 'India',
            'pincode' => $request->pincode ?? null,
            'city' => $request->city ?? null,
            'state' => $request->state ?? null,
            'country' => $request->country ?? 'India',
            'occupation' => $request->occupation ?? 'N/A',
            'maritalStatus' => $request->maritalStatus ?? 'Single',
            'answerLanguage' => $request->answerLanguage ?? 'English',
            'partnerName' => $request->partnerName ?? null,
            'partnerBirthDate' => $request->partnerBirthDate ?? null,
            'partnerBirthTime' => $request->partnerBirthTime ?? null,
            'partnerBirthPlace' => $request->partnerBirthPlace ?? null,
            'comments' => 'Report: ' . $planTitle . ' (' . $planDuration . ') | Type: ' . $reportTypeStr,
            'reportType' => $planDbId,
            'astrologerId' => !empty($request->astrologerId) ? $request->astrologerId : null,
            'reportFile' => $attachedFile,
            'reportRate' => $amount,
            'isActive' => 1,
            'isDelete' => 0,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json([
            'status' => 200,
            'message' => 'Payment successful! "' . $planTitle . '" purchased.',
            'report_id' => $userReport->id,
            'pdf_file' => $attachedFile ? asset($attachedFile) : null,
            'type' => 'report'
        ], 200);
    }
}
