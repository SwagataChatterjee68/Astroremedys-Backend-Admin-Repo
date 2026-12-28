<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\SystemFlag;
use App\Models\UserModel\Kundali;
use App\Models\KundaliPrice;
use App\Models\UserModel\User;
use App\Models\AstrologerModel\Astrologer;
use App\Models\AstrologerModel\KundliReportPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use App\Services\JyotishamApiService;
use App\Services\AstrologyApiService;
use Symfony\Component\HttpFoundation\Session\Session;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
// // use Intervention\Image\ImageManager;
// use Intervention\Image\Drivers\Gd\Driver;
// require_once app_path('Libraries/Images/src/ImageManager.php');

class KundaliController extends Controller
{
    /**
     * Create a basic Kundali record for the authenticated customer.
     *
     * The mobile form must provide coordinates resolved from the selected
     * birthplace. The place name alone is not sufficient for chart accuracy.
     */
    public function addKundaliNew(Request $request)
    {
        $auth = resolveUserAndToken($request);
        $user = $auth['user'] ?? null;

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated',
                'status' => 401,
            ], 401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:30'],
            'birthDate' => ['required', 'date_format:Y-m-d'],
            'birthTime' => ['required', 'date_format:H:i'],
            'birthPlace' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['required', 'numeric', 'between:-14,14'],
        ]);

        $kundali = Kundali::create([
            'user_id' => $user->id,
            'name' => $validated['name'],
            'gender' => $validated['gender'] ?? 'Other',
            'birthDate' => $validated['birthDate'],
            'birthTime' => $validated['birthTime'],
            'birthPlace' => $validated['birthPlace'],
            'createdBy' => $user->id,
            'modifiedBy' => $user->id,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'timezone' => $validated['timezone'],
            'pdf_type' => 'basic',
            'match_type' => '',
            'forMatch' => 0,
            'pdf_link' => '',
        ]);

        return response()->json([
            'message' => 'Kundali created successfully',
            'recordList' => $kundali,
            'kundali' => $kundali,
            'status' => 201,
        ], 201);
    }

    public function addKundali(Request $req)
    {
        DB::beginTransaction();

        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $id = $user->id;

            $company_name=SystemFlag::where('name','AppName')->first();
            $company_email=SystemFlag::where('name','siteemail')->first();
            $company_address=SystemFlag::where('name','siteaddress')->first();
            $company_number=SystemFlag::where('name','sitenumber')->first();
            $company_website=env('APP_URL');

            $data = $req->only('kundali', 'amount', 'is_match');

            // Validate the data
            $validator = Validator::make($data, [
                'kundali' => 'required|array',
                'kundali.*.name' => 'required',
                'kundali.*.birthDate' => 'required',
                'kundali.*.birthPlace' => 'required',
                // 'kundali.*.latitude' => 'required',
                // 'kundali.*.longitude' => 'required',
            ]);


            // Send a failed response if the request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $kundali2 = [];

            // The app may send the text "false"
            $isMatch = $req->input('is_match') !== 'false' && $req->input('is_match');

            // Create or update Kundali
            foreach ($req->kundali as $kundali) {

                $pdfType = $kundali['pdf_type'] ?? 'basic';
                if(!isset($kundali['pdf_type']) || $kundali['pdf_type'] == 'basic' || empty($kundali['pdf_type'])){
                    $newKundali = Kundali::create([
                    'user_id' => $id,
                    'name' => $kundali['name'],
                    'gender' => $kundali['gender'] ?? 'Female',
                    'birthDate' => date('Y-m-d', strtotime($kundali['birthDate'])),
                    'birthTime' => $kundali['birthTime'] ?? '12:00',
                    'birthPlace' => $kundali['birthPlace'],
                    'createdBy' => $id,
                    'modifiedBy' => $id,
                    'latitude' => $kundali['latitude'] ?? "",
                    'longitude' => $kundali['longitude'] ?? "",
                    'timezone' => $kundali['timezone'] ?? "5.5",
                    'pdf_type' => $pdfType,
                    'match_type' => isset($kundali['match_type']) ? $kundali['match_type'] : '',
                    'forMatch' => isset($kundali['forMatch']) ? $kundali['forMatch'] : 0,
                    'pdf_link' => isset($kundaliList) ? $kundaliList : '',
                ]);

                $kundali2[] = $newKundali;
                }else{
                     if (isset($kundali['id'])) {
                    $kundalis = Kundali::find($kundali['id']);

                    if ($kundalis) {
                        try {
                            $kundaliList = $this->getKundliViaVedic(
                                $kundali['lang'],
                                $kundali['name'],
                                $kundali['latitude'],
                                $kundali['longitude'],
                                $kundali['birthDate'],
                                $kundali['birthTime'],
                                $kundali['timezone'],
                                $kundali['birthPlace'],
                                $kundali['pdf_type'],
                                $match_type='north',
                                $company_name->value,
                                $company_address->value,
                                $company_website,
                                $company_email->value,
                                $company_number->value


                            );
                        } catch (\Exception $e) {
                            // Log the error or handle it accordingly
                            $kundaliList = null; // Proceed without the PDF link if there's an error
                        }

                        $kundalis->name = $kundali['name'];
                        $kundalis->gender = $kundali['gender'];
                        $kundalis->birthDate = date('Y-m-d', strtotime($kundali['birthDate']));
                        $kundalis->birthTime = $kundali['birthTime'];
                        $kundalis->birthPlace = $kundali['birthPlace'];
                        $kundalis->latitude = $kundali['latitude'];
                        $kundalis->longitude = $kundali['longitude'];
                        $kundalis->timezone = $kundali['timezone'];
                        $kundalis->pdf_type = isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '';
                        $kundalis->match_type = isset($kundali['match_type']) ? $kundali['match_type'] : '';
                        $kundalis->forMatch = isset($kundali['forMatch']) ? $kundali['forMatch'] : 0;
                        $kundalis->pdf_link = $kundaliList ?? ''; // Use the PDF link if available, else empty string
                        $kundalis->update();
                        $kundali2[] = $kundalis;
                    }
                } else {
                    // Handle wallet and kundali creation logic as before
                    $kundalicount = Kundali::where('createdBy', '=', $id)->count();
                    if (!$isMatch && $kundalicount > 0) {
                        $wallet = DB::table('user_wallets')
                            ->where('userId', '=', $id)
                            ->first();

                        // $user_country=User::where('id',$id)->where('country','India')->first();  // commented by bhushan borse on 04 june 2025
                        $user_country = accountUsesRupees($id);
                        $inr_usd_conv_rate = DB::table('systemflag')->where('name','UsdtoInr')->select('value')->first();


                        $requiredAmount = (float) ($req->amount ?? 0);
                        $requiredInrAmount = $user_country ? $requiredAmount : (float) convertusdtoinr($requiredAmount);

                        if ($wallet && (float) $wallet->amount >= $requiredInrAmount) {
                            $debitRes = \App\Services\WalletBalanceService::debitCashbackFirst(
                                (int) $id,
                                $requiredInrAmount,
                                'kundali',
                                null,
                                'Kundali generation',
                                null
                            );
                            if (empty($debitRes['ok'])) {
                                return response()->json(['message' => 'Insufficient balance', 'status' => 400], 400);
                            }
                            $requiredAmount = $requiredInrAmount;

                            try {
                                $kundaliList = $this->getKundliViaVedic(
                                    $kundali['lang'],
                                    $kundali['name'],
                                    $kundali['latitude'],
                                    $kundali['longitude'],
                                    $kundali['birthDate'],
                                    $kundali['birthTime'],
                                    $kundali['timezone'],
                                    $kundali['birthPlace'],
                                    $kundali['pdf_type'],
                                    $match_type='north',
                                    $company_name->value,
                                    $company_address->value,
                                    $company_website,
                                    $company_email->value,
                                    $company_number->value
                                );
                            } catch (\Exception $e) {
                                $kundaliList = null;
                            }

                            $newKundali = Kundali::create([
                                'user_id' => $id,
                                'name' => $kundali['name'],
                                'gender' => $kundali['gender'],
                                'birthDate' => date('Y-m-d', strtotime($kundali['birthDate'])),
                                'birthTime' => $kundali['birthTime'],
                                'birthPlace' => $kundali['birthPlace'],
                                'createdBy' => $id,
                                'modifiedBy' => $id,
                                'latitude' => $kundali['latitude'],
                                'longitude' => $kundali['longitude'],
                                'timezone' => $kundali['timezone'],
                                'pdf_type' => isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '',
                                'match_type' => isset($kundali['match_type']) ? $kundali['match_type'] : '',
                                'forMatch' => isset($kundali['forMatch']) ? $kundali['forMatch'] : 0,
                                'pdf_link' => $kundaliList ?? '',
                            ]);

                            $kundali2[] = $newKundali;

                            // Add wallet transaction entry
                            $transaction = [
                                'userId' => $id,
                                'amount' => $requiredAmount,
                                'isCredit' => false,
                                'transactionType' => 'KundliView',
                                'created_at' => now(),
                                'updated_at' => now(),
                                'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                            ];
                            if($requiredAmount > 0){
                               DB::table('wallettransaction')->insert($transaction);
                            }

                        } else {
                            // Insufficient funds in the wallet
                            return response()->json([
                                'error' => true,
                                'message' => 'Insufficient funds in the wallet.',
                                'status' => 400,
                            ], 400);
                        }
                    } else {
                        if(!$isMatch && $kundalicount == 0){
                            // dd($req->all());
                            try {
                                $kundaliList = $this->getKundliViaVedic(
                                    $kundali['lang'],
                                    $kundali['name'],
                                    $kundali['latitude'],
                                    $kundali['longitude'],
                                    $kundali['birthDate'],
                                    $kundali['birthTime'],
                                    $kundali['timezone'],
                                    $kundali['birthPlace'],
                                    $kundali['pdf_type'],
                                    $match_type='north',
                                    $company_name->value,
                                    $company_address->value,
                                    $company_website,
                                    $company_email->value,
                                    $company_number->value
                                );
                            } catch (\Exception $e) {
                                $kundaliList = null;
                            }

                            $newKundali = Kundali::create([
                                'user_id' => $id,
                                'name' => $kundali['name'],
                                'gender' => $kundali['gender'],
                                'birthDate' => date('Y-m-d', strtotime($kundali['birthDate'])),
                                'birthTime' => $kundali['birthTime'],
                                'birthPlace' => $kundali['birthPlace'],
                                'createdBy' => $id,
                                'modifiedBy' => $id,
                                'latitude' => $kundali['latitude'],
                                'longitude' => $kundali['longitude'],
                                'timezone' => $kundali['timezone'],
                                'pdf_type' => isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '',
                                'match_type' => isset($kundali['match_type']) ? $kundali['match_type'] : '',
                                'forMatch' => isset($kundali['forMatch']) ? $kundali['forMatch'] : 0,
                                'pdf_link' => $kundaliList ?? '',
                            ]);

                            $kundali2[] = $newKundali;
                        } else {
                            $newKundali = Kundali::create([
                                'user_id' => $id,
                                'name' => $kundali['name'],
                                'gender' => $kundali['gender'],
                                'birthDate' => date('Y-m-d', strtotime($kundali['birthDate'])),
                                'birthTime' => $kundali['birthTime'],
                                'birthPlace' => $kundali['birthPlace'],
                                'createdBy' => $id,
                                'modifiedBy' => $id,
                                'latitude' => $kundali['latitude'],
                                'longitude' => $kundali['longitude'],
                                'timezone' => $kundali['timezone'],
                                'pdf_type' => isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '',
                                'match_type' => isset($kundali['match_type']) ? $kundali['match_type'] : '',
                                'forMatch' => isset($kundali['forMatch']) ? $kundali['forMatch'] : 0,
                                'pdf_link' => isset($kundaliList) ? $kundaliList : '',
                            ]);

                            $kundali2[] = $newKundali;
                        }
                    }
                }
                }



            }

            DB::commit();
            return response()->json([
                'message' => 'Kundali updated successfully',
                'recordList' => $kundali2,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }



//  public function getPanchang(Request $req)
//     {
//         $api_key=DB::table('systemflag')->where('name','vedicAstroAPI')->first();

//         // dd($api_key);

//         try {
//             $curl = curl_init();
//             $date = date('d/m/Y',strtotime($req->panchangDate));
//             curl_setopt_array($curl, array(
//             CURLOPT_URL => 'https://api.vedicastroapi.com/v3-json/panchang/panchang?api_key='.$api_key->value.'&date='.$date.'&tz=5.5&lat=11.2&lon=77.00&time=05%3A20&lang=en',
//             CURLOPT_RETURNTRANSFER => true,
//             CURLOPT_ENCODING => '',
//             CURLOPT_MAXREDIRS => 10,
//             CURLOPT_TIMEOUT => 0,
//             CURLOPT_FOLLOWLOCATION => true,
//             CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
//             CURLOPT_CUSTOMREQUEST => 'GET',
//             ));
//             $response = curl_exec($curl);
//             curl_close($curl);
//             return response()->json([
//                 'recordList' => json_decode($response),
//                 'status' => 200,
//             ], 200);
//         } catch (\Exception$e) {
//             return response()->json([
//                 'error' => false,
//                 'message' => $e->getMessage(),
//                 'status' => 500,
//             ], 500);
//         }
//     }


public function getPanchang(Request $req)
{
    $ip = $req->ip() ? $req->ip() : $req->ip;
    if ($ip === '127.0.0.1' || $ip === '::1' || !$ip) {
        $ip = '103.238.108.209';
    }

    // Do not allow future dates for Panchang; only today or previous dates are allowed
    $rawInputDate = trim((string) ($req->panchangDate ?? $req->date ?? ''));
    $parsedDateTime = null;
    if ($rawInputDate !== '') {
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'Y/m/d', 'm/d/Y'] as $fmt) {
            $dt = \DateTimeImmutable::createFromFormat('!' . $fmt, $rawInputDate);
            if ($dt && $dt->format($fmt) === $rawInputDate) {
                $parsedDateTime = $dt;
                break;
            }
        }
        if (!$parsedDateTime) {
            $ts = strtotime($rawInputDate);
            if ($ts !== false) {
                $parsedDateTime = (new \DateTimeImmutable())->setTimestamp($ts);
            }
        }

        if ($parsedDateTime) {
            $todayStr = now('Asia/Kolkata')->format('Y-m-d');
            $requestedDateStr = $parsedDateTime->format('Y-m-d');
            if ($requestedDateStr > $todayStr) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Future panchang is not available. Please select today or a previous date.',
                    'status'  => 400,
                ], 400);
            }
        }
    }

    $date = $parsedDateTime ? $parsedDateTime->format('d/m/Y') : now('Asia/Kolkata')->format('d/m/Y');

    // Check for user-provided location
    $reqLat = $req->latitude;
    $reqLon = $req->longitude;

    $latStr = $reqLat ? (string)$reqLat : 'ip';
    $lonStr = $reqLon ? (string)$reqLon : $ip;

    // Normalize language to JyotishamAstroAPI codes
    $jyotisham = new JyotishamApiService();
    $lang = $jyotisham->normalizeLanguage($req->lang ?? 'en');

    $sessionKey = 'jyotisham_panchang_v2_' . $latStr . '_' . $lonStr . '_' . $date . '_' . $lang;

    if (session()->has($sessionKey)) {
        $sessionData = session($sessionKey);
        if (is_array($sessionData) && isset($sessionData['expires_at']) && isset($sessionData['data'])) {
            if (time() > $sessionData['expires_at']) {
                session()->forget($sessionKey);
            } else {
                return response()->json([
                    'recordList' => $sessionData['data'],
                    'status'     => 200,
                ], 200);
            }
        } else {
            session()->forget($sessionKey);
        }
    }

    // Resolve coordinates and timezone
    try {
        if ($reqLat && $reqLon) {
            $latitude  = (float) $reqLat;
            $longitude = (float) $reqLon;
            $reqTz     = $req->timezone;

            if (is_numeric($reqTz)) {
                $tzOffset    = (float) $reqTz;
                $timezoneStr = timezone_name_from_abbr('', (int)($tzOffset * 3600), 0) ?: 'Asia/Kolkata';
                try {
                    $time = now($timezoneStr)->format('H:i');
                } catch (\Exception $e) {
                    $time = now('Asia/Kolkata')->format('H:i');
                }
            } elseif (is_string($reqTz) && $reqTz !== '') {
                try {
                    $time     = now($reqTz)->format('H:i');
                    $tzOffset = $this->getTimezoneOffset($reqTz);
                } catch (\Exception $e) {
                    $time     = now('Asia/Kolkata')->format('H:i');
                    $tzOffset = 5.5;
                }
            } else {
                $time     = now('Asia/Kolkata')->format('H:i');
                $tzOffset = 5.5;
            }
        } else {
            $geoResponse = Http::get("http://ip-api.com/json/{$ip}");
            $geoData     = $geoResponse->json();

            $latitude  = $geoData['lat'] ?? 28.6139;  // Default to New Delhi
            $longitude = $geoData['lon'] ?? 77.2090;
            $timezone  = $geoData['timezone'] ?? 'Asia/Kolkata';

            $time     = now($timezone)->format('H:i');
            $tzOffset = $this->getTimezoneOffset($timezone);
        }

        // Primary: JyotishamAstroAPI (returns complete mobile-compatible Panchang + Choghadiya payload)
        $panchangData = $jyotisham->panchang($date, $time, $latitude, $longitude, $tzOffset, $lang);
        if (($panchangData['status'] ?? 0) === 200 && is_array($panchangData['response'] ?? null)) {
            $choghadiyaData = $jyotisham->choghadiya($date, $time, $latitude, $longitude, $tzOffset, $lang);
        } else {
            // Fallback to AstrologyAPI advanced_panchang
            $astrologyApi = new AstrologyApiService();
            [$pDay, $pMonth, $pYear] = AstrologyApiService::parseDateComponents($date);
            [$pHour, $pMin]          = AstrologyApiService::parseTimeComponents($time);

            $panchangRes = $astrologyApi->advancedPanchang($pDay, $pMonth, $pYear, $pHour, $pMin, $latitude, $longitude, $tzOffset);
            if (($panchangRes['status'] ?? 0) !== 200 || !is_array($panchangRes['response'] ?? null)) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Failed to fetch Panchang data: ' . ($panchangData['error'] ?? $panchangRes['error'] ?? 'Unknown error'),
                    'status'  => $panchangData['status'] ?? $panchangRes['status'] ?? 500,
                ], $panchangData['status'] ?? $panchangRes['status'] ?? 500);
            }

            $rawP = $panchangRes['response'];
            $tName = is_array($rawP['tithi'] ?? null) ? ($rawP['tithi']['details']['tithi_name'] ?? '') : (string)($rawP['tithi'] ?? '');
            $nName = is_array($rawP['nakshatra'] ?? null) ? ($rawP['nakshatra']['details']['nak_name'] ?? '') : (string)($rawP['nakshatra'] ?? '');
            $yName = is_array($rawP['yog'] ?? null) ? ($rawP['yog']['details']['yog_name'] ?? '') : (string)($rawP['yog'] ?? '');
            $kName = is_array($rawP['karan'] ?? null) ? ($rawP['karan']['details']['karan_name'] ?? '') : (string)($rawP['karan'] ?? '');
            $formatRange = static function ($range, string $default): string {
                if (is_string($range) && $range !== '') {
                    return $range;
                }
                if (is_array($range) && !empty($range['start']) && !empty($range['end'])) {
                    return $range['start'] . ' - ' . $range['end'];
                }
                return $default;
            };

            $panchangData = [
                'status'   => 200,
                'response' => [
                    'day'             => ['name' => $rawP['day'] ?? date('l')],
                    'date'            => "{$pYear}/{$pMonth}/{$pDay}",
                    'panchangDate'    => "{$pDay}/{$pMonth}/{$pYear}",
                    'sunrise'         => $rawP['sunrise'] ?? '06:00:00',
                    'sunset'          => $rawP['sunset'] ?? '18:00:00',
                    'moonrise'        => $rawP['moonrise'] ?? '',
                    'moonset'         => $rawP['moonset'] ?? '',
                    'sun_sign'        => $rawP['sun_sign'] ?? '',
                    'moon_sign'       => $rawP['moon_sign'] ?? '',
                    'disha_shool'     => $rawP['disha_shool'] ?? 'North',
                    'ayanamsa'        => ['name' => ''],
                    'rasi'            => ['name' => $rawP['moon_sign'] ?? ''],
                    'tithi'           => array_merge(is_array($rawP['tithi'] ?? null) ? $rawP['tithi'] : [], [
                        'name'       => $tName,
                        'tithi_name' => $tName,
                    ]),
                    'nakshatra'       => array_merge(is_array($rawP['nakshatra'] ?? null) ? $rawP['nakshatra'] : [], [
                        'name'     => $nName,
                        'nak_name' => $nName,
                    ]),
                    'yoga'            => array_merge(is_array($rawP['yog'] ?? null) ? $rawP['yog'] : [], [
                        'name'     => $yName,
                        'yog_name' => $yName,
                    ]),
                    'karana'          => array_merge(is_array($rawP['karan'] ?? null) ? $rawP['karan'] : [], [
                        'name'       => $kName,
                        'karan_name' => $kName,
                    ]),
                    'abhijit_muhurta' => $rawP['abhijit_muhurta'] ?? ['start' => '11:45', 'end' => '12:30'],
                    'rahukaal'        => $formatRange($rawP['rahukaal'] ?? null, '15:00 - 16:30'),
                    'gulika'          => $formatRange($rawP['guliKaal'] ?? null, '12:00 - 13:30'),
                    'yamakanta'       => $formatRange($rawP['yamghant_kaal'] ?? null, '09:00 - 10:30'),
                    'hindu_maah'      => $rawP['hindu_maah'] ?? [],
                    'paksha'          => $rawP['paksha'] ?? '',
                    'ritu'            => $rawP['ritu'] ?? '',
                    'advanced_details' => [
                        'sun_rise'        => $rawP['sunrise'] ?? null,
                        'sun_set'         => $rawP['sunset'] ?? null,
                        'moon_rise'       => $rawP['moonrise'] ?? null,
                        'moon_set'        => $rawP['moonset'] ?? null,
                        'disha_shool'     => $rawP['disha_shool'] ?? null,
                        'abhijitMuhurta'  => $rawP['abhijit_muhurta'] ?? ['start' => '11:45', 'end' => '12:30'],
                        'masa'            => [
                            'amanta_name'     => $rawP['hindu_maah']['amanta'] ?? null,
                            'purnimanta_name' => $rawP['hindu_maah']['purnimanta'] ?? null,
                            'paksha'          => $rawP['paksha'] ?? null,
                            'ritu'            => $rawP['ritu'] ?? null,
                        ],
                        'years'           => [],
                    ],
                ],
            ];
            $choghadiyaData = [
                'status'   => 200,
                'response' => [
                    'day'   => [],
                    'night' => [],
                ],
            ];
        }

        $jP = $panchangData['response'] ?? [];
        $jC = $choghadiyaData['response'] ?? [];

        $baseDateForTime = $date;
        $formatPanchangDate = static function ($value) use ($baseDateForTime) {
            if ($value === null || $value === '') {
                return null;
            }

            if (is_array($value) && isset($value['hour'], $value['minute'])) {
                $parts = explode('/', $baseDateForTime);
                if (count($parts) === 3) {
                    $ts = mktime(
                        (int) $value['hour'],
                        (int) $value['minute'],
                        (int) ($value['second'] ?? 0),
                        (int) $parts[1],
                        (int) $parts[0],
                        (int) $parts[2]
                    );
                    if ($ts !== false) {
                        return date('D, M d, Y h:i:s A', $ts);
                    }
                }
                return sprintf('%02d:%02d:%02d', (int) $value['hour'], (int) $value['minute'], (int) ($value['second'] ?? 0));
            }

            if (is_string($value)) {
                $timestamp = strtotime($value);
                if ($timestamp !== false) {
                    return date('D, M d, Y h:i:s A', $timestamp);
                }
            }

            return is_scalar($value) ? (string) $value : null;
        };

        $firstPanchangValue = static function (array $source, array $keys, $default = null) {
            foreach ($keys as $key) {
                $value = data_get($source, $key);
                if ($value !== null && $value !== '') {
                    return $value;
                }
            }

            return $default;
        };

        $formatPanchangTime = static function ($value) {
            if ($value === null || $value === '') {
                return null;
            }

            $timestamp = strtotime((string) $value);
            return $timestamp === false ? $value : date('h:i:s A', $timestamp);
        };

        $dateForResponse = $firstPanchangValue($jP, ['date', 'panchangDate'], $date);
        if (is_string($dateForResponse)) {
            $parsedDate = strtotime(str_replace('/', '-', $dateForResponse));
            $dateForResponse = $parsedDate === false
                ? $dateForResponse
                : date('Y/m/d', $parsedDate);
        }

        $nextTithi = $firstPanchangValue($jP, [
                'tithi.next',
                'tithi.next_tithi',
                'next_tithi',
                'nextTithi',
            ]);
        $tithi = array_replace($jP['tithi'] ?? [], [
            'next' => $nextTithi,
            'next_tithi' => $nextTithi,
            'nextTithi' => $nextTithi,
            'start' => $formatPanchangDate($firstPanchangValue($jP, [
                'tithi.start',
                'tithi.start_time',
                'tithi.startTime',
            ])),
            'end' => $formatPanchangDate($firstPanchangValue($jP, [
                'tithi.end',
                'tithi.end_time',
                'tithi.endTime',
            ])),
        ]);

        $nextNakshatra = $firstPanchangValue($jP, [
                'nakshatra.next',
                'nakshatra.next_nakshatra',
                'next_nakshatra',
                'nextNakshatra',
            ]);
        $nakshatra = array_replace($jP['nakshatra'] ?? [], [
            'next' => $nextNakshatra,
            'next_nakshatra' => $nextNakshatra,
            'nextNakshatra' => $nextNakshatra,
            'start' => $formatPanchangDate($firstPanchangValue($jP, [
                'nakshatra.start',
                'nakshatra.start_time',
                'nakshatra.startTime',
            ])),
            'end' => $formatPanchangDate($firstPanchangValue($jP, [
                'nakshatra.end',
                'nakshatra.end_time',
                'nakshatra.endTime',
            ])),
        ]);

        $nextKarana = $firstPanchangValue($jP, [
                'karana.next',
                'karana.next_karana',
                'next_karana',
                'nextKarana',
            ]);
        $karana = array_replace($jP['karana'] ?? [], [
            'next' => $nextKarana,
            'next_karana' => $nextKarana,
            'nextKarana' => $nextKarana,
            'start' => $formatPanchangDate($firstPanchangValue($jP, [
                'karana.start',
                'karana.start_time',
                'karana.startTime',
            ])),
            'end' => $formatPanchangDate($firstPanchangValue($jP, [
                'karana.end',
                'karana.end_time',
                'karana.endTime',
            ])),
        ]);

        $sunrise = $firstPanchangValue($jP, [
            'advanced_details.sun_rise',
            'advanced_details.sunrise',
            'sun_rise',
            'sunrise',
        ]);
        $sunset = $firstPanchangValue($jP, [
            'advanced_details.sun_set',
            'advanced_details.sunset',
            'sun_set',
            'sunset',
        ]);
        $abhijitStart = $firstPanchangValue($jP, [
            'advanced_details.abhijitMuhurta.start',
            'advanced_details.abhijit_muhurta.start',
            'advanced_details.abhijit_muhurta.start_muhurta',
            'abhijitMuhurta.start',
            'abhijit_muhurta.start',
            'start_muhurta',
        ]);
        $abhijitEnd = $firstPanchangValue($jP, [
            'advanced_details.abhijitMuhurta.end',
            'advanced_details.abhijit_muhurta.end',
            'advanced_details.abhijit_muhurta.end_muhurta',
            'abhijitMuhurta.end',
            'abhijit_muhurta.end',
            'end_muhurta',
        ]);

        if (($abhijitStart === null || $abhijitEnd === null) && $sunrise && $sunset) {
            $sunriseTimestamp = strtotime((string) $sunrise);
            $sunsetTimestamp = strtotime((string) $sunset);

            if ($sunriseTimestamp !== false && $sunsetTimestamp > $sunriseTimestamp) {
                $muhurtaDuration = ($sunsetTimestamp - $sunriseTimestamp) / 15;
                $abhijitStart ??= $sunriseTimestamp + (7 * $muhurtaDuration);
                $abhijitEnd ??= $sunriseTimestamp + (8 * $muhurtaDuration);
            }
        }

        $abhijitStart = $formatPanchangTime($abhijitStart);
        $abhijitEnd = $formatPanchangTime($abhijitEnd);
        $abhijitMuhurta = [
            'start' => $abhijitStart,
            'end' => $abhijitEnd,
        ];

        // Preserve the complete provider payload. The mobile Panchang screen
        // needs fields such as tithi number, end time, masa, years, yoga and
        // karana details that are not present in the legacy normalized shape.
        $mappedResponse = array_replace_recursive($jP, [
            'day' => is_array($jP['day'] ?? null)
                ? $jP['day']
                : ['name' => $jP['day'] ?? ''],
            'tithi' => array_replace_recursive($tithi, [
                'details' => [
                    'tithi_name' => $jP['tithi']['name'] ?? '',
                    'special'    => $jP['tithi']['special'] ?? $jP['tithi']['meaning'] ?? '',
                    'summary'    => $jP['tithi']['meaning'] ?? '',
                    'deity'      => $jP['tithi']['diety'] ?? $jP['tithi']['deity'] ?? '',
                    'type'       => $jP['tithi']['type'] ?? '',
                    'start'      => $tithi['start'] ?? null,
                    'end'        => $tithi['end'] ?? null,
                ],
            ]),
            'nakshatra' => array_replace_recursive($nakshatra, [
                'details' => [
                    'nak_name' => $jP['nakshatra']['name'] ?? '',
                    'ruler'    => $jP['nakshatra']['lord'] ?? '',
                    'deity'    => $jP['nakshatra']['diety'] ?? $jP['nakshatra']['deity'] ?? '',
                    'summary'  => $jP['nakshatra']['summary'] ?? $jP['nakshatra']['meaning'] ?? '',
                    'pada'     => $jP['nakshatra']['pada'] ?? null,
                    'start'    => $nakshatra['start'] ?? null,
                    'end'      => $nakshatra['end'] ?? null,
                ],
            ]),
            'yoga' => array_replace_recursive($jP['yoga'] ?? [], [
                'details' => [
                    'yoga_name' => $jP['yoga']['name'] ?? '',
                    'meaning'   => $jP['yoga']['meaning'] ?? '',
                    'special'   => $jP['yoga']['special'] ?? '',
                ],
            ]),
            'karana' => array_replace_recursive($karana, [
                'details' => [
                    'karana_name' => $jP['karana']['name'] ?? '',
                    'lord'        => $jP['karana']['lord'] ?? '',
                    'type'        => $jP['karana']['type'] ?? '',
                    'start'       => $karana['start'] ?? null,
                    'end'         => $karana['end'] ?? null,
                ],
            ]),
            'advanced_details' => array_replace_recursive($jP['advanced_details'] ?? [], [
                'sun_rise' => $jP['advanced_details']['sun_rise'] ?? null,
                'sun_set' => $jP['advanced_details']['sun_set'] ?? null,
                'moon_rise' => $jP['advanced_details']['moon_rise'] ?? null,
                'moon_set' => $jP['advanced_details']['moon_set'] ?? null,
                'solar_noon' => $jP['advanced_details']['solar_noon'] ?? null,
                'disha_shool' => $jP['advanced_details']['disha_shool'] ?? null,
                'next_full_moon' => $jP['advanced_details']['next_full_moon'] ?? null,
                'next_new_moon' => $jP['advanced_details']['next_new_moon'] ?? null,
                'rahukaal' => $jP['rahukaal'] ?? null,
                'gulika' => $jP['gulika'] ?? null,
                'yamaghanta' => $jP['yamakanta'] ?? $jP['yamaghanta'] ?? null,
                'abhijit_muhurta' => isset($jP['advanced_details']['abhijitMuhurta'])
                    ? ($abhijitStart . ' - ' . $abhijitEnd)
                    : ($abhijitStart && $abhijitEnd ? ($abhijitStart . ' - ' . $abhijitEnd) : null),
                'abhijitMuhurta' => $abhijitMuhurta,
                'start_muhurta' => $abhijitStart,
                'end_muhurta' => $abhijitEnd,
                'masa' => $jP['advanced_details']['masa'] ?? [],
                'years' => $jP['advanced_details']['years'] ?? [],
            ]),
            'rasi' => $jP['rasi'] ?? ['name' => ''],
            'choghadiya' => $jC,
            'abhijitMuhurta' => $abhijitMuhurta,
            'start_muhurta' => $abhijitStart,
            'end_muhurta' => $abhijitEnd,
        ]);

        // Normalize response to the same format that existing app code expects
        // while retaining every field returned by JyotishamAstroAPI.
        $mappedData = [
            'status'   => 200,
            'response' => array_replace_recursive($mappedResponse, [
                'day'      => is_array($jP['day'] ?? '') ? ($jP['day']['name'] ?? '') : ($jP['day'] ?? ''),
                'tithi'    => [
                    'details' => [
                        'tithi_name' => $jP['tithi']['name'] ?? '',
                        'special'    => $jP['tithi']['special'] ?? $jP['tithi']['meaning'] ?? '',
                        'summary'    => $jP['tithi']['meaning'] ?? '',
                        'deity'      => $jP['tithi']['diety'] ?? '',
                        'type'       => $jP['tithi']['type'] ?? '',
                        'start'      => $tithi['start'] ?? null,
                        'end'        => $tithi['end'] ?? null,
                    ],
                ],
                'nakshatra' => [
                    'details' => [
                        'nak_name' => $jP['nakshatra']['name'] ?? '',
                        'ruler'    => $jP['nakshatra']['lord'] ?? '',
                        'deity'    => $jP['nakshatra']['diety'] ?? '',
                        'summary'  => $jP['nakshatra']['summary'] ?? $jP['nakshatra']['meaning'] ?? '',
                        'pada'     => $jP['nakshatra']['pada'] ?? null,
                        'start'    => $nakshatra['start'] ?? null,
                        'end'      => $nakshatra['end'] ?? null,
                    ],
                ],
                'yoga'    => [
                    'details' => [
                        'yoga_name' => $jP['yoga']['name'] ?? '',
                        'meaning'   => $jP['yoga']['meaning'] ?? '',
                        'special'   => $jP['yoga']['special'] ?? '',
                    ],
                ],
                'karana'  => [
                    'details' => [
                        'karana_name' => $jP['karana']['name'] ?? '',
                        'lord'        => $jP['karana']['lord'] ?? '',
                        'type'        => $jP['karana']['type'] ?? '',
                        'start'       => $karana['start'] ?? null,
                        'end'         => $karana['end'] ?? null,
                    ],
                ],
                'advanced_details' => [
                    'sun_rise'       => $jP['advanced_details']['sun_rise'] ?? null,
                    'sun_set'        => $jP['advanced_details']['sun_set'] ?? null,
                    'moon_rise'      => $jP['advanced_details']['moon_rise'] ?? null,
                    'moon_set'       => $jP['advanced_details']['moon_set'] ?? null,
                    'solar_noon'     => $jP['advanced_details']['solar_noon'] ?? null,
                    'disha_shool'    => $jP['advanced_details']['disha_shool'] ?? null,
                    'next_full_moon' => $jP['advanced_details']['next_full_moon'] ?? null,
                    'next_new_moon'  => $jP['advanced_details']['next_new_moon'] ?? null,
                    'rahukaal'       => $jP['rahukaal'] ?? null,
                    'gulika'         => $jP['gulika'] ?? null,
                    'yamaghanta'     => $jP['yamakanta'] ?? null,
                    'abhijit_muhurta' => isset($jP['advanced_details']['abhijitMuhurta'])
                        ? ($abhijitStart . ' - ' . $abhijitEnd)
                        : ($abhijitStart && $abhijitEnd ? ($abhijitStart . ' - ' . $abhijitEnd) : null),
                    'abhijitMuhurta' => $abhijitMuhurta,
                    'start_muhurta' => $abhijitStart,
                    'end_muhurta' => $abhijitEnd,
                    'masa' => [
                        'amanta_name'     => $jP['advanced_details']['masa']['amanta_name'] ?? null,
                        'purnimanta_name' => $jP['advanced_details']['masa']['purnimanta_name'] ?? null,
                        'paksha'          => $jP['advanced_details']['masa']['paksha'] ?? null,
                        'ritu'            => $jP['advanced_details']['masa']['ritu'] ?? null,
                        'ayana'           => $jP['advanced_details']['masa']['ayana'] ?? null,
                        'moon_phase'      => $jP['advanced_details']['masa']['moon_phase'] ?? null,
                    ],
                    'years' => $jP['advanced_details']['years'] ?? null,
                ],
                'ayanamsa'         => $jP['ayanamsa'] ?? null,
                'rasi'             => [
                    'name' => $jP['rasi']['name'] ?? '',
                ],
                'choghadiya'       => $jC,
                'date'             => $dateForResponse,
                'callsRemaining'   => $panchangData['callsRemaining'] ?? null,
                'raw_response'     => $jP,
            ]),
        ];

        // Cache for 24 hours
        session([$sessionKey => [
            'data'       => $mappedData,
            'expires_at' => time() + (24 * 60 * 60),
        ]]);

        return response()->json([
            'recordList' => $mappedData,
            'status'     => 200,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error'   => true,
            'message' => 'Failed to fetch Panchang data: ' . $e->getMessage(),
            'status'  => 500,
        ], 500);
    }
}

     private function getTimezoneOffset($timezone)
    {
        $time = new \DateTime('now', new \DateTimeZone($timezone));
        return $time->getOffset() / 3600; // Convert seconds to hours
    }



