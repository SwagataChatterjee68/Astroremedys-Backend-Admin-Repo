@extends('frontend.astrologers.layout.master')
@section('content')
<style>
    /* Premium Page Styles */
    :root {
        --primary-orange: #ff9933;
        --dark-orange: #e65100;
        --premium-black: #202020;
        --premium-dark: #3a3a3a;
        --soft-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    }

    .bg-premium-header {
        background: linear-gradient(90deg, var(--premium-black) 0%, var(--premium-dark) 100%) !important;
        border-bottom: 2px solid var(--primary-orange);
    }

    .cat-heading {
        font-family: 'Playfair Display', serif;
        font-weight: 700 !important;
        color: #333;
    }

    .text-orange {
        color: var(--dark-orange) !important;
    }

    .text-orange-gradient {
        background: linear-gradient(135deg, var(--primary-orange) 0%, var(--dark-orange) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    /* Horoscope Card Premium */
    .horoscope-card {
        background: #fff8e1;
        border: 1px solid #ffe0b2;
        transition: all 0.3s ease;
        border-radius: 16px;
        padding: 20px;
        height: 100%;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    .horoscope-card:hover {
        transform: translateY(-7px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.08);
        border-color: #ffe0b2;
    }

    .horoscope-card img {
        transition: transform 0.4s ease;
        filter: drop-shadow(0 5px 10px rgba(0, 0, 0, 0.05));
    }

    .horoscope-card:hover img {
        transform: scale(1.08) rotate(3deg);
    }

    .sign-name {
        font-family: 'Playfair Display', serif;
        font-size: 18px;
        font-weight: 600;
        margin-top: 15px;
        color: #333;
        transition: color 0.3s;
    }

    .horoscope-card:hover .sign-name {
        color: var(--dark-orange);
    }

    /* Sub-header banner */
    .astroway-menu {
        background: #fdfdfd;
        border-bottom: 1px solid #eee;
    }

    /* Text styling */
    .heading {
        font-family: 'Playfair Display', serif;
        color: #333;
        font-weight: 700;
        margin-bottom: 20px;
    }

    p {
        color: #666;
        line-height: 1.7;
    }
</style>

{{-- Breadcrumb --}}
<div class="pt-1 pb-1 bg-premium-header d-none d-md-block astroway-breadcrumb">
    <div class="container">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize; ">
                    <span class="text-white breadcrumbs">
                        <a href="{{route('front.astrologerindex')}}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i> <a href="#"
                            style="color:white;text-decoration:none">Horoscope </a>
                        <i class="fa fa-chevron-right"></i> Daily Horoscope
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

{{-- Title Banner --}}
<div class="astroway-menu pt-3 pb-3">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-8 col-md-6 d-flex align-items-center text-left">
                <h1 class="">
                    <span class="d-block cat-heading font-24 mb-0">Free Horoscope</span>
                </h1>
            </div>
            <div class="col-4 col-md-6 text-right compatibility py-2 py-md-0">
                <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60"
                    viewBox="0 0 69.828 69.828">
                    <g data-name="calendar (3)">
                        <path data-name="Path 81075"
                            d="M60.518 10.474a4.655 4.655 0 0 0-4.655-4.655H54.7V9.31a2.328 2.328 0 0 1-2.328 2.328h-2.329a2.328 2.328 0 0 0 2.328-2.328V2.328a2.328 2.328 0 1 0-4.655 0v3.491H41.9V9.31a2.328 2.328 0 0 1-2.328 2.328h-2.33A2.328 2.328 0 0 0 39.57 9.31V2.328a2.328 2.328 0 1 0-4.655 0v3.491h-6.984V9.31a2.328 2.328 0 0 1-2.331 2.328h-2.324A2.328 2.328 0 0 0 25.6 9.31V2.328a2.328 2.328 0 0 0-4.655 0v3.491h-5.816V9.31a2.328 2.328 0 0 1-2.329 2.328h-2.326A2.328 2.328 0 0 0 12.8 9.31V2.328a2.328 2.328 0 1 0-4.655 0v3.491h-3.49A4.655 4.655 0 0 0 0 10.474v6.983h60.518Z"
                            fill="#e65100"></path>
                        <path data-name="Path 81076"
                            d="M57.024 44.224a12.8 12.8 0 1 0 12.8 12.8 12.8 12.8 0 0 0-12.8-12.8Zm0 15.129a2.312 2.312 0 0 1-.842-.163l-4.249 3.4-1.455-1.818 4.253-3.4a2.223 2.223 0 0 1 1.131-2.348v-7.309h2.328v7.309a2.321 2.321 0 0 1-1.166 4.329Z"
                            fill="#e65100"></path>
                        <path data-name="Path 81077"
                            d="M4.655 62.846H43.06a15.131 15.131 0 0 1 8.146-19.785h-5.818v-6.983h6.983v6.557a14.9 14.9 0 0 1 8.147-.316V19.785H0v38.406a4.654 4.654 0 0 0 4.655 4.655Zm40.733-39.57h6.983v6.983h-6.983Zm-12.8 0h6.983v6.983h-6.985Zm0 12.8h6.983v6.983h-6.985Zm0 12.8h6.983v6.983h-6.985Zm-12.8-25.6h6.983v6.983h-6.986Zm0 12.8h6.983v6.983h-6.986Zm0 12.8h6.983v6.983h-6.986Zm-12.8-25.6h6.983v6.983H6.983Zm0 12.8h6.983v6.983H6.983Zm0 12.8h6.983v6.983H6.983Z" fill="#ff9933">
                        </path>
                    </g>
                </svg>
            </div>
        </div>
    </div>
</div>

<div class="ds-head-populararticle bg-white cat-pages">
    <div class="container">
        <div class="row py-3">
            <div class="col-12 col-md-12 mt-4 cat-pages-hide">
                <h2 class="cat-heading mb-4 text-center">Today’s <span class="text-orange">Horoscope</span></h2>
                <p class="text-center mb-5" style="max-width: 800px; margin: 0 auto;">Confused about how your day would turn out to be? Find out if today is the day to
                    make big decisions. Read your Daily Horoscope forecast and get insights regarding different aspects
                    of your life to plan your day better.</p>

                <div class="row pt-2">
                    @foreach ($gethoroscopesign['recordList'] as $horoscopesign)
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2 mb-4">
                        <a href="{{route('front.astrologers.dailyHoroscope',['slug' => $horoscopesign['slug']])}}"
                            title="{{$horoscopesign['name']}}" class="text-decoration-none">
                            <div class="horoscope-card">
                                <div class="mb-2">
                                    <img style="height: 90px; width:90px; object-fit: contain;" src="{{$horoscopesign['image']}}"
                                        alt="{{$horoscopesign['name']}}">
                                </div>
                                <div class="text-center">
                                    <p class="sign-name mb-0">{{$horoscopesign['name']}}</p>
                                </div>
                            </div>
                        </a>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>


<div class="container py-5 border-top">
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <h2 class="heading text-center">Why Should You Check Your Horoscope Daily? </h2>
            <div class="text-muted">
                <p>If today is the right day for new beginnings? Or if this day will have opportunities or challenges in
                    store?</p>
                <p>Every day is like a new page in the book of our life. While some days are for hustle, on some days all
                    you need to do is take a back seat and let situations reveal their outcome. What if there is a way from
                    which you can get clarity about your day ahead and know what needs to be done. The daily Horoscope of an
                    individual is a prediction about what different situations in your life such as regarding career,
                    health, relationship, etc. are going to be like.</p>
                <p>The position of celestial bodies like the Sun, the Moon, and planets change frequently and they often
                    enter into new Houses and Zodiac signs leaving the former ones. With this movement, the life situations
                    of an individual also get affected.</p>
                <p>Daily Horoscope is created by deeply analyzing the position and effect of the celestial bodies on a
                    particular day and how it affects different aspects of the life of an individual.</p>
                <p>Your Daily Horoscope can help you decipher upcoming challenges and reveal opportunities coming towards
                    you. You get better clarity about the roadblocks that are restricting you to get peace of mind and
                    success. These predictions give you greater confidence about your day ahead and help you steer your life
                    in the right direction by making the right decisions.</p>
            </div>
        </div>
    </div>
</div>
@endsection