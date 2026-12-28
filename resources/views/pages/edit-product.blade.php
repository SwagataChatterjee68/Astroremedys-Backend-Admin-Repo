@extends('../layout/' . $layout)

@section('subhead')
    <title>Edit Product</title>
@endsection

@section('subcontent')
    <div class="grid grid-cols-11 gap-x-6 mt-5 pb-20">
        <div class="intro-y col-span-12 2xl:col-span-12">
            <div class="intro-y box">
                <div
                    class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60 dark:border-darkmode-400">
                    <h2 class="font-medium text-base mr-auto">Edit Product</h2>
                </div>
                <form action="{{ route('editProductApi') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div id="input" class="p-5">
                        <div class="preview">
                            <!-- Name, Category, Subcategory Fields (each occupying col-span-4) -->
                            <div class="sm:grid grid-cols-12 gap-2">
                                <div class="col-span-4">
                                    <input type="hidden" name="field_id" id="field_id" class="form-control"
                                        value="{{ $product['id'] }}">
                                    <label for="name" class="form-label">Name</label>
                                    <input id="name" name="name" type="text" class="form-control"
                                        placeholder="Name" value="{{ $product['name'] }}" required
                                        onkeypress="return Validate(event);">
                                </div>
                                <div class="col-span-4">
                                    <label for="productCategoryId" class="form-label">Product Category</label>
                                    <select class="form-control" id="productCategoryId" name="productCategoryId" onchange="filterSubCategories()">
                                        <option disabled selected value="">--Select Category--</option>
                                        @foreach ($result as $category)
                                            <option value="{{ $category['id'] }}"
                                                {{ $product->productCategoryId == $category['id'] ? 'selected' : '' }}>
                                                {{ $category['name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-span-4">
                                    <label for="productSubCategoryId" class="form-label">Product Subcategory (Optional)</label>
                                    <select class="form-control" id="productSubCategoryId" name="productSubCategoryId">
                                        <option value="">--Select Subcategory--</option>
                                        @foreach ($subCategories as $subCategory)
                                            <option value="{{ $subCategory['id'] }}" data-category="{{ $subCategory['productCategoryId'] }}" style="{{ $product->productCategoryId == $subCategory['productCategoryId'] ? 'display:block;' : 'display:none;' }}" {{ $product->productSubCategoryId == $subCategory['id'] ? 'selected' : '' }}>
                                                {{ $subCategory['name'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Product Category and USD Amount Fields (each occupying col-span-6) -->
                            <div class="sm:grid grid-cols-12 gap-2 mt-3">

                                <div class="col-span-6">
                                    <label for="amount" class="form-label">Amount (INR)</label>
                                    <input type="text" id="amount" name="amount" class="form-control"
                                        placeholder="Amount" value="{{ $product['amount'] }}" required
                                        onkeydown="numbersOnly(event)">
                                </div>

                                <div class="col-span-6">
                                    <label for="delivery_charge" class="form-label">Delivery Charge</label>
                                    <input type="text" id="delivery_charge" name="delivery_charge" class="form-control"
                                        placeholder="Delivery Charge" value="{{ $product['delivery_charge'] ?? 0 }}"
                                        onkeydown="numbersOnly(event)">
                                    <input type="hidden" id="usd_amount" name="usd_amount" value="{{ $product['usd_amount'] ?? 0 }}">
                                </div>
                            </div>

                            @if (Schema::hasColumn('astromall_products', 'mrp'))
                            <!-- Old price, shown crossed out on the website -->
                            <div class="mt-3">
                                <label for="mrp" class="form-label">Old Price / MRP (INR, optional)</label>
                                <input type="text" id="mrp" name="mrp" class="form-control"
                                    placeholder="Leave empty if there is no discount" value="{{ $product['mrp'] ?? '' }}" onkeydown="numbersOnly(event)">
                            </div>
                            @endif

                            <!-- Best Selling Checkbox -->
                            <div class="mt-3 flex items-center">
                                <input id="is_best_selling" class="form-check-input border" type="checkbox" name="is_best_selling" value="1" {{ $product['is_best_selling'] ? 'checked' : '' }}>
                                <label class="form-check-label ml-2" for="is_best_selling">Best Selling Product</label>
                            </div>

                            <!-- Description Field -->
                            <div class="mt-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea id="description" class="form-control editor" name="description" placeholder="Description"
                                    required>{{ $product['description'] }}</textarea>
                            </div>

                            <!-- Product Image and Gallery Upload -->
                            <div class="sm:grid grid-cols-12 gap-4 mt-3">
                                <div class="col-span-12 sm:col-span-6">
                                    <label for="productImage" class="form-label">Product Main Image</label>
                                    <img id="thumb" width="150px" src="/{{ $product['productImage'] }}" alt="Product image"
                                        class="mb-2 rounded" onerror="this.style.display='none';" />
                                    <input type="file" class="form-control" name="productImage" id="productImage"
                                        onchange="preview()" accept="image/*">
                                </div>
                                <div class="col-span-12 sm:col-span-6">
                                    <label for="other_images" class="form-label">Product Gallery / Other Images & Videos</label>
                                    <input type="file" class="form-control" name="other_images[]" id="other_images"
                                        onchange="previewOtherProductMedia(event)" accept="image/*,video/*" multiple>
                                    <div class="text-xs text-slate-500 mt-1">Upload additional photos and videos. Scroll horizontally to view all.</div>
                                </div>
                            </div>

                            @php
                                $existingProductMedia = $product['other_images'] ?? [];
                                if (is_string($existingProductMedia)) {
                                    $existingProductMedia = json_decode($existingProductMedia, true) ?? [];
                                }
                            @endphp
                            @if (!empty($existingProductMedia) && is_array($existingProductMedia))
                                <div class="mt-4 p-3 bg-slate-50 border rounded-md">
                                    <div class="text-xs text-slate-600 mb-2 font-medium">Existing Uploaded Gallery Media (scroll to view):</div>
                                    <div class="flex gap-3 overflow-x-auto pb-2 scroll-smooth" style="scrollbar-width: thin;">
                                        @foreach ($existingProductMedia as $idx => $media)
                                            @php
                                                $mediaPath = is_array($media) ? ($media['path'] ?? ($media['url'] ?? '')) : $media;
                                                $mediaUrl = is_array($media) ? ($media['url'] ?? '') : $media;
                                                if (!Str::startsWith($mediaUrl, ['http://', 'https://'])) {
                                                    $mediaUrl = '/' . ltrim($mediaUrl, '/');
                                                }
                                                $ext = strtolower(pathinfo(parse_url($mediaPath, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                                $isVideo = (is_array($media) && ($media['type'] ?? '') === 'video') || in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']);
                                            @endphp
                                            <div class="flex-shrink-0 w-36 border p-2 rounded bg-white text-center shadow-sm">
                                                @if ($isVideo)
                                                    <video class="w-full h-28 object-cover rounded" controls src="{{ $mediaUrl }}"></video>
                                                @else
                                                    <img src="{{ $mediaUrl }}" class="w-full h-28 object-cover rounded cursor-pointer" onclick="openImage('{{ $mediaUrl }}')">
                                                @endif
                                                <div class="mt-2 text-xs flex items-center justify-center">
                                                    <label class="text-danger flex items-center cursor-pointer">
                                                        <input type="checkbox" name="delete_other_images[]" value="{{ $mediaPath }}" class="mr-1"> Delete
                                                    </label>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Horizontal Scrollable Preview Container for new selection -->
                            <div id="product_other_media_preview_wrapper" class="mt-3 hidden">
                                <div class="text-xs font-medium text-slate-600 mb-1">Preview of Newly Selected Media (scroll to view):</div>
                                <div id="product_other_media_preview" class="flex gap-3 overflow-x-auto p-2 bg-slate-50 border rounded-md" style="scrollbar-width: thin;"></div>
                            </div>



                             <!-- Product FAQs Section -->
                        <div class="mt-5">
                            <label class="form-label">Product FAQs</label>
                            <div id="faqs-container">
                                @foreach($product_faqs as $index => $faq)
                                <div class="faq-item mb-3 p-3 border rounded">
                                    <input type="hidden" name="faqs[{{$index}}][id]" value="{{ $faq->id }}">
                                    <div class="grid grid-cols-12 gap-2">
                                        <div class="col-span-6">
                                            <label class="form-label">Question</label>
                                            <input type="text" name="faqs[{{$index}}][question]" 
                                                class="form-control" placeholder="Question" 
                                                value="{{ $faq->question }}" required>
                                        </div>
                                        <div class="col-span-6">
                                            <label class="form-label">Answer</label>
                                            <input type="text" name="faqs[{{$index}}][answer]" 
                                                class="form-control" placeholder="Answer" 
                                                value="{{ $faq->answer }}" required>
                                        </div>
                                        <div class="col-span-2 flex items-end">
                                            <button type="button" class="btn btn-danger remove-faq-btn" 
                                                    data-faq-id="{{ $faq->id }}">
                                                Remove
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                            <!-- Save Button -->
                            <div class="mt-5">
                                <button class="btn btn-primary shadow-md mr-2">Save</button>
                            </div>
                        </div>
                    </div>

                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        function preview() {
            document.getElementById("thumb").style.display = "block";
            thumb.src = URL.createObjectURL(event.target.files[0]);
        }

        function previewOtherProductMedia(event) {
            const wrapper = document.getElementById('product_other_media_preview_wrapper');
            const container = document.getElementById('product_other_media_preview');
            container.innerHTML = '';
            const files = event.target.files;
            if (!files || files.length === 0) {
                wrapper.classList.add('hidden');
                return;
            }
            wrapper.classList.remove('hidden');

            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const item = document.createElement('div');
                item.className = 'flex-shrink-0 w-36 border p-2 rounded bg-white text-center shadow-sm';

                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.className = 'w-full h-28 object-cover rounded';
                    item.appendChild(img);
                } else if (file.type.startsWith('video/')) {
                    const video = document.createElement('video');
                    video.src = URL.createObjectURL(file);
                    video.className = 'w-full h-28 object-cover rounded';
                    video.controls = true;
                    item.appendChild(video);
                }

                const nameDiv = document.createElement('div');
                nameDiv.className = 'text-xs truncate mt-1 text-slate-600';
                nameDiv.title = file.name;
                nameDiv.innerText = file.name;
                item.appendChild(nameDiv);

                container.appendChild(item);
            }
        }

        function Validate(event) {
            var regex = new RegExp("^[-!@#$%&<>*?]");
            var key = String.fromCharCode(event.charCode ? event.which : event.charCode);
            if (regex.test(key)) {
                event.preventDefault();
                return false;
            }
        }

        function validateJavascript(event) {
            var regex = new RegExp("^[<>]");
            var key = String.fromCharCode(event.charCode ? event.which : event.charCode);
            if (regex.test(key)) {
                event.preventDefault();
                return false;
            }
        }
        
        function filterSubCategories() {
            var categoryId = document.getElementById('productCategoryId').value;
            var subCategorySelect = document.getElementById('productSubCategoryId');
            var options = subCategorySelect.querySelectorAll('option');
            
            // Reset selection
            subCategorySelect.value = '';
            
            options.forEach(function(option) {
                if (option.value === '') {
                    option.style.display = 'block'; // Always show default option
                } else if (option.getAttribute('data-category') === categoryId) {
                    option.style.display = 'block';
                } else {
                    option.style.display = 'none';
                }
            });
        }


        function numbersOnly(e) {
            var keycode = e.keyCode;
            if ((keycode < 48 || keycode > 57) && (keycode < 96 || keycode > 105) && keycode !=
                9 && keycode != 8 && keycode != 37 && keycode != 38 && keycode != 39 && keycode != 40 && keycode != 46) {
                e.preventDefault();
            }
        }
    </script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
    // Remove FAQ functionality
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-faq-btn')) {
            e.preventDefault();
            const faqId = e.target.dataset.faqId;
            if (faqId) {
                // Add a hidden input for deleted FAQ
                const deleteInput = document.createElement('input');
                deleteInput.type = 'hidden';
                deleteInput.name = 'deleted_faqs[]';
                deleteInput.value = faqId;
                document.querySelector('form').appendChild(deleteInput);
            }
            e.target.closest('.faq-item').remove();
        }
    });

    if (typeof CKEDITOR !== 'undefined') {
        CKEDITOR.replace('description');
    } else if (typeof ClassicEditor !== 'undefined') {
        ClassicEditor.create(document.querySelector('#description')).catch(error => {
            console.error(error);
        });
    }
});
    </script>
    @vite('resources/js/ckeditor-classic.js')
@endsection
