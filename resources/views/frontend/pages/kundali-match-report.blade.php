@extends('frontend.layout.master')
@section('content')

@if($KundaliMatching['recordList']['status']==400 || $KundaliMatching['recordList']['status']==402)
<div class="container">
    <div class="row justify-content-center py-3 mt-5 mb-5">
        <h3 class=" mt-3">No Kundali Match Found</h3>
    </div>
</div>
@else
@php
    $cleanReportText = function ($value, $fallback = 'Dosha analysis is available in the report.') {
        if (!is_string($value) || trim($value) === '') {
            return $fallback;
        }

        if (str_contains($value, 'from_ascendant:') || str_contains($value, 'from_moon:') || str_contains($value, 'from_venus:')) {
            return $fallback;
        }

        return $value;
    };
    $astroDetails = $KundaliMatching['astro_details'] ?? [];
    $astroValue = function ($person, $field) use ($astroDetails) {
        $value = $astroDetails[$person][$field] ?? '-';
        return is_array($value) ? implode(', ', $value) : ($value === '' || $value === null ? '-' : $value);
    };
@endphp
<style>
    .match-report-tabs { display:flex; gap:8px; overflow-x:auto; border-bottom:1px solid #eee; margin-bottom:20px; }
    .match-report-tabs a { color:#666; font-weight:600; padding:12px 16px; white-space:nowrap; text-decoration:none; }
    .match-report-tabs a:hover { color:#ef3d45; }
    .match-report-panel { border:1px solid #b84046; border-radius:10px; padding:18px; margin:18px 0; overflow:hidden; overflow-wrap:anywhere; }
    .match-tab-panel:not(.active) { display:none; }
    .match-score-circle { width:124px; height:124px; border:4px solid #ff666b; border-radius:50%; background:#ffd0d0; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:21px; margin:14px auto; box-shadow:0 3px 7px rgba(0,0,0,.18); }
    .match-section-title { background:#ff666b; color:#fff; border-radius:0 28px 28px 0; padding:10px 30px; margin:20px 0 14px; max-width:470px; font-size:20px; }
    .match-soft-table { width:100%; table-layout:fixed; border-collapse:separate; border-spacing:0; overflow:hidden; border-radius:10px; }
    .match-soft-table th { background:#ff343b; color:#fff; text-align:left; padding:12px 14px; }
    .match-soft-table td { padding:12px 14px; vertical-align:top; overflow-wrap:anywhere; word-break:break-word; }
    .match-soft-table tbody tr:nth-child(odd) { background:#ffcaca; }
    .match-soft-table tbody tr:nth-child(even) { background:#ffe5e5; }
    .dosha-card { text-align:center; }
    .dosha-card .badge { background:#ffd0d0; color:#222; border-radius:14px; padding:10px 18px; margin:3px; display:inline-block; }
    .nakshatra-picker { display:none; position:fixed; z-index:1055; left:0; right:0; bottom:0; max-height:78vh; overflow-y:auto; padding:24px 14px 30px; background:#fff1f1; border-radius:30px 30px 0 0; box-shadow:0 -8px 25px rgba(0,0,0,.25); }
    .nakshatra-picker-backdrop { display:none; position:fixed; z-index:1050; inset:0; background:rgba(0,0,0,.55); }
    .nakshatra-picker.is-open, .nakshatra-picker-backdrop.is-open { display:block; }
    .nakshatra-picker-title { display:flex; justify-content:space-between; align-items:center; margin:0 4px 18px; font-size:18px; font-weight:700; }
    .nakshatra-picker-close { border:0; background:transparent; font-size:24px; line-height:1; }
    .nakshatra-options { display:grid; grid-template-columns:repeat(3, 1fr); gap:18px 10px; }
    .nakshatra-option { border:0; background:transparent; color:#222; text-align:center; font-size:14px; }
    .nakshatra-option-icon { width:82px; height:82px; margin:0 auto 8px; display:flex; align-items:center; justify-content:center; border:1px solid #ff7d83; border-radius:50%; background:#fff8f8; font-size:30px; }
    .nakshatra-selection { display:flex; justify-content:center; gap:42px; }
    .nakshatra-person { flex:0 1 150px; border:0; background:transparent; color:#222; font-size:17px; }
    .nakshatra-person-icon { width:126px; height:126px; margin:auto; display:flex; align-items:center; justify-content:center; border:4px solid #ff666b; border-radius:50%; background:#ffd0d0; font-size:38px; }
    .nakshatra-person-label { display:block; margin-top:8px; }
    .nakshatra-show-button { display:none; margin:24px auto 10px; border:0; border-radius:28px; padding:10px 34px; background:#ff666b; color:#fff; font-size:18px; box-shadow:0 3px 6px rgba(0,0,0,.2); }
    .nakshatra-show-button.is-visible { display:block; }
    .nakshatra-match-result { display:none; }
    .nakshatra-match-result.is-visible { display:block; }
    .nakshatra-selected-name { display:block; margin-top:8px; font-weight:600; }
    @media (max-width:575px) {
        .match-report-tabs { margin-left:-15px; margin-right:-15px; padding:0 8px; }
        .match-report-panel { padding:12px; }
        .match-soft-table { font-size:13px; }
        .match-soft-table th, .match-soft-table td { padding:10px 8px; }
        .nakshatra-selection { gap:18px; }
        .nakshatra-person-icon { width:116px; height:116px; }
    }
</style>
<div class="ds-head-populararticle bg-white cat-pages mb-2">
    <div class="container">
        <div class="row pt-3">
            <div class="col-sm-12 mt-4">
                <div class="row">
                    <div class="col-12 mb-4 d-flex justify-content-between align-items-center flex-wrap">
                        <h2 class="cat-heading font-26 font-weight-bold mb-2 mb-md-0">Kundali Matching Report</h2>
                        @if(authcheck())
                            <button type="button" class="btn btn-warning font-weight-bold px-4 py-2 rounded-pill shadow-sm" data-toggle="modal" data-target="#matchReportIntakeModal">
                                <i class="fa-solid fa-file-pdf mr-2"></i> Buy & Download Matchmaking PDF Report
                            </button>
                        @else
                            <a class="btn btn-warning font-weight-bold px-4 py-2 rounded-pill shadow-sm text-dark" data-toggle="modal" data-target="#loginSignUp">
                                <i class="fa-solid fa-lock mr-2"></i> Login To Buy Matchmaking PDF Report
                            </a>
                        @endif
                    </div>
                    <div class="col-12">
                        <nav class="match-report-tabs" aria-label="Match report sections">
                            <a href="#ashtakoot">Ashtakoot</a>
                            <a href="#dashakoot">Dashakoot</a>
                            <a href="#aggregate">Aggregate</a>
                            <a href="#nakshatra">Nakshatra</a>
                        </nav>
                        <div class="shadow-pink rounded-10 p-3">
                            <div id="ashtakoot" class="match-tab-panel active">
                            <h2 class="match-section-title">Astro Details</h2>
                            <div class="table-responsive">
                                <table class="match-soft-table">
                                    <thead><tr><th>Field</th><th>{{ $kundalimale->name }}</th><th>{{ $kundalifemale->name }}</th></tr></thead>
                                    <tbody>
                                    @foreach([
                                        'Name' => 'name', 'Gana' => 'gana', 'Yoni' => 'yoni', 'Vasya' => 'vasya',
                                        'Nadi' => 'nadi', 'Varna' => 'varna', 'Paya' => 'paya', 'Tatva' => 'tatva',
                                        'Birth Dasa' => 'birth_dasa', 'Current Dasa' => 'current_dasa', 'Rasi' => 'rasi',
                                        'Birth Dasa Time' => 'birth_dasa_time', 'Current Dasa Time' => 'current_dasa_time',
                                        'Lucky Gem' => 'lucky_gem', 'Lucky Number' => 'lucky_number',
                                        'Lucky Color' => 'lucky_color', 'Lucky Letter' => 'lucky_letter',
                                        'Lucky Name Start' => 'lucky_name_start', 'Nakshatra Pada' => 'nakshatra_pada',
                                        'Ascendant Sign' => 'ascendant_sign', 'Nakshatra' => 'nakshatra',
                                    ] as $label => $field)
                                        <tr><td>{{ $label }}</td><td>{{ $astroValue('boy', $field) }}</td><td>{{ $astroValue('girl', $field) }}</td></tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="table-theme mb-3 shadow-pink">
                                        <table class="table table-bordered border-pink font-14 mb-0">
                                            <thead>
                                                <tr class="bg-pink color-red text-center">
                                                    <th colspan="2">Basic Details for Boy</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Name
                                                    </td>
                                                    <td>
                                                        {{$kundalimale->name}}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Birth Date
                                                    </td>
                                                    <td>
                                                        {{ date('d-m-Y', strtotime($kundalimale->birthDate)) }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Birth Time
                                                    </td>
                                                    <td>
                                                        <div>{{$kundalimale->birthTime}}</div>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Birth Place
                                                    </td>
                                                    <td>
                                                        {{$kundalimale->birthPlace}}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Janam Rashi
                                                    </td>
                                                    <td>
                                                        @if(isset($KundaliMatching['recordList']['response']['bhakoot']))
                                                        {{$KundaliMatching['recordList']['response']['bhakoot']['boy_rasi_name']}}
                                                        @else
                                                        {{$KundaliMatching['recordList']['response']['vasya']['boy_rasi']}}
                                                        @endif
                                                    </td>
                                                </tr>
                                                
                                                
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="table-theme mb-3 shadow-pink">
                                        <table class="table table-bordered border-pink font-14 mb-0">
                                            <thead>
                                                <tr class="bg-pink color-red text-center">
                                                    <th colspan="2">Basic Details for Girl</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Name
                                                    </td>
                                                    <td>
                                                        {{$kundalifemale->name}}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Birth Date
                                                    </td>
                                                    <td>
                                                        {{ date('d-m-Y', strtotime($kundalifemale->birthDate)) }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Birth Time
                                                    </td>
                                                    <td>
                                                        <div> {{$kundalifemale->birthTime}}</div>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Birth Place
                                                    </td>
                                                    <td>
                                                        {{$kundalifemale->birthPlace}}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="font-weight-semi-bold">
                                                        Janam Rashi
                                                    </td>
                                                    <td>
                                                        @if(isset($KundaliMatching['recordList']['response']['bhakoot']))
                                                        {{$KundaliMatching['recordList']['response']['bhakoot']['girl_rasi_name']}}
                                                        @else
                                                        {{$KundaliMatching['recordList']['response']['vasya']['girl_rasi']}}
                                                        @endif
                                                    </td>
                                                </tr>
                                                
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            
                            
                            
                            <div class="container py-0 mb-4 shadow-pink rounded-10-top px-0 gun-milan-table">
                                <div class="col-12 bg-pink color-red text-center font-weight-semi-bold py-1 px-3 rounded-10-top">
                                    Guna Milan Details and Matched Points
                                </div>
                                <div class="table-theme table-tiles rounded-0 mb-3 overflow-auto">
                                    <table class="table table-bordered border-pink font-14 mb-0" role="grid">
                                        <thead>
                                            <tr class="">
                                                <th width="15%">Guna</th>
                                                <th width="15%">Boy</th>
                                                <th width="15%">Girl</th>
                                                <th width="15%">Max Points</th>
                                                <th width="18%">Matched Points</th>
                                                <th width="22%">Area of Interest</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if(isset($KundaliMatching['recordList']['response']['varna']))
                                            <tr title="Click to see details" data-toggle="collapse" data-target="#Vasya" class="clickable matchtablealt1" style="cursor:pointer;">
                                                <td>
                                                    <span>Varna</span>
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['varna']['boy_varna']}}
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['varna']['girl_varna']}}
                                                </td>
                                                <td>
                                                    {{$KundaliMatching['recordList']['response']['varna']['full_score']}}
                                                    
                                                </td>
                                                <td>
                                                    <span> {{$KundaliMatching['recordList']['response']['varna']['varna']}}</span>
                                                    
                                                </td>
                                                <td>
                                                    
                                                    <span class="whitespace">{{$KundaliMatching['recordList']['response']['varna']['description']}}</span>
                                                    
                                                </td>
                                            </tr>
                                            @endif
                                            
                                            <tr title="Click to see details" data-toggle="collapse" data-target="#Vasya" class="clickable matchtablealt1" style="cursor:pointer;">
                                                <td>
                                                    <span>Vasya</span>
                                                </td>
                                                <td class="Area_of_List">
                                                    @if(isset($KundaliMatching['recordList']['response']['vasya']['boy_vasya']))
                                                    {{$KundaliMatching['recordList']['response']['vasya']['boy_vasya']}}
                                                    @else
                                                    {{$KundaliMatching['recordList']['response']['vasya']['boy_rasi']}}
                                                    @endif
                                                </td>
                                                <td class="Area_of_List">
                                                    @if(isset($KundaliMatching['recordList']['response']['vasya']['girl_vasya']))
                                                    {{$KundaliMatching['recordList']['response']['vasya']['girl_vasya']}}
                                                    @else
                                                    {{$KundaliMatching['recordList']['response']['vasya']['girl_rasi']}}
                                                    @endif
                                                </td>
                                                <td>
                                                    {{$KundaliMatching['recordList']['response']['vasya']['full_score']}}
                                                    
                                                </td>
                                                <td>
                                                    <span> {{$KundaliMatching['recordList']['response']['vasya']['vasya']}}</span>
                                                    
                                                </td>
                                                <td>
                                                    
                                                    <span class="whitespace">  {{$KundaliMatching['recordList']['response']['vasya']['description']}}</span>
                                                    
                                                </td>
                                            </tr>
                                            
                                            @if(isset($KundaliMatching['recordList']['response']['tara']))
                                            <tr title="Click to see details" data-toggle="collapse" data-target="#Tara" class=" clickable matchtablealt" style="cursor:pointer;">
                                                <td>
                                                    <span>Tara</span>
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['tara']['boy_tara']}}
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['tara']['girl_tara']}}
                                                </td>
                                                <td>
                                                    {{$KundaliMatching['recordList']['response']['tara']['full_score']}}
                                                    
                                                    
                                                </td>
                                                <td>
                                                    <span> {{$KundaliMatching['recordList']['response']['tara']['tara']}}</span>
                                                    
                                                </td>
                                                <td>
                                                    
                                                    <span class="whitespace">{{$KundaliMatching['recordList']['response']['tara']['description']}}</span>
                                                    
                                                </td>
                                            </tr>
                                            @endif
                                            
                                            <tr title="Click to see details" data-toggle="collapse"  data-target="#Yoni" class="clickable matchtablealt1" style="cursor:pointer;">
                                                <td>
                                                    <span>Yoni</span>
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['yoni']['boy_yoni']}}
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['yoni']['girl_yoni']}}
                                                </td>
                                                <td>
                                                    {{$KundaliMatching['recordList']['response']['yoni']['full_score']}}
                                                    
                                                </td>
                                                <td>
                                                    <span>{{$KundaliMatching['recordList']['response']['yoni']['yoni']}}</span>
                                                    
                                                </td>
                                                <td>
                                                    
                                                    <span class="whitespace">{{$KundaliMatching['recordList']['response']['yoni']['description']}}</span>
                                                    
                                                </td>
                                            </tr>
                                            @if(isset($KundaliMatching['recordList']['response']['grahamaitri']))
                                            <tr title="Click to see details" data-toggle="collapse" data-target="#Maitri" class=" clickable matchtablealt" style="cursor:pointer;">
                                                <td>
                                                    <span>Maitri</span>
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['grahamaitri']['boy_lord']}}
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['grahamaitri']['girl_lord']}}
                                                </td>
                                                <td>
                                                    {{$KundaliMatching['recordList']['response']['grahamaitri']['full_score']}}
                                                    
                                                </td>
                                                <td>
                                                    <span> {{$KundaliMatching['recordList']['response']['grahamaitri']['grahamaitri']}}</span>
                                                    
                                                </td>
                                                <td>
                                                    
                                                    <span class="whitespace"> {{$KundaliMatching['recordList']['response']['grahamaitri']['description']}}</span>
                                                    
                                                </td>
                                            </tr>
                                            @endif
                                            
                                            <tr title="Click to see details" data-toggle="collapse" data-target="#Gana" class="clickable matchtablealt1" style="cursor:pointer;">
                                                <td>
                                                    <span>Gana</span>
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['gana']['boy_gana']}}
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['gana']['girl_gana']}}
                                                </td>
                                                <td>
                                                    {{$KundaliMatching['recordList']['response']['gana']['full_score']}}
                                                    
                                                </td>
                                                <td>
                                                    <span> {{$KundaliMatching['recordList']['response']['gana']['gana']}}</span>
                                                    
                                                </td>
                                                <td>
                                                    
                                                    <span class="whitespace">Nature</span>
                                                    
                                                </td>
                                            </tr>
                                            @if(isset($KundaliMatching['recordList']['response']['bhakoot']))
                                            <tr title="Click to see details" data-toggle="collapse" data-target="#Bhakuta" class=" clickable matchtablealt" style="cursor:pointer;">
                                                <td>
                                                    <span>Bhakuta</span>
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['bhakoot']['boy_rasi_name']}}
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['bhakoot']['girl_rasi_name']}}
                                                </td>
                                                <td>
                                                    {{$KundaliMatching['recordList']['response']['bhakoot']['full_score']}}
                                                    
                                                    
                                                </td>
                                                <td>
                                                    <span>{{$KundaliMatching['recordList']['response']['bhakoot']['bhakoot']}}</span>
                                                    
                                                </td>
                                                <td>
                                                    
                                                    <span class="whitespace"> {{$KundaliMatching['recordList']['response']['bhakoot']['description']}}</span>
                                                    
                                                </td>
                                            </tr>
                                            @endif
                                            
                                            @if(isset($KundaliMatching['recordList']['response']['nadi']))
                                            <tr title="Click to see details" data-toggle="collapse" data-target="#Nadi" class="clickable matchtablealt1" style="cursor:pointer;">
                                                <td>
                                                    <span>Nadi</span>
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['nadi']['boy_nadi']}}
                                                </td>
                                                <td class="Area_of_List">
                                                    {{$KundaliMatching['recordList']['response']['nadi']['girl_nadi']}}
                                                </td>
                                                <td>
                                                    {{$KundaliMatching['recordList']['response']['nadi']['full_score']}}
                                                    
                                                </td>
                                                <td>
                                                    <span>  {{$KundaliMatching['recordList']['response']['nadi']['nadi']}}</span>
                                                    
                                                </td>
                                                <td>
                                                    
                                                    <span class="whitespace">  {{$KundaliMatching['recordList']['response']['nadi']['description']}}</span>
                                                    
                                                </td>
                                            </tr>
                                            @endif
                                            
                                            @if(isset($KundaliMatching['recordList']['response']['dina']))
                                            <tr title="Click to see details" data-toggle="collapse"
                                            data-target="#Nadi" class="clickable matchtablealt1"
                                            style="cursor:pointer;">
                                            <td>
                                                <span>Dina</span>
                                            </td>
                                            <td class="Area_of_List">
                                                {{$KundaliMatching['recordList']['response']['dina']['boy_star']}}
                                            </td>
                                            <td class="Area_of_List">
                                                {{$KundaliMatching['recordList']['response']['dina']['girl_star']}}
                                            </td>
                                            <td>
                                                {{$KundaliMatching['recordList']['response']['dina']['full_score']}}
                                                
                                            </td>
                                            <td>
                                                <span>  {{$KundaliMatching['recordList']['response']['dina']['dina']}}</span>
                                                
                                            </td>
                                            <td>
                                                
                                                <span class="whitespace"> {{$KundaliMatching['recordList']['response']['dina']['description']}}</span>
                                                
                                            </td>
                                        </tr>
                                        @endif
                                        
                                        @if(isset($KundaliMatching['recordList']['response']['mahendra']))
                                        <tr title="Click to see details" data-toggle="collapse"
                                        data-target="#Nadi" class="clickable matchtablealt1"
                                        style="cursor:pointer;">
                                        <td>
                                            <span>Mahendra</span>
                                        </td>
                                        <td class="Area_of_List">
                                            {{$KundaliMatching['recordList']['response']['mahendra']['boy_star']}}
                                        </td>
                                        <td class="Area_of_List">
                                            {{$KundaliMatching['recordList']['response']['mahendra']['girl_star']}}
                                        </td>
                                        <td>
                                            {{$KundaliMatching['recordList']['response']['mahendra']['full_score']}}
                                            
                                        </td>
                                        <td>
                                            <span>  {{$KundaliMatching['recordList']['response']['mahendra']['mahendra']}}</span>
                                            
                                        </td>
                                        <td>
                                            
                                            <span class="whitespace"> {{$KundaliMatching['recordList']['response']['mahendra']['description']}}</span>
                                            
                                        </td>
                                    </tr>
                                    @endif
                                    
                                    @if(isset($KundaliMatching['recordList']['response']['sthree']))
                                    <tr title="Click to see details" data-toggle="collapse"
                                    data-target="#Nadi" class="clickable matchtablealt1"
                                    style="cursor:pointer;">
                                    <td>
                                        <span>Sthree</span>
                                    </td>
                                    <td class="Area_of_List">
                                        {{$KundaliMatching['recordList']['response']['sthree']['boy_star']}}
                                    </td>
                                    <td class="Area_of_List">
                                        {{$KundaliMatching['recordList']['response']['sthree']['girl_star']}}
                                    </td>
                                    <td>
                                        {{$KundaliMatching['recordList']['response']['sthree']['full_score']}}
                                        
                                    </td>
                                    <td>
                                        <span>  {{$KundaliMatching['recordList']['response']['sthree']['sthree']}}</span>
                                        
                                    </td>
                                    <td>
                                        
                                        <span class="whitespace"> {{$KundaliMatching['recordList']['response']['sthree']['description']}}</span>
                                        
                                    </td>
                                </tr>
                                @endif
                                
                                
                                @if(isset($KundaliMatching['recordList']['response']['rasi']))
                                <tr title="Click to see details" data-toggle="collapse"
                                data-target="#Nadi" class="clickable matchtablealt1"
                                style="cursor:pointer;">
                                <td>
                                    <span>Rasi</span>
                                </td>
                                <td class="Area_of_List">
                                    {{$KundaliMatching['recordList']['response']['rasi']['boy_rasi']}}
                                </td>
                                <td class="Area_of_List">
                                    {{$KundaliMatching['recordList']['response']['rasi']['girl_rasi']}}
                                </td>
                                <td>
                                    {{$KundaliMatching['recordList']['response']['rasi']['full_score']}}
                                    
                                </td>
                                <td>
                                    <span>  {{$KundaliMatching['recordList']['response']['rasi']['rasi']}}</span>
                                    
                                </td>
                                <td>
                                    
                                    <span class="whitespace"> {{$KundaliMatching['recordList']['response']['rasi']['description']}}</span>
                                    
                                </td>
                            </tr>
                            @endif
                            
                            
                            @if(isset($KundaliMatching['recordList']['response']['rasiathi']))
                            <tr title="Click to see details" data-toggle="collapse"
                            data-target="#Nadi" class="clickable matchtablealt1"
                            style="cursor:pointer;">
                            <td>
                                <span>Rasiathi</span>
                            </td>
                            <td class="Area_of_List">
                                {{$KundaliMatching['recordList']['response']['rasiathi']['boy_lord']}}
                            </td>
                            <td class="Area_of_List">
                                {{$KundaliMatching['recordList']['response']['rasiathi']['girl_lord']}}
                            </td>
                            <td>
                                {{$KundaliMatching['recordList']['response']['rasiathi']['full_score']}}
                                
                            </td>
                            <td>
                                <span>  {{$KundaliMatching['recordList']['response']['rasiathi']['rasiathi']}}</span>
                                
                            </td>
                            <td>
                                
                                <span class="whitespace"> {{$KundaliMatching['recordList']['response']['rasiathi']['description']}}</span>
                                
                            </td>
                        </tr>
                        @endif
                        
                        @if(isset($KundaliMatching['recordList']['response']['rajju']))
                        <tr title="Click to see details" data-toggle="collapse"
                        data-target="#Nadi" class="clickable matchtablealt1"
                        style="cursor:pointer;">
                        <td>
                            <span>Rajju</span>
                        </td>
                        <td class="Area_of_List">
                            {{$KundaliMatching['recordList']['response']['rajju']['boy_rajju']}}
                        </td>
                        <td class="Area_of_List">
                            {{$KundaliMatching['recordList']['response']['rajju']['girl_rajju']}}
                        </td>
                        <td>
                            {{$KundaliMatching['recordList']['response']['rajju']['full_score']}}
                            
                        </td>
                        <td>
                            <span>  {{$KundaliMatching['recordList']['response']['rajju']['rajju']}}</span>
                            
                        </td>
                        <td>
                            
                            <span class="whitespace"> {{$KundaliMatching['recordList']['response']['rasiathi']['description']}}</span>
                            
                        </td>
                    </tr>
                    @endif
                    
                    @if(isset($KundaliMatching['recordList']['response']['vedha']))
                    <tr title="Click to see details" data-toggle="collapse"
                    data-target="#Nadi" class="clickable matchtablealt1"
                    style="cursor:pointer;">
                    <td>
                        <span>Vedha</span>
                    </td>
                    <td class="Area_of_List">
                        {{$KundaliMatching['recordList']['response']['vedha']['boy_star']}}
                    </td>
                    <td class="Area_of_List">
                        {{$KundaliMatching['recordList']['response']['vedha']['boy_star']}}
                    </td>
                    <td>
                        {{$KundaliMatching['recordList']['response']['vedha']['full_score']}}
                        
                    </td>
                    <td>
                        <span>  {{$KundaliMatching['recordList']['response']['vedha']['vedha']}}</span>
                        
                    </td>
                    <td>
                        
                        <span class="whitespace"> {{$KundaliMatching['recordList']['response']['vedha']['description']}}</span>
                        
                    </td>
                </tr>
                @endif
                
                
                
            </tbody>
        </table>
    </div>
