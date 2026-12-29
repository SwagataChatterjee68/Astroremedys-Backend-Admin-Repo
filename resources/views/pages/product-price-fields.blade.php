{{-- Prices of a shop product. $amount and $mrp are the saved values when editing. --}}
@php $hasActualPrice = Schema::hasColumn('astromall_products', 'mrp'); @endphp
@if ($hasActualPrice)
<div class="col-span-4">
    <label for="mrp" class="form-label">Actual Price (INR)</label>
    <input type="text" id="mrp" name="mrp" class="form-control" inputmode="numeric" placeholder="e.g. 1700"
        value="{{ (float) ($mrp ?? 0) > 0 ? (float) $mrp : '' }}" onkeydown="numbersOnly(event)">
    <div class="form-help">Shown crossed out. Leave empty if there is no discount.</div>
</div>
@endif
<div class="{{ $hasActualPrice ? 'col-span-4' : 'col-span-6' }}">
    <label for="amount" class="form-label">{{ $hasActualPrice ? 'Offer Price (INR)' : 'Amount (INR)' }}</label>
    <input type="text" id="amount" name="amount" class="form-control" inputmode="numeric" placeholder="e.g. 999"
        value="{{ $amount ?? '' }}" required onkeydown="numbersOnly(event)">
    @if ($hasActualPrice)<div class="form-help">The customer pays this price.</div>@endif
</div>
@if ($hasActualPrice)
<script>
    (function () {
        var actual = document.getElementById('mrp'), offer = document.getElementById('amount');
        function check() {
            var wrong = actual.value.trim() !== '' && !(parseFloat(actual.value) > parseFloat(offer.value));
            actual.setCustomValidity(wrong ? 'Actual Price must be more than the Offer Price. Leave it empty if there is no discount.' : '');
        }
        actual.addEventListener('input', check);
        offer.addEventListener('input', check);
    })();
</script>
@endif
