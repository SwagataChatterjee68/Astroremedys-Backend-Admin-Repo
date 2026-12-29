<!DOCTYPE html>
<html lang="en">

<head>
    @php
    $logo = DB::table('systemflag')->where('name', 'AdminLogo')->select('value')->first();
    @endphp


    @php
    use Illuminate\Support\Facades\Artisan;
    use App\Models\AdminModel\SystemFlag;

    $currency = SystemFlag::where('name', 'walletType')->first();
    $coinIcon = SystemFlag::where('name', 'coinIcon')->value('value');
    $walletIcon = SystemFlag::where('name', 'wallet')->value('value');
    @endphp



    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    @section('seo_meta')
    <meta
        content="Ask an online {{$professionTitle}} and get instant consultation on top Astrology portal. Accurate astrology predictions and solutions by India's best {{$professionTitle}}s' team."
        name="description" />
    <meta property="Keywords" content="" />

    <meta name="twitter:card" content="summary" />
    <meta name="twitter:site" content="" />
    <meta name="twitter:description"
        content="Ask an online {{$professionTitle}} and get instant consultation on top Astrology portal. Accurate astrology predictions and solutions by India's best {{$professionTitle}}s' team." />
    <meta name="twitter:title" content="Online Astrology Consultation, Ask an {{ucfirst($professionTitle)}} - {{ucfirst($appname)}}" />
    <meta name="twitter:image" content="/public/storage/images/AdminLogo1707194841.png" />

    <meta property="og:type" content="website" />
    <meta property="og:title" content="Online Astrology Consultation, Ask an {{ucfirst($professionTitle)}} - {{ucfirst($appname)}}" />
    <meta property="og:description"
        content="Ask an online {{$professionTitle}} and get instant consultation on top Astrology portal. Accurate astrology predictions and solutions by India's best {{$professionTitle}}s' team." />
    <meta property="og:image" content="/public/storage/images/AdminLogo1707194841.png" />
    <meta property="og:url" content="index.html" />
    <meta property="og:site_name" content="{{ucfirst($appname)}}" />

    <title>Online Astrology Consultation, Ask an {{ucfirst($professionTitle)}} - {{ucfirst($appname)}}</title>
    <link href="index.html" rel="canonical" />
    @show
    <meta name="csrf-token" content="{{ csrf_token() }}">


    @if(!empty($logo) && !empty($logo->value))
        <link rel="icon" type="image/png" href="{{ asset($logo->value) }}" />
        <link rel="icon" href="{{ asset($logo->value) }}" />
        <link rel="shortcut icon" href="{{ asset($logo->value) }}" />
        <link rel="apple-touch-icon" href="{{ asset($logo->value) }}" />
    @endif

    <link rel="preconnect" as="font"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/fonts/fontawesome-webfont.woff2?v=4.7.0"
        type="font/woff2" crossorigin />

    <link rel="stylesheet" href="{{ asset('public/frontend/css/newcss.css') }}?v={{ substr((string) @md5_file(base_path('public/frontend/css/newcss.css')), 0, 10) }}">

    <link rel="stylesheet" href="{{ asset('public/frontend/css/app.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/frontend/css/app.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
        integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />


    <link href="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/css/font/stylesheet.css') }}"
        rel="stylesheet" />




    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/fontawesome.min.css" />
    </noscript>

    <link rel="stylesheet"
        href="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/css/carousel/owl.carousel.min.css') }}">
    <link rel="stylesheet"
        href="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/css/carousel/owl.carousel.css') }}">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />


    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.min.css"
        integrity="sha512-OWGg8FcHstyYFwtjfkiCoYHW2hG3PDWwdtczPAPUcETobBJOVCouKig8rqED0NMLcT9GtE4jw6IT1CSrwY87uw=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <script src="{{ asset('public/build/assets/jquery.min.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <link rel="preload" href="https://translate.google.com/translate_a/element.js?cb=googleTranslateInit" as="script">
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <style>
        :root {
            --theme-base: #FFF8CC !important;
            --site-bg: #FFF8CC !important;
            --card-bg: #FFFDF0 !important;
            --light-cream: #FFFDF0 !important;
            --cream-border: #F7E580 !important;
            --primary-color: #FBC02D !important;
            --secondary-color: #FFA000 !important;
            --accent-orange: #FBC02D !important;
        }

        body,
        html,
        main,
        #main-content,
        .wrapper,
        .header,
        header,
        nav.navbar,
        .astro-report-wrapper,
        .activity-page-wrapper,
        .kundali-page-wrapper,
        .chat-page-wrapper,
        .call-page-wrapper,
        .shop-page-wrapper,
        .blog-page-wrapper,
        .education-page-wrapper,
        .kundli-report-wrapper,
        .bg-white,
        .bg-white-wrapper,
        .bg-light,
        .bg-cream,
        .bg-gray,
        .bg-theme {
            background-color: #FFF8CC !important;
        }

        /* Light Cream (#FFFDF0) styling for ALL Cards across the entire customer site */
        .card,
        .psychic-card,
        .astrologer-card,
        .expert-card,
        .expert-card-item,
        .kundli-report-card,
        .product-card,
        .category-card,
        .service-card,
        .puja-card,
        .blog-card,
        .activity-card,
        .pdf-reports-section,
        .edu-report-card,
        .horoscope-card,
        .info-content-card,
        .info-card,
        .white-box,
        .box,
        .content-card,
        .scard,
        .astronew-box,
        .modern-table-card,
        .my-account-card,
        .user-info-card,
        .profile-card,
        .saved-kundali-item,
        .modal-content,
        .modal-body,
        .modal-footer,
        .modal-header,
        .dropdown-menu,
        .dropdown-item,
        .custom-profile-dropdown,
        .premium-dropdown {
            background-color: #FFFDF0 !important;
            border-color: #F7E580 !important;
        }

        /* Ensure card grid containers, item wrappers & layout rows are transparent */
        .kundli-card-grid,
        .kundli-card-item,
        .products-grid,
        .pujalist-grid,
        .card-grid,
        .card-wrapper,
        .card-container,
        .grid-container {
            background: transparent !important;
            background-color: transparent !important;
            border: none !important;
            box-shadow: none !important;
        }

        /* Pure Light Cream (#FFFDF0) styling for ALL forms, input fields, selects, textareas, date/time pickers & form containers */
        form,
        .form-card,
        .kundali-form-card,
        .person-details-box,
        .kundli-card,
        .kundli-card-body,
        .form-group,
        .form-control,
        .form-select,
        input,
        select,
        textarea,
        input[type="text"],
        input[type="date"],
        input[type="time"],
        input[type="number"],
        input[type="email"],
        input[type="password"],
        .select2-container--default .select2-selection--single,
        .select2-dropdown,
        .inputform,
        .country-dropdown-container,
        #intakeForm,
        .search-box input,
        .consultation-search-box,
        .kundli-search-box,
        .product-search-input,
        .blog-search-box {
            background-color: #FFFDF0 !important;
            border-color: #F7E580 !important;
        }

        /* Bold fonts for all form fields, labels & inputs */
        form label,
        form input,
        form select,
        form textarea,
        .form-control,
        .form-select,
        .form-group label,
        .modal-content label,
        .modal-content input,
        .modal-content select,
        .modal-content textarea,
        .profile-form label,
        .profile-form input,
        .profile-form select,
        .profile-card label,
        .profile-card input,
        .profile-card select,
        .my-account label,
        .my-account input,
        .my-account select {
            font-weight: 700 !important;
            color: #1a1a1a !important;
        }

        .form-control:focus,
        input:focus,
        select:focus,
        textarea:focus {
            background-color: #FFFDE6 !important;
            border-color: #FBC02D !important;
            box-shadow: 0 0 0 0.2rem rgba(251, 192, 45, 0.25) !important;
        }

        body.Is-Offer {
            top: 0px !important;
        }

        /* EVERY SINGLE BUTTON, Action Link & Header Bar gets Golden Yellow Linear Gradient (Matching Chat To Astrologer Button) */
        .btn,
        button,
        input[type="submit"],
        input[type="button"],
        .btn-primary,
        .btn-secondary,
        .btn-success,
        .btn-warning,
        .btn-danger,
        .btn-info,
        .btn-light,
        .btn-dark,
        .btn-chat-astro,
        .enhanced-header-btn,
        .detailed-btn,
        .enhanced-buy-btn,
        .btn-buy,
        .btn-select-puja,
        .btn-book-now,
        .btn-book,
        .btn-select,
        .btn-buy-now,
        .btn-view-details,
        .pill-tab-btn.active,
        .daybox.high,
        .btn-chat,
        .btn-call,
        .btn-report,
        .btn-load-more,
        .kundli-card-btn,
        .open-report-modal-btn,
        .must-try-badge,
        .custom-badge,
        .bg-orange,
        .btn-orange,
        .bg-primary,
        .btn-pill,
        .pill-btn,
        .cta-btn,
        .action-btn,
        .profile-btn,
        .wallet-btn,
        .recharge-btn,
        .btn-update-profile,
        .btn-add-money-modern,
        .account-card-header,
        .submit-btn,
        .search-btn,
        .btn-get-report,
        .form-header-badge,
        .kundli-card-header,
        .btn-submit-kundali,
        .pujalist-header-bar,
        .consultation-header-bar,
        .consultation-hero-banner,
        .reiki-header-bar,
        .service-header-bar,
        .category-header-bar,
        .modern-table-card table thead,
        .modern-table-card table thead th,
        .table thead,
        .table thead tr,
        .table thead th,
        .modal-header,
        #autoModal .modal-header,
        #intake .modal-header,
        #callintake .modal-header,
        #chatintake .modal-header,
        #callintakeBtn,
        #chatintakeBtn,
        #intakeBtn,
        #callloaderintakeBtn,
        .btn-start-call,
        .enhanced-gold-btn {
            background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
            color: #000000 !important;
            font-weight: 800 !important;
            border: none !important;
            box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
        }

        /* Hide Video Call button and its offline status */
        .btn-video-call,
        .responsiveVideoBtn,
        #video-call-btn {
            display: none !important;
        }

        /* Fully Responsive Modern Card Layout */
        body #expert-list,
        body .expert-list {
            display: grid !important;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)) !important;
            gap: 20px !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
        }

        @media (max-width: 767.98px) {
            body #expert-list,
            body .expert-list {
                grid-template-columns: 1fr !important;
                gap: 16px !important;
            }
        }

        body #expert-list .psychic-card,
        body .psychic-card {
            background: #FFFDF0 !important;
            border-radius: 20px !important;
            border: 1.5px solid #F7E580 !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04) !important;
            padding: 16px !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            overflow: hidden !important;
            transition: all 0.3s ease !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
        }

        body #expert-list .psychic-card:hover,
        body .psychic-card:hover {
            transform: translateY(-3px) !important;
            box-shadow: 0 8px 24px rgba(251, 192, 45, 0.2) !important;
            border-color: #FBC02D !important;
        }

        body #expert-list .psychic-card ul,
        body .psychic-card ul {
            display: flex !important;
            flex-direction: row !important;
            align-items: flex-start !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            margin-bottom: 0 !important;
            list-style: none !important;
            padding: 0 !important;
        }

        body #expert-list .psychic-card ul li.w-100,
        body .psychic-card ul li.w-100 {
            flex: 1 1 auto !important;
            min-width: 0 !important;
            max-width: 100% !important;
            overflow: hidden !important;
        }

        body #expert-list .psychic-card ul li.w-100 span,
        body .psychic-card ul li.w-100 span {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            display: block !important;
            max-width: 100% !important;
        }

        /* Action Row inside Psychic Card */
        body #expert-list .psychic-card .row,
        body .psychic-card .row {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            justify-content: space-between !important;
            margin: 12px 0 0 0 !important;
            padding: 10px 0 0 0 !important;
            border-top: 1px dashed #F7E580 !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        body #expert-list .psychic-card .psy-review-section,
        body .psychic-card .psy-review-section {
            flex: 1 1 auto !important;
            min-width: 100px !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        body #expert-list .psychic-card .responsiveCallBtn,
        body #expert-list .psychic-card .responsiveChatBtn,
        body #expert-list .psychic-card .responsiveReportBtn,
        body .responsiveCallBtn,
        body .responsiveChatBtn,
        body .responsiveReportBtn {
            flex: 0 0 auto !important;
            display: inline-flex !important;
            align-items: center !important;
            margin: 2px 0 2px 6px !important;
            padding: 0 !important;
            width: auto !important;
            max-width: none !important;
        }

        body #expert-list .psychic-card .btn-call,
        body #expert-list .psychic-card .btn-chat,
        body #expert-list .psychic-card .btn-report,
        body .psychic-card .btn-call,
        body .psychic-card .btn-chat,
        body .psychic-card .btn-report,
        body .btn-call,
        body .btn-report {
            background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
            color: #000000 !important;
            font-weight: 700 !important;
            font-size: 12px !important;
            border-radius: 20px !important;
            padding: 6px 14px !important;
            min-width: 68px !important;
            height: 32px !important;
            box-shadow: 0 2px 8px rgba(251, 192, 45, 0.3) !important;
            border: none !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-decoration: none !important;
            white-space: nowrap !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
        }

        body #expert-list .psychic-card .btn-call:hover,
        body #expert-list .psychic-card .btn-chat:hover,
        body #expert-list .psychic-card .btn-report:hover,
        body .psychic-card .btn-report:hover,
        body .btn-call:hover,
        body .btn-report:hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 4px 12px rgba(255, 160, 0, 0.4) !important;
            color: #000000 !important;
        }

        body #expert-list .psychic-card .responsiveReportBtn,
        body .psychic-card .responsiveReportBtn,
        body .responsiveReportBtn {
            position: static !important;
            right: auto !important;
            top: auto !important;
            left: auto !important;
            bottom: auto !important;
            float: none !important;
            width: auto !important;
            max-width: none !important;
            flex: 0 0 auto !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: flex-end !important;
        }

        body #expert-list .psychic-card .btn-report,
        body .psychic-card .btn-report,
        body .btn-report,
        .btn-report {
            background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
            color: #000000 !important;
            font-weight: 700 !important;
            font-size: 12.5px !important;
            border-radius: 20px !important;
            padding: 6px 18px !important;
            width: auto !important;
            min-width: auto !important;
            max-width: none !important;
            height: 32px !important;
            box-shadow: 0 2px 8px rgba(251, 192, 45, 0.3) !important;
            border: none !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-decoration: none !important;
            white-space: nowrap !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
            gap: 6px !important;
            box-sizing: border-box !important;
            position: relative !important;
        }

        body #expert-list .psychic-card .btn-report i,
        body .psychic-card .btn-report i,
        body .btn-report i,
        .btn-report i {
            font-size: 13px !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1 !important;
            position: static !important;
        }

        /* Top Navbar Mobile Polish */
        @media (max-width: 767.98px) {
            .top-navbar {
                padding: 6px 0 !important;
                max-width: 100vw !important;
                overflow: hidden !important;
            }

            .top-navbar .container {
                padding-left: 8px !important;
                padding-right: 8px !important;
                max-width: 100% !important;
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                flex-wrap: nowrap !important;
            }

            .top-navbar .navbar-toggler {
                padding: 4px 6px !important;
                font-size: 14px !important;
                margin-right: 4px !important;
                border: 1px solid #F7E580 !important;
                border-radius: 8px !important;
                background: #FFFDF0 !important;
            }

            .top-navbar .top-logo-img {
                width: 34px !important;
                height: 34px !important;
                min-width: 34px !important;
            }

            .top-navbar .astroway-logo-text {
                font-size: 16px !important;
                line-height: 1.1 !important;
            }

            .header-action-group {
                display: flex !important;
                align-items: center !important;
                gap: 4px !important;
                flex-shrink: 0 !important;
            }

            .header-action-btn,
            .profile-trigger-btn,
            .notification-action-btn {
                width: 34px !important;
                height: 34px !important;
                min-width: 34px !important;
                border-radius: 50% !important;
                background: #FFFDF0 !important;
                border: 1.5px solid #F7E580 !important;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05) !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                padding: 0 !important;
            }

            .profile-avatar-icon {
                width: 28px !important;
                height: 28px !important;
                border-radius: 50% !important;
            }

            #google_translate_button {
                max-width: 80px !important;
            }

            #google_translate_button select {
                font-size: 11px !important;
                height: 30px !important;
                padding: 2px 4px !important;
                border-radius: 8px !important;
                border: 1px solid #F7E580 !important;
            }
        }

        .modal-header .modal-title,
        .modal-header h1,
        .modal-header h2,
        .modal-header h3,
        .modal-header h4,
        .modal-header h5,
        .modal-header .intake-modal-title,
        .btn *,
        button *,
        .detailed-btn *,
        .enhanced-buy-btn *,
        .btn-chat-astro *,
        .enhanced-header-btn *,
        .kundli-card-btn *,
        .btn-select-puja *,
        .btn-book-now *,
        .pill-tab-btn.active *,
        .pujalist-header-bar *,
        .consultation-header-bar *,
        .consultation-hero-banner *,
        .modern-table-card table thead *,
        .table thead *,
        .modal-header *,
        a.btn * {
            color: #000000 !important;
            font-weight: 800 !important;
        }

        /* Global Logo Icon Transparency Rule (removes white background square) */
        .modal-astro-icon,
        .navbar-brand img,
        .header-logo img,
        .footer-logo img,
        img[src*="logo"],
        img[src*="AdminLogo"],
        img[src*="astroremedys_app_logo"] {
            background: transparent !important;
            background-color: transparent !important;
            mix-blend-mode: multiply !important;
            border-radius: 50% !important;
            object-fit: contain !important;
        }

        /* Modal Close Button & Radio Options */
        .modal-header #closeModalBtn,
        .modal-header .close,
        .modal-header .btn-close {
            background: rgba(0,0,0,0.12) !important;
            border: 1.5px solid rgba(0,0,0,0.25) !important;
            color: #000000 !important;
            font-weight: 800 !important;
            border-radius: 20px !important;
            padding: 5px 16px !important;
            opacity: 1 !important;
        }

        .call-option-label.active,
        .call-option-label:has(input:checked) {
            background: #FFFDE6 !important;
            border-color: #FBC02D !important;
            color: #000000 !important;
            font-weight: 800 !important;
        }

        .call-option-label i {
            color: #d78b00 !important;
        }

        .scard-divider,
        .service-card-divider,
        .puja-card-divider {
            background: linear-gradient(90deg, #FBC02D, #FFA000) !important;
        }

        /* Button Hover State */
        .btn:hover,
        button:hover,
        input[type="submit"]:hover,
        input[type="button"]:hover,
        .btn-primary:hover,
        .btn-secondary:hover,
        .btn-success:hover,
        .btn-warning:hover,
        .btn-danger:hover,
        .btn-info:hover,
        .btn-chat:hover,
        .btn-call:hover,
        .btn-report:hover,
        .btn-load-more:hover,
        .kundli-card-btn:hover,
        .open-report-modal-btn:hover,
        .enhanced-header-btn:hover,
        .btn-chat-astro:hover,
        .profile-btn:hover,
        .wallet-btn:hover,
        .recharge-btn:hover,
        .submit-btn:hover,
        .btn-submit-kundali:hover,
        .btn-select-puja:hover,
        .btn-book-now:hover,
        a.btn:hover,
        button.btn:hover,
        [role="button"].btn:hover {
            background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
            color: #000000 !important;
            font-weight: 700 !important;
            box-shadow: 0 8px 20px rgba(255, 160, 0, 0.45) !important;
        }

        /* Card, Dropdown, List Item & Row Hover State -> Soft Light Cream (#FFFDF0) */
        .card:hover,
        .psychic-card:hover,
        .kundli-report-card:hover,
        .product-card:hover,
        .astrologer-card:hover,
        .category-card:hover,
        .service-card:hover,
        .puja-card:hover,
        .blog-card:hover,
        .dropdown-item:hover,
        .custom-option:hover,
        .list-group-item:hover,
        .table tbody tr:hover,
        .pac-item:hover {
            color: #000000 !important;
            background-color: #FFFDF0 !important;
            border-color: #F7E580 !important;
        }

        .astroway-breadcrumb,
        .bg-red.astroway-breadcrumb,
        .bg-red,
        .expert-search-section,
        .kundli-mobile-header {
            background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
            color: #000000 !important;
        }

        .astroway-breadcrumb,
        .astroway-breadcrumb a,
        .astroway-breadcrumb span,
        .astroway-breadcrumb i,
        .kundli-mobile-header h2 {
            color: #000000 !important;
            font-weight: 700 !important;
        }

        .btn-chat-astro img,
        .enhanced-header-btn img {
            filter: brightness(0) !important;
        }

        .btn-chat-astro i,
        .enhanced-header-btn i,
        .btn i {
            color: #000000 !important;
        }

        .text-orange,
        .text-primary,
        .color-red,
        .color-orange,
        .exprt-price,
        .search-box .search-btn {
            color: #d78b00 !important;
        }

        .astroway-breadcrumb .breadcrumbtext {
            font-weight: 700 !important;
            font-size: 15px !important;
        }

        /* Global Status Badge Clean Pill Fix */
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

        /* Global Form Control & Select Alignment & Height Fix */
        .form-control {
            height: 48px !important;
            min-height: 48px !important;
            padding: 8px 18px !important;
            font-size: 0.92rem !important;
            line-height: 1.5 !important;
            box-sizing: border-box !important;
            vertical-align: middle !important;
        }

        select.form-control {
            height: 48px !important;
            min-height: 48px !important;
            padding-top: 10px !important;
            padding-bottom: 10px !important;
            padding-left: 16px !important;
            padding-right: 32px !important;
            line-height: 24px !important;
        }

        .select2-container--default .select2-selection--single {
            height: 48px !important;
            min-height: 48px !important;
            border-radius: 30px !important;
            border: 1.5px solid #cbd5e1 !important;
            display: flex !important;
            align-items: center !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 46px !important;
            padding-left: 18px !important;
            padding-right: 30px !important;
            color: #0f172a !important;
            font-size: 0.92rem !important;
        }

        textarea.form-control {
            height: auto !important;
            min-height: 80px !important;
        }

        /* Universal Overriding Fix for Country Dropdown & Mobile Input Container */
        .country-dropdown-container,
        #callintake .country-dropdown-container,
        #intake .country-dropdown-container,
        #chatintake .country-dropdown-container,
        #reportintake .country-dropdown-container {
            display: flex !important;
            align-items: center !important;
            width: 100% !important;
            height: 44px !important;
            min-height: 44px !important;
            max-height: 44px !important;
            border-radius: 22px !important;
            border: 1px solid #cbd5e1 !important;
            background-color: #ffffff !important;
            overflow: hidden !important;
            box-sizing: border-box !important;
            padding: 0 !important;
            margin: 0 !important;
            position: relative !important;
        }

        .country-dropdown-container:focus-within,
        #callintake .country-dropdown-container:focus-within,
        #intake .country-dropdown-container:focus-within {
            border-color: #FFA000 !important;
            box-shadow: 0 0 0 3px rgba(255, 160, 0, 0.22) !important;
        }

        .country-dropdown-container select,
        .country-dropdown-container select.form-control,
        .country-dropdown-container .select2-container,
        #callintake .country-dropdown-container .form-control,
        #intake .country-dropdown-container .form-control,
        #callintake .country-dropdown-container select,
        #intake .country-dropdown-container select {
            width: 110px !important;
            min-width: 110px !important;
            max-width: 115px !important;
            height: 42px !important;
            min-height: 42px !important;
            max-height: 42px !important;
            border: none !important;
            border-right: 1px solid #cbd5e1 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            outline: none !important;
            margin: 0 !important;
            padding: 0 !important;
            flex-shrink: 0 !important;
        }

        .country-dropdown-container .select2-container--default .select2-selection--single,
        #callintake .country-dropdown-container .select2-container--default .select2-selection--single,
        #intake .country-dropdown-container .select2-container--default .select2-selection--single {
            height: 42px !important;
            min-height: 42px !important;
            max-height: 42px !important;
            border: none !important;
            border-radius: 0 !important;
            background: transparent !important;
            display: flex !important;
            align-items: center !important;
            box-shadow: none !important;
        }

        .country-dropdown-container .select2-container--default .select2-selection--single .select2-selection__rendered,
        #callintake .country-dropdown-container .select2-selection__rendered,
        #intake .country-dropdown-container .select2-selection__rendered {
            line-height: 42px !important;
            padding-left: 10px !important;
            padding-right: 18px !important;
            color: #1e293b !important;
            font-weight: 600 !important;
            font-size: 13.5px !important;
            border: none !important;
        }

        .country-dropdown-container .select2-container--default .select2-selection--single .select2-selection__arrow,
        #callintake .country-dropdown-container .select2-selection__arrow,
        #intake .country-dropdown-container .select2-selection__arrow {
            height: 42px !important;
            right: 4px !important;
        }

        .country-dropdown-container input,
        .country-dropdown-container input.form-control,
        .country-dropdown-container input.mobilenumber,
        #callintake .country-dropdown-container input,
        #intake .country-dropdown-container input {
            flex: 1 1 auto !important;
            width: 100% !important;
            height: 42px !important;
            min-height: 42px !important;
            max-height: 42px !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            outline: none !important;
            padding: 0 14px !important;
            font-size: 14px !important;
            background: transparent !important;
            margin: 0 !important;
            color: #0f172a !important;
        }

        /* Global Mobile Responsiveness Enhancements */
        @media (max-width: 767.98px) {
            html, body {
                overflow-x: hidden !important;
                width: 100% !important;
            }
            .container {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }
            img {
                max-width: 100% !important;
                height: auto !important;
            }
            .table-responsive {
                display: block !important;
                width: 100% !important;
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch !important;
            }
            .modal-dialog {
                margin: 0.5rem !important;
            }
        }

        /* ─── Global Modern Birth Details Intake Modal Styles ─── */
        #callintake .modal-content,
        #intake .modal-content,
        #chatintake .modal-content {
            border-radius: 24px !important;
            border: 1px solid #F7E580 !important;
            overflow: hidden !important;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.16) !important;
            background: #FFFDF0 !important;
            font-family: 'Inter', sans-serif !important;
        }

        #callintake .modal-header,
        #intake .modal-header,
        #chatintake .modal-header {
            background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
            border-bottom: none !important;
            padding: 20px 28px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
        }

        #callintake .modal-header .modal-title,
        #intake .modal-header .modal-title,
        #chatintake .modal-header .modal-title,
        #callintake .modal-header h4,
        #intake .modal-header h4,
        #intake .modal-header h5,
        #chatintake .modal-header h4 {
            color: #000000 !important;
            font-size: 1.15rem !important;
            font-weight: 800 !important;
            margin: 0 !important;
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
        }

        #callintake .modal-header .btn,
        #callintake .modal-header .close,
        #intake .modal-header .btn,
        #intake .modal-header .close,
        #chatintake .modal-header .btn,
        #chatintake .modal-header .close {
            background: rgba(0, 0, 0, 0.12) !important;
            border: 1.5px solid rgba(0, 0, 0, 0.25) !important;
            color: #000000 !important;
            border-radius: 30px !important;
            font-size: 13px !important;
            font-weight: 800 !important;
            padding: 4px 16px !important;
            opacity: 1 !important;
            transition: all 0.2s ease !important;
            box-shadow: none !important;
            text-shadow: none !important;
        }

        #callintake .modal-header .btn:hover,
        #callintake .modal-header .close:hover,
        #intake .modal-header .btn:hover,
        #intake .modal-header .close:hover,
        #chatintake .modal-header .btn:hover,
        #chatintake .modal-header .close:hover {
            background: rgba(0, 0, 0, 0.22) !important;
            color: #000000 !important;
        }

        #callintake .modal-body,
        #intake .modal-body,
        #chatintake .modal-body {
            padding: 24px 28px !important;
            background: #FFFDF0 !important;
        }

        #callintake .modal-body .body,
        #intake .modal-body .body,
        #chatintake .modal-body .body {
            background: transparent !important;
            box-shadow: none !important;
            padding: 0 !important;
        }

        #callintake .modal-body label,
        #intake .modal-body label,
        #chatintake .modal-body label {
            font-size: 0.8rem !important;
            font-weight: 700 !important;
            color: #1a1a1a !important;
            text-transform: uppercase !important;
            letter-spacing: 0.4px !important;
            margin-bottom: 6px !important;
        }

        #callintake .modal-body .form-control,
        #intake .modal-body .form-control,
        #chatintake .modal-body .form-control {
            border: 1.5px solid #F7E580 !important;
            border-radius: 12px !important;
            background: #FFFDF0 !important;
            font-size: 0.92rem !important;
            font-weight: 700 !important;
            color: #1e293b !important;
            transition: border-color 0.2s, box-shadow 0.2s !important;
            box-shadow: none !important;
            height: 46px !important;
        }

        #callintake .modal-body .form-control:focus,
        #intake .modal-body .form-control:focus,
        #chatintake .modal-body .form-control:focus {
            border-color: #FBC02D !important;
            box-shadow: 0 0 0 3px rgba(251, 192, 45, 0.25) !important;
            outline: none !important;
        }

        #callintake .modal-body .country-dropdown-container,
        #intake .modal-body .country-dropdown-container,
        #chatintake .modal-body .country-dropdown-container {
            border: 1.5px solid #F7E580 !important;
            border-radius: 12px !important;
            overflow: hidden !important;
            background: #FFFDF0 !important;
        }

        #callintake .modal-body #callintakeBtn,
        #intake .modal-body #intakeBtn,
        #chatintake .modal-body #chatintakeBtn,
        #callintake .modal-body button[type="submit"],
        #intake .modal-body button[type="submit"],
        #chatintake .modal-body button[type="submit"],
        #callintake .modal-body .btn-chat,
        #intake .modal-body .btn-chat,
        #chatintake .modal-body .btn-chat {
            background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
            border: none !important;
            border-radius: 30px !important;
            padding: 13px 28px !important;
            font-size: 0.95rem !important;
            font-weight: 800 !important;
            letter-spacing: 0.5px !important;
            color: #000000 !important;
            width: 100% !important;
            box-shadow: 0 8px 24px rgba(251, 192, 45, 0.35) !important;
            transition: all 0.22s ease !important;
            text-transform: uppercase !important;
        }

        #callintake .modal-body button:hover,
        #intake .modal-body button:hover,
        #chatintake .modal-body button:hover {
            transform: translateY(-2px) !important;
            background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
            box-shadow: 0 14px 32px rgba(255, 160, 0, 0.45) !important;
            color: #000000 !important;
        }
    
        /* ══════════════════════════════════════════════════════════════════════
           GLOBAL ULTRA-RESPONSIVE SYSTEM (All Devices: 320px to 2560px)
           ══════════════════════════════════════════════════════════════════════ */

        /* 1. Prevent Any Horizontal Scroll Spill on Any Device */
        html, body {
            overflow-x: hidden !important;
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            box-sizing: border-box !important;
            -webkit-text-size-adjust: 100% !important;
        }

        *, *::before, *::after {
            box-sizing: border-box !important;
        }

        .wrapper,
        main,
        #main-content,
        .main-content {
            width: 100% !important;
            max-width: 100% !important;
            overflow-x: clip !important;
            margin: 0 auto !important;
        }

        /* 2. Fluid Universal Media Scaling */
        img, svg, video, canvas, iframe {
            max-width: 100% !important;
            height: auto;
        }

        /* 3. Universal Table Responsiveness */
        table {
            max-width: 100% !important;
        }

        .table-responsive,
        .table-responsive-sm,
        .table-responsive-md,
        .table-responsive-lg,
        .table-responsive-xl {
            width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch !important;
            margin-bottom: 1rem;
        }

        /* 4. Adaptive Container Widths Across Screen Resolutions */
        @media (min-width: 1400px) {
            .container, .header .container {
                max-width: 1360px !important;
            }
        }

        @media (min-width: 1200px) and (max-width: 1399.98px) {
            .container, .header .container {
                max-width: 1180px !important;
            }
        }

        @media (min-width: 992px) and (max-width: 1199.98px) {
            .container, .header .container {
                max-width: 960px !important;
                padding-left: 15px !important;
                padding-right: 15px !important;
            }
        }

        @media (min-width: 768px) and (max-width: 991.98px) {
            .container, .header .container {
                max-width: 720px !important;
                padding-left: 15px !important;
                padding-right: 15px !important;
            }
        }

        @media (max-width: 767.98px) {
            .container, .header .container {
                width: 100% !important;
                max-width: 100% !important;
                padding-left: 12px !important;
                padding-right: 12px !important;
            }
            .row {
                margin-left: -6px !important;
                margin-right: -6px !important;
            }
            .row > [class*="col-"] {
                padding-left: 6px !important;
                padding-right: 6px !important;
            }
            .modal-dialog {
                margin: 0.5rem auto !important;
                max-width: calc(100% - 1rem) !important;
            }
        }

        @media (max-width: 480px) {
            .container, .header .container {
                padding-left: 10px !important;
                padding-right: 10px !important;
            }
        }

        /* 5. Responsive Form Elements & Modals */
        @media (max-width: 576px) {
            .form-control,
            .input-group,
            select,
            textarea {
                font-size: 14px !important;
            }
            .modal-body {
                padding: 16px !important;
            }
            .modal-header {
                padding: 14px 16px !important;
            }
            .modal-footer {
                padding: 12px 16px !important;
            }
        }

            /* Unified Seamless Country Dropdown & Phone Input Group */
        .country-dropdown-container,
        #callintake .country-dropdown-container,
        #intake .country-dropdown-container,
        #chatintake .country-dropdown-container,
        #autoModal .country-dropdown-container {
            display: flex !important;
            align-items: center !important;
            height: 44px !important;
            border-radius: 25px !important;
            border: 1.5px solid #F7E580 !important;
            background-color: #FFFDF0 !important;
            overflow: hidden !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03) !important;
            transition: all 0.25s ease !important;
            padding: 0 !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .country-dropdown-container:focus-within,
        #callintake .country-dropdown-container:focus-within,
        #intake .country-dropdown-container:focus-within {
            border-color: #FBC02D !important;
            box-shadow: 0 0 0 3px rgba(251, 192, 45, 0.25) !important;
        }

        .country-dropdown-container select,
        .country-dropdown-container .select2-container,
        #callintake .country-dropdown-container select,
        #intake .country-dropdown-container select,
        #callintake .country-dropdown-container .select2-container,
        #intake .country-dropdown-container .select2-container {
            width: 100px !important;
            min-width: 100px !important;
            max-width: 100px !important;
            height: 100% !important;
            border: none !important;
            border-right: 1.5px solid #F7E580 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            outline: none !important;
            font-weight: 700 !important;
            font-size: 13.5px !important;
            color: #222222 !important;
            padding: 0 8px 0 14px !important;
            cursor: pointer !important;
        }

        .country-dropdown-container .select2-container--default .select2-selection--single {
            border: none !important;
            border-radius: 0 !important;
            background: transparent !important;
            height: 42px !important;
            box-shadow: none !important;
        }

        .country-dropdown-container .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 42px !important;
            font-weight: 700 !important;
            font-size: 13.5px !important;
            color: #222222 !important;
            padding-left: 10px !important;
        }

        .country-dropdown-container .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 42px !important;
            right: 6px !important;
        }

        .country-dropdown-container input.mobilenumber,
        .country-dropdown-container input[type="number"],
        .country-dropdown-container input[type="tel"],
        #callintake .country-dropdown-container input,
        #intake .country-dropdown-container input {
            border: none !important;
            background: transparent !important;
            height: 42px !important;
            border-radius: 0 !important;
            padding: 0 14px !important;
            font-weight: 700 !important;
            font-size: 14px !important;
            color: #222222 !important;
            box-shadow: none !important;
            outline: none !important;
            flex: 1 !important;
            width: 100% !important;
        }

        .country-dropdown-container input:focus {
            outline: none !important;
            box-shadow: none !important;
            border: none !important;
        }
    
        /* Global High Z-Index for all Modals to stay on top of Header */
        .modal-backdrop {
            z-index: 200000 !important;
        }
        .modal {
            z-index: 200050 !important;
        }
        #autoModal, #intake, #callintake, #chatintake {
            z-index: 200060 !important;
        }
