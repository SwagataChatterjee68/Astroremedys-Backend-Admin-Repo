@extends('frontend.layout.master')

@section('content')
<style>
    .course-page-wrapper {
        background-color: #FFF8CC;
        min-height: 85vh;
        padding-top: 20px;
        padding-bottom: 60px;
        font-family: 'Inter', sans-serif;
    }

    .course-main-card {
        background: #FFFDF0;
        border: 2px solid #F7E580;
        border-radius: 24px;
        padding: 24px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
        margin-bottom: 24px;
    }

    .chapter-player-container {
        background: #000000;
        border-radius: 18px;
        overflow: hidden;
        position: relative;
        min-height: 380px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }

    .chapter-player-container video {
        width: 100%;
        max-height: 480px;
        border-radius: 18px;
    }

    .chapter-player-container iframe {
        width: 100%;
        height: 420px;
        border: none;
        border-radius: 18px;
    }

    .chapter-doc-card {
        background: linear-gradient(135deg, #FFFDE6 0%, #FFF8CC 100%);
        border: 2px dashed #FBC02D;
        border-radius: 18px;
        padding: 40px 20px;
        text-align: center;
        width: 100%;
    }

    .playlist-sidebar {
        background: #FFFDF0;
        border: 2px solid #F7E580;
        border-radius: 24px;
        padding: 20px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
    }

    .chapter-list-item {
        background: #ffffff;
        border: 1.5px solid #FDE047;
        border-radius: 16px;
        padding: 14px 16px;
        margin-bottom: 12px;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .chapter-list-item:hover, .chapter-list-item.active-chapter {
        background: #FFF9DB;
        border-color: #FFA000;
        transform: translateX(4px);
        box-shadow: 0 4px 15px rgba(251, 192, 45, 0.25);
    }

    .chapter-number-badge {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #FBC02D;
        color: #000;
        font-weight: 800;
        font-size: 13px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-right: 12px;
    }

    .btn-enroll-course {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%);
        color: #000;
        font-weight: 800;
        font-size: 16px;
        border: none;
        border-radius: 25px;
        padding: 12px 24px;
        width: 100%;
        height: 48px;
        box-shadow: 0 4px 15px rgba(251, 192, 45, 0.4);
        transition: transform 0.2s ease;
    }

    .btn-enroll-course:hover {
        transform: scale(1.02);
        color: #000;
    }
</style>

<div class="course-page-wrapper">
    <div class="container" style="max-width: 1280px;">

        <!-- Breadcrumbs -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb bg-transparent p-0 mb-2 font-14 font-weight-bold">
                <li class="breadcrumb-item"><a href="{{ route('front.home') }}" class="text-dark"><i class="fa fa-home mr-1"></i> Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('front.astroEducation') }}" class="text-dark">Education & Reports</a></li>
                <li class="breadcrumb-item active text-warning font-weight-bold" aria-current="page">{{ $course->name }}</li>
            </ol>
        </nav>

        <div class="row">
            <!-- Left: Active Chapter Player & Course Details -->
            <div class="col-lg-8 mb-4">
                <div class="course-main-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge badge-warning px-3 py-2 text-dark font-weight-bold" style="background:#FDE047; border-radius: 12px;">
                            <i class="fa-solid fa-graduation-cap mr-1"></i> Certified Vedic Course
                        </span>
                        @if($isPurchased)
                            <span class="badge badge-success px-3 py-2 font-weight-bold" style="background:#10b981; border-radius: 12px; font-size: 13px;">
                                <i class="fa-solid fa-circle-check mr-1"></i> Enrolled & Active
                            </span>
                        @else
                            <span class="badge badge-dark px-3 py-2 font-weight-bold" style="border-radius: 12px;">
                                <i class="fa-solid fa-lock mr-1"></i> Course Preview
                            </span>
                        @endif
                    </div>

                    <h2 class="font-weight-bold text-dark mb-3" style="font-family: 'Playfair Display', serif; font-size: 1.8rem;">
                        {{ $course->name }}
                    </h2>

                    <!-- Dynamic Player Box -->
                    <div class="chapter-player-container mb-4" id="chapterPlayerBox">
                        @if(count($chapters) > 0)
                            @php $firstChap = $chapters->first(); @endphp
                            @if(!empty($firstChap->chapter_video))
                                <video controls controlsList="nodownload" id="activeVideoPlayer">
                                    <source src="{{ asset($firstChap->chapter_video) }}" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                            @elseif(!empty($firstChap->youtube_link))
                                @php
                                    $ytUrl = $firstChap->youtube_link;
                                    preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/', $ytUrl, $matches);
                                    $ytId = $matches[1] ?? '';
                                @endphp
                                @if($ytId)
                                    <iframe src="https://www.youtube.com/embed/{{ $ytId }}" allowfullscreen id="activeYtFrame"></iframe>
                                @else
                                    <div class="chapter-doc-card">
                                        <i class="fa-brands fa-youtube text-danger mb-3" style="font-size: 3rem;"></i>
                                        <h5 class="font-weight-bold text-dark mb-2">{{ $firstChap->chapter_name }}</h5>
                                        <a href="{{ $firstChap->youtube_link }}" target="_blank" class="btn btn-warning rounded-pill px-4 font-weight-bold">Watch Lecture on YouTube</a>
                                    </div>
                                @endif
                            @elseif(!empty($firstChap->chapter_document))
                                <div class="chapter-doc-card">
                                    <i class="fa-solid fa-file-pdf text-danger mb-3" style="font-size: 3.5rem;"></i>
                                    <h5 class="font-weight-bold text-dark mb-2">{{ $firstChap->chapter_name }}</h5>
                                    <p class="text-muted font-13 mb-3">Study Document / Course Notes PDF</p>
                                    <a href="{{ asset($firstChap->chapter_document) }}" target="_blank" class="btn btn-dark rounded-pill px-4 font-weight-bold">
                                        <i class="fa-solid fa-download mr-1"></i> View / Download Document
                                    </a>
                                </div>
                            @else
                                <div class="chapter-doc-card">
                                    <i class="fa-solid fa-book-open-reader text-warning mb-3" style="font-size: 3rem;"></i>
                                    <h5 class="font-weight-bold text-dark mb-2">{{ $firstChap->chapter_name }}</h5>
                                    <p class="text-muted">{{ $firstChap->chapter_description ?? 'Lecture notes and study material are available below.' }}</p>
                                </div>
                            @endif
                        @else
                            <div class="chapter-doc-card">
                                @if(!empty($course->image))
                                    <img src="{{ asset($course->image) }}" style="max-height: 180px; object-fit: contain; margin-bottom: 15px; border-radius: 12px;">
                                @else
                                    <i class="fa-solid fa-graduation-cap text-warning mb-3" style="font-size: 3.5rem;"></i>
                                @endif
                                <h4 class="font-weight-bold text-dark mb-2">{{ $course->name }}</h4>
                                <p class="text-muted mb-0">Chapters and study materials for this certification course will be accessible here.</p>
                            </div>
                        @endif
                    </div>

                    <!-- Active Chapter Title & Info -->
                    <div class="mb-4">
                        <h4 class="font-weight-bold text-dark" id="activeChapterTitle">
                            {{ count($chapters) > 0 ? $chapters->first()->chapter_name : $course->name }}
                        </h4>
                        <div class="text-muted font-14 mt-2" id="activeChapterDesc" style="line-height: 1.6;">
                            {!! count($chapters) > 0 ? nl2br(e($chapters->first()->chapter_description ?? '')) : '' !!}
                        </div>
                    </div>

                    <hr style="border-color: #F7E580;">

                    <!-- About Course Description -->
                    <div class="mt-4">
                        <h5 class="font-weight-bold text-dark mb-2"><i class="fa-solid fa-circle-info text-warning mr-1"></i> About This Course</h5>
                        <p class="text-muted font-14" style="line-height: 1.7;">
                            {{ $course->description ?? 'Learn the ancient science of Vedic Astrology with step-by-step guidance, practical chart analysis, planetary insights, and predictive techniques from certified master astrologers.' }}
                        </p>
                    </div>

                </div>
            </div>

            <!-- Right: Course Sidebar & Curriculum Playlist -->
            <div class="col-lg-4">
                <div class="playlist-sidebar">
                    
                    <!-- Course Pricing / Enrollment Box -->
                    <div class="p-3 mb-4 rounded-xl" style="background: #fff8cc; border: 1.5px solid #f7e580; border-radius: 18px;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted font-13 font-weight-bold">Course Fee</span>
                            <span class="font-weight-bold text-dark font-22">₹ {{ number_format($course->course_price ?? 999, 0) }}/-</span>
                        </div>
                        
                        @if($isPurchased)
                            <div class="alert alert-success py-2 px-3 text-center mb-0 font-weight-bold font-13" style="border-radius: 20px;">
                                <i class="fa-solid fa-circle-check mr-1"></i> You are enrolled in this course
                            </div>
                        @else
                            <button type="button" class="btn btn-enroll-course" onclick="triggerEnrollment()">
                                <i class="fa-solid fa-bolt mr-1"></i> ENROLL NOW & LEARN
                            </button>
                        @endif
                    </div>

                    <!-- Curriculum Header -->
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="font-weight-bold text-dark mb-0">
                            <i class="fa-solid fa-list-check text-warning mr-2"></i> Course Curriculum
                        </h5>
                        <span class="badge badge-warning px-2 py-1 text-dark font-weight-bold" style="background: #FDE047; border-radius: 10px;">
                            {{ count($chapters) }} Chapters
                        </span>
                    </div>

                    <!-- Chapters List -->
                    <div class="chapter-playlist-box" style="max-height: 520px; overflow-y: auto;">
                        @if(count($chapters) > 0)
                            @foreach($chapters as $index => $chap)
                                <div class="chapter-list-item {{ $index === 0 ? 'active-chapter' : '' }}" 
                                     id="chap-item-{{ $chap->id }}"
                                     onclick="selectChapter({{ json_encode($chap) }}, {{ $index + 1 }})">
                                    <div class="d-flex align-items-center">
                                        <div class="chapter-number-badge">{{ $index + 1 }}</div>
                                        <div>
                                            <div class="font-weight-bold text-dark font-14 mb-0">{{ $chap->chapter_name }}</div>
                                            <small class="text-muted">
                                                @if(!empty($chap->chapter_video))
                                                    <i class="fa-solid fa-video text-primary mr-1"></i> Video Lecture
                                                @elseif(!empty($chap->youtube_link))
                                                    <i class="fa-brands fa-youtube text-danger mr-1"></i> YouTube Video
                                                @elseif(!empty($chap->chapter_document))
                                                    <i class="fa-solid fa-file-pdf text-danger mr-1"></i> Lecture PDF
                                                @else
                                                    <i class="fa-solid fa-file-lines text-warning mr-1"></i> Study Notes
                                                @endif
                                            </small>
                                        </div>
                                    </div>
                                    <div>
                                        <i class="fa-solid fa-play text-warning font-12"></i>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fa-solid fa-hourglass-start text-warning mb-2" style="font-size: 2rem;"></i>
                                <p class="font-13 mb-0">Chapters are being updated by instructors.</p>
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>

    </div>
