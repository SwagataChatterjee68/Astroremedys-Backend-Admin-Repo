<style>
/* Robust Responsive Header Fixes */
@media (max-width: 991.98px) {
    .top-navbar {
        height: auto !important;
        min-height: 56px !important;
        padding: 6px 0 !important;
        background: #FFF8CC !important;
        width: 100% !important;
        max-width: 100vw !important;
        overflow: visible !important;
    }

    .top-navbar .container {
        padding-left: 10px !important;
        padding-right: 10px !important;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box !important;
    }

    .top-nav-left-group {
        flex-shrink: 1 !important;
        min-width: 0 !important;
        gap: 6px !important;
    }

    .top-navbar .navbar-toggler {
        padding: 4px 6px !important;
        font-size: 14px !important;
        border: 1.5px solid #F7E580 !important;
        border-radius: 8px !important;
        background: #FFFDF0 !important;
        margin: 0 !important;
    }

    .top-logo-img {
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
        max-width: 32px !important;
    }

    .astroway-logo-text {
        font-size: 15px !important;
        white-space: nowrap !important;
        line-height: 1.1 !important;
    }

    .header-action-group {
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
        flex-shrink: 0 !important;
    }

    .profile-trigger-btn,
    .notification-action-btn,
    .header-action-btn {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        max-width: 34px !important;
        border-radius: 50% !important;
        background: #FFFDF0 !important;
        border: 1.5px solid #F7E580 !important;
        box-shadow: 0 2px 5px rgba(0,0,0,0.06) !important;
        padding: 0 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }

    .profile-avatar-icon {
        width: 26px !important;
        height: 26px !important;
        border-radius: 50% !important;
    }

    #google_translate_button {
        display: none !important; /* Hide on small mobile to give room for logo and action buttons */
    }
}

@media (min-width: 576px) and (max-width: 991.98px) {
    #google_translate_button {
        display: block !important;
        max-width: 85px !important;
    }
}
</style>
@php

use Symfony\Component\HttpFoundation\Session\Session;
use Illuminate\Support\Facades\Artisan;
use App\Models\AdminModel\SystemFlag;

// cache:clear removed: it flushed the whole application cache (OTPs, notification de-dup keys) on every page view.
if (authcheck()) {
$session = new Session();
$token = $session->get('token');

$getUserNotification = DB::table('user_notifications')
->leftJoin('chatrequest', 'chatrequest.id', '=', 'user_notifications.chatRequestId')
->leftJoin('callrequest', 'callrequest.id', '=', 'user_notifications.callRequestId')
->leftJoin('astrologers', function ($join) {
$join
->on('astrologers.id', '=', 'chatrequest.astrologerId')
->orOn('astrologers.id', '=', 'callrequest.astrologerId');
})
->leftJoin('user_device_details', 'user_device_details.userId', '=', 'astrologers.userId')
->where('user_notifications.userId', '=', authcheck()['id'])
->select(
'user_notifications.*',
'user_device_details.fcmToken',
//'user_notifications.id as notificationId',
'user_notifications.notification_type as notification_type',
'astrologers.name as astrologerName',
'astrologers.id as astrologerId',
'astrologers.profileImage as astroprofileImage',
DB::raw('IF(chatrequest.id IS NOT NULL, chatrequest.id, NULL) as chatId'),
DB::raw('IF(callrequest.id IS NOT NULL, callrequest.id, NULL) as callId'),
DB::raw('IF(chatrequest.id IS NOT NULL, chatrequest.chatId, NULL) as firebaseChatId'),
DB::raw('IF(callrequest.id IS NOT NULL, callrequest.channelName, NULL) as channelName'),
DB::raw('IF(callrequest.id IS NOT NULL, callrequest.totalMin, NULL) as totalMin'),
DB::raw('IF(chatrequest.id IS NOT NULL, chatrequest.totalMin, NULL) as totalMin'),
DB::raw('IF(callrequest.id IS NOT NULL, callrequest.call_type, NULL) as call_type'),
DB::raw('IF(callrequest.id IS NOT NULL, callrequest.token, NULL) as token'),
DB::raw('IF(callrequest.id IS NOT NULL, callrequest.callStatus, NULL) as callStatus'),
DB::raw('IF(chatrequest.id IS NOT NULL, chatrequest.chatStatus, NULL) as chatStatus'),
DB::raw('IF(callrequest.id IS NOT NULL, callrequest.call_duration, NULL) as call_duration'),
DB::raw('IF(chatrequest.id IS NOT NULL, chatrequest.chat_duration, NULL) as chat_duration'),
DB::raw('IF(callrequest.id IS NOT NULL, callrequest.call_method, NULL) as call_method'),
)
->orderBy('user_notifications.id', 'DESC')
->get();

$chatrequest = DB::table('chatrequest')->where('userId', authcheck()['id'])->get();
}
$logo = DB::table('systemflag')->where('name', 'AdminLogo')->select('value')->first();
$appName = DB::table('systemflag')->where('name', 'AppName')->select('value')->first();
$OneSignalAppId = SystemFlag::where('name', 'OneSignalAppId')->first();
$getsystemflag = DB::table('systemflag')->get();
$currency = SystemFlag::where('name', 'currencySymbol')->first();
$appId = DB::table('systemflag')->where('name', 'firebaseappId')->first();
$measurementId = DB::table('systemflag')->where('name', 'firebasemeasurementId')->first();
$messagingSenderId = DB::table('systemflag')->where('name', 'firebasemessagingSenderId')->first();
$storageBucket = DB::table('systemflag')->where('name', 'firebasestorageBucket')->first();
$projectId = DB::table('systemflag')->where('name', 'firebaseprojectId')->first();
$authDomain = DB::table('systemflag')->where('name', 'firebaseauthDomain')->first();
$databaseURL = DB::table('systemflag')->where('name', 'firebasedatabaseURL')->first();
$apiKey = DB::table('systemflag')->where('name', 'firebaseapiKey')->first();

$getsystemflag = DB::table('systemflag')->get();
$freekundali = $getsystemflag->where('name', 'FreeKundali')->first();
$kundali_matching = $getsystemflag->where('name', 'KundaliMatching')->first();
$panchang = $getsystemflag->where('name', 'TodayPanchang')->first();
$blog = $getsystemflag->where('name', 'BlogIcon')->first();
$shop = $getsystemflag->where('name', 'Astromall')->first();
$daily_horoscope = $getsystemflag->where('name', 'DailyHoroscope')->first();
$puja = $getsystemflag->where('name', 'PujaBookingIcon')->first();

$countries = DB::table('countries')
->orderByRaw("CASE WHEN phonecode = 91 THEN 0 ELSE 1 END")
->get();

$playstore = DB::table('systemflag')->where('name', 'PlayStore')->select('value')->first();
$appstore = DB::table('systemflag')->where('name', 'AppStore')->select('value')->first();
$userWalletAmount = 0;
if(authcheck()){
$userWalletAmount = App\Models\UserModel\UserWallet::where('userId', authcheck()->id)->value('amount') ?? 0;
}
@endphp



