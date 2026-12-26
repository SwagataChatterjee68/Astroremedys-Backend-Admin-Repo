<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AstrologyApiService
 *
 * Direct integration with AstrologyAPI.com (https://json.astrologyapi.com/v1/)
 * Authenticates via the `x-astrologyapi-key` header with a Trial or Production Token.
 */
class AstrologyApiService
{
    protected string $baseUrl = 'https://json.astrologyapi.com/v1';
    protected string $token = '';
    protected int $timeout = 8;

    public function __construct(?string $token = null)
    {
        if ($token) {
            $this->token = $token;
        } else {
            $this->token = (string) (
                DB::table('systemflag')->where('name', 'AstrologyApiToken')->value('value')
                ?: DB::table('systemflag')->where('name', 'AstrologyApiKey')->value('value')
                ?: env('ASTROLOGY_API_KEY', 'ak-38982810a87dda3a4672d7bb55aacdc4586fe079')
            );
        }
    }

    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * Send POST request to AstrologyAPI endpoint.
     */
    public function post(string $endpoint, array $payload): array
    {
        if (empty($this->token)) {
            Log::error('AstrologyApiService: API token is not configured.');
            return [
                'status'  => 500,
                'success' => false,
                'error'   => 'AstrologyAPI token not configured.',
            ];
        }

        try {
            $response = ProviderRequestCache::send($this->request($endpoint, $payload));

            if (!$response->successful()) {
                Log::warning('AstrologyApiService: non-2xx response', [
                    'endpoint' => $endpoint,
                    'status'   => $response->status(),
                    'body'     => substr($response->body(), 0, 500),
                ]);

                return [
                    'status'  => $response->status(),
                    'success' => false,
                    'error'   => 'AstrologyAPI returned status ' . $response->status(),
                ];
            }

            $body = $response->body();
            $decoded = json_decode($body, true);

            if (is_array($decoded)) {
                return [
                    'status'   => 200,
                    'success'  => true,
                    'response' => $decoded,
                    'data'     => $decoded,
                ];
            }

            // Raw response string (e.g. raw SVG)
            return [
                'status'   => 200,
                'success'  => true,
                'response' => $body,
                'data'     => $body,
            ];

        } catch (\Exception $e) {
            Log::error('AstrologyApiService: request error', [
                'endpoint' => $endpoint,
                'error'    => $e->getMessage(),
            ]);

            return [
                'status'  => 500,
                'success' => false,
                'error'   => 'Could not connect to AstrologyAPI: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Describe a request so it can be sent now or loaded in parallel (ProviderRequestCache).
     */
    public function request(string $endpoint, array $payload): array
    {
        return [
            'method'  => 'post',
            'url'     => rtrim($this->baseUrl, '/') . '/' . ltrim($endpoint, '/'),
            'params'  => $payload,
            'headers' => [
                'x-astrologyapi-key' => $this->token,
                'Content-Type'       => 'application/json',
                'Accept'             => 'application/json',
            ],
            'timeout' => $this->timeout,
        ];
    }

    /**
     * Generate Chart Image (SVG).
     *
     * Supported chartIds: D1, D9, D10, D2, D3, D7, SUN, MOON, chalit, etc.
     * Styles: north, south, east
     */
    public function chartImage(
        int $day,
        int $month,
        int $year,
        int $hour,
        int $min,
        float $lat,
        float $lon,
        float $tz = 5.5,
        string $chartId = 'D1',
        string $style = 'north'
    ): string {
        $divMap = [
            'd1' => 'D1', 'd2' => 'D2', 'd3' => 'D3', 'd4' => 'D4',
            'd7' => 'D7', 'd9' => 'D9', 'd10' => 'D10', 'd12' => 'D12',
            'd16' => 'D16', 'd20' => 'D20', 'd24' => 'D24', 'd27' => 'D27',
            'd30' => 'D30', 'd40' => 'D40', 'd45' => 'D45', 'd60' => 'D60',
            'sun' => 'SUN', 'moon' => 'MOON', 'bhav_chalit_chart' => 'chalit',
            'chalit' => 'chalit', 'transit_chart' => 'D1', 'ashtakvarga_chart' => 'D1',
        ];

        $chartIdMapped = $divMap[strtolower($chartId)] ?? strtoupper($chartId);
        $style = strtolower($style);
        if (!in_array($style, ['north', 'south', 'east'], true)) {
            $style = 'north';
        }

        $payload = [
            'day'       => $day,
            'month'     => $month,
            'year'      => $year,
            'hour'      => $hour,
            'min'       => $min,
            'lat'       => $lat,
            'lon'       => $lon,
            'tzone'     => $tz,
            'chartType' => $style,
        ];

        $result = $this->post("horo_chart_image/{$chartIdMapped}", $payload);
        if (($result['status'] ?? 0) !== 200) {
            return '';
        }

        $data = $result['response'] ?? '';
        if (is_array($data) && isset($data['svg'])) {
            return $this->cleanSvg($data['svg']);
        }

        if (is_string($data) && str_contains($data, '<svg')) {
            return $this->cleanSvg($data);
        }

        return '';
    }

    /**
     * Get planetary details.
     */
    public function planets(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        $res = $this->post('planets', $payload);
        if (($res['status'] ?? 0) !== 200) {
            return $res;
        }

        $rawPlanets = $res['response'] ?? [];
        if (!is_array($rawPlanets)) {
            return $res;
        }

        $normalized = [];
        foreach ($rawPlanets as $p) {
            if (!is_array($p) || empty($p['name'])) {
                continue;
            }
            $isRetro = ($p['isRetro'] === 'true' || $p['isRetro'] === true || (string)$p['isRetro'] === '1');
            $isCombust = !empty($p['is_planet_set']);

            $normalized[] = [
                'id'              => $p['id'] ?? 0,
                'name'            => $p['name'],
                'full_name'       => $p['name'],
                'zodiac'          => $p['sign'] ?? '',
                'sign'            => $p['sign'] ?? '',
                'global_degree'   => $p['fullDegree'] ?? 0,
                'fullDegree'      => $p['fullDegree'] ?? 0,
                'local_degree'    => $p['normDegree'] ?? 0,
                'normDegree'      => $p['normDegree'] ?? 0,
                'speed'           => $p['speed'] ?? 0,
                'isRetro'         => $isRetro ? 'true' : 'false',
                'is_retrograde'   => $isRetro,
                'isRetrograde'    => $isRetro,
                'signLord'        => $p['signLord'] ?? '',
                'zodiac_lord'     => $p['signLord'] ?? '',
                'nakshatra'       => $p['nakshatra'] ?? '',
                'nakshatraLord'   => $p['nakshatraLord'] ?? '',
                'nakshatra_lord'  => $p['nakshatraLord'] ?? '',
                'nakshatra_pada'  => $p['nakshatra_pad'] ?? 1,
                'nakshatra_pad'   => $p['nakshatra_pad'] ?? 1,
                'house'           => $p['house'] ?? 1,
                'is_combust'      => $isCombust,
                'isCombust'       => $isCombust,
                'planet_awastha'  => $p['planet_awastha'] ?? '',
                'awastha'         => $p['planet_awastha'] ?? '',
            ];
        }

        return [
            'status'   => 200,
            'success'  => true,
            'response' => $normalized,
            'data'     => $normalized,
        ];
    }

    /**
     * Get Basic Astro Details (Varna, Vashya, Yoni, Gan, Nadi, SignLord, etc.).
     */
    public function astroDetails(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        return $this->post('astro_details', $payload);
    }

    /**
     * Get Basic Gem Suggestion (Life, Benefic, Lucky).
     */
    public function basicGemSuggestion(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        return $this->post('basic_gem_suggestion', $payload);
    }

    /**
     * Get General Ascendant Report.
     */
    public function ascendantReport(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        $res = $this->post('general_ascendant_report', $payload);
        if (($res['status'] ?? 0) !== 200) {
            return $res;
        }

        $data = $res['response'] ?? [];
        $ascReport = $data['asc_report'] ?? [];

        // Also fetch astro details for extra ascendant metadata
        $astro = $this->astroDetails($day, $month, $year, $hour, $min, $lat, $lon, $tz);
        $astroData = $astro['response'] ?? [];

        $ascendantSign = $ascReport['ascendant'] ?? ($astroData['ascendant'] ?? 'Aries');
        $reportText = $ascReport['report'] ?? '';

        $record = [
            'ascendant'      => $ascendantSign,
            'report'         => $reportText,
            'ascendant_lord' => $astroData['ascendant_lord'] ?? '',
            'symbol'         => $ascendantSign,
            'lucky_gem'      => $astroData['lucky_stone'] ?? '',
        ];

        return [
            'status'   => 200,
            'success'  => true,
            'response' => [$record],
            'data'     => [$record],
        ];
    }

    /**
     * Get Advanced Panchang.
     */
    public function advancedPanchang(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        return $this->post('advanced_panchang', $payload);
    }

    /**
     * Get Major Vimshottari Dasha.
     */
    public function majorVdasha(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        return $this->post('major_vdasha', $payload);
    }

    /**
     * Get Current Vimshottari Dasha.
     */
    public function currentVdasha(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        return $this->post('current_vdasha', $payload);
    }

    /**
     * Get Dosha Reports: Manglik, Kaalsarp, Pitra, Sadhesati.
     */
    public function doshas(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        $manglikRes = $this->post('manglik', $payload);
        $kaalsarpRes = $this->post('kalsarpa_details', $payload);
        $pitraRes = $this->post('pitra_dosha_report', $payload);
        $sadhesatiRes = $this->post('sadhesati_current_status', $payload);

        $manglik = $manglikRes['response'] ?? [];
        $kaalsarp = $kaalsarpRes['response'] ?? [];
        $pitra = $pitraRes['response'] ?? [];
        $sadhesati = $sadhesatiRes['response'] ?? [];

        // Format Manglik
        $isManglik = !empty($manglik['is_present']);
        $manglikPct = $manglik['percentage_manglik_present'] ?? ($manglik['percentage_manglik_after_cancellation'] ?? 0);
        $aspects = $manglik['manglik_present_rule']['based_on_aspect'] ?? [];
        $houses = $manglik['manglik_present_rule']['based_on_house'] ?? [];
        $allAspects = array_merge($aspects, $houses);

        $mangalDosh = [
            'is_dosha_present' => $isManglik,
            'isDoshaPresent'   => $isManglik,
            'present'          => $isManglik,
            'score'            => $manglikPct,
            'percentage'       => $manglikPct,
            'description'      => $manglik['manglik_report'] ?? '',
            'message'          => $manglik['manglik_report'] ?? ($isManglik ? "You have {$manglikPct}% Manglik Dosha." : "You are not Manglik."),
            'bot_response'     => $manglik['manglik_report'] ?? '',
            'aspects'          => $allAspects,
            'effects'          => $isManglik ? [
                'Delays or hurdles in marital life and relationships.',
                'Occasional misunderstandings or temperamental differences with partner.'
            ] : [],
            'remedies'         => $isManglik ? [
                'Chant the Mangal Gayatri Mantra or Hanuman Chalisa every Tuesday.',
                'Offer red flowers and sindoor to Lord Hanuman.',
                'Observe fasting on Tuesdays if suitable.'
            ] : [
                'Continue regular prayers for peace and harmony.'
            ],
            'raw'              => $manglik,
        ];

        // Format Kaal Sarp
        $isKaalsarp = !empty($kaalsarp['present']);
        $kaalSarpReport = is_array($kaalsarp['report'] ?? null) ? ($kaalsarp['report']['report'] ?? '') : (string)($kaalsarp['report'] ?? '');
        $kaalsarpDosh = [
            'is_dosha_present' => $isKaalsarp,
            'isDoshaPresent'   => $isKaalsarp,
            'present'          => $isKaalsarp,
            'name'             => $kaalsarp['name'] ?? '',
            'type'             => $kaalsarp['type'] ?? '',
            'message'          => $kaalsarp['one_line'] ?? ($isKaalsarp ? 'Kaal Sarp Dosha is present in your horoscope.' : 'You do not have Kaal Sarp dosha.'),
            'bot_response'     => $kaalsarp['one_line'] ?? '',
            'report'           => strip_tags($kaalSarpReport),
            'effects'          => $isKaalsarp ? [
                'Struggles and mental restlessness from time to time.',
                'Hard work may yield delayed results.'
            ] : [],
            'remedies'         => [
                'Worship Lord Shiva regularly and perform Jalabhishek with pure water and milk.',
                'Chant Maha Mrityunjaya Mantra 108 times daily.',
                'Offer prayers to Lord Shiva on Mondays and on Maha Shivratri.'
            ],
            'raw'              => $kaalsarp,
        ];

        // Format Pitra
        $isPitra = !empty($pitra['is_pitri_dosha_present']);
        $pitraEffects = $pitra['effects'] ?? null;
        $pitraRemedies = $pitra['remedies'] ?? null;
        $pitraDosh = [
            'is_dosha_present' => $isPitra,
            'isDoshaPresent'   => $isPitra,
            'present'          => $isPitra,
            'message'          => $pitra['conclusion'] ?? ($isPitra ? 'Pitra Dosha is present in your horoscope.' : 'Your horoscope is free from Pitra Dosha.'),
            'bot_response'     => $pitra['conclusion'] ?? '',
            'what_is_pitra'    => $pitra['what_is_pitri_dosha'] ?? '',
            'effects'          => is_array($pitraEffects) ? $pitraEffects : ($isPitra ? [
                'Family discord or mental unrest.',
                'Obstacles in career progress and finances.'
            ] : []),
            'remedies'         => is_array($pitraRemedies) ? $pitraRemedies : [
                'Offer water to the Banyan and Peepal trees regularly.',
                'Perform Anna Daan (donate food to the needy and cows) on Amavasya.',
                'Offer tarpan to ancestors during Pitru Paksha.'
            ],
            'raw'              => $pitra,
        ];

        // Papasamaya / Sadhesati
        $isSadhesati = !empty($sadhesati['sadhesati_status']);
        $papasamayaDosh = [
            'is_dosha_present' => $isSadhesati,
            'isDoshaPresent'   => $isSadhesati,
            'present'          => $isSadhesati,
            'message'          => $sadhesati['is_undergoing_sadhesati'] ?? ($isSadhesati ? 'Currently undergoing Sadhesati.' : 'No, currently you are not undergoing Sadhesati.'),
            'bot_response'     => $sadhesati['is_undergoing_sadhesati'] ?? '',
            'report'           => $sadhesati['what_is_sadhesati'] ?? '',
            'effects'          => $isSadhesati ? [
                'Demands patience and sustained effort in career.',
                'Occasional stress or fatigue.'
            ] : [],
            'remedies'         => [
                'Chant Hanuman Chalisa or Shani Gayatri Mantra on Saturdays.',
                'Light a mustard oil lamp under a Peepal tree on Saturday evening.',
                'Help workers, servants, and elderly persons.'
            ],
            'raw'              => $sadhesati,
        ];

        return [
            'status'         => 200,
            'success'        => true,
            'mangalDosh'     => $mangalDosh,
            'manglikDosh'    => $mangalDosh,
            'kaalsarpDosh'   => $kaalsarpDosh,
            'pitraDosh'      => $pitraDosh,
            'papasamayaDosh' => $papasamayaDosh,
            'response'       => [
                'mangalDosh'     => $mangalDosh,
                'manglikDosh'    => $mangalDosh,
                'kaalsarpDosh'   => $kaalsarpDosh,
                'pitraDosh'      => $pitraDosh,
                'papasamayaDosh' => $papasamayaDosh,
            ],
        ];
    }

    /**
     * Get Ashtakvarga (Sarvashtak & Binnashtak).
     */
    public function sarvashtak(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        return $this->post('sarvashtak', $payload);
    }

    /**
     * Get Rudraksha Suggestion.
     */
    public function rudrakshaSuggestion(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        return $this->post('rudraksha_suggestion', $payload);
    }

    /**
     * Get KP Planets.
     */
    public function kpPlanets(int $day, int $month, int $year, int $hour, int $min, float $lat, float $lon, float $tz = 5.5): array
    {
        $payload = [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];

        return $this->post('kp_planets', $payload);
    }

    /**
     * Calculate Vedic Planetary Friendship Table (Permanent, Temporary, Five-Fold).
     */
    public function calculateFriendship(array $planets): array
    {
        // Standard Naisargika Maitri (Permanent Friendship)
        $permanent = [
            'Sun' => [
                'Friend'  => ['Moon', 'Mars', 'Jupiter'],
                'Enemy'   => ['Venus', 'Saturn'],
                'Neutral' => ['Mercury'],
            ],
            'Moon' => [
                'Friend'  => ['Sun', 'Mercury'],
                'Enemy'   => [],
                'Neutral' => ['Mars', 'Jupiter', 'Venus', 'Saturn'],
            ],
            'Mars' => [
                'Friend'  => ['Sun', 'Moon', 'Jupiter'],
                'Enemy'   => ['Mercury'],
                'Neutral' => ['Venus', 'Saturn'],
            ],
            'Mercury' => [
                'Friend'  => ['Sun', 'Venus'],
                'Enemy'   => ['Moon'],
                'Neutral' => ['Mars', 'Jupiter', 'Saturn'],
            ],
            'Jupiter' => [
                'Friend'  => ['Sun', 'Moon', 'Mars'],
                'Enemy'   => ['Mercury', 'Venus'],
                'Neutral' => ['Saturn'],
            ],
            'Venus' => [
                'Friend'  => ['Mercury', 'Saturn'],
                'Enemy'   => ['Sun', 'Moon'],
                'Neutral' => ['Mars', 'Jupiter'],
            ],
            'Saturn' => [
                'Friend'  => ['Mercury', 'Venus'],
                'Enemy'   => ['Sun', 'Moon', 'Mars'],
                'Neutral' => ['Jupiter'],
            ],
        ];

        // Determine planet houses from planet array
        $houses = [];
        foreach ($planets as $p) {
            $name = ucfirst(strtolower($p['name'] ?? ''));
            if (isset($permanent[$name])) {
                $houses[$name] = (int)($p['house'] ?? 1);
            }
        }

        // Calculate Tatkalika Maitri (Temporary Friendship)
        // Planets situated in 2nd, 3rd, 4th, 10th, 11th, and 12th houses from a planet are its temporary friends.
        $friendlyHouses = [2, 3, 4, 10, 11, 12];
        $temporary = [];
        $fiveFold = [];

        $planetNames = array_keys($permanent);

        foreach ($planetNames as $p1) {
            $h1 = $houses[$p1] ?? 1;
            $temporary[$p1] = ['Friend' => [], 'Enemy' => []];
            $fiveFold[$p1] = [
                'GreatFriend' => [],
                'Friend'      => [],
                'Neutral'     => [],
                'Enemy'       => [],
                'BitterEnemy' => [],
            ];

            foreach ($planetNames as $p2) {
                if ($p1 === $p2) {
                    continue;
                }

                $h2 = $houses[$p2] ?? 1;
                $diff = (($h2 - $h1 + 12) % 12) + 1; // 1-12 relative house

                $isTempFriend = in_array($diff, $friendlyHouses, true);
                if ($isTempFriend) {
                    $temporary[$p1]['Friend'][] = $p2;
                } else {
                    $temporary[$p1]['Enemy'][] = $p2;
                }

                // Permanent relation
                $isPermFriend = in_array($p2, $permanent[$p1]['Friend'], true);
                $isPermEnemy = in_array($p2, $permanent[$p1]['Enemy'], true);

                $permScore = $isPermFriend ? 1 : ($isPermEnemy ? -1 : 0);
                $tempScore = $isTempFriend ? 1 : -1;
                $totalScore = $permScore + $tempScore;

                if ($totalScore >= 2) {
                    $fiveFold[$p1]['GreatFriend'][] = $p2;
                } elseif ($totalScore === 1) {
                    $fiveFold[$p1]['Friend'][] = $p2;
                } elseif ($totalScore === 0) {
                    $fiveFold[$p1]['Neutral'][] = $p2;
                } elseif ($totalScore === -1) {
                    $fiveFold[$p1]['Enemy'][] = $p2;
                } else {
                    $fiveFold[$p1]['BitterEnemy'][] = $p2;
                }
            }
        }

        return [
            'status' => 200,
            'response' => [
                'permanent_table'      => $permanent,
                'temporary_friendship' => $temporary,
                'five_fold_friendship' => $fiveFold,
            ],
            'permanent_table'      => $permanent,
            'temporary_friendship' => $temporary,
            'five_fold_friendship' => $fiveFold,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // STATIC HELPERS
    // ─────────────────────────────────────────────────────────────────────────

    public static function parseDateComponents(string $date): array
    {
        $date = trim($date);
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $date, $m)) {
            return [(int)$m[3], (int)$m[2], (int)$m[1]]; // day, month, year
        }
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})/', $date, $m)) {
            return [(int)$m[1], (int)$m[2], (int)$m[3]]; // day, month, year
        }
        $t = strtotime($date);
        return [(int)date('j', $t), (int)date('n', $t), (int)date('Y', $t)];
    }

    public static function parseTimeComponents(string $time): array
    {
        $parts = explode(':', trim($time));
        $hour = isset($parts[0]) ? (int)$parts[0] : 12;
        $min  = isset($parts[1]) ? (int)$parts[1] : 0;
        return [$hour, $min];
    }

    public static function extractBirthParams($kundali, float $fallbackTz = 5.5): array
    {
        $bDate = (string)($kundali->birthDate ?? date('Y-m-d'));
        $bTime = (string)($kundali->birthTime ?? '12:00');

        [$day, $month, $year] = self::parseDateComponents($bDate);
        [$hour, $min] = self::parseTimeComponents($bTime);

        $lat = (float)($kundali->latitude ?? 22.5726);
        $lon = (float)($kundali->longitude ?? 88.3639);
        $tz  = is_numeric($kundali->timezone ?? null) ? (float)$kundali->timezone : $fallbackTz;

        return [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'hour'  => $hour,
            'min'   => $min,
            'lat'   => $lat,
            'lon'   => $lon,
            'tzone' => $tz,
        ];
    }

    private function cleanSvg(string $svg): string
    {
        $svg = trim($svg);
        $start = stripos($svg, '<svg');
        $end = strripos($svg, '</svg>');
        if ($start !== false && $end !== false && $end > $start) {
            return trim(substr($svg, $start, $end + strlen('</svg>') - $start));
        }
        return $svg;
    }
}

