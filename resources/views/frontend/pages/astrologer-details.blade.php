@extends('frontend.layout.master')

@section('content')
@php
     $countries = DB::table('countries')
    ->orderByRaw("CASE WHEN phonecode = 91 THEN 0 ELSE 1 END")
    ->get();
    $reportTypes = DB::table('report_types')
        ->where('isActive', 1)
        ->where('isDelete', 0)
        ->get();
@endphp

<style>
/* Modern Premium Astrologer Details Styling */
.astro-details-wrapper {
    background-color: #f8fafc;
    color: #1e293b;
    font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    padding-bottom: 2.5rem;
}

/* Breadcrumb */
.astro-breadcrumb-bar {
    background: #ffffff;
    border-bottom: 1px solid #f1f5f9;
    padding: 12px 0;
    font-size: 14px;
}
.astro-breadcrumb-bar a {
    color: #64748b;
    text-decoration: none;
    transition: color 0.2s ease;
}
.astro-breadcrumb-bar a:hover {
    color: #ea580c;
}
.astro-breadcrumb-bar .breadcrumbtext {
    color: #0f172a;
    font-weight: 600;
}

/* Hero Header Card */
.astro-hero-card {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05), 0 4px 12px -2px rgba(0, 0, 0, 0.02);
    border: 1px solid #f1f5f9;
    padding: 28px;
    margin-top: 20px;
    margin-bottom: 24px;
    position: relative;
    overflow: hidden;
}

.astro-hero-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 5px;
    background: linear-gradient(90deg, #ea580c, #f97316, #fb923c);
}

/* Avatar container */
.astro-avatar-box {
    position: relative;
    display: inline-block;
    width: 140px;
    height: 140px;
    flex-shrink: 0;
}

.astro-avatar-box .psychicpic {
    width: 140px;
    height: 140px;
    object-fit: cover;
    border-radius: 50%;
    border: 4px solid #ffffff;
    box-shadow: 0 8px 24px rgba(234, 88, 12, 0.15);
    background-color: #f8fafc;
    cursor: pointer;
    transition: transform 0.25s ease;
}
.astro-avatar-box .psychicpic:hover {
    transform: scale(1.02);
}

.astro-avatar-ring {
    position: absolute;
    inset: -3px;
    border-radius: 50%;
    background: linear-gradient(135deg, #f97316, #fdba74);
    z-index: 0;
}

.astro-verified-seal {
    position: absolute;
    bottom: 2px;
    right: 2px;
    width: 38px;
    height: 38px;
    z-index: 2;
    filter: drop-shadow(0 2px 6px rgba(0,0,0,0.12));
}

.astro-status-dot {
    position: absolute;
    top: 6px;
    right: 6px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background-color: #22c55e;
    border: 3px solid #ffffff;
    z-index: 2;
    box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
}
.astro-status-dot.busy {
    background-color: #f59e0b;
    box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.2);
}
.astro-status-dot.offline {
    background-color: #94a3b8;
    box-shadow: 0 0 0 3px rgba(148, 163, 184, 0.2);
}

/* Profile Text Elements */
.astro-name-title {
    font-size: 26px;
    font-weight: 700;
    color: #0f172a;
    letter-spacing: -0.3px;
    margin-bottom: 4px;
}

.btn-astro-pill {
    background-color: #fff7ed;
    color: #ea580c !important;
    border: 1.5px solid #ffedd5;
    font-weight: 600;
    padding: 6px 18px;
    border-radius: 20px;
    font-size: 13px;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none !important;
    cursor: pointer;
}
.btn-astro-pill:hover {
    background-color: #ea580c;
    color: #ffffff !important;
    border-color: #ea580c;
    box-shadow: 0 4px 12px rgba(234, 88, 12, 0.25);
}

.astro-skill-chip {
    display: inline-flex;
    align-items: center;
    background: #fff7ed;
    border: 1px solid #ffedd5;
    color: #c2410c;
    font-size: 13px;
    font-weight: 600;
    padding: 4px 12px;
    border-radius: 12px;
    margin-right: 6px;
    margin-bottom: 6px;
}

.astro-lang-chip {
    display: inline-flex;
    align-items: center;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #475569;
    font-size: 13px;
    font-weight: 500;
    padding: 4px 12px;
    border-radius: 12px;
    margin-right: 6px;
    margin-bottom: 6px;
}

.astro-stat-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 14px;
    font-weight: 600;
    color: #334155;
    background: #f1f5f9;
    padding: 6px 14px;
    border-radius: 30px;
}

