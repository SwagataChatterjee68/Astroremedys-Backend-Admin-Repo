@extends('../layout/' . $layout)

@section('subhead')
    <title>Consultation & Reiki Bookings</title>
@endsection

@section('subcontent')
    <style>
        .cb-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }
        .cb-type-consult { background: #dbeafe; color: #1e40af; }
        .cb-type-reiki { background: #f3e8ff; color: #6b21a8; }

        .cb-status-confirmed { background: #e0f2fe; color: #0369a1; }
        .cb-status-in_progress { background: #fae8ff; color: #86198f; }
        .cb-status-completed { background: #dcfce7; color: #166534; }
        .cb-status-cancelled { background: #fee2e2; color: #991b1b; }

        .cb-accept-accepted { color: #15803d; font-weight: 600; font-size: 12px; }
        .cb-accept-pending { color: #b45309; font-weight: 600; font-size: 12px; }
        .cb-accept-rejected { color: #be123c; font-weight: 600; font-size: 12px; }

        .cb-table-wrap {
            overflow-x: auto;
        }
        .cb-table {
            min-width: 1050px;
            width: 100%;
        }
        .cb-subtext {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }
        .cb-btn-eye {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            cursor: pointer;
        }
        .cb-btn-eye:hover {
            background: #e2e8f0;
        }
    </style>

    <div class="loader"></div>
    <h2 class="intro-y text-lg font-medium mt-10 d-inline">Consultation & Reiki Bookings</h2>
    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-2">
            <div class="w-full sm:w-auto mt-3 sm:mt-0 sm:ml-auto md:ml-0">
                <form action="{{ route('consultation-bookings') }}" method="GET" enctype="multipart/form-data">
                    <div class="w-56 relative text-slate-500">
                        <input type="text" class="form-control w-56 box pr-10" placeholder="Search by name/phone..."
                            id="searchString" name="searchString" value="{{ $searchString }}">
                        <i class="w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0" data-lucide="search"></i>
                    </div>
                </form>
            </div>

             <!-- Separate Date Range Filter Form -->
             <div class="w-full sm:w-auto mt-3 sm:mt-0 sm:ml-auto md:ml-auto">
                <form action="{{ route('consultation-bookings') }}" method="GET" enctype="multipart/form-data" id="filterForm">
                    <!-- From Date -->
                    <label for="from_date" class="font-bold">From :</label>
                    <input type="date" name="from_date" value="{{ $from_date ?? '' }}" class="form-control w-56 box mr-2">

                    <!-- To Date -->
                    <label for="to_date" class="font-bold">To :</label>
                    <input type="date" name="to_date" value="{{ $to_date ?? '' }}" class="form-control w-56 box mr-2">

                    <button class="btn btn-primary shadow-md mr-2">Filter</button>
                    <button type="button" id="clearButton" class="btn btn-secondary">
                        <i data-lucide="x"  class="w-4 h-4 mr-1"></i> Clear
                    </button>
                </form>
              </div>
        </div>
    </div>

    @if ($totalRecords > 0)
        <!-- BEGIN: Data List -->
        <div class="intro-y col-span-12 cb-table-wrap list-table">
            <table class="table table-report cb-table mt-2" aria-label="consultation-bookings-list">
                <thead class="sticky-top">
                    <tr>
                        <th class="whitespace-nowrap">#</th>
                        <th class="whitespace-nowrap">User</th>
                        <th class="whitespace-nowrap">Astrologer</th>
                        <th class="text-center whitespace-nowrap">Service</th>
                        <th class="text-center whitespace-nowrap">Schedule</th>
                        <th class="text-center whitespace-nowrap">Amount</th>
                        <th class="text-center whitespace-nowrap">Practitioner</th>
                        <th class="text-center whitespace-nowrap">Status</th>
                        <th class="text-center whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody id="todo-list">
                    @php
                        $no = 0;
                    @endphp
                    @foreach ($bookingsList as $booking)
                        @php
                            $st = strtolower($booking->status ?: 'confirmed');
                            if ($booking->session_status === 'completed') $st = 'completed';
                            elseif ($booking->session_status === 'in_progress' && $st !== 'cancelled') $st = 'in_progress';
                            $acc = strtolower($booking->practitioner_acceptance ?: 'pending');
                        @endphp
                        <tr class="intro-x">
                            <td>{{ ($page - 1) * 15 + ++$no }}</td>
                            <td>
                                <div class="font-medium whitespace-nowrap">
                                    {{ @$booking->user->name ?? 'N/A' }}
                                    <div class="cb-subtext">{{ @$booking->user->contactNo ?? 'N/A' }}</div>
                                </div>
                            </td>
                            <td>
                                <div class="font-medium whitespace-nowrap">
                                    {{ @$booking->astrologer->name ?? 'Unassigned' }}
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="cb-badge {{ $booking->is_reiki ? 'cb-type-reiki' : 'cb-type-consult' }}">
                                    {{ $booking->is_reiki ? 'Reiki' : 'Consultation' }}
                                </span>
                                <div class="font-medium text-xs mt-1">{{ $booking->service_name }}</div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="font-medium text-xs">{{ date('d M Y', strtotime($booking->booking_date)) }}</div>
                                <div class="cb-subtext">{{ date('h:i A', strtotime($booking->booking_time)) }} ({{ $booking->duration ?: 30 }}m)</div>
                                @if($booking->is_session_active)
                                    <div class="mt-1"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-700 animate-pulse">● Active Now</span></div>
                                @elseif($booking->slot_status === 'upcoming')
                                    <div class="mt-1"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700">Upcoming</span></div>
                                @elseif($booking->slot_status === 'expired')
                                    <div class="mt-1"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-slate-100 text-slate-500">Expired</span></div>
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="font-semibold text-xs">{{ $currency->value ?? '₹' }} {{ number_format($booking->total_amount, 2) }}</div>
                                <div class="cb-subtext uppercase">{{ $booking->payment_method ?: 'wallet' }} • {{ $booking->payment_status ?: 'paid' }}</div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                @if($acc === 'accepted')
                                    <span class="cb-accept-accepted">✓ Accepted</span>
                                @elseif($acc === 'rejected')
                                    <span class="cb-accept-rejected" title="{{ $booking->rejection_reason }}">✕ Rejected</span>
                                @else
                                    <span class="cb-accept-pending">◷ Pending</span>
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <span class="cb-badge cb-status-{{ $st }}">
                                    {{ ucwords(str_replace('_', ' ', $st)) }}
                                </span>
                                @if($st === 'completed' && $booking->settlement_status === 'settled')
                                    <div class="cb-subtext" style="color:#15803d;">Settled {{ $currency->value ?? '₹' }}{{ number_format($booking->astrologer_earning ?? 0, 2) }}</div>
                                @elseif($st === 'cancelled' && $booking->refund_status === 'refunded')
                                    <div class="cb-subtext" style="color:#be123c;">Refunded {{ $currency->value ?? '₹' }}{{ number_format($booking->refund_amount ?? 0, 2) }}</div>
                                @endif
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <button type="button" class="cb-btn-eye btn-view-booking" data-id="{{ $booking->id }}" title="View Booking Details">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Details Modal -->
        <div id="booking-details-modal" class="modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="font-medium text-base mr-auto">Appointment Details <span id="modal-booking-id" class="text-primary font-bold"></span></h2>
                        <button type="button" data-tw-dismiss="modal" class="btn-close"><i data-lucide="x" class="w-4 h-4"></i></button>
                    </div>
                    <div class="modal-body p-5" id="booking-modal-body">
                        <div class="text-center py-8 text-slate-400">Loading details...</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24">Close</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- BEGIN: Pagination -->
        @if ($totalRecords > 0)
            <div class="d-inline text-slate-500 pagecount">Showing {{ $start }} to {{ $end }} of
                {{ $totalRecords }} entries</div>
        @endif
        <div class="d-inline intro-y col-span-12 addbtn ">
            <nav class="w-full sm:w-auto sm:mr-auto">
                <ul class="pagination" id="pagination">
                    <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('consultation-bookings', ['page' => $page - 1]) }}">
                            <i class="w-4 h-4" data-lucide="chevron-left"></i>
                        </a>
                    </li>
                    @for ($i = 0; $i < $totalPages; $i++)
                        <li class="page-item {{ $page == $i + 1 ? 'active' : '' }} ">
                            <a class="page-link"
                                href="{{ route('consultation-bookings', ['page' => $i + 1]) }}">{{ $i + 1 }}</a>
                        </li>
                    @endfor
                    <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('consultation-bookings', ['page' => $page + 1]) }}">
                            <i class="w-4 h-4" data-lucide="chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    @else
        <div class="intro-y" style="height:100%">
            <div style="display:flex;align-items:center;height:100%;">
                <div style="margin:auto">
                    <img src="/build/assets/images/nodata.png" style="height:290px" alt="noData">
                    <h3 class="text-center">No Data Available</h3>
                </div>
            </div>
        </div>
    @endif
@endsection
@section('script')
    <script>
        $(window).on('load', function() {
            $('.loader').hide();
        });
        document.getElementById('clearButton').addEventListener('click', function () {
            const form = document.getElementById('filterForm');
            form.reset();
            window.location.href = "{{ route('consultation-bookings') }}";
        });

        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-view-booking');
            if (!btn) return;

            const bookingId = btn.getAttribute('data-id');
            document.getElementById('modal-booking-id').textContent = '#' + bookingId;
            const modalBody = document.getElementById('booking-modal-body');
            modalBody.innerHTML = '<div class="text-center py-8 text-slate-400">Loading details...</div>';
            tailwind.Modal.getOrCreateInstance(document.querySelector("#booking-details-modal")).show();

            const detailsUrl = '{{ route("consultation-booking.details", ["id" => "__ID__"]) }}'.replace('__ID__', bookingId);
            const fallbackUrls = [
                detailsUrl,
                '/admin/consultation-booking/' + bookingId + '/details',
                '/admin/admin/consultation-booking/' + bookingId + '/details'
            ];

            async function fetchDetails() {
                let lastError = 'Unknown error';
                for (const url of [...new Set(fallbackUrls)]) {
                    try {
                        const resp = await fetch(url, {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!resp.ok) {
                            lastError = 'HTTP ' + resp.status;
                            continue;
                        }
                        const res = await resp.json();
                        if (res && res.success && res.booking) {
                            renderBookingModal(res.booking);
                            return;
                        }
                        lastError = (res && res.message) ? res.message : 'Invalid server response.';
                    } catch (err) {
                        lastError = err.message || 'Network error';
                    }
                }
                modalBody.innerHTML = '<div class="text-danger p-4">Error loading booking details (' + lastError + '). Please try again.</div>';
            }

            function renderBookingModal(b) {
                let historyHtml = '<div class="text-xs text-slate-400 py-2">No history records yet.</div>';
                if (b.histories && b.histories.length > 0) {
                    historyHtml = '<div class="space-y-2 mt-2" style="max-height: 220px; overflow-y: auto;">';
                    b.histories.forEach(h => {
                        const dt = h.created_at ? new Date(h.created_at).toLocaleString() : '';
                        const noteText = h.reason || h.notes || '';
                        historyHtml += `
                            <div style="border-left: 2px solid #1e3a8a; padding-left: 10px; padding-top: 2px; padding-bottom: 4px;" class="text-xs">
                                <div class="font-semibold text-slate-700 uppercase">${(h.action || '').replace(/_/g, ' ')}</div>
                                <div class="text-slate-500">${noteText}</div>
                                <div style="font-size:10px;color:#94a3b8;">By ${h.performed_by_type || 'system'} • ${dt}</div>
                            </div>
                        `;
                    });
                    historyHtml += '</div>';
                }

                const html = `
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-6 space-y-3">
                            <div class="border rounded-lg p-3 bg-slate-50">
                                <div class="text-xs font-semibold text-slate-700 border-b pb-1 mb-2">Service & Schedule</div>
                                <div class="text-xs space-y-1">
                                    <div><span class="text-slate-400">Type:</span> <span class="font-medium">${b.is_reiki ? 'Reiki Healing' : 'Consultation with Expert'}</span></div>
                                    <div><span class="text-slate-400">Date & Time:</span> <span class="font-medium">${b.booking_date} at ${b.booking_time} (${b.duration || 30} mins)</span></div>
                                    <div><span class="text-slate-400">Status:</span> <span class="font-medium uppercase">${b.status}</span></div>
                                    <div><span class="text-slate-400">Practitioner Acceptance:</span> <span class="font-medium uppercase">${b.practitioner_acceptance || 'pending'}</span></div>
                                    ${b.rejection_reason ? `<div class="text-danger"><span class="text-slate-400">Rejection Reason:</span> ${b.rejection_reason}</div>` : ''}
                                </div>
                            </div>

                            <div class="border rounded-lg p-3 bg-slate-50">
                                <div class="text-xs font-semibold text-slate-700 border-b pb-1 mb-2">Customer & Practitioner</div>
                                <div class="text-xs space-y-1">
                                    <div><span class="text-slate-400">Customer:</span> <span class="font-medium text-slate-800">${b.user ? b.user.name : 'N/A'}</span> (${b.user ? b.user.contactNo : 'N/A'})</div>
                                    <div><span class="text-slate-400">Practitioner:</span> <span class="font-medium text-slate-800">${b.astrologer ? b.astrologer.name : 'Unassigned'}</span></div>
                                </div>
                            </div>

                            <div class="border rounded-lg p-3 bg-slate-50">
                                <div class="text-xs font-semibold text-slate-700 border-b pb-1 mb-2">Payment & Settlement</div>
                                <div class="text-xs space-y-1">
                                    <div><span class="text-slate-400">Base Amount:</span> ₹${Number(b.amount || 0).toFixed(2)}</div>
                                    <div><span class="text-slate-400">GST (18%):</span> ₹${Number(b.gst || 0).toFixed(2)}</div>
                                    <div><span class="text-slate-400">Discount:</span> ₹${Number(b.coupon_discount || 0).toFixed(2)}</div>
                                    <div class="font-semibold text-slate-800 pt-1 border-t">Total Paid: ₹${Number(b.total_amount || 0).toFixed(2)} (${b.payment_method || 'wallet'})</div>
                                    <div><span class="text-slate-400">Settlement:</span> <span class="font-medium uppercase">${b.settlement_status || 'pending'}</span> (Earned: ₹${Number(b.astrologer_earning || 0).toFixed(2)})</div>
                                    ${b.refund_status === 'refunded' ? `<div class="text-danger font-medium">Refunded: ₹${Number(b.refund_amount || 0).toFixed(2)} (${b.refund_txn_id || ''})</div>` : ''}
                                </div>
                            </div>
                        </div>

                        <div class="col-span-12 md:col-span-6 space-y-3">
                            <div class="border rounded-lg p-3 bg-slate-50">
                                <div class="text-xs font-semibold text-slate-700 border-b pb-1 mb-2">Session Details</div>
                                <div class="text-xs space-y-1">
                                    <div><span class="text-slate-400">Slot Status:</span> <span class="font-semibold uppercase ${b.is_session_active ? 'text-green-600' : 'text-slate-600'}">${b.slot_status || 'N/A'} ${b.is_session_active ? '(Active Now)' : ''}</span></div>
                                    <div><span class="text-slate-400">Call / Video Options:</span> <span class="font-medium">${b.is_session_active ? '<span class="text-green-600 font-semibold">Enabled (Video & Call Active)</span>' : '<span class="text-slate-400">Disabled (Outside Slot Time)</span>'}</span></div>
                                    <div><span class="text-slate-400">Channel:</span> <span class="font-medium">${b.session_channel || 'agora_video (Video) / agora_call (Call)'}</span></div>
                                    <div><span class="text-slate-400">Session Status:</span> <span class="font-medium uppercase">${b.session_status || 'pending'}</span></div>
                                    <div><span class="text-slate-400">Actual Duration:</span> <span class="font-medium">${b.actual_duration ? b.actual_duration + ' mins' : 'N/A'}</span></div>
                                    ${b.session_message ? `<div class="text-xs text-slate-500 pt-1 border-t mt-1">${b.session_message}</div>` : ''}
                                </div>
                            </div>

                            <div class="border rounded-lg p-3 bg-slate-50">
                                <div class="text-xs font-semibold text-slate-700 border-b pb-1 mb-2">Audit Trail</div>
                                ${historyHtml}
                            </div>
                        </div>
                    </div>
                `;
                modalBody.innerHTML = html;
            }

            fetchDetails();
        });
    </script>
@endsection
