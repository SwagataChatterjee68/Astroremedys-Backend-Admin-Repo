@extends('frontend.layout.master')
@section('content')
<style>
    :root {
        --primary-orange: #ff9933;
        --dark-orange: #e65100;
        --premium-black: #202020;
    }

    .text-orange {
        color: var(--dark-orange) !important;
    }

    .bg-orange-light {
        background-color: #fff3e0;
    }

    /* Breadcrumbs */
    .astroway-breadcrumb {
        background: linear-gradient(90deg, #202020 0%, #3a3a3a 100%);
        padding: 20px 0;
        border-bottom: 2px solid var(--primary-orange);
    }

    /* Product Image */
    .product-details-img {
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        border: 1px solid #eee;
        padding: 10px;
        background: #fff;
        border-radius: 20px;
    }

    .product-details-img img {
        border-radius: 15px;
        width: 100%;
        object-fit: contain;
    }

    /* Typography */
    .product-title {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        color: #333;
        font-size: 2.2rem;
    }

    .section-title {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        position: relative;
        display: inline-block;
        padding-bottom: 10px;
    }

    .section-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 50px;
        height: 3px;
        background: var(--primary-orange);
    }

    /* Buttons */
    .btn-premium {
        background: linear-gradient(135deg, var(--primary-orange) 0%, var(--dark-orange) 100%);
        color: #fff;
        border: none;
        transition: all 0.3s ease;
        font-weight: 600;
        box-shadow: 0 4px 15px rgba(230, 81, 0, 0.2);
    }

    .btn-premium:hover {
        background: linear-gradient(135deg, var(--dark-orange) 0%, var(--primary-orange) 100%);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(230, 81, 0, 0.4);
        color: #fff;
    }

    /* FAQ Accordion */
    .accordion .card {
        border: none;
        margin-bottom: 10px;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
    }

    .accordion .card-header {
        background: #fff;
        border-bottom: 1px solid #f0f0f0;
        padding: 0;
    }

    .btn-header-link {
        color: #333;
        display: block;
        text-align: left;
        padding: 15px 20px;
        font-weight: 600;
        text-decoration: none;
        width: 100%;
    }

    .btn-header-link:hover,
    .btn-header-link:not(.collapsed) {
        color: var(--dark-orange);
        background: #fff8e1;
        text-decoration: none;
    }

    /* Recent Product Cards (Matching Products Page) */
    .product-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-radius: 15px;
        margin: 10px 0;
        color: #333;
        height: 100%;
        display: flex;
        flex-direction: column;
        background: #fff;
        border: 1px solid #f0f0f0;
    }

    .product-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        border-color: #ffe0b2;
    }

    .product-image-wrapper {
        height: 220px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #f8f9fa;
        position: relative;
        overflow: hidden;
    }

    .product-image {
        object-fit: contain;
        width: 100%;
        height: 100%;
        transition: transform 0.4s ease;
    }

    .product-card:hover .product-image {
        transform: scale(1.08);
    }
</style>