<style>
    body.modal-open {
        overflow-y: scroll !important;
    }

    #otpless-login-page-parent {
        z-index: 10000;
    }

    .select2-selection__rendered {
        margin-top: 5px !important;
    }

    .pac-container {
        z-index: 10000 !important;
    }

    .pac-container:after {
        content: none !important;
    }


    /* Hide number arrows */
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type=number] {
        -moz-appearance: textfield;
        /* Firefox */
    }


    .btn-chat-astro {
        background: #ffffff;
        /* box-shadow: 0 2px 3px #ffd70080; */
        font-size: 15px;
        font-weight: 600;
        border-radius: 10px;
        padding: 8px 20px;
        margin: 0 5px;
        white-space: nowrap;
    }

    .btn-chat-astro:hover {
        background: #fff;
        border: 2px solid gold;
    }


    .navbar-collapse {
        position: unset !important;
    }

    /* Header & Navigation System */
    .header, header, header.header {
        background: #FFF8CC !important;
        box-shadow: none !important;
        position: relative !important;
        z-index: 100500 !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        overflow: visible !important;
    }

    nav.navbar.top-navbar {
        position: relative !important;
        z-index: 100500 !important;
        background: #FFF8CC !important;
        border-bottom: 1px solid #f2e3cc !important;
        padding: 10px 0 !important;
        overflow: visible !important;
    }

    nav.navbar.top-navbar .dropdown,
    nav.navbar.top-navbar .header-action-group,
    nav.navbar.top-navbar .list-inline-item {
        position: relative !important;
        z-index: 100600 !important;
        overflow: visible !important;
    }

    @media (min-width: 992px) {
        nav.navbar:not(.top-navbar),
        .navbar-collapse,
        #navbarNav,
        #navbarNav .navbar-nav,
        #navbarNav .nav-item {
            position: relative !important;
            z-index: 10000 !important;
            background: #FFF8CC !important;
            background-color: #FFF8CC !important;
        }
    }

    @media (min-width: 992px) and (max-width: 1199.98px) {
        .navbar-expand-lg .navbar-nav .nav-link {
            padding-right: 0.35rem !important;
            padding-left: 0.35rem !important;
            font-size: 13px !important;
            white-space: nowrap !important;
        }
        .navbar-expand-lg .navbar-nav .nav-icon {
            height: 18px !important;
            width: 18px !important;
        }
    }

    @media (min-width: 1200px) {
        .navbar-expand-lg .navbar-nav .nav-link {
            padding-right: 0.75rem !important;
            padding-left: 0.75rem !important;
            font-size: 14.5px !important;
            white-space: nowrap !important;
        }
    }

    .dropdown-menu,
    .dropdown-menu.show,
    .premium-dropdown,
    .custom-profile-dropdown,
    #notificationDropdown {
        z-index: 100700 !important;
    }

    #notificationDropdown,
    .custom-profile-dropdown {
        position: absolute !important;
        top: 100% !important;
        margin-top: 4px !important;
        z-index: 100700 !important;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25) !important;
    }

    .modal-backdrop {
        z-index: 200000 !important;
    }

    .modal {
        z-index: 200050 !important;
    }

    @media (min-width: 1200px) {
        .header .container {
            max-width: 1320px !important;
        }
    }

    .astroway-logo-text {
        font-family: 'Playfair Display', serif !important;
        font-size: 1.55rem !important;
        font-weight: 800 !important;
        color: #0f172a !important;
        letter-spacing: -0.3px !important;
    }

    .scrollable-menu {
        max-height: 450px;
        overflow-y: auto;
    }

    .dropdown-menu.show {
        display: block;
    }

    .btn-chataccept {
        border-radius: 30px;
        border: 1px solid #5bbe2a;
        background-color: #5bbe2a !important;
        color: white !important;
    }

    .btn-chatreject {
        border-radius: 30px;
        border: 1px solid #ee4e5e;
        background-color: #ffffff !important;
        color: #ee4e5e !important;
    }

    .btn.clear-notification {
        font-size: 15px !important;
        padding: 8px 30px !important;
    }

    .btn.clear-notification:hover,
    .btn.clear-notification:focus,
    .btn.clear-notification:active {
        color: #fff !important;
        background: #ee4e5e !important;
    }

    @media screen and (max-width: 576px) {
        #notificationList {
            width: 100% !important;
            max-width: 100% !important;
        }
    }

    .navbar-expand-lg .navbar-nav .nav-link {
        padding-right: 0.9rem;
        padding-left: 0.9rem;
    }

    @media (max-width: 576px) {
        .nav-link-mobile {
            border-bottom: 1px solid #dee2e6;
        }
    }

    /* ====== MOBILE NAVBAR FIX ====== */
    @media (max-width: 991px) {
        .header, header, header.header {
            height: auto !important;
            min-height: auto !important;
            max-height: none !important;
            position: relative !important;
            z-index: 100500 !important;
            overflow: visible !important;
            pointer-events: auto !important;
        }
        nav.navbar.top-navbar {
            box-shadow: none !important;
            z-index: 100500 !important;
            background-color: #FFF8CC !important;
            position: relative !important;
            overflow: visible !important;
        }
        .header-action-group,
        .header-action-group .dropdown,
        .header-action-group .list-inline-item {
            position: relative !important;
            z-index: 100600 !important;
            overflow: visible !important;
        }
        .custom-profile-dropdown,
        #notificationDropdown {
            position: absolute !important;
            top: 100% !important;
            right: 0 !important;
            left: auto !important;
            z-index: 100700 !important;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.25) !important;
            margin-top: 8px !important;
        }
        .custom-profile-dropdown {
            min-width: 280px !important;
            max-width: calc(100vw - 20px) !important;
            width: 300px !important;
        }
        #notificationDropdown {
            min-width: 280px !important;
            max-width: calc(100vw - 20px) !important;
            width: 320px !important;
        }
        nav.navbar:not(.top-navbar) {
            position: relative !important;
            z-index: 100450 !important;
            background-color: transparent !important;
            background: transparent !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        #navbarNav {
            background-color: #ffffff !important;
            background: #ffffff !important;
            position: relative !important;
            z-index: 100450 !important;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.15) !important;
            max-height: calc(100vh - 75px) !important;
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch !important;
            border-radius: 0 0 18px 18px !important;
            opacity: 1 !important;
            pointer-events: auto !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            border-top: none !important;
            margin: 0 !important;
        }
        #navbarNav.show {
            display: block !important;
            background-color: #ffffff !important;
            background: #ffffff !important;
            z-index: 100450 !important;
            opacity: 1 !important;
            pointer-events: auto !important;
        }
        #navbarNav .navbar-nav {
            padding: 8px 0 !important;
            background-color: #ffffff !important;
            background: #ffffff !important;
            pointer-events: auto !important;
        }
        #navbarNav .nav-item {
            border-bottom: 1px solid #f1f5f9 !important;
            background-color: #ffffff !important;
            background: #ffffff !important;
            pointer-events: auto !important;
        }
        #navbarNav .nav-item:last-child {
            border-bottom: none !important;
        }
        #navbarNav .nav-link {
            padding: 13px 18px !important;
            font-size: 15px !important;
            color: #1e293b !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            cursor: pointer !important;
            pointer-events: auto !important;
            position: relative !important;
            z-index: 100460 !important;
            background-color: transparent !important;
        }
        #navbarNav .nav-link:hover,
        #navbarNav .nav-link:active {
            background-color: #FFFDF0 !important;
            color: #000000 !important;
        }
        /* Mobile: make dropdowns appear inline */
        #navbarNav .dropdown-menu {
            position: static !important;
            float: none !important;
            box-shadow: none !important;
            border: none !important;
            border-top: 1px solid #f1f5f9 !important;
            border-radius: 0 !important;
            margin: 0 !important;
            padding: 6px 0 !important;
            background: #f8fafc !important;
            min-width: 100% !important;
            pointer-events: auto !important;
        }
        #navbarNav .dropdown-menu .dropdown-item {
            padding: 11px 28px !important;
            font-size: 14px !important;
            color: #334155 !important;
            border-bottom: 1px solid #f1f5f9 !important;
            white-space: normal !important;
            background: #f8fafc !important;
            cursor: pointer !important;
            pointer-events: auto !important;
            position: relative !important;
            z-index: 100460 !important;
        }
        #navbarNav .dropdown-menu .dropdown-item:hover,
        #navbarNav .dropdown-menu .dropdown-item:active {
            background: #FFFDF0 !important;
            color: #000000 !important;
        }
        #navbarNav .dropdown-menu .dropdown-item:last-child {
            border-bottom: none !important;
        }
        /* Rotate caret when open */
        #navbarNav .nav-item.dropdown.mobile-dropdown-open > .dropdown-toggle::after {
            transform: rotate(180deg);
        }
        #navbarNav .nav-item.dropdown > .dropdown-toggle::after {
            transition: transform 0.25s ease;
            display: inline-block;
        }
        #navbarNav a,
        #navbarNav button {
            pointer-events: auto !important;
            cursor: pointer !important;
            position: relative !important;
            z-index: 100460 !important;
        }
        /* General mobile responsiveness */
        .container {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
        img { max-width: 100%; height: auto; }
        table { display: block; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    }
</style>
<style>
    .sf_chat_button {
        display: none;
        /* hide ai astrologer button from project */
        position: fixed;
        bottom: 12px;
        right: 12px;
        z-index: 99;
        font-family: Gilroy, Inter, sans-serif;
    }

    .sf_chat_button button {
        border-radius: 50%;
        /* background: rgb(255 215 0); */
        color: #FFFFFF;
        padding: 0;
        border: none;
        background: none;

    }

    .sf_chat_button svg {
        display: inline-block;
    }

    /* ----------------------------------------------FOR MASTER-----------------------------------------*/
    /* when start ai astrologer by category then comment .sf_chat_button1 */
    .sf_chat_button1 {
        position: fixed;
        bottom: 12px;
        right: 12px;
        z-index: 99;
        font-family: Gilroy, Inter, sans-serif;
    }

    .sf_chat_button1 button {
        border-radius: 50%;
        padding: 0;
        border: none;
        background: none;
    }

    .sf_chat_button1 svg {
        display: inline-block;
    }
</style>





@php $arHead = $__env->hasSection('ar_ui'); @endphp
<div class="header {{ $arHead ? 'ar-head' : '' }}">
@if ($arHead)
    <header class="ar-topbar">
        <a class="ar-brand" href="{{ route('front.home') }}"><img src="/{{ $logo->value }}" alt="{{ $appName->value }} home"><span class="ar-wide notranslate">{{ $appName->value }}</span></a>
        <a class="ar-talk" href="{{ route('front.talkList') }}">Talk to {{ $professionTitle }}<svg width="28" height="12" viewBox="0 0 28 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M0 6h26M20 1l6 5-6 5"/></svg></a>
        <a class="ar-app" href="{{ $playstore->value ?? '#' }}" target="_blank" rel="noopener"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>Download App</a>
        <div class="ar-actions">
            <button type="button" class="ar-cart ar-cart-top" aria-label="Cart"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.5 11h10l2.5-8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></svg><b hidden>0</b></button>
            <div id="google_translate_button" class="ar-lang"></div>
@else
    <nav class="navbar navbar-expand-lg navbar-light top-navbar" style="z-index: 100500; position: relative; overflow: visible;">
        <div class="container d-flex justify-content-between align-items-center flex-nowrap">
            <!-- Left Side: Toggle Button + Logo + Subtext -->
            <div class="d-flex align-items-center flex-nowrap top-nav-left-group">
                <button class="navbar-toggler ml-0 ml-md-2 p-1" type="button" data-toggle="collapse" data-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <a class="text-decoration-none" href="{{ route('front.home') }}">
                    <div class="d-flex align-items-center ml-1 ml-md-2 flex-nowrap">

                        <img src="/{{ $logo->value }}" alt="{{ $appName->value }}" class="img-fluid top-logo-img" width="50"
                            height="50">

                        <div class="astroway-logo-ntext ml-1 ml-md-2">
                            <span class="astroway-logo-text notranslate font-weight-bold" style="font-family: 'Playfair Display', serif;">{{ $appName->value }}</span>
                            {{-- <span class="astroway-logo-subtext notranslate">Consult Online {{ $professionTitle }}s
                            Anytime</span> --}}
                        </div>

                    </div>
                </a>
            </div>

            <div class="btn-groups d-none d-lg-flex mr-md-3">
                <a href="{{ route('front.talkList') }}" id="callPg" class="btn btn-chat-astro other-country enhanced-header-btn"><img
                        src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/call.svg') }}"
                        alt="call" class="mr-2"> Talk To {{ $professionTitle }}</a>
                <a href="{{ $playstore->value ?? '#' }}" target="_blank" id="downloadAppPg" class="btn btn-chat-astro enhanced-header-btn"><i
                        class="fa-brands fa-google-play mr-2"></i> Download {{ $appName->value }} App</a>
            </div>

            <style>
                .enhanced-header-btn,
                .btn-chat-astro {
                    background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
                    color: #1a1a1a !important;
                    border: none !important;
                    border-radius: 30px !important;
                    padding: 9px 22px !important;
                    font-weight: 700 !important;
                    font-size: 13.5px !important;
                    box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
                    transition: all 0.25s ease !important;
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    gap: 6px !important;
                    text-decoration: none !important;
                    white-space: nowrap !important;
                }

                .enhanced-header-btn:hover,
                .btn-chat-astro:hover {
                    transform: translateY(-2px) !important;
                    background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
                    box-shadow: 0 8px 20px rgba(255, 160, 0, 0.45) !important;
                    color: #000000 !important;
                }

                .enhanced-header-btn img,
                .btn-chat-astro img {
                    filter: brightness(0) !important;
                    width: 18px !important;
                    height: 18px !important;
                }

                .enhanced-header-btn i,
                .btn-chat-astro i {
                    color: #1a1a1a !important;
                }
            </style>

            <div class="d-flex align-items-center header-action-group">

                <div id="google_translate_button" class="d-none d-md-block header-lang-box"></div>
@endif

                @if (authcheck())

                <li class="list-inline-item">
                    <div class="dropdown">
                        <a class="btn p-0 d-flex align-items-center justify-content-center profile-trigger-btn header-action-btn" role="button" id="dropdownMenuLink"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" style="text-decoration: none;">

                            @if (authcheck()['profile'])
                                <img src="{{ Str::startsWith(authcheck()['profile'], ['http://', 'https://', '/']) ? authcheck()['profile'] : '/' . authcheck()['profile'] }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="User" class="profile-avatar-icon shadow-sm">
                            @else
                                <div class="profile-avatar-icon d-flex align-items-center justify-content-center" style="background: #9e9e9e; color: #ffffff;">
                                    <i class="fa-solid fa-user" style="font-size: 14px;"></i>
                                </div>
                            @endif
                            <i class="fa fa-caret-down font-12 text-dark ml-1"></i>
                        </a>

                        <div class="dropdown-menu user-options custom-profile-dropdown shadow-lg dropdown-menu-right p-0 border-0"
                            aria-labelledby="dropdownMenuLink" style="min-width: 295px; border-radius: 20px; overflow: hidden; margin-top: 12px; background: #fafafa;">
                            
                            <!-- Polished Profile Dropdown Header -->
                            <div class="px-3 py-4 text-center border-bottom position-relative" style="background: #FFFDF0;">
                                <div class="mb-2 position-relative d-inline-block">
                                    @if (authcheck()['profile'])
                                        <img src="{{ Str::startsWith(authcheck()['profile'], ['http://', 'https://', '/']) ? authcheck()['profile'] : '/' . authcheck()['profile'] }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="User" class="rounded-circle shadow-sm" style="width: 76px; height: 76px; object-fit: cover; border: 3px solid #FBC02D; box-shadow: 0 4px 15px rgba(251, 192, 45, 0.35) !important;">
                                    @else
                                        <div class="mx-auto d-flex align-items-center justify-content-center rounded-circle shadow-sm" style="width: 76px; height: 76px; background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%); color: #475569; border: 3px solid #FBC02D; box-shadow: 0 4px 15px rgba(251, 192, 45, 0.35) !important;">
                                            <i class="fa-solid fa-user" style="font-size: 38px;"></i>
                                        </div>
                                    @endif
                                </div>
                                <h2 class="font-17 font-weight-bold text-dark mb-0" style="font-family: 'Playfair Display', serif;">{{ authcheck()['name'] ?: 'User' }}</h2>
                                @if(!empty(authcheck()['contactNo']))
                                    <p class="font-12 text-muted mb-0 mt-1"><i class="fa-solid fa-phone mr-1 font-11"></i>+{{ authcheck()['countryCode'] ?? '' }} {{ authcheck()['contactNo'] }}</p>
                                @elseif(!empty(authcheck()['email']))
                                    <p class="font-12 text-muted mb-0 mt-1"><i class="fa-solid fa-envelope mr-1 font-11"></i>{{ authcheck()['email'] }}</p>
                                @endif
                            </div>

                            <!-- Scrollable Menu Content -->
                            <div class="py-2" style="max-height: 480px; overflow-y: auto;">
                                
                                <!-- SECTION 1: ACCOUNT -->
                                <div class="menu-section-header">ACCOUNT</div>
                                <ul class="list-unstyled mb-0 py-0">
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.getMyAccount') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-user-gear item-icon"></i>
                                                <span>My Account</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item custom-profile-item d-flex justify-content-between align-items-center" href="{{ route('front.getMyWallet') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-wallet item-icon"></i>
                                                <span>My Wallet</span>
                                            </div>
                                            <div class="d-flex align-items-center">
                                                <span class="wallet-pill-badge mr-2">
                                                    @if($walletType == 'Coin')
                                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="14">
                                                    @else
                                                        {{ $currency['value'] }}
                                                    @endif
                                                    {{ $userWalletAmount }}
                                                </span>
                                                <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                            </div>
                                        </a>
                                    </li>
                                </ul>

                                <!-- SECTION 2: ACTIVITY & ORDERS -->
                                <div class="menu-section-header mt-2">ACTIVITY & ORDERS</div>
                                <ul class="list-unstyled mb-0 py-0">
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.getMyChat') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-comment-dots item-icon"></i>
                                                <span>My Chats</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.getMyAiChat') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-robot item-icon"></i>
                                                <span>My Ai Chats</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.getMyCall') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-phone-volume item-icon"></i>
                                                <span>My Calls</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.myOrders') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-bag-shopping item-icon"></i>
                                                <span>My Orders</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.getMypujalist') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-fire-flame-curved item-icon"></i>
                                                <span>My Puja Order</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.getMyReport') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-file-invoice item-icon"></i>
                                                <span>My Reports</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                </ul>

                                <!-- SECTION 3: ASTROLOGY & COMMUNITY -->
                                <div class="menu-section-header mt-2">ASTROLOGY & COMMUNITY</div>
                                <ul class="list-unstyled mb-0 py-0">
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.getMyFollowing') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-user-check item-icon"></i>
                                                <span>My Following</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.getblockAstrologer') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-user-slash item-icon"></i>
                                                <span>Blocked {{ $professionTitle }}</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item custom-profile-item" href="{{ route('front.myAstrologerPuja') }}">
                                            <div class="d-flex align-items-center">
                                                <i class="fa-solid fa-gopuram item-icon"></i>
                                                <span>{{ $professionTitle }} Puja</span>
                                            </div>
                                            <i class="fa-solid fa-chevron-right chevron-icon"></i>
                                        </a>
                                    </li>
                                </ul>

                                <!-- SECTION 4: SEPARATE SIGN OUT -->
                                <div class="border-top mt-2 pt-2">
                                    <ul class="list-unstyled mb-0 py-0">
                                        <li>
                                            <a class="dropdown-item custom-profile-item logout-item" id="logout" href="javascript:void(0)" onclick="logout()">
                                                <div class="d-flex align-items-center">
                                                    <i class="fa-solid fa-right-from-bracket item-icon text-danger"></i>
                                                    <span class="text-danger font-weight-bold">Sign Out</span>
                                                </div>
                                                <i class="fa-solid fa-chevron-right chevron-icon text-danger"></i>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>

                {{-- For Notification --}}
                <li class="list-inline-item">
                    <div class="dropdown">
                        <a class="btn p-0 d-flex align-items-center justify-content-center header-action-btn notification-action-btn" role="button" id="dropdownMenuLink"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                            <i class="fa-solid fa-bell font-16 text-dark"></i>
                            <span class="badge badge-danger badge-counter" id="notificationCount">0</span>
                        </a>
                        <div class="dropdown-menu user-options fadeInUp5px dropdown-menu-right dropdown-menu-lg-left scrollable-menu"
                            aria-labelledby="dropdownMenuLink" id="notificationDropdown">
                            <ul id="notificationList">
                                @foreach ($getUserNotification as $notification)
                                @php
                                    $rawTitle = $notification->title ?? '';
                                    $type = $notification->notification_type ?? 0;
                                    $isCallNotif = ($type == 4) || (!empty($notification->callId) && $type != 3) || (str_contains(strtolower($rawTitle), 'call') && !str_contains(strtolower($rawTitle), 'chat') && $type != 3);
                                    $isChatNotif = !$isCallNotif && (($type == 3) || !empty($notification->chatId) || str_contains(strtolower($rawTitle), 'chat') || !empty($notification->chatStatus));
                                    $astro = $notification->astrologerName ?? 'Astrologer';
                                    if ($isChatNotif) {
                                        $displayTitle = "Congrats, your chat request accepted by {$astro}";
                                    } elseif ($isCallNotif) {
                                        $displayTitle = "Congrats, your audio call request accepted by {$astro}";
                                    } else {
                                        $displayTitle = $rawTitle;
                                    }
                                @endphp
                                <li class="d-lg-block @if ($notification->chatStatus == 'Accepted' || $notification->callStatus == 'Accepted') bg-pink @endif" not-id="{{ $notification->id }}">
                                    <div>
                                        <a class="dropdown-item"
                                            @if ($isCallNotif)
                                                onclick="setCallIds('{{ !empty($notification->callId) ? $notification->callId : (!empty($notification->callRequestId) ? $notification->callRequestId : ($notification->id ?? '')) }}', '{{ $notification->astrologerId ?? '' }}', '{{ $notification->call_type ?? 10 }}', '{{ addslashes($astro) }}')" data-toggle="modal" data-target="#callinfomodal"
                                            @else
                                                onclick="setIds('{{ !empty($notification->chatId) ? $notification->chatId : (!empty($notification->chatRequestId) ? $notification->chatRequestId : ($notification->id ?? '')) }}', '{{ $notification->astrologerId ?? '' }}', '{{ addslashes($astro) }}')" data-toggle="modal" data-target="#chatinfomodal"
                                            @endif>
                                            <span class="mr-2 accSet accSettingWeb">
                                                <i class="fa-solid fa-bell"></i>
                                            </span>
                                            <span>{{ $displayTitle }}</span>
                                        </a>
                                    </div>
                                </li>
                                @endforeach
                            </ul>
                            @if (count($getUserNotification) > 0)
                            <a class="dropdown-item text-center btn clear-notification"
                                id="clearNotifications">Clear Notifications</a>
                            @else
                            <ul id="notificationListEmpty">
                                <li class="d-lg-block">
                                    <span class="dropdown-item text-center">No Notification Yet</span>
                                </li>
                            </ul>
                            @endif
                        </div>
                    </div>
                </li>

                {{-- End --}}
                @elseif ($arHead)
                <a class="ar-signin" href="#" role="button" data-toggle="modal" data-target="#loginSignUp" aria-label="Sign in"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg><span class="ar-wide">Sign in</span></a>
                @else
                <a class="btn p-0 d-flex align-items-center justify-content-center top-signin-btn" data-toggle="modal" data-target="#loginSignUp" style="cursor: pointer; text-decoration: none;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                        viewBox="0 0 31 31.001" class="mr-1">
                        <path id="Path_22197" data-name="Path 22197"
                            d="M-1542.569-660.735a15.4,15.4,0,0,0-10.96-4.54,15.4,15.4,0,0,0-10.96,4.54,15.4,15.4,0,0,0-4.54,10.96,15.4,15.4,0,0,0,4.54,10.96,15.4,15.4,0,0,0,10.96,4.54,15.4,15.4,0,0,0,10.96-4.54,15.4,15.4,0,0,0,4.54-10.96A15.4,15.4,0,0,0-1542.569-660.735Zm-18.529,22.2a1.407,1.407,0,0,1,.058-.37,7.822,7.822,0,0,1,8.253-6.134,7.787,7.787,0,0,1,7.043,6.061.694.694,0,0,1,.021.279,13.477,13.477,0,0,1-7.806,2.48A13.475,13.475,0,0,1-1561.1-638.538Zm2.805-13.283a4.915,4.915,0,0,1,4.932-4.9,4.914,4.914,0,0,1,4.89,4.938,4.9,4.9,0,0,1-4.932,4.89A4.9,4.9,0,0,1-1558.293-651.821Zm14.155,11.807c-.047-.121-.1-.26-.148-.425a9.72,9.72,0,0,0-5.4-5.721,6.706,6.706,0,0,0,3.021-5.721,6.469,6.469,0,0,0-2-4.705,6.7,6.7,0,0,0-9.414-.021,6.5,6.5,0,0,0-1.994,5.449,6.659,6.659,0,0,0,3,4.994,10.164,10.164,0,0,0-5.644,6.344,13.518,13.518,0,0,1-4.367-9.956,13.568,13.568,0,0,1,13.552-13.552,13.568,13.568,0,0,1,13.552,13.552A13.514,13.514,0,0,1-1544.138-640.014Z"
                            transform="translate(1569.03 665.275)" />
                    </svg>
                    <span class="loginSignUp">Sign In</span>
                </a>
                @endif
@if ($arHead)
        </div>
    </header>
    @php
        $arTypes = DB::table('astrologer_types')->where('isActive', 1)->pluck('name');
        $arShop = request()->routeIs('front.getproducts', 'front.getproductDetails');
    @endphp
    <nav class="ar-topnav" aria-label="Main menu">
        <details id="arNav"><summary aria-label="Open menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></summary></details>
        <div class="ar-menu">
            <details class="ar-dd"><summary>Kundali<i></i></summary><div>
                <a href="{{ route('front.getkundali') }}">Janam Kundli</a>
                <a href="{{ route('front.kundaliMatch') }}">Kundli Matching</a></div></details>
            <a href="{{ route('front.getPanchang') }}">Panchang</a>
            <a href="{{ route('front.pujaCategory') }}">Puja</a>
            <a href="{{ route('front.horoScope') }}">Horoscope</a>
            <details class="ar-dd"><summary><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 3v6M12 15v6M3 12h6M15 12h6"/></svg>Categories<i></i></summary><div>
                @foreach ($arTypes as $arType)
                <a href="{{ route('front.consultationDetails') }}?service={{ urlencode($arType) }}">{{ $arType }}</a>
                @endforeach</div></details>
            <a href="{{ route('front.getproducts') }}" @if ($arShop) class="ar-now" aria-current="page" @endif>Shop</a>
            <details class="ar-dd"><summary><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f36b0a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 14v-2a8 8 0 0 1 16 0v2M4 13h3v5H4zM17 13h3v5h-3zM20 18c0 2-3 3-6 3"/></svg>Astro Service<i></i></summary><div>
                <a href="{{ route('front.consultationServices') }}">Consultation with Experts</a>
                <a href="{{ route('front.pujaCategory') }}">Pooja</a>
                <a href="{{ route('front.talkList') }}?s=Reiki">Reiki</a>
                <a href="{{ route('front.reportList') }}">Get {{ $professionTitle }} Report</a></div></details>
            <details class="ar-dd"><summary><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d9480f" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5zM6 11v5c3 3 9 3 12 0v-5"/></svg>Education &amp; Reports<i></i></summary><div>
                <a href="{{ route('front.astroEducation') }}">Astro Education &amp; Courses</a>
                <a href="{{ route('front.reportList') }}">Get {{ $professionTitle }} Report</a></div></details>
            <a href="{{ route('front.getBlog') }}">Blog</a>
            <a class="ar-only-small" href="{{ $playstore->value ?? '#' }}" target="_blank" rel="noopener">Download App</a>
        </div>
        <button type="button" class="ar-cart" aria-label="Cart"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.5 11h10l2.5-8H6"/><circle cx="9" cy="20" r="1.3"/><circle cx="17" cy="20" r="1.3"/></svg><b hidden>0</b></button>
    </nav>
@else
            </div>
        </div>
    </nav>
    <nav class="navbar navbar-expand-lg navbar-light" style="z-index: 10010; position: relative;">
        <div class="container">
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto align-items-center justify-content-between w-100">

                    <!-- 1. Kundali -->
                    <li class="nav-item dropdown px-1">
                        <a class="nav-link dropdown-toggle font-weight-bold nav-link-premium" href="#"
                            id="matchingDropdown" role="button" data-toggle="dropdown" aria-haspopup="true"
                            aria-expanded="false">
                            <img src="/{{ $freekundali->value }}" alt="" height="22" width="22" class="nav-icon mr-1">
                            Kundali
                        </a>
                        <div class="dropdown-menu premium-dropdown shadow-lg border-0" aria-labelledby="matchingDropdown">
                            <a class="dropdown-item py-2" href="{{ route('front.kundaliMatch') }}">Kundali Matching</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item py-2" href="{{ route('front.getkundali') }}">Free Janam Kundali</a>
                        </div>
                    </li>

                    <!-- 2. Panchang -->
                    <li class="nav-item px-1">
                        <a class="nav-link font-weight-bold nav-link-premium"
                            href="{{ route('front.getPanchang') }}"><img src="/{{ $panchang->value }}"
                                alt="" height="22" width="22" class="nav-icon mr-1"> Panchang</a>
                    </li>

                    <!-- 3. Puja -->
                    <li class="nav-item px-1">
                        <a class="nav-link font-weight-bold nav-link-premium"
                            href="{{ route('front.pujaCategory') }}"><img src="/{{ $puja->value }}" alt=""
                                height="22" width="22" class="nav-icon mr-1"> Puja</a>
                    </li>

                    <!-- 4. Horoscope -->
                    <li class="nav-item px-1">
                        <a class="nav-link font-weight-bold nav-link-premium"
                            href="{{ route('front.horoScope') }}"><img src="/{{ $daily_horoscope->value }}"
                                alt="" height="22" width="22" class="nav-icon mr-1"> Horoscope</a>
                    </li>

                    <!-- 5. Categories -->
                    <li class="nav-item dropdown px-1">
                        <a class="nav-link dropdown-toggle font-weight-bold nav-link-premium" href="#"
                            id="categoriesDropdown" role="button" data-toggle="dropdown" aria-haspopup="true"
                            aria-expanded="false">
                            <img src="{{ asset('public/frontend/homeimage/horoscope2.svg') }}" alt="" height="22" width="22" class="nav-icon mr-1">
                            Categories
                        </a>
                        <div class="dropdown-menu premium-dropdown shadow-lg border-0" aria-labelledby="categoriesDropdown" style="max-height: 450px; overflow-y: auto; min-width: 240px;">
                            @php
                                $headerAstroTypes = DB::table('astrologer_types')->where('isActive', 1)->get();
                            @endphp

                            @foreach($headerAstroTypes as $hType)
                                <a class="dropdown-item py-2" href="{{ route('front.consultationDetails') }}?service={{ urlencode($hType->name) }}">{{ $hType->name }}</a>
                            @endforeach
                        </div>
                    </li>

                    <!-- 6. Shop -->
                    <li class="nav-item px-1">
                        <a class="nav-link font-weight-bold nav-link-premium"
                            href="{{ route('front.getproducts') }}"><img src="/{{ $shop->value }}" alt=""
                                height="22" width="22" class="nav-icon mr-1"> Shop</a>
                    </li>

                    <!-- 7. Astro Service -->
                    <li class="nav-item dropdown px-1">
                        <a class="nav-link dropdown-toggle font-weight-bold nav-link-premium" href="#"
                            id="astroServiceDropdown" role="button" data-toggle="dropdown" aria-haspopup="true"
                            aria-expanded="false">
                            <i class="fa-solid fa-headset mr-1 nav-icon" style="color: #ff6b00;"></i>
                            Astro Service
                        </a>
                        <div class="dropdown-menu premium-dropdown shadow-lg border-0 p-3" aria-labelledby="astroServiceDropdown" style="min-width: 320px; max-height: 480px; overflow-y: auto;">
                            <div class="px-2 pb-2 font-weight-bold text-uppercase color-red" style="font-size: 11px; letter-spacing: 1px;">Astro Services</div>

                            <!-- Consultation with Experts -->
                            <a class="dropdown-item py-2 px-3 d-flex align-items-center rounded mb-2 border" href="{{ route('front.consultationServices') }}" style="background: #eef7ff; transition: all 0.2s ease;">
                                <div class="icon-box mr-3 text-center" style="width: 38px; height: 38px; min-width: 38px; background: #ffffff; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #0288d1; box-shadow: 0 2px 6px rgba(0,0,0,0.08);">
                                    <i class="fa-solid fa-headset font-16"></i>
                                </div>
                                <div class="w-100">
                                    <div class="font-weight-bold text-dark font-14">Consultation with Experts</div>
                                    <small class="text-muted font-11">Talk or Chat with Top Astrologers</small>
                                </div>
                            </a>

                            <!-- Pooja -->
                            <a class="dropdown-item py-2 px-3 d-flex align-items-center rounded mb-2 border" href="{{ route('front.pujaCategory') }}" style="background: #fdf0f5; transition: all 0.2s ease;">
                                <div class="icon-box mr-3 text-center" style="width: 38px; height: 38px; min-width: 38px; background: #ffffff; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #d81b60; box-shadow: 0 2px 6px rgba(0,0,0,0.08);">
                                    <i class="fa-solid fa-gopuram font-16"></i>
                                </div>
                                <div class="w-100">
                                    <div class="font-weight-bold text-dark font-14">Pooja</div>
                                    <small class="text-muted font-11">Book Sacred Pujas & Rituals</small>
                                </div>
                            </a>

                            <!-- Reiki -->
                            <a class="dropdown-item py-2 px-3 d-flex align-items-center rounded border mb-2" href="{{ route('front.talkList') }}?s=Reiki" style="background: #fff8e1; transition: all 0.2s ease;">
                                <div class="icon-box mr-3 text-center" style="width: 38px; height: 38px; min-width: 38px; background: #ffffff; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #f57c00; box-shadow: 0 2px 6px rgba(0,0,0,0.08);">
                                    <i class="fa-solid fa-hands-praying font-16"></i>
                                </div>
                                <div class="w-100">
                                    <div class="font-weight-bold text-dark font-14">Reiki</div>
                                    <small class="text-muted font-11">Energy Healing & Meditation</small>
                                </div>
                            </a>

                            <!-- Get Astrologer Report -->
                            <a class="dropdown-item py-2 px-3 d-flex align-items-center rounded border" href="{{ route('front.reportList') }}" style="background: #f0fdf4; transition: all 0.2s ease;">
                                <div class="icon-box mr-3 text-center" style="width: 38px; height: 38px; min-width: 38px; background: #ffffff; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #16a34a; box-shadow: 0 2px 6px rgba(0,0,0,0.08);">
                                    <i class="fa-solid fa-file-lines font-16"></i>
                                </div>
                                <div class="w-100">
                                    <div class="font-weight-bold text-dark font-14">Get Astrologer Report</div>
                                    <small class="text-muted font-11">Detailed Written Consultation Reports</small>
                                </div>
                            </a>
                        </div>
                    </li>

                    <!-- 8. Education and Reports Dropdown -->
                    <li class="nav-item dropdown px-1">
                        <a class="nav-link dropdown-toggle font-weight-bold nav-link-premium" href="#"
                            id="reportsEducationDropdown" role="button" data-toggle="dropdown" aria-haspopup="true"
                            aria-expanded="false">
                            <img src="{{ asset('public/frontend/homeimage/education.svg') }}" alt=""
                                height="22" width="22" class="nav-icon mr-1"> Education & Reports
                        </a>
                        <div class="dropdown-menu premium-dropdown shadow-lg border-0" aria-labelledby="reportsEducationDropdown" style="min-width: 240px;">
                            <a class="dropdown-item py-2 font-weight-600" href="{{ route('front.reportList') }}">
                                <i class="fa-solid fa-file-lines mr-2 text-warning font-14"></i> Get Astrologer Report
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item py-2 font-weight-600" href="{{ route('front.astroEducation') }}">
                                <i class="fa-solid fa-graduation-cap mr-2 text-primary font-14"></i> Astro Education & Courses
                            </a>
                        </div>
                    </li>

                    <!-- 10. Blog -->
                    <li class="nav-item px-1">
                        <a class="nav-link font-weight-bold nav-link-premium"
                            href="{{ route('front.getBlog') }}"><img src="/{{ $blog->value }}" alt=""
                                height="22" width="22" class="nav-icon mr-1"> Blog</a>
                    </li>

                    <li class="nav-item d-lg-none mb-3 mt-3 text-center w-100">
                        <div class="d-flex flex-column justify-content-center align-items-center w-100">
                            <a href="{{ route('front.talkList') }}" id="callPg"
                                class="btn btn-chat-astro other-country enhanced-header-btn mb-2 w-75"><img
                                    src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/call.svg') }}"
                                    alt="call" class="mr-2"> Talk To {{ $professionTitle }}</a>
                            <a href="{{ $playstore->value ?? '#' }}" target="_blank" id="downloadAppPg" class="btn btn-chat-astro enhanced-header-btn w-75"><i
                                    class="fa-brands fa-google-play mr-2"></i> Download {{ $appName->value }} App</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
@endif
</div>

<style>
    /* ─── Clean, Balanced & Symmetrical Header Action Group ─── */
    .header-action-group {
        display: flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 10px !important;
    }
    .header-action-group .list-inline-item {
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
    }

    @media (max-width: 991px) {
        nav.navbar.top-navbar {
            height: 66px !important;
            min-height: 64px !important;
            max-height: 68px !important;
            padding: 0 !important;
            display: flex !important;
            align-items: center !important;
            background-color: #FFF8CC !important;
            z-index: 10090 !important;
        }

        nav.navbar.top-navbar .container {
            height: 100% !important;
            padding-left: 14px !important;
            padding-right: 14px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            flex-wrap: nowrap !important;
            max-width: 100% !important;
        }

        .top-nav-left-group {
            display: flex !important;
            align-items: center !important;
            flex-wrap: nowrap !important;
            gap: 4px !important;
            flex-shrink: 1 !important;
            min-width: 0 !important;
        }

        .top-logo-img {
            width: 36px !important;
            height: 36px !important;
            min-width: 36px !important;
            min-height: 36px !important;
            max-width: 36px !important;
            max-height: 36px !important;
            object-fit: contain !important;
            flex-shrink: 0 !important;
        }

        .astroway-logo-text {
            font-size: 1.15rem !important;
            white-space: nowrap !important;
            line-height: 1 !important;
        }

        .header-action-group {
            gap: 6px !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            flex-shrink: 0 !important;
        }

        #google_translate_button,
        .header-lang-box {
            width: 88px !important;
            min-width: 84px !important;
            max-width: 92px !important;
            height: 36px !important;
            min-height: 36px !important;
            max-height: 36px !important;
            margin: 0 !important;
        }

        .header-lang-box select,
        .header-lang-box .goog-te-combo {
            height: 36px !important;
            font-size: 11.5px !important;
            padding: 0 4px !important;
            border-radius: 10px !important;
        }

        .top-signin-btn,
        .header-action-btn {
            height: 36px !important;
            min-height: 36px !important;
            max-height: 36px !important;
            padding: 0 10px !important;
            border-radius: 10px !important;
            font-size: 12px !important;
            font-weight: 800 !important;
            white-space: nowrap !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 4px !important;
            cursor: pointer !important;
            pointer-events: auto !important;
        }

        .loginSignUp {
            font-size: 12px !important;
            white-space: nowrap !important;
        }
    }

    @media (max-width: 375px) {
        nav.navbar.top-navbar .container {
            padding-left: 10px !important;
            padding-right: 10px !important;
        }

        .top-logo-img {
            width: 32px !important;
            height: 32px !important;
            min-width: 32px !important;
            min-height: 32px !important;
        }

        .astroway-logo-text {
            font-size: 1.02rem !important;
        }

        .header-action-group {
            gap: 4px !important;
        }

        #google_translate_button,
        .header-lang-box {
            width: 78px !important;
            min-width: 74px !important;
            max-width: 82px !important;
        }

        .header-lang-box select,
        .header-lang-box .goog-te-combo {
            font-size: 11px !important;
        }

        .top-signin-btn,
        .header-action-btn {
            padding: 0 7px !important;
            font-size: 11px !important;
        }

        .loginSignUp {
            font-size: 11px !important;
        }
    }

    /* Remove white background & browser autofill overlays from login/signup modal */
    #loginSignUp .modal-content,
    #loginSignUp .modal-body,
    #loginSignUp .body {
        background: #FFFDF0 !important;
        background-color: #FFFDF0 !important;
    }

    #loginSignUp input,
    #loginSignUp select,
    #loginSignUp .form-control,
    #loginSignUp .country-dropdown-container,
    #loginSignUp .country-dropdown-container input,
    #loginSignUp .country-dropdown-container select,
    #loginSignUp .inputform {
        background: #FFFDF5 !important;
        background-color: #FFFDF5 !important;
        border-color: #F7E580 !important;
    }

    /* Remove Chrome / Edge / Webkit autofill blue/white background overlay */
    #loginSignUp input:-webkit-autofill,
    #loginSignUp input:-webkit-autofill:hover,
    #loginSignUp input:-webkit-autofill:focus,
    #loginSignUp input:-webkit-autofill:active {
        -webkit-box-shadow: 0 0 0 30px #FFFDF5 inset !important;
        -webkit-text-fill-color: #000000 !important;
        transition: background-color 5000s ease-in-out 0s !important;
    }

    /* Slightly wider Language Dropdown */
    #google_translate_button,
    .header-lang-box {
        width: 110px !important;
        height: 42px !important;
        min-width: 110px !important;
        max-width: 110px !important;
        min-height: 42px !important;
        max-height: 42px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .header-lang-box select,
    .header-lang-box .goog-te-combo {
        height: 42px !important;
        border-radius: 12px !important;
        border: 1.5px solid #F7E580 !important;
        background: #FFFDF0 !important;
        font-family: 'Inter', sans-serif !important;
        font-size: 13px !important;
        font-weight: 700 !important;
        color: #1e293b !important;
        padding: 0 8px !important;
        outline: none !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04) !important;
        width: 100% !important;
        margin: 0 !important;
    }

    /* Equal sized Profile and Notification buttons */
    .header-action-btn {
        width: 56px !important;
        height: 42px !important;
        min-width: 56px !important;
        min-height: 42px !important;
        max-width: 56px !important;
        max-height: 42px !important;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        border-radius: 12px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        border: none !important;
        box-shadow: 0 4px 12px rgba(251, 192, 45, 0.35) !important;
        position: relative !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease !important;
        padding: 0 !important;
        cursor: pointer !important;
        text-decoration: none !important;
    }
    .header-action-btn:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 6px 16px rgba(255, 160, 0, 0.45) !important;
    }

    .profile-trigger-btn::after {
        display: none !important;
    }

    .profile-avatar-icon {
        width: 28px !important;
        height: 28px !important;
        min-width: 28px !important;
        min-height: 28px !important;
        max-width: 28px !important;
        max-height: 28px !important;
        border-radius: 50% !important;
        object-fit: cover !important;
        aspect-ratio: 1 / 1 !important;
        flex-shrink: 0 !important;
        border: 1.5px solid rgba(0, 0, 0, 0.2) !important;
    }

    .header-action-btn i.fa-caret-down {
        color: #000000 !important;
        font-size: 11px !important;
        margin-left: 3px !important;
    }

    .header-action-btn i.fa-bell {
        color: #000000 !important;
        font-size: 17px !important;
        margin: 0 !important;
    }

    .header-action-btn .badge-counter {
        position: absolute !important;
        top: 3px !important;
        right: 4px !important;
        background: #e53e3e !important;
        color: #ffffff !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        padding: 2px 5px !important;
        border-radius: 50px !important;
        box-shadow: 0 2px 6px rgba(229, 62, 62, 0.4) !important;
        line-height: 1 !important;
    }

    /* Custom Profile Dropdown & Sidebar Styling */
    .custom-profile-dropdown {
        background: #FFFDF0 !important;
        border-radius: 20px !important;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.12) !important;
        border: 1px solid #F7E580 !important;
        padding: 0 !important;
    }

    .menu-section-header {
        font-size: 10px !important;
        font-weight: 800 !important;
        letter-spacing: 1px !important;
        color: #94a3b8 !important;
        padding: 8px 18px 4px 18px !important;
        text-transform: uppercase !important;
    }

    .custom-profile-item {
        padding: 10px 16px !important;
        margin: 2px 8px !important;
        border-radius: 12px !important;
        font-size: 13.5px !important;
        font-weight: 700 !important;
        color: #000000 !important;
        border: none !important;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        text-decoration: none !important;
        background: transparent !important;
    }

    .custom-profile-item .item-icon {
        width: 20px;
        font-size: 15px;
        color: #d78b00;
        margin-right: 12px;
        text-align: center;
        transition: all 0.2s ease;
    }

    .custom-profile-item .chevron-icon {
        font-size: 11px;
        color: #d78b00;
        transition: all 0.2s ease;
    }

    .wallet-pill-badge {
        background: #e8f5e9;
        color: #1b5e20;
        border: 1px solid #a5d6a7;
        border-radius: 20px;
        padding: 2px 10px;
        font-size: 12px;
        font-weight: 700;
        transition: all 0.2s ease;
    }

    .custom-profile-item:hover,
    .custom-profile-item:focus {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        font-weight: 800 !important;
        transform: translateX(3px) !important;
        box-shadow: 0 4px 12px rgba(251, 192, 45, 0.3) !important;
    }

    .custom-profile-item:hover .item-icon,
    .custom-profile-item:focus .item-icon {
        color: #000000 !important;
        transform: scale(1.1);
    }

    .custom-profile-item:hover .chevron-icon,
    .custom-profile-item:focus .chevron-icon {
        color: #000000 !important;
        transform: translateX(2px);
    }

    .custom-profile-item.logout-item:hover {
        background: #fef2f2 !important;
        color: #ef4444 !important;
    }

    .custom-profile-item.logout-item:hover .item-icon,
    .custom-profile-item.logout-item:hover .chevron-icon {
        color: #ef4444 !important;
    }

    .nav-link-premium {
        color: #334155 !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        transition: all 0.25s ease !important;
        padding: 8px 14px !important;
        border-radius: 20px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        white-space: nowrap !important;
    }

    .nav-link-premium:hover,
    .nav-link-premium:focus,
    .nav-item.show .nav-link-premium {
        background-color: #fff2eb !important;
        color: #ff6b00 !important;
        transform: translateY(-1px) !important;
    }

    .nav-icon {
        width: 20px !important;
        height: 20px !important;
        object-fit: contain !important;
        flex-shrink: 0 !important;
        transition: transform 0.25s ease !important;
    }

    .nav-link-premium:hover .nav-icon {
        transform: scale(1.1) !important;
    }

    .premium-dropdown {
        background: #ffffff !important;
        border-radius: 16px !important;
        box-shadow: 0 12px 36px rgba(0, 0, 0, 0.12) !important;
        border: 1px solid #ffe0cc !important;
        padding: 8px 0 !important;
        margin-top: 6px !important;
        overflow: hidden;
    }

    .premium-dropdown .dropdown-item {
        font-weight: 600 !important;
        font-size: 14px !important;
        color: #334155 !important;
        padding: 10px 20px !important;
        transition: all 0.2s ease !important;
    }

    .premium-dropdown .dropdown-item:hover {
        background-color: #fff2eb !important;
        color: #ff6b00 !important;
        padding-left: 24px !important;
    }
        background-color: #fff8e1;
        color: #ff6f00;
    }

    .premium-dropdown .dropdown-item:active {
        background-color: #ffb74d;
        color: white;
    }

    /* Ensure dropdown opens on hover for desktop if desired, otherwise standard click works */
    @media (min-width: 992px) {
        .nav-item.dropdown:hover .dropdown-menu {
            display: block;
            margin-top: 0;
            animation: fadeIn 0.3s;
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Premium Login Modal Styles */
    body.Is-Offer .login-offer .modal-body .login-offer-bg,
    .login-offer .modal-body .login-offer-bg {
        background: linear-gradient(135deg, #ff6b00 0%, #e65100 100%) !important;
        padding: 24px 20px 18px !important;
        border-top-left-radius: 20px !important;
        border-top-right-radius: 20px !important;
    }

    body.Is-Offer .login-offer .modal-body .login-offer-bg .offertxt1,
    .login-offer .offertxt1 {
        font-weight: 800 !important;
        font-size: 1.35rem !important;
        letter-spacing: -0.2px !important;
        color: #ffffff !important;
    }

    body.Is-Offer .login-offer .modal-body .login-offer-bg .offertxt2,
    .login-offer .offertxt2 {
        font-weight: 900 !important;
        font-size: 1.75rem !important;
        font-style: italic !important;
        color: #ffeb3b !important;
        letter-spacing: 0.5px !important;
        text-shadow: 0 2px 8px rgba(0,0,0,0.2) !important;
    }

    body.Is-Offer .login-offer .login-offer-bg-footer {
        background: #fff8f5 !important;
    }

    .login-offer .login-sig-close-btn {
        position: absolute !important;
        top: 14px !important;
        right: 16px !important;
        z-index: 10 !important;
        background: #ffffff !important;
        color: #333333 !important;
        border-radius: 50% !important;
        width: 32px !important;
        height: 32px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        opacity: 0.95 !important;
        border: none !important;
        box-shadow: 0 3px 10px rgba(0,0,0,0.18) !important;
        font-size: 18px !important;
        line-height: 1 !important;
        transition: transform 0.2s, opacity 0.2s !important;
    }

    .login-offer .login-sig-close-btn:hover {
        opacity: 1 !important;
        transform: scale(1.08) !important;
        color: #000000 !important;
    }

    .login-offer .modal-content {
        border-radius: 20px !important;
        border: none !important;
        overflow: hidden;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15) !important;
    }

    .login-offer h3 {
        font-family: 'Playfair Display', serif;
        color: #333;
        font-weight: 700 !important;
        margin-bottom: 5px;
    }

    .login-offer .colorblack {
        color: #666 !important;
    }

    .btn-chat {
        background: linear-gradient(135deg, #ff9933 0%, #e65100 100%) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 30px !important;
        padding: 12px 20px !important;
        font-weight: 600 !important;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        font-size: 14px !important;
        box-shadow: 0 4px 15px rgba(230, 81, 0, 0.3) !important;
        transition: all 0.3s ease !important;
    }

    .btn-chat:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(230, 81, 0, 0.4) !important;
        color: #ffffff !important;
    }

    .btn-chat:disabled {
        background: #e0e0e0 !important;
        color: #999 !important;
        box-shadow: none !important;
        cursor: not-allowed;
    }

    /* Country Dropdown & Input Styling */
    .country-dropdown-container {
        border: 1px solid #e0e0e0 !important;
        border-radius: 12px !important;
        padding: 5px !important;
        background: #fcfcfc !important;
        transition: border-color 0.3s ease, box-shadow 0.3s ease;
    }

    .country-dropdown-container:focus-within {
        border-color: #ff9933 !important;
        box-shadow: 0 0 0 3px rgba(255, 153, 51, 0.1) !important;
        background: #ffffff !important;
    }

    .country-dropdown-container .form-control {
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        height: 45px !important;
        font-size: 15px;
        color: #333;
    }

    .country-dropdown-container .select2-container--default .select2-selection--single {
        border: none !important;
        background: transparent !important;
        height: 45px !important;
        display: flex;
        align-items: center;
    }

    /* Close Button */
    .login-sig-close-btn {
        background: #f5f5f5 !important;
        border-radius: 50% !important;
        width: 32px !important;
        height: 32px !important;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 1 !important;
        top: 20px !important;
        right: 20px !important;
        position: absolute;
        z-index: 100 !important;
        color: #555 !important;
        font-size: 20px;
        padding-bottom: 2px;
        transition: all 0.2s ease;
        border: none;
    }

    .login-sig-close-btn:hover {
        background: #ffeee0 !important;
        color: #e65100 !important;
        transform: rotate(90deg);
    }

    /* Social Buttons */
    #googleLoginBtn {
        border-radius: 30px !important;
        background: #ffffff !important;
        color: #444 !important;
        border: 1px solid #ddd !important;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05) !important;
        font-weight: 600 !important;
        padding: 10px !important;
        transition: all 0.3s ease;
    }

    #googleLoginBtn:hover {
        background: #f8f9fa !important;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1) !important;
    }

    #googleLoginBtn i {
        color: #DB4437;
        /* Google Red */
    }

    /* Links */
    .login-offer a {
        color: #e65100 !important;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s;
    }

    .login-offer a:hover {
        color: #ff9933 !important;
        text-decoration: underline;
    }
