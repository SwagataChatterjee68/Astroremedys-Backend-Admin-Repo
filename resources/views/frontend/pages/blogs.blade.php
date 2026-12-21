@extends('frontend.layout.master')

@section('content')
<style>
    /* Modern Astrologer Blog Page Styling */
    .blog-page-wrapper {
        background-color: var(--theme-base, #fff8f5) !important;
        min-height: 85vh;
        padding-bottom: 70px;
    }

    .astroway-breadcrumb {
        background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
        padding: 12px 0 !important;
        box-shadow: 0 4px 12px rgba(230, 81, 0, 0.15);
    }

    .astroway-breadcrumb .breadcrumbtext {
        font-weight: 700;
        font-size: 15px;
    }

    .blog-hero-section {
        background: #FFF8CC !important;
        border-bottom: 1px solid #F7E580 !important;
        padding: 40px 0 35px 0 !important;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04) !important;
    }

    .blog-hero-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 800 !important;
        font-size: 2.2rem !important;
        color: #0f172a !important;
        letter-spacing: -0.5px;
    }

    .blog-hero-sub {
        font-size: 1rem;
        color: #64748b;
        max-width: 600px;
        margin: 10px auto 0 auto;
    }

    /* Blog Card Elevation */
    .blog-card {
        background: #FFFDF0 !important;
        border: 1px solid #F7E580 !important;
        border-radius: 20px !important;
        overflow: hidden !important;
        transition: all 0.35s cubic-bezier(0.165, 0.84, 0.44, 1) !important;
        height: 100% !important;
        display: flex !important;
        flex-direction: column !important;
        box-shadow: 0 6px 20px rgba(230, 81, 0, 0.05) !important;
    }

    .blog-card:hover {
        transform: translateY(-6px) !important;
        box-shadow: 0 16px 36px rgba(230, 81, 0, 0.18) !important;
        border-color: #ff6b00 !important;
    }

    .blog-image-wrapper {
        position: relative;
        height: 220px;
        overflow: hidden;
        background: #fff2eb;
    }

    .blog-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .blog-card:hover .blog-image {
        transform: scale(1.06);
    }

    .blog-content {
        padding: 24px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }

    .blog-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 700 !important;
        font-size: 1.2rem !important;
        margin-bottom: 12px !important;
        color: #0f172a !important;
        line-height: 1.45 !important;
        transition: color 0.3s ease !important;
    }

    .blog-card:hover .blog-title {
        color: #ff6b00 !important;
    }

    .blog-desc {
        color: #64748b !important;
        font-size: 0.92rem !important;
        line-height: 1.6 !important;
        margin-bottom: 20px !important;
        flex-grow: 1 !important;
    }

    .read-more-btn {
        color: #ff6b00 !important;
        font-weight: 700 !important;
        font-size: 0.85rem !important;
        letter-spacing: 0.5px !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        transition: all 0.3s ease !important;
        text-decoration: none !important;
    }

    .blog-card:hover .read-more-btn {
        color: #e65100 !important;
    }

    .blog-card:hover .read-more-btn i {
        transform: translateX(4px);
    }

    video {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .empty-blog-card {
        background: #ffffff;
        border-radius: 24px;
        border: 1px solid #ffe0cc;
        padding: 60px 20px;
        box-shadow: 0 10px 30px rgba(230, 81, 0, 0.05);
    }
</style>

<!-- Breadcrumb -->
<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
    <div class="container" style="max-width: 1280px;">
        <div class="row afterLoginDisplay">
            <div class="col-md-12 d-flex align-items-center">
                <span style="text-transform: capitalize; ">
                    <span class="text-white breadcrumbs">
                        <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                            <i class="fa fa-home font-18"></i>
                        </a>
                        <i class="fa fa-chevron-right"></i> <span class="breadcrumbtext">Blogs</span>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Hero Banner -->
<div class="blog-hero-section text-center">
    <div class="container" style="max-width: 1280px;">
        <h1 class="blog-hero-title">Our Astrological Blogs</h1>
        <p class="blog-hero-sub">Discover spiritual wisdom, daily horoscopes, planetary insights, and expert astrological guidance.</p>
    </div>
</div>

<!-- Main Blog Listing Wrapper -->
<div class="blog-page-wrapper py-5">
    <div class="container" style="max-width: 1280px;">
        @if (isset($bloglist) && count($bloglist) > 0)
        <div class="row">
            @foreach ($bloglist as $blog)
            <div class="col-md-6 col-lg-4 mb-4 d-flex align-items-stretch" data-aos="fade-up">
                <a href="{{ route('front.getBlogDetails', ['slug' => $blog->slug]) }}" class="text-decoration-none w-100">
                    <div class="blog-card">
                        <div class="blog-image-wrapper">
                            @php
                            $extension = pathinfo($blog->blogImage, PATHINFO_EXTENSION);
                            $videoExtensions = ['mp4', 'webm', 'ogg'];
                            @endphp

                            @if(in_array($extension, $videoExtensions))
                            <video class="blog-image" controls>
                                <source src="{{ asset($blog->blogImage) }}" type="video/{{ $extension }}">
                                Your browser does not support the video tag.
                            </video>
                            @else
                            <img src="{{ asset($blog->blogImage) }}"
                                class="blog-image"
                                onerror="this.onerror=null;this.src='/build/assets/images/placeholder.jpg';"
                                alt="{{ $blog->title }}">
                            @endif
                        </div>

                        <div class="blog-content">
                            <h3 class="blog-title">{{ Str::limit($blog->title, 60) }}</h3>
                            <div class="blog-desc">
                                {!! Str::limit(strip_tags($blog->description), 120) !!}
                            </div>
                            <div class="mt-auto pt-3 border-top" style="border-color: #f1f5f9 !important;">
                                <span class="read-more-btn">
                                    READ ARTICLE <i class="fa fa-arrow-right font-12"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>

        <div class="mt-5 d-flex justify-content-center">
            {{ $bloglist->links() }}
        </div>
        @else
        <div class="empty-blog-card text-center my-4">
            <div class="mb-3">
                <i class="fa-solid fa-newspaper text-muted" style="font-size: 3.5rem; opacity: 0.3;"></i>
            </div>
            <h3 class="font-weight-bold text-dark mb-2">No Blogs Available Yet</h3>
            <p class="text-muted mb-0">Check back soon for new articles and planetary updates!</p>
        </div>
        @endif
    </div>
</div>
@endsection