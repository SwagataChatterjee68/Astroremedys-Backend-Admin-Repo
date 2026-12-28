@extends('frontend.layout.master')
@section('ar_ui', '1')
@section('content')
@php
$arUi = asset('public/frontend/newui');
$arImg = fn ($path) => empty($path) ? $arUi . '/product.svg' : (Str::startsWith($path, ['http://', 'https://']) ? $path : '/' . ltrim($path, '/'));
@endphp
@php
$product = $getproductdetails;
$photos = collect([$product->productImage])->merge(collect(is_array($product->other_images) ? $product->other_images : (json_decode((string) $product->other_images, true) ?: []))
    ->filter(fn ($i) => !is_array($i) || ($i['type'] ?? 'image') === 'image')
    ->map(fn ($i) => is_array($i) ? ($i['url'] ?? $i['path'] ?? null) : $i))->filter()->unique()->map($arImg)->values();
$main = $photos->first() ?: $arUi . '/product.svg';
$money = fn ($n) => number_format($n, fmod($n, 1) ? 2 : 0);
$sign = $walletType == 'coin' ? '' : ($currency['value'] ?? '₹') . ' ';
$amount = (float) $product->amount;
$price = $sign . $money($amount);
$old = \App\Services\ShopProductService::oldPrice($product, $amount, $walletType);
$rating = $productRatings[$product->id] ?? null;
$reviewTotal = array_sum($reviewCounts);
$stars = fn ($n) => str_repeat('★', max(0, min(5, (int) round($n)))) . str_repeat('☆', 5 - max(0, min(5, (int) round($n))));
$delivery = (float) $product->delivery_charge;
$lead = \App\Services\ShopProductService::lead($product->description);
// All of these are read from the product's own description. A part that is not written there is not shown.
$benefits = \App\Services\ShopProductService::benefits($product->description);
$details = array_filter([
    'Who is it for?' => \App\Services\ShopProductService::whoIsItFor($product->description),
    'How to use' => \App\Services\ShopProductService::howToUse($product->description),
    'Care' => \App\Services\ShopProductService::care($product->description),
]);
// Text written in the admin editor: keep basic formatting only, without any attributes
$rich = fn ($html) => preg_replace('/<(\/?)(\w+)[^>]*>/', '<$1$2>', strip_tags((string) $html, '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4>'));
$refundPage = $footerPages->first(fn ($p) => $p->type && stripos((string) $p->title, 'refund') !== false);
// Admin panel, setting "Whatsapp": a link that contains the shop's number, such as https://wa.me/91XXXXXXXXXX
$waNumber = preg_match('~(?:wa\.me/|phone=)\+?(\d{10,15})~', (string) systemflag('Whatsapp'), $m) ? $m[1] : null;
@endphp
<div class="ar">
    <div class="ar-backbar"><a href="{{ route('front.getproducts', ['productCategoryId' => $product->productCategoryId]) }}">← Back to shop</a></div>
    <div class="ar-pwrap">
        <div class="ar-gal">
            <div class="ar-main"><img id="arMain" src="{{ $main }}" onerror="this.onerror=null;this.src='{{ $arUi }}/product.svg';" alt="{{ $product->name }}"></div>
            @if (count($photos) > 1)
            <div class="ar-thumbs">
                @foreach ($photos as $photo)
                <button type="button" aria-label="Photo {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><img src="{{ $photo }}" alt="" onerror="this.closest('button').remove()"></button>
                @endforeach
            </div>
            @endif
        </div>
        <div>
            <h1 class="ar-ptitle">{{ $product->name }}</h1>
            <div class="ar-rrow">
                @if ($reviewTotal > 0)
                <p class="ar-meta"><b>★</b> {{ $rating }}</p>
                <a class="ar-reviews" href="#arReviews"><span class="ar-faces" aria-hidden="true">@foreach ($reviews->take(3) as $review)<i>{{ mb_strtoupper(mb_substr(trim((string) $review->user_name) ?: 'C', 0, 1)) }}</i>@endforeach</span><span>{{ $reviewTotal }} <u>{{ $reviewTotal === 1 ? 'Review' : 'Reviews' }}</u></span></a>
                @else
                <p class="ar-meta"><b>★</b> New</p>
                <a class="ar-reviews" href="#arReviews"><span>0 <u>Reviews</u></span></a>
                @endif
            </div>
            <p class="ar-pprice"><span>@if ($walletType == 'coin')<img src="{{ asset($coinIcon) }}" alt="Coins" width="24"> @endif{{ $price }}</span>@if ($old)<del aria-label="Old price">₹ {{ $money($old) }}</del>@if (round((1 - $amount / $old) * 100) >= 1)<em>{{ round((1 - $amount / $old) * 100) }}% OFF</em>@endif @endif<span class="ar-energ">Energized <svg class="ar-ic" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 3l1.8 5.2L18 10l-5.2 1.8L11 17l-1.8-5.2L4 10l5.2-1.8zM19 15v5M16.500 17.500h5"/></svg></span></p>
            @if ($benefits)
            <ul class="ar-chips" id="arChips" aria-label="Traditionally believed benefits">
                @php $chipIcons = [
                    '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.500 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
                    '<path d="M11 3l1.8 5.2L18 10l-5.2 1.8L11 17l-1.8-5.2L4 10l5.2-1.8zM19 15v5M16.500 17.500h5"/>',
                    '<path d="M20 14.500A8.500 8.500 0 1 1 9.500 4a7 7 0 0 0 10.500 10.500z"/>',
                    '<path d="M12 20s-8-4.700-8-10.500A4.500 4.500 0 0 1 12 7a4.500 4.500 0 0 1 8 2.500C20 15.300 12 20 12 20z"/>',
                    '<circle cx="12" cy="9" r="6"/><path d="M8.500 14L7 22l5-3 5 3-1.500-8"/>',
                ]; @endphp
                @foreach ($benefits as $benefit)
                <li class="{{ $loop->first ? 'on' : '' }}"><svg class="ar-ic" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $chipIcons[$loop->index % 5] !!}</svg>{{ $benefit }}</li>
                @endforeach
            </ul>
            @endif
            @if ($lead !== '')<p class="ar-lead">{{ $lead }}</p>@endif
            <div class="ar-buy" id="arBuy">
                @if ($canChooseQuantity)<div class="ar-step"><button type="button" data-q="-1" aria-label="Decrease quantity">−</button><span data-qty aria-live="polite">1</span><button type="button" data-q="1" aria-label="Increase quantity">+</button></div>@endif
                <button type="button" class="ar-btn" data-add="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $price }}" data-img="{{ $main }}" data-with-qty>Add to cart</button>
                <a class="ar-btn ar-dark" href="{{ route('front.checkout', ['id' => $product->id]) }}" data-need-login data-buy>Buy now</a>
            </div>
            @if ($waNumber)
            <a class="ar-wa" href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Hi, could you send me photos of ' . $product->name . '?') }}" target="_blank" rel="noopener"><svg class="ar-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21l1.6-4.6A9 9 0 1 1 8 19.6z"/><circle cx="9" cy="12" r=".6"/><circle cx="12.5" cy="12" r=".6"/><circle cx="16" cy="12" r=".6"/></svg>Ask for photos on WhatsApp</a>
            @endif
            <ul class="ar-trust">
                <li><svg class="ar-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg><span>Secure payment</span></li>
                <li><svg class="ar-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 6h12v11H2zM14 10h4l4 4v3h-8"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg><span>{{ $delivery > 0 ? 'Delivery ' . $sign . $money($delivery) : 'Free delivery' }}</span></li>
                <li><svg class="ar-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01M18 12h.01"/></svg><span>Pay from wallet</span></li>
                <li><svg class="ar-ic" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 11h16v10H4zM3 7h18v4H3zM12 7v14M12 7C9 7 7 6 7 4.500S10 2 12 7c2-5 5-4 5-2.500S15 7 12 7"/></svg><span>Carefully packed</span></li>
            </ul>
            <p class="ar-belief">Benefits are based on traditional beliefs and are not guaranteed.</p>
            @if (trim(strip_tags((string) $product->features . $product->description)) !== '')
            <details class="ar-acc" open><summary>Product details</summary>
                <div class="ar-rich" data-long>
                    @if (trim(strip_tags((string) $product->features)) !== ''){!! nl2br(e(html_entity_decode(strip_tags($product->features), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) !!}@endif
                    {!! $rich($product->description) !!}
                </div>
            </details>
            @endif
            @foreach ($details as $title => $lines)
            <details class="ar-acc"><summary>{{ $title }}</summary><div class="ar-rich">@foreach ($lines as $line)<p>{{ $line }}</p>@endforeach</div></details>
            @endforeach
            <details class="ar-acc"><summary>Delivery and returns</summary><div class="ar-rich">{{ $delivery > 0 ? 'Delivery charge: ' . $sign . $money($delivery) . '.' : 'Free delivery.' }} You can cancel from My Orders before the order is packed.@if ($refundPage) See our <a href="{{ url($refundPage->type) }}" style="text-decoration:underline">{{ $refundPage->title }}</a>.@endif</div></details>
            @foreach ($productfaq as $faqItem)
            <details class="ar-acc"><summary>{{ $faqItem->question }}</summary><div class="ar-rich">{{ $faqItem->answer }}</div></details>
            @endforeach
        </div>
    </div>

    <section class="ar-rev" id="arReviews">
        <h2>Ratings and reviews</h2>
        <div class="ar-score">
            <div><b>{{ $reviewTotal > 0 ? number_format($rating, 1) : '0.0' }}</b><div class="ar-stars" aria-hidden="true">{{ $stars($rating ?? 0) }}</div>{{ $reviewTotal > 0 ? $reviewTotal . ($reviewTotal === 1 ? ' review' : ' reviews') : 'No reviews yet' }}</div>
            <div>
                @foreach ([5, 4, 3, 2, 1] as $n)
                <div class="ar-bar"><span>{{ $n }} ★</span><i style="--w:{{ $reviewTotal > 0 ? round(($reviewCounts[$n] ?? 0) / $reviewTotal * 100) : 0 }}%"></i><span>{{ $reviewCounts[$n] ?? 0 }}</span></div>
                @endforeach
            </div>
        </div>
        @if (count($reviews) > 0)
        <h3>What buyers say</h3>
        <div class="ar-rlist">
            @foreach ($reviews as $review)
            <article><div class="ar-stars" role="img" aria-label="{{ (int) $review->rating }} out of 5 stars">{{ $stars($review->rating) }}</div><p><b>{{ $review->user_name ?: 'Customer' }}</b></p><p>{{ $review->review }}</p></article>
            @endforeach
        </div>
        @endif
    </section>

    @if (count($productlist) > 0)
    <section class="ar-rev ar-related">
        <h2>Related products</h2>
        <div class="ar-rgrid">
            @foreach ($productlist as $p)
            @php
                $img = $arImg($p->productImage);
                $pAmount = (float) $p->amount; // each read of "amount" looks up the viewer's country
                $pPrice = $sign . $money($pAmount);
            @endphp
            <article>
                <a href="{{ route('front.getproductDetails', ['slug' => $p->slug]) }}" tabindex="-1" aria-hidden="true"><img src="{{ $img }}" onerror="this.onerror=null;this.src='{{ $arUi }}/product.svg';" alt="" loading="lazy"></a>
                <a href="{{ route('front.getproductDetails', ['slug' => $p->slug]) }}">{{ $p->name }}</a>
                <strong>@if($walletType == 'coin')<img src="{{ asset($coinIcon) }}" alt="Coins" width="16"> @endif{{ $pPrice }}</strong>
                <button type="button" class="ar-btn" data-add="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $pPrice }}" data-img="{{ $img }}">Add to cart</button>
            </article>
            @endforeach
        </div>
    </section>
    @endif
</div>
<div class="ar-strip" id="arStrip">
    <img src="{{ $main }}" alt="" onerror="this.remove()"><div class="ar-sinfo"><p>{{ $product->name }}</p><strong>{{ $price }}</strong></div>
    @if ($canChooseQuantity)<div class="ar-step"><button type="button" data-q="-1" aria-label="Decrease quantity">−</button><span data-qty aria-live="polite">1</span><button type="button" data-q="1" aria-label="Increase quantity">+</button></div>@endif
    <button type="button" class="ar-btn" data-add="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $price }}" data-img="{{ $main }}" data-with-qty>Add to cart</button>
    <a class="ar-btn ar-dark" href="{{ route('front.checkout', ['id' => $product->id]) }}" data-need-login data-buy>Buy now</a>
</div>
@endsection
