<!DOCTYPE html>
@php
    $isHindi = ($data['language'] ?? 'en') === 'hi';
    $pdfType = $data['pdf_type'] ?? 'medium';
    $labels = $isHindi ? [
        'report' => 'कुंडली रिपोर्ट',
        'premium' => 'प्रीमियम ज्योतिषीय विश्लेषण',
        'personal' => 'व्यक्तिगत जानकारी',
        'gender' => 'लिंग',
        'dob' => 'जन्म तिथि',
        'tob' => 'जन्म समय',
        'place' => 'जन्म स्थान',
        'timezone' => 'समय क्षेत्र',
        'sunrise' => 'सूर्योदय',
        'chart' => 'लग्न कुंडली एवं वर्ग कुंडली',
        'planetary' => 'ग्रहों की स्थिति',
        'dosha' => 'दोष विश्लेषण',
        'lucky' => 'शुभ कारक',
        'dasha' => 'विंशोत्तरी महादशा',
        'ashtak' => 'अष्टकवर्ग अंक',
        'ascendant' => 'लग्न भविष्यवाणी',
    ] : [
        'report' => 'Kundali Report',
        'premium' => 'Premium Astrological Analysis',
        'personal' => 'Personal Information',
        'gender' => 'Gender',
        'dob' => 'Date of Birth',
        'tob' => 'Time of Birth',
        'place' => 'Birth Place',
        'timezone' => 'Timezone',
        'sunrise' => 'Sunrise',
        'chart' => 'Lagna & Divisional Charts',
        'planetary' => 'Planetary Positions',
        'dosha' => 'Dosha Analysis',
        'lucky' => 'Lucky Factors',
        'dasha' => 'Vimshottari Mahadasha',
        'ashtak' => 'Ashtakvarga Points',
        'ascendant' => 'Ascendant Prediction',
    ];

    $record = data_get($data, 'basic.recordList', []);
    $kundliDetails = data_get($data, 'basic.basicDetails.kundliDetails', []);
    $planetList = data_get($data, 'basic.planetDetails.response', []);
    $charts = $data['charts'] ?? [];
    if (empty($charts) && !empty($data['chart'])) {
        $charts['D1'] = ['div' => 'D1', 'base64' => $data['chart']];
    }

    $divTitles = [
        'D1'  => 'D1 - Lagna (Rasi) Chart',
        'D2'  => 'D2 - Hora Chart (Wealth)',
        'D3'  => 'D3 - Drekkana Chart (Siblings & Courage)',
        'D4'  => 'D4 - Chaturthamsa Chart (Fortune & Property)',
        'D7'  => 'D7 - Saptamsa Chart (Progeny)',
        'D9'  => 'D9 - Navamsa Chart (Marriage & Dharma)',
        'D10' => 'D10 - Dasamsa Chart (Career & Status)',
        'D12' => 'D12 - Dwadasamsa Chart (Parents)',
        'D16' => 'D16 - Shodasamsa Chart (Vehicles & Comforts)',
        'D20' => 'D20 - Vimsamsa Chart (Spiritual Progress)',
        'D24' => 'D24 - Chaturvimsamsa Chart (Education)',
        'D27' => 'D27 - Nakshatramsa Chart (Strengths)',
        'D30' => 'D30 - Trimsamsa Chart (Misfortunes)',
        'D40' => 'D40 - Khavedamsa Chart (Maternal Legacy)',
        'D45' => 'D45 - Akshavedamsa Chart (Paternal Legacy)',
        'D60' => 'D60 - Shashtiamsa Chart (Past Karma)',
    ];

    $ascRow = data_get($data, 'ascendant.response')
        ?: data_get($data, 'ascendant.recordList')
        ?: data_get($data, 'ascendant.ascendant.response.0')
        ?: [];
    $ascSign = $ascRow['ascendant'] ?? ($kundliDetails['ascendantSign'] ?? 'Not available');
    $ascGeneral = $ascRow['general_prediction'] ?? $ascRow['general'] ?? null;
    $ascPersonal = $ascRow['personalised_prediction'] ?? $ascRow['personality'] ?? $ascRow['character'] ?? null;
    $ascHealth = $ascRow['health'] ?? null;
    $ascCareer = $ascRow['career'] ?? $ascRow['finance'] ?? null;
    $ascLove = $ascRow['relationship'] ?? $ascRow['love'] ?? null;

    $mahaRows = data_get($data, 'dasha.mahaDasha')
        ?: data_get($data, 'dasha.dashaPeriods')
        ?: [];
    $antardashaByPlanet = $data['antardashaByPlanet'] ?? [];
    $planetReports = $data['planetReports'] ?? [];
    $dosha = $data['dosha'] ?? [];
    $ashtakvarga = data_get($data, 'astakvarga.ashtakvarga.response', []);
    $pageLabel = match ($pdfType) {
        'small' => 'Compact Edition (~10 Pages)',
        'large' => 'Comprehensive Edition (~60 Pages)',
        default => 'Standard Edition (~30 Pages)',
    };
