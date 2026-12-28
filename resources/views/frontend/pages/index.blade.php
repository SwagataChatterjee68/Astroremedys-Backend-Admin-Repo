@extends('frontend.layout.master')
@section('ar_ui', '1')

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
    if (window.google && google.maps && google.maps.places) initializeAutocomplete('BirthPlace');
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

@php
$arUi = asset('public/frontend/newui');
$arImg = fn ($path) => empty($path) ? $arUi . '/product.svg' : (Str::startsWith($path, ['http://', 'https://']) ? $path : '/' . ltrim($path, '/'));
@endphp
@php
$person = "this.onerror=null;this.src='/build/assets/images/person.png';";
$plain = fn ($html, $words) => Str::words(trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')), $words, '…');
@endphp
<div class="ar">
<section class="ar-hero">
    <div class="ar-in">
        <div>
            <h1>Analyze your <u>Kundli</u> in-depth for free</h1>
            <p class="ar-lead">Get deep <b>insights</b> into your personality, <b>relationships</b>, luck and destiny based on <b>Vedic birth chart</b> analysis and ancient wisdom.</p>
            <ul>
                <li>Connect with your spiritual guidance.</li>
                <li>Explore revelations about your true self.</li>
            </ul>
            <a class="ar-btn" href="{{ route('front.getkundali') }}">Analyze for Free Now →</a>
        </div>
        <img src="{{ $arUi }}/sage.jpg" alt="Meditating sage" class="ar-sage">
        <div class="ar-pan" id="arPanchang" data-url="{{ route('front.todayPanchang') }}">
            <h2>Today’s Panchang</h2>
            <small title="Times for New Delhi">{{ now('Asia/Kolkata')->format('d-m-Y h:i a') }}</small>
            <div class="ar-pan-data">
                <div class="ar-sun">
                    @foreach(['sunrise' => 'Sunrise', 'sunset' => 'Sunset', 'moonrise' => 'Moonrise', 'moonset' => 'Moonset'] as $k => $label)
                    <div><span>{{ $label }}</span><b data-k="{{ $k }}">…</b></div>
                    @endforeach
                </div>
                <div class="ar-kv"><span>Month (Amanta)</span><b data-k="month">…</b></div>
                <div class="ar-kv"><span>Samvat</span><b data-k="samvat">…</b></div>
                @foreach(['tithi' => 'Tithi', 'nakshatra' => 'Nakshatra', 'karana' => 'Karan', 'yoga' => 'Yog'] as $k => $label)
                <div class="ar-kv"><span>{{ $label }}</span><div style="text-align:right"><b data-k="{{ $k }}">…</b><small data-k="{{ $k }}_end">&nbsp;</small></div></div>
                @endforeach
            </div>
            <p class="ar-pan-off" hidden>Today’s Panchang is not available right now. Please try again in a few minutes.</p>
            <a class="ar-btn" href="{{ route('front.getPanchang') }}">Detailed Panchang →</a>
        </div>
    </div>
</section>

@if (count($liveAstrologer) > 0)
<section class="ar-sec ar-white">
    <div class="ar-in">
        <div class="ar-top"><div><h2>Live Sessions</h2><p>Connect with {{ ucfirst($professionTitle) }}s who are live now.</p></div><a class="ar-out" href="{{ route('front.getLiveAstro') }}">View More →</a></div>
        <div class="ar-3">
            @foreach ($liveAstrologer->take(6) as $live)
            <div class="ar-box ar-as">
                <img src="{{ $live->profileImage ? $arImg($live->profileImage) : '/build/assets/images/person.png' }}" onerror="{{ $person }}" alt="" loading="lazy">
                <div><h3>{{ $live->name }}</h3><span class="ar-live">Live</span> <span>{{ explode(',', $live->skill_names)[0] }}</span></div>
                <a class="ar-btn" href="{{ route('front.LiveAstroDetails', ['astrologerId' => $live->astrologerId]) }}" data-need-login>Join Live</a>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if (count($horosign) > 0)
<section class="ar-sec" id="redirecthoroscope">
    <div class="ar-in">
        <div class="ar-top"><div><h2>Horoscope Prediction</h2><p>It is exciting to explore the possibilities of the future. With horoscope predictions, you can gain daily, weekly, or even yearly insights into how celestial movements impact your life.</p></div></div>
        <div class="ar-z">
            @foreach ($horosign as $sign)
            @php $file = 'public/frontend/newui/sign-' . basename((string) $sign->slug) . '.jpg'; @endphp
            <a class="ar-box" href="{{ route('front.dailyHoroscope', ['slug' => $sign->slug]) }}">
                <img src="{{ file_exists(base_path($file)) ? asset($file) : $arImg($sign->image) }}" onerror="{{ $person }}" alt="" loading="lazy"><b>{{ $sign->name }}</b>
            </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@if (count($astrologer) > 0)
<section class="ar-sec ar-tint">
    <div class="ar-in">
        <div class="ar-top"><div><h2>Our {{ ucfirst($professionTitle) }}s</h2><p>Get in touch with the best Online {{ ucfirst($professionTitle) }}s, anytime &amp; anywhere!</p></div></div>
        <div class="ar-3">
            @foreach ($astrologer->take(3) as $a)
            <div class="ar-box ar-as">
                <img src="{{ $a->profileImage ? $arImg($a->profileImage) : '/build/assets/images/person.png' }}" onerror="{{ $person }}" alt="" loading="lazy">
                <div>
                    <h3>{{ $a->name }}</h3>
                    <span class="ar-stars" role="img" aria-label="{{ round($a->rating, 1) }} out of 5 stars">{{ str_repeat('★', (int) round($a->rating)) . str_repeat('☆', 5 - (int) round($a->rating)) }}</span>
                    <span>Reviews: {{ $a->reviews }}@if ($a->is_boosted == 1) · Sponsored @endif</span>
                </div>
                <a class="ar-btn" href="{{ route('front.astrologerDetails', ['slug' => $a->slug]) }}">Chat Now</a>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if (count($stories) > 0)
<section class="ar-sec ar-white">
    <div class="ar-in">
        <div class="ar-top"><div><h2>Stories</h2><p>See stories of our {{ ucfirst($professionTitle) }}s.</p></div></div>
        <div class="ar-story">
            @foreach ($stories as $story)
            <div class="story {{ ($story->allStoriesViewed ?? 0) > 0 ? 'viewed' : '' }}" data-astrologer-id="{{ $story->astrologerId }}" data-astrologer-name="{{ $story->name }}" data-astrologer-profile="{{ $story->profileImage ? $arImg($story->profileImage) : '' }}">
                <img src="{{ $story->profileImage ? $arImg($story->profileImage) : '/build/assets/images/person.png' }}" onerror="{{ $person }}" alt=""><p>{{ $story->name }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if (count($Productlist) > 0)
<section class="ar-sec ar-white">
    <div class="ar-in">
        <div class="ar-top"><h2>Shop Genuine and Energised Products by {{ ucfirst($appname) }}</h2></div>
        <div class="ar-grid">
            @foreach ($Productlist as $p)
            @php
                $img = $arImg($p->productImage);
                $amount = (float) $p->amount; // each read of "amount" looks up the viewer's country
                $price = ($walletType == 'coin' ? '' : ($currency['value'] ?? '₹') . ' ') . number_format($amount, fmod($amount, 1) ? 2 : 0);
                $rating = $productRatings[$p->id] ?? null;
                $old = \App\Services\ShopProductService::oldPrice($p, $amount, $walletType);
            @endphp
            <article class="ar-pcard">
                <a class="ar-photo" href="{{ route('front.getproductDetails', ['slug' => $p->slug]) }}" tabindex="-1" aria-hidden="true">
                    <img src="{{ $img }}" onerror="this.onerror=null;this.src='{{ $arUi }}/product.svg';" alt="" loading="lazy">
                    @if($rating)<span class="ar-rate">{{ $rating }} <b>★</b></span>@endif
                </a>
                <h3><a href="{{ route('front.getproductDetails', ['slug' => $p->slug]) }}">{{ $p->name }}</a></h3>
                <div class="ar-price">
                    <p>@if ($old)<del aria-label="Old price">₹ {{ number_format($old, fmod($old, 1) ? 2 : 0) }}</del> @endif<strong>@if($walletType == 'coin')<img src="{{ asset($coinIcon) }}" alt="Coins" width="16"> @endif{{ $price }}</strong></p>
                    <span class="ar-tag">Energized <svg class="ar-ic" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 3l1.8 5.2L18 10l-5.2 1.8L11 17l-1.8-5.2L4 10l5.2-1.8zM19 15v5M16.500 17.500h5"/></svg></span>
                </div>
                <button type="button" class="ar-btn" data-add="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $price }}" data-img="{{ $img }}">Add To Cart</button>
            </article>
            @endforeach
        </div>
        <div class="ar-center"><a class="ar-btn" href="{{ route('front.getproducts') }}">Visit Shop →</a></div>
    </div>
</section>
@endif

@if (count($astrologyVideo) > 0)
<section class="ar-sec">
    <div class="ar-in">
        <div class="ar-top"><h2>Astrology Videos</h2></div>
        <div class="ar-2">
            @foreach ($astrologyVideo as $video)
            <a class="ar-box ar-vid" href="{{ $video->youtubeLink }}" data-video="{{ $video->youtubeLink }}" data-description="{{ $plain($video->description, 30) }}">
                <span><img src="{{ $arImg($video->coverImage) }}" onerror="{{ $person }}" alt="" loading="lazy"></span>
                <h3>{{ $video->videoTitle }}</h3>
            </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@if (count($astrotalkInNews) > 0)
<section class="ar-sec">
    <div class="ar-in">
        <div class="ar-top"><h2>As Seen On</h2></div>
        <div class="ar-3">
            @foreach ($astrotalkInNews as $news)
            <div class="ar-box ar-seen">
                <img src="{{ $arImg($news->bannerImage) }}" onerror="{{ $person }}" alt="" loading="lazy">
                <div><h3>{{ $news->channel }}</h3><a class="ar-out" href="{{ route('news.show', $news->id) }}">View More</a></div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if (count($blog) > 0)
<section class="ar-sec ar-tint">
    <div class="ar-in">
        <div class="ar-top"><h2>Latest Blogs</h2><a class="ar-out" href="{{ route('front.getBlog') }}">See All Articles →</a></div>
        <div class="ar-3">
            @foreach ($blog as $b)
            <article class="ar-box ar-bl">
                <img src="{{ $arImg($b->blogImage) }}" onerror="{{ $person }}" alt="" loading="lazy">
                <div><h3>{{ $b->title }}</h3><p>{{ $plain($b->description, 15) }}</p><a class="ar-more" href="{{ route('front.getBlogDetails', ['slug' => $b->slug]) }}" aria-label="Read more: {{ $b->title }}">Read More →</a></div>
            </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="ar-sec">
    <div class="ar-in">
        <div class="ar-top ar-mid"><div><h2>Why Choose {{ ucfirst($appname) }}?</h2><p>Connect with experienced and verified {{ ucfirst($professionTitle) }}s on the most trusted online astrology platform.</p></div></div>
        <div class="ar-3 ar-why">
            <div class="ar-box"><h3>Verified Experts</h3><p>100% Genuine &amp; Experienced Professionals</p></div>
            <div class="ar-box"><h3>Multiple Support Channels</h3><p>Chat, Call, or Video for Instant Solutions</p></div>
            <div class="ar-box"><h3>100% Privacy</h3><p>Your Data &amp; Consultations are Secure</p></div>
        </div>
        <details class="ar-box">
            <summary>What is Astrology?</summary>
            <div class="ar-long">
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
        </details>
        @foreach ($webfaqs as $faqItem)
        <details class="ar-box"><summary>{{ $faqItem->title }}</summary><p>{{ $faqItem->description }}</p></details>
        @endforeach
    </div>
</section>
</div>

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
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        $('.story').on('click', function() {
            var astrologerId = $(this).data('astrologer-id');
            var astrologerName = $(this).data('astrologer-name');
            var astrologerProfile = $(this).data('astrologer-profile');
            // console.log(astrologerProfile);

            if (!astrologerProfile) {
                astrologerProfile = '/public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png';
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
        $('a[data-video]').on('click', function(e) {
            var m = String($(this).data('video')).match(/(?:youtu\.be\/|\/shorts\/|\/embed\/|[?&]v=)([\w-]{6,})/);
            if (!m) return; // not a YouTube address: open the link normally
            e.preventDefault();
            $('#videoIframe').attr('src', 'https://www.youtube.com/embed/' + m[1] + '?autoplay=1');
            $('#videoDescription').text($(this).data('description') || '');
            $('#videoModal').modal('show');
        });
        $('#videoModal').on('hidden.bs.modal', function() {
            $('#videoIframe').attr('src', '');
        });
    });
</script>
@if (request('error'))
<script>
    toastr.error(@json((string) (is_string(request('error')) ? request('error') : '')));

    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.pathname);
    }
</script>
@endif
@if(Auth::check() && $isFreeAvailable == true)
<script>
    // Bootstrap is loaded with "async", so wait for the whole page
    $(window).on('load', function() {
        if (!localStorage.getItem('hidemyModal')) {
            $('#autoModal').modal('show');
        }
        $('#closeModalBtn').on('click', function() {
            $('#autoModal').modal('hide');
        });
    });
</script>
@endif
@endsection
