<!DOCTYPE html>
@php
    $isHindi = ($data['language'] ?? 'en') === 'hi';
    $labels = $isHindi ? [
        'title' => 'कुंडली मिलान रिपोर्ट',
        'subtitle' => 'विस्तृत अष्टकूट एवं गुण मिलान विश्लेषण',
        'ashtakoot' => 'अष्टकूट मिलान',
        'dashakoot' => 'दशकूट मिलान',
        'aggregate' => 'समग्र अनुकूलता सारांश',
        'astro' => 'ज्योतिषीय विवरण तुलना (20 गुण)',
        'nakshatra' => 'नक्षत्र एवं दोष विश्लेषण',
        'boy' => 'वर (लड़का)',
        'girl' => 'कन्या (लड़की)',
        'attribute' => 'गुण',
        'score' => 'अंक',
    ] : [
        'title' => 'Kundli Matching Report',
        'subtitle' => 'Comprehensive Ashtakoot & Compatibility Analysis',
        'ashtakoot' => 'Ashtakoot Matching Breakdown',
        'dashakoot' => 'Dashakoot Matching Breakdown',
        'aggregate' => 'Aggregate Compatibility Summary',
        'astro' => 'Astro Details Comparison (20 Attributes)',
        'nakshatra' => 'Nakshatra & Dosha Analysis',
        'boy' => 'Boy',
        'girl' => 'Girl',
        'attribute' => 'Attribute',
        'score' => 'Score',
    ];

    $report = $data['report'] ?? [];
    $ashtakoot = $report['ashtakoot_match'] ?? [];
    $dashakoot = $report['dashakoot_match'] ?? [];
    $aggregate = $report['aggregate_match'] ?? [];
    $nakshatra = $report['nakshatra'] ?? [];
    $boy = $report['boy_astro_details'] ?? ($ashtakoot['boy_astro_details'] ?? []);
    $girl = $report['girl_astro_details'] ?? ($ashtakoot['girl_astro_details'] ?? []);

    $boyName = $boy['name'] ?? ($data['boy_name'] ?? 'Boy');
    $girlName = $girl['name'] ?? ($data['girl_name'] ?? 'Girl');
    $ashScore = $ashtakoot['score'] ?? 0;
    $ashMax = $ashtakoot['max_score'] ?? 36;
