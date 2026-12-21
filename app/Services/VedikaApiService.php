<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * VedikaApiService
 *
 * Centralized client for the Vedika Astrology API (api.vedika.io).
 *
 * Verified against official Vedika documentation at:
 *   https://vedika.io/docs/api/
 *
 * Authentication : Authorization: Bearer <key>  (header, NOT query param)
 * HTTP Method    : POST  with JSON body          (NOT GET with query params)
 * Base URL       : https://api.vedika.io/v2/astrology/
 *
 * API key is stored in the `systemflag` table under the name "vedikaAPI".
 * The old "vedicAstroAPI" key is intentionally left in place during migration.
 *
 * ─────────────────────────────────────────────────────────────────────────────
 * PHASE IMPLEMENTATION STATUS
 * ─────────────────────────────────────────────────────────────────────────────
 * Phase 1 (this file): VedikaApiService + Panchang          ← IMPLEMENTED
 * Phase 2            : Birth chart, Planet positions         ← @todo
 * Phase 3            : Mahadasha, Antardasha, Vimshottari   ← @todo
 * Phase 4            : Dosha (Mangal, KaalSarp, Pitru)      ← @todo
 * Phase 5            : Matching (Ashtakoot, Kundli)         ← @todo (schema unverified)
 * No-equivalent      : PDF, Char/Yogini/Paryantar Dasha,
 *                      daily/weekly/yearly prediction,
 *                      Ashtakvarga, Papasamaya              ← pending separate decision
 * ─────────────────────────────────────────────────────────────────────────────
 */
class VedikaApiService
{
    /**
     * Production base URL (V2 Vedic endpoints).
     * Verified: https://vedika.io/docs/api/
     */
    protected string $baseUrl = 'https://api.vedika.io/v2/astrology';

    /**
     * Sandbox base URL — returns realistic mock data; no API key required.
     */
    protected string $sandboxUrl = 'https://api.vedika.io/sandbox';

    /**
     * The Bearer token read from systemflag.name = "vedikaAPI".
     */
    protected string $apiKey;

    /**
     * When true, all requests go to the sandbox endpoint.
     * Toggle via constructor argument or change in service provider binding.
     */
    protected bool $sandbox;

    public function __construct(bool $sandbox = false)
    {
        $this->sandbox = $sandbox;
        $this->apiKey  = (string) DB::table('systemflag')
            ->where('name', 'vedikaAPI')
            ->value('value');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // LOW-LEVEL HTTP HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Send a POST request to the given Vedika endpoint path.
     *
     * @param  string  $endpoint   e.g. "panchang"
     * @param  array   $body       JSON request body
     * @return array               Decoded JSON response
     *
     * @throws \RuntimeException on HTTP or network error
     */
    private function post(string $endpoint, array $body): array
    {
        $url = $this->sandbox
            ? "{$this->sandboxUrl}/{$endpoint}"
            : "{$this->baseUrl}/{$endpoint}";

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ])
            ->timeout(30)
            ->post($url, $body);

            if (! $response->successful()) {
                Log::warning('VedikaApiService: non-2xx response', [
                    'endpoint' => $endpoint,
                    'status'   => $response->status(),
                    'body'     => $response->body(),
                ]);

                $errJson = $response->json() ?? [];

                return [
                    'success' => false,
                    'status'  => $response->status(),
                    'error'   => $errJson['error'] ?? $errJson ?? [
                        'code'    => 'HTTP_' . $response->status(),
                        'message' => 'Vedika API returned status ' . $response->status(),
                    ],
                    'data'    => null,
                ];
            }

            $result = $response->json() ?? [];
            if (!isset($result['status'])) {
                $result['status'] = $response->status();
            }

