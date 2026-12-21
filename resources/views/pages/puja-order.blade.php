@extends('../layout/' . $layout)

@section('subhead')
    <title>Puja Order Management</title>
@endsection

@section('subcontent')
<style>
    span.select2-dropdown.select2-dropdown--below {
        height: 105px;
        overflow-y: auto;
    }
    .badge-status {
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .status-placed { background: #fef3c7; color: #92400e; }
    .status-assigned_to_pandit { background: #e0f2fe; color: #075985; }
    .status-confirmed { background: #dcfce7; color: #166534; }
    .status-in_progress { background: #fae8ff; color: #86198f; animation: pulse 2s infinite; }
    .status-completed { background: #d1fae5; color: #065f46; }
    .status-cancelled { background: #fee2e2; color: #991b1b; }

    .timeline-item {
        position: relative;
        padding-left: 28px;
        padding-bottom: 16px;
    }
    .timeline-item:before {
        content: '';
        position: absolute;
        left: 8px;
        top: 6px;
        bottom: 0;
        width: 2px;
        background: #e2e8f0;
    }
    .timeline-item:last-child:before {
        display: none;
    }
    .timeline-dot {
        position: absolute;
        left: 2px;
        top: 4px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: #3b82f6;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px #3b82f6;
    }
    .proof-thumb {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 8px;
        cursor: pointer;
        transition: transform 0.2s;
    }
    .proof-thumb:hover {
        transform: scale(1.05);
    }

    /* Fixed Table Layout & Column Alignment */
    .puja-order-table {
        min-width: 1220px !important;
        width: 100% !important;
        border-collapse: separate !important;
        border-spacing: 0 8px !important;
    }
    .puja-order-table th {
        font-size: 12px !important;
        font-weight: 600 !important;
        color: #64748b !important;
        padding: 10px 12px !important;
        white-space: nowrap !important;
    }
    .puja-order-table td {
        vertical-align: middle !important;
        padding: 12px 14px !important;
        background: #fff;
    }

    .col-idx { width: 36px; min-width: 36px; text-align: center; }
    .col-order { width: 125px; min-width: 125px; }
    .col-customer { width: 165px; min-width: 165px; }
    .col-puja { width: 285px; min-width: 285px; }
    .col-pandit { width: 195px; min-width: 195px; }
    .col-schedule { width: 125px; min-width: 125px; text-align: center; }
    .col-status { width: 125px; min-width: 125px; text-align: center; }
    .col-payment { width: 110px; min-width: 110px; text-align: center; }
    .col-actions { width: 120px; min-width: 120px; text-align: center; }

    /* Compact Fixed-Size Circular Puja Image */
    .puja-thumb-box {
        width: 44px !important;
        height: 44px !important;
        min-width: 44px !important;
        min-height: 44px !important;
        max-width: 44px !important;
        max-height: 44px !important;
        flex-shrink: 0 !important;
        border-radius: 9999px !important;
        overflow: hidden !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 1px 2px rgba(0,0,0,0.06);
    }
    .puja-thumb-img {
        width: 44px !important;
        height: 44px !important;
        object-fit: cover !important;
        display: block !important;
    }

    /* Fixed Select2 Box Inside Pandit Column */
    .pandit-select-box {
        width: 175px !important;
        max-width: 175px !important;
    }
    .pandit-select-box .select2-container {
        width: 100% !important;
        max-width: 175px !important;
    }
    .pandit-select-box .select2-selection--single {
        height: 34px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        display: flex !important;
        align-items: center !important;
        background-color: #f8fafc !important;
    }
    .pandit-select-box .select2-selection__rendered {
        line-height: 32px !important;
        font-size: 12px !important;
        color: #1e293b !important;
        padding-left: 8px !important;
        padding-right: 20px !important;
    }
    .pandit-select-box .select2-selection__arrow {
        height: 32px !important;
    }
</style>

<div class="loader"></div>
<div class="intro-y flex flex-col sm:flex-row items-center mt-8">
    <h2 class="text-lg font-medium mr-auto">Puja Order Management</h2>
</div>

<!-- Status Filter Tabs -->
<div class="intro-y col-span-12 flex flex-wrap gap-2 mt-4 mb-3">
    <a href="{{ route('puja-order-list', array_merge(request()->except(['page', 'status']), ['status' => 'all'])) }}"
       class="btn {{ ($currentStatus ?? 'all') == 'all' ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm rounded-full">
        All <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ ($currentStatus ?? 'all') == 'all' ? 'bg-white/30 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $statusCounts['all'] ?? 0 }}</span>
    </a>
    <a href="{{ route('puja-order-list', array_merge(request()->except(['page', 'status']), ['status' => 'placed'])) }}"
       class="btn {{ ($currentStatus ?? '') == 'placed' ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm rounded-full">
        Placed <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ ($currentStatus ?? '') == 'placed' ? 'bg-white/30 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $statusCounts['placed'] ?? 0 }}</span>
    </a>
    <a href="{{ route('puja-order-list', array_merge(request()->except(['page', 'status']), ['status' => 'assigned_to_pandit'])) }}"
       class="btn {{ ($currentStatus ?? '') == 'assigned_to_pandit' ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm rounded-full">
        Assigned <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ ($currentStatus ?? '') == 'assigned_to_pandit' ? 'bg-white/30 text-white' : 'bg-sky-100 text-sky-800' }}">{{ $statusCounts['assigned_to_pandit'] ?? 0 }}</span>
    </a>
    <a href="{{ route('puja-order-list', array_merge(request()->except(['page', 'status']), ['status' => 'confirmed'])) }}"
       class="btn {{ ($currentStatus ?? '') == 'confirmed' ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm rounded-full">
        Confirmed <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ ($currentStatus ?? '') == 'confirmed' ? 'bg-white/30 text-white' : 'bg-green-100 text-green-800' }}">{{ $statusCounts['confirmed'] ?? 0 }}</span>
    </a>
    <a href="{{ route('puja-order-list', array_merge(request()->except(['page', 'status']), ['status' => 'in_progress'])) }}"
       class="btn {{ ($currentStatus ?? '') == 'in_progress' ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm rounded-full">
        In Progress <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ ($currentStatus ?? '') == 'in_progress' ? 'bg-white/30 text-white' : 'bg-purple-100 text-purple-800' }}">{{ $statusCounts['in_progress'] ?? 0 }}</span>
    </a>
    <a href="{{ route('puja-order-list', array_merge(request()->except(['page', 'status']), ['status' => 'completed'])) }}"
       class="btn {{ ($currentStatus ?? '') == 'completed' ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm rounded-full">
        Completed <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ ($currentStatus ?? '') == 'completed' ? 'bg-white/30 text-white' : 'bg-emerald-100 text-emerald-800' }}">{{ $statusCounts['completed'] ?? 0 }}</span>
    </a>
    <a href="{{ route('puja-order-list', array_merge(request()->except(['page', 'status']), ['status' => 'cancelled'])) }}"
       class="btn {{ ($currentStatus ?? '') == 'cancelled' ? 'btn-primary' : 'btn-outline-secondary' }} btn-sm rounded-full">
        Cancelled <span class="ml-1.5 px-2 py-0.5 rounded-full text-xs {{ ($currentStatus ?? '') == 'cancelled' ? 'bg-white/30 text-white' : 'bg-rose-100 text-rose-800' }}">{{ $statusCounts['cancelled'] ?? 0 }}</span>
    </a>