</div>

<div class="row">
    <div class="col-6 col-lg-3 text-center mb-3">
        <div class="border border-pink shadow-pink-down rounded-10 p-3 h-100">
            <span>
                <img src="{{asset('public/frontend/kundaliimages/mars.svg')}}" alt="">
            </span>
            <p class="mb-0 mt-2">Boy Manglik Report</p>
            <p class="color-red mb-0"><strong>{{$KundaliMatching['boyManaglikRpt']['response']['score']}} out of 100</strong></p>
            
        </div>
    </div>
    <div class="col-6 col-lg-3 text-center mb-3">
        <div class="border border-pink shadow-pink-down rounded-10 p-3 h-100">
            <span>
                <img src="{{asset('public/frontend/kundaliimages/marriage.jpg')}}" height="62.143" width="60" alt="">
            </span>
            <p class="mb-0 mt-2">Kundali Match Points</p>
            <p class="color-red mb-0"><strong>{{$KundaliMatching['recordList']['response']['score']}} out of 36</strong></p>
            
        </div>
    </div>
    <div class="col-6 col-lg-3 text-center mb-3">
        <div class="border border-pink shadow-pink-down rounded-10 p-3 h-100">
            <span>
                <img src="{{asset('public/frontend/kundaliimages/mars.svg')}}" alt="">
            </span>
            <p class="mb-0 mt-2">Girl Manglik Report</p>
            <p class="color-red mb-0"><strong>{{$KundaliMatching['girlMangalikRpt']['response']['score']}} out of 100</strong></p>
            
        </div>
    </div>
    
