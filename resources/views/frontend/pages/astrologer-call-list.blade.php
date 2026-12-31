@extends('frontend.layout.master')
@section('content')
<style>
    /* Global Saffron Modern Astrologer List Styling */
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
        font-weight: 700 !important;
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
        font-weight: 700 !important;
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

    /* Premium Light Cream Rounded Cards */
    #expert-list .psychic-card {
        background: #FFFDF0 !important;
        border-radius: 20px !important;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05) !important;
        border: 1px solid #F7E580 !important;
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

    #expert-list .psychic-card .responsiveCallBtn,
    #expert-list .psychic-card .responsiveChatBtn,
    #expert-list .psychic-card .responsiveReportBtn {
        position: static !important;
        right: auto !important;
        top: auto !important;
        left: auto !important;
        bottom: auto !important;
        float: none !important;
        width: auto !important;
        max-width: none !important;
        flex: 0 0 auto !important;
        display: inline-block !important;
        margin-top: 0 !important;
        margin-bottom: 0 !important;
        padding-left: 3px !important;
        padding-right: 3px !important;
    }

    .btn-call {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border: none !important;
        border-radius: 25px !important;
        padding: 6px 6px !important;
        font-weight: 700 !important;
        font-size: 12px !important;
        box-shadow: 0 3px 8px rgba(251, 192, 45, 0.3) !important;
        transition: all 0.25s ease !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        white-space: nowrap !important;
        text-decoration: none !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }

    .btn-call:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 20px rgba(230, 81, 0, 0.4) !important;
        color: #ffffff !important;
    }

    .btn-call.disabled, .btn-call:disabled {
        background: #f1f5f9 !important;
        color: #94a3b8 !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: none !important;
        cursor: not-allowed !important;
        transform: none !important;
    }

    /* Clean Modal & Form Polish for Birth Details */
    #callintake .modal-content,
    #intake .modal-content {
        border-radius: 20px !important;
        border: none !important;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15) !important;
        overflow: hidden !important;
    }

    #callintake .modal-header,
    #intake .modal-header {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 16px 24px !important;
        border-bottom: none !important;
        align-items: center !important;
    }

    #callintake .modal-header .modal-title,
    #intake .modal-header .modal-title {
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 19px !important;
        margin: 0 !important;
    }

    #callintake .modal-header button[data-dismiss="modal"],
    #intake .modal-header button[data-dismiss="modal"] {
        background: rgba(255, 255, 255, 0.5) !important;
        color: #000000 !important;
        border: 1px solid rgba(0, 0, 0, 0.15) !important;
        font-weight: 700 !important;
        border-radius: 20px !important;
        padding: 5px 16px !important;
        font-size: 13px !important;
        transition: all 0.2s ease !important;
    }

    #callintake .modal-header button[data-dismiss="modal"]:hover,
    #intake .modal-header button[data-dismiss="modal"]:hover {
        background: #ffffff !important;
        color: #000000 !important;
    }

    #callintake .form-control,
    #intake .form-control {
        height: 42px !important;
        border-radius: 21px !important;
        border: 1px solid #cbd5e1 !important;
        padding: 6px 16px !important;
        font-size: 13.5px !important;
        color: #1e293b !important;
        background-color: #ffffff !important;
        transition: all 0.2s ease-in-out !important;
    }

    #callintake .form-control:focus,
    #intake .form-control:focus {
        border-color: #FFA000 !important;
        box-shadow: 0 0 0 3px rgba(255, 160, 0, 0.22) !important;
        outline: none !important;
    }

    #callintake label,
    #intake label {
        font-size: 13px !important;
        color: #334155 !important;
        font-weight: 600 !important;
        margin-bottom: 5px !important;
    }

    /* #callintake .country-dropdown-container, */
    /* #intake .country-dropdown-container { */
        border-radius: 21px !important;
        border: 1px solid #cbd5e1 !important;
        transition: all 0.2s ease-in-out !important;
        height: 42px !important;
    }

    #callintake .country-dropdown-container:focus-within,
    #intake .country-dropdown-container:focus-within {
        border-color: #FFA000 !important;
        box-shadow: 0 0 0 3px rgba(255, 160, 0, 0.22) !important;
    }

    .duration-radio-group label.btn {
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 20px !important;
        color: #334155 !important;
        font-weight: 600 !important;
        font-size: 13px !important;
        padding: 6px 14px !important;
        transition: all 0.2s ease !important;
        background: #f8fafc !important;
    }

    .duration-radio-group label.btn.active,
    .duration-radio-group label.btn:hover {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border-color: #FFA000 !important;
        box-shadow: 0 3px 10px rgba(255, 160, 0, 0.25) !important;
    }

    .call-mode-toggle label.btn {
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 22px !important;
        padding: 8px 20px !important;
        font-weight: 700 !important;
        font-size: 13.5px !important;
        color: #475569 !important;
        background: #f8fafc !important;
        transition: all 0.2s ease !important;
    }

    .call-mode-toggle label.btn.active,
    .call-mode-toggle label.btn:hover {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border-color: #FFA000 !important;
        box-shadow: 0 4px 12px rgba(255, 160, 0, 0.3) !important;
    }

    #callintakeBtn, #intakeBtn, #callloaderintakeBtn, #loaderintakeBtn {
        height: 46px !important;
        border-radius: 23px !important;
        font-size: 15px !important;
        font-weight: 800 !important;
        letter-spacing: 0.5px !important;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border: none !important;
        box-shadow: 0 6px 18px rgba(255, 160, 0, 0.35) !important;
        transition: all 0.25s ease !important;
    }

    #callintakeBtn:hover, #intakeBtn:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 8px 24px rgba(255, 160, 0, 0.45) !important;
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
</style>

@php
$countries = DB::table('countries')
->orderByRaw("CASE WHEN phonecode = 91 THEN 0 ELSE 1 END")
->get();

use Symfony\Component\HttpFoundation\Session\Session;
$session = new Session();
$token = $session->get('token');
@endphp

<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize; ">
                    <span class="text-white breadcrumbs">
                        <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i> <span class="breadcrumbtext">Talk To {{ucfirst($professionTitle)}}</span>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