/* CTA Action Cards */
.astro-cta-card {
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    padding: 12px 18px;
    margin-bottom: 12px;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none !important;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
}
.astro-cta-card:hover:not(.disabled):not(.expert-offline):not(.expert-busy) {
    border-color: #ea580c;
    box-shadow: 0 8px 20px -4px rgba(234, 88, 12, 0.15);
    transform: translateY(-2px);
}
.astro-cta-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    margin-right: 12px;
}
.astro-cta-chat .astro-cta-icon { background: #eff6ff; color: #2563eb; }
.astro-cta-audio .astro-cta-icon { background: #f0fdf4; color: #16a34a; }
.astro-cta-video .astro-cta-icon { background: #faf5ff; color: #9333ea; }
.astro-cta-report .astro-cta-icon { background: #fff7ed; color: #ea580c; }

.astro-cta-card.expert-busy {
    background: #fffbeb;
    border-color: #fef3c7;
    cursor: not-allowed;
}
.astro-cta-card.expert-offline {
    background: #f8fafc;
    border-color: #f1f5f9;
    cursor: not-allowed;
    opacity: 0.75;
}

/* Section White Cards */
.astro-section-card {
    background: #ffffff;
    border-radius: 18px;
    border: 1px solid #f1f5f9;
    box-shadow: 0 4px 16px -2px rgba(0, 0, 0, 0.04);
    padding: 24px;
    margin-bottom: 20px;
}
.astro-card-title {
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f1f5f9;
}
.astro-card-title i {
    color: #ea580c;
}

/* Specialization Pills */
.astro-spec-list {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    list-style: none;
    padding: 0;
    margin: 0;
}
.astro-spec-item {
    background: #fff7ed;
    color: #c2410c;
    border: 1px solid #ffedd5;
    font-weight: 600;
    font-size: 14px;
    padding: 8px 18px;
    border-radius: 30px;
    transition: all 0.2s ease;
}
.astro-spec-item:hover {
    background: #ea580c;
    color: #ffffff;
    transform: translateY(-1px);
}

/* Gift Cards Grid */
.astro-gift-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
    gap: 14px;
    padding: 16px 0;
}
.astro-gift-card {
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    padding: 14px 10px;
    text-align: center;
    transition: all 0.2s ease;
    cursor: pointer;
    position: relative;
    text-decoration: none !important;
}
.astro-gift-card:hover {
    border-color: #fdba74;
    transform: translateY(-3px);
    box-shadow: 0 8px 16px rgba(234, 88, 12, 0.1);
}
.astro-gift-card.selected {
    border-color: #ea580c;
    background: #fff7ed;
    box-shadow: 0 0 0 2px rgba(234, 88, 12, 0.2);
}

.btn-send-gift {
    background: linear-gradient(135deg, #ea580c, #f97316);
    color: #ffffff !important;
    font-weight: 700;
    font-size: 15px;
    padding: 12px 40px;
    border-radius: 30px;
    border: none;
    box-shadow: 0 6px 20px rgba(234, 88, 12, 0.3);
    transition: all 0.2s ease;
    cursor: pointer;
}
.btn-send-gift:hover {
    background: linear-gradient(135deg, #c2410c, #ea580c);
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(234, 88, 12, 0.4);
}

/* Schedule Grid - Modern, Responsive & Clean */
ul#scheduleContainer.astro-schedule-grid,
.astro-schedule-grid {
    display: flex !important;
    flex-wrap: nowrap !important;
    overflow-x: auto !important;
    -webkit-overflow-scrolling: touch;
    gap: 12px !important;
    list-style: none !important;
    padding: 4px 2px 10px 2px !important;
    margin: 16px 0 0 0 !important;
    border: none !important;
    box-shadow: none !important;
    background: transparent !important;
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 #f8fafc;
}
.astro-schedule-grid::-webkit-scrollbar {
    height: 6px;
}
.astro-schedule-grid::-webkit-scrollbar-track {
    background: #f8fafc;
    border-radius: 10px;
}
.astro-schedule-grid::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
.astro-schedule-grid::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

@media (min-width: 992px) {
    ul#scheduleContainer.astro-schedule-grid,
    .astro-schedule-grid {
        display: grid !important;
        grid-template-columns: repeat(7, minmax(0, 1fr)) !important;
        overflow-x: visible !important;
        gap: 12px !important;
        padding-bottom: 4px !important;
    }
}

#scheduleContainer li.astro-schedule-day,
.astro-schedule-day {
    flex: 0 0 115px !important;
    min-width: 115px !important;
    width: auto !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 12px !important;
    padding: 14px 10px !important;
    text-align: center !important;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02) !important;
    line-height: normal !important;
}

@media (min-width: 992px) {
    #scheduleContainer li.astro-schedule-day,
    .astro-schedule-day {
        flex: 1 1 0 !important;
        min-width: 0 !important;
        width: 100% !important;
    }
}

.astro-schedule-day:hover {
    border-color: #cbd5e1 !important;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px -2px rgba(0, 0, 0, 0.06) !important;
}

.astro-schedule-day.active {
    border-color: #fed7aa !important;
    background: #fffcf9 !important;
}

.astro-schedule-day.active:hover {
    border-color: #fdba74 !important;
}

.astro-day-title {
    font-weight: 700;
    font-size: 13.5px;
    color: #1e293b;
    margin-bottom: 2px;
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.astro-day-date {
    font-size: 11.5px;
    color: #ea580c;
    font-weight: 600;
    margin-bottom: 12px;
    letter-spacing: 0.2px;
}

.astro-time-badges-wrap {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-top: auto;
}

.astro-time-badge {
    display: block;
    background: #f0fdf4;
    color: #15803d;
    border: 1px solid #bbf7d0;
    font-size: 11.5px;
    font-weight: 600;
    padding: 5px 4px;
    border-radius: 8px;
    line-height: 1.25;
    text-align: center;
    letter-spacing: 0.1px;
    transition: all 0.15s ease;
    box-shadow: 0 1px 2px rgba(22, 163, 74, 0.04);
}

.astro-time-badge:hover {
    background: #dcfce7;
    border-color: #86efac;
    color: #166534;
}

.astro-time-badge.unavailable {
    background: #f8fafc;
    color: #94a3b8;
    border: 1px solid #e2e8f0;
    box-shadow: none;
    font-weight: 500;
}

/* Reviews Cards */
.astro-review-card {
    background: #ffffff;
    border: 1px solid #f1f5f9;
    border-radius: 14px;
    padding: 18px;
    transition: all 0.2s ease;
}
.astro-review-card:hover {
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04);
}
.astro-reviewer-avatar {
    width: 46px;
    height: 46px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #ffedd5;
}
</style>

<div class="astro-details-wrapper">
    <!-- Clean Breadcrumb Bar -->
    <div class="astro-breadcrumb-bar d-none d-md-block">
        <div class="container">
            <div class="row">
                <div class="col-md-12 d-flex align-items-center">
                    <span class="breadcrumbs">
                        <a href="{{ route('front.home') }}" class="mr-2">
                            <i class="fa-solid fa-house"></i> Home
                        </a>
                        <i class="fa-solid fa-chevron-right font-12 mx-2 text-muted"></i>
                        <span class="breadcrumbtext">{{ $getAstrologer['recordList'][0]['name'] }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <!-- Report and Block Modal -->
    <div id="reportBlockModal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-sm h-100 d-flex align-items-center">
            <div class="modal-content p-3 border-0 rounded-20 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark">
                        Reason for Report
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="reportBlockForm">
                        @if (authcheck())
                            <input type="hidden" name="userId" id="userId" value="{{ authcheck()['id'] }}">
                        @endif
                        <input type="hidden" id="astrologerId" name="astrologerId" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                        <div class="text-center">
                            <div class="form-group mt-1">
                                <textarea class="form-control rounded-12" id="review" name="reason" rows="3" placeholder="Enter your reason">{{ isset($getUserHistoryReview['recordList'][0]['review']) ? $getUserHistoryReview['recordList'][0]['review'] : '' }}</textarea>
                            </div>
                            <button class="btn btn-astro-pill w-100 justify-content-center py-2" id="reportBlockBtn">Submit Report</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Intake Form Chat Modal -->
    <div class="modal fade rounded mt-2 mt-md-5" id="intake" tabindex="-1" role="dialog"
        aria-labelledby="myLargeModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-20">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark">
                        <i class="fa-solid fa-clipboard-user text-orange mr-2"></i> Birth Details for Chat
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body pt-2 pb-3">
                    <div class="bg-white body">
                        <form class="px-2 font-14" method="post" id="intakeForm">
                            @if (authcheck())
                                <input type="hidden" name="userId" value="{{ authcheck()['id'] }}">
                                <input type="hidden" name="countryCode" value="{{ authcheck()['countryCode'] }}">
                            @endif
                            <input type="hidden" name="astrologerId" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                            <input type="hidden" name="astrologer_id" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                            <div class="row">
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="Name" class="font-weight-bold">Name<span class="color-red">*</span></label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="Name" name="name" placeholder="Enter Name"
                                            type="text"
                                            value="{{ $getIntakeForm['recordList'][0]['name'] ?? '' }}" pattern="^[a-zA-Z\s]{2,50}$" title="Name should contain only letters and be between 2 and 50 characters long." required
                                            oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <label for="contact" class="font-weight-bold">Contact No*</label>
                                    <div class="d-flex inputform country-dropdown-container rounded-8 overflow-hidden" style="border: 1px solid #ced4da;">
                                        <select class="form-control select2" id="countryCode" name="countryCode" style="border: none; border-right: 1px solid #ddd; border-radius: 0; width: 35%;">
                                            @foreach ($countries as $country)
                                                <option data-country="in" value="{{ $getIntakeForm['recordList'][0]['countryCode'] ?? $country->phonecode}}" data-ucname="India">
                                                    +{{ $country->phonecode }} {{ $country->iso }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input class="form-control mobilenumber text-box single-line" id="contact" maxlength="12" name="phoneNumber" type="number" value="{{ $getIntakeForm['recordList'][0]['phoneNumber'] ?? ''}}" style="border: none; border-radius: 0; width: 65%;" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="Gender" class="font-weight-bold">Gender <span class="color-red">*</span></label>
                                        <select class="form-control rounded-8" id="Gender" name="gender" required>
                                            <option value="Male" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Male' ? 'selected' : '' }}>Male</option>
                                            <option value="Female" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Female' ? 'selected' : '' }}>Female</option>
                                            <option value="Other" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                    </div>
                                </div>
                                <input type="hidden" id="latitude" name="latitude" value="{{ $getIntakeForm['recordList'][0]['latitude'] ?? '' }}">
                                <input type="hidden" id="longitude" name="longitude" value="{{ $getIntakeForm['recordList'][0]['longitude'] ?? '' }}">
                                <input type="hidden" id="timezone" name="timezone" value="{{ $getIntakeForm['recordList'][0]['timezone'] ?? '5.5' }}">
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="BirthDate" class="font-weight-bold">Birthdate<span class="color-red">*</span></label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="BirthDate" name="birthDate" placeholder="Enter Birthdate"
                                            type="date" required
                                            value="{{ isset($getIntakeForm['recordList'][0]['birthDate']) ? date('Y-m-d', strtotime($getIntakeForm['recordList'][0]['birthDate'])) : '' }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="BirthTime" class="font-weight-bold">Birthtime<span class="color-red">*</span></label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="BirthTime" name="birthTime" placeholder="Enter Birthtime"
                                            type="time" value="{{ $getIntakeForm['recordList'][0]['birthTime'] ?? '' }}" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="BirthPlace" class="font-weight-bold">Birthplace<span class="color-red">*</span></label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="BirthPlace" name="birthPlace" placeholder="Enter Birthplace"
                                            type="text" value="{{ $getIntakeForm['recordList'][0]['birthPlace'] ?? '' }}" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="MaritalStatus" class="font-weight-bold">Marital Status<span class="color-red">*</span></label>
                                        <select class="form-control rounded-8" id="MaritalStatus" name="maritalStatus" required>
                                            <option value="Single" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Single' ? 'selected' : '' }}>Single</option>
                                            <option value="Married" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Married' ? 'selected' : '' }}>Married</option>
                                            <option value="Divorced" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Divorced' ? 'selected' : '' }}>Divorced</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="Occupation" class="font-weight-bold">Occupation</label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="Occupation" name="occupation" placeholder="Enter Occupation"
                                            type="text" value="{{ $getIntakeForm['recordList'][0]['occupation'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="TopicOfConcern" class="font-weight-bold">Topic Of Concern *</label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="TopicOfConcern" name="topicOfConcern"
                                            placeholder="Enter Topic Of Concern" type="text"
                                            value="{{ $getIntakeForm['recordList'][0]['topicOfConcern'] ?? '' }}" required>
                                    </div>
                                </div>

                                @if (authcheck())
                                    @if ($getAstrologer['recordList'][0]['isFreeAvailable'] != true)
                                    <input type="hidden" name="isFreeSession" value="0">
                                        <div class="col-12 py-3">
                                            <div class="form-group mb-0">
                                                <label class="font-weight-bold">Select Time You want to chat<span class="color-red">*</span></label><br>
                                                <div class="btn-group-toggle d-flex flex-wrap gap-2" data-toggle="buttons">
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="chat_duration" id="chat_duration300" value="300" checked required> 5 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="chat_duration" id="chat_duration600" value="600" required> 10 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="chat_duration" id="chat_duration900" value="900" required> 15 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="chat_duration" id="chat_duration1200" value="1200" required> 20 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="chat_duration" id="chat_duration1500" value="1500" required> 25 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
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

                            <div class="col-12 col-md-12 pt-3">
                                <button class="font-weight-bold w-100 btn btn-send-gift" id="loaderintakeBtn" type="button" style="display:none;" disabled>
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...
                                </button>
                                <button type="submit" class="btn btn-send-gift btn-block w-100" id="intakeBtn">Start Chat Now</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Call Intake Modal -->
    <div class="modal fade rounded mt-2 mt-md-5" id="callintake" tabindex="-1" role="dialog"
        aria-labelledby="myLargeModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-20">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title font-weight-bold text-dark">
                        <i class="fa-solid fa-phone-volume text-orange mr-2"></i> Birth Details for Call
                    </h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body pt-2 pb-3">
                    <div class="bg-white body">
                        <form class="px-2 font-14" method="post" id="callintakeForm">
                            @if (authcheck())
                                <input type="hidden" name="userId" value="{{ authcheck()['id'] }}">
                                <input type="hidden" name="countryCode" value="{{ authcheck()['countryCode'] }}">
                            @endif
                            <input type="hidden" name="astrologerId" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                            <input type="hidden" name="call_type" id="call_type" value="">
                            <input type="hidden" name="astrocharge" id="astrocharge" value="">

                            <div class="row">
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="Name" class="font-weight-bold">Name<span class="color-red">*</span></label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="Name" name="name" placeholder="Enter Name"
                                            type="text"
                                            value="{{ $getIntakeForm['recordList'][0]['name'] ?? '' }}" pattern="^[a-zA-Z\s]{2,50}$" title="Name should contain only letters and be between 2 and 50 characters long." required
                                            oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <label for="contact" class="font-weight-bold">Contact No*</label>
                                    <div class="d-flex inputform country-dropdown-container rounded-8 overflow-hidden" style="border: 1px solid #ced4da;">
                                        <select class="form-control select2" id="countryCode1" name="countryCode" style="border: none; border-right: 1px solid #ddd; border-radius: 0; width: 35%;">
                                            @foreach ($countries as $country)
                                                <option data-country="in" value="{{ $getIntakeForm['recordList'][0]['countryCode'] ?? $country->phonecode}}" data-ucname="India">
                                                    +{{ $country->phonecode }} {{ $country->iso }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input class="form-control mobilenumber text-box single-line" id="contact" maxlength="12" name="phoneNumber" type="number" value="{{ $getIntakeForm['recordList'][0]['phoneNumber'] ?? ''}}" style="border: none; border-radius: 0; width: 65%;" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="Gender" class="font-weight-bold">Gender <span class="color-red">*</span></label>
                                        <select class="form-control rounded-8" id="Gender" name="gender" required>
                                            <option value="Male" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Male' ? 'selected' : '' }}>Male</option>
                                            <option value="Female" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Female' ? 'selected' : '' }}>Female</option>
                                            <option value="Other" {{ isset($getIntakeForm['recordList'][0]['gender']) && $getIntakeForm['recordList'][0]['gender'] == 'Other' ? 'selected' : '' }}>Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="BirthDate" class="font-weight-bold">Birthdate<span class="color-red">*</span></label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="BirthDate" name="birthDate" placeholder="Enter Birthdate"
                                            type="date"
                                            value="{{ isset($getIntakeForm['recordList'][0]['birthDate']) ? date('Y-m-d', strtotime($getIntakeForm['recordList'][0]['birthDate'])) : '' }}" required>
                                    </div>
                                </div>

                                <input type="hidden" id="latitude1" name="latitude" value="{{ $getIntakeForm['recordList'][0]['latitude'] ?? '' }}">
                                <input type="hidden" id="longitude1" name="longitude" value="{{ $getIntakeForm['recordList'][0]['longitude'] ?? '' }}">
                                <input type="hidden" id="timezone1" name="timezone" value="{{ $getIntakeForm['recordList'][0]['timezone'] ?? '5.5' }}">

                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="BirthTime" class="font-weight-bold">Birthtime<span class="color-red">*</span></label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="BirthTime" name="birthTime" placeholder="Enter Birthtime"
                                            type="time" value="{{ $getIntakeForm['recordList'][0]['birthTime'] ?? '' }}" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="BirthPlace1" class="font-weight-bold">Birthplace<span class="color-red">*</span></label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="BirthPlace1" name="birthPlace" placeholder="Enter Birthplace"
                                            type="text" value="{{ $getIntakeForm['recordList'][0]['birthPlace'] ?? '' }}" required>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="MaritalStatus" class="font-weight-bold">Marital Status<span class="color-red">*</span></label>
                                        <select class="form-control rounded-8" id="MaritalStatus" name="maritalStatus" required>
                                            <option value="Single" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Single' ? 'selected' : '' }}>Single</option>
                                            <option value="Married" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Married' ? 'selected' : '' }}>Married</option>
                                            <option value="Divorced" {{ isset($getIntakeForm['recordList'][0]['maritalStatus']) && $getIntakeForm['recordList'][0]['maritalStatus'] == 'Divorced' ? 'selected' : '' }}>Divorced</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="Occupation" class="font-weight-bold">Occupation</label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="Occupation" name="occupation" placeholder="Enter Occupation"
                                            type="text" value="{{ $getIntakeForm['recordList'][0]['occupation'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 py-2">
                                    <div class="form-group mb-0">
                                        <label for="TopicOfConcern" class="font-weight-bold">Topic Of Concern</label>
                                        <input class="form-control rounded-8 matchInTxt shadow-none"
                                            id="TopicOfConcern" name="topicOfConcern"
                                            placeholder="Enter Topic Of Concern" type="text"
                                            value="{{ $getIntakeForm['recordList'][0]['topicOfConcern'] ?? '' }}">
                                    </div>
                                </div>

                                @if (authcheck())
                                    @if ($getAstrologer['recordList'][0]['isFreeAvailable'] != true)
                                    <input type="hidden" name="isFreeSession" value="0">
                                        <div class="col-12 py-3">
                                            <div class="form-group mb-0">
                                                <label class="font-weight-bold">Select Time You want to call<span class="color-red">*</span></label><br>
                                                <div class="btn-group-toggle d-flex flex-wrap gap-2" data-toggle="buttons">
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="call_duration" id="call_duration300" value="300" required> 5 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="call_duration" id="call_duration600" value="600" required> 10 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="call_duration" id="call_duration900" value="900" required> 15 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="call_duration" id="call_duration1200" value="1200" required> 20 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="call_duration" id="call_duration1500" value="1500" required> 25 mins
                                                    </label>
                                                    <label class="btn btn-outline-warning btn-sm mt-1">
                                                        <input type="radio" name="call_duration" id="call_duration1800" value="1800" required> 30 mins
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

                            <div class="col-12 col-md-12 pt-3">
                                <button class="font-weight-bold w-100 btn btn-send-gift" id="callloaderintakeBtn" type="button" style="display:none;" disabled>
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...
                                </button>
                                <button type="submit" class="btn btn-send-gift btn-block w-100" id="callintakeBtn">Start Call Now</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Astrologer Report Intake Modal -->
    <div class="modal fade rounded mt-2 mt-md-5" id="astroReportIntakeModal" tabindex="-1" role="dialog" aria-labelledby="reportModalTitle" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content" style="border-radius: 20px; border: 1.5px solid #fed7aa;">
                <div class="modal-header align-items-center py-3" style="background: linear-gradient(90deg, #fff7ed 0%, #ffedd5 100%); border-radius: 18px 18px 0 0; border-bottom: 1px solid #fed7aa;">
                    <div class="d-flex align-items-center">
                        <img src="{{ !empty($getAstrologer['recordList'][0]['profileImage']) ? (Str::startsWith($getAstrologer['recordList'][0]['profileImage'], ['http://','https://']) ? $getAstrologer['recordList'][0]['profileImage'] : '/' . $getAstrologer['recordList'][0]['profileImage']) : asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}"
                             style="width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid #ea580c; margin-right: 12px;">
                        <div>
                            <h5 class="modal-title font-weight-bold mb-0 text-dark" style="font-size: 16px;">Report by {{ $getAstrologer['recordList'][0]['name'] }}</h5>
                            <small class="text-orange font-weight-bold font-12"><i class="fa-solid fa-file-invoice mr-1"></i> Fee: {{ $currency['value'] ?? '₹' }} {{ $getAstrologer['recordList'][0]['reportRate'] ?? 500 }} / Report</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-dismiss="modal">Close</button>
                </div>
                <div class="modal-body pt-3 pb-3">
                    <form class="px-2 font-14" method="post" id="astroReportForm">
                        @if (authcheck())
                            <input type="hidden" name="userId" value="{{ authcheck()['id'] }}">
                            <input type="hidden" name="countryCode" value="{{ authcheck()['countryCode'] ?? '+91' }}">
                        @endif
                        <input type="hidden" name="astrologerId" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                        <input type="hidden" name="charge" value="{{ $getAstrologer['recordList'][0]['reportRate'] ?? 500 }}">
                        <input type="hidden" name="reportRate" value="{{ $getAstrologer['recordList'][0]['reportRate'] ?? 500 }}">

                        <div class="row">
                            <div class="col-12 py-2">
                                <div class="form-group mb-0">
                                    <label class="font-weight-600">Report Category / Type <span class="text-danger">*</span></label>
                                    <select class="form-control rounded-pill border shadow-none" id="astroReportTypeSelect" name="reportType" required style="border-color: #cbd5e1; height: 44px;">
                                        <option value="">-- Select Report Topic --</option>
                                        @foreach ($reportTypes as $rt)
                                            <option value="{{ $rt->id }}">{{ $rt->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-12 col-md-6 py-2">
                                <label class="font-weight-600">Contact Number <span class="text-danger">*</span></label>
                                <div class="d-flex" style="border: 1px solid #cbd5e1; border-radius: 30px; overflow: hidden; height: 44px;">
                                    <select class="form-control" name="countryCode" style="border: none; border-right: 1px solid #cbd5e1; border-radius: 0; width: 40%; font-size: 13px;">
                                        @foreach ($countries as $country)
                                            <option value="+{{ $country->phonecode }}" {{ ($country->phonecode == 91) ? 'selected' : '' }}>+{{ $country->phonecode }}</option>
                                        @endforeach
                                    </select>
                                    <input class="form-control" name="contactNo" type="number" value="{{ authcheck()['contactNo'] ?? '' }}" style="border: none; border-radius: 0; width: 60%; font-size: 13px;" placeholder="Phone No" required>
                                </div>
                            </div>

                            <div class="col-12 col-md-6 py-2">
                                <label class="font-weight-600">First Name <span class="text-danger">*</span></label>
                                <input class="form-control rounded-pill shadow-none" name="firstName" type="text" value="{{ authcheck()['name'] ?? '' }}" style="border: 1px solid #cbd5e1; height: 44px;" placeholder="First Name" required>
                            </div>

                            <div class="col-12 col-md-6 py-2">
                                <label class="font-weight-600">Last Name</label>
                                <input class="form-control rounded-pill shadow-none" name="lastName" type="text" style="border: 1px solid #cbd5e1; height: 44px;" placeholder="Last Name">
                            </div>

                            <div class="col-12 col-md-6 py-2">
                                <label class="font-weight-600">Gender <span class="text-danger">*</span></label>
                                <select class="form-control rounded-pill" name="gender" required style="border: 1px solid #cbd5e1; height: 44px;">
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-6 py-2">
                                <label class="font-weight-600">Birth Date <span class="text-danger">*</span></label>
                                <input class="form-control rounded-pill shadow-none" name="birthDate" type="date" required style="border: 1px solid #cbd5e1; height: 44px;">
                            </div>

                            <div class="col-12 col-md-6 py-2">
                                <label class="font-weight-600">Birth Time <span class="text-danger">*</span></label>
                                <input class="form-control rounded-pill shadow-none" id="astroReportBirthTime" name="birthTime" type="time" required style="border: 1px solid #cbd5e1; height: 44px;">
                                <div class="custom-control custom-checkbox mt-1">
                                    <input type="checkbox" class="custom-control-input" id="astroReportDontKnowTime">
                                    <label class="custom-control-label font-11 text-muted" for="astroReportDontKnowTime">Don't know birth time</label>
                                </div>
                            </div>

                            <div class="col-12 py-2">
                                <label class="font-weight-600">Birth Place <span class="text-danger">*</span></label>
                                <input class="form-control rounded-pill shadow-none" id="astroReportBirthPlace" name="birthPlace" type="text" placeholder="City, State, Country" required style="border: 1px solid #cbd5e1; height: 44px;">
                            </div>

                            <div class="col-12 col-md-6 py-2">
                                <label class="font-weight-600">Marital Status</label>
                                <select class="form-control rounded-pill" name="maritalStatus" style="border: 1px solid #cbd5e1; height: 44px;">
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Separated">Separated</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-6 py-2">
                                <label class="font-weight-600">Answer Language</label>
                                <select class="form-control rounded-pill" name="answerLanguage" style="border: 1px solid #cbd5e1; height: 44px;">
                                    <option value="English">English</option>
                                    <option value="Hindi">Hindi</option>
                                    <option value="Bengali">Bengali</option>
                                </select>
                            </div>

                            <div class="col-12 py-2">
                                <label class="font-weight-600">Your Questions & Concerns <span class="text-danger">*</span></label>
                                <textarea class="form-control rounded-12 shadow-none" name="comments" rows="3" placeholder="Please write your questions or specific areas of concern for the astrologer..." required style="border: 1px solid #cbd5e1;"></textarea>
                            </div>

                            <div class="col-12 pt-3">
                                <button class="font-weight-bold w-100 btn btn-send-gift" id="astroReportLoaderBtn" type="button" style="display:none;" disabled>
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing Request...
                                </button>
                                <button type="submit" class="btn btn-send-gift btn-block w-100" id="astroReportSubmitBtn">
                                    <i class="fa-solid fa-paper-plane mr-1"></i> Submit Report Request
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Hero Profile Container -->
    <div class="container">
        <div class="astro-hero-card expert-profile-page-new">
            <div class="row align-items-center">
                <div class="col-lg-7 col-md-6">
                    <div class="d-flex flex-column flex-sm-row align-items-center align-items-sm-start text-center text-sm-left">
                        <!-- Profile Image & Badges -->
                        <div class="astro-avatar-box mb-3 mb-sm-0 mr-sm-4">
                            <div class="astro-avatar-ring"></div>
                            @if ($getAstrologer['recordList'][0]['profileImage'])
                                <img class="psychicpic img-fluid" src="{{ Str::startsWith($getAstrologer['recordList'][0]['profileImage'], ['http://','https://']) ? $getAstrologer['recordList'][0]['profileImage'] : '/' . $getAstrologer['recordList'][0]['profileImage'] }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="{{ $getAstrologer['recordList'][0]['name'] }}" onclick="openImage('{{ $getAstrologer['recordList'][0]['profileImage'] }}')" width="140" height="140" loading="lazy"/>
                            @else
                                <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}" class="psychicpic img-fluid" alt="{{ $getAstrologer['recordList'][0]['name'] }}" width="140" height="140" />
                            @endif

                            @php
                                $statusClass = 'offline';
                                if (($getAstrologer['recordList'][0]['chatStatus'] ?? '') == 'Online' || ($getAstrologer['recordList'][0]['callStatus'] ?? '') == 'Online') {
                                    $statusClass = 'online';
                                } elseif (($getAstrologer['recordList'][0]['chatStatus'] ?? '') == 'Busy' || ($getAstrologer['recordList'][0]['callStatus'] ?? '') == 'Busy') {
                                    $statusClass = 'busy';
                                }
                            @endphp
                            <div class="astro-status-dot {{ $statusClass }}"></div>
                            <div id="psychic-21599-status" class="status-badge specific-Clr-Online hidden"></div>
                            
                            <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/deals/seal.png') }}" class="astro-verified-seal" alt="Verified Seal" />
                        </div>

                        <!-- Profile Info Details -->
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-start gap-2 mb-2">
                                <h1 class="astro-name-title font-24 mb-0 text-capitalize font-weight-bold">
                                    {{ $getAstrologer['recordList'][0]['name'] }}
                                </h1>
                                <i class="fa-solid fa-circle-check text-info font-18 ml-1" title="Verified Astrologer"></i>

                                <div class="d-inline-flex align-items-center ml-sm-2">
                                    @if(authcheck())
                                        @if(!$getfollower)
                                            <form id="followastro" class="m-0">
                                                <input type="hidden" name="astrologerId" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                                                <a class="btn-astro-pill buttonshowmoreprofile" role="button" id="btnFollow">
                                                    <i class="fa-solid fa-user-plus font-12"></i> <span class="show-more-btn-txt">Follow</span>
                                                </a>
                                            </form>
                                        @else
                                            <form id="unfollowfollowastro" class="m-0">
                                                <input type="hidden" name="astrologerId" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                                                <a class="btn-astro-pill buttonshowmoreprofile" role="button" id="btnUnFollow">
                                                    <i class="fa-solid fa-user-check font-12"></i> <span class="show-more-btn-txt">Unfollow</span>
                                                </a>
                                            </form>
                                        @endif
                                    @endif

                                    @if($getAstrologer['recordList'][0]['isBlock']==true)
                                        <form id="unblockastrologer" class="m-0 ml-2">
                                            <input type="hidden" name="astrologerId" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                                            <a class="btn-astro-pill buttonshowmoreprofile" role="button" id="btnunBlock">
                                                <i class="fa-solid fa-unlock font-12"></i> <span class="show-more-btn-txt">Unblock</span>
                                            </a>
                                        </form>
                                    @endif

                                    @if(authcheck())
                                        @if($getAstrologer['recordList'][0]['isBlock']==false)
                                            <span class="dropdown d-inline-block ml-2">
                                                <a href="#" class="text-secondary p-1" id="optionsDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fas fa-ellipsis-v font-16"></i>
                                                </a>
                                                <div class="dropdown-menu dropdown-menu-right shadow-sm border-0 rounded-12" aria-labelledby="optionsDropdown">
                                                    <a class="dropdown-item text-danger font-14" id="reportBlock" href="#" data-toggle="modal" data-target="#reportBlockModal">
                                                        <i class="fa-solid fa-flag mr-2"></i> Report and Block
                                                    </a>
                                                </div>
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <!-- Primary Skills Chips -->
                            <div class="mb-2">
                                @foreach ($getAstrologer['recordList'][0]['primarySkill'] as $primarySkill)
                                    <span class="astro-skill-chip" id="exp_CatName" title="{{ $primarySkill['name'] }}">
                                        <i class="fa-solid fa-sparkles font-10 mr-1"></i> {{ $primarySkill['name'] }}
                                    </span>
                                @endforeach
                            </div>

                            <!-- Languages Known -->
                            <div class="mb-3 profileCatName">
                                <span class="font-13 text-muted mr-1"><i class="fa-solid fa-language mr-1"></i> Languages:</span>
                                @foreach ($getAstrologer['recordList'][0]['languageKnown'] as $language)
                                    <span class="astro-lang-chip lang">{{ $language['languageName'] }}</span>
                                @endforeach
                            </div>

                            <!-- Rating, Reviews & Experience Bar -->
                            <div class="d-flex flex-wrap align-items-center justify-content-center justify-content-sm-start gap-2">
                                @php
                                    $totalReviews = count($getAstrologer['recordList'][0]['review']);
                                    $totalRating = 0;
                                    foreach ($getAstrologer['recordList'][0]['review'] as $review) {
                                        $totalRating += $review['rating'];
                                    }
                                    $averageRating = $totalReviews > 0 ? ($totalRating / $totalReviews) : 0;
                                @endphp

                                <span class="astro-stat-chip">
                                    <i class="fa-solid fa-star text-warning font-14"></i>
                                    <span>{{ number_format($averageRating, 1) }}</span>
                                    <span class="text-muted font-weight-normal font-13">({{ $getAstrologer['recordList'][0]['ratingcount'] }} reviews)</span>
                                </span>

                                <span class="astro-stat-chip ml-sm-2">
                                    <i class="fa-solid fa-award text-orange font-14"></i>
                                    <span>{{ $getAstrologer['recordList'][0]['experienceInYears'] }} Years Exp</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action CTA Buttons Stack -->
                <div class="col-lg-5 col-md-6 mt-4 mt-md-0">
                    <div class="psychic-badge">
                        <!-- Chat CTA -->
                        @if($getAstrologer['recordList'][0]['chatStatus']=='Busy' || $getAstrologer['recordList'][0]['chatStatus']=='Offline' || empty($getAstrologer['recordList'][0]['chatStatus']))
                            <a class="astro-cta-card astro-cta-chat @if($getAstrologer['recordList'][0]['chatStatus']=='Busy') expert-busy @else expert-offline @endif">
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-comments"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Chat</div>
                                        <div class="font-12 text-muted text-capitalize">{{$getAstrologer['recordList'][0]['chatStatus'] ?? 'Offline'}}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-weight-bold font-15 text-orange">
                                        @if($walletType == 'coin')
                                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                        @else
                                            {{ $currency['value'] }}
                                        @endif
                                        {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                    </div>
                                </div>
                            </a>
                        @elseif($getAstrologer['recordList'][0]['chat_sections']==0 || $chatsection['value']==0)
                            <a class="astro-cta-card astro-cta-chat expert-busy btn-opacity disabled">
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-comments"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Chat</div>
                                        <div class="font-12 text-muted">Disabled</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if ($getAstrologer['recordList'][0]['isFreeAvailable'] == true)
                                        <div class="font-12 text-muted text-decoration-line-through">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="13">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                        </div>
                                        <div class="font-weight-bold font-14 text-success">Free</div>
                                    @else
                                        <div class="font-weight-bold font-15 text-orange">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @else
                            <a class="astro-cta-card astro-cta-chat" data-toggle="modal" role="button" id="chat-btn"
                               @if (!authcheck()) data-target="#loginSignUp" @else data-target="#intake" @endif>
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-comments"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Chat</div>
                                        <div class="font-12 text-success font-weight-bold"><i class="fa-solid fa-circle font-10 mr-1"></i> Available</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if ($getAstrologer['recordList'][0]['isFreeAvailable'] == true)
                                        <div class="font-12 text-muted text-decoration-line-through">
                                            <del>
                                                @if($walletType == 'coin')
                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="13">
                                                @else
                                                    {{ $currency['value'] }}
                                                @endif
                                                {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                            </del>
                                        </div>
                                        <div class="font-weight-bold font-14 text-success">Free</div>
                                    @else
                                        <div class="font-weight-bold font-15 text-orange">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @endif

                        <!-- Audio Call CTA -->
                        @if($getAstrologer['recordList'][0]['callStatus']=='Busy' || $getAstrologer['recordList'][0]['callStatus']=='Offline' || empty($getAstrologer['recordList'][0]['callStatus']))
                            <a class="astro-cta-card astro-cta-audio @if($getAstrologer['recordList'][0]['callStatus']=='Busy') expert-busy @else expert-offline @endif">
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-phone-volume"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Audio Call</div>
                                        <div class="font-12 text-muted text-capitalize">{{$getAstrologer['recordList'][0]['callStatus'] ?? 'Offline'}}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-weight-bold font-15 text-orange">
                                        @if($walletType == 'coin')
                                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                        @else
                                            {{ $currency['value'] }}
                                        @endif
                                        {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                    </div>
                                </div>
                            </a>
                        @elseif($getAstrologer['recordList'][0]['call_sections']==0 || $callsection['value']==0)
                            <a class="astro-cta-card astro-cta-audio expert-busy btn-opacity disabled">
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-phone-volume"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Audio Call</div>
                                        <div class="font-12 text-muted">Disabled</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if ($getAstrologer['recordList'][0]['isFreeAvailable'] == true)
                                        <div class="font-12 text-muted text-decoration-line-through">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="13">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                        </div>
                                        <div class="font-weight-bold font-14 text-success">Free</div>
                                    @else
                                        <div class="font-weight-bold font-15 text-orange">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @else
                            <a class="astro-cta-card astro-cta-audio other-country" role="button" data-toggle="modal"
                               @if (!authcheck()) data-target="#loginSignUp" @else data-target="#callintake" @endif
                               id="audio-call-btn">
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-phone-volume"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Audio Call</div>
                                        <div class="font-12 text-success font-weight-bold"><i class="fa-solid fa-circle font-10 mr-1"></i> Available</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if ($getAstrologer['recordList'][0]['isFreeAvailable'] == true)
                                        <div class="font-12 text-muted text-decoration-line-through">
                                            <del>
                                                @if($walletType == 'coin')
                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="13">
                                                @else
                                                    {{ $currency['value'] }}
                                                @endif
                                                {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                            </del>
                                        </div>
                                        <div class="font-weight-bold font-14 text-success">Free</div>
                                    @else
                                        <div class="font-weight-bold font-15 text-orange">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['charge'] }} /Min
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @endif

                        <!-- Video Call CTA -->
                        @if($getAstrologer['recordList'][0]['callStatus']=='Busy' || $getAstrologer['recordList'][0]['callStatus']=='Offline' || empty($getAstrologer['recordList'][0]['callStatus']))
                            <a class="astro-cta-card astro-cta-video @if($getAstrologer['recordList'][0]['callStatus']=='Busy') expert-busy @else expert-offline @endif">
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-video"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Video Call</div>
                                        <div class="font-12 text-muted text-capitalize">{{$getAstrologer['recordList'][0]['callStatus'] ?? 'Offline'}}</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="font-weight-bold font-15 text-orange">
                                        @if($walletType == 'coin')
                                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                        @else
                                            {{ $currency['value'] }}
                                        @endif
                                        {{ $getAstrologer['recordList'][0]['videoCallRate'] }} /Min
                                    </div>
                                </div>
                            </a>
                        @elseif($getAstrologer['recordList'][0]['call_sections']==0 || $callsection['value']==0)
                            <a class="astro-cta-card astro-cta-video expert-busy btn-opacity disabled">
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-video"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Video Call</div>
                                        <div class="font-12 text-muted">Disabled</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if ($getAstrologer['recordList'][0]['isFreeAvailable'] == true)
                                        <div class="font-12 text-muted text-decoration-line-through">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="13">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['videoCallRate'] }} /Min
                                        </div>
                                        <div class="font-weight-bold font-14 text-success">Free</div>
                                    @else
                                        <div class="font-weight-bold font-15 text-orange">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['videoCallRate'] }} /Min
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @else
                            <a class="astro-cta-card astro-cta-video other-country" role="button" data-toggle="modal"
                               @if (!authcheck()) data-target="#loginSignUp" @else data-target="#callintake" @endif
                               id="video-call-btn">
                                <div class="d-flex align-items-center">
                                    <div class="astro-cta-icon"><i class="fa-solid fa-video"></i></div>
                                    <div>
                                        <div class="font-weight-bold text-dark font-16">Video Call</div>
                                        <div class="font-12 text-success font-weight-bold"><i class="fa-solid fa-circle font-10 mr-1"></i> Available</div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if ($getAstrologer['recordList'][0]['isFreeAvailable'] == true)
                                        <div class="font-12 text-muted text-decoration-line-through">
                                            <del>
                                                @if($walletType == 'coin')
                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="13">
                                                @else
                                                    {{ $currency['value'] }}
                                                @endif
                                                {{ $getAstrologer['recordList'][0]['videoCallRate'] }} /Min
                                            </del>
                                        </div>
                                        <div class="font-weight-bold font-14 text-success">Free</div>
                                    @else
                                        <div class="font-weight-bold font-15 text-orange">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $getAstrologer['recordList'][0]['videoCallRate'] }} /Min
                                        </div>
                                    @endif
                                </div>
                            </a>
                        @endif
                        <!-- Report CTA -->
                        <a class="astro-cta-card astro-cta-report" role="button" data-toggle="modal"
                           @if (!authcheck()) data-target="#loginSignUp" @else data-target="#astroReportIntakeModal" @endif
                           id="report-cta-btn">
                            <div class="d-flex align-items-center">
                                <div class="astro-cta-icon"><i class="fa-solid fa-file-lines"></i></div>
                                <div>
                                    <div class="font-weight-bold text-dark font-16">Get Detailed Report</div>
                                    <div class="font-12 text-success font-weight-bold"><i class="fa-solid fa-circle-check font-10 mr-1"></i> Consultation PDF</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-weight-bold font-15 text-orange">
                                    @if($walletType == 'coin')
                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                    @else
                                        {{ $currency['value'] }}
                                    @endif
                                    {{ $getAstrologer['recordList'][0]['reportRate'] ?? 500 }} /Report
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Cards Section -->
    <div class="container profile-page">
        <div class="row">
            <div class="col-12" id="order2">
                <!-- Specialization Card -->
                <div class="astro-section-card">
                    <div class="astro-card-title">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <span>Specialization</span>
                    </div>
                    <div id="profile-specialization">
                        <ul class="astro-spec-list">
                            @foreach ($getAstrologer['recordList'][0]['astrologerCategoryId'] as $category)
                                <li class="astro-spec-item"><i class="fa-solid fa-star font-11 mr-1"></i> {{ $category['name'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <!-- About My Services Card -->
                <div class="astro-section-card">
                    <div class="astro-card-title">
                        <i class="fa-solid fa-user-astronaut"></i>
                        <span>About My Services</span>
                    </div>
                    <p class="font-15 text-slate-700 m-0 leading-relaxed">
                        {{ $getAstrologer['recordList'][0]['loginBio'] }}
                    </p>
                </div>

                <!-- Experience & Qualification Card -->
                <div class="astro-section-card">
                    <div class="astro-card-title">
                        <i class="fa-solid fa-graduation-cap"></i>
                        <span>Experience &amp; Qualification</span>
                    </div>
                    <p class="font-15 text-slate-700 m-0 leading-relaxed">
                        I am a practicing Astrology in
                        @if (!empty($getAstrologer['recordList'][0]['primarySkill']))
                            @php
                                $skills = collect($getAstrologer['recordList'][0]['primarySkill'])->pluck('name')->implode(', ');
                            @endphp
                            <strong class="text-orange font-weight-bold">{{ $skills }}</strong>
                        @endif
                        with an experience of more than <strong class="text-dark font-weight-bold">{{ $getAstrologer['recordList'][0]['experienceInYears'] }} years</strong> now. I obtained my
                        <strong class="text-dark font-weight-bold">{{ $getAstrologer['recordList'][0]['degree'] }}</strong> degree from
                        <strong class="text-dark font-weight-bold">{{ $getAstrologer['recordList'][0]['college'] }}</strong> college.
                    </p>
                </div>

                <!-- Gift Section Card -->
                <div class="astro-section-card">
                    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-2">
                        <div class="astro-card-title border-0 p-0 m-0">
                            <i class="fa-solid fa-gift"></i>
                            <span>Send Gift to Expert</span>
                        </div>
                        <a href="javascript:void(0);" data-toggle="modal" data-target="#giftInfoModal" class="text-muted" title="How does gifting work?">
                            <i class="fa-solid fa-circle-info font-18 text-orange"></i>
                        </a>
                    </div>

                    <form id="giftForm">
                        <div id="loadGiftItems" class="loadGiftItems astro-gift-grid">
                            @foreach ($getGift['recordList'] as $gift)
                                <a class="astro-gift-card loadGiftItem"
                                   data-gift-id="{{ $gift['id'] }}" data-gift-amount="{{ $gift['amount'] }}">
                                    <div class="d-flex flex-column align-items-center">
                                        <img src="{{ Str::startsWith($gift['image'], ['http://','https://']) ? $gift['image'] : '/' . $gift['image'] }}"
                                             onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                                             alt="{{ $gift['name'] }}"
                                             onclick="openImage('{{ $gift['image'] }}')"
                                             style="width: 52px; height: 52px; object-fit: contain;" loading="lazy"/>
                                        <div class="gift-name font-weight-bold font-13 text-dark mt-2 mb-1 text-truncate w-100">
                                            {{ $gift['name'] }}
                                        </div>
                                        <div class="font-weight-bold text-orange font-13">
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="13">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{ $gift['amount'] }}
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                            <input type="hidden" name="astrologerId" value="{{ $getAstrologer['recordList'][0]['id'] }}">
                            <input type="hidden" name="giftId" value="">
                            <input type="hidden" name="giftamount" id="giftamount" value="">
                        </div>

                        <div class="d-flex align-items-center justify-content-center mt-3">
                            @if (authcheck())
                                <a class="btn btn-send-gift send-gift active" id="send-gift" role="button" data-toggle="modal">
                                    <i class="fa-solid fa-paper-plane mr-2"></i> Send Gift
                                </a>
                                <button class="btn btn-send-gift send-gift active" id="send-giftBtn" type="button" style="display:none;" disabled>
                                    <span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Sending...
                                </button>
                            @else
                                <a class="btn btn-send-gift send-gift" id="send-gift" role="button" data-toggle="modal" data-target="#loginSignUp">
                                    <i class="fa-solid fa-paper-plane mr-2"></i> Send Gift
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <!-- Gift Info Modal -->
                <div id="giftInfoModal" class="modal fade" role="dialog">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content border-0 rounded-20 shadow-lg">
                            <div class="modal-header border-0 pb-0">
                                <h5 class="modal-title font-weight-bold text-dark">
                                    <i class="fa-solid fa-circle-question text-orange mr-2"></i> How does gifting work?
                                </h5>
                                <button type="button" class="close" data-dismiss="modal">&times;</button>
                            </div>
                            <div class="modal-body font-14 leading-relaxed">
                                <ol class="pl-3 mb-0">
                                    <li class="mb-2">Users can send virtual gifts to the {{ucfirst($professionTitle)}}s.</li>
                                    <li class="mb-2">Users send these gifts voluntarily, and the company does not guarantee any service in exchange for these gifts.</li>
                                    <li class="mb-2">These gifts are non-refundable.</li>
                                    <li>As per the Company's policies, gifts can be cashed by {{ucfirst($professionTitle)}}s in monetary terms.</li>
                                </ol>
                            </div>
                            <div class="modal-footer border-0 pt-0">
                                <button type="button" class="btn btn-secondary rounded-20 px-4 font-14" data-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Online Availability Weekly Schedule Card -->
                <div class="astro-section-card schedule-list-containter">
                    <div class="astro-card-title">
                        <i class="fa-regular fa-calendar-check"></i>
                        <span>Check Online Availability</span>
                    </div>

                    <ul id="scheduleContainer" class="astro-schedule-grid">
                        @if (!empty($getAstrologer['recordList']) && !empty($getAstrologer['recordList'][0]['astrologerAvailability']))
                            @foreach ($getAstrologer['recordList'][0]['astrologerAvailability'] as $astrologerAvailability)
                                <li class="astro-schedule-day active">
                                    <div class="astro-day-title">
                                        {{ \Carbon\Carbon::parse($astrologerAvailability['day'])->format('l') }}
                                    </div>
                                    <div class="astro-day-date">
                                        {{ \Carbon\Carbon::parse($astrologerAvailability['day'])->format('M d') }}
                                    </div>
                                    <div class="astro-time-badges-wrap">
                                        @if (!empty($astrologerAvailability['time']) && !empty($astrologerAvailability['time'][0]))
                                            <span class="astro-time-badge">
                                                {{ $astrologerAvailability['time'][0]['fromTime'] ?? '-' }}
                                            </span>
                                            <span class="astro-time-badge">
                                                {{ $astrologerAvailability['time'][0]['toTime'] ?? '-' }}
                                            </span>
                                        @else
                                            <span class="astro-time-badge unavailable">Unavailable</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        @endif
                    </ul>
                </div>

                <!-- Reviews Section Card -->
                <div class="astro-section-card" id="review">
                    <div class="d-flex flex-wrap align-items-center justify-content-between border-bottom pb-3 mb-4">
                        <div class="d-flex align-items-center">
                            <div class="astro-card-title border-0 p-0 m-0 mr-3">
                                <i class="fa-solid fa-comments"></i>
                                <span>Reviews</span>
                            </div>
                            <span class="badge badge-pill bg-orange-light text-orange font-14 px-3 py-1 font-weight-bold">
                                <span class="color-red reviews-count">{{ $getAstrologer['recordList'][0]['ratingcount'] }}</span>
                            </span>
                        </div>

                        @if ($getAstrologer['recordList'][0]['rating'] > 0)
                            <div class="d-flex align-items-center mt-2 mt-sm-0">
                                <span class="font-18 font-weight-bold text-dark mr-2">{{ number_format($averageRating, 1) }}</span>
                                <div class="text-warning font-16">
                                    @for ($i = 1; $i <= 5; $i++)
                                        @if ($i <= $averageRating)
                                            <i class="fas fa-star text-warning"></i>
                                        @else
                                            <i class="far fa-star text-muted"></i>
                                        @endif
                                    @endfor
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($getAstrologer['recordList'][0]['rating'] > 0)
                        <div class="reviewrapper list row">
                            @foreach ($getAstrologer['recordList'][0]['review'] as $index => $review)
                                <div class="reviewslist col-sm-12 col-md-6 mb-3 {{ $index % 2 == 0 ? 'even' : 'odd' }}">
                                    <div class="astro-review-card h-100">
                                        <div class="d-flex align-items-center mb-2">
                                            <div class="mr-3">
                                                @if ($review['profile'])
                                                    <img src="/{{ $review['profile'] }}" class="astro-reviewer-avatar" alt="{{ $review['userName'] }}">
                                                @else
                                                    <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img.png') }}" class="astro-reviewer-avatar" alt="{{ $review['userName'] }}">
                                                @endif
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="font-weight-bold text-dark mb-1 font-15">
                                                    {{ $review['userName'] ? $review['userName'] : 'Anonymous' }}
                                                </h6>
                                                <div class="text-warning font-13">
                                                    <i class="font-18" data-star="{{ $review['rating'] }}"></i>
                                                </div>
                                            </div>
                                        </div>
                                        <p class="font-14 text-secondary mb-0">
                                            "{{ $review['review'] }}"
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="fa-regular fa-comment-dots font-36 d-block mb-2 text-muted"></i>
                            <p class="mb-0">No reviews found for this expert.</p>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </div>
</div>
<div class="modal fade rounded" id="waitingChatModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center p-4 shadow-lg" style="border-radius: 24px; border: 1.5px solid #F7E580; background: #FFFDF0;">
            <div class="mb-3 position-relative d-inline-block">
                <div class="spinner-grow text-warning" style="width: 3.5rem; height: 3.5rem;" role="status">
                    <span class="sr-only">Waiting...</span>
                </div>
            </div>
            <h5 class="font-weight-bold text-dark mb-1">Connecting with Astrologer</h5>
            <p class="font-13 text-muted mb-3">Waiting for <strong class="text-dark">{{ $getAstrologer['recordList'][0]['name'] ?? 'Astrologer' }}</strong> to accept your chat request...</p>
            <div class="badge badge-pill p-2 px-3 mb-3 font-14 font-weight-bold shadow-sm" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000;">
                <i class="fa-regular fa-clock mr-1"></i> <span id="waitingCountdown">60</span>s remaining
            </div>
            <p class="font-11 text-muted mb-3">You will be automatically redirected to the chat room as soon as accepted.</p>
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill font-weight-bold px-4" id="cancelWaitingChatBtn">Cancel Request</button>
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
        @if (authcheck())
         $(document).ready(function() {
            $('.select2').select2({
                width: '100%' // Ensure Select2 dropdown takes full width of the parent
            });
        });
        @endif
        function initializeAutocomplete(inputId, latitudeId, longitudeId) {
    var input = document.getElementById(inputId);
    var autocomplete = new google.maps.places.Autocomplete(input);
    var latitude = document.getElementById(latitudeId);
    var longitude = document.getElementById(longitudeId);

    autocomplete.addListener('place_changed', function() {
        var place = autocomplete.getPlace();
        if (place.hasOwnProperty('place_id')) {
            if (!place.geometry) {
                return;
            }
            latitude.value = place.geometry.location.lat();
            longitude.value = place.geometry.location.lng();
        } else {
            var service = new google.maps.places.PlacesService(document.createElement('div'));
            service.textSearch({
                query: place.name
            }, function(results, status) {
                if (status == google.maps.places.PlacesServiceStatus.OK) {
                    latitude.value = results[0].geometry.location.lat();
                    longitude.value = results[0].geometry.location.lng();
                }
            });
        }
    });
}

// Initialize when the page loads
initializeAutocomplete('BirthPlace', 'latitude', 'longitude');
initializeAutocomplete('BirthPlace1', 'latitude1', 'longitude1');
initializeAutocomplete('astroReportBirthPlace', 'latitude', 'longitude');

$('#astroReportDontKnowTime').change(function() {
    if ($(this).is(':checked')) {
        $('#astroReportBirthTime').val('00:00');
    } else {
        $('#astroReportBirthTime').val('');
    }
});

$('#astroReportForm').on('submit', function(e) {
    e.preventDefault();

    var form = this;
    if (form.checkValidity() === false) {
        form.reportValidity();
        return;
    }

    var reportRate = parseFloat("{{ $getAstrologer['recordList'][0]['reportRate'] ?? 500 }}");
    var walletAmount = parseFloat("{{ $walletAmount ?? 0 }}");

    if (walletAmount < reportRate) {
        toastr.error('Insufficient wallet balance (Required: ₹' + reportRate + ', Available: ₹' + walletAmount + '). Please recharge your wallet.');
        setTimeout(function() {
            window.location.href = "{{ route('front.walletRecharge') }}";
        }, 1500);
        return;
    }

    $('#astroReportSubmitBtn').hide();
    $('#astroReportLoaderBtn').show();

    var formData = $(this).serialize();

    $.ajax({
        url: "{{ route('api.addReport', ['token' => $token]) }}",
        type: 'POST',
        data: formData,
        success: function(response) {
            $('#astroReportSubmitBtn').show();
            $('#astroReportLoaderBtn').hide();
            $('#astroReportIntakeModal').modal('hide');
            toastr.success('Report request sent to {{ $getAstrologer['recordList'][0]['name'] }} successfully!');
            setTimeout(function() {
                window.location.href = "{{ route('front.getMyReport') }}";
            }, 1500);
        },
        error: function(xhr) {
            $('#astroReportSubmitBtn').show();
            $('#astroReportLoaderBtn').hide();
            var errMsg = 'Unable to send report request. Please try again.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errMsg = xhr.responseJSON.message;
            } else if (xhr.responseJSON && xhr.responseJSON.recordList && xhr.responseJSON.recordList.message) {
                errMsg = xhr.responseJSON.recordList.message;
            }
            toastr.error(errMsg);
        }
    });
});


</script>

    <script>

        $(document).ready(function() {
            $('.loadGiftItem').on('click', function() {
                $('.loadGiftItem').removeClass('selected');
                $(this).addClass('selected');

                var selectedGiftId = $(this).data('gift-id');
                var giftamount = $(this).data('gift-amount');

                $('input[name="giftId"]').val(selectedGiftId);
                $('input[name="giftamount"]').val(giftamount);
            });



            $('#send-gift').click(function(e) {
                e.preventDefault();

                var textarea = document.getElementById("giftamount").value;

                // Check if textarea is empty and prevent form submission
                if (textarea.trim() === "") {
                    toastr.error('Please select a gift🎁');
                    event.preventDefault(); // Prevent form submission if empty
                    return;
                }
                var giftamount=$("#giftamount").val();
                
                @php
                    use Symfony\Component\HttpFoundation\Session\Session;
                    $session = new Session();
                    $token = $session->get('token');

                $wallet_amount = '';
                if (authcheck()) {
                    $wallet_amount = $walletAmount;
                }

                @endphp

                var wallet_amount = "{{ $wallet_amount }}";

                $('#send-gift').hide();
                $('#send-giftBtn').show();
                setTimeout(function() {
                    $('#send-gift').show();
                    $('#send-giftBtn').hide();
                }, 7000);


                var formData = $('#giftForm').serialize();

              if (parseInt(giftamount) > parseInt(wallet_amount)) {
                  toastr.error('Insufficient Balance');
                  window.location.href="{{ route('front.walletRecharge') }}"
              return false;

              }

                $.ajax({
                    url: '{{ route('api.sendGifts', ['token' => $token]) }}',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        toastr.success('Gift Sent Successfully');
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    },
                    error: function(xhr, status, error) {
                        toastr.error(xhr.responseText);
                    }
                });
            });

            // Follow
            $('#btnFollow').click(function(e) {
                e.preventDefault();

                @php
                    $token = $session->get('token');
                @endphp

                var formData = $('#followastro').serialize();
                $.ajax({
                    url: '{{ route('api.addFollowing', ['token' => $token]) }}',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        toastr.success('Followed Successfully');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    },
                    error: function(xhr, status, error) {
                        toastr.error(xhr.responseText);
                    }
                });
            });

            // Unfollow
            $('#btnUnFollow').click(function(e) {
                e.preventDefault();
                @php
                    $token = $session->get('token');
                @endphp

                var formData = $('#unfollowfollowastro').serialize();
                $.ajax({
                    url: '{{ route('api.updateFollowing', ['token' => $token]) }}',
                    type: 'POST',
                    data: formData,
                    success: function(response) {
                        toastr.success('UnFollowed Successfully');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    },
                    error: function(xhr, status, error) {
                        toastr.error(xhr.responseText);
                    }
                });
            });


        });
    </script>

    {{-- for chat --}}
    <script>
        const firestore = firebase.firestore();
        // Function to send a message
        function sendMessage(senderId, receiverId, message, isEndMessage, attachementPath) {
            const chatRef = firestore.collection('chats').doc(`${receiverId}_${senderId}`).collection('userschat').doc(
                receiverId).collection('messages');
            const timestamp = new Date();
            // Generate a unique ID for the message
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
                    attachementPath: attachementPath, // Pass attachementPath to the message object
                })
                .then(() => {
                    // console.log("Message sent with ID: ", messageId);
                })
                .catch((error) => {
                    console.error("Error sending message: ", error);
                });
        }

        $(document).ready(function() {
            $('#intakeBtn').click(function(e) {
                e.preventDefault();

                var form = document.getElementById('intakeForm');
                if (form.checkValidity() === false) {
                    form.reportValidity();
                    return;
                }

                @if (authcheck())
                    var sessionAvailable = "{{ $isChatSessionavailable}}";
                @endif


                if (sessionAvailable == false) {
                    toastr.error('Your request is already there');
                    return false;
                }

                $('#intakeBtn').hide();
                $('#loaderintakeBtn').show();
                setTimeout(function() {
                    $('#intakeBtn').show();
                    $('#loaderintakeBtn').hide();
                }, 3000);


                var astrocharge = {{ $getAstrologer['recordList'][0]['charge'] }};


                <?php
                $wallet_amount = '';
                if (authcheck()) {
                    $wallet_amount = authcheck()['totalWalletAmount'];
                }
                ?>

                var formData = $('#intakeForm').serialize();


                // Parse form data as URL parameters
                var urlParams = new URLSearchParams(formData);
                var chat_duration = parseInt(urlParams.get('chat_duration'));

                var chat_duration_minutes = Math.ceil(chat_duration / 60);

                var total_charge = astrocharge * chat_duration_minutes;
                var isFreeAvailable = "{{ $getAstrologer['recordList'][0]['isFreeAvailable'] }}";

                var wallet_amount = "{{ $wallet_amount }}";

                // for message send
                var astrologerId="{{$getAstrologer['recordList'][0]['id']}}";
                @if (authcheck())
                var userId="{{authcheck()['id']}}";
                @endif
                var formDatas = $('#intakeForm').serializeArray();
                var name = formDatas.find(item => item.name === 'name').value;
                var gender = formDatas.find(item => item.name === 'gender').value;
                var birthDate = formDatas.find(item => item.name === 'birthDate').value;
                var birthTime = formDatas.find(item => item.name === 'birthTime').value;
                var birthPlace = formDatas.find(item => item.name === 'birthPlace').value;
                var maritalStatus = formDatas.find(item => item.name === 'maritalStatus').value;
                var topicOfConcern = formDatas.find(item => item.name === 'topicOfConcern').value;

                var message = `Hi {{$getAstrologer['recordList'][0]['name']}}
                Below are my details:

                Name: ${name},
                Gender: ${gender},
                DOB: ${birthDate},
                TOB: ${birthTime},
                POB: ${birthPlace},
                Marital status: ${maritalStatus},
                TOPIC: ${topicOfConcern}

                This is an automated message to confirm that chat has started.`;


                // Check if free chat is available and wallet has sufficient balance
                if (isFreeAvailable != true) {
                    if (total_charge <= wallet_amount) {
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
                                         sendMessage(userId, astrologerId, message, false,'');
                                         toastr.success('Request sent to the astrologer !');
                                         setTimeout(function() {
                                             window.location.reload();
                                         }, 1500);
                                    },
                                    error: function(xhr, status, error) {
                                    if (xhr.responseJSON && xhr.responseJSON.recordList && xhr.responseJSON.recordList.message) {
                                    toastr.error(xhr.responseJSON.recordList.message);
                                        } else {
                                            toastr.error(xhr.responseText);
                                        }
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

                    } else {
                        toastr.error('Insufficient balance. Please recharge your wallet.');
                        window.location.href="{{ route('front.walletRecharge') }}"
                    }
                } else {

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

                                    sendMessage(userId, astrologerId, message, false,'');
                                    var createdChatId = response.chatId || response.chatRequestId;
                                    if (createdChatId) {
                                        startChatPolling(createdChatId, astrologerId);
                                    } else {
                                        toastr.success('Chat Request Sent!');
                                        setTimeout(function() { window.location.reload(); }, 1500);
                                    }
                                },
                                error: function(xhr, status, error) {
                                    if (xhr.responseJSON && xhr.responseJSON.recordList && xhr.responseJSON.recordList.message) {
                                        toastr.error(xhr.responseJSON.recordList.message);
                                    } else {
                                        toastr.error(xhr.responseText);
                                    }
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
    </script>

    <script>
        $(document).ready(function() {


            $('#audio-call-btn').click(function() {
                $("#call_type").val("10");
                $("#astrocharge").val("{{ $getAstrologer['recordList'][0]['charge'] }}");

            });

            $('#video-call-btn').click(function() {
                $("#call_type").val("11");
                $("#astrocharge").val("{{ $getAstrologer['recordList'][0]['videoCallRate'] }}");

            });



            $('#callintakeBtn').click(function(e) {
                e.preventDefault();

                var form = document.getElementById('callintakeForm');
                if (form.checkValidity() === false) {
                    form.reportValidity();
                    return;
                }

                @if (authcheck())
                    var sessionAvailable = "{{ $isCallSessionavailable}}";
                @endif


                if (sessionAvailable == false) {
                    toastr.error('Your request is already there');
                    return false;
                }

                $('#callintakeBtn').hide();
                $('#callloaderintakeBtn').show();
                setTimeout(function() {
                    $('#callintakeBtn').show();
                    $('#callloaderintakeBtn').hide();
                }, 3000);

                astrocharge = $("#astrocharge").val();



                <?php
                $wallet_amount = '';
                if (authcheck()) {
                    $wallet_amount = authcheck()['totalWalletAmount'];
                }
                ?>

                var formData = $('#callintakeForm').serialize();

                // Parse form data as URL parameters
                var urlParams = new URLSearchParams(formData);
                var call_duration = parseInt(urlParams.get('call_duration'));
                var call_duration_minutes = Math.ceil(call_duration / 60);

                var total_charge = astrocharge * call_duration_minutes;

                var isFreeAvailable = "{{ $getAstrologer['recordList'][0]['isFreeAvailable'] }}";

                var wallet_amount = "{{ $wallet_amount }}";



                // Check if free chat is available and wallet has sufficient balance
                if (isFreeAvailable != true) {
                    if (total_charge <= wallet_amount) {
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

                                        setTimeout(function() {
                                            toastr.success(
                                                'Call Request Sent ! you will be notified if {{strtolower($professionTitle)}} accept your request.'
                                                );
                                            window.location.href = "{{ route('front.home') }}";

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

                    } else {
                        toastr.error('Insufficient balance. Please recharge your wallet.');
                        window.location.href="{{ route('front.walletRecharge') }}"
                    }
                } else {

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

                                    setTimeout(function() {
                                        toastr.success(
                                            'Call Request Sent ! you will be notified if {{strtolower($professionTitle)}} accept your request.'
                                            );
                                        window.location.href = "{{ route('front.home') }}";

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
        });
    </script>

     <script>
        $(document).ready(function() {
            $('#reportBlockBtn').click(function(e) {
                e.preventDefault();

                var textarea = document.getElementById("review");
                if (textarea.value.trim() === "") {
                    toastr.error('Please enter your reason.');
                    event.preventDefault(); // Prevent form submission if empty
                }

                @php
                    $token = $session->get('token');

                @endphp

                    var formData = $('#reportBlockForm').serialize();
                    $.ajax({
                        url: '{{ route('api.reportBlockAstrologer', ['token' => $token]) }}',
                        type: 'POST',
                        data: formData,
                        success: function(response) {
                            toastr.success('Reported Successfully');
                            setTimeout(function() {
                                window.location.reload()
                            }, 1000);
                        },
                        error: function(xhr, status, error) {
                            var errorMessage = JSON.parse(xhr.responseText).error.paymentMethod[0];
                            toastr.error(errorMessage);
                        }
                    });

            });
        });


        $(document).ready(function() {
            $('#btnunBlock').click(function(e) {
                e.preventDefault();

                @php
                    $token = $session->get('token');
                @endphp

                    var formData = $('#unblockastrologer').serialize();
                    $.ajax({
                        url: '{{ route('api.unblockAstrologer', ['token' => $token]) }}',
                        type: 'POST',
                        data: formData,
                        success: function(response) {
                            toastr.success('Unblocked Successfully ');
                            setTimeout(function() {
                                window.location.reload()
                            }, 1000);
                        },
                        error: function(xhr, status, error) {
                            var errorMessage = JSON.parse(xhr.responseText).error.paymentMethod[0];
                            toastr.error(errorMessage);
                        }
                    });

            });
        });
    </script>
<div class="modal fade rounded" id="waitingChatModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center p-4 shadow-lg" style="border-radius: 24px; border: 1.5px solid #F7E580; background: #FFFDF0;">
            <div class="mb-3 position-relative d-inline-block">
                <div class="spinner-grow text-warning" style="width: 3.5rem; height: 3.5rem;" role="status">
                    <span class="sr-only">Waiting...</span>
                </div>
            </div>
            <h5 class="font-weight-bold text-dark mb-1">Connecting with Astrologer</h5>
            <p class="font-13 text-muted mb-3">Waiting for <strong class="text-dark">{{ $getAstrologer['recordList'][0]['name'] ?? 'Astrologer' }}</strong> to accept your chat request...</p>
            <div class="badge badge-pill p-2 px-3 mb-3 font-14 font-weight-bold shadow-sm" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000;">
                <i class="fa-regular fa-clock mr-1"></i> <span id="waitingCountdown">60</span>s remaining
            </div>
            <p class="font-11 text-muted mb-3">You will be automatically redirected to the chat room as soon as accepted.</p>
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill font-weight-bold px-4" id="cancelWaitingChatBtn">Cancel Request</button>
        </div>
    </div>
</div>
@endsection