@extends('frontend.layout.master')
@section('content')
<style>
    .consultation-details-wrapper {
        background-color: #fffdf5;
        min-height: 90vh;
        padding-bottom: 90px;
    }

    /* Title Bar - Golden Amber Theme */
    .details-header-bar {
        background: linear-gradient(90deg, #f5a623 0%, #e6960f 100%);
        color: #ffffff;
        padding: 16px 0;
        box-shadow: 0 4px 15px rgba(230, 150, 15, 0.3);
    }

    .details-header-bar .header-title {
        font-weight: 700;
        font-size: 1.35rem;
        margin: 0;
        color: #ffffff;
        letter-spacing: -0.2px;
    }

    .details-header-bar .back-btn {
        color: #ffffff;
        font-size: 1.1rem;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.18);
    }

    .details-header-bar .back-btn:hover {
        transform: translateX(-3px);
        background: rgba(255, 255, 255, 0.3);
        color: #ffffff;
    }

    /* Hero Banner Section - Golden Amber Theme */
    .details-hero-banner {
        background: linear-gradient(135deg, #f5a623 0%, #e6960f 100%);
        color: #ffffff;
        padding: 44px 0 52px 0;
        box-shadow: 0 10px 30px rgba(230, 150, 15, 0.25);
        margin-bottom: 35px;
    }

    .details-hero-banner .verified-pill {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
        border-radius: 20px;
        padding: 6px 18px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 1px;
        display: inline-block;
        margin-bottom: 14px;
        text-transform: uppercase;
    }

    .details-hero-banner h1 {
        font-size: 2.1rem;
        font-weight: 800;
        margin-bottom: 10px;
        color: #ffffff;
        letter-spacing: -0.5px;
    }

    .details-hero-banner p {
        font-size: 1.05rem;
        color: rgba(255, 255, 255, 0.92);
        margin: 0;
        line-height: 1.5;
        max-width: 720px;
    }

    /* Service Content Card - Golden Amber Theme */
    .info-card {
        background: #ffffff;
        border-radius: 24px;
        padding: 30px;
        margin-bottom: 32px;
        box-shadow: 0 6px 20px rgba(230, 150, 15, 0.06);
        border: 1px solid #fde8b0;
    }

    .info-card .card-heading {
        font-size: 1.35rem;
        font-weight: 800;
        color: #222222;
        margin-bottom: 14px;
    }

    .info-card .card-body-text {
        font-size: 0.98rem;
        color: #555555;
        line-height: 1.65;
        margin-bottom: 20px;
    }

    .info-card .trust-footer {
        border-top: 1px solid #fde8b0;
        padding-top: 16px;
        margin-top: 16px;
        font-size: 0.92rem;
        color: #c97d00;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Expert Section Title */
    .expert-section-title {
        font-size: 1.4rem;
        font-weight: 800;
        color: #222222;
        margin-bottom: 24px;
    }

    /* Responsive Expert Cards Grid - Golden Amber Theme */
    .expert-card {
        background: #ffffff;
        border-radius: 20px;
        padding: 20px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border: 1px solid #fde8b0;
        box-shadow: 0 4px 15px rgba(230, 150, 15, 0.05);
        transition: all 0.3s ease;
    }

    .expert-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 28px rgba(230, 150, 15, 0.2);
        border-color: #f5a623;
    }

    .expert-avatar-box {
        width: 60px;
        height: 60px;
        min-width: 60px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 14px;
        border: 2px solid #f5a623;
        background: #fff9ed;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .expert-avatar-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .expert-info .expert-name {
        font-size: 1.05rem;
        font-weight: 700;
        color: #222222;
        margin-bottom: 2px;
    }

    .expert-info .expert-name i {
        color: #0288d1;
        font-size: 0.85rem;
        margin-left: 6px;
    }

    .expert-info .expert-skills {
        font-size: 0.85rem;
        color: #666666;
        margin-bottom: 2px;
    }

    .expert-info .expert-exp {
        font-size: 0.8rem;
        color: #888888;
        margin: 0;
    }

    .expert-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #fde8b0;
    }

    .expert-price {
        font-size: 0.95rem;
        font-weight: 700;
        color: #2e7d32;
    }

    .btn-connect-expert {
        background: linear-gradient(90deg, #f5a623 0%, #e6960f 100%);
        color: #ffffff !important;
        border-radius: 20px;
        padding: 7px 20px;
        font-weight: 700;
        font-size: 0.88rem;
        border: none;
        box-shadow: 0 4px 12px rgba(230, 150, 15, 0.3);
        display: inline-block;
        text-decoration: none !important;
    }

    .btn-connect-expert:hover {
        color: #ffffff !important;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(230, 150, 15, 0.45);
    }
</style>

<div class="consultation-details-wrapper">
    <!-- Header Bar -->
    <div class="details-header-bar">
        <div class="container d-flex align-items-center justify-content-between" style="max-width: 1280px;">
            <div class="d-flex align-items-center">
                <a href="javascript:history.back()" class="back-btn mr-3" title="Back">
                    <i class="fa fa-arrow-left"></i>
                </a>
                <h1 class="header-title">{{ $serviceName }}</h1>
            </div>
            <div class="text-white font-20">
                <i class="fa-solid fa-user-group"></i>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <div class="details-hero-banner">
        <div class="container" style="max-width: 1280px;">
            <span class="verified-pill">{{ $serviceInfo['tag'] }}</span>
            <h1>{{ $serviceName }}</h1>
            <p>{{ $serviceInfo['sub'] }}</p>
        </div>
    </div>

    <!-- Main Content Container (Max-Width 1280px) -->
    <div class="container" style="max-width: 1280px;">
        <!-- About Service Card -->
        <div class="info-card">
            <h2 class="card-heading">About This {{ str_contains(strtolower($serviceName), 'healing') ? 'Healing Service' : 'Service' }}</h2>
            <div class="card-body-text rich-text">{{ \App\Support\RichText::html($serviceInfo['about']) }}</div>
            <style>
                .rich-text ul, .rich-text ol { padding-left: 1.2rem; margin: 0 0 1rem; }
                .rich-text ul { list-style: disc; }
                .rich-text li { margin-bottom: .4rem; }
                .rich-text p { margin-bottom: .8rem; }
                .rich-text h2, .rich-text h3, .rich-text h4 { font-size: 1.1rem; font-weight: 700; margin: 1rem 0 .5rem; }
            </style>

            <div class="trust-footer">
                <i class="fa-solid fa-circle-check"></i>
                <span>100% Confidential & Certified {{ str_contains(strtolower($serviceName), 'healing') ? 'Reiki Masters' : 'Experts' }}</span>
            </div>
        </div>

        <!-- Verified Experts Responsive 3-Column Grid -->
        <h2 class="expert-section-title">Verified {{ str_contains(strtolower($serviceName), 'healing') ? 'Reiki Healers' : 'Experts' }} ({{ $serviceName }})</h2>

        <div class="row mb-5">
            @forelse($astrologers as $astro)
            <div class="col-lg-4 col-md-6 col-12 mb-4">
                <div class="expert-card">
                    <div class="d-flex align-items-center">
                        <div class="expert-avatar-box">
                            @if($astro->profileImage)
                                <img src="/{{ $astro->profileImage }}" alt="{{ $astro->name }}">
                            @else
                                <i class="fa-solid fa-user font-20 text-muted"></i>
                            @endif
                        </div>
                        <div class="expert-info">
                            <div class="expert-name">
                                {{ $astro->name }}
                                <i class="fa-solid fa-circle-check" title="Verified Expert"></i>
                            </div>
                            <div class="expert-skills">{{ $astro->allSkill ?? 'Astrology, Vedic' }}</div>
                            <div class="expert-exp"><i class="fa-solid fa-briefcase mr-1"></i> {{ $astro->experienceInYears ?? '5' }}+ Yrs Exp</div>
                        </div>
                    </div>

                    <div class="expert-card-footer">
                        <span class="expert-price">₹{{ $astro->charge ?? '15' }}/min</span>
                        <a href="javascript:void(0)" class="btn-connect-expert trigger-connect-modal" data-astro-name="{{ $astro->name }}" data-astro-id="{{ $astro->id }}">Connect Now</a>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12 text-center py-5">
                <p class="text-muted font-16">Verified experts for {{ $serviceName }} will be available shortly.</p>
            </div>
            @endforelse
        </div>
    </div>
            </a>
        </div>
    </div>
</div>

<!-- Connect Options Modal -->
<div class="modal fade" id="connectModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 400px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 24px; overflow: hidden;">
            <div class="modal-header bg-warning text-dark py-3 border-0">
                <h5 class="modal-title font-weight-bold mb-0">
                    <i class="fa-solid fa-comments mr-2"></i> Connect Options
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center p-4">
                <h6 class="font-weight-bold mb-3" id="connectAstroName" style="font-size: 1.1rem; color: #222222;">Connect with Astrologer</h6>
                <p class="text-muted font-14 mb-4">Select your preferred mode of consultation below.</p>
                
                <div class="d-flex flex-column">
                    <a id="connectChatBtn" href="#" class="btn btn-warning font-weight-bold py-2 rounded-pill shadow-sm mb-3">
                        <i class="fa-solid fa-comments mr-2"></i> Chat Now
                    </a>
                    <a id="connectCallBtn" href="#" class="btn btn-dark font-weight-bold py-2 rounded-pill shadow-sm">
                        <i class="fa-solid fa-phone mr-2"></i> Call Now
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('.trigger-connect-modal').click(function() {
        var name = $(this).data('astro-name');
        var chatUrl = "{{ route('front.chatList') }}?s=" + encodeURIComponent(name);
        var callUrl = "{{ route('front.talkList') }}?s=" + encodeURIComponent(name);

        $('#connectAstroName').text("Connect with " + name);
        $('#connectChatBtn').attr('href', chatUrl);
        $('#connectCallBtn').attr('href', callUrl);

        $('#connectModal').modal('show');
    });
});
</script>
@endsection
