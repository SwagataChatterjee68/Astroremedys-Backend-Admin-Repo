<style>
    .text-gray {
        color: #D1D5DB !important;
    }

    .text-gray-dark {
        color: #9CA3AF !important;
    }
</style>
@php
use App\Models\AstrologerModel\AstrologerCategory;
$getAstrologerCategory = AstrologerCategory::where('isActive',1)->orderBy('id', 'DESC')->get();
$facebook = DB::table('systemflag')->where('name', 'Facebook')->select('value')->first();
$apple = DB::table('systemflag')->where('name', 'Apple')->select('value')->first();
$website = DB::table('systemflag')->where('name', 'Website')->select('value')->first();
$youtube = DB::table('systemflag')->where('name', 'Youtube')->select('value')->first();
$linkedIn = DB::table('systemflag')->where('name', 'LinkedIn')->select('value')->first();
$pintrest = DB::table('systemflag')->where('name', 'Pintrest')->select('value')->first();
$instagram = DB::table('systemflag')->where('name', 'Instagram')->select('value')->first();
$whatsapp = DB::table('systemflag')->where('name', 'Whatsapp')->select('value')->first();
$telegram = DB::table('systemflag')->where('name', 'Telegram')->select('value')->first();
$twitter = DB::table('systemflag')->where('name', 'Twitter')->select('value')->first();
$playstore = DB::table('systemflag')->where('name', 'PlayStore')->select('value')->first();
$appstore = DB::table('systemflag')->where('name', 'AppStore')->select('value')->first();
$aiAstrologer = DB::table('systemflag')->where('name', 'AiAstrologer')->select('value')->first();

@endphp
<!-- FOOTER START -->
@if ($__env->hasSection('ar_ui'))
<div class="ar-foot">
    <div class="ar-in">
        <div class="ar-cols">
            <div><h4>Menu</h4>
                <a href="{{ route('front.getkundali') }}">Kundli</a>
                <a href="{{ route('front.kundaliMatch') }}">Kundli Matching</a>
                <a href="{{ route('front.getproducts') }}">Products</a>
                <a href="{{ route('front.horoScope') }}">Horoscope</a>
                <a href="{{ route('front.getPanchang') }}">Today’s Panchang</a></div>
            <div><h4>Links</h4>
                <a href="{{ route('front.getBlog') }}">Go to Blog</a>
                <a href="{{ route('front.privacyPolicy') }}">Privacy Policy</a>
                <a href="{{ route('front.contact') }}">Contact Us</a>
                @if (!authcheck())
                <a href="{{ route('front.astrologerlogin') }}">{{ ucfirst($professionTitle) }} Login</a>
                <a href="{{ route('front.astrologerregister') }}">{{ ucfirst($professionTitle) }} Registration</a>
                @endif</div>
            @foreach ($getAstrologerCategory->split(2) as $half)
            <div><h4>{{ $loop->first ? 'Get Advice On' : 'More Advice' }}</h4>
                @foreach ($half as $category)
                <a href="{{ route('front.chatList', ['astrologerCategoryId' => $category->id]) }}">{{ $category->name }}</a>
                @endforeach</div>
            @endforeach
            <div><h4>Download Our Apps</h4>
                @if (!empty($playstore->value))
                <a class="ar-play" href="{{ $playstore->value }}" target="_blank" rel="noopener"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg><span><small>Download the app on</small>Play Store</span></a>
                @endif
                @if (!empty($appstore->value))<a href="{{ $appstore->value }}" target="_blank" rel="noopener">App Store</a>@endif</div>
            <div><h4>Follow Us</h4>
                @foreach (['Facebook' => $facebook, 'LinkedIn' => $linkedIn, 'Instagram' => $instagram, 'YouTube' => $youtube, 'WhatsApp' => $whatsapp, 'Twitter' => $twitter, 'Telegram' => $telegram, 'Pinterest' => $pintrest] as $label => $social)
                @if (!empty($social->value))<a href="{{ $social->value }}" target="_blank" rel="nofollow noopener">{{ $label }}</a>@endif
                @endforeach</div>
        </div>
        <p class="ar-copy">Copyright © 2020-{{ date('Y') }} {{ ucfirst($appname) }}. All Rights Reserved
            @foreach ($footerPages as $page) · <a href="{{ $page->type === 'privacy' ? route('front.privacyPolicy') : ($page->type ? url($page->type) : '#') }}">{{ $page->title }}</a>@endforeach
        </p>
    </div>