@endphp
<html lang="{{ $isHindi ? 'hi' : 'en' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $labels['title'] }} - {{ $boyName }} &amp; {{ $girlName }}</title>
    <style>
        @page { margin: 20px 24px; }
        body {
            font-family: 'DejaVu Sans', 'Helvetica', 'Arial', sans-serif;
            color: #2D3748;
            line-height: 1.5;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }
        .page-break { page-break-before: always; }
        .cover {
            border: 2px solid #d4af37;
            background: #fffdf7;
            padding: 28px;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 18px;
        }
        .cover h1 { margin: 0; font-size: 24px; color: #1a202c; text-transform: uppercase; }
        .cover p { margin: 6px 0 0; color: #744210; font-weight: bold; }
        .score-banner {
            display: inline-block;
            margin-top: 14px;
            padding: 8px 20px;
            background: #dcfce7;
            color: #166534;
            border-radius: 18px;
            font-size: 15px;
            font-weight: bold;
        }
        .card {
            border: 1px solid #e2e8f0;
            border-top: 3px solid #d4af37;
            border-radius: 6px;
            padding: 14px 16px;
            margin-bottom: 16px;
            background: #ffffff;
        }
        .section-title {
            font-size: 15px;
            font-weight: bold;
            color: #1a202c;
            border-bottom: 1px solid #edf2f7;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #e2e8f0; padding: 6px 8px; text-align: left; font-size: 11px; }
        th { background: #f8fafc; font-weight: bold; color: #1a202c; }
        .summary-text { font-size: 11.5px; color: #4a5568; text-align: justify; margin: 6px 0; }
        .footer { text-align: center; font-size: 10px; color: #718096; margin-top: 16px; border-top: 1px solid #edf2f7; padding-top: 8px; }
    </style>
</head>
<body>

    <div class="cover">
        <h1>{{ $labels['title'] }}</h1>
        <p>{{ $labels['subtitle'] }}</p>
        <p style="color:#1a202c; font-size: 14px; margin-top: 10px;">{{ $boyName }} &amp; {{ $girlName }}</p>
        <div class="score-banner">{{ $labels['score'] }}: {{ $ashScore }} / {{ $ashMax }}</div>
    </div>

    <div class="card">
        <div class="section-title">{{ $labels['ashtakoot'] }} ({{ $ashScore }} / {{ $ashMax }})</div>
        @if(!empty($ashtakoot['bot_response']))
            <p class="summary-text">{{ $ashtakoot['bot_response'] }}</p>
        @endif
        <table>
            <thead>
                <tr>
                    <th>Koota</th>
                    <th>{{ $labels['boy'] }}</th>
                    <th>{{ $labels['girl'] }}</th>
                    <th>{{ $labels['score'] }}</th>
                    <th>Max</th>
                </tr>
            </thead>
            <tbody>
                @forelse((array) ($ashtakoot['items'] ?? []) as $item)
                    <tr>
                        <td><strong>{{ $item['name'] ?? '-' }}</strong></td>
                        <td>{{ $item['boy'] ?? '-' }}</td>
                        <td>{{ $item['girl'] ?? '-' }}</td>
                        <td>{{ $item['score'] ?? '-' }}</td>
                        <td>{{ $item['max_score'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Ashtakoot details unavailable.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="page-break"></div>
    <div class="card">
        <div class="section-title">{{ $labels['astro'] }}</div>
        @php
            $attrMap = [
                'Gana' => 'gana',
                'Yoni' => 'yoni',
                'Vasya' => 'vasya',
                'Nadi' => 'nadi',
                'Varna' => 'varna',
                'Paya' => 'paya',
                'Tatva' => 'tatva',
                'Birth Dasa' => 'birth_dasa',
                'Current Dasa' => 'current_dasa',
                'Rasi' => 'rasi',
                'Birth Dasa Time' => 'birth_dasa_time',
                'Current Dasa Time' => 'current_dasa_time',
                'Ascendant Sign' => 'ascendant_sign',
                'Nakshatra' => 'nakshatra',
            ];
            $formatVal = static function ($v) {
                if (is_array($v)) {
                    return implode(', ', array_map('strval', $v)) ?: '-';
                }
                return ($v !== null && $v !== '') ? (string) $v : '-';
            };
        @endphp
        <table>
            <thead>
                <tr>
                    <th>{{ $labels['attribute'] }}</th>
                    <th>{{ $labels['boy'] }} ({{ $boyName }})</th>
                    <th>{{ $labels['girl'] }} ({{ $girlName }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attrMap as $label => $key)
                    <tr>
                        <td><strong>{{ $label }}</strong></td>
                        <td>{{ $formatVal($boy[$key] ?? null) }}</td>
                        <td>{{ $formatVal($girl[$key] ?? null) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td><strong>Lucky Gem</strong></td>
                    <td>{{ $formatVal($boy['lucky_gem'] ?? null) }}</td>
                    <td>{{ $formatVal($girl['lucky_gem'] ?? null) }}</td>
                </tr>
                <tr>
                    <td><strong>Lucky Color</strong></td>
                    <td>{{ $formatVal($boy['lucky_colors'] ?? null) }}</td>
                    <td>{{ $formatVal($girl['lucky_colors'] ?? null) }}</td>
                </tr>
                <tr>
                    <td><strong>Lucky Number</strong></td>
                    <td>{{ $formatVal($boy['lucky_num'] ?? null) }}</td>
                    <td>{{ $formatVal($girl['lucky_num'] ?? null) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="page-break"></div>
    <div class="card">
        <div class="section-title">{{ $labels['dashakoot'] }} ({{ $dashakoot['score'] ?? 0 }} / {{ $dashakoot['max_score'] ?? 10 }})</div>
        @if(!empty($dashakoot['bot_response']))
            <p class="summary-text">{{ $dashakoot['bot_response'] }}</p>
        @endif
        <table>
            <thead>
                <tr>
                    <th>Koota</th>
                    <th>{{ $labels['boy'] }}</th>
                    <th>{{ $labels['girl'] }}</th>
                    <th>{{ $labels['score'] }}</th>
                    <th>Max</th>
                </tr>
            </thead>
            <tbody>
                @forelse((array) ($dashakoot['items'] ?? []) as $item)
                    <tr>
                        <td><strong>{{ $item['name'] ?? '-' }}</strong></td>
                        <td>{{ $item['boy'] ?? '-' }}</td>
                        <td>{{ $item['girl'] ?? '-' }}</td>
                        <td>{{ $item['score'] ?? '-' }}</td>
                        <td>{{ $item['max_score'] ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Dashakoot details unavailable.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="section-title">{{ $labels['aggregate'] }} ({{ $aggregate['score'] ?? 0 }} / {{ $aggregate['max_score'] ?? 100 }})</div>
        <p class="summary-text">{{ $aggregate['summary'] ?? ($aggregate['bot_response'] ?? 'Compatibility summary generated from Ashtakoot and Dashakoot matching.') }}</p>
        @if(!empty($nakshatra['summary']) || !empty($nakshatra['description']))
            <div class="section-title" style="margin-top: 12px;">{{ $labels['nakshatra'] }}</div>
            <p class="summary-text">{{ $nakshatra['summary'] ?? $nakshatra['description'] }}</p>
        @endif
    </div>

    <div class="footer">
        Generated by AstroRemedy &bull; Kundli Matching Analysis
    </div>

</body>
</html>