            return $result;

        } catch (\Exception $e) {
            Log::error('VedikaApiService: connection error', [
                'endpoint' => $endpoint,
                'error'    => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'status'  => 500,
                'error'   => [
                    'code'    => 'CONNECTION_ERROR',
                    'message' => 'Could not connect to Vedika API: ' . $e->getMessage(),
                ],
                'data'    => null,
            ];
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // DATE / TIME CONVERSION UTILITIES
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Convert old vedicastroapi.com-style date/time/timezone parameters to
     * the ISO 8601 datetime string required by Vedika V2.
     *
     * Old API format : date=15/05/1990, time=10:30, tz=5.5
     * Vedika format  : datetime=1990-05-15T10:30:00+05:30
     *
     * @param  string  $date   DD/MM/YYYY
     * @param  string  $time   HH:MM  (24-hour)
     * @param  float   $tz     Timezone offset in hours, e.g. 5.5 for IST
     * @return string          ISO 8601 datetime with offset, e.g. "1990-05-15T10:30:00+05:30"
     */
    public static function toISO8601(string $date, string $time, float $tz): string
    {
        // Parse "15/05/1990 10:30" → Carbon instance
        $dt = Carbon::createFromFormat('d/m/Y H:i', "{$date} {$time}");

        // Build timezone offset string from decimal hours (e.g. 5.5 → "+05:30")
        $sign    = $tz >= 0 ? '+' : '-';
        $absHrs  = (int) abs($tz);
        $absMins = (int) round((abs($tz) - $absHrs) * 60);
        $offset  = sprintf('%s%02d:%02d', $sign, $absHrs, $absMins);

        return $dt->format('Y-m-d\TH:i:s') . $offset;
    }

    /**
     * Convert a PHP timezone name (e.g. "Asia/Kolkata") and a wall-clock time
     * string (HH:MM, 24-hour) into an ISO 8601 datetime for today's date.
     *
     * Used when the panchang is requested for the current moment rather than
     * a stored birth datetime.
     *
     * @param  string  $timezone   PHP timezone identifier, e.g. "Asia/Kolkata"
     * @param  string  $time       HH:MM (24-hour) in the given timezone
     * @param  string  $date       DD/MM/YYYY  (defaults to today in timezone)
     * @return string              ISO 8601 with offset
     */
    public static function nowISO8601(string $timezone, string $time, string $date = ''): string
    {
        try {
            $tz  = new \DateTimeZone($timezone);
            $dt  = new \DateTime('now', $tz);
            $offsetSeconds = $dt->getOffset();           // e.g. 19800 for IST
        } catch (\Exception $e) {
            // Fallback to IST if timezone string is invalid
            $offsetSeconds = 19800;
            $timezone      = 'Asia/Kolkata';
            $tz            = new \DateTimeZone($timezone);
        }

        $offsetHours = $offsetSeconds / 3600;            // e.g. 5.5
        $dateStr     = $date ?: date('d/m/Y');           // use today if not supplied

        return self::toISO8601($dateStr, $time, $offsetHours);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // RESPONSE ADAPTER
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Normalise a Vedika API response so that controllers and Blade views that
     * currently read the old vedicastroapi.com format continue to work.
     *
     * Old structure  : $response['response']['key']
     * Vedika structure: $response['data']['key']
     *
     * This adapter wraps the Vedika "data" payload inside "response" so that
     * existing code reading $data['response'] keeps working without change.
     * Once all controllers are updated to use $data['data'] directly, this
     * adapter can be removed.
     *
     * @param  array   $vedikaResponse   Raw response from Vedika API
     * @return array                     Normalised response with both "data" and "response" keys
     */
    public static function adaptResponse(array $vedikaResponse): array
    {
        $data = $vedikaResponse['data'] ?? null;

        return array_merge($vedikaResponse, [
            // Preserve new structure
            'data'     => $data,
            // Legacy shim: existing code uses $res['response'][...] or $res->response
            'response' => $data,
            'status'   => ($vedikaResponse['success'] ?? false) ? 200 : 422,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 1: PANCHANG
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Fetch Panchang data from Vedika API.
     *
     * Verified endpoint : POST https://api.vedika.io/v2/astrology/panchang
     * Auth              : Authorization: Bearer <key>
     * Request body      : { "datetime": ISO8601, "latitude": float, "longitude": float }
     * Response          : { "success": bool, "data": {...}, "metadata": {...} }
     * Cost              : $0.002 per call
     *
     * Source: https://vedika.io/docs/api/v2/astrology/panchang.html
     *
     * @param  string  $datetime   ISO 8601 with offset, e.g. "2025-01-15T10:30:00+05:30"
     * @param  float   $latitude   Location latitude  (-90 to 90)
     * @param  float   $longitude  Location longitude (-180 to 180)
     * @return array               Vedika API response, passed through adaptResponse()
     */
    public function panchang(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('panchang', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);

        return self::adaptResponse($raw);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 2: CHARTS  (@todo — implement after Panchang is verified in prod)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Fetch Birth Chart data.
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/birth-chart
     * Source: https://vedika.io/docs/api/v2/astrology/birth-chart.html
     *
     * @todo Implement in Phase 2.
     */
    public function birthChart(string $datetime, float $latitude, float $longitude, string $lang = 'en', string $div = 'D1'): array
    {
        $endpoint = 'birth-chart';
        $payload = [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ];

        if ($div === 'D9') {
            $endpoint = 'navamsa';
        } elseif ($div === 'D10') {
            $endpoint = 'dashamsa';
        } elseif ($div !== 'D1') {
            $endpoint = 'divisional-chart';
            $payload['chart'] = $div;
        }

        $raw = $this->post($endpoint, $payload);

        return self::adaptResponse($raw);
    }

    public function houses(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('houses/whole-sign', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    /**
     * Fetch Planet Positions data.
     * Covers old endpoints: planet-details, ascendant-report, personal-characteristics, planet-report.
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/planet-positions
     * Source: https://vedika.io/docs/api/v2/astrology/planet-positions.html
     *
     * @todo Implement in Phase 2. Response adapter required — old endpoints returned
     *       different field names than Vedika's planet-positions response.
     */
    public function planetPositions(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('planet-positions', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);

        $adapted = self::adaptResponse($raw);

        // Transform to old vedicAstroAPI format
        if (isset($adapted['data']['planets'])) {
            $mappedPlanets = [];
            foreach ($adapted['data']['planets'] as $index => $planet) {
                $interp = $planet['interpretation'] ?? [];
                $mappedPlanets[$index] = [
                    'name' => $planet['name'] ?? '',
                    'full_name' => $planet['name'] ?? '',
                    'local_degree' => $planet['normDegree'] ?? 0,
                    'fullDegree' => $planet['longitude'] ?? 0,
                    'normDegree' => $planet['normDegree'] ?? 0,
                    'isRetro' => ($planet['isRetrograde'] ?? false) ? "true" : "false",
                    'retro' => $planet['isRetrograde'] ?? false,
                    'sign' => $planet['sign'] ?? '',
                    'zodiac' => $planet['sign'] ?? '',
                    'house' => $planet['house'] ?? '',
                    'nakshatra' => $planet['nakshatra']['name'] ?? '',
                    
                    'planet_location' => $planet['sign'] ?? '',
                    'planet_native_location' => $planet['house'] ?? '',
                    'planet_zodiac' => $planet['sign'] ?? '',
                    'zodiac_lord' => $planet['signLord'] ?? '',
                    'zodiac_lord_location' => '',
                    'zodiac_lord_house_location' => '',
                    'general_prediction' => $interp['significance'] ?? '',
                    'planet_definitions' => implode(', ', $interp['governs'] ?? []),
                    'gayatri_mantra' => '',
                    'qualities_long' => implode(', ', array_merge($interp['positive'] ?? [], $interp['challenging'] ?? [])),
                    'qualities_short' => $interp['dignityMeaning'] ?? '',
                    'affliction' => '',
                    'personalised_prediction' => $interp['dignityEffect'] ?? '',
                    'verbal_location' => '',
                    'planet_zodiac_prediction' => '',
                    'character_keywords_positive' => $interp['positive'] ?? [],
                    'character_keywords_negative' => $interp['challenging'] ?? [],
                ];
            }
            
            $mappedPlanets['panchang'] = ['sunrise_at_birth' => '06:00 AM'];
            $mappedPlanets['lucky_gem'] = [];
            $mappedPlanets['lucky_colors'] = [];
            $mappedPlanets['lucky_num'] = [];

            foreach ($adapted['data']['planets'] as $planet) {
                if (($planet['name'] ?? '') === 'Sun' && isset($planet['interpretation'])) {
                    $mappedPlanets['lucky_gem'][] = $planet['interpretation']['gemstone'] ?? 'Ruby';
                    $mappedPlanets['lucky_colors'][] = $planet['interpretation']['color'] ?? 'Red';
                    $mappedPlanets['lucky_num'][] = 1;
                }
            }

            $adapted['response'] = $mappedPlanets;
        }

        return $adapted;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 3: DASHA SYSTEMS  (@todo)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Fetch Mahadasha periods.
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/mahadasha
     * Source: https://vedika.io/docs/api/v2/astrology/mahadasha.html
     *
     * @todo Implement in Phase 3.
     */
    public function mahadasha(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('mahadasha', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    /**
     * Fetch Antardasha periods.
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/antardasha
     * Source: https://vedika.io/docs/api/v2/astrology/antardasha.html
     *
     * @todo Implement in Phase 3.
     */
    public function antardasha(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('antardasha', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    /**
     * Fetch Vimshottari Dasha timeline.
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/vimshottari-dasha
     * Source: https://vedika.io/docs/api/v2/astrology/vimshottari-dasha.html
     *
     * @todo Implement in Phase 3.
     */
    public function vimshottariDasha(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('vimshottari-dasha', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    public function dasha(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('dasha', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 4: DOSHA DETECTION  (@todo)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Detect Mangal Dosha.
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/mangal-dosha
     * Covers old endpoints: /dosha/mangal-dosh AND /dosha/manglik-dosh (same Vedika endpoint)
     * Source: https://vedika.io/docs/api/v2/astrology/mangal-dosha.html
     *
     * @todo Implement in Phase 4.
     */
    public function mangalDosha(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('mangal-dosha', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    /**
     * Detect Kaal Sarp Dosha.
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/kaal-sarp-dosha
     * Source: https://vedika.io/docs/api/v2/astrology/kaal-sarp-dosha.html
     *
     * @todo Implement in Phase 4.
     */
    public function kaalSarpDosha(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('kaal-sarp-dosha', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    /**
     * Detect Pitru Dosha.
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/pitru-dosha
     * Source: https://vedika.io/docs/api/v2/astrology/pitru-dosha.html
     *
     * @todo Implement in Phase 4.
     */
    public function pitruDosha(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('pitru-dosha', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    /**
     * Detect Sade Sati (bonus — no equivalent in old API).
     *
     * Verified endpoint: POST https://api.vedika.io/v2/astrology/sade-sati
     * Source: https://vedika.io/docs/api/v2/astrology/sade-sati.html
     *
     * @todo Implement in Phase 4.
     */
    public function sadeSati(string $datetime, float $latitude, float $longitude, string $lang = 'en'): array
    {
        $raw = $this->post('sade-sati', [
            'datetime'  => $datetime,
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'lang'      => $lang,
        ]);
        return self::adaptResponse($raw);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // PHASE 5: KUNDALI MATCHING  (BLOCKED — schema unverified)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Ashtakoot compatibility matching (8-guna Milan, 36 Points).
     *
     * Verified endpoint path: POST /v2/astrology/ashtakoot-match
     * Verified request schema:
     * {
     *   "male":   { "datetime": ISO8601, "latitude": float, "longitude": float },
     *   "female": { "datetime": ISO8601, "latitude": float, "longitude": float },
     *   "lang":   string (optional)
     * }
     *
     * @param string $maleDatetime   ISO 8601 datetime (e.g. "1995-05-15T10:30:00+05:30")
     * @param float  $maleLat        Male birth latitude
     * @param float  $maleLon        Male birth longitude
     * @param string $femaleDatetime ISO 8601 datetime (e.g. "1997-08-20T14:15:00+05:30")
     * @param float  $femaleLat      Female birth latitude
     * @param float  $femaleLon      Female birth longitude
     * @param string $lang           Language code (default 'en')
     * @return array                 Normalized API response with 'data', 'response' shim, and 'success'
     */
    public function ashtakootMatch(
        string $maleDatetime,
        float $maleLat,
        float $maleLon,
        string $femaleDatetime,
        float $femaleLat,
        float $femaleLon,
        string $lang = 'en'
    ): array {
        $raw = $this->post('ashtakoot-match', [
            'male' => [
                'datetime'  => $maleDatetime,
                'latitude'  => $maleLat,
                'longitude' => $maleLon,
            ],
            'female' => [
                'datetime'  => $femaleDatetime,
                'latitude'  => $femaleLat,
                'longitude' => $femaleLon,
            ],
            'lang' => $lang,
        ]);

        if (!($raw['success'] ?? false) || empty($raw['data'])) {
            return $raw;
        }

        $adapted = self::adaptResponse($raw);
        $data = $raw['data'];

        // Build backward-compatible 'response' structure for legacy Blade views
        $legacyKootas = [];
        if (!empty($data['guna_kootas']) && is_array($data['guna_kootas'])) {
            foreach ($data['guna_kootas'] as $koot) {
                $nameKey = strtolower(str_replace(' ', '', $koot['name'] ?? ''));
                if ($nameKey === 'grahamaitri' || $nameKey === 'maitri') {
                    $nameKey = 'grahamaitri';
                }

                $legacyKootas[$nameKey] = [
                    'boy_' . $nameKey  => $koot['male_koot'] ?? '',
                    'girl_' . $nameKey => $koot['female_koot'] ?? '',
                    'boy_lord'         => $koot['male_koot'] ?? '',
                    'girl_lord'        => $koot['female_koot'] ?? '',
                    'boy_rasi_name'    => $koot['male_koot'] ?? '',
                    'girl_rasi_name'   => $koot['female_koot'] ?? '',
                    'full_score'       => $koot['maximum_points'] ?? 0,
                    $nameKey           => $koot['points'] ?? 0,
                    'description'      => $koot['description'] ?? '',
                ];
            }
        }

        $adapted['response'] = array_merge($legacyKootas, [
            'score'        => $data['total_points'] ?? 0,
            'max_score'    => $data['maximum_points'] ?? 36,
            'percentage'   => $data['percentage'] ?? 0,
            'bot_response' => $data['recommendation'] ?? '',
            'match_result' => $data['match_result'] ?? '',
            'male_rashi'   => $data['male_info']['moon_sign'] ?? '',
            'female_rashi' => $data['female_info']['moon_sign'] ?? '',
            'male_nak'     => $data['male_info']['moon_nakshatra'] ?? '',
            'female_nak'   => $data['female_info']['moon_nakshatra'] ?? '',
        ]);

        return $adapted;
    }

    /**
     * Kundli Matching (36-point Guna Milan).
     *
     * Verified endpoint path: POST /v2/astrology/kundli-matching
     * Source: https://vedika.io/docs/api/v2/astrology/kundli-matching.html
     *
     * ⚠️ BLOCKED: Same reason as ashtakootMatch() — two-person schema unverified.
     *
     * @todo Implement after verifying the exact two-person request schema.
     */
    public function kundliMatching(): array
    {
        throw new \LogicException(
            'VedikaApiService::kundliMatching() is blocked (Phase 5). ' .
            'The exact two-person request schema for /v2/astrology/kundli-matching ' .
            'must be verified in the Vedika API Explorer before implementation. ' .
            'Old endpoint was: GET /v3-json/matching/dashakoot'
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // NO-EQUIVALENT FEATURES  (kept as documented stubs)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Endpoints with NO direct Vedika V2 equivalent.
     * These are documented here so the migration surface is fully visible.
     *
     * OLD ENDPOINT                          | STATUS
     * ─────────────────────────────────────|────────────────────────────────
     * /v3-json/prediction/daily-moon        | No equivalent — pending decision
     * /v3-json/prediction/weekly-moon       | No equivalent — pending decision
     * /v3-json/prediction/yearly            | No equivalent — pending decision
     * /v3-json/dashas/maha-dasha-predictions| No equivalent — pending decision
     * /v3-json/dashas/char-dasha-current    | No equivalent — pending decision
     * /v3-json/dashas/char-dasha-main       | No equivalent — pending decision
     * /v3-json/dashas/yogini-dasha-main     | No equivalent — pending decision
     * /v3-json/dashas/paryantar-dasha       | No equivalent — pending decision
     * /v3-json/horoscope/ashtakvarga        | No equivalent — pending decision
     * /v3-json/horoscope/binnashtakvarga    | No equivalent — pending decision
     * /v3-json/dosha/papasamaya             | No equivalent — pending decision
     * /v3-json/pdf/horoscope-queue          | Local PDF via dompdf (Phase separate)
     * /v3-json/pdf/matching-queue           | Local PDF via dompdf (Phase separate)
     */
}