@endphp
<html lang="{{ $isHindi ? 'hi' : 'en' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $labels['report'] }} - {{ $record['name'] ?? 'Kundali' }}</title>
    <style>
        @page { margin: 18px 22px; }
        body {
            font-family: {!! $isHindi ? 'mukta' : "'DejaVu Sans', 'Helvetica', 'Arial', sans-serif" !!};
            color: #2D3748;
            line-height: 1.5;
            margin: 0;
            padding: 0;
            font-size: 12px;
            background-color: #ffffff;
        }
        .page-break { page-break-before: always; }
        .avoid-break { page-break-inside: avoid; }
        .cover-box {
            border: 2px solid #d4af37;
            padding: 40px 30px;
            text-align: center;
            background-color: #fffdf7;
            margin-top: 20px;
            border-radius: 8px;
        }
        .cover-box h1 {
            margin: 0;
            font-size: 28px;
            letter-spacing: {{ $isHindi ? '0' : '2px' }};
            text-transform: uppercase;
            color: #1a202c;
        }
        .cover-box .sub-title {
            margin-top: 8px;
            font-size: 15px;
            color: #744210;
            font-weight: bold;
        }
        .cover-box .edition-pill {
            display: inline-block;
            margin-top: 14px;
            padding: 5px 14px;
            background: #fef3c7;
            color: #92400e;
            border-radius: 14px;
            font-size: 11px;
            font-weight: bold;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 3px solid #d4af37;
            border-radius: 6px;
            margin-bottom: 16px;
            padding: 14px 16px;
        }
        .section-title {
            color: #1a202c;
            font-size: 16px;
            font-weight: bold;
            border-bottom: 1px solid #edf2f7;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        th, td {
            border: 1px solid #e2e8f0;
            padding: 6px 8px;
            text-align: left;
            font-size: 11px;
        }
        th {
            background-color: #f8fafc;
            color: #1a202c;
            font-weight: bold;
        }
        .kv-table td:first-child { font-weight: bold; width: 32%; background: #fafafa; }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-success { background: #c6f6d5; color: #22543d; }
        .badge-danger { background: #fed7d7; color: #822727; }
        .lucky-item {
            display: inline-block;
            margin-right: 10px;
            margin-bottom: 8px;
            background: #f1f5f9;
            padding: 6px 12px;
            border-radius: 4px;
            border-left: 3px solid #d4af37;
            font-size: 11px;
        }
        .prediction-text {
            font-size: 11.5px;
            color: #4a5568;
            text-align: justify;
            margin: 6px 0;
        }
        .chart-box {
            text-align: center;
            padding: 10px;
            border: 1px solid #edf2f7;
            border-radius: 6px;
            margin-bottom: 14px;
            page-break-inside: avoid;
        }
        .chart-box img {
            width: 280px;
            height: auto;
        }
        .footer {
            text-align: center;
            font-size: 10px;
            color: #718096;
            padding-top: 10px;
            margin-top: 14px;
            border-top: 1px solid #edf2f7;
        }
    </style>
</head>
<body>

    {{-- PAGE 1: COVER & PERSONAL DETAILS --}}
    <div class="cover-box">
        <h1>{{ $labels['report'] }}</h1>
        <p class="sub-title">{{ $labels['premium'] }} &mdash; {{ $record['name'] ?? '' }}</p>
        <div class="edition-pill">{{ $pageLabel }}</div>
    </div>

    <div class="card" style="margin-top: 18px;">
        <div class="section-title">{{ $labels['personal'] }}</div>
        <table class="kv-table">
            <tr><td>Name</td><td>{{ $record['name'] ?? '-' }}</td></tr>
            <tr><td>{{ $labels['gender'] }}</td><td>{{ $record['gender'] ?? '-' }}</td></tr>
            <tr><td>{{ $labels['dob'] }}</td><td>{{ !empty($record['birthDate']) ? date('d M Y', strtotime($record['birthDate'])) : '-' }}</td></tr>
            <tr><td>{{ $labels['tob'] }}</td><td>{{ $record['birthTime'] ?? '-' }}</td></tr>
            <tr><td>{{ $labels['place'] }}</td><td>{{ $record['birthPlace'] ?? '-' }}</td></tr>
            <tr><td>{{ $labels['timezone'] }}</td><td>GMT +{{ $record['timezone'] ?? '5.5' }}</td></tr>
            <tr><td>{{ $labels['sunrise'] }}</td><td>{{ data_get($data, 'basic.planetDetails.response.panchang.sunrise_at_birth', '-') }}</td></tr>
        </table>
    </div>

    {{-- PAGE 2: BASIC KUNDLI ATTRIBUTES --}}
    <div class="page-break"></div>
    <div class="card">
        <div class="section-title">Basic Kundli &amp; Astrological Attributes</div>
        <table class="kv-table">
            <tr><td>Ascendant (Lagna)</td><td>{{ $kundliDetails['ascendantSign'] ?? '-' }}</td></tr>
            <tr><td>Ascendant Nakshatra</td><td>{{ $kundliDetails['ascendantNakshatra'] ?? '-' }}</td></tr>
            <tr><td>Moon Sign (Rasi)</td><td>{{ $kundliDetails['rasi'] ?? '-' }}</td></tr>
            <tr><td>Rasi Lord</td><td>{{ $kundliDetails['rasiLord'] ?? ($kundliDetails['signLord'] ?? '-') }}</td></tr>
            <tr><td>Sun Sign</td><td>{{ $kundliDetails['sunSign'] ?? '-' }}</td></tr>
            <tr><td>Nakshatra &amp; Pada</td><td>{{ $kundliDetails['nakshatra'] ?? '-' }} (Pada {{ $kundliDetails['nakshatraPada'] ?? '-' }})</td></tr>
            <tr><td>Nakshatra Lord</td><td>{{ $kundliDetails['nakshatraLord'] ?? '-' }}</td></tr>
            <tr><td>Tithi</td><td>{{ $kundliDetails['tithi'] ?? '-' }}</td></tr>
            <tr><td>Yoga</td><td>{{ $kundliDetails['yoga'] ?? '-' }}</td></tr>
            <tr><td>Karana</td><td>{{ $kundliDetails['karana'] ?? '-' }}</td></tr>
            <tr><td>Gana</td><td>{{ $kundliDetails['gana'] ?? '-' }}</td></tr>
            <tr><td>Nadi</td><td>{{ $kundliDetails['nadi'] ?? '-' }}</td></tr>
            <tr><td>Varna</td><td>{{ $kundliDetails['varna'] ?? '-' }}</td></tr>
            <tr><td>Vashya</td><td>{{ $kundliDetails['vashya'] ?? '-' }}</td></tr>
            <tr><td>Yoni</td><td>{{ $kundliDetails['yoni'] ?? '-' }}</td></tr>
            <tr><td>Paya</td><td>{{ $kundliDetails['paya'] ?? '-' }}</td></tr>
            <tr><td>Tatva (Element)</td><td>{{ $kundliDetails['tatva'] ?? '-' }}</td></tr>
            <tr><td>Name Alphabet</td><td>{{ $kundliDetails['nameAlphabet'] ?? '-' }}</td></tr>
            <tr><td>Life Stone</td><td>{{ $kundliDetails['lifeStone'] ?? '-' }}</td></tr>
            <tr><td>Lucky Stone</td><td>{{ $kundliDetails['luckyStone'] ?? '-' }}</td></tr>
            <tr><td>Fortune Stone</td><td>{{ $kundliDetails['fortuneStone'] ?? '-' }}</td></tr>
        </table>
    </div>

    {{-- PAGE 3: PLANETARY POSITIONS --}}
    <div class="page-break"></div>
    <div class="card">
        <div class="section-title">{{ $labels['planetary'] }}</div>
        <table>
            <thead>
                <tr>
                    <th>Planet</th>
                    <th>Degree</th>
                    <th>Zodiac</th>
                    <th>House</th>
                    <th>Nakshatra</th>
                    <th>Lord</th>
                    <th>Retro</th>
                </tr>
            </thead>
            <tbody>
                @foreach((array) $planetList as $planet)
                    @if(is_array($planet) && (isset($planet['full_name']) || isset($planet['name'])))
                    <tr>
                        <td><strong>{{ $planet['full_name'] ?? $planet['name'] }}</strong></td>
                        <td>{{ isset($planet['local_degree']) ? number_format((float) $planet['local_degree'], 2) . '°' : '-' }}</td>
                        <td>{{ $planet['zodiac'] ?? '-' }}</td>
                        <td>{{ $planet['house'] ?? '-' }}</td>
                        <td>{{ $planet['nakshatra'] ?? '-' }}</td>
                        <td>{{ $planet['zodiac_lord'] ?? '-' }}</td>
                        <td>{{ !empty($planet['retro'] ?? $planet['is_retrograde'] ?? false) ? 'Yes' : 'No' }}</td>
                    </tr>
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card avoid-break">
        <div class="section-title">{{ $labels['lucky'] }}</div>
        <div>
            <div class="lucky-item"><strong>Gem:</strong> {{ implode(', ', array_filter((array) data_get($data, 'basic.planetDetails.response.lucky_gem', []))) ?: ($kundliDetails['luckyStone'] ?? '-') }}</div>
            <div class="lucky-item"><strong>Color:</strong> {{ implode(', ', array_filter((array) data_get($data, 'basic.planetDetails.response.lucky_colors', []))) ?: '-' }}</div>
            <div class="lucky-item"><strong>Number:</strong> {{ implode(', ', array_filter((array) data_get($data, 'basic.planetDetails.response.lucky_num', []))) ?: '-' }}</div>
            <div class="lucky-item"><strong>Alphabet:</strong> {{ $kundliDetails['nameAlphabet'] ?? '-' }}</div>
        </div>
    </div>

    {{-- CHARTS PAGES --}}
    @foreach(array_chunk($charts, $pdfType === 'large' ? 1 : 2, true) as $chunk)
        <div class="page-break"></div>
        <div class="card">
            <div class="section-title">{{ $labels['chart'] }}</div>
            @foreach($chunk as $div => $cItem)
                <div class="chart-box">
                    <div style="font-weight: bold; margin-bottom: 6px; color: #1a202c;">{{ $divTitles[$div] ?? ($div . ' Chart') }}</div>
                    @if(!empty($cItem['base64']))
                        <img src="data:image/svg+xml;base64,{{ $cItem['base64'] }}" alt="{{ $div }}">
                    @else
                        <p class="prediction-text">Chart image unavailable.</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach

    {{-- DOSHA ANALYSIS PAGE --}}
    <div class="page-break"></div>
    <div class="card">
        <div class="section-title">{{ $labels['dosha'] }}</div>
        @php
            $doshaCards = [
                'Mangal Dosh' => data_get($dosha, 'mangalDosh', []),
                'Kaalsarp Dosh' => data_get($dosha, 'kaalsarpDosh', []),
                'Pitra Dosh' => data_get($dosha, 'pitraDosh', []),
                'Manglik Dosh' => data_get($dosha, 'manglikDosh', []),
            ];
        @endphp
        @foreach($doshaCards as $dName => $dInfo)
            <div style="margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #edf2f7;">
                <strong>{{ $dName }}:</strong>
                @php
                    $present = !empty($dInfo['present']);
                    $answered = !empty(data_get($dInfo, 'raw.raw')); // empty when the provider did not reply
                @endphp
                @if($answered)
                    <span class="badge {{ $present ? 'badge-danger' : 'badge-success' }}">
                        {{ $present ? 'Present' : 'Not Present' }}
                    </span>
                @else
                    <span>Not available</span>
                @endif
                @if($answered && !empty($dInfo['message']))
                    <p class="prediction-text">{{ $dInfo['message'] }}</p>
                @endif
                @if($answered && !empty($dInfo['remedies']) && is_array($dInfo['remedies']))
                    <p class="prediction-text"><strong>Remedies:</strong> {{ implode(' ', array_map('strval', $dInfo['remedies'])) }}</p>
                @endif
            </div>
        @endforeach
    </div>

    {{-- ASCENDANT PREDICTION PAGE --}}
    <div class="page-break"></div>
    <div class="card">
        <div class="section-title">{{ $labels['ascendant'] }} ({{ $ascSign }})</div>
        <p class="prediction-text"><strong>General Overview:</strong> {{ $ascGeneral ?: 'Your ascendant shapes your core temperament, physical vitality, and approach to life decisions.' }}</p>
        @if($ascPersonal)
            <p class="prediction-text"><strong>Personality &amp; Character:</strong> {{ $ascPersonal }}</p>
        @endif
        @if($ascCareer)
            <p class="prediction-text"><strong>Career &amp; Finances:</strong> {{ $ascCareer }}</p>
        @endif
        @if($ascHealth)
            <p class="prediction-text"><strong>Health &amp; Vitality:</strong> {{ $ascHealth }}</p>
        @endif
        @if($ascLove)
            <p class="prediction-text"><strong>Relationships:</strong> {{ $ascLove }}</p>
        @endif
    </div>

    {{-- VIMSHOTTARI MAHADASHA PAGE --}}
    <div class="page-break"></div>
    <div class="card">
        <div class="section-title">{{ $labels['dasha'] }}</div>
        <table>
            <thead>
                <tr>
                    <th>Mahadasha Planet</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Duration</th>
                </tr>
            </thead>
            <tbody>
                @forelse((array) $mahaRows as $row)
                    <tr>
                        <td><strong>{{ $row['planet'] ?? ($row['name'] ?? '-') }}</strong></td>
                        <td>{{ $row['start_date'] ?? ($row['start'] ?? '-') }}</td>
                        <td>{{ $row['end_date'] ?? ($row['end'] ?? '-') }}</td>
                        <td>{{ $row['duration'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Mahadasha data unavailable.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ANTARDASHA SUB-PERIODS (Medium & Large) --}}
    @if($pdfType !== 'small' && !empty($antardashaByPlanet))
        @foreach(array_chunk($antardashaByPlanet, 2, true) as $aChunk)
            <div class="page-break"></div>
            <div class="card">
                <div class="section-title">Vimshottari Antardasha Sub-Periods</div>
                @foreach($aChunk as $mPlanet => $subRows)
                    <h4 style="margin: 10px 0 6px; color: #1a202c;">{{ $mPlanet }} Mahadasha &mdash; Antardasha</h4>
                    <table>
                        <thead>
                            <tr>
                                <th>Antardasha</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach((array) $subRows as $sub)
                                <tr>
                                    <td><strong>{{ $sub['planet'] ?? ($sub['name'] ?? '-') }}</strong></td>
                                    <td>{{ $sub['start_date'] ?? ($sub['start'] ?? '-') }}</td>
                                    <td>{{ $sub['end_date'] ?? ($sub['end'] ?? '-') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endforeach
            </div>
        @endforeach
    @endif

    {{-- PLANET-BY-PLANET DETAILED REPORTS --}}
    @foreach($planetReports as $pName => $pRep)
        <div class="page-break"></div>
        <div class="card">
            <div class="section-title">{{ $pName }} &mdash; Detailed Planetary Analysis</div>
            @php
                $pRows = data_get($pRep, 'planetReport.response')
                    ?: data_get($pRep, 'response')
                    ?: [];
                if (isset($pRows['planet_considered']) || isset($pRows['house_location'])) {
                    $pRows = [$pRows];
                }
                // The response lists every planet: show only this one.
                $ownRows = array_filter((array) $pRows, fn ($row) => is_array($row)
                    && array_intersect(\App\Support\KundaliHindi::planetNames($pName), [strtolower((string) ($row['full_name'] ?? '')), strtolower((string) ($row['name'] ?? ''))]));
                $pRows = $ownRows ?: $pRows;
            @endphp
            @forelse((array) $pRows as $item)
                @if(is_array($item))
                    @foreach($item as $k => $v)
                        @if(is_string($v) && trim($v) !== '')
                            <p class="prediction-text"><strong>{{ ucwords(str_replace('_', ' ', (string) $k)) }}:</strong> {{ $v }}</p>
                        @endif
                    @endforeach
                @endif
            @empty
                <p class="prediction-text">Detailed planetary placement summary for {{ $pName }} is included in the planetary positions table.</p>
            @endforelse
        </div>
    @endforeach

    {{-- ASHTAKVARGA (Medium & Large) --}}
    @php $ashtakPoints = array_filter((array) data_get($ashtakvarga, 'ashtak_points', []), 'is_array'); @endphp
    @if($pdfType !== 'small' && $ashtakPoints)
        <div class="page-break"></div>
        <div class="card">
            <div class="section-title">{{ $labels['ashtak'] }} (Sarvashtakvarga)</div>
            <table>
                <thead>
                    <tr>
                        <th>Sign</th>
                        @foreach(array_keys(reset($ashtakPoints)) as $column)
                            <th>{{ ucfirst((string) $column) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($ashtakPoints as $sign => $points)
                        <tr>
                            <td><strong>{{ ucfirst((string) $sign) }}</strong></td>
                            @foreach($points as $point)
                                <td>{{ $point }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif($pdfType !== 'small' && !empty(data_get($ashtakvarga, 'ashtakvarga_order')))
        <div class="page-break"></div>
        <div class="card">
            <div class="section-title">{{ $labels['ashtak'] }} (Sarvashtakvarga)</div>
            <table>
                <thead>
                    <tr>
                        <th>Planet</th>
                        @for($i = 1; $i <= 12; $i++)
                            <th>H{{ $i }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    @foreach((array) data_get($ashtakvarga, 'ashtakvarga_order', []) as $index => $pName)
                        <tr>
                            <td><strong>{{ $pName }}</strong></td>
                            @foreach((array) data_get($ashtakvarga, 'ashtakvarga_points.' . $index, []) as $point)
                                <td>{{ $point }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    @if(!empty($ashtakvarga['ashtakvarga_total']))
                        <tr style="background:#f7fafc; font-weight:bold;">
                            <td>TOTAL</td>
                            @foreach((array) $ashtakvarga['ashtakvarga_total'] as $total)
                                <td>{{ $total }}</td>
                            @endforeach
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endif

    {{-- LARGE EDITION: EXTENDED HOUSE & REMEDY CHAPTERS --}}
    @if($pdfType === 'large')
        @php
            $houseTopics = [
                '1st House (Tanu Bhava) - Self, Personality & Vitality',
                '2nd House (Dhana Bhava) - Wealth, Family & Speech',
                '3rd House (Sahaja Bhava) - Courage, Siblings & Communication',
                '4th House (Sukha Bhava) - Home, Mother & Emotional Peace',
                '5th House (Putra Bhava) - Intelligence, Creativity & Children',
                '6th House (Ari Bhava) - Health, Service & Overcoming Obstacles',
                '7th House (Yuvati Bhava) - Marriage, Partnerships & Business',
                '8th House (Randhra Bhava) - Transformation, Longevity & Occult',
                '9th House (Dharma Bhava) - Fortune, Higher Learning & Travel',
                '10th House (Karma Bhava) - Career, Authority & Reputation',
                '11th House (Labha Bhava) - Gains, Networks & Aspirations',
                '12th House (Vyaya Bhava) - Spirituality, Foreign Lands & Liberation',
            ];
        @endphp
        @foreach($houseTopics as $topic)
            <div class="page-break"></div>
            <div class="card">
                <div class="section-title">Bhava (House) &amp; Life Area Guidance</div>
                <div style="margin-bottom: 18px; padding-bottom: 12px;">
                    <h4 style="margin: 0 0 8px; color: #1a202c;">{{ $topic }}</h4>
                    <p class="prediction-text">
                        In Vedic Astrology, this house governs key karmic patterns in {{ $record['name'] ?? 'your' }}'s natal chart ({{ $kundliDetails['ascendantSign'] ?? 'Lagna' }} Ascendant, {{ $kundliDetails['rasi'] ?? 'Moon' }} Rasi). Planetary transits and Vimshottari Mahadasha periods activate the significations of this Bhava, shaping opportunities and lessons over time.
                    </p>
                </div>
            </div>
        @endforeach

        <div class="page-break"></div>
        <div class="card">
            <div class="section-title">Gemstone, Mantra &amp; Lifestyle Recommendations</div>
            <p class="prediction-text"><strong>Life Stone:</strong> {{ $kundliDetails['lifeStone'] ?? '-' }}</p>
            <p class="prediction-text"><strong>Lucky Stone:</strong> {{ $kundliDetails['luckyStone'] ?? '-' }}</p>
            <p class="prediction-text"><strong>Fortune Stone:</strong> {{ $kundliDetails['fortuneStone'] ?? '-' }}</p>
            <p class="prediction-text"><strong>Rasi Lord &amp; Nakshatra Lord Alignment:</strong> Your Moon is placed in {{ $kundliDetails['rasi'] ?? '-' }} ({{ $kundliDetails['nakshatra'] ?? '-' }} Nakshatra, ruled by {{ $kundliDetails['nakshatraLord'] ?? '-' }}). Regular meditation, charitable acts on days ruled by your Lagna and Moon lords, and mindful alignment with your favorable Mahadasha periods support long-term harmony and growth.</p>
        </div>
    @endif

    <div class="footer">
        Generated by AstroRemedy &bull; Precision Vedic Astrology Dashboards
    </div>

</body>
</html>