</style>

{{-- Chat Accept Reject Model --}}
<div id="chatinfomodal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm h-100 d-flex align-items-center">

        <!-- Modal content-->
        <div class="modal-content" style="border-radius: 20px; overflow: hidden; border: 1.5px solid #F7E580;">
            <div class="modal-header" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; padding: 12px 18px;">
                <h5 class="modal-title font-weight-bold" style="color:#000; font-size: 1.05rem;">
                    <i class="fa-solid fa-comments mr-1"></i> Accept Chat Request
                </h5>
                <button type="button" class="close text-dark opacity-100" data-dismiss="modal" aria-label="Close" style="background: #e69100; border-radius: 50%; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; opacity: 1;">&times;</button>
            </div>
            <div class="modal-body p-3">
                <div class="text-center mb-3 p-2 rounded-10" style="background: #FFFDF0; border: 1px solid #F7E580;">
                    <div class="font-14 font-weight-bold text-dark mb-1">
                        <i class="fa-solid fa-user-astronaut mr-1 text-warning"></i> <span id="modalAstroName">Astrologer Request</span>
                    </div>
                    <div class="font-12 text-muted">
                        <i class="fa-regular fa-clock mr-1"></i> Time: <span id="modalNotifTime">Just Now</span>
                    </div>
                </div>

                <form id="chatForm">
                    <input type="hidden" name="chatId" id="chatIdInput" value="">
                    <input type="hidden" id="astrologerIdInput" name="astrologerId" value="">
                    <div class="text-center">
                        <button type="submit" class="btn font-weight-bold px-3 py-2 rounded-pill shadow-sm" id="startchat" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; border:none; font-size: 0.9rem;">
                            Start Chat
                        </button>
                        <button type="button" class="btn btn-secondary font-weight-bold px-3 py-2 rounded-pill shadow-sm ml-2" id="rejectchat" style="font-size: 0.9rem;">
                            Reject Chat
                        </button>
                    </div>

                </form>
            </div>
        </div>

    </div>
