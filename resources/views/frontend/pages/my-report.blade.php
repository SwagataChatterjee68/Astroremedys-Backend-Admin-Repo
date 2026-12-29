@extends('frontend.layout.master')
@section('content')
<style>
    .activity-page-wrapper {
        background-color: #FFF8CC !important;
        min-height: 90vh;
        font-family: 'Inter', sans-serif;
    }

    .activity-hero-bar {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        padding: 16px 0;
        box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35);
    }

    .activity-hero-title {
        font-size: 1.45rem;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 4px;
    }

    .activity-hero-sub {
        font-size: 0.9rem;
        color: #64748b;
        margin-bottom: 0;
    }

    .activity-card {
        background: #FFFDF0 !important;
        border: 1.5px solid #F7E580 !important;
        border-radius: 24px;
        padding: 30px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.04);
    }

    .modern-table-card {
        background: #ffffff;
        border-radius: 18px;
        border: 1.5px solid #F7E580;
        overflow: hidden;
    }

    .modern-table-card table {
        margin-bottom: 0;
    }

    .modern-table-card thead th {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        font-weight: 800;
        border: none;
        padding: 14px 20px;
        font-size: 13.5px;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    .modern-table-card tbody td {
        padding: 16px 20px;
        vertical-align: middle;
        border-color: #f7f1d4;
    }

    .modern-table-card tbody tr:hover {
        background-color: #fffde6;
    }

    .btn-view-modern {
        background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
        color: #000000 !important;
        font-weight: 800 !important;
        border-radius: 30px !important;
        padding: 7px 18px !important;
        font-size: 13px !important;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none !important;
        text-decoration: none !important;
        transition: all 0.2s ease;
        box-shadow: 0 3px 10px rgba(251, 192, 45, 0.35);
    }

    .btn-view-modern:hover {
        transform: scale(1.05);
        color: #000000 !important;
        box-shadow: 0 5px 14px rgba(251, 192, 45, 0.5);
    }
</style>

<!-- Top Breadcrumb Bar -->
<div class="activity-hero-bar">
    <div class="container" style="max-width: 1280px;">
        <div class="d-flex align-items-center">
            <a href="{{ route('front.home') }}" class="text-dark mr-2 font-weight-bold" style="text-decoration:none;">
                <i class="fa-solid fa-house mr-1"></i> Home
            </a>
            <i class="fa-solid fa-chevron-right text-dark mx-2" style="font-size: 11px;"></i>
            <span class="text-dark font-weight-bold">My Reports</span>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="activity-page-wrapper py-4">
    <div class="container" style="max-width: 1280px;">
        <div class="activity-card">
            
            <div class="text-left pb-4">
                <h1 class="activity-hero-title"><i class="fa-solid fa-file-invoice text-warning mr-2"></i>My Reports</h1>
                <p class="activity-hero-sub">Check your complete requested astrology report history and PDF downloads here.</p>
            </div>

            <div class="pt-1 pb-3 d-flex justify-content-between align-items-center">
                <h3 class="font-weight-bold text-dark mb-0 font-18">Report History</h3>
                <a href="{{ route('front.astroEducation') }}" class="btn btn-warning rounded-pill font-weight-bold px-3 py-1 font-13" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color:#000; border:none;">
                    <i class="fa-solid fa-plus-circle mr-1"></i> Order New Report
                </a>
            </div>

            <div class="modern-table-card table-responsive table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Report & Transaction Details</th>
                            <th>Amount Paid</th>
                            <th class="text-center">Report Status / Action</th>
                        </tr>
                    </thead>
                    <tbody id="myReportTableBody">
                        @php
                            $reportsList = isset($directReports) && count($directReports) > 0 ? $directReports : [];
                        @endphp

                        @if(count($reportsList) > 0)
                            @foreach ($reportsList as $reportdata)
                                <tr>
                                    <td>
                                        <div class="font-weight-bold text-dark font-15">
                                            <i class="fa-solid fa-file-pdf text-danger mr-1.5"></i>
                                            {{ $reportdata->displayTitle ?? ($reportdata->comments ?? 'Astrology Report') }}
                                        </div>
                                        
                                        @if(!empty($reportdata->astrologerName))
                                            <div class="font-12 text-muted mt-0.5">
                                                <i class="fa-solid fa-user-tie mr-1 text-warning"></i> Astrologer: {{ $reportdata->astrologerName }}
                                            </div>
                                        @endif

                                        <div class="font-12 text-muted mt-1">
                                            <i class="fa-regular fa-clock mr-1"></i> {{ date('d/m/Y h:i A', strtotime($reportdata->created_at)) }}
                                        </div>

                                        <div class="mt-1">
                                            @if(!empty($reportdata->reportFile))
                                                <span class="badge badge-success px-2 py-1 font-11" style="background:#d1fae5; color:#065f46; font-weight:700;">🟢 Completed</span>
                                            @else
                                                <span class="badge badge-warning px-2 py-1 font-11" style="background:#fef3c7; color:#92400e; font-weight:700;">🟡 Under Review / In Progress</span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="text-danger font-weight-bold font-15">
                                        (-) ₹ {{ number_format((float)$reportdata->reportRate, 2) }}
                                    </td>

                                    <td class="text-center">
                                        @if(count($reportdata->files ?? []) > 1)
                                            <details>
                                                <summary class="btn-view-modern" style="cursor:pointer; list-style:none;">
                                                    <i class="fa-solid fa-file-pdf"></i> View {{ count($reportdata->files) }} PDFs
                                                </summary>
                                                <div class="mt-2" style="max-height:220px; overflow-y:auto;">
                                                    @foreach($reportdata->files as $file)
                                                        <a href="{{ asset($file) }}" target="_blank" class="d-block py-1">Part {{ $loop->iteration }}</a>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @elseif(!empty($reportdata->reportFile))
                                            <a href="{{ Str::startsWith($reportdata->reportFile, ['http://', 'https://']) ? $reportdata->reportFile : '/' . $reportdata->reportFile }}" target="_blank" class="btn-view-modern">
                                                <i class="fa-solid fa-file-pdf"></i> View PDF
                                            </a>
                                        @else
                                            <span class="badge badge-secondary px-3 py-2 font-12 font-weight-bold" style="background:#f1f5f9; color:#64748b; border: 1px dashed #cbd5e1; border-radius: 20px;">
                                                <i class="fa-solid fa-hourglass-half mr-1"></i> Preparing Report
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="3" class="text-center py-5">
                                    <div class="py-4">
                                        <i class="fa-solid fa-file-circle-question text-warning mb-3" style="font-size: 3.5rem; opacity: 0.6;"></i>
                                        <h5 class="font-weight-bold text-dark mb-1">No Reports Ordered Yet</h5>
                                        <p class="text-muted font-13 mb-3">You haven't placed any astrology report requests yet.</p>
                                        <a href="{{ route('front.astroEducation') }}" class="btn btn-warning font-weight-bold rounded-pill px-4 py-2" style="background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%); color:#000;">
                                            <i class="fa-solid fa-compass mr-1"></i> Explore Reports & Plans
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>
@endsection