</div>


<div class="row">
    <div class="col-12 mt-3">
        <h2 class="font-16 font-weight-bold">Boy Manglik Report</h2>
        <div class="mangaldosh">
            
            
            <p>Factors : {{ implode(', ', $KundaliMatching['boyManaglikRpt']['response']['factors']) }}</p>
            <p>Aspects : {{ implode(', ', $KundaliMatching['boyManaglikRpt']['response']['aspects']) }}</p>
            <p>Response : {{$cleanReportText($KundaliMatching['boyManaglikRpt']['response']['bot_response'] ?? null)}}</p>
            
            
        </div>
        
        <h2 class="font-16 font-weight-bold">Girl Manglik Report</h2>
        <div class="mangaldosh">
            
            
            <p>Factors : {{ implode(', ', $KundaliMatching['girlMangalikRpt']['response']['factors']) }}</p>
            <p>Aspects : {{ implode(', ', $KundaliMatching['girlMangalikRpt']['response']['aspects']) }}</p>
            <p>Response : {{$cleanReportText($KundaliMatching['girlMangalikRpt']['response']['bot_response'] ?? null)}}</p>
            
            
        </div>
    </div>
</div>
</div>
</div>

</div>
</div>
</div>
</div>
</div>
                            </div>

@php
    $displayValue = function ($value, $default = '-') use (&$displayValue) {
        if ($value === null || $value === '') {
            return $default;
        }

        if (!is_array($value)) {
            return (string) $value;
        }

        foreach (['name', 'value', 'sign', 'sign_name', 'rasi', 'rasi_name', 'nakshatra', 'nakshatra_name', 'ascendant_sign', 'ascendant_name'] as $key) {
            if (array_key_exists($key, $value) && !is_array($value[$key]) && $value[$key] !== '') {
                return (string) $value[$key];
            }
        }

        $parts = [];
        foreach ($value as $key => $item) {
            if (is_scalar($item) && $item !== '') {
                $parts[] = is_string($key) ? ucfirst(str_replace('_', ' ', $key)) . ': ' . $item : (string) $item;
            }
        }

        return $parts ? implode(', ', array_slice($parts, 0, 8)) : $default;
    };
    $pick = function ($source, array $keys, $default = '-') use ($displayValue) {
        foreach ($keys as $key) {
            $value = data_get($source, $key);
            if ($value !== null && $value !== '') {
                return $displayValue($value, $default);
            }
        }
        return $displayValue($source, $default);
    };
    $dashResponse = $KundaliMatching['dashakoot']['response'] ?? ($KundaliMatching['dashakoot']['data'] ?? []);
    $aggregateResponse = $KundaliMatching['aggregate']['response'] ?? ($KundaliMatching['aggregate']['data'] ?? []);
    $aggregateScore = $pick($aggregateResponse, ['score', 'total_score', 'total_points', 'compatibility_score'], '-');
    $aggregateMax = $pick($aggregateResponse, ['max_score', 'maximum_points'], 100);
    $doshaResponse = $KundaliMatching['girlMangalikRpt'] ?? [];
    $dashRows = [
        ['Dina', ['boy_dina', 'male_dina'], ['girl_dina', 'female_dina'], ['dina', 'points']],
        ['Gana', ['boy_gana', 'male_gana'], ['girl_gana', 'female_gana'], ['gana', 'points']],
        ['Mahendra', ['boy_mahendra', 'male_mahendra'], ['girl_mahendra', 'female_mahendra'], ['mahendra', 'points']],
        ['Sthree Dheerg', ['boy_sthree_dheerga', 'male_sthree_dheerga'], ['girl_sthree_dheerga', 'female_sthree_dheerga'], ['sthree_dheerga', 'points']],
        ['Yoni', ['boy_yoni', 'male_yoni'], ['girl_yoni', 'female_yoni'], ['yoni', 'points']],
        ['Rasi', ['boy_rasi', 'male_rasi'], ['girl_rasi', 'female_rasi'], ['rasi', 'points']],
        ['Rasi Adhipathi', ['boy_rasi_adhipathi', 'male_rasi_adhipathi'], ['girl_rasi_adhipathi', 'female_rasi_adhipathi'], ['rasi_adhipathi', 'points']],
        ['Vasya', ['boy_vasya', 'male_vasya'], ['girl_vasya', 'female_vasya'], ['vasya', 'points']],
        ['Rajju', ['boy_rajju', 'male_rajju'], ['girl_rajju', 'female_rajju'], ['rajju', 'points']],
        ['Vedha', ['boy_vedha', 'male_vedha'], ['girl_vedha', 'female_vedha'], ['vedha', 'points']],
    ];
    $findNested = function ($source, array $keys) use (&$findNested) {
        if (!is_array($source)) return null;
        foreach ($keys as $key) {
            if (array_key_exists($key, $source) && $source[$key] !== '') {
                if (!is_array($source[$key])) {
                    return $source[$key];
                }

                $nestedValue = $findNested($source[$key], $keys);
                if ($nestedValue !== null && $nestedValue !== '') {
                    return $nestedValue;
                }
            }
        }
        foreach ($source as $value) {
            $found = $findNested($value, $keys);
            if ($found !== null && $found !== '') return $found;
        }
        return null;
    };
    $boyNakshatra = $findNested($KundaliMatching['nakshatra']['boy'] ?? [], ['nakshatra', 'nakshatra_name', 'moon_nakshatra']);
    $girlNakshatra = $findNested($KundaliMatching['nakshatra']['girl'] ?? [], ['nakshatra', 'nakshatra_name', 'moon_nakshatra']);
    $boyPada = $findNested($KundaliMatching['nakshatra']['boy'] ?? [], ['nakshatra_pada', 'pada']);
    $girlPada = $findNested($KundaliMatching['nakshatra']['girl'] ?? [], ['nakshatra_pada', 'pada']);
    $boyAscendant = $findNested($KundaliMatching['nakshatra']['boy'] ?? [], ['ascendant_sign', 'ascendant_name', 'ascendant']);
    $girlAscendant = $findNested($KundaliMatching['nakshatra']['girl'] ?? [], ['ascendant_sign', 'ascendant_name', 'ascendant']);
    $nakshatras = [
        'Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra',
        'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'Purvaphalguni', 'Uttaraphalguni',
        'Hasta', 'Chitra', 'Swati', 'Vishakha', 'Anuradha', 'Jyeshtha',
        'Mula', 'Purvashadha', 'Uttarashadha', 'Shravana', 'Dhanista', 'Shatabhisha',
        'Purvabhadra', 'Uttarabhadra', 'Revati',
    ];
