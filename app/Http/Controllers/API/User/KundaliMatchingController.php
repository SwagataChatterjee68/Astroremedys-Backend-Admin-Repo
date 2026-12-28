<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\UserModel\KundaliMatching;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\UserModel\Kundali;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use App\Services\JyotishamApiService;
use App\Services\WalletBalanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;

class KundaliMatchingController extends Controller
{
    /**
     * Return the fixed Nakshatra catalog used by the customer app picker.
     */
    public function nakshatraOptions()
    {
        return response()->json([
            'message' => 'Nakshatra options fetched successfully',
            'status' => 200,
            'nakshatras' => $this->nakshatraCatalog(),
        ], 200);
    }

    //Add a kundali boy and girls
    public function addKundaliMatching(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user() ?? ($req->attributes->get('authenticated_user'));
            if (!$user && ($req->userId || $req->user_id)) {
                $user = \App\Models\UserModel\User::find($req->userId ?? $req->user_id);
            }
            $id = $user ? $user->id : 0;

            // Extract boy and girl details supporting both camelCase and snake_case
            $boyName       = $req->boyName ?? $req->boy_name ?? $req->male_name ?? 'Boy';
            $boyBirthDate  = $req->boyBirthDate ?? $req->boy_birth_date ?? $req->boyDob ?? null;
            $boyBirthTime  = $req->boyBirthTime ?? $req->boy_birth_time ?? $req->boyTob ?? '12:00';
            $boyBirthPlace = $req->boyBirthPlace ?? $req->boy_birth_place ?? $req->boyPlace ?? '';

            $girlName       = $req->girlName ?? $req->girl_name ?? $req->female_name ?? 'Girl';
            $girlBirthDate  = $req->girlBirthDate ?? $req->girl_birth_date ?? $req->girlDob ?? null;
            $girlBirthTime  = $req->girlBirthTime ?? $req->girl_birth_time ?? $req->girlTob ?? '12:00';
            $girlBirthPlace = $req->girlBirthPlace ?? $req->girl_birth_place ?? $req->girlPlace ?? '';

            // Validation
            if (empty($boyName) || empty($boyBirthDate) || empty($boyBirthPlace) ||
                empty($girlName) || empty($girlBirthDate) || empty($girlBirthPlace)) {
                return response()->json([
                    'error' => [
                        'boyName'        => empty($boyName) ? ['Boy name is required'] : [],
                        'boyBirthDate'   => empty($boyBirthDate) ? ['Boy birth date is required'] : [],
                        'boyBirthPlace'  => empty($boyBirthPlace) ? ['Boy birth place is required'] : [],
                        'girlName'       => empty($girlName) ? ['Girl name is required'] : [],
                        'girlBirthDate'  => empty($girlBirthDate) ? ['Girl birth date is required'] : [],
                        'girlBirthPlace' => empty($girlBirthPlace) ? ['Girl birth place is required'] : [],
                    ],
                    'status' => 400
                ], 400);
            }

            // Normalize birth dates to Y-m-d
            $boyFormattedDate  = $this->normalizeDate($boyBirthDate);
            $girlFormattedDate = $this->normalizeDate($girlBirthDate);

            // Geocode birth places (avoid double "India" suffix)
            $geoBoy  = $this->resolveCoordinates($boyBirthPlace, $req->boyLatitude ?? $req->boy_latitude, $req->boyLongitude ?? $req->boy_longitude);
            $geoGirl = $this->resolveCoordinates($girlBirthPlace, $req->girlLatitude ?? $req->girl_latitude, $req->girlLongitude ?? $req->girl_longitude);

            // Create kundali matching record
            $kundaliMatching = KundaliMatching::create([
                'boyName'        => $boyName,
                'boyBirthDate'   => $boyFormattedDate ?? $boyBirthDate,
                'boyBirthTime'   => $boyBirthTime,
                'boyBirthPlace'  => $boyBirthPlace,
                'girlName'       => $girlName,
                'girlBirthDate'  => $girlFormattedDate ?? $girlBirthDate,
                'girlBirthTime'  => $girlBirthTime,
                'girlBirthPlace' => $girlBirthPlace,
                'createdBy'      => $id,
                'modifiedBy'     => $id,
            ]);

            // Create Kundali records for boy and girl
            $boyKundali = Kundali::create([
                'user_id'    => $id,
                'name'       => $boyName,
                'gender'     => 'Male',
                'birthDate'  => $boyFormattedDate ?? date('Y-m-d', strtotime($boyBirthDate)),
                'birthTime'  => $boyBirthTime,
                'birthPlace' => $boyBirthPlace,
                'createdBy'  => $id,
                'modifiedBy' => $id,
                'latitude'   => $geoBoy['lat'],
                'longitude'  => $geoBoy['lon'],
                'timezone'   => '5.5',
                'forMatch'   => 1,
            ]);

            $girlKundali = Kundali::create([
                'user_id'    => $id,
                'name'       => $girlName,
                'gender'     => 'Female',
                'birthDate'  => $girlFormattedDate ?? date('Y-m-d', strtotime($girlBirthDate)),
                'birthTime'  => $girlBirthTime,
                'birthPlace' => $girlBirthPlace,
                'createdBy'  => $id,
                'modifiedBy' => $id,
                'latitude'   => $geoGirl['lat'],
                'longitude'  => $geoGirl['lon'],
                'timezone'   => '5.5',
                'forMatch'   => 1,
            ]);

            return response()->json([
                'message'          => 'Boys and girls details add sucessfully',
                'status'           => 200,
                'recordList'       => $kundaliMatching,
                'male_kundli_id'   => $boyKundali->id,
                'female_kundli_id' => $girlKundali->id,
                'boy_kundli_id'    => $boyKundali->id,
                'girl_kundli_id'   => $girlKundali->id,
                'matching_id'      => $kundaliMatching->id,
                'id'               => $kundaliMatching->id,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
                'status'  => 500,
            ], 500);
        }
    }

    public function getMatchReport(Request $req)
    {
        try {
            $maleKundliId   = $req->male_kundli_id ?? $req->boy_kundli_id ?? $req->maleKundliId ?? $req->boyKundaliId;
            $femaleKundliId = $req->female_kundli_id ?? $req->girl_kundli_id ?? $req->femaleKundliId ?? $req->girlKundaliId;
            $matchingId     = $req->matching_id ?? $req->id ?? $req->kundali_matching_id;

            $maleRcd   = $maleKundliId ? Kundali::where('id', $maleKundliId)->first() : null;
            $femaleRcd = $femaleKundliId ? Kundali::where('id', $femaleKundliId)->first() : null;

            // Fallback: Check if male_kundli_id or female_kundli_id is an ID in KundaliMatching table
            if (!$maleRcd || !$femaleRcd) {
                $matchingRecord = null;
                if ($maleKundliId)   $matchingRecord = KundaliMatching::find($maleKundliId);
                if (!$matchingRecord && $femaleKundliId) $matchingRecord = KundaliMatching::find($femaleKundliId);
                if (!$matchingRecord && $matchingId)     $matchingRecord = KundaliMatching::find($matchingId);

                if ($matchingRecord) {
                    $userId = Auth::guard('api')->user() ? Auth::guard('api')->user()->id : 0;
                    if (!$maleRcd) {
                        $geoBoy = $this->resolveCoordinates($matchingRecord->boyBirthPlace);
                        $maleRcd = Kundali::create([
                            'user_id'    => $userId,
                            'name'       => $matchingRecord->boyName,
                            'gender'     => 'Male',
                            'birthDate'  => $this->normalizeDate($matchingRecord->boyBirthDate),
                            'birthTime'  => $matchingRecord->boyBirthTime ?? '12:00',
                            'birthPlace' => $matchingRecord->boyBirthPlace,
                            'createdBy'  => $userId,
                            'modifiedBy' => $userId,
                            'latitude'   => $geoBoy['lat'],
                            'longitude'  => $geoBoy['lon'],
                            'timezone'   => '5.5',
                            'forMatch'   => 1,
                        ]);
                    }
                    if (!$femaleRcd) {
                        $geoGirl = $this->resolveCoordinates($matchingRecord->girlBirthPlace);
                        $femaleRcd = Kundali::create([
                            'user_id'    => $userId,
                            'name'       => $matchingRecord->girlName,
                            'gender'     => 'Female',
                            'birthDate'  => $this->normalizeDate($matchingRecord->girlBirthDate),
                            'birthTime'  => $matchingRecord->girlBirthTime ?? '12:00',
                            'birthPlace' => $matchingRecord->girlBirthPlace,
                            'createdBy'  => $userId,
                            'modifiedBy' => $userId,
                            'latitude'   => $geoGirl['lat'],
                            'longitude'  => $geoGirl['lon'],
                            'timezone'   => '5.5',
                            'forMatch'   => 1,
                        ]);
                    }
                }
            }

            if (!$maleRcd || !$femaleRcd) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Kundali details not found for the provided IDs.',
                    'status'  => 404,
                ], 404);
            }

            // Ensure coordinates
            if (empty($maleRcd->latitude) || empty($maleRcd->longitude)) {
                $geoBoy = $this->resolveCoordinates($maleRcd->birthPlace);
                $maleRcd->latitude  = $geoBoy['lat'];
                $maleRcd->longitude = $geoBoy['lon'];
                if ($maleRcd->exists) $maleRcd->save();
            }

            if (empty($femaleRcd->latitude) || empty($femaleRcd->longitude)) {
                $geoGirl = $this->resolveCoordinates($femaleRcd->birthPlace);
                $femaleRcd->latitude  = $geoGirl['lat'];
                $femaleRcd->longitude = $geoGirl['lon'];
                if ($femaleRcd->exists) $femaleRcd->save();
            }

            // Format date and time for API (dd/mm/yyyy and HH:mm)
            $mDob = date('d/m/Y', strtotime($maleRcd->birthDate));
            $mTob = date('H:i', strtotime($maleRcd->birthTime));
            $mTz  = is_numeric($maleRcd->timezone) ? (float) $maleRcd->timezone : 5.5;

            $fDob = date('d/m/Y', strtotime($femaleRcd->birthDate));
            $fTob = date('H:i', strtotime($femaleRcd->birthTime));
            $fTz  = is_numeric($femaleRcd->timezone) ? (float) $femaleRcd->timezone : 5.5;

            $lang      = $req->lang ?? 'en';
            $jyotisham = new JyotishamApiService();

            // 1. Ashtakoot
            $ashtakootResult = $jyotisham->ashtakootMatch(
                $mDob, $mTob, (float) $maleRcd->latitude,   (float) $maleRcd->longitude,   $mTz,
                $fDob, $fTob, (float) $femaleRcd->latitude, (float) $femaleRcd->longitude, $fTz,
                $lang
            );
            $ashtakootData = $ashtakootResult['response'] ?? [];

            // 2. Dashakoot
            $dashakootResult = $jyotisham->dashakootMatch(
                $mDob, $mTob, (float) $maleRcd->latitude,   (float) $maleRcd->longitude,   $mTz,
                $fDob, $fTob, (float) $femaleRcd->latitude, (float) $femaleRcd->longitude, $fTz,
                $lang
            );
            $dashakootData = $dashakootResult['response'] ?? [];

            // 3. Aggregate
            $aggregateResult = $jyotisham->aggregateMatch(
                $mDob, $mTob, (float) $maleRcd->latitude,   (float) $maleRcd->longitude,   $mTz,
                $fDob, $fTob, (float) $femaleRcd->latitude, (float) $femaleRcd->longitude, $fTz,
                $lang
            );
            $aggregateData = $aggregateResult['response'] ?? [];

            // 4. Dosha / Papasamaya
            $papasamayaResult = $jyotisham->papasamayaMatch(
                $mDob, $mTob, (float) $maleRcd->latitude,   (float) $maleRcd->longitude,   $mTz,
                $fDob, $fTob, (float) $femaleRcd->latitude, (float) $femaleRcd->longitude, $fTz,
                $lang
            );
            $doshaData = $papasamayaResult['response'] ?? [];

            // Extract scores
            $ashtakootScore = isset($ashtakootData['score']) ? (float)$ashtakootData['score'] : 0.0;
            $dashakootScore = isset($dashakootData['score']) ? (float)$dashakootData['score'] : 0.0;
            $aggregateScore = isset($aggregateData['score']) ? (float)$aggregateData['score'] : round(($ashtakootScore / 36) * 100);

            // Tab 1: Ashtakoot Guna Milan Items (Image 2)
            $ashtakootDefinitions = [
                'Varna'          => ['key' => 'varna',       'score_key' => 'varna',       'default_desc' => 'spiritual compatibility'],
                'Vasya'          => ['key' => 'vasya',       'score_key' => 'vasya',       'default_desc' => 'mutual attraction'],
                'Tara'           => ['key' => 'tara',        'score_key' => 'tara',        'default_desc' => 'indicates the wellbeing and longevity'],
                'Yoni'           => ['key' => 'yoni',        'score_key' => 'yoni',        'default_desc' => 'sensuous nature and characteristics'],
                'Rasi AdhiPathi' => ['key' => 'grahamaitri', 'score_key' => 'grahamaitri', 'default_desc' => 'reflects the mental compatibility'],
                'Gana'           => ['key' => 'gana',        'score_key' => 'gana',        'default_desc' => 'impacts the compatibility levels'],
                'Rasi'           => ['key' => 'bhakoot',     'score_key' => 'bhakoot',     'default_desc' => 'emotional compatibility'],
                'Nadi'           => ['key' => 'nadi',        'score_key' => 'nadi',        'default_desc' => 'health matters and metabolism'],
            ];

            $ashtakootItems = [];
            foreach ($ashtakootDefinitions as $label => $def) {
                $raw = $ashtakootData[$def['key']] ?? [];
                $score = isset($raw[$def['score_key']]) ? (float)$raw[$def['score_key']] : (isset($raw['score']) ? (float)$raw['score'] : 0);
                $fullScore = isset($raw['full_score']) ? (float)$raw['full_score'] : (isset($raw['max_score']) ? (float)$raw['max_score'] : 1);
                $desc = $raw['description'] ?? $def['default_desc'];

                $ashtakootItems[] = [
                    'key'         => $def['key'],
                    'guna'        => $label,
                    'name'        => $label,
                    'points'      => $score . '/' . $fullScore,
                    'score'       => $score,
                    'max_score'   => $fullScore,
                    'full_score'  => $fullScore,
                    'description' => $desc,
                    'boy'         => $raw['boy_' . $def['key']] ?? ($raw['boy'] ?? ''),
                    'girl'        => $raw['girl_' . $def['key']] ?? ($raw['girl'] ?? ''),
                    'data'        => $raw,
                ];
            }

            // Tab 2: Dashakoot Guna Milan Items (Image 3)
            $dashakootDefinitions = [
                'Dina'           => ['key' => 'dina',     'score_key' => 'dina',     'default_desc' => 'good health and prosperity'],
                'Gana'           => ['key' => 'gana',     'score_key' => 'gana',     'default_desc' => 'Temperament'],
                'Mahendra'       => ['key' => 'mahendra', 'score_key' => 'mahendra', 'default_desc' => 'Progeny'],
                'Sthree Dheerga' => ['key' => 'sthree',   'score_key' => 'sthree',   'default_desc' => 'Accumulation of wealth'],
                'Yoni'           => ['key' => 'yoni',     'score_key' => 'yoni',     'default_desc' => 'Intimacy'],
                'Rasi'           => ['key' => 'rasi',     'score_key' => 'rasi',     'default_desc' => 'continuation of progeny'],
                'Rasi Adhipathi' => ['key' => 'rasiathi', 'score_key' => 'rasiathi', 'default_desc' => 'Friendship'],
                'Vasya'          => ['key' => 'vasya',    'score_key' => 'vasya',    'default_desc' => 'Innate Giving / Attraction towards each other'],
                'Rajju'          => ['key' => 'rajju',    'score_key' => 'rajju',    'default_desc' => "Husband's longevity"],
                'Vedha'          => ['key' => 'vedha',    'score_key' => 'vedha',    'default_desc' => 'Avoiding Pitfalls'],
            ];

            $dashakootItems = [];
            foreach ($dashakootDefinitions as $label => $def) {
                $raw = $dashakootData[$def['key']] ?? [];
                $score = isset($raw[$def['score_key']]) ? (float)$raw[$def['score_key']] : (isset($raw['score']) ? (float)$raw['score'] : 0);
                $fullScore = isset($raw['full_score']) ? (float)$raw['full_score'] : (isset($raw['max_score']) ? (float)$raw['max_score'] : 1);
                $desc = $raw['description'] ?? $def['default_desc'];

                $dashakootItems[] = [
                    'key'         => $def['key'],
                    'guna'        => $label,
                    'name'        => $label,
                    'points'      => $score . '/' . $fullScore,
                    'score'       => $score,
                    'max_score'   => $fullScore,
                    'full_score'  => $fullScore,
                    'description' => $desc,
                    'boy'         => $raw['boy_star'] ?? ($raw['boy_' . $def['key']] ?? ($raw['boy'] ?? '')),
                    'girl'        => $raw['girl_star'] ?? ($raw['girl_' . $def['key']] ?? ($raw['girl'] ?? '')),
                    'data'        => $raw,
                ];
            }

            // Tab 1 & 2: Astro Details Comparison Table (Images 2 & 3)
            $boyAstroRaw  = $ashtakootData['boy_astro_details'] ?? ($dashakootData['boy_astro_details'] ?? []);
            $girlAstroRaw = $ashtakootData['girl_astro_details'] ?? ($dashakootData['girl_astro_details'] ?? []);

            $boyAstroFormatted  = $this->formatAstroDetails($boyAstroRaw, $maleRcd->name);
            $girlAstroFormatted = $this->formatAstroDetails($girlAstroRaw, $femaleRcd->name);

            $astroRows = [
                ['attribute' => 'Name',              'boy' => $maleRcd->name,                                'girl' => $femaleRcd->name],
                ['attribute' => 'Gana',              'boy' => $boyAstroFormatted['gana'],                    'girl' => $girlAstroFormatted['gana']],
                ['attribute' => 'Yoni',              'boy' => $boyAstroFormatted['yoni'],                    'girl' => $girlAstroFormatted['yoni']],
                ['attribute' => 'Vasya',             'boy' => $boyAstroFormatted['vasya'],                   'girl' => $girlAstroFormatted['vasya']],
                ['attribute' => 'Nadi',              'boy' => $boyAstroFormatted['nadi'],                    'girl' => $girlAstroFormatted['nadi']],
                ['attribute' => 'Varna',             'boy' => $boyAstroFormatted['varna'],                   'girl' => $girlAstroFormatted['varna']],
                ['attribute' => 'Paya',              'boy' => $boyAstroFormatted['paya'],                    'girl' => $girlAstroFormatted['paya']],
                ['attribute' => 'Tatva',             'boy' => $boyAstroFormatted['tatva'],                   'girl' => $girlAstroFormatted['tatva']],
                ['attribute' => 'Birth Dasa',        'boy' => $boyAstroFormatted['birth_dasa'],              'girl' => $girlAstroFormatted['birth_dasa']],
                ['attribute' => 'Current Dasa',      'boy' => $boyAstroFormatted['current_dasa'],            'girl' => $girlAstroFormatted['current_dasa']],
                ['attribute' => 'Rasi',              'boy' => $boyAstroFormatted['rasi'],                    'girl' => $girlAstroFormatted['rasi']],
                ['attribute' => 'Birth Dasa Time',   'boy' => $boyAstroFormatted['birth_dasa_time'],         'girl' => $girlAstroFormatted['birth_dasa_time']],
                ['attribute' => 'Current Dasa Time', 'boy' => $boyAstroFormatted['current_dasa_time'],       'girl' => $girlAstroFormatted['current_dasa_time']],
                ['attribute' => 'Lucky Gem',         'boy' => $boyAstroFormatted['lucky_gem'],               'girl' => $girlAstroFormatted['lucky_gem']],
                ['attribute' => 'Lucky Number',      'boy' => $boyAstroFormatted['lucky_number'],            'girl' => $girlAstroFormatted['lucky_number']],
                ['attribute' => 'Lucky Color',       'boy' => $boyAstroFormatted['lucky_color'],             'girl' => $girlAstroFormatted['lucky_color']],
                ['attribute' => 'Lucky Letter',      'boy' => $boyAstroFormatted['lucky_letter'],            'girl' => $girlAstroFormatted['lucky_letter']],
                ['attribute' => 'Lucky Name Start',  'boy' => $boyAstroFormatted['lucky_name_start'],        'girl' => $girlAstroFormatted['lucky_name_start']],
                ['attribute' => 'Nakshatra Pada',    'boy' => $boyAstroFormatted['nakshatra_pada'],          'girl' => $girlAstroFormatted['nakshatra_pada']],
                ['attribute' => 'Ascendant Sign',    'boy' => $boyAstroFormatted['ascendant_sign'],          'girl' => $girlAstroFormatted['ascendant_sign']],
                ['attribute' => 'Nakshatra',         'boy' => $boyAstroFormatted['nakshatra'],               'girl' => $girlAstroFormatted['nakshatra']],
            ];

            $astroDetails = [
                'boy'  => $boyAstroFormatted,
                'girl' => $girlAstroFormatted,
                'rows' => $astroRows,
            ];

            // Tab 3: Aggregate Match Cards & Dosha (Image 4)
            $mangalPoints   = $aggregateData['mangaldosh_points'] ?? [];
            $pitraPoints    = $aggregateData['pitradosh_points'] ?? [];
            $kaalsarpPoints = $aggregateData['kaalsarp_points'] ?? [];
            $saturnPoints   = $aggregateData['manglikdosh_saturn_points'] ?? [];
            $rahuketuPoints = $aggregateData['manglikdosh_rahuketu_points'] ?? [];

            $aggregateCards = [
                [
                    'key'         => 'ashtakoot',
                    'title'       => 'Ashtakoot',
                    'name'        => 'Ashtakoot Match',
                    'score'       => $ashtakootScore,
                    'max_score'   => 36,
                    'points'      => $ashtakootScore . '/36',
                    'description' => "Ashtakoot compatibility score is {$ashtakootScore} out of 36.",
                ],
                [
                    'key'         => 'dashakoot',
                    'title'       => 'Dashakoot',
                    'name'        => 'Dashakoot Match',
                    'score'       => $dashakootScore,
                    'max_score'   => 10,
                    'points'      => $dashakootScore . '/10',
                    'description' => "Dashakoot compatibility score is {$dashakootScore} out of 10.",
                ],
                [
                    'key'         => 'mangaldosh',
                    'title'       => 'Mangal Dosh',
                    'name'        => 'Mangal Dosh',
                    'description' => $aggregateData['mangaldosh'] ?? '',
                    'boy'         => $mangalPoints['boy'] ?? 0,
                    'girl'        => $mangalPoints['girl'] ?? 0,
                    'points'      => $mangalPoints,
                ],
                [
                    'key'         => 'pitradosh',
                    'title'       => 'Pitra Dosh',
                    'name'        => 'Pitra Dosh',
                    'description' => $aggregateData['pitradosh'] ?? '',
                    'boy'         => !empty($pitraPoints['boy']),
                    'girl'        => !empty($pitraPoints['girl']),
                    'points'      => $pitraPoints,
                ],
                [
                    'key'         => 'kaalsarpdosh',
                    'title'       => 'Kaalsarp Dosh',
                    'name'        => 'Kaalsarp Dosh',
                    'description' => $aggregateData['kaalsarpdosh'] ?? '',
                    'boy'         => !empty($kaalsarpPoints['boy']),
                    'girl'        => !empty($kaalsarpPoints['girl']),
                    'points'      => $kaalsarpPoints,
                ],
                [
                    'key'         => 'manglikdosh_saturn',
                    'title'       => 'Manglik Dosh Saturn',
                    'name'        => 'Manglik Dosh Saturn',
                    'description' => $aggregateData['manglikdosh_saturn'] ?? '',
                    'boy'         => !empty($saturnPoints['boy']),
                    'girl'        => !empty($saturnPoints['girl']),
                    'points'      => $saturnPoints,
                ],
                [
                    'key'         => 'manglikdosh_rahuketu',
                    'title'       => 'Manglik Dosh Rahuketu',
                    'name'        => 'Manglik Dosh Rahuketu',
                    'description' => $aggregateData['manglikdosh_rahuketu'] ?? '',
                    'boy'         => !empty($rahuketuPoints['boy']),
                    'girl'        => !empty($rahuketuPoints['girl']),
                    'points'      => $rahuketuPoints,
                ],
            ];

            // Tab 4: Nakshatra (Image 5)
            $nakshatraTab = [
                'boy' => [
                    'name'           => $boyAstroFormatted['nakshatra'],
                    'pada'           => $boyAstroFormatted['nakshatra_pada'],
                    'ascendant_name' => $boyAstroFormatted['ascendant_sign'],
                    'ascendant'      => $boyAstroFormatted['ascendant_sign'],
                    'planet'         => $ashtakootData['boy_planetary_details'] ?? [],
                ],
                'girl' => [
                    'name'           => $girlAstroFormatted['nakshatra'],
                    'pada'           => $girlAstroFormatted['nakshatra_pada'],
                    'ascendant_name' => $girlAstroFormatted['ascendant_sign'],
                    'ascendant'      => $girlAstroFormatted['ascendant_sign'],
                    'planet'         => $ashtakootData['girl_planetary_details'] ?? [],
                ],
                'score'     => $dashakootScore,
                'max_score' => 10,
                'items'     => $dashakootItems,
            ];

            $ashtakootQuality = $ashtakootScore >= 28 ? 'excellent' : ($ashtakootScore >= 18 ? 'very good' : ($ashtakootScore >= 12 ? 'average' : 'below average'));
            $ashtakootSummary = "Your score as per ashtakoot match is {$ashtakootScore} out of 36. This is a {$ashtakootQuality} match.";

            $dashakootQuality = $dashakootScore >= 8 ? 'excellent' : ($dashakootScore >= 6 ? 'Good match' : ($dashakootScore >= 4 ? 'Moderate match' : 'Low match'));
            $dashakootSummary = "Your score as per dashakoot match is {$dashakootScore} out of 10, {$dashakootQuality}";

            return response()->json([
                'message'            => 'Boys and girls matching details fetched successfully',
                'status'             => 200,
                'data'               => $ashtakootData,
                'recordList'         => $ashtakootResult,
                'ashtakoot'          => $ashtakootData,
                'dashakoot'          => $dashakootData,
                'aggregate'          => $aggregateData,
                'total_score'        => round($ashtakootScore, 2),
                'max_score'          => 36,
                'girlMangalikRpt'    => $doshaData,
                'boyManaglikRpt'     => $doshaData,

                // Tab 1: Ashtakoot
                'ashtakoot_match'    => [
                    'score'              => $ashtakootScore,
                    'max_score'          => 36,
                    'summary'            => $ashtakootSummary,
                    'bot_response'       => $ashtakootData['bot_response'] ?? $ashtakootSummary,
                    'items'              => $ashtakootItems,
                    'data'               => $ashtakootData,
                    // Astro Details embedded inside tab for Flutter apps that read from here
                    'astro_details'      => $astroDetails,
                    'boy_astro_details'  => $astroDetails['boy'],
                    'girl_astro_details' => $astroDetails['girl'],
                    'boyDetails'         => $astroDetails['boy'],
                    'girlDetails'        => $astroDetails['girl'],
                ],

                // Tab 2: Dashakoot
                'dashakoot_match'    => [
                    'score'              => $dashakootScore,
                    'max_score'          => 10,
                    'summary'            => $dashakootSummary,
                    'bot_response'       => $dashakootData['bot_response'] ?? $dashakootSummary,
                    'items'              => $dashakootItems,
                    'data'               => $dashakootData,
                    // Astro Details embedded inside tab for Flutter apps that read from here
                    'astro_details'      => $astroDetails,
                    'boy_astro_details'  => $astroDetails['boy'],
                    'girl_astro_details' => $astroDetails['girl'],
                    'boyDetails'         => $astroDetails['boy'],
                    'girlDetails'        => $astroDetails['girl'],
                ],

                // Tab 3: Aggregate
                'aggregate_match'    => [
                    'score'             => $aggregateScore,
                    'max_score'         => 100,
                    'ashtakoot_score'   => $aggregateData['ashtakoot_score'] ?? ($ashtakootScore . '/36'),
                    'dashakoot_score'   => $aggregateData['dashkoot_score'] ?? ($dashakootScore . '/10'),
                    'summary'           => $aggregateData['extended_response'] ?? ($aggregateData['bot_response'] ?? ''),
                    'bot_response'      => $aggregateData['bot_response'] ?? '',
                    'extended_response' => $aggregateData['extended_response'] ?? '',
                    'cards'             => $aggregateCards,
                    'data'              => $aggregateData,
                ],

                // Tab 4: Nakshatra
                'nakshatra'          => $nakshatraTab,

                // Astro Details (Tabs 1 & 2)
                'astro_details'      => $astroDetails,
                'astroDetails'       => $astroDetails,
                'boy_astro_details'  => $astroDetails['boy'],
                'girl_astro_details' => $astroDetails['girl'],

                // Dosha details
                'dosha'              => [
                    'boy'  => $doshaData,
                    'girl' => $doshaData,
                    'data' => $doshaData,
                ],

                'nakshatra_options'  => $this->nakshatraCatalog(),
                'callsRemaining'     => $ashtakootResult['callsRemaining'] ?? null,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
                'status'  => 500,
            ], 500);
        }
    }

    private function normalizeDate($raw)
    {
        if (empty($raw)) return date('Y-m-d');
        $raw = trim((string)$raw);
        if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $raw, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $raw, $m)) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }
        $ts = strtotime($raw);
        return $ts ? date('Y-m-d', $ts) : date('Y-m-d');
    }

    private function resolveCoordinates($place, $reqLat = null, $reqLon = null)
    {
        if (!empty($reqLat) && !empty($reqLon) && is_numeric($reqLat) && is_numeric($reqLon)) {
            return ['lat' => (float)$reqLat, 'lon' => (float)$reqLon];
        }
        if (empty($place)) {
            return ['lat' => 22.7295, 'lon' => 87.5142];
        }
        $placeTrim = trim((string)$place);
        // Avoid double "India" suffix
        $query = preg_match('/india/i', $placeTrim) ? $placeTrim : ($placeTrim . ', India');
        $geo = getLatLongFromCity($query);
        if ($geo && !empty($geo['lat']) && !empty($geo['lon'])) {
            return ['lat' => (float)$geo['lat'], 'lon' => (float)$geo['lon']];
        }
        // Fallback: without suffix
        $geo2 = getLatLongFromCity($placeTrim);
        if ($geo2 && !empty($geo2['lat']) && !empty($geo2['lon'])) {
            return ['lat' => (float)$geo2['lat'], 'lon' => (float)$geo2['lon']];
        }
        // Fallback: first comma-separated token
        $parts = explode(',', $placeTrim);
        if (count($parts) > 1) {
            $geo3 = getLatLongFromCity(trim($parts[0]) . ', India');
            if ($geo3 && !empty($geo3['lat']) && !empty($geo3['lon'])) {
                return ['lat' => (float)$geo3['lat'], 'lon' => (float)$geo3['lon']];
            }
        }
        return ['lat' => 28.6139, 'lon' => 77.2090];
    }

    private function formatAstroDetails(array $raw, string $name = ''): array
    {
        // Helper: extract first element of array, or return as string
        $arrFirst = function ($val) {
            if (is_array($val) && !empty($val)) {
                $first = array_values(array_filter($val, fn($v) => $v !== null && $v !== ''))[0] ?? null;
                return $first !== null ? (string)$first : '-';
            }
            $str = (string)($val ?? '');
            return $str !== '' ? $str : '-';
        };

        // Helper: return as proper array (for lucky_ fields that Flutter may expect as list)
        $toArray = function ($val) {
            if (is_array($val)) {
                return array_values(array_filter(
                    array_map(fn($v) => is_array($v) ? json_encode($v) : (string)$v, $val),
                    fn($v) => $v !== ''
                ));
            }
            $str = trim((string)($val ?? ''));
            if ($str === '' || $str === '-') return [];
            // If already like "[Foo, Bar]" strip brackets and split
            if (str_starts_with($str, '[') && str_ends_with($str, ']')) {
                $inner = substr($str, 1, -1);
                return array_values(array_filter(array_map('trim', explode(',', $inner))));
            }
            return [$str];
        };

        $luckyGemArr    = $toArray($raw['lucky_gem'] ?? null);
        $luckyNumArr    = $toArray($raw['lucky_num'] ?? ($raw['lucky_number'] ?? null));
        $luckyColorArr  = $toArray($raw['lucky_colors'] ?? ($raw['lucky_color'] ?? null));
        $luckyLetterArr = $toArray($raw['lucky_letters'] ?? ($raw['lucky_letter'] ?? null));
        $luckyNameArr   = $toArray($raw['lucky_name_start'] ?? null);

        return [
            'name'              => $name ?: ($raw['name'] ?? '-'),
            'gana'              => is_array($raw['gana'] ?? null) ? ($raw['gana']['gana'] ?? '-') : (string)($raw['gana'] ?? '-'),
            'yoni'              => is_array($raw['yoni'] ?? null) ? ($raw['yoni']['yoni'] ?? '-') : (string)($raw['yoni'] ?? '-'),
            'vasya'             => is_array($raw['vasya'] ?? null) ? ($raw['vasya']['vasya'] ?? '-') : (string)($raw['vasya'] ?? '-'),
            'nadi'              => is_array($raw['nadi'] ?? null) ? ($raw['nadi']['nadi'] ?? '-') : (string)($raw['nadi'] ?? '-'),
            'varna'             => is_array($raw['varna'] ?? null) ? ($raw['varna']['varna'] ?? '-') : (string)($raw['varna'] ?? '-'),
            'paya'              => (string)($raw['paya'] ?? '-'),
            'tatva'             => (string)($raw['tatva'] ?? '-'),
            'birth_dasa'        => (string)($raw['birth_dasa'] ?? '-'),
            'current_dasa'      => (string)($raw['current_dasa'] ?? '-'),
            'rasi'              => (string)($raw['rasi'] ?? '-'),
            'birth_dasa_time'   => (string)($raw['birth_dasa_time'] ?? '-'),
            'current_dasa_time' => trim((string)($raw['current_dasa_time'] ?? '-')),
            // Lucky fields returned BOTH as array (for Flutter list widgets) and as string (for text display)
            'lucky_gem'         => $luckyGemArr,
            'lucky_gem_str'     => implode(', ', $luckyGemArr) ?: '-',
            'lucky_number'      => $luckyNumArr,
            'lucky_number_str'  => implode(', ', $luckyNumArr) ?: '-',
            'lucky_color'       => $luckyColorArr,
            'lucky_color_str'   => implode(', ', $luckyColorArr) ?: '-',
            'lucky_letter'      => $luckyLetterArr,
            'lucky_letter_str'  => implode(', ', $luckyLetterArr) ?: '-',
            'lucky_name_start'  => $luckyNameArr,
            'lucky_name_start_str' => implode(', ', $luckyNameArr) ?: '-',
            // Aliases for backward compatibility
            'lucky_num'         => $luckyNumArr,
            'lucky_colors'      => $luckyColorArr,
            'lucky_letters'     => $luckyLetterArr,
            'nakshatra_pada'    => (string)($raw['nakshatra_pada'] ?? '-'),
            'ascendant_sign'    => (string)($raw['ascendant_sign'] ?? '-'),
            'nakshatra'         => (string)($raw['nakshatra'] ?? '-'),
        ];
    }

    private function nakshatraCatalog(): array
    {
        return collect([
                'Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra',
                'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'Purvaphalguni',
                'Uttaraphalguni', 'Hasta', 'Chitra', 'Swati', 'Vishakha',
                'Anuradha', 'Jyeshtha', 'Mula', 'Purvashadha', 'Uttarashadha',
                'Shravana', 'Dhanishta', 'Shatabhisha', 'Purvabhadrapada',
                'Uttarabhadrapada', 'Revati',
            ])->values()->map(function ($name, $index) {
                return [
                    'id'   => $index + 1,
                    'name' => $name,
                    'icon' => null,
                ];
            })->all();
    }

    private function firstNestedValue($source, array $keys)
    {
        if (!is_array($source)) {
            return null;
        }

        foreach ($keys as $key) {
            if (array_key_exists($key, $source) && $source[$key] !== null && $source[$key] !== '') {
                return $source[$key];
            }
        }

        foreach ($source as $value) {
            if (is_array($value)) {
                $found = $this->firstNestedValue($value, $keys);
                if ($found !== null && $found !== '') {
                    return $found;
                }
            }
        }

        return null;
    }

    private function findPlanet($source, string $planetName): array
    {
        if (!is_array($source)) {
            return [];
        }

        if (isset($source[$planetName]) && is_array($source[$planetName])) {
            return $source[$planetName];
        }

        foreach ($source as $item) {
            if (
                is_array($item) &&
                isset($item['name']) &&
                strcasecmp((string) $item['name'], $planetName) === 0
            ) {
                return $item;
            }
        }

        return [];
    }

    private function planetNakshatra(array $planet)
    {
        if (isset($planet['nakshatra']['name'])) {
            return $planet['nakshatra']['name'];
        }

        return $planet['nakshatra_name']
            ?? $planet['nakshatra']
            ?? null;
    }

    private function matchingAstroDetails(
        $kundali,
        array $matchingData,
        array $planetData,
        array $ascendantData,
        $nakshatra,
        $pada,
        $ascendant
    ): array {
        $genderKey = strtolower((string) ($kundali->gender ?? '')) === 'female' ? 'girl' : 'boy';
        $raw = $matchingData[$genderKey . '_astro_details'] ?? [];
        return $this->formatAstroDetails($raw, (string)($kundali->name ?? ''));
    }

    private function matchingItems($source, array $definitions): array
    {
        $items = [];

        foreach ($definitions as $label => $key) {
            $item = is_array($source) && isset($source[$key]) && is_array($source[$key])
                ? $source[$key]
                : [];

            if (!$item) {
                continue;
            }

            $items[] = [
                'key' => $key,
                'name' => $label,
                'boy' => $this->firstNestedValue($item, ['boy', 'boy_' . $key, 'male', 'male_' . $key]),
                'girl' => $this->firstNestedValue($item, ['girl', 'girl_' . $key, 'female', 'female_' . $key]),
                'score' => $this->firstNestedValue($item, [$key, 'score', 'points', 'value']),
                'max_score' => $this->firstNestedValue($item, ['full_score', 'max_score', 'maximum_points']),
                'description' => $this->firstNestedValue($item, ['description', 'meaning', 'details']),
                'data' => $item,
            ];
        }

        return $items;
    }


    // Get Kundali Report
   public function getKundaliReport(Request $req)
{
    try {
        // Fetching input data
        $data = $req->only(['kundali_id','lang','userId']);


        // Fetching API key from the database
        $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();

        // Fetching the user's kundali details
        $maleRcd = Kundali::where('id', $req->kundali_id)->first();

        $intakeForm=DB::table('intakeform')->where('userId',$req->userId)->latest()->first();

        if($intakeForm && $intakeForm->latitude && $intakeForm->longitude && $intakeForm->timezone){

            $maleRcd = (object) [
                'name' => $intakeForm->name,
                'gender' => $intakeForm->gender,
                'birthDate' => $intakeForm->birthDate,
                'birthTime' => date('H:i',strtotime($intakeForm->birthTime)),
                'latitude' => $intakeForm->latitude,
                'longitude' => $intakeForm->longitude,
                'birthPlace' => $intakeForm->birthPlace,
                'timezone' => $intakeForm->timezone,
            ];

        }

        if (!$maleRcd) {
            return response()->json([
                'status' => 400,
                'message' => 'Kundali record not found.'
            ], 400);
        }

        // List of divisional charts to retrieve
        $divs = [
        'D1', 'D2', 'D3', 'D4', 'D5', 'D7', 'D8', 'D9', 'D10',
        'D12', 'D16', 'D20', 'D24', 'D27', 'D40', 'D45', 'D60', 'D30',
        'chalit', 'sun', 'moon', 'kp_chalit'
    ];
     $apiUrl = 'https://api.vedicastroapi.com/v3-json/horoscope/chart-image?';

    $results = [];

    foreach ($divs as $div) {
        // Build query parameters for each request
        $queryParams = http_build_query([
            'name' => $maleRcd->name,
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => date('H:i',strtotime($maleRcd->birthTime)),
            'lat' => $maleRcd->latitude,
            'lon' =>$maleRcd->longitude,
            'tz' => $maleRcd->timezone,
            'div' => $div,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
            'font_size' => 14,
            'font_style' => 'roboto',
            'style' => 'north',
            'color' => '#F0D08D',
            'size'=>'300',
            'stroke'=>2,
            'colorful_planets'=>1
        ]);

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $apiUrl . $queryParams,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ));

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            $error_msg = curl_error($curl);
            // Handle error as needed, log or return error
            return "Error fetching chart for div $div: $error_msg";
        }

        curl_close($curl);

        // Extract SVG content from the response
        if (preg_match('/<svg.*?<\/svg>/s', $response, $matches)) {
            $results[$div] = $matches[0];
        } else {
            $results[$div] = "No SVG found for div $div";
        }
    }

        // Fetch other horoscope details
        $personal = Http::get('https://api.vedicastroapi.com/v3-json/horoscope/personal-characteristics', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => date('H:i',strtotime($maleRcd->birthTime)),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en"
        ]);

        if ($personal->failed() || !is_array($personal->json())) {
            return response()->json([
                'message' => $personal->body(),
                'status' => 400,
                'error' => true
            ], 400);
        }

        $ascendant = Http::get('https://api.vedicastroapi.com/v3-json/horoscope/ascendant-report', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => date('H:i',strtotime($maleRcd->birthTime)),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en"
        ]);

        $ashtakvarga = Http::get('https://api.vedicastroapi.com/v3-json/horoscope/ashtakvarga', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => date('H:i',strtotime($maleRcd->birthTime)),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en"
        ]);

         $binnashtakvarga = Http::get('https://api.vedicastroapi.com/v3-json/horoscope/binnashtakvarga', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
            'planet'=>"Sun",
        ]);

        $planet = Http::get('https://api.vedicastroapi.com/v3-json/horoscope/planet-details', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en"
        ]);


        //
         $maha_dasha = Http::get('https://api.vedicastroapi.com/v3-json/dashas/maha-dasha', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
        ]);
        $maha_dasha_predictions = Http::get('https://api.vedicastroapi.com/v3-json/dashas/maha-dasha-predictions', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
        ]);
        $antar_dasha = Http::get('https://api.vedicastroapi.com/v3-json/dashas/antar-dasha', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
        ]);
        $char_dasha = Http::get('https://api.vedicastroapi.com/v3-json/dashas/char-dasha-current', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
        ]);
        $char_dasha_main = Http::get('https://api.vedicastroapi.com/v3-json/dashas/char-dasha-main', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
        ]);

        $yogini_dasha_main = Http::get('https://api.vedicastroapi.com/v3-json/dashas/yogini-dasha-main', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
        ]);
            $paryantar_dasha = Http::get('https://api.vedicastroapi.com/v3-json/dashas/paryantar-dasha', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",
        ]);


         $mangal_dosh = Http::get('https://api.vedicastroapi.com/v3-json/dosha/mangal-dosh', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",

        ]);

         $kaalsarp_dosh = Http::get('https://api.vedicastroapi.com/v3-json/dosha/kaalsarp-dosh', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",

        ]);

         $manglik_dosh = Http::get('https://api.vedicastroapi.com/v3-json/dosha/manglik-dosh', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",

        ]);

         $pitra_dosh = Http::get('https://api.vedicastroapi.com/v3-json/dosha/pitra-dosh', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",

        ]);

         $papasamaya = Http::get('https://api.vedicastroapi.com/v3-json/dosha/papasamaya', [
            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
            'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
            'tz' => $maleRcd->timezone,
            'lat' => $maleRcd->latitude,
            'lon' => $maleRcd->longitude,
            'api_key' => $api_key->value,
            'lang' => $req->lang ?? "en",

        ]);


        $planetss = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Saturn', 'Jupiter', 'Rahu', 'Ketu'];
        $planet_reports = [];

        foreach ($planetss as $planets) {
            $response = Http::get('https://api.vedicastroapi.com/v3-json/horoscope/planet-report', [
                'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
                'tob' => Carbon::parse($maleRcd->birthTime)->format('H:i'),
                'tz' => $maleRcd->timezone,
                'lat' => $maleRcd->latitude,
                'lon' => $maleRcd->longitude,
                'api_key' => $api_key->value,
                'lang' => $req->language,
                'planet' => $planets
            ]);

            $planet_reports[$planets] = $response->json(); // Store the response data keyed by planet name
        }




        return response()->json([
            'message' => 'Kundali Report Fetched Successfully',
            'recordList' => $maleRcd,
            'personal' => $personal->json(),

            'ashtakvarga' => $ashtakvarga->json(),
            'binnashtakvarga' => $binnashtakvarga->json(),
            'planet' => $planet->json(),
            'charts' => $results,
            'mahaDasha' => $maha_dasha->json(),
            'mahaDashaPrediction' => $maha_dasha_predictions->json(),
            'antarDasha' => $antar_dasha->json(),
            'charDashaCurrent' => $char_dasha->json(),
            'charDashaMain' => $char_dasha_main->json(),
            'yoginiDashaMain' => $yogini_dasha_main->json(),
            'paryantarDasha' => $paryantar_dasha->json(),
             'mangalDosh' => $mangal_dosh->json(),
            'kaalsarpDosh' => $kaalsarp_dosh->json(),
            'manglikDosh' => $manglik_dosh->json(),
            'pitraDosh' => $pitra_dosh->json(),
            'papasamayaDosh' => $papasamaya->json(),
            'ascendantReport' => $ascendant->json(),
            'planetReport'=>$planet_reports,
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

    /**
     * Return Kundli Matching PDF pricing breakdown (Price Rs 99 + 18% GST = Rs 116.82)
     * and the authenticated customer's available wallet balance.
     */
    public function getMatchingPdfPrice(Request $req)
    {
        $auth = resolveUserAndToken($req);
        $user = $auth['user'] ?? null;
        if (!$user || empty($auth['token'])) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
        }

        $basePrice = 99.00;
        $gstRate = 18;
        $gstAmount = round($basePrice * ($gstRate / 100), 2);
        $totalPayable = round($basePrice + $gstAmount, 2);
        $balances = WalletBalanceService::getBalances((int) $user->id);

        return response()->json([
            'status' => 200,
            'message' => 'Matching report price fetched successfully',
            'data' => [
                'name' => 'Matching Report',
                'price' => $basePrice,
                'gst_percentage' => $gstRate,
                'gst_amount' => $gstAmount,
                'total_payable' => $totalPayable,
                'currency' => 'INR',
                'languages' => [
                    ['code' => 'en', 'label' => 'English'],
                    ['code' => 'hi', 'label' => 'Hindi'],
                ],
                'wallet_balance' => (float) ($balances['wallet_balance'] ?? 0),
                'main_balance' => (float) ($balances['customer_funded_balance'] ?? 0),
                'cashback_balance' => (float) ($balances['cashback_balance'] ?? 0),
            ],
        ], 200);
    }

    /**
     * Generate and download the paid Kundli Matching PDF (Rs 99 + 18% GST = Rs 116.82).
     */
    /** The logged-in customer's own matches, newest first; the same couple with the same birth details is listed once. */
    public function myMatchings(Request $req)
    {
        $user = resolveUserAndToken($req)['user'] ?? null;
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
        }

        // Matches do not store which kundlis they created, so those are found by the same birth details.
        $kundalis = Kundali::query()
            ->where('createdBy', (string) $user->id)
            ->where('forMatch', '1')
            ->orderBy('id')
            ->get(['id', 'name', 'gender', 'birthDate', 'birthTime', 'birthPlace'])
            ->mapWithKeys(fn ($k) => [$k->gender . '|' . $this->personKey($k->name, $k->birthDate, $k->birthTime, $k->birthPlace) => $k->id]);

        $matches = [];
        foreach ($this->ownMatchings($user->id)->orderByDesc('id')->limit(200)->get() as $m) {
            $key = $this->matchingKey($m);
            if (isset($matches[$key])) {
                continue;
            }
            $matches[$key] = [
                'id' => (string) $m->id,
                'matching_id' => $m->id,
                'male_kundli_id' => $kundalis['Male|' . $this->personKey($m->boyName, $m->boyBirthDate, $m->boyBirthTime, $m->boyBirthPlace)] ?? null,
                'female_kundli_id' => $kundalis['Female|' . $this->personKey($m->girlName, $m->girlBirthDate, $m->girlBirthTime, $m->girlBirthPlace)] ?? null,
                'boy_name' => $m->boyName,
                'boy_birth_date' => date('d-m-Y', strtotime($this->normalizeDate($m->boyBirthDate))),
                'boy_birth_time' => $m->boyBirthTime,
                'boy_birth_place' => $m->boyBirthPlace,
                'girl_name' => $m->girlName,
                'girl_birth_date' => date('d-m-Y', strtotime($this->normalizeDate($m->girlBirthDate))),
                'girl_birth_time' => $m->girlBirthTime,
                'girl_birth_place' => $m->girlBirthPlace,
                'created_at' => $m->created_at ? Carbon::parse($m->created_at)->toIso8601String() : null,
            ];
        }

        return response()->json(['status' => 200, 'recordList' => array_values($matches)]);
    }

    /** Hides a match (and its repeats) from the customer's list. Rows are kept: paid PDFs take their names from them. */
    public function deleteMyMatching(Request $req)
    {
        $user = resolveUserAndToken($req)['user'] ?? null;
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
        }
        $matches = $this->ownMatchings($user->id)->get();
        $match = $matches->firstWhere('id', (int) $req->input('matching_id'));
        if (!$match) {
            return response()->json(['message' => 'Match not found', 'status' => 404], 404);
        }
        $key = $this->matchingKey($match);
        KundaliMatching::whereIn('id', $matches->filter(fn ($m) => $this->matchingKey($m) === $key)->pluck('id'))
            ->update(['isDelete' => 1]);

        return response()->json(['message' => 'Match deleted', 'status' => 200]);
    }

    private function ownMatchings($userId)
    {
        return KundaliMatching::query()
            ->where('createdBy', (string) $userId)
            ->where(fn ($q) => $q->whereNull('isDelete')->orWhere('isDelete', 0));
    }

    private function matchingKey($m): string
    {
        return $this->personKey($m->boyName, $m->boyBirthDate, $m->boyBirthTime, $m->boyBirthPlace)
            . '|' . $this->personKey($m->girlName, $m->girlBirthDate, $m->girlBirthTime, $m->girlBirthPlace);
    }

    private function personKey($name, $date, $time, $place): string
    {
        $timestamp = strtotime((string) $time);

        return mb_strtolower(implode('|', [trim((string) $name), $this->normalizeDate($date), $timestamp ? date('H:i', $timestamp) : $time, trim((string) $place)]));
    }

    /** Every matching report PDF the logged-in customer has paid for, newest first. */
    public function myMatchingPdfs(Request $req)
    {
        $user = resolveUserAndToken($req)['user'] ?? null;
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
        }

        $payments = DB::table('wallet_ledger')
            ->where('user_id', $user->id)
            ->where('service_type', 'kundali_matching_pdf')
            ->where('direction', 'debit')
            ->orderByDesc('id')
            ->get(['transaction_ref', 'reference_id', 'description', 'created_at']);
        // reference_id comes from the app: only use names of the customer's own matchings.
        $matchings = KundaliMatching::query()
            ->whereIn('id', $payments->pluck('reference_id')->filter()->unique())
            ->where('createdBy', $user->id)
            ->get(['id', 'boyName', 'girlName'])
            ->keyBy('id');

        $pdfs = [];
        foreach ($payments as $payment) {
            // Payments made before the file name was part of the reference cannot be matched to a file.
            if (!preg_match('/^kundali_matching_pdf_([0-9a-f]{40}):(?:cb|cust)$/', (string) $payment->transaction_ref, $ref)
                || isset($pdfs[$ref[1]]) // one purchase paid partly with cashback has two rows
            ) {
                continue;
            }
            $matching = $matchings[$payment->reference_id] ?? null;

            $pdfs[$ref[1]] = [
                'name' => $matching ? implode(' & ', array_filter([$matching->boyName, $matching->girlName])) : null,
                'language' => str_contains((string) $payment->description, '(HI)') ? 'hi' : 'en',
                'pdf_url' => url('/public/storage/uploads/kundali_matching_' . $ref[1] . '.pdf'),
                'purchased_at' => $payment->created_at ? Carbon::parse($payment->created_at)->toIso8601String() : null,
            ];
        }

        return response()->json(['status' => 200, 'recordList' => array_values($pdfs)]);
    }

    public function generateMatchingPdf(Request $req)
    {
        $auth = resolveUserAndToken($req);
        $user = $auth['user'] ?? null;
        if (!$user || empty($auth['token'])) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
        }

        $basePrice = 99.00;
        $gstAmount = round($basePrice * 0.18, 2);
        $totalPayable = round($basePrice + $gstAmount, 2);

        $rawLang = strtolower(trim((string) ($req->input('language') ?? $req->input('lang') ?? 'en')));
        $language = in_array($rawLang, ['hi', 'hindi'], true) ? 'hi' : 'en';

        $balances = WalletBalanceService::getBalances((int) $user->id);
        $availableBalance = (float) ($balances['wallet_balance'] ?? 0);
        if ($availableBalance < $totalPayable) {
            return response()->json([
                'status' => 400,
                'message' => 'Insufficient wallet balance. Please recharge your wallet to purchase this report.',
                'required_amount' => $totalPayable,
                'wallet_balance' => $availableBalance,
            ], 400);
        }

        $matchReq = Request::create('/api/KundaliMatching/report', 'POST', array_merge($req->all(), [
            'lang' => $language,
            'language' => $language,
        ]));
        $matchResponse = $this->getMatchReport($matchReq);
        if ($matchResponse->getStatusCode() !== 200) {
            return $matchResponse;
        }

        $reportData = $matchResponse->getData(true);
        $matchingId = (int) ($req->input('matching_id') ?: $req->input('id') ?: $req->input('kundali_matching_id') ?: 0);

        $pdf = Pdf::loadView('pages.kundali-matching-report-pdf', [
            'data' => [
                'language' => $language,
                'report' => $reportData,
            ],
        ]);

        $folder = public_path('/storage/uploads');
        if (!File::exists($folder)) {
            File::makeDirectory($folder, 0775, true);
        }

        // The payment reference carries the same key, so the customer's paid reports can be listed.
        $reportKey = bin2hex(random_bytes(20));
        $fileName = 'kundali_matching_' . $reportKey . '.pdf';
        $filePath = $folder . '/' . $fileName;
        $pdf->save($filePath);
        \App\Helpers\MediaStorage::persist($filePath);
        $url = url('/public/storage/uploads/' . $fileName);

        try {
            $newWalletBalance = DB::transaction(function () use ($user, $totalPayable, $matchingId, $language, $reportKey) {
                $debit = WalletBalanceService::debitCashbackFirst(
                    (int) $user->id,
                    $totalPayable,
                    'kundali_matching_pdf',
                    $matchingId ?: null,
                    'Kundli Matching Report PDF (' . strtoupper($language) . ')',
                    'kundali_matching_pdf_' . $reportKey
                );

                if (empty($debit['ok'])) {
                    throw new \RuntimeException('Insufficient wallet balance. Please recharge your wallet to purchase this report.');
                }

                DB::table('wallettransaction')->insert([
                    'userId' => $user->id,
                    'amount' => $totalPayable,
                    'isCredit' => 0,
                    'transactionType' => 'Kundli Matching PDF (' . $totalPayable . ')',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return (float) ($debit['wallet_balance'] ?? 0);
            });
        } catch (\RuntimeException $e) {
            if (\App\Helpers\MediaStorage::has($filePath)) {
                \App\Helpers\MediaStorage::delete($filePath);
            }
            return response()->json([
                'status' => 400,
                'message' => $e->getMessage(),
                'required_amount' => $totalPayable,
            ], 400);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Kundli Matching PDF generated successfully.',
            'name' => 'Matching Report',
            'base_price' => $basePrice,
            'gst_amount' => $gstAmount,
            'amount' => $totalPayable,
            'language' => $language,
            'wallet_balance' => $newWalletBalance,
            'pdf_url' => $url,
        ], 200);
    }

}
