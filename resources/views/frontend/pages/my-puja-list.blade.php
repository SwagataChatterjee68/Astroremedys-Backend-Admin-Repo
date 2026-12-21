@extends('frontend.layout.master')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

    .pl-page {
        background: #FFF8CC !important;
        min-height: 90vh;
        padding: 36px 0 80px;
        font-family: 'Inter', sans-serif;
    }

    /* ─── Hero Banner ─── */
    .pl-hero {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        border-radius: 28px;
        padding: 40px 44px;
        position: relative;
        overflow: hidden;
        margin-bottom: 32px;
        box-shadow: 0 20px 60px rgba(251, 192, 45, 0.35) !important;
    }
    .pl-hero::before {
        content: '';
        position: absolute; top: -60px; right: -60px;
        width: 260px; height: 260px; border-radius: 50%;
        background: rgba(0,0,0,0.05);
    }
    .pl-hero::after {
        content: '';
        position: absolute; bottom: -80px; left: -40px;
        width: 300px; height: 300px; border-radius: 50%;
        background: rgba(0,0,0,0.03);
    }
    .pl-hero-icon {
        width: 68px; height: 68px;
        background: rgba(0,0,0,0.12);
        border-radius: 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 28px; color: #000;
        margin-bottom: 18px;
        backdrop-filter: blur(10px);
    }
    .pl-hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: 2.2rem; font-weight: 800;
        color: #000000 !important; margin: 0 0 6px; letter-spacing: -0.5px;
    }
    .pl-hero p { color: #000000 !important; font-size: 0.97rem; margin: 0; font-weight: 700 !important; }
    .pl-hero-badge {
        position: absolute; top: 32px; right: 40px;
        background: rgba(0,0,0,0.08);
        border: 1.5px solid rgba(0,0,0,0.2);
        border-radius: 50px; padding: 8px 22px;
        color: #000000 !important; font-size: 13px; font-weight: 800 !important;
        backdrop-filter: blur(10px); z-index: 1;
    }

    /* ─── Section Label ─── */
    .pl-section-label {
        display: flex; align-items: center; gap: 12px; margin-bottom: 20px;
    }
    .pl-section-label .label-pill {
        background: linear-gradient(180deg, #FBC02D, #FFA000) !important;
        width: 6px; height: 28px; border-radius: 4px;
    }
    .pl-section-label h2 { font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0; }

    /* ─── Puja Card ─── */
    .pl-puja-card {
        background: #FFFDF0 !important;
        border-radius: 22px;
        border: 1.5px solid #F7E580 !important;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        padding: 24px 28px;
        margin-bottom: 18px;
        transition: all 0.25s ease;
        position: relative; overflow: hidden;
    }
    .pl-puja-card::before {
        content: '';
        position: absolute; left: 0; top: 0; bottom: 0;
        width: 5px;
        background: linear-gradient(180deg, #FBC02D, #FFA000) !important;
        border-radius: 5px 0 0 5px;
    }
    .pl-puja-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 40px rgba(251,192,45,0.25);
        border-color: #FBC02D !important;
    }

    /* Top Row */
    .pl-card-top {
        display: flex; align-items: flex-start; gap: 18px; flex-wrap: wrap;
    }
    .pl-puja-icon {
        width: 56px; height: 56px;
        background: #FFFDE6 !important;
        border-radius: 16px;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; color: #d78b00 !important; flex-shrink: 0;
    }
    .pl-puja-main { flex: 1; min-width: 200px; }
    .pl-puja-name {
        font-size: 1.08rem; font-weight: 800; color: #0f172a;
        margin-bottom: 4px;
    }
    .pl-astro-name {
        font-size: 0.85rem; color: #64748b;
        display: flex; align-items: center; gap: 6px;
    }
    .pl-astro-name i { color: #d78b00 !important; }

    /* Badges Row */
    .pl-badges {
        display: flex; flex-wrap: wrap; gap: 10px;
        margin-top: 14px; padding-top: 14px;
        border-top: 1.5px dashed #F7E580 !important;
        align-items: center;
    }
    .pl-badge {
        display: inline-flex; align-items: center; gap: 6px;
        background: #FFFDF0; border: 1px solid #F7E580;
        border-radius: 30px; padding: 6px 14px;
        font-size: 0.8rem; font-weight: 700; color: #7c3a00;
    }
    .pl-badge i { color: #d78b00 !important; font-size: 11px; }
    .pl-badge.price { background: #fff0f0; border-color: #ffc5c5; color: #c0392b; }
    .pl-badge.price i { color: #e53e3e; }
    .pl-badge.status-ok { background: #e8f5e9; border-color: #a5d6a7; color: #1b5e20; }
    .pl-badge.status-warn { background: #FFFDE6; border-color: #F7E580; color: #d78b00; }

    /* Broadcast Link */
    .pl-broadcast-wrap { margin-top: 14px; }
    .pl-broadcast-label {
        font-size: 0.78rem; font-weight: 700; color: #94a3b8;
        text-transform: uppercase; letter-spacing: 0.5px;
        margin-bottom: 6px;
    }
    .pl-broadcast-link {
        display: inline-flex; align-items: center; gap: 8px;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important; text-decoration: none !important;
        border-radius: 30px; padding: 8px 20px;
        font-weight: 800; font-size: 13px;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
        transition: all 0.2s ease; position: relative;
    }
    .pl-broadcast-link:hover {
        transform: translateY(-2px);
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 8px 22px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }
    .pl-broadcast-live-dot {
        width: 8px; height: 8px; border-radius: 50%;
        background: #000;
        box-shadow: 0 0 0 2px rgba(0,0,0,0.2);
        animation: livePulse 1.2s ease-in-out infinite;
        display: inline-block; flex-shrink: 0;
    }
    @keyframes livePulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.5; transform: scale(1.3); }
    }
    .pl-broadcast-soon {
        font-size: 0.82rem; color: #94a3b8;
        display: flex; align-items: center; gap: 6px;
    }

    /* Package Link */
    .pl-pkg-link {
        display: inline-flex; align-items: center; gap: 6px;
        color: #000000 !important; font-weight: 700; font-size: 13px;
        cursor: pointer; text-decoration: none !important;
        background: #FFFDE6 !important; border-radius: 20px; padding: 5px 14px;
        border: 1px solid #F7E580 !important; transition: all 0.2s ease;
    }
    .pl-pkg-link:hover { background: #FBC02D !important; color: #000000 !important; }

    /* Refund & Actions */
    .pl-refund-btn {
        background: linear-gradient(135deg, #f59e0b, #d97706) !important;
        color: #fff !important; border: none !important;
        border-radius: 30px !important; padding: 8px 20px !important;
        font-weight: 600 !important; font-size: 13px !important;
        box-shadow: 0 4px 14px rgba(245,158,11,0.3) !important;
        transition: all 0.2s ease !important; cursor: pointer;
    }
    .pl-refund-btn:hover { transform: translateY(-2px) !important; box-shadow: 0 8px 22px rgba(245,158,11,0.45) !important; }

    .pl-refunded-badge {
        display: inline-flex; align-items: center; gap: 5px;
        background: #e8f5e9; color: #1b5e20;
        border-radius: 30px; padding: 6px 14px;
        font-size: 0.8rem; font-weight: 600;
    }

    /* ─── Empty State ─── */
    .pl-empty {
        background: #fff; border-radius: 24px;
        border: 2px dashed #ffd0b0; text-align: center; padding: 70px 30px;
    }
    .pl-empty-icon {
        width: 90px; height: 90px;
        background: linear-gradient(135deg, #fff3e0, #ffe0cc);
        border-radius: 50%; margin: 0 auto 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 36px; color: #e65100;
    }
    .pl-empty h4 { font-size: 1.2rem; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
    .pl-empty p { font-size: 0.9rem; color: #64748b; margin-bottom: 24px; }
    .pl-empty-cta {
        display: inline-flex; align-items: center; gap: 8px;
        background: linear-gradient(135deg, #ff6b00, #e65100);
        color: #fff !important; text-decoration: none !important;
        border-radius: 30px; padding: 12px 28px;
        font-weight: 700; font-size: 14px;
        box-shadow: 0 8px 24px rgba(230,81,0,0.28);
        transition: all 0.22s ease;
    }
    .pl-empty-cta:hover { transform: translateY(-2px); box-shadow: 0 14px 32px rgba(230,81,0,0.38); }

    /* ─── Package Modal ─── */
    #packageDetailsModal .modal-content {
        border-radius: 24px !important; border: none !important; overflow: hidden;
    }
    #packageDetailsModal .modal-header {
        background: linear-gradient(135deg, #ff6b00, #e65100); padding: 22px 28px;
    }
    #packageDetailsModal .modal-body { padding: 28px; }
    #packageDetailsModal .modal-footer { border-top: 1px solid #f1f5f9; padding: 16px 28px; }
    .pkg-detail-row {
        display: flex; align-items: flex-start; gap: 12px;
        padding: 12px 0; border-bottom: 1px solid #f8f4f0;
    }
    .pkg-detail-row:last-child { border-bottom: none; }
    .pkg-detail-icon {
        width: 36px; height: 36px; border-radius: 10px;
        background: #fff3e0; color: #e65100;
        display: flex; align-items: center; justify-content: center;
        font-size: 14px; flex-shrink: 0;
    }
    .pkg-detail-label { font-size: 0.78rem; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; }
    .pkg-detail-value { font-size: 0.95rem; color: #0f172a; font-weight: 600; margin-top: 2px; }

    @media (max-width: 576px) {
        .pl-hero { padding: 28px 24px; }
        .pl-hero h1 { font-size: 1.6rem; }
        .pl-hero-badge { display: none; }
        .pl-card-top { gap: 12px; }
        .pl-badges { gap: 8px; }
    }
</style>

@section('content')

<!-- Breadcrumb -->
<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container" style="max-width: 1280px;">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize;">
                    <span class="text-white breadcrumbs">
                        <a href="{{ route('front.astrologerindex') }}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i>
                        <a href="{{ route('front.getAstrologerChat') }}" style="color:white;text-decoration:none" class="breadcrumbtext">My Puja List</a>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Main Page -->
<div class="pl-page">
    <div class="container" style="max-width:1100px;">

        {{-- Hero --}}
        <div class="pl-hero">
            <div class="pl-hero-icon"><i class="fa-solid fa-fire-flame-curved"></i></div>
            <h1>My Puja List</h1>
            <p>View your booked puja services, live broadcast links, and package details.</p>
            <div class="pl-hero-badge">
                <i class="fa-solid fa-om mr-1"></i> Sacred Rituals
            </div>
        </div>

        {{-- Section Label --}}
        <div class="pl-section-label">
            <div class="label-pill"></div>
            <h2>Booked Pujas</h2>
        </div>

        {{-- Puja Cards --}}
        @if ($astrologerPujaList->isEmpty())
            <div class="pl-empty">
                <div class="pl-empty-icon"><i class="fa-solid fa-fire-flame-simple"></i></div>
                <h4>No Pujas Booked Yet</h4>
                <p>You haven't booked any puja services yet. Explore available pujas and book your first one.</p>
                <a href="{{ route('front.pujaCategory') }}" class="pl-empty-cta">
                    <i class="fa-solid fa-magnifying-glass"></i> Explore Pujas
                </a>
            </div>
        @else
            @foreach ($astrologerPujaList as $pujadata)
                @if (!empty($pujadata))
                <div class="pl-puja-card">
                    <div class="pl-card-top">
                        <div class="pl-puja-icon">
                            <i class="fa-solid fa-fire-flame-curved"></i>
                        </div>
                        <div class="pl-puja-main">
                            <div class="pl-puja-name">{{ $pujadata->puja_name }}</div>
                            <div class="pl-astro-name">
                                <i class="fa-solid fa-user-tie"></i>
                                <span>{{ $pujadata->astrologer->name ?? 'Astrologer not assigned yet' }}</span>
                            </div>
                        </div>

                        {{-- Action on the right --}}
                        <div class="d-flex align-items-start" style="margin-left:auto; gap:10px; flex-wrap:wrap; justify-content:flex-end;">
                            @if($pujadata->pujabroadcast == 'Incomplete Puja' && $pujadata->puja_refund_status != true)
                                <button class="pl-refund-btn refundBtn btn" data-puja-id="{{ $pujadata->id }}">
                                    <i class="fa-solid fa-rotate-left mr-1"></i> Get Refund
                                </button>
                            @elseif($pujadata->puja_refund_status != false)
                                <div class="pl-refunded-badge">
                                    <i class="fa-solid fa-circle-check"></i> Refunded
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Info Badges --}}
                    <div class="pl-badges">
                        {{-- Price --}}
                        <div class="pl-badge price">
                            <i class="fa-solid fa-indian-rupee-sign"></i>
                            @if(systemflag('walletType') == 'Coin')
                                <img src="{{ asset($coinIcon) }}" alt="coin" width="13"> {{ number_format($pujadata->order_total_price, 2) }}
                            @else
                                ₹{{ number_format($pujadata->order_total_price, 2) }}
                            @endif
                        </div>

                        {{-- Date --}}
                        @php $startDateTime = \Carbon\Carbon::parse($pujadata->puja_start_datetime); @endphp
                        <div class="pl-badge">
                            <i class="fa-regular fa-calendar-days"></i>
                            {{ $startDateTime->format('d M Y, h:i a') }}
                        </div>

                        {{-- Duration --}}
                        <div class="pl-badge">
                            <i class="fa-regular fa-clock"></i>
                            {{ $pujadata->puja_duration }} mins
                        </div>

                        {{-- Package --}}
                        @if($pujadata->package)
                        <a class="pl-pkg-link"
                           data-toggle="modal" data-target="#packageDetailsModal"
                           data-package="{{ json_encode($pujadata->package) }}">
                            <i class="fa-solid fa-box-open"></i>
                            {{ $pujadata->package->title ?? 'View Package' }}
                        </a>
                        @endif
                    </div>

                    {{-- Broadcast Link --}}
                    <div class="pl-broadcast-wrap">
                        <div class="pl-broadcast-label"><i class="fa-solid fa-tower-broadcast mr-1"></i> Puja Broadcast</div>
                        @if(empty($pujadata->astrologer->name))
                            <div class="pl-broadcast-soon">
                                <i class="fa-regular fa-clock"></i> Link will be available once an astrologer is assigned.
                            </div>
                        @else
                            @if($pujadata->pujabroadcast && $pujadata->pujabroadcast !== 'Incomplete Puja')
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="pl-broadcast-link">
                                        <span class="pl-broadcast-live-dot"></span>
                                        {!! $pujadata->pujabroadcast !!}
                                    </span>
                                </div>
                            @else
                                <div class="pl-broadcast-soon">
                                    <i class="fa-regular fa-clock"></i> Broadcast link will appear closer to the puja date.
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
                @endif
            @endforeach
        @endif

    </div>
</div>

<!-- Package Details Modal -->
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
                <div id="packageDetailsContent"></div>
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

    $('a[data-toggle="modal"][data-target="#packageDetailsModal"]').click(function () {
        var packageData = $(this).data('package');
        if (!packageData) return;

        var walletHtml = `@if(systemflag('walletType') == 'Coin')<img src="{{ asset($coinIcon) }}" alt="coin" width="14">@else₹@endif`;

        var content = `
            <div class="pkg-detail-row">
                <div class="pkg-detail-icon"><i class="fa-solid fa-tag"></i></div>
                <div>
                    <div class="pkg-detail-label">Package Name</div>
                    <div class="pkg-detail-value">${packageData.title}</div>
                </div>
            </div>
            <div class="pkg-detail-row">
                <div class="pkg-detail-icon"><i class="fa-solid fa-indian-rupee-sign"></i></div>
                <div>
                    <div class="pkg-detail-label">Price</div>
                    <div class="pkg-detail-value">${walletHtml} ${packageData.package_price}</div>
                </div>
            </div>
            <div class="pkg-detail-row">
                <div class="pkg-detail-icon"><i class="fa-solid fa-users"></i></div>
                <div>
                    <div class="pkg-detail-label">Persons</div>
                    <div class="pkg-detail-value">${packageData.person} person(s)</div>
                </div>
            </div>`;

        if (packageData.description && Array.isArray(packageData.description) && packageData.description.length > 0) {
            content += `
            <div class="pkg-detail-row">
                <div class="pkg-detail-icon"><i class="fa-solid fa-list-check"></i></div>
                <div style="flex:1;">
                    <div class="pkg-detail-label">Description</div>
                    <ul class="mb-0 pl-3 mt-1" style="color:#374151; font-size:0.9rem; line-height:1.8;">`;
            packageData.description.forEach(function (desc) {
                content += `<li>${desc}</li>`;
            });
            content += `</ul></div></div>`;
        }

        $('#packageDetailsContent').html(content);
    });

    $(document).on('click', '.refundBtn', function (e) {
        e.preventDefault();
        if (!confirm('Are you sure you want to request a refund for this puja?')) return false;
        var pujaId = $(this).data('puja-id');
        $.ajax({
            url: '{{ route('getPujaRefund') }}',
            type: 'POST',
            data: { id: pujaId },
            success: function (response) {
                toastr.success('Puja Amount Refunded Successfully');
                window.location.reload();
            },
            error: function (xhr) {
                toastr.error(xhr.responseText);
            }
        });
    });

});
</script>
@endsection