@endphp

<section id="dashakoot" class="match-report-panel match-tab-panel">
    <h2 class="text-center font-22">Dashakoot Matching Points</h2>
    <div class="match-score-circle">
        {{ $pick($dashResponse, ['score', 'total_score', 'total_points'], '-') }}/{{ $pick($dashResponse, ['max_score', 'maximum_points'], 10) }}
    </div>
    <p class="text-center">Dashakoot compatibility score for {{ $kundalimale->name }} and {{ $kundalifemale->name }}.</p>
    <h3 class="match-section-title">Guna Milan</h3>
    <div class="table-responsive">
        <table class="match-soft-table">
            <thead><tr><th>Guna</th><th>Points</th><th>Description</th></tr></thead>
            <tbody>
            @foreach($dashRows as [$name, $boyKeys, $girlKeys, $scoreKeys])
                @php
                    $row = $dashResponse[strtolower(str_replace(' ', '_', $name))] ?? $dashResponse[strtolower(str_replace(' ', '', $name))] ?? [];
                    $points = $pick($row, array_merge($scoreKeys, ['score', 'value', 'full_score']), $pick($dashResponse, array_merge($scoreKeys, ['score', 'value', 'full_score']), '-'));
                    $description = $pick($row, ['description', 'meaning', 'details'], '');
                @endphp
                @if($points !== '-' || $row)
                    <tr><td>{{ $name }}</td><td>{{ $points }}</td><td>{{ $description }}</td></tr>
                @endif
            @endforeach
            </tbody>
        </table>
    </div>