</div>

<!-- Filters & Search Form -->
<div class="grid grid-cols-12 gap-6 mt-2 mb-4">
    <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center">
        <form action="{{ route('puja-order-list') }}" method="GET" class="w-full flex flex-wrap items-center gap-2" id="filterForm">
            <input type="hidden" name="status" value="{{ $currentStatus ?? 'all' }}">

            <div class="w-full sm:w-auto">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search ID, customer, puja..." class="form-control w-full sm:w-64 box">
            </div>

            <div class="flex items-center gap-2">
                <label for="from_date" class="font-bold text-xs text-slate-600">From:</label>
                <input type="date" name="from_date" value="{{ $from_date ?? '' }}" class="form-control w-40 box">
            </div>

            <div class="flex items-center gap-2">
                <label for="to_date" class="font-bold text-xs text-slate-600">To:</label>
                <input type="date" name="to_date" value="{{ $to_date ?? '' }}" class="form-control w-40 box">
            </div>

            <button type="submit" class="btn btn-primary shadow-md">
                <i data-lucide="filter" class="w-4 h-4 mr-1"></i> Filter
            </button>
            <button type="button" id="clearButton" class="btn btn-secondary">
                <i data-lucide="x" class="w-4 h-4 mr-1"></i> Clear
            </button>
        </form>
    </div>
</div>

