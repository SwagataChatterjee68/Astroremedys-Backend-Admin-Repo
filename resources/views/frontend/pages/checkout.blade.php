@extends('frontend.layout.master')
@section('content')
<style>
    /* Clean up modal form inputs */
    #checkout .modal-content {
        border-radius: 15px;
        overflow: hidden;
    }

    /* Remove outer border wrapper on select2 containers */
    #checkout .select2-container {
        border: none !important;
        outline: none !important;
        width: 100% !important;
    }

    /* Input fields & Select2 selection styling matching the form */
    #checkout .form-control:not(.mobilenumber),
    #checkout .select2-container--default .select2-selection--single {
        height: 42px !important;
        min-height: 42px !important;
        border-radius: 25px !important;
        border: 1px solid #F9C5CA !important;
        background-color: #FFFDF0 !important;
        box-shadow: none !important;
        font-size: 14px !important;
        color: #333 !important;
        display: flex !important;
        align-items: center !important;
    }

    #checkout .form-control:focus {
        border-color: #EE4E5E !important;
        box-shadow: 0 0 0 0.15rem rgba(238, 78, 94, 0.2) !important;
    }

    /* Select2 inner text alignment */
    #checkout .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 40px !important;
        padding-left: 16px !important;
        padding-right: 25px !important;
        color: #495057 !important;
    }

    #checkout .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
        top: 0 !important;
        right: 10px !important;
    }

    /* Phone dropdown container inside modal */
    #checkout .country-dropdown-container {
        height: 42px !important;
        border-radius: 25px !important;
        border: 1px solid #F9C5CA !important;
        background-color: #FFFDF0 !important;
        overflow: hidden !important;
    }

    #checkout .country-dropdown-container select,
    #checkout .country-dropdown-container .select2-container {
        width: 110px !important;
        min-width: 110px !important;
        border: none !important;
        border-right: 1px solid #F9C5CA !important;
        border-radius: 0 !important;
        background: transparent !important;
    }

    #checkout .country-dropdown-container .select2-container--default .select2-selection--single {
        border: none !important;
        border-radius: 0 !important;
        background: transparent !important;
        height: 40px !important;
    }

    #checkout .country-dropdown-container input.mobilenumber {
        border: none !important;
        background: transparent !important;
        height: 40px !important;
        border-radius: 0 !important;
        padding-left: 12px !important;
    }

    /* Clean styling for Select2 dropdown popup */
    .select2-dropdown {
        border: 1px solid #F9C5CA !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 15px rgba(0,0,0,0.12) !important;
        background-color: #ffffff !important;
        z-index: 1060 !important;
        overflow: hidden !important;
    }

    .select2-search--dropdown {
        padding: 8px 10px !important;
        background-color: #FFFDF0 !important;
    }

    .select2-search--dropdown .select2-search__field {
        border: 1px solid #F9C5CA !important;
        border-radius: 20px !important;
        outline: none !important;
        box-shadow: none !important;
        padding: 6px 14px !important;
        font-size: 13.5px !important;
        background-color: #ffffff !important;
    }

    .select2-search--dropdown .select2-search__field:focus {
        border-color: #EE4E5E !important;
    }

    .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
        background-color: #EE4E5E !important;
        color: #ffffff !important;
    }

    .select2-results__option {
        padding: 8px 14px !important;
        font-size: 13.5px !important;
    }
</style>
@php
        $price = (float) $getproductdetails->amount * $quantity;
        $deliveryCharge = (float) $getproductdetails->delivery_charge;
        $countries = DB::table('countries2')
    ->get();

     $countries2 = DB::table('countries')
    ->orderByRaw("CASE WHEN phonecode = 91 THEN 0 ELSE 1 END")
    ->get();
