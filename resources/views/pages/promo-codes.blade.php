@extends('../layout/' . $layout)

@section('subhead')
    <title>Promo Codes</title>
@endsection

@section('subcontent')
    <style>
        .pc-badge { display: inline-block; padding: 3px 10px; border-radius: 9999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .pc-live { background: #dcfce7; color: #166534; }
        .pc-scheduled { background: #e0f2fe; color: #0369a1; }
        .pc-expired { background: #f1f5f9; color: #475569; }
        .pc-inactive { background: #fee2e2; color: #991b1b; }
        .pc-svc { background: #f3e8ff; color: #6b21a8; margin: 1px 2px 1px 0; }
        .pc-table-wrap { overflow-x: auto; }
        .pc-table { min-width: 1100px; width: 100%; }
        .pc-subtext { font-size: 11px; color: #64748b; margin-top: 2px; }
        .pc-help { font-size: 11px; color: #64748b; margin-top: 3px; }
        .pc-code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; letter-spacing: .5px; }
        .pc-notice { border-radius: 8px; padding: 10px 14px; font-size: 13px; }
        .pc-notice-off { background: #fef3c7; color: #92400e; }
        .pc-notice-on { background: #dcfce7; color: #166534; }
        .pc-services { display: flex; flex-wrap: wrap; column-gap: 1.5rem; row-gap: .5rem; }
        .pc-errors { background: #fee2e2; color: #991b1b; border-radius: 6px; padding: 10px 14px; font-size: 13px; margin-bottom: 12px; }
    </style>

    <div class="loader"></div>
    <h2 class="intro-y text-lg font-medium mt-10 d-inline">Promo Codes</h2>
    @if ($can['add'])
        <a href="javascript:;" id="pc-add-btn" class="d-inline addbtn mt-10 btn btn-primary shadow-md mr-2">Add Promo Code</a>
    @endif

    <div class="intro-y mt-4 pc-notice {{ $customerRedemptionEnabled ? 'pc-notice-on' : 'pc-notice-off' }}">
        @if ($customerRedemptionEnabled)
            Customer redemption is <strong>ON</strong>. Active, in-date codes can be applied at checkout.
        @else
            Customer redemption is <strong>OFF</strong>. You can prepare codes here; customers cannot apply them until the feature is enabled.
        @endif
    </div>

    <div class="grid grid-cols-12 gap-6 mt-5">
        <form action="{{ route('promo-codes') }}" method="GET" class="intro-y col-span-12 flex flex-wrap items-center gap-2">
            <div class="w-56 relative text-slate-500">
                <input type="text" class="form-control w-56 box pr-10" placeholder="Search by code..." name="search"
                    maxlength="64" value="{{ $filters['search'] }}">
                <i class="w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0" data-lucide="search"></i>
            </div>
            <select name="status" class="form-select w-40 box" aria-label="Status filter">
                <option value="">All statuses</option>
                <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
            <select name="service" class="form-select w-44 box" aria-label="Service filter">
                <option value="">All services</option>
                @foreach ($services as $key => $label)
                    <option value="{{ $key }}" {{ $filters['service'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary shadow-md">Filter</button>
            @if ($filters['search'] || $filters['status'] || $filters['service'])
                <a href="{{ route('promo-codes') }}" class="btn btn-secondary">Clear</a>
            @endif
        </form>
    </div>

    @if ($promos->total() > 0)
        <div class="intro-y col-span-12 pc-table-wrap list-table">
            <table class="table table-report pc-table mt-2" aria-label="promo-code-list">
                <thead class="sticky-top">
                    <tr>
                        <th class="whitespace-nowrap">Code</th>
                        <th class="whitespace-nowrap">Discount</th>
                        <th class="whitespace-nowrap">Services</th>
                        <th class="whitespace-nowrap">Validity (IST)</th>
                        <th class="text-center whitespace-nowrap">Limits</th>
                        <th class="text-center whitespace-nowrap">Usage</th>
                        <th class="text-center whitespace-nowrap">Active</th>
                        <th class="text-center whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($promos as $promo)
                        @php
                            $now = now();
                            if (!$promo->is_active) { $state = ['Inactive', 'pc-inactive']; }
                            elseif ($promo->expires_at && $now->gt($promo->expires_at)) { $state = ['Expired', 'pc-expired']; }
                            elseif ($promo->starts_at && $now->lt($promo->starts_at)) { $state = ['Scheduled', 'pc-scheduled']; }
                            else { $state = ['Live', 'pc-live']; }
                            $editData = [
                                'id' => $promo->id,
                                'code' => $promo->code,
                                'discount_percentage' => $promo->discount_percentage,
                                'max_discount_amount' => $promo->max_discount_amount,
                                'min_order_amount' => $promo->min_order_amount,
                                'total_usage_limit' => $promo->total_usage_limit,
                                'per_user_usage_limit' => $promo->per_user_usage_limit,
                                'applicable_services' => array_values((array) $promo->applicable_services),
                                'first_time_only' => (bool) $promo->first_time_only,
                                'is_active' => (bool) $promo->is_active,
                                'starts_at' => optional($promo->starts_at)->format('Y-m-d\TH:i'),
                                'expires_at' => optional($promo->expires_at)->format('Y-m-d\TH:i'),
                                'code_locked' => $promo->usage_rows_count > 0,
                                'update_url' => route('promo-codes.update', $promo->id),
                            ];
                        @endphp
                        <tr class="intro-x">
                            <td>
                                <div class="pc-code">{{ $promo->code }}</div>
                                <div class="pc-subtext"><span class="pc-badge {{ $state[1] }}">{{ $state[0] }}</span>
                                    @if ($promo->first_time_only) <span class="ml-1">First-time only</span> @endif
                                </div>
                            </td>
                            <td>
                                <div class="font-medium">{{ rtrim(rtrim(number_format($promo->discount_percentage, 2), '0'), '.') }}% off</div>
                                <div class="pc-subtext">
                                    Cap: {{ $promo->max_discount_amount !== null ? '₹' . number_format($promo->max_discount_amount, 2) : 'none' }}
                                    · Min: ₹{{ number_format($promo->min_order_amount, 2) }}
                                </div>
                            </td>
                            <td>
                                @foreach ((array) $promo->applicable_services as $svc)
                                    <span class="pc-badge pc-svc">{{ $services[$svc] ?? $svc }}</span>
                                @endforeach
                            </td>
                            <td class="whitespace-nowrap">
                                <div>{{ optional($promo->starts_at)->format('d M Y, h:i A') }}</div>
                                <div class="pc-subtext">to {{ optional($promo->expires_at)->format('d M Y, h:i A') }}</div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div>Total: {{ $promo->total_usage_limit ?? '∞' }}</div>
                                <div class="pc-subtext">Per customer: {{ $promo->per_user_usage_limit }}</div>
                            </td>
                            <td class="text-center whitespace-nowrap">
                                <div class="font-medium">{{ $promo->used_count }} used</div>
                                <div class="pc-subtext">{{ $promo->reserved_count }} in checkout</div>
                            </td>
                            <td class="text-center">
                                @if ($can['status'])
                                    <form action="{{ route('promo-codes.status', $promo->id) }}" method="POST" class="inline"
                                        onsubmit="return confirm({{ json_encode(($promo->is_active ? 'Deactivate ' : 'Activate ') . $promo->code . '?') }});">
                                        @csrf
                                        <div class="form-check form-switch justify-center">
                                            <input class="form-check-input" type="checkbox" aria-label="Toggle active"
                                                {{ $promo->is_active ? 'checked' : '' }} onclick="this.checked = !this.checked; this.form.requestSubmit();">
                                        </div>
                                    </form>
                                @else
                                    {{ $promo->is_active ? 'Yes' : 'No' }}
                                @endif
                            </td>
                            <td class="table-report__action">
                                <div class="flex justify-center items-center">
                                    @if ($can['edit'])
                                        <a href="javascript:;" class="flex items-center mr-3 pc-edit" data-promo="{{ json_encode($editData) }}">
                                            <i data-lucide="check-square" class="w-4 h-4 mr-1"></i>Edit</a>
                                    @endif
                                    <a href="{{ route('promo-codes.usage', $promo->id) }}" class="flex items-center mr-3">
                                        <i data-lucide="bar-chart-2" class="w-4 h-4 mr-1"></i>Usage</a>
                                    @if ($can['delete'])
                                        <a href="javascript:;" class="flex items-center text-danger pc-delete"
                                            data-url="{{ route('promo-codes.destroy', $promo->id) }}" data-code="{{ $promo->code }}"
                                            data-has-usage="{{ $promo->usage_rows_count > 0 ? '1' : '0' }}">
                                            <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i>{{ $promo->usage_rows_count > 0 ? 'Deactivate' : 'Delete' }}</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-inline text-slate-500 pagecount">Showing {{ $promos->firstItem() }} to {{ $promos->lastItem() }} of {{ $promos->total() }} entries</div>
        <div class="d-inline addbtn intro-y col-span-12">
            {{ $promos->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
    @else
        <div class="intro-y mt-5" style="height:100%">
            <div style="display:flex;align-items:center;height:100%;">
                <div style="margin:auto">
                    <img src="/build/assets/images/nodata.png" style="height:290px" alt="noData">
                    <h3 class="text-center">{{ ($filters['search'] || $filters['status'] || $filters['service']) ? 'No promo codes match these filters' : 'No promo codes yet' }}</h3>
                </div>
            </div>
        </div>
    @endif

    @if ($can['add'])
        <div id="pc-create-modal" class="modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="font-medium text-base mr-auto">Add Promo Code</h2>
                    </div>
                    <form action="{{ route('promo-codes.store') }}" method="POST" class="p-5">
                        @csrf
                        @if (session('promo_form') === 'create' && $errors->any())
                            <div class="pc-errors">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                        @endif
                        @include('pages.partials.promo-code-form', ['p' => 'c', 'useOld' => session('promo_form') === 'create'])
                        <div class="mt-5 text-right">
                            <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-1">Cancel</button>
                            <button type="submit" class="btn btn-primary">Create</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($can['edit'])
        @php $editOld = is_string(session('promo_form')) && str_starts_with(session('promo_form'), 'edit-'); @endphp
        <div id="pc-edit-modal" class="modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="font-medium text-base mr-auto">Edit Promo Code</h2>
                    </div>
                    <form id="pc-edit-form" action="" method="POST" class="p-5">
                        @csrf
                        @if ($editOld && $errors->any())
                            <div class="pc-errors">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                        @endif
                        @include('pages.partials.promo-code-form', ['p' => 'e', 'useOld' => $editOld])
                        <div class="mt-5 text-right">
                            <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-1">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if ($can['delete'])
        <div id="pc-delete-modal" class="modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-body p-0">
                        <div class="p-5 text-center">
                            <i data-lucide="x-circle" class="w-16 h-16 text-danger mx-auto mt-3"></i>
                            <div class="text-3xl mt-5" id="pc-delete-title">Are you sure?</div>
                            <div class="text-slate-500 mt-2" id="pc-delete-text"></div>
                        </div>
                        <form id="pc-delete-form" action="" method="POST">
                            @csrf
                            <div class="px-5 pb-8 text-center">
                                <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-1">Cancel</button>
                                <button type="submit" class="btn btn-danger" id="pc-delete-btn">Delete</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('script')
    <script type="text/javascript">
        (function () {
            function modal(id) {
                var el = document.getElementById(id);
                return el && window.tailwind ? tailwind.Modal.getOrCreateInstance(el) : null;
            }
            function setVal(id, v) { var el = document.getElementById(id); if (el) el.value = (v === null || v === undefined) ? '' : v; }

            function fillEdit(d) {
                var form = document.getElementById('pc-edit-form');
                form.action = d.update_url;
                setVal('e_code', d.code);
                var code = document.getElementById('e_code');
                code.readOnly = !!d.code_locked;
                document.getElementById('e_code_help').textContent = d.code_locked
                    ? 'This code has been used or reserved, so its text cannot be changed.'
                    : 'Letters, numbers, hyphen and underscore. Saved in capitals.';
                setVal('e_discount_percentage', d.discount_percentage);
                setVal('e_max_discount_amount', d.max_discount_amount);
                setVal('e_min_order_amount', d.min_order_amount);
                setVal('e_total_usage_limit', d.total_usage_limit);
                setVal('e_per_user_usage_limit', d.per_user_usage_limit);
                setVal('e_starts_at', d.starts_at);
                setVal('e_expires_at', d.expires_at);
                document.getElementById('e_first_time_only').checked = !!d.first_time_only;
                document.getElementById('e_is_active').checked = !!d.is_active;
                document.querySelectorAll('.e-service').forEach(function (cb) {
                    cb.checked = (d.applicable_services || []).indexOf(cb.value) !== -1;
                });
            }

            var addBtn = document.getElementById('pc-add-btn');
            if (addBtn) addBtn.addEventListener('click', function () { var m = modal('pc-create-modal'); if (m) m.show(); });

            document.querySelectorAll('.pc-edit').forEach(function (a) {
                a.addEventListener('click', function () {
                    var errs = document.querySelector('#pc-edit-form .pc-errors');
                    if (errs) errs.remove();
                    fillEdit(JSON.parse(a.getAttribute('data-promo')));
                    var m = modal('pc-edit-modal'); if (m) m.show();
                });
            });

            document.querySelectorAll('.pc-delete').forEach(function (a) {
                a.addEventListener('click', function () {
                    var used = a.getAttribute('data-has-usage') === '1';
                    document.getElementById('pc-delete-form').action = a.getAttribute('data-url');
                    document.getElementById('pc-delete-title').textContent = used ? 'Deactivate ' + a.getAttribute('data-code') + '?' : 'Delete ' + a.getAttribute('data-code') + '?';
                    document.getElementById('pc-delete-text').textContent = used
                        ? 'This code has usage history, so it cannot be deleted. It will be deactivated and its history kept.'
                        : 'This code has never been used. It will be permanently deleted.';
                    document.getElementById('pc-delete-btn').textContent = used ? 'Deactivate' : 'Delete';
                    var m = modal('pc-delete-modal'); if (m) m.show();
                });
            });

            document.querySelectorAll('#c_code, #e_code').forEach(function (el) {
                el.addEventListener('input', function () { var p = el.selectionStart; el.value = el.value.toUpperCase(); el.setSelectionRange(p, p); });
            });

            window.addEventListener('load', function () {
                var loader = document.querySelector('.loader'); if (loader) loader.style.display = 'none';
                var formState = @json(session('promo_form'));
                if (formState === 'create') { var m = modal('pc-create-modal'); if (m) m.show(); }
                if (typeof formState === 'string' && formState.indexOf('edit-') === 0) {
                    var id = parseInt(formState.slice(5), 10);
                    var link = Array.prototype.find.call(document.querySelectorAll('.pc-edit'), function (a) { return JSON.parse(a.getAttribute('data-promo')).id === id; });
                    if (link) {
                        var d = JSON.parse(link.getAttribute('data-promo'));
                        document.getElementById('pc-edit-form').action = d.update_url;
                        document.getElementById('e_code').readOnly = !!d.code_locked;
                        var em = modal('pc-edit-modal'); if (em) em.show();
                    }
                }
            });
        })();
    </script>
@endsection