@if ($totalRecords > 0)
    <!-- BEGIN: Data List -->
    <div class="intro-y col-span-12 overflow-x-auto list-table">
        <table class="table table-report puja-order-table mt-2" aria-label="puja-order-list">
            <thead class="sticky-top">
                <tr>
                    <th class="col-idx">#</th>
                    <th class="col-order">Order Info</th>
                    <th class="col-customer">Customer</th>
                    <th class="col-puja">Puja & Package</th>
                    <th class="col-pandit">Assigned Pandit</th>
                    <th class="col-schedule text-center">Schedule</th>
                    <th class="col-status text-center">Status</th>
                    <th class="col-payment text-center">Payment</th>
                    <th class="col-actions text-center">Actions</th>
                </tr>
            </thead>
            <tbody id="todo-list">
                @php
                    $no = 0;
                @endphp
                @foreach ($pujaOrderlist as $order)
                    @php
                        $displayStatus = strtolower($order->status ?: $order->puja_order_status ?: 'placed');
                    @endphp
                    <tr class="intro-x">
                        <td class="col-idx">{{ ($page - 1) * 15 + ++$no }}</td>
                        <td class="col-order">
                            <div class="font-semibold text-primary">#{{ $order->id }}</div>
                            <div class="text-xs text-slate-500 whitespace-nowrap">
                                {{ $order->created_at ? date('d M Y', strtotime($order->created_at)) : '--' }}
                            </div>
                            <div class="text-[11px] text-slate-400 whitespace-nowrap">
                                {{ $order->created_at ? date('h:i A', strtotime($order->created_at)) : '' }}
                            </div>
                        </td>
                        <td class="col-customer">
                            <div class="font-medium text-slate-800 text-xs leading-snug">{{ @$order->user->name ?? $order->address_name ?? 'Guest User' }}</div>
                            @if(!empty($order->gotra) || !empty(@$order->user->gotra))
                                <div class="text-[11px] text-amber-700 font-semibold mt-0.5">Gotra: {{ $order->gotra ?: @$order->user->gotra }}</div>
                            @endif
                            <div class="text-xs text-slate-500 flex items-center mt-1 whitespace-nowrap">
                                <i data-lucide="phone" class="w-3 h-3 mr-1 text-slate-400"></i> {{ $order->address_number ?: @$order->user->contactNo ?: 'N/A' }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5 truncate" style="max-width: 145px;" title="{{ $order->address_flatno }}, {{ $order->address_locality }}, {{ $order->address_city }}">
                                {{ $order->address_city ? $order->address_city . ', ' . $order->address_state : 'Address N/A' }}
                            </div>
                        </td>
                        <td class="col-puja">
                            <div class="flex items-center gap-3">
                                @if(!empty($order->puja) && !empty($order->puja->puja_images))
                                    @php
                                        $pImages = is_array($order->puja->puja_images) ? $order->puja->puja_images : explode(',', $order->puja->puja_images);
                                        $firstImg = $pImages[0] ?? null;
                                    @endphp
                                    @if($firstImg)
                                        <div class="puja-thumb-box">
                                            <img class="puja-thumb-img"
                                                 src="{{ Str::startsWith($firstImg, ['http://','https://']) ? $firstImg : '/' . $firstImg }}"
                                                 onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                                                 alt="Puja">
                                        </div>
                                    @endif
                                @else
                                    <div class="puja-thumb-box">
                                        <img class="puja-thumb-img" src="/build/assets/images/person.png" alt="Puja">
                                    </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    <div class="font-medium text-slate-800 text-xs leading-snug" title="{{ $order->puja_name }}">
                                        {{ $order->puja_name }}
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1">
                                        Package: <span class="font-semibold text-slate-700">{{ $order->package_name ?: 'Standard' }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-700 font-semibold mt-0.5">
                                        {{ $currency->value ?? '₹' }} {{ number_format($order->order_total_price, 2) }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="col-pandit">
                            <div class="pandit-select-box">
                                <select class="form-control select2 assignPuja" name="astrologerId" data-id="{{ $order->id }}">
                                    <option value="" disabled {{ !$order->astrologer_id ? 'selected' : '' }}>-- Assign Pandit --</option>
                                    @foreach ($astrologers as $astrologerName)
                                        <option value="{{ $astrologerName->id }}" {{ $order->astrologer_id == $astrologerName->id ? 'selected' : '' }}>
                                            {{ $astrologerName->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mt-1.5">
                                @if($order->pandit_acceptance == 'accepted')
                                    <span class="text-emerald-700 font-semibold text-[11px] flex items-center whitespace-nowrap">
                                        <i data-lucide="check-circle" class="w-3.5 h-3.5 mr-1 text-emerald-600"></i> Pandit Accepted
                                    </span>
                                @elseif($order->pandit_acceptance == 'rejected')
                                    <span class="text-rose-600 font-semibold text-[11px] flex items-center" title="{{ $order->pandit_rejection_reason }}">
                                        <i data-lucide="x-circle" class="w-3.5 h-3.5 mr-1 text-rose-500"></i> Rejected: {{ Str::limit($order->pandit_rejection_reason ?: 'Unavailable', 14) }}
                                    </span>
                                @elseif($order->astrologer_id)
                                    <span class="text-amber-700 font-semibold text-[11px] flex items-center whitespace-nowrap">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 mr-1 text-amber-500"></i> Pending Acceptance
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px] italic">Unassigned</span>
                                @endif
                            </div>
                        </td>
                        <td class="col-schedule text-center">
                            @if($order->puja_start_datetime)
                                <div class="font-medium text-xs text-slate-800 whitespace-nowrap">
                                    {{ date('d M Y', strtotime($order->puja_start_datetime)) }}
                                </div>
                                <div class="text-xs text-slate-500 whitespace-nowrap">
                                    {{ date('h:i A', strtotime($order->puja_start_datetime)) }}
                                </div>
                                @if($order->puja_duration)
                                    <div class="text-[10px] text-slate-400 whitespace-nowrap">Duration: {{ $order->puja_duration }} mins</div>
                                @endif
                            @else
                                <span class="text-slate-400 text-xs italic whitespace-nowrap">Schedule pending</span>
                            @endif
                        </td>
                        <td class="col-status text-center">
                            <span class="badge-status status-{{ $displayStatus }}">
                                {{ str_replace('_', ' ', $displayStatus) }}
                            </span>
                            @if($order->proof_uploaded_at)
                                <div class="mt-1">
                                    <span class="text-[10px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-medium">Proof Uploaded</span>
                                </div>
                            @endif
                        </td>
                        <td class="col-payment text-center">
                            <div class="font-semibold text-xs text-slate-800 uppercase">{{ $order->payment_type ?: 'WALLET' }}</div>
                            <div class="text-xs text-slate-500 whitespace-nowrap">{{ $currency->value ?? '₹' }} {{ number_format($order->order_total_price, 2) }}</div>
                            @if($order->puja_refund_status)
                                <span class="mt-1 inline-block text-[10px] bg-rose-100 text-rose-800 px-1.5 py-0.5 rounded font-medium whitespace-nowrap" title="Refunded: {{ $order->refund_method }}">
                                    Refunded: {{ $currency->value ?? '₹' }}{{ number_format($order->refund_amount, 2) }}
                                </span>
                            @endif
                        </td>
                        <td class="col-actions text-center">
                            <div class="flex items-center justify-center gap-1">
                                <!-- View Details Button -->
                                <button type="button" class="btn btn-outline-secondary btn-sm p-1.5 rounded btn-view-details"
                                        data-id="{{ $order->id }}" title="View Full Details & Proofs">
                                    <i data-lucide="eye" class="w-4 h-4 text-primary"></i>
                                </button>

                                <!-- Admin Confirm Button (if placed/assigned) -->
                                @if(in_array($displayStatus, ['placed', 'assigned_to_pandit']) && $order->pandit_acceptance != 'accepted')
                                    <button type="button" class="btn btn-outline-success btn-sm p-1.5 rounded btn-confirm-order"
                                            data-id="{{ $order->id }}" title="Confirm Booking">
                                        <i data-lucide="check" class="w-4 h-4 text-emerald-600"></i>
                                    </button>
                                @endif

                                <!-- Reschedule Button (if not completed/cancelled) -->
                                @if(!in_array($displayStatus, ['completed', 'cancelled']))
                                    <button type="button" class="btn btn-outline-warning btn-sm p-1.5 rounded btn-reschedule"
                                            data-id="{{ $order->id }}"
                                            data-start="{{ $order->puja_start_datetime ? date('Y-m-d\TH:i', strtotime($order->puja_start_datetime)) : '' }}"
                                            title="Reschedule Puja">
                                        <i data-lucide="calendar" class="w-4 h-4 text-amber-600"></i>
                                    </button>
                                @endif

                                <!-- Cancel & Refund Button (if not completed/cancelled) -->
                                @if(!in_array($displayStatus, ['completed', 'cancelled']))
                                    <button type="button" class="btn btn-outline-danger btn-sm p-1.5 rounded btn-cancel-order"
                                            data-id="{{ $order->id }}"
                                            data-price="{{ $order->order_total_price }}"
                                            title="Cancel & Refund">
                                        <i data-lucide="x-circle" class="w-4 h-4 text-rose-600"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- BEGIN: Pagination -->
    <div class="intro-y col-span-12 flex flex-wrap sm:flex-row sm:flex-nowrap items-center mt-4">
        <div class="text-slate-500 text-xs">
            Showing {{ $start }} to {{ $end }} of {{ $totalRecords }} entries
        </div>
        <nav class="w-full sm:w-auto sm:ml-auto">
            <ul class="pagination">
                <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ route('puja-order-list', array_merge(request()->query(), ['page' => $page - 1])) }}">
                        <i class="w-4 h-4" data-lucide="chevron-left"></i>
                    </a>
                </li>
                @for ($i = 0; $i < $totalPages; $i++)
                    <li class="page-item {{ $page == $i + 1 ? 'active' : '' }} ">
                        <a class="page-link" href="{{ route('puja-order-list', array_merge(request()->query(), ['page' => $i + 1])) }}">{{ $i + 1 }}</a>
                    </li>
                @endfor
                <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ route('puja-order-list', array_merge(request()->query(), ['page' => $page + 1])) }}">
                        <i class="w-4 h-4" data-lucide="chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
@else
    <div class="intro-y mt-12 text-center">
        <img src="/build/assets/images/nodata.png" style="height:220px; margin: 0 auto;" alt="noData">
        <h3 class="text-center font-medium text-slate-600 mt-4">No Puja Orders Found</h3>
        <p class="text-slate-400 text-xs mt-1">Try adjusting your filters or date range.</p>
    </div>
@endif

<!-- Fullscreen Image Viewer Modal -->
<div class="image-overlay" id="imageOverlay">
    <img src="" id="popupImage" alt="Full Screen Image">
    <span class="closebtn" id="closeBtn">&times;</span>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Order Details & Completion Proof Viewer                            -->
<!-- ========================================================================= -->
<div id="details-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header flex items-center justify-between border-b pb-3">
                <h2 class="font-medium text-base text-slate-800">
                    Puja Booking Details <span id="modal-order-id" class="text-primary font-bold"></span>
                </h2>
                <button type="button" data-tw-dismiss="modal" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <div class="modal-body p-6 max-h-[75vh] overflow-y-auto" id="details-modal-body">
                <div class="text-center py-8 text-slate-400">Loading details...</div>
            </div>
            <div class="modal-footer border-t pt-3 flex justify-end">
                <button type="button" data-tw-dismiss="modal" class="btn btn-secondary w-24">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Reschedule Puja                                                    -->
