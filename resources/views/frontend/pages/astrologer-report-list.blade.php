@extends('frontend.layout.master')

@php
use Symfony\Component\HttpFoundation\Session\Session;
$session = new Session();
$token = $session->get('token');
$countries = DB::table('countries')
->orderByRaw("CASE WHEN phonecode = 91 THEN 0 ELSE 1 END")
->get();
@endphp

@section('content')
<style>
    /* Global Saffron Modern Astrologer Report List Styling */
    .astrolist-page-wrapper {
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

    /* Modern Filter Header Bar */
    .expert-search-section {
        background: #FFFDF0 !important;
        border-bottom: 1px solid #F7E580 !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04) !important;
        margin-bottom: 28px !important;
        padding: 20px 0 !important;
    }

    .expert-search-form h1 {
        font-size: 1.4rem !important;
        font-weight: 800 !important;
        color: #222222 !important;
        margin: 0 !important;
        letter-spacing: -0.3px;
    }

    .search-box {
        position: relative;
        width: 100%;
    }

    .search-box input {
        background: #FFFDF0 !important;
        border: 2px solid #F7E580 !important;
        border-radius: 30px !important;
        padding: 10px 42px 10px 20px !important;
        font-size: 14px !important;
        font-weight: 500 !important;
        color: #222222 !important;
        transition: all 0.3s ease !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
    }

    .search-box input:focus {
        border-color: #FBC02D !important;
        box-shadow: 0 6px 18px rgba(251, 192, 45, 0.25) !important;
    }

    .search-box .search-btn {
        position: absolute;
        right: 6px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #d78b00;
        font-size: 16px;
        width: 34px;
        height: 34px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .expert-search-section select.form-control {
        background: #FFFDF0 !important;
        border: 2px solid #F7E580 !important;
        border-radius: 30px !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        color: #444444 !important;
        height: 44px !important;
        padding: 6px 18px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03) !important;
        transition: all 0.3s ease !important;
    }

    .expert-search-section select.form-control:focus {
        border-color: #FBC02D !important;
    }

    #clearButton {
        background: #FFFDE6 !important;
        color: #000000 !important;
        border: 2px solid #F7E580 !important;
        border-radius: 30px !important;
        font-size: 13.5px !important;
        font-weight: 700 !important;
        padding: 8px 20px !important;
        transition: all 0.3s ease !important;
        height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    #clearButton:hover {
        background: #ff6b00 !important;
        color: #ffffff !important;
        border-color: #ff6b00 !important;
    }

    /* 3-Column Responsive Grid Layout */
    #expert-list {
        display: grid !important;
        grid-template-columns: repeat(3, 1fr) !important;
        gap: 24px !important;
        padding: 0 !important;
    }

    @media (max-width: 991.98px) {
        #expert-list {
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 20px !important;
        }
    }

    @media (max-width: 575.98px) {
        #expert-list {
            grid-template-columns: 1fr !important;
            gap: 16px !important;
        }
    }

    /* Premium White Rounded Cards */
    #expert-list .psychic-card {
        background: #ffffff !important;
        border-radius: 20px !important;
        box-shadow: 0 6px 20px rgba(230, 81, 0, 0.05) !important;
        border: 1px solid #ffe0cc !important;
        transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1) !important;
        margin-bottom: 0 !important;
        position: relative !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        width: 100% !important;
        padding: 20px !important;
        overflow: visible !important;
    }

    #expert-list .psychic-card:hover {
        transform: translateY(-5px) !important;
        box-shadow: 0 16px 36px rgba(230, 81, 0, 0.18) !important;
        border-color: #ff6b00 !important;
    }

    #expert-list .psychic-card ul li.w-100 a,
    #expert-list .psychic-card ul li.w-100 span {
        max-width: 100% !important;
    }

    .psyich-img {
        width: 85px;
        height: 85px;
        border-radius: 50%;
        position: relative;
    }

    .psyich-img img {
        border-radius: 50% !important;
        border: 3px solid #ffffff !important;
        box-shadow: 0 4px 12px rgba(230, 81, 0, 0.12) !important;
        object-fit: cover !important;
        width: 85px !important;
        height: 85px !important;
    }

    div.status-badge {
        display: none !important;
    }

    div.status-badge-txt {
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
        margin-top: 6px !important;
        width: 100% !important;
        text-align: center !important;
        box-shadow: none !important;
    }

    span.status-badge-txt {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 5px !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        padding: 3px 12px !important;
        border-radius: 20px !important;
        text-transform: capitalize !important;
    }

    span.status-badge-txt.specific-Clr-Online {
        background: #e8f5e9 !important;
        color: #1b5e20 !important;
        border: 1px solid #a5d6a7 !important;
    }

    span.status-badge-txt.specific-Clr-Online::before {
        content: '' !important;
        display: inline-block !important;
        width: 7px !important;
        height: 7px !important;
        border-radius: 50% !important;
        background-color: #22c55e !important;
        box-shadow: 0 0 0 2px rgba(34, 197, 94, 0.25) !important;
    }

    span.status-badge-txt.specific-Clr-Busy {
        background: #fff3e0 !important;
        color: #e65100 !important;
        border: 1px solid #ffe0b2 !important;
    }

    span.status-badge-txt.specific-Clr-Busy::before {
        content: '' !important;
        display: inline-block !important;
        width: 7px !important;
        height: 7px !important;
        border-radius: 50% !important;
        background-color: #f59e0b !important;
        box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25) !important;
    }

    span.status-badge-txt.specific-Clr-Offline {
        background: #f1f5f9 !important;
        color: #475569 !important;
        border: 1px solid #cbd5e1 !important;
    }

    span.status-badge-txt.specific-Clr-Offline::before {
        content: '' !important;
        display: inline-block !important;
        width: 7px !important;
        height: 7px !important;
        border-radius: 50% !important;
        background-color: #94a3b8 !important;
    }

    .btn-report {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border: none !important;
        border-radius: 20px !important;
        padding: 6px 16px !important;
        font-weight: 700 !important;
        font-size: 12px !important;
        box-shadow: 0 2px 8px rgba(251, 192, 45, 0.3) !important;
        transition: all 0.2s ease !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        white-space: nowrap !important;
        gap: 6px !important;
        text-decoration: none !important;
        cursor: pointer !important;
    }

    .btn-report:hover {
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 12px rgba(255, 160, 0, 0.4) !important;
        color: #000000 !important;
    }

    .btn-report i {
        font-size: 12px !important;
        color: #000000 !important;
        margin: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .must-try-badge {
        background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
        border-radius: 0 0 10px 10px !important;
        padding: 4px 12px !important;
        top: 0 !important;
        right: 20px !important;
        left: auto !important;
        z-index: 10 !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px !important;
        box-shadow: 0 4px 10px rgba(230, 81, 0, 0.3) !important;
    }

    .btn-load-more {
        background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 30px !important;
        padding: 12px 40px !important;
        font-weight: 700 !important;
        font-size: 15px !important;
        box-shadow: 0 6px 20px rgba(230, 81, 0, 0.28) !important;
        transition: all 0.25s ease !important;
    }

    .btn-load-more:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 10px 25px rgba(230, 81, 0, 0.4) !important;
        color: #ffffff !important;
    }

    .modal-content {
        border-radius: 24px !important;
        border: 1px solid #ffe0cc !important;
        box-shadow: 0 16px 40px rgba(230, 81, 0, 0.15) !important;
    }

    .modal-header {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        border-bottom: 1px solid #F7E580 !important;
        padding: 20px 24px 16px 24px !important;
        color: #000000 !important;
    }

    .btn-chat {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border-radius: 30px !important;
        font-weight: 800 !important;
        padding: 10px 28px !important;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
        border: none !important;
    }

    .btn-chat:hover {
        color: #000000 !important;
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 20px rgba(255, 160, 0, 0.45) !important;
    }

    .error {
        color: #ef4444;
        font-size: 12px;
        display: none;
    }

    /* Mobile Header Bar */
    .kundli-mobile-header {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #1a1a1a !important;
        padding: 14px 20px !important;
        text-align: center !important;
        box-shadow: 0 4px 12px rgba(251, 192, 45, 0.25) !important;
    }

    .kundli-mobile-header h2 {
        color: #1a1a1a !important;
        margin: 0 !important;
        font-size: 1.3rem !important;
        font-weight: 700 !important;
    }

    /* Search Products Input Box */
    .kundli-search-container {
        max-width: 720px;
        margin: 20px auto 24px auto;
        padding: 0 15px;
    }

    .kundli-search-box {
        position: relative !important;
        width: 100% !important;
    }

    .kundli-search-box input {
        background: #FFFDE6 !important;
        border: 1.5px solid #F7E580 !important;
        border-radius: 30px !important;
        padding: 12px 20px 12px 48px !important;
        font-size: 14px !important;
        font-weight: 500 !important;
        color: #333333 !important;
        box-shadow: 0 2px 10px rgba(0,0,0,0.03) !important;
        transition: all 0.3s ease !important;
        width: 100% !important;
    }

    .kundli-search-box input:focus {
        border-color: #FBC02D !important;
        box-shadow: 0 4px 16px rgba(251, 192, 45, 0.25) !important;
        outline: none !important;
    }

    .kundli-search-box .search-icon {
        position: absolute;
        left: 18px;
        top: 50%;
        transform: translateY(-50%);
        color: #d78b00;
        font-size: 16px;
    }

    /* Kundli Report 2-Column Responsive Card Grid */
    .kundli-card-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 16px !important;
        padding: 0 10px !important;
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }

    .kundli-card-item {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }

    @media (min-width: 768px) {
        .kundli-card-grid {
            grid-template-columns: repeat(3, 1fr) !important;
            gap: 20px !important;
        }
    }

    @media (min-width: 992px) {
        .kundli-card-grid {
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 24px !important;
        }
    }

    /* Kundli Card Modern Styling */
    .kundli-report-card {
        background: #FFFDF0 !important;
        border-radius: 18px !important;
        border: 1px solid #F7E580 !important;
        box-shadow: 0 4px 18px rgba(0, 0, 0, 0.04) !important;
        padding: 16px 14px !important;
        display: flex !important;
        flex-direction: column !important;
        justify-content: space-between !important;
        transition: all 0.3s ease !important;
        height: 100% !important;
        position: relative !important;
    }

    .kundli-report-card:hover {
        transform: translateY(-4px) !important;
        box-shadow: 0 12px 30px rgba(251, 192, 45, 0.2) !important;
        border-color: #FBC02D !important;
    }

    /* Floating 3D Book Cover Image Container */
    .kundli-book-container {
        width: 100%;
        height: 170px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
        margin-bottom: 12px;
        padding-top: 8px;
    }

    .kundli-book-img {
        max-height: 155px;
        max-width: 125px;
        object-fit: contain;
        filter: drop-shadow(0 12px 14px rgba(0,0,0,0.22));
        transition: transform 0.3s ease, filter 0.3s ease;
    }

    .kundli-report-card:hover .kundli-book-img {
        transform: translateY(-5px) scale(1.04);
        filter: drop-shadow(0 16px 20px rgba(0,0,0,0.3));
    }

    .kundli-book-shadow {
        width: 85px;
        height: 10px;
        background: radial-gradient(ellipse at center, rgba(0,0,0,0.28) 0%, rgba(0,0,0,0) 70%);
        border-radius: 50%;
        margin-top: 4px;
    }

    .kundli-card-title {
        font-size: 13.5px !important;
        font-weight: 700 !important;
        color: #222222 !important;
        margin-bottom: 10px !important;
        line-height: 1.35 !important;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 36px;
    }

    .kundli-card-footer {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        margin-top: auto !important;
        padding-top: 8px !important;
    }

    .kundli-card-price {
        font-size: 14.5px !important;
        font-weight: 800 !important;
        color: #d78b00 !important;
        white-space: nowrap !important;
    }

    .kundli-card-btn {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #1a1a1a !important;
        border: none !important;
        border-radius: 22px !important;
        padding: 6px 20px !important;
        font-size: 12.5px !important;
        font-weight: 700 !important;
        box-shadow: 0 3px 10px rgba(251, 192, 45, 0.35) !important;
        transition: all 0.2s ease !important;
        cursor: pointer;
        text-decoration: none !important;
    }

    .kundli-card-btn:hover {
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        transform: scale(1.05) !important;
        box-shadow: 0 4px 14px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }
</style>

<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container" style="max-width: 1280px;">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize; ">
                    <span class="text-white breadcrumbs">
                        <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i> <span class="breadcrumbtext">Astrologer Report</span>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Astrologer Consultation & Written Reports Section -->
<div class="astrolist-page-wrapper py-5" style="background-color: #FFF8CC; border-top: 1px solid #F7E580;">
    <div class="container" style="max-width: 1280px;">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
            <div>
                <h3 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">
                    <i class="fa-solid fa-file-signature text-orange mr-2"></i> Consult Top Astrologers for Custom Handwritten Report
                </h3>
                <p class="text-muted font-14 mb-0">Select certified Vedic astrologers to get in-depth personalized analysis and remedies</p>
            </div>
        </div>

        <div id="expert-list">
            @if(isset($getAstrologer) && count($getAstrologer) > 0)
                @foreach ($getAstrologer as $astrologer)
                <div id="ATAAIOfferTile" class="psychic-card expertOnline ask-guruji"
                    data-astrologer-id="{{ $astrologer['id'] }}"
                    data-astrologer-name="{{ $astrologer['name'] }}"
                    data-report-rate="{{ $astrologer['reportRate'] ?? 500 }}">
                    <a href="{{ route('front.astrologerDetails', ['slug' => $astrologer['slug']]) }}" class="text-decoration-none">
                        @if (!empty($astrologer['is_boosted']) && $astrologer['is_boosted'] == 1)
                        <span class="must-try-badge font-10 position-absolute font-weight-semi text-center align-items-center justify-content-center text-white">Sponsored</span>
                        @endif
                        <ul class="list-unstyled d-flex mb-0">
                            <li class="mr-3 position-relative psychic-presence status-online" data-status="online">
                                <div class="psyich-img position-relative">
                                    @if (!empty($astrologer['profileImage']))
                                    <img width="85" height="85" style="border-radius:50%;" loading="lazy" src="{{ Str::startsWith($astrologer['profileImage'], ['http://','https://']) ? $astrologer['profileImage'] : '/' . $astrologer['profileImage'] }}" onerror="this.onerror=null;this.src='/public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png';" alt="{{ $astrologer['name'] }}" />
                                    @else
                                    <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}" width="85" height="85" style="border-radius:50%;">
                                    @endif
                                </div>
                                @if(($astrologer['chatStatus'] ?? '') == 'Busy')
                                <div class="status-badge specific-Clr-Busy" title="Online"></div>
                                <div class="status-badge-txt text-center specific-Clr-Busy"><span class="status-badge-txt specific-Clr-Busy tooltipex">{{ $astrologer['chatStatus'] }}</span></div>
                                @elseif(($astrologer['chatStatus'] ?? '') == 'Offline' || empty($astrologer['chatStatus']))
                                <div class="status-badge specific-Clr-Offline" title="Offline"></div>
                                <div class="status-badge-txt text-center specific-Clr-Offline"><span class="status-badge-txt specific-Clr-Offline tooltipex">{{ $astrologer['chatStatus'] ?? 'Offline'}}</span></div>
                                @else
                                <div class="status-badge specific-Clr-Online" title="Online"></div>
                                <div class="status-badge-txt text-center specific-Clr-Online"><span class="status-badge-txt specific-Clr-Online tooltipex">{{ $astrologer['chatStatus'] }}</span></div>
                                @endif
                            </li>

                            <li class="w-100 colorblack">
                                <span class="colorblack font-weight-bold font16 mt-0 ml-0 mr-0 mb-0 p-0 text-capitalize d-block" data-toggle="tooltip" title="" style="font-weight: bold;color: #495057 !important;">{{ $astrologer['name'] }}
                                    <svg id="Layer_1" fill="#495057" height="16" width="16" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 106.11 122.88">
                                        <path class="cls-1" d="M56.36,2.44A104.34,104.34,0,0,0,79.77,13.9a48.25,48.25,0,0,0,19.08,2.57l6.71-.61.33,6.74c1.23,24.79-2.77,46.33-11.16,63.32C86,103.6,72.58,116.37,55.35,122.85l-4.48,0c-16.84-6.15-30.16-18.57-39-36.47C3.62,69.58-.61,47.88.07,22l.18-6.65,6.61.34A64.65,64.65,0,0,0,28.23,13.5,60.59,60.59,0,0,0,48.92,2.79L52.51,0l3.85,2.44ZM52.93,19.3C66.46,27.88,78.68,31.94,89.17,31,91,68,77.32,96.28,53.07,105.41c-23.43-8.55-37.28-35.85-36.25-75,12.31.65,24.4-2,36.11-11.11ZM45.51,61.61a28.89,28.89,0,0,1,2.64,2.56,104.48,104.48,0,0,1,8.27-11.51c8.24-9.95,5.78-9.3,17.21-9.3L72,45.12a135.91,135.91,0,0,0-11.8,15.3,163.85,163.85,0,0,0-10.76,17.9l-1,1.91-.91-1.94a47.17,47.17,0,0,0-6.09-9.87,33.4,33.4,0,0,0-7.75-7.12c1.49-4.89,8.59-2.38,11.77.31Zm7.38-53.7c17.38,11,33.07,16.22,46.55,15,2.35,47.59-15.23,82.17-46.37,93.9C23,105.82,5.21,72.45,6.53,22.18,22.34,23,37.86,19.59,52.89,7.91Z" />
                                    </svg>
                                </span>
                                <span class="font-13 d-block color-red">
                                    <img src="{{ asset('public/frontend/homeimage/horoscope2.svg') }}" height="16" width="16" alt="">&nbsp;
                                    {{ !empty($astrologer['primarySkill']) ? implode(' | ', array_slice(explode(',', $astrologer['primarySkill']), 0, 3)) : (!empty($astrologer['allSkill']) ? implode(' | ', array_slice(explode(',', $astrologer['allSkill']), 0, 3)) : 'Vedic Astrology') }}
                                </span>
                                <span class="font-13 d-block exp-language">
                                    <img src="{{ asset('public/frontend/homeimage/language-icon.svg') }}" height="16" width="16" alt="">&nbsp;
                                    {{ !empty($astrologer['languageKnown']) ? implode(' • ', array_slice(explode(',', $astrologer['languageKnown']), 0, 3)) : 'English • Hindi' }}
                                </span>
                                <span class="font-13 d-block">
                                    <img src="{{ asset('public/frontend/homeimage/experience-expert-icon.svg') }}" height="16" width="16" alt="">&nbsp; Experience : {{ $astrologer['experienceInYears'] ?? 1 }} Years
                                </span>
                                <span class="font-13 font-weight-semi-bold d-flex">
                                    <span class="exprt-price">
                                        &nbsp; {{ $currency['value'] ?? '₹' }} {{ number_format($astrologer['reportRate'] ?? 500, 0) }}/Report
                                    </span>
                                </span>
                            </li>
                        </ul>

                        <div class="d-flex align-items-end position-relative mt-2">
                            <div class="d-block w-100">
                                <div class="row align-items-center">
                                    <div class="psy-review-section col-6">
                                        <div>
                                            <span class="colorblack font-12 m-0 p-0 d-block">
                                                <span style="color: #495057;font-size: 14px;font-weight: bold;">{{ number_format($astrologer['rating'] ?? 5, 1) }}</span>
                                                <span>
                                                    @for ($i = 1; $i <= 5; $i++)
                                                        @if ($i <= ($astrologer['rating'] ?? 5))
                                                        <i class="fas fa-star filled-star" style="font-size:10px"></i>
                                                        @else
                                                        <i class="far fa-star empty-star" style="font-size:10px"></i>
                                                        @endif
                                                    @endfor
                                                </span>
                                            </span>
                                        </div>
                                        <div>
                                            <span style="color: gray;font-size: 12px">({{ $astrologer['reviews'] ?? ($astrologer['totalOrder'] ?? 0) }})</span>
                                        </div>
                                    </div>
                                    <div class="col-6 responsiveReportBtn mt-1 text-right">
                                        <a class="btn btn-report align-items-center btn-get-report" role="button" data-toggle="modal" @if (!authcheck()) data-target="#loginSignUp" @else data-target="#intake" @endif style="cursor:pointer;">
                                            <i class="fa-solid fa-file-signature"></i> <span>Get Report</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                @endforeach
            @else
                <div class="col-12 text-center py-4">
                    <p class="text-muted">No astrologers available for report consultation at the moment.</p>
                </div>
            @endif
        </div>

        @if (isset($getAstrologer) && method_exists($getAstrologer, 'hasMorePages') && $getAstrologer->hasMorePages())
        <div class="text-center mt-4 mb-4">
            <button id="load-more" class="btn btn-outline-dark rounded-pill px-4 py-2 font-weight-bold" data-next-page="{{ $getAstrologer->currentPage() + 1 }}">Load More Astrologers</button>
        </div>
        @endif
    </div>
