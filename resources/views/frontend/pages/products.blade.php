@extends('frontend.layout.master')
@section('ar_ui', '1')
@section('content')
@php
$arUi = asset('public/frontend/newui');
$arImg = fn ($path) => empty($path) ? $arUi . '/product.svg' : (Str::startsWith($path, ['http://', 'https://']) ? $path : '/' . ltrim($path, '/'));
@endphp
@php $current = $categories->firstWhere('id', $productCategoryId); @endphp
<div class="ar">
    @if (count($banners) > 0)
    <section class="ar-banner" aria-label="Offers">
        @foreach ($banners as $banner)
        <img src="{{ $arImg($banner) }}" alt="" onerror="this.remove()">
        @endforeach
    </section>
    @endif

    <div class="ar-search">
        <form action="{{ route('front.getproducts') }}" method="get" role="search">
            <input type="search" name="s" value="{{ $searchTerm }}" placeholder="Search Products" aria-label="Search products">
            <button type="submit" class="ar-btn">Search</button>
        </form>
    </div>

    <section aria-label="Categories">
        <div class="ar-head2"><h2>Categories</h2>@if ($productCategoryId || $searchTerm !== '')<a href="{{ route('front.getproducts') }}">See All Products</a>@endif</div>
        <ul class="ar-cats">
            <li class="{{ $productCategoryId ? '' : 'on' }}"><a href="{{ route('front.getproducts') }}"><span class="ar-thumb" aria-hidden="true">✦</span>All</a></li>
            @foreach ($categories as $category)
            <li class="{{ $productCategoryId == $category->id ? 'on' : '' }}">
                <a href="{{ route('front.getproducts', ['productCategoryId' => $category->id]) }}" @if ($productCategoryId == $category->id) aria-current="true" @endif>
                    <span class="ar-thumb"><img src="{{ $arImg($category->categoryImage) }}" onerror="this.onerror=null;this.src='{{ $arUi }}/product.svg';" alt="" loading="lazy"></span>{{ $category->name }}
                </a>
            </li>
            @endforeach
        </ul>
    </section>

    <section class="ar-sub" aria-label="Selected category">
        <h2>{{ $searchTerm !== '' ? 'Results for “' . Str::limit($searchTerm, 40) . '”' : ($current->name ?? 'All Products') }} →</h2>
        @if (count($subCategories) > 0)
        <div class="ar-tabs">
            <a class="{{ $subCategoryId ? '' : 'on' }}" href="{{ route('front.getproducts', ['productCategoryId' => $productCategoryId]) }}">All</a>
            @foreach ($subCategories as $sub)
            <a class="{{ $subCategoryId == $sub->id ? 'on' : '' }}" href="{{ route('front.getproducts', ['productCategoryId' => $productCategoryId, 'subCategoryId' => $sub->id]) }}">{{ $sub->name }}</a>
            @endforeach
        </div>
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
            <a class="ar-btn" href="{{ route('front.getproducts') }}">View All Products</a>
        </div>
        @endif
    </section>
</div>
@endsection