<!-- ========================================================================= -->
<div id="reschedule-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-b pb-3">
                <h2 class="font-medium text-base text-slate-800">Reschedule Puja Booking</h2>
            </div>
            <form id="rescheduleForm">
                <div class="modal-body p-5">
                    <input type="hidden" name="puja_order_id" id="reschedule_order_id">
                    <div class="mb-3">
                        <label class="form-label font-medium text-slate-700">New Puja Date & Time <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" name="puja_start_datetime" id="reschedule_datetime" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-medium text-slate-700">Reason for Rescheduling</label>
                        <textarea class="form-control" name="reason" id="reschedule_reason" rows="3" placeholder="Optional notes for customer & astrologer"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-t pt-3 flex justify-end gap-2">
                    <button type="button" data-tw-dismiss="modal" class="btn btn-secondary w-24">Cancel</button>
                    <button type="submit" class="btn btn-primary w-28">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: Cancel & Refund Order                                              -->
<!-- ========================================================================= -->
<div id="cancel-modal" class="modal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-b pb-3">
                <h2 class="font-medium text-base text-rose-700 flex items-center">
                    <i data-lucide="alert-triangle" class="w-5 h-5 mr-2"></i> Cancel Puja Booking & Process Refund
                </h2>
            </div>
            <form id="cancelOrderForm">
                <div class="modal-body p-5">
                    <input type="hidden" name="puja_order_id" id="cancel_order_id">
                    <div class="mb-3">
                        <label class="form-label font-medium text-slate-700">Cancellation Reason <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="reason" id="cancel_reason" rows="3" placeholder="Provide cancellation reason..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-medium text-slate-700">Refund Settlement</label>
                        <div class="flex flex-col gap-2 mt-1">
                            <label class="flex items-center text-sm cursor-pointer">
                                <input type="radio" name="refund_type" value="wallet" checked class="form-check-input mr-2">
                                <span>Credit to User Wallet (Instant)</span>
                            </label>
                            <label class="flex items-center text-sm cursor-pointer">
                                <input type="radio" name="refund_type" value="manual" class="form-check-input mr-2">
                                <span>Record Manual / Gateway Refund</span>
                            </label>
                            <label class="flex items-center text-sm cursor-pointer">
                                <input type="radio" name="refund_type" value="none" class="form-check-input mr-2">
                                <span>No Refund</span>
                            </label>
                        </div>
                    </div>
                    <div class="mb-3" id="refund_amount_container">
                        <label class="form-label font-medium text-slate-700">Refund Amount ({{ $currency->value ?? '₹' }})</label>
                        <input type="number" step="0.01" class="form-control" name="refund_amount" id="cancel_refund_amount">
                    </div>
                </div>
                <div class="modal-footer border-t pt-3 flex justify-end gap-2">
                    <button type="button" data-tw-dismiss="modal" class="btn btn-secondary w-24">Back</button>
                    <button type="submit" class="btn btn-danger w-32">Confirm Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    jQuery(document).ready(function() {
        jQuery('.select2').select2({
            width: '100%'
        });
    });

    jQuery.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Image Popup Handler
    const overlay = document.getElementById('imageOverlay');
    const closeBtn = document.getElementById('closeBtn');
    function openImage(src) {
        if (!src) return;
        document.getElementById('popupImage').src = src;
        overlay.classList.add('active');
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', () => overlay.classList.remove('active'));
    }
    if (overlay) {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.classList.remove('active');
        });
    }

    $(document).ready(function() {
        // Assign/Reassign Pandit
        jQuery(document).on('change', '.assignPuja', function() {
            const astrologerId = $(this).val();
            const pujaOrderId = $(this).data('id');

            if (astrologerId) {
                jQuery.ajax({
                    url: '{{ route("puja-order.update") }}',
                    type: 'POST',
                    data: {
                        astrologer_id: astrologerId,
                        puja_order_id: pujaOrderId,
                    },
                    success: function(response) {
                        if (response.success) {
                            toastr.success(response.message || 'Pandit assigned successfully!', 'Success');
                            setTimeout(() => window.location.reload(), 1000);
                        } else {
                            toastr.error(response.message || 'Failed to assign pandit.', 'Error');
                        }
                    },
                    error: function(xhr) {
                        toastr.error('Failed to assign pandit. Please try again.', 'Error');
                    }
                });
            }
        });

        // Fast Confirm Booking
        jQuery(document).on('click', '.btn-confirm-order', function() {
            const orderId = $(this).data('id');
            if (!confirm('Are you sure you want to confirm this Puja booking?')) return;

            jQuery.ajax({
                url: '{{ route("puja-order.confirm") }}',
                type: 'POST',
                data: { puja_order_id: orderId },
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message, 'Success');
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastr.error(response.message, 'Error');
                    }
                },
                error: function(xhr) {
                    toastr.error('Confirmation failed. Please try again.', 'Error');
                }
            });
        });

        // Open Reschedule Modal
        jQuery(document).on('click', '.btn-reschedule', function() {
            const orderId = $(this).data('id');
            const startDt = $(this).data('start');
            $('#reschedule_order_id').val(orderId);
            $('#reschedule_datetime').val(startDt);
            $('#reschedule_reason').val('');
            tailwind.Modal.getOrCreateInstance(document.querySelector("#reschedule-modal")).show();
        });

        // Submit Reschedule Form
        $('#rescheduleForm').on('submit', function(e) {
            e.preventDefault();
            const data = $(this).serialize();
            jQuery.ajax({
                url: '{{ route("puja-order.reschedule") }}',
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message, 'Success');
                        tailwind.Modal.getOrCreateInstance(document.querySelector("#reschedule-modal")).hide();
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastr.error(response.message, 'Error');
                    }
                },
                error: function(xhr) {
                    toastr.error('Reschedule failed. Please try again.', 'Error');
                }
            });
        });

        // Open Cancel & Refund Modal
        jQuery(document).on('click', '.btn-cancel-order', function() {
            const orderId = $(this).data('id');
            const price = $(this).data('price');
            $('#cancel_order_id').val(orderId);
            $('#cancel_reason').val('');
            $('#cancel_refund_amount').val(price);
            tailwind.Modal.getOrCreateInstance(document.querySelector("#cancel-modal")).show();
        });

        $('input[name="refund_type"]').on('change', function() {
            if ($(this).val() === 'none') {
                $('#refund_amount_container').hide();
            } else {
                $('#refund_amount_container').show();
            }
        });

        // Submit Cancel Form
        $('#cancelOrderForm').on('submit', function(e) {
            e.preventDefault();
            const data = $(this).serialize();
            jQuery.ajax({
                url: '{{ route("puja-order.cancel") }}',
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        toastr.success(response.message, 'Success');
                        tailwind.Modal.getOrCreateInstance(document.querySelector("#cancel-modal")).hide();
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        toastr.error(response.message, 'Error');
                    }
                },
                error: function(xhr) {
                    toastr.error('Cancellation failed.', 'Error');
                }
            });
        });

        // View Order Details & Proofs Modal
        jQuery(document).on('click', '.btn-view-details', function() {
            const orderId = $(this).data('id');
            $('#modal-order-id').text('#' + orderId);
            $('#details-modal-body').html('<div class="text-center py-8 text-slate-400">Loading details...</div>');
            tailwind.Modal.getOrCreateInstance(document.querySelector("#details-modal")).show();

            const detailsUrl = '{{ route("puja-order.details", ["id" => "__ID__"]) }}'.replace('__ID__', orderId);

            function fetchDetails(url, isRetry = false) {
                jQuery.ajax({
                    url: url,
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        if (typeof res === 'string') {
                            try { res = JSON.parse(res); } catch(e) {}
                        }
                        if (res && res.success && res.order) {
                            try {
                                renderOrderDetails(res.order, res.broadcast_url);
                            } catch (renderErr) {
                                console.error('Rendering error:', renderErr);
                                $('#details-modal-body').html('<div class="text-danger p-4">Error displaying details: ' + renderErr.message + '</div>');
                            }
                        } else {
                            $('#details-modal-body').html('<div class="text-danger p-4">' + (res && res.message ? res.message : 'Failed to load details.') + '</div>');
                        }
                    },
                    error: function(xhr) {
                        if (!isRetry) {
                            // Fallback to relative path without domain or prefix
                            const fallbackUrl = '/admin/puja-order/' + orderId + '/details';
                            if (url !== fallbackUrl) {
                                return fetchDetails(fallbackUrl, true);
                            }
                        }
                        console.error('Details fetch error:', xhr);
                        $('#details-modal-body').html('<div class="text-danger p-4">Error loading order details (Status: ' + xhr.status + '). Please try again.</div>');
                    }
                });
            }

            fetchDetails(detailsUrl);
        });

        function renderOrderDetails(order, broadcastUrl) {
            let photosHtml = '';
            if (order.completion_photos) {
                let photos = [];
                try {
                    photos = typeof order.completion_photos === 'string' ? JSON.parse(order.completion_photos) : order.completion_photos;
                } catch(e) {
                    photos = order.completion_photos.split(',');
                }
                if (Array.isArray(photos) && photos.length > 0) {
                    photosHtml = '<div class="flex flex-wrap gap-2 mt-2">';
                    photos.forEach(img => {
                        let fullSrc = img;
                        if (fullSrc.startsWith('http')) {
                            if (fullSrc.includes('/storage/uploads/') && !fullSrc.includes('/public/storage/uploads/')) {
                                fullSrc = fullSrc.replace('/storage/uploads/', '/public/storage/uploads/');
                            }
                        } else {
                            let clean = fullSrc.replace(/^\/+/, '');
                            if (!clean.startsWith('public/')) {
                                clean = 'public/' + clean;
                            }
                            fullSrc = '/' + clean;
                        }
                        photosHtml += `<img src="${fullSrc}" class="proof-thumb" onclick="openImage('${fullSrc}')" title="Click to enlarge" onerror="if(!this.dataset.retried && this.src.indexOf('/public/') === -1) { this.dataset.retried = '1'; this.src = this.src.replace(window.location.origin + '/', window.location.origin + '/public/'); }" />`;
                    });
                    photosHtml += '</div>';
                }
            }

            let videosHtml = '';
            if (order.completion_videos) {
                let videos = [];
                try {
                    videos = typeof order.completion_videos === 'string' ? JSON.parse(order.completion_videos) : order.completion_videos;
                } catch(e) {
                    videos = [order.completion_videos];
                }
                if (Array.isArray(videos) && videos.length > 0) {
                    videosHtml = '<div class="mt-2 space-y-1">';
                    videos.forEach(v => {
                        let fullV = v;
                        if (fullV.startsWith('http')) {
                            if (fullV.includes('/storage/uploads/') && !fullV.includes('/public/storage/uploads/')) {
                                fullV = fullV.replace('/storage/uploads/', '/public/storage/uploads/');
                            }
                        } else {
                            let clean = fullV.replace(/^\/+/, '');
                            if (!clean.startsWith('public/')) {
                                clean = 'public/' + clean;
                            }
                            fullV = '/' + clean;
                        }
                        videosHtml += `<div><a href="${fullV}" target="_blank" class="text-primary hover:underline text-xs flex items-center"><i data-lucide="video" class="w-3 h-3 mr-1"></i> ${fullV}</a></div>`;
                    });
                    videosHtml += '</div>';
                }
            }

            let historyHtml = '';
            if (order.histories && order.histories.length > 0) {
                historyHtml = '<div class="mt-3">';
                order.histories.forEach(h => {
                    let actName = h.action ? String(h.action).replace(/_/g, ' ') : 'EVENT';
                    let dtStr = h.created_at ? new Date(h.created_at).toLocaleString() : '';
                    historyHtml += `
                        <div class="timeline-item">
                            <div class="timeline-dot"></div>
                            <div class="text-xs font-semibold text-slate-700 uppercase">${actName}</div>
                            <div class="text-xs text-slate-500">${h.notes || 'Status: ' + (h.new_status || '')}</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">By ${h.performed_by_type || 'system'} • ${dtStr}</div>
                        </div>
                    `;
                });
                historyHtml += '</div>';
            } else {
                historyHtml = '<div class="text-xs text-slate-400 py-2">No audit records yet.</div>';
            }

            let broadcastBtn = '';
            if (broadcastUrl && typeof broadcastUrl === 'string' && broadcastUrl.startsWith('http')) {
                broadcastBtn = `<a href="${broadcastUrl}" target="_blank" class="btn btn-sm btn-primary inline-flex items-center"><i data-lucide="tv" class="w-4 h-4 mr-1"></i> Live Broadcast Link</a>`;
            } else if (broadcastUrl && typeof broadcastUrl === 'string') {
                broadcastBtn = `<span class="text-xs text-slate-500 font-medium">${broadcastUrl}</span>`;
            }

            let html = `
                <div class="grid grid-cols-12 gap-6">
                    <!-- Column 1: Order & Customer -->
                    <div class="col-span-12 md:col-span-6 space-y-4">
                        <div class="border rounded-lg p-4 bg-slate-50/50">
                            <h3 class="font-semibold text-sm text-slate-700 mb-2 border-b pb-1">Booking Overview</h3>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div><span class="text-slate-400">Puja:</span> <span class="font-medium text-slate-800">${order.puja_name || 'N/A'}</span></div>
                                <div><span class="text-slate-400">Package:</span> <span class="font-medium text-slate-800">${order.package_name || 'N/A'}</span></div>
                                <div><span class="text-slate-400">Status:</span> <span class="badge-status status-${order.status || order.puja_order_status}">${order.status || order.puja_order_status}</span></div>
                                <div><span class="text-slate-400">Payment:</span> <span class="font-medium uppercase">${order.payment_type || 'ONLINE'}</span> <span class="badge badge-success text-xs font-semibold px-1 rounded bg-green-100 text-green-700">${order.payment_status || 'Paid'}</span> (₹${Number(order.order_total_price || 0).toFixed(2)})</div>
                                <div><span class="text-slate-400">Refund:</span> <span class="font-medium text-slate-700">${order.refund_status || (order.puja_refund_status ? 'Refunded' : 'Not Applicable')}</span> ${Number(order.refund_amount || 0) > 0 ? '(₹' + Number(order.refund_amount).toFixed(2) + ')' : ''}</div>
                                <div><span class="text-slate-400">Scheduled:</span> <span class="font-medium">${order.puja_start_datetime || 'Pending'}</span></div>
                                <div><span class="text-slate-400">Duration:</span> <span class="font-medium">${order.puja_duration || 45} mins</span></div>
                            </div>
                            ${broadcastBtn ? '<div class="mt-3">' + broadcastBtn + '</div>' : ''}
                        </div>

                        <div class="border rounded-lg p-4 bg-slate-50/50">
                            <h3 class="font-semibold text-sm text-slate-700 mb-2 border-b pb-1">Customer & Address</h3>
                            <div class="text-xs space-y-1">
                                <div><span class="text-slate-400">Customer:</span> <span class="font-medium text-slate-800">${(order.user ? order.user.name : '') || order.customer_name || order.address_name || 'N/A'}</span></div>
                                ${order.address_name && order.user && order.address_name !== order.user.name ? `<div><span class="text-slate-400">Billing Name:</span> <span class="font-medium text-slate-800">${order.address_name}</span></div>` : ''}
                                <div><span class="text-slate-400">Gotra:</span> <span class="font-medium text-amber-700">${order.gotra || (order.user && order.user.gotra ? order.user.gotra : 'N/A')}</span></div>
                                <div><span class="text-slate-400">Contact:</span> <span class="font-medium">${order.address_number || order.mobile_number || (order.user ? order.user.contactNo : '') || 'N/A'}</span></div>
                                <div><span class="text-slate-400">Email:</span> <span class="font-medium">${order.email || (order.user ? order.user.email : '') || 'N/A'}</span></div>
                                <div><span class="text-slate-400">Address:</span> ${order.full_address || order.address || [order.address_flatno, order.address_locality, order.address_landmark, order.address_city, order.address_state, order.address_country, order.address_pincode].filter(Boolean).join(', ') || 'N/A'}</div>
                            </div>
                        </div>

                        <div class="border rounded-lg p-4 bg-slate-50/50">
                            <h3 class="font-semibold text-sm text-slate-700 mb-2 border-b pb-1">Pandit Assignment</h3>
                            <div class="text-xs space-y-1">
                                <div><span class="text-slate-400">Name:</span> <span class="font-medium text-slate-800">${(order.astrologer ? order.astrologer.name : 'Not Assigned')}</span></div>
                                <div><span class="text-slate-400">Acceptance:</span> <span class="font-medium capitalize">${order.pandit_acceptance || 'Pending'}</span></div>
                                ${order.pandit_rejection_reason ? `<div class="text-rose-600"><span class="text-slate-400">Rejection Reason:</span> ${order.pandit_rejection_reason}</div>` : ''}
                            </div>
                        </div>
                    </div>

                    <!-- Column 2: Proofs & Timeline -->
                    <div class="col-span-12 md:col-span-6 space-y-4">
                        <div class="border rounded-lg p-4 bg-slate-50/50">
                            <h3 class="font-semibold text-sm text-slate-700 mb-2 border-b pb-1">Puja Completion Proof</h3>
                            ${order.proof_uploaded_at ? `<div class="text-[10px] text-emerald-700 font-medium">Uploaded on: ${order.proof_uploaded_at}</div>` : ''}
                            ${order.completion_notes ? `<div class="text-xs text-slate-700 mt-1 italic">"${order.completion_notes}"</div>` : ''}
                            ${photosHtml ? '<div class="mt-2"><div class="text-xs font-medium text-slate-600">Photos:</div>' + photosHtml + '</div>' : ''}
                            ${videosHtml ? '<div class="mt-2"><div class="text-xs font-medium text-slate-600">Videos:</div>' + videosHtml + '</div>' : ''}
                            ${!order.proof_uploaded_at && !photosHtml && !videosHtml ? '<div class="text-xs text-slate-400 py-2">No completion proof uploaded yet.</div>' : ''}
                        </div>

                        <div class="border rounded-lg p-4 bg-slate-50/50">
                            <h3 class="font-semibold text-sm text-slate-700 mb-2 border-b pb-1">Audit Trail</h3>
                            ${historyHtml}
                        </div>
                    </div>
                </div>
            `;
            $('#details-modal-body').html(html);
            try {
                if (window.lucide && typeof window.lucide.createIcons === 'function' && window.lucide.icons && Object.keys(window.lucide.icons).length > 0) {
                    window.lucide.createIcons({
                        icons: window.lucide.icons,
                        "stroke-width": 1.5,
                        nameAttr: "data-lucide"
                    });
                }
            } catch (iconErr) {
                console.warn('Lucide icon refresh failed:', iconErr);
            }
        }
    });

    $(window).on('load', function() {
        $('.loader').hide();
    });

    document.getElementById('clearButton').addEventListener('click', function () {
        window.location.href = "{{ route('puja-order-list') }}";
    });
</script>
@endsection