{{-- Premium Header/Breadcrumb --}}
<div class="pt-1 pb-1 d-none d-md-block astroway-breadcrumb">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-12">
                <span class="text-white">
                    <a href="{{ route('front.home') }}" class="text-white text-decoration-none"><i class="fa fa-home"></i></a>
                    <i class="fa fa-chevron-right mx-2 font-12"></i>
                    <a href="{{ route('front.getproducts') }}" class="text-white text-decoration-none">Products</a>
                    <i class="fa fa-chevron-right mx-2 font-12"></i>
                    <span class="text-orange font-weight-bold">{{ $getproductdetails->name }}</span>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row align-items-center mb-5">
        <!-- Product Image Section -->
        <div class="col-lg-6 mb-4 mb-lg-0">
            <div class="product-details-img">
                <img src="{{ Str::startsWith($getproductdetails->productImage, ['http://','https://']) ? $getproductdetails->productImage : '/' . $getproductdetails->productImage }}"
                    onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                    alt="{{ $getproductdetails->name }}"
                    class="img-fluid"
                    onclick="openImage('{{ $getproductdetails->productImage }}')" />
            </div>
        </div>

        <!-- Product Details Section -->
        <div class="col-lg-6 pl-lg-5">
            <div class="h-100">
                <div class="mb-2">
                    <span class="badge badge-warning text-white px-3 py-2 rounded-pill" style="background-color: var(--dark-orange); font-weight: 500;">
                        {{ $getproductdetails->productCategory }}
                    </span>
                </div>

                <h1 class="product-title mb-3">{{ $getproductdetails->name }}</h1>

                <div class="d-flex align-items-center mb-4">
                    <h2 class="text-orange mb-0 font-weight-bold display-4" style="font-size: 2.5rem;">
                        @if($walletType == 'coin')
                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="24" style="vertical-align: baseline;">
                        @else
                        {{ $currency['value'] }}
                        @endif
                        {{ $getproductdetails->amount }}
                    </h2>
                </div>

                <div class="description mb-4 p-3 bg-light rounded border-left border-3" style="border-color: var(--primary-orange) !important;">
                    <p class="mb-0 text-muted">Unlock the potential of your life with this carefully curated product designed to bring positivity and harmony.</p>
                </div>

                <a @if(authcheck()) href="{{ route('front.checkout', ['id' => $getproductdetails->id]) }}" @else data-toggle="modal" data-target="#loginSignUp" @endif
                    class="btn btn-premium btn-lg w-100 py-3 rounded-pill text-uppercase letter-spacing-1">
                    Buy Now <i class="fa fa-arrow-right ml-2"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="row mb-5">
        <div class="col-12">
            <div class="bg-white p-4 rounded-lg shadow-sm border">
                <h3 class="section-title mb-4">Product Overview</h3>
                <div class="text-secondary" style="line-height: 1.8; font-size: 16px;">
                    {!! nl2br(e($getproductdetails->features)) !!}
                </div>
            </div>
        </div>
    </div>

    @if(count($productfaq)>0)
    <div id="faqs" class="section mb-5">
        <h3 class="section-title mb-4">Frequently Asked Questions</h3>
        <div class="row">
            <div class="col-12">
                <div class="accordion" id="faq">
                    <?php foreach ($productfaq as $index => $faqItem): ?>
                        <div class="card mb-3">
                            <div class="card-header bg-white border-0" id="faqhead<?php echo $index + 1; ?>">
                                <h3 class="mb-0">
                                    <button class="btn btn-link btn-block text-left text-dark font-weight-bold d-flex justify-content-between align-items-center py-3"
                                        type="button" data-toggle="collapse" data-target="#faq<?php echo $index + 1; ?>"
                                        aria-expanded="false" aria-controls="faq<?php echo $index + 1; ?>"
                                        style="text-decoration: none;">
                                        {{$faqItem->question}}
                                        <i class="fa fa-chevron-down font-12 text-muted"></i>
                                    </button>
                                </h3>
                            </div>

                            <div id="faq<?php echo $index + 1; ?>" class="collapse" aria-labelledby="faqhead<?php echo $index + 1; ?>" data-parent="#faq">
                                <div class="card-body text-secondary pt-0 pb-4 px-4">
                                    {{$faqItem->answer}}
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Recent Products Section -->
    <div class="my-5 pt-4 border-top">
        <div class="text-center mb-5">
            <h2 class="font-weight-bold section-title">Recent Products</h2>
            <p class="mt-3 text-muted">
                See new products and how {{ ucfirst($appname) }} helped them find their path to happiness!
            </p>
        </div>

        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            @if (count($productlist) > 0)
            @foreach ($productlist as $key => $products)
            <div class="col mb-4">
                <div class="product-card shadow-sm rounded-4 overflow-hidden bg-white">
                    <a href="{{ route('front.getproductDetails', ['slug' => $products->slug]) }}" class="text-decoration-none position-relative product-link">
                        <div class="product-image-wrapper">
                            <img class="product-image"
                                src="{{ Str::startsWith($products->productImage, ['http://','https://']) ? $products->productImage : '/' . $products->productImage }}"
                                onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                                alt="{{ $products->name }}" />
                        </div>
                    </a>

                    <div class="d-flex flex-column justify-content-between p-3 flex-grow-1">
                        <div>
                            <h5 class="text-dark font-weight-bold mb-2" style="font-size: 16px; min-height: 40px;">
                                {{ Str::limit($products->name, 40) }}
                            </h5>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                            <span class="font-weight-bold text-orange" style="font-size: 16px;">
                                @if($walletType == 'coin')
                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15" style="vertical-align: text-bottom;">
                                @else
                                {{ $currency['value'] }}
                                @endif
                                {{ $products->amount }}
                            </span>

                            <a href="{{ route('front.getproductDetails', ['slug' => $products->slug]) }}"
                                class="btn btn-premium btn-sm rounded-pill px-3 py-1">
                                Buy Now
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
            @else
            <div class="col-12 text-center py-5">
                <h5 class="text-muted">No products found.</h5>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection