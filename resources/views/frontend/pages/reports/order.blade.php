@extends('frontend.layout.master')
@section('ar_ui', '1')
@php
    $first = \Illuminate\Support\Str::before(trim((string) ($order['name'] ?? '')), ' ');
    $phone = (string) ($order['whatsapp'] ?? '');
    $phone = strlen($phone) === 10 ? '+91 ' . $phone : $phone;
@endphp
@section('content')
<div class="ar rp">
    <div class="ar-backbar rp-two"><a href="{{ route('front.getMyReport') }}">← My Reports</a><a href="{{ route('front.astroEducation') }}">All reports</a></div>
    <div class="rp-box rp-done">
        <span class="rp-ok"><svg width="30" height="34" viewBox="0 0 30 34" fill="none" stroke="#007a14" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21l7 10L27 3"/></svg></span>
        <h1>Thank you{{ $first ? ', ' . $first : '' }}!</h1>
        @if ($order['personal'])
        <p><b>We are building your report.</b><br>We will send it to you on WhatsApp within 1 hour.</p>
        @else
        <p><b>Your PDF is ready.</b><br>You can open it again any time from My Reports.</p>
        @endif
        <dl>
            <dt>Report</dt><dd>{{ $order['title'] }}</dd>
            <dt>Order number</dt><dd>{{ $order['ref'] }}</dd>
            @if ($order['personal'])
            <dt>WhatsApp</dt><dd>{{ $phone }}</dd>
            <dt>Email</dt><dd>{{ $order['email'] }}</dd>
            @endif
        </dl>
        @if (count($order['files']) === 1)
        <a class="ar-btn rp-buy" href="{{ asset($order['files'][0]) }}" target="_blank" rel="noopener">Open PDF</a>
        @elseif ($order['files'])
        <div class="rp-files">@foreach ($order['files'] as $file)<a href="{{ asset($file) }}" target="_blank" rel="noopener">Open part {{ $loop->iteration }}</a>@endforeach</div>
        @endif
        <a class="ar-btn rp-buy" href="{{ route('front.astroEducation') }}">Back to reports</a>
    </div>
</div>
@endsection