</div>

{{-- Call Accept Reject Modal --}}

<div id="callinfomodal" class="modal fade" role="dialog">
    <div class="modal-dialog modal-sm h-100 d-flex align-items-center">

        <!-- Modal content-->
        <div class="modal-content" style="border-radius: 20px; overflow: hidden; border: 1.5px solid #F7E580;">
            <div class="modal-header" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; padding: 12px 18px;">
                <h5 class="modal-title font-weight-bold" style="color:#000; font-size: 1.05rem;">
                    <i class="fa-solid fa-phone mr-1"></i> Accept Call Request
                </h5>
                <button type="button" class="close text-dark opacity-100" data-dismiss="modal" aria-label="Close" style="background: #e69100; border-radius: 50%; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; opacity: 1;">&times;</button>
            </div>
            <div class="modal-body p-3">
                <div class="text-center mb-3 p-2 rounded-10" style="background: #FFFDF0; border: 1px solid #F7E580;">
                    <div class="font-14 font-weight-bold text-dark mb-1">
                        <i class="fa-solid fa-user-astronaut mr-1 text-warning"></i> <span id="modalCallAstroName">Astrologer Request</span>
                    </div>
                    <div class="font-12 text-muted">
                        <i class="fa-regular fa-clock mr-1"></i> Time: <span id="modalCallNotifTime">Just Now</span>
                    </div>
                </div>

                <form id="callForm">
                    <input type="hidden" name="callId" id="callIdInput" value="">
                    <input type="hidden" id="callAstrologerIdInput" name="astrologerId" value="">
                    <input type="hidden" id="calltypeInput" name="call_type" value="">
                    <div class="text-center">
                        <button type="submit" class="btn font-weight-bold px-3 py-2 rounded-pill shadow-sm" id="startcall" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; border:none; font-size: 0.9rem;">
                            Start Call
                        </button>
                        <button type="button" class="btn btn-secondary font-weight-bold px-3 py-2 rounded-pill shadow-sm ml-2" id="rejectcall" style="font-size: 0.9rem;">
                            Reject Call
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- End Model --}}