public function getKundaliPrice(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'];
            $token = $auth['token'];
            $id = $user->id;
            
            if (!$token) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = $user->id;
            }
            $kundali = Kundali::where('createdBy', '=', $id)->count();

            $kundali_price=KundaliPrice::all();

            return response()->json([
                'recordList' => $kundali_price,
                'isFreeSession' => $kundali > 0 ? false : true,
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



  //Dynamic part
    public function getKundliViaVedic($lang = 'en', $name = '', $lat = 0, $long = 0, $dob = '', $tob = '', $timezone = 5.5, $pob = '', $pdfType = 'small', $match_type = 'north', $company_name = '', $company_address = '', $company_website = '', $company_email = '', $company_number = '')
    {
    $api_key=DB::table('systemflag')->where('name','vedicAstroAPI')->first();

    $formattedBirthDate = date('d/m/Y', strtotime($dob));
    $apiUrl = 'https://api.vedicastroapi.com/v3-json/pdf/horoscope-queue?';

    $queryParams = http_build_query([
        'name' => $name,
        'dob' => $formattedBirthDate,
        'tob' => $tob,
        'lat' => $lat,
        'lon' => $long,
        'tz' => $timezone,
        'pob' => $pob,
        'api_key' => $api_key->value,
        'lang' => $lang,
        'style' => $match_type,
        'color' => '140',
        'pdf_type' => $pdfType,
        'company_name' => $company_name,
        'address' => $company_address,
        'website' => $company_website,
        'email' => $company_email,
        'phone' => $company_number,
    ]);

    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => $apiUrl . $queryParams,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
    ));
    $response = curl_exec($curl);

    // Check if the request was successful
    // $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    // if ($httpCode == 200) {
    //     $response = json_decode($response);

    //     $timestamp = now()->timestamp;
    //     $path = 'kundli/' . $name . '_kundali_' . $timestamp . '.pdf';

    //     // Save the PDF to a local file
    //     $pdfPath = public_path($path);

    //     $content = file_get_contents($response->response);
    //     file_put_contents($pdfPath, $content);

    //     // Close the cURL session
    //     curl_close($curl);

    //     // Return the local path to the saved PDF
    //     return $path;
    // } else {
    //     // Handle error (e.g., log or return an error message)
    //     curl_close($curl);
    //     return false;
    // }

    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);


    if ($httpCode == 200) {
        $response = json_decode($response);
        $pdfUrl = $response->response ?? null;
        if (!is_string($pdfUrl) || !filter_var($pdfUrl, FILTER_VALIDATE_URL)) {
            return false;
        }

        return $pdfUrl;
    } else {
        // Handle error (e.g., log or return an error message)
        return false;
    }
    }

    //Get kundali
    public function getKundalis(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'];
            $token = $auth['token'];
            if (!$token) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = $user->id;
            }

            $kundali = Kundali::query();
            $kundali->where('createdBy', '=', $id)->where('forMatch',0)->orderByDesc('created_at');
            $kundaliCount = Kundali::query();
            $kundaliCount->where('createdBy', '=', $id)
                ->where('forMatch',0)->count();
            if ($s = $req->input(key:'s')) {
                $kundali->where('name', 'like', '%' . $s . '%');
            }

            return response()->json([
                'recordList' => $kundali->get(),
                'status' => 200,
                'totalRecords' => $id,
				'kundliList' => json_decode('{"status":200,"response":"https://s3.ap-south-1.amazonaws.com/vapi.public.pdf/Tue%20Jan%2009%202024/hor_Karan%20Test-03011996-0904-1704796707150.pdf?X-Amz-Algorithm=AWS4-HMAC-SHA256&X-Amz-Credential=ASIAVSWEL6DIXT6LAQVK%2F20240109%2Fap-south-1%2Fs3%2Faws4_request&X-Amz-Date=20240109T103827Z&X-Amz-Expires=21600&X-Amz-Security-Token=IQoJb3JpZ2luX2VjEFMaCmFwLXNvdXRoLTEiSDBGAiEAriZ4vzJ0CAA2H0N29ZMW1neGqFa1IdcDyOCHnPh5%2FE8CIQDJja9Kos0jIqMPoJs5WUmimBnymLdPx4zmpsjPp5BdSCr4Agjs%2F%2F%2F%2F%2F%2F%2F%2F%2F%2F8BEAQaDDM4MzczNzY1NTUwNSIMWoYe92QqOOym96aCKswCGx7RjJjuAPolXNSBpB2XNNTFQESlMDoA7R4uQHhiLNMbk7BllB9j3Gz5ajQAPnIoiyyDEhaN9XFVLayAeU%2F8i%2Bk8LLrwwrv16NZ%2F4DR%2BTjkfrViKbKyNUXaJpRMT4t8iWP5%2FKEdkpVNfAjCoVvXFX3Nq1nE%2BBI2jf2AIPjgfXRjinYLuPVsErK2mMxk0V2C8wl5%2BPAkPlSsKuTbo1vvnGNd6Ny0mKsnA8U642CJUvaxKGIDSHAiNn7jYTcLsN9Un%2FOtQntNRNmGrRbEa3SJvVZLIgVqpTsOusvRLNIOCVpE5wQX3JpoOPWYr302nA%2FQ0zj4j9%2F4hmxzMJWDbZVlzNOIwxNdRlCbh%2FtcOAi9Sg00SPLxUFB1FzPz9hHphfVIoZwWy5vEJ1fVXx%2BpCwaCNom%2Bltyccr%2FL915Yrto8oHhoKl3YeFaqJNlvEWx0wiML0rAY6nQEB0myq%2B%2FG9KzhzoGh9t9NGpbr8bfzgcj273Ru6sn8CzATeYOIKSK8Lusd9KVv7s2VvwRMmlcenuRSOIJEMObOxPUqaO2hG9SjnpCbu8DMShd%2BUoHo505%2BEm9K520gEA5cvhVieGHwlFxk4BbSN4bh8A2b7F4j17G9Stp1q6XrMGmLcY3RVmMYdRfjQ2u%2BQu2hr%2FiSu9olOUXtLyDg0&X-Amz-Signature=d50e3e354b5c1cfab0953c1eaf088a750b804af4d03185e63060e9a169b6cddc&X-Amz-SignedHeaders=host"}'),//$kundaliList,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


	// 	public function getKundali(Request $req, $id)
    // {
    //     try {
    //         $kundali = Kundali::where('id', $id)->first();
    //         $dob = date('d/m/Y', strtotime($kundali->birthDate));
    //         return response()->json([
    //             'message' => 'Kundali update sucessfully',
    //             'recordList' => json_decode('{"status":200,"response":"https://astroway.diploy.in/public/hor_Karan%20Test-03011996-0904-1704796707150.pdf"}'),
    //             'status' => 200,
    //         ], 200);
    //     } catch (\Exception$e) {
    //         return response()->json([
    //             'error' => false,
    //             'message' => $e->getMessage(),
    //             'status' => 500,
    //         ], 500);
    //     }
    // }

	//dynamic part
		public function getKundali(Request $req, $id)
    {
        try {
            $kundali = Kundali::whereKey($id)
                ->where(function ($query) use ($req) {
                    $auth = resolveUserAndToken($req);
                    $userId = $auth['user']->id ?? null;
                    $query->where('user_id', $userId)
                        ->orWhere('createdBy', $userId);
                })
                ->first();

            if (!$kundali) {
                return response()->json([
                    'message' => 'Kundali is not found',
                    'status' => 404,
                ], 404);
            }

            $pdfUrl = null;
            if (!empty($kundali->pdf_link)) {
                $pdfUrl = filter_var($kundali->pdf_link, FILTER_VALIDATE_URL)
                    ? $kundali->pdf_link
                    : url('public/' . ltrim($kundali->pdf_link, '/'));
            }

            return response()->json([
                'message' => 'Kundali fetched successfully',
                'recordList' => [
                    'status' => 200,
                    'response' => $pdfUrl,
                ],
                'kundali' => $kundali,
                'pdf_url' => $pdfUrl,
                'status' => 200,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Kundali fetch failed', [
                'kundali_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to fetch Kundali.',
                'status' => 500,
            ], 500);
        }
    }




    //Update kundali
    public function updateKundali(Request $req, $id)
    {
        try {
            $kundali = Kundali::find($id);
            if ($kundali) {
                $kundali->name = $req->name;
                $kundali->gender = $req->gender;
                $kundali->birthDate = $req->birthDate;
                $kundali->birthTime = $req->birthTime;
                $kundali->birthPlace = $req->birthPlace;
                $kundali->latitude = $req->latitude;
                $kundali->longitude = $req->longitude;
                $kundali->timezone = $req->timezone;
                $kundali->update();
                return response()->json([
                    'message' => 'Kundali update sucessfully',
                    'recordList' => $kundali,
                    'status' => 200,
                ], 200);
            }
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Delete kundali
    public function deleteKundali(Request $req)
    {
        try {
            // if (!Auth::guard('api')->user()) {
            //     return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            // }
            $kundali = Kundali::find($req->id);
            if ($kundali) {
                $kundali->delete();
                return response()->json([
                    'message' => 'Kundali delete Sucessfully',
                    'status' => 200,
                ], 200);
            }
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Show single kundali
    public function kundaliShow($id)
    {
        try {
            $kundali = Kundali::find($id);
            if ($kundali) {
                return response()->json([
                    'recordList' => $kundali,
                    'status' => 200,
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Kundali is not found',
                    'status' => 404,
                ], 404);
            }
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function removeFromTrackPlanet(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $data = array(
                'isForTrackPlanet' => false,
            );
            DB::table('kundalis')->where('createdBy', '=', $id)->where('isForTrackPlanet', '=', true)->update($data);
            return response()->json([
                'message' => "Remove Kundali Successfully",
                'status' => 200,
                "id" => $id,
            ], 200);

        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function addForTrackPlanet(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = array(
                'isForTrackPlanet' => true,
            );
            DB::table('kundalis')->where('id', '=', $req->id)->update($data);
            return response()->json([
                'message' => "Kundali Add Successfully",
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

    public function getForTrackPlanet(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $trackPlanetKundali = DB::table('kundalis')->where('createdBy', '=', $id)->where('isForTrackPlanet', '=', true)->get();

            return response()->json([
                'recordList' => $trackPlanetKundali,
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





    // New One
      // Kundali New Section Apis


      /**
       * Return the sections needed by the Kundali details screen.
       *
       * The individual section endpoints remain available for clients that
       * load tabs lazily. This endpoint provides one stable response for
       * clients that render Basics, Ascendant Sign, and Dosh together.
       */
      public function getKundaliDetails(Request $request)
      {
          $sections = [
              'basics' => $this->getBasicKundali($request),
              'ascendantSign' => $this->getAscendantKundali($request),
              'dosha' => $this->getDoshaKundali($request),
          ];

          foreach ($sections as $name => $response) {
              $status = $response->getStatusCode();
              if ($status < 200 || $status >= 300) {
                  $payload = $response->getData(true);

                  return response()->json([
                      'message' => $payload['message'] ?? "Unable to fetch {$name} details.",
                      'status' => $payload['status'] ?? $status,
                      'section' => $name,
                  ], $status);
              }
          }

          return response()->json([
              'message' => 'Kundali details fetched successfully',
              'basics' => $sections['basics']->getData(true),
              'basicDetails' => $sections['basics']->getData(true)['basicDetails'] ?? [],
              'ascendantSign' => $sections['ascendantSign']->getData(true),
              'dosha' => $sections['dosha']->getData(true),
              'doshaDetails' => $sections['dosha']->getData(true)['doshaDetails'] ?? [],
              'mangalDosh' => $sections['dosha']->getData(true)['mangalDosh'] ?? [],
              'kaalsarpDosh' => $sections['dosha']->getData(true)['kaalsarpDosh'] ?? [],
              'manglikDosh' => $sections['dosha']->getData(true)['manglikDosh'] ?? [],
              'pitraDosh' => $sections['dosha']->getData(true)['pitraDosh'] ?? [],
              'papasamayaDosh' => $sections['dosha']->getData(true)['papasamayaDosh'] ?? [],
              'status' => 200,
          ], 200);
      }

      public function getBasicKundali(Request $request)
      {
          // Initialize session
          $session = new Session();
            $reqId = $request->id ?? '0';
            $reqUserId = $request->userId ?? '0';
          
             $sessionKey = 'basic_kundali_v4_' . $reqId . '_' . $reqUserId . '_' . ($request->language ?? 'en');
      
          // Check if data exists in session
          if ($session->has($sessionKey)) {
              return response()->json($session->get($sessionKey), 200);
          }
      
          // Fetch kundali data conditionally
          $kundali = null;
          
          if ($request->id) {
              $kundali = Kundali::where('id', $request->id)->first();
          }
          // Use intake data only when no saved Kundali was selected.
          if (!$kundali && $request->userId) {
            $intakeForm = DB::table('intakeform')->where('userId', $request->userId)->latest()->first();
            // if ($intakeForm && $intakeForm->latitude && $intakeForm->longitude && $intakeForm->timezone) {
            if ($intakeForm && $intakeForm->timezone) { 
                $kundali = (object) [
                    'name' => $intakeForm->name,
                    'gender' => $intakeForm->gender,
                    'birthDate' => $intakeForm->birthDate,
                    'birthTime' => $intakeForm->birthTime,
                    'latitude' => $intakeForm->latitude,
                    'longitude' => $intakeForm->longitude,
                    'birthPlace' => $intakeForm->birthPlace,
                    'timezone' => $intakeForm->timezone,
                ];

            }
          }
          
          // If $kundali is still null here, return an error
          if (!$kundali) {
              return response()->json([
                  'message' => 'Kundali or Intakeform not found',
                  'status' => 404,
              ], 404);
          }
      
          $coords = $this->getLatLon($kundali);
          $jyotisham = new JyotishamApiService();
          $tz  = is_numeric($kundali->timezone) ? (float) $kundali->timezone : 5.5;
          $date = JyotishamApiService::toYyyyMmDd((string) $kundali->birthDate);
          $panchangDate = JyotishamApiService::toDdMmYyyy((string) $kundali->birthDate);
          $time = JyotishamApiService::toHHMM((string) $kundali->birthTime);
          $lang = $jyotisham->normalizeLanguage($request->language ?? 'en');

          // Use JyotishamAstro as the primary provider for PDF source data.
          $planetDetails = JyotishamApiService::normalizePlanetDetails(
              $jyotisham->planetDetails($date, $time, (float) $coords['lat'], (float) $coords['lon'], $tz, $lang)
          );
          $panchangData = $jyotisham->panchang($panchangDate, $time, (float) $coords['lat'], (float) $coords['lon'], $tz, $lang);
          $ascendantReport = $jyotisham->ascendantReport($date, $time, (float) $coords['lat'], (float) $coords['lon'], $tz, $lang);
          $personalChars = $jyotisham->personalCharacteristics($date, $time, (float) $coords['lat'], (float) $coords['lon'], $tz, $lang);

          // Derive the extended fields from the Jyotisham responses.
          $astroDetailsRes = $ascendantReport;
          $gemsRes = $planetDetails;

          $rawAstro = $astroDetailsRes['response'] ?? [];
          $rawGems  = $gemsRes['response'] ?? [];

          $extendedKundali = [
              'status'   => 200,
              'response' => [
                  'ascendant_sign'      => $rawAstro['ascendant'] ?? null,
                  'ascendant_nakshatra' => $rawAstro['Naksahtra'] ?? null,
                  'fortune_stone'       => $rawGems['BENEFIC']['name'] ?? 'Red Coral',
                  'life_stone'          => $rawGems['LIFE']['name'] ?? 'Yellow Sapphire',
                  'lucky_stone'         => $rawGems['LUCKY']['name'] ?? 'Ruby',
                  'gana'                => $rawAstro['Gan'] ?? null,
                  'nadi'                => $rawAstro['Nadi'] ?? null,
                  'nakshatra'           => $rawAstro['Naksahtra'] ?? null,
                  'nakshatra_lord'      => $rawAstro['NaksahtraLord'] ?? null,
                  'sign_lord'           => $rawAstro['SignLord'] ?? null,
                  'rasi_lord'           => $rawAstro['SignLord'] ?? null,
                  'tithi'               => $rawAstro['Tithi'] ?? null,
                  'varna'               => $rawAstro['Varna'] ?? null,
                  'vasya'               => $rawAstro['Vashya'] ?? null,
                  'yoga'                => $rawAstro['Yog'] ?? null,
                  'yoni'                => $rawAstro['Yoni'] ?? null,
                  'name_start'          => $rawAstro['name_alphabet'] ?? null,
                  'paya'                => $rawAstro['paya'] ?? null,
                  'tatva'               => $rawAstro['tatva'] ?? null,
                  'rasi'                => $rawAstro['sign'] ?? null,
                  'karana'              => $rawAstro['Karan'] ?? null,
              ],
          ];

          foreach ([
              'planet-details' => $planetDetails,
              'panchang' => $panchangData,
              'personal-characteristics' => $personalChars,
              'ascendant-report' => $ascendantReport,
              'extended-kundali' => $extendedKundali,
          ] as $provider => $payload) {
              if (($payload['status'] ?? 0) !== 200) {
                  Log::warning('Kundali Basics provider request failed', [
                      'provider' => $provider,
                      'status' => $payload['status'] ?? null,
                      'error' => $payload['error'] ?? null,
                      'kundali_id' => $request->id,
                      'user_id' => $request->userId,
                  ]);
              }
          }

          // Prepare response
          $planetPayload = $this->providerPayload($planetDetails);
          $panchangPayload = $this->providerPayload($panchangData);
          $personalPayload = $this->providerPayload($personalChars);
          $ascendantPayload = $this->providerPayload($ascendantReport);
          $extendedPayload = $this->providerPayload($extendedKundali);

          if (($planetDetails['status'] ?? 0) !== 200) {
              $planetPayload = [];
          }
          if (($panchangData['status'] ?? 0) !== 200) {
              $panchangPayload = [];
          }
          if (($personalChars['status'] ?? 0) !== 200) {
              $personalPayload = [];
          }
          if (($ascendantReport['status'] ?? 0) !== 200) {
              $ascendantPayload = [];
          }
          if (($extendedKundali['status'] ?? 0) !== 200) {
              $extendedPayload = [];
          }

          if ($planetPayload === [] && $panchangPayload === [] && $personalPayload === [] && $ascendantPayload === [] && $extendedPayload === []) {
              Log::error('Kundali Basics provider returned no data', [
                  'kundali_id' => $request->id,
                  'planet_status' => $planetDetails['status'] ?? null,
                  'panchang_status' => $panchangData['status'] ?? null,
                  'personal_status' => $personalChars['status'] ?? null,
                  'ascendant_status' => $ascendantReport['status'] ?? null,
                  'extended_status' => $extendedKundali['status'] ?? null,
                  ]);

              return response()->json([
                  'message' => 'Astrology provider returned no Kundali data. Please verify the birth coordinates and try again.',
                  'status' => 502,
              ], 502);
          }

          $basicDetails = $this->buildBasicDetails(
              $kundali,
              $planetPayload,
              $panchangPayload,
              $personalPayload,
              $ascendantPayload,
              $extendedPayload
          );

          $kd = $basicDetails['kundliDetails'] ?? [];
          $extendedKundali['response'] = array_merge($extendedKundali['response'] ?? [], [
              'gana'   => $extendedKundali['response']['gana'] ?? ($kd['gana'] ?? null),
              'nadi'   => $extendedKundali['response']['nadi'] ?? ($kd['nadi'] ?? null),
              'varna'  => $extendedKundali['response']['varna'] ?? ($kd['varna'] ?? null),
              'vasya'  => $extendedKundali['response']['vasya'] ?? ($kd['vashya'] ?? null),
              'yoni'   => $extendedKundali['response']['yoni'] ?? ($kd['yoni'] ?? null),
              'paya'   => $extendedKundali['response']['paya'] ?? ($kd['paya'] ?? null),
              'tatva'  => $extendedKundali['response']['tatva'] ?? ($kd['tatva'] ?? null),
          ]);

          $responseData = [
              'message'        => 'Kundali Report Fetched Successfully',
              'recordList'     => $kundali,
              'basicDetails'   => $basicDetails,
              'planetDetails'  => $planetDetails,
              'panchangData'   => $panchangData,
              'personalChars'  => $personalChars,
              'ascendantReport' => $ascendantReport,
              'extendedKundali' => $extendedKundali,
              'status'         => 200,
          ];

          // Do not cache partial provider responses; a later retry can restore
          // fields that were temporarily unavailable.
          $allProvidersSucceeded = ($planetDetails['status'] ?? 0) === 200
              && ($panchangData['status'] ?? 0) === 200
              && ($personalChars['status'] ?? 0) === 200
              && ($ascendantReport['status'] ?? 0) === 200
              && ($extendedKundali['status'] ?? 0) === 200;
          if ($allProvidersSucceeded) {
              $session->set($sessionKey, $responseData);
          }

          return response()->json($responseData, 200);
      }

      /**
       * Return a stable shape for the customer app's Basics tab.
       *
       * The provider has changed some field names between response versions,
       * so the app should consume this object instead of provider payloads.
       */
      private function buildBasicDetails($kundali, array $planetDetails, array $panchang, array $personalChars, array $ascendantReport = [], array $extendedKundali = []): array
      {
          $sun = $this->findPlanet($planetDetails, ['sun']);
          $moon = $this->findPlanet($planetDetails, ['moon']);
          $ascendant = $this->findPlanet($planetDetails, ['as', 'ascendant']);
          $ascendantReportRow = $this->firstRecord($ascendantReport);
          $providerPanchang = is_array($planetDetails['panchang'] ?? null) ? $planetDetails['panchang'] : [];
          $providerNakshatra = is_array($panchang['nakshatra'] ?? null) ? $panchang['nakshatra'] : [];
          $providerTithi = is_array($panchang['tithi'] ?? null) ? $panchang['tithi'] : [];
          $providerKarana = is_array($panchang['karana'] ?? null) ? $panchang['karana'] : [];
          $providerYoga = is_array($panchang['yoga'] ?? null) ? $panchang['yoga'] : [];

          $nakshatra = $extendedKundali['nakshatra'] ?? $planetDetails['nakshatra'] ?? $moon['nakshatra'] ?? $providerNakshatra['name'] ?? null;
          $nakshatraPada = $planetDetails['nakshatra_pada'] ?? $moon['nakshatra_pada'] ?? null;
          $rasi = $extendedKundali['rasi'] ?? $planetDetails['rasi'] ?? $moon['zodiac'] ?? null;

          $nakshatraInfo = $this->nakshatraAttributes($nakshatra);
          $rasiInfo = $this->rasiAttributes($rasi);

          return [
              'birthDetails' => [
                  'name' => $kundali->name ?? null,
                  'dateOfBirth' => $kundali->birthDate ?? null,
                  'timeOfBirth' => $kundali->birthTime ?? null,
                  'placeOfBirth' => $kundali->birthPlace ?? null,
              ],
              'kundliDetails' => [
                  'nakshatraPada' => $nakshatraPada,
                  'gana' => $extendedKundali['gana'] ?? ($nakshatraInfo['gana'] ?? null),
                  'nadi' => $extendedKundali['nadi'] ?? ($nakshatraInfo['nadi'] ?? null),
                  'nakshatra' => $nakshatra,
                  'nakshatraLord' => $extendedKundali['nakshatra_lord'] ?? $moon['nakshatra_lord'] ?? $providerNakshatra['lord'] ?? ($nakshatraInfo['lord'] ?? null),
                  'signLord' => $moon['zodiac_lord'] ?? ($rasiInfo['lord'] ?? null),
                  'tithi' => $extendedKundali['tithi'] ?? $providerPanchang['tithi'] ?? $providerTithi['name'] ?? null,
                  'varna' => $extendedKundali['varna'] ?? ($rasiInfo['varna'] ?? null),
                  'vashya' => $extendedKundali['vasya'] ?? ($rasiInfo['vashya'] ?? null),
                  'yoga' => $extendedKundali['yoga'] ?? $providerPanchang['yoga'] ?? $providerYoga['name'] ?? null,
                  'yoni' => $extendedKundali['yoni'] ?? ($nakshatraInfo['yoni'] ?? null),
                  'ascendantSign' => $extendedKundali['ascendant_sign'] ?? $ascendant['zodiac'] ?? $ascendantReportRow['ascendant'] ?? null,
                  'nameAlphabet' => $extendedKundali['name_start'] ?? $this->scalarProviderValue($planetDetails['lucky_name_start'] ?? null),
                  'paya' => $extendedKundali['paya'] ?? $this->payaForPada($nakshatraPada),
                  'sunSign' => $extendedKundali['sun_sign'] ?? $sun['zodiac'] ?? null,
                  'tatva' => $extendedKundali['tatva'] ?? ($rasiInfo['tatva'] ?? null),
                  'fortuneStone' => $extendedKundali['fortune_stone'] ?? $this->scalarProviderValue($ascendantReportRow['lucky_gem'] ?? null),
                  'ascendantNakshatra' => $extendedKundali['ascendant_nakshatra'] ?? $ascendant['nakshatra'] ?? null,
                  'rasi' => $rasi,
                  'karana' => $extendedKundali['karana'] ?? $providerPanchang['karana'] ?? $providerKarana['name'] ?? null,
                  'lifeStone' => $extendedKundali['life_stone'] ?? null,
                  'luckyStone' => $extendedKundali['lucky_stone'] ?? $this->scalarProviderValue($planetDetails['lucky_gem'] ?? null) ?? ($rasiInfo['stone'] ?? null),
                  'rasiLord' => $extendedKundali['rasi_lord'] ?? $moon['zodiac_lord'] ?? ($rasiInfo['lord'] ?? null),
              ],
          ];
      }

      private function nakshatraAttributes($nakshatra): array
      {
          $key = $this->normalizeFieldKey($nakshatra);
          $attributes = [
              'ashwini' => ['lord' => 'Ketu', 'gana' => 'Deva', 'nadi' => 'Adi', 'yoni' => 'Ashwa (Horse)'],
              'bharani' => ['lord' => 'Venus', 'gana' => 'Manushya', 'nadi' => 'Madhya', 'yoni' => 'Gaja (Elephant)'],
              'krittika' => ['lord' => 'Sun', 'gana' => 'Rakshasa', 'nadi' => 'Antya', 'yoni' => 'Mesha (Sheep)'],
              'rohini' => ['lord' => 'Moon', 'gana' => 'Manushya', 'nadi' => 'Antya', 'yoni' => 'Sarpa (Serpent)'],
              'mrigashira' => ['lord' => 'Mars', 'gana' => 'Deva', 'nadi' => 'Madhya', 'yoni' => 'Sarpa (Serpent)'],
              'ardra' => ['lord' => 'Rahu', 'gana' => 'Manushya', 'nadi' => 'Adi', 'yoni' => 'Shwana (Dog)'],
              'punarvasu' => ['lord' => 'Jupiter', 'gana' => 'Deva', 'nadi' => 'Adi', 'yoni' => 'Marjara (Cat)'],
              'pushya' => ['lord' => 'Saturn', 'gana' => 'Deva', 'nadi' => 'Madhya', 'yoni' => 'Mesha (Sheep)'],
              'ashlesha' => ['lord' => 'Mercury', 'gana' => 'Rakshasa', 'nadi' => 'Antya', 'yoni' => 'Marjara (Cat)'],
              'magha' => ['lord' => 'Ketu', 'gana' => 'Rakshasa', 'nadi' => 'Antya', 'yoni' => 'Mushaka (Rat)'],
              'purvaphalguni' => ['lord' => 'Venus', 'gana' => 'Manushya', 'nadi' => 'Madhya', 'yoni' => 'Mushaka (Rat)'],
              'uttaraphalguni' => ['lord' => 'Sun', 'gana' => 'Manushya', 'nadi' => 'Adi', 'yoni' => 'Gau (Cow)'],
              'hasta' => ['lord' => 'Moon', 'gana' => 'Deva', 'nadi' => 'Adi', 'yoni' => 'Mahisha (Buffalo)'],
              'chitra' => ['lord' => 'Mars', 'gana' => 'Rakshasa', 'nadi' => 'Madhya', 'yoni' => 'Vyaghra (Tiger)'],
              'swati' => ['lord' => 'Rahu', 'gana' => 'Deva', 'nadi' => 'Antya', 'yoni' => 'Mahisha (Buffalo)'],
              'vishakha' => ['lord' => 'Jupiter', 'gana' => 'Rakshasa', 'nadi' => 'Antya', 'yoni' => 'Vyaghra (Tiger)'],
              'anuradha' => ['lord' => 'Saturn', 'gana' => 'Deva', 'nadi' => 'Madhya', 'yoni' => 'Mriga (Deer)'],
              'jyeshtha' => ['lord' => 'Mercury', 'gana' => 'Rakshasa', 'nadi' => 'Adi', 'yoni' => 'Mriga (Deer)'],
              'mula' => ['lord' => 'Ketu', 'gana' => 'Rakshasa', 'nadi' => 'Adi', 'yoni' => 'Shwana (Dog)'],
              'purvashadha' => ['lord' => 'Venus', 'gana' => 'Manushya', 'nadi' => 'Madhya', 'yoni' => 'Vanara (Monkey)'],
              'uttarashadha' => ['lord' => 'Sun', 'gana' => 'Manushya', 'nadi' => 'Antya', 'yoni' => 'Nakula (Mongoose)'],
              'shravana' => ['lord' => 'Moon', 'gana' => 'Deva', 'nadi' => 'Antya', 'yoni' => 'Vanara (Monkey)'],
              'dhanishta' => ['lord' => 'Mars', 'gana' => 'Rakshasa', 'nadi' => 'Madhya', 'yoni' => 'Simha (Lion)'],
              'shatabhisha' => ['lord' => 'Rahu', 'gana' => 'Rakshasa', 'nadi' => 'Adi', 'yoni' => 'Ashwa (Horse)'],
              'purvabhadrapada' => ['lord' => 'Jupiter', 'gana' => 'Manushya', 'nadi' => 'Adi', 'yoni' => 'Simha (Lion)'],
              'uttarabhadrapada' => ['lord' => 'Saturn', 'gana' => 'Manushya', 'nadi' => 'Madhya', 'yoni' => 'Gau (Cow)'],
              'revati' => ['lord' => 'Mercury', 'gana' => 'Deva', 'nadi' => 'Antya', 'yoni' => 'Gaja (Elephant)'],
          ];

          return $attributes[$key] ?? [];
      }

      private function rasiAttributes($rasi): array
      {
          $key = $this->normalizeFieldKey($rasi);
          $attributes = [
              'aries' => ['lord' => 'Mars', 'varna' => 'Kshatriya', 'vashya' => 'Chatushpada (Quadruped)', 'tatva' => 'Fire', 'stone' => 'Red Coral'],
              'taurus' => ['lord' => 'Venus', 'varna' => 'Vaishya', 'vashya' => 'Chatushpada (Quadruped)', 'tatva' => 'Earth', 'stone' => 'Diamond'],
              'gemini' => ['lord' => 'Mercury', 'varna' => 'Shudra (Servant)', 'vashya' => 'Manushya (Human)', 'tatva' => 'Air', 'stone' => 'Emerald'],
              'cancer' => ['lord' => 'Moon', 'varna' => 'Brahmin', 'vashya' => 'Jalachara (Water)', 'tatva' => 'Water', 'stone' => 'Pearl'],
              'leo' => ['lord' => 'Sun', 'varna' => 'Kshatriya', 'vashya' => 'Vanachara (Wild)', 'tatva' => 'Fire', 'stone' => 'Ruby'],
              'virgo' => ['lord' => 'Mercury', 'varna' => 'Vaishya', 'vashya' => 'Manushya (Human)', 'tatva' => 'Earth', 'stone' => 'Emerald'],
              'libra' => ['lord' => 'Venus', 'varna' => 'Shudra (Servant)', 'vashya' => 'Manushya (Human)', 'tatva' => 'Air', 'stone' => 'Diamond'],
              'scorpio' => ['lord' => 'Mars', 'varna' => 'Brahmin', 'vashya' => 'Keeta (Insect)', 'tatva' => 'Water', 'stone' => 'Red Coral'],
              'sagittarius' => ['lord' => 'Jupiter', 'varna' => 'Kshatriya', 'vashya' => 'Chatushpada (Quadruped)', 'tatva' => 'Fire', 'stone' => 'Yellow Sapphire'],
              'capricorn' => ['lord' => 'Saturn', 'varna' => 'Vaishya', 'vashya' => 'Chatushpada (Quadruped)', 'tatva' => 'Earth', 'stone' => 'Blue Sapphire'],
              'aquarius' => ['lord' => 'Saturn', 'varna' => 'Shudra (Servant)', 'vashya' => 'Manushya (Human)', 'tatva' => 'Air', 'stone' => 'Blue Sapphire'],
              'pisces' => ['lord' => 'Jupiter', 'varna' => 'Brahmin', 'vashya' => 'Jalachara (Water)', 'tatva' => 'Water', 'stone' => 'Yellow Sapphire'],
          ];

          return $attributes[$key] ?? [];
      }

      private function payaForPada($pada): ?string
      {
          $pada = (int) preg_replace('/[^0-9]/', '', (string) $pada);

          return [
              1 => 'Gold',
              2 => 'Silver',
              3 => 'Copper',
              4 => 'Loha (Iron)',
          ][$pada] ?? null;
      }

      private function findPlanet(array $planets, array $names): array
      {
          foreach ($planets as $key => $planet) {
              if (is_array($planet)) {
                  $planetNames = [
                      strtolower((string) ($planet['name'] ?? '')),
                      strtolower((string) ($planet['full_name'] ?? '')),
                      strtolower((string) $key),
                  ];
                  foreach ($names as $name) {
                      if (in_array(strtolower($name), $planetNames, true)) {
                          return $planet;
                      }
                  }

                  $nestedPlanet = $this->findPlanet($planet, $names);
                  if ($nestedPlanet !== []) {
                      return $nestedPlanet;
                  }
              }
          }

          return [];
      }

      private function providerPayload(array $payload): array
      {
          foreach (['response', 'data', 'result'] as $key) {
              if (!array_key_exists($key, $payload)) {
                  continue;
              }

              $value = $payload[$key];
              if (is_array($value)) {
                  return $value;
              }

              if (is_string($value)) {
                  $decoded = json_decode($value, true);
                  if (is_array($decoded)) {
                      return $decoded;
                  }
              }
          }

          return $payload;
      }

      private function firstRecord(array $payload): array
      {
          foreach ($payload as $value) {
              if (is_array($value) && array_key_exists(0, $value)) {
                  continue;
              }
              if (is_array($value) && $value !== []) {
                  return $value;
              }
          }

          return [];
      }

      private function scalarProviderValue($value)
      {
          if (is_array($value)) {
              return $value[0] ?? null;
          }

          return $value;
      }

      private function planetaryPositions(array $planetPayload): array
      {
          $positions = [];
          foreach ($planetPayload as $key => $planet) {
              if (!is_array($planet) || !isset($planet['full_name'])) {
                  continue;
              }

              $positions[] = [
                  'name' => $planet['full_name'],
                  'zodiac' => $planet['zodiac'] ?? null,
                  'globalDegree' => $planet['global_degree'] ?? null,
                  'localDegree' => $planet['local_degree'] ?? null,
                  'nakshatra' => $planet['nakshatra'] ?? null,
                  'signLord' => $planet['zodiac_lord'] ?? null,
                  'nakshatraLord' => $planet['nakshatra_lord'] ?? null,
                  'rasiNo' => $planet['rasi_no'] ?? null,
                  'nakshatraNo' => $planet['nakshatra_no'] ?? null,
                  'nakshatraPada' => $planet['nakshatra_pada'] ?? null,
                  'house' => $planet['house'] ?? null,
                  'isCombust' => $planet['is_combust'] ?? null,
              ];
          }

          return $positions;
      }

      private function planetaryBasics(array $planetPayload): array
      {
          $panchang = is_array($planetPayload['panchang'] ?? null)
              ? $planetPayload['panchang']
              : [];

          return [
              'birthDasa' => $planetPayload['birth_dasa'] ?? null,
              'currentDasa' => $planetPayload['current_dasa'] ?? null,
              'birthDasaTime' => $planetPayload['birth_dasa_time'] ?? null,
              'currentDasaTime' => $planetPayload['current_dasa_time'] ?? null,
              'luckyGem' => $planetPayload['lucky_gem'] ?? [],
              'luckyNumber' => $planetPayload['lucky_num'] ?? [],
              'luckyColor' => $planetPayload['lucky_colors'] ?? [],
              'luckyLetters' => $planetPayload['lucky_letters'] ?? [],
              'luckyNameStart' => $planetPayload['lucky_name_start'] ?? [],
              'rasi' => $planetPayload['rasi'] ?? null,
              'nakshatraPada' => $planetPayload['nakshatra_pada'] ?? null,
              'nakshatra' => $planetPayload['nakshatra'] ?? null,
              'ayanamsa' => $panchang['ayanamsa'] ?? null,
              'ayanamsaName' => $panchang['ayanamsa_name'] ?? null,
              'dayOfBirth' => $panchang['day_of_birth'] ?? null,
              'dayLord' => $panchang['day_lord'] ?? null,
              'horaLord' => $panchang['hora_lord'] ?? null,
              'sunriseBirth' => $panchang['sunrise_at_birth'] ?? null,
              'sunsetBirth' => $panchang['sunset_at_birth'] ?? null,
              'karana' => $panchang['karana'] ?? null,
              'yoga' => $panchang['yoga'] ?? null,
              'tithi' => $panchang['tithi'] ?? null,
          ];
      }

      private function firstValue(array $sources, array $keys)
      {
          foreach ($sources as $source) {
              if (!is_array($source)) {
                  continue;
              }

              foreach ($keys as $key) {
                  $value = $this->findValue($source, $this->normalizeFieldKey($key));
                  if ($this->isUsableBasicValue($value)) {
                      return $value;
                  }
              }
          }

          return null;
      }

      private function findValue(array $source, string $wantedKey)
      {
          foreach ($source as $key => $value) {
              if ($this->normalizeFieldKey($key) === $wantedKey) {
                  return $value;
              }

              if (is_array($value)) {
                  $nestedValue = $this->findValue($value, $wantedKey);
                  if ($this->isUsableBasicValue($nestedValue)) {
                      return $nestedValue;
                  }
              }
          }

          return null;
      }

      private function isUsableBasicValue($value): bool
      {
          return $value !== null
              && $value !== ''
              && !(is_string($value) && in_array(strtolower(trim($value)), ['-', '—', 'n/a', 'na'], true));
      }

      private function normalizeFieldKey($key): string
      {
          return preg_replace('/[^a-z0-9]/', '', strtolower((string) $key));
      }
    // Get Chart
    public function getChartKundali(Request $request)
    {
        // Initialize session
        $session = new Session();
     $reqId = $request->id ?? '0';
            $reqUserId = $request->userId ?? '0';
          
        // Create unique session key
        $sessionKey = 'chart_kundali_' . $reqId . '_' . ($reqUserId ?? '0') . '_' . ($request->language ?? 'en') . '_' . ($request->div ?? 'D1') . '_' . ($request->style ?? 'north');
    
        // Check if data exists in session
        // if ($session->has($sessionKey)) {
            
        //     return response()->json($session->get($sessionKey), 200);
        // }
    
        // Fetch kundali data
// Fetch kundali data conditionally
          $kundali = null;
          
          if ($request->id) {
              $kundali = Kundali::where('id', $request->id)->first();
          }
          
        if($reqUserId){
            $intakeForm = DB::table('intakeform')->where('userId', $reqUserId)->latest()->first();
    
            if ($intakeForm &&  $intakeForm->timezone) {
                $kundali = (object) [
                    'birthDate' => $intakeForm->birthDate,
                    'birthTime' => $intakeForm->birthTime,
                    'latitude' => $intakeForm->latitude,
                    'longitude' => $intakeForm->longitude,
                    'timezone' => $intakeForm->timezone,
                ];
            }
        }
       
        if (!$kundali) {
            return response()->json([
                'message' => 'Kundali or Intakeform not found',
                'status' => 404,
            ], 404);
        }
        $coords  = $this->getLatLon($kundali);
        $jyotisham = new JyotishamApiService();
        $dob   = JyotishamApiService::toDdMmYyyy($kundali->birthDate);
        $tob   = JyotishamApiService::toHHMM(Carbon::parse($kundali->birthTime)->format('H:i'));
        $tz    = is_numeric($kundali->timezone) ? (float) $kundali->timezone : 5.5;
        $lang  = $jyotisham->normalizeLanguage($request->language ?? 'en');
        // Supported divs: d1, d2, d3, d4, d6, d7, d8, d9, d10, d12, d16, d20, d24, d27, d30, d40, d45, d60
        $div   = strtolower($request->div ?? 'd1');
        $style = strtolower($request->style ?? 'north'); // north | south | east
        $supportedDivisions = [
            'd1', 'd2', 'd3', 'd4', 'd6', 'd7', 'd8', 'd9', 'd10', 'd12',
            'd16', 'd20', 'd24', 'd27', 'd30', 'd40', 'd45', 'd60', 'sun',
            'moon', 'chalit', 'bhav_chalit_chart', 'transit_chart', 'varshphal_chart',
            'ashtakvarga_chart',
        ];
        if (!in_array($div, $supportedDivisions, true) || !in_array($style, ['north', 'south', 'east'], true)) {
            return response()->json([
                'message' => 'Unsupported chart division or style.',
                'status' => 422,
            ], 422);
        }

        // Fetch chart image from Jyotisham primary (with automatic AstrologyAPI fallback)
        $svgData = $jyotisham->chartImage($dob, $tob, $coords['lat'], $coords['lon'], $tz, $div, $style, $lang);
        if ($svgData === '') {
            $astrologyApi = new AstrologyApiService();
            [$d, $m, $y] = AstrologyApiService::parseDateComponents((string)$kundali->birthDate);
            [$h, $mi]    = AstrologyApiService::parseTimeComponents((string)$kundali->birthTime);
            $svgData = $astrologyApi->chartImage($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $tz, $div, $style);
        }

        if ($svgData === '') {
            return response()->json([
                'message' => 'Chart provider returned an invalid or empty chart.',
                'status' => 502,
            ], 502);
        }

        // Fetch planet details for the chart from Jyotisham primary (with fallback)
        $dob_yyyymmdd = JyotishamApiService::toYyyyMmDd($kundali->birthDate);
        $planetDetails = $jyotisham->planetDetails($dob_yyyymmdd, $tob, $coords['lat'], $coords['lon'], $tz, $lang);
        $planetDetails = JyotishamApiService::normalizePlanetDetails($planetDetails);
        if (($planetDetails['status'] ?? 0) !== 200 || empty($planetDetails['response'])) {
            $astrologyApi = new AstrologyApiService();
            [$d, $m, $y] = AstrologyApiService::parseDateComponents((string)$kundali->birthDate);
            [$h, $mi]    = AstrologyApiService::parseTimeComponents((string)$kundali->birthTime);
            $planetDetails = $astrologyApi->planets($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $tz);
        }

        // Prepare response
        $responseData = [
            'message'      => 'Kundali Report Fetched Successfully',
            'chartDetails' => base64_encode($svgData), // return as base64 for Flutter
            'chartSvg'     => $svgData,                // raw SVG string
            'div'          => $div,
            'style'        => $style,
            'planets'      => $planetDetails['response'] ?? [],
            'status'       => 200,
        ];

        // Store in session
        $session->set($sessionKey, $responseData);

        return response()->json($responseData, 200);
    }
    

    // Get Ashtak Varga And Binastakvarga
    public function getAstakvargaKundali(Request $request)
    {
        // Initialize session
        $session = new Session();
           $reqId = $request->id ?? '0';
            $reqUserId = $request->userId ?? '0';
    
        // Create unique session key
        $sessionKey = 'astakvarga_kundali_' . $reqId . '_' . ($reqUserId ?? '0') . '_' . ($request->language ?? 'en') . '_v3';
    
        // Check if data exists in session
        if ($session->has($sessionKey)) {
            return response()->json($session->get($sessionKey), 200);
        }
    $kundali = null;
    if($request->id){
        $kundali = Kundali::where('id', $request->id)->first();
    }

    if($request->userId){
        $intakeForm = DB::table('intakeform')->where('userId', $request->userId)->latest()->first();

        if ($intakeForm  && $intakeForm->timezone) {
            $kundali = (object) [
                'birthDate' => $intakeForm->birthDate,
                'birthTime' => $intakeForm->birthTime,
                'latitude' => $intakeForm->latitude ?? '',
                'longitude' => $intakeForm->longitude ?? '',
                'timezone' => $intakeForm->timezone,
            ];
        }
    }

    if (!$kundali) {
        return response()->json([
            'message' => 'Kundali or Intakeform not found',
            'status' => 404,
        ], 404);
    }
    
    $coords       = $this->getLatLon($kundali);
    $astrologyApi = new AstrologyApiService();
    $tz           = is_numeric($kundali->timezone) ? (float) $kundali->timezone : 5.5;

    [$d, $m, $y] = AstrologyApiService::parseDateComponents((string)$kundali->birthDate);
    [$h, $mi]    = AstrologyApiService::parseTimeComponents((string)$kundali->birthTime);

    // Ashtakvarga from AstrologyAPI
    $ashtakData = $astrologyApi->sarvashtak($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $tz);
    $jyotisham = new JyotishamApiService();
    $dob       = JyotishamApiService::toDdMmYyyy($kundali->birthDate);
    $tob       = JyotishamApiService::toHHMM(Carbon::parse($kundali->birthTime)->format('H:i'));
    $lang      = $jyotisham->normalizeLanguage($request->language ?? 'en');

    if (($ashtakData['status'] ?? 0) !== 200 || empty($ashtakData['response'])) {
        $ashtakData = $jyotisham->ashtakvarga($dob, $tob, $coords['lat'], $coords['lon'], $tz, $lang);
    }
    $ashtakData = $this->withAshtakvargaTable($ashtakData);

    // The PDF report does not print the second table, so it does not request it.
    $binnashtakData = ['status' => 200, 'response' => (object) []];
    if (($ashtakData['status'] ?? 0) === 200 && !$request->boolean('without_binnashtakvarga')) {
        $binnashtakData['response'] = $this->binnashtakvargaTable(
            $jyotisham->binnashtakvarga($dob, $tob, $coords['lat'], $coords['lon'], $tz, $request->planet ?? 'Sun', $lang)
        );
    }

    if (($ashtakData['status'] ?? 0) !== 200) {
        return response()->json([
            'message' => $ashtakData['error'] ?? 'Failed to fetch Ashtakvarga data.',
            'status'  => 400,
            'error'   => true,
        ], 400);
    }

    // Prepare response
    $responseData = [
        'message'         => 'Kundali Report Fetched Successfully',
        'ashtakvarga'     => $ashtakData,
        'binnashtakvarga' => $binnashtakData,
        'status'          => 200,
    ];

    // Store in session (an incomplete answer is asked for again next time)
    if ((array) $binnashtakData['response'] !== []) {
        $session->set($sessionKey, $responseData);
    }

    return response()->json($responseData, 200);
    }

    /**
     * Adds the planet-by-sign table that the app and website show (ashtakvarga_order / _points / _total)
     * to an AstrologyAPI answer, which only has points by sign. The original fields stay for the PDF report.
     */
    private function withAshtakvargaTable(array $data): array
    {
        $bySign = $data['response']['ashtak_points'] ?? null;
        if (!is_array($bySign) || !empty($data['response']['ashtakvarga_points'])) {
            return $data;
        }
        $signs = ['aries', 'taurus', 'gemini', 'cancer', 'leo', 'virgo', 'libra', 'scorpio', 'sagittarius', 'capricorn', 'aquarius', 'pisces'];
        $bySign = array_change_key_case($bySign);
        if (array_diff($signs, array_keys($bySign))) {
            return $data; // incomplete: do not show wrong zeros
        }
        $planets = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'];
        $data['response']['ashtakvarga_order'] = $planets;
        $data['response']['ashtakvarga_points'] = array_map(
            fn ($planet) => array_map(fn ($sign) => (int) ($bySign[$sign][strtolower($planet)] ?? 0), $signs),
            $planets
        );
        $data['response']['ashtakvarga_total'] = array_map(fn ($sign) => (int) ($bySign[$sign]['total'] ?? 0), $signs);

        return $data;
    }

    /** ['Ascendant' => 12 points, 'Sun' => 12 points, ...]: the names the app reads; the provider sends them in lower case. */
    private function binnashtakvargaTable(array $data)
    {
        $rows = ($data['status'] ?? 0) === 200 && is_array($data['response'] ?? null)
            ? array_change_key_case($data['response'])
            : [];
        $table = [];
        foreach (['Ascendant', 'Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Saturn', 'Venus', 'Total'] as $name) {
            $points = $rows[strtolower($name)] ?? null;
            if (is_array($points) && count($points) === 12) {
                $table[$name] = array_map('intval', array_values($points));
            }
        }

        return $table ?: (object) [];
    }
    

    // Ascendenat Report
    public function getAscendantKundali(Request $request)
    {
        $kundali = $this->resolveKundaliReportInput($request);
        if ($kundali instanceof \Illuminate\Http\JsonResponse) {
            return $kundali;
        }

        $sessionKey = 'ascendant_kundali_v4_' . $this->kundaliCacheId($kundali, $request) . '_' . ($request->language ?? 'en');
        if (Cache::has($sessionKey)) {
            return response()->json(Cache::get($sessionKey), 200);
        }

        $coords    = $this->getLatLon($kundali);
        $tz        = is_numeric($kundali->timezone) ? (float) $kundali->timezone : 5.5;

        // Fetch Ascendant report from Jyotisham primary (with fallback)
        $jyotisham = new JyotishamApiService();
        $dob       = JyotishamApiService::toYyyyMmDd($kundali->birthDate);
        $tob       = JyotishamApiService::toHHMM(Carbon::parse($kundali->birthTime)->format('H:i'));
        $lang      = $jyotisham->normalizeLanguage($request->language ?? 'en');
        $ascendantData = $jyotisham->ascendantReport($dob, $tob, $coords['lat'], $coords['lon'], $tz, $lang);

        if (($ascendantData['status'] ?? 0) !== 200 || empty($ascendantData['response'])) {
            $astrologyApi = new AstrologyApiService();
            [$d, $m, $y] = AstrologyApiService::parseDateComponents((string)$kundali->birthDate);
            [$h, $mi]    = AstrologyApiService::parseTimeComponents((string)$kundali->birthTime);
            $ascendantData = $astrologyApi->ascendantReport($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $tz);
        }

        if (($ascendantData['status'] ?? 0) !== 200) {
            return response()->json([
                'message' => $ascendantData['error'] ?? 'Failed to fetch Ascendant report.',
                'status'  => 400,
                'error'   => true,
            ], 400);
        }

        // Jyotisham returns response as [ { ascendant: "Gemini", ... } ]
        // VedicAstroAPI returned response as { ascendant: "Gemini", ... }
        $ascendantRow = is_array($ascendantData['response'] ?? null) && isset($ascendantData['response'][0])
            ? $ascendantData['response'][0]
            : ($ascendantData['response'] ?? []);

        $normalizedReport = [
            'status'         => 200,
            'response'       => $ascendantRow,
            'list'           => is_array($ascendantData['response'] ?? null) ? $ascendantData['response'] : [$ascendantRow],
            'callsRemaining' => $ascendantData['callsRemaining'] ?? null,
        ];

        // Prepare response providing both Map and List access
        $responseData = array_merge($ascendantRow, [
            'message'         => 'Kundali Report Fetched Successfully',
            'status'          => 200,
            'ascendant'       => $normalizedReport,
            'ascendantReport' => $normalizedReport,
            'recordList'      => $ascendantRow,
            'data'            => $ascendantRow,
            'response'        => $ascendantRow,
        ]);

        Cache::put($sessionKey, $responseData, now()->addHours(6));

        return response()->json($responseData, 200);
    }
    

    // Planet Report
    public function getPlanetKundali(Request $request)
    {
        // Initialize session
        $session = new Session();

        // Create unique session key (include planet for uniqueness)
        $sessionKey = 'planet_kundali_' . ($request->id ?? $request->kundali_id ?? '0') . '_' . ($request->userId ?? '0') . '_' . ($request->language ?? 'en') . '_' . strtolower($request->planet ?? 'all') . '_v2';

        $kundali = $this->resolveKundaliReportInput($request);
        if ($kundali instanceof \Illuminate\Http\JsonResponse) {
            return $kundali;
        }

    $coords    = $this->getLatLon($kundali);
    $jyotisham = new JyotishamApiService();
    $dob       = JyotishamApiService::toYyyyMmDd($kundali->birthDate);
    $tob       = JyotishamApiService::toHHMM(Carbon::parse($kundali->birthTime)->format('H:i'));
    $lang      = $jyotisham->normalizeLanguage($request->language ?? 'en');
    $tz        = is_numeric($kundali->timezone) ? (float) $kundali->timezone : 5.5;

    $planetData = $jyotisham->planetDetails($dob, $tob, $coords['lat'], $coords['lon'], $tz, $lang);
    $planetData = JyotishamApiService::normalizePlanetDetails($planetData);
    $personalChars = $jyotisham->personalCharacteristics($dob, $tob, $coords['lat'], $coords['lon'], $tz, $lang);

    if (($planetData['status'] ?? 0) !== 200 || empty($planetData['response'])) {
        $astrologyApi = new AstrologyApiService();
        [$d, $m, $y] = AstrologyApiService::parseDateComponents((string)$kundali->birthDate);
        [$h, $mi]    = AstrologyApiService::parseTimeComponents((string)$kundali->birthTime);
        $planetData = $astrologyApi->planets($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $tz);
        $personalChars = $astrologyApi->ascendantReport($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $tz);
    }
    if (($personalChars['status'] ?? 0) !== 200) {
        Log::warning('Kundali Planetary personal characteristics request failed', [
            'status' => $personalChars['status'] ?? null,
            'error' => $personalChars['error'] ?? null,
            'kundali_id' => $request->id,
            'user_id' => $request->userId,
        ]);
        $personalChars = [
            'status' => $personalChars['status'] ?? 502,
            'response' => [],
        ];
    }

    if (($planetData['status'] ?? 0) !== 200) {
        return response()->json([
            'message' => $planetData['error'] ?? 'Failed to fetch Planet report.',
            'status'  => 400,
            'error'   => true,
        ], 400);
    }

    // Prepare response
    $planetPayload = $this->providerPayload($planetData);
    $planetaryPositions = $this->planetaryPositions($planetPayload);
    $planetaryBasics = $this->planetaryBasics($planetPayload);

    $responseData = [
        'message'      => 'Kundali Report Fetched Successfully',
        'planetReport' => $planetData,
        'personalChars' => $personalChars,
        'planetaryPositions' => $planetaryPositions,
        'planetaryBasics' => $planetaryBasics,
        'panchangDetails' => is_array($planetPayload['panchang'] ?? null)
            ? $planetPayload['panchang']
            : [],
        'ghatkaChakra' => is_array($planetPayload['ghatka_chakra'] ?? null)
            ? $planetPayload['ghatka_chakra']
            : [],
        'status'       => 200,
    ];

    // Store in session
    $session->set($sessionKey, $responseData);

    return response()->json($responseData, 200);
    }



    // Dasha
    public function getDashaKundali(Request $request)
    {
        $view = $request->route('view') ?? $request->input('view', 'all');
        $dashaViews = [
            'current',
            'specific',
            'full',
            'antardasha',
            'paryantardasha',
            'shookshamadasha',
            'pranadasha',
            'all',
        ];
        if (!in_array($view, $dashaViews, true)) {
            return response()->json([
                'message' => 'Invalid Dasha view.',
                'status' => 422,
                'error' => true,
            ], 422);
        }

        // Support all variations of request parameters sent by mobile clients
        $selectedPlanet = $request->input('planet')
            ?? $request->query('planet')
            ?? $request->input('name')
            ?? $request->query('name')
            ?? $request->input('mahadasha')
            ?? $request->query('mahadasha');

        $selectedParent = $request->input('parentPlanet')
            ?? $request->query('parentPlanet')
            ?? $request->input('parent_planet')
            ?? $request->query('parent_planet')
            ?? $request->input('antardasha')
            ?? $request->query('antardasha');

        $selectedShookshama = $request->input('shookshamadasha')
            ?? $request->query('shookshamadasha')
            ?? $request->input('shookshama')
            ?? $request->query('shookshama')
            ?? $request->input('subPlanet')
            ?? $request->query('subPlanet');

        $kundali = $this->resolveKundaliReportInput($request);
        if ($kundali instanceof \Illuminate\Http\JsonResponse) {
            return $kundali;
        }

        $coords   = $this->getLatLon($kundali);
        $astrologyApi = new AstrologyApiService();
        $timezone = is_numeric($kundali->timezone) ? (float) $kundali->timezone : 5.5;
        [$d, $m, $y] = AstrologyApiService::parseDateComponents((string)$kundali->birthDate);
        [$h, $mi]    = AstrologyApiService::parseTimeComponents((string)$kundali->birthTime);

        $cacheKey = 'kundali_dasha_v3_' . md5(implode('|', [
            $d, $m, $y, $h, $mi,
            $coords['lat'],
            $coords['lon'],
            $timezone,
            $request->language ?? 'en',
        ]));

        $data = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($astrologyApi, $d, $m, $y, $h, $mi, $coords, $timezone) {
            $res = $astrologyApi->majorVdasha($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $timezone);
            if (($res['status'] ?? 0) === 200 && is_array($res['response'])) {
                $periods = [];
                foreach ($res['response'] as $row) {
                    $p = $row['planet'] ?? '';
                    $s = trim((string)($row['start'] ?? ''));
                    $e = trim((string)($row['end'] ?? ''));
                    $periods[] = [
                        'planet'     => $p,
                        'name'       => $p,
                        'dasha'      => $p,
                        'startDate'  => $s,
                        'start_date' => $s,
                        'start'      => $s,
                        'endDate'    => $e,
                        'end_date'   => $e,
                        'end'        => $e,
                    ];
                }
                return [
                    'status'   => 200,
                    'response' => [
                        'mahadasha_periods' => $periods,
                        'periods'           => $periods,
                        'mahadasha'         => array_column($periods, 'planet'),
                    ],
                    'data'     => [
                        'mahadasha_periods' => $periods,
                        'periods'           => $periods,
                        'mahadasha'         => array_column($periods, 'planet'),
                    ],
                ];
            }
            return ['status' => 500, 'error' => 'Failed to fetch Vimshottari Dasha'];
        });

        if (($data['status'] ?? 0) !== 200) {
            Cache::forget($cacheKey); // a retry must be able to succeed

            return response()->json([
                'message' => $data['error'] ?? 'Failed to fetch Vimshottari Dasha.',
                'status'  => 502,
                'error'   => true,
            ], 502);
        }

        $dashaResponse = $data['response'] ?? ($data['data'] ?? []);
        $dashaResponse = is_array($dashaResponse) ? $dashaResponse : [];

        $dashaDetails = [
            'mahadasha' => $this->firstDashaValue($dashaResponse, [
                'mahadasha', 'maha_dasha', 'mahaDasha',
            ]),
            'antardasha' => $this->firstDashaValue($dashaResponse, [
                'antardasha', 'antar_dasha', 'antarDasha',
            ]),
            'paryantardasha' => $this->firstDashaValue($dashaResponse, [
                'paryantardasha', 'paryantar_dasha', 'paryantarDasha',
            ]),
            'shookshamadasa' => $this->firstDashaValue($dashaResponse, [
                'shookshamadasa', 'sookshma_dasha', 'sookshmaDasha',
            ]),
            'pranadasha' => $this->firstDashaValue($dashaResponse, [
                'pranadasha', 'prana_dasha', 'pranaDasha',
            ]),
            'current' => $this->firstDashaValue($dashaResponse, [
                'current', 'current_dasha', 'currentDasha',
            ]),
        ];

        // 1. Level 1: Mahadasha (9 periods)
        $mahadashaPeriods = $this->normalizeDashaPeriods($dashaResponse);
        $currentDasha     = $this->currentDashaPeriod($mahadashaPeriods);

        // Find target Mahadasha
        $targetMahaPlanet = $selectedPlanet;
        if (empty($targetMahaPlanet)) {
            $targetMahaPlanet = $currentDasha['planet'] ?? ($mahadashaPeriods[0]['planet'] ?? null);
        }

        $targetMahaPeriod = null;
        foreach ($mahadashaPeriods as $mp) {
            if (strcasecmp(trim($mp['planet'] ?? ''), trim($targetMahaPlanet ?? '')) === 0) {
                $targetMahaPeriod = $mp;
                break;
            }
        }
        if (!$targetMahaPeriod && !empty($mahadashaPeriods)) {
            $targetMahaPeriod = $mahadashaPeriods[0];
        }

        // 2. Level 2: Antardasha (9 sub-periods)
        $antardashaPeriods = $targetMahaPeriod ? $this->expandSubPeriods($targetMahaPeriod) : [];

        // Find target Antardasha
        $targetAntarPlanet = $selectedParent;
        if (empty($targetAntarPlanet)) {
            $curAntar = $this->currentDashaPeriod($antardashaPeriods);
            $targetAntarPlanet = $curAntar['planet'] ?? ($antardashaPeriods[0]['planet'] ?? null);
        }

        $targetAntarPeriod = null;
        foreach ($antardashaPeriods as $ap) {
            if (strcasecmp(trim($ap['planet'] ?? ''), trim($targetAntarPlanet ?? '')) === 0) {
                $targetAntarPeriod = $ap;
                break;
            }
        }
        if (!$targetAntarPeriod && !empty($antardashaPeriods)) {
            $targetAntarPeriod = $antardashaPeriods[0];
        }

        // 3. Level 3: Paryantardasha (9 sub-periods)
        $paryantardashaPeriods = $targetAntarPeriod ? $this->expandSubPeriods($targetAntarPeriod) : [];

        // Find target Paryantardasha
        $curParyan = $this->currentDashaPeriod($paryantardashaPeriods);
        $targetParyanPeriod = $curParyan ?: ($paryantardashaPeriods[0] ?? null);

        // 4. Level 4: Shookshamadasha (9 sub-periods)
        $shookshamadashaPeriods = $targetParyanPeriod ? $this->expandSubPeriods($targetParyanPeriod) : [];

        // Find target Shookshamadasha for Level 5
        $targetShookshamaPlanet = $selectedShookshama;
        if (empty($targetShookshamaPlanet) && $view === 'pranadasha') {
            // Check if planet or parentPlanet was used to pass the clicked shookshamadasha
            foreach ($shookshamadashaPeriods as $sp) {
                if (
                    strcasecmp(trim($sp['planet'] ?? ''), trim($selectedPlanet ?? '')) === 0 ||
                    strcasecmp(trim($sp['planet'] ?? ''), trim($selectedParent ?? '')) === 0
                ) {
                    $targetShookshamaPlanet = $sp['planet'];
                    break;
                }
            }
        }

        $targetShookshamaPeriod = null;
        if (!empty($targetShookshamaPlanet)) {
            foreach ($shookshamadashaPeriods as $sp) {
                if (strcasecmp(trim($sp['planet'] ?? ''), trim($targetShookshamaPlanet)) === 0) {
                    $targetShookshamaPeriod = $sp;
                    break;
                }
            }
        }
        if (!$targetShookshamaPeriod) {
            $curShook = $this->currentDashaPeriod($shookshamadashaPeriods);
            $targetShookshamaPeriod = $curShook ?: ($shookshamadashaPeriods[0] ?? null);
        }

        // 5. Level 5: Pranadasha (9 sub-periods)
        $pranadashaPeriods = $targetShookshamaPeriod ? $this->expandSubPeriods($targetShookshamaPeriod) : [];

        // Current hierarchy (compact)
        $currentDashaHierarchy = [
            'mahadasha'       => $currentDasha,
            'antardasha'      => $this->currentDashaPeriod($antardashaPeriods),
            'paryantardasha'  => $this->currentDashaPeriod($paryantardashaPeriods),
            'shookshamadasha' => $this->currentDashaPeriod($shookshamadashaPeriods),
            'pranadasha'      => $this->currentDashaPeriod($pranadashaPeriods),
        ];

        // Specific view
        $specificView = $mahadashaPeriods;

        $viewData = [
            'current'         => $currentDashaHierarchy,
            'specific'        => $specificView,
            'antardasha'      => $antardashaPeriods,
            'paryantardasha'  => $paryantardashaPeriods,
            'shookshamadasha' => $shookshamadashaPeriods,
            'pranadasha'      => $pranadashaPeriods,
            'full' => [
                'mahadasha'       => $mahadashaPeriods,
                'antardasha'      => $antardashaPeriods,
                'paryantardasha'  => $paryantardashaPeriods,
                'shookshamadasha' => $shookshamadashaPeriods,
                'pranadasha'      => $pranadashaPeriods,
            ],
        ];

        // Determine target list for the requested view
        $targetList = $viewData[$view] ?? $specificView;

        $response = [
            'message'               => 'Vimshottari Dasha fetched successfully',
            'recordList'            => $kundali,
            'dasha'                 => $data,
            'dashaDetails'          => $dashaDetails,
            'currentMahadasha'      => $dashaDetails['current'] ?: $currentDasha,
            'specificDasha'         => $specificView,
            'mahadashaFull'         => $dashaDetails,
            'dashaPeriods'          => $mahadashaPeriods,
            'currentDasha'          => $currentDasha,
            'dashaHierarchy'        => $targetList,
            'currentDashaHierarchy' => $currentDashaHierarchy,
            'orderDashas'           => $mahadashaPeriods,
            'mahaDasha'             => $mahadashaPeriods,
            'antarDasha'            => $antardashaPeriods,
            'antardasha'            => $antardashaPeriods,
            'paryantarDasha'        => $paryantardashaPeriods,
            'paryantardasha'        => $paryantardashaPeriods,
            'shookshamaDasha'       => $shookshamadashaPeriods,
            'shookshamadasha'       => $shookshamadashaPeriods,
            'pranaDasha'            => $pranadashaPeriods,
            'pranadasha'            => $pranadashaPeriods,
            'views'                 => $viewData,
            'selectedView'          => $targetList,
            'view'                  => $view,
            'availableViews'        => $dashaViews,
            'selectedPlanet'        => $selectedPlanet,
            'selectedParent'        => $selectedParent,
            'response'              => $targetList,
            'status'                => 200,
        ];

        return response()->json($response, 200);
    }

    /**
     * Expand 9 sub-periods on-demand from a parent period using Vimshottari proportions.
     */
    private function expandSubPeriods(array $parentPeriod): array
    {
        $dashaYears = [
            'Ketu' => 7, 'Venus' => 20, 'Sun' => 6, 'Moon' => 10,
            'Mars' => 7, 'Rahu' => 18, 'Jupiter' => 16, 'Saturn' => 19, 'Mercury' => 17
        ];

        $planet = $parentPeriod['planet'] ?? $parentPeriod['name'] ?? null;
        $startStr = $parentPeriod['startDate'] ?? $parentPeriod['start_date'] ?? $parentPeriod['start'] ?? null;
        $endStr = $parentPeriod['endDate'] ?? $parentPeriod['end_date'] ?? $parentPeriod['end'] ?? null;

        if (!$planet || !$startStr || !$endStr) {
            return [];
        }

        try {
            $start = Carbon::parse(str_replace('/', '-', (string) $startStr));
            $end   = Carbon::parse(str_replace('/', '-', (string) $endStr));
        } catch (\Throwable) {
            return [];
        }

        if ($end->lessThanOrEqualTo($start)) {
            return [];
        }

        $sequence = array_keys($dashaYears);
        $canonical = null;
        foreach ($sequence as $known) {
            if (strcasecmp(trim($planet), $known) === 0) {
                $canonical = $known;
                break;
            }
        }
        if (!$canonical) {
            return [];
        }

        $sequenceStart = array_search($canonical, $sequence, true);
        if ($sequenceStart === false) {
            return [];
        }

        $totalSeconds = $start->floatDiffInSeconds($end);
        $cursor = $start->copy();
        $subPeriods = [];

        for ($index = 0; $index < count($sequence); $index++) {
            $subPlanet = $sequence[($sequenceStart + $index) % count($sequence)];
            $duration = $totalSeconds * $dashaYears[$subPlanet] / 120;
            $subEnd = ($index === count($sequence) - 1)
                ? $end->copy()
                : $cursor->copy()->addMicroseconds((int) round($duration * 1000000));

            $sFormatted = $cursor->format('d/m/Y H:i:s');
            $eFormatted = $subEnd->format('d/m/Y H:i:s');

            $subPeriods[] = [
                'planet'          => $subPlanet,
                'name'            => $subPlanet,
                'dasha'           => $subPlanet,
                'startDate'       => $sFormatted,
                'start_date'      => $sFormatted,
                'start'           => $sFormatted,
                'endDate'         => $eFormatted,
                'end_date'        => $eFormatted,
                'end'             => $eFormatted,
                'parentPlanet'    => $canonical,
                'parent_planet'   => $canonical,
                'parentStartDate' => $startStr,
                'parentEndDate'   => $endStr,
            ];

            $cursor = $subEnd;
        }

        return $subPeriods;
    }

    /**
     * Read a Dasha level without changing the provider's response shape.
     */
    private function firstDashaValue(array $source, array $keys): array
    {
        foreach ($keys as $key) {
            if (isset($source[$key]) && is_array($source[$key])) {
                return $source[$key];
            }
        }

        return [];
    }

    /**
     * Normalize the provider's parallel Mahadasha arrays for mobile clients.
     */
    private function normalizeDashaPeriods(array $source): array
    {
        $planets = $this->firstDashaValue($source, ['mahadasha', 'maha_dasha', 'mahaDasha']);
        $ends = $this->firstDashaValue($source, [
            'mahadasha_order',
            'maha_dasha_order',
            'mahaDashaOrder',
            'end_dates',
            'endDates',
        ]);
        $records = $this->firstDashaValue($source, ['periods', 'mahadasha_periods', 'maha_dasha_periods']);

        if ($records !== [] && $this->isAssociativeArray($records)) {
            $records = [$records];
        }

        if ($records !== [] && is_array(reset($records))) {
            return array_values(array_map(function (array $period): array {
                $p = $period['planet'] ?? $period['name'] ?? $period['dasha'] ?? null;
                $s = $period['startDate'] ?? $period['start_date'] ?? $period['from'] ?? null;
                $e = $period['endDate'] ?? $period['end_date'] ?? $period['to'] ?? null;
                return [
                    'planet'     => $p,
                    'name'       => $p,
                    'dasha'      => $p,
                    'startDate'  => $s,
                    'start_date' => $s,
                    'start'      => $s,
                    'endDate'    => $e,
                    'end_date'   => $e,
                    'end'        => $e,
                ];
            }, $records));
        }

        $dashaYears = [
            'Ketu' => 7, 'Venus' => 20, 'Sun' => 6, 'Moon' => 10,
            'Mars' => 7, 'Rahu' => 18, 'Jupiter' => 16, 'Saturn' => 19, 'Mercury' => 17
        ];

        $start = $source['dasha_start_date'] ?? $source['dashaStartDate'] ?? null;
        $planetsList = array_values($planets);
        $periods = [];

        $isBoundaryArray = !empty($ends) && (
            $ends[0] === $start ||
            count($ends) === count($planetsList)
        );

        if ($isBoundaryArray) {
            for ($index = 0; $index < count($planetsList); $index++) {
                $planet = $planetsList[$index];
                $pStart = $ends[$index] ?? $start;
                if (isset($ends[$index + 1])) {
                    $pEnd = $ends[$index + 1];
                } else {
                    $years = $dashaYears[$planet] ?? 10;
                    try {
                        $pEnd = Carbon::parse(str_replace('/', '-', (string)$pStart))->addYears($years)->format('D d M Y');
                    } catch (\Throwable) {
                        $pEnd = $pStart;
                    }
                }
                $periods[] = [
                    'planet'     => is_scalar($planet) ? $planet : null,
                    'name'       => is_scalar($planet) ? $planet : null,
                    'dasha'      => is_scalar($planet) ? $planet : null,
                    'startDate'  => $pStart,
                    'start_date' => $pStart,
                    'start'      => $pStart,
                    'endDate'    => $pEnd,
                    'end_date'   => $pEnd,
                    'end'        => $pEnd,
                ];
            }
            return $periods;
        }

        foreach ($planetsList as $index => $planet) {
            $end = $ends[$index] ?? null;
            $periods[] = [
                'planet'     => is_scalar($planet) ? $planet : null,
                'name'       => is_scalar($planet) ? $planet : null,
                'dasha'      => is_scalar($planet) ? $planet : null,
                'startDate'  => $start,
                'start_date' => $start,
                'start'      => $start,
                'endDate'    => $end,
                'end_date'   => $end,
                'end'        => $end,
            ];
            $start = $end;
        }

        return $periods;
    }

    private function currentDashaPeriod(array $periods): array
    {
        $today = Carbon::today();
        foreach ($periods as $period) {
            if (!$period['startDate'] || !$period['endDate']) {
                continue;
            }

            try {
                if ($today->between(
                    Carbon::parse($period['startDate'])->startOfDay(),
                    Carbon::parse($period['endDate'])->endOfDay()
                )) {
                    return $period;
                }
            } catch (\Throwable $exception) {
                continue;
            }
        }

        return [];
    }

    private function currentDashaHierarchy(array $hierarchy): array
    {
        $current = [];
        foreach (['mahadasha', 'antardasha', 'paryantardasha', 'shookshamadasha', 'pranadasha'] as $level) {
            $current[$level] = $this->currentDashaPeriod($hierarchy[$level] ?? []);
        }

        return $current;
    }

    private function isAssociativeArray(array $value): bool
    {
        return array_keys($value) !== range(0, count($value) - 1);
    }


    // Dosha
    public function getDoshaKundali(Request $request)
    {
        $kundali = $this->resolveKundaliReportInput($request);
        if ($kundali instanceof \Illuminate\Http\JsonResponse) {
            return $kundali;
        }

        $sessionKey = 'dosha_kundali_v5_' . $this->kundaliCacheId($kundali, $request) . '_' . ($request->language ?? 'en');
        if (Cache::has($sessionKey)) {
            return response()->json(Cache::get($sessionKey), 200);
        }

        $coords       = $this->getLatLon($kundali);
        $astrologyApi = new AstrologyApiService();
        $tz           = is_numeric($kundali->timezone) ? (float) $kundali->timezone : 5.5;

        [$d, $m, $y] = AstrologyApiService::parseDateComponents((string)$kundali->birthDate);
        [$h, $mi]    = AstrologyApiService::parseTimeComponents((string)$kundali->birthTime);

        $doshasResult = $astrologyApi->doshas($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $tz);

        $rawManglik    = $doshasResult['mangalDosh'] ?? [];
        $rawKaalsarp   = $doshasResult['kaalsarpDosh'] ?? [];
        $rawPitra      = $doshasResult['pitraDosh'] ?? [];
        $rawPapasamaya = $doshasResult['papasamayaDosh'] ?? [];

        $combined = [
            'status'         => 200,
            'mangalDosh'     => $rawManglik,
            'manglikDosh'    => $rawManglik,
            'kaalsarpDosh'   => $rawKaalsarp,
            'pitraDosh'      => $rawPitra,
            'papasamayaDosh' => $rawPapasamaya,
            'response'       => [
                'mangalDosh'     => $rawManglik,
                'manglikDosh'    => $rawManglik,
                'kaalsarpDosh'   => $rawKaalsarp,
                'pitraDosh'      => $rawPitra,
                'papasamayaDosh' => $rawPapasamaya,
            ],
        ];

        $doshaDetails = $this->formatDoshaDetails($combined);

        $responseData = [
            'message'        => 'Horoscope Dosha fetched successfully',
            'recordList'     => $kundali,
            'dosha'          => $combined,
            'doshaDetails'   => $doshaDetails,
            'mangalDosh'     => $doshaDetails['mangalDosh'],
            'kaalsarpDosh'   => $doshaDetails['kaalsarpDosh'],
            'manglikDosh'    => $doshaDetails['manglikDosh'],
            'pitraDosh'      => $doshaDetails['pitraDosh'],
            'papasamayaDosh' => $doshaDetails['papasamayaDosh'],
            'status'         => 200,
        ];

        // Do not keep a result the provider failed to answer: it would read as "no dosha".
        if (!empty($rawManglik['raw']) && !empty($rawKaalsarp['raw']) && !empty($rawPitra['raw'])) {
            Cache::put($sessionKey, $responseData, now()->addHours(6));
        }

        return response()->json($responseData, 200);
    }

    /**
     * Normalize the provider dosha payload for the mobile Dosh tab.
     *
     * Provider versions use different names for the same fields. Keep the
     * original response available in `dosha`, but expose one stable shape for
     * clients rendering the Mangal, Kaal Sarp, Manglik and Pitra cards.
     */
    private function formatDoshaDetails(array $providerResponse): array
    {
        // Search the complete provider envelope because different API
        // versions place the report under data, response, or result.
        $source = $providerResponse;

        $definitions = [
            'mangalDosh' => [
                'title' => 'Mangal Dosh',
                'keys' => ['mangalDosh', 'mangal_dosh', 'mangalDosha', 'mangal_dosha', 'mangal_dosh_report'],
            ],
            'kaalsarpDosh' => [
                'title' => 'Kaalsarp Dosh',
                'keys' => ['kaalsarpDosh', 'kaalsarp_dosh', 'kaalSarpDosh', 'kaal_sarp_dosha', 'kaalsarpDosha', 'kaal_sarp', 'kaalsarp'],
            ],
            'manglikDosh' => [
                'title' => 'Manglik Dosh',
                'keys' => ['manglikDosh', 'manglik_dosh', 'manglikDosha', 'manglik_dosha', 'manglik'],
            ],
            'pitraDosh' => [
                'title' => 'Pitra Dosh',
                'keys' => ['pitraDosh', 'pitra_dosh', 'pitruDosh', 'pitru_dosha', 'pitraDosha', 'pitru'],
            ],
            'papasamayaDosh' => [
                'title' => 'Pap Samaya Dosh',
                'keys' => ['papasamayaDosh', 'papasamaya_dosh', 'papasamayaDosha', 'papasamaya_dosha', 'papa_samaya', 'papasamaya'],
            ],
        ];

        $details = [];
        foreach ($definitions as $name => $definition) {
            $payload = $this->findDoshaPayload($source, $definition['keys']);
            $details[$name] = [
                'title' => $definition['title'],
                'present' => $this->doshaBoolean($payload, [
                    'is_dosha_present', 'isDoshaPresent', 'dosha_present', 'present', 'is_present',
                ]),
                'percentage' => $this->doshaValue($payload, [
                    'percentage', 'score', 'dosha_percentage', 'doshaPercentage',
                ]),
                'message' => $this->doshaValue($payload, [
                    'bot_response', 'message', 'description', 'recommendation',
                ], ''),
                'analysis' => $this->doshaValue($payload, ['analysis', 'dosha_analysis'], ''),
                'report' => $this->doshaValue($payload, ['report', 'report_text', 'reportText'], ''),
                'effects' => $this->doshaList($payload, ['effects', 'effect']),
                'remedies' => $this->doshaList($payload, ['remedies', 'remedy']),
                'aspects' => $this->doshaList($payload, ['aspects', 'aspect']),
                'raw' => $payload,
            ];
        }

        return $details;
    }

    private function findDoshaPayload(array $source, array $keys): array
    {
        $normalizedKeys = array_map(
            static fn (string $key): string => strtolower((string) preg_replace('/[^a-z0-9]/i', '', $key)),
            $keys
        );

        $search = function (array $value) use (&$search, $normalizedKeys): array {
            foreach ($value as $sourceKey => $child) {
                $normalizedSourceKey = strtolower((string) preg_replace('/[^a-z0-9]/i', '', (string) $sourceKey));
                if (in_array($normalizedSourceKey, $normalizedKeys, true) && is_array($child)) {
                    foreach (['response', 'data', 'result'] as $wrapper) {
                        if (isset($child[$wrapper]) && is_array($child[$wrapper])) {
                            return $child[$wrapper];
                        }
                    }

                    return $child;
                }

                if (is_array($child)) {
                    $nested = $search($child);
                    if ($nested !== []) {
                        return $nested;
                    }
                }
            }

            return [];
        };

        return $search($source);
    }

    private function hasDoshaPayload(array $details): bool
    {
        foreach ($details as $detail) {
            if (!empty($detail['raw']) || $detail['message'] !== '' || $detail['analysis'] !== '' || $detail['report'] !== '') {
                return true;
            }
        }

        return false;
    }

    private function doshaValue(array $payload, array $keys, $default = null)
    {
        foreach ($keys as $key) {
            foreach ($payload as $payloadKey => $value) {
                if (strcasecmp((string) $payloadKey, $key) === 0 && $value !== null && $value !== '') {
                    return $value;
                }
            }
        }

        return $default;
    }

    private function doshaBoolean(array $payload, array $keys): ?bool
    {
        $value = $this->doshaValue($payload, $keys);
        if ($value === null) {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (bool) $value;
        }

        $normalized = strtolower(trim((string) $value));
        if (in_array($normalized, ['true', 'yes', 'present', '1'], true)) {
            return true;
        }
        if (in_array($normalized, ['false', 'no', 'absent', '0'], true)) {
            return false;
        }

        return null;
    }

    private function doshaList(array $payload, array $keys): array
    {
        $value = $this->doshaValue($payload, $keys, []);
        if (is_array($value)) {
            return array_values($value);
        }

        return $value === '' || $value === null ? [] : [(string) $value];
    }

    public function getFriendshipKundali(Request $request)
    {
        $kundali = $this->resolveKundaliReportInput($request);
        if ($kundali instanceof \Illuminate\Http\JsonResponse) {
            return $kundali;
        }

        $coords = $this->getLatLon($kundali);
        $astrologyApi = new AstrologyApiService();
        $tz     = is_numeric($kundali->timezone) ? (float) $kundali->timezone : 5.5;

        [$d, $m, $y] = AstrologyApiService::parseDateComponents((string)$kundali->birthDate);
        [$h, $mi]    = AstrologyApiService::parseTimeComponents((string)$kundali->birthTime);

        $planetsRes = $astrologyApi->planets($d, $m, $y, $h, $mi, (float)$coords['lat'], (float)$coords['lon'], $tz);
        $planets = $planetsRes['response'] ?? [];
        $data = $astrologyApi->calculateFriendship($planets);

        if (($data['status'] ?? 0) !== 200) {
            return response()->json([
                'message' => $data['error'] ?? 'Failed to fetch Friendship analysis.',
                'status' => 502,
                'error' => true,
            ], 502);
        }

        $friendshipResponse = $data['response'] ?? ($data['data'] ?? []);
        $friendshipResponse = is_array($friendshipResponse) ? $friendshipResponse : [];
        $permanentFriendship = is_array($friendshipResponse['permanent_table'] ?? null)
            ? $friendshipResponse['permanent_table']
            : [];
        $temporaryFriendship = is_array($friendshipResponse['temporary_friendship'] ?? null)
            ? $friendshipResponse['temporary_friendship']
            : [];
        $fiveFoldFriendship = is_array($friendshipResponse['five_fold_friendship'] ?? null)
            ? $friendshipResponse['five_fold_friendship']
            : [];

        return response()->json([
            'message' => 'Friendship analysis fetched successfully',
            'recordList' => $kundali,
            'friendship' => $data,
            'friendshipDetails' => [
                'permanent' => $permanentFriendship,
                'temporary' => $temporaryFriendship,
                'fiveFold' => $fiveFoldFriendship,
            ],
            'permanentFriendship' => $permanentFriendship,
            'temporaryFriendship' => $temporaryFriendship,
            'fiveFoldFriendship' => $fiveFoldFriendship,
            'status' => 200,
        ], 200);
    }

    /**
     * Resolve a stored Kundali or intake-form birth details for report endpoints.
     */
    private function resolveKundaliReportInput(Request $request)
    {
        $kundaliId = $request->route('id')
            ?? $request->input('id')
            ?? $request->input('kundali_id')
            ?? $request->input('kundaliId');
        $kundali = $kundaliId ? Kundali::whereKey($kundaliId)->first() : null;

        if ($request->userId) {
            $intakeForm = DB::table('intakeform')
                ->where('userId', $request->userId)
                ->latest()
                ->first();

            if ($intakeForm && $intakeForm->timezone) {
                $kundali = (object) [
                    'birthDate' => $intakeForm->birthDate,
                    'birthTime' => $intakeForm->birthTime,
                    'latitude' => $intakeForm->latitude,
                    'longitude' => $intakeForm->longitude,
                    'timezone' => $intakeForm->timezone,
                ];
            }
        }

        if (!$kundali) {
            return response()->json([
                'message' => 'Kundali or Intakeform not found',
                'status' => 404,
            ], 404);
        }

        return $kundali;
    }
    

    private function getLatLon($kundali)
    {
        $lat = $kundali->latitude ?? null;
        $lon = $kundali->longitude ?? null;

        // If missing, use default location
        if (!$lat || !$lon) {
            $lat = 18.5204;  // Pune latitude
            $lon = 73.8567;  // Pune longitude
        }

        return [
            'lat' => $lat,
            'lon' => $lon
        ];
    }



    public function getGenerateFullKundaliPdf(Request $request)
    {
        $auth = resolveUserAndToken($request);
        $user = $auth['user'];
        $token = $auth['token'];
        // Get user id
        if (!$token) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
        } else {
            $id = $user->id;
        }


        $pdfUrl = KundliReportPdf::where('user_id', $id)
            ->where('astrologer_id', $request->astrologer_id)
            ->value('pdf_url');

        if ($pdfUrl) {
            return response()->json([
                'status' => 200,
                'message' => 'PDF Found',
                'pdf_url' => $pdfUrl
            ]);
        } else {
            return response()->json([
                'status' => 404,
                'message' => 'PDF not found',
                'pdf_url' => null
            ]);
        }
    }


    public function generateFullKundaliPdf(Request $request)
    {
        $reportPrice = 51.00;

        // If the app gives up waiting, still finish: the retry then returns this PDF without a new charge.
        ignore_user_abort(true);
        @set_time_limit(180);

        $lock = null;
        try {
            $auth = resolveUserAndToken($request);
            $user = $auth['user'];
            if (!$auth['token'] || !$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $language = in_array($request->input('language', 'en'), ['en', 'hi'], true)
                ? $request->input('language', 'en')
                : 'en';
            $pdfType = in_array($request->input('pdf_type', 'medium'), ['small', 'medium', 'large'], true)
                ? $request->input('pdf_type', 'medium')
                : 'medium';

            $kundaliId = $request->input('id') ?: $request->input('kundali_id');
            $kundaliQuery = Kundali::query()->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhere('createdBy', $user->id);
            });
            if ($kundaliId) {
                $kundaliQuery->whereKey($kundaliId);
            }
            $kundali = $kundaliQuery->first();

            if (!$kundali) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Kundali not found'
                ]);
            }

            // With a selected Kundali, never send userId: the sections would switch to the
            // birth details of the customer's latest intake form.
            $source = $kundaliId ? ['id' => $kundaliId] : ['userId' => $user->id];
            $source['language'] = $language;

            $birth = $this->resolveKundaliReportInput(new Request($source));
            if ($birth instanceof \Illuminate\Http\JsonResponse) {
                return $birth;
            }

            // Same customer, person, size and language = same report: paid for once, same file.
            $reportKey = substr(hash_hmac('sha256', json_encode([
                (int) $user->id,
                (int) $kundali->id,
                $kundaliId ? [$kundali->name, $kundali->gender, $kundali->birthPlace] : null,
                (string) $birth->birthDate,
                (string) $birth->birthTime,
                (string) $birth->latitude,
                (string) $birth->longitude,
                (string) $birth->timezone,
                $pdfType,
                $language,
            ]), (string) config('app.key')), 0, 40);
            $paymentRef = 'kundali_pdf_' . $kundali->id . '_' . $reportKey;
            $filePath = 'public/storage/uploads/kundali_' . $reportKey . '.pdf';
            $url = url('/' . $filePath);

            // A second tap waits for the first one instead of building and paying twice.
            $lock = Cache::lock('lock_' . $paymentRef, 180);
            try {
                $lock->block(25);
            } catch (\Illuminate\Contracts\Cache\LockTimeoutException $e) {
                $lock = null;

                return response()->json([
                    'status' => 409,
                    'message' => 'Your Kundali PDF is still being prepared. Please try again in a minute. You will not be charged twice.',
                ], 409);
            }

            $alreadyPaid = $this->kundaliPdfPaid($paymentRef);
            if (!$alreadyPaid
                && \App\Services\WalletBalanceService::getBalances((int) $user->id)['wallet_balance'] < $reportPrice
            ) {
                throw new \RuntimeException('Insufficient wallet balance. Please recharge your wallet to purchase this report.');
            }

            if (!$alreadyPaid || \App\Helpers\MediaStorage::ensureLocal($filePath) === null) {
                $data = \App\Services\ProviderRequestCache::run(
                    fn () => $this->collectKundaliPdfData($birth, $source, $language, $pdfType)
                );

                // Never charge for a report without its core content.
                if (empty($data['charts']['D1']['base64'])
                    || empty(data_get($data, 'planet.planetReport.response'))
                    || empty(data_get($data, 'dasha.mahaDasha'))
                ) {
                    Log::error('Kundali PDF not generated: astrology provider data missing', [
                        'kundali_id' => $kundali->id,
                        'has_chart' => !empty($data['charts']['D1']['base64']),
                        'has_planets' => !empty(data_get($data, 'planet.planetReport.response')),
                        'has_dasha' => !empty(data_get($data, 'dasha.mahaDasha')),
                    ]);

                    return response()->json([
                        'status' => 503,
                        'message' => 'The astrology service is not responding right now. You have not been charged. Please try again in a few minutes.',
                    ], 503);
                }

                \App\Helpers\MediaStorage::put(
                    $filePath,
                    \App\Services\KundaliPdfRenderer::render($data)
                );
            }

            if (!$alreadyPaid) {
                try {
                    $this->chargeForKundaliPdf($user, $kundali, $reportPrice, $pdfType, $language, $paymentRef);
                } catch (\Throwable $e) {
                    if (!$this->kundaliPdfPaid($paymentRef)) {
                        \App\Helpers\MediaStorage::delete($filePath);
                    }
                    throw $e;
                }
            }

            KundliReportPdf::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'astrologer_id' => $request->astrologer_id
                ],
                [
                    'kundali_id' => $kundali->id,
                    'pdf_url' => $url
                ]
            );

            return response()->json([
                "status"=>200,
                "message"=>"Kundali PDF generated successfully.",
                "amount"=>$alreadyPaid ? 0 : $reportPrice,
                "already_paid"=>$alreadyPaid,
                "language"=>$language,
                "pdf_type"=>$pdfType,
                "name"=>$kundali->name,
                "pdf_url"=>$url
            ]);

        } catch (\Throwable $e) {
            // Plain RuntimeException carries a message for the customer; database errors must not be shown.
            if (get_class($e) === \RuntimeException::class) {
                return response()->json([
                    "status"=>400,
                    "message"=>$e->getMessage()
                ], 400);
            }

            Log::error('Kundali PDF generation failed', [
                'user_id' => $user->id ?? null,
                'kundali_id' => $request->input('id') ?: $request->input('kundali_id'),
                'language' => $request->input('language', 'en'),
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                "status"=>500,
                "message"=>"Unable to generate the Kundali PDF. Please try again."
            ], 500);
        } finally {
            optional($lock)->release();
        }
    }

    /** Every Kundali PDF the logged-in customer has paid for, newest first. */
    public function myKundaliPdfs(Request $request)
    {
        $user = resolveUserAndToken($request)['user'] ?? null;
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
        }

        $payments = DB::table('wallet_ledger')
            ->where('user_id', $user->id)
            ->where('service_type', 'kundali_pdf')
            ->where('direction', 'debit')
            ->orderByDesc('id')
            ->get(['transaction_ref', 'reference_id', 'description', 'created_at']);
        $names = Kundali::query()
            ->whereIn('id', $payments->pluck('reference_id')->filter()->unique())
            ->pluck('name', 'id');

        $pdfs = [];
        foreach ($payments as $payment) {
            // Payments made before the file name was part of the reference cannot be matched to a file.
            if (!preg_match('/^kundali_pdf_\d+_([0-9a-f]{40}):(?:cb|cust)$/', (string) $payment->transaction_ref, $ref)
                || isset($pdfs[$ref[1]]) // one purchase paid partly with cashback has two rows
            ) {
                continue;
            }
            preg_match('/\((Small|Medium|Large)(?:, (English|Hindi))? - /', (string) $payment->description, $details);

            $pdfs[$ref[1]] = [
                'kundali_id' => (int) $payment->reference_id,
                'name' => $names[$payment->reference_id] ?? null,
                'pdf_type' => isset($details[1]) ? strtolower($details[1]) : null,
                'language' => isset($details[2]) ? ($details[2] === 'Hindi' ? 'hi' : 'en') : null,
                'pdf_url' => url('/public/storage/uploads/kundali_' . $ref[1] . '.pdf'),
                'purchased_at' => $payment->created_at ? Carbon::parse($payment->created_at)->toIso8601String() : null,
            ];
        }

        return response()->json(['status' => 200, 'recordList' => array_values($pdfs)]);
    }

    private function kundaliPdfPaid(string $paymentRef): bool
    {
        return DB::table('wallet_ledger')
            ->whereIn('transaction_ref', [$paymentRef . ':cb', $paymentRef . ':cust'])
            ->exists();
    }

    private function chargeForKundaliPdf($user, $kundali, float $reportPrice, string $pdfType, string $language, string $paymentRef): void
    {
        DB::transaction(function () use ($user, $reportPrice, $kundali, $pdfType, $language, $paymentRef) {
            $debit = \App\Services\WalletBalanceService::debitCashbackFirst(
                (int) $user->id,
                (float) $reportPrice,
                'kundali_pdf',
                (int) $kundali->id,
                'Kundali PDF (' . ucfirst($pdfType) . ', ' . ($language === 'hi' ? 'Hindi' : 'English') . ' - Rs ' . $reportPrice . ')',
                $paymentRef
            );

            if (empty($debit['ok'])) {
                throw new \RuntimeException('Insufficient wallet balance. Please recharge your wallet to purchase this report.');
            }
            if (!empty($debit['duplicate'])) {
                return;
            }

            DB::table('wallettransaction')->insert([
                'userId' => $user->id,
                'amount' => $reportPrice,
                'isCredit' => false,
                'transactionType' => 'Kundali PDF (' . $reportPrice . ')',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    private function collectKundaliPdfData($birth, array $source, string $language, string $pdfType): array
    {
        // Divisional charts based on pdf_type
        $chartDivs = match ($pdfType) {
            'small'  => ['D1', 'D9'],
            'medium' => ['D1', 'D2', 'D3', 'D4', 'D7', 'D9', 'D10', 'D12'],
            'large'  => ['D1', 'D2', 'D3', 'D4', 'D7', 'D9', 'D10', 'D12', 'D16', 'D20', 'D24', 'D27', 'D30', 'D40', 'D45', 'D60'],
        };

        // Load everything the sections below ask for in parallel; they then reuse the responses.
        $this->prefetchKundaliPdfData($birth, $language, $chartDivs);

        $section = fn (string $method, array $extra = []) => $this->{$method}(new Request($source + $extra))->getData(true);

        $basic = $section('getBasicKundali');

        $charts = [];
        foreach ($chartDivs as $div) {
            $chartRes = $section('getChartKundali', ['div' => $div, 'style' => 'north']);
            $charts[$div] = [
                'div'    => $div,
                'base64' => $chartRes['chartDetails'] ?? null,
            ];
        }

        $astak = $section('getAstakvargaKundali', ['without_binnashtakvarga' => true]);
        $ascendant = $section('getAscendantKundali');

        // Three planets for small, all nine for medium/large
        $planetNames = $pdfType === 'small'
            ? ['Sun', 'Moon', 'Mars']
            : ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn', 'Rahu', 'Ketu'];
        $planetReport = $section('getPlanetKundali');
        $planetReports = array_fill_keys($planetNames, $planetReport);

        $dasha = $section('getDashaKundali');
        $dosha = $section('getDoshaKundali');

        // Antardasha sub-periods for each Mahadasha planet in medium/large
        $antardashaByPlanet = [];
        if ($pdfType !== 'small') {
            foreach ($dasha['mahaDasha'] ?? $dasha['dashaPeriods'] ?? [] as $mRow) {
                $mPlanet = $mRow['planet'] ?? null;
                if (!$mPlanet) {
                    continue;
                }
                $antarRes = $section('getDashaKundali', ['view' => 'antardasha', 'planet' => $mPlanet]);
                $antardashaByPlanet[$mPlanet] = $antarRes['antarDasha'] ?? $antarRes['selectedView'] ?? [];
            }
        }

        return [
            'basic'               => $basic,
            'language'            => $language,
            'pdf_type'            => $pdfType,
            'chart'               => $charts['D1']['base64'] ?? null,
            'charts'              => $charts,
            'astakvarga'          => $astak,
            'ascendant'           => $ascendant,
            'planet'              => $planetReport,
            'planetReports'       => $planetReports,
            'dasha'               => $dasha,
            'antardashaByPlanet'  => $antardashaByPlanet,
            'dosha'               => $dosha,
        ];
    }

    /**
     * A request missing here still works, it is just sent one at a time by its section.
     */
    private function prefetchKundaliPdfData($birth, string $language, array $chartDivs): void
    {
        $coords = $this->getLatLon($birth);
        $lat = (float) $coords['lat'];
        $lon = (float) $coords['lon'];
        $tz = is_numeric($birth->timezone) ? (float) $birth->timezone : 5.5;

        $jyotisham = new JyotishamApiService();
        $astrologyApi = new AstrologyApiService();
        $time = JyotishamApiService::toHHMM((string) $birth->birthTime);
        $slashDate = JyotishamApiService::toDdMmYyyy((string) $birth->birthDate);
        $params = [
            'date'      => JyotishamApiService::toYyyyMmDd((string) $birth->birthDate),
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $jyotisham->normalizeLanguage($language),
        ];

        [$day, $month, $year] = AstrologyApiService::parseDateComponents((string) $birth->birthDate);
        [$hour, $min] = AstrologyApiService::parseTimeComponents((string) $birth->birthTime);
        $payload = [
            'day' => $day, 'month' => $month, 'year' => $year, 'hour' => $hour, 'min' => $min,
            'lat' => $lat, 'lon' => $lon, 'tzone' => $tz,
        ];

        $requests = [];
        if ($jyotisham->getApiKey() !== '') {
            foreach (['planet-details', 'ascendant-report', 'personal-characteristics'] as $report) {
                $requests[] = $jyotisham->request('horoscope/' . $report, $params);
            }
            $requests[] = $jyotisham->request('panchang/panchang', ['date' => $slashDate] + $params);
            foreach ($chartDivs as $div) {
                $requests[$div] = $jyotisham->chartRequest($slashDate, $time, $lat, $lon, $tz, $div, 'north', $language);
            }
        }
        if ($astrologyApi->getToken() !== '') {
            foreach (['major_vdasha', 'sarvashtak', 'manglik', 'kalsarpa_details', 'pitra_dosha_report', 'sadhesati_current_status'] as $endpoint) {
                $requests[] = $astrologyApi->request($endpoint, $payload);
            }
        }
        \App\Services\ProviderRequestCache::prefetch($requests);

        // Charts that failed fall back to AstrologyAPI: load those in parallel too.
        $fallbacks = [];
        foreach ($chartDivs as $div) {
            if ($astrologyApi->getToken() !== ''
                && !(isset($requests[$div]) && \App\Services\ProviderRequestCache::succeeded($requests[$div]))
            ) {
                $fallbacks[] = $astrologyApi->request('horo_chart_image/' . $div, $payload + ['chartType' => 'north']);
            }
        }
        \App\Services\ProviderRequestCache::prefetch($fallbacks);
    }

    /** Identifies whose birth details a cached report belongs to. */
    private function kundaliCacheId($kundali, Request $request): string
    {
        return md5(json_encode([
            $kundali->id ?? null,
            isset($kundali->id) ? null : $request->userId,
            (string) $kundali->birthDate,
            (string) $kundali->birthTime,
            (string) $kundali->latitude,
            (string) $kundali->longitude,
            (string) $kundali->timezone,
        ]));
    }


}
