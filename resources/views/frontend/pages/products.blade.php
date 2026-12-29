@extends('frontend.layout.master')
@section('ar_ui', '1')
@section('content')
@php
$arUi = asset('public/frontend/newui');
$arImg = fn ($path) => empty($path) ? $arUi . '/product.svg' : (Str::startsWith($path, ['http://', 'https://']) ? $path : '/' . ltrim($path, '/'));
@endphp
@php $current = $categories->firstWhere('id', $productCategoryId); @endphp
<div class="ar">
    <div class="ar-stick" id="arStick"><section class="ar-banner" aria-label="Offers">
        {{-- Uploaded in Admin > Banner Management (type "Astroshop" or "Website Shop"). The built-in banner shows only when there is none. --}}
        @foreach ($banners as $banner)
        <div class="ar-slide"><img src="{{ $arImg($banner) }}" alt="" @if ($loop->first) fetchpriority="high" @endif onerror="this.dataset.retried ? this.parentNode.remove() : arRetry(this)"></div>
        @endforeach
        <div class="ar-banner-own"><p>Shop Genuine and <u>Energised</u> Products</p><img src="{{ $arUi }}/sage.jpg" alt=""></div>
    </section></div>

    <div class="ar-over">
    <div class="ar-search">
        <form action="{{ route('front.getproducts') }}" method="get" role="search">
            <input type="search" name="s" value="{{ $searchTerm }}" placeholder="Search Products" aria-label="Search products" enterkeyhint="search">
            <button type="submit" class="ar-btn"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>Search</button>
        </form>
    </div>

    <section aria-label="Categories">
        <div class="ar-head2"><h2>Categories</h2><button type="button" id="arAllCats" aria-expanded="false" aria-controls="arCats">See All Categories</button></div>
        <ul class="ar-cats" id="arCats">
            @foreach ($categories as $category)
            <li class="{{ $productCategoryId == $category->id ? 'on' : '' }}">
                <a href="{{ route('front.getproducts', ['productCategoryId' => $category->id]) }}" @if ($productCategoryId == $category->id) aria-current="true" @endif>
                    <span class="ar-thumb"><img src="{{ $arImg($category->categoryImage) }}" onerror="arRetry(this,'{{ $arUi }}/product.svg')" alt="" loading="lazy"></span>{{ $category->name }}
                </a>
            </li>
            @endforeach
        </ul>
    </section>

    <section class="ar-sub" aria-label="Selected category">
        <h2><a href="{{ route('front.getproducts', $productCategoryId ? ['productCategoryId' => $productCategoryId] : ['all' => 1]) }}">{{ $searchTerm !== '' ? 'Results for “' . Str::limit($searchTerm, 40) . '”' : ($current->name ?? 'All Products') }} <svg width="28" height="12" viewBox="0 0 28 12" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M0 6h26M20 1l6 5-6 5"/></svg></a></h2>
        @if ($current)
        <div class="ar-tabs" id="arTabs">
            <a class="{{ $subCategoryId ? '' : 'on' }}" href="{{ route('front.getproducts', array_filter(['productCategoryId' => $productCategoryId])) }}">All</a>
            @foreach ($subCategories as $sub)
            <a class="{{ $subCategoryId == $sub->id ? 'on' : '' }}" href="{{ route('front.getproducts', ['productCategoryId' => $sub->productCategoryId, 'subCategoryId' => $sub->id]) }}">{{ $sub->name }}</a>
            @endforeach
        </div>
        <div class="ar-arrows"><button type="button" data-dir="-1" aria-label="Scroll left">←</button><button type="button" data-dir="1" aria-label="Scroll right">→</button></div>
        @endif
    </section>

    <section class="ar-list" aria-label="Products">
        @if (count($productlist) > 0)
        <div class="ar-grid">
            @foreach ($productlist as $p)
            @php
                $img = $arImg($p->productImage);
                $amount = (float) $p->amount; // each read of "amount" looks up the viewer's country
                $price = ($walletType == 'coin' ? '' : ($currency['value'] ?? '₹') . ' ') . number_format($amount, fmod($amount, 1) ? 2 : 0);
                $rating = $productRatings[$p->id] ?? null;
                $old = \App\Services\ShopProductService::oldPrice($p, $amount, $walletType);
            @endphp
            <article class="ar-pcard">
                <a class="ar-photo" href="{{ route('front.getproductDetails', ['slug' => $p->slug]) }}" tabindex="-1" aria-hidden="true">
                    <img src="{{ $img }}" onerror="arRetry(this,'{{ $arUi }}/product.svg')" alt="" loading="lazy">
                    @if($rating)<span class="ar-rate">{{ $rating }} <b>★</b></span>@endif
                </a>
                <h3><a href="{{ route('front.getproductDetails', ['slug' => $p->slug]) }}">{{ $p->name }}</a></h3>
                <div class="ar-price">
                    <p>@if ($old)<del aria-label="Old price">₹ {{ number_format($old, fmod($old, 1) ? 2 : 0) }}</del> @endif<strong>@if($walletType == 'coin')<img src="{{ asset($coinIcon) }}" alt="Coins" width="16"> @endif{{ $price }}</strong></p>
                    <span class="ar-tag">Energized <svg class="ar-ic" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 3l1.8 5.2L18 10l-5.2 1.8L11 17l-1.8-5.2L4 10l5.2-1.8zM19 15v5M16.500 17.500h5"/></svg></span>
                </div>
                <button type="button" class="ar-btn" data-add="{{ $p->id }}" data-name="{{ $p->name }}" data-price="{{ $price }}" data-img="{{ $img }}">Add To Cart</button>
            </article>
            @endforeach
        </div>
        @if ($productlist->hasPages())
        <nav class="ar-pages" aria-label="Pages">
            @if (!$productlist->onFirstPage())<a href="{{ $productlist->previousPageUrl() }}" rel="prev">← Previous</a>@endif
            @foreach ($productlist->getUrlRange(max(1, $productlist->currentPage() - 2), min($productlist->lastPage(), $productlist->currentPage() + 2)) as $page => $url)
                @if ($page == $productlist->currentPage())<span class="on" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
            @endforeach
            @if ($productlist->hasMorePages())<a href="{{ $productlist->nextPageUrl() }}" rel="next">Next →</a>@endif
        </nav>
        @endif
        @else
        <div class="ar-empty">
            <h2>No products found</h2>
            <p>Try another category or a different search word.</p>
            <a class="ar-btn" href="{{ route('front.getproducts', ['all' => 1]) }}">View All Products</a>
        </div>
        @endif
    </section>
    </div>
</div>
@endsection
