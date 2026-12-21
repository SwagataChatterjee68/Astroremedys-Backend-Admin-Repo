<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\MstControl;
use App\Models\Horoscope;
use DateTime;

define('DATEFORMAT', "(DATE_FORMAT(horoscopeDate,'%Y-%m-%d'))");

class DailyHoroscopeController extends Controller
{
     public function getDailyHoroscope(Request $req)
    {
        try {

            $dt = Carbon::now()->format('Y-m-d');
            $yesterday = Carbon::yesterday()->format('Y-m-d');
            $tomorrow = Carbon::tomorrow()->format('Y-m-d');

            // Fetch Vedika if not exists for today, yesterday, tomorrow
            foreach ([$dt, $yesterday, $tomorrow] as $checkDate) {
                $exists = DB::table('dailyhoroscope')->where('horoscopeDate', $checkDate)->where('horoscopeSignId', $req->horoscopeSignId)->exists();
                if (!$exists) {
                    $this->fetchAndSaveDailyHoroscopeFromVedika($req->horoscopeSignId, $checkDate);
                }
            }

            $mstData = MstControl::query()->get();
            $astroApiCallType = $mstData[0]->astro_api_call_type;

                $now = Carbon::now();
                $currentYear = $now->year;
                $startOfWeekFormatted = $now->copy()->startOfWeek()->format('Y-m-d');

                $signRcd = DB::table('hororscope_signs')->where('id', $req->horoscopeSignId)->get();
                $signName = $signRcd[0]->name;
                $endOfWeekFormatted = $now->copy()->endOfWeek()->format('Y-m-d');

                $startOfYear = new DateTime("$currentYear-01-01");
                $startOfYearFormatted = $startOfYear->format('Y-m-d');
                $endOfYear = new DateTime("$currentYear-12-31");
                $endOfYearFormatted = $endOfYear->format('Y-m-d');

                $langcode=$req->langcode?$req->langcode:'en';




                $todayHoroscope = DB::table('dailyhoroscope as dh')
                    ->join('dailyhoroscopestatics as ds', function ($join) {
                        $join->on('dh.horoscopeSignId', '=', 'ds.horoscopeSignId')
                             ->on('dh.horoscopeDate', '=', 'ds.horoscopeDate');
                    })
                     ->join('hororscope_signs as hs', 'hs.id', '=', 'dh.horoscopeSignId')
                    ->select(
                        'dh.horoscopeSignId',
                        'dh.horoscopeDate',
                          'hs.name as zodiac',
                        'ds.luckyColor',
                        'ds.luckyNumber',
                        'ds.moodday',
                        'dh.category',
                        'dh.description',
                         DB::raw("'" . config('constants.DAILY_HORSCOPE') . "' as type"),
                        DB::raw('REPLACE(ds.lucky_color_code,"#","0xff") as lucky_color_code'),

                        DB::raw("MAX(CASE WHEN dh.category='Love' THEN dh.percentage END) as love"),
                        DB::raw("MAX(CASE WHEN dh.category='Career' THEN dh.percentage END) as career"),
                        DB::raw("MAX(CASE WHEN dh.category='Health' THEN dh.percentage END) as health"),
                        DB::raw("MAX(CASE WHEN dh.category='Money' THEN dh.percentage END) as money"),
                        DB::raw("MAX(CASE WHEN dh.category='Travel' THEN dh.percentage END) as travel")
                    )
                    ->where('dh.horoscopeSignId', $req->horoscopeSignId)
                    ->where('dh.horoscopeDate',$dt)
                     ->where('hs.name', $signName)
                    ->groupBy(
                        'dh.horoscopeSignId',
                        'dh.horoscopeDate',
                        'ds.luckyColor',
                        'hs.name',
                        'ds.luckyNumber',
                        'ds.moodday'
                    )
                    ->orderBy('dh.horoscopeDate', 'DESC')
                    ->get();


                // $todayHoroscope = Horoscope::selectRaw('horoscopes.*, REPLACE(lucky_color_code, "#", "0xff") AS color_code')
                // ->where('zodiac', $signName)
                // ->where('date', $dt)
                // ->where('type', config('constants.DAILY_HORSCOPE'))
                // ->where('langcode', $langcode)
                // ->get();

                // if ($todayHoroscope->isEmpty() && $langcode !== 'en') {
                //     $todayHoroscope = Horoscope::selectRaw('horoscopes.*, REPLACE(lucky_color_code, "#", "0xff") AS color_code')
                //         ->where('zodiac', $signName)
                //         ->where('date', $dt)
                //         ->where('type', config('constants.DAILY_HORSCOPE'))
                //         ->where('langcode', 'en')
                //         ->get();
                // }

              // Fetching weekly horoscope
                // $weeklyHoroScope = Horoscope::selectRaw('horoscopes.*, REPLACE(lucky_color_code, "#", "0xff") AS color_code')
                // ->where('zodiac', $signName)
                // ->where('start_date', '>=', $startOfWeekFormatted)
                // ->where('end_date', '<=', $endOfWeekFormatted)
                // ->where('type', config('constants.WEEKLY_HORSCOPE'))
                // ->where('langcode', $langcode)
                // ->get();


                // if ($weeklyHoroScope->isEmpty() && $langcode !== 'en') {
                // $weeklyHoroScope = Horoscope::selectRaw('horoscopes.*, REPLACE(lucky_color_code, "#", "0xff") AS color_code')
                //     ->where('zodiac', $signName)
                //     ->where('start_date', '>=', $startOfWeekFormatted)
                //     ->where('end_date', '<=', $endOfWeekFormatted)
                //     ->where('type', config('constants.WEEKLY_HORSCOPE'))
                //     ->where('langcode', 'en')
                //     ->get();
                // }

                $weeklyHoroScope = DB::table('dailyhoroscope as dh')
                    ->join('dailyhoroscopestatics as ds', function ($join) {
                        $join->on('dh.horoscopeSignId', '=', 'ds.horoscopeSignId')
                             ->on('dh.horoscopeDate', '=', 'ds.horoscopeDate');
                    })
                    ->join('hororscope_signs as hs', 'hs.id', '=', 'dh.horoscopeSignId')
                    ->leftJoin('horoscope as h', function ($join) {
                        $join->on('h.horoscopeSignId', '=', 'dh.horoscopeSignId')
                             ->where('h.horoscopeType', 'Weekly');
                    })
                    ->select(
                         'dh.horoscopeSignId',
                        'dh.horoscopeDate',
                          'hs.name as zodiac',
                        'ds.luckyColor',
                        'ds.luckyNumber',
                        'ds.moodday',
                        'dh.category',
                        DB::raw('COALESCE(h.description, dh.description) as description'),
                         'h.title',
                        'h.horoscopeType',
                        DB::raw("MIN(dh.horoscopeDate) as start_date"),
                        DB::raw("MAX(dh.horoscopeDate) as end_date"),

                        DB::raw("MAX(ds.luckyColor) as luckyColor"),
                        DB::raw("MAX(ds.luckyNumber) as luckyNumber"),
                        DB::raw("MAX(ds.moodday) as moodday"),

                        DB::raw("'" . config('constants.WEEKLY_HORSCOPE') . "' as type"),
                        DB::raw('REPLACE(MAX(ds.lucky_color_code),"#","0xff") as lucky_color_code'),

                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Love' THEN dh.percentage END)) as love"),
                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Career' THEN dh.percentage END)) as career"),
                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Health' THEN dh.percentage END)) as health"),
                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Money' THEN dh.percentage END)) as money"),
                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Travel' THEN dh.percentage END)) as travel")
                    )
                    ->where('dh.horoscopeSignId', $req->horoscopeSignId)
                    ->whereBetween('dh.horoscopeDate', [$startOfWeekFormatted, $endOfWeekFormatted])
                    ->groupBy(
                        'dh.horoscopeSignId',
                        'hs.name'
                    )
                    ->get();

                if ($weeklyHoroScope->isEmpty()) {
                    $weeklyHoroScope = $this->getStoredHoroscopes(
                        $signName,
                        config('constants.WEEKLY_HORSCOPE'),
                        $startOfWeekFormatted,
                        $endOfWeekFormatted,
                        $langcode
                    );
                }

                $startOfMonthFormatted = $now->copy()->startOfMonth()->format('Y-m-d');
                $endOfMonthFormatted = $now->copy()->endOfMonth()->format('Y-m-d');

                $monthlyHoroScope = DB::table('dailyhoroscope as dh')
                    ->join('dailyhoroscopestatics as ds', function ($join) {
                        $join->on('dh.horoscopeSignId', '=', 'ds.horoscopeSignId')
                             ->on('dh.horoscopeDate', '=', 'ds.horoscopeDate');
                    })
                    ->join('hororscope_signs as hs', 'hs.id', '=', 'dh.horoscopeSignId')
                    ->leftJoin('horoscope as h', function ($join) {
                        $join->on('h.horoscopeSignId', '=', 'dh.horoscopeSignId')
                             ->where('h.horoscopeType', 'Monthly');
                    })
                    ->select(
                         'dh.horoscopeSignId',
                        'dh.horoscopeDate',
                          'hs.name as zodiac',
                        'ds.luckyColor',
                        'ds.luckyNumber',
                        'ds.moodday',
                        'dh.category',
                        DB::raw('COALESCE(h.description, dh.description) as description'),
                         'h.title',
                        'h.horoscopeType',
                        DB::raw("MIN(dh.horoscopeDate) as start_date"),
                        DB::raw("MAX(dh.horoscopeDate) as end_date"),

                        DB::raw("MAX(ds.luckyColor) as luckyColor"),
                        DB::raw("MAX(ds.luckyNumber) as luckyNumber"),
                        DB::raw("MAX(ds.moodday) as moodday"),

                        DB::raw("'" . (config('constants.MONTHLY_HORSCOPE') ?? 'Monthly') . "' as type"),
                        DB::raw('REPLACE(MAX(ds.lucky_color_code),"#","0xff") as lucky_color_code'),

                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Love' THEN dh.percentage END)) as love"),
                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Career' THEN dh.percentage END)) as career"),
                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Health' THEN dh.percentage END)) as health"),
                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Money' THEN dh.percentage END)) as money"),
                        DB::raw("ROUND(AVG(CASE WHEN dh.category='Travel' THEN dh.percentage END)) as travel")
                    )
                    ->where('dh.horoscopeSignId', $req->horoscopeSignId)
                    ->whereBetween('dh.horoscopeDate', [$startOfMonthFormatted, $endOfMonthFormatted])
                    ->groupBy(
                        'dh.horoscopeSignId',
                        'hs.name'
                    )
                    ->get();


                if ($monthlyHoroScope->isEmpty()) {
                    $monthlyHoroScope = $this->getStoredHoroscopes(
                        $signName,
                        config('constants.MONTHLY_HORSCOPE'),
                        $startOfMonthFormatted,
                        $endOfMonthFormatted,
                        $langcode
                    );
                }

                // Prefer generated monthly records when available. The daily table
                // is only a fallback and cannot represent a monthly summary reliably.
                $storedMonthlyHoroScope = $this->getStoredHoroscopes(
                    $signName,
                    config('constants.MONTHLY_HORSCOPE'),
                    $startOfMonthFormatted,
                    $endOfMonthFormatted,
                    $langcode
                );
                if ($storedMonthlyHoroScope->isNotEmpty()) {
                    $monthlyHoroScope = $storedMonthlyHoroScope;
                }

                // // Fetching yearly horoscope
                // $yearlyHoroScope = Horoscope::selectRaw('horoscopes.*, REPLACE(lucky_color_code, "#", "0xff") AS color_code')
                // ->where('zodiac', $signName)
                // ->whereYear('date', date('Y'))
                // ->whereNotNull('month_range')
                // ->where('type', config('constants.YEARLY_HORSCOPE'))
                // ->where('langcode', $langcode)
                // ->get();


                // if ($yearlyHoroScope->isEmpty() && $langcode !== 'en') {
                // $yearlyHoroScope = Horoscope::selectRaw('horoscopes.*, REPLACE(lucky_color_code, "#", "0xff") AS color_code')
                //     ->where('zodiac', $signName)
                //     ->where('start_date', '>=', $startOfYearFormatted)
                //     ->where('end_date', '<=', $endOfYearFormatted)
                //     ->where('type', config('constants.YEARLY_HORSCOPE'))
                //     ->where('langcode', 'en')
                //     ->get();
                // }

                $yearlyHoroScope = DB::table('dailyhoroscope as dh')
                    ->join('dailyhoroscopestatics as ds', function ($join) {
                        $join->on('dh.horoscopeSignId', '=', 'ds.horoscopeSignId')
                             ->on('dh.horoscopeDate', '=', 'ds.horoscopeDate');
                    })
                    ->join('hororscope_signs as hs', 'hs.id', '=', 'dh.horoscopeSignId')
                     ->leftJoin('horoscope as h', function ($join) {
                        $join->on('h.horoscopeSignId', '=', 'dh.horoscopeSignId')
                             ->where('h.horoscopeType', 'Yearly');
                    })
                    ->select(
                         'dh.horoscopeSignId',
                        'dh.horoscopeDate',
                          'hs.name as zodiac',
                        'ds.luckyColor',
                        'ds.luckyNumber',
                        'ds.moodday',
                        'dh.category',
                        DB::raw('COALESCE(h.description, dh.description) as description'),
                         'h.title',
                        'h.horoscopeType',
                        DB::raw("'" . config('constants.YEARLY_HORSCOPE') . "' as type"),
                        DB::raw('REPLACE(ds.lucky_color_code,"#","0xff") as lucky_color_code'),

                        DB::raw("MAX(CASE WHEN dh.category='Love' THEN dh.percentage END) as love"),
                        DB::raw("MAX(CASE WHEN dh.category='Career' THEN dh.percentage END) as career"),
                        DB::raw("MAX(CASE WHEN dh.category='Health' THEN dh.percentage END) as health"),
                        DB::raw("MAX(CASE WHEN dh.category='Money' THEN dh.percentage END) as money"),
                        DB::raw("MAX(CASE WHEN dh.category='Travel' THEN dh.percentage END) as travel")
                    )
                    ->where('dh.horoscopeSignId', $req->horoscopeSignId)
                    ->whereBetween('dh.horoscopeDate', [$startOfYearFormatted, $endOfYearFormatted])
                    ->groupBy(
                        'dh.horoscopeSignId',
                        'dh.horoscopeDate',
                        'hs.name',
                        'ds.luckyColor',
                        'ds.luckyNumber',
                        'ds.moodday'
                    )
                    ->orderBy('dh.horoscopeDate', 'DESC')
                    ->get();


                    if ($yearlyHoroScope->isEmpty()) {
                        $yearlyHoroScope = $this->getStoredHoroscopes(
                            $signName,
                            config('constants.YEARLY_HORSCOPE'),
                            $startOfYearFormatted,
                            $endOfYearFormatted,
                            $langcode
                        );
                    }

                    // Yearly records contain one entry per phase (Jan-Mar, Apr-Jun,
                    // etc.). Keep those entries instead of returning one daily-data
                    // aggregate so clients can render each yearly phase separately.
                    $storedYearlyHoroScope = $this->getStoredHoroscopes(
                        $signName,
                        config('constants.YEARLY_HORSCOPE'),
                        $startOfYearFormatted,
                        $endOfYearFormatted,
                        $langcode
                    );
                    if ($storedYearlyHoroScope->isNotEmpty()) {
                        $yearlyHoroScope = $storedYearlyHoroScope;
                    }

                    $yesterdayHoroscope = DB::table('dailyhoroscope as dh')
                        ->join('dailyhoroscopestatics as ds', function ($join) {
                            $join->on('dh.horoscopeSignId', '=', 'ds.horoscopeSignId')
                                 ->on('dh.horoscopeDate', '=', 'ds.horoscopeDate');
                        })
                        ->join('hororscope_signs as hs', 'hs.id', '=', 'dh.horoscopeSignId')
                        ->select(
                            'dh.horoscopeSignId',
                        'dh.horoscopeDate',
                          'hs.name as zodiac',
                        'ds.luckyColor',
                        'ds.luckyNumber',
                        'ds.moodday',
                        'dh.category',
                        'dh.description',
                            DB::raw("'" . config('constants.DAILY_HORSCOPE') . "' as type"),
                            DB::raw('REPLACE(ds.lucky_color_code,"#","0xff") as lucky_color_code'),

                            DB::raw("MAX(CASE WHEN dh.category='Love' THEN dh.percentage END) as love"),
                            DB::raw("MAX(CASE WHEN dh.category='Career' THEN dh.percentage END) as career"),
                            DB::raw("MAX(CASE WHEN dh.category='Health' THEN dh.percentage END) as health"),
                            DB::raw("MAX(CASE WHEN dh.category='Money' THEN dh.percentage END) as money"),
                            DB::raw("MAX(CASE WHEN dh.category='Travel' THEN dh.percentage END) as travel")
                        )
                        ->where('dh.horoscopeSignId', $req->horoscopeSignId)
                        ->where('dh.horoscopeDate',$yesterday)
                        ->groupBy(
                            'dh.horoscopeSignId',
                            'dh.horoscopeDate',
                            'hs.name',
                            'ds.luckyColor',
                            'ds.luckyNumber',
                            'ds.moodday'
                        )
                        ->get();

                    $tomorrowHoroscope = DB::table('dailyhoroscope as dh')
                        ->join('dailyhoroscopestatics as ds', function ($join) {
                            $join->on('dh.horoscopeSignId', '=', 'ds.horoscopeSignId')
                                 ->on('dh.horoscopeDate', '=', 'ds.horoscopeDate');
                        })
                        ->join('hororscope_signs as hs', 'hs.id', '=', 'dh.horoscopeSignId')
                        ->select(
                            'dh.horoscopeSignId',
                        'dh.horoscopeDate',
                          'hs.name as zodiac',
                        'ds.luckyColor',
                        'ds.luckyNumber',
                        'ds.moodday',
                        'dh.category',
                        'dh.description',
                            DB::raw("'" . config('constants.DAILY_HORSCOPE') . "' as type"),
                            DB::raw('REPLACE(ds.lucky_color_code,"#","0xff") as lucky_color_code'),

                            DB::raw("MAX(CASE WHEN dh.category='Love' THEN dh.percentage END) as love"),
                            DB::raw("MAX(CASE WHEN dh.category='Career' THEN dh.percentage END) as career"),
                            DB::raw("MAX(CASE WHEN dh.category='Health' THEN dh.percentage END) as health"),
                            DB::raw("MAX(CASE WHEN dh.category='Money' THEN dh.percentage END) as money"),
                            DB::raw("MAX(CASE WHEN dh.category='Travel' THEN dh.percentage END) as travel")
                        )
                        ->where('dh.horoscopeSignId', $req->horoscopeSignId)
                        ->where('dh.horoscopeDate',$tomorrow)
                        ->groupBy(
                            'dh.horoscopeSignId',
                            'dh.horoscopeDate',
                            'hs.name',
                            'ds.luckyColor',
                            'ds.luckyNumber',
                            'ds.moodday'
                        )
                        ->get();

                $horo2 = array(
                    'todayHoroscope' => $todayHoroscope,
                    'yeasterDayHoroscope' => $yesterdayHoroscope,
                    'yesterdayHoroscope' => $yesterdayHoroscope,
                    'tomorrowHoroscope' => $tomorrowHoroscope,
                    'weeklyHoroScope' => $weeklyHoroScope,
                    'monthlyHoroScope' => $monthlyHoroScope,
                    'yearlyHoroScope' => $yearlyHoroScope
                );
                return response()->json([
                    "message" => "get daily Horoscope",
                    'astroApiCallType' => $astroApiCallType,
                  // "recordList" => $horo,
                    'vedicList' => $horo2,
                    'status' => 200,
                ], 200);
            // }
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function getHoroscope(Request $req)
    {
        try {

            $horoscope = DB::Table('horoscope')
                ->join('hororscope_signs', 'hororscope_signs.id', '=', 'horoscope.horoscopeSignId');
            if ($req->filterSign) {
                $horoscope = $horoscope->where('horoscope.horoscopeSignId', '=', $req->filterSign);
            } else {
                $horoscope = $horoscope->where("horoscopeSignId", '=', 1);
            }
            if ($req->horoscopeType) {
                error_log($req->horoscopeType);
                $horoscope = $horoscope->where('horoscope.horoscopeType', '=', $req->horoscopeType);
            } else {
                $horoscope = $horoscope->where('horoscope.horoscopeType', '=', 'Weekly');
            }
            error_log($req->filterSign);

            return response()->json([
                "message" => "Get Daily Horoscope Insight Successfully",
                'status' => 200,
                "recordList" => $horoscope->select('horoscope.*')->get(),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function addHoroscopeFeedback(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $data = array(
                'userId' => $id,
                'feedback' => $req->feedback,
                'feedbacktype' => $req->feedbacktype,
            );
            DB::table('horoscopefeedback')->insert($data);
            return response()->json([
                "message" => "Add Feedback Successfully",
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    private function getStoredHoroscopes(
        string $signName,
        int $type,
        string $startDate,
        string $endDate,
        string $langcode
    ) {
        return Horoscope::query()
            ->whereRaw('LOWER(zodiac) = ?', [strtolower($signName)])
            ->where('type', $type)
            ->where(function ($builder) use ($startDate, $endDate) {
                $builder->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate])
                    ->orWhere(function ($range) use ($startDate, $endDate) {
                        $range->where('start_date', '<=', $startDate)
                            ->where('end_date', '>=', $endDate);
                    });
            })
            ->where(function ($builder) use ($langcode) {
                $builder->where('langcode', $langcode)
                    ->orWhere('langcode', 'en')
                    ->orWhereNull('langcode');
            })
            ->selectRaw('horoscopes.*, REPLACE(lucky_color_code, "#", "0xff") AS color_code')
            ->orderByRaw('CASE WHEN langcode = ? THEN 0 ELSE 1 END', [$langcode])
            ->orderByDesc('created_at')
            ->get();
    }

    private function fetchAndSaveDailyHoroscopeFromVedika($horoscopeSignId, $date)
    {
        try {
            $signRcd = DB::table('hororscope_signs')->where('id', $horoscopeSignId)->first();
            if (!$signRcd) return;

            $signName = strtolower($signRcd->slug ?? $signRcd->name);
            $apiKey = DB::table('systemflag')->where('name', 'vedikaAPI')->value('value');
            if (!$apiKey) return;

            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json'
            ])->post("https://api.vedika.io/v2/astrology/horoscope/{$signName}", [
                'latitude' => 28.6139,
                'longitude' => 77.2090
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['data'])) {
                    $vData = $data['data'];

                    // Map common color names to Hex codes
                    $colorMap = [
                        'Indigo' => '#4B0082', 'Scarlet' => '#FF2400', 'Red' => '#FF0000', 'Blue' => '#0000FF',
                        'Green' => '#008000', 'Yellow' => '#FFFF00', 'Orange' => '#FFA500', 'Purple' => '#800080',
                        'Pink' => '#FFC0CB', 'Brown' => '#A52A2A', 'Black' => '#000000', 'White' => '#FFFFFF',
                        'Aqua Green' => '#00FFCC', 'Silver' => '#C0C0C0', 'Gold' => '#FFD700', 'Grey' => '#808080'
                    ];
                    $lColor = $vData['luckyColor'] ?? 'Blue';
                    $hexColor = $colorMap[$lColor] ?? '#0000FF'; // default to blue if unknown

                    DB::table('dailyhoroscopestatics')->insert([
                        'horoscopeSignId' => $horoscopeSignId,
                        'horoscopeDate' => $date,
                        'luckyColor' => $lColor,
                        'lucky_color_code' => $hexColor,
                        'luckyNumber' => $vData['luckyNumber'] ?? 7,
                        'moodday' => $vData['theme'] ?? 'Happy',
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);

                    $longDesc = $vData['summary'] ?? '';
                    if (isset($vData['predictions'])) {
                        foreach ($vData['predictions'] as $pred) {
                            if (isset($pred['text'])) {
                                $longDesc .= " " . $pred['text'];
                            }
                        }
                    }
                    $mainPrediction = trim($longDesc) != '' ? trim($longDesc) : ($vData['prediction'] ?? '');
                    $categories = ['Love' => 'relationship', 'Career' => 'career', 'Health' => 'health', 'Money' => 'finance'];
                    foreach ($categories as $catName => $vKey) {
                        $categoryPrediction = $vData['predictions'][$vKey] ?? [];
                        $score = is_array($categoryPrediction)
                            ? ($categoryPrediction['score'] ?? 70)
                            : 70;
                        $categoryDescription = is_array($categoryPrediction)
                            ? ($categoryPrediction['text']
                                ?? $categoryPrediction['description']
                                ?? $categoryPrediction['prediction']
                                ?? $mainPrediction)
                            : (is_string($categoryPrediction) ? $categoryPrediction : $mainPrediction);

                        DB::table('dailyhoroscope')->insert([
                            'horoscopeSignId' => $horoscopeSignId,
                            'horoscopeDate' => $date,
                            'category' => $catName,
                            'percentage' => $score,
                            'description' => $categoryDescription,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    }
                    $travelPrediction = $vData['predictions']['travel'] ?? [];
                    $travelDescription = is_array($travelPrediction)
                        ? ($travelPrediction['text']
                            ?? $travelPrediction['description']
                            ?? $travelPrediction['prediction']
                            ?? $mainPrediction)
                        : (is_string($travelPrediction) ? $travelPrediction : $mainPrediction);
                    DB::table('dailyhoroscope')->insert([
                        'horoscopeSignId' => $horoscopeSignId,
                        'horoscopeDate' => $date,
                        'category' => 'Travel',
                        'percentage' => 75,
                        'description' => $travelDescription,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Vedika API Daily Horoscope Error: " . $e->getMessage());
        }
    }
}
