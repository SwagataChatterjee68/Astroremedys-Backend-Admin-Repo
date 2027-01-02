@extends('frontend.layout.master')
@section('ar_ui', '1')
@php $val = fn ($name) => old($name, $saved[$name] ?? ''); $noTime = old('_token') ? old('noTime') : ($saved['noTime'] ?? null); @endphp
@section('content')
<link rel="preconnect" href="https://photon.komoot.io" crossorigin>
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
        <label class="rp-full rp-place">Place of birth (city, state)<input name="birthPlace" value="{{ $val('birthPlace') }}" maxlength="150" placeholder="Type your city and choose it from the list" autocomplete="off" required></label>
        <label>Email<input type="email" name="email" value="{{ $val('email') }}" maxlength="150" autocomplete="email" required></label>
        <label>WhatsApp number<input type="tel" name="whatsapp" value="{{ $val('whatsapp') }}" pattern="\+?[0-9]{10,15}" maxlength="16" inputmode="tel" title="10 digits, without spaces" autocomplete="tel" required></label>
        @if ($report['needsPartner'])
        <h2 class="rp-full">Your partner’s birth details</h2>
        <label class="rp-full">Partner’s full name<input name="partnerName" value="{{ $val('partnerName') }}" maxlength="100" required></label>
        <label>Date of birth<input type="date" name="partnerBirthDate" value="{{ $val('partnerBirthDate') }}" min="1900-01-02" max="{{ date('Y-m-d') }}" required></label>
        <label>Time of birth (if known)<input type="time" name="partnerBirthTime" value="{{ $val('partnerBirthTime') }}"></label>
        <label class="rp-full rp-place">Place of birth (city, state)<input name="partnerBirthPlace" value="{{ $val('partnerBirthPlace') }}" maxlength="150" placeholder="Type the city and choose it from the list" autocomplete="off" required></label>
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

// City suggestions from the OpenStreetMap search the Kundali page also uses. Without an answer the place can simply be typed.
document.querySelectorAll('.rp-place input').forEach(function (input, n) {
    var list = document.createElement('ul'), timer, asked = 0, at = -1;
    list.id = 'rpPlaces' + n; list.hidden = true; list.setAttribute('role', 'listbox');
    input.after(list);
    input.setAttribute('role', 'combobox'); input.setAttribute('aria-autocomplete', 'list'); input.setAttribute('aria-controls', list.id);
    function show(open) { list.hidden = !open; at = -1; input.setAttribute('aria-expanded', open); input.removeAttribute('aria-activedescendant'); }
    function choose(item) { input.value = item.textContent; clearTimeout(timer); asked++; show(false); }
    function mark(i) {
        var items = list.children;
        if (items[at]) items[at].setAttribute('aria-selected', 'false');
        at = (i + items.length) % items.length;
        items[at].setAttribute('aria-selected', 'true'); items[at].scrollIntoView({ block: 'nearest' });
        input.setAttribute('aria-activedescendant', items[at].id);
    }
    show(false);
    input.addEventListener('input', function () {
        var words = input.value.trim(), mine = ++asked;
        clearTimeout(timer);
        if (words.length < 3) return show(false);
        timer = setTimeout(function () {
            fetch('https://photon.komoot.io/api/?lang=en&limit=15&lat=22.5&lon=80&zoom=4&layer=city&layer=locality&layer=district&q=' + encodeURIComponent(words))
                .then(function (r) { return r.ok ? r.json() : { features: [] }; })
                .then(function (data) {
                    if (mine !== asked) return; // an older answer came late
                    var names = [], rank = function (f) { return (f.properties.countrycode === 'IN' ? 0 : 3) + ({ city: 0, town: 1 }[f.properties.osm_value] ?? 2); };
                    data.features.sort(function (a, b) { return rank(a) - rank(b); }).forEach(function (f) {
                        var p = f.properties, name = [p.name, p.county, p.state, p.country].filter(function (v, i, all) { return v && all.indexOf(v) === i; }).join(', ').slice(0, 150);
                        if (names.indexOf(name) < 0) names.push(name);
                    });
                    list.replaceChildren.apply(list, names.slice(0, 6).map(function (name, i) {
                        var li = document.createElement('li');
                        li.id = list.id + '-' + i; li.setAttribute('role', 'option'); li.textContent = name;
                        return li;
                    }));
                    show(names.length > 0);
                }).catch(function () { show(false); });
        }, 300);
    });
    input.addEventListener('keydown', function (e) {
        if (list.hidden) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); mark(at + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); mark(at < 0 ? -1 : at - 1); }
        else if (e.key === 'Enter' && at >= 0) { e.preventDefault(); choose(list.children[at]); }
        else if (e.key === 'Escape') show(false);
    });
    input.addEventListener('blur', function () { asked++; clearTimeout(timer); show(false); });
    list.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep the cursor in the box
    list.addEventListener('click', function (e) { e.preventDefault(); if (e.target.closest('li')) choose(e.target.closest('li')); });
});
</script>
@endsection