@endphp
    <div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
        <div class="container">
            <div class="row afterLoginDisplay">
                <div class="col-md-12 d-flex align-items-center">
                    <span style="text-transform: capitalize; ">
                        <span class="text-white breadcrumbs">
                            <a href="{{ route('front.home') }}" style="color:white;text-decoration:none">
                                <i class="fa fa-home font-18"></i>
                            </a>
                             <i class="fa fa-chevron-right"></i> <a href="{{ route('front.checkout',['id' => $getproductdetails->id]) }}"
                                style="color:white;text-decoration:none">Checkout </a>

                        </span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade rounded mt-2 mt-md-5 login-offer" id="checkout" tabindex="-1" role="dialog"
        aria-labelledby="myLargeModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-md modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">

                    <h4 class="modal-title font-weight-bold">
                        SHIPPING DETAILS
                    </h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body pt-0 pb-0">

                    <div class="bg-white body">
                        <div class="row ">

                            <div class="col-lg-12 col-12 ">
                                <div class="mb-3 ">

                                    <form class="px-3 font-14" method="post" id="orderAddress" autocomplete="on">

                                        <input type="hidden" name="id" value="{{ authcheck()['id'] }}">
                                        <input type="hidden" name="userId" value="{{ authcheck()['id'] }}">
                                        <div class="row">
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="nameInput">Name&nbsp;<span class="color-red">*</span></label>
                                                    <input class="form-control border-pink matchInTxt shadow-none"
                                                        id="nameInput" name="name" placeholder="Enter Name"
                                                        type="text" value="" pattern="^[a-zA-Z\s]{2,50}$" title="Name should contain only letters and be between 2 and 50 characters long." required
                                                        autocomplete="name"
                                                        oninput="this.value = this.value.replace(/[^a-zA-Z\s]/g, '')">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="contactInput">Phone No<span class="color-red font-weight-bold">*</span></label>
                                                    <div class="country-dropdown-container">
                                                        <select class="form-control select2" id="countryCode" name="countryCode" required>
                                                            @foreach ($countries2 as $country)
                                                            <option data-country="in" value="{{$country->phonecode}}" data-ucname="India">
                                                                +{{ $country->phonecode }} {{ $country->iso }}
                                                            </option>
                                                            @endforeach
                                                        </select>
                                                        <!-- Mobile Number Input -->
                                                        <input class="form-control mobilenumber text-box single-line" id="contactInput" maxlength="12" name="phoneNumber" type="tel" pattern="\d{7,12}" inputmode="numeric" placeholder="Enter Phone Number" required autocomplete="tel" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="flatNoInput">Flat No / Building <small class="text-muted">(optional)</small></label>
                                                    <input class="form-control border-pink matchInTxt shadow-none"
                                                        id="flatNoInput" name="flatNo" placeholder="Enter Flat / Building (optional)"
                                                        type="text" value="" autocomplete="address-line1">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="localityInput">Locality&nbsp;<span class="color-red">*</span></label>
                                                    <input class="form-control border-pink matchInTxt shadow-none"
                                                        id="localityInput" name="locality" placeholder="Enter Locality"
                                                        type="text" value="" required autocomplete="address-line2">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="landmarkInput">Landmark&nbsp;<span class="color-red">*</span></label>
                                                    <input class="form-control border-pink matchInTxt shadow-none"
                                                        id="landmarkInput" name="landmark" placeholder="Enter Landmark"
                                                        type="text" value="" required autocomplete="address-level3">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="country">Country <span class="color-red">*</span></label>
                                                    <select class="form-control select2" name="country" id="country" required>
                                                        <option value="">Select Country</option>
                                                        @foreach($countries as $country)
                                                            <option value="{{ $country->id }}">{{ $country->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="stateInput">State&nbsp;<span class="color-red">*</span></label>
                                                    <input class="form-control border-pink matchInTxt shadow-none"
                                                        id="stateInput" name="state" placeholder="Enter State"
                                                        type="text" value="" required autocomplete="address-level1">
                                                </div>
                                            </div>
                                            
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="cityInput">City&nbsp;<span class="color-red">*</span></label>
                                                    <input class="form-control border-pink matchInTxt shadow-none"
                                                        id="cityInput" name="city" placeholder="Enter City"
                                                        type="text" value="" required autocomplete="address-level2">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6 py-3">
                                                <div class="form-group mb-0">
                                                    <label for="pincodeInput">Pincode&nbsp;<span class="color-red">*</span></label>
                                                    <input class="form-control border-pink matchInTxt shadow-none"
                                                        id="pincodeInput" name="pincode" placeholder="Enter Pincode"
                                                        type="text" value="" pattern="\d{6}"
                                                        inputmode="numeric" title="Pincode should be a 6 digit number." required
                                                        autocomplete="postal-code"
                                                        oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-12 col-md-12 py-3">
                                            <div class="row">
                                                <div class="col-12 pt-md-3 text-center mt-2">
                                                    <button type="submit"
                                                        class="btn btn-block btn-chat px-4 px-md-5 mb-2"
                                                        id="addressBtn">Add Address</button>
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
@php
    use Symfony\Component\HttpFoundation\Session\Session;
    $session = new Session();
    $token = $session->get('token');
@endphp
<script>
$(document).ready(function () {
    $('#checkout').on('shown.bs.modal', function () {
        if ($.fn.select2) {
            $('.select2').select2({
                dropdownParent: $('#checkout'),
                width: '100%'
            });
        }
    });

    $('#addressBtn').click(function(e) {
        e.preventDefault();

        var form = document.getElementById('orderAddress');
        if (form.checkValidity() === false) {
            form.reportValidity();
            return;  
        }

        var $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...');

        var formData = $('#orderAddress').serialize();

        $.ajax({
            url: '{{ route('api.addOrderAddress', ['token' => $token]) }}',
            type: 'POST',
            data: formData,
            success: function(response) {
                toastr.success('Address Added Successfully');
                setTimeout(function() {
                    window.location.reload();
                }, 1500);
            },
            error: function(xhr, status, error) {
                $btn.prop('disabled', false).html('Add Address');
                if (xhr.responseJSON && xhr.responseJSON.recordList && xhr.responseJSON.recordList.message) {
                    toastr.error(xhr.responseJSON.recordList.message);
                } else {
                    toastr.error(xhr.responseText || 'Error adding address');
                }
            }
        });
    });
});
</script>


    <div class="ds-head-populararticle bg-white cat-pages">
        <div class="container">
            <div class="row py-3">
                <div class="col-sm-12 mt-4">
                    <div class="row">
                        <div class="col-12 mb-5">
                            <h2 class="cat-heading font-24 font-weight-bold">Checkout <span class="color-red">Form</span>
                            </h2>

                        </div>
                        <div class="col-lg-8 col-12 ">
                            <div class="mb-3 shadow-pink">
                                <div class="bg-pink color-red text-center font-weight-semi-bold py-1 px-3">
                                    SELECT ADDRESS
                                </div>
                                <div class="row">
                                    <div class="col-lg-3 col-md-3 col-sm-6 ml-auto">
                                        <a role="button" data-toggle="modal" data-target="#checkout"
                                            class="mt-3 btn view-more color-red font-weight-normal mb-2">
                                            Add Address
                                        </a>
                                    </div>

                                </div>


                                <form class="px-3 font-14" method="post" id="orderForm" autocomplete="off">

                                    <div class="table-responsive  mt-4 mb-4 ">
                                        <table class="table  border-pink font-14 mb-0 text-center">
                                            <tbody>
                                                <tr class="bg-pink color-red">
                                                    <td>#</td>
                                                    <td>Name</td>
                                                    <td>Phone</td>
                                                    <td>Address</td>
                                                </tr>

                                                @foreach ($getOrderAddress['recordList'] as $getOrderAddress)
                                                    <tr>
                                                        <td> <input type="radio" name="orderAddressId"
                                                                value="{{ $getOrderAddress['id'] }}"></td>
                                                        <td>{{ $getOrderAddress['name'] }}</td>
                                                        <td>{{ $getOrderAddress['phoneNumber'] }}</td>
                                                        <td>{{ implode(',', array_filter([$getOrderAddress['flatNo'] ?? null, $getOrderAddress['locality'] ?? null, $getOrderAddress['landmark'] ?? null, $getOrderAddress['city'] ?? null, $getOrderAddress['state'] ?? null, $getOrderAddress['country'] ?? null, $getOrderAddress['pincode'] ?? null], fn($v) => $v !== null && $v !== '')) }}
                                                        </td>

                                                    </tr>
                                                @endforeach



                                            </tbody>
                                        </table>
                                    </div>


                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="shadow-pink p-1">
                                <div class="bg-pink color-red text-center font-weight-semi-bold py-1 px-3">
                                    Product Detail
                                </div>
                                <div class="border-0 mt-2">
                                    <div class="card-body pt-0">
                                        <div class="row justify-content-between mb-3">
                                            <div class="col-auto">
                                                <div class="media">
                                                    <img class="img-fluid  mb-3" src="{{ Str::startsWith($getproductdetails->productImage, ['http://','https://']) ? $getproductdetails->productImage : '/' . $getproductdetails->productImage }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Customer image" onclick="openImage('{{ $getproductdetails->productImage }}')" width="350" height="350"/>
                                                </div>
                                                <div class="media-body">
                                                        <p class="mb-0">
                                                            <b>{{ $getproductdetails->name }}@if ($quantity > 1) × {{ $quantity }}@endif</b></p>
                                                        <small
                                                            class="text-muted">{!! \Illuminate\Support\Str::limit($getproductdetails->features, 200) !!}</small>
                                                    </div>
                                            </div>
                                             <input type="hidden" name="userId"
                                                value="{{ authcheck()['id'] }}">
                                             <input type="hidden" name="productCategoryId"
                                                value="{{ $getproductdetails->productCategoryId }}">
                                             <input type="hidden" name="productId"
                                                value="{{ $getproductdetails->id }}">
                                             <input type="hidden" name="quantity" value="{{ $quantity }}">

                                        </div>
                                        <div class="row justify-content-between ">
                                            <div class="col-auto">
                                                <p><span>Price:</span></p>
                                            </div>
                                            <div class="col-auto my-auto">
                                                <p><span>
                                                    @if($walletType == 'coin')
                                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                    @else
                                                        {{ $currency['value'] }}
                                                    @endif
                                                    {{ number_format($price, 2) }}</span>
                                                </p><small>(incl of all taxes) </small>
                                                <input type="hidden"
                                                   value="{{ number_format($price, 2, '.', '') }}"
                                                   name="payableAmount">

                                            </div>
                                        </div>

                                        {{-- <div class="row justify-content-between">
                                            <div class="col-auto">
                                                <p><span>Gst( {{ $gstvalue['value'] }}%):</span></p>
                                            </div>
                                            <div class="col-auto my-auto">
                                                <p><span>
                                                   @if($walletType == 'coin')
                                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                    @else
                                                        {{ $currency['value'] }}
                                                    @endif
                                                    {{ number_format($getproductdetails->amount * ($gstvalue['value'] / 100), 2) }}</span>
                                                </p>
                                                <input type="hidden" value="{{ $gstvalue['value'] }}"
                                                    name="gstPercent">
                                            </div>
                                        </div> --}}
                                        <div class="row justify-content-between">
                                            <div class="col-auto">
                                                <p>Delivery charge:</p>
                                            </div>
                                            <div class="col-auto my-auto">
                                                <p>
                                                    @if($deliveryCharge > 0)
                                                    @if($walletType == 'coin')
                                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                    @else
                                                        {{ $currency['value'] }}
                                                    @endif
                                                    {{ number_format($deliveryCharge, 2) }}
                                                    @else
                                                    Free
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                        <hr>
                                        <div class="row justify-content-between mb-2">
                                            <div class="col-auto">
                                                <p><b>Total Price:</b></p>
                                            </div>
                                            <div class="col-auto my-auto color-red">
                                                <p><b>
                                                    @if($walletType == 'coin')
                                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                    @else
                                                        {{ $currency['value'] }}
                                                    @endif
                                                    {{ number_format($price + $deliveryCharge, 2) }}</b>
                                                </p>
                                               <input type="hidden"
                                                   value="{{ number_format($price + $deliveryCharge, 2, '.', '') }}"
                                                   name="totalPayable" id="totalPayable">

                                            </div>
                                        </div>

                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-12 py-3">
                                <div class="row">

                                    <div class="col-12 pt-md-3 text-center mt-2">
                                        <button type="submit" class="btn btn-block btn-chat px-4 px-md-5 mb-2"
                                            id="orderBtn">Buy Now</button>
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
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            dropdownParent: $('#checkout'),
            width: '100%'
        });
    });
