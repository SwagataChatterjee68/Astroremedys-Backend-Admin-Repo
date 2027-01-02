@extends('frontend.layout.master')
@section('ar_ui', '1')
@php
    $rupee = fn ($n) => '₹ ' . number_format($n, floor($n) == $n ? 0 : 2);
    $personal = $report['personal'];
    $count = count($report['files']);
    $buyUrl = route($personal ? 'front.reportDetails' : 'front.reportPayment', $report['key']);
    $icon = fn ($d) => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
@endphp
@section('content')
<div class="ar rp">
    <div class="ar-backbar"><a href="{{ route('front.astroEducation') }}">← All reports</a></div>
    <div class="rp-top">
        <div class="rp-big">{{ \App\Services\ReportCatalog::cover($report, 'eager') }}</div>
        <div>
            <span class="rp-kicker">{{ \App\Services\ReportCatalog::CATEGORIES[$report['category']] }}</span>
            <h1>{{ $report['title'] }}</h1>
            <div class="rp-pay"><strong>{{ $rupee($report['price']) }}</strong>@if ($report['mrp'])<del>{{ $rupee($report['mrp']) }}</del>@endif<span class="rp-badge">{{ $report['badge'] }}</span></div>
            <p class="rp-small">Digital product. Nothing is shipped.</p>
            <p class="rp-lead">{{ $report['summary'] }}</p>
            <dl class="rp-facts">
                <div><dt>Format</dt><dd>PDF report</dd></div>
                <div><dt>Delivery</dt><dd>{{ $personal ? 'WhatsApp, within 1 hour' : 'Opens right after payment' }}</dd></div>
                <div><dt>Language</dt><dd>{{ $report['language'] }}</dd></div>
                @if ($count > 1)<div><dt>Length</dt><dd>{{ $count }} PDF files</dd></div>
                @elseif ($personal)<div><dt>Period</dt><dd>{{ $report['badge'] }}</dd></div>
                @else<div><dt>Length</dt><dd>1 PDF file</dd></div>@endif
            </dl>
            @if (!$mine)
            <a class="ar-btn rp-buy" data-buy href="{{ $buyUrl }}">Buy now</a>
            @elseif ($mine['state'] === 'requested')
            <span class="rp-req rp-buy">✓ Requested</span>
            <p class="rp-small">We are preparing your report and will send it on WhatsApp. You can follow it in <a href="{{ route('front.getMyReport') }}"><u>My Reports</u></a>.</p>
            @else
            <a class="ar-btn rp-buy rp-get" href="{{ $mine['url'] }}" target="_blank" rel="noopener">Download PDF</a>
            @if ($personal)<p class="rp-small"><a href="{{ $buyUrl }}"><u>Order again with other birth details</u></a></p>@endif
            @endif
            <p class="rp-small"><a href="{{ route('front.refundPolicy') }}"><u>Refund policy</u></a></p>
            <ul class="rp-trust">
                <li>{!! $icon('<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>') !!}Secure payment</li>
                <li>{!! $icon('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>') !!}{{ $personal ? 'Within 1 hour' : 'Instant access' }}</li>
                <li>{!! $icon('<path d="M21 12a9 9 0 0 1-13 8l-5 1 1.500-4.500A9 9 0 1 1 21 12z"/>') !!}{{ $personal ? 'On WhatsApp' : 'In My Reports' }}</li>
                <li>{!! $icon('<path d="M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6z"/>') !!}Private details</li>
            </ul>
        </div>
    </div>

    <div class="rp-body">
        <h2>How it works</h2>
        <ol class="rp-steps">
            @foreach ($personal
                ? ['Choose this report and enter your name, birth date, time and place.', 'Pay securely.', 'We prepare your report from those details.', 'It arrives as a PDF on WhatsApp within 1 hour.']
                : ['Choose this PDF.', 'Pay securely.', 'The PDF opens right after payment.', 'You can open it again any time from My Reports.'] as $n => $step)
            <li><b>{{ $n + 1 }}</b>{{ $step }}</li>
            @endforeach
        </ol>

        @if ($inside)
        <h2>What’s inside</h2>
        <ul class="rp-ticks">@foreach ($inside as $point)<li>{{ $point }}</li>@endforeach</ul>
        @endif

        <h2>About this report</h2>
        <div class="ar-rich">{{ \App\Support\RichText::html($about) }}</div>

        @if ($personal)
        <h3>What we need from you</h3>
        <ul class="rp-need">
            <li>Full name and gender</li><li>Date, exact time and place of birth</li>
            @if ($report['needsPartner'])<li>The same details of your partner</li>@endif
            <li>Email and WhatsApp number</li>
        </ul>
        <p class="rp-small">Tip: use the time on the birth certificate for the most accurate result.</p>

        <h2>Sample pages</h2>
        <div class="rp-samples" aria-hidden="true">
            @foreach (['<circle cx="65" cy="58" r="29"/><circle cx="65" cy="58" r="13"/><path d="M65 29v58M36 58h58"/>', '<rect x="13" y="38" width="104" height="52" rx="5" fill="#ffefcf" stroke="none"/><path d="M20 49h42M20 60h76M20 69h68M20 78h50" stroke="#e5b440" stroke-width="4"/>', '<path d="M27 85V75M51 85V64M75 85V52M99 85V41" stroke="#e5b440" stroke-width="17"/>'] as $art)
            <figure><svg viewBox="0 0 130 172" fill="none" stroke="#b89b00" stroke-width="1.500"><path d="M15 16h66" stroke="#2a2262" stroke-width="7" stroke-linecap="round"/><path d="M15 26h40" stroke="#b9b1e0" stroke-width="4" stroke-linecap="round"/>{!! $art !!}<path d="M13 104h104M13 113h104M13 122h60M13 131h104M13 140h104M13 149h60M13 158h104" stroke="#d9d9d9" stroke-width="3.500"/></svg><figcaption>Sample layout</figcaption></figure>
            @endforeach
        </div>
        @endif

        <h2>Questions</h2>
        @foreach ($personal ? [
            'How will I receive my report?' => 'We send the PDF to the WhatsApp number you give at checkout, within 1 hour. You can also see your order in My Reports.',
            'What if I don’t know my birth time?' => 'Tick “I don’t know my birth time” in the form. We will prepare the report without it, but parts that depend on the exact time will be less detailed.',
            'Is my information private?' => 'Your details are used only to prepare and deliver your report.',
            'What if my report doesn’t arrive?' => 'Contact us with your order number and we will help you. You can find the order in My Reports.',
            'Are the results guaranteed?' => 'No. Astrology is a matter of personal belief and results are not guaranteed.',
        ] : [
            'How will I receive my PDF?' => 'It opens right after payment. You can open it again any time from My Reports.',
            'What if my PDF doesn’t open?' => 'Open My Reports from your account. If it is not there, contact us with your order number.',
            'Are the results guaranteed?' => 'No. Astrology is a matter of personal belief and results are not guaranteed.',
        ] as $q => $a)
        <details class="rp-q" @if ($loop->first) open @endif><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
        @endforeach

        <p class="rp-note">Astrology reports are for guidance and personal belief. They are not a substitute for medical, legal, financial or other professional advice, and results are not guaranteed.</p>

        @if ($related->isNotEmpty())
        <h2>You may also like</h2>
        <div class="rp-rel">
            @foreach ($related as $item)
            <a href="{{ route('front.report', $item['key']) }}">{{ \App\Services\ReportCatalog::cover($item) }}<span>{{ $item['title'] }}</span><strong>{{ $rupee($item['price']) }}</strong></a>
            @endforeach
        </div>
        @endif
    </div>
    <div class="rp-bar"><span>Price<strong>{{ $rupee($report['price']) }}</strong></span>
        @if (!$mine)<a class="ar-btn" data-buy href="{{ $buyUrl }}">Buy now</a>
        @elseif ($mine['state'] === 'requested')<span class="rp-req">✓ Requested</span>
        @else<a class="ar-btn rp-get" href="{{ $mine['url'] }}" target="_blank" rel="noopener">Download PDF</a>@endif
    </div>
</div>
@endsection
@section('scripts')
@if (!$loggedIn)
<script>
(function () {
    function login(e) { if (e) e.preventDefault(); $('#loginSignUp').modal('show'); }
    document.querySelectorAll('[data-buy]').forEach(function (a) { a.addEventListener('click', login); });
    if (new URLSearchParams(location.search).has('login')) window.addEventListener('load', function () { login(); });
})();
</script>
@endif
@endsection
