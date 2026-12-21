@extends('frontend.layout.master')

@section('content')
@php
$countries = DB::table('countries')
->orderByRaw("CASE WHEN phonecode = 91 THEN 0 ELSE 1 END")
->get();


use Symfony\Component\HttpFoundation\Session\Session;
$session = new Session();
$token = $session->get('token');

@endphp

<style>
    .modal-content {
        background-clip: border-box !important;
        border: none !important;
        border-radius: 0 !important;
    }

    .detailed-link:hover {
        color: #fff !important;
    }

    .read-more {
        color: blue;
    }

    h2.heading span[aria-expanded="true"] .fa-chevron-up {
        border: 2px solid #65a9fd;
        border-radius: 50%;
        padding: 5px;
        -webkit-text-stroke: 2px #fff5f6;
        font-size: 24px;
    }



    /* Center items only for web (screens wider than 768px) */
    @media (min-width: 768px) {
        .astrology-video-carousel {
            justify-items: center;
        }
    }

    .video-title {
        height: 60px;
    }


    #videoModal .close {
        font-size: 2rem;
        /* Use relative units (30px equivalent) */
        position: absolute;
        /* Position absolutely */
        right: 0;
        /* Adjust position */
        top: -2.5rem;
        /* Adjust position */
        z-index: 1;
        /* Ensure it's above the video */
        color: #fff;
        /* White color for visibility */
        opacity: 1;
        /* Ensure it's fully visible */
        transition: color 0.3s ease;
        /* Smooth hover effect */
    }

    #videoModal .close:hover {
        color: #ccc;
        /* Light gray on hover */
    }

    /* Responsive adjustments for smaller screens */
    @media (max-width: 768px) {
        #videoModal .close {
            font-size: 1.5rem;
            /* Smaller font size for mobile */
            top: -2rem;
            /* Adjust position for mobile */
        }
    }

    @media (max-width: 576px) {
        #videoModal .close {
            font-size: 1.25rem;
            /* Even smaller font size for very small screens */
            top: -0.5rem;
            /* Adjust position for very small screens */
        }
    }

    #videoModal .modal-header {
        padding: 0;
        /* Remove padding */
        border: none;
        /* Remove border */
    }

    #videoModal .modal-body {
        padding: 0;
        /* Remove padding */
    }
</style>


<!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"> -->
<!-- Modal -->
@php
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

// Random astrologer select karo
$randomAstrologer = DB::table('astrologers')
->where('callStatus', 'Online')
->inRandomOrder()
->first();

$token = session('token');
$wallet_amount = authcheck()['totalWalletAmount'] ?? 0;
$siteLogoObj = DB::table('systemflag')->where('name', 'AdminLogo')->select('value')->first();
$siteLogoUrl = $siteLogoObj && !empty($siteLogoObj->value) ? asset($siteLogoObj->value) : '';
@endphp

@if(Auth::check())
@if ($isFreeAvailable == true)
<style>
#autoModal {
    z-index: 200060 !important;
    overflow-y: auto !important;
    padding: 10px !important;
}
#autoModal .modal-dialog {
    max-width: 580px !important;
    margin: 1.5rem auto !important;
    max-height: calc(100vh - 3rem) !important;
    display: flex !important;
    align-items: center !important;
}
#autoModal .modal-content {
    border: none !important;
    border-radius: 20px !important;
    overflow: hidden !important;
    box-shadow: 0 24px 64px rgba(0,0,0,0.2) !important;
    background: #FFFDF0 !important;
    font-family: 'Inter', 'Segoe UI', sans-serif;
    max-height: calc(100vh - 3rem) !important;
    display: flex !important;
    flex-direction: column !important;
    width: 100% !important;
}
#autoModal .modal-header {
    background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
    border: none !important;
    padding: 14px 22px !important;
    align-items: center;
    flex-shrink: 0 !important;
    position: sticky;
    top: 0;
    z-index: 10;
}
#autoModal .modal-header .modal-title-wrap {
    display: flex; align-items: center; gap: 10px;
}
#autoModal .modal-header .modal-astro-icon {
    width: 34px; height: 34px;
    background: transparent !important;
    border-radius: 50% !important;
    display: flex; align-items: center; justify-content: center;
    padding: 0;
    flex-shrink: 0;
    box-shadow: none !important;
}
#autoModal .modal-header .intake-modal-title {
    color: #000000 !important;
    font-size: 0.95rem !important;
    font-weight: 800 !important;
    margin: 0 !important;
    line-height: 1.3;
}
#autoModal .modal-header #closeModalBtn {
    background: rgba(0,0,0,0.12) !important;
    border: 1.5px solid rgba(0,0,0,0.25) !important;
    color: #000000 !important;
    border-radius: 20px !important;
    font-size: 12px !important;
    font-weight: 800 !important;
    padding: 5px 16px !important;
    transition: background 0.2s ease !important;
    margin-left: auto;
    cursor: pointer;
}
#autoModal .modal-header #closeModalBtn:hover {
    background: rgba(0,0,0,0.22) !important;
}
#autoModal .modal-body {
    padding: 20px 24px 16px !important;
    background: #FFFDF0 !important;
    overflow-y: auto !important;
    flex: 1 1 auto;
    max-height: calc(100vh - 120px) !important;
}
#autoModal .intake-form-label {
    font-size: 0.8rem;
    font-weight: 700;
    color: #1a1a1a;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-bottom: 6px;
    display: block;
}
#autoModal .intake-form-label .req { color: #d78b00; }
#autoModal .intake-input {
    border: 1.5px solid #F7E580 !important;
    border-radius: 10px !important;
    background: #FFFDF0 !important;
    font-size: 0.9rem !important;
    font-weight: 700 !important;
    color: #1e293b !important;
    padding: 9px 13px !important;
    height: auto !important;
    transition: border-color 0.2s, box-shadow 0.2s !important;
    box-shadow: none !important;
}
#autoModal .intake-input:focus {
    border-color: #FBC02D !important;
    box-shadow: 0 0 0 3px rgba(251,192,45,0.25) !important;
    outline: none !important;
}
#autoModal .intake-phone-wrap {
    border: 1.5px solid #F7E580 !important;
    border-radius: 10px !important;
    overflow: hidden;
    background: #FFFDF0;
    display: flex;
    transition: border-color 0.2s, box-shadow 0.2s;
}
#autoModal .intake-phone-wrap:focus-within {
    border-color: #FBC02D !important;
    box-shadow: 0 0 0 3px rgba(251,192,45,0.25) !important;
}
#autoModal .intake-phone-wrap select {
    border: none !important;
    border-right: 1.5px solid #F7E580 !important;
    background: #FFFDE6 !important;
    font-size: 0.85rem !important;
    font-weight: 700 !important;
    padding: 9px 8px !important;
    height: auto !important;
    box-shadow: none !important;
    outline: none !important;
    color: #374151;
}
#autoModal .intake-phone-wrap input {
    border: none !important;
    box-shadow: none !important;
    font-size: 0.9rem !important;
    font-weight: 700 !important;
    padding: 9px 12px !important;
    height: auto !important;
    background: #FFFDF0 !important;
    outline: none !important;
}
#autoModal .intake-divider {
    height: 1px;
    background: linear-gradient(90deg, transparent, #F7E580, transparent);
    margin: 6px 0 14px;
}
#autoModal .call-option-wrap {
    display: flex; gap: 12px; flex-wrap: wrap;
    margin: 4px 0 8px;
}
#autoModal .call-option-label {
    display: flex; align-items: center; gap: 7px;
    background: #FFFDF0;
    border: 1.5px solid #F7E580;
    border-radius: 30px;
    padding: 8px 18px;
    font-size: 0.85rem;
    font-weight: 700;
    color: #374151;
    cursor: pointer;
    transition: all 0.18s ease;
    user-select: none;
}
#autoModal .call-option-label input { display: none; }
#autoModal .call-option-label.active,
#autoModal .call-option-label:has(input:checked) {
    background: #FFFDE6 !important;
    border-color: #FBC02D !important;
    color: #000000 !important;
    font-weight: 800 !important;
}
#autoModal .call-option-label i { font-size: 14px; color: #d78b00 !important; }
#autoModal #callintakeBtn {
    background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
    border: none !important;
    border-radius: 30px !important;
    padding: 13px 28px !important;
    font-size: 0.95rem !important;
    font-weight: 800 !important;
    letter-spacing: 0.5px !important;
    color: #000000 !important;
    width: 100% !important;
    box-shadow: 0 8px 24px rgba(251,192,45,0.35) !important;
    transition: all 0.22s ease !important;
    text-transform: uppercase;
}
#autoModal #callintakeBtn:hover {
    transform: translateY(-2px) !important;
    background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
    box-shadow: 0 14px 32px rgba(255,160,0,0.45) !important;
    color: #000000 !important;
}
#autoModal #callloaderintakeBtn {
    background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
    border: none !important;
    border-radius: 30px !important;
    padding: 13px 28px !important;
    font-weight: 800 !important;
    color: #000000 !important;
    opacity: 0.75;
}
@media (max-width: 576px) {
    #autoModal { padding: 5px !important; }
    #autoModal .modal-dialog { margin: 0.5rem auto !important; max-height: calc(100vh - 1rem) !important; }
    #autoModal .modal-content { max-height: calc(100vh - 1rem) !important; }
    #autoModal .modal-header { padding: 12px 16px !important; }
    #autoModal .modal-body { padding: 14px 16px 12px !important; max-height: calc(100vh - 90px) !important; }
    #autoModal .intake-modal-title { font-size: 0.82rem !important; }
    #autoModal .call-option-wrap { flex-direction: row; gap: 8px; }
    #autoModal .call-option-label { font-size: 0.8rem; padding: 7px 14px; }
}
</style>