</style>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@600;700&display=swap" rel="stylesheet">
@hasSection('ar_ui')
    <script>
        // A picture that fails to load is tried once more before the placeholder is shown
        function arRetry(img, placeholder) {
            if (img.dataset.retried) { img.onerror = null; img.src = placeholder; return; }
            img.dataset.retried = 1;
            setTimeout(function () { img.src = img.src + (img.src.indexOf('?') < 0 ? '?' : '&') + 'retry=1'; }, 1200);
        }
    </script>
@endif
    <link rel="stylesheet" href="{{ asset('public/frontend/newui/site.css') }}?v={{ substr((string) @md5_file(base_path('public/frontend/newui/site.css')), 0, 10) }}">

</head>

<body class="english country-in Is-Offer ar-ui @hasSection('ar_ui') ar-page @endif">
    @include('frontend.layout.header')

    <div class="wrapper">
        @yield('content')
    </div>

    @include('frontend.layout.footer')

@yield('scripts')


<script
    src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/carousel/owl.carousel.min.js') }}">
</script>
<script src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/carousel/owl.carousel.js') }}">
</script>
<script src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/popper.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js"></script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/bootstrap.min.js') }}">
</script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/popper.min.js') }}">
</script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/js/momentum.js') }}"></script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/js/bootstrap-datepicker.min.js') }}">
</script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/js/js.cookie.min.js') }}"></script>
<script async src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/bundle/js/AfterLoginJs.js') }}">
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.min.js"
    integrity="sha512-FbWDiO6LEOsPMMxeEvwrJPNzc0cinzzC0cB/+I2NFlfBPFlZJ3JHSYJBtdK7PhMn0VQlCY1qxflEG+rplMwGUg=="
    crossorigin="anonymous" referrerpolicy="no-referrer"></script>



