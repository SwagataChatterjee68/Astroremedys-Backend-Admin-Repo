@extends('frontend.layout.master')
@section('content')
<style>
    .consultation-wrapper {
        background-color: #fff8f5;
        min-height: 90vh;
        padding-bottom: 80px;
    }

    /* Sticky Header Bar matching Golden Yellow Theme */
    .consultation-header-bar {
        position: sticky;
        top: 0;
        z-index: 1000;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 16px 0;
        box-shadow: 0 4px 15px rgba(251, 192, 45, 0.25);
    }

    .consultation-header-bar .header-title {
        font-weight: 700;
        font-size: 1.35rem;
        margin: 0;
        color: #000000 !important;
        letter-spacing: -0.2px;
    }

    .consultation-header-bar .back-btn {
        color: #000000 !important;
        font-size: 1.1rem;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(0, 0, 0, 0.1);
    }

    .consultation-header-bar .back-btn:hover {
        transform: translateX(-3px);
        background: rgba(0, 0, 0, 0.2);
        color: #000000 !important;
    }

    /* Hero Banner Section matching Golden Yellow Theme */
    .consultation-hero-banner {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 44px 0 52px 0;
        border-bottom-left-radius: 32px;
        border-bottom-right-radius: 32px;
        box-shadow: 0 10px 30px rgba(251, 192, 45, 0.25);
        margin-bottom: 35px;
    }

    .consultation-hero-banner h2 {
        font-size: 2.1rem;
        font-weight: 800;
        margin-bottom: 10px;
        color: #000000 !important;
        letter-spacing: -0.5px;
    }

    .consultation-hero-banner p {
        font-size: 1.05rem;
        color: #1a1a1a !important;
        font-weight: 600;
        margin-bottom: 28px;
        max-width: 640px;
    }

    /* Search Box */
    .consultation-search-box {
        background: #FFFDF0 !important;
        border-radius: 30px;
        padding: 12px 24px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
        border: 2px solid #F7E580 !important;
        max-width: 650px;
    }

    .consultation-search-box:focus-within {
        border-color: #FBC02D !important;
        box-shadow: 0 12px 35px rgba(251, 192, 45, 0.25);
    }

    .consultation-search-box .search-icon {
        color: #d78b00;
        font-size: 1.25rem;
        margin-right: 14px;
    }

    .consultation-search-box input {
        border: none;
        outline: none;
        box-shadow: none;
        background: transparent;
        font-size: 1rem;
        color: #222222;
        width: 100%;
        font-weight: 600;
    }

    .consultation-search-box input::placeholder {
        color: #666666;
        font-weight: 500;
    }

    /* Section Heading */
    .section-title {
        font-size: 1.5rem;
        font-weight: 800;
        color: #222222;
        margin-bottom: 24px;
    }

    /* Consultation Service Cards - Golden Yellow Grid */
    .service-card {
        background: #FFFDF0 !important;
        border-radius: 24px;
        padding: 24px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        border: 1px solid #F7E580 !important;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
        transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
        position: relative;
        overflow: hidden;
    }

    .service-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 16px 36px rgba(251, 192, 45, 0.2);
        border-color: #FBC02D !important;
    }

    .service-card-header {
        display: flex;
        align-items: flex-start;
        gap: 16px;
        margin-bottom: 16px;
    }

    .service-icon-box {
        width: 58px;
        height: 58px;
        min-width: 58px;
        border-radius: 18px;
        background: #FFFDE6 !important;
        color: #d78b00 !important;
        border: 1px solid #F7E580 !important;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }

    .service-badge {
        display: inline-block;
        background: #FFFDE6 !important;
        color: #d78b00 !important;
        border: 1px solid #F7E580 !important;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .service-title {
        font-size: 1.18rem;
        font-weight: 700;
        color: #222222;
        line-height: 1.35;
        margin-bottom: 4px;
    }

    .service-desc {
        font-size: 0.9rem;
        color: #555555;
        margin: 0;
        line-height: 1.5;
    }

    .service-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 20px;
        padding-top: 16px;
        border-top: 1px solid #F7E580 !important;
    }

    .service-price-tag {
        font-size: 0.85rem;
        font-weight: 600;
        color: #555555;
    }

    .btn-book-now {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border-radius: 25px;
        padding: 9px 24px;
        font-weight: 700;
        font-size: 0.92rem;
        border: none;
        white-space: nowrap;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35);
        transition: all 0.25s ease;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-book-now *,
    .btn-book-now i {
        color: #000000 !important;
        font-weight: 700 !important;
    }

    .btn-book-now:hover {
        transform: translateY(-2px);
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 8px 20px rgba(255, 160, 0, 0.45);
        color: #000000 !important;
    }
</style>