</div>
<dialog class="ar-side" id="arCart" aria-labelledby="arCartTitle" data-checkout="{{ url('/checkout') }}" data-login="{{ authcheck() ? '1' : '0' }}" data-qty="{{ \App\Services\ShopProductService::quantityIsSaved() ? '1' : '0' }}" data-fallback="{{ asset('public/frontend/newui/product.svg') }}">
    <div class="ar-shead"><h2 id="arCartTitle">Your cart</h2><button type="button" class="ar-x" aria-label="Close cart">×</button></div>
    <ul></ul>
    <p class="ar-note">Each product is ordered and paid for separately.</p>
</dialog>
<script src="{{ asset('public/frontend/newui/site.js') }}?v={{ substr((string) @md5_file(base_path('public/frontend/newui/site.js')), 0, 10) }}" defer></script>
@endif
<div id="footer" style="background: linear-gradient(180deg, #3a3a3a 0%, #202020 100%);">
    @if (!$__env->hasSection('ar_ui'))
    <section class="pt-5 pb-4">
        <div class="container">
            <div class="row  text-md-left g-4">
                <!-- MENU Column -->
                <div class="col-md-3 col-6 mb-4">
                    <h5 class="text-white p-2 font-18 border-bottom border-warning footer-heading">MENU</h5>
                    <ul class="list-unstyled" style="font-size: 14px">
                        <li class="p-1"><a class="footer-link" href="{{ route('front.getkundali') }}">Kundli</a></li>
                        <li class="p-1"><a class="footer-link" href="{{ route('front.kundaliMatch') }}">Kundli Matching</a></li>
                        <li class="p-1"><a class="footer-link" href="{{route('front.getproducts')}}">Products</a></li>
                        <li class="p-1"><a class="footer-link" href="{{ route('front.horoScope') }}">Horoscope</a></li>
                        <li class="p-1"><a class="footer-link" href="{{route('front.getPanchang')}}">Today's Panchang</a></li>
                    </ul>
                </div>

                <!-- LINKS Column -->
                <div class="col-md-3 col-6 mb-4">
                    <h5 class="text-white p-2 font-18 border-bottom border-warning footer-heading">LINKS</h5>
                    <ul class="list-unstyled" style="font-size: 14px">
                        <li class="p-1"><a class="footer-link" href="{{route('front.getBlog')}}">Go to Blog</a></li>
                        <li class="p-1"><a class="footer-link" href="{{route('front.privacyPolicy')}}">Privacy Policy</a></li>
                        <li class="p-1"><a class="footer-link" href="{{route('front.contact')}}">Contact Us</a></li>
                    </ul>

                    @if(!authcheck())
                    <h5 class="text-white p-2 font-18 mt-4 border-bottom border-warning footer-heading">{{ucfirst($professionTitle)}} Section</h5>
                    <ul class="list-unstyled mt-1" style="font-size: 14px">
                        <li class="p-1"><a class="footer-link" href="{{ route('front.astrologerlogin') }}">{{ucfirst($professionTitle)}} Login</a></li>
                        <li class="p-1"><a class="footer-link" href="{{ route('front.astrologerregister') }}">{{ucfirst($professionTitle)}} Registration</a></li>
                    </ul>
                    @endif
                </div>

                <!-- FEATURES Column -->
                <div class="col-md-3 col-6 mb-4">
                    <h5 class="text-white p-2 font-18 border-bottom border-warning footer-heading">GET ADVICE ON</h5>
                    <ul class="list-unstyled" style="font-size: 14px">
                        @foreach($getAstrologerCategory as $category)
                        <li class="p-1"><a class="footer-link" href="{{route('front.chatList',['astrologerCategoryId'=>$category->id])}}">{{$category->name}}</a></li>
                        @endforeach
                    </ul>
                </div>

                <!-- ABOUT Column -->
                <div class="col-md-3 col-6 mb-4  text-md-left">
                    <h5 class="text-white p-2 font-18 border-bottom border-warning footer-heading">Download Our Apps</h5>
                    <a href="{{$playstore->value}}" class="d-block mt-3 hover-scale">
                        <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/google-play.png')}}" alt="google-play" class="img-fluid" width="183" height="54" loading="lazy">
                    </a>
                    <a href="{{$appstore->value}}" class="d-block mt-3 hover-scale">
                        <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/app-store.png')}}" alt="app-store" class="img-fluid" width="183" height="54" loading="lazy">
                    </a>

                    <div class=" mt-4 f-icon justify-content-md-start">
                        @if(!empty($facebook->value))
                        <a class="social-icon" target="_blank" href="{{$facebook->value}}" rel="nofollow">
                            <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/fb.svg')}}" alt="facebook" width="30" height="30" loading="lazy">
                        </a>
                        @endif
                        @if(!empty($twitter->value))
                        <a class="social-icon" target="_blank" href="{{$twitter->value}}" rel="nofollow">
                            <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/twitter.svg')}}" alt="twitter" width="30" height="30" loading="lazy">
                        </a>
                        @endif
                        @if(!empty($linkedIn->value))
                        <a class="social-icon" target="_blank" href="{{$linkedIn->value}}" rel="nofollow">
                            <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/linkedin.svg')}}" alt="linkedin" width="30" height="30" loading="lazy">
                        </a>
                        @endif
                        @if(!empty($instagram->value))
                        <a class="social-icon" target="_blank" href="{{$instagram->value}}" rel="nofollow">
                            <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/insta.svg')}}" alt="instagram" width="30" height="30" loading="lazy">
                        </a>
                        @endif
                        @if(!empty($youtube->value))
                        <a class="social-icon" target="_blank" href="{{$youtube->value}}" rel="nofollow">
                            <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/youtube.svg')}}" alt="youtube" width="30" height="30" loading="lazy">
                        </a>
                        @endif
                        @if(!empty($pintrest->value))
                        <a class="social-icon" target="_blank" href="{{$pintrest->value}}" rel="nofollow">
                            <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/pinterest.svg')}}" alt="pinterest" width="30" height="30" loading="lazy">
                        </a>
                        @endif
                        @if(!empty($whatsapp->value))
                        <a class="social-icon" target="_blank" href="{{$whatsapp->value}}" rel="nofollow">
                            <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/whatsapp.svg')}}" alt="whatsapp" width="30" height="30" loading="lazy">
                        </a>
                        @endif
                        @if(!empty($telegram->value))
                        <a class="social-icon" target="_blank" href="{{$telegram->value}}" rel="nofollow">
                            <img src="{{asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/telegram.svg')}}" alt="telegram" width="30" height="30" loading="lazy">
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    @php
    $isProfileComplete=false;
    if(authcheck()){
    $user = authcheck()['name'];
    $dob = authcheck()['birthDate'];
    $place_of_birth= authcheck()['birthPlace'];
    $isProfileComplete = $user && $dob && $place_of_birth;
    }
    @endphp

    @if(!empty($aiAstrologer->value))
    <div id="sf_chat_button1" role="button" class="sf_chat_button1">
        <button data-bs-toggle="tooltip" title="Chat with master Astrologer" data-bs-placement="top" class="rounded-circle border-0 bg-transparent">
            <a class="shadow-md d-inline checkBalance" id="checkBalance">
                <img src="https://cdn-icons-png.flaticon.com/128/6819/6819661.png" width="60" height="60" alt="" class="floating-ai-icon">
            </a>
        </button>
    </div>
    @endif

    @if (!$__env->hasSection('ar_ui'))
    <div class="text-center py-3" style="background-color: #2b2b2b;">
        <small class="text-gray-dark font-14">
            Copyright © 2020-{{ date('Y') }}
            {{ ucfirst($appname) }}. All Rights Reserved |
        </small>

        <ul class="footer-links list-unstyled d-inline-block m-0 p-0">
            <ul>
                @foreach($footerPages as $page)
                <li class="footer-item d-inline-block mx-1">
                    <a class="text-gray-dark footer-link" href="{{ $page->type === 'privacy' ? route('front.privacyPolicy') : ($page->type ? url($page->type) : '#') }}">
                        {{ $page->title }}
                    </a>
                    @if(!$loop->last)
                    <span class="d-none d-md-inline text-muted pl-1">|</span>
                    @endif
                </li>
                @endforeach
            </ul>

        </ul>
    </div>
    @endif

    <style>
        .footer-heading {
            font-family: 'Playfair Display', serif;
            letter-spacing: 1px;
            border-bottom: 2px solid #ff9933 !important;
            /* Premium Orange Border */
        }

        .footer-links {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 5px;
        }

        .f-icon {
            display: flex;
            gap: 10px;
        }

        .footer-item {
            display: inline-block;
        }

        .footer-link {
            color: #d1d5db;
            text-decoration: none;
            transition: all 0.3s ease;
            position: relative;
            padding-left: 0;
        }

        .footer-link:hover {
            color: #ff9933 !important;
            /* Premium Orange */
            padding-left: 5px;
        }

        .hover-scale {
            transition: transform 0.3s ease;
        }

        .hover-scale:hover {
            transform: scale(1.05);
        }

        .floating-ai-icon {
            filter: drop-shadow(0 4px 8px rgba(255, 153, 51, 0.4));
            transition: transform 0.3s ease;
        }

        .floating-ai-icon:hover {
            transform: translateY(-5px) scale(1.1);
        }

        /* Mobile View: show 3 columns */
        @media (max-width: 767px) {
            .footer-links {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                text-align: center;
                gap: 8px;
                padding-top: 5px;
            }

            .footer-item {
                display: block;
            }

            .footer-links span {
                display: none !important;
            }
        }
    </style>

