@extends('frontend.layout.master')

<style>
    /* Modern My Account Page Styling */
    .myaccount-page-wrapper {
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

    .myaccount-hero-section {
        background: #FFF8CC !important;
        border-bottom: 1px solid #F7E580 !important;
        padding: 40px 0 35px 0 !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04) !important;
    }

    .myaccount-hero-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 800 !important;
        font-size: 2.2rem !important;
        color: #0f172a !important;
        letter-spacing: -0.5px;
    }

    .myaccount-hero-sub {
        font-size: 1rem;
        color: #64748b;
        max-width: 620px;
        margin: 10px auto 0 auto;
        line-height: 1.6;
    }

    .account-card {
        background: #FFFDF0 !important;
        border: 1px solid #F7E580 !important;
        border-radius: 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05) !important;
        overflow: hidden !important;
        margin-bottom: 30px !important;
    }

    .account-card-header {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 18px 28px !important;
        font-weight: 700 !important;
        font-size: 1.1rem !important;
        letter-spacing: 0.5px !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .account-card-body {
        padding: 32px 28px !important;
    }

    .form-section-divider {
        font-family: 'Playfair Display', serif !important;
        font-weight: 700 !important;
        font-size: 1.15rem !important;
        color: #d78b00 !important;
        margin-bottom: 20px !important;
        margin-top: 15px !important;
        padding-bottom: 8px !important;
        border-bottom: 2px solid #F7E580 !important;
        display: flex;
        align-items: center;
    }

    .account-card label.form-label {
        font-weight: 700 !important;
        color: #1a1a1a !important;
        font-size: 0.88rem !important;
        margin-bottom: 6px !important;
    }

    .account-card .form-control {
        border: 1.5px solid #F7E580 !important;
        border-radius: 30px !important;
        height: 48px !important;
        min-height: 48px !important;
        padding: 8px 18px !important;
        font-size: 0.92rem !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        background: #FFFDF0 !important;
        transition: all 0.25s ease !important;
        box-shadow: none !important;
        line-height: 1.5 !important;
    }

    .account-card .form-control:focus {
        border-color: #FBC02D !important;
        box-shadow: 0 0 0 4px rgba(251, 192, 45, 0.25) !important;
    }

    .account-card select.form-control {
        height: 48px !important;
        min-height: 48px !important;
        padding: 8px 32px 8px 16px !important;
        line-height: 1.4 !important;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
    }

    .btn-update-profile {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border: none !important;
        border-radius: 30px !important;
        padding: 12px 42px !important;
        font-weight: 700 !important;
        font-size: 15px !important;
        box-shadow: 0 6px 20px rgba(251, 192, 45, 0.35) !important;
        transition: all 0.25s ease !important;
        cursor: pointer;
    }

    .btn-update-profile:hover {
        transform: translateY(-2px) !important;
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 10px 25px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }

    .referral-card {
        background: #ffffff !important;
        border: 1px solid #ffe0cc !important;
        border-radius: 24px !important;
        box-shadow: 0 10px 30px rgba(230, 81, 0, 0.06) !important;
        padding: 28px !important;
        height: 100%;
    }

    .referral-title {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-size: 1.25rem;
        color: #0f172a;
        margin-bottom: 12px;
    }

    .profile-preview-avatar {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #ff6b00;
        box-shadow: 0 4px 12px rgba(230, 81, 0, 0.15);
        margin-top: 10px;
    }

    .req {
        color: #ef4444;
    }

    /* Google Places Dropdown Fix */
    .pac-container {
        z-index: 999999 !important;
        border-radius: 12px !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15) !important;
        border: 1px solid #ffe0cc !important;
        font-family: inherit !important;
        margin-top: 4px !important;
    }
</style>

@section('content')
@php
    $countries = DB::table('countries')
    ->orderByRaw("CASE WHEN phonecode = 91 THEN 0 ELSE 1 END")
    ->get();
@endphp

