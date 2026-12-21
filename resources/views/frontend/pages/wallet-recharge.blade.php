@extends('frontend.layout.master')
@section('content')

<style>
    .ds-head-body {
        background-color: #FFF8CC !important;
        min-height: 85vh;
        padding-top: 24px;
        padding-bottom: 60px;
        font-family: 'Inter', sans-serif;
    }

    #dashaspeaksplanpoup .modal-content {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
    }

    #planTitle {
        font-family: 'Playfair Display', serif;
        font-size: 2rem !important;
        font-weight: 800 !important;
        color: #0f172a !important;
        text-align: left;
        margin-bottom: 12px;
    }

    .normal-offer-ribbon-outer {
        background: #e8f5e9 !important;
        border: 1.5px solid #a5d6a7 !important;
        border-radius: 30px !important;
        padding: 8px 22px !important;
        display: inline-block;
        color: #2e7d32 !important;
        font-size: 0.95rem !important;
        font-weight: 700 !important;
    }

    .gWalletbalance {
        color: #1b5e20 !important;
        font-weight: 800 !important;
    }

    /* Recharge Plan Cards Grid */
    #plan-item {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 16px !important;
        justify-content: flex-start !important;
        margin-top: 20px !important;
        margin-bottom: 20px !important;
    }

    #plan-item .pprice {
        background: #FFFDF0 !important;
        border: 2px solid #F7E580 !important;
        border-radius: 20px !important;
        padding: 16px 12px !important;
        flex: 0 0 calc(50% - 12px) !important;
        min-width: 130px !important;
        position: relative !important;
        transition: all 0.25s ease !important;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.04) !important;
        text-align: center !important;
        cursor: pointer;
    }

    @media (min-width: 768px) {
        #plan-item .pprice {
            flex: 0 0 calc(25% - 12px) !important;
        }
    }

    #plan-item .pprice:hover, #plan-item .pprice.active {
        background: linear-gradient(135deg, #FFFDE6 0%, #FFF8CC 100%) !important;
        border-color: #FBC02D !important;
        transform: translateY(-4px) !important;
        box-shadow: 0 10px 25px rgba(251, 192, 45, 0.35) !important;
    }

    #plan-item .pprice .pdiscount {
        position: absolute !important;
        top: -12px !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 11px !important;
        padding: 3px 12px !important;
        border-radius: 12px !important;
        box-shadow: 0 3px 8px rgba(255, 160, 0, 0.3) !important;
        white-space: nowrap !important;
    }

    #plan-item .pprice button.add-plan {
        background: transparent !important;
        border: none !important;
        color: #0f172a !important;
        font-weight: 800 !important;
        font-size: 1.35rem !important;
        padding: 12px 0 4px 0 !important;
        box-shadow: none !important;
        width: 100% !important;
    }

    /* Custom Amount Input Box */
    .custom-amount-box {
        background: #FFFDF0 !important;
        border: 1.5px dashed #F7E580 !important;
        border-radius: 20px !important;
        padding: 18px 24px !important;
        margin-top: 20px;
    }

    .custom-amount-box label {
        font-weight: 800 !important;
        color: #0f172a !important;
        font-size: 0.95rem;
    }

    .custom-amount-box .input-group-text {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        font-weight: 800 !important;
        border: none !important;
        border-radius: 30px 0 0 30px !important;
        padding: 0 18px !important;
    }

    .custom-amount-box input.form-control {
        border: 1.5px solid #F7E580 !important;
        border-radius: 0 30px 30px 0 !important;
        height: 46px !important;
        font-size: 1.1rem !important;
        font-weight: 800 !important;
        color: #0f172a !important;
    }

    .custom-amount-box input.form-control:focus {
        border-color: #FBC02D !important;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.25) !important;
    }

    /* Order Summary Card Section */
    .astroway-calc-section {
        background: #FFFDF0 !important;
        border: 1.5px solid #F7E580 !important;
        border-radius: 24px !important;
        padding: 26px 28px !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05) !important;
    }

    .astroway-calc-section p.font-weight-bold.border-bottom {
        font-family: 'Playfair Display', serif !important;
        font-size: 1.25rem !important;
        font-weight: 800 !important;
        color: #0f172a !important;
        border-bottom: 1.5px dashed #F7E580 !important;
        padding-bottom: 12px !important;
        margin-bottom: 16px !important;
    }

    .total-cashback-amount {
        background: #e8f5e9 !important;
        border: 1.5px solid #a5d6a7 !important;
        border-radius: 16px !important;
        padding: 12px 18px !important;
        margin-top: 16px !important;
        margin-bottom: 16px !important;
    }

    #proceedbtn {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        font-weight: 800 !important;
        font-size: 1rem !important;
        border-radius: 30px !important;
        height: 48px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        box-shadow: 0 6px 18px rgba(255, 160, 0, 0.4) !important;
        border: none !important;
        transition: all 0.25s ease !important;
        cursor: pointer !important;
        width: 100% !important;
    }

    #proceedbtn:hover {
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 10px 24px rgba(255, 160, 0, 0.55) !important;
    }
