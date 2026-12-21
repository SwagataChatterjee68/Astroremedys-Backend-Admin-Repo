@extends('frontend.layout.master')

@section('content')
<style>
    /* Modern Horoscope Page Styling */
    .horo-page-wrapper {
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

    .horo-hero-section {
        background: #FFF8CC !important;
        border-bottom: 1px solid #F7E580 !important;
        padding: 40px 0 35px 0 !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04) !important;
    }

    .horo-hero-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 800 !important;
        font-size: 2.2rem !important;
        color: #0f172a !important;
        letter-spacing: -0.5px;
    }

    .horo-hero-sub {
        font-size: 1rem;
        color: #64748b;
        max-width: 680px;
        margin: 10px auto 0 auto;
        line-height: 1.6;
    }

    /* Zodiac Sign Grid Card */
    .zodiac-card {
        background: #FFFDF0 !important;
        border: 1px solid #F7E580 !important;
        border-radius: 24px !important;
        padding: 24px 16px !important;
        text-align: center !important;
        transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1) !important;
        box-shadow: 0 6px 20px rgba(230, 81, 0, 0.05) !important;
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .zodiac-card:hover {
        transform: translateY(-6px) !important;
        box-shadow: 0 16px 36px rgba(230, 81, 0, 0.18) !important;
        border-color: #ff6b00 !important;
    }

    .zodiac-img-wrapper {
        width: 105px;
        height: 105px;
        border-radius: 50%;
        background: #fff2eb;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 14px;
        border: 3px solid #ffffff;
        box-shadow: 0 4px 12px rgba(230, 81, 0, 0.12);
        transition: transform 0.35s ease;
    }

    .zodiac-card:hover .zodiac-img-wrapper {
        transform: scale(1.08);
    }

    .zodiac-img-wrapper img {
        width: 80px;
        height: 80px;
        object-fit: contain;
    }

    .zodiac-name {
        font-family: 'Playfair Display', serif !important;
        font-weight: 700 !important;
        font-size: 1.15rem !important;
        color: #0f172a !important;
        margin-bottom: 0 !important;
        transition: color 0.25s ease;
    }

    .zodiac-card:hover .zodiac-name {
        color: #ff6b00 !important;
    }

    .info-section-card {
        background: #ffffff;
        border-radius: 24px;
        border: 1px solid #ffe0cc;
        padding: 40px 32px;
        box-shadow: 0 8px 24px rgba(230, 81, 0, 0.05);
    }

    .cta-astrologer-banner {
        background: linear-gradient(135deg, #fff2eb 0%, #ffe0cc 100%);
        border-radius: 24px;
        border: 1px solid #ffd0b3;
        padding: 32px;
        box-shadow: 0 8px 24px rgba(230, 81, 0, 0.08);
    }

    .btn-cta-ask {
        background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 30px !important;
        padding: 12px 32px !important;
        font-weight: 700 !important;
        font-size: 15px !important;
        box-shadow: 0 6px 20px rgba(230, 81, 0, 0.28) !important;
        transition: all 0.25s ease !important;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-cta-ask:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 10px 25px rgba(230, 81, 0, 0.4) !important;
        color: #ffffff !important;
    }
</style>

<!-- Breadcrumbs -->
<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container" style="max-width: 1280px;">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize; ">
                    <span class="text-white breadcrumbs">
                        <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i> <span class="breadcrumbtext">Daily Horoscope</span>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Hero Banner -->
<div class="horo-hero-section text-center">
    <div class="container" style="max-width: 1280px;">
        <h1 class="horo-hero-title">Daily Horoscope Forecasts</h1>
        <p class="horo-hero-sub">Select your Zodiac Sign below to receive accurate daily astrological predictions regarding your career, health, relationships, and financial success.</p>
    </div>
</div>

<!-- Main Zodiac Listing Wrapper -->
<div class="horo-page-wrapper py-5">
    <div class="container" style="max-width: 1280px;">
        <div class="row">
            @foreach ($gethoroscopesign['recordList'] as $horoscopesign)
            <div class="col-6 col-md-4 col-lg-3 col-xl-2 mb-4 d-flex align-items-stretch" data-aos="fade-up">
                <a href="{{ route('front.dailyHoroscope', ['slug' => $horoscopesign['slug']]) }}"
                    title="{{ $horoscopesign['name'] }}" class="text-decoration-none w-100">
                    <div class="zodiac-card">
                        <div class="zodiac-img-wrapper">
                            <img src="{{ Str::startsWith($horoscopesign['image'], ['http://','https://']) ? $horoscopesign['image'] : '/' . $horoscopesign['image'] }}"
                                onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                                alt="{{ $horoscopesign['name'] }}">
                        </div>
                        <h3 class="zodiac-name">{{ $horoscopesign['name'] }}</h3>
                    </div>
                </a>
            </div>
            @endforeach
        </div>

        <!-- Info & Insights Section -->
        <div class="info-section-card mt-5">
            <h2 class="font-weight-bold text-center mb-4" style="font-family: 'Playfair Display', serif; color: #0f172a;">Why Check Your Horoscope Daily?</h2>
            <div class="row text-secondary" style="line-height: 1.7; font-size: 0.95rem;">
                <div class="col-md-6 mb-3">
                    <p>Every day presents new celestial alignments. The movements of planetary bodies, the Sun, and the Moon influence different houses in your birth chart, affecting your energy, emotions, and decisions.</p>
                    <p>Your Daily Horoscope provides a deep breakdown of upcoming opportunities and potential roadblocks in your personal and professional life.</p>
                </div>
                <div class="col-md-6 mb-3">
                    <p>By reading your horoscope every morning, you gain mental clarity, greater confidence, and foresight to navigate life's challenges with poise.</p>
                    <p>Whether planning financial investments, career moves, or relationship discussions, daily horoscope guidance aligns your actions with the cosmic rhythm.</p>
                </div>
            </div>
        </div>

        <!-- CTA Consultation Banner -->
        <div class="cta-astrologer-banner mt-4">
            <div class="row align-items-center">
                <div class="col-lg-8 text-center text-lg-left mb-3 mb-lg-0">
                    <h3 class="font-weight-bold mb-2" style="font-family: 'Playfair Display', serif; color: #0f172a;">Will You Be Rich & Successful in Future?</h3>
                    <p class="text-muted mb-0 font-15">Connect directly with verified expert astrologers to uncover what is written in your stars.</p>
                </div>
                <div class="col-lg-4 text-center text-lg-right">
                    <a href="{{ route('front.chatList') }}" class="btn-cta-ask text-decoration-none">
                        <i class="fa-solid fa-comments"></i> Consult Astrologer Now
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