</script>

    <script>
        $(document).ready(function() {
            $('#orderBtn').click(function(e) {
                e.preventDefault();

                @php
                    $token = $session->get('token');

                    $wallet = DB::table('user_wallets')
                    ->where('userId', '=', authcheck()['id'])
                    ->first();

                    if (!$wallet) {
                        $wallet = (object) ['amount' => 0];
                    }

                @endphp

                var paymentMethod = 'wallet';

                if (!$("input[name='orderAddressId']:checked").val()) {
                    toastr.error('Please select an address.');
                    return;
                }

                var payableAmount=$("#totalPayable").val();
                var walletamount="{{$wallet->amount}}";

                newpayableAmount=(parseFloat(payableAmount.replace(/,/g, '')));

                if(walletamount < newpayableAmount){
                    toastr.error('Insufficient Balance in wallet');
                    $.ajax({
                        url: '{{ route('user.addpayment', ['token' => $token]) }}',
                        type: 'POST',
                        data: {
                            'amount':newpayableAmount,
                            'cashback_amount':0
                        },
                        success: function(response) {
                            window.location.href = response.url;
                            // console.log(response);
                        },

                        error: function(xhr, status, error) {
                            toastr.error(xhr.responseText);
                        }
                     });
                    // window.location.href="{{ route('front.walletRecharge') }}";
                    return false;
                }


                // var formData = $('#orderForm').serialize();
                // formData += '&paymentMethod=' + encodeURIComponent(paymentMethod);
                // console.log(formData);


                // Show SweetAlert confirmation dialog
                Swal.fire({
                    title: 'Are you sure?',
                    text: "Do you want to proceed with the order?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, order now!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // User confirmed, proceed with the order
                        var paymentMethod = 'wallet';
                        var formData = $('#orderForm').serialize();
                        formData += '&paymentMethod=' + encodeURIComponent(paymentMethod);

                        $.ajax({
                            url: '{{ route('api.addUserOrder', ['token' => $token]) }}',
                            type: 'POST',
                            data: formData,
                            success: function(response) {
                                toastr.success('Product Ordered Successfully');
                                try {
                                    localStorage.setItem('ar_cart', JSON.stringify(JSON.parse(localStorage.getItem('ar_cart') || '[]').filter(function(p) {
                                        return p.id !== '{{ $getproductdetails->id }}';
                                    })));
                                } catch (e) {}
                                setTimeout(function() {
                                    window.location.href = '{{ route('front.home') }}';
                                }, 1500);
                            },
                            error: function(xhr, status, error) {
                                var responseObj = xhr.responseJSON || (xhr.responseText ? JSON.parse(xhr.responseText) : null);
                                if (responseObj && responseObj.message) {
                                    toastr.error(responseObj.message);
                                } else if (responseObj && responseObj.error) {
                                    if (typeof responseObj.error === 'string') {
                                        toastr.error(responseObj.error);
                                    } else {
                                        var firstErrKey = Object.keys(responseObj.error)[0];
                                        var firstErrMsg = responseObj.error[firstErrKey];
                                        toastr.error(Array.isArray(firstErrMsg) ? firstErrMsg[0] : firstErrMsg);
                                    }
                                } else {
                                    toastr.error('Order processing failed. Please try again.');
                                }
                            }
                        });
                    }
                });
            });
        });
    </script>
@endsection