</section>

<section id="aggregate" class="match-report-panel match-tab-panel text-center">
    <h2 class="font-22">Aggregate Matching Points</h2>
    <div class="match-score-circle">{{ $aggregateScore }}/{{ $aggregateMax }}</div>
    <p class="p-3" style="background:#ffd0d0;border-radius:14px;text-align:left;">
        {{ $pick($aggregateResponse, ['description', 'recommendation', 'bot_response', 'message'], 'Your aggregate compatibility score combines the matching results and dosha analysis.') }}
    </p>
    <p>{{ $pick($aggregateResponse, ['summary', 'match_result', 'result'], 'Compatibility results are based on the submitted birth details.') }}</p>
    @foreach(['Mangal Dosh' => ['mangal', 'manglik'], 'Pitra Dosh' => ['pitra'], 'Kaalsarp Dosh' => ['kaalsarp', 'kaal_sarp'], 'Manglik Dosh Rahuketu' => ['rahu', 'ketu']] as $title => $keys)
        @php $dosha = $findNested($doshaResponse, $keys); @endphp
        @if($dosha !== null)
            <div class="dosha-card border border-pink rounded-10 p-3 mt-3">
                <h3 class="font-20">{{ $title }}</h3>
                <span class="badge">Boy - {{ $pick($dosha, ['boy', 'male', 'boy_score'], '-') }}</span>
                <span class="badge">Girl - {{ $pick($dosha, ['girl', 'female', 'girl_score'], '-') }}</span>
                <p class="mb-0 mt-2">{{ $pick($dosha, ['description', 'message', 'bot_response'], '') }}</p>
            </div>
        @endif
    @endforeach