<!-- Add Select2 CSS CDN -->


<div class="modal fade rounded mt-2 mt-md-5 login-offer" id="loginSignUp" tabindex="-1" role="dialog"
    aria-labelledby="myLargeModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body pt-0 pb-0">
                <div class="login-offer-bg d-none">
                    <p class="text-white font-22 text-center font-weight-bold p-0 m-0 offertxt1">Get
                        Consultation from Experts</p>
                    <p class="text-center p-0 m-0 offertxt2 ">First Chat Free</p>
                </div>
                <button type="button" class="close login-sig-close-btn loginCloseBut" data-dismiss="modal"
                    aria-hidden="true">
                    ×
                </button>
                <div class="body" style="background: #FFFDF0;">
                    <div class="row ">
                        <div class="col-md-12 px-4 py-5">
                            <ul class="nav nav-tabs"></ul>
                            <!-- Tab panes -->
                            <div class="tab-content">
                                <div class="tab-pane active" id="LoginRegisterWithOTP">
                                    <div class="col-md-12 text-center font-22 ">
                                        <h3 class="font-weight-bold">Sign In</h3>
                                    </div>
                                    <div>
                                        <p class="colorblack text-center pb-md-0 pb-2 mb-0">Enter your mobile number to continue</p>
                                    </div>
                                    <div class="pt-4">
                                        <div class="row">
                                            <div class="col-md-12 mb-4">
                                                <div class="d-flex inputform country-dropdown-container" id="header-country-dropdown-container">
                                                    <!-- Country Code Dropdown -->
                                                    <select class="form-control select2" id="countryCode" name="countryCode">
                                                        @foreach ($countries as $country)
                                                        <option data-country="in" value="+{{ $country->phonecode }}" data-ucname="India">
                                                            +{{ $country->phonecode }} {{ $country->iso }}
                                                        </option>
                                                        @endforeach
                                                    </select>
                                                    <!-- Mobile Number Input -->
                                                    <input class="form-control mobilenumber border-left text-box single-line" id="contactNo" maxlength="12" name="contactNo" placeholder="Enter Mobile Number." type="number">
                                                    <input type="hidden" id="validOtp" value="" />
                                                </div>
                                                <!--<span class="text-danger field-validation-error  ContactMobile-error" style="display: none">Please Enter Your Mobile Number</span>-->
                                                <span class="text-danger field-validation-error otp-error" id="mobileMessage"></span>
                                            </div>
                                        </div>

                                        <!-- Get OTP Button -->
                                        <div class="form-group text-center">
                                            <button class="font-weight-bold ml-0 w-100 btn btn-chat" id="loaderOtpLogin" type="button" style="display:none;" disabled="">
                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                Loading...
                                            </button>
                                            <!--<input type="button" id="getOtp" value="Get OTP" class="font-weight-bold ml-0 w-100 btn btn-chat valid" aria-invalid="false" onclick="phoneAuth()" >-->
                                            <input type="button" id="sendOtpBtn" value="Send OTP" class="font-weight-bold ml-0 w-100 btn btn-chat valid" aria-invalid="false">
                                        </div>
                                    </div>
                                    <div class="container mt-3 mb-3">
                                        <div class="row">
                                            {{-- <div class="col-md-6">
                                                <button style="font-size: 14px" class="btn btn-success w-100 d-flex align-items-center justify-content-center" onclick="oauth('WHATSAPP')">
                                                    <i class="fa-brands fa-whatsapp mr-2"></i>
                                                    <span>WhatsApp Login</span>
                                                </button>
                                            </div> --}}

                                            <div class="col-md-12">
                                                <button
                                                    class="btn btn-danger w-100 d-flex align-items-center justify-content-center"
                                                    id="googleLoginBtn">
                                                    <i class="fa-solid fa-envelope mr-2"></i>
                                                    <span>Continue With Gmail</span>
                                                </button>
                                            </div>
                                            <!--<div class="col-md-12 mt-2">-->
                                            <!--    <button-->
                                            <!--        class="btn btn-success w-100 d-flex align-items-center justify-content-center"-->
                                            <!--        onclick="oauth('WHATSAPP')">-->
                                            <!--        <i class="fa-brands fa-whatsapp mr-2" style="font-size: 21px"></i>-->
                                            <!--        <span>Continue With Whatsapp</span>-->
                                            <!--    </button>-->
                                            <!--</div>-->
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="col-md-11 list-inline-item ml-md-3 ml-sm-0">
                                            <p class="text-dark font-13 text-center pb-md-0 pb-2 mb-0">
                                                By signing in, you agree to our&nbsp;<a class="text-dark font-13" style="color:#EE4E5E !important" href="{{route('front.termscondition')}}" target="_blank">Terms Of Use</a>&nbsp;and&nbsp;<a class="text-dark font-13" style="color:#EE4E5E !important" href="{{route('front.privacyPolicy')}}" target="_blank">Privacy Policy</a>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-center mt-2">
                                        <p class="font-14 mb-0">Don't have an account? <a href="javascript:void(0)" id="showRegisterTab" class="font-weight-bold text-danger">Sign Up</a></p>
                                    </div>
                                </div>

                                <!-- ─── Create Account / Registration Tab ─── -->
                                <div class="tab-pane d-none" id="registerFormTab">
                                    <div class="col-md-12 text-center pb-2">
                                        <h3 class="font-weight-bold">Create Account</h3>
                                    </div>
                                    <form id="userSignUpForm" enctype="multipart/form-data" style="max-height: 480px; overflow-y: auto; padding-right: 5px;">
                                        @csrf
                                        <!-- Profile Picture Upload -->
                                        <div class="text-center mb-3">
                                            <div class="position-relative d-inline-block">
                                                <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/user.png') }}" id="regProfilePreview" class="rounded-circle border" style="width: 75px; height: 75px; object-fit: cover;">
                                                <label for="regProfileInput" class="position-absolute d-flex align-items-center justify-content-center text-white rounded-circle shadow-sm" style="bottom: 0; right: 0; width: 28px; height: 28px; cursor: pointer; background: #ff6b00; border: 2px solid #fff;">
                                                    <i class="fa-solid fa-camera" style="font-size: 12px;"></i>
                                                </label>
                                                <input type="file" id="regProfileInput" name="profile" class="d-none" accept="image/*">
                                            </div>
                                        </div>

                                        <div class="form-group mb-2">
                                            <input type="text" class="form-control rounded-pill px-3" id="regName" name="name" placeholder="Name" required>
                                        </div>

                                        <div class="form-group mb-2">
                                            <input type="email" class="form-control rounded-pill px-3" id="regEmail" name="email" placeholder="Email Address" required>
                                        </div>

                                        <div class="form-group mb-2 position-relative">
                                            <input type="password" class="form-control rounded-pill px-3 pr-5" id="regPassword" name="password" placeholder="Password" required>
                                            <i class="fa-solid fa-eye-slash position-absolute text-muted" id="toggleRegPassword" style="right: 15px; top: 12px; cursor: pointer; z-index: 10;"></i>
                                        </div>

                                        <div class="form-group mb-2">
                                            <div class="d-flex inputform country-dropdown-container rounded-pill overflow-hidden border">
                                                <select class="form-control border-0 bg-transparent px-2" id="regCountryCode" name="countryCode" style="width: 100px;">
                                                    @foreach ($countries as $country)
                                                    <option value="+{{ $country->phonecode }}">
                                                        +{{ $country->phonecode }} {{ $country->iso }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                <input class="form-control border-0 mobilenumber single-line px-3" id="regContactNo" maxlength="10" name="contactNo" placeholder="Phone number" type="number" required>
                                            </div>
                                        </div>

                                        {{-- Phase 2A: mobile number must be verified server-side before signup --}}
                                        <div class="form-group mb-2 d-flex" style="gap:8px;">
                                            <input type="text" class="form-control rounded-pill px-3" id="regOtp" name="otp" inputmode="numeric" maxlength="6" placeholder="Enter OTP" autocomplete="one-time-code" required>
                                            <button type="button" class="btn btn-chat rounded-pill px-3 text-nowrap" id="regSendOtpBtn">Send OTP</button>
                                        </div>
                                        <small class="d-block mb-2 text-muted" id="regOtpMessage"></small>

                                        <div class="form-group mb-2">
                                            <input type="date" class="form-control rounded-pill px-3" id="regBirthDate" name="birthDate" placeholder="Birth Date">
                                        </div>

                                        <div class="form-group mb-2">
                                            <input type="time" class="form-control rounded-pill px-3" id="regBirthTime" name="birthTime" placeholder="Birth Time">
                                        </div>

                                        <div class="form-group mb-2">
                                            <input type="text" class="form-control rounded-pill px-3" id="regBirthPlace" name="birthPlace" placeholder="Birth Place">
                                        </div>

                                        <div class="form-group mb-2">
                                            <input type="text" class="form-control rounded-pill px-3" id="regAddressLine1" name="addressLine1" placeholder="Address Line 1">
                                        </div>

                                        <div class="form-group mb-2">
                                            <input type="text" class="form-control rounded-pill px-3" id="regLocation" name="location" placeholder="Location">
                                        </div>

                                        <div class="form-group mb-2">
                                            <input type="text" class="form-control rounded-pill px-3" id="regPincode" name="pincode" placeholder="Pincode">
                                        </div>

                                        <div class="form-group mb-2">
                                            <label class="font-12 text-muted ml-2 mb-1 d-block">Gender</label>
                                            <select class="form-control rounded-pill px-3" id="regGender" name="gender">
                                                <option value="Male">Male</option>
                                                <option value="Female">Female</option>
                                                <option value="Other">Other</option>
                                            </select>
                                        </div>

                                        <div class="form-group mb-3">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="regHaveReferral">
                                                <label class="custom-control-label font-13" for="regHaveReferral">Have a referral code?</label>
                                            </div>
                                            <input type="text" class="form-control rounded-pill px-3 mt-2 d-none" id="regReferralCode" name="referral_code" placeholder="Enter Referral Code">
                                        </div>

                                        <span class="text-danger d-block text-center mb-2" id="signUpMessage"></span>

                                        <button type="submit" class="btn w-100 font-weight-bold rounded-pill text-uppercase py-2" id="btnSubmitSignUp" style="background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%); border: none; color: #fff;">
                                            SIGN UP
                                        </button>
                                    </form>

                                    <div class="text-center mt-3">
                                        <p class="font-13 mb-2">Already have an account? <a href="javascript:void(0)" id="showSignInFromReg" class="font-weight-bold text-danger">Login</a></p>
                                        <div class="d-flex align-items-center my-2">
                                            <hr class="flex-grow-1">
                                            <span class="px-2 text-muted font-12">or Continue with</span>
                                            <hr class="flex-grow-1">
                                        </div>
                                        <button class="btn btn-outline-secondary w-100 d-flex align-items-center justify-content-center rounded-pill py-2 googleSignUpBtn">
                                            <i class="fa-solid fa-envelope text-danger mr-2"></i>
                                            <span>Continue with Gmail</span>
                                        </button>
                                    </div>
                                </div>
                                </div>
                                <!-- OTP Input (Initially Hidden) -->
                                <div class="row">
                                    <div class="col-md-12 mb-4">
                                        <!--<div id="otpInputGroup" style="display: none;">-->
                                        <div id="otpInputGroup" class="d-none">
                                            <div class="col-md-12 text-center pb-2 pb-md-4">
                                                <h3 class="font-22 font-weight-bold">OTP Verification</h3>
                                            </div>
                                            <div class="otpheader pb-2 align-items-center">
                                                <!--Enter 6 digit code sent to Your Number.<a href="#" onclick="editMobile()" class="pl-1  font-14 text-danger">Edit</a>-->
                                                Enter 6 digit code sent to Your Number.<a href="#" onclick="editMobileNumber()" class="pl-1  font-14 text-danger">Edit</a>
                                            </div>
                                            <div class="form-group">
                                                <!--<input class="form-control" id="otp" name="otp" placeholder="Enter OTP" type="number">-->
                                                <input class="form-control" id="otpCode" name="otp" placeholder="Enter OTP" type="number">
                                            </div>
                                            <div class="form-group float-right">
                                                <button id="resendOtpBtn" class="btn btn-sm text-primary" onclick="startOtpTimer()">Resend OTP</button>
                                            </div>
                                            <span class="text-danger" id="otpLoginMessage"></span>

                                            <form method="post" action="{{ route('front.verifyOTL') }}"
                                                id="OtpLesslogin">
                                                @csrf
                                                <input type="hidden" name="otl_token" id="otl_token">
                                                <input id="veifycontactNo" name="contactNo" type="hidden"
                                                    value="" />
                                                <input id="countryCode" name="countryCode" type="hidden"
                                                    value="" />
                                                <input id="country" name="country" type="hidden"
                                                    value="" />
                                                <input id="name" name="name" type="hidden"
                                                    value="" />
                                            </form>

                                            <div class="form-group text-center">
                                                <div class="my-0 w-100">
                                                    <button class="font-weight-bold w-100 btn btn-chat ml-0" id="loaderVerifyLogin" type="button" style="display:none" disabled="">
                                                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                        Loading...
                                                    </button>

                                                    <!--<input type="submit" value="Submit" class="btn btn-chat font-weight-bold w-100 ml-0 mt-3" id="btnVerify" onclick="verifyOTP()">-->
                                                    <input type="button" value="Submit" id="verifyOtpBtn" class="btn btn-chat font-weight-bold w-100 ml-0 mt-3">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <p>Download Our App For Better Experience</p>
                                    <a href="{{$playstore->value}}" class="mt-2"><img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/google-play.png')}}" alt="google-play" class="mt-2 img-fluid" width="183" height="54" loading="lazy"></a>
                                    <a href="{{$appstore->value}}"><img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/app-store.png')}}" alt="google-play" class="img-fluid mt-2" width="183" height="54" loading="lazy"></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


<!-- Added by bhushan borse on 12, June 2025 -->
<script>
    $(document).ready(function() {

        $('#sendOtpBtn').click(function() {
            const mobile = $('#contactNo').val();
            const countryCode = $('#countryCode').val().trim().replace('+', '');
            const fullNumber = countryCode + mobile;
            $('#otpLoginMessage').text('');
            $('#mobileMessage').text('')
            $("#validOtp").val("");
            $("#otpCode").val("")


            if (mobile?.length <= 0) {
                $('#mobileMessage').text('Please Enter Your Mobile Number');
                return
            }

            console.log("mobile :: ", mobile)
            $.ajax({
                url: '{{ route("api.checkContactAndSendOTP") }}',
                method: 'POST',
                data: {
                    contactNo: mobile,
                    fromApp: "user",
                    countryCode: countryCode,
                    type: "login",
                    fromWeb: 1
                },
                success: function(res) {
                    console.log("ddd :: ", res)
                    makeAction(res.status == 200)
                    if (res.status == 200) {
                        $('#mobileMessage').text('');
                        $("#validOtp").val(res.otp)
                        $('#otpInputGroup').removeClass('d-none');
                        $('#sendOtpBtn').addClass('d-none');
                    } else {
                        $('#mobileMessage').text(res.message);
                        $("#validOtp").val("")
                        $('#otpInputGroup').addClass('d-none');
                        $('#sendOtpBtn').removeClass('d-none');
                    }
                },
                error: function(e) {
                    // $('#otpLoginMessage').text('Error occurred while sending OTP.');
                    console.log("mobile error :: ", mobile, e)
                    $('#mobileMessage').html(e?.responseJSON?.message);
                }
            });
        });
        $('#resendOtpBtn').click(function() {
            const mobile = $('#contactNo').val();
            const countryCode = $('#countryCode').val().trim().replace('+', '');
            const fullNumber = countryCode + mobile;
            $('#otpLoginMessage').text('');
            $('#mobileMessage').text('')
            $.ajax({
                url: '{{ route("api.resendOtp") }}',
                method: 'POST',
                data: {
                    contactNo: fullNumber,
                    fromWeb: 1,
                    purpose: 'web_login',
                },
                success: function(res) {
                    console.log("ddd :: ", res)
                    makeAction(res.status == 200)
                    if (res.status == 200) {
                        toastr.success('OTP resend successfully');
                        $('#mobileMessage').text('');
                        $('#otpInputGroup').removeClass('d-none');
                        $('#sendOtpBtn').addClass('d-none');
                    } else {
                        toastr.error(res.message);
                        $('#otpInputGroup').addClass('d-none');
                        $('#sendOtpBtn').removeClass('d-none');
                    }
                },
                error: function(e) {
                    toastr.error(e?.responseJSON?.message);
                }
            });
        });

        $('#verifyOtpBtn').click(function() {
            const mobile = $('#contactNo').val();
            const otpCode = $('#otpCode').val();
            const code = $('#validOtp').val();
            const countryCode = $('#countryCode').val().trim();

            if (otpCode?.length <= 0) {
                $("#otpLoginMessage").html("Enter OTP")
                return
            }


            // if (atob(code) != otpCode) {
            //     $("#otpLoginMessage").html("Invalid OTP")
            //     return
            // }

            $("#otpLoginMessage").html("")


            $.ajax({
                url: '{{ route("front.verifyOTL") }}',
                method: 'POST',
                data: {
                    contactNo: mobile,
                    otp: otpCode,
                    countryCode: countryCode,
                    country: '',
                    fromWeb: 1
                },
                success: function(res) {
                    console.log(" res :: ", res)
                    if (res.status == 200) {
                        location.reload();
                    } else {
                        $('#mobileMessage').text(res.message);
                        console.log("Invalid OTP.")
                    }
                },
                error: function() {
                    // $('#otpLoginMessage').text('Error verifying OTP.');
                    console.log("Error verifying OTP.")
                    $('#mobileMessage').html(e?.responseJSON?.message);
                }
            });
        });

    });

    function makeAction(action = false) {
        if (action) {
            $("#contactNo").attr("readonly", true)
            $("#contactNo").attr("disabled", true)
            $("#countryCode").attr("readonly", true)
            $("#countryCode").attr("disabled", true)
            $("#header-country-dropdown-container").css('background-color', '#e9ecef')
        }
        if (!action) {
            $("#contactNo").removeAttr("readonly");
            $("#contactNo").removeAttr("disabled");
            $("#countryCode").removeAttr("readonly");
            $("#countryCode").removeAttr("disabled");
            $("#header-country-dropdown-container").css('background-color', '')
        }
    }

    function editMobileNumber() {
        $("#validOtp").val("")
        $('#otpInputGroup').addClass('d-none');
        $('#sendOtpBtn').removeClass('d-none');
        makeAction(false)
    }
</script>
<!-- Added by bhushan borse on 12, June 2025 -->

<script>
    $(document).ready(function() {
        // Initialize Select2

        $('#countryCode').select2({
            dropdownAutoWidth: true,
            width: 'resolve',
            minimumResultsForSearch: 0
        });
    });
</script>


@if (authcheck())
<script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize OneSignal
        window.OneSignalDeferred = window.OneSignalDeferred || [];
        OneSignalDeferred.push(async function(OneSignal) {
            await OneSignal.init({
                appId: "{{ $OneSignalAppId->value }}",
            });
        });

        // Check and request notification permission using the browser API
        const checkNotificationPermission = async () => {
            const permission = Notification.permission;

            if (permission === 'default') {
                try {
                    const newPermission = await Notification.requestPermission();

                    if (newPermission === 'granted') {
                        const subscriptionId = OneSignal.User.PushSubscription.id;

                        if (subscriptionId) {
                            // Send the subscription ID to the server
                            $.ajax({
                                  url: '{{ route("front.storeSubscriptionId") }}',
                                type: 'POST',
                                data: {
                                    subscription_id_web: subscriptionId,
                                },
                                dataType: 'JSON',
                                success: function(response) {
                                    console.log('Subscription ID stored:', response);
                                },
                                error: function(err) {
                                    console.error('Error storing subscription ID:', err);
                                },
                            });
                        }
                    } else {
                        console.log('Permission not granted or blocked:', newPermission);
                    }
                } catch (error) {
                    console.error('Error requesting notification permission:', error);
                }
            } else if (permission === 'granted') {
                console.log('Notification permission already granted.');
            } else {
                console.log('Notification permission denied or blocked.');
            }
        };

        // Automatically check notification permission when the page loads
        checkNotificationPermission();
    });
