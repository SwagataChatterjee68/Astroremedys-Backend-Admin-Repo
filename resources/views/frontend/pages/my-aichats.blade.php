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
                            <i class="fa fa-chevron-right"></i> <a href="{{ route('front.home') }}"
                                style="color:white;text-decoration:none" class="breadcrumbtext">My Ai Chats</a>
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
                    <h1 class="activity-hero-title"><i class="fa-solid fa-robot text-warning mr-2"></i>My Ai Chats</h1>
                    <p class="activity-hero-sub">Check your complete AI Astrology chat history here.</p>
                </div>

                <div class="pt-1 pb-3">
                    <h3 class="font18 font-weight-bold colorblack mb-0">Ai Chat History</h3>
                </div>

                <div class="modern-table-card table-responsive table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Transaction Details</th>
                                <th>Deduction</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($getUserById['recordList'][0]['AichatRequest']['chatHistory'] as $chatdata)
                                @if (!empty($chatdata))
                                    <tr>
                                        <td>
                                            <div class="font-weight-bold text-dark font-15">
                                                Chat with {{ $chatdata['astrologerName'] }} for {{ ceil($chatdata['chat_duration']/60) }} minutes
                                            </div>
                                            <div class="font-12 text-muted mt-1">
                                                <i class="fa-regular fa-clock mr-1"></i>{{ date('d-m-Y h:i a', strtotime($chatdata['created_at'])) }}
                                            </div>
                                            <div class="mt-1">
                                                <span class="badge badge-success px-2 py-1 font-11">🟢 Completed</span>
                                            </div>
                                        </td>

                                        <td class="text-danger font-weight-bold font-15">
                                            (-) {{ $currency['value'] }}{{ number_format($chatdata['deduction'],2) }}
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
@endsection
