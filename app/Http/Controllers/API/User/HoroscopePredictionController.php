<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Services\JyotishamApiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * HoroscopePredictionController
 *
 * Provides daily, weekly, monthly, and yearly horoscope predictions
 * powered by JyotishamAstroAPI (https://www.jyotishamastroapi.com/).
 *
 * API key stored in systemflag table under name "jyotishamAPI".
 * Configure via: Admin → Settings → Horoscope API → JyotishamAstro API Key
 *
 * Languages supported: en, hi, ta, te, ka, ml, be (Bengali), gr (Gujarati), mr
 *
 * Zodiac number mapping:
 *  1=Aries, 2=Taurus, 3=Gemini, 4=Cancer, 5=Leo, 6=Virgo,
 *  7=Libra, 8=Scorpio, 9=Sagittarius, 10=Capricorn, 11=Aquarius, 12=Pisces
 */
class HoroscopePredictionController extends Controller
{
    private JyotishamApiService $jyotisham;

    public function __construct()
    {
        $this->jyotisham = new JyotishamApiService();
    }

    /**
     * Resolve zodiac number from request.
     * Accepts: horoscopeSignId (DB ID), sign (name/slug/number), or user birth date.
     */
    private function resolveZodiacNumber(Request $req): ?int
    {
        // 1. From horoscopeSignId (DB record)
        if ($req->horoscopeSignId) {
            $signRcd = DB::table('hororscope_signs')->where('id', $req->horoscopeSignId)->first();
            if ($signRcd) {
                $nameOrSlug = strtolower($signRcd->slug ?? $signRcd->name ?? '');
                return $this->jyotisham->resolveZodiacNumber($nameOrSlug);
            }
        }

        // 2. From sign param (name, slug, or number)
        if ($req->sign) {
            return $this->jyotisham->resolveZodiacNumber($req->sign);
        }

        // 3. From zodiac param (direct number)
        if ($req->zodiac) {
            return $this->jyotisham->resolveZodiacNumber($req->zodiac);
        }

        // 4. Derive from logged-in user's birth date
        $user = Auth::guard('api')->user();
        if ($user && $user->birthDate) {
            $month = (int) date('n', strtotime($user->birthDate));
            $day   = (int) date('j', strtotime($user->birthDate));
            return $this->getZodiacNumberFromBirth($month, $day);
        }

        return null;
    }

    /**
     * Derive zodiac number from birth month and day.
     */
    private function getZodiacNumberFromBirth(int $month, int $day): int
    {
        if (($month == 3 && $day >= 21) || ($month == 4 && $day <= 19)) return 1;  // Aries
        if (($month == 4 && $day >= 20) || ($month == 5 && $day <= 20)) return 2;  // Taurus
        if (($month == 5 && $day >= 21) || ($month == 6 && $day <= 20)) return 3;  // Gemini
        if (($month == 6 && $day >= 21) || ($month == 7 && $day <= 22)) return 4;  // Cancer
        if (($month == 7 && $day >= 23) || ($month == 8 && $day <= 22)) return 5;  // Leo
        if (($month == 8 && $day >= 23) || ($month == 9 && $day <= 22)) return 6;  // Virgo
        if (($month == 9 && $day >= 23) || ($month == 10 && $day <= 22)) return 7; // Libra
        if (($month == 10 && $day >= 23) || ($month == 11 && $day <= 21)) return 8;// Scorpio
        if (($month == 11 && $day >= 22) || ($month == 12 && $day <= 21)) return 9;// Sagittarius
        if (($month == 12 && $day >= 22) || ($month == 1 && $day <= 19)) return 10;// Capricorn
        if (($month == 1 && $day >= 20) || ($month == 2 && $day <= 18)) return 11; // Aquarius
        return 12; // Pisces
    }

    /**
     * Normalize the API response into a consistent structure.
     */
    private function normalizeResponse(array $response, string $period, int $zodiacNum): array
    {
        $signNames = [
            1 => 'aries', 2 => 'taurus', 3 => 'gemini', 4 => 'cancer',
            5 => 'leo', 6 => 'virgo', 7 => 'libra', 8 => 'scorpio',
            9 => 'sagittarius', 10 => 'capricorn', 11 => 'aquarius', 12 => 'pisces',
        ];

        $res = $response['response'] ?? [];
        $categoryKeys = [
            'love' => 'relationship',
            'finances' => 'finances',
            'finance' => 'finances',
            'status' => 'status',
            'career' => 'career',
            'travel' => 'travel',
            'family' => 'family',
            'friends' => 'friends',
            'health' => 'health',
            'physique' => 'physique',
        ];
        $categories = [];
        $scores = [];

        foreach ($categoryKeys as $apiKey => $category) {
            if (!array_key_exists($apiKey, $res)) {
                continue;
            }

            $value = $res[$apiKey];
            $text = is_array($value)
                ? ($value['text'] ?? $value['description'] ?? $value['prediction'] ?? null)
                : (is_string($value) ? $value : null);
            $score = is_array($value) ? ($value['score'] ?? null) : $value;

            $categories[$category] = [
                'text' => $this->cleanText($text),
                'score' => $score,
            ];
            $scores[$category] = $score;
        }

        // For yearly, the response has phases — extract a summary
        $prediction = '';
        if ($period === 'yearly' && isset($res['phase_1']['prediction'])) {
            $prediction = $res['phase_1']['prediction'];
        } else {
            $prediction = $res['horoscope_data'] ?? $res['prediction'] ?? $res['bot_response'] ?? '';
        }

        $luckyColor = $this->normalizeLuckyValue(
            $res['lucky_color']
                ?? $res['luckyColor']
                ?? $res['lucky_colour']
                ?? $res['luckyColour']
                ?? $res['lucky_colors']
                ?? null
        );
        $luckyNumbers = $this->normalizeLuckyValue(
            $res['lucky_numbers']
                ?? $res['luckyNumbers']
                ?? $res['lucky_number']
                ?? $res['luckyNumber']
                ?? $res['lucky_num']
                ?? null
        );
        if (!$luckyColor || !$luckyNumbers) {
            $fallback = $this->latestLuckyDetails($zodiacNum);
            $luckyColor = $luckyColor ?: $fallback['color'];
            $luckyNumbers = $luckyNumbers ?: $fallback['numbers'];
        }

        $date = $res['date'] ?? $res['week'] ?? $res['month'] ?? $res['year'] ?? null;
        $startDate = $res['start_date'] ?? $res['startDate'] ?? null;
        $endDate = $res['end_date'] ?? $res['endDate'] ?? null;
        $monthLabel = $res['month_name']
            ?? $res['monthName']
            ?? $res['month']
            ?? Carbon::now()->format('F Y');
        $challengingDays = $this->normalizeDays(
            $res['challenging_days']
                ?? $res['challengingDays']
                ?? $res['challenging_day']
                ?? $res['challengingDay']
                ?? $res['challenging']
                ?? $res['difficult_days']
                ?? null
        );
        $standoutDays = $this->normalizeDays(
            $res['standout_days']
                ?? $res['standoutDays']
                ?? $res['standout_day']
                ?? $res['standoutDay']
                ?? $res['standout']
                ?? $res['favorable_days']
                ?? null
        );

        $normalized = [
            'period'         => $period,
            'zodiac_num'     => $zodiacNum,
            'zodiac'         => $signNames[$zodiacNum] ?? '',
            'sign'           => $signNames[$zodiacNum] ?? '',
            'rashi'          => $signNames[$zodiacNum] ?? '',
            'prediction'     => $this->cleanText($prediction),
            'health'         => $this->cleanValue($res['health'] ?? null),
            'career'         => $this->cleanValue($res['career'] ?? null),
            'finance'        => $this->cleanValue($res['finance'] ?? null),
            'relationship'   => $this->cleanValue($res['relationship'] ?? null),
            'family'         => $this->cleanValue($res['family'] ?? null),
            'friends'        => $this->cleanValue($res['friends'] ?? null),
            'travel'         => $this->cleanValue($res['travel'] ?? null),
            'status'         => $this->cleanValue($res['status'] ?? null),
            'physique'       => $this->cleanValue($res['physique'] ?? null),
            'total'          => $res['total'] ?? null,
            'lucky_color'    => $luckyColor,
            'color_code'     => $res['color_code'] ?? $res['lucky_color_code'] ?? null,
            'lucky_numbers'  => $luckyNumbers,
            'lucky_number'   => $luckyNumbers,
            'lucky_stone'    => $res['lucky_stone'] ?? null,
            'date'           => $date,
            'start_date'     => $startDate,
            'end_date'       => $endDate,
            'period_label'   => $period,
            'categories'    => $categories,
            'scores'        => $scores,
            'phases'        => $this->normalizeYearlyPhases($res, $period),
            'month'         => $period === 'monthly' ? $monthLabel : null,
            'challenging_days' => $period === 'monthly' ? $challengingDays : [],
            'standout_days' => $period === 'monthly' ? $standoutDays : [],
            'raw_response'   => $this->cleanValue($res),
            'callsRemaining' => $response['callsRemaining'] ?? null,
        ];

        if ($period === 'yearly') {
            unset(
                $normalized['lucky_color'],
                $normalized['color_code'],
                $normalized['lucky_numbers'],
                $normalized['lucky_number'],
                $normalized['lucky_stone'],
                $normalized['raw_response']
            );
        }

        return $normalized;
    }

    private function normalizeYearlyPhases(array $response, string $period): array
    {
        if ($period !== 'yearly') {
            return [];
        }

        return collect($response)
            ->filter(fn ($value, $key) => str_starts_with((string) $key, 'phase_'))
            ->map(function ($phase) {
                $phase = is_array($phase) ? $phase : [];
                $categories = [];

                foreach ([
                    'status', 'finances', 'finance', 'career', 'travel',
                    'family', 'friends', 'health', 'love', 'relationship',
                    'education', 'physique',
                ] as $key) {
                    if (!array_key_exists($key, $phase)) {
                        continue;
                    }

                    $value = $phase[$key];
                    $category = $key === 'love' ? 'relationship' : ($key === 'finance' ? 'finances' : $key);
                    $categories[$category] = $this->cleanValue($value);
                }

                return [
                    'period' => $phase['period'] ?? $phase['month_range'] ?? null,
                    'score' => $phase['score'] ?? $phase['total_score'] ?? null,
                    'prediction' => $this->cleanText(
                        $phase['prediction'] ?? $phase['description'] ?? ''
                    ),
                    'categories' => $categories,
                ];
            })
            ->values()
            ->all();
    }

    private function normalizeDays($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            return array_values(array_map(
                fn ($day) => (string) $day,
                array_filter($value, fn ($day) => $day !== null && $day !== '')
            ));
        }

        return array_values(array_filter(
            preg_split('/\s*[,|]\s*/', (string) $value),
            fn ($day) => $day !== ''
        ));
    }

    private function cleanText($value): ?string
    {
        if ($value === null || is_array($value)) {
            return null;
        }

        return trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)));
    }

    private function cleanValue($value)
    {
        if (is_array($value)) {
            if (array_key_exists('text', $value)) {
                $value['text'] = $this->cleanText($value['text']);
            }
            if (array_key_exists('description', $value)) {
                $value['description'] = $this->cleanText($value['description']);
            }
            if (array_key_exists('prediction', $value)) {
                $value['prediction'] = $this->cleanText($value['prediction']);
            }
        }

        return is_string($value) ? $this->cleanText($value) : $value;
    }

    private function normalizeLuckyValue($value): ?string
    {
        if (is_array($value)) {
            $value = array_filter(array_map(
                fn ($item) => $this->normalizeLuckyValue($item),
                $value
            ));

            return $value ? implode(', ', $value) : null;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return trim((string) $value);
    }

    private function latestLuckyDetails(int $zodiacNum): array
    {
        $signNames = [
            1 => 'aries', 2 => 'taurus', 3 => 'gemini', 4 => 'cancer',
            5 => 'leo', 6 => 'virgo', 7 => 'libra', 8 => 'scorpio',
            9 => 'sagittarius', 10 => 'capricorn', 11 => 'aquarius', 12 => 'pisces',
        ];
        $sign = $signNames[$zodiacNum] ?? '';
        $signId = DB::table('hororscope_signs')
            ->whereRaw('LOWER(slug) = ?', [$sign])
            ->orWhereRaw('LOWER(name) = ?', [$sign])
            ->value('id');

        $record = $signId
            ? DB::table('dailyhoroscopestatics')
                ->where('horoscopeSignId', $signId)
                ->latest('horoscopeDate')
                ->first()
            : null;

        return [
            'color' => $record->luckyColor ?? null,
            'numbers' => $record->luckyNumber ?? null,
        ];
    }

    /**
     * Core prediction method — resolves sign, checks cache, calls API, returns normalized data.
     */
    private function getPrediction(Request $req, string $period)
    {
        try {
            // 1. Validate API key
            if (empty($this->jyotisham->getApiKey())) {
                return response()->json([
                    'message' => 'JyotishamAstro API key is not configured. Please go to Admin → Settings → Horoscope API → JyotishamAstro API Key.',
                    'status'  => 500,
                    'error'   => true,
                ], 500);
            }

            // 2. Resolve zodiac number
            $zodiacNum = $this->resolveZodiacNumber($req);
            if (!$zodiacNum) {
                return response()->json([
                    'message' => 'Zodiac sign is required. Provide horoscopeSignId, sign (e.g. "aries"), or zodiac number (1-12).',
                    'status'  => 400,
                    'error'   => true,
                ], 400);
            }

            // 3. Check cache
            $lang = $this->jyotisham->normalizeLanguage($req->lang ?? 'en');
            $day = strtolower((string) ($req->day ?? 'today'));
            if ($period === 'daily' && !in_array($day, ['yesterday', 'today', 'tomorrow'], true)) {
                return response()->json([
                    'message' => 'Daily horoscope day must be yesterday, today, or tomorrow.',
                    'status'  => 422,
                    'error'   => true,
                ], 422);
            }

            $cacheDate = match($period) {
                'weekly'  => Carbon::now()->startOfWeek()->format('Y-W'),
                'monthly' => Carbon::now()->format('Y-m'),
                'yearly'  => Carbon::now()->format('Y'),
                default   => Carbon::now()->addDays(match ($day) {
                    'yesterday' => -1,
                    'tomorrow' => 1,
                    default => 0,
                })->format('Y-m-d'),
            };
            $cacheKey = "jyotisham:horoscope:v4:{$period}:{$zodiacNum}:{$lang}:{$cacheDate}";

            if ($cached = Cache::get($cacheKey)) {
                return response()->json([
                    'message' => "Get {$period} Horoscope Successfully",
                    'status'  => 200,
                    'data'    => $cached,
                ], 200);
            }

            // 4. Call JyotishamAstroAPI with correct method
            $response = match($period) {
                'weekly'  => $this->jyotisham->horoscopeWeekly($zodiacNum, $lang),
                'monthly' => $this->jyotisham->horoscopeMonthly($zodiacNum, $lang),
                'yearly'  => $this->jyotisham->horoscopeYearly($zodiacNum, (int) date('Y'), $lang),
                default   => $this->jyotisham->horoscopeDaily($zodiacNum, $day, $lang),
            };

            // 5. Check for errors
            if (isset($response['error'])) {
                return response()->json([
                    'message' => $response['error'],
                    'status'  => $response['status'] ?? 400,
                    'error'   => true,
                ], $response['status'] ?? 400);
            }

            if (($response['status'] ?? 0) !== 200) {
                return response()->json([
                    'message' => 'JyotishamAstroAPI Error: ' . ($response['error'] ?? 'Unknown error'),
                    'status'  => $response['status'] ?? 400,
                    'error'   => true,
                ], $response['status'] ?? 400);
            }

            // 6. Normalize and cache
            $normalized = $this->normalizeResponse($response, $period, $zodiacNum);

            $ttl = match($period) {
                'weekly'  => 7 * 24 * 60,
                'monthly' => 30 * 24 * 60,
                'yearly'  => 365 * 24 * 60,
                default   => 24 * 60,
            };
            Cache::put($cacheKey, $normalized, $ttl);

            return response()->json([
                'message' => "Get {$period} Horoscope Successfully",
                'status'  => 200,
                'data'    => $normalized,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status'  => 500,
                'error'   => true,
            ], 500);
        }
    }

    /**
     * GET /api/user/horoscope/daily
     * Query params: horoscopeSignId OR sign OR zodiac, lang (optional)
     */
    public function daily(Request $req)
    {
        return $this->getPrediction($req, 'daily');
    }

    /**
     * GET /api/user/horoscope/weekly
     */
    public function weekly(Request $req)
    {
        return $this->getPrediction($req, 'weekly');
    }

    /**
     * GET /api/user/horoscope/monthly
     */
    public function monthly(Request $req)
    {
        return $this->getPrediction($req, 'monthly');
    }

    /**
     * GET /api/user/horoscope/yearly
     */
    public function yearly(Request $req)
    {
        return $this->getPrediction($req, 'yearly');
    }
}