</section>

<section id="nakshatra" class="match-report-panel match-tab-panel text-center">
    <div class="nakshatra-selection">
        <button type="button" class="nakshatra-person" data-nakshatra-person="male">
            <span class="nakshatra-person-icon" aria-hidden="true">&#128104;</span>
            <span class="nakshatra-person-label">Male</span>
            <span class="nakshatra-selected-name" data-nakshatra-selected="male"></span>
        </button>
        <button type="button" class="nakshatra-person" data-nakshatra-person="female">
            <span class="nakshatra-person-icon" aria-hidden="true">&#128105;</span>
            <span class="nakshatra-person-label">Female</span>
            <span class="nakshatra-selected-name" data-nakshatra-selected="female"></span>
        </button>
    </div>
    <button type="button" id="showNakshatraMatch" class="nakshatra-show-button">Show Now</button>
    <div class="nakshatra-match-result" id="nakshatraMatchResult">
        <h2 class="font-22">Nakshatra Matching</h2>
        <div class="row">
            <div class="col-6"><div class="match-score-circle">Male</div><strong data-nakshatra-result="male"></strong><p>Pada {{ $boyPada ?? '-' }}<br>{{ $boyAscendant ?? '' }}</p></div>
            <div class="col-6"><div class="match-score-circle">Female</div><strong data-nakshatra-result="female"></strong><p>Pada {{ $girlPada ?? '-' }}<br>{{ $girlAscendant ?? '' }}</p></div>
        </div>
        <h3 class="match-section-title text-left">Dashakoot Matching Points</h3>
        <p class="text-left">Your selected Nakshatras have been used to show the matching result.</p>
        <div class="match-score-circle">{{ $pick($dashResponse, ['score', 'total_score', 'total_points'], '-') }}/{{ $pick($dashResponse, ['max_score', 'maximum_points'], 10) }}</div>
        <p class="text-center">Dashakoot compatibility score for the selected Nakshatras.</p>
        <div class="table-responsive">
            <table class="match-soft-table">
                <thead><tr><th>Guna</th><th>Points</th><th>Description</th></tr></thead>
                <tbody>
                @foreach($dashRows as [$name, $boyKeys, $girlKeys, $scoreKeys])
                    @php
                        $row = $dashResponse[strtolower(str_replace(' ', '_', $name))] ?? $dashResponse[strtolower(str_replace(' ', '', $name))] ?? [];
                        $points = $pick($row, array_merge($scoreKeys, ['score', 'value', 'full_score']), $pick($dashResponse, array_merge($scoreKeys, ['score', 'value', 'full_score']), '-'));
                        $description = $pick($row, ['description', 'meaning', 'details'], '');
                    @endphp
                    @if($points !== '-' || $row)
                        <tr><td>{{ $name }}</td><td>{{ $points }}</td><td>{{ $description }}</td></tr>
                    @endif
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
<div class="nakshatra-picker-backdrop" id="nakshatraPickerBackdrop"></div>
<div class="nakshatra-picker" id="nakshatraPicker" role="dialog" aria-modal="true" aria-labelledby="nakshatraPickerTitle">
    <div class="nakshatra-picker-title">
        <span id="nakshatraPickerTitle">Choose Nakshatra</span>
        <button type="button" class="nakshatra-picker-close" aria-label="Close">&times;</button>
    </div>
    <div class="nakshatra-options">
        @foreach($nakshatras as $nakshatra)
            <button type="button" class="nakshatra-option" data-nakshatra="{{ $nakshatra }}">
                <span class="nakshatra-option-icon" aria-hidden="true">&#9733;</span>
                <span>{{ $nakshatra }}</span>
            </button>
        @endforeach
    </div>