</div>
@endsection

@section('scripts')
<script>
    function selectChapter(chapter, num) {
        $('.chapter-list-item').removeClass('active-chapter');
        $('#chap-item-' + chapter.id).addClass('active-chapter');

        $('#activeChapterTitle').text('Chapter ' + num + ': ' + chapter.chapter_name);
        $('#activeChapterDesc').html((chapter.chapter_description || '').replace(/\n/g, '<br>'));

        const playerBox = document.getElementById('chapterPlayerBox');
        if (!playerBox) return;

        if (chapter.chapter_video) {
            playerBox.innerHTML = `
                <video controls autoplay controlsList="nodownload" style="width:100%; max-height:480px; border-radius:18px;">
                    <source src="/${chapter.chapter_video.replace(/^\//, '')}" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            `;
        } else if (chapter.youtube_link) {
            const ytUrl = chapter.youtube_link;
            const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
            const match = ytUrl.match(regExp);
            const ytId = (match && match[2].length == 11) ? match[2] : null;

            if (ytId) {
                playerBox.innerHTML = `<iframe src="https://www.youtube.com/embed/${ytId}?autoplay=1" allowfullscreen style="width:100%; height:420px; border:none; border-radius:18px;"></iframe>`;
            } else {
                playerBox.innerHTML = `
                    <div class="chapter-doc-card">
                        <i class="fa-brands fa-youtube text-danger mb-3" style="font-size: 3rem;"></i>
                        <h5 class="font-weight-bold text-dark mb-2">${chapter.chapter_name}</h5>
                        <a href="${chapter.youtube_link}" target="_blank" class="btn btn-warning rounded-pill px-4 font-weight-bold">Watch Lecture on YouTube</a>
                    </div>
                `;
            }
        } else if (chapter.chapter_document) {
            playerBox.innerHTML = `
                <div class="chapter-doc-card">
                    <i class="fa-solid fa-file-pdf text-danger mb-3" style="font-size: 3.5rem;"></i>
                    <h5 class="font-weight-bold text-dark mb-2">${chapter.chapter_name}</h5>
                    <p class="text-muted font-13 mb-3">Study Document / Course Notes PDF</p>
                    <a href="/${chapter.chapter_document.replace(/^\//, '')}" target="_blank" class="btn btn-dark rounded-pill px-4 font-weight-bold">
                        <i class="fa-solid fa-download mr-1"></i> View / Download Document
                    </a>
                </div>
            `;
        } else {
            playerBox.innerHTML = `
                <div class="chapter-doc-card">
                    <i class="fa-solid fa-book-open-reader text-warning mb-3" style="font-size: 3rem;"></i>
                    <h5 class="font-weight-bold text-dark mb-2">${chapter.chapter_name}</h5>
                    <p class="text-muted">${chapter.chapter_description || 'Study material available below.'}</p>
                </div>
            `;
        }
    }

    function triggerEnrollment() {
        @if(!authcheck())
            $('#loginSignUp').modal('show');
            return;
        @endif

        const coursePrice = {{ (float)($course->course_price ?? 999) }};
        toastr.info('Opening payment gateway...');

        $.ajax({
            url: "{{ route('user.addpayment', ['token' => $token ?? '']) }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                amount: coursePrice,
                payment_for: 'course',
                payment_order_info: {
                    course_id: {{ $course->id }},
                    title: "{{ addslashes($course->name) }}"
                }
            },
            success: function(res) {
                if (res && res.url) {
                    window.location.href = res.url;
                } else {
                    toastr.error(res.message || 'Unable to initiate payment.');
                }
            },
            error: function(xhr) {
                const err = xhr.responseJSON ? xhr.responseJSON.message : 'Error connecting to payment gateway.';
                toastr.error(err);
            }
        });
    }
</script>
@endsection
