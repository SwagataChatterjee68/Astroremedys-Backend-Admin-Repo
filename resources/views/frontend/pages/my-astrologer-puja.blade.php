@extends('frontend.layout.master')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

    .mp-page {
        background: #FFF8CC !important;
        min-height: 90vh;
        padding: 36px 0 80px;
        font-family: 'Inter', sans-serif;
    }

    /* ─── Hero Banner ─── */
    .mp-hero {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        border-radius: 28px;
        padding: 40px 44px;
        position: relative;
        overflow: hidden;
        margin-bottom: 32px;
        box-shadow: 0 20px 60px rgba(251, 192, 45, 0.35) !important;
    }
    .mp-hero::before {
        content: '';
        position: absolute; top: -60px; right: -60px;
        width: 260px; height: 260px; border-radius: 50%;
        background: rgba(0,0,0,0.05);
    }
    .mp-hero::after {
        content: '';
        position: absolute; bottom: -80px; left: -40px;
        width: 300px; height: 300px; border-radius: 50%;
        background: rgba(0,0,0,0.03);
    }
    .mp-hero-icon {
        width: 68px; height: 68px;
        background: rgba(0,0,0,0.12);
        border-radius: 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 28px; color: #000;
        margin-bottom: 18px;
        backdrop-filter: blur(10px);
    }
    .mp-hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: 2.2rem; font-weight: 800;
        color: #000000 !important; margin: 0 0 6px; letter-spacing: -0.5px;
    }
    .mp-hero p { color: #000000 !important; font-size: 0.97rem; margin: 0; font-weight: 700 !important; }
    .mp-hero-badge {
        position: absolute; top: 32px; right: 40px;
        background: rgba(0,0,0,0.08);
        border: 1.5px solid rgba(0,0,0,0.2);
        border-radius: 50px; padding: 8px 22px;
        color: #000000 !important; font-size: 13px; font-weight: 800 !important;
        backdrop-filter: blur(10px); z-index: 1;
    }

    /* ─── Section Label ─── */
    .mp-section-label {
        display: flex; align-items: center; gap: 12px; margin-bottom: 20px;
    }
    .mp-section-label .label-pill {
        background: linear-gradient(180deg, #FBC02D, #FFA000) !important;
        width: 6px; height: 28px; border-radius: 4px;
    }
    .mp-section-label h2 { font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0; }

    /* ─── Puja Card ─── */
    .mp-card {
        background: #FFFDF0 !important;
        border-radius: 22px;
        border: 1.5px solid #F7E580 !important;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        padding: 24px 28px;
        margin-bottom: 18px;
        transition: all 0.25s ease;
        position: relative; overflow: hidden;
    }
    .mp-card::before {
        content: '';
        position: absolute; left: 0; top: 0; bottom: 0;
        width: 5px;
        background: linear-gradient(180deg, #FBC02D, #FFA000) !important;
        border-radius: 5px 0 0 5px;
    }
    .mp-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 40px rgba(251,192,45,0.25);
        border-color: #FBC02D !important;
    }

    /* Card Top Row */
    .mp-card-top {
        display: flex; align-items: flex-start; gap: 18px; flex-wrap: wrap;
    }
    .mp-puja-icon {
        width: 56px; height: 56px;
        background: #FFFDE6 !important;
        border-radius: 16px;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; color: #d78b00 !important; flex-shrink: 0;
    }
    .mp-puja-main { flex: 1; min-width: 180px; }
    .mp-puja-name {
        font-size: 1.08rem; font-weight: 800; color: #0f172a; margin-bottom: 4px;
    }
    .mp-astro-name {
        font-size: 0.84rem; color: #64748b;
        display: flex; align-items: center; gap: 6px;
    }
    .mp-astro-name i { color: #d78b00 !important; }

    /* Badges Row */
    .mp-badges {
        display: flex; flex-wrap: wrap; gap: 10px;
        margin-top: 14px; padding-top: 14px;
        border-top: 1.5px dashed #F7E580 !important;
        align-items: center;
    }
    .mp-badge {
        display: inline-flex; align-items: center; gap: 6px;
        background: #FFFDF0; border: 1px solid #F7E580;
        border-radius: 30px; padding: 6px 14px;
        font-size: 0.8rem; font-weight: 700; color: #7c3a00;
    }
    .mp-badge i { color: #d78b00 !important; font-size: 11px; }
    .mp-badge.price { background: #fff0f0; border-color: #ffc5c5; color: #c0392b; }
    .mp-badge.price i { color: #e53e3e; }

    /* Purchase Button */
    .mp-purchase-btn {
        display: inline-flex; align-items: center; gap: 7px;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important; text-decoration: none !important;
        border-radius: 30px; padding: 10px 22px;
        font-weight: 800; font-size: 13px;
        box-shadow: 0 6px 20px rgba(251,192,45,0.35) !important;
        transition: all 0.22s ease;
        border: none; white-space: nowrap; flex-shrink: 0;
    }
    .mp-purchase-btn:hover {
        transform: translateY(-2px);
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 10px 28px rgba(255,160,0,0.45) !important;
        color: #000000 !important;
    }

    /* ─── Empty State ─── */
    .mp-empty {
        background: #FFFDF0 !important; border-radius: 24px;
        border: 2px dashed #F7E580 !important; text-align: center; padding: 70px 30px;
    }
    .mp-empty-icon {
        width: 90px; height: 90px;
        background: #FFFDE6 !important;
        border-radius: 50%; margin: 0 auto 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 36px; color: #d78b00 !important;
    }
    .mp-empty h4 { font-size: 1.2rem; font-weight: 800; color: #0f172a; margin-bottom: 8px; }
    .mp-empty p { font-size: 0.9rem; color: #64748b; margin-bottom: 24px; }
    .mp-empty-cta {
        display: inline-flex; align-items: center; gap: 8px;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important; text-decoration: none !important;
        border-radius: 30px; padding: 12px 28px;
        font-weight: 800; font-size: 14px;
        box-shadow: 0 8px 24px rgba(251,192,45,0.35) !important;
        transition: all 0.22s ease;
    }
    .mp-empty-cta:hover { transform: translateY(-2px); background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important; color: #000000 !important; }

    /* ─── Package Modal ─── */
    #packageDetailsModal .modal-content {
        border-radius: 24px !important; border: none !important; overflow: hidden; background: #FFFDF0 !important;
    }
    #packageDetailsModal .modal-header {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important; color: #000000 !important; padding: 22px 28px;
    }
    #packageDetailsModal .modal-body { padding: 28px; background: #FFFDF0 !important; }
    #packageDetailsModal .modal-footer { border-top: 1px solid #f1f5f9; padding: 16px 28px; }
    .pkg-row {
        display: flex; align-items: flex-start; gap: 12px;
        padding: 12px 0; border-bottom: 1px solid #f8f4f0;
    }
    .pkg-row:last-child { border-bottom: none; }
    .pkg-row-icon {
        width: 36px; height: 36px; border-radius: 10px;
        background: #fff3e0; color: #e65100;
        display: flex; align-items: center; justify-content: center;
        font-size: 14px; flex-shrink: 0;
    }
    .pkg-row-label { font-size: 0.78rem; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; }
    .pkg-row-value { font-size: 0.95rem; color: #0f172a; font-weight: 600; margin-top: 2px; }

    @media (min-width: 1199px) { .container { max-width: 1300px !important; } }
    .inpage table td { white-space: unset !important; }

    @media (max-width: 576px) {
        .mp-hero { padding: 28px 24px; }
        .mp-hero h1 { font-size: 1.6rem; }
        .mp-hero-badge { display: none; }
        .mp-card-top { flex-wrap: wrap; gap: 12px; }
        .mp-badges { gap: 8px; }
    }
</style>

@section('content')

{{-- Breadcrumb --}}
<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize;">
                    <span class="text-white breadcrumbs">
                        <a href="{{ route('front.astrologerindex') }}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i>
                        <a href="{{ route('front.getAstrologerChat') }}" style="color:white;text-decoration:none">My Puja List</a>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="mp-page">
    <div class="container">

        {{-- Hero --}}
        <div class="mp-hero">
            <div class="mp-hero-icon"><i class="fa-solid fa-fire-flame-curved"></i></div>
            <h1>My Puja</h1>
            <p>Browse and book available puja services from top astrologers.</p>
            <div class="mp-hero-badge">
                <i class="fa-solid fa-om mr-1"></i> Sacred Rituals
            </div>
        </div>

        {{-- Section Label --}}
        <div class="mp-section-label">
            <div class="label-pill"></div>
            <h2>Available Puja Services</h2>
        </div>

        {{-- Puja Cards --}}
        @if ($astrologerPujaList->isEmpty())
            <div class="mp-empty">
                <div class="mp-empty-icon"><i class="fa-solid fa-fire-flame-simple"></i></div>
                <h4>No Puja Found</h4>
                <p>There are currently no puja services listed. Please check back later.</p>
                <a href="{{ route('front.home') }}" class="mp-empty-cta">
                    <i class="fa-solid fa-house"></i> Back to Home
                </a>
            </div>
        @else
            @foreach ($astrologerPujaList as $pujadata)
                @if (!empty($pujadata))
                <div class="mp-card">
                    <div class="mp-card-top">
                        <div class="mp-puja-icon">
                            <i class="fa-solid fa-fire-flame-curved"></i>
                        </div>
                        <div class="mp-puja-main">
                            <div class="mp-puja-name">{{ $pujadata->puja_title }}</div>
                            <div class="mp-astro-name">
                                <i class="fa-solid fa-user-tie"></i>
                                <span>{{ $pujadata->astrologername ?? 'Astrologer not assigned yet' }}</span>
                            </div>
                        </div>

                        {{-- Purchase button --}}
                        <a href="{{ route('front.pujacheckout', ['slug' => $pujadata->astrologerslug, 'id' => $pujadata->id]) }}"
                           class="mp-purchase-btn" style="margin-left:auto;">
                            <i class="fa-solid fa-cart-shopping"></i> Purchase
                        </a>
                    </div>

                    {{-- Info Badges --}}
                    <div class="mp-badges">
                        {{-- Price --}}
                        <div class="mp-badge price">
                            <i class="fa-solid fa-tag"></i>
                            (-) @if($walletType == 'coin')
                                <img src="{{ asset($coinIcon) }}" alt="coin" width="13">
                            @else
                                {{ $currency['value'] }}
                            @endif
                            {{ number_format($pujadata->puja_price, 2) }}
                        </div>

                        {{-- Date --}}
                        <div class="mp-badge">
                            <i class="fa-regular fa-calendar-days"></i>
                            {{ date('d M Y, h:i a', strtotime($pujadata->puja_start_datetime)) }}
                        </div>

                        {{-- Duration --}}
                        <div class="mp-badge">
                            <i class="fa-regular fa-clock"></i>
                            {{ $pujadata->puja_duration }} mins
                        </div>
                    </div>
                </div>
                @endif
            @endforeach
        @endif

    </div>
</div>

{{-- Package Details Modal (kept for compatibility) --}}
<div class="modal fade" id="packageDetailsModal" tabindex="-1" role="dialog" aria-labelledby="packageDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header">
                <h4 class="modal-title font-weight-bold text-white font-18" id="packageDetailsModalLabel">
                    <i class="fa-solid fa-box-open mr-2"></i> Package Details
                </h4>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="packageDetailsContent" class="p-1"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn font-weight-bold px-4 text-white"
                    style="background:linear-gradient(135deg,#ff6b00,#e65100);border-radius:30px;border:none;"
                    data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
$(document).ready(function () {
    $('a[data-toggle="modal"]').click(function () {
        var packageData = $(this).data('package');
        if (!packageData) return;

        var walletHtml = `@if($walletType == 'coin')<img src="{{ asset($coinIcon) }}" alt="coin" width="14">@else{{ $currency['value'] }}@endif`;

        var content = `
            <div class="pkg-row">
                <div class="pkg-row-icon"><i class="fa-solid fa-tag"></i></div>
                <div><div class="pkg-row-label">Package Name</div><div class="pkg-row-value">${packageData.title}</div></div>
            </div>
            <div class="pkg-row">
                <div class="pkg-row-icon"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                <div><div class="pkg-row-label">Price</div><div class="pkg-row-value">${walletHtml} ${packageData.package_price}</div></div>
            </div>
            <div class="pkg-row">
                <div class="pkg-row-icon"><i class="fa-solid fa-users"></i></div>
                <div><div class="pkg-row-label">Persons</div><div class="pkg-row-value">${packageData.person} person(s)</div></div>
            </div>`;

        if (packageData.description && Array.isArray(packageData.description) && packageData.description.length > 0) {
            content += `<div class="pkg-row"><div class="pkg-row-icon"><i class="fa-solid fa-list-check"></i></div><div style="flex:1;"><div class="pkg-row-label">Description</div><ul class="mb-0 pl-3 mt-1" style="color:#374151;font-size:0.9rem;line-height:1.8;">`;
            packageData.description.forEach(function (desc) { content += `<li>${desc}</li>`; });
            content += `</ul></div></div>`;
        }

        $('#packageDetailsContent').html(content);
    });
});
</script>
@endsection