</div>
<script>
    document.querySelectorAll('.match-report-tabs a').forEach(function (tab) {
        tab.addEventListener('click', function (event) {
            event.preventDefault();
            document.querySelectorAll('.match-tab-panel').forEach(function (panel) {
                panel.classList.toggle('active', panel.id === tab.getAttribute('href').substring(1));
            });
        });
    });

    (function () {
        const picker = document.getElementById('nakshatraPicker');
        const backdrop = document.getElementById('nakshatraPickerBackdrop');
        const showButton = document.getElementById('showNakshatraMatch');
        const result = document.getElementById('nakshatraMatchResult');
        const selected = { male: '', female: '' };
        let activePerson = '';

        function closePicker() {
            picker.classList.remove('is-open');
            backdrop.classList.remove('is-open');
        }

        document.querySelectorAll('[data-nakshatra-person]').forEach(function (button) {
            button.addEventListener('click', function () {
                activePerson = button.dataset.nakshatraPerson;
                picker.classList.add('is-open');
                backdrop.classList.add('is-open');
            });
        });

        document.querySelectorAll('.nakshatra-option').forEach(function (button) {
            button.addEventListener('click', function () {
                selected[activePerson] = button.dataset.nakshatra;
                document.querySelector('[data-nakshatra-selected="' + activePerson + '"]').textContent = selected[activePerson];
                closePicker();
                showButton.classList.toggle('is-visible', Boolean(selected.male && selected.female));
            });
        });

        document.querySelector('.nakshatra-picker-close').addEventListener('click', closePicker);
        backdrop.addEventListener('click', closePicker);
        showButton.addEventListener('click', function () {
            document.querySelector('[data-nakshatra-result="male"]').textContent = selected.male;
            document.querySelector('[data-nakshatra-result="female"]').textContent = selected.female;
            result.classList.add('is-visible');
            showButton.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }());
</script>
<!-- Report Intake Form Modal -->
<div class="modal fade" id="matchReportIntakeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <div class="modal-header bg-warning text-dark py-3">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fa-solid fa-file-invoice mr-2"></i> Report Intake Form - Matchmaking PDF
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="matchReportIntakeForm">
                <div class="modal-body p-4">
                    <input type="hidden" name="male_kundli_id" value="{{ $kundalimale->id ?? '' }}">
                    <input type="hidden" name="female_kundli_id" value="{{ $kundalifemale->id ?? '' }}">
                    
                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Boy's Name</label>
                        <input type="text" class="form-control" value="{{ $kundalimale->name ?? '' }}" readonly>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Girl's Name</label>
                        <input type="text" class="form-control" value="{{ $kundalifemale->name ?? '' }}" readonly>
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
                        <select name="pdf_type" id="matchPdfType" class="form-control" required>
                            <option value="small" data-price="50">Basic Match PDF (₹ 50 / 50 Coins)</option>
                            <option value="medium" data-price="100" selected>Detailed Match PDF (₹ 100 / 100 Coins)</option>
                        </select>
                    </div>

                    <input type="hidden" name="amount" id="matchReportAmount" value="100">

                    <div class="alert alert-warning p-2 font-13 rounded-10 text-center mb-0">
                        <i class="fa-solid fa-wallet mr-1"></i> Report cost will be deducted from your wallet upon confirmation.
                    </div>
                </div>
                <div class="modal-footer bg-light py-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="submitMatchReportBtn" class="btn btn-warning font-weight-bold rounded-pill px-4">
                        <i class="fa-solid fa-credit-card mr-1"></i> Proceed & Pay
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- PDF Viewer Modal -->
<div class="modal fade" id="matchPdfViewerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden; height: 90vh;">
            <div class="modal-header bg-warning text-dark py-3">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fa-solid fa-file-pdf mr-2"></i> Matchmaking PDF Report
                </h5>
                <div>
                    <a id="downloadMatchPdfBtn" href="#" target="_blank" download class="btn btn-dark btn-sm font-weight-bold rounded-pill mr-2">
                        <i class="fa-solid fa-download mr-1"></i> Download PDF
                    </a>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            </div>
            <div class="modal-body p-0" style="height: calc(90vh - 60px);">
                <iframe id="matchPdfFrame" src="" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>
$(document).ready(function() {
    $('#matchPdfType').change(function() {
        var price = $(this).find(':selected').data('price') || 100;
        $('#matchReportAmount').val(price);
    });

    $('#matchReportIntakeForm').submit(function(e) {
        e.preventDefault();
        var formData = $(this).serialize();
        $('#submitMatchReportBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-1"></span> Processing Payment...');

        $.ajax({
            url: "{{ route('front.buyMatchReportPdf') }}",
            type: "POST",
            data: formData,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                $('#submitMatchReportBtn').prop('disabled', false).html('<i class="fa-solid fa-credit-card mr-1"></i> Proceed & Pay');
                if (response.status === 200) {
                    $('#matchReportIntakeModal').modal('hide');
                    toastr.success(response.message || 'Report purchased successfully!');
                    
                    $('#matchPdfFrame').attr('src', response.pdf_url);
                    $('#downloadMatchPdfBtn').attr('href', response.pdf_url);
                    $('#matchPdfViewerModal').modal('show');
                } else {
                    toastr.error(response.message || 'Payment failed.');
                }
            },
            error: function(xhr) {
                $('#submitMatchReportBtn').prop('disabled', false).html('<i class="fa-solid fa-credit-card mr-1"></i> Proceed & Pay');
                var res = xhr.responseJSON;
                if (res && res.message) {
                    toastr.error(res.message);
                } else {
                    toastr.error('Failed to process payment. Please try again.');
                }
            }
        });
    });
});
</script>
@endsection
@endif
@endsection
