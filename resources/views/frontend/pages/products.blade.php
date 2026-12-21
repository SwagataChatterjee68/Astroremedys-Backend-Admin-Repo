@extends('frontend.layout.master')
@section('content')

<style>
  /* Modern Products Page System */
  .products-wrapper {
    background-color: var(--theme-base, #fff8f5) !important;
    min-height: 85vh;
    padding-bottom: 70px;
  }

  .astroway-breadcrumb {
    background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
    padding: 12px 0 !important;
    box-shadow: 0 4px 12px rgba(230, 81, 0, 0.15);
  }

  .astroway-breadcrumb .breadcrumbtext {
    font-weight: 700;
    font-size: 15px;
  }

  /* Hero Section */
  .products-hero {
    background: #ffffff;
    border-radius: 24px;
    padding: 36px 28px;
    box-shadow: 0 10px 30px rgba(230, 81, 0, 0.05);
    border: 1px solid #ffe0cc;
    margin-top: 24px;
    margin-bottom: 28px;
    position: relative;
    overflow: visible !important;
  }

  .products-hero::before {
    content: '';
    position: absolute;
    top: -60px;
    right: -60px;
    width: 180px;
    height: 180px;
    background: radial-gradient(circle, rgba(255, 107, 0, 0.08) 0%, rgba(255, 255, 255, 0) 70%);
    border-radius: 50%;
    pointer-events: none;
  }

  .celestial-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #fff2eb;
    color: #e65100;
    font-size: 13px;
    font-weight: 700;
    padding: 6px 16px;
    border-radius: 30px;
    border: 1px solid #ffe0cc;
    margin-bottom: 14px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }

  .products-hero h1 {
    font-size: 2.2rem;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 8px;
    letter-spacing: -0.5px;
  }

  .products-hero p {
    font-size: 0.98rem;
    color: #475569;
    line-height: 1.6;
    max-width: 760px;
    margin: 0 auto 20px auto;
  }

  /* Custom Filter Dropdown */
  .category-filter-wrapper {
    max-width: 340px;
    margin: 0 auto;
    position: relative;
    z-index: 100;
  }

  .custom-select-trigger {
    background: #ffffff !important;
    border: 2px solid #ffe0cc !important;
    border-radius: 30px !important;
    padding: 10px 22px !important;
    font-size: 14px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    box-shadow: 0 4px 12px rgba(230, 81, 0, 0.06) !important;
    transition: all 0.3s ease !important;
    cursor: pointer;
  }

  .custom-select-trigger:hover {
    border-color: #ff6b00 !important;
    box-shadow: 0 6px 16px rgba(255, 107, 0, 0.15) !important;
  }

  .custom-options {
    background: #ffffff !important;
    border-radius: 20px !important;
    border: 1px solid #ffe0cc !important;
    box-shadow: 0 12px 36px rgba(0, 0, 0, 0.15) !important;
    max-height: 280px;
    overflow-y: auto;
    top: 100%;
    margin-top: 8px;
    z-index: 9999 !important;
  }

  .custom-option {
    padding: 12px 20px !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    color: #334155 !important;
    transition: all 0.2s ease !important;
    cursor: pointer;
    text-align: left;
  }

  .custom-option:hover {
    background-color: #fff2eb !important;
    color: #ff6b00 !important;
  }

  .custom-option.selected {
    background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
    color: #000000 !important;
    font-weight: 700 !important;
  }

  /* Modern Product Grid */
  .products-grid {
    display: grid !important;
    grid-template-columns: repeat(4, 1fr) !important;
    gap: 24px !important;
    padding: 0 !important;
  }

  @media (max-width: 1199.98px) {
    .products-grid {
      grid-template-columns: repeat(3, 1fr) !important;
      gap: 20px !important;
    }
  }

  @media (max-width: 767.98px) {
    .products-grid {
      grid-template-columns: repeat(2, 1fr) !important;
      gap: 16px !important;
    }
  }

  @media (max-width: 480px) {
    .products-grid {
      grid-template-columns: 1fr !important;
      gap: 16px !important;
    }
  }

  /* Product Card Architecture */
  .product-card {
    background: #FFFDF0 !important;
    border-radius: 20px !important;
    border: 1px solid #F7E580 !important;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05) !important;
    transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1) !important;
    display: flex !important;
    flex-direction: column !important;
    height: 100% !important;
    position: relative !important;
    overflow: hidden !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  .product-card:hover {
    transform: translateY(-6px) !important;
    box-shadow: 0 16px 36px rgba(251, 192, 45, 0.2) !important;
    border-color: #FBC02D !important;
  }

  .product-image-wrapper {
    width: 100%;
    height: 220px;
    background-color: #FFFDE6;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-top-left-radius: 20px;
    border-top-right-radius: 20px;
  }

  .product-image {
    object-fit: contain;
    width: 100%;
    height: 100%;
    padding: 16px;
    transition: transform 0.4s ease !important;
  }

  .product-card:hover .product-image {
    transform: scale(1.08) !important;
  }

  .hover-overlay {
    background: rgba(15, 23, 42, 0.25);
    opacity: 0;
    transition: opacity 0.3s ease;
  }

  .product-card:hover .hover-overlay {
    opacity: 1;
  }

  .view-btn {
    transform: translateY(15px);
    transition: all 0.3s ease;
    opacity: 0;
    background: #ffffff !important;
    color: #0f172a !important;
    font-weight: 700 !important;
    font-size: 13px !important;
    border-radius: 25px !important;
    padding: 8px 20px !important;
    box-shadow: 0 4px 14px rgba(0,0,0,0.15) !important;
    border: none !important;
  }

  .product-card:hover .view-btn {
    transform: translateY(0);
    opacity: 1;
  }

  .product-content-body {
    padding: 18px !important;
    display: flex !important;
    flex-direction: column !important;
    flex-grow: 1 !important;
    justify-content: space-between !important;
  }

  .product-title {
    font-size: 15px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    line-height: 1.4 !important;
    margin-bottom: 14px !important;
    min-height: 42px;
    text-align: left;
  }

  .product-footer-row {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding-top: 12px !important;
    border-top: 1px dashed #F7E580 !important;
    margin-top: auto !important;
  }

  .product-price {
    font-size: 17px !important;
    font-weight: 800 !important;
    color: #d78b00 !important;
    display: flex;
    align-items: center;
    gap: 4px;
  }

  .btn-buy-now {
    background: linear-gradient(90deg, #FBC02D 0%, #FFA000 100%) !important;
    color: #000000 !important;
    border: none !important;
    border-radius: 25px !important;
    padding: 8px 18px !important;
    font-weight: 700 !important;
    font-size: 13px !important;
    box-shadow: 0 4px 14px rgba(251, 192, 45, 0.35) !important;
    transition: all 0.25s ease !important;
    text-decoration: none !important;
    white-space: nowrap !important;
  }

  .btn-buy-now *,
  .btn-buy-now i {
    color: #000000 !important;
    font-weight: 700 !important;
  }

  .btn-buy-now:hover {
    transform: translateY(-2px) !important;
    background: linear-gradient(90deg, #FFA000 0%, #FBC02D 100%) !important;
    box-shadow: 0 8px 20px rgba(255, 160, 0, 0.45) !important;
    color: #000000 !important;
  }

  /* Empty State Card */
  .empty-products-card {
    background: #ffffff;
    border-radius: 24px;
    border: 1px solid #ffe0cc;
    box-shadow: 0 10px 30px rgba(230, 81, 0, 0.06);
    padding: 50px 30px;
    text-align: center;
    max-width: 580px;
    margin: 40px auto;
  }

  .empty-icon-circle {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: #fff2eb;
    color: #ff6b00;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    margin: 0 auto 20px auto;
    box-shadow: 0 6px 18px rgba(230, 81, 0, 0.15);
  }

  /* Pagination Styling Fix */
  .pagination {
    display: flex !important;
    gap: 6px !important;
    align-items: center !important;
    justify-content: center !important;
    flex-wrap: wrap !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  .pagination .page-item {
    margin: 0 !important;
    list-style: none !important;
  }

  .pagination .page-item .page-link {
    border-radius: 25px !important;
    min-width: 40px !important;
    height: 40px !important;
    padding: 8px 16px !important;
    color: #334155 !important;
    border: 1px solid #ffe0cc !important;
    background: #ffffff !important;
    font-weight: 700 !important;
    font-size: 14px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    white-space: nowrap !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03) !important;
    transition: all 0.25s ease !important;
    text-decoration: none !important;
    line-height: 1 !important;
  }

  .pagination .page-item:hover .page-link {
    background: #fff2eb !important;
    color: #ff6b00 !important;
    border-color: #ff6b00 !important;
    transform: translateY(-1px) !important;
  }

  .pagination .page-item.active .page-link {
    background: linear-gradient(90deg, #ff6b00 0%, #e65100 100%) !important;
    color: #ffffff !important;
    border-color: #e65100 !important;
    box-shadow: 0 4px 12px rgba(230, 81, 0, 0.3) !important;
  }

  .pagination .page-item.disabled .page-link {
    background: #f8fafc !important;
    color: #cbd5e1 !important;
    border-color: #e2e8f0 !important;
    box-shadow: none !important;
    cursor: not-allowed !important;
    transform: none !important;
  }

  .rotate-180 {
    transform: rotate(180deg);
  }
</style>

<div class="pt-1 pb-1 bg-red d-none d-md-block astroway-breadcrumb">
  <div class="container" style="max-width: 1280px;">
    <div class="row afterLoginDisplay">
      <div class="col-md-12 d-flex align-items-center">
        <span style="text-transform: capitalize; ">
          <span class="text-white breadcrumbs">
            <a href="{{route('front.home')}}" style="color:white;text-decoration:none">
              <i class="fa fa-home font-18"></i>
            </a>
            <i class="fa fa-chevron-right"></i> Products
          </span>
        </span>
      </div>
    </div>
  </div>
</div>

<div class="products-wrapper">
  <div class="container" style="max-width: 1280px;">
    <!-- Hero Header -->
    <div class="products-hero text-center">
      <div class="celestial-badge">
        <i class="fa-solid fa-gem text-warning"></i> Sacred Remedies & Products
      </div>

      <h1>Astro Remedies & Products</h1>

      <p>Discover authentic spiritual products and sacred remedies to bring peace, positivity, and prosperity into your life.</p>

      <!-- Category Filter Dropdown -->
      <div class="category-filter-wrapper" id="filterproductCategory">
        <div class="custom-select-wrapper w-100 position-relative">
          <div class="custom-select-trigger d-flex justify-content-between align-items-center" onclick="toggleCustomSelect()">
            <span id="selectedCategoryText">
              {{ $productCategoryId == '0' ? 'All Categories' : collect($getproductCategory['recordList'])->firstWhere('id', $productCategoryId)['name'] ?? 'Select Category' }}
            </span>
            <i class="fa fa-chevron-down text-orange transition-transform" id="selectArrow"></i>
          </div>

          <div class="custom-options position-absolute w-100 d-none" id="customOptions">
            <div class="custom-option {{ $productCategoryId == '0' ? 'selected' : '' }}" onclick="selectCategory('0', 'All Categories')">
              All Categories
            </div>
            @foreach ($getproductCategory['recordList'] as $category)
            <div class="custom-option {{ $productCategoryId == $category['id'] ? 'selected' : '' }}"
              onclick="selectCategory('{{ $category['id'] }}', '{{ $category['name'] }}')">
              {{ $category['name'] }}
            </div>
            @endforeach
          </div>

          <input type="hidden" name="productCategoryId" id="psychicCategories" value="{{ $productCategoryId }}">
        </div>
      </div>
    </div>

    <!-- Products Grid -->
    @if (count($productlist) > 0)
    <div class="products-grid">
      @foreach ($productlist as $key => $products)
      <div class="product-card">
        <a href="{{ route('front.getproductDetails', ['slug' => $products->slug]) }}" class="text-decoration-none position-relative">
          <div class="product-image-wrapper">
            <img
              class="product-image"
              src="{{ Str::startsWith($products->productImage, ['http://','https://']) ? $products->productImage : '/' . $products->productImage }}"
              onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
              alt="{{ $products->name }}" />
            <div class="hover-overlay position-absolute w-100 h-100 d-flex align-items-center justify-content-center">
              <span class="btn view-btn">View Details</span>
            </div>
          </div>
        </a>

        <div class="product-content-body">
          <a href="{{ route('front.getproductDetails', ['slug' => $products->slug]) }}" class="text-decoration-none">
            <h5 class="product-title">{{ Str::limit($products->name, 45) }}</h5>
          </a>

          <div class="product-footer-row">
            <span class="product-price">
              @if($walletType == 'coin')
              <img src="{{ asset($coinIcon) }}" alt="Wallet Icon" width="18" style="vertical-align: text-bottom;">
              @else
              {{ $currency['value'] }}
              @endif
              {{ $products->amount }}
            </span>

            <a href="{{ route('front.getproductDetails', ['slug' => $products->slug]) }}" class="btn-buy-now">
              Buy Now
            </a>
          </div>
        </div>
      </div>
      @endforeach
    </div>

    <!-- Pagination Controls -->
    <div class="d-flex justify-content-center pt-5 pb-3">
      {{ $productlist->appends(request()->query())->links() }}
    </div>

    @else
    <!-- Empty State -->
    <div class="empty-products-card">
      <div class="empty-icon-circle">
        <i class="fa-solid fa-gem"></i>
      </div>
      <h3>No Products Found</h3>
      <p>There are currently no products available under the selected category. Please pick another category or view all products.</p>
      <button onclick="selectCategory('0', 'All Categories')" class="btn btn-buy-now px-4 py-2">
        <i class="fa-solid fa-rotate-right mr-1"></i> View All Products
      </button>
    </div>
    @endif
  </div>
</div>
@endsection

@section('scripts')
<script>
  function toggleCustomSelect() {
    const options = document.getElementById('customOptions');
    const arrow = document.getElementById('selectArrow');
    options.classList.toggle('d-none');
    arrow.classList.toggle('rotate-180');
  }

  function selectCategory(id, name) {
    document.getElementById('selectedCategoryText').innerText = name;
    document.getElementById('psychicCategories').value = id;

    document.querySelectorAll('.custom-option').forEach(opt => opt.classList.remove('selected'));
    if (event && event.target && event.target.classList) {
      event.target.classList.add('selected');
    }

    toggleCustomSelect();
    onFilterProductCategoryList();
  }

  document.addEventListener('click', function(e) {
    const wrapper = document.querySelector('.custom-select-wrapper');
    if (wrapper && !wrapper.contains(e.target)) {
      const options = document.getElementById('customOptions');
      const arrow = document.getElementById('selectArrow');
      if (options) options.classList.add('d-none');
      if (arrow) arrow.classList.remove('rotate-180');
    }
  });

  function onFilterProductCategoryList() {
    var productCategoryId = $('#psychicCategories').val();
    var url = new URL(window.location.href);
    url.searchParams.set('productCategoryId', productCategoryId);
    window.location.href = url.toString();
  }
</script>
@endsection