</div>

<!-- FOOTER STYLE -->
<style>
    .footer-link {
        font-size: 14px;
    }

    .d-md-inline {
        display: inline !important;
        color: cadetblue;
    }

    .social-icon {
        margin: 0;
        transition: transform 0.3s ease, opacity 0.3s ease;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        padding: 5px;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .social-icon:hover {
        transform: translateY(-3px);
        background: rgba(255, 153, 51, 0.2);
    }

    .social-icon img {
        width: 20px;
        height: 20px;
    }

    #sf_chat_button1 {
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 1000;
    }

    #footer h5 {
        font-size: 16px;
        letter-spacing: 0.5px;
    }

    @media (max-width: 768px) {
        #footer {
            /*text-align: center;*/
        }

        .col-6 {
            padding: 10px;
        }

        #footer h5 {
            font-size: 15px;
            /*margin-bottom: 10px;*/
        }

        .footer-link {
            font-size: 13px;
        }

        .social-icon {
            width: 36px;
            height: 36px;
            padding: 6px;
        }

        .social-icon img {
            width: 20px;
            height: 20px;
        }
    }
</style>
<!-- FOOTER END -->

<script>
    $('.checkBalance').on('click', function(e) {
        e.preventDefault();

        var isProfileComplete = @json($isProfileComplete);

        if (!isProfileComplete) {
            // Profile incomplete, show SweetAlert
            Swal.fire({
                title: 'Profile Incomplete',
                text: 'Your profile is incomplete. Please provide your Date of Birth and Place of Birth.',
                icon: 'warning',
                confirmButtonText: 'Update Profile',
                showCancelButton: true,
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirect to profile update page
                    window.location.href = "{{route('front.getMyAccount')}}"; // Adjust to your profile update route
                }
            });

        } else {

            $.ajax({
                url: '{{ route("check.user.balance") }}',
                method: 'GET',
                success: function(response) {

                    localStorage.removeItem('masterSubmitting');
                    localStorage.removeItem('refreshRedirectMaster');
                    localStorage.removeItem('timer');
                    localStorage.removeItem('balance');
                    localStorage.removeItem('reloadAftSubmit');

                    if (response.status === 'success') {

                        console.log(response.balance)
                        if (response.balance !== null) {
                            Swal.fire({
                                icon: 'question',
                                title: 'Confirm Action',
                                text: response.message,
                                showCancelButton: true,
                                confirmButtonText: 'OK',
                                cancelButtonText: 'Cancel'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    Swal.fire({
                                        icon: 'warning',
                                        title: 'Hold on!',
                                        text: 'Please do not refresh the page.',
                                        showCancelButton: true,
                                        confirmButtonText: 'OK',
                                        cancelButtonText: 'Cancel'
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            window.location.href = "{{ route('master.chat.page') }}";
                                        }
                                    });
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Hold on!',
                                text: 'Please do not refresh the page.',
                                showCancelButton: true,
                                confirmButtonText: 'OK',
                                cancelButtonText: 'Cancel'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    window.location.href = "{{ route('master.chat.page') }}";
                                }
                            });
                        }
                    } else if (response.status === 'warning') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Warning',
                            text: response.message
                        });
                    } else if (response.status === 'error') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Access Denied',
                            text: response.message,
                            confirmButtonText: 'Log In',
                            showCancelButton: true,
                            cancelButtonText: 'Cancel'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $('#loginSignUp').modal('show');
                            }
                        });
                    }
                },
                error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Something went wrong',
                        text: 'Please try again later.'
                    });
                }
            });
        }
    });
</script>
<script>
    window.onload = function() {
        // if (localStorage.getItem('removeRemainingTime')) {
        localStorage.removeItem('remainingTime'); // Remove the item
        localStorage.removeItem('removeRemainingTime'); // Clear the flag
        localStorage.removeItem('refreshRedirect'); // Clear the flag
        // Other initialization code...
    };
</script>