<div class="modal fade" id="autoModal" tabindex="-1" aria-labelledby="autoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title-wrap">
                    <div class="modal-astro-icon">
                        @if(!empty($siteLogoUrl))
                            <img src="{{ $siteLogoUrl }}" alt="Logo" style="width:100%; height:100%; object-fit:contain; border-radius:6px;">
                        @else
                            <i class="fa-solid fa-om" style="color:#ff6b00; font-size:18px;"></i>
                        @endif
                    </div>
                    <h5 class="intake-modal-title" id="autoModalLabel">Would you like to connect with an astrologer now?</h5>
                </div>
                <!-- <button type="button" class="btn btn-sm btn-danger" id="doNotShowmodule">Hide</button> -->
                <button type="button" class="btn btn-sm" id="closeModalBtn">Close</button>
            </div>

            <div class="modal-body">
                <form class="font-14" method="post" id="callintakeForm">

                    @if (authcheck())
                    <input type="hidden" name="userId" value="{{ authcheck()['id'] }}">
                    @endif

                    <input type="hidden" name="call_type" id="call_type" value="10">
                    <input type="hidden" name="astrocharge" id="astrocharge" value="">
                    <input type="hidden" name="astrologerId" id="astroId" value="{{ $randomAstrologer->id ?? '' }}">

                    <div class="row">
                        <div class="col-12 col-md-6 py-2">
                            <div class="form-group mb-0">
                                <label class="intake-form-label" for="Name">Name <span class="req">*</span></label>
                                <input class="form-control intake-input border-pink matchInTxt" id="Name" name="name"
                                    placeholder="Enter Name" type="text"
                                    value="{{ $getIntakeForm['recordList'][0]['name'] ?? '' }}"
                                    pattern="^[a-zA-Z\s]{2,50}$" required>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 py-2">
                            <label class="intake-form-label" for="contact">Contact No <span class="req">*</span></label>
                            <div class="intake-phone-wrap inputform country-dropdown-container">
                                <select class="select2" id="countryCode1" name="countryCode">
                                    @foreach ($countries as $country)
                                    <option value="{{ $country->phonecode }}">+{{ $country->phonecode }} {{ $country->iso }}</option>
                                    @endforeach
                                </select>
                                <input class="mobilenumber" id="contact" maxlength="12" name="phoneNumber"
                                    type="number"
                                    value="{{ $getIntakeForm['recordList'][0]['phoneNumber'] ?? ''}}" required>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 py-2">
                            <label class="intake-form-label">Gender <span class="req">*</span></label>
                            <select class="form-control intake-input" id="Gender" name="gender" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6 py-2">
                            <label class="intake-form-label">Birthdate <span class="req">*</span></label>
                            <input class="form-control intake-input" id="BirthDate" name="birthDate" type="date"
                                value="{{ isset($getIntakeForm['recordList'][0]['birthDate']) ? date('Y-m-d', strtotime($getIntakeForm['recordList'][0]['birthDate'])) : '' }}"
                                required>
                        </div>

                        <div class="col-12 col-md-6 py-2">
                            <label class="intake-form-label">Birthtime</label>
                            <input class="form-control intake-input" id="BirthTime" name="birthTime" type="time"
                                value="{{ $getIntakeForm['recordList'][0]['birthTime'] ?? '' }}">
                        </div>

                        <input type="hidden" id="latitude" name="latitude"
                            value="{{ $getIntakeForm['recordList'][0]['latitude'] ?? '' }}">
                        <input type="hidden" id="longitude" name="longitude"
                            value="{{ $getIntakeForm['recordList'][0]['longitude'] ?? '' }}">
                        <input type="hidden" id="timezone" name="timezone"
                            value="{{ $getIntakeForm['recordList'][0]['timezone'] ?? '5.5' }}">

                        <div class="col-12 col-md-6 py-2">
                            <label class="intake-form-label">Birthplace <span class="req">*</span></label>
                            <input class="form-control intake-input" id="BirthPlace" name="birthPlace" type="text"
                                value="{{ $getIntakeForm['recordList'][0]['birthPlace'] ?? '' }}" required>
                        </div>

                        <div class="col-12 col-md-6 py-2">
                            <label class="intake-form-label">Marital Status <span class="req">*</span></label>
                            <select class="form-control intake-input" id="MaritalStatus" name="maritalStatus" required>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Divorced">Divorced</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-6 py-2">
                            <label class="intake-form-label">Occupation</label>
                            <input class="form-control intake-input" id="Occupation" name="occupation" type="text"
                                value="{{ $getIntakeForm['recordList'][0]['occupation'] ?? '' }}">
                        </div>

                        <div class="col-12 col-md-6 py-2">
                            <label class="intake-form-label">Topic Of Concern</label>
                            <input class="form-control intake-input" id="TopicOfConcern" name="topicOfConcern" type="text"
                                value="{{ $getIntakeForm['recordList'][0]['topicOfConcern'] ?? '' }}">
                        </div>

                        @if (authcheck())
                        @if ($isFreeAvailable == false)
                        <input type="hidden" name="isFreeSession" value="0">
                        @else
                        <input type="hidden" name="call_duration" value="{{ $getIntakeForm['default_time'] ?? '' }}">
                        <input type="hidden" name="isFreeSession" value="1">
                        @endif
                        @endif
                    </div>

                    <div class="intake-divider"></div>

                    <div class="col-12 pb-2 pt-1">
                        <label class="intake-form-label mb-2">Call Type</label>
                        <div class="call-option-wrap">
                            <label class="call-option-label active" id="callOptLabel10">
                                <input type="radio" name="call_option" value="10" class="callOptionRadio" checked>
                                <i class="fa-solid fa-phone"></i> Audio Call
                            </label>
                            <label class="call-option-label" id="callOptLabel11">
                                <input type="radio" name="call_option" value="11" class="callOptionRadio">
                                <i class="fa-solid fa-video"></i> Video Call
                            </label>
                            <!-- <label class="call-option-label">
                                <input type="radio" name="call_option" value="12" class="callOptionRadio">
                                <i class="fa-solid fa-message"></i> Chat
                            </label> -->
                        </div>
                    </div>

                    <div class="col-12 col-md-12 pt-2 pb-1">
                        <div class="row">
                            <div class="col-12 text-center mt-2" style="display: flex;">
                                <button class="font-weight-bold ml-0 w-100 btn btn-chat" id="callloaderintakeBtn"
                                    type="button" style="display:none;" disabled>
                                    <span class="spinner-border spinner-border-sm"></span> Loading...
                                </button>
                                <button type="submit" class="btn btn-block btn-chat" id="callintakeBtn">
                                    <i class="fa-solid fa-phone mr-2"></i>Start Audio Call
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

        </div>
    </div>
</div>
@endif
@endif

