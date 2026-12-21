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

    /* Breadcrumbs */
    .astroway-breadcrumb {
        background: linear-gradient(90deg, #202020 0%, #3a3a3a 100%);
        padding: 20px 0;
        border-bottom: 2px solid var(--primary-orange);
    }

    /* Main Content */
    .blog-title {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        color: #333;
        font-size: 2.5rem;
        line-height: 1.3;
    }

    .blog-feature-image {
        border-radius: 20px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
        position: relative;
    }

    .blog-feature-image img,
    .blog-feature-image video {
        width: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }

    .blog-feature-image:hover img {
        transform: scale(1.02);
    }

    .blog-content {
        font-size: 1.1rem;
        line-height: 1.8;
        color: #555;
    }

    .blog-content p {
        margin-bottom: 20px;
    }

    /* Sidebar Widget */
    .sidebar-widget {
        background: #fff;
        border: 1px solid #f0f0f0;
        border-radius: 16px;
        padding: 25px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.03);
    }

    .widget-title {
        font-family: 'Playfair Display', serif;
        font-weight: 700;
        font-size: 1.5rem;
        margin-bottom: 20px;
        position: relative;
        padding-bottom: 10px;
        color: #333;
    }

    .widget-title::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 40px;
        height: 3px;
        background: var(--primary-orange);
    }

    /* Recent Post Item */
    .recent-post-item {
        display: flex;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #f9f9f9;
        transition: all 0.3s ease;
    }

    .recent-post-item:last-child {
        border-bottom: none;
    }

    .recent-post-item:hover {
        transform: translateX(5px);
    }

    .recent-post-thumb {
        width: 70px;
        height: 70px;
        border-radius: 12px;
        overflow: hidden;
        flex-shrink: 0;
        margin-right: 15px;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
    }

    .recent-post-thumb img,
    .recent-post-thumb video {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .recent-post-content h5 {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 5px;
        line-height: 1.4;
    }

    .recent-post-content a {
        color: #333;
        text-decoration: none;
        transition: color 0.3s ease;
    }

    .recent-post-content a:hover {
        color: var(--dark-orange);
    }

    .read-more-sm {
        font-size: 0.8rem;
        color: var(--primary-orange);
        font-weight: 600;
        text-transform: uppercase;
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
                    <a href="{{ route('front.getBlog') }}" class="text-white text-decoration-none">Blogs</a>
                    <i class="fa fa-chevron-right mx-2 font-12"></i>
                    <span class="text-orange font-weight-bold">{{ Str::limit($blog->title, 40) }}</span>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="container py-5 min-vh-100">
    <div class="row g-5">

        <!-- Main Blog Section -->
        <div class="col-lg-8 col-12">

            <!-- Category Badge (Optional, if category exists) -->
            <div class="mb-3">
                <span class="badge badge-light text-orange px-3 py-2 rounded-pill font-weight-bold" style="background: #fff3e0;">
                    Astrology Blog
                </span>
            </div>

            <!-- Blog Title -->
            <h1 class="blog-title mb-4">
                {{ $blog->title }}
            </h1>

            <!-- Blog Meta -->
            <div class="d-flex align-items-center text-muted mb-4 pb-3 border-bottom">
                <div class="mr-4">
                    <i class="fa fa-user-circle mr-2 text-orange"></i>
                    <span>Astroway Team</span>
                </div>
                <div>
                    <i class="fa fa-calendar mr-2 text-orange"></i>
                    <span>{{ $blog->created_at ? $blog->created_at->format('M d, Y') : 'Latest Update' }}</span>
                </div>
            </div>

            <!-- Blog Image/Video -->
            <div class="blog-feature-image">
                @php
                $extension = pathinfo($blog->blogImage, PATHINFO_EXTENSION);
                $videoExtensions = ['mp4', 'webm', 'ogg'];
                @endphp

                @if(in_array($extension, $videoExtensions))
                <video class="w-100" controls>
                    <source src="{{ asset($blog->blogImage) }}" type="video/{{ $extension }}">
                    Your browser does not support the video tag.
                </video>
                @else
                <img src="{{ Str::startsWith($blog->blogImage, ['http://','https://']) ? $blog->blogImage : '/' . $blog->blogImage }}"
                    onerror="this.onerror=null;this.src='/build/assets/images/placeholder.jpg';"
                    class="img-fluid"
                    onclick="openImage('{{ $blog->blogImage }}')"
                    alt="{{ $blog->title }}">
                @endif
            </div>

            <!-- Blog Description -->
            <div class="blog-content text-secondary">
                {!! $blog->description !!}
            </div>

            <!-- Share/Tags Footer (Optional Placeholder) -->
            <div class="mt-5 pt-4 border-top">
                <p class="font-weight-bold mb-2">Share this article:</p>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-secondary rounded-circle"><i class="fab fa-facebook-f"></i></button>
                    <button class="btn btn-sm btn-outline-secondary rounded-circle"><i class="fab fa-twitter"></i></button>
                    <button class="btn btn-sm btn-outline-secondary rounded-circle"><i class="fab fa-whatsapp"></i></button>
                </div>
            </div>
        </div>

        <!-- Sidebar Section -->
        <div class="col-lg-4 col-12">
            <div class="sticky-top" style="top: 100px;">
                <div class="sidebar-widget">
                    <h2 class="widget-title">Explore More</h2>

                    <div class="recent-posts-list">
                        @foreach ($latestBlogs as $latest)
                        @php
                        $ext = pathinfo($latest->blogImage, PATHINFO_EXTENSION);
                        $vidExts = ['mp4', 'webm', 'ogg'];
                        @endphp

                        <div class="recent-post-item">
                            <div class="recent-post-thumb">
                                @if(in_array($ext, $vidExts))
                                <video muted>
                                    <source src="{{ asset($latest->blogImage) }}" type="video/{{ $ext }}">
                                </video>
                                @else
                                <img src="{{ Str::startsWith($latest->blogImage, ['http://','https://']) ? $latest->blogImage : '/' . $latest->blogImage }}"
                                    onerror="this.onerror=null;this.src='/build/assets/images/placeholder.jpg';"
                                    alt="{{ $latest->title }}">
                                @endif
                            </div>

                            <div class="recent-post-content flex-grow-1">
                                <h5 class="mb-1">
                                    <a href="{{ route('front.getBlogDetails', $latest->slug) }}">
                                        {{ Str::limit($latest->title, 50) }}
                                    </a>
                                </h5>
                                <span class="read-more-sm">Read Article</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Banner Ad Placeholder --}}
                <div class="mt-4 rounded-lg overflow-hidden shadow-sm">
                    <div class="p-4 text-center text-white" style="background: linear-gradient(135deg, #ff9933 0%, #e65100 100%);">
                        <h4 class="text-white" style="font-family: 'Playfair Display', serif;">Talk to Astrologer</h4>
                        <p class="small text-white mb-3">Get instant guidance for your future</p>
                        <a href="{{ route('front.astrologerindex') }}" class="btn btn-sm btn-light rounded-pill px-4 text-orange font-weight-bold">Chat Now</a>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        let viewRecorded = false;
        let blogId = {{ $blog->id }};
        let timerCompleted = false;
        let scrollCompleted = false;
        let viewTimer;

        function checkAndRecordView() {
            if (viewRecorded) return;
            
            // Require both 10s and 25% scroll
            if (timerCompleted && scrollCompleted) {
                fetch("{{ route('front.recordBlogView') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ blog_id: blogId })
                }).then(response => response.json())
                  .then(data => {
                      if (data.success) {
                          viewRecorded = true;
                      }
                  }).catch(err => console.error('Error recording view', err));
            }
        }

        // Track 10-second timer
        viewTimer = setTimeout(function() {
            timerCompleted = true;
            checkAndRecordView();
        }, 10000);

        // Track 25% scroll depth
        window.addEventListener('scroll', function() {
            if (scrollCompleted) return;
            
            let scrollTop = window.scrollY || document.documentElement.scrollTop;
            let docHeight = Math.max(document.body.scrollHeight, document.documentElement.scrollHeight);
            let winHeight = window.innerHeight || document.documentElement.clientHeight;
            
            let scrollPercent = (scrollTop / (docHeight - winHeight)) * 100;
            
            if (scrollPercent >= 25) {
                scrollCompleted = true;
                checkAndRecordView();
            }
        });

        // Clear timer if user leaves early
        window.addEventListener('beforeunload', function() {
            if (!viewRecorded) {
                clearTimeout(viewTimer);
            }
        });
    });
</script>
@endsection