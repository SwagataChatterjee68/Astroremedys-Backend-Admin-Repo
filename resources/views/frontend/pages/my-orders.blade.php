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

    .modern-table-card {
        border-radius: 16px !important;
        border: 1px solid #e2e8f0 !important;
        overflow: hidden !important;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02) !important;
    }

    .modern-table-card table {
        margin-bottom: 0 !important;
    }

    .modern-table-card table thead {
        background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
    }

    .modern-table-card table thead th {
        color: #ffffff !important;
        font-weight: 700 !important;
        font-size: 0.85rem !important;
        letter-spacing: 0.5px !important;
        text-transform: uppercase !important;
        border: none !important;
        padding: 14px 18px !important;
        vertical-align: middle !important;
    }

    .modern-table-card table tbody td {
        padding: 16px 18px !important;
        vertical-align: middle !important;
        border-top: 1px solid #f1f5f9 !important;
        font-size: 0.92rem !important;
        color: #1e293b !important;
    }

    .modern-table-card table tbody tr:hover {
        background-color: #fffbf8 !important;
    }

    .table-container {
        max-height: 480px;
        overflow-y: auto;
    }

    .btn-cancel {
        background: #fef2f2 !important;
        color: #ef4444 !important;
        border: 1px solid #fca5a5 !important;
        box-shadow: none !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        border-radius: 20px !important;
        padding: 4px 16px !important;
        white-space: nowrap !important;
        cursor: pointer;
        transition: all 0.2s ease !important;
    }

    .btn-cancel:hover {
        background: #ef4444 !important;
        color: #ffffff !important;
    }

    .btn.view-pdf {
        border-radius: 20px !important;
        font-size: 13px !important;
        padding: 6px 16px !important;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08) !important;
        font-weight: 600 !important;
        background: #ffffff !important;
        border: 1px solid #cbd5e1 !important;
        color: #0f172a !important;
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
                            <i class="fa fa-chevron-right"></i> <a href="{{ route('front.myOrders') }}"
                                style="color:white;text-decoration:none" class="breadcrumbtext">My Orders</a>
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
                    <h1 class="activity-hero-title"><i class="fa-solid fa-bag-shopping text-warning mr-2"></i>My Orders</h1>
                    <p class="activity-hero-sub">Check your product purchase and order history here.</p>
                </div>

                <div class="pt-1 pb-3">
                    <h3 class="font18 font-weight-bold colorblack mb-0">Orders History</h3>
                </div>

                <div class="modern-table-card table-responsive table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th class="text-center">Invoice</th>
                                <th>Product Name</th>
                                <th class="text-center">Image</th>
                                <th>Price</th>
                                <th>Total</th>
                                <th class="text-center">Status</th>
                                <th>Date</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($getUserById['recordList'][0]['orders']['order'] as $orderdata)
                                @if(!empty($orderdata))
                                    <tr>
                                        <td class="text-center">
                                            <a class="btn view-pdf" href="{{$orderdata['invoice_link']}}" target="_blank">
                                                <i class="fa-solid fa-file-pdf color-red mr-1"></i> Invoice
                                            </a>
                                        </td>
                                        <td class="font-weight-bold text-dark">{{$orderdata['productName']}}@if (($orderdata['quantity'] ?? 1) > 1) × {{ $orderdata['quantity'] }}@endif</td>
                                        <td class="text-center">
                                            <img class="rounded-circle shadow-sm" src="{{ Str::startsWith($orderdata['productImage'], ['http://','https://']) ? $orderdata['productImage'] : '/' . $orderdata['productImage'] }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Product image" style="width: 48px; height: 48px; object-fit: cover;" onclick="openImage('{{ $orderdata['productImage'] }}')" />
                                        </td>
                                        <td class="text-muted font-weight-semibold">
                                            (-) 
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{number_format($orderdata['payableAmount'],2)}}
                                        </td>
                                        <td class="text-danger font-weight-bold">
                                            (-) 
                                            @if($walletType == 'coin')
                                                <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                            @else
                                                {{ $currency['value'] }}
                                            @endif
                                            {{number_format($orderdata['totalPayable'],2)}}
                                        </td>
                                        <td class="text-center">
                                            @if($orderdata['orderStatus']=='Pending')
                                                <span class="status-badge-pill pending">🟡 {{$orderdata['orderStatus']}}</span>
                                            @elseif($orderdata['orderStatus']=='Cancelled')
                                                <span class="status-badge-pill danger">🔴 {{$orderdata['orderStatus']}}</span>
                                            @else
                                                <span class="status-badge-pill success">🟢 {{$orderdata['orderStatus']}}</span>
                                            @endif
                                        </td>
                                        <td class="text-muted font-13">{{ \Carbon\Carbon::parse($orderdata['created_at'])->format('d-m-Y h:i a') }}</td>
                                        <td class="text-center">
                                            @if(in_array($orderdata['orderStatus'], ['Pending', 'Confirmed']))
                                                <form class="cancel-form d-inline">
                                                    <input type="hidden" value="{{$orderdata['id']}}" name="orderId">
                                                    <a class="btn btn-cancel cancel-btn">Cancel</a>
                                                </form>
                                            @else
                                                ---
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
$(document).ready(function() {
    $('.cancel-btn').click(function(e) {
        e.preventDefault();

        @php
            use Symfony\Component\HttpFoundation\Session\Session;
            $session = new Session();
            $token = $session->get('token');
        @endphp

        Swal.fire({
            title: 'Are you sure you want to cancel the order?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, cancel it!'
        }).then((result) => {
            if (result.isConfirmed) {
                var formData = $(this).closest('.cancel-form').serialize();

                $.ajax({
                    url: '{{ route("api.cancelOrder",['token' => $token]) }}',
                    type: 'POST',
                    data: formData,

                    success: function(response) {
                        toastr.success('Order Cancelled Successfully');
                        setTimeout(function() {
                            window.location.reload();
                        }, 2000);
                    },
                    error: function(xhr, status, error) {
                        toastr.error((xhr.responseJSON && xhr.responseJSON.message) || 'Order could not be cancelled. Please try again.');
                    }
                });
            }
        });
    });
});
</script>
@endsection