</style>

    <div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
        <div class="container">
            <div class="row afterLoginDisplay">
                <div class="col-md-12 d-flex align-items-center">
                    <span style="text-transform: capitalize; ">
                        <span class="text-white breadcrumbs">
                            <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                                <i class="fa fa-home font-18"></i>
                            </a>
                            <i class="fa fa-chevron-right"></i> <a href="{{ route('front.getMyWallet') }}"
                                style="color:white;text-decoration:none">My Wallet</a>
                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>


    <div class="ds-head-body">

        <div class="container">
            <div class="row">
                <div class="col-sm-12">

                    <div id="dashaspeaksplanpoup">
                        <div class="">
                            <div class="modal-content">
                                <div class="modal-body p-0">
                                    <div class="page-body">
                                        <div class="row">
                                            <!-- Left Column: Header, Recharge Plans & Custom Amount -->
                                            <div class="col-lg-7 mb-4">
                                                <p class="txt1" id="planTitle">Add Money To Your Wallet</p>
                                                <p class="txt2" id="planDesc"></p>
                                                <div class="mb-3">
                                                    <div class="d-none align-items-center justify-content-center special-offer-ribbon-outer">
                                                        <img src="https://cdn.anytimeastro.com/dashaspeaks/web/content/anytimeastro/images/wallet-plan-offer.gif" width="43" height="43">
                                                        <span class="ribbon-content pl-2 pt-1 font-weight-semi-bold" id="UserOfrText"></span>
                                                    </div>
                                                    <div class="normal-offer-ribbon-outer">
                                                        Available Balance : <span class="gWalletbalance">
                                                        @if($walletType == 'coin')
                                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                            @else
                                                                {{ $currency['value'] }}
                                                            @endif
                                                        {{number_format($getProfile['data']['totalWalletAmount'],2)}}</span>
                                                    </div>
                                                </div>
                                                <div id="specialplan-item"></div>
                                                <p class="specialplan-otherplan d-none my-3 py-2 font-weight-bold text-center px-3">
                                                    Other Recharge Plans Available For You.</p>

                                                <!-- Preset Plan Cards Grid -->
                                                <div id="plan-item">
                                                    @foreach ($getRechargeAmount['recordList'] as $index => $amount)
                                                        <div id="pln-d301" class="pprice @if($index == 0) active @endif">
                                                            <div class="pdiscount"><span>{{ $amount['cashback'] }}% Extra</span></div>
                                                            <button class="btn add-plan w-100" id="add-301">
                                                                @if($walletType == 'coin')
                                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                                @else
                                                                    {{ $currency['value'] }}
                                                                @endif
                                                                {{ $amount['amount'] }}
                                                            </button>
                                                            <button class="btn add-plan chatbrown r-btn w-100"
                                                                id="AddPlanloader-301" type="button" style="display: none; "
                                                                disabled=""><span class="spinner-border spinner-border-sm"
                                                                    role="status" aria-hidden="true"></span> Loading...</button>
                                                        </div>
                                                    @endforeach
                                                </div>

                                                <!-- User Custom Input Option -->
                                                <div class="custom-amount-box">
                                                    <label class="d-block mb-2"><i class="fa-solid fa-pen-to-square text-warning mr-1"></i> Or Enter Custom Amount</label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">
                                                                @if($walletType == 'coin')
                                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                                @else
                                                                    {{ $currency['value'] }}
                                                                @endif
                                                            </span>
                                                        </div>
                                                        <input type="number" id="customAmountInput" class="form-control" placeholder="Enter custom recharge amount (e.g. 500)" min="10" step="10">
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Right Column: Pay Safely & Order Summary -->
                                            <div class="col-lg-5">
                                                <div class="pb-2 text-right">
                                                    <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/images/pay-safely.png') }}">
                                                </div>

                                                <div class="astroway-astro-plan-calc justify-content-between align-items-center">
                                                    <div class="astroway-astro-plan-calc-left">
                                                        <form id="prcdtopayform">
                                                            <div class="astroway-calc-section">
                                                                <p class="font-weight-bold border-bottom">Your Order</p>

                                                                <p class="d-flex justify-content-between align-items-center pt-2">
                                                                    <span id="planText" class="w-50 d-flex">Plan Value</span>
                                                                    <span id="packageText" class="w-50 d-none">Package Value</span>
                                                                    <span>:</span>
                                                                    <span class="w-50 text-right" id="total_plan_amount">
                                                                        @if($walletType == 'coin')
                                                                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                                        @else
                                                                            {{ $currency['value'] }}
                                                                        @endif
                                                                        {{ number_format($selectedamount['amount'], 2) }}
                                                                    </span>
                                                                </p>

                                                                <p class="justify-content-between align-items-center d-none" id="discount-div">
                                                                    <span class="w-50"><span id="total_plan_discount_percent"></span>% Discount</span>
                                                                    <span>:</span>
                                                                    <span class="w-50 text-right" id="total_plan_discount_amount"></span>
                                                                </p>

                                                                <p id="gst_details" class="justify-content-between align-items-center d-flex">
                                                                    <span class="w-50">
                                                                        <span id="gstval">{{ $gstvalue['value'] }}</span>% GST(+)
                                                                    </span>
                                                                    <span>:</span>
                                                                    <span class="w-50 text-right" id="total_plan_gst_amount">
                                                                        {{ number_format($selectedamount['amount'] * ($gstvalue['value'] / 100), 2) }}
                                                                    </span>
                                                                </p>

                                                                <p class="d-flex justify-content-between align-items-center font-weight-bold border-top pt-2">
                                                                    <span class="w-50">Total</span>
                                                                    <span>:</span>
                                                                    <span class="w-50 text-right total_plan_amount_with_gst">
                                                                        @if($walletType == 'coin')
                                                                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                                        @else
                                                                            {{ $currency['value'] }}
                                                                        @endif
                                                                        {{ number_format($selectedamount['amount'] + $selectedamount['amount'] * ($gstvalue['value'] / 100), 2) }}
                                                                    </span>
                                                                </p>

                                                                <div class="p-2 align-items-center total-cashback-amount position-relative d-flex" id="total-cashback-amount">
                                                                    <img src="{{ asset('public/frontend/astrowaycdn/dashaspeaks/web/content/astroway/images/cashback-icon.svg') }}">
                                                                    <span class="ml-3">
                                                                        <span class="d-block font-14">
                                                                            <span id="extracashback" class="extracashback">
                                                                                <span class="font-weight-semi-bold">
                                                                                    <span id="total_plan_cashback_percent">{{ $selectedamount['cashback'] }}% Extra</span>
                                                                                </span>
                                                                            </span>
                                                                        </span>
                                                                        <span class="d-block font-12">
                                                                            <span id="total_plan_cashback_amount">
                                                                                @if($walletType == 'coin')
                                                                                    <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                                                @else
                                                                                    {{ $currency['value'] }}
                                                                                @endif
                                                                                {{ number_format(($selectedamount['amount'] * $selectedamount['cashback']) / 100, 2) }} cashback
                                                                            </span>
                                                                            <input type="hidden" id="paycashback" name="cashback_amount" value="{{ number_format(($selectedamount['amount'] * $selectedamount['cashback']) / 100, 2) }}">
                                                                        </span>
                                                                    </span>
                                                                </div>

                                                                <input type="hidden" id="payamount" name="amount" value="{{ number_format($selectedamount['amount'] + $selectedamount['amount'] * ($gstvalue['value'] / 100), 2) }}">

                                                                <div class="astroway-astro-plan-calc-right">
                                                                    <div class="astroway-astro-plan-calc-right-mob-container mt-3">
                                                                        <div class="mb-2">
                                                                            <span type="button" class="btn btn-block" id="proceedbtn">
                                                                                Proceed To Pay &nbsp;&nbsp;
                                                                                <span>
                                                                                    @if($walletType == 'coin')
                                                                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                                                    @else
                                                                                        {{ $currency['value'] }}
                                                                                    @endif
                                                                                </span>
                                                                                <span>&nbsp;{{ number_format($selectedamount['amount'] + $selectedamount['amount'] * ($gstvalue['value'] / 100), 2) }}</span>
                                                                            </span>
                                                                        </div>

                                                                        <p class="text-center font-12 text-muted mt-2">
                                                                            By confirming this payment, you agree to our 
                                                                            <a class="text-primary" href="{{route('front.privacyPolicy')}}" target="_blank">Privacy Policy</a> 
                                                                            and <a class="text-primary" href="{{route('front.termscondition')}}" target="_blank">Terms Of Use</a>.
                                                                        </p>
                                                                    </div>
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
                        </div>
                        <input type="hidden" id="flag">
                    </div>
                </div>
            </div>
        </div>


        <div class="bg-pink-light py-4 payment-icons-section">
            <div class="container">
                <div class="row pb-2">
                    <div class="col-sm-12 text-center">
                        <h2 class="heading font-20">100% SECURE &amp; SAFE PAYMENT</h2>
                        <p class="mb-1 text-muted">Your details are secure with 3rd party payment gateway</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        var currencySymbol = `@if(systemflag('walletType') == 'Coin')
                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                              @else
                                ₹
                              @endif`;
        var gstPercent = {{ $gstvalue['value'] }};

        function updateOrderValues(planAmount, gstPercent, currencySymbol, cashbackPercent, cashbackAmount) {
            var gstAmount = (parseFloat(planAmount) * parseFloat(gstPercent)) / 100;
            var totalAmount = parseFloat(planAmount) + gstAmount;

            $('#total_plan_amount').html(currencySymbol + planAmount.toFixed(2));
            $('#total_plan_gst_amount').text(gstAmount.toFixed(2));
            $('.total_plan_amount_with_gst').html(currencySymbol + totalAmount.toFixed(2));

            $('#total_plan_cashback_percent').text(cashbackPercent + "% Extra");
            $('#total_plan_cashback_amount').html(currencySymbol + cashbackAmount.toFixed(2) + " cashback");

            // Set hidden inputs
            $('#payamount').val(totalAmount.toFixed(2));
            $('#paycashback').val(cashbackAmount.toFixed(2));

            // Dynamically update Proceed To Pay button text with exact amount
            $('#proceedbtn').html('Proceed To Pay &nbsp;&nbsp;<span>' + currencySymbol + '</span><span>&nbsp;' + totalAmount.toFixed(2) + '</span>');
        }

        // Preset plan card click handler
        $('.add-plan').click(function() {
            $('.pprice').removeClass('active');
            $(this).closest('.pprice').addClass('active');
            $('#customAmountInput').val('');

            var planAmount = parseFloat($(this).text().replace(/[^\d.]/g, '')) || 0;
            var cashbackText = $(this).closest('.pprice').find('.pdiscount span').text() || '0';
            var cashbackPercent = parseFloat(cashbackText.replace(/[^\d.]/g, '')) || 0;
            var cashbackAmount = (parseFloat(planAmount) * parseFloat(cashbackPercent)) / 100;

            updateOrderValues(planAmount, gstPercent, currencySymbol, cashbackPercent, cashbackAmount);
        });

        // User Custom Amount Input handler
        $('#customAmountInput').on('input keyup change', function() {
            var customVal = parseFloat($(this).val()) || 0;
            if (customVal > 0) {
                $('.pprice').removeClass('active');
                updateOrderValues(customVal, gstPercent, currencySymbol, 0, 0);
            }
        });
    });
</script>

<script>
    $(document).ready(function() {
        $('#proceedbtn').click(function(e) {
            e.preventDefault();

            @php
                use Symfony\Component\HttpFoundation\Session\Session;
                $session = new Session();
                $token = $session->get('token');
                $user = authcheck();
                $userId = $user ? $user->id : '';
            @endphp
            var formData = $('#prcdtopayform').serialize();
            if ('{{ $userId }}') {
                formData += '&userId={{ $userId }}';
            }

            $.ajax({
                url: '{{ route('user.addpayment', ['token' => $token]) }}',
                type: 'POST',
                data: formData,
                success: function(response) {
                    window.location.href = response.url;
                },
                error: function(xhr, status, error) {
                    toastr.error(xhr.responseText);
                }
            });
        });
    });
</script>
@endsection

