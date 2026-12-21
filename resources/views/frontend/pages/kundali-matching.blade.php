@extends('frontend.layout.master')

<style>
    /* Modern Kundali Matching Styling */
    .kundali-page-wrapper {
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

    .kundali-hero-section {
        background: #FFF8CC !important;
        border-bottom: 1px solid #F7E580 !important;
        padding: 40px 0 35px 0 !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04) !important;
    }

    .kundali-hero-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 800 !important;
        font-size: 2.2rem !important;
        color: #0f172a !important;
        letter-spacing: -0.5px;
    }

    .kundali-hero-sub {
        font-size: 1rem;
        color: #475569;
        max-width: 680px;
        margin: 10px auto 0 auto;
        line-height: 1.6;
    }

    .kundali-form-card {
        background: #FFFDF0 !important;
        border: 1px solid #F7E580 !important;
        border-radius: 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05) !important;
        padding: 32px 28px !important;
    }

    .form-header-badge {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border-radius: 12px !important;
        padding: 10px 20px !important;
        font-weight: 700 !important;
        font-size: 1rem !important;
        margin-bottom: 24px !important;
        text-align: center !important;
        letter-spacing: 0.5px !important;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
    }

    .person-details-box {
        background: #FFFDF0 !important;
        border: 1px solid #F7E580 !important;
        border-radius: 20px !important;
        padding: 24px !important;
        overflow: visible !important;
    }
    .person-details-box select.form-control {
        cursor: pointer !important;
        font-weight: 600 !important;
        color: #1e293b !important;
        background-color: #ffffff !important;
    }

    .person-details-box .box-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 700 !important;
        font-size: 1.25rem !important;
        color: #d78b00 !important;
        margin-bottom: 20px !important;
        padding-bottom: 8px !important;
        border-bottom: 2px solid #F7E580 !important;
    }

    .kundali-form-card label {
        font-weight: 700 !important;
        color: #1a1a1a !important;
        font-size: 0.88rem !important;
        margin-bottom: 6px !important;
    }

    .kundali-form-card .form-control {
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

    .kundali-form-card select.form-control {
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

    .kundali-form-card .form-control:focus {
        border-color: #FBC02D !important;
        background-color: #FFFDE6 !important;
        box-shadow: 0 0 0 4px rgba(251, 192, 45, 0.25) !important;
    }

    .btn-submit-kundali {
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

    .btn-submit-kundali:hover {
        transform: translateY(-2px) !important;
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 10px 25px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }

    .info-content-card {
        background: #FDF8A6 !important;
        border-radius: 24px;
        border: 1px solid #F7E580;
        padding: 36px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
        margin-top: 32px;
    }

    /* Google Places Dropdown Fix */
    .pac-container {
        z-index: 999999 !important;
        border-radius: 12px !important;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15) !important;
        border: 1px solid #F7E580 !important;
        background-color: #FDF8A6 !important;
        font-family: inherit !important;
        margin-top: 4px !important;
    }

    .pac-container:after {
        content: none !important;
    }

    .pac-item {
        padding: 10px 16px !important;
        font-size: 14px !important;
        font-weight: 600 !important;
        color: #000000 !important;
        cursor: pointer !important;
    }

    .pac-item:hover, .pac-item-selected {
        background-color: #FFFDF0 !important;
        color: #000000 !important;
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
                        <i class="fa fa-chevron-right"></i> <span class="breadcrumbtext">Kundali Matching</span>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Hero Banner -->
<div class="kundali-hero-section text-center">
    <div class="container" style="max-width: 1280px;">
        <h1 class="kundali-hero-title">Kundali Matching for Marriage</h1>
        <p class="kundali-hero-sub">Perform Gun Milan & Ashtakoota Patrika matching online to analyze marital compatibility, horoscope alignment, and future relationship harmony.</p>
    </div>
</div>

<!-- Main Page Body -->
<div class="kundali-page-wrapper py-5">
    <div class="container" style="max-width: 1280px;">
        <div class="row justify-content-center">
            <div class="col-lg-11">
                <div class="kundali-form-card mb-5">
                    <div class="form-header-badge">
                        ENTER BOY'S & GIRL'S BIRTH DETAILS
                    </div>

                    <form class="font-14" id="kundalimatchForm" autocomplete="off">
                        <div class="row">
                            <!-- Boy's Details -->
                            <div class="col-12 col-md-6 mb-4 mb-md-0">
                                <div class="person-details-box">
                                    <h2 class="box-title text-center"><i class="fa-solid fa-mars mr-2"></i>Boy's Details</h2>

                                    <div class="form-group mb-3">
                                        <label>Boy Name <span class="color-red">*</span></label>
                                        <input class="form-control" name="kundali[0][name]" placeholder="Enter Boy's Name" type="text"
                                            value="" pattern="^[a-zA-Z\s]{2,50}$" title="Name should contain only letters." required
                                            oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                    </div>

                                    <div class="form-group mb-3">
                                        <label>Birth Date <span class="color-red">*</span></label>
                                        <input type="date" name="kundali[0][birthDate]" class="form-control" required>
                                    </div>

                                    <div class="form-group mb-2">
                                        <label>Birth Time <span class="color-red">*</span></label>
                                        <input type="time" id="birthTimeBoy" name="kundali[0][birthTime]" class="form-control">
                                        <div id="birthTimeErrorBoy" class="error mt-1">Please provide birth time or check 'Don't know birth time'.</div>
                                    </div>

                                    <div class="form-group mb-3 pl-1">
                                        <input type="checkbox" id="dontKnowTimeBoy" class="mr-1">
                                        <label for="dontKnowTimeBoy" class="text-muted font-12 cursor-pointer mb-0">Don't know birth time.</label>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label>Place of Birth <span class="color-red">*</span></label>
                                        <input class="form-control" placeholder="Enter City / Location" id="boyaddress" name="kundali[0][birthPlace]" type="text" autocomplete="off" required>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label>Chart Style <span class="color-red">*</span></label>
                                        <select name="kundali[0][match_type]" class="form-control" required style="cursor: pointer; font-size: 14px;">
                                            <option value="">Select Chart Style</option>
                                            <option value="North" selected>North</option>
                                            <option value="East">East</option>
                                            <option value="South">South</option>
                                        </select>
                                    </div>

                                    <input type="hidden" value="Male" name="kundali[0][gender]">
                                    <input type="hidden" id="boylatitude" name="kundali[0][latitude]">
                                    <input type="hidden" id="boypdftype" name="kundali[0][pdf_type]" value="basic">
                                    <input type="hidden" id="boylongitude" name="kundali[0][longitude]">
                                    <input type="hidden" id="boytimezone" name="kundali[0][timezone]" value="5.5">
                                    <input type="hidden" value="en" name="kundali[0][lang]">
                                    <input type="hidden" value="1" name="kundali[0][forMatch]">
                                    <input type="hidden" value="true" name="is_match">
                                    <input type="hidden" value="0" name="amount">
                                </div>
                            </div>

                            <!-- Girl's Details -->
                            <div class="col-12 col-md-6">
                                <div class="person-details-box">
                                    <h2 class="box-title text-center"><i class="fa-solid fa-venus mr-2"></i>Girl's Details</h2>

                                    <div class="form-group mb-3">
                                        <label>Girl Name <span class="color-red">*</span></label>
                                        <input class="form-control" name="kundali[1][name]" placeholder="Enter Girl's Name" type="text"
                                            value="" pattern="^[a-zA-Z\s]{2,50}$" title="Name should contain only letters." required
                                            oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                    </div>

                                    <div class="form-group mb-3">
                                        <label>Birth Date <span class="color-red">*</span></label>
                                        <input type="date" name="kundali[1][birthDate]" class="form-control" required>
                                    </div>

                                    <div class="form-group mb-2">
                                        <label>Birth Time <span class="color-red">*</span></label>
                                        <input type="time" id="birthTimeGirl" name="kundali[1][birthTime]" class="form-control">
                                        <div id="birthTimeErrorGirl" class="error mt-1">Please provide birth time or check 'Don't know birth time'.</div>
                                    </div>

                                    <div class="form-group mb-3 pl-1">
                                        <input type="checkbox" id="dontKnowTimeGirl" class="mr-1">
                                        <label for="dontKnowTimeGirl" class="text-muted font-12 cursor-pointer mb-0">Don't know birth time.</label>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label>Place of Birth <span class="color-red">*</span></label>
                                        <input class="form-control" id="girladdress" name="kundali[1][birthPlace]" placeholder="Enter City / Location" type="text" autocomplete="off" required>
                                    </div>

                                    <div class="form-group mb-3">
                                        <label>Chart Style <span class="color-red">*</span></label>
                                        <select name="kundali[1][match_type]" class="form-control" required style="cursor: pointer; font-size: 14px;">
                                            <option value="">Select Chart Style</option>
                                            <option value="North" selected>North</option>
                                            <option value="East">East</option>
                                            <option value="South">South</option>
                                        </select>
                                    </div>

                                    <input type="hidden" value="Female" name="kundali[1][gender]">
                                    <input type="hidden" id="girllatitude" name="kundali[1][latitude]">
                                    <input type="hidden" id="girlpdftype" name="kundali[1][pdf_type]" value="basic">
                                    <input type="hidden" id="girllongitude" name="kundali[1][longitude]">
                                    <input type="hidden" id="girltimezone" name="kundali[1][timezone]" value="5.5">
                                    <input type="hidden" value="en" name="kundali[1][lang]">
                                    <input type="hidden" value="1" name="kundali[1][forMatch]">
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button Row -->
                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                @if (authcheck())
                                <button class="btn btn-submit-kundali px-5" id="kundalimatchloaderbtn" type="button" style="display:none;" disabled>
                                    <span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Calculating Compatibility...
                                </button>
                                <button type="submit" id="showKundalimatchbtn" class="btn btn-submit-kundali px-5">
                                    <i class="fa-solid fa-heart-pulse mr-2"></i> Get Match Report
                                </button>
                                @else
                                <button type="submit" disabled class="btn btn-submit-kundali px-5 opacity-75">Login To View Match Report</button>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Info Cards -->
                <div class="info-content-card">
                    <h2 class="font-weight-bold text-center mb-4" style="font-family: 'Playfair Display', serif; color: #0f172a;">How Kundali Milan & Gun Matching Works</h2>
                    <div class="row text-secondary" style="line-height: 1.7; font-size: 0.95rem;">
                        <div class="col-md-6 mb-3">
                            <p><strong>Ashtakoota 36 Guna Milan:</strong> Kundali matching evaluates 8 key celestial factors (Varna, Vashya, Tara, Yoni, Graha Maitri, Gana, Bhakoot, and Nadi) to determine emotional, psychological, and spiritual compatibility.</p>
                            <p><strong>Manglik Dosha Analysis:</strong> Checks Mars positioning in both charts to detect Mangal Dosha and suggest remedial solutions before marriage.</p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <p><strong>Financial & Health Prospects:</strong> Evaluates house positions governing prosperity, family lineage, longevity, and mutual growth.</p>
                            <p><strong>Expert Guidance:</strong> Receive immediate, accurate horoscope matching scores with recommendations from top verified astrologers.</p>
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

    function initializeAutocomplete(inputId, latitudeId, longitudeId) {
        var input = document.getElementById(inputId);
        var latitude = document.getElementById(latitudeId);
        var longitude = document.getElementById(longitudeId);

        if (!input) return;

        if (typeof google === 'object' && typeof google.maps === 'object' && typeof google.maps.places === 'object') {
            try {
                const autocomplete = new google.maps.places.Autocomplete(input);
                autocomplete.addListener('place_changed', function() {
                    var place = autocomplete.getPlace();
                    if (place && place.geometry) {
                        latitude.value = place.geometry.location.lat();
                        longitude.value = place.geometry.location.lng();
                    }
                });
            } catch(e) {}
        }
        setupPhotonFallback(input, latitude, longitude);
    }

    $(document).ready(function() {
        initializeAutocomplete('boyaddress', 'boylatitude', 'boylongitude');
        initializeAutocomplete('girladdress', 'girllatitude', 'girllongitude');
    });
</script>

<script>
$(document).ready(function() {
    function submitMatchForm() {
        $('#showKundalimatchbtn').hide();
        $('#kundalimatchloaderbtn').show();

        @php
            use Symfony\Component\HttpFoundation\Session\Session;
            $session = new Session();
            $token = $session->get('token');
        @endphp
        var formData = $('#kundalimatchForm').serialize();

        $.ajax({
            url: "{{ route('api.addKundali', ['token' => $token]) }}",
            type: 'POST',
            data: formData,
            success: function(response) {
                toastr.success('Form Submitted Successfully');
                $('#showKundalimatchbtn').show();
                $('#kundalimatchloaderbtn').hide();

                var maleKundliId = response.male_kundli_id || (response.recordList && response.recordList[0] && response.recordList[0].id);
                var femaleKundliId = response.female_kundli_id || (response.recordList && response.recordList[1] && response.recordList[1].id);

                if (!maleKundliId || !femaleKundliId) {
                    toastr.error('Kundali records were not created. Please try again.');
                    $('#showKundalimatchbtn').show();
                    $('#kundalimatchloaderbtn').hide();
                    return;
                }

                var url = "{{ route('front.kundaliMatchReport') }}?male_kundli_id=" + maleKundliId + "&female_kundli_id=" + femaleKundliId;
                window.location.href = url;
            },
            error: function(xhr, status, error) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (xhr.status === 401) {
                        toastr.error(response.error || "Unauthorized access. Please log in.");
                    } else {
                        toastr.error(response.message || "An unexpected error occurred.");
                    }
                } catch (e) {
                    toastr.error("An unexpected error occurred. Please try again.");
                }
                $('#showKundalimatchbtn').show();
                $('#kundalimatchloaderbtn').hide();
            }
        });
    }

    $('#showKundalimatchbtn').click(function(e) {
        e.preventDefault();

        var birthTimeInputBoy = document.getElementById("birthTimeBoy");
        var dontKnowTimeRadioBoy = document.getElementById("dontKnowTimeBoy");
        const birthTimeErrorBoy = document.getElementById('birthTimeErrorBoy');

        var birthTimeInputGirl = document.getElementById("birthTimeGirl");
        var dontKnowTimeRadioGirl = document.getElementById("dontKnowTimeGirl");
        const birthTimeErrorGirl = document.getElementById('birthTimeErrorGirl');

        if (!birthTimeInputBoy.value && !dontKnowTimeRadioBoy.checked) {
            birthTimeErrorBoy.style.display = 'block';
            birthTimeInputBoy.style.borderColor = '#ef4444';
            return;
        } else {
            birthTimeErrorBoy.style.display = 'none';
            birthTimeInputBoy.style.borderColor = '';
        }

        if (!birthTimeInputGirl.value && !dontKnowTimeRadioGirl.checked) {
            birthTimeErrorGirl.style.display = 'block';
            birthTimeInputGirl.style.borderColor = '#ef4444';
            return;
        } else {
            birthTimeErrorGirl.style.display = 'none';
            birthTimeInputGirl.style.borderColor = '';
        }

        var form = document.getElementById('kundalimatchForm');
        if (form.checkValidity() === false) {
            form.reportValidity();
            return;
        }

        var boyLat = document.getElementById('boylatitude').value;
        var girlLat = document.getElementById('girllatitude').value;
        var boyAddr = document.getElementById('boyaddress').value;
        var girlAddr = document.getElementById('girladdress').value;

        if (!boyAddr || !girlAddr) {
            toastr.error('Please enter birthplace for both Boy and Girl.');
            return;
        }

        var service = new google.maps.places.PlacesService(document.createElement('div'));

        var ensureBoyGeo = function(next) {
            if (boyLat) {
                next();
            } else {
                service.textSearch({ query: boyAddr }, function(results, status) {
                    if (status === google.maps.places.PlacesServiceStatus.OK && results.length > 0) {
                        document.getElementById('boylatitude').value = results[0].geometry.location.lat();
                        document.getElementById('boylongitude').value = results[0].geometry.location.lng();
                        next();
                    } else {
                        toastr.error("Could not find location coordinates for Boy's Birthplace. Please select from dropdown.");
                    }
                });
            }
        };

        var ensureGirlGeo = function(next) {
            if (girlLat) {
                next();
            } else {
                service.textSearch({ query: girlAddr }, function(results, status) {
                    if (status === google.maps.places.PlacesServiceStatus.OK && results.length > 0) {
                        document.getElementById('girllatitude').value = results[0].geometry.location.lat();
                        document.getElementById('girllongitude').value = results[0].geometry.location.lng();
                        next();
                    } else {
                        toastr.error("Could not find location coordinates for Girl's Birthplace. Please select from dropdown.");
                    }
                });
            }
        };

        ensureBoyGeo(function() {
            ensureGirlGeo(function() {
                submitMatchForm();
            });
        });
    });
});
</script>
@endsection
