{{-- Promo code form fields. $p = id prefix ('c' create, 'e' edit); $useOld = refill from the failed submission. --}}
@php
    $val = fn ($key, $default = '') => $useOld ? old($key, $default) : $default;
    $oldServices = $useOld ? (array) old('applicable_services', []) : [];
@endphp
<div class="grid grid-cols-12 gap-4">
    <div class="col-span-12 sm:col-span-6">
        <label for="{{ $p }}_code" class="form-label">Promo code <span class="text-danger">*</span></label>
        <input id="{{ $p }}_code" name="code" type="text" class="form-control uppercase" maxlength="64" minlength="3"
            pattern="[A-Za-z0-9_\-]+" required placeholder="SUMMER25" value="{{ $val('code') }}" autocomplete="off">
        <div class="pc-help" id="{{ $p }}_code_help">Letters, numbers, hyphen and underscore. Saved in capitals.</div>
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label for="{{ $p }}_discount_percentage" class="form-label">Discount % <span class="text-danger">*</span></label>
        <input id="{{ $p }}_discount_percentage" name="discount_percentage" type="number" class="form-control" min="0.01" max="100"
            step="0.01" required placeholder="20" value="{{ $val('discount_percentage') }}">
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label for="{{ $p }}_max_discount_amount" class="form-label">Maximum discount (₹)</label>
        <input id="{{ $p }}_max_discount_amount" name="max_discount_amount" type="number" class="form-control" min="0.01"
            max="99999999.99" step="0.01" placeholder="No cap" value="{{ $val('max_discount_amount') }}">
        <div class="pc-help">Leave blank for no cap.</div>
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label for="{{ $p }}_min_order_amount" class="form-label">Minimum order (₹)</label>
        <input id="{{ $p }}_min_order_amount" name="min_order_amount" type="number" class="form-control" min="0"
            max="99999999.99" step="0.01" placeholder="0" value="{{ $val('min_order_amount') }}">
    </div>
    <div class="col-span-12">
        <span class="form-label block">Applicable services <span class="text-danger">*</span></span>
        <div class="pc-services mt-1">
            @foreach ($services as $key => $label)
                <label class="form-check-label inline-flex items-center">
                    <input type="checkbox" class="form-check-input mr-2 {{ $p }}-service" name="applicable_services[]"
                        value="{{ $key }}" {{ in_array($key, $oldServices, true) ? 'checked' : '' }}>
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label for="{{ $p }}_total_usage_limit" class="form-label">Total usage limit</label>
        <input id="{{ $p }}_total_usage_limit" name="total_usage_limit" type="number" class="form-control" min="1" step="1"
            placeholder="Unlimited" value="{{ $val('total_usage_limit') }}">
        <div class="pc-help">Leave blank for unlimited.</div>
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label for="{{ $p }}_per_user_usage_limit" class="form-label">Per-customer usage limit</label>
        <input id="{{ $p }}_per_user_usage_limit" name="per_user_usage_limit" type="number" class="form-control" min="1" step="1"
            placeholder="1" value="{{ $val('per_user_usage_limit', '1') }}">
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label for="{{ $p }}_starts_at" class="form-label">Starts at (IST) <span class="text-danger">*</span></label>
        <input id="{{ $p }}_starts_at" name="starts_at" type="datetime-local" class="form-control" required value="{{ $val('starts_at') }}">
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label for="{{ $p }}_expires_at" class="form-label">Expires at (IST) <span class="text-danger">*</span></label>
        <input id="{{ $p }}_expires_at" name="expires_at" type="datetime-local" class="form-control" required value="{{ $val('expires_at') }}">
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label class="form-check-label inline-flex items-center">
            <input id="{{ $p }}_first_time_only" type="checkbox" class="form-check-input mr-2" name="first_time_only" value="1"
                {{ $useOld && old('first_time_only') ? 'checked' : '' }}>
            First-time customers only
        </label>
    </div>
    <div class="col-span-12 sm:col-span-6">
        <label class="form-check-label inline-flex items-center">
            <input id="{{ $p }}_is_active" type="checkbox" class="form-check-input mr-2" name="is_active" value="1"
                {{ !$useOld || old('is_active') ? 'checked' : '' }}>
            Active
        </label>
    </div>
</div>
