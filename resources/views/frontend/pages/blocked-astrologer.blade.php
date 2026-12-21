@extends('frontend.layout.master')

<style>
    .activity-page-wrapper {
        background-color: var(--theme-base, #fff8f5) !important;
        min-height: 85vh;
        padding-bottom: 60px;
    }

    .activity-card {
        background: #ffffff !important;
        border: 1px solid #ffe0cc !important;
        border-radius: 24px !important;
        box-shadow: 0 10px 30px rgba(230, 81, 0, 0.06) !important;
        padding: 32px !important;
        margin-top: 24px;
        margin-bottom: 40px;
    }

    .activity-hero-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 800 !important;
        font-size: 2rem !important;
        color: #0f172a !important;
        letter-spacing: -0.5px;
    }

    .activity-hero-sub {
        font-size: 0.95rem;
        color: #64748b;
        margin-top: 4px;
    }

    .psychic-card .btn {
        min-width: 110px;
        height: 36px;
        font-size: 14px !important;
        border-radius: 20px !important;
    }
</style>

@section('content')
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
                            <i class="fa fa-chevron-right"></i> <a href="{{ route('front.getblockAstrologer') }}"
                                style="color:white;text-decoration:none" class="breadcrumbtext">Blocked {{$professionTitle}}</a>
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="activity-page-wrapper py-4">
        <div class="container" style="max-width: 1280px;">
            <div class="activity-card">
                
                <div class="text-left pb-4">
                    <h1 class="activity-hero-title"><i class="fa-solid fa-user-slash text-warning mr-2"></i>Blocked {{$professionTitle}}</h1>
                    <p class="activity-hero-sub">Manage your blocked astrologers list and unblock options.</p>
                </div>

                @if ($getblockastro['recordList']==null)
                    <div class="text-center py-5">
                        <i class="fa-solid fa-user-check text-muted mb-3" style="font-size: 48px;"></i>
                        <h3 class="font-20 text-muted font-weight-bold">No Blocked {{$professionTitle}} Found !</h3>
                    </div>
                @else
                    <div class="list py-2" id="expert-list">
                        @foreach ($getblockastro['recordList'] as $getblockastro)
                            <div id="psychic-card-618160" class="psychic-card overflow-hidden expertOnline mb-3 p-3 shadow-sm border rounded-20">
                                <ul class="list-unstyled d-flex mb-0 align-items-center">
                                    <li class="mr-3 position-relative psychic-presence status-618160">
                                        <a href="{{ route('front.astrologerDetails', ['id' => $getblockastro['astrologerId']]) }}">
                                            <div class="psyich-img position-relative">
                                                <img class="rounded-circle shadow-sm" src="{{ Str::startsWith($getblockastro['profile'], ['http://','https://']) ? $getblockastro['profile'] : '/' . $getblockastro['profile'] }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" style="width: 75px; height: 75px; object-fit: cover;" onclick="openImage('{{ $getblockastro['profile'] }}')" />
                                            </div>
                                        </a>
                                    </li>
                                    <li class="w-100 overflow-hidden">
                                        <a href="{{ route('front.astrologerDetails', ['id' => $getblockastro['id']]) }}" class="colorblack font-weight-bold font16 mt-0 ml-0 mr-0 mb-0 p-0 text-capitalize d-block" style="color: #0f172a !important;">
                                            {{ $getblockastro['astrologerName'] }}
                                        </a>
                                        <span class="font-12 d-block color-red">{{ $getblockastro['allSkill'] }}</span>
                                        <span class="font-12 d-block exp-language text-muted">{{ $getblockastro['languageKnown'] }}</span>
                                        <span class="font-12 d-block text-muted">Exp: {{ $getblockastro['experienceInYears'] }} Years</span>
                                    </li>
                                    <li class="text-right pl-3">
                                        <form class="unblockastroform m-0">
                                            <input type="hidden" name="astrologerId" value="{{$getblockastro['astrologerId']}}">
                                            <a class="btn btn-warning text-white rounded-pill px-4 font-weight-bold unblockastro" role="button">Unblock</a>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @endif

            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('.unblockastro').click(function(e) {
        e.preventDefault();

        @php
            use Symfony\Component\HttpFoundation\Session\Session;
            $session = new Session();
            $token = $session->get('token');
        @endphp

        Swal.fire({
            title: 'Are you sure you want to unblock?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, unblock it!'
        }).then((result) => {
            if (result.isConfirmed) {
                var formData = $(this).closest('.unblockastroform').serialize();

                $.ajax({
                    url: '{{ route("api.unblockAstrologer",['token' => $token]) }}',
                    type: 'POST',
                    data: formData,

                    success: function(response) {
                        toastr.success('Unblocked Successfully');
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    },
                    error: function(xhr, status, error) {
                        var errorMessage = JSON.parse(xhr.responseText).error.paymentMethod[0];
                        toastr.error(errorMessage);
                    }
                });
            }
        });
    });
});
</script>
@endsection
