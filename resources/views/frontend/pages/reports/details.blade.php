@extends('frontend.layout.master')
@section('ar_ui', '1')
@php $val = fn ($name) => old($name, $saved[$name] ?? ''); $noTime = old('_token') ? old('noTime') : ($saved['noTime'] ?? null); @endphp
@section('content')
<div class="ar rp">
    <div class="ar-backbar rp-two"><a href="{{ route('front.report', $report['key']) }}">← Back</a><a href="{{ route('front.astroEducation') }}">All reports</a></div>
    <ol class="rp-prog"><li class="on">Report</li><li class="on" aria-current="step">Details</li><li>Payment</li></ol>
    <form class="rp-box rp-form" method="POST" action="{{ route('front.reportSaveDetails', $report['key']) }}">
        @csrf
        <h1>Your birth details</h1>
        @if ($errors->any())<div class="rp-err" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <label class="rp-full">Full name<input name="name" value="{{ $val('name') }}" maxlength="100" autocomplete="name" required></label>
        <label>Gender<select name="gender" required><option value="">Select</option>@foreach (['Male', 'Female', 'Other'] as $g)<option @selected($val('gender') === $g)>{{ $g }}</option>@endforeach</select></label>
        <label>Date of birth<input type="date" name="birthDate" value="{{ $val('birthDate') }}" min="1900-01-02" max="{{ date('Y-m-d') }}" required></label>
        <label>Time of birth<input type="time" name="birthTime" id="rpTime" value="{{ $val('birthTime') }}" required></label>
        <label class="rp-check"><input type="checkbox" name="noTime" id="rpNoTime" value="1" @checked($noTime)>I don’t know my birth time</label>
        <label class="rp-full">Place of birth (city, state)<input name="birthPlace" value="{{ $val('birthPlace') }}" maxlength="150" required></label>
        <label>Email<input type="email" name="email" value="{{ $val('email') }}" maxlength="150" autocomplete="email" required></label>
        <label>WhatsApp number<input type="tel" name="whatsapp" value="{{ $val('whatsapp') }}" pattern="\+?[0-9]{10,15}" maxlength="16" inputmode="tel" title="10 digits, without spaces" autocomplete="tel" required></label>
        @if ($report['needsPartner'])
        <h2 class="rp-full">Your partner’s birth details</h2>
        <label class="rp-full">Partner’s full name<input name="partnerName" value="{{ $val('partnerName') }}" maxlength="100" required></label>
        <label>Date of birth<input type="date" name="partnerBirthDate" value="{{ $val('partnerBirthDate') }}" min="1900-01-02" max="{{ date('Y-m-d') }}" required></label>
        <label>Time of birth (if known)<input type="time" name="partnerBirthTime" value="{{ $val('partnerBirthTime') }}"></label>
        <label class="rp-full">Place of birth (city, state)<input name="partnerBirthPlace" value="{{ $val('partnerBirthPlace') }}" maxlength="150" required></label>
        @endif
        <button class="ar-btn rp-buy rp-full">Continue to payment</button>
    </form>
</div>
@endsection
@section('scripts')
<script>
(function () {
    var box = document.getElementById('rpNoTime'), time = document.getElementById('rpTime');
    function set() { time.disabled = box.checked; if (box.checked) time.value = ''; }
    box.addEventListener('change', set); set();
})();
</script>
@endsection