{{-- Call Intake Modal --}}
<div class="modal fade rounded mt-2 mt-md-5 " id="callintake" tabindex="-1" role="dialog"
    aria-labelledby="myLargeModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title font-weight-bold" style="color: #222222;">
                    Birth Details
                </h4>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-dismiss="modal">Close</button>
            </div>
            <div class="modal-body pt-2 pb-3">
                <div class="bg-white body">
                    <div class="row ">
                        <div class="col-lg-12 col-12 ">
                            <div class="mb-3 ">
                                <form class="px-2 font-14" method="post" id="callintakeForm">
                                    @if (authcheck())
                                    <input type="hidden" name="userId" value="{{ authcheck()['id'] }}">
                                    @endif

                                    <input type="hidden" name="call_type" id="call_type" value="">
                                    <input type="hidden" name="astrocharge" id="astrocharge" value="">
                                    <input type="hidden" name="astrologerId" id="astroId" value="">
                                    <input type="hidden" name="astrologer_id" id="astro_id" value="">

                                    <div class="row">
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="Name" class="font-weight-600">Name<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="Name" name="name" placeholder="Enter Name"
                                                    type="text"
                                                    value="{{ $getIntakeForm['recordList'][0]['name'] ?? '' }}"
                                                    pattern="^[a-zA-Z\s]{2,50}$"
                                                    title="Name should contain only letters and be between 2 and 50 characters long."
                                                    required
                                                    oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <label for="profileImage" class="font-weight-600">Contact No*</label>
                                            <div class="country-dropdown-container">
                                                <select class="form-control select2" id="countryCode1" name="countryCode">
                                                    @foreach ($countries as $country)
                                                    <option data-country="in" value="{{ $getIntakeForm['recordList'][0]['countryCode'] ?? $country->phonecode}}" data-ucname="India">
                                                        +{{ $country->phonecode }} {{ $country->iso }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                <input class="form-control mobilenumber text-box single-line" id="contact" maxlength="12"
                                                    name="phoneNumber" type="number"
                                                    value="{{ $getIntakeForm['recordList'][0]['phoneNumber'] ?? ''}}" required>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="Gender" class="font-weight-600">Gender <span class="color-red">*</span></label>
                                                <select class="form-control rounded-pill" id="Gender" name="gender" required>
                                                    <option value="Male" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Male' ? 'selected' : '' }}>Male</option>
                                                    <option value="Female" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Female' ? 'selected' : '' }}>Female</option>
                                                    <option value="Other" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthDate" class="font-weight-600">Birthdate<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthDate" name="birthDate" placeholder="Enter Birthdate"
                                                    type="date"
                                                    value="{{ isset($getIntakeForm['recordList'][0]['birthDate']) ? date('Y-m-d', strtotime($getIntakeForm['recordList'][0]['birthDate'])) : '' }}" required>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthTime" class="font-weight-600">Birthtime</label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthTime" name="birthTime" placeholder="Enter Birthtime"
                                                    type="time"
                                                    value="{{ $getIntakeForm['recordList'][0]['birthTime'] ?? '' }}">
                                            </div>
                                        </div>

                                        <input type="hidden" id="latitude" name="latitude" value="{{ $getIntakeForm['recordList'][0]['latitude'] ?? '' }}">
                                        <input type="hidden" id="longitude" name="longitude" value="{{ $getIntakeForm['recordList'][0]['longitude'] ?? '' }}">
                                        <input type="hidden" id="timezone" name="timezone" value="{{ $getIntakeForm['recordList'][0]['timezone'] ?? '5.5' }}">

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthPlace" class="font-weight-600">Birthplace<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthPlace" name="birthPlace" placeholder="Enter Birthplace"
                                                    type="text"
                                                    value="{{ $getIntakeForm['recordList'][0]['birthPlace'] ?? '' }}" required>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="MaritalStatus" class="font-weight-600">Marital Status<span class="color-red">*</span></label>
                                                <select class="form-control rounded-pill" id="MaritalStatus" name="maritalStatus" required>
                                                    <option value="Single" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Single' ? 'selected' : '' }}>Single</option>
                                                    <option value="Married" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Married' ? 'selected' : '' }}>Married</option>
                                                    <option value="Divorced" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Divorced' ? 'selected' : '' }}>Divorced</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="Occupation" class="font-weight-600">Occupation</label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="Occupation" name="occupation" placeholder="Enter Occupation"
                                                    type="text"
                                                    value="{{ $getIntakeForm['recordList'][0]['occupation'] ?? '' }}">
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="TopicOfConcern" class="font-weight-600">Topic Of Concern</label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="TopicOfConcern" name="topicOfConcern"
                                                    placeholder="Enter Topic Of Concern" type="text"
                                                    value="{{ $getIntakeForm['recordList'][0]['topicOfConcern'] ?? '' }}">
                                            </div>
                                        </div>

                                        @if (authcheck())
                                        @if ($isFreeAvailable == false)
                                        <input type="hidden" name="isFreeSession" value="0">
                                        <div class="col-12 py-3">
                                            <div class="form-group mb-0">
                                                <label class="font-weight-600">Select Time You want to call<span class="color-red">*</span></label><br>
                                                <div class="btn-group-toggle d-flex flex-wrap gap-2 duration-radio-group" data-toggle="buttons">
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="call_duration" value="60" required> 1 min
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill active">
                                                        <input type="radio" name="call_duration" value="300" checked required> 5 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="call_duration" value="600" required> 10 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="call_duration" value="900" required> 15 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="call_duration" value="1200" required> 20 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="call_duration" value="1500" required> 25 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="call_duration" value="1800" required> 30 mins
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        @else
                                        <input type="hidden" name="call_duration" value="{{ $getIntakeForm['default_time'] ?? 300 }}">
                                        <input type="hidden" name="isFreeSession" value="1">
                                        @endif
                                        @endif
                                    </div>

                                    <!-- Call Mode -->
                                    <div class="col-12 py-3 px-0">
                                        <div class="form-group mb-0">
                                            <label class="font-weight-600">Call Mode <span class="color-red">*</span></label><br>
                                            <div class="btn-group-toggle d-flex gap-2 call-mode-toggle" data-toggle="buttons">
                                                <label id="instantBtn" class="btn btn-sm rounded-pill active">
                                                    <input type="radio" name="IsSchedule" value="0" checked
                                                        onclick="toggleSchedule(false)"> Instant Call
                                                </label>
                                                <label id="scheduleBtn" class="btn btn-sm rounded-pill">
                                                    <input type="radio" name="IsSchedule" value="1"
                                                        onclick="toggleSchedule(true)"> Schedule Appointment
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Schedule Fields -->
                                    <div id="scheduleFields" class="col-12 row py-2 px-0" style="display:none;">
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="schedule_date" class="font-weight-600">Schedule Date<span class="color-red">*</span></label>
                                                <input type="date" class="form-control rounded-pill" id="schedule_date" name="schedule_date">
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="schedule_time" class="font-weight-600">Schedule Time<span class="color-red">*</span></label>
                                                <input type="time" class="form-control rounded-pill" id="schedule_time" name="schedule_time">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Submit Buttons -->
                                    <div class="col-12 col-md-12 py-3 px-0">
                                        <div class="row">
                                            <div class="col-12 pt-md-2 text-center">
                                                <button class="font-weight-bold ml-0 w-100 btn btn-chat"
                                                    id="callloaderintakeBtn" type="button" style="display:none;" disabled>
                                                    <span class="spinner-border spinner-border-sm" role="status"
                                                        aria-hidden="true"></span> Loading...
                                                </button>
                                                <button type="submit" class="btn btn-block btn-chat px-4 px-md-5 mb-2"
                                                    id="callintakeBtn">Start Call</button>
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

@if(Auth::check())
<div class="modal fade rounded mt-2 mt-md-5 " id="intake" tabindex="-1" role="dialog"
    aria-labelledby="myLargeModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                @if ($isFreeAvailable == true)
                <h5 class="modal-title font-weight-bold" style="color: #222222;">Are you connected with any astrologers?</h5>
                @else
                <h4 class="modal-title font-weight-bold" style="color: #222222;">Birth Details</h4>
                @endif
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
                                    @endif

                                    <input type="hidden" name="astrologerId" id="astroId" value="">
                                    <input type="hidden" name="astrologer_id" id="astroId_snake" value="">
                                    <input type="hidden" name="charge" id="astroCharge" value="">
                                    <input type="hidden" id="astroName" value="">

                                    <div class="row">
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="Name" class="font-weight-600">Name<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="Name" name="name" placeholder="Enter Name"
                                                    type="text"
                                                    value="{{ $getIntakeForm['recordList'][0]['name'] ?? '' }}" pattern="^[a-zA-Z\s]{2,50}$" title="Name should contain only letters and be between 2 and 50 characters long." required
                                                    oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <label for="profileImage" class="font-weight-600">Contact No*</label>
                                            <div class="country-dropdown-container">
                                                <select class="form-control select2" id="countryCode1" name="countryCode">
                                                    @foreach ($countries as $country)
                                                    <option data-country="in" value="{{ $getIntakeForm['recordList'][0]['countryCode'] ?? $country->phonecode}}" data-ucname="India">
                                                        +{{ $country->phonecode }} {{ $country->iso }}
                                                    </option>
                                                    @endforeach
                                                </select>
                                                <input class="form-control mobilenumber text-box single-line" id="contact" maxlength="12" name="phoneNumber" type="number" value="{{ $getIntakeForm['recordList'][0]['phoneNumber'] ?? ''}}" required>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="Gender" class="font-weight-600">Gender <span class="color-red">*</span></label>
                                                <select class="form-control rounded-pill" id="Gender" name="gender" required>
                                                    <option value="Male"
                                                        {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Male' ? 'selected' : '' }}>Male</option>
                                                    <option value="Female"
                                                        {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Female' ? 'selected' : '' }}>Female</option>
                                                    <option value="Other"
                                                        {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthDate" class="font-weight-600">Birthdate<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthDate" name="birthDate" placeholder="Enter Birthdate"
                                                    type="date"
                                                    value="{{ isset($getIntakeForm['recordList'][0]['birthDate']) ? date('Y-m-d', strtotime($getIntakeForm['recordList'][0]['birthDate'])) : '' }}" required>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthTime" class="font-weight-600">Birthtime<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthTime" name="birthTime" placeholder="Enter Birthtime"
                                                    type="time"
                                                    value="{{ $getIntakeForm['recordList'][0]['birthTime'] ?? '' }}" required>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="BirthPlace" class="font-weight-600">Birthplace<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="BirthPlace" name="birthPlace" placeholder="Enter Birthplace"
                                                    type="text"
                                                    value="{{ $getIntakeForm['recordList'][0]['birthPlace'] ?? '' }}" required>
                                            </div>
                                        </div>
                                        <input type="hidden" id="latitude" name="latitude" value="{{ $getIntakeForm['recordList'][0]['latitude'] ?? '' }}">
                                        <input type="hidden" id="longitude" name="longitude" value="{{ $getIntakeForm['recordList'][0]['longitude'] ?? '' }}">
                                        <input type="hidden" id="timezone" name="timezone" value="{{ $getIntakeForm['recordList'][0]['timezone'] ?? '5.5' }}">
                                        
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="MaritalStatus" class="font-weight-600">Marital Status<span class="color-red">*</span></label>
                                                <select class="form-control rounded-pill" id="MaritalStatus" name="maritalStatus" required>
                                                    <option value="Single"
                                                        {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Single' ? 'selected' : '' }}>Single</option>
                                                    <option value="Married"
                                                        {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Married' ? 'selected' : '' }}>Married</option>
                                                    <option value="Divorced"
                                                        {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Divorced' ? 'selected' : '' }}>Divorced</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="Occupation" class="font-weight-600">Occupation<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="Occupation" name="occupation" placeholder="Enter Occupation"
                                                    type="text"
                                                    value="{{ $getIntakeForm['recordList'][0]['occupation'] ?? '' }}" required>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6 py-2">
                                            <div class="form-group mb-0">
                                                <label for="TopicOfConcern" class="font-weight-600">Topic Of Concern<span class="color-red">*</span></label>
                                                <input class="form-control rounded-pill border-pink matchInTxt shadow-none"
                                                    id="TopicOfConcern" name="topicOfConcern"
                                                    placeholder="Enter Topic Of Concern" type="text"
                                                    value="{{ $getIntakeForm['recordList'][0]['topicOfConcern'] ?? '' }}" required>
                                            </div>
                                        </div>

                                        @if (authcheck())
                                        @if ($isFreeAvailable == false)
                                        <input type="hidden" name="isFreeSession" value="0">
                                        <div class="col-12 py-3">
                                            <div class="form-group mb-0">
                                                <label class="font-weight-600">Select Time You want to chat<span class="color-red">*</span></label><br>
                                                <div class="btn-group-toggle d-flex flex-wrap gap-2 duration-radio-group" data-toggle="buttons">
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill active">
                                                        <input type="radio" name="chat_duration" id="chat_duration300" value="300" checked required> 5 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="chat_duration" id="chat_duration600" value="600" required> 10 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="chat_duration" id="chat_duration900" value="900" required> 15 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="chat_duration" id="chat_duration1200" value="1200" required> 20 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="chat_duration" id="chat_duration1500" value="1500" required> 25 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1 rounded-pill">
                                                        <input type="radio" name="chat_duration" id="chat_duration1800" value="1800" required> 30 mins
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        @else
                                        <input type="hidden" name="chat_duration" value="{{ $getIntakeForm['default_time'] ?? 300 }}">
                                        <input type="hidden" name="isFreeSession" value="1">
                                        @endif
                                        @endif
                                    </div>

                                    <div class="col-12 col-md-12 py-3 px-0">
                                        <div class="row">
                                            <div class="col-12 pt-md-2 text-center">
                                                <button class="font-weight-bold ml-0 w-100 btn btn-chat"
                                                    id="loaderintakeBtn" type="button" style="display:none;" disabled>
                                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...
                                                </button>
                                                <button type="submit" class="btn btn-block btn-chat px-4 px-md-5 mb-2" id="intakeBtn">START CHAT</button>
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
@endif

@if(strtolower(request('s')) == 'reiki' || strtolower($searchTerm ?? '') == 'reiki' || str_contains(strtolower(request('s') ?? ''), 'reiki'))
<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

    .reiki-page-wrapper {
        background-color: #FFF8CC;
        min-height: 85vh;
        padding-bottom: 60px;
        font-family: 'Inter', sans-serif;
    }

    /* ─── Top Header Bar ─── */
    .reiki-header-bar {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%);
        padding: 14px 0;
        box-shadow: 0 4px 15px rgba(251, 192, 45, 0.25);
    }

    .reiki-header-bar .header-title {
        font-family: 'Playfair Display', serif;
        font-weight: 800;
        font-size: 1.35rem;
        margin: 0;
        color: #000000;
        letter-spacing: -0.3px;
    }

    .reiki-header-bar .back-btn {
        color: #000000 !important;
        font-size: 1rem;
        transition: all 0.22s ease;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(0, 0, 0, 0.1);
    }

    .reiki-header-bar .back-btn:hover {
        transform: translateX(-3px);
        background: rgba(0, 0, 0, 0.18);
        color: #000000 !important;
    }

    /* ─── Yellowish Hero Banner ─── */
    .reiki-hero-banner {
        background: linear-gradient(135deg, #FFF9DB 0%, #FEF08A 50%, #FDE047 100%);
        color: #0f172a;
        padding: 42px 30px 48px;
        border-radius: 0 0 32px 32px;
        border-bottom: 2px solid #F7E580;
        box-shadow: 0 10px 30px rgba(251, 192, 45, 0.18);
        margin-bottom: 35px;
        position: relative;
        overflow: hidden;
    }
    .reiki-hero-banner::before {
        content: ''; position: absolute; top: -60px; right: -60px;
        width: 280px; height: 280px; border-radius: 50%;
        background: rgba(251, 192, 45, 0.2); pointer-events: none;
    }
    .reiki-hero-banner::after {
        content: ''; position: absolute; bottom: -80px; left: -40px;
        width: 300px; height: 300px; border-radius: 50%;
        background: rgba(251, 192, 45, 0.15); pointer-events: none;
    }

    .reiki-hero-banner h2 {
        font-family: 'Playfair Display', serif;
        font-size: 2.2rem;
        font-weight: 800;
        margin-bottom: 8px;
        color: #0f172a;
        letter-spacing: -0.5px;
    }

    .reiki-hero-banner p {
        font-size: 1rem;
        color: #475569;
        margin-bottom: 24px;
        max-width: 640px;
        line-height: 1.6;
    }

    /* Search Box */
    .reiki-search-box {
        background: #ffffff;
        border-radius: 30px;
        padding: 10px 22px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.06);
        display: flex;
        align-items: center;
        transition: all 0.25s ease;
        border: 2px solid #F7E580;
        max-width: 620px;
    }

    .reiki-search-box:focus-within {
        border-color: #FFA000;
        box-shadow: 0 10px 30px rgba(251, 192, 45, 0.3);
    }

    .reiki-search-box .search-icon {
        color: #d97706;
        font-size: 1.15rem;
        margin-right: 14px;
    }

    .reiki-search-box input {
        border: none;
        outline: none;
        box-shadow: none;
        background: transparent;
        font-size: 0.95rem;
        color: #1e293b;
        width: 100%;
        font-weight: 500;
    }

    .reiki-search-box input::placeholder {
        color: #94a3b8;
        font-weight: 400;
    }

    /* ─── Section Header ─── */
    .reiki-section-label {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
    }
    .reiki-section-label .label-pill {
        background: linear-gradient(180deg, #FBC02D, #FFA000);
        width: 6px;
        height: 28px;
        border-radius: 4px;
    }
    .reiki-section-label h2 {
        font-size: 1.35rem;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.3px;
    }

    /* ─── Service Card ─── */
    .reiki-service-card {
        background: #FFFDF0;
        border-radius: 24px;
        padding: 24px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border: 2px solid #F7E580;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
        transition: all 0.28s cubic-bezier(0.165, 0.84, 0.44, 1);
        position: relative;
        overflow: hidden;
    }
    .reiki-service-card::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 5px;
        background: linear-gradient(180deg, #FBC02D, #FFA000);
        border-radius: 5px 0 0 5px;
    }

    .reiki-service-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 28px rgba(251, 192, 45, 0.3);
        border-color: #FBC02D;
    }

    .service-card-header {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 14px;
    }

    .service-icon-box {
        width: 54px;
        height: 54px;
        min-width: 54px;
        border-radius: 16px;
        background: #FFF9DB;
        color: #d97706;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        border: 1.5px solid #FDE047;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .service-icon-box img {
        width: 36px;
        height: 36px;
        object-fit: contain;
        border-radius: 8px;
    }

    .service-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #059669;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 3px 10px;
        border-radius: 20px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .service-title {
        font-size: 1.15rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.35;
        margin-bottom: 4px;
    }

    .service-desc {
        font-size: 0.88rem;
        color: #64748b;
        margin: 0;
        line-height: 1.55;
        min-height: 42px;
    }

    .service-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1.5px dashed #FDE047;
    }

    .service-price-tag {
        font-size: 0.82rem;
        font-weight: 700;
        color: #92400e;
        background: #FFF9DB;
        border: 1px solid #FDE047;
        border-radius: 20px;
        padding: 5px 12px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .btn-book-now {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%);
        color: #000000 !important;
        border-radius: 30px;
        padding: 8px 20px;
        font-weight: 800;
        font-size: 0.88rem;
        border: none;
        white-space: nowrap;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35);
        transition: all 0.22s ease;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-book-now:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(251, 192, 45, 0.5);
        color: #000000 !important;
    }

    @media (max-width: 576px) {
        .reiki-hero-banner { padding: 30px 18px 36px; }
        .reiki-hero-banner h2 { font-size: 1.6rem; }
        .reiki-search-box { padding: 8px 18px; }
        .reiki-service-card { padding: 20px; }
    }
</style>

<div class="reiki-page-wrapper">
    <!-- Top Header Bar -->
    <div class="reiki-header-bar">
        <div class="container d-flex align-items-center justify-content-between" style="max-width: 1280px;">
            <div class="d-flex align-items-center">
                <a href="javascript:history.back()" class="back-btn mr-3" title="Back">
                    <i class="fa fa-arrow-left"></i>
                </a>
                <h1 class="header-title">Reiki Healing Services</h1>
            </div>
            <div class="text-dark font-20">
                <i class="fa-solid fa-hands-holding-circle"></i>
            </div>
        </div>
    </div>

    <!-- Yellowish Hero Banner -->
    <div class="reiki-hero-banner">
        <div class="container" style="max-width: 1280px;">
            <h2>Remedies</h2>
            <p>Select an authentic Reiki healing service below to connect with verified Reiki Grandmasters & Healers.</p>
            
            <div class="reiki-search-box">
                <i class="fa fa-search search-icon"></i>
                <input type="text" id="reikiSearchInput" placeholder="Search Reiki services..." onkeyup="filterReikiList()">
            </div>
        </div>
    </div>

    <!-- Dynamic Reiki Services Grid -->
    <div class="container mt-4" style="max-width: 1280px;">
        <div class="reiki-section-label">
            <div class="label-pill"></div>
            <h2>Available Reiki Services</h2>
        </div>

        @php
             $reikiServices = \App\Models\ReikiService::where('isActive', 1)->get();

            $descFallbacks = [
                'Child Birth Healing' => 'Divine Reiki energy healing for fertility, safe pregnancy, and blessed childbirth.',
                'Legal Matters Healing' => 'Universal Reiki energy alignment for positive resolutions in legal and court disputes.',
                'Property Healing' => 'Clearing stagnant energies and blessing land/property for smooth deals, buying, and selling.',
                'Medical Healing' => 'Holistic energy healing to accelerate natural recovery, relieve stress, and enhance vitality.',
                'Prosperity Healing' => 'Channeling high-vibrational abundance energy to dissolve financial blocks and attract wealth.'
            ];

            $iconFallbacks = [
                'Child Birth Healing' => 'fa-face-smile',
                'Legal Matters Healing' => 'fa-scale-balanced',
                'Property Healing' => 'fa-house-chimney',
                'Medical Healing' => 'fa-heart-pulse',
                'Prosperity Healing' => 'fa-gem'
            ];
        @endphp

        <div id="reikiListContainer" class="row">
            @if($reikiServices && count($reikiServices) > 0)
                @foreach($reikiServices as $srv)
                    @php
                        $srvTitle = $srv->title ?? '';
                        $srvDesc = !empty($srv->about_description) ? $srv->about_description : (!empty($srv->description) ? $srv->description : ($descFallbacks[$srvTitle] ?? 'Authentic Vedic Reiki healing for spiritual well-being and positive energy alignment.'));
                        $srvIcon = $iconFallbacks[$srvTitle] ?? 'fa-hands-holding-circle';
                    @endphp
                    <div class="col-lg-4 col-md-6 col-12 reiki-item-node mb-4" data-title="{{ strtolower($srvTitle) }}">
                        <div class="reiki-service-card">
                            <div>
                                <div class="service-card-header">
                                    <div class="service-icon-box">
                                        @if(\App\Helpers\MediaStorage::has($srv->image)) {{-- uploads are kept in R2, not on the server --}}
                                            <img src="{{ Str::startsWith($srv->image, ['http://', 'https://']) ? $srv->image : asset($srv->image) }}" alt="{{ $srvTitle }}" onerror="this.outerHTML='<i class=&quot;fa-solid {{ $srvIcon }}&quot;></i>'">
                                        @else
                                            <i class="fa-solid {{ $srvIcon }}"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="service-badge"><i class="fa-solid fa-circle-check font-10"></i> Verified Reiki</span>
                                        <div class="service-title">{{ $srvTitle }}</div>
                                    </div>
                                </div>
                                <p class="service-desc">{{ \App\Support\RichText::summary($srvDesc) }}</p>
                            </div>
                            <div class="service-card-footer">
                                <span class="service-price-tag"><i class="fa-solid fa-user-check mr-1" style="color:#d97706;"></i> Top Experts</span>
                                <a href="{{ route('front.consultationDetails') }}?service={{ urlencode($srvTitle) }}" class="btn-book-now">
                                    View Details & Book <i class="fa-solid fa-arrow-right font-12 ml-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="col-12 text-center py-5 text-muted">
                    <i class="fa-solid fa-hands-holding-circle mb-3 font-36 text-warning"></i>
                    <p class="font-16 mb-0">No active Reiki services available right now.</p>
                </div>
            @endif
        </div>

        <div id="noReikiFound" class="text-center py-5 d-none">
            <i class="fa fa-search text-muted mb-3 font-32"></i>
            <p class="text-muted font-16 mb-0">No matching Reiki service found.</p>
        </div>
    </div>
</div>

<script>
    function filterReikiList() {
        const query = document.getElementById('reikiSearchInput').value.toLowerCase().trim();
        const items = document.querySelectorAll('.reiki-item-node');
        let visibleCount = 0;

        items.forEach(function(item) {
            const title = (item.getAttribute('data-title') || '').toLowerCase();
            if (query === '' || title.includes(query)) {
                item.style.display = '';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        const noFoundElem = document.getElementById('noReikiFound');
        if (noFoundElem) {
            noFoundElem.classList.toggle('d-none', visibleCount > 0);
        }
    }
</script>
@else

<!-- Filter & Search Section Header -->
<div class="expert-search-section">
    <div class="container" style="max-width: 1280px;">
        <div class="row align-items-center">
            <div class="col-lg-2 col-md-3 col-12 d-flex justify-content-between align-items-center mb-2 mb-md-0">
                <h1 class="font-20 font-weight-bold mb-0">Talk to {{ucfirst($professionTitle)}}</h1>
                <div class="searchIcon1 d-md-none">
                    <i id="searchIcon" class="fa-solid fa-filter text-primary font-18 cursor-pointer" onClick="toggleSearchBox()"></i>
                    <i id="closeIcon" class="fa-solid fa-xmark close-icon d-none font-18 cursor-pointer" onClick="toggleSearchBox()"></i>
                </div>
            </div>

            <div class="col-lg-2 col-md-3 col-12 d-none d-md-block" id="searchExpert">
                <form action="{{ route('front.talkList') }}" method="GET">
                    <div class="search-box">
                        <input value="{{ isset($searchTerm) ? $searchTerm : '' }}"
                            class="form-control" name="s"
                            placeholder="Search..." type="search" autocomplete="off">
                        <button type="submit" class="search-btn" id="search-button">
                            <i class="fa fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-lg-2 col-md-2 col-6 d-none d-md-block pl-md-1" id="sortExpert">
                <select class="form-control" name="sortBy" onchange="onSortExpertList()" id="psychicOrderBy">
                    <option value="1" {{ $sortBy == '1' ? 'selected' : '' }}>Sort Filter</option>
                    <option value="experienceLowToHigh" {{ $sortBy == 'experienceLowToHigh' ? 'selected' : '' }}>Low Experience</option>
                    <option value="experienceHighToLow" {{ $sortBy == 'experienceHighToLow' ? 'selected' : '' }}>High Experience</option>
                    <option value="priceLowToHigh" {{ $sortBy == 'priceLowToHigh' ? 'selected' : '' }}>Lowest Price</option>
                    <option value="priceHighToLow" {{ $sortBy == 'priceHighToLow' ? 'selected' : '' }}>Highest Price</option>
                </select>
            </div>

            <div class="col-lg-2 col-md-2 col-6 d-none d-md-block pl-md-1" id="filterAstrologerType">
                <select name="astrologerType" onchange="onFilterAstrologerTypeList()" class="form-control" id="astrologerTypes">
                    <option value="0" {{ empty($astrologerType) || $astrologerType == '0' ? 'selected' : '' }}>All Astrologer Types</option>
                    @if(isset($getAstrologerType))
                    @foreach ($getAstrologerType as $type)
                    <option value="{{ $type->name }}" {{ (isset($astrologerType) && ($astrologerType == $type->name || $astrologerType == $type->id)) ? 'selected' : '' }}>
                        {{ $type->name }}
                    </option>
                    @endforeach
                    @endif
                </select>
            </div>

            <div class="col-lg-2 col-md-2 col-6 d-none d-md-block pl-md-1" id="filterExpertCategory">
                <select name="astrologerCategoryId" onchange="onFilterExpertCategoryList()" class="form-control" id="psychicCategories">
                    <option value="0" {{ $astrologerCategoryId == '0' ? 'selected' : '' }}>All Categories</option>
                    @foreach ($getAstrologerCategory as $category)
                    <option value="{{ $category['id'] }}" {{ $astrologerCategoryId == $category['id'] ? 'selected' : '' }}>
                        {{ $category['name'] }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-2 col-md-2 col-12 d-none d-md-block pl-md-1" id="clear">
                <button type="button" id="clearButton" class="btn w-100">
                    <i class="fa-solid fa-rotate-left font-12"></i> Clear
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Main Page Background Container -->
<div class="astrolist-page-wrapper">
    <div class="container" style="max-width: 1280px;">
        <div class="py-4">
            <div id="expert-list">
                @foreach ($getAstrologer as $astrologer)
                <div id="ATAAIOfferTile" class="psychic-card expertOnline ask-guruji" data-astrologer-id="{{ $astrologer['id'] }}" data-astrologer-name="{{ $astrologer['name'] }}">
                    <a href="{{ route('front.astrologerDetails',  ['slug' => $astrologer['slug']]) }}" class="text-decoration-none">
                        @if ($astrologer['is_boosted']== 1)
                        <span class="must-try-badge font-10 position-absolute font-weight-semi text-center align-items-center justify-content-center text-white">Sponsored</span>
                        @endif
                        <ul class="list-unstyled d-flex mb-0">
                            <li class="mr-3 position-relative psychic-presence status-online" data-status="online">
                                <div class="psyich-img position-relative">
                                    @if ($astrologer['profileImage'])
                                    <img width="85" height="85" style="border-radius:50%;" loading="lazy" src="{{ Str::startsWith($astrologer['profileImage'], ['http://','https://']) ? $astrologer['profileImage'] : '/' . $astrologer['profileImage'] }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $astrologer['profileImage'] }}')" />
                                    @else
                                    <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}" width="85" height="85" style="border-radius:50%;">
                                    @endif
                                </div>
                                @if($astrologer['callStatus']=='Busy')
                                <div class="status-badge specific-Clr-Busy" title="Online"></div>
                                <div class="status-badge-txt text-center specific-Clr-Busy"><span
                                        id="" title="Online"
                                        class="status-badge-txt specific-Clr-Busy tooltipex">{{ $astrologer['callStatus'] }}</span>
                                </div>
                                @elseif($astrologer['callStatus']=='Offline' || empty($astrologer['callStatus']))
                                @if($astrologer['callStatus']=='Offline' && $astrologer['emergencyCallStatus'])
                                <div class="status-badge specific-Clr-Busy" title="Emergency"></div>
                                <div class="status-badge-txt text-center specific-Clr-Busy"><span
                                        id="" title="Emergency"
                                        class="status-badge-txt specific-Clr-Busy tooltipex">Emergency</span>
                                </div>
                                @else
                                <div class="status-badge specific-Clr-Offline" title="Offline"></div>
                                <div class="status-badge-txt text-center specific-Clr-Offline"><span
                                        id="" title="Online"
                                        class="status-badge-txt specific-Clr-Offline tooltipex">{{ $astrologer['callStatus'] ?? 'Offline'}}</span>
                                </div>
                                @endif
                                @else

                                <div class="status-badge specific-Clr-Online" title="Online"></div>
                                <div class="status-badge-txt text-center specific-Clr-Online"><span
                                        id="" title="Online"
                                        class="status-badge-txt specific-Clr-Online tooltipex">{{ $astrologer['callStatus'] }}</span>
                                </div>
                                @endif
                            </li>

                            <li class=" w-100 colorblack">
                                <span class="colorblack font-weight-bold font16 mt-0 ml-0 mr-0 mb-0 p-0 text-capitalize d-block" data-toggle="tooltip" title="" style="font-weight: bold;color: #495057 !important;">{{ $astrologer['name'] }}
                                    <svg id="Layer_1" fill="#495057" height="16" width="16" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 106.11 122.88">
                                        <defs>
                                            <style>
                                                .cls-1 {
                                                    fill-rule: evenodd;
                                                }
                                            </style>
                                        </defs>
                                        <title>secure</title>
                                        <path class="cls-1" d="M56.36,2.44A104.34,104.34,0,0,0,79.77,13.9a48.25,48.25,0,0,0,19.08,2.57l6.71-.61.33,6.74c1.23,24.79-2.77,46.33-11.16,63.32C86,103.6,72.58,116.37,55.35,122.85l-4.48,0c-16.84-6.15-30.16-18.57-39-36.47C3.62,69.58-.61,47.88.07,22l.18-6.65,6.61.34A64.65,64.65,0,0,0,28.23,13.5,60.59,60.59,0,0,0,48.92,2.79L52.51,0l3.85,2.44ZM52.93,19.3C66.46,27.88,78.68,31.94,89.17,31,91,68,77.32,96.28,53.07,105.41c-23.43-8.55-37.28-35.85-36.25-75,12.31.65,24.4-2,36.11-11.11ZM45.51,61.61a28.89,28.89,0,0,1,2.64,2.56,104.48,104.48,0,0,1,8.27-11.51c8.24-9.95,5.78-9.3,17.21-9.3L72,45.12a135.91,135.91,0,0,0-11.8,15.3,163.85,163.85,0,0,0-10.76,17.9l-1,1.91-.91-1.94a47.17,47.17,0,0,0-6.09-9.87,33.4,33.4,0,0,0-7.75-7.12c1.49-4.89,8.59-2.38,11.77.31Zm7.38-53.7c17.38,11,33.07,16.22,46.55,15,2.35,47.59-15.23,82.17-46.37,93.9C23,105.82,5.21,72.45,6.53,22.18,22.34,23,37.86,19.59,52.89,7.91Z" />
                                    </svg></span>
                                <span class="font-13 d-block color-red">
                                    <img src="{{ asset('public/frontend/homeimage/horoscope2.svg') }}" height="16" width="16" alt="">&nbsp;
                                    {{ implode(' | ', array_slice(explode(',', $astrologer['primarySkill']), 0, 3)) }}

                                </span>

                                <span class="font-13 d-block exp-language">
                                    <img src="{{ asset('public/frontend/homeimage/language-icon.svg') }}" height="16" width="16" alt="">&nbsp;
                                    {{ implode(' • ',  array_slice(explode(',', $astrologer['languageKnown']), 0, 3)) }}</span>
                                <span class="font-13 d-block"> <img src="{{ asset('public/frontend/homeimage/experience-expert-icon.svg') }}" height="16" width="16" alt="">&nbsp; Experience :{{ $astrologer['experienceInYears'] }} Years</span>

                                @if($astrologer['emergencyCallStatus'])
                                <span class="font-13 font-weight-semi-bold d-flex"> &nbsp; &nbsp;
                                    <span
                                        class="exprt-price mr-2">
                                        <i class="fa-solid fa-phone mr-1"></i>
                                        @if($walletType == 'coin')
                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                        @else
                                        {{ $currency['value'] }}
                                        @endif
                                        {{ $astrologer['emergency_audio_charge'] }}</span><i
                                        class="fa-solid fa-video mt-1 mr-1"></i>
                                    @if($walletType == 'coin')
                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                    @else
                                    {{ $currency['value'] }}
                                    @endif
                                    {{ $astrologer['emergency_video_charge'] }}</span>
                                @elseif ($isFreeAvailable == true)
                                <span class="font-13 font-weight-semi-bold d-flex"> <span
                                        class="exprt-price">&nbsp;<del>
                                            @if($walletType == 'coin')
                                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                            {{ $currency['value'] }}
                                            @endif
                                            {{ $astrologer['charge'] }}</del>/Min</span>
                                    <span class="free-badge text-uppercase color-red ml-2">Free</span></span>
                                @else
                                <span class="font-13 font-weight-semi-bold d-flex"> &nbsp; &nbsp;
                                    <span
                                        class="exprt-price mr-2">
                                        <i class="fa-solid fa-phone mr-1"></i>
                                        @if($walletType == 'coin')
                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                        @else
                                        {{ $currency['value'] }}
                                        @endif
                                        {{ $astrologer['charge'] }}</span><i
                                        class="fa-solid fa-video mt-1 mr-1"></i>
                                    @if($walletType == 'coin')
                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                    @else
                                    {{ $currency['value'] }}
                                    @endif
                                    {{ $astrologer['videoCallRate'] }}</span>
                                @endif
                            </li>
                        </ul>
                    </a>

                    <div class="d-flex align-items-end position-relative mt-2">
                            <div class="d-block w-100">
                                <div class="row align-items-center">
                                    <div class="psy-review-section col-12 col-sm-3 col-md-3 px-1 mb-2 mb-sm-0">
                                        <div>
                                            <span class="colorblack font-12 m-0 p-0 d-block">
                                                <span style="color: #495057;font-size: 14px;font-weight: bold;">{{ $astrologer['rating'] }}</span>
                                                <span>
                                                    @for ($i = 1; $i <= 5; $i++)
                                                        @if ($i <=$astrologer['rating'])
                                                        <i class="fas fa-star filled-star" style="font-size:10px"></i>
                                                        @else
                                                        <i class="far fa-star empty-star" style="font-size:10px"></i>
                                                        @endif
                                                        @endfor
                                                </span>
                                            </span>
                                        </div>
                                        <div><span style="color: gray;font-size: 12px">{{ $astrologer['totalOrder'] ?? 0 }} Sessions</span></div>
                                    </div>
                                    <div class="col-4 col-sm-3 col-md-3 responsiveCallBtn mt-1 px-1">
                                        @if($astrologer['callStatus']=='Busy' || $astrologer['callStatus']=='Offline' || empty($astrologer['callStatus']))
                                        @if($astrologer['emergencyCallStatus'] && $astrologer['callStatus']=='Offline')
                                        <a class="btn-block btn btn-call btn-audio-call align-items-center " role="button"
                                            data-toggle="modal"
                                            @if (!authcheck()) data-target="#loginSignUp" @else data-target="#callintake" @endif
                                            id="audio-call-btn"><i class="fa-solid fa-phone"></i>&nbsp;Call
                                        </a>
                                        @else
                                        <a class="btn-block btn btn-call align-items-center " style="font-size: 13px !important;">{{ $astrologer['callStatus'] ?? 'Offline'}}</a>
                                        @endif
                                        @elseif($astrologer['call_sections']==0 || $Callsection['value']==0)
                                        <a class="btn-block btn btn-call align-items-center disabled" style="background: #495057 !important;color: #ffffff !important;border-color: #ffffff !important;"><i class="fa-solid fa-phone"></i>&nbsp;Call
                                        </a>
                                        @else
                                        <a class="btn-block btn btn-call btn-audio-call align-items-center " role="button"
                                            data-toggle="modal"
                                            @if (!authcheck()) data-target="#loginSignUp" @else data-target="#callintake" @endif
                                            id="audio-call-btn"><i class="fa-solid fa-phone"></i>&nbsp;Call
                                        </a>
                                        @endif
                                    </div>
                                    <div class="col-4 col-sm-3 col-md-3 responsiveVideoBtn mt-1 px-1">
                                        @if($astrologer['callStatus']=='Busy' || $astrologer['callStatus']=='Offline' || empty($astrologer['callStatus']))
                                        @if($astrologer['emergencyCallStatus'] && $astrologer['callStatus']=='Offline')
                                        <a class="btn-block btn btn-call btn-video-call align-items-center" role="button"
                                            data-toggle="modal"
                                            @if (!authcheck()) data-target="#loginSignUp" @else data-target="#callintake" @endif
                                            id="video-call-btn"><i class="fa-solid fa-video"></i> &nbsp;Call
                                        </a>
                                        @else
                                        <a class="btn-block btn btn-call align-items-center " style="font-size: 13px !important;">{{ $astrologer['callStatus'] ?? 'Offline'}}</a>
                                        @endif
                                        @elseif($astrologer['call_sections']==0 || $Callsection['value']==0)
                                        <a class="btn-block btn btn-call align-items-center disabled" style="background: #495057 !important;color: #ffffff !important;border-color: #ffffff !important;"><i class="fa-solid fa-video"></i>&nbsp;Call
                                        </a>
                                        @else
                                        <a class="btn-block btn btn-call btn-video-call align-items-center" role="button"
                                            data-toggle="modal"
                                            @if (!authcheck()) data-target="#loginSignUp" @else data-target="#callintake" @endif
                                            id="video-call-btn"><i class="fa-solid fa-video"></i> &nbsp;Call
                                        </a>
                                        @endif
                                    </div>
                                    <div class="col-4 col-sm-3 col-md-3 responsiveChatBtn mt-1 px-1">
                                        @if(($astrologer['chatStatus'] ?? '') == 'Busy' || ($astrologer['chatStatus'] ?? '') == 'Offline' || empty($astrologer['chatStatus']))
                                        @if(($astrologer['emergencyChatStatus'] ?? false) && ($astrologer['chatStatus'] ?? '') == 'Offline')
                                        <a class="btn-block btn btn-call btn-chat-connect align-items-center" role="button"
                                            data-toggle="modal"
                                            @if (!authcheck()) data-target="#loginSignUp" @else data-target="#intake" @endif>
                                            <svg id="Layer_1" height="14" width="14" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 122.88 113.94">
                                                <path class="cls-1" fill="currentColor" d="M3.77,0H119.11a3.79,3.79,0,0,1,3.77,3.77V80.94a3.79,3.79,0,0,1-3.77,3.78H61.44l-29.1,21.62c-9.61,9.13-16.08,11.45-15.15-1V84.72H3.77A3.79,3.79,0,0,1,0,80.94V3.77A3.79,3.79,0,0,1,3.77,0ZM62.92,34.34a7.12,7.12,0,1,1-7.12,7.11,7.11,7.11,0,0,1,7.12-7.11Zm27.19,0A7.12,7.12,0,1,1,83,41.45a7.11,7.11,0,0,1,7.11-7.11Zm-54.39,0a7.12,7.12,0,1,1-7.11,7.11,7.11,7.11,0,0,1,7.11-7.11Z" />
                                            </svg>&nbsp;Chat
                                        </a>
                                        @else
                                        <a class="btn-block btn btn-call align-items-center " style="font-size: 13px !important;">{{ $astrologer['chatStatus'] ?? 'Offline'}}</a>
                                        @endif
                                        @elseif(($astrologer['chat_sections'] ?? 1) == 0 || (isset($Chatsection) && $Chatsection->value == 0))
                                        <a class="btn-block btn btn-call align-items-center disabled" style="background: #495057 !important;color: #ffffff !important;border-color: #ffffff !important;">
                                            <svg id="Layer_1" height="14" width="14" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 122.88 113.94">
                                                <path class="cls-1" fill="currentColor" d="M3.77,0H119.11a3.79,3.79,0,0,1,3.77,3.77V80.94a3.79,3.79,0,0,1-3.77,3.78H61.44l-29.1,21.62c-9.61,9.13-16.08,11.45-15.15-1V84.72H3.77A3.79,3.79,0,0,1,0,80.94V3.77A3.79,3.79,0,0,1,3.77,0ZM62.92,34.34a7.12,7.12,0,1,1-7.12,7.11,7.11,7.11,0,0,1,7.12-7.11Zm27.19,0A7.12,7.12,0,1,1,83,41.45a7.11,7.11,0,0,1,7.11-7.11Zm-54.39,0a7.12,7.12,0,1,1-7.11,7.11,7.11,7.11,0,0,1,7.11-7.11Z" />
                                            </svg>&nbsp;Chat
                                        </a>
                                        @else
                                        <a class="btn-block btn btn-call btn-chat-connect align-items-center" role="button"
                                            data-toggle="modal"
                                            @if (!authcheck()) data-target="#loginSignUp" @else data-target="#intake" @endif>
                                            <svg id="Layer_1" height="14" width="14" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 122.88 113.94">
                                                <path class="cls-1" fill="currentColor" d="M3.77,0H119.11a3.79,3.79,0,0,1,3.77,3.77V80.94a3.79,3.79,0,0,1-3.77,3.78H61.44l-29.1,21.62c-9.61,9.13-16.08,11.45-15.15-1V84.72H3.77A3.79,3.79,0,0,1,0,80.94V3.77A3.79,3.79,0,0,1,3.77,0ZM62.92,34.34a7.12,7.12,0,1,1-7.12,7.11,7.11,7.11,0,0,1,7.12-7.11Zm27.19,0A7.12,7.12,0,1,1,83,41.45a7.11,7.11,0,0,1,7.11-7.11Zm-54.39,0a7.12,7.12,0,1,1-7.11,7.11,7.11,7.11,0,0,1,7.11-7.11Z" />
                                            </svg>&nbsp;Chat
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                </div>
                @endforeach
            </div>

            @if ($getAstrologer->hasMorePages())
            <div class="text-center mt-5 mb-4">
                <button id="load-more" class="btn-load-more" data-next-page="{{ $getAstrologer->currentPage() + 1 }}">Load More</button>
            </div>
            @endif
        </div>
    </div>
</div>
@endif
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
            let astrologerType = $('select[name="astrologerType"]').val();
            let searchTerm = $('input[name="s"]').val();

            let url = new URL(nextPageUrl, window.location.origin);
            if (sortBy) url.searchParams.set('sortBy', sortBy);
            if (astrologerCategoryId) url.searchParams.set('astrologerCategoryId', astrologerCategoryId);
            if (astrologerType && astrologerType !== '0') url.searchParams.set('astrologerType', astrologerType);
            if (searchTerm) url.searchParams.set('s', searchTerm);

            $.ajax({
                url: url.toString(),
                type: "GET",
                success: function(response) {
                    if (response.getAstrologer && response.getAstrologer.data.length > 0) {
                        var html = '';
                        response.getAstrologer.data.forEach(function(astrologer) {
                            html += `
                            <div id="ATAAIOfferTile" class="psychic-card expertOnline ask-guruji" data-astrologer-id="${astrologer.id}" data-astrologer-name="${astrologer.name}">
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
                                            ${astrologer.callStatus === 'Busy' ? `
                                                <div class="status-badge specific-Clr-Busy" title="Online"></div>
                                                <div class="status-badge-txt text-center specific-Clr-Busy">
                                                    <span class="status-badge-txt specific-Clr-Busy tooltipex">${astrologer.callStatus}</span>
                                                </div>
                                            ` : (astrologer.callStatus === 'Offline' && astrologer.emergencyCallStatus) ?`
                                                <div class="status-badge specific-Clr-Busy" title="Online"></div>
                                                <div class="status-badge-txt text-center specific-Clr-Busy">
                                                    <span class="status-badge-txt specific-Clr-Busy tooltipex">Emergency</span>
                                                </div>
                                            ` : (astrologer.callStatus === 'Offline' || !astrologer.callStatus) ? `
                                                <div class="status-badge specific-Clr-Offline" title="Offline"></div>
                                                <div class="status-badge-txt text-center specific-Clr-Offline">
                                                    <span class="status-badge-txt specific-Clr-Offline tooltipex">${astrologer.callStatus || 'Offline'}</span>
                                                </div>
                                            ` : `
                                                <div class="status-badge specific-Clr-Online" title="Online"></div>
                                                <div class="status-badge-txt text-center specific-Clr-Online">
                                                    <span class="status-badge-txt specific-Clr-Online tooltipex">${astrologer.callStatus}</span>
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
                                            ${astrologer.emergencyCallStatus ? `
                                                <span class="font-13 font-weight-semi-bold d-flex">
                                                    &nbsp; &nbsp;
                                                    <span class="exprt-price mr-2">
                                                        <i class="fa-solid fa-phone mr-1"></i>${astrologer.emergency_audio_charge}
                                                    </span>
                                                    <i class="fa-solid fa-video mt-1 mr-1"></i>${astrologer.emergency_video_charge}
                                                </span>
                                            `: (astrologer.isFreeAvailable) ? `
                                                <span class="font-13 font-weight-semi-bold d-flex">
                                                    <span class="exprt-price">
                                                        &nbsp; <del> ${astrologer.charge}</del>/Min
                                                    </span>
                                                    <span class="free-badge text-uppercase color-red ml-2">Free</span>
                                                </span>
                                            ` : `
                                                <span class="font-13 font-weight-semi-bold d-flex">
                                                    &nbsp; &nbsp;
                                                    <span class="exprt-price mr-2">
                                                        <i class="fa-solid fa-phone mr-1"></i>${astrologer.charge}
                                                    </span>
                                                    <i class="fa-solid fa-video mt-1 mr-1"></i>${astrologer.videoCallRate}
                                                </span>
                                            `}
                                        </li>
                                    </ul>
                                </a>
                                <div class="d-flex align-items-end position-relative mt-2">
                                        <div class="d-block w-100">
                                            <div class="row align-items-center">
                                                <div class="psy-review-section col-12 col-sm-3 col-md-3 px-1 mb-2 mb-sm-0">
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
                                                <div class="col-4 col-sm-3 col-md-3 responsiveCallBtn mt-1 px-1">
                                                    ${astrologer.callStatus === 'Offline' && astrologer.emergencyCallStatus ? `
                                                        <a class="btn-block btn btn-call btn-audio-call align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#callintake"'}>
                                                            <i class="fa-solid fa-phone"></i>&nbsp;Call
                                                        </a>
                                                    ` : (astrologer.callStatus === 'Busy' || astrologer.callStatus === 'Offline' || !astrologer.callStatus ? `
                                                        <a class="btn-block btn btn-call align-items-center" style="font-size: 13px !important;">
                                                            ${astrologer.callStatus || 'Offline'}
                                                        </a>
                                                    ` : `
                                                        <a class="btn-block btn btn-call btn-audio-call align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#callintake"'}>
                                                            <i class="fa-solid fa-phone"></i>&nbsp;Call
                                                        </a>
                                                    `)}
                                                </div>
                                                <div class="col-4 col-sm-3 col-md-3 responsiveVideoBtn mt-1 px-1">
                                                    ${astrologer.callStatus === 'Offline' && astrologer.emergencyCallStatus ? `
                                                        <a class="btn-block btn btn-call btn-video-call align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#callintake"'}>
                                                            <i class="fa-solid fa-video"></i>&nbsp;Call
                                                        </a>
                                                    ` : (astrologer.callStatus === 'Busy' || astrologer.callStatus === 'Offline' || !astrologer.callStatus ? `
                                                        <a class="btn-block btn btn-call align-items-center" style="font-size: 13px !important;">
                                                            ${astrologer.callStatus || 'Offline'}
                                                        </a>
                                                    ` : `
                                                        <a class="btn-block btn btn-call btn-video-call align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#callintake"'}>
                                                            <i class="fa-solid fa-video"></i>&nbsp;Call
                                                        </a>
                                                    `)}
                                                </div>
                                                <div class="col-4 col-sm-3 col-md-3 responsiveChatBtn mt-1 px-1">
                                                    ${astrologer.chatStatus === 'Offline' && astrologer.emergencyChatStatus ? `
                                                        <a class="btn-block btn btn-call btn-chat-connect align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#intake"'}>
                                                            <svg id="Layer_1" height="14" width="14" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 122.88 113.94">
                                                                <path class="cls-1" fill="currentColor" d="M3.77,0H119.11a3.79,3.79,0,0,1,3.77,3.77V80.94a3.79,3.79,0,0,1-3.77,3.78H61.44l-29.1,21.62c-9.61,9.13-16.08,11.45-15.15-1V84.72H3.77A3.79,3.79,0,0,1,0,80.94V3.77A3.79,3.79,0,0,1,3.77,0ZM62.92,34.34a7.12,7.12,0,1,1-7.12,7.11,7.11,7.11,0,0,1,7.12-7.11Zm27.19,0A7.12,7.12,0,1,1,83,41.45a7.11,7.11,0,0,1,7.11-7.11Zm-54.39,0a7.12,7.12,0,1,1-7.11,7.11,7.11,7.11,0,0,1,7.11-7.11Z" />
                                                            </svg>&nbsp;Chat
                                                        </a>
                                                    ` : (astrologer.chatStatus === 'Busy' || astrologer.chatStatus === 'Offline' || !astrologer.chatStatus ? `
                                                        <a class="btn-block btn btn-call align-items-center" style="font-size: 13px !important;">
                                                            ${astrologer.chatStatus || 'Offline'}
                                                        </a>
                                                    ` : `
                                                        <a class="btn-block btn btn-call btn-chat-connect align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#intake"'}>
                                                            <svg id="Layer_1" height="14" width="14" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 122.88 113.94">
                                                                <path class="cls-1" fill="currentColor" d="M3.77,0H119.11a3.79,3.79,0,0,1,3.77,3.77V80.94a3.79,3.79,0,0,1-3.77,3.78H61.44l-29.1,21.62c-9.61,9.13-16.08,11.45-15.15-1V84.72H3.77A3.79,3.79,0,0,1,0,80.94V3.77A3.79,3.79,0,0,1,3.77,0ZM62.92,34.34a7.12,7.12,0,1,1-7.12,7.11,7.11,7.11,0,0,1,7.12-7.11Zm27.19,0A7.12,7.12,0,1,1,83,41.45a7.11,7.11,0,0,1,7.11-7.11Zm-54.39,0a7.12,7.12,0,1,1-7.11,7.11,7.11,7.11,0,0,1,7.11-7.11Z" />
                                                            </svg>&nbsp;Chat
                                                        </a>
                                                    `)}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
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

    function setupPhotonFallback(input, latEl, lngEl) {
        if (!input || input.dataset.photonBound) return;
        input.dataset.photonBound = "true";

        var dropdown = document.createElement('div');
        dropdown.className = 'photon-autocomplete-dropdown shadow-sm border rounded';
        dropdown.style.cssText = 'position: absolute; z-index: 99999; max-height: 220px; overflow-y: auto; display: none; top: 100%; left: 0; right: 0; background: #ffffff; box-shadow: 0 10px 25px rgba(0,0,0,0.15); border-radius: 12px; margin-top: 4px;';
        
        var parent = input.parentNode;
        if (getComputedStyle(parent).position === 'static') {
            parent.style.position = 'relative';
        }
        parent.appendChild(dropdown);

        var timeout = null;
        input.addEventListener('input', function() {
            var query = input.value.trim();
            if (query.length < 2) {
                dropdown.style.display = 'none';
                return;
            }
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                fetch('https://photon.komoot.io/api/?q=' + encodeURIComponent(query) + '&limit=5')
                    .then(function(res) { return res.json(); })
                    .then(function(data) {
                        dropdown.innerHTML = '';
                        if (!data || !data.features || data.features.length === 0) {
                            dropdown.style.display = 'none';
                            return;
                        }
                        data.features.forEach(function(feat) {
                            var props = feat.properties || {};
                            var coords = (feat.geometry && feat.geometry.coordinates) ? feat.geometry.coordinates : [0, 0];
                            var item = document.createElement('div');
                            item.style.cssText = 'padding: 10px 14px; cursor: pointer; font-size: 13px; font-weight: 600; color: #1e293b; border-bottom: 1px solid #f1f5f9; transition: background 0.15s ease;';
                            
                            var parts = [props.name, props.city || props.town || props.state, props.country].filter(Boolean);
                            var placeName = parts.join(', ');
                            item.innerText = placeName;
                            
                            item.onmouseenter = function() { this.style.background = '#fff8cc'; };
                            item.onmouseleave = function() { this.style.background = '#ffffff'; };
                            
                            item.onclick = function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                input.value = placeName;
                                if (latEl) latEl.value = coords[1];
                                if (lngEl) lngEl.value = coords[0];
                                dropdown.style.display = 'none';
                            };
                            dropdown.appendChild(item);
                        });
                        dropdown.style.display = 'block';
                    })
                    .catch(function() { dropdown.style.display = 'none'; });
            }, 250);
        });

        document.addEventListener('click', function(e) {
            if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    }

    function initializeAutocomplete(inputId) {
        var input = document.getElementById(inputId);
        if(!input) return;
        var originLatitude = document.getElementById('latitude');
        var originLongitude = document.getElementById('longitude');

        if (typeof google === 'object' && typeof google.maps === 'object' && typeof google.maps.places === 'object') {
            try {
                var autocomplete = new google.maps.places.Autocomplete(input);
                autocomplete.addListener('place_changed', function(event) {
                    var place = autocomplete.getPlace();
                    if (place && place.geometry) {
                        if (originLatitude) originLatitude.value = place.geometry.location.lat();
                        if (originLongitude) originLongitude.value = place.geometry.location.lng();
                    }
                });
            } catch(e) {}
        }
        setupPhotonFallback(input, originLatitude, originLongitude);
    }
    initializeAutocomplete('BirthPlace');
</script>

<script>
    function toggleSearchBox() {
        var screenWidth = window.innerWidth || document.documentElement.clientWidth || document.body.clientWidth;
        var searchExpertDiv = document.getElementById('searchExpert');
        var sortExpertDiv = document.getElementById('sortExpert');
        var filterAstrologerTypeDiv = document.getElementById('filterAstrologerType');
        var filterExpertCategoryDiv = document.getElementById('filterExpertCategory');
        var searchIcon = document.getElementById('searchIcon');
        var closeIcon = document.getElementById('closeIcon');

        if (screenWidth <= 576) {
            if (searchExpertDiv.classList.contains('d-none')) {
                searchExpertDiv.classList.remove('d-none');
                sortExpertDiv.classList.remove('d-none');
                if (filterAstrologerTypeDiv) filterAstrologerTypeDiv.classList.remove('d-none');
                filterExpertCategoryDiv.classList.remove('d-none');
                searchIcon.classList.add('d-none');
                closeIcon.classList.remove('d-none');
            } else {
                searchExpertDiv.classList.add('d-none');
                sortExpertDiv.classList.add('d-none');
                if (filterAstrologerTypeDiv) filterAstrologerTypeDiv.classList.add('d-none');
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

    function onFilterAstrologerTypeList() {
        var astrologerType = $('#astrologerTypes').val();
        var url = new URL(window.location.href);
        if (astrologerType && astrologerType !== '0') {
            url.searchParams.set('astrologerType', astrologerType);
        } else {
            url.searchParams.delete('astrologerType');
        }
        window.location.href = url.toString();
    }

    function onFilterExpertCategoryList() {
        var astrologerCategoryId = $('#psychicCategories').val();
        var url = new URL(window.location.href);
        if (astrologerCategoryId && astrologerCategoryId !== '0') {
            url.searchParams.set('astrologerCategoryId', astrologerCategoryId);
        } else {
            url.searchParams.delete('astrologerCategoryId');
        }
        window.location.href = url.toString();
    }

    function onSortExpertList() {
        var sortBy = $('#psychicOrderBy').val();
        var url = new URL(window.location.href);
        if (sortBy && sortBy !== '1') {
            url.searchParams.set('sortBy', sortBy);
        } else {
            url.searchParams.delete('sortBy');
        }
        window.location.href = url.toString();
    }
</script>

@php
$token = session()->get('token');
@endphp

<script>
    function sendMessage(senderId, receiverId, message, isEndMessage, attachementPath) {
        if (typeof firebase === 'undefined' || !firebase.firestore) return;
        const firestore = firebase.firestore();
        const chatRef = firestore.collection('chats').doc(`${receiverId}_${senderId}`).collection('userschat').doc(
            receiverId).collection('messages');
        const timestamp = new Date();
        const messageId = chatRef.doc().id;

        chatRef.doc(messageId).set({
                id: null,
                createdAt: timestamp,
                invitationAcceptDecline: null,
                isDelete: false,
                isEndMessage: isEndMessage,
                isRead: false,
                messageId: messageId,
                reqAcceptDecline: null,
                status: null,
                updatedAt: timestamp,
                url: null,
                userId1: senderId,
                userId2: receiverId,
                message: message,
                attachementPath: attachementPath,
            })
            .then(() => {})
            .catch((error) => {
                console.error("Error sending message: ", error);
            });
    }

    $(document).ready(function() {
        $(document).on('change', '.duration-radio-group input[type="radio"], .call-mode-toggle input[type="radio"]', function() {
            var $group = $(this).closest('.btn-group-toggle');
            $group.find('label.btn').removeClass('active');
            $(this).closest('label.btn').addClass('active');
        });

        @if($getAstrologer)
        $(document).on('click', '.btn-audio-call', function() {
            var astrologerCard = $(this).closest('.psychic-card');
            var astrologerId = astrologerCard.data('astrologer-id');
            $('#callintakeForm #astroId').val(astrologerId);
            $('#callintakeForm #astro_id').val(astrologerId);
            $("#call_type").val(10);
            var astroChargeText = astrologerCard.find('.exprt-price').first().text().trim();
            var astroCharge = parseFloat(astroChargeText.match(/[\d.]+/));
            $('#astrocharge').val(astroCharge);
        });

        $(document).on('click', '.btn-video-call', function() {
            var astrologerCard = $(this).closest('.psychic-card');
            var astrologerId = astrologerCard.data('astrologer-id');
            $('#callintakeForm #astroId').val(astrologerId);
            $('#callintakeForm #astro_id').val(astrologerId);
            $("#call_type").val(11);
            var astroChargeText = astrologerCard.find('.exprt-price').last().text().trim();
            var astroCharge = parseFloat(astroChargeText.match(/[\d.]+/));
            $('#astrocharge').val(astroCharge);
        });

        $(document).on('click', '.btn-chat-connect', function() {
            var astrologerCard = $(this).closest('.psychic-card');
            var astrologerId = astrologerCard.data('astrologer-id');
            var astrologerName = astrologerCard.data('astrologer-name');

            var astroChargeText = astrologerCard.find('.exprt-price').first().text().trim();
            var astroCharge = parseFloat(astroChargeText.match(/[\d.]+/)) || 0;

            $('#intakeForm #astroId').val(astrologerId);
            $('#intakeForm #astroId_snake').val(astrologerId);
            $('#intakeForm #astroName').val(astrologerName);
            $('#intakeForm #astroCharge').val(astroCharge);
        });
        @endif

        $('#intakeBtn').click(function(e) {
            e.preventDefault();

            var form = document.getElementById('intakeForm');
            if (form.checkValidity() === false) {
                form.reportValidity();
                return;
            }

            $('#intakeBtn').hide();
            $('#loaderintakeBtn').show();
            setTimeout(function() {
                $('#intakeBtn').show();
                $('#loaderintakeBtn').hide();
            }, 3000);

            var astrocharge = $("#astroCharge").val();

            <?php
            $wallet_amount = '';
            if (authcheck()) {
                $wallet_amount = $walletAmount;
            }
            ?>

            var formData = $('#intakeForm').serialize();
            var urlParams = new URLSearchParams(formData);
            var chat_duration = parseInt(urlParams.get('chat_duration')) || 300;
            var chat_duration_minutes = Math.ceil(chat_duration / 60);
            var total_charge = astrocharge * chat_duration_minutes;
            var isFreeAvailable = "{{ $isFreeAvailable }}";
            var wallet_amount = "{{ $wallet_amount }}";

            var astrologerId = $('#intakeForm #astroId').val();
            @if(authcheck())
            var userId = "{{authcheck()['id']}}";
            @endif
            var formDatas = $('#intakeForm').serializeArray();
            var name = formDatas.find(item => item.name === 'name')?.value || '';
            var gender = formDatas.find(item => item.name === 'gender')?.value || '';
            var birthDate = formDatas.find(item => item.name === 'birthDate')?.value || '';
            var birthTime = formDatas.find(item => item.name === 'birthTime')?.value || '';
            var birthPlace = formDatas.find(item => item.name === 'birthPlace')?.value || '';
            var maritalStatus = formDatas.find(item => item.name === 'maritalStatus')?.value || '';
            var topicOfConcern = formDatas.find(item => item.name === 'topicOfConcern')?.value || '';

            @if($getAstrologer)
            var astrologerName = $('#astroName').val();
            var message = `Hi ${astrologerName},
                Below are my details:

                Name: ${name},
                Gender: ${gender},
                DOB: ${birthDate},
                TOB: ${birthTime},
                POB: ${birthPlace},
                Marital status: ${maritalStatus},
                TOPIC: ${topicOfConcern}

                This is an automated message to confirm that chat has started.`;
            @endif

            $.ajax({
                url: "{{ route('api.checkChatSessionTaken', ['token' => $token]) }}",
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (!response.recordList)
                        chatRequestWallet();
                    else
                        toastr.error('Your request is already there');
                },
                error: function(xhr, status, error) {
                    toastr.error(xhr.responseText);
                }
            });

            function chatRequestWallet() {
                if (isFreeAvailable != true) {
                    if (total_charge <= wallet_amount) {
                        AddChatRequestFunc(formData)
                    } else {
                        toastr.error('Insufficient balance. Please recharge your wallet.');
                        window.location.href = "{{ route('front.walletRecharge') }}";
                    }
                } else {
                    AddChatRequestFunc(formData)
                }
            }

            function AddChatRequestFunc(formData) {
                $.ajax({
                    url: "{{ route('api.addChatRequest', ['token' => $token]) }}",
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        $.ajax({
                            url: "{{ route('api.intakeForm', ['token' => $token]) }}",
                            type: 'POST',
                            data: formData,
                            success: function(response) {
                                try {
                                    sendMessage(userId, astrologerId, message, false, '');
                                } catch(err) {
                                    console.log('Firebase sendMessage error:', err);
                                }
                                setTimeout(function() {
                                    toastr.success(
                                        'Chat Request Sent ! You will be notified if {{strtolower($professionTitle)}} accepts your request.'
                                    );
                                    $('#intake').modal('hide');
                                }, 2000);
                            },
                            error: function(xhr, status, error) {
                                toastr.error(xhr.responseText);
                            }
                        });
                    },
                    error: function(xhr, status, error) {
                        if (xhr.responseJSON && xhr.responseJSON.recordList && xhr.responseJSON.recordList.message) {
                            toastr.error(xhr.responseJSON.recordList.message);
                        } else {
                            toastr.error(xhr.responseText);
                        }
                    }
                });
            }
        });

        $('#callintakeBtn').click(function(e) {
            e.preventDefault();

            var form = document.getElementById('callintakeForm');
            if (form.checkValidity() === false) {
                form.reportValidity();
                return;
            }

            $('#callintakeBtn').hide();
            $('#callloaderintakeBtn').show();
            setTimeout(function() {
                $('#callintakeBtn').show();
                $('#callloaderintakeBtn').hide();
            }, 3000);

            var astrocharge = $("#astrocharge").val();

            <?php
            $wallet_amount = '';
            if (authcheck()) {
                $wallet_amount = $walletAmount;
            }
            ?>

            var formData = $('#callintakeForm').serialize();
            var urlParams = new URLSearchParams(formData);
            var call_duration = parseInt(urlParams.get('call_duration'));
            var call_duration_minutes = Math.ceil(call_duration / 60);
            var total_charge = astrocharge * call_duration_minutes;

            @if($getAstrologer)
            var isFreeAvailable = "{{ $isFreeAvailable }}";
            var wallet_amount = "{{ $wallet_amount }}";
            @endif

            $.ajax({
                url: "{{ route('api.checkCallSessionTaken', ['token' => $token]) }}",
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (!response.recordList)
                        callRequestWallet();
                    else
                        toastr.error('Your request is already there');
                },
                error: function(xhr, status, error) {
                    toastr.error(xhr.responseText);
                }
            });

            function callRequestWallet() {
                if (isFreeAvailable != true) {
                    if (total_charge <= wallet_amount) {
                        AddCallRequestFunc(formData)
                    } else {
                        toastr.error('Insufficient balance. Please recharge your wallet.');
                        window.location.href = "{{ route('front.walletRecharge') }}";
                    }
                } else {
                    AddCallRequestFunc(formData)
                }
            }

            function AddCallRequestFunc(formData) {
                $.ajax({
                    url: "{{ route('api.addCallRequest', ['token' => $token]) }}",
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        $.ajax({
                            url: "{{ route('api.intakeForm', ['token' => $token]) }}",
                            type: 'POST',
                            data: formData,
                            success: function(response) {
                                toastr.success('Request sent to the astrologer !');
                                $('#callintake').modal('hide');
                            },
                            error: function(xhr, status, error) {
                                toastr.error(xhr.responseText);
                            }
                        });
                    },
                    error: function(xhr, status, error) {
                        if (xhr.responseJSON && xhr.responseJSON.recordList && xhr.responseJSON.recordList.message) {
                            toastr.error(xhr.responseJSON.recordList.message);
                        } else {
                            toastr.error(xhr.responseText);
                        }
                    }
                });
            }
        });
    });

    var _clearBtn = document.getElementById('clearButton');
    if (_clearBtn) {
        _clearBtn.addEventListener('click', function() {
            window.location.href = "{{ route('front.talkList') }}";
        });
    }
</script>

<script>
    function toggleSchedule(show) {
        let scheduleFields = document.getElementById('scheduleFields');
        let scheduleDate = document.getElementById('schedule_date');
        let scheduleTime = document.getElementById('schedule_time');

        if (show) {
            scheduleFields.style.display = 'flex';
            scheduleDate.setAttribute('required', 'required');
            scheduleTime.setAttribute('required', 'required');
        } else {
            scheduleFields.style.display = 'none';
            scheduleDate.removeAttribute('required');
            scheduleTime.removeAttribute('required');
            scheduleDate.value = '';
            scheduleTime.value = '';
        }
    }
</script>
@endsection