@extends('../layout/' . $layout)

@section('subhead')
    <title>Refer &amp; Earn Settings</title>
@endsection

@section('subcontent')
    @php
        $isActive = (bool) ($referral->is_active ?? true);
        $currentAmount = (float) ($referral->amount ?? 40);
        $currentLimit = (int) ($referral->max_user_limit ?? 100);
        $maxExistingCount = (int) ($stats['max_existing_referrer_count'] ?? 0);
    @endphp

    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12">
            <!-- Overview Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
                <div class="intro-y box p-4">
                    <div class="text-slate-500 text-xs uppercase font-medium">Program Status</div>
                    <div class="mt-2 flex items-center">
                        <span id="overview-status-badge" class="px-2 py-1 rounded text-xs font-medium {{ $isActive ? 'bg-success text-white' : 'bg-danger text-white' }}">
                            {{ $isActive ? 'Enabled' : 'Disabled' }}
                        </span>
                    </div>
                </div>
                <div class="intro-y box p-4">
                    <div class="text-slate-500 text-xs uppercase font-medium">Reward Per Referral</div>
                    <div class="text-2xl font-medium mt-1" id="overview-reward">&#8377;{{ number_format($currentAmount, 2) }}</div>
                </div>
                <div class="intro-y box p-4">
                    <div class="text-slate-500 text-xs uppercase font-medium">Maximum Referral Limit</div>
                    <div class="text-2xl font-medium mt-1" id="overview-limit">{{ $currentLimit }}</div>
                </div>
                <div class="intro-y box p-4">
                    <div class="text-slate-500 text-xs uppercase font-medium">Total Successful Referrals</div>
                    <div class="text-2xl font-medium mt-1">{{ (int) ($stats['total_successful_referrals'] ?? 0) }}</div>
                </div>
                <div class="intro-y box p-4">
                    <div class="text-slate-500 text-xs uppercase font-medium">Total Rewards Credited</div>
                    <div class="text-2xl font-medium mt-1">&#8377;{{ number_format((float) ($stats['total_rewards_credited'] ?? 0), 2) }}</div>
                </div>
                <div class="intro-y box p-4">
                    <div class="text-slate-500 text-xs uppercase font-medium">Total Referrers</div>
                    <div class="text-2xl font-medium mt-1">{{ (int) ($stats['total_referrers'] ?? 0) }}</div>
                </div>
            </div>

            <!-- Settings Form -->
            <div class="intro-y box p-5">
                <div class="flex flex-col sm:flex-row items-center pb-4 border-b border-slate-200/60">
                    <h2 class="font-medium text-lg mr-auto">Refer &amp; Earn Settings</h2>
                    <span class="text-slate-500 text-xs mt-1 sm:mt-0">Changes apply to future referrals only; existing credited rewards are never altered.</span>
                </div>

                <div id="referral-alert" class="alert mt-4 hidden"></div>
                <div id="limit-warning" class="alert alert-warning mt-4 {{ ($maxExistingCount > 0 && $currentLimit < $maxExistingCount) ? '' : 'hidden' }}">
                    Warning: At least one existing referrer already has <strong>{{ $maxExistingCount }}</strong> successful referrals. Setting the maximum limit below {{ $maxExistingCount }} will not delete or reverse existing referrals, but those referrers cannot earn additional rewards until the limit permits.
                </div>

                <form id="referral-settings-form" method="POST" action="{{ route('update-referral-settings') }}" class="mt-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="is_active" class="form-label font-medium">Referral Program Status</label>
                            <select id="is_active" name="is_active" class="form-select">
                                <option value="1" {{ $isActive ? 'selected' : '' }}>Enabled</option>
                                <option value="0" {{ !$isActive ? 'selected' : '' }}>Disabled</option>
                            </select>
                            <div class="text-slate-500 text-xs mt-1">Disabling blocks new referral applications while preserving history.</div>
                        </div>

                        <div>
                            <label for="amount" class="form-label font-medium">Reward Per Successful Referral (&#8377; INR) <span class="text-danger">*</span></label>
                            <input id="amount" name="amount" type="number" step="0.01" min="1" max="10000" class="form-control" required value="{{ number_format($currentAmount, 2, '.', '') }}">
                            <div class="text-slate-500 text-xs mt-1">Credited to referrer's spendable wallet after new user OTP signup.</div>
                        </div>

                        <div>
                            <label for="max_user_limit" class="form-label font-medium">Maximum Referral Limit <span class="text-danger">*</span></label>
                            <input id="max_user_limit" name="max_user_limit" type="number" step="1" min="1" max="100000" class="form-control" required value="{{ $currentLimit }}">
                            <div class="text-slate-500 text-xs mt-1">Maximum successful referrals allowed per referrer (positive integer).</div>
                        </div>
                    </div>

                    <div class="mt-5">
                        <button type="submit" id="save-referral-btn" class="btn btn-primary shadow-md">Save Changes</button>
                    </div>
                </form>
            </div>

            <!-- Audit Log -->
            <div class="intro-y box p-5 mt-5">
                <h3 class="text-base font-medium mb-3">Configuration Audit Log</h3>
                <div class="overflow-x-auto">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Admin</th>
                                <th>Status Change</th>
                                <th>Reward Change (&#8377;)</th>
                                <th>Limit Change</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($audits as $a)
                                <tr>
                                    <td>{{ $a->admin_name ?? ('Admin #' . $a->admin_id) }}</td>
                                    <td>
                                        {{ $a->old_is_active === null ? '—' : ($a->old_is_active ? 'Enabled' : 'Disabled') }}
                                        &rarr;
                                        <strong>{{ $a->new_is_active ? 'Enabled' : 'Disabled' }}</strong>
                                    </td>
                                    <td>
                                        {{ $a->old_amount === null ? '—' : ('₹' . number_format($a->old_amount, 2)) }}
                                        &rarr;
                                        <strong>&#8377;{{ number_format($a->new_amount, 2) }}</strong>
                                    </td>
                                    <td>
                                        {{ $a->old_max_user_limit ?? '—' }}
                                        &rarr;
                                        <strong>{{ $a->new_max_user_limit }}</strong>
                                    </td>
                                    <td>{{ $a->created_at }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-slate-500">No configuration changes recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        (function () {
            const initialActive = {{ $isActive ? 'true' : 'false' }};
            const maxExistingReferrerCount = {{ $maxExistingCount }};

            function showBanner(type, message) {
                const el = document.getElementById('referral-alert');
                el.className = 'alert mt-4 ' + (type === 'success' ? 'alert-success' : 'alert-danger');
                el.textContent = message;
            }

            document.getElementById('max_user_limit').addEventListener('input', function () {
                const val = parseInt(this.value || '0', 10);
                const warn = document.getElementById('limit-warning');
                if (maxExistingReferrerCount > 0 && val > 0 && val < maxExistingReferrerCount) {
                    warn.classList.remove('hidden');
                } else {
                    warn.classList.add('hidden');
                }
            });

            document.getElementById('referral-settings-form').addEventListener('submit', async function (e) {
                e.preventDefault();

                const newActive = document.getElementById('is_active').value === '1';
                if (initialActive && !newActive) {
                    const confirmed = window.confirm('Are you sure you want to disable the Refer & Earn program? New referral codes will be rejected, while existing referral history and credited rewards remain intact.');
                    if (!confirmed) {
                        return;
                    }
                }

                const btn = document.getElementById('save-referral-btn');
                btn.disabled = true;

                try {
                    const res = await fetch("{{ route('update-referral-settings') }}", {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                        },
                        body: new FormData(this)
                    });
                    const data = await res.json();

                    if (!res.ok) {
                        showBanner('error', data.message || 'Validation failed. Please check your inputs.');
                        btn.disabled = false;
                        return;
                    }

                    showBanner('success', data.success || 'Refer & Earn settings updated successfully.');
                    setTimeout(function () {
                        window.location.href = "{{ route('referral-settings') }}";
                    }, 700);
                } catch (err) {
                    showBanner('error', 'Unable to save settings. Please try again.');
                    btn.disabled = false;
                }
            });
        })();
    </script>
@endsection
