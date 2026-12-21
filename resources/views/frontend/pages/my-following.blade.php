@extends('frontend.layout.master')

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap');

    .mf-page {
        background: #FFF8CC !important;
        min-height: 90vh;
        padding: 36px 0 80px;
        font-family: 'Inter', sans-serif;
    }

    /* ─── Hero Banner ─── */
    .mf-hero {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        border-radius: 28px;
        padding: 40px 44px;
        position: relative;
        overflow: hidden;
        margin-bottom: 32px;
        box-shadow: 0 20px 60px rgba(251, 192, 45, 0.35) !important;
    }
    .mf-hero::before {
        content: '';
        position: absolute; top: -60px; right: -60px;
        width: 260px; height: 260px; border-radius: 50%;
        background: rgba(0,0,0,0.05);
    }
    .mf-hero::after {
        content: '';
        position: absolute; bottom: -80px; left: -40px;
        width: 300px; height: 300px; border-radius: 50%;
        background: rgba(0,0,0,0.03);
    }
    .mf-hero-icon {
        width: 68px; height: 68px;
        background: rgba(0,0,0,0.12);
        border-radius: 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 28px; color: #000;
        margin-bottom: 18px;
        backdrop-filter: blur(10px);
    }
    .mf-hero h1 {
        font-family: 'Playfair Display', serif;
        font-size: 2.2rem; font-weight: 800;
        color: #000000 !important; margin: 0 0 6px; letter-spacing: -0.5px;
    }
    .mf-hero p { color: #000000 !important; font-size: 0.97rem; margin: 0; font-weight: 700 !important; }
    .mf-hero-badge {
        position: absolute; top: 32px; right: 40px;
        background: rgba(0,0,0,0.08);
        border: 1.5px solid rgba(0,0,0,0.2);
        border-radius: 50px; padding: 8px 22px;
        color: #000000 !important; font-size: 13px; font-weight: 800 !important;
        backdrop-filter: blur(10px); z-index: 1;
    }

    /* ─── Section Label ─── */
    .mf-section-label {
        display: flex; align-items: center; gap: 12px; margin-bottom: 20px;
    }
    .mf-section-label .label-pill {
        background: linear-gradient(180deg, #FBC02D, #FFA000) !important;
        width: 6px; height: 28px; border-radius: 4px;
    }
    .mf-section-label h2 { font-size: 1.2rem; font-weight: 800; color: #0f172a; margin: 0; }

    /* ─── Astrologer Card ─── */
    .mf-astro-card {
        background: #FFFDF0 !important;
        border-radius: 22px;
        border: 1.5px solid #F7E580 !important;
        box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        padding: 22px 26px;
        margin-bottom: 16px;
        display: flex; align-items: center; gap: 20px;
        transition: all 0.25s ease;
        position: relative; overflow: hidden;
        text-decoration: none !important;
    }
    .mf-astro-card::before {
        content: '';
        position: absolute; left: 0; top: 0; bottom: 0;
        width: 4px;
        background: linear-gradient(180deg, #FBC02D, #FFA000) !important;
        border-radius: 4px 0 0 4px;
    }
    .mf-astro-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 40px rgba(251,192,45,0.25);
        border-color: #FBC02D !important;
        text-decoration: none !important;
    }

    .mf-avatar-wrap {
        position: relative; flex-shrink: 0;
    }
    .mf-avatar {
        width: 72px; height: 72px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #F7E580 !important;
        box-shadow: 0 4px 14px rgba(0,0,0,0.10);
    }
    .mf-online-dot {
        position: absolute; bottom: 4px; right: 2px;
        width: 14px; height: 14px;
        background: #22c55e; border-radius: 50%;
        border: 2.5px solid #fff;
        box-shadow: 0 0 0 3px rgba(34,197,94,0.2);
    }

    .mf-info { flex: 1; min-width: 0; }
    .mf-name {
        font-size: 1.05rem; font-weight: 800; color: #0f172a;
        display: flex; align-items: center; gap: 8px; margin-bottom: 6px;
    }
    .mf-name i { color: #3b82f6; font-size: 14px; }
    .mf-meta {
        font-size: 0.82rem; color: #64748b;
        display: flex; align-items: center; gap: 6px; margin-bottom: 5px;
    }
    .mf-meta img { flex-shrink: 0; }
    .mf-tag {
        display: inline-block;
        background: #FFFDE6 !important; color: #000000 !important;
        border: 1px solid #F7E580 !important;
        border-radius: 20px; padding: 3px 12px;
        font-size: 0.75rem; font-weight: 700 !important;
        margin-top: 4px; margin-right: 5px;
    }

    .mf-profile-btn {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important; border: none !important;
        border-radius: 30px !important;
        padding: 10px 22px !important;
        font-weight: 800 !important; font-size: 13px !important;
        box-shadow: 0 6px 20px rgba(251,192,45,0.35) !important;
        transition: all 0.22s ease !important;
        white-space: nowrap; flex-shrink: 0;
        text-decoration: none !important;
    }
    .mf-profile-btn:hover {
        transform: translateY(-2px) !important;
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 10px 28px rgba(255,160,0,0.45) !important;
        color: #000000 !important;
    }

    /* ─── Empty State ─── */
    .mf-empty {
        background: #fff;
        border-radius: 24px;
        border: 2px dashed #ffd0b0;
        text-align: center;
        padding: 70px 30px;
    }
    .mf-empty-icon {
        width: 90px; height: 90px;
        background: linear-gradient(135deg, #fff3e0, #ffe0cc);
        border-radius: 50%; margin: 0 auto 20px;
        display: flex; align-items: center; justify-content: center;
        font-size: 36px; color: #e65100;
    }
    .mf-empty h4 { font-size: 1.2rem; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
    .mf-empty p { font-size: 0.9rem; color: #64748b; margin-bottom: 24px; }
    .mf-empty-cta {
        display: inline-flex; align-items: center; gap: 8px;
        background: linear-gradient(135deg, #ff6b00, #e65100);
        color: #fff !important; text-decoration: none !important;
        border-radius: 30px; padding: 12px 28px;
        font-weight: 700; font-size: 14px;
        box-shadow: 0 8px 24px rgba(230,81,0,0.28);
        transition: all 0.22s ease;
    }
    .mf-empty-cta:hover { transform: translateY(-2px); box-shadow: 0 14px 32px rgba(230,81,0,0.38); }

    @media (max-width: 576px) {
        .mf-hero { padding: 28px 24px; }
        .mf-hero h1 { font-size: 1.6rem; }
        .mf-hero-badge { display: none; }
        .mf-astro-card { flex-wrap: wrap; gap: 14px; }
        .mf-profile-btn { width: 100%; text-align: center; display: block; }
    }
</style>

@section('content')

    {{-- Breadcrumb --}}
    <div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
        <div class="container" style="max-width:1280px;">
            <div class="row afterLoginDisplay">
                <div class="col-md-12 d-flex align-items-center">
                    <span style="text-transform:capitalize;">
                        <span class="text-white breadcrumbs">
                            <a href="{{ route('front.home') }}" style="color:white;text-decoration:none"><i class="fa fa-home font-18"></i></a>
                            <i class="fa fa-chevron-right"></i>
                            <a href="{{ route('front.getMyFollowing') }}" style="color:white;text-decoration:none" class="breadcrumbtext">My Followings</a>
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="mf-page">
        <div class="container" style="max-width:1100px;">

            {{-- Hero --}}
            <div class="mf-hero">
                <div class="mf-hero-icon"><i class="fa-solid fa-user-check"></i></div>
                <h1>My Followings</h1>
                <p>Astrologers you follow — get quick access to your favourites here.</p>
                <div class="mf-hero-badge">
                    <i class="fa-solid fa-heart mr-1"></i> Following List
                </div>
            </div>

            {{-- Section Label --}}
            <div class="mf-section-label">
                <div class="label-pill"></div>
                <h2>Astrologers You Follow</h2>
            </div>

            {{-- Astrologer Cards --}}
            @forelse (($getfollowing['recordList'] ?? []) as $astrologer)
                <div class="mf-astro-card">
                    <div class="mf-avatar-wrap">
                        @if (!empty($astrologer['profileImage']))
                            <img class="mf-avatar"
                                 src="{{ Str::startsWith($astrologer['profileImage'], ['http://','https://']) ? $astrologer['profileImage'] : '/' . $astrologer['profileImage'] }}"
                                 onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                                 alt="{{ $astrologer['name'] }}">
                        @else
                            <img class="mf-avatar"
                                 src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/user-img-new.png') }}"
                                 alt="{{ $astrologer['name'] }}">
                        @endif
                        <div class="mf-online-dot"></div>
                    </div>

                    <div class="mf-info">
                        <div class="mf-name">
                            {{ $astrologer['name'] }}
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                        @if(!empty($astrologer['primarySkill']))
                        <div class="mf-meta">
                            <img src="{{ asset('public/frontend/homeimage/horoscope2.svg') }}" height="14" width="14" alt="">&nbsp;
                            <span>{{ implode(' · ', array_slice(explode(',', $astrologer['primarySkill']), 0, 3)) }}</span>
                        </div>
                        @endif
                        @if(!empty($astrologer['languageKnown']))
                        <div class="mf-meta">
                            <img src="{{ asset('public/frontend/homeimage/language-icon.svg') }}" height="14" width="14" alt="">&nbsp;
                            <span>{{ implode(' · ', array_slice(explode(',', $astrologer['languageKnown']), 0, 3)) }}</span>
                        </div>
                        @endif
                        <div>
                            <span class="mf-tag"><i class="fa-solid fa-briefcase" style="font-size:10px;"></i>&nbsp;{{ $astrologer['experienceInYears'] ?? '0' }} yrs exp</span>
                        </div>
                    </div>

                    <a href="{{ route('front.astrologerDetails', ['slug' => $astrologer['slug']]) }}" class="mf-profile-btn btn">
                        <i class="fa-solid fa-circle-info mr-1"></i> View Profile
                    </a>
                </div>
            @empty
                <div class="mf-empty">
                    <div class="mf-empty-icon"><i class="fa-solid fa-user-slash"></i></div>
                    <h4>You're not following anyone yet</h4>
                    <p>Follow your favourite astrologers to get quick access and updates here.</p>
                    <a href="{{ route('front.talkList') }}" class="mf-empty-cta">
                        <i class="fa-solid fa-magnifying-glass"></i> Find Astrologers
                    </a>
                </div>
            @endforelse

        </div>
    </div>
@endsection
