@extends('frontend.layout.master')

<style>
    /* Modern Contact Us Page Styling */
    .contact-page-wrapper {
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

    .contact-hero-section {
        background: #ffffff !important;
        border-bottom: 1px solid #ffe0cc !important;
        padding: 40px 0 35px 0 !important;
        box-shadow: 0 4px 20px rgba(230, 81, 0, 0.04) !important;
    }

    .contact-hero-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 800 !important;
        font-size: 2.2rem !important;
        color: #0f172a !important;
        letter-spacing: -0.5px;
    }

    .contact-hero-sub {
        font-size: 1rem;
        color: #64748b;
        max-width: 620px;
        margin: 10px auto 0 auto;
        line-height: 1.6;
    }

    .contact-card {
        background: #ffffff !important;
        border: 1px solid #ffe0cc !important;
        border-radius: 24px !important;
        box-shadow: 0 12px 35px rgba(230, 81, 0, 0.07) !important;
        overflow: hidden !important;
        padding: 40px 35px !important;
    }

    .contact-info-panel {
        background: linear-gradient(135deg, #fff7f2 0%, #ffe9dc 100%) !important;
        border: 1px solid #ffd8c0 !important;
        border-radius: 20px !important;
        padding: 32px 28px !important;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .contact-brand-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 800 !important;
        font-size: 1.6rem !important;
        color: #0f172a !important;
    }

    .contact-brand-sub {
        color: #e65100;
        font-weight: 600;
        font-size: 0.9rem;
        display: block;
        margin-bottom: 24px;
    }

    .info-item {
        display: flex;
        align-items: flex-start;
        margin-bottom: 22px;
    }

    .info-icon-badge {
        background: linear-gradient(135deg, #ff6b00 0%, #e65100 100%);
        color: #ffffff;
        width: 44px;
        height: 44px;
        min-width: 44px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        margin-right: 16px;
        box-shadow: 0 4px 12px rgba(230, 81, 0, 0.25);
    }

    .info-text-label {
        font-weight: 700;
        color: #0f172a;
        font-size: 0.92rem;
        margin-bottom: 2px;
    }

    .info-text-value {
        color: #475569;
        font-size: 0.9rem;
        line-height: 1.5;
    }

    .info-text-value a {
        color: #e65100;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.2s ease;
    }

    .info-text-value a:hover {
        color: #ff6b00;
        text-decoration: underline;
    }

    .contact-form-panel {
        padding-left: 15px;
    }

    .form-panel-title {
        font-family: 'Playfair Display', serif !important;
        font-weight: 700 !important;
        font-size: 1.6rem !important;
        color: #0f172a !important;
        margin-bottom: 6px;
    }

    .form-panel-sub {
        color: #64748b;
        font-size: 0.92rem;
        margin-bottom: 26px;
    }

    .contact-card label {
        font-weight: 600 !important;
        color: #334155 !important;
        font-size: 0.88rem !important;
        margin-bottom: 6px !important;
    }

    .contact-card .form-control {
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 16px !important;
        padding: 12px 18px !important;
        font-size: 0.94rem !important;
        color: #0f172a !important;
        background: #ffffff !important;
        transition: all 0.25s ease !important;
        box-shadow: none !important;
    }

    .contact-card .form-control:focus {
        border-color: #ff6b00 !important;
        box-shadow: 0 0 0 4px rgba(255, 107, 0, 0.12) !important;
    }

    .contact-card textarea.form-control {
        border-radius: 20px !important;
    }

    .btn-contact-submit {
        background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 30px !important;
        padding: 13px 36px !important;
        font-weight: 700 !important;
        font-size: 1rem !important;
        box-shadow: 0 6px 20px rgba(230, 81, 0, 0.28) !important;
        transition: all 0.25s ease !important;
    }

    .btn-contact-submit:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 10px 25px rgba(230, 81, 0, 0.4) !important;
        color: #ffffff !important;
    }

    .error-message {
        font-size: 0.8rem;
        margin-top: 4px;
        display: block;
    }

    .support-badge-box {
        background: #ffffff;
        border-radius: 14px;
        padding: 16px;
        border: 1px solid #ffd8c0;
        margin-top: 15px;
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
                        <i class="fa fa-chevron-right"></i> <span class="breadcrumbtext">Contact Us</span>
                    </span>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Hero Section -->
<div class="contact-hero-section text-center">
    <div class="container" style="max-width: 1280px;">
        <h1 class="contact-hero-title">Get in Touch with Us</h1>
        <p class="contact-hero-sub">Have questions or need assistance with our astrology services? We are here to support you 24/7.</p>
    </div>
</div>

<!-- Main Contact Section -->
<div class="contact-page-wrapper py-5">
    <div class="container" style="max-width: 1280px;">
        <div class="row justify-content-center">
            <div class="col-lg-11">
                <div class="contact-card">
                    <div class="row">
                        <!-- Left Info Column -->
                        <div class="col-lg-5 mb-4 mb-lg-0">
                            <div class="contact-info-panel">
                                <div>
                                    <h2 class="contact-brand-title">{!! $appName->value !!}</h2>
                                    <span class="contact-brand-sub"><i class="fa-solid fa-sparkles mr-1"></i> Consult Online {{ ucfirst($professionTitle) }} Anytime</span>
                                    
                                    <div class="info-item">
                                        <div class="info-icon-badge">
                                            <i class="fa-solid fa-location-dot"></i>
                                        </div>
                                        <div>
                                            <div class="info-text-label">Office Address</div>
                                            <div class="info-text-value">{!! $siteaddress !!}</div>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-icon-badge">
                                            <i class="fa-solid fa-headset"></i>
                                        </div>
                                        <div>
                                            <div class="info-text-label">Customer Support</div>
                                            <div class="info-text-value">{!! $sitenumber !!}</div>
                                        </div>
                                    </div>

                                    <div class="info-item mb-0">
                                        <div class="info-icon-badge">
                                            <i class="fa-solid fa-envelope"></i>
                                        </div>
                                        <div>
                                            <div class="info-text-label">Email Address</div>
                                            <div class="info-text-value">
                                                <a href="mailto:{!! $siteemail !!}">{!! $siteemail !!}</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="support-badge-box mt-4">
                                    <div class="d-flex align-items-center">
                                        <div class="mr-3 text-warning font-22">
                                            <i class="fa-solid fa-clock font-24"></i>
                                        </div>
                                        <div>
                                            <h4 class="font-14 font-weight-bold mb-1" style="color: #0f172a;">Quick Assistance</h4>
                                            <p class="mb-0 font-12 text-muted">Our support team responds within 24 hours.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Form Column -->
                        <div class="col-lg-7 contact-form-panel">
                            <h2 class="form-panel-title">Have any questions?</h2>
                            <p class="form-panel-sub">We are happy to help. Tell us your issue and we will get back to you at the earliest.</p>

                            <div class="alert" role="alert" style="display: none;"></div>

                            <form id="contactform" method="post" action="{{ route('front.store.contact') }}" novalidate>
                                @csrf
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="contact_name">Your Name <span class="text-danger">*</span></label>
                                        <input autocomplete="off" class="form-control" id="contact_name"
                                            name="contact_name" placeholder="Enter your full name" type="text">
                                        <span id="contact_name_error" class="error-message text-danger"></span>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label for="contact_email">Email Address <span class="text-danger">*</span></label>
                                        <input autocomplete="off" class="form-control" id="contact_email"
                                            name="contact_email" placeholder="Enter your email address" type="text">
                                        <span id="contact_email_error" class="error-message text-danger"></span>
                                    </div>

                                    <div class="col-md-12 mb-4">
                                        <label for="contact_message">Your Message <span class="text-danger">*</span></label>
                                        <textarea autocomplete="off" class="form-control inputtextarea" id="contact_message"
                                            maxlength="500" name="contact_message" placeholder="Write your message or inquiry here..."
                                            rows="5" style="height:150px; width:100%"></textarea>
                                        <span id="contact_message_error" class="error-message text-danger"></span>
                                    </div>

                                    <div class="col-md-12 text-left">
                                        <button type="submit" class="btn btn-contact-submit w-100">
                                            <i class="fa-solid fa-paper-plane mr-2"></i> Submit Message
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('#contactform').submit(function(event) {
        event.preventDefault();
        var formData = $(this).serialize();
        $('.error-message').text('');

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                $('#contactform')[0].reset();
                $('.alert').removeClass('alert-danger').addClass('alert-success').text(response.success).fadeIn();
                setTimeout(function() {
                    $('.alert').fadeOut();
                }, 3000);
            },
            error: function(xhr, status, error) {
                if (xhr.status === 422) {
                    var errors = xhr.responseJSON.errors;
                    $.each(errors, function(field, errorMessage) {
                        $('#' + field + '_error').text(errorMessage[0]);
                    });
                    $('.alert').removeClass('alert-success').addClass('alert-danger').text('There are errors in your form. Please correct them.').fadeIn();
                } else {
                    $('.alert').removeClass('alert-success').addClass('alert-danger').text('Server Error: ' + error).fadeIn();
                }
            }
        });
    });
});
</script>
@endsection