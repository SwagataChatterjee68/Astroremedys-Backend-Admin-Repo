<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $order->reading_type === 'face' ? 'AI Face Reading Report' : 'AI Vedic Palm Reading Report' }} - #{{ $order->id }}</title>
    <style>
        @page {
            margin: 28px 30px;
        }
        body {
            font-family: 'DejaVu Sans', 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #2D3748;
            font-size: 11px;
            line-height: 1.5;
            background-color: #FFFFFF;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #D97706;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .header-title {
            color: #B45309;
            font-size: 20px;
            font-weight: bold;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .header-subtitle {
            color: #78350F;
            font-size: 11px;
            margin-top: 3px;
        }
        .report-meta {
            text-align: right;
            font-size: 10px;
            color: #4B5563;
        }
        .meta-badge {
            display: inline-block;
            background: #FEF3C7;
            color: #92400E;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 10px;
            border: 1px solid #FDE68A;
        }
        .user-card {
            width: 100%;
            background: #FFFBEB;
            border: 1px solid #FCD34D;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 15px;
        }
        .user-card td {
            padding: 3px 6px;
            font-size: 10.5px;
        }
        .user-card strong {
            color: #78350F;
        }
        .section-box {
            background: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-left: 4px solid #D97706;
            border-radius: 4px;
            padding: 10px 12px;
            margin-bottom: 12px;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #B45309;
            margin: 0 0 6px 0;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .section-body {
            color: #374151;
            text-align: justify;
        }
        .images-table {
            width: 100%;
            margin-bottom: 14px;
        }
        .image-cell {
            text-align: center;
            vertical-align: top;
            padding: 6px;
            background: #F9FAFB;
            border: 1px dashed #D1D5DB;
            border-radius: 6px;
        }
        .image-cell img {
            max-width: 130px;
            max-height: 140px;
            border-radius: 4px;
            border: 1px solid #E5E7EB;
        }
        .image-label {
            font-size: 9.5px;
            color: #6B7280;
            margin-top: 4px;
            font-weight: bold;
        }
        .remedy-box {
            background: #FEF3C7;
            border: 1px solid #F59E0B;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 14px;
        }
        .remedy-title {
            font-size: 13px;
            font-weight: bold;
            color: #92400E;
            margin: 0 0 8px 0;
            text-transform: uppercase;
        }
        .remedy-list {
            margin: 0;
            padding-left: 18px;
            color: #78350F;
        }
        .remedy-list li {
            margin-bottom: 5px;
        }
        .lucky-table {
            width: 100%;
            margin-bottom: 14px;
            border-collapse: collapse;
        }
        .lucky-cell {
            padding: 8px 10px;
            text-align: center;
            background: #FDF2F8;
            border: 1px solid #FBCFE8;
            border-radius: 4px;
        }
        .lucky-cell-gold {
            background: #FFFBEB;
            border: 1px solid #FDE68A;
        }
        .lucky-cell-green {
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
        }
        .lucky-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #6B7280;
            font-weight: bold;
        }
        .lucky-value {
            font-size: 13px;
            font-weight: bold;
            color: #1F2937;
            margin-top: 2px;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #E5E7EB;
            text-align: center;
            font-size: 8.5px;
            color: #9CA3AF;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td style="width: 65%;">
                <h1 class="header-title">
                    {{ $order->reading_type === 'face' ? 'Vedic Face Reading Analysis' : 'Vedic Hast Rekha Analysis' }}
                </h1>
                <div class="header-subtitle">
                    {{ $order->reading_type === 'face' ? 'Samudrik Shastra Personal Portrait & Destiny Insights' : 'Ancient Vedic Palmistry Life Path, Fortune & Remedies Report' }}
                </div>
            </td>
            <td class="report-meta" style="width: 35%;">
                <div class="meta-badge">Order #AI-{{ $order->id }}</div>
                <div style="margin-top: 4px;">Date: {{ $order->created_at ? $order->created_at->format('d M, Y') : date('d M, Y') }}</div>
                <div>Status: <strong style="color: #059669;">Verified Complete</strong></div>
            </td>
        </tr>
    </table>

    <!-- User Information Card -->
    <table class="user-card">
        <tr>
            <td style="width: 50%;"><strong>Seeker Name:</strong> {{ $order->user->name ?? 'Blessed Seeker' }}</td>
            <td style="width: 50%;"><strong>Module:</strong> {{ $order->reading_type === 'face' ? 'Mukh Samudrika (Face Reading)' : 'Hast Rekha (Palm Reading)' }}</td>
        </tr>
        <tr>
            <td><strong>Gender:</strong> {{ ucfirst($order->user->gender ?? 'Not Specified') }}</td>
            <td><strong>Date of Birth:</strong> {{ $order->user->birthDate ?? 'Not Specified' }}</td>
        </tr>
    </table>

    <!-- Scanned Images Showcase -->
    <table class="images-table">
        <tr>
            @if ($order->reading_type === 'palm')
                @if (!empty($rightHandBase64))
                    <td class="image-cell" style="width: 50%;">
                        <img src="{{ $rightHandBase64 }}" alt="Right Hand">
                        <div class="image-label">Right Palm (Karma & Manifested Destiny)</div>
                    </td>
                @endif
                @if (!empty($leftHandBase64))
                    <td class="image-cell" style="width: 50%;">
                        <img src="{{ $leftHandBase64 }}" alt="Left Hand">
                        <div class="image-label">Left Palm (Inherent Potentials & Karmic Heritage)</div>
                    </td>
                @endif
            @else
                @if (!empty($faceBase64))
                    <td class="image-cell" style="width: 100%;">
                        <img src="{{ $faceBase64 }}" alt="Face Portrait">
                        <div class="image-label">Scanned Facial Portrait (Samudrik Shastra)</div>
                    </td>
                @endif
            @endif
        </tr>
    </table>

    <!-- Overall Life / Face Energy Overview -->
    <div class="section-box">
        <div class="section-title">🌟 Life & Aura Overview</div>
        <div class="section-body">
            {{ $analysis['life_overview'] ?? $analysis['face_overview'] ?? 'Your palm and facial aura signify positive planetary harmony, resilience in adversity, and progressive destiny.' }}
        </div>
    </div>

    @if ($order->reading_type === 'palm')
        <!-- PALM SPECIFIC SECTIONS -->
        <div class="section-box">
            <div class="section-title">❤️ Heart Line Analysis (Hridaya Rekha)</div>
            <div class="section-body">
                {{ $analysis['heart_line_analysis'] ?? 'Your Heart Line reflects emotional depth, honesty, and strong devotion in relationships.' }}
            </div>
        </div>

        <div class="section-box">
            <div class="section-title">🧠 Head Line Analysis (Mastishk Rekha)</div>
            <div class="section-body">
                {{ $analysis['head_line_analysis'] ?? 'A balanced Head Line points to sharp intellect, strategic patience, and structured decision making.' }}
            </div>
        </div>

        <div class="section-box">
            <div class="section-title">📈 Fate & Sun Line (Bhagya & Surya Rekha)</div>
            <div class="section-body">
                {{ $analysis['fate_line_analysis'] ?? 'Your Fate Line shows independent initiative, overcoming early challenges, and compounding career fruits.' }}
            </div>
        </div>

        <div class="section-box">
            <div class="section-title">🪐 Planetary Mounts (Graha Parvat)</div>
            <div class="section-body">
                {{ $analysis['mounts_analysis'] ?? 'Benefic development on the Mounts of Jupiter and Venus blesses you with social wisdom, comfort, and vitality.' }}
            </div>
        </div>
    @else
        <!-- FACE SPECIFIC SECTIONS -->
        <div class="section-box">
            <div class="section-title">👤 Forehead & Intellect (Mastak)</div>
            <div class="section-body">
                {{ $analysis['forehead_analysis'] ?? 'High forehead signifies broad perspective, creative thinking, and strong parental guidance.' }}
            </div>
        </div>

        <div class="section-box">
            <div class="section-title">👁️ Eyes & Perception (Netra & Bhrumadhya)</div>
            <div class="section-body">
                {{ $analysis['eyes_and_brows_analysis'] ?? 'Clear perception and acute intuition; you easily recognize authentic character in others.' }}
            </div>
        </div>

        <div class="section-box">
            <div class="section-title">👃 House of Wealth & Ambition (Nasika)</div>
            <div class="section-body">
                {{ $analysis['nose_analysis'] ?? 'Favorable nasal contours denote steady monetary accumulation and financial discernment.' }}
            </div>
        </div>

        <div class="section-box">
            <div class="section-title">👄 Speech & Grounding (Adhara & Chibuk)</div>
            <div class="section-body">
                {{ $analysis['lips_and_speech_analysis'] ?? 'Warm eloquence coupled with solid jawline stability denotes perseverance in challenging times.' }}
            </div>
        </div>
    @endif

    <!-- Career and Relationships -->
    <table style="width: 100%; margin-bottom: 12px;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 6px;">
                <div class="section-box" style="margin-bottom: 0;">
                    <div class="section-title">💼 Career & Prosperity</div>
                    <div class="section-body">
                        {{ $analysis['career_and_money'] ?? 'Progressive professional phase with steady financial inflow and disciplined investments.' }}
                    </div>
                </div>
            </td>
            <td style="width: 50%; vertical-align: top; padding-left: 6px;">
                <div class="section-box" style="margin-bottom: 0;">
                    <div class="section-title">💖 Love & Family Life</div>
                    <div class="section-body">
                        {{ $analysis['love_and_marriage'] ?? 'Deep loyalty and harmonious family ties. Patience and mutual understanding ensure peace.' }}
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Vedic Remedies (Upay) Box -->
    <div class="remedy-box">
        <div class="remedy-title">🕉️ Recommended Vedic Remedies (Upay)</div>
        <ul class="remedy-list">
            @if (!empty($analysis['vedic_remedies']) && is_array($analysis['vedic_remedies']))
                @foreach ($analysis['vedic_remedies'] as $remedy)
                    <li>{{ $remedy }}</li>
                @endforeach
            @else
                <li>Chant "Om Namah Shivaya" or "Gayatri Mantra" 108 times on auspicious mornings.</li>
                <li>Wear a natural 5-Mukhi Rudraksha on red silk thread for spiritual harmony and protective aura.</li>
            @endif
        </ul>
    </div>

    <!-- Lucky Elements Table -->
    <table class="lucky-table">
        <tr>
            <td class="lucky-cell lucky-cell-gold" style="width: 33.3%;">
                <div class="lucky-label">Lucky Number</div>
                <div class="lucky-value">{{ $analysis['lucky_number'] ?? '7' }}</div>
            </td>
            <td class="lucky-cell lucky-cell-green" style="width: 33.3%;">
                <div class="lucky-label">Lucky Color</div>
                <div class="lucky-value">{{ $analysis['lucky_color'] ?? 'Golden Yellow' }}</div>
            </td>
            <td class="lucky-cell" style="width: 33.3%;">
                <div class="lucky-label">Favorable Day</div>
                <div class="lucky-value">{{ $analysis['lucky_day'] ?? 'Thursday' }}</div>
            </td>
        </tr>
    </table>

    <!-- Footer Disclaimer -->
    <div class="footer">
        This reading is synthesized using Vedic Samudrik Shastra traditions & AI Multimodal Vision.<br>
        Astroremedys © {{ date('Y') }} • All rights reserved. Generated for personal guidance & spiritual enrichment.
    </div>

</body>
</html>

