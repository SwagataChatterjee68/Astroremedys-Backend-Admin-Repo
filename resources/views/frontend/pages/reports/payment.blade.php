@extends('frontend.layout.master')
@section('ar_ui', '1')
@php
    $rupee = fn ($n) => '₹ ' . number_format($n, floor($n) == $n ? 0 : 2);
    $ways = ['upi' => ['UPI', 'Google Pay, PhonePe, Paytm and others'], 'card' => ['Card', 'Entered on the payment partner’s page'], 'netbanking' => ['Net banking', 'Choose your bank on the next page']];
    if ($wallet >= $report['price']) {
        $ways['wallet'] = ['Wallet', 'Your balance: ' . $rupee($wallet)];
    }
@endphp
@section('content')
<div class="ar rp">
    <div class="ar-backbar rp-two"><a href="{{ route($report['personal'] ? 'front.reportDetails' : 'front.report', $report['key']) }}">← Back</a><a href="{{ route('front.astroEducation') }}">All reports</a></div>
    <ol class="rp-prog"><li class="on">Report</li>@if ($report['personal'])<li class="on">Details</li>@endif<li class="on" aria-current="step">Payment</li></ol>
    <form class="rp-box" id="rpPay" method="POST" action="{{ route('front.reportPay', $report['key']) }}">
        @csrf
        <h1>Payment</h1>
        @if (session('report_error') || $errors->any())<div class="rp-err" role="alert"><p>{{ session('report_error') ?: $errors->first() }}</p></div>@endif
        <p class="rp-line">{{ $report['title'] }}</p>
        <p class="rp-total"><span>Total</span><span>{{ $rupee($report['price']) }}</span></p>
        @foreach ($ways as $way => [$name, $hint])
        <label class="rp-way"><input type="radio" name="method" value="{{ $way }}" @checked($loop->first)><span><b>{{ $name }}</b>{{ $hint }}</span></label>
        @endforeach
        <button class="ar-btn rp-buy">Pay {{ $rupee($report['price']) }}</button>
    </form>
</div>
@endsection
@section('scripts')
<script>
document.getElementById('rpPay').addEventListener('submit', function () { var b = this.querySelector('button'); setTimeout(function () { b.disabled = true; b.textContent = 'Please wait…'; }, 0); });
// Coming back with the browser's Back button must not leave the button disabled
window.addEventListener('pageshow', function (e) { if (e.persisted) location.reload(); });
</script>
@endsection
