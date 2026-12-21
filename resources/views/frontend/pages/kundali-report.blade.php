@extends('frontend.layout.master')
<style>
    .tab-headbox {
        overflow-x: hidden;
    }

    #kundaliTab {
        float: left;
        display: flex;
        flex-wrap: nowrap;
        cursor: pointer;
    }

    #kundaliTab {
        padding: 0 15px;
        border-bottom: 1px solid #c2185b !important;
        width: 100%;
    }

    .nav-tabs {
        margin-bottom: 22px !important;
        border-bottom: none !important;
    }

    .nav {
        display: -ms-flexbox;
        display: flex;
        -ms-flex-wrap: wrap;
        flex-wrap: wrap;
        padding-left: 0;
        margin-bottom: 0;
        list-style: none;
    }

    .nav-tabs .nav-item {
        margin-bottom: -1px;
    }

    #kundaliTab li a.active {
        border-color: #c2185b #c2185b #FFFFFF !important;
        color: #5E5E5E;
    }

    #kundaliTab li a {
        font-weight: 600;
        color: #000000;
        white-space: nowrap;
    }

    .nav-tabs .nav-item.show .nav-link,
    .nav-tabs .nav-link.active {
        color: #495057;
        background-color: #fff;
        border-color: #dee2e6 #dee2e6 #fff;
    }

    .nav-tabs .nav-link {
        border: 1px solid transparent;
        border-top-left-radius: .25rem;
        border-top-right-radius: .25rem;
    }

    .nav-link {
        display: block;
        padding: .5rem 1rem !important;
    }

    .nav-tabs>li>a {
        background: white !important;
        border-bottom: 1px solid #c2185b !important;
    }
</style>
@section('content')

@if(empty($KundaliReport) || !isset($KundaliReport['status']) || $KundaliReport['status']==400 || $KundaliReport['status']==402 || $KundaliReport['status']==404)
<div class="container">
    <div class="row justify-content-center py-3 mt-5 mb-5">
        <h3 class=" mt-3">No Kundali Found</h3>
    </div>