<!-- Breadcrumb -->
<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container" style="max-width: 1280px;">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize; ">
                    <span class="text-white breadcrumbs">
                        <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i> <a href="{{ route('front.getLiveAstro') }}"
                            style="color:white;text-decoration:none" class="breadcrumbtext">My Account</a>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Hero Banner -->
<div class="myaccount-hero-section text-center">
    <div class="container" style="max-width: 1280px;">
        <h1 class="myaccount-hero-title">My Profile & Account</h1>
        <p class="myaccount-hero-sub">Manage your personal profile details, birth chart coordinates, contact numbers, and referral rewards.</p>
    </div>
</div>

<!-- Main Section -->
<div class="myaccount-page-wrapper py-5">
    <div class="container" style="max-width: 1280px;">
        <div class="row justify-content-center">
            <div class="col-lg-12">
                <!-- Form Card -->
                <div class="account-card">
                    <div class="account-card-header">
                        <span><i class="fa-solid fa-user-pen mr-2"></i>UPDATE YOUR PROFILE INFORMATION</span>
                    </div>

                    <div class="account-card-body">
                        <form id="frmUpdateProfile" enctype="multipart/form-data">
                            @csrf
                            <div class="container-fluid p-0">
                                
                                <!-- SECTION 1: PERSONAL DETAILS -->
                                <div class="form-section-divider">
                                    <i class="fa-solid fa-user-gear mr-2"></i> Personal Details
                                </div>

                                <div class="row">
                                    <div class="col-sm-6 col-12 mb-3">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Full Name <b class="req">*</b></label>
                                            <input autocomplete="off" class="form-control inputtext" data-val="true"
                                                id="FirstName" maxlength="30" name="name" placeholder="Enter Full Name"
                                                type="text" value="{{ $getuserdetails['userDetails']['name'] ?? '' }}"
                                                pattern="^[a-zA-Z\s]{2,50}$"
                                                title="Name should contain only letters and be between 2 and 30 characters long."
                                                required oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">

                                            <span class="field-validation-valid text-danger" data-valmsg-for="FirstName"
                                                data-valmsg-replace="true"></span>
                                        </div>
                                    </div>

                                    <div class="col-sm-6 col-12 mb-3">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Email Address <b class="req">*</b></label>
                                            <input autocomplete="off" class="form-control inputtext" id="EmailAddress"
                                                maxlength="50" name="email" placeholder="Enter Email" type="email"
                                                value="{{ $getuserdetails['userDetails']['email'] ?? '' }}" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-sm-6 col-12 mb-3">
                                        <label class="pb-1 pb-md-0 form-label">Mobile Number <b class="req">*</b></label>
                                        <div class="input-group">
                                            <select class="form-control select2 rounded-left" id="countryCode1" name="countryCode" style="max-width: 125px; min-width: 115px; padding-left: 14px !important; padding-right: 26px !important; border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important;">
                                                @foreach ($countries as $country)
                                                    <option data-country="in" value="{{ $getuserdetails['userDetails']['countryCode'] ?? $country->phonecode}}" data-ucname="India">
                                                        +{{ $country->phonecode }} {{ $country->iso }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            
                                            <input autocomplete="off" class="form-control rounded-right" id="ContactMobile" name="contactNo" type="tel" 
                                                   value="{{ $getuserdetails['userDetails']['contactNo'] ?? '' }}" pattern="\d{10}" inputmode="numeric" 
                                                   title="Phone number should contain only numbers." required maxlength="10" 
                                                   oninput="this.value = this.value.replace(/[^0-9]/g, '')" style="border-top-left-radius: 0 !important; border-bottom-left-radius: 0 !important;">
                                        </div>
                                        <span class="field-validation-valid text-danger" data-valmsg-for="ContactMobile" data-valmsg-replace="true"></span>
                                    </div>

                                    <div class="col-sm-6 col-12 mb-3">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Gender <b class="req">*</b></label>
                                            <select class="form-control" data-val="true" id="Gender" name="gender" required>
                                                <option value=""
                                                    {{ ($getuserdetails['userDetails']['gender'] ?? '') == 0 ? 'selected' : '' }}>
                                                    --Select Gender--</option>
                                                <option value="Male"
                                                    {{ ($getuserdetails['userDetails']['gender'] ?? '') == 'Male' ? 'selected' : '' }}>
                                                    Male</option>
                                                <option value="Female"
                                                    {{ ($getuserdetails['userDetails']['gender'] ?? '') == 'Female' ? 'selected' : '' }}>
                                                    Female</option>
                                                <option value="Other"
                                                    {{ ($getuserdetails['userDetails']['gender'] ?? '') == 'Other' ? 'selected' : '' }}>
                                                    Other</option>
                                            </select>
                                            <span class="field-validation-valid text-danger" data-valmsg-for="Gender"
                                                data-valmsg-replace="true"></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- SECTION 2: BIRTH DETAILS -->
                                <div class="form-section-divider mt-4">
                                    <i class="fa-solid fa-star-and-crescent mr-2"></i> Birth Details (For Horoscopes & Kundali)
                                </div>

                                <div class="row">
                                    <div class="col-sm-6 col-12 mb-3">
                                        <label class="pb-1 pb-md-0 form-label">Birth Date <b class="req">*</b></label>
                                        <input type="date" name="birthDate" class="form-control"
                                            value="{{ !empty($getuserdetails['userDetails']['birthDate']) ? date('Y-m-d', strtotime($getuserdetails['userDetails']['birthDate'])) : '' }}" required>
                                        <span class="field-validation-valid text-danger" data-valmsg-for="POB"
                                            data-valmsg-replace="true"></span>
                                    </div>

                                    <div class="col-sm-6 col-12 mb-3">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Birth Time</label>
                                            <div class="md-form md-outline input-with-post-icon timepicker position-relative" default="now">
                                                <input type="time" name="birthTime" class="form-control"
                                                    value="{{ $getuserdetails['userDetails']['birthTime'] ?? '' }}">
                                                <span class="field-validation-valid text-danger" data-valmsg-for="POB"
                                                    data-valmsg-replace="true"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-sm-6 col-12 mb-3">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Place Of Birth <b class="req">*</b></label>
                                            <input autocomplete="off" name="birthPlace"
                                                class="form-control inputtext ui-autocomplete-input" id="address"
                                                placeholder="Enter Place Of Birth" type="text"
                                                value="{{ $getuserdetails['userDetails']['birthPlace'] ?? '' }}" required>
                                            <span class="field-validation-valid text-danger" data-valmsg-for="POB"
                                                data-valmsg-replace="true"></span>
                                        </div>
                                    </div>

                                    <div class="col-sm-6 col-12 mb-3">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Current Address</label>
                                            <input class="form-control inputtext" id="CurrentAddress"
                                                value="{{ $getuserdetails['userDetails']['addressLine1'] ?? '' }}"
                                                maxlength="300" name="addressLine1" placeholder="Enter Current Address"
                                                type="text">
                                            <span class="field-validation-valid text-danger"
                                                data-valmsg-for="CurrentAddress" data-valmsg-replace="true"></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- SECTION 3: LOCATION & PROFILE AVATAR -->
                                <div class="form-section-divider mt-4">
                                    <i class="fa-solid fa-location-dot mr-2"></i> Location & Profile Picture
                                </div>

                                <div class="row">
                                    <div class="col-sm-6 col-12 mb-3">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Location (City/State/Country)</label>
                                            <input autocomplete="off" class="form-control inputtext ui-autocomplete-input"
                                                id="CurrentPlace" name="location" placeholder="Enter Current City"
                                                type="text" value="{{ $getuserdetails['userDetails']['location'] ?? '' }}">
                                            <span class="field-validation-valid text-danger"
                                                data-valmsg-for="CurrentPlace" data-valmsg-replace="true"></span>
                                        </div>
                                    </div>

                                    <div class="col-sm-6 col-12 mb-3">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Pin Code</label>
                                            <input autocomplete="off" class="form-control inputtext" id="PinCode"
                                                name="pincode" pattern="\d{6}" inputmode="numeric"
                                                title="Pincode should be a 6 digit number." required
                                                oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="6"
                                                placeholder="Enter Pin Code" type="tel"
                                                value="{{ $getuserdetails['userDetails']['pincode'] ?? '' }}">
                                            <span class="field-validation-valid text-danger" data-valmsg-for="PinCode"
                                                data-valmsg-replace="true"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-sm-6 col-12 mb-4">
                                        <div class="form-group mb-0">
                                            <label class="pb-1 pb-md-0 form-label">Profile Picture</label>
                                            <input class="form-control p-2" id="profilepic" name="profilepic"
                                                style="height: auto;" type="file" value="" accept="image/*">
                                            <span class="field-validation-valid text-danger" data-valmsg-for="FirstName"
                                                data-valmsg-replace="true"></span>
                                            @if(!empty($getuserdetails['userDetails']['profile']))
                                                <div class="mt-2">
                                                    <img class="profile-preview-avatar" src="{{ Str::startsWith($getuserdetails['userDetails']['profile'], ['http://','https://']) ? $getuserdetails['userDetails']['profile'] : '/' . $getuserdetails['userDetails']['profile'] }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $getuserdetails['userDetails']['profile'] }}')" />
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Submit Row -->
                                <div class="row mt-3">
                                    <div class="col-12 text-center text-md-right">
                                        <input type="button" id="btnSave" value="Update Profile" class="btn-update-profile">
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Referral Section -->
                <div class="row">
                    <div class="col-md-6 col-12 mb-4">
                        <div class="referral-card">
                            <h3 class="referral-title"><i class="fa-solid fa-share-nodes text-warning mr-2"></i>Share & Earn Referral Link</h3>
                            <p class="font-14 text-muted mb-4" style="line-height: 1.6;">
                                Invite your friends by simply copying & sharing your unique referral link to earn referral bonuses for both of you!
                            </p>

                            <div class="input-group">
                                <input class="form-control" type="url" readonly="" id="referralLink"
                                    value="{{ env('APP_URL') . '?ref=' . ($getuserdetails['userDetails']['referral_token'] ?? '') }}" style="border-top-right-radius: 0 !important; border-bottom-right-radius: 0 !important;">
                                <div class="input-group-append">
                                    <button class="btn btn-warning text-white font-weight-bold px-3" onclick="copyToClipboard('referralLink')" style="border-top-right-radius: 30px; border-bottom-right-radius: 30px; background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%); border: none;">
                                        <i class="fa-regular fa-copy mr-1"></i> Copy
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 col-12 mb-4">
                        <div class="referral-card">
                            <h3 class="referral-title"><i class="fa-solid fa-circle-info text-info mr-2"></i>How It Works</h3>
                            <div class="font-14 text-secondary" style="line-height: 1.7;">
                                <p class="mb-2"><i class="fa-solid fa-check-circle text-success mr-2"></i>Your friend must sign up on <strong>{{ $appname }}</strong> using your referral code link.</p>
                                <p class="mb-2"><i class="fa-solid fa-check-circle text-success mr-2"></i>Your friend must be a first time user of <strong>{{ $appname }}</strong>.</p>
                                <p class="mb-0"><i class="fa-solid fa-gift text-warning mr-2"></i>You will receive <strong>{{ $currency->value }}{{ $referral_settings->amount }}</strong> instantly upon successful signup!</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Delete Account Section -->
                <div class="row mt-2">
                    <div class="col-12">
                        <div class="card border border-danger rounded-3 p-4 bg-white">
                            <h3 class="h5 font-weight-bold text-danger mb-2">
                                <i class="fa-solid fa-triangle-exclamation mr-2"></i>Delete Account
                            </h3>
                            <p class="font-14 text-secondary mb-3" style="line-height: 1.6;">
                                Deleting your account is permanent. Your personal profile, birth details, Kundli records, saved addresses, AI chat/reading images, and active sessions will be removed or anonymized, and you will no longer be able to log in to this account. Required wallet, payment, booking, and legal records are retained as required by law.
                            </p>
                            <form id="customerDeleteAccountForm" method="POST" action="{{ route('front.customerDeleteAccount') }}">
                                @csrf
                                <button type="button" id="customerDeleteAccountBtn" class="btn btn-danger font-weight-bold" onclick="confirmDelete(event)">
                                    <i class="fa-solid fa-trash-can mr-1"></i> Delete Account
                                </button>
                            </form>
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
$googleApiKey = $apikey ? $apikey->value : '';
@endphp
<script src="https://maps.googleapis.com/maps/api/js?key={{ $googleApiKey }}&libraries=places"></script>
<script>
    function initializeAutocomplete(inputId) {
        var input = document.getElementById(inputId);
        if(!input) return;
        var autocomplete = new google.maps.places.Autocomplete(input);

        autocomplete.addListener('place_changed', function(event) {
            var place = autocomplete.getPlace();
            if (place.hasOwnProperty('place_id')) {
                if (!place.geometry) {
                    return;
                }
                if(typeof latitude !== 'undefined') latitude.value = place.geometry.location.lat();
                if(typeof longitude !== 'undefined') longitude.value = place.geometry.location.lng();
            } else {
                var service = new google.maps.places.PlacesService(document.createElement('div'));
                service.textSearch({
                    query: place.name
                }, function(results, status) {
                    if (status == google.maps.places.PlacesServiceStatus.OK && results.length > 0) {
                        if(typeof latitude !== 'undefined') latitude.value = results[0].geometry.location.lat();
                        if(typeof longitude !== 'undefined') longitude.value = results[0].geometry.location.lng();
                    }
                });
            }
        });
    }

    if (typeof google === 'object' && typeof google.maps === 'object') {
        initializeAutocomplete('address');
        initializeAutocomplete('CurrentAddress');
    } else {
        $(window).on('load', function() {
            initializeAutocomplete('address');
            initializeAutocomplete('CurrentAddress');
        });
    }
</script>

<script>
    function isNumberKey(evt) {
        var e = event || evt;
        var CharCode = e.which || e.keyCode;
        if (CharCode == 13) {
            $("#btnVerify").click();
            return false;
        }
        if (CharCode > 31 && (CharCode < 48 || CharCode > 57))
            return false;
    }

    $(document).ready(function() {
        $('#btnSave').click(function(e) {
            var form = document.getElementById('frmUpdateProfile');
            if (form.checkValidity() === false) {
                form.reportValidity();
                return;
            }
            e.preventDefault();

            @php
                $id = authcheck()['id'];
            @endphp
            var formData = new FormData($('#frmUpdateProfile')[0]);
            if ($('#profilepic')[0] && $('#profilepic')[0].files.length > 0) {
                formData.append('profilepic', $('#profilepic')[0].files[0]);
            }

            $.ajax({
                url: '{{ route('user.update', ['id' => $id]) }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    toastr.success('Profile Updated Successfully');
                    setTimeout(function() {
                        window.location.reload();
                    }, 2000);
                },
                error: function(xhr, status, error) {
                    try {
                        const response = typeof xhr.responseJSON === 'object' ? xhr.responseJSON : JSON.parse(xhr.responseText);
                        $.each(response.error, function(key, value) {
                            if (Array.isArray(value)) {
                                $.each(value, function(i, errorMsg) {
                                    toastr.error(errorMsg);
                                });
                            } else {
                                toastr.error(value);
                            }
                        });
                    } catch (e) {
                        toastr.error('An unexpected error occurred.');
                    }
                }
            });
        });
    });

    function confirmDelete(event) {
        event.preventDefault();

        Swal.fire({
            title: 'Delete Account',
            text: "Are you sure you want to permanently delete your account?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Delete My Account',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('customerDeleteAccountForm').submit();
            }
        });
    }

    function copyToClipboard(elementId) {
        const input = document.getElementById(elementId);
        navigator.clipboard.writeText(input.value).then(() => {
            toastr.success('Copied Successfully');
        }).catch(err => {
            console.error('Could not copy text: ', err);
        });
    }
</script>
@endsection