<script>
    $(document).ready(function() {
        $('input[name="call_option"]').change(function() {
            let selectedVal = $(this).val();
            let callText = "Audio Call";
            let iconClass = "fa-phone";

            if (selectedVal == "10") {
                callText = "Audio Call";
                iconClass = "fa-phone";
            } else if (selectedVal == "11") {
                callText = "Video Call";
                iconClass = "fa-video";
            } else {
                callText = "Chat";
                iconClass = "fa-comments";
            }

            $('.call-option-label').removeClass('active');
            $(this).closest('.call-option-label').addClass('active');

            $('#call_type').val(selectedVal);
            $('#callintakeBtn').html(`<i class="fa-solid ${iconClass} mr-2"></i>Start ${callText}`);
        });

        $('#callintakeForm').submit(function(e) {
            e.preventDefault();
            let callType = $('#call_type').val();
            console.log("Selected Call Type:", callType);
        });
    });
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
            $btn.prop('disabled', true).html('<span class="loader"></span> Loading...');
            authcheck = "{{ authcheck() }}";
            // Get current filters
            let sortBy = $('select[name="sortBy"]').val(); // Sorting dropdown
            let astrologerCategoryId = $('input[name="astrologerCategoryId"]').val(); // Hidden input or category filter
            let searchTerm = $('input[name="s"]').val(); // Search box

            // Add filters to the nextPageUrl if not already there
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
                            <div id="ATAAIOfferTile" class="psychic-card overflow-hidden expertOnline ask-guruji" data-astrologer-id="${astrologer.id}">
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
                                                    <img src="{{ asset('public/frontend/homeimage/rupee-coin-outline-icon.svg') }}" height="16" width="16" alt="">&nbsp; &nbsp;
                                                    <span class="exprt-price mr-2">
                                                        <i class="fa-solid fa-phone mr-1"></i>${astrologer.emergency_audio_charge}
                                                    </span>
                                                    <i class="fa-solid fa-video mt-1 mr-1"></i>${astrologer.emergency_video_charge}
                                                </span>
                                            `: (astrologer.isFreeAvailable) ? `
                                                <span class="font-13 font-weight-semi-bold d-flex">
                                                    <span class="exprt-price">
                                                        <img src="{{ asset('public/frontend/homeimage/rupee-coin-outline-icon.svg') }}" height="16" width="16" alt="">&nbsp; <del> ${astrologer.charge}</del>/Min
                                                    </span>
                                                    <span class="free-badge text-uppercase color-red ml-2">Free</span>
                                                </span>
                                            ` : `
                                                <span class="font-13 font-weight-semi-bold d-flex">
                                                    <img src="{{ asset('public/frontend/homeimage/rupee-coin-outline-icon.svg') }}" height="16" width="16" alt="">&nbsp; &nbsp;
                                                    <span class="exprt-price mr-2">
                                                        <i class="fa-solid fa-phone mr-1"></i>${astrologer.charge}
                                                    </span>
                                                    <i class="fa-solid fa-video mt-1 mr-1"></i>${astrologer.videoCallRate}
                                                </span>
                                            `}
                                        </li>
                                    </ul>
                                    <div class="d-flex align-items-end position-relative">
                                        <div class="d-block">
                                            <div class="row">
                                                <div class="psy-review-section col-12">
                                                    <div>
                                                        <span class="colorblack font-12 m-0 p-0 d-block">
                                                            <span style="color: #495057;font-size: 14px;font-weight: bold;">${astrologer.rating}</span>
                                                             <span>
                                                                ${Array.from({ length: 5 }, (_, i) => `
                            $ {
                                i < astrologer.rating ? `
                                                                        <i class="fas fa-star filled-star" style="font-size:10px"></i>
                                                                    ` : `
                                                                        <i class="far fa-star empty-star" style="font-size:10px"></i>
                                                                    `
                            }
                            `).join('')}
                                                            </span>
                                                        </span>
                                                    </div>
                                                    <div>
                                                        <span style="color: gray;font-size: 12px">${astrologer.totalOrder || 0} Sessions</span>
                                                    </div>
                                                </div>
                                                <div class="col-3 responsiveCallBtn mt-1">
                                                      ${
                                                      astrologer.callStatus === 'Offline' && astrologer.emergencyCallStatus ? `
                                                          <a class="btn-block btn btn-call btn-audio-call align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#callintake"'}>
                                                              <i class="fa-solid fa-phone"></i>&nbsp;Call
                                                          </a>
                                                      ` : (
                                                          astrologer.callStatus === 'Busy' || astrologer.callStatus === 'Offline' || !astrologer.callStatus ? `
                                                              <a class="btn-block btn btn-call align-items-center" style="font-size: 14px !important;">
                                                                  ${astrologer.callStatus || 'Offline'}
                                                              </a>
                                                          ` : `
                                                              <a class="btn-block btn btn-call btn-audio-call align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#callintake"'}>
                                                                  <i class="fa-solid fa-phone"></i>&nbsp;Call
                                                              </a>
                                                          `
                                                      )
                                                    }
                                                </div>
                                                <div class="col-3 responsiveVideoBtn mt-1">
                                                    ${
                                                    astrologer.callStatus === 'Offline' && astrologer.emergencyCallStatus ? `
                                                        <a class="btn-block btn btn-call btn-video-call align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#callintake"'}>
                                                            <i class="fa-solid fa-video"></i>&nbsp;Call
                                                        </a>
                                                    ` : (
                                                        astrologer.callStatus === 'Busy' || astrologer.callStatus === 'Offline' || !astrologer.callStatus ? `
                                                            <a class="btn-block btn btn-call align-items-center" style="font-size: 14px !important;">
                                                                ${astrologer.callStatus || 'Offline'}
                                                            </a>
                                                        ` : `
                                                            <a class="btn-block btn btn-call btn-video-call align-items-center" role="button" data-toggle="modal" ${!authcheck ? 'data-target="#loginSignUp"' : 'data-target="#callintake"'}>
                                                                <i class="fa-solid fa-video"></i>&nbsp;Call
                                                            </a>
                                                        `
                                                    )
                                                   }
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        `;
                        });
                        $('#expert-list').append(html);

                        // Update the nextPageUrl for the next request
                        nextPageUrl = response.getAstrologer.next_page_url;

                        // If there's no next page, remove the button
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
                }
            });
        });
    });

    function initializeAutocomplete(inputId) {
        var input = document.getElementById(inputId);
        var autocomplete = new google.maps.places.Autocomplete(input);
        var originLatitude = document.getElementById('latitude');
        var originLongitude = document.getElementById('longitude');

        autocomplete.addListener('place_changed', function(event) {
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
    initializeAutocomplete('BirthPlace');
</script>


<script>
    $(document).ready(function() {


        @if($getAstrologer)
        $(document).on('click', '.btn-audio-call', function() {

            var astrologerCard = $(this).closest('.psychic-card');
            var astrologerId = astrologerCard.data('astrologer-id');

            $('#astroId').val(astrologerId);
            var astrologerId = $('#astroId').val();

            $("#call_type").val(10);
            var astroChargeText = astrologerCard.find('.exprt-price').text().trim();

            // Extract numerical value from the charge text
            var astroCharge = parseFloat(astroChargeText.match(/[\d.]+/));

            $('#astroCharge').val(astroCharge);

        });


        $(document).on('click', '.btn-video-call', function() {
            var astrologerCard = $(this).closest('.psychic-card');
            var astrologerId = astrologerCard.data('astrologer-id');
            $('#astroId').val(astrologerId);
            var astrologerId = $('#astroId').val();

            $("#call_type").val(11);
            var astroChargeText = astrologerCard.find('.exprt-price').text().trim();

            // Extract numerical value from the charge text
            var astroCharge = parseFloat(astroChargeText.match(/[\d.]+/));

            $('#astroCharge').val(astroCharge);

        });

        $(document).on('click', '.btn-chat', function() {
            var astrologerCard = $(this).closest('.psychic-card');
            var astrologerId = astrologerCard.data('astrologer-id');
            $('#astroId').val(astrologerId);
            var astrologerId = $('#astroId').val();
            $("#call_type").val(12);
            var astroChargeText = astrologerCard.find('.exprt-price').text().trim();
            var astroCharge = parseFloat(astroChargeText.match(/[\d.]+/));

            $('#astroCharge').val(astroCharge);
        });
        @endif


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
                // Check if free chat is available and wallet has sufficient balance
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






<style>
    .panchang-enhanced-card {
        background: linear-gradient(135deg, #fff8e1 0%, #ffe0b2 100%);
        /* Light Cream to Soft Orange */
        border-radius: 16px;
        padding: 24px;
        border: 2px solid #ffcc80;
        /* Soft Orange border */
        box-shadow: 0 10px 30px rgba(139, 0, 0, 0.1);
        color: var(--text-main, #4e342e);
    }

    .panchang-header {
        border-bottom: 2px solid rgba(139, 0, 0, 0.1);
        padding-bottom: 15px;
        margin-bottom: 20px;
    }

    .time-card-item {
        background: #ffffff;
        border-radius: 12px;
        padding: 10px !important;
        /* Increased padding */
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 5px !important;
        /* Force gap */
        font-size: 0.9rem;
        transition: transform 0.2s, box-shadow 0.2s;
        height: 100%;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    .time-card-item:hover {
        transform: translateY(-3px);
        box-shadow: 0 6px 15px rgba(255, 153, 51, 0.2);
    }

    .panchang-details-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 10px 0;
        border-bottom: 1px dotted rgba(78, 52, 46, 0.2);
        font-size: 0.95rem;
    }

    .panchang-details-row:last-child {
        border-bottom: none;
    }

    .detail-label {
        color: var(--secondary-color, #8b0000);
        /* Maroon for labels */
        font-weight: 700;
        min-width: 120px;
    }

    .detail-value {
        text-align: right;
        opacity: 1;
        font-weight: 500;
        color: var(--text-main, #4e342e);
    }

    .kundli-hover-effect {
        transition: all 0.4s ease;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        height: 100%;
        display: block;
        background-color: var(--light-bg, #fff8e1);
        border: 2px solid #ffcc80;
    }

    .kundli-hover-effect:hover img {
        transform: scale(1.03);
    }

    .kundli-hover-effect img {
        transition: transform 0.5s ease;
        width: 100%;
        height: 100%;
        object-fit: contain;
        background-color: var(--light-bg, #fff8e1);
    }

    .detailed-btn {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 10px 24px;
        border-radius: 30px;
        font-weight: 700;
        display: inline-block;
        transition: all 0.3s;
        text-decoration: none;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
    }

    .detailed-btn:hover {
        transform: translateY(-2px);
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 8px 20px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }

    .icon-gap-time {
        margin-right: 12px !important;
        /* Forces gap */
        display: inline-block;
        font-size: 1.2em;
        /* Slightly larger icon */
        vertical-align: middle;
    }
</style>

<div class="container my-5 mt-5">
    <div class="row g-4 align-items-stretch">
        <!-- Kundli Analysis Section -->
        <div class="col-md-6">
            <div class="kundli-card kundli-hover-effect d-none d-md-block" data-aos="fade-right" data-aos-delay="200">
                <a href="{{ route('front.getkundali') }}" class="h-100 w-100 d-block">
                    <img src="{{ asset('public/frontend/homeimage/home-analyze.png') }}" alt="Sage Icon">
                </a>
            </div>
        </div>
        {{-- @if (isset($Tpanchangs) && count($Tpanchangs) > 0 && $Tpanchangs['status'] != 402 && $Tpanchangs['status'] != 400) --}}
        <!-- Panchang Section -->
        <div class="col-md-6" data-aos="fade-left" data-aos-delay="200">
            <div class="panchang-card panchang-enhanced-card h-100">
                <div class="panchang-header">
                    <h3 class="font-30 mb-1" style="color: var(--secondary-color, #8b0000)">Today's Panchang</h3>
                    <p class="mb-0"><strong class="font-22" style="color: #4e342e">{{ $Tpanchangs['response']['date'] ?? date('d-m-Y h:i a') }}</strong></p>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6 mb-4 ">
                        <div class="time-card-item">
                            <small class="text-secondary d-block mb-1">Sunrise</small>
                            <strong style="color: #4e342e"><span class="icon-gap-time">🌅</span>{{ $Tpanchangs['response']['advanced_details']['sun_rise'] ?? '7:00:50 AM' }}</strong>
                        </div>
                    </div>
                    <div class="col-6 mb-4">
                        <div class="time-card-item">
                            <small class="text-secondary d-block mb-1">Sunset</small>
                            <strong style="color: #4e342e"><span class="icon-gap-time">🌇</span>{{ $Tpanchangs['response']['advanced_details']['sun_set'] ?? '6:44:15 PM'}}</strong>
                        </div>
                    </div>
                    <div class="col-6 mb-4">
                        <div class="time-card-item">
                            <small class="text-secondary d-block mb-1">Moonrise</small>
                            <strong style="color: #4e342e"><span class="icon-gap-time">🌙</span>{{ $Tpanchangs['response']['advanced_details']['moon_rise'] ?? '7:45:26 AM'}}</strong>
                        </div>
                    </div>
                    <div class="col-6 mb-4">
                        <div class="time-card-item">
                            <small class="text-secondary d-block mb-1">Moonset</small>
                            <strong style="color: #4e342e"><span class="icon-gap-time">🌓</span>{{ $Tpanchangs['response']['advanced_details']['moon_set'] ?? '8:09:49 PM'}}</strong>
                        </div>
                    </div>
                </div>
                <div class="mt-3">
                    <?php
                    $todaysDate = date('D M d Y');
                    ?>

                    <div class="panchang-details-row">
                        <span class="detail-label">Month (Amanta)</span>
                        <span class="detail-value">{{ $Tpanchangs['response']['advanced_details']['masa']['amanta_name'] ?? 'Phalguna'}}</span>
                    </div>
                    <div class="panchang-details-row">
                        <span class="detail-label">Samvat</span>
                        <span class="detail-value">
                            Vikram {{ $Tpanchangs['response']['advanced_details']['years']['vikram_samvaat'] ?? '2081'}} -
                            {{ $Tpanchangs['response']['advanced_details']['years']['vikram_samvaat_name'] ?? 'Pingala'}}
                        </span>
                    </div>
                    <div class="panchang-details-row">
                        <span class="detail-label">Tithi</span>
                        <span class="detail-value">
                            {{ $Tpanchangs['response']['tithi']['name'] ?? 'Dwitiya'}}<br>
                            <small class="text-muted">till {{ $Tpanchangs['response']['tithi']['end'] ?? "$todaysDate 1:18:41 PM"}}</small>
                        </span>
                    </div>
                    <div class="panchang-details-row">
                        <span class="detail-label">Nakshatra</span>
                        <span class="detail-value">
                            {{ $Tpanchangs['response']['nakshatra']['name'] ?? 'PurvaBhadra'}}<br>
                            <small class="text-muted">till {{ $Tpanchangs['response']['nakshatra']['end'] ?? "$todaysDate 11:44:39 PM"}}</small>
                        </span>
                    </div>
                    <div class="panchang-details-row">
                        <span class="detail-label">Karan</span>
                        <span class="detail-value">
                            {{ $Tpanchangs['response']['karana']['name'] ?? 'Balava'}}<br>
                            <small class="text-muted">till {{ $Tpanchangs['response']['karana']['end'] ?? "$todaysDate 10:57:29 AM"}}</small>
                        </span>
                    </div>
                    <div class="panchang-details-row">
                        <span class="detail-label">Yog</span>
                        <span class="detail-value">
                            {{ $Tpanchangs['response']['yoga']['name'] ?? 'Sadhya' }}<br>
                            <small class="text-muted">till {{ $Tpanchangs['response']['yoga']['end'] ?? "$todaysDate 3:58:31 PM"}}</small>
                        </span>
                    </div>

                    <div class="text-right mt-3">
                        <a href="{{route('front.getPanchang')}}" class="detailed-btn">Detailed Panchang <i class="fa fa-arrow-right ml-1"></i></a>
                    </div>
                </div>
            </div>
        </div>
        {{-- @elseif((isset($Tpanchangs) && ($Tpanchangs['status'] == 402 || $Tpanchangs['status'] = 400)))
                <div class="col-md-6 align-content-center">
                    <div class="alert alert-warning">
                        <strong>Warning:</strong> {{ $Tpanchangs['response'] }}. Please renew your subscription to continue using the service.
    </div>
</div>
@endif --}}
</div>
</div>



@if (isset($liveAstrologer ) && count($liveAstrologer)>0)
<div class="astroway-live-astrologers slider-bullets py-2 my-md-5 pt-md-5">
    <div class="container">
        <div class="row pb-2">
            <div class="col-sm-12">
                <h2 class="text-center text-black py-3 font-28">LIVE SESSIONS</h2>
                <p class="text-md-center mb-1">Connect with top-rated {{ucfirst($professionTitle)}}s through live sessions for
                    instant solutions</p>
            </div>
        </div>
        <div class="row pt-3">
            <div class="col-sm-12">
                <div class="owl-carousel owl-theme owl-blur owl-mobile">
                    @foreach ($liveAstrologer as $live)
                    <div class="item gif-animation-enable mb-3"
                        style="background:url('{{ $live->profileImage ? '/' . $live->profileImage : asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}')">
                        <a @if(authcheck()) href="{{ route('front.LiveAstroDetails', ['astrologerId' => $live->astrologerId]) }}" @else data-toggle="modal" data-target="#loginSignUp" @endif"
                            class="text-white">
                            <div class="position-relative live-expert">
                                <div class="position-absolute top-part">
                                    <span
                                        class="bg-red px-2 text-white d-inline-flex align-items-center rounded font-12"><i
                                            class="fa fa-circle font-11 mr-1"></i>Live</span>
                                </div>
                                <div class="position-absolute bottom-part w-100 p-2">
                                    <div class="d-flex h-100 align-items-center">
                                        <div
                                            class="position-relative profile-pic bg-white d-none d-md-flex align-items-center justify-content-center">
                                            @if ($live->profileImage)
                                            <img src="{{ Str::startsWith($live->profileImage, ['http://','https://']) ? $live->profileImage : '/' . $live->profileImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $live->profileImage }}')" width="38"
                                                height="38" loading="lazy" />
                                            @else
                                            <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}"
                                                width="38" height="38" loading="lazy" />
                                            @endif
                                        </div>
                                        <div class=" ml-2">
                                            <p class="mb-0 pb-0 text-white font-16 text-capitalize">
                                                {{ $live->name }}
                                            </p>
                                            <p class="mb-0 pb-0 text-yellow  font-12 text-capitalize">{{ explode(',', $live->skill_names)[0] }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    @endforeach
                </div>
                <div class="text-center pt-2">
                    <a href="{{ route('front.getLiveAstro') }}"
                        class="btn view-more colorblack font-weight-semi-bold">
                        View More
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

<!-- ================= HOROSCOPE SECTION START ================= -->
@if (isset($horosign) && count($horosign) > 0)
<section class="as_padderTop80 as_padderBottom30" id="redirecthoroscope">
    <div class="container">
        <div class="col-lg-12 col-md-12 text-center">
            <h2 class="as_heading" data-aos="fade-up">Horoscope Prediction</h2>
            <p class="size_number" data-aos="fade-up">It is exciting to explore the possibilities of the future. With
                horoscope predictions, you can gain daily, weekly, or even yearly insights into how celestial movements
                impact your life.</p>
        </div>
        <div class="row">
            @foreach ($horosign as $sign)
            <div class="col-6 col-md-3 col-lg-2 mb-3" data-aos="fade-up">
                <div class="daily_horoscope_box text-center" data-horoscope="1" data-rasi="daily-{{ $sign->slug }}">
                    <a href="{{ route('front.dailyHoroscope', ['slug' => $sign->slug]) }}" class="text-decoration-none text-dark">
                        <img
                            class="rasiImage img-fluid mb-2"
                            src="{{ Str::startsWith($sign->image, ['http://','https://']) ? $sign->image : '/' . $sign->image }}"
                            onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                            alt="{{ $sign->name }}"
                            onclick="openImage('{{ $sign->image }}')" />
                        <h5 class="fw-semibold">{{ $sign->name }}</h5>
                        {{-- <p><span>(Mar 21 - Apr 19)</span></p> --}}
                    </a>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif
<style>
    /*Horoscope style start */
    .as_padderBottom30 {
        padding-bottom: 30px;
    }

    .as_padderTop80 {
        padding-top: 80px;
    }

    .daily_horoscope_box {
        text-align: center;
        padding-bottom: 25px;
        display: block;
        margin-top: 65px;
        cursor: pointer;
        /* Enhanced Premium Style matching Panchang */
        background: linear-gradient(135deg, #fff8e1 0%, #ffe0b2 100%);
        border-radius: 16px;
        border: 2px solid #ffcc80;
        box-shadow: 0 10px 30px rgba(139, 0, 0, 0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
    }

    .daily_horoscope_box:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(255, 153, 51, 0.3);
    }

    .daily_horoscope_box img {
        height: 90px;
        width: 90px;
        object-fit: cover;
        margin-top: -45px;
        filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.1));
        border-radius: 50%;
        border: 4px solid #ffffff;
        padding: 4px;
        background-color: #fff;
        transition: transform 0.3s ease;
    }

    .daily_horoscope_box:hover img {
        transform: scale(1.1) rotate(5deg);
    }

    /*Horoscope style end*/
</style>
<!-- ================= HOROSCOPE SECTION END ================= -->
<!-- ================= OUR AstrologerS  START================= -->
@if (isset($astrologer) && count($astrologer )>0)
<div class="astroway-astrologers py-5 bg-astrologer-pink-light">
    <div class="container">
        <div class="row pb-2">
            <div class="col-sm-12">
                <h2 class="text-center text-black py-3 font-28 heading" data-aos="fade-left">OUR {{ucfirst($professionTitle)}}S</h2>
                <p class="text-md-center mb-1">Get in touch with the best Online {{ucfirst($professionTitle)}}s, anytime &amp;
                    anywhere!</p>
            </div>
        </div>
        <div class="row pt-3">
            <div class="col-sm-12 " data-aos="fade-up">
                <div class="owl-carousel owl-theme owl-blur owl-mobile">
                    @foreach ($astrologer as $astrologer)
                    <div class="item p-3 mb-3 expertOnline bg-white psychic-card overflow-hidden "
                        data-psychic-id="{{ $astrologer->id }}">
                        @if ($astrologer->is_boosted == 1)
                        <span class=" must-try-badge font-11 position-absolute font-weight-semi text-center align-items-center justify-content-center text-white ">Sponsored</span>
                        @endif
                        <a href="{{ route('front.astrologerDetails',  ['slug' => $astrologer['slug']]) }}">
                            <div class="astro-profile">
                                <div>
                                    @if ($astrologer->profileImage)
                                    <img class="img-fluid" src="{{ Str::startsWith($astrologer->profileImage, ['http://','https://']) ? $astrologer->profileImage : '/' . $astrologer->profileImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $astrologer->profileImage }}')" />
                                    @else
                                    <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}"
                                        class="img-fluid">
                                    @endif
                                </div>
                                <p class="astro-name text-center colorblack text-capitalize"
                                    data-toggle="tooltip" title="{{ $astrologer->name }}"
                                    style="white-space: nowrap;text-overflow: ellipsis;display: block;overflow:hidden">
                                    {{ $astrologer->name }}
                                </p>
                            </div>
                            <div>
                                <p class="mb-0 colorblack text-center">Reviews: <span
                                        class="color-red">{{ $astrologer->reviews }}</span></p>
                                <p class="mb-0 text-center">
                                    @for ($i = 1; $i <= 5; $i++)
                                        @if ($i <=$astrologer->rating)
                                        <i class="fas fa-star filled-star"></i>
                                        @else
                                        <i class="far fa-star empty-star"></i>
                                        @endif
                                        @endfor
                                </p>
                            </div>
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endif
<!-- ================= OUR AstrologerS  END================= -->

<style>
    /* Premium Styling for Astrologer Cards - Matching Panchang/Horoscope Theme */
    .psychic-card {
        background: linear-gradient(135deg, #fff8e1 0%, #ffe0b2 100%) !important;
        border-radius: 16px !important;
        border: 2px solid #ffcc80 !important;
        box-shadow: 0 10px 30px rgba(139, 0, 0, 0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        padding: 20px !important;
    }

    .psychic-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 15px 35px rgba(255, 153, 51, 0.3);
    }

    .astro-profile img {
        border: 3px solid #ffffff;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s ease;
        border-radius: 50%;
        object-fit: cover;
    }

    .psychic-card:hover .astro-profile img {
        transform: scale(1.08);
        border-color: #ff9933;
    }

    .astro-name {
        color: #8b0000 !important;
        /* Maroon */
        font-weight: 700 !important;
        margin-top: 10px;
        font-size: 1.05rem;
    }

    .psychic-card .color-red {
        color: #d84315 !important;
        font-weight: 600;
    }

    .psychic-card .filled-star {
        color: #ffb300 !important;
        /* Amber/Gold */
    }

    .psychic-card .empty-star {
        color: #e0e0e0 !important;
    }
</style>

<!-- ================= STORIES SECTION START================= -->
@if (isset($stories) && count($stories)>0)
<div class="container mt-5 mb-5{{ empty($liveAstrologer) ? 'mb-5' : '' }}">

    <h2 class="text-center text-black py-3 heading font-28">Stories</h2>
    <p class="text-center mb-4">See Stories of top-rated {{ucfirst($professionTitle)}}s</p>
    <div class="stories-container">
        @foreach($stories as $story)
        <div class="story {{ $story->allStoriesViewed > 0 ? 'viewed' : '' }}" data-astrologer-id="{{ $story->astrologerId }}" data-astrologer-name="{{ $story->name }}" data-astrologer-profile="{{ $story->profileImage }}">
            @if($story->profileImage)
            <img src="{{ Str::startsWith($story->profileImage, ['http://','https://']) ? $story->profileImage : '/' . $story->profileImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $story->profileImage }}')" />
            @else
            <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}" alt="{{$story->name}}">
            @endif
            <p>{{$story->name}}</p>
        </div>
        @endforeach
    </div>
</div>
@endif
<!-- ================= STORIES SECTION END================= -->

<!-- Story Modal START -->
<div class="modal fade" id="storyModal" tabindex="-1" aria-labelledby="storyModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <img id="astrologerProfileImage" src="" alt="Astrologer Profile Image" class="rounded-circle" style="height: 40px;width:40px">
                <span class="modal-title mt-2 ml-2" id="astrologerName"></span>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="carouselExampleIndicators" class="carousel slide" data-ride="carousel">
                    <ol class="carousel-indicators" id="carouselIndicators"></ol>
                    <div class="carousel-inner" id="carouselInner"></div>
                    <a class="carousel-control-prev" href="#carouselExampleIndicators" role="button" data-slide="prev" style="margin-top:82px;">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="sr-only">Previous</span>
                    </a>
                    <a class="carousel-control-next" href="#carouselExampleIndicators" role="button" data-slide="next" style="margin-top:82px;">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="sr-only">Next</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Story Modal END -->

<!-- ================= Astrology Videos SECTION START================= -->
@if (isset($astrologyVideo) && count($astrologyVideo) > 0)
<section class="py-5 bg-white" id="calculator"
    style="background: url('{{ asset('public/frontend/homeimage/videobackground.jpeg') }}');">
    <div class="container-fluid">
        <h2 class="text-center text-black py-3 font-28">Astrology Videos</h2>

        <!-- Marquee Container -->
        <div class="marquee-wrapper overflow-hidden position-relative">
            <div class="marquee d-flex">
                @foreach ($astrologyVideo as $video)
                <a href="javascript:;"
                    class="video-link mx-2"
                    data-video="{{ $video->youtubeLink }}"
                    data-description="{{ \Illuminate\Support\Str::words($video->description, 30, '...') }}"
                    data-toggle="modal"
                    data-target="#videoModal">
                    <div class="video-card position-relative">
                        <img class="video-thumbnail img-fluid" style="height:160px" src="{{ Str::startsWith($video->coverImage, ['http://','https://']) ? $video->coverImage : '/' . $video->coverImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $video->coverImage }}')" />

                        <img style="cursor: pointer;" class="position-absolute youtube-icon"
                            src="{{ asset('public/frontend/homeimage/youtube.svg') }}" alt="">
                        <div class="video-title text-center mt-2">{{ $video->videoTitle }}</div>
                    </div>
                </a>
                @endforeach

                <!-- Duplicate for infinite loop -->
                @foreach ($astrologyVideo as $video)
                <a href="javascript:;"
                    class="video-link mx-2"
                    data-video="{{ $video->youtubeLink }}"
                    data-description="{{ \Illuminate\Support\Str::words($video->description, 30, '...') }}"
                    data-toggle="modal"
                    data-target="#videoModal">
                    <div class="video-card position-relative">
                        <img class="video-thumbnail img-fluid" style="height:160px" src="{{ Str::startsWith($video->coverImage, ['http://','https://']) ? $video->coverImage : '/' . $video->coverImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $video->coverImage }}')" />

                        <img style="cursor: pointer;" class="position-absolute youtube-icon"
                            src="{{ asset('public/frontend/homeimage/youtube.svg') }}" alt="">
                        <div class="video-title text-center mt-2">{{ $video->videoTitle }}</div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endif

<style>
    /* Enhanced Stories Section */
    .stories-container {
        display: flex;
        gap: 20px;
        overflow-x: auto;
        padding: 20px 5px;
        scrollbar-width: thin;
    }

    .story {
        flex: 0 0 auto;
        width: 100px;
        text-align: center;
        cursor: pointer;
        transition: transform 0.3s ease;
    }

    .story:hover {
        transform: translateY(-5px);
    }

    .story img {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #ffcc80;
        padding: 3px;
        background: #fff;
        box-shadow: 0 6px 15px rgba(139, 0, 0, 0.1);
        transition: all 0.3s ease;
    }

    .story.viewed img {
        border-color: #e0e0e0;
    }

    .story:hover img {
        border-color: #ff9933;
        box-shadow: 0 8px 20px rgba(255, 153, 51, 0.3);
        transform: scale(1.05);
    }

    .story p {
        margin-top: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #4e342e;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* Enhanced Video Card Styles - More Attractive */
    .video-card {
        background: radial-gradient(circle at center, #fff8e1 40%, #ffe0b2 100%);
        /* Richer radial gradient */
        border-radius: 16px;
        /* Softer corners */
        overflow: hidden;
        border: 2px solid #ffb74d;
        /* Stronger orange border */
        box-shadow: 0 10px 25px rgba(139, 69, 19, 0.15);
        /* Deeper shadow */
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        /* Bouncy transition */
        margin-bottom: 20px;
        position: relative;
    }

    .video-card:hover {
        transform: translateY(-8px) scale(1.02);
        box-shadow: 0 15px 35px rgba(255, 153, 51, 0.4);
        border-color: #ff9800;
    }

    .video-thumbnail {
        width: 100%;
        height: 180px;
        /* Previously 160px */
        object-fit: cover;
        border-bottom: 3px solid #ffb74d;
        filter: brightness(0.95);
        transition: filter 0.3s ease;
    }

    .video-card:hover .video-thumbnail {
        filter: brightness(1.05);
    }

    .video-title {
        padding: 15px;
        font-family: 'Playfair Display', serif;
        /* If available, else generic serif */
        font-weight: 700;
        font-size: 1.05rem;
        color: #5d4037;
        /* Dark brown */
        text-align: center;
        background: linear-gradient(to bottom, #ffffff, #fff3e0);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        letter-spacing: 0.5px;
    }

    .youtube-icon {
        width: 55px;
        /* Larger icon */
        height: 55px;
        filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.4));
        transition: all 0.4s ease;
        opacity: 0.9;
        z-index: 10;
        top: 40% !important;
        /* Centered relative to thumbnail */
    }

    .video-card:hover .youtube-icon {
        transform: translate(-50%, -50%) scale(1.2) rotate(10deg);
        opacity: 1;
        filter: drop-shadow(0 6px 12px rgba(255, 0, 0, 0.5));
    }

    /* Add a subtle overlay on hover */
    .video-card::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0);
        pointer-events: none;
        transition: background 0.3s ease;
    }

    .video-card:hover::after {
        background: rgba(255, 255, 255, 0.1);
    }

    /* Enhanced Modal Style */
    #storyModal .modal-content,
    #videoModal .modal-content {
        background: linear-gradient(135deg, #fff8e1 0%, #ffe0b2 100%);
        border: 2px solid #ffcc80;
        border-radius: 16px;
    }

    #storyModal .modal-header,
    #videoModal .modal-header {
        border-bottom: 1px solid rgba(139, 0, 0, 0.1);
    }

    #storyModal .close,
    #videoModal .close {
        color: #8b0000;
        opacity: 0.8;
    }
</style>

<!-- Modal START -->
<div class="modal fade mt-5" id="videoModal" tabindex="-1" role="dialog" aria-labelledby="videoModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header border-0">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="font-size: 30px;">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0">
                <div class="embed-responsive embed-responsive-16by9">
                    <iframe class="embed-responsive-item" id="videoIframe" src="" allowfullscreen></iframe>
                </div>
                <h3 class="p-3 bg-success text-white">Video Description</h3>
                <div class="video-description mt-2 p-3" id="videoDescription"></div>
            </div>
        </div>
    </div>
</div>





@if (isset($Productlist) && count($Productlist) > 0)
<div class="container pt-5 pb-5" data-aos="fade-up">

    <div class="d-flex justify-content-between mt-4 mb-4 align-items-center flex-column flex-md-row">
        <h2 class="text-left text-black py-2 font-28 text-center text-md-left heading-premium" style="max-width: 25rem;">
            Shop Genuine and Energised Products by {{ ucfirst($appname) }}
        </h2>
        <a href="{{ route('front.getproducts') }}" class="button-blog py-2 mt-2 mt-md-0 enhanced-btn">See All Products</a>
    </div>

    <div class="row">
        @php
        $colors = [
        0 => 'linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%)', // Soft Cyan
        1 => 'linear-gradient(135deg, #fff3e0 0%, #ffe0b2 100%)', // Soft Orange
        2 => 'linear-gradient(135deg, #fbe9e7 0%, #ffccbc 100%)', // Soft Deep Orange
        ];
        @endphp

        @foreach ($Productlist as $key => $product)
        @php
        $color = $colors[$key % 3]; // Loop through colors
        @endphp
        <div class="col-md-4 mb-4">
            <div class="vedic-card enhanced-product-card"
                style="background: {{ $color }};">
                <h2 class="font-weight-bold text-start font-22 mb-2 product-title">{{ $product->name }}</h2>
                <p class="vedic-description text-start font-16 mb-3 text-muted">
                    {!! \Illuminate\Support\Str::words($product->features, 15) !!}
                </p>
                <div class="img-container">
                    <span class="vedic-product-img">
                        <img class="vedic-image mb-3" src="{{ Str::startsWith($product->profileImage, ['http://','https://']) ? $product->profileImage : '/' . $product->profileImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $product->profileImage }}')" />
                    </span>
                </div>
                <div class="vedic-product-footer mt-auto">
                    <p class="vedic-price mb-3">Selling at
                        <span class="price-highlight">
                            @if($walletType == 'coin')
                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="18" style="vertical-align: text-bottom;">
                            @else
                            {{ $currency['value'] }}
                            @endif
                            {{ $product->amount }}
                        </span>
                    </p>
                    <a href="{{ route('front.getproductDetails', ['slug' => $product->slug]) }}" class="vedic-button btn btn-dark w-100 enhanced-buy-btn">Buy Now</a>
                </div>
            </div>
        </div>
        @endforeach
    </div>

</div>
@endif

<style>
    /* Enhanced Product Section Styles */
    .heading-premium {
        font-family: 'Playfair Display', serif;
        color: #4e342e !important;
        font-weight: 700;
        letter-spacing: 0.5px;
    }

    .enhanced-btn {
        background: transparent;
        color: #d84315;
        border: 2px solid #d84315;
        border-radius: 30px;
        font-weight: 600;
        transition: all 0.3s ease;
        padding: 8px 25px !important;
    }

    .enhanced-btn:hover {
        background: #d84315;
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(216, 67, 21, 0.3);
    }

    .enhanced-product-card {
        border-radius: 20px !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08) !important;
        padding: 25px !important;
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
    }

    .enhanced-product-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12) !important;
    }

    .product-title {
        color: #3e2723;
        font-family: 'Playfair Display', serif;
    }

    .img-container {
        flex-grow: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 15px 0;
    }

    .vedic-image {
        max-width: 100%;
        height: 200px;
        object-fit: contain;
        transition: transform 0.5s ease;
        filter: drop-shadow(0 5px 15px rgba(0, 0, 0, 0.1));
    }

    .enhanced-product-card:hover .vedic-image {
        transform: scale(1.1) rotate(2deg);
    }

    .price-highlight {
        color: #bf360c;
        font-weight: 800;
        font-size: 1.2rem;
    }

    .vedic-price {
        font-size: 0.95rem;
        color: #5d4037;
        font-weight: 600;
    }

    .enhanced-buy-btn {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border: none !important;
        border-radius: 30px !important;
        font-weight: 700 !important;
        padding: 10px 24px !important;
        transition: all 0.3s ease !important;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
    }

    .enhanced-buy-btn:hover {
        transform: translateY(-2px);
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 8px 20px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }

    /* Subtle texture overlay for cards */
    .enhanced-product-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-image: radial-gradient(#000 1px, transparent 1px);
        background-size: 20px 20px;
        opacity: 0.03;
        pointer-events: none;
    }
</style>


@if (isset($astrotalkInNews) && count($astrotalkInNews) > 0)
<section class=" backimage mt-4 mb-4">
    <h3 class=" text-center pt-3 font-28 heading-premium">As Seen On</h3>
    <div class="owl-carousel owl-theme news-sections m-auto container p-3">
        @foreach ($astrotalkInNews as $news)
        <div class="item">
            <div class="video-card pb-3"> <!-- Added padding bottom -->
                <img style="height:160px;" alt="Video 1" class="video-thumbnail" src="{{ Str::startsWith($news->bannerImage, ['http://','https://']) ? $news->bannerImage : '/' . $news->bannerImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $news->bannerImage }}')" />
                <div class="video-title">{{ $news->channel }}</div>
                <div class="px-3"> <!-- Added padding horizontal wrapper -->
                    <a href="{{ route('news.show', $news->id) }}" class="enhanced-buy-btn w-100 d-block text-center text-white text-decoration-none">View More</a>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</section>
@endif

<style>
    .decoration:hover {
        text-decoration: none !important;
        color: black !important;
    }

    .enhanced-blog-card {
        border-radius: 16px !important;
        /* Softer corners */
        border: 2px solid #ffcc80 !important;
        /* Soft orange border */
        box-shadow: 0 8px 20px rgba(139, 0, 0, 0.08) !important;
        transition: transform 0.3s ease, box-shadow 0.3s ease !important;
        background: #fff;
        height: 100%;
        display: flex;
        flex-direction: column;
    }

    .enhanced-blog-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 30px rgba(255, 153, 51, 0.15) !important;
        border-color: #ff9933 !important;
    }

    .blog-img-container {
        height: 220px;
        position: relative;
        overflow: hidden;
        border-bottom: 2px solid #ffe0b2;
    }

    .blog-img-container img {
        transition: transform 0.5s ease;
        object-fit: cover;
    }

    .enhanced-blog-card:hover .blog-img-container img {
        transform: scale(1.1);
    }

    .blog-content {
        padding: 20px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }

    .blog-title {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        color: #4e342e;
        margin-bottom: 10px;
        line-height: 1.3;
    }

    .blog-text {
        font-size: 0.95rem;
        color: #6d4c41;
        flex-grow: 1;
        margin-bottom: 15px;
    }

    .read-more-btn {
        color: #bf360c !important;
        font-weight: 600;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: flex;
        align-items: center;
        gap: 5px;
        transition: gap 0.3s ease;
    }

    .enhanced-blog-card:hover .read-more-btn {
        gap: 10px;
        color: #ff5722 !important;
    }
</style>
@if (isset($blog) && count($blog) > 0)
<section class="py-5 bg-white">
    <div class="container ">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-left py-2 font-28 heading-premium mb-0">Latest Blogs</h2>
            <a href="{{ route('front.getBlog') }}" class="enhanced-btn text-decoration-none">See All Articles</a>
        </div>
        <div class="row justify-content-strat">

            @foreach ($blog as $key => $bloglist)

            <div class="col-md-4 mt-4">
                <a href="{{ route('front.getBlogDetails', ['slug' => $bloglist->slug]) }}" class="text-decoration-none h-100 d-block">
                    <div class="enhanced-blog-card overflow-hidden">
                        <div class="blog-img-container">
                            <img class="product-image position-absolute w-100 h-100" style="top: 0; left: 0;" src="{{ Str::startsWith($bloglist->blogImage, ['http://','https://']) ? $bloglist->blogImage : '/' . $bloglist->blogImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $bloglist->blogImage }}')" />
                        </div>
                        <div class="blog-content">
                            <h3 class="font-20 blog-title">{{$bloglist->title}}</h3>
                            <p class="blog-text">
                                {!! \Illuminate\Support\Str::words($bloglist->description, 15) !!}
                            </p>
                            <div class="d-flex justify-content-end mt-auto">
                                <span class="read-more-btn">
                                    Read More <i class="fas fa-arrow-right"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>

            @endforeach

        </div>
    </div>
</section>
@endif
<div class="py-5 bg-pink-light">
    <div class="container">
        <div class="row ">
            <div class="col-sm-12">
                <h2 class="heading text-center">What Is Astrology?<span onclick="toggleIcon(this)" class="ml-3" data-toggle="collapse"
                        href="#collapse-faq" role="button" aria-expanded="false"
                        aria-controls="collapse-faq"><i class="fa fa-chevron-down color-red"></i></span></h2>
            </div>
        </div>
        <div class="row">
            <div class="col-sm-12">
                <div class="collapse py-4 font-14" id="collapse-faq">
                    <h3 class="font-weight-bold">Astrology Is The Language Of The Universe</h3>
                    <p>Astrology predictions are based on the position and movements of planets and
                        celestial bodies in the Universe that impact our life quality. This can be studied
                        by creating an offline or online horoscope of individuals. This affects not only the
                        people but also controls the occurrence of certain events happening in the sublunar
                        world.</p>
                    <p>Some may call it pseudo-science, and others call it predictive science. The science
                        that is Astrology inspires people to know the various aspects of their life and take
                        it in the right direction. From making life predictions on the basis of a detailed
                        Kundali or telling you about the near future through daily, weekly and monthly
                        horoscopes, Astrology is the medium through which you can get a glimpse of what the
                        future will bring for you.</p>
                    <p>There is one aspect of offline and online Astrology prediction where the impacts of
                        planetary transition can be seen. And when it is related to the Zodiacs, it happens
                        as various planets cross the sectors of each zodiac in the sky. It impacts the
                        natives of different zodiacs differently. And one more way is by analyzing the
                        planetary position in various houses of one&#39;s Kundli.</p>
                    <p>Astrology reading is quite extensive. It is all about studying the 9 planets placed
                        in the twelve houses of one&#39;s Kundli and their impact on their life. These
                        planets are the Sun, Moon, Mercury, Venus, Mars, Jupiter, Saturn, Rahu, and Ketu.
                        Some of these planets positively impact human life, and others affect it adversely.
                        It depends on their house placement.</p>
                    <p>For example, it is not always a compulsion that Saturn will bring negative impacts or
                        Jupiter will be a positive one.</p>
                    <p>Every house in the Kundli represents a different aspect of one&#39;s life. Similarly,
                        Sun Signs, Moon Signs, Ascendants, and Descendants have their own significance. So
                        it is not a confined subject, and the best way to know your future through the power
                        of Astrology is to talk to an online {{ucfirst($professionTitle)}} and get a detailed analysis of your
                        online horoscope covering every aspect of your life.</p>

                    <h3 class="font-weight-bold">Astrology Predictions And Its Benefits</h3>
                    <p>Offline and online Astrology predictions have the power to forecast the future by
                        analyzing the positions of the planets as they move and studying their impact on
                        your life.</p>
                    <p>An online horoscope is essentially a blueprint of your life that can help you gain
                        clarity about the different aspects of your life, your personality and your future.
                        Although there are several benefits of Astrological predictions, the best one
                        remains timely guidance, and remedial suggestions to help avoid any unfavorable
                        events coming your way. Or even if not eliminate them altogether, the offline and
                        online Astro remedies can at least minimize their impacts. It is best if the
                        guidance comes from the best {{ucfirst($professionTitle)}} in India.</p>
                    <p>You can take advantage of staying a step ahead of time in every aspect of your life,
                        be it love, money, career, marriage, family, or anything else. Online Astrology has
                        the power to show you the right path that will lead you towards a successful and
                        happy life.</p>

                    <h3 class="font-weight-bold">How Online Astrology Services Can Benefit You</h3>
                    <p>You know how well you can take your life in the right direction with right Astro
                        guidance, so why not get it from the comfort of your home.</p>

                    <p>Keeping the convenience, comfort and flexibility in mind, {{ ucfirst($appname) }} has
                        introduced the best online Astrology consultation services. You can choose from
                        online {{ucfirst($professionTitle)}}s, numerologists, palmists, and <a href="#" target="_blank">tarot
                            reading experts</a> to get answers for your concerns.
                        This has been done while keeping various factors in mind that can benefit you.</p>
                    <ul class="pl-3">
                        <li>It is the most hassle-free way to connect with the best {{ucfirst($professionTitle)}}s.</li>
                        <li>Online Astrology services are the most time-saving and affordable way to connect
                            with top {{ucfirst($professionTitle)}}s and get consultations, anytime and anywhere.</li>
                        <li>It makes it convenient for people to talk to an {{ucfirst($professionTitle)}} openly as your
                            privacy and confidentiality is strictly maintained.</li>
                        <li>You can choose the best {{ucfirst($professionTitle)}} online among nearly 100+ {{ucfirst($professionTitle)}}s that you
                            think matches your requirements perfectly.</li>
                    </ul>


                    <h3 class="font-weight-bold">Online Astrology Consultation Services By {{ ucfirst($appname) }}
                    </h3>
                    <p>{{ ucfirst($appname) }} has established its footprints in the online Astrology services,
                        helping people get through their life problems. This is done by the best online
                        {{ucfirst($professionTitle)}}s who are experienced and renowned in this domain. Our {{ucfirst($professionTitle)}}s are
                        available 24/7 to help people with their Astro advice on the best website for
                        Astrology.
                    </p>
                    <p>{{ ucfirst($appname) }} strives to provide the best Astrology consultation services by the best
                        {{ucfirst($professionTitle)}}s. Our professional {{ucfirst($professionTitle)}}s are not only limited to providing guidance
                        and insights into various aspects of your life. They are also your friend and
                        partner to get you through difficult situations. Another thing is that they are not
                        only traditional {{ucfirst($professionTitle)}}s. There are also tarot reading experts and <a href="#"
                            target="_blank">numerologists</a> to give you a range of Astrology services.
                    </p>
                    <p>You know that you need an online Astrology reading session at {{ ucfirst($appname) }}, so you
                        should understand how it works.</p>
                    <p>Here are the steps you can follow to reach the expert {{ucfirst($professionTitle)}}s on the best
                        {{ucfirst($professionTitle)}} site.
                    </p>
                    <ul class="pl-3">
                        <li>Download the {{ ucfirst($appname) }} app</li>
                        <li>Sign up with your basic details</li>
                        <li>Enjoy your free session of online Astrology consultation</li>
                        <li>Recharge your wallet</li>
                        <li>Choose the best {{ucfirst($professionTitle)}} online with whom you want to consult</li>
                        <li>Enjoy your live chat/call session with the best online {{ucfirst($professionTitle)}}s</li>
                    </ul>
                    <p>So are you now confused about how you can choose the best {{ucfirst($professionTitle)}} for your
                        session? The one who can make the most accurate online horoscope? Here are the
                        things to consider.</p>
                    <p>First of all, categorize your query based on various issues like love, finance,
                        family, etc. Then look for the expert {{ucfirst($professionTitle)}}s of that particular aspect and
                        choose them based on the ratings they get from their clients. These ratings are
                        based on the quality of the session. Or you can go a step further and read their
                        descriptions where their experience and expertise are mentioned.</p>
                    <p>That&#39;s how you will get in touch with the expert {{ucfirst($professionTitle)}} that will provide the
                        guidance you need for all your life problems along with the most effective
                        solutions.</p>


                    <h3 class="font-weight-bold">Online {{ucfirst($professionTitle)}}s Of {{ ucfirst($appname) }}</h3>
                    <p>{{ ucfirst($appname) }} connects you with India&#39;s top {{ucfirst($professionTitle)}}s!</p>
                    <p>We at {{ ucfirst($appname) }} consider it our responsibility to connect you with India&#39;s
                        best online {{ucfirst($professionTitle)}}s. And to make sure that you get the most satisfactory
                        experience after each session, whether through live chat or call, we are highly
                        particular about choosing our {{ucfirst($professionTitle)}}s.</p>
                    <p>There are a lot of factors that we consider before an {{ucfirst($professionTitle)}} comes on board with
                        us.</p>
                    <ul class="pl-3">
                        <li>Educational qualifications</li>
                        <li>Area of expertise</li>
                        <li>Years of experience</li>
                        <li>Method of practice (Astrology, numerology, tarot card reading, etc.)</li>
                    </ul>
                    <p>We make sure that our clients get what they expect. So, we ensure that only the best
                        and the most knowledgeable {{ucfirst($professionTitle)}}s are associated with us. {{ucfirst($professionTitle)}}s go
                        through a multi-layer screening process to become a part of our community. And they
                        come from all over the country. All the {{ucfirst($professionTitle)}}s who are associated with us are
                        certified and verified for their area of expertise. We leave no stone unturned to
                        ensure you get the best guidance by the best {{ucfirst($professionTitle)}}s.</p>
                    <p>You can get their guidance regarding <a href="#" target="_blank">your online
                            horoscope</a>, Kundli matching, general online
                        predictions, etc.</p>
                    <p>Search for the phrase &#39;the best {{ucfirst($professionTitle)}} near me,&#39; and you will get the
                        relevant results wherever you are. But with {{ ucfirst($appname) }}, you will still find the
                        best {{ucfirst($professionTitle)}}s and get their guidance from the comfort of your home.</p>
                    <p>So whenever you consult with an expert {{ucfirst($professionTitle)}} at {{ ucfirst($appname) }}, you get only the
                        best!</p>


                    <h3 class="font-weight-bold">Online Astrology Predictions Categories</h3>
                    <p>You can discuss anything troubling you with a professional {{ucfirst($professionTitle)}}. Still, in case
                        you need clarity, here are the buckets of specific categories in which you can put
                        your queries.</p>

                    <ul class="pl-3">
                        <li>
                            <p class="font-weight-bold mb-0">Love and relationships</p>
                            <p>Here, you can <a href="#" target="_blank">ask an {{ucfirst($professionTitle)}} any question
                                    related to your
                                    relationship</a>, whether past, present, or future. It also answers the
                                question about your ex's feelings or maybe issues related to cheating, etc.
                            </p>
                        </li>
                        <li>
                            <p class="font-weight-bold mb-0">Marriage and family</p>

                            <p><a href="#" target="_blank">Ask questions related to your married life</a>.
                                It
                                taps the issues related to infidelity, general future, or even second
                                marriage.</p>
                        </li>
                        <li>
                            <p class="font-weight-bold mb-0">Career and job</p>
                            <p>Under this category, all the questions related to your work will be placed.
                                It can be anything from workplace conflicts to promotions to being confused
                                between two options.</p>
                        </li>
                        <li>
                            <p class="font-weight-bold mb-0">Money and finance</p>
                            <p>This category will have questions that concern money. It may be related to
                                your current financial position or the future, or maybe the reasons
                                affecting it or how you can improve.</p>
                        </li>
                    </ul>
                    <p>These are the four primary and basic categories under which almost every question can
                        be put. Then it will be convenient for you to choose the expert {{ucfirst($professionTitle)}}s who will
                        answer your question. It will be done through Vedic Astrology predictions, tarot
                        reading, numerology, and palmistry to give you the best insights.</p>
                    <p>{{ ucfirst($appname) }} is your ultimate destination for all your online Astrology consultation
                        needs. Here you can get the best guidance from the top {{ucfirst($professionTitle)}}s who will help you
                        make the best and the most beneficial decisions in life.</p>

                    <h3 class="font-weight-bold pt-4 pb-3">FAQs Related To Astrology &amp; {{ ucfirst($appname) }}
                    </h3>
                    <div itemscope itemtype='https://schema.org/FAQPage'>
                        <ol class="pl-3">
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">What are Astrology
                                        predictions based on?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">Astrology predictions are basically the
                                            analysis of the position of planets and stars and how they move
                                            to impact the world and each individual existing there. So the
                                            basis of offline and online Astrology predictions is the
                                            movement and transits of the planets in the Universe.</p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">What are Astrology
                                        and zodiac?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">Zodiac signs are the signs that develop the
                                            internal and external personality of someone, and Astrology
                                            defines the changes in that personality concerning the planetary
                                            movements.</p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">How do Astrology
                                        predictions help me to deal with my problems?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">Astrology predictions can keep you a step ahead
                                            of time where you can know what is waiting for you in the
                                            future. And with proper guidance, you can be better prepared to
                                            deal with the problems and challenges you might face in the
                                            future.</p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">How can online
                                        Astrology predictions be so accurate? Is there any scientific reason
                                        behind it?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">Astrology services are based on
                                            pseudo-scientific practice that provides Astrology predictions
                                            to individuals based on the movements of planets. These offline
                                            and online Astrology predictions can be general and specific
                                            depending on the type of reading.</p>
                                    </div>
                                </div>
                            </li>

                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">How reliable are
                                        the {{ ucfirst($appname) }} {{ucfirst($professionTitle)}}s?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">The credibility of {{ ucfirst($appname) }}&#39;s
                                            {{ucfirst($professionTitle)}}s can be seen through the reviews and the ratings they
                                            get from people like you after their session with them. All our
                                            {{ucfirst($professionTitle)}}s are verified for their experience and expertise.
                                        </p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">Can I ask personal
                                        questions?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">{{ ucfirst($appname) }}&#39;s {{ucfirst($professionTitle)}}s have expertise
                                            in every aspect of life. This includes both personal and general
                                            queries. So you can very well ask an {{ucfirst($professionTitle)}} online any
                                            question related to the issue that is troubling you.</p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">What type of a
                                        question can I ask an {{ucfirst($professionTitle)}}?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">A good {{ucfirst($professionTitle)}} is there to solve all your
                                            queries and concerns regarding life. So you can ask an
                                            {{ucfirst($professionTitle)}} any question except those that break the sanctity of
                                            this spiritual practice. It includes queries related to black
                                            magic, death, afterlife, etc.
                                        </p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">Can I speak to the
                                        same {{ucfirst($professionTitle)}} when I call again?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">Yes, you can always choose the {{ucfirst($professionTitle)}} of
                                            your choice. And if you want to talk to the same {{ucfirst($professionTitle)}}
                                            again, you have to select them again for your session through
                                            the defined process.</p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">Can I talk to an
                                        {{ucfirst($professionTitle)}} for free?
                                    </p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">You can connect with the best {{ucfirst($professionTitle)}}s
                                            without paying anything for your first session. After that, you
                                            need to recharge your wallet with a basic amount to connect with
                                            them. You can either chat with an {{ucfirst($professionTitle)}} or call them.</p>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">How much does it
                                        cost to see an {{ucfirst($professionTitle)}}?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <div itemprop="text">
                                            <p>You can connect with the {{ucfirst($professionTitle)}}s through live chat or
                                                call. You need to sign up and register absolutely for free
                                                to get there. After that, you can also avail your first free
                                                chat session but moving forward, you need to recharge your
                                                wallet.</p>
                                            <p>The rates of each {{ucfirst($professionTitle)}} vary. These are based on their
                                                expertise, experience, and exposure. So how much you will
                                                pay will depend on the {{ucfirst($professionTitle)}} you choose.</p>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li>
                                <div itemscope itemprop="mainEntity" itemtype="https://schema.org/Question">
                                    <p itemprop="name" class="font-weight-bold mb-0">Who is the best
                                        online {{ucfirst($professionTitle)}}?</p>
                                    <div itemscope itemprop="acceptedAnswer" itemtype="https://schema.org/Answer">
                                        <p itemprop="text">Every {{ucfirst($professionTitle)}} at {{ ucfirst($appname) }} is the best.
                                            Still, the one who can cater to your specific requirements based
                                            on the area of expertise will be the best for you. At Anytime
                                            Astro, you can connect with the best {{ucfirst($professionTitle)}}s in India.</p>
                                    </div>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="astroway-about py-5 bg-why-section">
    <div class="container">
        <!-- Desktop/Mobile Unified Header -->
        <div class="row justify-content-center mb-5">
            <div class="col-lg-8 text-center">
                <h2 class="heading-premium mb-3">Why Choose {{ ucfirst($appname) }}?</h2>
                <p class="text-muted font-16">
                    Connect with experienced and verified {{ucfirst($professionTitle)}}s on the most trusted online astrology platform.
                </p>
            </div>
        </div>

        <!-- Professional Icons Grid (Replacing Childish Mobile View) -->
        <div class="row mb-5 justify-content-center">
            <div class="col-md-4 col-sm-6 mb-4 text-center feature-box">
                <div class="icon-circle mb-3">
                    <i class="fas fa-check-circle fa-2x text-orange"></i>
                </div>
                <h5 class="font-weight-bold mb-2">Verified Experts</h5>
                <p class="text-muted small">100% Genuine & Experienced Professionals</p>
            </div>
            <div class="col-md-4 col-sm-6 mb-4 text-center feature-box">
                <div class="icon-circle mb-3">
                    <i class="fas fa-comments fa-2x text-orange"></i>
                </div>
                <h5 class="font-weight-bold mb-2">Multiple Support Channels</h5>
                <p class="text-muted small">Chat, Call, or Video for Instant Solutions</p>
            </div>
            <div class="col-md-4 col-sm-6 mb-4 text-center feature-box">
                <div class="icon-circle mb-3">
                    <i class="fas fa-user-shield fa-2x text-orange"></i>
                </div>
                <h5 class="font-weight-bold mb-2">100% Privacy</h5>
                <p class="text-muted small">Your Data & Consultations are Secure</p>
            </div>
        </div>

        <!-- Sleek Modern Accordion -->
        <div class="row justify-content-center">
            <div class="col-lg-12">
                <div class="accordion custom-accordion" id="faq">
                    <?php foreach ($webfaqs as $index => $faqItem): ?>
                        <div class="card border-0 mb-3 shadow-sm rounded-lg overflow-hidden">
                            <div class="card-header bg-white p-0" id="faqhead<?php echo $index + 1; ?>">
                                <h3 class="mb-0">
                                    <button class="btn btn-block text-left p-4 d-flex justify-content-between align-items-center font-weight-bold text-dark accordion-btn collapsed"
                                        type="button"
                                        data-toggle="collapse"
                                        data-target="#faq<?php echo $index + 1; ?>"
                                        aria-expanded="false"
                                        aria-controls="faq<?php echo $index + 1; ?>">
                                        <span class="faq-title">{{$faqItem->title}}</span>
                                        <i class="fas fa-chevron-down text-orange transition-icon"></i>
                                    </button>
                                </h3>
                            </div>

                            <div id="faq<?php echo $index + 1; ?>" class="collapse" aria-labelledby="faqhead<?php echo $index + 1; ?>"
                                data-parent="#faq">
                                <div class="card-body p-4 pt-0 text-muted font-15 bg-white border-top-0">
                                    {{$faqItem->description}}
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-why-section {
        background: linear-gradient(to bottom, #ffffff, #fff8e1);
    }

    .text-orange {
        color: #ff9800 !important;
    }

    .icon-circle {
        width: 70px;
        height: 70px;
        background: #fff;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto;
        box-shadow: 0 5px 15px rgba(255, 152, 0, 0.2);
        transition: transform 0.3s ease;
    }

    .feature-box:hover .icon-circle {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(255, 152, 0, 0.3);
    }

    /* Custom Accordion Styles */
    .custom-accordion .card {
        background: #fff;
        border-radius: 12px !important;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02) !important;
        border: 1px solid rgba(0, 0, 0, 0.05) !important;
    }

    .accordion-btn {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        font-size: 1.1rem;
        color: #4e342e !important;
        transition: color 0.3s ease;
    }

    .accordion-btn:hover {
        color: #d84315 !important;
        text-decoration: none;
    }

    .accordion-btn[aria-expanded="true"] {
        color: #d84315 !important;
        background-color: #fff8e1 !important;
        /* Slight highlight when open */
    }

    .transition-icon {
        transition: transform 0.3s ease;
    }

    .accordion-btn[aria-expanded="true"] .transition-icon {
        transform: rotate(180deg);
    }

    .accordion-btn:focus {
        outline: none;
        box-shadow: none;
    }
</style>



@endsection

@section('scripts')

<style>
    .marquee-wrapper {
        width: 100%;
        overflow: hidden;
    }

    .marquee {
        display: flex;
        animation: marquee 10s linear infinite;
    }

    .marquee a {
        flex-shrink: 0;
        text-decoration: none;
    }

    /* Pause marquee on hover */
    .marquee a:hover,
    .marquee:hover {
        animation-play-state: paused;
    }

    @keyframes marquee {
        0% {
            transform: translateX(0);
        }

        100% {
            transform: translateX(-50%);
        }
    }

    .youtube-icon {
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 40px;
        height: 40px;
    }

    .video-card {
        position: relative;
    }
</style>

<script>
    $(document).ready(function() {
        // Open modal with selected video and description
        $('.video-link').on('click', function() {
            var videoUrl = $(this).data('video');
            var description = $(this).data('description');
            $('#videoIframe').attr('src', videoUrl + "?autoplay=1");
            $('#videoDescription').html(description);
        });

        // Stop video when modal is closed
        $('#videoModal').on('hidden.bs.modal', function() {
            $('#videoIframe').attr('src', '');
        });
    });
</script>
<script>
    $(document).ready(function() {
        var owl = $('.astroway-astrologers .owl-carousel');

        if ($(window).width() > 767) {
            owl.owlCarousel({
                margin: 0,
                responsive: {
                    0: {
                        items: 2,
                        slideBy: 2
                    },
                    370: {
                        items: 2.3,
                        slideBy: 2
                    },
                    768: {
                        items: 2.4,
                        slideBy: 2,
                        nav: true
                    },
                    992: {
                        nav: true,
                        items: 3
                    },
                    1199: {
                        nav: true,
                        items: 5
                    }
                }
            });
        }
        owl.removeClass('owl-blur');

        $('#main_nav').on('shown.bs.collapse', function() {
            $('#navbarDropdown').dropdown('toggle');
        });

        $(".news-sections").owlCarousel({
            loop: false,
            nav: true,
            dots: true,

            responsive: {
                0: {
                    items: 1
                },
                600: {
                    items: 2
                },
                1000: {
                    items: 3
                }
            }
        });
    });

    $(document).ready(function() {
        $(".astrology-video-carousel").owlCarousel({
            loop: false,
            nav: true,
            dots: true,
            autoplay: true,
            autoplayTimeout: 3000,
            autoplayHoverPause: true,
            margin: 15,
            responsive: {
                0: {
                    items: 1
                },
                600: {
                    items: 2
                },
                1000: {
                    items: 3
                }
            }
        });
    });
</script>

<script>
    $(document).ready(function() {
        $('.story').on('click', function() {
            var astrologerId = $(this).data('astrologer-id');
            var astrologerName = $(this).data('astrologer-name');
            var astrologerProfile = $(this).data('astrologer-profile');
            // console.log(astrologerProfile);

            if (!astrologerProfile) {
                astrologerProfile = 'public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png';
            }
            // Make an AJAX request to get the stories
            $.ajax({
                url: '/astrologer/' + astrologerId + '/stories',
                method: 'GET',
                success: function(response) {
                    openStoryModal(response, astrologerName, astrologerProfile);
                },
                error: function(error) {
                    console.error('Error fetching stories:', error);
                }
            });
        });
    });

    function openStoryModal(stories, name, profileImage) {
        var modal = $('#storyModal');
        var astrologerProfileImage = $('#astrologerProfileImage');
        var astrologerName = $('#astrologerName');
        var carouselIndicators = $('#carouselIndicators');
        var carouselInner = $('#carouselInner');
        var modalTitle = $('#astrologerName');

        // Clear existing slides and indicators
        carouselIndicators.empty();
        carouselInner.empty();

        // Add new slides and indicators
        stories.forEach((story, index) => {
            var indicator = $('<li>')
                .attr('data-target', '#carouselExampleIndicators')
                .attr('data-slide-to', index);
            if (index === 0) {
                indicator.addClass('active');
            }
            carouselIndicators.append(indicator);

            var carouselItem = $('<div>')
                .addClass('carousel-item');
            if (index === 0) {
                carouselItem.addClass('active');
            }

            if (story.mediaType === 'image') {
                var img = $('<img>')
                    .addClass('d-block w-100')
                    .attr('src', story.media);
                carouselItem.append(img);
            } else if (story.mediaType === 'video') {
                var video = $('<video>')
                    .addClass('d-block w-100')
                    .attr('controls', true);
                var source = $('<source>')
                    .attr('src', story.media)
                    .attr('type', 'video/mp4');
                video.append(source);
                carouselItem.append(video);
            } else if (story.mediaType === 'text') {
                var text = $('<div>')
                    .addClass('d-block w-100 text-center')
                    .css({
                        'padding': '20px',
                        'font-size': calculateFontSize(story.media)
                    })
                    .text(story.media);
                carouselItem.append(text);
            }
            @if(authcheck())
            trackStoryView(story.id);
            @endif
            carouselInner.append(carouselItem);
        });

        modalTitle.text(name);
        astrologerProfileImage.attr('src', profileImage);

        modal.modal('show');

        // Stop auto sliding
        $('.carousel').carousel('pause');


        function calculateFontSize(text) {
            var baseFontSize = 30;
            var maxLength = 200;
            var fontSize = baseFontSize;

            if (text.length > maxLength) {
                fontSize = baseFontSize - ((text.length - maxLength) / 10);
            }

            return fontSize + 'px';
        }


        function trackStoryView(storyId) {
            $.ajax({
                url: "{{route('front.viewstory')}}",
                method: 'POST',
                data: {
                    storyId: storyId
                },
                success: function(response) {
                    console.log(response.message);
                },
                error: function(error) {
                    console.error('Error viewing story:', error);
                }
            });
        }
    }
</script>
<script>
    $(document).ready(function() {
        $('a[data-video]').click(function(e) {
            e.preventDefault();
            var videoUrl = $(this).data('video');
            var videoId = '';

            // Handle shorts
            if (videoUrl.includes('youtube.com/shorts/')) {
                videoId = videoUrl.split('/shorts/')[1];
                var qmark = videoId.indexOf('?');
                if (qmark !== -1) {
                    videoId = videoId.substring(0, qmark);
                }
            }
            // Handle normal YouTube link
            else if (videoUrl.includes('youtube.com/watch')) {
                videoId = videoUrl.split('v=')[1];
                var ampersandPosition = videoId.indexOf('&');
                if (ampersandPosition !== -1) {
                    videoId = videoId.substring(0, ampersandPosition);
                }
            }
            // Handle short youtu.be link
            else if (videoUrl.includes('youtu.be')) {
                videoId = videoUrl.split('/').pop();
            } else {
                videoId = videoUrl; // assume already video ID
            }

            var embedUrl = 'https://www.youtube.com/embed/' + videoId + '?autoplay=1';
            $('#videoIframe').attr('src', embedUrl);
            $('#videoModal').modal('show');
        });

        $('#videoModal').on('hidden.bs.modal', function() {
            $('#videoIframe').attr('src', '');
        });
    });
</script>
@if (request('error'))
<script>
    toastr.error("{{ request('error') }}");

    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.pathname);
    }
</script>
@endif
@endsection

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

@if(Auth::check())
<script>
    document.addEventListener("DOMContentLoaded", function() {
        if (!localStorage.getItem("hidemyModal")) {
            var modalElement = document.getElementById('autoModal');
            var myModal = new bootstrap.Modal(modalElement);
            myModal.show();

            // document.getElementById('doNotShowmodule').addEventListener('click', function() {
            //   localStorage.setItem("hidemyModal", "true");
            //   myModal.hide();
            // });

            var _closeModalBtn = document.getElementById('closeModalBtn');
            if (_closeModalBtn) {
                _closeModalBtn.addEventListener('click', function() {
                    myModal.hide();
                });
            }
        }
    });
</script>
@endif

</body>

</html>