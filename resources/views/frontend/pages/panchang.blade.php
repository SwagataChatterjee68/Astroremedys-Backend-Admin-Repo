@extends('frontend.layout.master')
@section('content')
@php
$todayActive = !request()->has('panchangDate');
$tomorrowActive = request('panchangDate') === date('Y-m-d', strtotime('+1 day'));
$selectedDate = request('panchangDate', date('Y-m-d'));
$displayDateFormatted = date('l, d F Y', strtotime($selectedDate));
@endphp

<style>
    /* Modern Astrology Panchang Styling */
    .panchang-wrapper {
        background-color: var(--theme-base, #fff8f5) !important;
        min-height: 85vh;
        padding-bottom: 70px;
    }

    .astroway-breadcrumb {
        background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
        padding: 12px 0 !important;
        box-shadow: 0 4px 12px rgba(230, 81, 0, 0.15);
    }

    .astroway-breadcrumb .breadcrumbtext {
        font-weight: 700;
        font-size: 15px;
    }

    /* Hero Section */
    .panchang-hero {
        background: #FFFDF0 !important;
        border-radius: 24px;
        padding: 36px 28px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        border: 1px solid #F7E580 !important;
        margin-top: 24px;
        margin-bottom: 28px;
        position: relative;
        overflow: hidden;
    }

    .panchang-hero::before {
        content: '';
        position: absolute;
        top: -60px;
        right: -60px;
        width: 180px;
        height: 180px;
        background: radial-gradient(circle, rgba(251, 192, 45, 0.15) 0%, rgba(255, 255, 255, 0) 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .celestial-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #FFFDE6 !important;
        color: #d78b00 !important;
        font-size: 13px;
        font-weight: 700;
        padding: 6px 16px;
        border-radius: 30px;
        border: 1px solid #F7E580 !important;
        margin-bottom: 14px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .panchang-hero h1 {
        font-size: 2.2rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 8px;
        letter-spacing: -0.5px;
    }

    .panchang-date-subtitle {
        font-size: 1.1rem;
        font-weight: 700;
        color: #d78b00 !important;
        margin-bottom: 16px;
    }

    .panchang-hero p {
        font-size: 0.96rem;
        color: #475569;
        line-height: 1.65;
        max-width: 820px;
        margin: 0 auto;
    }

    /* Modern Pill Navigation Tabs */
    .pill-tabs-container {
        display: inline-flex;
        background: #FFFDF0 !important;
        padding: 6px;
        border-radius: 40px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
        border: 1px solid #F7E580 !important;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: center;
    }

    .pill-tab-btn {
        padding: 10px 24px;
        font-size: 14px;
        font-weight: 700;
        border-radius: 30px;
        color: #334155;
        background: transparent;
        border: none;
        transition: all 0.3s ease;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .pill-tab-btn:hover {
        color: #d78b00;
        background: #FFFDE6;
    }

    .pill-tab-btn.active {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        font-weight: 700 !important;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
    }

    .pill-tab-btn.active *,
    .pill-tab-btn.active i {
        color: #000000 !important;
        font-weight: 700 !important;
    }

    /* Calendar Dropdown Panel */
    .calendar-picker-card {
        background: #FFFDF0 !important;
        border-radius: 20px;
        border: 1px solid #F7E580 !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.04);
        padding: 20px;
        margin-top: 16px;
    }

    .month-title {
        font-size: 1.1rem;
        font-weight: 800;
        color: #d78b00 !important;
        background: #FFFDE6 !important;
        padding: 8px 24px;
        border-radius: 20px;
        display: inline-block;
        border: 1px solid #F7E580 !important;
    }

    .daybox {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #f8fafc;
        color: #334155;
        font-weight: 700;
        font-size: 14px;
        margin: 4px;
        text-decoration: none !important;
        transition: all 0.25s ease;
        border: 1px solid #e2e8f0;
    }

    .daybox:hover {
        background: #fff2eb;
        color: #ff6b00;
        border-color: #ff6b00;
        transform: translateY(-2px);
    }

    .daybox.high {
        background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
        color: #ffffff !important;
        border-color: #e65100 !important;
        box-shadow: 0 4px 10px rgba(230, 81, 0, 0.3);
    }

    /* Modern Detail Cards */
    .panchang-card {
        background: #ffffff;
        border-radius: 24px;
        border: 1px solid #ffe0cc;
        box-shadow: 0 8px 24px rgba(230, 81, 0, 0.05);
        padding: 24px;
        height: 100%;
        transition: all 0.3s ease;
    }

    .panchang-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 32px rgba(230, 81, 0, 0.12);
        border-color: #ff6b00;
    }

    .card-header-badge {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 20px;
        padding-bottom: 12px;
        border-bottom: 2px solid #fff2eb;
    }

    .card-header-badge i {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        background: #fff2eb;
        color: #ff5500;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
    }

    .panchang-data-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 11px 0;
        border-bottom: 1px dashed #e2e8f0;
        font-size: 14px;
    }

    .panchang-data-row:last-child {
        border-bottom: none;
    }

    .panchang-label {
        font-weight: 700;
        color: #475569;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .panchang-value {
        font-weight: 800;
        color: #0f172a;
        text-align: right;
    }

    /* Sun & Moon Timings Grid Boxes */
    .sun-moon-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
    }

    .timing-box {
        background: #f8fafc;
        border-radius: 16px;
        padding: 16px;
        border: 1px solid #e2e8f0;
        text-align: center;
        transition: all 0.25s ease;
    }

    .timing-box:hover {
        background: #fff2eb;
        border-color: #ffe0cc;
        transform: translateY(-2px);
    }

    .timing-box i {
        font-size: 1.4rem;
        margin-bottom: 6px;
        display: block;
    }

    .timing-title {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .timing-time {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
    }

    /* Empty State Card */
    .empty-panchang-card {
        background: #ffffff;
        border-radius: 24px;
        border: 1px solid #ffe0cc;
        box-shadow: 0 10px 30px rgba(230, 81, 0, 0.06);
        padding: 50px 30px;
        text-align: center;
        max-width: 580px;
        margin: 40px auto;
    }

    .empty-icon-circle {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: #fff2eb;
        color: #ff6b00;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.2rem;
        margin: 0 auto 20px auto;
        box-shadow: 0 6px 18px rgba(230, 81, 0, 0.15);
    }

    .empty-panchang-card h3 {
        font-size: 1.4rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 10px;
    }

    .empty-panchang-card p {
        color: #64748b;
        font-size: 0.95rem;
        line-height: 1.6;
        margin-bottom: 24px;
    }
</style>

<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container" style="max-width: 1280px;">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize; ">
                    <span class="text-white breadcrumbs">
                        <a href="{{route('front.home')}}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i> <a href="#" style="color:white;text-decoration:none">Panchang</a>
                        <i class="fa fa-chevron-right"></i> Today's Panchang
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="panchang-wrapper">
    <div class="container" style="max-width: 1280px;">
        <!-- Hero Header -->
        <div class="panchang-hero text-center">
            <div class="celestial-badge">
                <i class="fa-solid fa-moon text-warning"></i> Vedic Daily Horoscope Calendar
            </div>

            <h1>
                @if($tomorrowActive)
                    Tomorrow’s Panchang <span style="color: #d78b00; font-weight: 700;">(Kal Ka Panchang)</span>
                @else
                    Today’s Panchang <span style="color: #d78b00; font-weight: 700;">(Aaj Ka Panchang)</span>
                @endif
            </h1>

            <div class="panchang-date-subtitle">
                <i class="fa-solid fa-calendar-day mr-1"></i> {{ $displayDateFormatted }}
            </div>

            <p>Panchang is the sacred Hindu calendar based on Vedic astrology, revealing day-to-day Tithis, Nakshatras, Yogas, and auspicious timelines. Astroway's Panchang is calculated using rare, traditional methods trusted by {{ucfirst($professionTitle)}}s for centuries to guide auspicious beginnings and life decisions.</p>

            <!-- Modern Pill Navigation Tabs -->
            <div class="mt-4">
                <div class="pill-tabs-container">
                    <a class="pill-tab-btn" data-toggle="collapse" href="#card-element-1" role="button">
                        <i class="fa-solid fa-calendar-days"></i> Calendar <i class="fa-solid fa-chevron-down font-12 ml-1"></i>
                    </a>

                    <a class="pill-tab-btn {{ $todayActive ? 'active' : '' }}" href="{{ route('front.getPanchang') }}">
                        <i class="fa-solid fa-sun"></i> TODAY
                    </a>

                    <a class="pill-tab-btn {{ $tomorrowActive ? 'active' : '' }}" href="{{ route('front.getPanchang', ['panchangDate' => date('Y-m-d', strtotime('+1 day'))]) }}">
                        <i class="fa-solid fa-moon"></i> TOMORROW
                    </a>
                </div>
            </div>

            <!-- Date Picker Dropdown -->
            <div id="card-element-1" class="collapse">
                <div class="calendar-picker-card text-center">
                    <div class="month-title mb-3">
                        <i class="fa-solid fa-calendar-week mr-2"></i> {{ date('F Y', strtotime($selectedDate)) }}
                    </div>
                    <div>
                        @php
                        $year = date('Y', strtotime($selectedDate));
                        $month = date('m', strtotime($selectedDate));
                        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                        @endphp
                        @for ($day = 1; $day <= $daysInMonth; $day++)
                            @php
                            $date = sprintf("%02d", $day);
                            $fullDate = "$year-$month-$date";
                            @endphp
                            <a href="{{ route('front.getPanchang', ['panchangDate' => $fullDate]) }}"
                                class="daybox {{ request('panchangDate', date('Y-m-d')) == $fullDate ? 'high' : '' }}">
                                {{ $day }}
                            </a>
                        @endfor
                    </div>
                </div>
            </div>
        </div>

        <!-- Panchang Content -->
        @if(!empty($getPanchang['response']['tithi']))
        <div class="row">
            <!-- Card 1: Essential Panchang Elements -->
            <div class="col-lg-6 col-12 mb-4">
                <div class="panchang-card">
                    <div class="card-header-badge">
                        <i class="fa-solid fa-om"></i> Key Panchang Elements
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-moon text-warning"></i> Tithi
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['tithi']['name'] ?? 'N/A' }}</span>
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-star text-warning"></i> Nakshatra
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['nakshatra']['name'] ?? 'N/A' }}</span>
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-dharmachakra text-danger"></i> Yoga
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['yoga']['name'] ?? 'N/A' }}</span>
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-compass text-info"></i> Karana
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['karana']['name'] ?? 'N/A' }}</span>
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-yin-yang text-primary"></i> Rasi (Zodiac Sign)
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['rasi']['name'] ?? 'N/A' }}</span>
                    </div>

                    @if(isset($getPanchang['response']['advanced_details']['masa']))
                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-circle-half-stroke text-success"></i> Paksha
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['advanced_details']['masa']['paksha'] ?? 'N/A' }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Card 2: Celestial Timings & Lunar Month -->
            <div class="col-lg-6 col-12 mb-4">
                <div class="panchang-card">
                    <div class="card-header-badge">
                        <i class="fa-solid fa-sun"></i> Sun & Moon Timings
                    </div>

                    <div class="sun-moon-grid mb-4">
                        <div class="timing-box">
                            <i class="fa-solid fa-sun text-warning"></i>
                            <div class="timing-title">Sunrise</div>
                            <div class="timing-time">{{ $getPanchang['response']['advanced_details']['sun_rise'] ?? 'N/A' }}</div>
                        </div>

                        <div class="timing-box">
                            <i class="fa-solid fa-cloud-sun" style="color: #e65100;"></i>
                            <div class="timing-title">Sunset</div>
                            <div class="timing-time">{{ $getPanchang['response']['advanced_details']['sun_set'] ?? 'N/A' }}</div>
                        </div>

                        <div class="timing-box">
                            <i class="fa-solid fa-moon text-primary"></i>
                            <div class="timing-title">Moonrise</div>
                            <div class="timing-time">{{ $getPanchang['response']['advanced_details']['moon_rise'] ?? 'N/A' }}</div>
                        </div>

                        <div class="timing-box">
                            <i class="fa-solid fa-cloud-moon text-secondary"></i>
                            <div class="timing-title">Moonset</div>
                            <div class="timing-time">{{ $getPanchang['response']['advanced_details']['moon_set'] ?? 'N/A' }}</div>
                        </div>
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-calendar-check text-success"></i> Amanta Month
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['advanced_details']['masa']['amanta_name'] ?? 'N/A' }}</span>
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-calendar-day text-info"></i> Purnimanta Month
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['advanced_details']['masa']['purnimanta_name'] ?? 'N/A' }}</span>
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-solid fa-circle text-warning"></i> Next Full Moon
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['advanced_details']['next_full_moon'] ?? 'N/A' }}</span>
                    </div>

                    <div class="panchang-data-row">
                        <span class="panchang-label">
                            <i class="fa-regular fa-circle text-dark"></i> Next New Moon
                        </span>
                        <span class="panchang-value">{{ $getPanchang['response']['advanced_details']['next_new_moon'] ?? 'N/A' }}</span>
                    </div>
                </div>
            </div>
        </div>
        @else

        <!-- Empty State Card -->
        <div class="empty-panchang-card">
            <div class="empty-icon-circle">
                <i class="fa-solid fa-moon"></i>
            </div>
            <h3>No Panchang Found</h3>
            <p>Panchang data for the selected date is currently unavailable. Please pick a different date from the calendar or click below to view today's Panchang.</p>
            <a href="{{ route('front.getPanchang') }}" class="btn btn-chat px-4">
                <i class="fa-solid fa-rotate-right mr-1"></i> View Today's Panchang
            </a>
        </div>
        @endif
    </div>
</div>
@endsection