<script src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/js/duDatepicker.js') }}"></script>
<script src="https://unpkg.com/aos@next/dist/aos.js"></script>


@php
use Illuminate\Support\Facades\DB;
$webLanguage=DB::table('systemflag')->where('name','WebLanguage')->first();
$selectedLanguages = json_decode($webLanguage->value, true) ?: [];
if (!in_array('bn', $selectedLanguages)) {
    $selectedLanguages[] = 'bn';
}
$includedLanguages = implode(',', $selectedLanguages);
@endphp

{{-- <script type="text/javascript" src="https://translate.google.com/translate_a/element.js?cb=googleTranslateInit"></script> --}}


<script>
    AOS.init();

    (function() {
        // Check if the script is already loaded
        if (typeof google === 'undefined' || !google.translate || !google.translate.TranslateElement) {
            var gtScript = document.createElement('script');
            gtScript.type = 'text/javascript';
            gtScript.async = true;
            gtScript.defer = true;
            gtScript.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateInit';
            document.head.appendChild(gtScript);
        } else {
            console.log('Google Translate script is already loaded.');
        }
    })();

    var translateInitialized = false;

    function googleTranslateInit() {
        if (translateInitialized) {
            console.log('Google Translate already initialized.');
            return; // Prevent multiple initializations
        }

        try {
            new google.translate.TranslateElement({
                    pageLanguage: 'en',
                    includedLanguages: '{{ $includedLanguages }}',
                },
                'google_translate_button'
            );
            translateInitialized = true; // Mark as initialized

            // Use MutationObserver to detect when the dropdown is rendered
            const observer = new MutationObserver((mutationsList, observer) => {
                const selectLanguageElement = document.querySelector('.goog-te-combo');
                if (selectLanguageElement && selectLanguageElement.options.length > 0) {
                    // Change the default text from "Select Language" to "English"
                    selectLanguageElement.options[0].text = 'English';
                    observer.disconnect(); // Stop observing once the change is made
                }
            });

            // Start observing the document for changes
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });

        } catch (error) {
            console.error('Google Translate failed to initialize:', error);
        }
    }

    // Global Strict Input Type Enforcement across Customer Web
    $(document).on('input', 'input[type="tel"], input.mobilenumber, input[name="contactNo"], input[name="whatsapp_no"], input[name="phone"], input[name="mobile"], input[data-type="number-only"]', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);
    });

    $(document).on('input', 'input[name="pincode"], input[name="pin"]', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
    });

    $(document).on('input', 'input[name="firstName"], input[name="lastName"], input[name="city"], input[name="state"], input[name="country"], input[data-type="text-only"]', function() {
        this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
    });
</script>

</body>
</html>