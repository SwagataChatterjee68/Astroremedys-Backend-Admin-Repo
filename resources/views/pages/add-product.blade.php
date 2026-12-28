@extends('../layout/' . $layout)

@section('subhead')
    <title>Add Product</title>
@endsection

@section('subcontent')
    <div class="grid grid-cols-11 gap-x-6 mt-5 pb-20">
        <div class="intro-y col-span-12 2xl:col-span-12">
            <div class="intro-y box">
                <div
                    class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60 dark:border-darkmode-400">
                    <h2 class="font-medium text-base mr-auto">Add Product</h2>
                </div>
                <form action="{{ route('addProductApi') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div id="input" class="p-5">
                        <div class="preview">
                        <!-- Name, Category, Subcategory Fields (each occupying col-span-4) -->
                        <div class="sm:grid grid-cols-12 gap-2">
                            <div class="col-span-4">
                                <label for="name" class="form-label">Name</label>
                                <input id="name" name="name" type="text" class="form-control"
                                    placeholder="Name" required onkeypress="return Validate(event);">
                            </div>

                            <div class="col-span-4">
                                <label for="productCategoryId" class="form-label">Product Category</label>
                                <select class="form-control" id="productCategoryId" name="productCategoryId" required onchange="filterSubCategories()">
                                    <option disabled selected value="">--Select Category--</option>
                                    @foreach ($result as $category)
                                        <option value="{{ $category['id'] }}">{{ $category['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <div class="col-span-4">
                                <label for="productSubCategoryId" class="form-label">Product Subcategory (Optional)</label>
                                <select class="form-control" id="productSubCategoryId" name="productSubCategoryId">
                                    <option value="">--Select Subcategory--</option>
                                    @foreach ($subCategories as $subCategory)
                                        <option value="{{ $subCategory['id'] }}" data-category="{{ $subCategory['productCategoryId'] }}" style="display:none;">{{ $subCategory['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Product Amount and Delivery Charge (each occupying col-span-6) -->
                        <div class="sm:grid grid-cols-12 gap-2 mt-3">
                            <div class="col-span-6">
                                <label for="amount" class="form-label">Amount (INR)</label>
                                <input type="text" id="amount" name="amount" class="form-control"
                                    placeholder="Enter Amount In INR" required onkeydown="numbersOnly(event)">
                            </div>
                            <div class="col-span-6">
                                <label for="delivery_charge" class="form-label">Delivery Charge</label>
                                <input type="text" id="delivery_charge" name="delivery_charge" class="form-control"
                                    placeholder="Enter Delivery Charge" onkeydown="numbersOnly(event)">
                                <input type="hidden" id="usd_amount" name="usd_amount" value="0">
                            </div>
                        </div>
                        
                        @if (Schema::hasColumn('astromall_products', 'mrp'))
                        <!-- Old price, shown crossed out on the website -->
                        <div class="mt-3">
                            <label for="mrp" class="form-label">Old Price / MRP (INR, optional)</label>
                            <input type="text" id="mrp" name="mrp" class="form-control"
                                placeholder="Leave empty if there is no discount" onkeydown="numbersOnly(event)">
                        </div>
                        @endif

                        <!-- Best Selling Checkbox -->
                        <div class="mt-3 flex items-center">
                            <input id="is_best_selling" class="form-check-input border" type="checkbox" name="is_best_selling" value="1">
                            <label class="form-check-label ml-2" for="is_best_selling">Best Selling Product</label>
                        </div>

                        <!-- Description Field -->
                        <div class="mt-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" class="form-control editor"
                                name="description" placeholder="Description" required></textarea>
                        </div>

                        <!-- Product Image and Multiple Media Upload -->
                        <div class="sm:grid grid-cols-12 gap-4 mt-3">
                            <div class="col-span-12 sm:col-span-6">
                                <label for="productImage" class="form-label">Product Main Image</label>
                                <img id="thumb" width="150px" alt="productImage" style="display:none" class="mb-2 rounded" />
                                <input type="file" name="productImage" class="form-control" id="productImage"
                                    onchange="preview()" accept="image/*" required>
                            </div>
                            <div class="col-span-12 sm:col-span-6">
                                <label for="other_images" class="form-label">Product Gallery / Other Images & Videos</label>
                                <input type="file" name="other_images[]" class="form-control" id="other_images"
                                    onchange="previewOtherProductMedia(event)" accept="image/*,video/*" multiple>
                                <div class="text-xs text-slate-500 mt-1">Select multiple photos and videos. Scroll horizontally to view all below.</div>
                            </div>
                        </div>

                        <!-- Horizontal Scrollable Preview Container -->
                        <div id="product_other_media_preview_wrapper" class="mt-3 hidden">
                            <div class="text-xs font-medium text-slate-600 mb-1">Preview of Selected Gallery Media (scroll to view):</div>
                            <div id="product_other_media_preview" class="flex gap-3 overflow-x-auto p-2 bg-slate-50 border rounded-md" style="scrollbar-width: thin;"></div>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-5">
                            <button class="btn btn-primary shadow-md mr-2">Add Product</button>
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

        function numbersOnly(e) {
            var keycode = e.keyCode;
            if ((keycode < 48 || keycode > 57) && (keycode < 96 || keycode > 105) && keycode !=
                9 && keycode != 8 && keycode != 37 && keycode != 38 && keycode != 39 && keycode != 40 && keycode != 46) {
                e.preventDefault();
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

        document.addEventListener("DOMContentLoaded", function() {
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