</div>
@else
    <div class="container">
        <div class="row py-3">
            <div class="col-sm-12 mt-4">

                <div class="col-12 mb-4 d-flex justify-content-between align-items-center flex-wrap px-0">
                    <h2 class="cat-heading font-26 font-weight-bold mb-2 mb-md-0">Janam Kundali Report</h2>
                    @if(authcheck())
                        <button type="button" class="btn btn-warning font-weight-bold px-4 py-2 rounded-pill shadow-sm" data-toggle="modal" data-target="#kundaliReportIntakeModal">
                            <i class="fa-solid fa-file-pdf mr-2"></i> Buy & Download Full Kundali PDF
                        </button>
                    @else
                        <a class="btn btn-warning font-weight-bold px-4 py-2 rounded-pill shadow-sm text-dark text-decoration-none" data-toggle="modal" data-target="#loginSignUp">
                            <i class="fa-solid fa-lock mr-2"></i> Login To Buy Full Kundali PDF
                        </a>
                    @endif
                </div>

                <div class="tab-headbox">
                    <ul class="nav nav-tabs" id="kundaliTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <a class="nav-link active" data-toggle="tab" href="#basic">Basic Details</a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-toggle="tab" href="#planetaryposition">Planetary Position</a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-toggle="tab" href="#predictions">Predictions</a>
                        </li>

                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-toggle="tab" href="#shodashvarga">Shodashvarga</a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-toggle="tab" href="#ashtakvarga">Ashtakvarga</a>
                        </li>

                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-toggle="tab" href="#mahadasha">Mahadasha</a>
                        </li>
                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-toggle="tab" href="#yogini">Yogini Dasha</a>
                        </li>

                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-toggle="tab" href="#dosha">Dosha</a>
                        </li>

                        <li class="nav-item" role="presentation">
                            <a class="nav-link" data-toggle="tab" href="#report">Report</a>
                        </li>

                    </ul>
                </div>
                <div class="tab-content" id="kundaliTabContent">
                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4 active show" id="basic" role="tabpanel"
                        aria-labelledby="home-tab">
                        <div class="row">
                            <div class="col-12 col-md-6">
                                <div class="table-theme overflow-visible mb-3 shadow-pink rounded-10-top">
                                    <div
                                        class="bg-pink color-red text-center font-weight-semi-bold py-1 px-3 rounded-10-top">
                                        Birth Details
                                    </div>
                                    <table class="table table-bordered border-pink font-14 mb-1 w-100">
                                        <tbody>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Name
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['recordList']['name'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Birth Date
                                                </td>
                                                <td>
                                                    {{ date("d-m-Y" ,strtotime($KundaliReport['recordList']['birthDate'])) }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Birth Time
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['recordList']['birthTime'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Birth Place
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['recordList']['birthPlace'] }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Latitude
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['recordList']['latitude'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Longitude
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['recordList']['longitude'] }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Timezone
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['recordList']['timezone'] }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Rasi
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['rasi'] }}
                                                </td>
                                            </tr>


                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Pdf Link
                                                </td>
                                                <td>
                                                    @if (isset($KundaliReport['recordList']['pdf_type']) && $KundaliReport['recordList']['pdf_type'] != 'basic')
                                                        <a class="text-black"
                                                            href="{{ $KundaliReport['recordList']['pdf_link'] }}">
                                                            <i class="fa-solid fa-file-pdf"></i> Pdf
                                                        </a>
                                                        <span class="text-danger mt-2"> &nbsp;(note : pdf generation will take some time so wait for it.)</span>
                                                    @else
                                                        No PDF found
                                                    @endif
                                                </td>

                                            </tr>

                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="col-12 col-md-6">
                                <div class="table-theme overflow-visible mb-3 shadow-pink rounded-10-top">
                                    <div
                                        class="bg-pink color-red text-center font-weight-semi-bold py-1 px-3 rounded-10-top">
                                        Panchang Details
                                    </div>
                                    <table class="table table-bordered border-pink font-14 mb-1 w-100">
                                        <tbody>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Tithi
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['tithi'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Yoga
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['yoga'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Karana
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['karana'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Sun Rise
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['sunrise_at_birth'] }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Sun Set
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['sunset_at_birth'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Ayanamsa
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['ayanamsa_name'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Hora
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['hora_lord'] }}
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Day Lord
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['day_lord'] }}
                                                </td>
                                            </tr>

                                            <tr>
                                                <td class="font-weight-semi-bold">
                                                    Day of Birth
                                                </td>
                                                <td>
                                                    {{ $KundaliReport['planet']['response']['panchang']['day_of_birth'] }}
                                                </td>
                                            </tr>



                                        </tbody>
                                    </table>
                                </div>
                            </div>

                        </div>
                    </div>
                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4" id="planetaryposition" role="tabpanel"
                        aria-labelledby="contact-tab">
                        <div class="row">
                            <div class="col-12">
                                <div class="table-responsive table-theme shadow-pink">
                                    <table class="table table-bordered border-pink font-14 mb-0">
                                        <thead class="matchV_thead bg-pink color-red">
                                            <tr>
                                                <th class="cellhead">Planet</th>
                                                <th class="cellhead">C</th>
                                                <th class="cellhead">R</th>
                                                <th class="cellhead">Rashi</th>
                                                <th class="cellhead">Local Degree</th>
                                                <th class="cellhead">Global Degree</th>
                                                <th class="cellhead">Nakshatra</th>
                                                <th class="cellhead">Pada</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @php
                                                // Ensure $KundaliReport['planet']['response'] is an array
                                                $response = $KundaliReport['planet']['response'] ?? [];

                                                // Filter numerical keys (0 to 9)
                                                $filteredData = array_filter(
                                                    $response,
                                                    function ($key) {
                                                        return is_int($key);
                                                    },
                                                    ARRAY_FILTER_USE_KEY,
                                                );
                                            @endphp

                                            @foreach ($filteredData as $planetdata)
                                                <tr>
                                                    <td>{{ $planetdata['full_name'] ?? 'N/A' }}</td>
                                                    <td>{{ isset($planetdata['is_combust']) && $planetdata['is_combust'] ? 'C' : '' }}
                                                    </td>
                                                    <td>{{ isset($planetdata['retro']) && $planetdata['retro'] ? 'R' : '' }}
                                                    </td>
                                                    <td>{{ $planetdata['zodiac'] ?? 'N/A' }}</td>
                                                    <td>{{ $planetdata['local_degree'] ?? 'N/A' }}</td>
                                                    <td>{{ $planetdata['global_degree'] ?? 'N/A' }}</td>
                                                    <td>{{ $planetdata['nakshatra'] ?? 'N/A' }}</td>
                                                    <td>{{ $planetdata['nakshatra_pada'] ?? 'N/A' }}</td>
                                                </tr>
                                            @endforeach

                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4" id="shodashvarga" role="tabpanel"
                        aria-labelledby="contact-tab">
                        <h2>Horoscope Chart</h2>
                        <div class="row">

                            @php
                                $chartNames = [
                                    'D1' => 'Rasi',
                                    'D2' => 'Hora',
                                    'D3' => 'Drekkana',
                                    'D4' => 'Chaturthamsa',
                                    'D5' => 'Panchamamsa',
                                    'D6' => 'Shastamsa',
                                    'D7' => 'Saptamsa',
                                    'D8' => 'Astamsa',
                                    'D9' => 'Navamsa',
                                    'D10' => 'Dasamsa',
                                    'D11' => 'Rudramsa',
                                    'D12' => 'Dwadasamsa',
                                    'D16' => 'Shodasamsa',
                                    'D20' => 'Vimsamsa',
                                    'D24' => 'Siddhamsa',
                                    'D27' => 'Nakshatramsa',
                                    'D30' => 'Trimsamsa',
                                    'D40' => 'Khavedamsa',
                                    'D45' => 'Akshavedamsa',
                                    'D60' => 'Shastyamsa',
                                    'chalit' => 'Chalit',
                                    'sun' => 'Sun',
                                    'moon' => 'Moon',
                                    'kp_chalit' => 'Kp Chalit',
                                ];
                            @endphp
                            @foreach ($KundaliReport['charts'] as $key => $chart)
                                <div class="col-md-4 mt-3">
                                    <p class="font-16 mb-1"> <strong>{{ $chartNames[$key] ?? $key }}</strong></p>
                                    {!! $chart !!}
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4" id="ashtakvarga" role="tabpanel"
                        aria-labelledby="contact-tab">


                        <div class="ds-head-populararticle bg-white">
                            <div class="container">
                                <div class="row">
                                    <div class="col-12">

                                        <div class="row">
                                            <div class="col-12">
                                                <h2 class="font-24">Ashtakvarga</h2>
                                            </div>
                                            <div class="col-12">
                                                <div class="table-users table-theme shadow-pink mb-3">
                                                    <table class="table table-bordered border-pink font-14 mb-0"
                                                        cellpadding="0" cellspacing="0" border="0">
                                                        <thead class="font-13">
                                                            <tr class="bg-pink color-red font-weight-normal">
                                                                <th class="cellhead">&nbsp;</th>
                                                                <th>Ar</th>
                                                                <th>Ta</th>
                                                                <th>Ge</th>
                                                                <th>Ca</th>
                                                                <th>Le</th>
                                                                <th>Vi</th>
                                                                <th>Li</th>
                                                                <th>Sc</th>
                                                                <th>Sa</th>
                                                                <th>Ca</th>
                                                                <th>Aq</th>
                                                                <th>Pi</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($KundaliReport['ashtakvarga']['response']['ashtakvarga_order'] as $index => $name)
                                                                @if ($name !== 'Ascendant')
                                                                    <tr>
                                                                        <td>{{ $name }}</td>
                                                                        @foreach ($KundaliReport['ashtakvarga']['response']['ashtakvarga_points'][$index] as $points)
                                                                            <td>{{ $points }}</td>
                                                                        @endforeach
                                                                    </tr>
                                                                @endif
                                                            @endforeach
                                                            <tr>
                                                                <td>Total</td>
                                                                @foreach ($KundaliReport['ashtakvarga']['response']['ashtakvarga_total'] as $total)
                                                                    <td>{{ $total }}</td>
                                                                @endforeach
                                                            </tr>
                                                        </tbody>

                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-12">
                                                <h2 class="font-24">Binnashtakvarga</h2>
                                            </div>
                                            <div class="col-12">
                                                <div class="table-users table-theme shadow-pink mb-3">
                                                    <table class="table table-bordered border-pink font-14 mb-0"
                                                        cellpadding="0" cellspacing="0" border="0">
                                                        <thead class="font-13">
                                                            <tr class="bg-pink color-red font-weight-normal">

                                                                @foreach ($KundaliReport['binnashtakvarga']['response'] as $name => $points)
                                                                    <th>{{ $name }}</th>
                                                                @endforeach
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @for ($i = 0; $i < 12; $i++)
                                                                <tr>
                                                                    @foreach ($KundaliReport['binnashtakvarga']['response'] as $points)
                                                                        <td>{{ $points[$i] }}</td>
                                                                    @endforeach
                                                                </tr>
                                                            @endfor
                                                        </tbody>


                                                    </table>
                                                </div>
                                            </div>
                                        </div>


                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4" id="predictions" role="tabpanel"
                        aria-labelledby="contact-tab">
                        <div class="row">
                            <div class="col-12">
                                <h2 class="font-24">Predictions</h2>
                            </div>
                            <div class="col-12">
                                <div class="panel-group my-1" id="accordion">

                                    @php
                                        $ordinalWords = [
                                            1 => 'First',
                                            2 => 'Second',
                                            3 => 'Third',
                                            4 => 'Fourth',
                                            5 => 'Fifth',
                                            6 => 'Sixth',
                                            7 => 'Seventh',
                                            8 => 'Eighth',
                                            9 => 'Ninth',
                                            10 => 'Tenth',
                                            11 => 'Eleventh',
                                            12 => 'Twelth',
                                        ];
                                    @endphp

                                    @foreach ($KundaliReport['personal']['response'] as $index => $prediction)
                                        @php
                                            $houseNumber = $index + 1; // Adjust for 1-based index
                                            $houseWord = $ordinalWords[$houseNumber] ?? $houseNumber; // Fallback to number if not in array
                                        @endphp

                                        <div class="panel panel-default mb-3">
                                            <div class="panel-heading">
                                                <h3 class="panel-title mb-0">
                                                    <a class="accordion-toggle font-weight-semi d-block py-2 colorblack font-16"
                                                        data-toggle="collapse" data-parent="#accordion"
                                                        href="#accAbount_{{ $index }}">
                                                        {{ $houseWord }} House
                                                    </a>
                                                </h3>
                                            </div>
                                            <div id="accAbount_{{ $index }}"
                                                class="panel-collapse collapse {{ $index === 0 ? 'show' : '' }}"
                                                data-parent="#accordion">
                                                <div class="panel-body px-0 px-md-3 py-4 border-top">
                                                    <p>{{ $prediction['personalised_prediction'] }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach


                                </div>
                            </div>
                        </div>
                    </div>



                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4" id="mahadasha" role="tabpanel"
                        aria-labelledby="contact-tab">
                        <div class="row">
                            <div class="col-12">
                                <h2 class="font-24">Mahadasha</h2>
                            </div>
                            <div class="col-12">
                                <div class="table-users table-theme shadow-pink mb-3">
                                    <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0"
                                        cellspacing="0" border="0">
                                        <thead class="font-13">
                                            <tr class="bg-pink color-red font-weight-normal">
                                                <th class="cellhead">MahaDasha</th>
                                                <th class="cellhead">MahaDasha Order</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($KundaliReport['mahaDasha']['response']['mahadasha'] as $index => $mahadasha)
                                                <tr>
                                                    <td>{{ $mahadasha }}</td>
                                                    <td>{{ $KundaliReport['mahaDasha']['response']['mahadasha_order'][$index] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Mahadasha Predictions -->
                            <div class="col-12">
                                <h3 class="font-20 mb-2">Mahadasha Predictions</h3>
                            </div>
                            <div class="col-12">
                                @foreach ($KundaliReport['mahaDashaPrediction']['response']['dashas'] as $prediction)
                                    <div class="prediction-block mb-4">
                                        <h4 class="font-18">{{ $prediction['dasha'] }}
                                            ({{ $prediction['dasha_start_year'] }} - {{ $prediction['dasha_end_year'] }})
                                        </h4>
                                        <p class="font-14"><strong>Prediction:</strong> {{ $prediction['prediction'] }}
                                        </p>
                                        <p class="font-14"><strong>Planet in Zodiac:</strong>
                                            {{ $prediction['planet_in_zodiac'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                    </div>


                    <!--Yogini Dasha-->

                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4" id="yogini" role="tabpanel"
                        aria-labelledby="contact-tab">
                        <div class="row">
                            <div class="col-12">
                            </div>
                            <div class="col-12">
                                <div class="table-users table-theme shadow-pink mb-3">
                                    <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0"
                                        cellspacing="0" border="0">
                                        <thead class="font-13">
                                            <tr class="bg-pink color-red font-weight-normal">
                                                <th class="cellhead">Dasha</th>
                                                <th class="cellhead">Dasha Lord</th>
                                                <th class="cellhead">End Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($KundaliReport['yoginiDashaMain']['response']['dasha_list'] as $index => $dasha)
                                                <tr>
                                                    <td>{{ $dasha }}</td>
                                                    <td>{{ $KundaliReport['yoginiDashaMain']['response']['dasha_lord_list'][$index] }}
                                                    </td>
                                                    <td>{{ $KundaliReport['yoginiDashaMain']['response']['dasha_end_dates'][$index] }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!--Dosha-->

                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4" id="dosha" role="tabpanel"
                        aria-labelledby="contact-tab">
                        <div class="row">
                            <div class="col-12">
                                <h2 class="font-24">Doshas</h2>
                            </div>

                            <!-- Mangal Dosh Table -->
                            <div class="col-12 mb-3">
                                <div class="table-users table-theme shadow-pink">
                                    <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0"
                                        cellspacing="0" border="0">
                                        <thead class="font-13">
                                            <tr class="bg-pink color-red font-weight-normal">
                                                <th class="cellhead" colspan="2">Mangal Dosh</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="2">
                                                    <p>{{ $KundaliReport['mangalDosh']['response']['bot_response'] }}</p>
                                                    <div class="dosha-factors">
                                                        @foreach ($KundaliReport['mangalDosh']['response']['factors'] as $factor)
                                                            <p>{{ $factor }}</p>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Kaal Sarp Dosh Table -->
                            <div class="col-12 mb-3">
                                <div class="table-users table-theme shadow-pink">
                                    <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0"
                                        cellspacing="0" border="0">
                                        <thead class="font-13">
                                            <tr class="bg-pink color-red font-weight-normal">
                                                <th class="cellhead" colspan="2">Kaal Sarp Dosh</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="2">
                                                    <p>{{ $KundaliReport['kaalsarpDosh']['response']['bot_response'] }}</p>
                                                    @if (!empty($KundaliReport['kaalsarpDosh']['response']['remedies']))
                                                        <h5 class="font-16">Remedies</h5>
                                                        <div class="dosha-remedies">
                                                            @foreach ($KundaliReport['kaalsarpDosh']['response']['remedies'] as $remedy)
                                                                <p>{{ $remedy }}</p>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Manglik Dosh Table -->
                            <div class="col-12 mb-3">
                                <div class="table-users table-theme shadow-pink">
                                    <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0"
                                        cellspacing="0" border="0">
                                        <thead class="font-13">
                                            <tr class="bg-pink color-red font-weight-normal">
                                                <th class="cellhead" colspan="2">Manglik Dosh</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="2">
                                                    <p>{{ $KundaliReport['manglikDosh']['response']['bot_response'] }}</p>
                                                    <div class="dosha-aspects">
                                                        @foreach ($KundaliReport['manglikDosh']['response']['aspects'] as $aspect)
                                                            <p>{{ $aspect }}</p>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Pitra Dosh Table -->
                            <div class="col-12 mb-3">
                                <div class="table-users table-theme shadow-pink">
                                    <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0"
                                        cellspacing="0" border="0">
                                        <thead class="font-13">
                                            <tr class="bg-pink color-red font-weight-normal">
                                                <th class="cellhead" colspan="2">Pitra Dosh</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="2">
                                                    <p>{{ $KundaliReport['pitraDosh']['response']['bot_response'] }}</p>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Papasamaya Dosh Table -->
                            <div class="col-12 mb-3">
                                <div class="table-users table-theme shadow-pink">
                                    <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0"
                                        cellspacing="0" border="0">
                                        <thead class="font-13">
                                            <tr class="bg-pink color-red font-weight-normal">
                                                <th class="cellhead" colspan="2">Papasamaya Dosh</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="2">
                                                    <table class="table table-bordered border-pink font-14 mb-0"
                                                        cellpadding="0" cellspacing="0" border="0">
                                                        <thead class="font-13">
                                                            <tr class="bg-pink color-red font-weight-normal">
                                                                <th class="cellhead">Planet</th>
                                                                <th class="cellhead">Papa Score</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr>
                                                                <td>Rahu</td>
                                                                <td>{{ $KundaliReport['papasamayaDosh']['response']['rahu_papa'] }}
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td>Sun</td>
                                                                <td>{{ $KundaliReport['papasamayaDosh']['response']['sun_papa'] }}
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td>Saturn</td>
                                                                <td>{{ $KundaliReport['papasamayaDosh']['response']['saturn_papa'] }}
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td>Mars</td>
                                                                <td>{{ $KundaliReport['papasamayaDosh']['response']['mars_papa'] }}
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>


                    <!--Report-->

                    <div class="tab-pane fade shadow-pink rounded-10 font-14 p-4" id="report" role="tabpanel"
                        aria-labelledby="contact-tab">

                        @php
                        $reportProducts = [
                            [
                                'id' => 'kundli_1yr',
                                'title' => '1 Year Kundli',
                                'price' => '1450',
                                'image' => asset('public/frontend/images/kundli-reports/kundli_1yr.svg')
                            ],
                            [
                                'id' => 'kundli_5yr',
                                'title' => '5-year Kundli Report',
                                'price' => '5100',
                                'image' => asset('public/frontend/images/kundli-reports/kundli_5yr.svg')
                            ],
                            [
                                'id' => 'kundli_lifetime',
                                'title' => 'Lifetime Personalized Kundli (Nakshatra-Based...)',
                                'price' => '9999',
                                'image' => asset('public/frontend/images/kundli-reports/kundli_lifetime.svg')
                            ],
                            [
                                'id' => 'kundli_milan',
                                'title' => 'Kundli Milan Report',
                                'price' => '399',
                                'image' => asset('public/frontend/images/kundli-reports/kundli_milan.svg')
                            ],
                            [
                                'id' => 'vastu_remedy',
                                'title' => 'Vastu remedy',
                                'price' => '50',
                                'image' => asset('public/frontend/images/kundli-reports/remedies_book.svg')
                            ]
                        ];
                        @endphp

                        <!-- Dynamic Premium PDF Report Products Grid matching Image 2 -->
                        <div class="mb-5 p-3 rounded-15" style="background-color: #FFFDF0; border: 1.5px solid #F7E580;">
                            <div class="d-flex justify-content-between align-items-center mb-3 px-2">
                                <h3 class="font-20 font-weight-bold text-dark mb-0">
                                    <i class="fa-solid fa-file-pdf text-warning mr-2"></i> Premium Astrology & Kundli PDF Reports
                                </h3>
                                <span class="badge badge-warning px-3 py-2 text-dark font-weight-bold" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important; color: #000000 !important; font-weight: 800 !important;">
                                    {{ count($reportProducts) }} Reports Available
                                </span>
                            </div>

                            <div class="row" id="kundaliReportGrid">
                                @foreach($reportProducts as $prod)
                                    <div class="col-lg-3 col-md-6 col-sm-6 mb-4">
                                        <div class="card h-100 border-0 shadow-sm text-center p-3" style="border-radius: 20px; background: #ffffff; border: 1px solid #F7E580 !important; transition: transform 0.25s ease, box-shadow 0.25s ease;">
                                            <div class="py-2">
                                                <img src="{{ $prod['image'] }}" alt="{{ $prod['title'] }}" style="height: 125px; width: auto; object-fit: contain; filter: drop-shadow(0 6px 10px rgba(0,0,0,0.12));">
                                            </div>
                                            <div class="font-weight-bold text-dark font-14 my-2 text-truncate" title="{{ $prod['title'] }}">
                                                {{ $prod['title'] }}
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mt-auto pt-2">
                                                <span class="font-weight-bold font-15 text-dark">₹ {{ $prod['price'] }}/-</span>
                                                <div id="reportBtnArea-{{ $prod['id'] }}">
                                                    <button class="btn btn-warning font-weight-bold rounded-pill px-3 py-1 font-13" onclick="openReportPaymentModal('{{ $prod['id'] }}', '{{ addslashes($prod['title']) }}', '{{ $prod['price'] }}')" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; border: none;">
                                                        Buy
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="row">
                            <!-- Ascendant Report -->
                            <div class="col-12">
                                <h2 class="font-24">Ascendant Report</h2>
                                <div class="table-users table-theme shadow-pink mb-3">
                                    <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0"
                                        cellspacing="0" border="0">
                                        <thead class="font-13">
                                            <tr class="bg-pink color-red font-weight-normal">
                                                <th class="cellhead">Aspect</th>
                                                <th class="cellhead">Details</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($KundaliReport['ascendantReport']['response'] as $ascendant)
                                                <tr>
                                                    <td><strong>Ascendant</strong></td>
                                                    <td>{{ $ascendant['ascendant'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Ascendant Lord</strong></td>
                                                    <td>{{ $ascendant['ascendant_lord'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Ascendant Lord Location</strong></td>
                                                    <td>{{ $ascendant['ascendant_lord_location'] }}
                                                        ({{ $ascendant['ascendant_lord_house_location'] }}th house)
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>General Prediction</strong></td>
                                                    <td>{{ $ascendant['general_prediction'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Personalized Prediction</strong></td>
                                                    <td>{{ $ascendant['personalised_prediction'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Verbal Location</strong></td>
                                                    <td>{{ $ascendant['verbal_location'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Ascendant Lord Strength</strong></td>
                                                    <td>{{ $ascendant['ascendant_lord_strength'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Symbol</strong></td>
                                                    <td>{{ $ascendant['symbol'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Zodiac Characteristics</strong></td>
                                                    <td>{{ $ascendant['zodiac_characteristics'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Lucky Gem</strong></td>
                                                    <td>{{ $ascendant['lucky_gem'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Day for Fasting</strong></td>
                                                    <td>{{ $ascendant['day_for_fasting'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Gayatri Mantra</strong></td>
                                                    <td>{{ $ascendant['gayatri_mantra'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Flagship Qualities</strong></td>
                                                    <td>{{ $ascendant['flagship_qualities'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Spirituality Advice</strong></td>
                                                    <td>{{ $ascendant['spirituality_advice'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Good Qualities</strong></td>
                                                    <td>{{ $ascendant['good_qualities'] }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Bad Qualities</strong></td>
                                                    <td>{{ $ascendant['bad_qualities'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <!-- Planet Report -->
                            <div class="col-12">
                                <h2 class="font-24">Planet Report</h2>
                                @foreach ($KundaliReport['planetReport'] as $planet => $data)
                                    @if ($data['status'] === 200)
                                        @foreach ($data['response'] as $planetDetails)
                                            <div class="table-users table-theme shadow-pink mb-3">
                                                <table class="table table-bordered border-pink font-14 mb-0"
                                                    cellpadding="0" cellspacing="0" border="0">
                                                    <thead class="font-13">
                                                        <tr class="bg-pink color-red font-weight-normal">
                                                            <th class="cellhead">{{ $planet }} Report</th>
                                                            <th class="cellhead">Details</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td><strong>Planet Location</strong></td>
                                                            <td>{{ $planetDetails['planet_location'] }}
                                                                ({{ $planetDetails['planet_native_location'] }}th house)
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Planet Zodiac</strong></td>
                                                            <td>{{ $planetDetails['planet_zodiac'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Zodiac Lord</strong></td>
                                                            <td>{{ $planetDetails['zodiac_lord'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Zodiac Lord Location</strong></td>
                                                            <td>{{ $planetDetails['zodiac_lord_location'] }}
                                                                ({{ $planetDetails['zodiac_lord_house_location'] }}th
                                                                house)</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>General Prediction</strong></td>
                                                            <td>{{ $planetDetails['general_prediction'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Planet Definitions</strong></td>
                                                            <td>{{ $planetDetails['planet_definitions'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Gayatri Mantra</strong></td>
                                                            <td>{{ $planetDetails['gayatri_mantra'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Qualities Long</strong></td>
                                                            <td>{{ $planetDetails['qualities_long'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Qualities Short</strong></td>
                                                            <td>{{ $planetDetails['qualities_short'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Affliction</strong></td>
                                                            <td>{{ $planetDetails['affliction'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Personalized Prediction</strong></td>
                                                            <td>{{ $planetDetails['personalised_prediction'] ?? '' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Verbal Location</strong></td>
                                                            <td>{{ $planetDetails['verbal_location'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Planet Zodiac Prediction</strong></td>
                                                            <td>{{ $planetDetails['planet_zodiac_prediction'] }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Character Keywords Positive</strong></td>
                                                            <td>{{ implode(', ', $planetDetails['character_keywords_positive']) }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td><strong>Character Keywords Negative</strong></td>
                                                            <td>{{ implode(', ', $planetDetails['character_keywords_negative']) }}
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endforeach
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
    @endsection
    @section('scripts')
        <script>
            const tabHeadbox = document.querySelector('.tab-headbox');
            let isDown = false,
                startX, scrollLeft;

            tabHeadbox.addEventListener('mousedown', (e) => {
                isDown = true;
                startX = e.pageX - tabHeadbox.offsetLeft;
                scrollLeft = tabHeadbox.scrollLeft;
            });

            tabHeadbox.addEventListener('mouseleave mouseup', () => isDown = false);

            tabHeadbox.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                tabHeadbox.scrollLeft = scrollLeft - (e.pageX - tabHeadbox.offsetLeft - startX) * 2;
            });

            tabHeadbox.addEventListener('wheel', (e) => {
                e.preventDefault();
                tabHeadbox.scrollLeft += e.deltaY;
            });
        </script>

        <!-- Kundali Report Intake Form Modal -->
        <div class="modal fade" id="kundaliReportIntakeModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                    <div class="modal-header bg-warning text-dark py-3">
                        <h5 class="modal-title font-weight-bold mb-0">
                            <i class="fa-solid fa-file-invoice mr-2"></i> Report Intake Form - Janam Kundali PDF
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="kundaliReportIntakeForm">
                        <div class="modal-body p-4">
                            <input type="hidden" name="kundali_id" value="{{ $KundaliReport['recordList']['id'] ?? '' }}">
                            
                            <div class="form-group mb-3">
                                <label class="font-weight-bold">Name</label>
                                <input type="text" class="form-control" value="{{ $KundaliReport['recordList']['name'] ?? '' }}" readonly>
                            </div>

                            <div class="form-group mb-3">
                                <label class="font-weight-bold">Report Language <span class="text-danger">*</span></label>
                                <select name="lang" class="form-control" required>
                                    <option value="en" selected>English</option>
                                    <option value="hi">Hindi</option>
                                </select>
                            </div>

                            <div class="form-group mb-3">
                                <label class="font-weight-bold">Report Package / Type <span class="text-danger">*</span></label>
                                <select name="pdf_type" id="kundaliPdfType" class="form-control" required>
                                    <option value="small" data-price="51">Small Kundali PDF (Around 10 Pages)</option>
                                    <option value="medium" data-price="51" selected>Medium Kundali PDF (Around 30 Pages)</option>
                                    <option value="large" data-price="51">Large Kundali PDF (Around 60 Pages)</option>
                                </select>
                            </div>

                            <input type="hidden" name="amount" id="kundaliReportAmount" value="51">

                            <div class="alert alert-warning p-2 font-13 rounded-10 text-center mb-0">
                                <i class="fa-solid fa-wallet mr-1"></i> Report cost will be deducted from your wallet upon confirmation.
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-3">
                            <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal">Cancel</button>
                            <button type="submit" id="submitKundaliReportBtn" class="btn btn-warning font-weight-bold rounded-pill px-4">
                                <i class="fa-solid fa-credit-card mr-1"></i> Proceed To Pay ₹51
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Kundali PDF Viewer Modal -->
        <div class="modal fade" id="kundaliPdfViewerModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden; height: 90vh;">
                    <div class="modal-header bg-warning text-dark py-3">
                        <h5 class="modal-title font-weight-bold mb-0">
                            <i class="fa-solid fa-file-pdf mr-2"></i> Janam Kundali PDF Report
                        </h5>
                        <div>
                            <a id="downloadKundaliPdfBtn" href="#" target="_blank" download class="btn btn-dark btn-sm font-weight-bold rounded-pill mr-2">
                                <i class="fa-solid fa-download mr-1"></i> Download PDF
                            </a>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    </div>
                    <div class="modal-body p-0" style="height: calc(90vh - 60px);">
                        <iframe id="kundaliPdfFrame" src="" style="width: 100%; height: 100%; border: none;"></iframe>
                    </div>
                </div>
            </div>
        </div>

        <script>
        $(document).ready(function() {
            $('#kundaliPdfType').change(function() {
                var price = 51;
                $('#kundaliReportAmount').val(price);
            });

            $('#kundaliReportIntakeForm').submit(function(e) {
                e.preventDefault();
                var formData = $(this).serialize();
                $('#submitKundaliReportBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Processing Payment...');

                $.ajax({
                    url: "{{ route('front.buySingleKundaliPdf') }}",
                    type: "POST",
                    data: formData,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        $('#submitKundaliReportBtn').prop('disabled', false).html('<i class="fa-solid fa-credit-card mr-1"></i> Proceed To Pay ₹51');
                        if (response.status === 200) {
                            $('#kundaliReportIntakeModal').modal('hide');
                            toastr.success(response.message || 'Report purchased successfully!');
                            
                            $('#kundaliPdfFrame').attr('src', response.pdf_url);
                            $('#downloadKundaliPdfBtn').attr('href', response.pdf_url);
                            $('#kundaliPdfViewerModal').modal('show');
                            document.getElementById('downloadKundaliPdfBtn').click();
                        } else {
                            toastr.error(response.message || 'Payment failed.');
                        }
                    },
                    error: function(xhr) {
                        $('#submitKundaliReportBtn').prop('disabled', false).html('<i class="fa-solid fa-credit-card mr-1"></i> Proceed To Pay ₹51');
                        var res = xhr.responseJSON;
                        if (res && res.message) {
                            toastr.error(res.message);
                        } else {
                            toastr.error('Failed to process payment. Please try again.');
                        }
                    }
                });
            });
{{-- Payment / Intake Modal --}}
<div class="modal fade" id="reportPaymentModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content" style="border-radius: 24px; background-color: #FFFDF0; border: 2px solid #F7E580; overflow: hidden;">
            <div class="modal-header align-items-center" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; padding: 14px 20px;">
                <h5 class="modal-title font-weight-bold" style="color:#000; font-size: 1.1rem;"><i class="fa-solid fa-credit-card mr-2"></i> Purchase Product</h5>
                <button type="button" class="close text-dark opacity-100" data-dismiss="modal" aria-label="Close" style="background: #e69100; border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; opacity: 1;">
                    <span aria-hidden="true" style="font-size: 1.2rem; color:#000;">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <form id="reportPaymentForm">
                    @csrf
                    <input type="hidden" id="payProdId" name="product_id" value="">
                    <input type="hidden" id="payReportTitle" name="title" value="">
                    <input type="hidden" id="payAmount" name="amount" value="">

                    <div class="alert mb-3 py-2 px-3 font-14 rounded-pill text-center" style="background:#fff0f3; border:1.5px solid #ffccd5; color:#d90429;">
                        <strong>Product:</strong> <span id="modalProdTitle">Product Title</span> — <strong>₹ <span id="modalAmountLabel">0</span>/-</strong>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-13 text-dark mb-1">Full Name</label>
                        <input type="text" class="form-control rounded-pill px-3" name="name" style="border: 1.5px solid #F7E580; background:#ffffff; height: 46px; font-weight:600;" placeholder="Enter Full Name" required value="{{ authcheck() ? (authcheck()['name'] ?? '') : '' }}">
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-13 text-dark mb-1">Birth Date</label>
                        <input type="date" class="form-control rounded-pill px-3" name="birthDate" style="border: 1.5px solid #F7E580; background:#ffffff; height: 46px; font-weight:600;" required>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-13 text-dark mb-1">Birth Time</label>
                        <input type="time" class="form-control rounded-pill px-3" name="birthTime" style="border: 1.5px solid #F7E580; background:#ffffff; height: 46px; font-weight:600;" required>
                    </div>

                    <div class="form-group mb-4">
                        <label class="font-weight-bold font-13 text-dark mb-1">Birth Place</label>
                        <input type="text" class="form-control rounded-pill px-3" name="birthPlace" style="border: 1.5px solid #F7E580; background:#ffffff; height: 46px; font-weight:600;" placeholder="City, Country" required>
                    </div>

                    <button type="submit" class="btn font-weight-bold w-100 py-3 rounded-pill shadow-sm" id="paySubmitBtn" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color: #000000; border:none; font-size: 1.05rem;">
                        <i class="fa-solid fa-lock mr-1"></i> Proceed & Pay ₹<span id="btnPayAmount">0</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- PDF Preview Modal --}}
<div class="modal fade" id="pdfPreviewModal" tabindex="-1" role="dialog" aria-labelledby="pdfModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" style="max-width: 850px;">
        <div class="modal-content" style="border-radius: 24px; border: 1.5px solid #ffccd5;">
            <div class="modal-header align-items-center" style="background: linear-gradient(90deg, #d90429 0%, #b7041f 100%); color: #ffffff; border-radius: 22px 22px 0 0;">
                <h5 class="modal-title font-weight-bold" id="pdfModalTitle" style="color:#fff;"><i class="fa-solid fa-file-pdf mr-2"></i> PDF Report Viewer</h5>
                <button type="button" class="close text-white opacity-100" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true" style="font-size: 1.5rem; color:#fff;">&times;</span>
                </button>
            </div>
            <div class="modal-body p-0" style="background:#f8fafc; min-height: 440px;">
                <div class="p-4 text-center">
                    <div class="py-5">
                        <i class="fa-solid fa-file-pdf text-danger mb-3" style="font-size: 4rem;"></i>
                        <h4 class="font-weight-bold text-dark mb-2" id="pdfModalReportName">Kundli Birth Chart PDF Report</h4>
                        <p class="text-muted font-14 max-w-500 mx-auto">This PDF document contains complete astrological calculations, planetary positions, and expert recommendations.</p>
                        <div class="mt-4">
                            <a id="modalDownloadBtn" href="{{ route('front.getMyReport') }}" class="btn btn-danger font-weight-bold rounded-pill px-4 py-2 font-15" style="background: linear-gradient(90deg, #d90429 0%, #b7041f 100%); border:none;">
                                <i class="fa-solid fa-folder-open mr-1"></i> View in My Reports
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function openReportPaymentModal(prodId, title, price) {
        @if(!authcheck())
            $('#loginSignUp').modal('show');
            return;
        @endif

        $('#payProdId').val(prodId);
        $('#payReportTitle').val(title);
        $('#payAmount').val(price);

        $('#modalProdTitle').text(title);
        $('#modalAmountLabel').text(price);
        $('#btnPayAmount').text(price);

        $('#reportPaymentModal').modal('show');
    }

    function openPdfPreview(title) {
        $('#pdfModalReportName').text(title);
        $('#pdfPreviewModal').modal('show');
    }

    function convertBuyToViewPdf(prodId, title) {
        const btnArea = document.getElementById('reportBtnArea-' + prodId);
        if (btnArea) {
            btnArea.innerHTML = `
                <button class="btn btn-success font-weight-bold rounded-pill px-3 py-1 font-13" onclick="openPdfPreview('${addslashes(title)}')" style="background: linear-gradient(90deg, #2e7d32 0%, #4caf50 100%); border:none;">
                    <i class="fa-solid fa-eye mr-1"></i> View PDF
                </button>
            `;
        }
    }

    function savePurchasedReportToHistory(prodId, title, price) {
        const now = new Date();
        const dateStr = now.toLocaleDateString('en-GB') + ' ' + now.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        const newRecord = {
            id: prodId,
            title: title,
            price: price,
            date: dateStr
        };

        let history = JSON.parse(localStorage.getItem('user_purchased_reports') || '[]');
        history = history.filter(item => item.id !== prodId);
        history.unshift(newRecord);
        localStorage.setItem('user_purchased_reports', JSON.stringify(history));
    }

    function checkPurchasedReportProducts() {
        const urlParams = new URLSearchParams(window.location.search);
        const paymentStatus = urlParams.get('payment') || urlParams.get('status') || urlParams.get('paymentStatus');
        const successProdId = urlParams.get('prod_id') || urlParams.get('product_id');

        if (paymentStatus === 'success' && successProdId) {
            const pending = JSON.parse(sessionStorage.getItem('pending_report_' + successProdId) || '{}');
            const title = pending.title || 'Kundli Report';
            const price = pending.price || '0';

            localStorage.setItem('purchased_prod_' + successProdId, 'true');
            savePurchasedReportToHistory(successProdId, title, price);
            sessionStorage.removeItem('pending_report_' + successProdId);
            toastr.success('Payment successful! Your report is now ready.');
        }

        const reportList = ['kundli_1yr', 'kundli_5yr', 'kundli_lifetime', 'kundli_milan', 'vastu_remedy'];
        const reportTitles = {
            'kundli_1yr': '1 Year Kundli',
            'kundli_5yr': '5-year Kundli Report',
            'kundli_lifetime': 'Lifetime Personalized Kundli (Nakshatra-Based...)',
            'kundli_milan': 'Kundli Milan Report',
            'vastu_remedy': 'Vastu remedy'
        };

        reportList.forEach(function(pId) {
            if (localStorage.getItem('purchased_prod_' + pId) === 'true') {
                convertBuyToViewPdf(pId, reportTitles[pId] || 'Astrology Report');
            }
        });
    }

    function addslashes(str) {
        return (str + '').replace(/[\\"']/g, '\\$&').replace(/\u0000/g, '\\0');
    }

    $(document).ready(function() {
        checkPurchasedReportProducts();

        $('#reportPaymentForm').submit(function(e) {
            e.preventDefault();

            @php
                use Symfony\Component\HttpFoundation\Session\Session;
                $session = new Session();
                $token = $session->get('token');
                $user = authcheck();
                $userId = $user ? $user->id : '';
            @endphp

            let formData = $(this).serialize();
            if ('{{ $userId }}') {
                formData += '&userId={{ $userId }}';
            }

            const submitBtn = $('#paySubmitBtn');
            const prodId = $('#payProdId').val();
            const title = $('#payReportTitle').val();
            const price = $('#payAmount').val();

            submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Redirecting to Razorpay...');

            // Store pending order details in sessionStorage
            sessionStorage.setItem('pending_report_' + prodId, JSON.stringify({
                prodId: prodId,
                title: title,
                price: price
            }));

            $.ajax({
                url: "{{ route('user.addpayment', ['token' => $token]) }}",
                type: "POST",
                data: formData,
                success: function(response) {
                    submitBtn.prop('disabled', false).html('<i class="fa-solid fa-lock mr-1"></i> Proceed & Pay ₹' + price);
                    $('#reportPaymentModal').modal('hide');

                    if (response && response.url) {
                        toastr.info('Opening Razorpay Payment Gateway...');
                        window.location.href = response.url;
                    } else {
                        toastr.error('Payment gateway error. Please try again.');
                    }
                },
                error: function(xhr) {
                    submitBtn.prop('disabled', false).html('<i class="fa-solid fa-lock mr-1"></i> Proceed & Pay ₹' + price);
                    $('#reportPaymentModal').modal('hide');
                    toastr.error('Payment process failed. Please try again.');
                }
            });
        });
    });
</script>
@endsection