</script>
@endif


<script src="https://www.gstatic.com/firebasejs/7.9.1/firebase-app.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.9.1/firebase-auth.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.9.1/firebase-firestore.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.9.1/firebase-storage.js"></script>



<script>
    var firebaseConfig = {
        apiKey: "{{ $apiKey->value }}",
        databaseURL: "{{ $databaseURL->value }}",
        authDomain: "{{ $authDomain->value }}",
        projectId: "{{ $projectId->value }}",
        storageBucket: "{{ $storageBucket->value }}",
        messagingSenderId: "{{ $messagingSenderId->value }}",
        appId: "{{ $appId->value }}",
        measurementId: "{{ $measurementId->value }}"
    };

    firebase.initializeApp(firebaseConfig);
</script>



<script>
    function logout() {
        $.ajax({
            url: "{{ route('front.logout') }}", // URL of your logout route
            type: 'GET',
            success: function(response) {

                toastr.success('Logged out successfully');

                setTimeout(function() {
                    window.location.reload();
                }, 2000);
            },
            error: function(xhr, status, error) {
                toastr.error(error);
            }
        });
    }
</script>

@if (authcheck())
<script>
    // Notification Cache & Processing State
    let processedNotifications = new Set();
    let allNotificationsMap = new Map();

    function escapeQuotes(str) {
        return (str + '').replace(/'/g, "\\'").replace(/"/g, '\\"');
    }

    function getValidId(...ids) {
        for (let i = 0; i < ids.length; i++) {
            let id = ids[i];
            if (id !== undefined && id !== null && id !== '' && id !== 'null' && id !== 'undefined' && id !== 0 && id !== '0') {
                return id;
            }
        }
        return '';
    }

    function setIds(chatId, astrologerId, astroName, notifTime) {
        let validChatId = getValidId(chatId);
        let validAstroId = getValidId(astrologerId);

        if (!validChatId && typeof allNotificationsMap !== 'undefined' && allNotificationsMap.size > 0) {
            allNotificationsMap.forEach(function(notif) {
                if (!validChatId) {
                    const isNotifChat = notif.notification_type == 3 || (notif.title || '').toLowerCase().includes('chat') || notif.chatStatus || notif.chatId || notif.chatRequestId;
                    if (isNotifChat) {
                        const cId = getValidId(notif.chatId, notif.chatRequestId);
                        if (cId) {
                            validChatId = cId;
                            if (!validAstroId) validAstroId = getValidId(notif.astrologerId);
                        }
                    }
                }
            });
        }

        if (document.getElementById('chatIdInput')) {
            document.getElementById('chatIdInput').value = validChatId;
        }
        if (document.getElementById('astrologerIdInput')) {
            document.getElementById('astrologerIdInput').value = validAstroId;
        }

        if (document.getElementById('modalAstroName')) {
            document.getElementById('modalAstroName').innerText = astroName || 'Astrologer Request';
        }
        if (document.getElementById('modalNotifTime')) {
            document.getElementById('modalNotifTime').innerText = notifTime || 'Just Now';
        }
    }

    function setCallIds(callId, astrologerId, call_type, astroName, notifTime) {
        let validCallId = getValidId(callId);
        let validAstroId = getValidId(astrologerId);
        let validCallType = (call_type && call_type !== 'null' && call_type !== 'undefined') ? call_type : '10';

        if (!validCallId && typeof allNotificationsMap !== 'undefined' && allNotificationsMap.size > 0) {
            allNotificationsMap.forEach(function(notif) {
                if (!validCallId) {
                    const isNotifCall = notif.notification_type == 4 || (notif.title || '').toLowerCase().includes('call') || notif.callStatus || notif.callId || notif.callRequestId;
                    if (isNotifCall) {
                        const cId = getValidId(notif.callId, notif.callRequestId);
                        if (cId) {
                            validCallId = cId;
                            if (!validAstroId) validAstroId = getValidId(notif.astrologerId);
                        }
                    }
                }
            });
        }

        if (document.getElementById('callIdInput')) {
            document.getElementById('callIdInput').value = validCallId;
        }
        if (document.getElementById('callAstrologerIdInput')) {
            document.getElementById('callAstrologerIdInput').value = validAstroId;
        }
        if (document.getElementById('calltypeInput')) {
            document.getElementById('calltypeInput').value = validCallType;
        }

        if (document.getElementById('modalCallAstroName')) {
            document.getElementById('modalCallAstroName').innerText = astroName || 'Astrologer Request';
        }
        if (document.getElementById('modalCallNotifTime')) {
            document.getElementById('modalCallNotifTime').innerText = notifTime || 'Just Now';
        }
    }

    function openChatFromDropdown(chatId, astrologerId, astroName, notifTime) {
        setIds(chatId, astrologerId, astroName, notifTime);
        $('#chatinfomodal').modal('show');
    }

    function openCallFromDropdown(callId, astrologerId, callType, astroName, notifTime) {
        setCallIds(callId, astrologerId, callType, astroName, notifTime);
        $('#callinfomodal').modal('show');
    }

    // Retrieve last processed ID from localStorage or set it to 0 if not present
    let lastProcessedId = parseInt(localStorage.getItem('lastProcessedId')) || 0;

    function renderNotificationsList() {
        const notificationDropdown = document.getElementById('notificationDropdown');
        const notificationCount = document.getElementById('notificationCount');
        if (!notificationDropdown || !notificationCount) return;

        let notificationContent = document.createElement('div');

        if (allNotificationsMap.size > 0) {
            const notificationList = document.createElement('ul');
            notificationList.id = 'notificationList';

            allNotificationsMap.forEach(notification => {
                const titleLower = (notification.title || '').toLowerCase();
                const notifType = notification.notification_type;

                const isCall = notifType == 4 || Boolean(notification.callId || notification.callRequestId) || (titleLower.includes('call') && !titleLower.includes('chat'));
                const isChat = !isCall && (notifType == 3 || Boolean(notification.chatId || notification.chatRequestId) || titleLower.includes('chat'));

                const isChatAccepted = isChat && (notification.chatStatus === 'Accepted' || notification.chatStatus === 'Confirmed' || notifType == 3);
                const isCallAccepted = isCall && (notification.callStatus === 'Accepted' || notification.callStatus === 'Confirmed' || notifType == 4);

                const validChatId = getValidId(notification.chatId, notification.chatRequestId);
                const validCallId = getValidId(notification.callId, notification.callRequestId);
                const astroName = notification.astrologerName || 'Astrologer Request';
                const notifTime = notification.created_at ? new Date(notification.created_at).toLocaleString() : (notification.created_at || 'Just Now');

                let displayTitle = notification.title || '';
                if (isChat) {
                    displayTitle = `Congrats, your chat request accepted by ${astroName}`;
                } else if (isCall) {
                    displayTitle = `Congrats, your audio call request accepted by ${astroName}`;
                }

                const listItem = document.createElement('li');
                listItem.className = 'd-lg-block' + (isChatAccepted || isCallAccepted ? ' bg-pink' : '');
                listItem.setAttribute('not-id', notification.id);

                let clickAction = '';
                if (isCall) {
                    clickAction = `onclick="openCallFromDropdown('${validCallId}', '${notification.astrologerId || ''}', '${notification.call_type || 10}', '${escapeQuotes(astroName)}', '${escapeQuotes(notifTime)}')" data-toggle="modal" data-target="#callinfomodal"`;
                } else {
                    clickAction = `onclick="openChatFromDropdown('${validChatId}', '${notification.astrologerId || ''}', '${escapeQuotes(astroName)}', '${escapeQuotes(notifTime)}')" data-toggle="modal" data-target="#chatinfomodal"`;
                }

                listItem.innerHTML = `
                    <div>
                        <a class="dropdown-item" ${clickAction} style="cursor: pointer;">
                            <span class="mr-2 accSet accSettingWeb">
                                <i class="fa-solid fa-bell"></i>
                            </span>
                            <span>${displayTitle}</span>
                        </a>
                    </div>
                `;

                notificationList.appendChild(listItem);

                // Auto-open modal on first arrival of accepted requests
                if ((isChatAccepted || isCallAccepted) && !processedNotifications.has(notification.id)) {
                    processedNotifications.add(notification.id);
                    if (isCallAccepted) {
                        setCallIds(validCallId, notification.astrologerId, notification.call_type, astroName, notifTime);
                        if (notification.call_method != 'exotel') {
                            $('#callinfomodal').modal('show');
                        }
                    } else if (isChatAccepted) {
                        setIds(validChatId, notification.astrologerId, astroName, notifTime);
                        $('#chatinfomodal').modal('show');
                    }
                }
            });

            notificationContent.appendChild(notificationList);

            // Add "Clear All" button
            const clearButton = document.createElement('button');
            clearButton.className = 'btn btn-link btn-sm text-danger text-center d-block w-100 mt-2';
            clearButton.innerText = 'Clear All';
            clearButton.onclick = function() {
                fetch("{{ route('api.deleteAllUserNotification', ['token' => $token]) }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                })
                .then(response => response.json())
                .then(data => {
                    toastr.success('Notifications Cleared Successfully');
                    allNotificationsMap.clear();
                    renderNotificationsList();
                })
                .catch(error => {
                    allNotificationsMap.clear();
                    renderNotificationsList();
                });
            };
            notificationContent.appendChild(clearButton);

            notificationCount.innerText = allNotificationsMap.size;
        } else {
            notificationContent.innerHTML = `
                <ul id="notificationList">
                    <li class="d-lg-block">
                        <span class="dropdown-item text-center">No Notification Yet</span>
                    </li>
                </ul>
            `;
            notificationCount.innerText = '0';
        }

        notificationDropdown.innerHTML = '';
        notificationDropdown.appendChild(notificationContent);
    }

    setInterval(function() {
        fetch("{{ route('api.getUserNotification', ['token' => $token]) }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
        })
        .then(response => response.json())
        .then(data => {
            if (data && data.recordList && data.recordList.length > 0) {
                data.recordList.forEach(notification => {
                    if (!allNotificationsMap.has(notification.id)) {
                        if (notification.id > lastProcessedId) {
                            playSound("{{ asset('public/sound/livechat-129007.mp3') }}");
                            localStorage.setItem('lastProcessedId', notification.id);
                            lastProcessedId = notification.id;
                        }
                        allNotificationsMap.set(notification.id, notification);
                    }
                });
                renderNotificationsList();
            }
        })
        .catch(error => console.error('Error fetching notifications:', error));
    }, 4000);
    @endif

    @if(authcheck())
    function playSound(url) {
        const audio = new Audio(url);
        audio.play();
    }

    $('#startchat').click(function(e) {
        e.preventDefault();
        var astrologerId = getValidId($("#astrologerIdInput").val());
        var chatId = getValidId($("#chatIdInput").val());

        // Automatic Fallback: If chatId is missing, retrieve latest chatId from cached notifications
        if (!chatId && typeof allNotificationsMap !== 'undefined' && allNotificationsMap.size > 0) {
            allNotificationsMap.forEach(function(notif) {
                if (!chatId) {
                    const isNotifChat = notif.notification_type == 3 || (notif.title || '').toLowerCase().includes('chat') || notif.chatStatus || notif.chatId || notif.chatRequestId;
                    if (isNotifChat) {
                        const cId = getValidId(notif.chatId, notif.chatRequestId);
                        if (cId) {
                            chatId = cId;
                            if (!astrologerId) astrologerId = getValidId(notif.astrologerId);
                        }
                    }
                }
            });
            if (chatId) {
                $("#chatIdInput").val(chatId);
                if (astrologerId) $("#astrologerIdInput").val(astrologerId);
            }
        }

        var formData = $('#chatForm').serialize();

        if (!chatId) {
            toastr.error('Chat ID is missing. Please select a notification and try again.');
            return;
        }

        $.ajax({
            url: "{{ route('api.acceptChatRequestFromCustomer', ['token' => $token]) }}",
            type: 'POST',
            data: formData,
            success: function(response) {
                toastr.success('Chat Started Successfully... Redirecting');
                window.location.href = "{{ route('front.chat') }}" + "?astrologerId=" + astrologerId + "&chatId=" + chatId;
            },
            error: function(xhr, status, error) {
                if (chatId && astrologerId) {
                    toastr.info('Opening chat room...');
                    window.location.href = "{{ route('front.chat') }}" + "?astrologerId=" + astrologerId + "&chatId=" + chatId;
                } else {
                    var res = xhr.responseJSON;
                    if (res && res.error && res.error.chatId) {
                        toastr.error(res.error.chatId[0]);
                    } else if (res && res.message) {
                        toastr.error(res.message);
                    } else {
                        toastr.error('Unable to start chat. Please try again.');
                    }
                }
            }
        });
    });

    // Reject Chat

    $('#rejectchat').click(function(e) {
        e.preventDefault();
        var formData = $('#chatForm').serialize();
        var astrologerId = $("#astrologerIdInput").val();

        $.ajax({
            url: "{{ route('api.rejectChatRequestFromCustomer', ['token' => $token]) }}",
            type: 'POST',
            data: formData,
            success: function(response) {
                toastr.success('Chat Rejected Successfully.');
                setTimeout(function() {
                    window.location.reload();
                }, 2000);
            },
            error: function(xhr, status, error) {
                toastr.error(xhr.responseText);
            }
        });
    });


    // Start Call

    $('#startcall').click(function(e) {
        e.preventDefault();
        var formData = $('#callForm').serialize();
        var astrologerId = $("#astrologerIdInput").val();
        var callId = $("#callIdInput").val();
        var call_type = $("#calltypeInput").val();


        $.ajax({
            url: "{{ route('api.acceptCallRequestFromCustomer', ['token' => $token]) }}",
            type: 'POST',
            data: formData,
            success: function(response) {
                toastr.success('Call Started Successfully..Wait');
                window.location.href = "{{ route('front.call') }}" + "?astrologerId=" +
                    astrologerId + "&callId=" + callId + "&call_type=" + call_type;
            },
            error: function(xhr, status, error) {
                toastr.error(xhr.responseText);
            }
        });
    });


    // Reject Call

    $('#rejectcall').click(function(e) {
        e.preventDefault();
        var formData = $('#callForm').serialize();
        var astrologerId = $("#astrologerIdInput").val();

        $.ajax({
            url: "{{ route('api.rejectCallRequestFromCustomer', ['token' => $token]) }}",
            type: 'POST',
            data: formData,
            success: function(response) {
                toastr.success('Call Rejected Successfully.');
                setTimeout(function() {
                    window.location.reload();
                }, 2000);
            },
            error: function(xhr, status, error) {
                toastr.error(xhr.responseText);
            }
        });
    });
    $('#clearNotifications').click(function(e) {
        e.preventDefault();
        $.ajax({
            url: "{{ route('api.deleteAllUserNotification', ['token' => $token]) }}",
            type: 'POST',
            success: function(response) {
                toastr.success('Notification Cleared Successfully');

            },
            error: function(xhr, status, error) {
                toastr.error(xhr.responseText);
            }
        });
    });
    @endif