<div class="consultation-wrapper">
    <!-- Sticky Header Bar -->
    <div class="consultation-header-bar">
        <div class="container d-flex align-items-center justify-content-between" style="max-width: 1280px;">
            <div class="d-flex align-items-center">
                <a href="javascript:history.back()" class="back-btn mr-3" title="Back">
                    <i class="fa fa-arrow-left"></i>
                </a>
                <h1 class="header-title">Consultation with Experts</h1>
            </div>
            <div class="text-white font-20">
                <i class="fa-solid fa-user-group"></i>
            </div>
        </div>
    </div>

    <!-- Hero Banner Section -->
    <div class="consultation-hero-banner">
        <div class="container" style="max-width: 1280px;">
            <h2>Connect With Verified Experts</h2>
            <p>Choose a specialized consultation service below for personalized 1-on-1 guidance</p>

            <!-- Search Box -->
            <div class="consultation-search-box">
                <i class="fa fa-search search-icon"></i>
                <input type="text" id="consultationSearchInput" placeholder="Search consultation services..." onkeyup="filterConsultationList()">
            </div>
        </div>
    </div>

    <!-- Main Responsive Grid Container (Max-Width 1280px) -->
    <div class="container mt-4" style="max-width: 1280px;">
        <h2 class="section-title">Consultation Services</h2>

        <div id="consultationListContainer" class="row">
            @if(isset($categories) && count($categories) > 0)
                @foreach($categories as $cat)
                <div class="col-lg-4 col-md-6 col-12 consultation-item-node mb-4" data-title="{{ $cat->name }}">
                    <div class="service-card">
                        <div>
                            <div class="service-card-header">
                                <div class="service-icon-box">
                                    @if(!empty($cat->image))
                                        <img src="{{ Str::startsWith($cat->image, ['http://','https://']) ? $cat->image : asset($cat->image) }}" alt="{{ $cat->name }}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 16px;" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <i class="fa-solid fa-star" style="display:none;"></i>
                                    @else
                                        <i class="fa-solid fa-star"></i>
                                    @endif
                                </div>
                                <div>
                                    <span class="service-badge">Verified Consultation</span>
                                    <div class="service-title">{{ $cat->name }}</div>
                                </div>
                            </div>
                            <p class="service-desc">Personalized 1-on-1 {{ $cat->name }} Consultation with verified experts.</p>
                        </div>
                        <div class="service-card-footer">
                            <span class="service-price-tag"><i class="fa-solid fa-user-check mr-1"></i> Top Experts</span>
                            <a href="{{ route('front.consultationDetails') }}?service={{ urlencode($cat->name) }}" class="btn-book-now">
                                Book Now <i class="fa-solid fa-arrow-right font-12 ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                @endforeach
            @else
                @php
                    $defaultTypes = [
                        'Vedic Astrology',
                        'Nadi Astrology',
                        'Kundli Matching',
                        'Numerology',
                        'Tarot Reading',
                        'Vastu Consultation',
                        'Lal Kitab Astrology',
                        'Prashna Kundali',
                        'Mobile Number Numerology',
                        'Reiki Healing',
                        'Wristwatch Analysis',
                        'Signature Analysis',
                        'Palmistry',
                        'Psychic Reading'
                    ];
                @endphp
                @foreach($defaultTypes as $typeName)
                <div class="col-lg-4 col-md-6 col-12 consultation-item-node mb-4" data-title="{{ $typeName }}">
                    <div class="service-card">
                        <div>
                            <div class="service-card-header">
                                <div class="service-icon-box">
                                    <i class="fa-solid fa-star"></i>
                                </div>
                                <div>
                                    <span class="service-badge">Verified Consultation</span>
                                    <div class="service-title">{{ $typeName }}</div>
                                </div>
                            </div>
                            <p class="service-desc">Personalized 1-on-1 {{ $typeName }} Consultation with verified experts.</p>
                        </div>
                        <div class="service-card-footer">
                            <span class="service-price-tag"><i class="fa-solid fa-user-check mr-1"></i> Top Experts</span>
                            <a href="{{ route('front.consultationDetails') }}?service={{ urlencode($typeName) }}" class="btn-book-now">
                                Book Now <i class="fa-solid fa-arrow-right font-12 ml-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
                @endforeach
            @endif
        </div>

        <!-- Empty state when no service matches search -->
        <div id="noConsultationFound" class="text-center py-5 d-none">
            <i class="fa fa-search text-muted mb-3 font-32"></i>
            <p class="text-muted font-16 mb-0">No matching consultation service found.</p>
        </div>
    </div>
</div>

<script>
    // Live Search Filter Function
    function filterConsultationList() {
        const query = document.getElementById('consultationSearchInput').value.toLowerCase().trim();
        const items = document.querySelectorAll('.consultation-item-node');
        let visibleCount = 0;

        items.forEach(item => {
            const title = item.getAttribute('data-title') ? item.getAttribute('data-title').toLowerCase() : item.innerText.toLowerCase();
            if (title.includes(query)) {
                item.classList.remove('d-none');
                visibleCount++;
            } else {
                item.classList.add('d-none');
            }
        });

        const emptyMsg = document.getElementById('noConsultationFound');
        if (visibleCount === 0) {
            emptyMsg.classList.remove('d-none');
        } else {
            emptyMsg.classList.add('d-none');
        }
    }
</script>
@endsection
