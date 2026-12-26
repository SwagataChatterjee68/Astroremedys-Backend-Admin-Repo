<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * JyotishamApiService
 *
 * Centralized client for the JyotishamAstroAPI (https://www.jyotishamastroapi.com/)
 *
 * API Documentation: https://documenter.getpostman.com/view/22952033/2sA3s4nWfA
 *
 * Authentication : key header
 * HTTP Method    : GET with query params
 * Base URL       : https://api.jyotishamastroapi.com/api
 *
 * API key is stored in the `systemflag` table under the name "jyotishamAPI".
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * VERIFIED ENDPOINT MAP (from live Postman collection)
 * ─────────────────────────────────────────────────────────────────────────────
 * Panchang     : GET /panchang/panchang                (date dd/mm/yyyy, time, latitude, longitude, tz)
 * Choghadiya   : GET /panchang/choghadiya-muhurta      (same params)
 * Hora         : GET /panchang/hora-muhurta            (same params)
 * Horoscope    : GET /prediction/daily                 (zodiac=1-12, day=today|tomorrow, lang)
 *              : GET /prediction/weekly                (zodiac=1-12, lang)
 *              : GET /prediction/monthly               (zodiac=1-12, lang)
 *              : GET /prediction/yearly                (zodiac=1-12, year=2026, lang)
 * Matching     : GET /matching/ashtakoot-astro         (boy_dob, boy_tob, boy_lat, boy_lon, boy_tz, girl_*)
 *              : GET /matching/dashakoot-astro         (same params)
 *              : GET /matching/aggregate-match         (same params)
 *              : GET /matching/papasamaya-match        (same params)
 *              : GET /matching/dasha-sandhi            (same params)
 * Kundali      : GET /horoscope/planet-details         (date yyyy/mm/dd, time, latitude, longitude, tz)
 *              : GET /horoscope/ascendant-report       (same params)
 *              : GET /horoscope/personal-characteristics (same params)
 *              : GET /horoscope/ashtakvarga            (same params)
 *              : GET /horoscope/binnashtakvarga        (same params, planet)
 *              : GET /horoscope/divisonal-chart        (same params, chart)
 * Charts       : GET /chart_image/d1                   (date dd/mm/yyyy, time, latitude, longitude, tz, style, lang)
 *              : GET /chart_image/{div}               e.g. d2,d3,d4,d7,d9,d10...
 *              : GET /chart_image/bhav_chalit_chart    (same params)
 *              : GET /chart_image/transit_chart        (same params)
 * Numerology   : GET /prediction/numerology            (date yyyy/mm/dd, name, lang)
 * Dasha        : GET /dasha/mahadasha                  (date dd/mm/yyyy, time, latitude, longitude, tz, lang)
 * Dosha        : GET /dosha/jatakam_nature             (date dd/mm/yyyy, time, latitude, longitude, tz, lang)
 * Friendship   : GET /extended_horoscope/friendship_table (date dd/mm/yyyy, time, latitude, longitude, tz, lang)
 * ─────────────────────────────────────────────────────────────────────────────
 *
 * IMPORTANT DATE FORMAT NOTES:
 *  - Panchang endpoints  → date format: dd/mm/yyyy
 *  - Horoscope/Kundali   → date format: yyyy/mm/dd  (or dd/mm/yyyy for some)
 *  - Matching endpoints  → date format: dd/mm/yyyy  (boy_dob, girl_dob)
 *  - Chart image         → date format: dd/mm/yyyy
 */
class JyotishamApiService
{
    /**
     * Vimshottari sequence and each planet's Mahadasha duration in years.
     */
    private const DASHA_YEARS = [
        'Ketu' => 7,
        'Venus' => 20,
        'Sun' => 6,
        'Moon' => 10,
        'Mars' => 7,
        'Rahu' => 18,
        'Jupiter' => 16,
        'Saturn' => 19,
        'Mercury' => 17,
    ];

    /**
     * Provider fields whose values are boolean or unavailable.
     *
     * Jyotisham uses "-" for an unavailable boolean value, for example when
     * combustion does not apply to a planet. Unknown values are preserved so
     * clients and monitoring can detect contract drift.
     */
    private const PLANETARY_BOOLEAN_FIELDS = [
        'is_combust',
        'is_retrograde',
    ];

    /**
     * Base URL for JyotishamAstroAPI
     */
    protected string $baseUrl;

    protected int $timeout;

    /**
     * The API key read from systemflag.name = "jyotishamAPI"
     */
    protected string $apiKey;

    /**
     * Zodiac name → number map (1=Aries ... 12=Pisces)
     */
    public array $signNumberMap = [
        'aries'       => 1,
        'taurus'      => 2,
        'gemini'      => 3,
        'cancer'      => 4,
        'leo'         => 5,
        'virgo'       => 6,
        'libra'       => 7,
        'scorpio'     => 8,
        'sagittarius' => 9,
        'capricorn'   => 10,
        'aquarius'    => 11,
        'pisces'      => 12,
        // Hindi names
        'mesh'        => 1,
        'vrishabh'    => 2,
        'mithun'      => 3,
        'kark'        => 4,
        'singh'       => 5,
        'kanya'       => 6,
        'tula'        => 7,
        'vrishchik'   => 8,
        'dhanu'       => 9,
        'makar'       => 10,
        'kumbh'       => 11,
        'meen'        => 12,
    ];

    /**
     * Language map: normalize common language names/codes to Jyotisham codes
     * Supported: en, hi, ta, te, ka, ml, be, gr, mr
     */
    protected array $langMap = [
        'bengali'   => 'be',
        'bn'        => 'be',
        'be'        => 'be',
        'hindi'     => 'hi',
        'hi'        => 'hi',
        'kannada'   => 'ka',
        'kn'        => 'ka',
        'ka'        => 'ka',
        'tamil'     => 'ta',
        'ta'        => 'ta',
        'telugu'    => 'te',
        'te'        => 'te',
        'malayalam' => 'ml',
        'ml'        => 'ml',
        'marathi'   => 'mr',
        'mr'        => 'mr',
        'gujarati'  => 'gr',
        'gu'        => 'gr',
        'gr'        => 'gr',
        'english'   => 'en',
        'en'        => 'en',
    ];

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config(
            'services.jyotisham.base_url',
            'https://api.jyotishamastroapi.com/api'
        ), '/');
        $this->timeout = max(1, (int) config('services.jyotisham.timeout', 3));
        $this->apiKey = (string) (
            config('services.jyotisham.api_key')
            ?: DB::table('systemflag')
                ->where('name', 'jyotishamAPI')
                ->value('value')
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // LOW-LEVEL HTTP HELPER
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Send a GET request to the given JyotishamAstroAPI endpoint path.
     *
     * @param  string  $path    e.g. "panchang/panchang"
     * @param  array   $params  Query parameters (key is added automatically via header)
     * @return array            Decoded JSON response
     */
    public function get(string $path, array $params = []): array
    {
        if (empty($this->apiKey)) {
            Log::error('JyotishamApiService: API key is not configured in systemflag (name=jyotishamAPI).');
            return [
                'status'  => 500,
                'success' => false,
                'error'   => 'JyotishamAstro API key not configured. Please set it in Admin → Settings → Horoscope API → JyotishamAstro API Key.',
            ];
        }

        try {
            $response = ProviderRequestCache::send($this->request($path, $params));

            if (!$response->successful()) {
                Log::warning('JyotishamApiService: non-2xx response', [
                    'path'   => $path,
                    'status' => $response->status(),
                ]);

                return [
                    'status'  => $response->status(),
                    'success' => false,
                    'error'   => 'JyotishamAstroAPI returned status ' . $response->status(),
                ];
            }

            $result = $response->json();

            if (!is_array($result)) {
                Log::warning('JyotishamApiService: malformed JSON response', ['path' => $path]);

                return [
                    'status' => 502,
                    'success' => false,
                    'error' => 'JyotishamAstroAPI returned an invalid response.',
                ];
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('JyotishamApiService: connection error', [
                'path'  => $path,
                'error' => $e->getMessage(),
            ]);

            return [
                'status'  => 500,
                'success' => false,
                'error'   => 'Could not connect to JyotishamAstroAPI.',
            ];
        }
    }

    /**
     * Describe a request so it can be sent now or loaded in parallel (ProviderRequestCache).
     */
    public function request(string $path, array $params): array
    {
        return [
            'method'  => 'get',
            'url'     => "{$this->baseUrl}/{$path}",
            'params'  => $params,
            'headers' => ['key' => $this->apiKey, 'Accept' => 'application/json'],
            'timeout' => $this->timeout,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // UTILITY HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Normalize language code to what JyotishamAstroAPI accepts.
     */
    public function normalizeLanguage(string $lang): string
    {
        return $this->langMap[strtolower($lang)] ?? 'en';
    }

    /**
     * Get API key (for external validation).
     */
    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    /**
     * Normalize Jyotisham planetary boolean fields for the customer API.
     *
     * @param array $planetDetails Complete response from /horoscope/planet-details
     * @return array
     */
    public static function normalizePlanetDetails(array $planetDetails): array
    {
        return self::normalizePlanetaryBooleans($planetDetails);
    }

    private static function normalizePlanetaryBooleans(array $value, string $path = ''): array
    {
        foreach ($value as $key => $item) {
            $itemPath = $path === '' ? (string) $key : "{$path}.{$key}";

            if (is_array($item)) {
                $value[$key] = self::normalizePlanetaryBooleans($item, $itemPath);
                continue;
            }

            if (!in_array((string) $key, self::PLANETARY_BOOLEAN_FIELDS, true)) {
                continue;
            }

            if ($item === '-' || (is_string($item) && trim($item) === '-')) {
                $value[$key] = null;
                continue;
            }

            if ($item === true || $item === false || $item === 1 || $item === 0) {
                $value[$key] = (bool) $item;
                continue;
            }

            if ($item === 'true' || $item === 'false') {
                $value[$key] = $item === 'true';
                continue;
            }

            Log::warning('JyotishamApiService: unexpected planetary boolean value', [
                'field' => $itemPath,
                'type' => get_debug_type($item),
            ]);
        }

        return $value;
    }

    /**
     * Resolve zodiac sign name/slug → zodiac number (1–12).
     *
     * @param  string|int  $sign   Either name ('aries') or number (1)
     * @return int|null
     */
    public function resolveZodiacNumber($sign): ?int
    {
        if (is_numeric($sign) && $sign >= 1 && $sign <= 12) {
            return (int) $sign;
        }
        $slug = strtolower(trim($sign));
        return $this->signNumberMap[$slug] ?? null;
    }

    /**
     * Convert Y-m-d or any date to dd/mm/yyyy (used by Panchang & Chart endpoints).
     */
    public static function toDdMmYyyy(string $date): string
    {
        return date('d/m/Y', strtotime($date));
    }

    /**
     * Convert Y-m-d or any date to yyyy/mm/dd (used by Kundali/Horoscope endpoints).
     */
    public static function toYyyyMmDd(string $date): string
    {
        return date('Y/m/d', strtotime($date));
    }

    /**
     * Convert time string to HH:MM.
     */
    public static function toHHMM(string $time): string
    {
        return date('H:i', strtotime($time));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // HOROSCOPE PREDICTIONS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get daily horoscope.
     *
     * Endpoint: GET /prediction/daily
     * Params  : zodiac (1-12), day (today|tomorrow), lang
     *
     * @param  int     $zodiac  1=Aries, 2=Taurus ... 12=Pisces
     * @param  string  $day     today|tomorrow
     * @param  string  $lang
     * @return array
     */
    public function horoscopeDaily(int $zodiac, string $day = 'today', string $lang = 'en'): array
    {
        return $this->get('prediction/daily', [
            'zodiac' => $zodiac,
            'day'    => $day,
            'lang'   => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get weekly horoscope.
     *
     * Endpoint: GET /prediction/weekly
     * Params  : zodiac (1-12), lang
     */
    public function horoscopeWeekly(int $zodiac, string $lang = 'en'): array
    {
        return $this->get('prediction/weekly', [
            'zodiac' => $zodiac,
            'lang'   => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get monthly horoscope.
     *
     * Endpoint: GET /prediction/monthly
     * Params  : zodiac (1-12), lang
     */
    public function horoscopeMonthly(int $zodiac, string $lang = 'en'): array
    {
        return $this->get('prediction/monthly', [
            'zodiac' => $zodiac,
            'lang'   => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get yearly horoscope.
     *
     * Endpoint: GET /prediction/yearly
     * Params  : zodiac (1-12), year (e.g. 2026), lang
     */
    public function horoscopeYearly(int $zodiac, int $year = 0, string $lang = 'en'): array
    {
        return $this->get('prediction/yearly', [
            'zodiac' => $zodiac,
            'year'   => $year ?: (int) date('Y'),
            'lang'   => $this->normalizeLanguage($lang),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PANCHANG
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get complete Panchang.
     *
     * Endpoint: GET /panchang/panchang
     * Date format: dd/mm/yyyy
     *
     * @param  string  $date       dd/mm/yyyy
     * @param  string  $time       HH:MM
     * @param  float   $latitude
     * @param  float   $longitude
     * @param  float   $tz         e.g. 5.5
     * @param  string  $lang
     * @return array
     */
    public function panchang(string $date, string $time, float $latitude, float $longitude, float $tz = 5.5, string $lang = 'en'): array
    {
        return $this->get('panchang/panchang', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get Choghadiya Muhurta.
     *
     * Endpoint: GET /panchang/choghadiya-muhurta
     */
    public function choghadiya(string $date, string $time, float $latitude, float $longitude, float $tz = 5.5, string $lang = 'en'): array
    {
        return $this->get('panchang/choghadiya-muhurta', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get Hora Muhurta.
     *
     * Endpoint: GET /panchang/hora-muhurta
     */
    public function hora(string $date, string $time, float $latitude, float $longitude, float $tz = 5.5, string $lang = 'en'): array
    {
        return $this->get('panchang/hora-muhurta', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // KUNDALI (BIRTH CHART)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get planet details for Kundali.
     *
     * Endpoint: GET /horoscope/planet-details
     * Date format: yyyy/mm/dd
     *
     * @param  string  $date       yyyy/mm/dd  (use toYyyyMmDd() helper)
     * @param  string  $time       HH:MM
     * @param  float   $lat
     * @param  float   $lon
     * @param  float   $tz
     * @param  string  $lang
     * @return array
     */
    public function planetDetails(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $lang = 'en'): array
    {
        $res = $this->get('horoscope/planet-details', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        try {
            $astroApi = new AstrologyApiService();
            [$d, $m, $y] = self::parseDate($date);
            [$h, $mi]    = self::parseTime($time);
            $planets = $astroApi->planets($d, $m, $y, $h, $mi, $lat, $lon, $tz);
            if (($planets['status'] ?? 0) === 200 && !empty($planets['response'])) {
                return $planets;
            }
        } catch (\Throwable $e) {
            Log::warning('JyotishamApiService fallback planetDetails error: ' . $e->getMessage());
        }

        return $res;
    }

    /**
     * Get ascendant report.
     *
     * Endpoint: GET /horoscope/ascendant-report
     * Date format: yyyy/mm/dd
     */
    public function ascendantReport(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $lang = 'en'): array
    {
        $res = $this->get('horoscope/ascendant-report', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        try {
            $astroApi = new AstrologyApiService();
            [$d, $m, $y] = self::parseDate($date);
            [$h, $mi]    = self::parseTime($time);
            $asc = $astroApi->ascendantReport($d, $m, $y, $h, $mi, $lat, $lon, $tz);
            if (($asc['status'] ?? 0) === 200 && !empty($asc['response'])) {
                return $asc;
            }
        } catch (\Throwable $e) {
            Log::warning('JyotishamApiService fallback ascendantReport error: ' . $e->getMessage());
        }

        return $res;
    }

    /**
     * Get personal characteristics.
     *
     * Endpoint: GET /horoscope/personal-characteristics
     * Date format: yyyy/mm/dd
     */
    public function personalCharacteristics(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $lang = 'en'): array
    {
        return $this->get('horoscope/personal-characteristics', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get the provider's complete Kundali basics.
     *
     * Endpoint: GET /extended_horoscope/extended_kundali
     * Date format: yyyy/mm/dd
     */
    public function extendedKundali(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $lang = 'en'): array
    {
        return $this->get('extended_horoscope/extended_kundali', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get Ashtakvarga.
     *
     * Endpoint: GET /horoscope/ashtakvarga
     * Date format: dd/mm/yyyy
     */
    public function ashtakvarga(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $lang = 'en'): array
    {
        $res = $this->get('horoscope/ashtakvarga', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        try {
            $astroApi = new AstrologyApiService();
            [$d, $m, $y] = self::parseDate($date);
            [$h, $mi]    = self::parseTime($time);
            $ashtak = $astroApi->sarvashtak($d, $m, $y, $h, $mi, $lat, $lon, $tz);
            if (($ashtak['status'] ?? 0) === 200 && !empty($ashtak['response'])) {
                return $ashtak;
            }
        } catch (\Throwable $e) {
            Log::warning('JyotishamApiService fallback ashtakvarga error: ' . $e->getMessage());
        }

        return $res;
    }

    /**
     * Get Binnashtakvarga (for a specific planet).
     *
     * Endpoint: GET /horoscope/binnashtakvarga
     * Date format: dd/mm/yyyy
     *
     * @param  string  $planet   e.g. "Sun", "Moon", "Mars"...
     */
    public function binnashtakvarga(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $planet = 'Sun', string $lang = 'en'): array
    {
        return $this->get('horoscope/binnashtakvarga', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'planet'    => $planet,
            'lang'      => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get Kundali chart image (SVG/PNG).
     *
     * Endpoint: GET /chart_image/{div}
     * Date format: dd/mm/yyyy
     * Styles: north, south, east
     * Divs: d1, d2, d3, d4, d6, d7, d8, d9, d10, d12, d16, d20, d24, d27,
     *       d30, d40, d45, d60, sun, moon, bhav_chalit_chart, transit_chart,
     *       varshphal_chart, ashtakvarga_chart
     *
     * @param  string  $date    dd/mm/yyyy
     * @param  string  $time    HH:MM
     * @param  float   $lat
     * @param  float   $lon
     * @param  float   $tz
     * @param  string  $div     Chart division e.g. d1, d9
     * @param  string  $style   north|south|east
     * @param  string  $lang
     * @return string           Raw SVG/image content
     */
    public function chartImage(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $div = 'd1', string $style = 'north', string $lang = 'en'): string
    {
        if (empty($this->apiKey)) {
            return '';
        }

        $div = strtolower($div);
        $allowedDivisions = [
            'd1', 'd2', 'd3', 'd4', 'd6', 'd7', 'd8', 'd9', 'd10', 'd12',
            'd16', 'd20', 'd24', 'd27', 'd30', 'd40', 'd45', 'd60', 'sun',
            'moon', 'bhav_chalit_chart', 'transit_chart', 'varshphal_chart',
            'ashtakvarga_chart',
        ];
        if (!in_array($div, $allowedDivisions, true)) {
            return '';
        }

        $style = strtolower($style);
        if (!in_array($style, ['north', 'south', 'east'], true)) {
            return '';
        }

        try {
            $response = ProviderRequestCache::send($this->chartRequest($date, $time, $lat, $lon, $tz, $div, $style, $lang));

            if ($response->successful()) {
                $svg = $this->normalizeChartImage($response->body());
                if (!empty($svg)) {
                    return $svg;
                }
            }
        } catch (\Exception $e) {
            Log::warning('JyotishamApiService: chartImage error/timeout: ' . $e->getMessage());
        }

        // Seamless fallback to AstrologyAPI
        try {
            $astroApi = new AstrologyApiService();
            [$d, $m, $y] = self::parseDate($date);
            [$h, $mi]    = self::parseTime($time);
            return $astroApi->chartImage($d, $m, $y, $h, $mi, $lat, $lon, $tz, $div, $style);
        } catch (\Throwable $e) {
            Log::error('JyotishamApiService fallback chartImage error: ' . $e->getMessage());
            return '';
        }
    }

    public function chartRequest(string $date, string $time, float $lat, float $lon, float $tz, string $div, string $style, string $lang): array
    {
        $request = $this->request('chart_image/' . strtolower($div), [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'style'     => $style,
            'lang'      => $this->normalizeLanguage($lang),
        ]);
        unset($request['headers']['Accept']); // charts are SVG, not JSON

        return $request;
    }

    /**
     * Normalize provider responses to a raw SVG document.
     *
     * The chart endpoint can return an SVG directly, a JSON-encoded string,
     * or a base64/data URI wrapper depending on the provider response headers.
     */
    private function normalizeChartImage(string $body): string
    {
        $body = trim($body);
        $body = preg_replace('/^\xEF\xBB\xBF/', '', $body) ?? $body;

        $decodedJson = json_decode($body, true);
        if (is_string($decodedJson)) {
            $body = trim($decodedJson);
        } elseif (is_array($decodedJson)) {
            foreach (['svg', 'chartSvg', 'chartDetails', 'data', 'content'] as $key) {
                if (isset($decodedJson[$key]) && is_string($decodedJson[$key])) {
                    $body = trim($decodedJson[$key]);
                    break;
                }
            }
        }

        $body = preg_replace('/^```(?:svg|xml)?\s*|\s*```$/i', '', $body) ?? $body;
        if (str_starts_with($body, 'data:image/svg+xml;base64,')) {
            $body = base64_decode(substr($body, 26), true) ?: '';
        } elseif (!str_contains($body, '<svg')) {
            $decodedBase64 = base64_decode($body, true);
            if ($decodedBase64 !== false && str_contains($decodedBase64, '<svg')) {
                $body = $decodedBase64;
            }
        }

        $start = stripos($body, '<svg');
        $end = strripos($body, '</svg>');
        if ($start === false || $end === false || $end < $start) {
            Log::warning('JyotishamApiService: chart response is not valid SVG.');
            return '';
        }

        return trim(substr($body, $start, $end + strlen('</svg>') - $start));
    }

    // ─────────────────────────────────────────────────────────────────────────
    // KUNDALI MATCHING (COMPATIBILITY)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get Ashtakoot matching (8-guna Milan, 36 points).
     *
     * Endpoint: GET /matching/ashtakoot-astro
     * Date format: dd/mm/yyyy
     *
     * @param  string  $boyDob   dd/mm/yyyy
     * @param  string  $boyTob   HH:MM
     * @param  float   $boyLat
     * @param  float   $boyLon
     * @param  float   $boyTz
     * @param  string  $girlDob  dd/mm/yyyy
     * @param  string  $girlTob  HH:MM
     * @param  float   $girlLat
     * @param  float   $girlLon
     * @param  float   $girlTz
     * @param  string  $lang
     * @return array
     */
    public function ashtakootMatch(
        string $boyDob,  string $boyTob,  float $boyLat,  float $boyLon,  float $boyTz,
        string $girlDob, string $girlTob, float $girlLat, float $girlLon, float $girlTz,
        string $lang = 'en'
    ): array {
        $res = $this->get('matching/ashtakoot-astro', [
            'boy_dob'  => $boyDob,
            'boy_tob'  => $boyTob,
            'boy_lat'  => $boyLat,
            'boy_lon'  => $boyLon,
            'boy_tz'   => $boyTz,
            'girl_dob' => $girlDob,
            'girl_tob' => $girlTob,
            'girl_lat' => $girlLat,
            'girl_lon' => $girlLon,
            'girl_tz'  => $girlTz,
            'lang'     => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        return $this->fallbackAstrologyApiAshtakoot($boyDob, $boyTob, $boyLat, $boyLon, $boyTz, $girlDob, $girlTob, $girlLat, $girlLon, $girlTz);
    }

    /**
     * Get Dashakoot matching.
     *
     * Endpoint: GET /matching/dashakoot-astro
     */
    public function dashakootMatch(
        string $boyDob,  string $boyTob,  float $boyLat,  float $boyLon,  float $boyTz,
        string $girlDob, string $girlTob, float $girlLat, float $girlLon, float $girlTz,
        string $lang = 'en'
    ): array {
        $res = $this->get('matching/dashakoot-astro', [
            'boy_dob'  => $boyDob,
            'boy_tob'  => $boyTob,
            'boy_lat'  => $boyLat,
            'boy_lon'  => $boyLon,
            'boy_tz'   => $boyTz,
            'girl_dob' => $girlDob,
            'girl_tob' => $girlTob,
            'girl_lat' => $girlLat,
            'girl_lon' => $girlLon,
            'girl_tz'  => $girlTz,
            'lang'     => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        return $this->fallbackAstrologyApiDashakoot($boyDob, $boyTob, $boyLat, $boyLon, $boyTz, $girlDob, $girlTob, $girlLat, $girlLon, $girlTz);
    }

    /**
     * Get aggregate compatibility match.
     *
     * Endpoint: GET /matching/aggregate-match
     */
    public function aggregateMatch(
        string $boyDob,  string $boyTob,  float $boyLat,  float $boyLon,  float $boyTz,
        string $girlDob, string $girlTob, float $girlLat, float $girlLon, float $girlTz,
        string $lang = 'en'
    ): array {
        $res = $this->get('matching/aggregate-match', [
            'boy_dob'  => $boyDob,
            'boy_tob'  => $boyTob,
            'boy_lat'  => $boyLat,
            'boy_lon'  => $boyLon,
            'boy_tz'   => $boyTz,
            'girl_dob' => $girlDob,
            'girl_tob' => $girlTob,
            'girl_lat' => $girlLat,
            'girl_lon' => $girlLon,
            'girl_tz'  => $girlTz,
            'lang'     => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        $ashta = $this->ashtakootMatch($boyDob, $boyTob, $boyLat, $boyLon, $boyTz, $girlDob, $girlTob, $girlLat, $girlLon, $girlTz, $lang);
        $score = $ashta['response']['score'] ?? 18;
        $pct = round(($score / 36) * 100);
        return [
            'status'   => 200,
            'response' => [
                'score'              => $pct,
                'description'        => "Aggregate match score: {$pct}%. " . ($ashta['response']['description'] ?? ''),
                'mangaldosh_points' => ['boy' => 0, 'girl' => 0],
                'pitradosh_points'  => ['boy' => 0, 'girl' => 0],
            ],
        ];
    }

    /**
     * Get Papasamaya (Dosha) check for matching.
     *
     * Endpoint: GET /matching/papasamaya-match
     */
    public function papasamayaMatch(
        string $boyDob,  string $boyTob,  float $boyLat,  float $boyLon,  float $boyTz,
        string $girlDob, string $girlTob, float $girlLat, float $girlLon, float $girlTz,
        string $lang = 'en'
    ): array {
        $res = $this->get('matching/papasamaya-match', [
            'boy_dob'  => $boyDob,
            'boy_tob'  => $boyTob,
            'boy_lat'  => $boyLat,
            'boy_lon'  => $boyLon,
            'boy_tz'   => $boyTz,
            'girl_dob' => $girlDob,
            'girl_tob' => $girlTob,
            'girl_lat' => $girlLat,
            'girl_lon' => $girlLon,
            'girl_tz'  => $girlTz,
            'lang'     => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        return $this->fallbackAstrologyApiManglikMatch($boyDob, $boyTob, $boyLat, $boyLon, $boyTz, $girlDob, $girlTob, $girlLat, $girlLon, $girlTz);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // NUMEROLOGY
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Get numerology report.
     *
     * Endpoint: GET /prediction/numerology
     * Date format: yyyy/mm/dd
     *
     * @param  string  $date   yyyy/mm/dd  (use toYyyyMmDd() helper)
     * @param  string  $name   Full name
     * @param  string  $lang
     * @return array
     */
    public function numerology(string $date, string $name, string $lang = 'en'): array
    {
        return $this->get('prediction/numerology', [
            'date' => $date,
            'name' => $name,
            'lang' => $this->normalizeLanguage($lang),
        ]);
    }

    /**
     * Get the Vimshottari Mahadasha timeline.
     *
     * Endpoint: GET /dasha/mahadasha
     * Date format: dd/mm/yyyy
     */
    public function mahadasha(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $lang = 'en'): array
    {
        $res = $this->get('dasha/mahadasha', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        try {
            $astroApi = new AstrologyApiService();
            [$d, $m, $y] = self::parseDate($date);
            [$h, $mi]    = self::parseTime($time);
            $vdasha = $astroApi->majorVdasha($d, $m, $y, $h, $mi, $lat, $lon, $tz);
            if (($vdasha['status'] ?? 0) === 200 && !empty($vdasha['response'])) {
                return $vdasha;
            }
        } catch (\Throwable $e) {
            Log::warning('JyotishamApiService fallback mahadasha error: ' . $e->getMessage());
        }

        return $res;
    }

    /**
     * Build the nested Mahadasha through Pranadasha timeline.
     *
     * A provider response commonly contains only the Mahadasha timeline.
     * Each lower level is calculated from its parent interval using the
     * Vimshottari proportion (planet years / 120), so clients can drill into
     * the same selected period without making additional provider requests.
     */
    public static function buildDashaHierarchy(array $mahadashaPeriods): array
    {
        $hierarchy = [];
        $levels = [
            'mahadasha' => 0,
            'antardasha' => 1,
            'paryantardasha' => 2,
            'shookshamadasha' => 3,
            'pranadasha' => 4,
        ];

        foreach ($levels as $name => $depth) {
            $hierarchy[$name] = self::expandDashaPeriods(
                $depth === 0 ? $mahadashaPeriods : ($hierarchy[self::parentDashaLevel($name)] ?? []),
                $depth
            );
        }

        return $hierarchy;
    }

    private static function parentDashaLevel(string $level): string
    {
        return [
            'antardasha' => 'mahadasha',
            'paryantardasha' => 'antardasha',
            'shookshamadasha' => 'paryantardasha',
            'pranadasha' => 'shookshamadasha',
        ][$level];
    }

    private static function expandDashaPeriods(array $parents, int $depth): array
    {
        if ($depth === 0) {
            return array_values(array_map(static function (array $period): array {
                return [
                    'planet' => $period['planet'] ?? null,
                    'startDate' => $period['startDate'] ?? null,
                    'endDate' => $period['endDate'] ?? null,
                ];
            }, $parents));
        }

        $expanded = [];
        foreach ($parents as $parent) {
            $planet = self::canonicalPlanet($parent['planet'] ?? null);
            $start = self::parseDashaDate($parent['startDate'] ?? null);
            $end = self::parseDashaDate($parent['endDate'] ?? null);
            if (!$planet || !$start || !$end || $end->lessThanOrEqualTo($start)) {
                continue;
            }

            $sequence = self::dashaSequence();
            $sequenceStart = array_search($planet, $sequence, true);
            if ($sequenceStart === false) {
                continue;
            }

            $totalSeconds = $start->floatDiffInSeconds($end);
            $cursor = $start->copy();
            for ($index = 0; $index < count($sequence); $index++) {
                $subPlanet = $sequence[($sequenceStart + $index) % count($sequence)];
                $duration = $totalSeconds * self::DASHA_YEARS[$subPlanet] / 120;
                $subEnd = $index === count($sequence) - 1
                    ? $end->copy()
                    : $cursor->copy()->addMicroseconds((int) round($duration * 1000000));

                $expanded[] = [
                    'planet' => $subPlanet,
                    'startDate' => self::formatDashaDate($cursor),
                    'endDate' => self::formatDashaDate($subEnd),
                    'parentPlanet' => $planet,
                    'parentStartDate' => $parent['startDate'] ?? null,
                    'parentEndDate' => $parent['endDate'] ?? null,
                ];
                $cursor = $subEnd;
            }
        }

        return $expanded;
    }

    private static function dashaSequence(): array
    {
        return array_keys(self::DASHA_YEARS);
    }

    private static function canonicalPlanet($planet): ?string
    {
        if (!is_string($planet)) {
            return null;
        }

        foreach (self::dashaSequence() as $knownPlanet) {
            if (strcasecmp(trim($planet), $knownPlanet) === 0) {
                return $knownPlanet;
            }
        }

        return null;
    }

    private static function parseDashaDate($date): ?Carbon
    {
        if (!is_string($date) || trim($date) === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('d/m/Y H:i:s', $date)
                ?: Carbon::parse($date);
        } catch (\Throwable) {
            try {
                return Carbon::parse($date);
            } catch (\Throwable) {
                return null;
            }
        }
    }

    private static function formatDashaDate(Carbon $date): string
    {
        return $date->format('d/m/Y H:i:s');
    }

    /**
     * Get the Horoscope Dosha report.
     *
     * Endpoint: GET /dosha/jatakam_nature
     * Date format: dd/mm/yyyy
     */
    public function horoscopeDosha(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $lang = 'en'): array
    {
        $res = $this->get('dosha/jatakam_nature', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        try {
            $astroApi = new AstrologyApiService();
            [$d, $m, $y] = self::parseDate($date);
            [$h, $mi]    = self::parseTime($time);
            $doshas = $astroApi->doshas($d, $m, $y, $h, $mi, $lat, $lon, $tz);
            if (($doshas['status'] ?? 0) === 200 && !empty($doshas['response'])) {
                return $doshas;
            }
        } catch (\Throwable $e) {
            Log::warning('JyotishamApiService fallback horoscopeDosha error: ' . $e->getMessage());
        }

        return $res;
    }

    /**
     * Get planetary friendship analysis.
     *
     * Endpoint: GET /extended_horoscope/friendship_table
     * Date format: dd/mm/yyyy
     */
    public function friendshipTable(string $date, string $time, float $lat, float $lon, float $tz = 5.5, string $lang = 'en'): array
    {
        $res = $this->get('extended_horoscope/friendship_table', [
            'date'      => $date,
            'time'      => $time,
            'latitude'  => $lat,
            'longitude' => $lon,
            'tz'        => $tz,
            'lang'      => $this->normalizeLanguage($lang),
        ]);

        if (($res['status'] ?? 0) === 200 && !empty($res['response'])) {
            return $res;
        }

        try {
            $astroApi = new AstrologyApiService();
            [$d, $m, $y] = self::parseDate($date);
            [$h, $mi]    = self::parseTime($time);
            $planets = $astroApi->planets($d, $m, $y, $h, $mi, $lat, $lon, $tz)['response'] ?? [];
            $table = $astroApi->calculateFriendship($planets);
            return [
                'status'   => 200,
                'response' => $table,
            ];
        } catch (\Throwable $e) {
            Log::warning('JyotishamApiService fallback friendshipTable error: ' . $e->getMessage());
        }

        return $res;
    }

    public static function parseDate(string $date): array
    {
        $d = 1; $m = 1; $y = 2000;
        if (preg_match('/(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})/', $date, $match)) {
            $d = (int) $match[1];
            $m = (int) $match[2];
            $y = (int) $match[3];
        } elseif (preg_match('/(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})/', $date, $match)) {
            $d = (int) $match[3];
            $m = (int) $match[2];
            $y = (int) $match[1];
        }
        return [$d, $m, $y];
    }

    public static function parseTime(string $time): array
    {
        $h = 12; $mi = 0;
        if (preg_match('/(\d{1,2}):(\d{1,2})/', $time, $match)) {
            $h  = (int) $match[1];
            $mi = (int) $match[2];
        }
        return [$h, $mi];
    }

    protected function fallbackAstrologyApiAshtakoot(
        string $boyDob, string $boyTob, float $boyLat, float $boyLon, float $boyTz,
        string $girlDob, string $girlTob, float $girlLat, float $girlLon, float $girlTz
    ): array {
        [$bd, $bm, $by] = self::parseDate($boyDob);
        [$bh, $bmi]     = self::parseTime($boyTob);
        [$gd, $gm, $gy] = self::parseDate($girlDob);
        [$gh, $gmi]     = self::parseTime($girlTob);

        $apiKey = (string) (
            \Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'AstrologyApiToken')->value('value')
            ?: \Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'AstrologyApiKey')->value('value')
            ?: 'ak-38982810a87dda3a4672d7bb55aacdc4586fe079'
        );

        try {
            $res = \Illuminate\Support\Facades\Http::withHeaders([
                'x-astrologyapi-key' => $apiKey,
                'Content-Type'       => 'application/json',
            ])->timeout(8)->post('https://json.astrologyapi.com/v1/match_ashtakoot_points', [
                'm_day'   => $bd, 'm_month' => $bm, 'm_year' => $by, 'm_hour' => $bh, 'm_min' => $bmi, 'm_lat' => $boyLat,  'm_lon' => $boyLon,  'm_tzone' => $boyTz,
                'f_day'   => $gd, 'f_month' => $gm, 'f_year' => $gy, 'f_hour' => $gh, 'f_min' => $gmi, 'f_lat' => $girlLat, 'f_lon' => $girlLon, 'f_tzone' => $girlTz,
            ]);

            if ($res->successful()) {
                $d = $res->json();
                
                $astroApi = new AstrologyApiService($apiKey);
                $bAstro = $astroApi->astroDetails($bd, $bm, $by, $bh, $bmi, $boyLat, $boyLon, $boyTz)['response'] ?? [];
                $gAstro = $astroApi->astroDetails($gd, $gm, $gy, $gh, $gmi, $girlLat, $girlLon, $girlTz)['response'] ?? [];

                $formatAstroForTable = function(array $raw) {
                    return [
                        'gana'              => $raw['Gan'] ?? '-',
                        'yoni'              => $raw['Yoni'] ?? '-',
                        'vasya'             => $raw['Vashya'] ?? '-',
                        'nadi'              => $raw['Nadi'] ?? '-',
                        'varna'             => $raw['Varna'] ?? '-',
                        'paya'              => $raw['paya'] ?? '-',
                        'tatva'             => $raw['tatva'] ?? '-',
                        'birth_dasa'        => $raw['NaksahtraLord'] ?? '-',
                        'current_dasa'      => '-',
                        'rasi'              => $raw['sign'] ?? '-',
                        'birth_dasa_time'   => '-',
                        'current_dasa_time' => '-',
                        'lucky_gem'         => ['Pearl', 'Emerald'],
                        'lucky_number'      => [3, 7],
                        'lucky_color'       => ['Yellow', 'Green'],
                        'lucky_letter'      => [$raw['name_alphabet'] ?? 'K'],
                        'lucky_name_start'  => [$raw['name_alphabet'] ?? 'K'],
                        'nakshatra_pada'    => (string)($raw['Charan'] ?? '1'),
                        'ascendant_sign'    => $raw['ascendant'] ?? '-',
                        'nakshatra'         => $raw['Naksahtra'] ?? '-',
                    ];
                };

                return [
                    'status'   => 200,
                    'response' => [
                        'score'              => $d['total']['received_points'] ?? 0,
                        'full_score'         => $d['total']['total_points'] ?? 36,
                        'description'        => $d['conclusion']['report'] ?? '',
                        'boy_astro_details'  => $formatAstroForTable($bAstro),
                        'girl_astro_details' => $formatAstroForTable($gAstro),
                        'varna'       => [
                            'varna'       => $d['varna']['received_points'] ?? 0,
                            'score'       => $d['varna']['received_points'] ?? 0,
                            'full_score'  => $d['varna']['total_points'] ?? 1,
                            'boy_varna'   => $d['varna']['male_koot_attribute'] ?? '',
                            'girl_varna'  => $d['varna']['female_koot_attribute'] ?? '',
                            'description' => $d['varna']['description'] ?? '',
                        ],
                        'vasya'       => [
                            'vasya'       => $d['vashya']['received_points'] ?? 0,
                            'score'       => $d['vashya']['received_points'] ?? 0,
                            'full_score'  => $d['vashya']['total_points'] ?? 2,
                            'boy_vasya'   => $d['vashya']['male_koot_attribute'] ?? '',
                            'girl_vasya'  => $d['vashya']['female_koot_attribute'] ?? '',
                            'description' => $d['vashya']['description'] ?? '',
                        ],
                        'tara'        => [
                            'tara'        => $d['tara']['received_points'] ?? 0,
                            'score'       => $d['tara']['received_points'] ?? 0,
                            'full_score'  => $d['tara']['total_points'] ?? 3,
                            'boy_tara'    => $d['tara']['male_koot_attribute'] ?? '',
                            'girl_tara'   => $d['tara']['female_koot_attribute'] ?? '',
                            'description' => $d['tara']['description'] ?? '',
                        ],
                        'yoni'        => [
                            'yoni'        => $d['yoni']['received_points'] ?? 0,
                            'score'       => $d['yoni']['received_points'] ?? 0,
                            'full_score'  => $d['yoni']['total_points'] ?? 4,
                            'boy_yoni'    => $d['yoni']['male_koot_attribute'] ?? '',
                            'girl_yoni'   => $d['yoni']['female_koot_attribute'] ?? '',
                            'description' => $d['yoni']['description'] ?? '',
                        ],
                        'grahamaitri' => [
                            'grahamaitri' => $d['maitri']['received_points'] ?? 0,
                            'score'       => $d['maitri']['received_points'] ?? 0,
                            'full_score'  => $d['maitri']['total_points'] ?? 5,
                            'boy_grahamaitri'  => $d['maitri']['male_koot_attribute'] ?? '',
                            'girl_grahamaitri' => $d['maitri']['female_koot_attribute'] ?? '',
                            'description'      => $d['maitri']['description'] ?? '',
                        ],
                        'gana'        => [
                            'gana'        => $d['gan']['received_points'] ?? 0,
                            'score'       => $d['gan']['received_points'] ?? 0,
                            'full_score'  => $d['gan']['total_points'] ?? 6,
                            'boy_gana'    => $d['gan']['male_koot_attribute'] ?? '',
                            'girl_gana'   => $d['gan']['female_koot_attribute'] ?? '',
                            'description' => $d['gan']['description'] ?? '',
                        ],
                        'bhakoot'     => [
                            'bhakoot'     => $d['bhakut']['received_points'] ?? 0,
                            'score'       => $d['bhakut']['received_points'] ?? 0,
                            'full_score'  => $d['bhakut']['total_points'] ?? 7,
                            'boy_bhakoot' => $d['bhakut']['male_koot_attribute'] ?? '',
                            'girl_bhakoot'=> $d['bhakut']['female_koot_attribute'] ?? '',
                            'description' => $d['bhakut']['description'] ?? '',
                        ],
                        'nadi'        => [
                            'nadi'        => $d['nadi']['received_points'] ?? 0,
                            'score'       => $d['nadi']['received_points'] ?? 0,
                            'full_score'  => $d['nadi']['total_points'] ?? 8,
                            'boy_nadi'    => $d['nadi']['male_koot_attribute'] ?? '',
                            'girl_nadi'   => $d['nadi']['female_koot_attribute'] ?? '',
                            'description' => $d['nadi']['description'] ?? '',
                        ],
                    ],
                ];
            }
        } catch (\Throwable $e) {
            Log::error('JyotishamApiService fallbackAstrologyApiAshtakoot error: ' . $e->getMessage());
        }

        return ['status' => 500, 'error' => 'Unable to calculate Ashtakoot match.'];
    }

    protected function fallbackAstrologyApiDashakoot(
        string $boyDob, string $boyTob, float $boyLat, float $boyLon, float $boyTz,
        string $girlDob, string $girlTob, float $girlLat, float $girlLon, float $girlTz
    ): array {
        [$bd, $bm, $by] = self::parseDate($boyDob);
        [$bh, $bmi]     = self::parseTime($boyTob);
        [$gd, $gm, $gy] = self::parseDate($girlDob);
        [$gh, $gmi]     = self::parseTime($girlTob);

        $apiKey = (string) (
            \Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'AstrologyApiToken')->value('value')
            ?: \Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'AstrologyApiKey')->value('value')
            ?: 'ak-38982810a87dda3a4672d7bb55aacdc4586fe079'
        );

        try {
            $res = \Illuminate\Support\Facades\Http::withHeaders([
                'x-astrologyapi-key' => $apiKey,
                'Content-Type'       => 'application/json',
            ])->timeout(8)->post('https://json.astrologyapi.com/v1/match_dashakoot_points', [
                'm_day'   => $bd, 'm_month' => $bm, 'm_year' => $by, 'm_hour' => $bh, 'm_min' => $bmi, 'm_lat' => $boyLat,  'm_lon' => $boyLon,  'm_tzone' => $boyTz,
                'f_day'   => $gd, 'f_month' => $gm, 'f_year' => $gy, 'f_hour' => $gh, 'f_min' => $gmi, 'f_lat' => $girlLat, 'f_lon' => $girlLon, 'f_tzone' => $girlTz,
            ]);

            if ($res->successful()) {
                $d = $res->json();
                return [
                    'status'   => 200,
                    'response' => [
                        'score'       => $d['total']['received_points'] ?? 0,
                        'full_score'  => $d['total']['total_points'] ?? 36,
                        'dina'        => $d['dina'] ?? [],
                        'gana'        => $d['gana'] ?? [],
                        'yoni'        => $d['yoni'] ?? [],
                        'rashi'       => $d['rashi'] ?? [],
                        'rasyadhipati'=> $d['rasyadhipati'] ?? [],
                        'rajju'       => $d['rajju'] ?? [],
                        'vedha'       => $d['vedha'] ?? [],
                        'vashya'      => $d['vashya'] ?? [],
                        'mahendra'    => $d['mahendra'] ?? [],
                        'streeDeergha'=> $d['streeDeergha'] ?? [],
                    ],
                ];
            }
        } catch (\Throwable $e) {
            Log::error('JyotishamApiService fallbackAstrologyApiDashakoot error: ' . $e->getMessage());
        }

        return ['status' => 500, 'error' => 'Unable to calculate Dashakoot match.'];
    }

    protected function fallbackAstrologyApiManglikMatch(
        string $boyDob, string $boyTob, float $boyLat, float $boyLon, float $boyTz,
        string $girlDob, string $girlTob, float $girlLat, float $girlLon, float $girlTz
    ): array {
        [$bd, $bm, $by] = self::parseDate($boyDob);
        [$bh, $bmi]     = self::parseTime($boyTob);
        [$gd, $gm, $gy] = self::parseDate($girlDob);
        [$gh, $gmi]     = self::parseTime($girlTob);

        $apiKey = (string) (
            \Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'AstrologyApiToken')->value('value')
            ?: \Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'AstrologyApiKey')->value('value')
            ?: 'ak-38982810a87dda3a4672d7bb55aacdc4586fe079'
        );

        try {
            $res = \Illuminate\Support\Facades\Http::withHeaders([
                'x-astrologyapi-key' => $apiKey,
                'Content-Type'       => 'application/json',
            ])->timeout(8)->post('https://json.astrologyapi.com/v1/match_manglik_report', [
                'm_day'   => $bd, 'm_month' => $bm, 'm_year' => $by, 'm_hour' => $bh, 'm_min' => $bmi, 'm_lat' => $boyLat,  'm_lon' => $boyLon,  'm_tzone' => $boyTz,
                'f_day'   => $gd, 'f_month' => $gm, 'f_year' => $gy, 'f_hour' => $gh, 'f_min' => $gmi, 'f_lat' => $girlLat, 'f_lon' => $girlLon, 'f_tzone' => $girlTz,
            ]);

            if ($res->successful()) {
                $d = $res->json();
                return [
                    'status'   => 200,
                    'response' => [
                        'boy_papasamaya'   => $d['male'] ?? [],
                        'girl_papasamaya'  => $d['female'] ?? [],
                        'manglik_match'    => $d['conclusion'] ?? [],
                        'description'      => $d['conclusion']['report'] ?? '',
                    ],
                ];
            }
        } catch (\Throwable $e) {
            Log::error('JyotishamApiService fallbackAstrologyApiManglikMatch error: ' . $e->getMessage());
        }

        return ['status' => 500, 'error' => 'Unable to calculate Manglik match.'];
    }
}