</script>

<script>
    let countdownInterval;

    function startOtpTimer() {
        let countdown = 30;
        let $btn = $('#resendOtpBtn');
        $btn.prop('disabled', true).html(`Resend OTP in <span id="timer">${countdown}</span>s`);
        $btn.prop('disabled', true).removeClass('text-primary').addClass(`text-info`);

        clearInterval(countdownInterval); // clear previous
        countdownInterval = setInterval(function() {
            countdown--;
            $('#timer').text(countdown);
            if (countdown <= 0) {
                clearInterval(countdownInterval);
                $btn.prop('disabled', false).removeClass('text-info').addClass(`text-primary`).text('Resend OTP');
            }
        }, 1000);
    }
</script>
<script>
    var _googleLoginBtn = document.getElementById('googleLoginBtn');
    if (_googleLoginBtn) { _googleLoginBtn.addEventListener('click', async function() {
        const provider = new firebase.auth.GoogleAuthProvider();
        firebase.auth().signInWithPopup(provider)
            .then(async (result) => {
                const idToken = await result.user.getIdToken();

                // Send token to backend
                console.log(" response 1539 :: ", result.user)

                $.ajax({
                    url: '{{ route("front.verifyOTL") }}',
                    method: 'POST',
                    data: {
                        fromWeb: 1,
                        isGoogleLogin: 1,
                        idToken: idToken, // verified on the server (Phase 2A)
                        name: result.user?.displayName
                    },
                    success: function(res) {
                        console.log(" res :: ", res)
                        if (res.status == 200) {
                            location.reload();
                        } else {
                            alert("Login failed: " + res.message);
                        }
                    },
                    error: function(xhr) {
                        var msg = xhr?.responseJSON?.message || "Google login failed";
                        alert("Login failed: " + msg);
                    }
                });
            })
            .catch((error) => {
                console.error("Firebase login error:", error);
            });
    });
    } // end if (_googleLoginBtn)

    // Handle Google Sign Up button click
    $(document).on('click', '.googleSignUpBtn', function(e) {
        e.preventDefault();
        if (_googleLoginBtn) {
            _googleLoginBtn.click();
        }
    });

    // Handle Registration / Login Tab Switcher
    $(document).ready(function() {
        $('#showRegisterTab').click(function(e) {
            e.preventDefault();
            $('#LoginRegisterWithOTP').addClass('d-none').removeClass('active');
            $('#registerFormTab').removeClass('d-none').addClass('active');
        });

        $('#showSignInFromReg').click(function(e) {
            e.preventDefault();
            $('#registerFormTab').addClass('d-none').removeClass('active');
            $('#LoginRegisterWithOTP').removeClass('d-none').addClass('active');
        });

        // Toggle Referral Code Input
        $('#regHaveReferral').change(function() {
            if ($(this).is(':checked')) {
                $('#regReferralCode').removeClass('d-none').focus();
            } else {
                $('#regReferralCode').addClass('d-none').val('');
            }
        });

        // Toggle Password Visibility
        $('#toggleRegPassword').click(function() {
            var $pwd = $('#regPassword');
            if ($pwd.attr('type') === 'password') {
                $pwd.attr('type', 'text');
                $(this).removeClass('fa-eye-slash').addClass('fa-eye');
            } else {
                $pwd.attr('type', 'password');
                $(this).removeClass('fa-eye').addClass('fa-eye-slash');
            }
        });

        // Profile Image Preview
        $('#regProfileInput').change(function() {
            if (this.files && this.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    $('#regProfilePreview').attr('src', e.target.result);
                }
                reader.readAsDataURL(this.files[0]);
            }
        });

        // AJAX Registration Form Submit
        // Phase 2A: send a signup OTP (purpose web_signup); it is verified on the server at submit.
        $('#regSendOtpBtn').click(function() {
            var mobile = $('#regContactNo').val();
            var countryCode = ($('#regCountryCode').val() || '+91').trim().replace('+', '');
            var $btn = $(this);
            $('#regOtpMessage').text('');
            if (!mobile || mobile.length < 10) {
                $('#regOtpMessage').text('Please enter your 10-digit mobile number first.');
                return;
            }
            $btn.prop('disabled', true);
            $.ajax({
                url: '{{ route("api.checkContactAndSendOTP") }}',
                method: 'POST',
                data: { contactNo: mobile, fromApp: 'user', type: 'register', countryCode: countryCode, fromWeb: 1 },
                success: function(res) {
                    if (res.status == 200) {
                        $('#regOtpMessage').text('OTP sent to your mobile number.');
                        var wait = 30;
                        $btn.text('Resend in ' + wait + 's');
                        var t = setInterval(function() {
                            wait--;
                            if (wait <= 0) { clearInterval(t); $btn.prop('disabled', false).text('Resend OTP'); }
                            else { $btn.text('Resend in ' + wait + 's'); }
                        }, 1000);
                    } else {
                        $btn.prop('disabled', false);
                        $('#regOtpMessage').text(res.message || 'Could not send OTP.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false);
                    $('#regOtpMessage').text(xhr.responseJSON?.message || 'Could not send OTP. Please try again.');
                }
            });
        });

        $('#userSignUpForm').submit(function(e) {
            e.preventDefault();
            $('#signUpMessage').text('');
            var formData = new FormData(this);
            $('#btnSubmitSignUp').prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> Registering...');

            $.ajax({
                url: '{{ route("front.userSignUp") }}',
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function(res) {
                    $('#btnSubmitSignUp').prop('disabled', false).text('SIGN UP');
                    if (res.status == 200) {
                        location.reload();
                    } else {
                        $('#signUpMessage').text(res.message || 'Registration failed');
                    }
                },
                error: function(xhr) {
                    $('#btnSubmitSignUp').prop('disabled', false).text('SIGN UP');
                    var msg = xhr.responseJSON?.message || 'Registration failed. Please try again.';
                    $('#signUpMessage').text(msg);
                }
            });
        });
    });

    // ====== MOBILE NAVBAR DROPDOWN - DEFINITIVE FIX v4 ======
    // Root causes identified:
    //  1. Bootstrap's element-level handler (_addEventListeners) fires BEFORE jQuery delegation
    //  2. href="#" causes hash navigation which collapses the navbar
    //  3. data-toggle="dropdown" causes Bootstrap to intercept clicks
    // Solution:
    //  - Remove data-toggle + change href on mobile (prevents Bootstrap entirely)
    //  - Direct capture-phase addEventListener on each toggle element
    //  - stopImmediatePropagation() kills ALL other handlers
    //  - style.display directly (no CSS class conflicts possible)
    $(function () {

        function isMobile() { return window.innerWidth < 992; }
        var navbarNav = document.getElementById('navbarNav');
        if (!navbarNav) return;

        // Store original attributes to restore on desktop resize
        var toggleData = [];

        navbarNav.querySelectorAll('.dropdown-toggle').forEach(function (toggle) {
            var parentLi = toggle.closest('.nav-item');
            var menu = parentLi ? parentLi.querySelector('.dropdown-menu') : null;

            // Save original values
            toggleData.push({
                el: toggle,
                parentLi: parentLi,
                menu: menu,
                origDataToggle: toggle.getAttribute('data-toggle'),
                origHref: toggle.getAttribute('href')
            });

            // Direct capture-phase handler - fires BEFORE any bubble handlers including Bootstrap
            toggle.addEventListener('click', function (e) {
                if (!isMobile()) return; // desktop: let Bootstrap handle

                // Remove Bootstrap trigger attributes NOW (prevents Bootstrap even if our stop fails)
                toggle.removeAttribute('data-toggle');
                toggle.removeAttribute('data-bs-toggle');
                if (toggle.getAttribute('href') === '#') {
                    toggle.setAttribute('href', 'javascript:void(0)');
                }

                e.preventDefault();
                e.stopImmediatePropagation(); // Stops ALL other handlers (Bootstrap included)

                if (!menu) return;

                var isOpen = menu.style.display === 'block';

                // Close all sub-menus
                navbarNav.querySelectorAll('.dropdown-menu').forEach(function (m) {
                    m.style.display = 'none'; // direct inline style
                });
                navbarNav.querySelectorAll('.nav-item.dropdown').forEach(function (li) {
                    li.classList.remove('mobile-dropdown-open');
                });

                // Open this one if it was closed
                if (!isOpen) {
                    menu.style.display = 'block'; // direct inline style
                    if (parentLi) parentLi.classList.add('mobile-dropdown-open');
                }

            }, true); // true = capture phase - fires FIRST before Bootstrap's bubble handlers
        });

        // On resize: restore original attributes on desktop
        window.addEventListener('resize', function () {
            if (!isMobile()) {
                toggleData.forEach(function (d) {
                    if (d.origDataToggle) d.el.setAttribute('data-toggle', d.origDataToggle);
                    if (d.origHref) d.el.setAttribute('href', d.origHref);
                    // Close any open mobile menus
                    if (d.menu) d.menu.style.display = '';
                    if (d.parentLi) d.parentLi.classList.remove('mobile-dropdown-open');
                });
            } else {
                // Re-disable Bootstrap's handling on mobile
                toggleData.forEach(function (d) {
                    d.el.removeAttribute('data-toggle');
                    d.el.removeAttribute('data-bs-toggle');
                    if (d.el.getAttribute('href') === '#') {
                        d.el.setAttribute('href', 'javascript:void(0)');
                    }
                });
            }
        });

        // On navbar hide (hamburger clicked to close), clear all open sub-menus
        navbarNav.addEventListener('hidden.bs.collapse', function () {
            navbarNav.querySelectorAll('.dropdown-menu').forEach(function (m) { m.style.display = 'none'; });
            navbarNav.querySelectorAll('.nav-item.dropdown').forEach(function (li) { li.classList.remove('mobile-dropdown-open'); });
        });

        // Run attribute removal immediately on mobile load
        if (isMobile()) {
            toggleData.forEach(function (d) {
                d.el.removeAttribute('data-toggle');
                d.el.removeAttribute('data-bs-toggle');
                if (d.el.getAttribute('href') === '#') {
                    d.el.setAttribute('href', 'javascript:void(0)');
                }
            });
        }

    });
</script>