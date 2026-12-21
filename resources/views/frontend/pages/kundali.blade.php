@extends('frontend.layout.master')

<style>
    /* Modern Janam Kundali Styling */
    .kundli-page-wrapper {
        background-color: #FFF8CC !important;
        min-height: 85vh;
        padding-bottom: 70px;
    }

    .astroway-breadcrumb {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        padding: 12px 0 !important;
        box-shadow: 0 4px 12px rgba(251, 192, 45, 0.25);
    }

    .astroway-breadcrumb .breadcrumbtext {
        font-weight: 700;
        font-size: 15px;
        color: #000000 !important;
    }

    .kundli-hero-section {
        background: #FFF8CC !important;
        border-bottom: 1px solid #F7E580 !important;
        padding: 40px 0 35px 0 !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04) !important;
    }

    .kundli-hero-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 800 !important;
        font-size: 2.2rem !important;
        color: #0f172a !important;
        letter-spacing: -0.5px;
    }

    .kundli-hero-sub {
        font-size: 1rem;
        color: #475569;
        max-width: 680px;
        margin: 10px auto 0 auto;
        line-height: 1.6;
    }

    .kundli-card {
        background: #FFFDF0 !important;
        border: 1px solid #F7E580 !important;
        border-radius: 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05) !important;
        overflow: hidden !important;
        height: 100% !important;
    }

    .kundli-card-header {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 16px 24px !important;
        font-weight: 700 !important;
        font-size: 1.1rem !important;
        letter-spacing: 0.5px !important;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
    }

    .kundli-card-body {
        padding: 28px !important;
        background: #FFFDF0 !important;
    }

    .kundli-card label {
        font-weight: 700 !important;
        color: #1a1a1a !important;
        font-size: 0.88rem !important;
        margin-bottom: 6px !important;
    }

    .kundli-card .form-control {
        border: 1.5px solid #F7E580 !important;
        border-radius: 30px !important;
        height: 48px !important;
        min-height: 48px !important;
        padding: 8px 18px !important;
        font-size: 0.92rem !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        background-color: #FFFDF0 !important;
        transition: all 0.25s ease !important;
        box-shadow: none !important;
        line-height: 1.5 !important;
    }

    .kundli-card select.form-control {
        height: 48px !important;
        min-height: 48px !important;
        padding: 8px 32px 8px 16px !important;
        line-height: 1.4 !important;
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-color: #FDF8A6 !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
    }

    .kundli-card .form-control:focus {
        border-color: #FBC02D !important;
        background-color: #FFFDE6 !important;
        box-shadow: 0 0 0 4px rgba(251, 192, 45, 0.25) !important;
    }

    .btn-submit-kundli {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border: none !important;
        border-radius: 30px !important;
        padding: 12px 40px !important;
        font-weight: 700 !important;
        font-size: 15px !important;
        box-shadow: 0 6px 20px rgba(251, 192, 45, 0.35) !important;
        transition: all 0.25s ease !important;
    }

    .btn-submit-kundli:hover {
        transform: translateY(-2px) !important;
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 10px 25px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }

    /* Saved Kundali List Item */
    .saved-kundali-item {
        background: #FDF8A6;
        border: 1px solid #F7E580;
        border-radius: 16px;
        padding: 14px 16px;
        margin-bottom: 12px;
        transition: all 0.25s ease;
    }

    .saved-kundali-item:hover {
        background: #FFFDF0;
        border-color: #F7E580;
        transform: translateX(4px);
    }

    .saved-avatar {
        background: linear-gradient(135deg, #ff6b00 0%, #e65100 100%);
        color: #ffffff;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1rem;
        box-shadow: 0 4px 10px rgba(230, 81, 0, 0.2);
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

    .pac-container:after {
        content: none !important;
    }

    .pac-item {
        padding: 10px 16px !important;
        font-size: 14px !important;
        cursor: pointer !important;
    }

    .pac-item:hover, .pac-item-selected {
        background-color: #fff2eb !important;
    }

    .pac-item-query {
        font-size: 14px !important;
        color: #0f172a !important;
    }

    .error {
        color: #ef4444;
        font-size: 12px;
        display: none;
    }

    .input-field:invalid {
        border-color: #ef4444;
    }
</style>

@section('content')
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
                        <i class="fa fa-chevron-right"></i> <span class="breadcrumbtext">Janam Kundali</span>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Hero Banner -->
<div class="kundli-hero-section text-center">
    <div class="container" style="max-width: 1280px;">
        <h1 class="kundli-hero-title">Free Janam Kundali Online</h1>
        <p class="kundli-hero-sub">Generate your authentic Vedic birth chart (Patrika) with detailed planetary placements, Dasha periods, and personal astrological predictions.</p>
    </div>
</div>

<!-- Main Section -->
<div class="kundli-page-wrapper py-5">
    <div class="container" style="max-width: 1280px;">
        <div class="row">
            <!-- Form Column -->
            <div class="{{ authcheck() ? 'col-lg-8' : 'col-lg-12' }} mb-4">
                <div class="kundli-card">
                    <div class="kundli-card-header">
                        <span><i class="fa-solid fa-star-and-crescent mr-2"></i>ENTER BIRTH DETAILS</span>
                    </div>

                    <div class="kundli-card-body">
                        <form class="font-14" method="post" id="kundliForm" autocomplete="off">
                            <div class="row">
                                <div class="col-12 col-md-6 mb-3">
                                    <label>Full Name <span class="color-red">*</span></label>
                                    <input class="form-control" id="Name" name="kundali[0][name]" placeholder="Enter Name"
                                        type="text" value="" pattern="^[a-zA-Z\s]{2,50}$" title="Name should contain only letters." required
                                        oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                </div>

                                <div class="col-12 col-md-6 mb-3">
                                    <label>Place of Birth <span class="color-red">*</span></label>
                                    <input autocomplete="off" class="form-control" id="address" name="kundali[0][birthPlace]" placeholder="Enter City / Location" type="text" required>
                                    <input type="hidden" id="latitude" name="kundali[0][latitude]">
                                    <input type="hidden" id="longitude" name="kundali[0][longitude]">
                                    <input type="hidden" id="timezone" value="5.5" name="kundali[0][timezone]">
                                    <input type="hidden" value="en" name="kundali[0][lang]">
                                    <input type="hidden" value="basic" name="kundali[0][pdf_type]">
                                    <input type="hidden" value="false" name="is_match">
                                </div>

                                <div class="col-12 col-md-6 mb-3">
                                    <label>Birth Date <span class="color-red">*</span></label>
                                    <input type="date" name="kundali[0][birthDate]" class="form-control" required>
                                </div>

                                <div class="col-12 col-md-6 mb-3">
                                    <label>Birth Time <span class="color-red">*</span></label>
                                    <input type="time" id="birthTimeBoy" name="kundali[0][birthTime]" class="form-control" value="12:00">
                                    <div id="birthTimeErrorBoy" class="error mt-1">Please provide birth time or check 'Don't know birth time'.</div>
                                    <div class="mt-1">
                                        <input type="checkbox" id="dontKnowTimeBoy" class="mr-1">
                                        <label for="dontKnowTimeBoy" class="text-muted font-12 cursor-pointer mb-0">Don't know birth time.</label>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6 mb-3">
                                    <label>Gender <span class="color-red">*</span></label>
                                    <select class="form-control" name="kundali[0][gender]" required>
                                        <option value="">Select Gender</option>
                                        <option value="Female">Female</option>
                                        <option value="Male">Male</option>
                                    </select>
                                </div>

                                @if (authcheck())
                                    @if (isset($getkundaliprice['isFreeSession']) && $getkundaliprice['isFreeSession'] == false)
                                        <div class="col-12 col-md-6 mb-3">
                                            <label>Select Report Package <span class="color-red">*</span></label>
                                            <select name="kundali[0][pdf_type]" onchange="updateAmount()" class="form-control" id="pdf_type">
                                                <option value="basic" data-price="0">Basic (Free)</option>
                                                <option value="small" data-price="{{ $getkundaliprice['recordList']['0']['price'] ?? 0 }}">Small 
                                                @if($walletType == 'coin')
                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                @else
                                                    {{ $currency['value'] ?? '₹' }}
                                                @endif
                                                {{ $getkundaliprice['recordList']['0']['price'] ?? 0 }})</option>
                                                <option value="medium" data-price="{{ $getkundaliprice['recordList']['1']['price'] ?? 0 }}">Medium 
                                                @if($walletType == 'coin')
                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                @else
                                                    {{ $currency['value'] ?? '₹' }}
                                                @endif
                                                {{ $getkundaliprice['recordList']['1']['price'] ?? 0 }})</option>
                                                <option value="large" data-price="{{ $getkundaliprice['recordList']['2']['price'] ?? 0 }}">Large 
                                                @if($walletType == 'coin')
                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                @else
                                                    {{ $currency['value'] ?? '₹' }}
                                                @endif
                                                {{ $getkundaliprice['recordList']['2']['price'] ?? 0 }})</option>
                                            </select>
                                            <input type="hidden" value="" name="amount" id="amount">
                                        </div>

                                        <div class="col-12 col-md-6 mb-3 d-none" id="languageDropdown">
                                            <label>PDF Language <span class="color-red">*</span></label>
                                            <select class="form-control" name="kundali[0][lang]">
                                                <option value="en">English</option>
                                                <option value="hi">Hindi</option>
                                                <option value="ta">Tamil</option>
                                                <option value="te">Telugu</option>
                                                <option value="ka">Kannada</option>
                                                <option value="be">Bengali</option>
                                                <option value="ml">Malayalam</option>
                                            </select>
                                        </div>
                                    @else
                                        <input type="hidden" value="0" name="amount">
                                        <input type="hidden" value="basic" name="kundali[0][pdf_type]">
                                    @endif
                                @endif
                            </div>

                            <div class="row mt-4">
                                <div class="col-12 text-center">
                                    @if (authcheck())
                                        <button class="btn btn-submit-kundli px-5" id="kundaliloaderbtn" type="button" style="display:none;" disabled>
                                            <span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Generating...
                                        </button>
                                        <button type="submit" id="showKundalibtn" class="btn btn-submit-kundli px-5">
                                            <i class="fa-solid fa-wand-magic-sparkles mr-2"></i> Show Kundali
                                        </button>
                                    @else
                                        <a class="btn btn-submit-kundli px-5 text-decoration-none" data-toggle="modal" data-target="#loginSignUp">Login To View Kundali</a>
                                    @endif
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Saved Reports Sidebar -->
            @if(authcheck())
            <div class="col-lg-4 mb-4">
                <div class="kundli-card">
                    <div class="kundli-card-header">
                        <span><i class="fa-solid fa-clock-rotate-left mr-2"></i>SAVED KUNDALIS</span>
                        <a href="javascript:void(0)" id="refreshkundalies" class="text-white" title="Refresh">
                            <i class="fa-solid fa-rotate-right"></i>
                        </a>
                    </div>
                    <div class="kundli-card-body p-3">
                        <div id="savedKundalies" style="max-height: 420px; overflow-y: auto;">
                            @if(isset($getkundali['recordList']) && is_array($getkundali['recordList']) && count($getkundali['recordList']) > 0)
                                @foreach ($getkundali['recordList'] as $item)
                                    <div class="saved-kundali-item">
                                        <a href="{{ route('front.kundaliReport', ['kundali_id' => $item['id'] ?? '']) }}" class="text-decoration-none colorblack d-flex align-items-center">
                                            @php
                                                $first_character = strtoupper(substr($item['name'] ?? 'K', 0, 1));
                                            @endphp
                                            <div class="saved-avatar mr-3">{{ $first_character }}</div>
                                            <div>
                                                <h4 class="font-14 font-weight-bold mb-1" style="color: #0f172a;">{{ $item['name'] ?? '' }}</h4>
                                                <p class="mb-0 font-12 text-muted"><i class="fa-regular fa-calendar-days mr-1"></i>{{ isset($item['birthDate']) ? date("d-m-Y" ,strtotime($item['birthDate'])) : '' }}</p>
                                                <p class="mb-0 font-12 text-muted"><i class="fa-solid fa-location-dot mr-1"></i>{{ Str::limit($item['birthPlace'] ?? '', 25) }}</p>
                                            </div>
                                        </a>
                                    </div>
                                @endforeach
                            @else
                                <div class="text-center py-4 text-muted">
                                    <p class="mb-0 font-13">No saved Kundalis found.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Guidance Content Card -->
        <div class="info-content-card mt-4" style="background: #ffffff; border-radius: 24px; border: 1px solid #ffe0cc; padding: 36px; box-shadow: 0 8px 24px rgba(230, 81, 0, 0.05);">
            <h2 class="font-weight-bold text-center mb-4" style="font-family: 'Playfair Display', serif; color: #0f172a;">What Your Janam Kundali Reveals</h2>
            <div class="row text-secondary" style="line-height: 1.7; font-size: 0.95rem;">
                <div class="col-md-6 mb-3">
                    <p><strong>1. Personality & Strengths:</strong> Discover core traits, ascendant signs, and elemental balance established at your moment of birth.</p>
                    <p><strong>2. Career & Finances:</strong> Understand planetary placements in the 10th and 2nd houses to identify optimal professional paths and wealth timing.</p>
                </div>
                <div class="col-md-6 mb-3">
                    <p><strong>3. Relationships & Marriage:</strong> Uncover 7th house alignments, Venus positioning, and love compatibility factors.</p>
                    <p><strong>4. Remedies & Gemstones:</strong> Learn effective Vedic astrological remedies, mantras, and gemstones to neutralize planetary doshas.</p>
                </div>
            </div>
        </div>

        <!-- CTA Banner -->
        <div class="mt-4" style="background: linear-gradient(135deg, #fff2eb 0%, #ffe0cc 100%); border-radius: 24px; border: 1px solid #ffd0b3; padding: 32px; box-shadow: 0 8px 24px rgba(230, 81, 0, 0.08);">
            <div class="row align-items-center">
                <div class="col-lg-8 text-center text-lg-left mb-3 mb-lg-0">
                    <h3 class="font-weight-bold mb-2" style="font-family: 'Playfair Display', serif; color: #0f172a;">Doshas in Your Kundali Affecting Your Life?</h3>
                    <p class="text-muted mb-0 font-15">Ask an expert verified astrologer now for personalized remedies and cosmic guidance.</p>
                </div>
                <div class="col-lg-4 text-center text-lg-right">
                    <a href="{{ route('front.chatList') }}" class="btn-submit-kundli text-decoration-none d-inline-block">
                        <i class="fa-solid fa-comments mr-2"></i> Consult Astrologer Now
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Fullscreen Loader -->
<div id="overlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 9999999;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
        <div class="spinner-border text-light" role="status" style="width: 3rem; height: 3rem;">
            <span class="sr-only">Loading...</span>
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
    var originAutocomplete, input, originLatitude, originLongitude, originTimezone;

    function setupPhotonFallback(input, latEl, lngEl, onSelectCallback) {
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
                                if (typeof onSelectCallback === 'function') {
                                    onSelectCallback(coords[1], coords[0]);
                                }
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

    function initKundliAutocomplete() {
        input = document.getElementById('address');
        originLatitude = document.getElementById('latitude');
        originLongitude = document.getElementById('longitude');
        originTimezone = document.getElementById('timezone');

        if (!input) return;

        if (typeof google === 'object' && typeof google.maps === 'object' && typeof google.maps.places === 'object') {
            try {
                originAutocomplete = new google.maps.places.Autocomplete(input);
                originAutocomplete.addListener('place_changed', function() {
                    var place = originAutocomplete.getPlace();
                    if (place && place.geometry) {
                        originLatitude.value = place.geometry.location.lat();
                        originLongitude.value = place.geometry.location.lng();
                        getTimezone(originLatitude.value, originLongitude.value);
                    }
                });
            } catch(e) {}
        }
        setupPhotonFallback(input, originLatitude, originLongitude, function(lat, lng) {
            getTimezone(lat, lng);
        });
    }

    $(document).ready(function() {
        initKundliAutocomplete();
    });

    function getTimezone(lat, lng, callback) {
        var timestamp = Math.floor(Date.now() / 1000);
        var timezoneApiUrl = `https://maps.googleapis.com/maps/api/timezone/json?location=${lat},${lng}&timestamp=${timestamp}&key={{ $googleApiKey }}`;

        fetch(timezoneApiUrl)
            .then(response => response.json())
            .then(data => {
                if (data.status === "OK") {
                    var rawOffsetHours = data.rawOffset / 3600;
                    var dstOffsetHours = data.dstOffset / 3600;
                    var totalOffset = rawOffsetHours + dstOffsetHours;
                    originTimezone.value = totalOffset;
                } else {
                    console.error("Timezone API error:", data.status);
                }
                if (callback) callback();
            })
            .catch(error => {
                console.error("Error fetching timezone:", error);
                if (callback) callback();
            });
    }
</script>

<script>
    function updateAmount() {
        var selectElement = document.getElementById('pdf_type');
        var selectedOption = selectElement.options[selectElement.selectedIndex];
        var price = selectedOption.getAttribute('data-price');
        document.getElementById('amount').value = price;
    }

    $(document).ready(function() {
        function showLoader() {
            $('#overlay').fadeIn(); 
        }

        function hideLoader() {
            $('#overlay').fadeOut(); 
        }

        function submitKundaliForm() {
            showLoader();

            @php
                use Symfony\Component\HttpFoundation\Session\Session;
                $session = new Session();
                $token = $session->get('token');
            @endphp
            var formData = $('#kundliForm').serialize();

            $.ajax({
                url: "{{ route('api.addKundali', ['token' => $token]) }}",
                type: 'POST',
                data: formData,
                success: function(response) {
                    toastr.success('Form Submitted Successfully');
                    if (response && response.recordList && response.recordList.length > 0 && response.recordList[0].id) {
                        let kundaliId = response.recordList[0].id;
                        let url = "{{ route('front.kundaliReport') }}?kundali_id=" + kundaliId;
                        window.location.href = url;
                    } else {
                        toastr.error('Could not retrieve created Kundali record.');
                    }
                },
                error: function(xhr, status, error) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if(response.message=='Insufficient funds in the wallet.'){
                            window.location.href="{{ route('front.walletRecharge') }}";
                            return;
                        }
                        if (response.error && typeof response.error === 'object') {
                            var errorMessages = response.error;
                            for (var field in errorMessages) {
                                if (errorMessages.hasOwnProperty(field)) {
                                    var msg = Array.isArray(errorMessages[field]) ? errorMessages[field][0] : errorMessages[field];
                                    toastr.error(msg);
                                }
                            }
                        } else if (response.message) {
                            toastr.error(response.message);
                        } else {
                            toastr.error('Submission failed. Please check input details.');
                        }
                    } catch (e) {
                        toastr.error('An unexpected error occurred. Please try again later.');
                    }
                },
                complete: function () {
                    hideLoader(); 
                }
            });
        }

        $('#showKundalibtn').click(function(e) {
            e.preventDefault();

            var birthTimeInputBoy = document.getElementById("birthTimeBoy");
            var dontKnowTimeRadioBoy = document.getElementById("dontKnowTimeBoy");
            const birthTimeErrorBoy = document.getElementById('birthTimeErrorBoy');

            if (!birthTimeInputBoy.value && !dontKnowTimeRadioBoy.checked) {
                birthTimeErrorBoy.style.display = 'block';
                birthTimeInputBoy.style.borderColor = '#ef4444';
                return;
            } else {
                birthTimeErrorBoy.style.display = 'none';
                birthTimeInputBoy.style.borderColor = '';
            }

            var form = document.getElementById('kundliForm');
            if (form.checkValidity() === false) {
               form.reportValidity();
               return; 
            }

            var addressVal = input.value;
            if (!addressVal) {
                toastr.error('Please enter a birthplace.');
                return;
            }

            if (originLatitude.value && originLongitude.value) {
                submitKundaliForm();
            } else {
                showLoader();
                var service = new google.maps.places.PlacesService(document.createElement('div'));
                service.textSearch({ query: addressVal }, function(results, status) {
                    if (status === google.maps.places.PlacesServiceStatus.OK && results.length > 0) {
                        originLatitude.value = results[0].geometry.location.lat();
                        originLongitude.value = results[0].geometry.location.lng();
                        getTimezone(originLatitude.value, originLongitude.value, function() {
                            submitKundaliForm();
                        });
                    } else {
                        hideLoader();
                        toastr.error('Could not find location coordinates for birthplace. Please select from dropdown.');
                    }
                });
            }
        });
    });
</script>

<script>
    $(document).ready(function() {
        $('.deletekundali').click(function(e) {
            e.preventDefault();

            Swal.fire({
                title: 'Are you sure you want to delete ',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    var formData = $(this).closest('.deletekundaliform').serialize();

                    $.ajax({
                        url: '{{ route("api.deleteKundali",['token' => $token]) }}',
                        type: 'POST',
                        data: formData,
                        success: function(response) {
                            toastr.success('Kundali Deleted Successfully');
                            window.location.reload();
                        },
                        error: function(xhr, status, error) {
                            var errorMessage = JSON.parse(xhr.responseText).error.paymentMethod[0];
                            toastr.error(errorMessage);
                        }
                    });
                }
            });
        });
    });

    $(document).ready(function() {
        function toggleLanguageDropdown() {
            const selectedType = $('#pdf_type').val();
            if (selectedType === 'basic' || selectedType === 'Select Type') {
                $('#languageDropdown').addClass('d-none');
            } else {
                $('#languageDropdown').removeClass('d-none');
            }
        }

        toggleLanguageDropdown();

        $('#pdf_type').on('change', function() {
            toggleLanguageDropdown();
        });
    });
</script>
@endsection