</div>

<!-- Product Order Modal (Instant Store Download / Plan) -->
<div class="modal fade rounded mt-2 mt-md-4" id="productBuyModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px; border: 1.5px solid #fed7aa; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
            <div class="modal-header align-items-center py-3" style="background: linear-gradient(90deg, #fff7ed 0%, #ffedd5 100%); border-radius: 18px 18px 0 0; border-bottom: 1px solid #fed7aa;">
                <div class="d-flex align-items-center">
                    <img id="buyProdImg" src="" style="width: 44px; height: 44px; object-fit: contain; margin-right: 12px;">
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0 text-dark" id="buyProdTitle" style="font-size: 16px;">Product Order</h5>
                        <small class="text-orange font-weight-bold font-12"><i class="fa-solid fa-tag mr-1"></i> Price: {{ $currency['value'] ?? '₹' }} <span id="buyProdPrice">0</span></small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 font-weight-bold" data-dismiss="modal">Close</button>
            </div>
            <div class="modal-body pt-3 pb-3" style="max-height: 80vh; overflow-y: auto;">
                <form class="px-2 font-14" id="productBuyForm">
                    <input type="hidden" name="plan_id" id="buyProdPlanId" value="">

                    <div class="row">
                        <!-- Full Name & DOB -->
                        <div class="col-12 col-md-6 py-2">
                            <label class="font-weight-600">Name <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="firstName" type="text" value="{{ authcheck()['name'] ?? '' }}" placeholder="Full Name" required pattern="^[a-zA-Z\s]+$" title="Name should contain only letters and spaces" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')" style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>
                        <div class="col-12 col-md-6 py-2">
                            <label class="font-weight-600">DOB (Date of Birth) <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="birthDate" type="date" required style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>

                        <!-- Birth Time & Place -->
                        <div class="col-12 col-md-6 py-2">
                            <label class="font-weight-600">Time (Birth Time) <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="birthTime" type="time" required style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>
                        <div class="col-12 col-md-6 py-2">
                            <label class="font-weight-600">Place (Birth Place) <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="birthPlace" type="text" placeholder="Birth City, State, Country" required oninput="this.value = this.value.replace(/[^a-zA-Z0-9\s,\.\-]/g, '')" style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>

                        <!-- Calling No. & WhatsApp No. (Strict 10 Digits) -->
                        <div class="col-12 col-md-6 py-2">
                            <label class="font-weight-600">Calling NO. <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="contactNo" type="tel" inputmode="numeric" maxlength="10" value="{{ authcheck()['contactNo'] ?? '' }}" placeholder="10-digit Mobile Number" required pattern="^[0-9]{10}$" title="Calling number must be exactly 10 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>
                        <div class="col-12 col-md-6 py-2">
                            <label class="font-weight-600">WP. NO (WhatsApp No.)</label>
                            <input class="form-control rounded-pill shadow-none" name="whatsapp_no" type="tel" inputmode="numeric" maxlength="10" value="{{ authcheck()['contactNo'] ?? '' }}" placeholder="10-digit WhatsApp Number" pattern="^[0-9]{10}$" title="WhatsApp number must be exactly 10 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)" style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>

                        <!-- Email & PIN (Strict 6 Digits) -->
                        <div class="col-12 col-md-6 py-2">
                            <label class="font-weight-600">Email <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="email" type="email" value="{{ authcheck()['email'] ?? '' }}" placeholder="Email Address" required style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>
                        <div class="col-12 col-md-6 py-2">
                            <label class="font-weight-600">PIN (Pincode) <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="pincode" type="text" inputmode="numeric" maxlength="6" placeholder="6-digit Pincode (e.g. 700001)" required pattern="^[0-9]{6}$" title="PIN must be exactly 6 digits" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6)" style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>

                        <!-- City, State, Country -->
                        <div class="col-12 col-md-4 py-2">
                            <label class="font-weight-600">City <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="city" type="text" placeholder="City (Letters only)" required pattern="^[a-zA-Z\s]+$" title="City should contain only letters" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')" style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>
                        <div class="col-12 col-md-4 py-2">
                            <label class="font-weight-600">State <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="state" type="text" placeholder="State (Letters only)" required pattern="^[a-zA-Z\s]+$" title="State should contain only letters" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')" style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>
                        <div class="col-12 col-md-4 py-2">
                            <label class="font-weight-600">Country <span class="text-danger">*</span></label>
                            <input class="form-control rounded-pill shadow-none" name="country" type="text" value="India" placeholder="Country (Letters only)" required pattern="^[a-zA-Z\s]+$" title="Country should contain only letters" oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')" style="border: 1.5px solid #fed7aa; height: 44px;">
                        </div>

                        <!-- Submit -> Pay Button -->
                        <div class="col-12 pt-3">
                            <button class="font-weight-bold w-100 btn btn-chat px-4 py-2" id="buyProdLoaderBtn" type="button" style="display:none;" disabled>
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing Order...
                            </button>
                            <button type="submit" class="btn btn-block btn-chat px-4 py-2 font-weight-bold font-15" id="buyProdSubmitBtn" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000; border: none; border-radius: 25px; height: 46px;">
                                <i class="fa-solid fa-lock mr-1"></i> PAY & ORDER NOW (<span id="btnBuyPriceLabel"></span>)
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Astrologer Intake Form --}}
<div class="modal fade rounded mt-2 mt-md-5 " id="intake" tabindex="-1" role="dialog"
    aria-labelledby="myLargeModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px; border: 1.5px solid #fed7aa;">
            <div class="modal-header align-items-center py-3" style="background: linear-gradient(90deg, #fff7ed 0%, #ffedd5 100%); border-radius: 18px 18px 0 0; border-bottom: 1px solid #fed7aa;">
                <div class="d-flex align-items-center">
                    <img id="modalAstroImg" src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}"
                         style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid #ea580c; margin-right: 12px;">
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0 text-dark" id="modalAstroTitle" style="font-size: 16px;">Request Astrologer Report</h5>
                        <small class="text-orange font-weight-bold font-12" id="modalAstroSubtitle"><i class="fa-solid fa-file-invoice mr-1"></i> Detailed Written Consultation Report</small>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-dismiss="modal">Close</button>
            </div>
            <div class="modal-body pt-2 pb-3">
                <div class="bg-white body">
                    <div class="row ">
                        <div class="col-lg-12 col-12 ">
                            <div class="mb-3 ">
                                <form class="px-2 font-14" method="post" id="intakeForm">
                                    @if (authcheck())
                                    <input type="hidden" name="userId" value="{{ authcheck()['id'] }}">
                                    <input type="hidden" name="countryCode" value="{{ authcheck()['countryCode'] }}">
                                    @endif
                                    <input type="hidden" name="astrologerId" id="astroId" value="">
                                    <input type="hidden" name="charge" id="astroCharge" value="">
                                    <input type="hidden" name="reportRate" id="reportRate" value="">

                                    <div class="row">
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="reportType" class="font-weight-600">Report Type <span class="color-red">*</span></label>
                                                <select class="form-control rounded-pill border-pink matchInTxt shadow-none" id="reportType" name="reportType" required>
                                                    <option value="">Select Report Type</option>
                                                    @if(isset($getReportType['recordList']) && count($getReportType['recordList']) > 0)
                                                        @foreach ($getReportType['recordList'] as $getReportTypeItem)
                                                        <option value="{{ $getReportTypeItem['id'] }}">
                                                            {{ $getReportTypeItem['title'] }}
                                                        </option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <label for="profileImage" class="font-weight-600">Contact No*</label>
                                            <div class="d-flex inputform country-dropdown-container" style="border: 1px solid #cbd5e1; border-radius: 30px; overflow: hidden;">
                                                <select class="form-control select2" id="countryCode1" name="countryCode" style="border: none; border-right: 1px solid #cbd5e1; border-radius: 0; width: 35%;">
                                                    @foreach ($countries as $country)
                                                    <option data-country="in" value="+{{ $country->phonecode }}" data-ucname="India">
                                                        +{{ $country->phonecode }} {{ $country->iso }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                <input class="form-control mobilenumber text-box single-line" id="contact" maxlength="12" name="contactNo" type="number" value="{{ old('contactNo') }}" style="border: none; border-radius: 0; width: 65%;" required>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="firstName" class="font-weight-600">First Name<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="firstName" name="firstName" placeholder="Enter First Name"
                                                    type="text" value="" pattern="^[a-zA-Z\s]{2,50}$"
                                                    title="Name should contain only letters and be between 2 and 50 characters long."
                                                    required
                                                    oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="lastName" class="font-weight-600">Last Name</label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="lastName" name="lastName" placeholder="Enter Last Name"
                                                    type="text" value="">
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="Gender" class="font-weight-600">Gender <span class="color-red">*</span></label>
                                                <select class="form-control rounded-pill" id="Gender" name="gender" required>
                                                    <option value="Male">Male</option>
                                                    <option value="Female">Female</option>
                                                    <option value="Other">Other</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthDate" class="font-weight-600">Birthdate<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthDate" name="birthDate" placeholder="Enter Birthdate"
                                                    type="date" value="" required>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthTime" class="font-weight-600">Birthtime<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthTime" name="birthTime" placeholder="Enter Birthtime"
                                                    type="time" value="">
                                            </div>
                                            <div id="birthTimeErrorBoy" class="error">Please provide a birth time or select 'Don't know birth time'.</div>
                                            <input type="checkbox" id="dontKnowTimeBoy" class="mt-2"> <label for="dontKnowTimeBoy" class="font-12 text-muted">Don't know birth time.</label>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthPlace" class="font-weight-600">Birthplace<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthPlace" name="birthPlace" placeholder="Enter Birthplace"
                                                    type="text" value="" required>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="MaritalStatus" class="font-weight-600">Marital Status</label>
                                                <select class="form-control rounded-pill" id="MaritalStatus" name="maritalStatus">
                                                    <option value="Single">Single</option>
                                                    <option value="Married">Married</option>
                                                    <option value="Divorced">Divorced</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="Occupation" class="font-weight-600">Occupation</label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="Occupation" name="occupation" placeholder="Enter Occupation"
                                                    type="text" value="">
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="answerLanguage" class="font-weight-600">I want Answer in</label>
                                                <select class="form-control rounded-pill" id="answerLanguage" name="answerLanguage">
                                                    <option value="English">English</option>
                                                    <option value="Hindi">Hindi</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="comments" class="font-weight-600">Any Comments<span class="color-red">*</span></label>
                                                <textarea class="form-control rounded-12" id="comments" name="comments" rows="3" required></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12 col-md-12 py-3 px-0">
                                        <div class="row">
                                            <div class="col-12 pt-md-2 text-center">
                                                <button class="font-weight-bold ml-0 w-100 btn btn-chat"
                                                    id="loaderintakeBtn" type="button" style="display:none;" disabled>
                                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...
                                                </button>
                                                <button type="submit" class="btn btn-block btn-chat px-4 px-md-5 mb-2" id="intakeBtn">Get Report</button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
@php
$apikey = DB::table('systemflag')->where('name', 'googleMapApiKey')->first();
@endphp
<script src="https://maps.googleapis.com/maps/api/js?key={{ $apikey->value }}&libraries=places">
</script>
<script>
    $(document).ready(function() {
        let nextPageUrl = "{{ $getAstrologer->nextPageUrl() }}";
        $('#load-more').click(function() {
            let $btn = $(this);
            if (!nextPageUrl) {
                console.log("No more pages to load!");
                return;
            }
            $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...');
            authcheck = "{{ authcheck() }}";
            let sortBy = $('select[name="sortBy"]').val();
            let astrologerCategoryId = $('select[name="astrologerCategoryId"]').val();
            let searchTerm = $('input[name="s"]').val();

            let url = new URL(nextPageUrl, window.location.origin);
            if (sortBy) url.searchParams.set('sortBy', sortBy);
            if (astrologerCategoryId) url.searchParams.set('astrologerCategoryId', astrologerCategoryId);
            if (searchTerm) url.searchParams.set('s', searchTerm);

            $.ajax({
                url: url.toString(),
                type: "GET",
                success: function(response) {
                    if (response.getAstrologer && response.getAstrologer.data.length > 0) {
                        var html = '';
                        response.getAstrologer.data.forEach(function(astrologer) {
                            html += `
                                <div id="ATAAIOfferTile" class="psychic-card expertOnline ask-guruji" data-astrologer-id="${astrologer.id}" data-report-rate="${astrologer.reportRate}">
                                    <a href="${astrologer.slug ? '/astrologer-details/' + astrologer.slug : '#'}" class="text-decoration-none">
                                        ${astrologer.is_boosted == 1 ? `
                                            <span class="must-try-badge font-10 position-absolute font-weight-semi text-center align-items-center justify-content-center text-white">Sponsored</span>
                                        ` : ''}
                                        <ul class="list-unstyled d-flex mb-0">
                                            <li class="mr-3 position-relative psychic-presence status-online" data-status="online">
                                                <div class="psyich-img position-relative">
                                                    ${astrologer.profileImage ? `
                                                        <img src="/${astrologer.profileImage}" width="85" height="85" style="border-radius:50%;" loading="lazy">
                                                    ` : `
                                                        <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}" width="85" height="85" style="border-radius:50%;">
                                                    `}
                                                </div>
                                                ${astrologer.chatStatus === 'Busy' ? `
                                                    <div class="status-badge specific-Clr-Busy" title="Online"></div>
                                                    <div class="status-badge-txt text-center specific-Clr-Busy">
                                                        <span class="status-badge-txt specific-Clr-Busy tooltipex">${astrologer.chatStatus}</span>
                                                    </div>
                                                ` : (astrologer.chatStatus === 'Offline' || !astrologer.chatStatus) ? `
                                                    <div class="status-badge specific-Clr-Offline" title="Offline"></div>
                                                    <div class="status-badge-txt text-center specific-Clr-Offline">
                                                        <span class="status-badge-txt specific-Clr-Offline tooltipex">${astrologer.chatStatus || 'Offline'}</span>
                                                    </div>
                                                ` : `
                                                    <div class="status-badge specific-Clr-Online" title="Online"></div>
                                                    <div class="status-badge-txt text-center specific-Clr-Online">
                                                        <span class="status-badge-txt specific-Clr-Online tooltipex">${astrologer.chatStatus}</span>
                                                    </div>
                                                `}
                                            </li>

                                            <li class="w-100 colorblack">
                                                <span class="colorblack font-weight-bold font16 mt-0 ml-0 mr-0 mb-0 p-0 text-capitalize d-block" data-toggle="tooltip" title="" style="font-weight: bold;color: #495057 !important;">
                                                    ${astrologer.name}
                                                    <svg id="Layer_1" fill="#495057" height="16" width="16" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 106.11 122.88">
                                                        <path class="cls-1" d="M56.36,2.44A104.34,104.34,0,0,0,79.77,13.9a48.25,48.25,0,0,0,19.08,2.57l6.71-.61.33,6.74c1.23,24.79-2.77,46.33-11.16,63.32C86,103.6,72.58,116.37,55.35,122.85l-4.48,0c-16.84-6.15-30.16-18.57-39-36.47C3.62,69.58-.61,47.88.07,22l.18-6.65,6.61.34A64.65,64.65,0,0,0,28.23,13.5,60.59,60.59,0,0,0,48.92,2.79L52.51,0l3.85,2.44ZM52.93,19.3C66.46,27.88,78.68,31.94,89.17,31,91,68,77.32,96.28,53.07,105.41c-23.43-8.55-37.28-35.85-36.25-75,12.31.65,24.4-2,36.11-11.11ZM45.51,61.61a28.89,28.89,0,0,1,2.64,2.56,104.48,104.48,0,0,1,8.27-11.51c8.24-9.95,5.78-9.3,17.21-9.3L72,45.12a135.91,135.91,0,0,0-11.8,15.3,163.85,163.85,0,0,0-10.76,17.9l-1,1.91-.91-1.94a47.17,47.17,0,0,0-6.09-9.87,33.4,33.4,0,0,0-7.75-7.12c1.49-4.89,8.59-2.38,11.77.31Zm7.38-53.7c17.38,11,33.07,16.22,46.55,15,2.35,47.59-15.23,82.17-46.37,93.9C23,105.82,5.21,72.45,6.53,22.18,22.34,23,37.86,19.59,52.89,7.91Z"/>
                                                    </svg>
                                                </span>
                                                <span class="font-13 d-block color-red">
                                                    <img src="{{ asset('public/frontend/homeimage/horoscope2.svg') }}" height="16" width="16" alt="">&nbsp;
                                                    ${astrologer.primarySkill ? astrologer.primarySkill.split(',').slice(0, 3).join(' | ') : ''}
                                                </span>
                                                <span class="font-13 d-block exp-language">
                                                    <img src="{{ asset('public/frontend/homeimage/language-icon.svg') }}" height="16" width="16" alt="">&nbsp;
                                                    ${astrologer.languageKnown ? astrologer.languageKnown.split(',').slice(0, 3).join(' • ') : ''}
                                                </span>
                                                <span class="font-13 d-block">
                                                    <img src="{{ asset('public/frontend/homeimage/experience-expert-icon.svg') }}" height="16" width="16" alt="">&nbsp; Experience : ${astrologer.experienceInYears} Years
                                                </span>
                                                <span class="font-13 font-weight-semi-bold d-flex">
                                                    <span class="exprt-price">
                                                        &nbsp; ${astrologer.reportRate}/Report
                                                    </span>
                                                </span>
                                            </li>
                                        </ul>

                                        <div class="d-flex align-items-end position-relative mt-2">
                                            <div class="d-block w-100">
                                                <div class="row align-items-center">
                                                    <div class="psy-review-section col-6">
                                                        <div>
                                                            <span class="colorblack font-12 m-0 p-0 d-block">
                                                                <span style="color: #495057;font-size: 14px;font-weight: bold;">${astrologer.rating}</span>
                                                                <span>
                                                                    ${Array.from({ length: 5 }, (_, i) => i < astrologer.rating ? '<i class="fas fa-star filled-star" style="font-size:10px"></i>' : '<i class="far fa-star empty-star" style="font-size:10px"></i>').join('')}
                                                                </span>
                                                            </span>
                                                        </div>
                                                        <div>
                                                            <span style="color: gray;font-size: 12px">${astrologer.totalOrder || 0} Sessions</span>
                                                        </div>
                                                    </div>
                                                    <div class="col-6 responsiveReportBtn mt-1 text-right">
                                                        <a class="btn btn-report align-items-center btn-get-report" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#intake"'}>
                                                            <i class="fa-solid fa-file-signature"></i> <span>Get Report</span>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            `;
                        });
                        $('#expert-list').append(html);

                        nextPageUrl = response.getAstrologer.next_page_url;
                        if (!response.getAstrologer.next_page_url) {
                            $btn.remove();
                        } else {
                            $btn.prop('disabled', false).html('Load More');
                        }
                    } else {
                        $btn.remove();
                    }
                },
                error: function(xhr) {
                    console.log("Error:", xhr.responseText);
                    $btn.prop('disabled', false).html('Load More');
                }
            });
        });
    });

    function initializeAutocomplete(inputId) {
        var input = document.getElementById(inputId);
        if (!input) return;
        var autocomplete = new google.maps.places.Autocomplete(input);
        var originLatitude = document.getElementById('latitude');
        var originLongitude = document.getElementById('longitude');

        autocomplete.addListener('place_changed', function(event) {
            var place = autocomplete.getPlace();
            if (place.hasOwnProperty('place_id')) {
                if (!place.geometry) {
                    return;
                }
                if (originLatitude) originLatitude.value = place.geometry.location.lat();
                if (originLongitude) originLongitude.value = place.geometry.location.lng();
            } else {
                var service = new google.maps.places.PlacesService(document.createElement('div'));
                service.textSearch({
                    query: place.name
                }, function(results, status) {
                    if (status == google.maps.places.PlacesServiceStatus.OK) {
                        if (originLatitude) originLatitude.value = results[0].geometry.location.lat();
                        if (originLongitude) originLongitude.value = results[0].geometry.location.lng();
                    }
                });
            }
        });
    }
    initializeAutocomplete('BirthPlace');
