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
$amount = (float) $product->amount;
$price = ($walletType == 'coin' ? '' : ($currency['value'] ?? '₹') . ' ') . number_format($amount, fmod($amount, 1) ? 2 : 0);
$rating = $productRatings[$product->id] ?? null;
// Text written in the admin editor: keep basic formatting only, without any attributes
$rich = fn ($html) => preg_replace('/<(\/?)(\w+)[^>]*>/', '<$1$2>', strip_tags((string) $html, '<p><br><b><strong><i><em><u><ul><ol><li><h2><h3><h4>'));
@endphp
<div class="ar">
    <div class="ar-pwrap">
        <div class="ar-gal">
            <a class="ar-back" href="{{ route('front.getproducts') }}" style="margin-bottom:10px">← Back to shop</a>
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
            <a class="ar-cat" href="{{ route('front.getproducts', ['productCategoryId' => $product->productCategoryId]) }}">{{ $product->productCategory }}</a>
            @if ($rating)<span class="ar-cat">★ {{ $rating }}</span>@endif
            <p class="ar-pprice"><span>@if ($walletType == 'coin')<img src="{{ asset($coinIcon) }}" alt="Coins" width="24"> @endif{{ $price }}</span><span class="ar-energ">Energized ✦</span></p>
            @if ((float) $product->delivery_charge > 0)<p class="ar-belief">+ {{ $walletType == 'coin' ? '' : ($currency['value'] ?? '₹') }} {{ (float) $product->delivery_charge }} delivery charge</p>@endif
            <div class="ar-buy">
                <button type="button" class="ar-btn" data-add="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $price }}" data-img="{{ $main }}">Add to cart</button>
                <a class="ar-btn ar-dark" href="{{ route('front.checkout', ['id' => $product->id]) }}" data-need-login>Buy now</a>
            </div>
            <ul class="ar-trust"><li>Secure payment</li><li>Pay from your wallet</li><li>Home delivery</li></ul>
            <p class="ar-belief">Benefits are based on traditional beliefs and are not guaranteed.</p>
            @if (trim(strip_tags((string) $product->features)) !== '')
            <details class="ar-acc" open><summary>Product overview</summary><div class="ar-rich">{!! nl2br(e(html_entity_decode(strip_tags($product->features), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) !!}</div></details>
            @endif
            @if (trim(strip_tags((string) $product->description)) !== '')
            <details class="ar-acc" open><summary>Product details</summary><div class="ar-rich">{!! $rich($product->description) !!}</div></details>
            @endif
            @foreach ($productfaq as $faqItem)
            <details class="ar-acc"><summary>{{ $faqItem->question }}</summary><div class="ar-rich">{{ $faqItem->answer }}</div></details>
            @endforeach
        </div>
    </div>

    @if (count($reviews) > 0)
    <section class="ar-rev">
        <h2>Ratings and reviews</h2>
        <div class="ar-rlist">
            @foreach ($reviews as $review)
            <article><span class="ar-stars" role="img" aria-label="{{ (int) $review->rating }} out of 5 stars">{{ str_repeat('★', max(0, min(5, (int) $review->rating))) }}</span><p><b>{{ $review->user_name ?: 'Customer' }}</b></p><p>{{ $review->review }}</p></article>
            @endforeach
        </div>
    </section>
    @endif

    @if (count($productlist) > 0)
    <section class="ar-rev">
        <h2>More products</h2>
        <div class="ar-grid">
            @foreach ($productlist as $p)
            @php
                $img = $arImg($p->productImage);
                $amount = (float) $p->amount; // each read of "amount" looks up the viewer's country
                $price = ($walletType == 'coin' ? '' : ($currency['value'] ?? '₹') . ' ') . number_format($amount, fmod($amount, 1) ? 2 : 0);
                $rating = $productRatings[$p->id] ?? null;
            @endphp
            <article class="ar-pcard">
                <a class="ar-photo" href="{{ route('front.getproductDetails', ['slug' => $p->slug]) }}" tabindex="-1" aria-hidden="true">
                    <img src="{{ $img }}" onerror="this.onerror=null;this.src='{{ $arUi }}/product.svg';" alt="" loading="lazy">
                    @if($rating)<span class="ar-rate">{{ $rating }} <b>★</b></span>@endif
                </a>
                <h3><a href="{{ route('front.getproductDetails', ['slug' => $p->slug]) }}">{{ $p->name }}</a></h3>
                <div class="ar-price">
                    <strong>@if($walletType == 'coin')<img src="{{ asset($coinIcon) }}" alt="Coins" width="16"> @endif{{ $price }}</strong>
                    <span class="ar-tag">Energized ✦</span>
                </div>
                <button type="button" class="ar-btn" data-add="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $price }}" data-img="{{ $img }}">Add To Cart</button>
            </article>
            @endforeach
        </div>
    </section>
    @endif
</div>
@endsection
