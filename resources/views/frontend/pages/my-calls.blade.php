@extends('frontend.layout.master')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

    .mc-page {
        background: #FFF8CC !important;
        min-height: 90vh;
        padding: 36px 0 80px;
        font-family: 'Inter', sans-serif;
    }

    /* ─── Hero Banner ─── */
    .mc-hero {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        border-radius: 28px;
        padding: 40px 44px;
        position: relative;
        overflow: hidden;
        margin-bottom: 32px;
        box-shadow: 0 20px 60px rgba(251, 192, 45, 0.35) !important;
    }
    .mc-hero::before {
        content: '';
        position: absolute;
        top: -60px; right: -60px;
        width: 260px; height: 260px;
        border-radius: 50%;
        background: rgba(0,0,0,0.05);
    }
    .mc-hero::after {
        content: '';
        position: absolute;
        bottom: -80px; left: -40px;
        width: 300px; height: 300px;
        border-radius: 50%;
        background: rgba(0,0,0,0.03);
    }
    .mc-hero-icon {
        width: 68px; height: 68px;
        background: rgba(0,0,0,0.12);
        border-radius: 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 28px; color: #000;
        margin-bottom: 18px;
        backdrop-filter: blur(10px);
    }
    .mc-hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: 2.2rem; font-weight: 800;
        color: #000000 !important; margin: 0 0 6px;
        letter-spacing: -0.5px;
    }
    .mc-hero p {
        color: #000000 !important;
        font-size: 0.97rem; margin: 0;
        font-weight: 700 !important;
    }
    .mc-hero-badge {
        position: absolute; top: 32px; right: 40px;
        background: rgba(0,0,0,0.08);
        border: 1.5px solid rgba(0,0,0,0.2);
        border-radius: 50px;
        padding: 8px 22px;
        color: #000000 !important; font-size: 13px; font-weight: 800 !important;
        backdrop-filter: blur(10px);
        z-index: 1;
    }

    /* ─── Section Label ─── */
    .mc-section-label {
        display: flex; align-items: center; gap: 12px;
        margin-bottom: 20px;
    }
    .mc-section-label .label-pill {
        background: linear-gradient(90deg, #FBC02D, #FFA000) !important;
        width: 6px; height: 28px;
        border-radius: 4px;
    }
    .mc-section-label h2 {
        font-size: 1.2rem; font-weight: 800;
        color: #0f172a; margin: 0;
    }

    /* ─── Call Card ─── */
    .mc-call-card {
        background: #FFFDF0 !important;
        border-radius: 20px;
        border: 1.5px solid #F7E580 !important;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        padding: 22px 26px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 20px;
        transition: all 0.25s ease;
        position: relative;
        overflow: hidden;
    }
    .mc-call-card::before {
        content: '';
        position: absolute; left: 0; top: 0; bottom: 0;
        width: 4px;
        background: linear-gradient(180deg, #FBC02D, #FFA000) !important;
        border-radius: 4px 0 0 4px;
    }
    .mc-call-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 35px rgba(251, 192, 45, 0.25);
        border-color: #FBC02D !important;
    }

    .mc-call-icon {
        width: 54px; height: 54px;
        border-radius: 16px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px; flex-shrink: 0;
    }
    .mc-call-icon.audio { background: #FFFDE6 !important; color: #d78b00 !important; }
    .mc-call-icon.video { background: linear-gradient(135deg, #e8f5e9, #c8e6c9); color: #2e7d32; }

    .mc-call-info { flex: 1; min-width: 0; }
    .mc-call-title {
        font-size: 0.97rem; font-weight: 800;
        color: #0f172a; margin-bottom: 4px;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .mc-call-meta {
        font-size: 0.82rem; color: #64748b;
        display: flex; align-items: center; gap: 14px; flex-wrap: wrap;
        margin-top: 3px;
    }
    .mc-call-meta i { color: #d78b00 !important; }

    .mc-call-status {
        display: inline-flex; align-items: center; gap: 5px;
        background: #e8f5e9; color: #1b5e20;
        border-radius: 30px; padding: 4px 12px;
        font-size: 0.78rem; font-weight: 600;
        margin-top: 8px;
    }

    .mc-deduction {
        text-align: right; flex-shrink: 0;
    }
    .mc-deduction .amount {
        font-size: 1.05rem; font-weight: 800;
        color: #d78b00 !important;
    }
    .mc-deduction .label {
        font-size: 0.75rem; color: #94a3b8;
        margin-top: 2px;
    }

    .mc-review-btn {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border-radius: 30px !important;
        padding: 9px 22px !important;
        font-weight: 800 !important; font-size: 13px !important;
        border: none !important;
        box-shadow: 0 6px 20px rgba(251, 192, 45, 0.35) !important;
        transition: all 0.22s ease !important;
        white-space: nowrap; flex-shrink: 0;
    }
    .mc-review-btn:hover {
        transform: translateY(-2px) !important;
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 10px 28px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }

    /* ─── Empty State ─── */
    .mc-empty {
        background: #fff;
        border-radius: 24px;
        border: 2px dashed #ffd0b0;
        text-align: center;
        padding: 70px 30px;
    }
    .mc-empty-icon {
        width: 90px; height: 90px;
        background: linear-gradient(135deg, #fff3e0, #ffe0cc);
        border-radius: 50%; margin: 0 auto 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 36px; color: #e65100;
    }
    .mc-empty h4 { font-size: 1.2rem; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
    .mc-empty p { font-size: 0.9rem; color: #64748b; margin-bottom: 24px; }
    .mc-empty-cta {
        display: inline-flex; align-items: center; gap: 8px;
        background: linear-gradient(135deg, #ff6b00, #e65100);
        color: #fff !important; text-decoration: none !important;
        border-radius: 30px; padding: 12px 28px;
        font-weight: 700; font-size: 14px;
        box-shadow: 0 8px 24px rgba(230,81,0,0.28);
        transition: all 0.22s ease;
    }
    .mc-empty-cta:hover { transform: translateY(-2px); box-shadow: 0 14px 32px rgba(230,81,0,0.38); }

    /* ─── Review Modal ─── */
    #reviewmodal .modal-content {
        border-radius: 24px !important;
        border: none !important;
        overflow: hidden;
    }
    #reviewmodal .modal-header {
        background: linear-gradient(135deg, #ff6b00, #e65100);
        padding: 22px 28px;
    }
    #reviewmodal .modal-body { padding: 28px; }

    .star-rating-modern { display: flex; gap: 8px; justify-content: center; margin: 10px 0 20px; }
    .star-rating-modern input { display: none; }
    .star-rating-modern label {
        font-size: 32px; color: #d1d5db; cursor: pointer;
        transition: color 0.15s, transform 0.15s;
    }
    .star-rating-modern input:checked ~ label,
    .star-rating-modern label:hover,
    .star-rating-modern label:hover ~ label { color: #f59e0b; }
    .star-rating-modern label:hover { transform: scale(1.15); }

    .mc-textarea {
        border-radius: 14px !important;
        border: 1.5px solid #e2e8f0 !important;
        font-size: 0.9rem !important;
        padding: 12px 16px !important;
        resize: none !important;
        transition: border-color 0.2s !important;
    }
    .mc-textarea:focus {
        border-color: #ff6b00 !important;
        box-shadow: 0 0 0 3px rgba(255,107,0,0.12) !important;
        outline: none !important;
    }
    .mc-submit-btn {
        background: linear-gradient(135deg, #ff6b00, #e65100);
        color: #fff; border: none;
        border-radius: 30px; padding: 13px;
        font-weight: 700; font-size: 15px;
        width: 100%;
        box-shadow: 0 8px 24px rgba(230,81,0,0.28);
        transition: all 0.22s ease;
        cursor: pointer;
    }
    .mc-submit-btn:hover { transform: translateY(-2px); box-shadow: 0 14px 32px rgba(230,81,0,0.38); }

    @media (max-width: 576px) {
        .mc-hero { padding: 28px 24px; }
        .mc-hero h1 { font-size: 1.6rem; }
        .mc-hero-badge { display: none; }
        .mc-call-card { flex-wrap: wrap; gap: 14px; }
        .mc-deduction { width: 100%; text-align: left; }
    }
</style>

@section('content')
@php $userId = authcheck()['id']; @endphp

    {{-- Breadcrumb --}}
    <div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
        <div class="container" style="max-width:1280px;">
            <div class="row afterLoginDisplay">
                <div class="col-md-12 d-flex align-items-center">
                    <span style="text-transform:capitalize;">
                        <span class="text-white breadcrumbs">
                            <a href="{{ route('front.home') }}" style="color:white;text-decoration:none"><i class="fa fa-home font-18"></i></a>
                            <i class="fa fa-chevron-right"></i>
                            <a href="{{ route('front.getMyCall') }}" style="color:white;text-decoration:none" class="breadcrumbtext">My Calls</a>
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="mc-page">
        <div class="container" style="max-width:1100px;">

            {{-- Hero --}}
            <div class="mc-hero">
                <div class="mc-hero-icon"><i class="fa-solid fa-phone-volume"></i></div>
                <h1>My Calls</h1>
                <p>Your complete call consultation history with astrologers.</p>
                <div class="mc-hero-badge">
                    <i class="fa-solid fa-clock-rotate-left mr-1"></i> Call History
                </div>
            </div>

            {{-- Section Label --}}
            <div class="mc-section-label">
                <div class="label-pill"></div>
                <h2>Recent Call Sessions</h2>
            </div>

            {{-- Call Cards --}}
            @forelse (($getUserById['recordList'][0]['callRequest']['callHistory'] ?? []) as $calldata)
                @if (!empty($calldata))
                    @php $isAudio = ($calldata['call_type'] == 10); @endphp
                    <div class="mc-call-card">
                        <div class="mc-call-icon {{ $isAudio ? 'audio' : 'video' }}">
                            <i class="fa-solid {{ $isAudio ? 'fa-phone' : 'fa-video' }}"></i>
                        </div>
                        <div class="mc-call-info">
                            <div class="mc-call-title">
                                {{ $isAudio ? 'Audio' : 'Video' }} Call with <strong>{{ $calldata['astrologerName'] }}</strong>
                            </div>
                            <div class="mc-call-meta">
                                <span><i class="fa-regular fa-clock"></i> {{ date('d M Y, h:i a', strtotime($calldata['created_at'])) }}</span>
                                <span><i class="fa-regular fa-hourglass-half"></i> {{ $calldata['totalMin'] }} min</span>
                            </div>
                            <div class="mc-call-status">
                                <span style="width:7px;height:7px;border-radius:50%;background:#22c55e;display:inline-block;"></span> Completed
                            </div>
                        </div>
                        <div class="mc-deduction">
                            <div class="amount">
                                (-)&nbsp;@if($walletType == 'coin')<img src="{{ asset($coinIcon) }}" alt="coin" width="15">@else{{ $currency['value'] }}@endif {{ number_format($calldata['deduction'],2) }}
                            </div>
                            <div class="label">Deducted</div>
                        </div>
                        @if (!empty($calldata['can_review']))
                        <a href="javascript:void(0)" data-toggle="modal" data-target="#reviewmodal"
                           class="mc-review-btn reviewBtn btn"
                           data-astrologer-id="{{ $calldata['astrologerId'] }}"
                           data-service-type="{{ $calldata['review_service_type'] ?? ($isAudio ? 'audio_call' : 'video_call') }}"
                           data-transaction-id="{{ $calldata['review_transaction_id'] ?? $calldata['id'] }}">
                            <i class="fa-solid fa-star mr-1"></i> Review
                        </a>
                        @elseif (!empty($calldata['is_reviewed']))
                        <span class="mc-review-btn btn disabled"><i class="fa-solid fa-star mr-1"></i> Reviewed</span>
                        @endif
                    </div>
                @endif
            @empty
                <div class="mc-empty">
                    <div class="mc-empty-icon"><i class="fa-solid fa-phone-slash"></i></div>
                    <h4>No Call History Yet</h4>
                    <p>You haven't made any calls with astrologers yet. Start a session to get guidance.</p>
                    <a href="{{ route('front.talkList') }}" class="mc-empty-cta">
                        <i class="fa-solid fa-phone"></i> Talk to an Astrologer
                    </a>
                </div>
            @endforelse

        </div>
    </div>

    {{-- Review Modal --}}
    <div id="reviewmodal" class="modal fade" role="dialog">
        <div class="modal-dialog modal-sm h-100 d-flex align-items-center">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header">
                    <h4 class="modal-title font-weight-bold font-18 text-white">
                        <i class="fa-solid fa-star text-warning mr-1"></i> Rate Your Experience
                    </h4>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="Review">
                        <input type="hidden" name="userId" id="userId" value="{{ $userId }}">
                        <input type="hidden" id="astrologerId" name="astrologer_id" value="">
                        <input type="hidden" id="reviewServiceType" name="service_type" value="">
                        <input type="hidden" id="reviewTransactionId" name="service_transaction_id" value="">

                        <p class="text-center text-muted font-13 mb-0">How was your session?</p>

                        <div class="star-rating-modern" id="starRating">
                            <input type="radio" id="s5" name="rating" value="5"><label for="s5">&#9733;</label>
                            <input type="radio" id="s4" name="rating" value="4"><label for="s4">&#9733;</label>
                            <input type="radio" id="s3" name="rating" value="3"><label for="s3">&#9733;</label>
                            <input type="radio" id="s2" name="rating" value="2"><label for="s2">&#9733;</label>
                            <input type="radio" id="s1" name="rating" value="1"><label for="s1">&#9733;</label>
                        </div>

                        <div class="form-group">
                            <label class="font-weight-bold text-dark font-13">Share your experience</label>
                            <textarea class="form-control mc-textarea" id="review" name="review" rows="3" placeholder="Tell others about your session..."></textarea>
                        </div>

                        <button type="button" class="mc-submit-btn" id="addReview">
                            <i class="fa-solid fa-paper-plane mr-2"></i> Submit Review
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    $(document).ready(function () {
        $('.reviewBtn').click(function () {
            $('#astrologerId').val($(this).data('astrologer-id'));
            $('#reviewServiceType').val($(this).data('service-type'));
            $('#reviewTransactionId').val($(this).data('transaction-id'));
        });

        // Star rating hover fix (RTL radios workaround)
        $('#starRating label').on('mouseover', function () {
            $(this).prevAll('label').addBack().css('color', '#f59e0b');
            $(this).nextAll('label').css('color', '#d1d5db');
        }).on('mouseout', function () {
            var checked = $('#starRating input:checked');
            if (checked.length) {
                checked.prevAll('input').addBack().each(function () {
                    $('label[for="' + $(this).attr('id') + '"]').css('color', '#f59e0b');
                });
            } else {
                $('#starRating label').css('color', '#d1d5db');
            }
        });
        $('#starRating input').on('change', function () {
            $('#starRating label').css('color', '#d1d5db');
            $(this).prevAll('input').addBack().each(function () {
                $('label[for="' + $(this).attr('id') + '"]').css('color', '#f59e0b');
            });
        });

        $('#addReview').click(function (e) {
            e.preventDefault();
            var formData = $('#Review').serialize();
            $.ajax({
                url: '{{ route("api.addUserReview") }}',
                type: 'POST',
                data: formData,
                success: function (response) {
                    toastr.success('Review submitted successfully!');
                    $('#reviewmodal').modal('hide');
                    setTimeout(function () { window.location.reload(); }, 1500);
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Failed to submit review. Please try again.';
                    toastr.error(msg);
                }
            });
        });
    });
</script>
@endsection
