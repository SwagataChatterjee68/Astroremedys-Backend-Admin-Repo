@extends('../layout/' . $layout)

@section('subhead')
    <title>Promo Code Usage</title>
@endsection

@section('subcontent')
    <style>
        .pc-badge { display: inline-block; padding: 3px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .pc-USED { background: #dcfce7; color: #166534; }
        .pc-RESERVED { background: #e0f2fe; color: #0369a1; }
        .pc-RELEASED { background: #f1f5f9; color: #475569; }
        .pc-svc { background: #f3e8ff; color: #6b21a8; }
        .pc-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; letter-spacing: .5px; }
        .pc-subtext { font-size: 11px; color: #64748b; margin-top: 2px; }
        .pc-table-wrap { overflow-x: auto; }
        .pc-table { min-width: 900px; width: 100%; }
        .pc-between { justify-content: space-between; }
        .pc-stat { padding: 16px 20px; }
        .pc-stat-value { font-size: 22px; font-weight: 700; }
        .pc-stat-label { font-size: 12px; color: #64748b; }
    </style>

    <div class="loader"></div>
    <div class="intro-y flex flex-wrap items-center mt-10 gap-3">
        <a href="{{ route('promo-codes') }}" class="btn btn-outline-secondary"><i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i>Promo Codes</a>
        <h2 class="text-lg font-medium">Usage: <span class="pc-code">{{ $promo->code }}</span></h2>
        <span class="pc-subtext">{{ rtrim(rtrim(number_format($promo->discount_percentage, 2), '0'), '.') }}% off
            · {{ $promo->is_active ? 'Active' : 'Inactive' }}
            · {{ optional($promo->starts_at)->format('d M Y, h:i A') }} to {{ optional($promo->expires_at)->format('d M Y, h:i A') }} IST</span>
    </div>

    <div class="grid grid-cols-12 gap-4 mt-5">
        @foreach ([
            ['Total uses', $summary['used'] . ($promo->total_usage_limit ? ' / ' . $promo->total_usage_limit : '')],
            ['Customers', $summary['customers']],
            ['In checkout now', $summary['reserved']],
            ['Released / abandoned', $summary['released']],
            ['Discount given', '₹' . number_format($summary['discount_given'], 2)],
        ] as [$label, $value])
            <div class="intro-y col-span-12 sm:col-span-6 xl:col-span-2 box pc-stat">
                <div class="pc-stat-value">{{ $value }}</div>
                <div class="pc-stat-label">{{ $label }}</div>
            </div>
        @endforeach
    </div>

    <h3 class="intro-y text-base font-medium mt-8">Per-customer usage</h3>
    <div class="pc-subtext">Limit per customer: {{ $promo->per_user_usage_limit }}. Showing up to 50 customers, most uses first.</div>
    @if ($perUser->isEmpty())
        <div class="intro-y box p-5 mt-3 text-slate-500">No customer has used or reserved this code yet.</div>
    @else
        <div class="intro-y pc-table-wrap">
            <table class="table table-report pc-table mt-2" aria-label="promo-per-customer">
                <thead>
                    <tr>
                        <th class="whitespace-nowrap">Customer</th>
                        <th class="text-center whitespace-nowrap">Used</th>
                        <th class="text-center whitespace-nowrap">In checkout</th>
                        <th class="text-center whitespace-nowrap">Discount received</th>
                        <th class="whitespace-nowrap">Last activity (IST)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($perUser as $row)
                        <tr class="intro-x">
                            <td>
                                <div class="font-medium">{{ $row->user_name ?: 'User #' . $row->user_id }}</div>
                                <div class="pc-subtext">#{{ $row->user_id }}{{ $row->user_contact ? ' · ' . $row->user_contact : '' }}</div>
                            </td>
                            <td class="text-center">
                                {{ (int) $row->used_count }}
                                @if ((int) $row->used_count >= (int) $promo->per_user_usage_limit)
                                    <div class="pc-subtext">limit reached</div>
                                @endif
                            </td>
                            <td class="text-center">{{ (int) $row->reserved_count }}</td>
                            <td class="text-center">₹{{ number_format((float) $row->discount_total, 2) }}</td>
                            <td class="whitespace-nowrap">{{ $row->last_used_at ? \Carbon\Carbon::parse($row->last_used_at)->format('d M Y, h:i A') : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="intro-y flex flex-wrap items-center mt-8 gap-3 pc-between">
        <h3 class="text-base font-medium">Usage history</h3>
        <form action="{{ route('promo-codes.usage', $promo->id) }}" method="GET" class="flex items-center gap-2">
            <select name="status" class="form-select w-44 box" aria-label="Usage status filter" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach (['USED' => 'Used', 'RESERVED' => 'Reserved', 'RELEASED' => 'Released'] as $key => $label)
                    <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="pc-subtext">History is read-only. Reserved = held during checkout (expires automatically); Released = checkout abandoned, failed or expired.</div>

    @if ($usages->total() === 0)
        <div class="intro-y box p-5 mt-3 text-slate-500">No usage records{{ $status ? ' with this status' : '' }}.</div>
    @else
        <div class="intro-y pc-table-wrap">
            <table class="table table-report pc-table mt-2" aria-label="promo-usage-history">
                <thead>
                    <tr>
                        <th class="whitespace-nowrap">#</th>
                        <th class="whitespace-nowrap">Date (IST)</th>
                        <th class="whitespace-nowrap">Customer</th>
                        <th class="whitespace-nowrap">Service</th>
                        <th class="text-right whitespace-nowrap">Original</th>
                        <th class="text-right whitespace-nowrap">Discount</th>
                        <th class="text-right whitespace-nowrap">Final</th>
                        <th class="whitespace-nowrap">Order / booking</th>
                        <th class="text-center whitespace-nowrap">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($usages as $u)
                        <tr class="intro-x">
                            <td>{{ $u->id }}</td>
                            <td class="whitespace-nowrap">{{ optional($u->created_at)->format('d M Y, h:i A') }}</td>
                            <td>
                                <div class="font-medium">{{ $u->user_name ?: 'User #' . $u->user_id }}</div>
                                <div class="pc-subtext">#{{ $u->user_id }}{{ $u->user_contact ? ' · ' . $u->user_contact : '' }}</div>
                            </td>
                            <td><span class="pc-badge pc-svc">{{ $services[$u->service_type] ?? $u->service_type }}</span></td>
                            <td class="text-right">₹{{ number_format($u->original_amount, 2) }}</td>
                            <td class="text-right">₹{{ number_format($u->discount_amount, 2) }}</td>
                            <td class="text-right font-medium">₹{{ number_format($u->final_amount, 2) }}</td>
                            <td class="whitespace-nowrap">
                                @if ($u->booking_id) <div>Booking #{{ $u->booking_id }}</div> @endif
                                @if ($u->order_id) <div>Order #{{ $u->order_id }}</div> @endif
                                @if ($u->payment_reference) <div class="pc-subtext">{{ \Illuminate\Support\Str::limit($u->payment_reference, 32) }}</div> @endif
                                @if (!$u->booking_id && !$u->order_id && !$u->payment_reference) <span class="pc-subtext">—</span> @endif
                            </td>
                            <td class="text-center">
                                @php $st = in_array($u->status, ['USED', 'RESERVED', 'RELEASED'], true) ? $u->status : 'RELEASED'; @endphp
                                <span class="pc-badge pc-{{ $st }}">{{ ucfirst(strtolower($u->status)) }}</span>
                                @if ($u->status === 'RESERVED' && $u->reservation_expires_at)
                                    <div class="pc-subtext">{{ $u->reservation_expires_at->isPast() ? 'expired' : 'until ' . $u->reservation_expires_at->format('h:i A') }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-inline text-slate-500 pagecount">Showing {{ $usages->firstItem() }} to {{ $usages->lastItem() }} of {{ $usages->total() }} records</div>
        <div class="d-inline addbtn intro-y col-span-12">
            {{ $usages->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
    @endif
@endsection

@section('script')
    <script type="text/javascript">
        window.addEventListener('load', function () { var l = document.querySelector('.loader'); if (l) l.style.display = 'none'; });
    </script>
@endsection
