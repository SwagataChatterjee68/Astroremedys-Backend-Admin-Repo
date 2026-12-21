@extends('../layout/' . $layout)

@section('subhead')
    <title>Cashback Settings</title>
@endsection

@section('subcontent')
    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12">
            <div class="intro-y box p-5">
                <h2 class="text-lg font-medium mb-4">Service Cashback Settings</h2>
                <p class="text-slate-500 text-sm mb-4">All services default to 20%, minimum ₹500 order/service amount, and OFF. Changes take effect for newly completed orders/bookings.</p>
                <div class="overflow-x-auto">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Status</th>
                                <th>Percentage (%)</th>
                                <th>Min Amount (₹)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($settings as $s)
                                <tr>
                                    <td class="font-medium">{{ $s->service_label }}</td>
                                    <td>
                                        <select class="form-select cb-enabled" data-key="{{ $s->service_key }}">
                                            <option value="0" {{ !$s->is_enabled ? 'selected' : '' }}>OFF</option>
                                            <option value="1" {{ $s->is_enabled ? 'selected' : '' }}>ON</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="100" class="form-control cb-pct" data-key="{{ $s->service_key }}" value="{{ number_format($s->percentage, 2, '.', '') }}">
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="1000000" class="form-control cb-min" data-key="{{ $s->service_key }}" value="{{ number_format((float) ($s->min_order_amount ?? 500), 2, '.', '') }}">
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-primary btn-sm cb-save" data-key="{{ $s->service_key }}">Save</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        document.querySelectorAll('.cb-save').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const key = this.getAttribute('data-key');
                const enabled = document.querySelector('.cb-enabled[data-key="' + key + '"]').value;
                const pct = document.querySelector('.cb-pct[data-key="' + key + '"]').value;
                const minAmt = document.querySelector('.cb-min[data-key="' + key + '"]').value;
                fetch("{{ route('update-cashback-settings') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ service_key: key, is_enabled: enabled === '1', percentage: pct, min_order_amount: minAmt })
                }).then(r => r.json()).then(() => location.reload());
            });
        });
    </script>
@endsection