</script>

<script>
    function toggleSearchBox() {
        var screenWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
        var searchExpertDiv = document.getElementById('searchExpert');
        var sortExpertDiv = document.getElementById('sortExpert');
        var filterExpertCategoryDiv = document.getElementById('filterExpertCategory');
        var searchIcon = document.getElementById('searchIcon');
        var closeIcon = document.getElementById('closeIcon');

        if (screenWidth <= 576) {
            if (searchExpertDiv.classList.contains('d-none')) {
                searchExpertDiv.classList.remove('d-none');
                sortExpertDiv.classList.remove('d-none');
                filterExpertCategoryDiv.classList.remove('d-none');
                searchIcon.classList.add('d-none');
                closeIcon.classList.remove('d-none');
            } else {
                searchExpertDiv.classList.add('d-none');
                sortExpertDiv.classList.add('d-none');
                filterExpertCategoryDiv.classList.add('d-none');
                searchIcon.classList.remove('d-none');
                closeIcon.classList.add('d-none');
            }
        }
    }
</script>

<script>
    @if(authcheck())
    $(document).ready(function() {
        if ($.fn.select2) {
            $('.select2').select2({
                width: '100%'
            });
        }
    });
    @endif

    function onFilterExpertCategoryList() {
        var astrologerCategoryId = $('#psychicCategories').val();
        var url = new URL(window.location.href);
        url.searchParams.set('astrologerCategoryId', astrologerCategoryId);
        window.location.href = url.toString();
    }

    function onSortExpertList() {
        var sortBy = $('#psychicOrderBy').val();
        var url = new URL(window.location.href);
        url.searchParams.set('sortBy', sortBy);
        window.location.href = url.toString();
    }
