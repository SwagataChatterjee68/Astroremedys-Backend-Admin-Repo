@extends('../layout/' . $layout)

@section('subhead')
    <title>Best Selling Products</title>
@endsection

@section('subcontent')
    <div class="loader"></div>

    @if (session('success'))
        <div class="alert alert-success show mb-2 mt-5" style="color: green; margin-top: 20px;">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger show mb-2 mt-5" style="color: red; margin-top: 20px;">
            {{ session('error') }}
        </div>
    @endif

    <h2 class="intro-y text-lg font-medium mt-10 d-inline">Best Selling Products</h2>
    <a href="{{ route('products') }}" class="mt-10 d-inline btn btn-outline-secondary shadow-md mr-2 addbtn">Back to Products</a>

    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 lg:col-span-7">
            <div class="box p-5">
                <div class="flex items-center mb-4">
                    <h3 class="font-medium text-base">Available Products</h3>
                </div>
                <form action="{{ route('best-selling-products') }}" method="POST" class="mb-4">
                    @csrf
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="w-56 relative text-slate-500">
                            <input onkeypress="return validateJavascript(event);" value="{{ $searchString }}" type="text"
                                class="form-control w-56 box pr-10" placeholder="Search product..." id="searchString"
                                name="searchString">
                        </div>
                        <select class="form-control w-48" name="productCategoryId">
                            <option value="">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" {{ (string) $productCategoryId === (string) $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        <button class="btn btn-primary shadow-md">Search</button>
                        @if ($searchString || $productCategoryId)
                            <a href="{{ route('best-selling-products') }}" class="btn btn-outline-secondary">Clear</a>
                        @endif
                    </div>
                </form>

                <form action="{{ route('addBestSellingProducts') }}" method="POST">
                    @csrf
                    @if ($totalRecords > 0)
                        <div class="flex items-center justify-between mb-3">
                            <label class="form-check-label flex items-center">
                                <input type="checkbox" class="form-check-input" id="selectAllAvailable">
                                <span class="ml-2">Select all on this page</span>
                            </label>
                            <button type="submit" class="btn btn-primary">Mark as Best Selling</button>
                        </div>
                        <div class="overflow-auto" style="max-height: 620px;">
                            @foreach ($availableProducts as $product)
                                <label class="flex items-start p-3 mb-2 border rounded cursor-pointer hover:bg-slate-50">
                                    <input type="checkbox" class="form-check-input mt-2 available-product" name="product_ids[]" value="{{ $product->id }}">
                                    <img alt="Product image" class="w-16 h-16 rounded object-cover ml-3"
                                        src="{{ Str::startsWith($product->productImage, ['http://', 'https://']) ? $product->productImage : '/' . $product->productImage }}"
                                        onerror="this.onerror=null;this.src='/build/assets/images/product.png';" />
                                    <div class="ml-3">
                                        <div class="font-medium">{{ $product->name }}</div>
                                        <div class="text-slate-500 text-xs mt-1">{{ $product->productCategory }}</div>
                                        @if (!$product->isActive)
                                            <div class="text-danger text-xs mt-1">Inactive</div>
                                        @endif
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-slate-500 py-10">No products found to mark as best selling.</div>
                    @endif
                </form>

                @if ($totalRecords > 0)
                    <div class="d-inline text-slate-500 pagecount mt-3">Showing {{ $start }} to {{ $end }} of
                        {{ $totalRecords }} entries</div>
                    <div class="d-inline addbtn intro-y col-span-12">
                        <nav class="w-full sm:w-auto sm:mr-auto">
                            <ul class="pagination">
                                <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                                    <a class="page-link"
                                        href="{{ route('best-selling-products', ['page' => $page - 1, 'searchString' => $searchString, 'productCategoryId' => $productCategoryId]) }}">
                                        <i class="w-4 h-4" data-lucide="chevron-left"></i>
                                    </a>
                                </li>
                                @for ($i = 0; $i < $totalPages; $i++)
                                    <li class="page-item {{ $page == $i + 1 ? 'active' : '' }}">
                                        <a class="page-link"
                                            href="{{ route('best-selling-products', ['page' => $i + 1, 'searchString' => $searchString, 'productCategoryId' => $productCategoryId]) }}">{{ $i + 1 }}</a>
                                    </li>
                                @endfor
                                <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                                    <a class="page-link"
                                        href="{{ route('best-selling-products', ['page' => $page + 1, 'searchString' => $searchString, 'productCategoryId' => $productCategoryId]) }}">
                                        <i class="w-4 h-4" data-lucide="chevron-right"></i>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                @endif
            </div>
        </div>

        <div class="intro-y col-span-12 lg:col-span-5">
            <div class="box p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-medium text-base">Current Best Selling</h3>
                    <span class="text-slate-500 text-sm">{{ count($bestSellingProducts) }} selected</span>
                </div>
                @if (count($bestSellingProducts) > 0)
                    <div class="overflow-auto" style="max-height: 720px;">
                        @foreach ($bestSellingProducts as $product)
                            <div class="flex items-start p-3 mb-2 border rounded">
                                <img alt="Product image" class="w-16 h-16 rounded object-cover"
                                    src="{{ Str::startsWith($product->productImage, ['http://', 'https://']) ? $product->productImage : '/' . $product->productImage }}"
                                    onerror="this.onerror=null;this.src='/build/assets/images/product.png';" />
                                <div class="ml-3 mr-auto">
                                    <div class="font-medium">{{ $product->name }}</div>
                                    <div class="text-slate-500 text-xs mt-1">{{ $product->productCategory }}</div>
                                    @if (!$product->isActive)
                                        <div class="text-danger text-xs mt-1">Inactive</div>
                                    @endif
                                </div>
                                <form action="{{ route('removeBestSellingProduct') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center text-slate-500 py-10">No best selling products yet.</div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        function validateJavascript(event) {
            var regex = new RegExp("^[<>]");
            var key = String.fromCharCode(event.charCode ? event.which : event.charCode);
            if (regex.test(key)) {
                event.preventDefault();
                return false;
            }
        }

        document.getElementById('selectAllAvailable')?.addEventListener('change', function() {
            document.querySelectorAll('.available-product').forEach(function(checkbox) {
                checkbox.checked = this.checked;
            }.bind(this));
        });
    </script>
    <script>
        $(window).on('load', function() {
            $('.loader').hide();
        })
    </script>
@endsection
