@extends('frontend.layout.master')
@section('ar_ui', '1')
@php
    $rupee = fn ($n) => '₹ ' . number_format($n, floor($n) == $n ? 0 : 2);
    $used = $reports->pluck('category')->unique();
@endphp
@section('content')
<div class="ar rp">
    <section class="rp-hero">
        <h1>Astrology PDF Reports</h1>
        <p>Personalised reports made from your birth details and sent to your WhatsApp within 1 hour.</p>
        <ul><li>1. Pick a report</li><li>2. Share birth details</li><li>3. Pay</li><li>4. Get it on WhatsApp</li></ul>
    </section>
    <div class="rp-in">
        <div class="rp-types {{ $courses->isNotEmpty() ? 'rp-4' : '' }}">
            @if ($courses->isNotEmpty())
            <button type="button" data-type="courses" aria-pressed="false"><i><svg viewBox="0 0 24 24"><path d="M2 9l10-5 10 5-10 5zM6 11v5c3 3 9 3 12 0v-5"/></svg></i><span><b>Astrology Courses</b>Learn from certified experts</span></button>
            @endif
            <button type="button" data-type="kundli" aria-pressed="false"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 3v6M12 15v6M3 12h6M15 12h6"/></svg></i><span><b>Kundli PDF Report</b>Birth chart, dashas and remedies</span></button>
            <button type="button" data-type="matchmaking" aria-pressed="false"><i><svg viewBox="0 0 24 24"><circle cx="9" cy="12" r="6"/><circle cx="15" cy="12" r="6"/></svg></i><span><b>Matching PDF Report</b>Check compatibility and dosha</span></button>
            <button type="button" data-type="remedies" aria-pressed="false"><i><svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.8 6.3.8-4.6 4.3 1.2 6.2L12 17l-5.600 3.100 1.200-6.200L3 9.600l6.300-.8z"/></svg></i><span><b>Remedies Report</b>Gemstones, mantras and Rudraksha</span></button>
        </div>
        <input type="search" id="rpSearch" class="rp-search" placeholder="Search reports" aria-label="Search reports" autocomplete="off">
        <div class="rp-chips" role="group" aria-label="Filter by topic">
            <button type="button" data-cat="" aria-pressed="true">All</button>
            @foreach (\App\Services\ReportCatalog::CATEGORIES as $cat => $label)
            @if ($used->contains($cat))<button type="button" data-cat="{{ $cat }}" aria-pressed="false">{{ $label }}</button>@endif
            @endforeach
        </div>
        <p class="rp-count" id="rpCount" aria-live="polite">{{ $reports->count() }} reports</p>
        <div class="rp-grid" id="rpGrid">
            @foreach ($reports as $report)
            <article class="rp-card" data-cat="{{ $report['category'] }}" data-type="{{ $report['type'] }}" data-text="{{ mb_strtolower($report['title'] . ' ' . $report['summary']) }}">
                <a href="{{ route('front.report', $report['key']) }}" tabindex="-1">{{ \App\Services\ReportCatalog::cover($report) }}</a>
                <span class="rp-badge">{{ $report['badge'] }}</span>
                <h3><a href="{{ route('front.report', $report['key']) }}">{{ $report['title'] }}</a></h3>
                <p>{{ $report['summary'] }}</p>
                <div class="rp-price">@if ($report['mrp'])<del>{{ $rupee($report['mrp']) }}</del>@endif<strong>{{ $rupee($report['price']) }}</strong>
                    @php $own = $mine[$report['key']] ?? null; @endphp
                    @if (!$own)<a class="ar-btn" href="{{ route('front.report', $report['key']) }}">Buy</a>
                    @elseif ($own['state'] === 'requested')<span class="rp-req">✓ Requested</span>
                    @else<a class="ar-btn rp-get" href="{{ $own['url'] }}" target="_blank" rel="noopener">Download</a>@endif
                </div>
            </article>
            @endforeach
            @foreach ($courses as $course)
            @php $cover = ['category' => 'kundli', 'title' => $course->name, 'image' => $course->image ? asset($course->image) : null]; @endphp
            <article class="rp-card" data-cat="" data-type="courses" data-text="{{ mb_strtolower($course->name) }}" hidden>
                <a href="{{ route('front.courseDetails', $course->id) }}" tabindex="-1">{{ \App\Services\ReportCatalog::cover($cover) }}</a>
                <span class="rp-badge">Course</span>
                <h3><a href="{{ route('front.courseDetails', $course->id) }}">{{ $course->name }}</a></h3>
                <p>{{ \App\Support\RichText::summary($course->description, 16) }}</p>
                <div class="rp-price"><strong>{{ $rupee((float) $course->course_price) }}</strong><a class="ar-btn" href="{{ route('front.courseDetails', $course->id) }}">View</a></div>
            </article>
            @endforeach
        </div>
        <p class="rp-none" id="rpNone" hidden>No report found. Try another word or choose All.</p>
    </div>
</div>
@endsection
@section('scripts')
<script>
(function () {
    var cards = [].slice.call(document.querySelectorAll('.rp-card')), search = document.getElementById('rpSearch');
    var cats = [].slice.call(document.querySelectorAll('.rp-chips button')), types = [].slice.call(document.querySelectorAll('.rp-types button'));
    var cat = '', type = new URLSearchParams(location.search).get('category') || '';
    if (!types.some(function (b) { return b.dataset.type === type; })) type = '';
    function draw() {
        var words = search.value.trim().toLowerCase().split(/\s+/), shown = 0;
        cards.forEach(function (c) {
            var ok = (type ? c.dataset.type === type : c.dataset.type !== 'courses') && (!cat || c.dataset.cat === cat)
                && words.every(function (w) { return c.dataset.text.indexOf(w) >= 0; });
            c.hidden = !ok; if (ok) shown++;
        });
        cats.forEach(function (b) {
            b.setAttribute('aria-pressed', b.dataset.cat === cat);
            // Only the topics the chosen report type really has
            b.hidden = !!b.dataset.cat && !!type && !cards.some(function (c) { return c.dataset.type === type && c.dataset.cat === b.dataset.cat; });
        });
        types.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.type === type); });
        document.getElementById('rpCount').textContent = shown + (type === 'courses' ? ' course' : ' report') + (shown === 1 ? '' : 's');
        document.getElementById('rpNone').hidden = shown > 0;
    }
    cats.forEach(function (b) { b.onclick = function () { cat = b.dataset.cat; if (!cat || type === 'courses') type = ''; draw(); }; });
    types.forEach(function (b) { b.onclick = function () { type = type === b.dataset.type ? '' : b.dataset.type; cat = ''; draw(); }; });
    search.addEventListener('input', draw);
    draw();
})();
</script>
@endsection
