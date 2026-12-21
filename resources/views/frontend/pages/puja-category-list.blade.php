@extends('frontend.layout.master')

@section('content')
<style>
    .pujalist-wrapper {
        background-color: #fff8f5;
        min-height: 90vh;
        padding-bottom: 80px;
    }

    /* Sticky Header Bar matching Golden Yellow Theme */
    .pujalist-header-bar {
        position: sticky;
        top: 0;
        z-index: 1000;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 16px 0;
        box-shadow: 0 4px 15px rgba(251, 192, 45, 0.25);
    }

    .pujalist-header-bar .header-title {
        font-weight: 700;
        font-size: 1.35rem;
        margin: 0;
        color: #000000 !important;
        letter-spacing: -0.2px;
    }

    /* Responsive 3-Column Grid Layout */
    .pujalist-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 28px;
        padding: 24px 0;
    }

    @media (max-width: 991px) {
        .pujalist-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }
    }

    @media (max-width: 576px) {
        .pujalist-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }

    .scard {
        background: #FFFDF0 !important;
        border-radius: 24px;
        overflow: hidden;
        border: 1px solid #F7E580 !important;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
        transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
        display: flex;
        flex-direction: column;
        height: 100%;
        position: relative;
    }

    .scard:hover {
        transform: translateY(-5px);
        box-shadow: 0 16px 36px rgba(251, 192, 45, 0.2);
        border-color: #FBC02D !important;
    }

    .scard-img-wrapper {
        position: relative;
        height: 220px;
        overflow: hidden;
        background: #FFFDE6;
    }

    .scard-img-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s ease;
    }

    .scard:hover .scard-img-wrapper img {
        transform: scale(1.08);
    }

    .scard-body {
        padding: 24px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        justify-content: space-between;
        text-align: center;
    }

    .scard-title {
        font-size: 1.2rem;
        font-weight: 700;
        color: #222222;
        margin-bottom: 8px;
        line-height: 1.35;
        transition: color 0.3s;
    }

    .scard:hover .scard-title {
        color: #d78b00;
    }

    .scard-divider {
        width: 44px;
        height: 3px;
        background: linear-gradient(90deg, #FBC02D, #FFA000) !important;
        margin: 12px auto 20px auto;
        border-radius: 2px;
    }

    .btn-select-puja {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 10px 25px;
        border-radius: 30px;
        font-weight: 700;
        font-size: 0.92rem;
        letter-spacing: 0.5px;
        transition: all 0.3s ease;
        width: 100%;
        text-decoration: none !important;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35);
    }

    .btn-select-puja *,
    .btn-select-puja i {
        color: #000000 !important;
        font-weight: 700 !important;
    }

    .btn-select-puja:hover {
        transform: translateY(-2px);
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 8px 20px rgba(255, 160, 0, 0.45);
        color: #000000 !important;
    }

    .btn-select-puja i {
        margin-left: 8px;
        transition: transform 0.3s ease;
    }

    .btn-select-puja:hover i {
        transform: translateX(4px);
    }
</style>

<div class="pujalist-wrapper">
    <!-- Sticky Header Bar -->
    <div class="pujalist-header-bar mb-4">
        <div class="container d-flex align-items-center justify-content-between" style="max-width: 1280px;">
            <h1 class="header-title mb-0">Select Puja Category</h1>
            <div class="text-white font-20"><i class="fa-solid fa-gopuram"></i></div>
        </div>
    </div>

    <!-- Responsive Container (Max-Width 1280px) -->
    <div class="container mb-5" style="max-width: 1280px;">
        @if($pujaCategories->isEmpty())
        <div class="d-flex flex-column align-items-center justify-content-center py-5">
            <img src="{{ asset('public/frontend/homeimage/360.png') }}" alt="No Puja Found" class="img-fluid mb-4" style="max-width: 250px; opacity: 0.8;" />
            <h3 class="font-weight-bold text-muted">No Puja Categories Found!</h3>
            <p class="text-muted">Please check back later for updated listings.</p>
        </div>
        @else
        <div class="pujalist-grid">
            @foreach ($pujaCategories as $category)
            @php
            $image = $category->image;
            $firstImage = !empty($image) ? $image : 'path/to/default/image.jpg';
            $imageUrl = Str::startsWith($firstImage, ['http://','https://']) ? $firstImage : '/' . $firstImage;
            @endphp

            <div class="scard">
                <div class="scard-img-wrapper">
                    <img src="{{ $imageUrl }}"
                        onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                        alt="{{ $category->name }}"
                        loading="lazy" />
                </div>

                <div class="scard-body">
                    <div>
                        <h3 class="scard-title">{{$category->name}}</h3>
                        <div class="scard-divider"></div>
                    </div>

                    <div class="puja-footer text-center">
                        <a href="{{route('front.pujaList',$category->id)}}" class="btn-select-puja">
                            Select <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-5 text-center pb-5">
            {{ $pujaCategories->links() }}
        </div>
        @endif
    </div>
</div>

@endsection