</script>

<script>
    function openProductBuyModal(prodId, title, price, imgUrl) {
        @if(!authcheck())
            $('#loginSignUp').modal('show');
            return;
        @endif

        $('#buyProdPlanId').val('product_' + prodId);
        $('#buyProdTitle').text(title);
        $('#buyProdPrice').text(price);
        $('#btnBuyPriceLabel').text('{{ $currency['value'] ?? '₹' }} ' + price);
        $('#buyProdImg').attr('src', imgUrl);
        $('#productBuyModal').modal('show');
    }

    $(document).on('click', '.btn-get-report', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var astrologerCard = $(this).closest('.psychic-card');
        var astrologerId = astrologerCard.data('astrologer-id');
        var reportRate = astrologerCard.data('report-rate');
        var astroName = astrologerCard.find('.colorblack.font-weight-bold.font16').first().text().trim();
        var astroImg = astrologerCard.find('.psyich-img img').attr('src');

        $('#astroId').val(astrologerId);
        $('#astroCharge').val(reportRate);
        $('#reportRate').val(reportRate);

        if (astroName) {
            $('#modalAstroTitle').text('Report by ' + astroName);
            $('#modalAstroSubtitle').html('<i class="fa-solid fa-file-invoice mr-1"></i> Consultation Fee: {{ $currency['value'] ?? '₹' }} ' + reportRate + ' / Report');
        }
        if (astroImg) {
            $('#modalAstroImg').attr('src', astroImg);
        }

        @if (!authcheck())
            $('#loginSignUp').modal('show');
        @else
            $('#intake').modal('show');
        @endif
    });

    $(document).ready(function() {
        // Handle Product Buy Submit
        $('#productBuyForm').submit(function(e) {
            e.preventDefault();

            var form = this;
            if (form.checkValidity() === false) {
                form.reportValidity();
                return;
            }

            $('#buyProdSubmitBtn').hide();
            $('#buyProdLoaderBtn').show();

            var formData = $(this).serialize();

            $.ajax({
                url: "{{ route('front.orderReportPlan') }}",
                type: 'POST',
                data: formData,
                success: function(response) {
                    $('#buyProdSubmitBtn').show();
                    $('#buyProdLoaderBtn').hide();
                    $('#productBuyModal').modal('hide');

                    if (response.status === 200) {
                        toastr.success(response.message || 'Report ordered successfully!');
                        setTimeout(function() {
                            window.location.href = "{{ route('front.getMyReport') }}";
                        }, 1200);
                    } else if (response.insufficient_wallet) {
                        toastr.error(response.message || 'Insufficient wallet balance.');
                        setTimeout(function() {
                            window.location.href = "{{ route('front.walletRecharge') }}";
                        }, 1500);
                    } else {
                        toastr.error(response.message || 'Unable to process order.');
                    }
                },
                error: function(xhr) {
                    $('#buyProdSubmitBtn').show();
                    $('#buyProdLoaderBtn').hide();
                    var errMsg = 'Unable to order report product. Please try again.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errMsg = xhr.responseJSON.message;
                    }
                    toastr.error(errMsg);
                }
            });
        });
        // Kundli Product Real-Time Search Filter
        $('#kundliProductSearchInput').on('keyup input', function() {
            var searchTerm = $(this).val().toLowerCase().trim();
            $('#kundliProductCardGrid .kundli-card-item').each(function() {
                var itemTitle = ($(this).attr('data-title') || '').toLowerCase();
                if (itemTitle.indexOf(searchTerm) > -1) {
                    $(this).css('display', '');
                } else {
                    $(this).css('display', 'none');
                }
            });
        });

        // Pre-select clicked report in Intake form modal
        $(document).on('click', '.open-report-modal-btn', function() {
            var reportName = $(this).data('report-name');
            if (reportName) {
                $('#reportType option').each(function() {
                    if ($(this).text().trim().toLowerCase().indexOf(reportName.toLowerCase()) > -1) {
                        $(this).prop('selected', true);
                    }
                });
            }
        });

        $('#dontKnowTimeBoy').change(function() {
            if ($(this).is(':checked')) {
                $('#BirthTime').val('00:00');
                $('#birthTimeErrorBoy').hide();
            } else {
                $('#BirthTime').val('');
            }
        });

        $('#intakeBtn').click(function(e) {
            e.preventDefault();

            var form = document.getElementById('intakeForm');
            if (form.checkValidity() === false) {
                form.reportValidity();
                return;
            }

            $('#intakeBtn').hide();
            $('#loaderintakeBtn').show();

            var reportRate = $('#reportRate').val();
            <?php
            $wallet_amount = '';
            if (authcheck()) {
                $wallet_amount = $walletAmount;
            }
            ?>
            var wallet_amount = "{{ $wallet_amount }}";
            var formData = $('#intakeForm').serialize();

            if (parseFloat(reportRate) <= parseFloat(wallet_amount)) {
                $.ajax({
                    url: "{{ route('api.addReport', ['token' => $token]) }}",
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        $('#intakeBtn').show();
                        $('#loaderintakeBtn').hide();
                        $('#intake').modal('hide');
                        toastr.success('Report request sent to astrologer successfully!');
                        setTimeout(function() {
                            window.location.href = "{{ route('front.getMyReport') }}";
                        }, 1200);
                    },
                    error: function(xhr) {
                        $('#intakeBtn').show();
                        $('#loaderintakeBtn').hide();
                        var errMsg = 'Unable to submit report request. Please try again.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errMsg = xhr.responseJSON.message;
                        } else if (xhr.responseText) {
                            errMsg = xhr.responseText;
                        }
                        toastr.error(errMsg);
                    }
                });
            } else {
                $('#intakeBtn').show();
                $('#loaderintakeBtn').hide();
                toastr.error('Insufficient balance. Please recharge your wallet.');
                window.location.href = "{{ route('front.walletRecharge') }}";
            }
        });
    });

    var _clearBtn = document.getElementById('clearButton');
    if (_clearBtn) {
        _clearBtn.addEventListener('click', function() {
            window.location.href = "{{ route('front.reportList') }}";
        });
    }
</script>
@endsection