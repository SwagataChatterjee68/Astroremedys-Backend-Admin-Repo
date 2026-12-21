@extends('frontend.layout.master')

<style>
    .activity-page-wrapper {
        background-color: var(--theme-base, #fff8f5) !important;
        min-height: 85vh;
        padding-bottom: 60px;
    }

    .activity-card {
        background: #FFFDF0 !important;
        border: 1px solid #F7E580 !important;
        border-radius: 24px !important;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05) !important;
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

    .wallet-header-banner {
        background: #FFFDE6 !important;
        border: 1.5px solid #F7E580 !important;
        border-radius: 20px !important;
        padding: 24px 28px !important;
        margin-bottom: 28px !important;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03) !important;
    }

    .btn-add-money-modern {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        border: none !important;
        border-radius: 30px !important;
        padding: 10px 32px !important;
        font-weight: 700 !important;
        font-size: 15px !important;
        box-shadow: 0 6px 18px rgba(251, 192, 45, 0.35) !important;
        transition: all 0.25s ease !important;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-add-money-modern:hover {
        transform: translateY(-2px) !important;
        background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
        box-shadow: 0 10px 24px rgba(255, 160, 0, 0.45) !important;
        color: #000000 !important;
    }

    .activity-nav-tabs {
        border-bottom: 2px solid #F7E580 !important;
        gap: 12px;
        margin-bottom: 24px;
    }

    .activity-nav-tabs .nav-link {
        border: none !important;
        border-bottom: 3px solid transparent !important;
        font-weight: 700 !important;
        font-size: 15px !important;
        color: #64748b !important;
        padding: 10px 24px !important;
        border-radius: 12px 12px 0 0 !important;
        transition: all 0.2s ease !important;
        text-decoration: none !important;
    }

    .activity-nav-tabs .nav-link.active,
    .activity-nav-tabs .nav-link:hover {
        color: #d78b00 !important;
        border-bottom-color: #FBC02D !important;
        background: #FFFDE6 !important;
    }

    .modern-table-card {
        border-radius: 16px !important;
        border: 1px solid #F7E580 !important;
        overflow: hidden !important;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.02) !important;
    }

    .modern-table-card table {
        margin-bottom: 0 !important;
    }

    .modern-table-card table thead {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
    }

    .modern-table-card table thead th {
        color: #000000 !important;
        font-weight: 700 !important;
        font-size: 0.85rem !important;
        letter-spacing: 0.5px !important;
        text-transform: uppercase !important;
        border: none !important;
    }    padding: 14px 18px !important;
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

    .status-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        text-transform: capitalize;
    }

    .status-badge-pill.success {
        background: #e8f5e9;
        color: #1b5e20;
        border: 1px solid #a5d6a7;
    }

    .status-badge-pill.danger {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fca5a5;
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
                            <i class="fa fa-chevron-right"></i> <a href="{{ route('front.getMyWallet') }}"
                                style="color:white;text-decoration:none" class="breadcrumbtext">My Wallet</a>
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
                
                <!-- Title Header -->
                <div class="text-left pb-4">
                    <h1 class="activity-hero-title"><i class="fa-solid fa-wallet text-warning mr-2"></i>My Wallet</h1>
                    <p class="activity-hero-sub">Check your balance, add money, and see your complete transaction history here.</p>
                </div>

                <!-- Wallet Balance Banner -->
                <div class="d-flex flex-column flex-md-row align-items-center justify-content-between wallet-header-banner">
                    <div class="d-flex align-items-center mb-3 mb-md-0">
                        <div class="mr-3 d-flex align-items-center justify-content-center rounded-circle" style="width: 55px; height: 55px; background: linear-gradient(135deg, #ff6b00 0%, #e65100 100%); color: #ffffff; box-shadow: 0 4px 12px rgba(255, 107, 0, 0.25);">
                            <i class="fa-solid fa-wallet" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <h3 class="font24 color-red font-weight-bold m-0 p-0">
                                <span id="wallbalance">
                                    @if($walletType == 'coin')
                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="18">
                                    @else
                                        {{ $currency['value'] }}
                                    @endif
                                    {{ $getProfile['data']['totalWalletAmount'] ?? 0 }}
                                </span>
                            </h3>
                            <span class="font-13 text-muted font-weight-semibold">Available Current Balance</span>
                        </div>
                    </div>

                    <div>
                        <button class="btn btn-chat chatbrown" id="walletPlanLoader" type="button" style="display:none;" disabled="">
                            <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            Loading..
                        </button>

                        <a href="{{ route('front.walletRecharge') }}" class="btn-add-money-modern" id="btnAddMoney">
                            <i class="fa-solid fa-circle-plus"></i> Add Money
                        </a>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="d-flex flex-nowrap nav nav-tabs activity-nav-tabs">
                    <a data-toggle="tab" id="paymentLog" href="#paymentLogsTable"
                        class="nav-link active">
                        Payment Logs
                    </a>
                    <a data-toggle="tab" id="walletTransaction" href="#walletTransactionTable"
                        class="nav-link">
                        Wallet Transaction
                    </a>
                </div>

                <!-- Tab Content -->
                <div class="tab-content mt-3">
                    <!-- Payment Logs Tab -->
                    <div class="tab-pane fade show active" id="paymentLogsTable">
                        <div class="pt-1 pb-3" id="historydate">
                            <h3 class="font18 font-weight-bold colorblack mb-0">Payment Logs</h3>
                        </div>
                        
                        <div class="modern-table-card table-responsive table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Payment Mode</th>
                                        <th>Amount</th>
                                        <th>Cashback Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($getUserById['recordList'][0]['paymentLogs']['payment'] as $walletdata)
                                        @if (!empty($walletdata))
                                            <tr>
                                                <td class="font-weight-bold">#{{ $walletdata['orderId'] }}</td>
                                                <td><span class="badge badge-light px-2 py-1 font-12">{{ $walletdata['paymentMode'] }}</span></td>
                                                <td class="text-success font-weight-bold">
                                                    (+) 
                                                    @if($walletType == 'coin')
                                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                    @else
                                                        {{ $currency['value'] }}
                                                    @endif
                                                    {{ number_format($walletdata['amount'], 2) }}
                                                </td>
                                                <td class="text-info font-weight-bold">
                                                    (+) 
                                                    @if($walletType == 'coin')
                                                        <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                    @else
                                                        {{ $currency['value'] }}
                                                    @endif
                                                    {{ number_format($walletdata['cashback_amount'], 2) }}
                                                </td>
                                                @if ($walletdata['paymentStatus'] == 'success')
                                                    <td><span class="status-badge-pill success">🟢 {{ $walletdata['paymentStatus'] }}</span></td>
                                                @else
                                                    <td><span class="status-badge-pill danger">🔴 {{ $walletdata['paymentStatus'] }}</span></td>
                                                @endif
                                                <td class="text-muted">{{ date("d-m-Y h:i a" , strtotime($walletdata['created_at'])) }}</td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Wallet Transaction Tab -->
                    <div class="tab-pane fade" id="walletTransactionTable">
                        <div class="pt-1 pb-3" id="historydate">
                            <h3 class="font18 font-weight-bold colorblack mb-0">Transaction History</h3>
                        </div>

                        <div class="modern-table-card table-responsive table-container">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Transaction Details</th>
                                        <th>Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($getUserById['recordList'][0]['walletTransaction']['wallet'] as $walletdata)
                                        @if (!empty($walletdata))
                                            <tr>
                                                <td>
                                                    <div class="font-weight-bold text-dark font-15">
                                                        @if ($walletdata['transactionType'] == 'Call' || $walletdata['transactionType'] == 'Chat' || $walletdata['transactionType'] == 'VideoCall')
                                                            {{ $walletdata['transactionType'] }} with
                                                            {{ $walletdata['name'] }} for
                                                            {{ $walletdata['totalMin'] }} minutes
                                                        @elseif($walletdata['transactionType'] == 'aiChat' )
                                                            Chat with {{ $walletdata['aiastrologername'] }} for {{ $walletdata['totalMin'] }} minutes
                                                        @elseif($walletdata['transactionType'] == 'astromallOrder' && $walletdata['isCredit']==0)
                                                            Product Ordered
                                                        @elseif($walletdata['transactionType'] == 'pujaOrder' && $walletdata['isCredit']==0)
                                                            Puja Ordered
                                                        @elseif($walletdata['transactionType'] == 'astromallOrder' && $walletdata['isCredit']==1)
                                                            Product Cancelled
                                                        @elseif($walletdata['transactionType'] == 'Gift')
                                                            Sent {{ $walletdata['transactionType'] }} to {{ $walletdata['name'] }}
                                                        @elseif($walletdata['transactionType'] == 'KundliView')
                                                            {{ $walletdata['transactionType'] }}
                                                        @else
                                                            {{ $walletdata['transactionType'] }} Received
                                                        @endif
                                                    </div>
                                                    <div class="font-12 text-muted mt-1">
                                                        <i class="fa-regular fa-clock mr-1"></i>{{ date('d-m-Y h:i a', strtotime($walletdata['created_at'])) }}
                                                    </div>
                                                </td>
                                                @if ($walletdata['transactionType'] == 'Cashback' || $walletdata['transactionType'] == 'pujaRefund' || ($walletdata['transactionType'] == 'astromallOrder' && $walletdata['isCredit']==1) || ($walletdata['transactionType'] == 'Referral' && $walletdata['isCredit']==1))
                                                    <td class="text-success font-weight-bold font-15">
                                                        (+) 
                                                        @if($walletType == 'coin')
                                                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                        @else
                                                            {{ $currency['value'] }}
                                                        @endif
                                                        {{ number_format($walletdata['amount'], 2) }}
                                                    </td>
                                                @else
                                                    <td class="text-danger font-weight-bold font-15">
                                                        (-) 
                                                        @if($walletType == 'coin')
                                                            <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="15">
                                                        @else
                                                            {{ $currency['value'] }}
                                                        @endif
                                                        {{ number_format($walletdata['amount'], 2) }}
                                                    </td>
                                                @endif
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

@endsection

@section('scripts')
<script>
    $(document).ready(function(){
        $("#paymentLog").on('click',function(){
            $('#paymentLog').addClass("active");
            $('#walletTransaction').removeClass("active");
        });

        $("#walletTransaction").on('click',function(){
            $('#walletTransaction').addClass("active");
            $('#paymentLog').removeClass("active");
        });
    });
</script>
@endsection
