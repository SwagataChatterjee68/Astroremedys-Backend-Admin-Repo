@extends('../layout/' . $layout)

@section('subhead')
<title>{{ isset($product) ? 'Edit Report Product' : 'Add Report Product' }}</title>
@endsection

@section('subcontent')
<div class="grid grid-cols-12 gap-6 mt-5">
    <div class="intro-y col-span-12 mt-2">
        <div class="intro-y box">
            <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60 dark:border-darkmode-400">
                <h2 class="font-medium text-base mr-auto">{{ isset($product) ? 'Edit Report Product' : 'Add Report Product' }}</h2>
            </div>
            <div class="p-5">
                <form action="{{ isset($product) ? route('update-report-product', $product->id) : route('store-report-product') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible show flex items-center mb-5" role="alert">
                            <i data-lucide="alert-octagon" class="w-6 h-6 mr-2"></i> 
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>- {{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-tw-dismiss="alert" aria-label="Close"> <i data-lucide="x" class="w-4 h-4"></i> </button>
                        </div>
                    @endif
                    <div class="grid grid-cols-12 gap-6">
                        <div class="col-span-12 sm:col-span-12">
                            <label for="title" class="form-label">Report Title</label>
                            <input type="text" name="title" id="title" class="form-control w-full" value="{{ $product->title ?? old('title') }}" placeholder="Enter title" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 gap-6 mt-5">
                        <div class="col-span-12 sm:col-span-12">
                            <label for="description" class="form-label">Description</label>
                            <textarea name="description" id="description" class="form-control editor w-full" rows="4" placeholder="Enter description">{{ $product->description ?? old('description') }}</textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-12 gap-6 mt-5">
                        <div class="col-span-12 sm:col-span-6">
                            <label for="price" class="form-label">Price (₹)</label>
                            <input type="number" step="0.01" name="price" id="price" class="form-control w-full" value="{{ $product->price ?? old('price', 0) }}" placeholder="Enter price" required>
                        </div>
                        @if(Schema::hasColumn('report_products', 'mrp'))
                        <div class="col-span-12 sm:col-span-6">
                            <label for="mrp" class="form-label">Actual Price (₹)</label>
                            <input type="number" step="0.01" min="0" name="mrp" id="mrp" class="form-control w-full" value="{{ $product->mrp ?? old('mrp') }}" placeholder="e.g. 99">
                            <div class="form-help">Shown crossed out on the website. Leave empty if there is no discount.</div>
                        </div>
                        @endif
                        <div class="col-span-12 sm:col-span-6">
                            <label for="image" class="form-label">Upload Image</label>
                            <input type="file" name="image" id="image" class="form-file-control w-full" accept="image/*">
                            <span class="text-sm text-gray-600 mt-2 block">
                                @if(isset($product) && !empty($product->image))
                                    <a href="{{ asset($product->image) }}" target="_blank" class="text-primary font-medium">Click to view current Image: {{ basename($product->image) }}</a>
                                @else
                                    No Image uploaded yet. Max size 5MB.
                                @endif
                            </span>
                        </div>
                    </div>

                    <!-- Multiple PDF Files Management Section -->
                    <div class="col-span-12 border border-slate-200 dark:border-darkmode-400 rounded-lg p-5 mt-5 bg-slate-50/60 shadow-sm">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-200 dark:border-darkmode-400 mb-4">
                            <div>
                                <h3 class="font-semibold text-base text-slate-800 dark:text-slate-200 flex items-center">
                                    <i data-lucide="file-text" class="w-5 h-5 mr-2 text-primary"></i>
                                    PDF Documents (Multiple PDFs)
                                </h3>
                                <p class="text-xs text-slate-500 mt-1">Add one or multiple PDF documents for this report product. Max file size: 30MB per PDF.</p>
                            </div>
                        </div>

                        {{-- Existing PDFs (when editing) --}}
                        @if(isset($product))
                            @php
                                $existingPdfs = is_array($product->pdf_file_path) ? $product->pdf_file_path : (!empty($product->pdf_file_path) ? [$product->pdf_file_path] : []);
                            @endphp

                            <div class="mb-5">
                                <div class="flex items-center justify-between mb-2">
                                    <label class="form-label font-medium text-slate-700 mb-0">
                                        Currently Attached PDFs (<span id="existing-pdf-count">{{ count($existingPdfs) }}</span>)
                                    </label>
                                </div>
                                
                                @if(count($existingPdfs) > 0)
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2" id="existing-pdf-list">
                                        @foreach($existingPdfs as $index => $pdf)
                                            <div class="flex items-center justify-between p-3 border border-slate-200 rounded-lg bg-white shadow-sm" id="existing-pdf-row-{{ $index }}">
                                                <div class="flex items-center space-x-3 overflow-hidden mr-2">
                                                    <div class="w-9 h-9 rounded bg-danger/10 text-danger flex items-center justify-center shrink-0">
                                                        <i data-lucide="file-text" class="w-5 h-5"></i>
                                                    </div>
                                                    <div class="truncate">
                                                        <a href="{{ asset($pdf) }}" target="_blank" class="font-medium text-primary hover:underline text-sm truncate block" title="{{ basename($pdf) }}">
                                                            {{ basename($pdf) }}
                                                        </a>
                                                        <span class="text-xs text-slate-400">PDF #{{ $loop->iteration }}</span>
                                                    </div>
                                                </div>
                                                <div class="flex items-center space-x-2 shrink-0">
                                                    <a href="{{ asset($pdf) }}" target="_blank" class="btn btn-sm btn-outline-primary px-2.5 py-1 text-xs flex items-center" title="View PDF">
                                                        <i data-lucide="external-link" class="w-3.5 h-3.5 mr-1"></i> View
                                                    </a>
                                                    <button type="button" onclick="deleteExistingPdf({{ $product->id }}, {{ $index }})" class="btn btn-sm btn-outline-danger px-2.5 py-1 text-xs flex items-center" title="Delete PDF">
                                                        <i data-lucide="trash-2" class="w-3.5 h-3.5 mr-1"></i> Delete
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="p-4 border border-dashed border-slate-300 rounded-lg text-slate-500 text-sm text-center bg-white" id="no-existing-pdf-msg">
                                        No PDF attached yet. Please upload one or more PDFs below.
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Add New PDFs --}}
                        <div class="mt-4 pt-4 {{ isset($product) ? 'border-t border-slate-200' : '' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <label class="form-label font-medium text-slate-700 mb-0">
                                    {{ isset($product) ? 'Upload / Add More PDFs' : 'Upload PDF File(s)' }}
                                    @if(!isset($product) || empty($existingPdfs)) <span class="text-danger">*</span> @endif
                                </label>
                                <button type="button" id="btn-add-more-pdf-inputs" class="btn btn-sm btn-outline-primary text-xs flex items-center">
                                    <i data-lucide="plus" class="w-3.5 h-3.5 mr-1"></i> + Add Another File Field
                                </button>
                            </div>

                            <div id="pdf-inputs-container" class="space-y-3">
                                <div class="pdf-input-row flex items-center gap-2">
                                    <div class="relative flex-1">
                                        <input type="file" name="pdf_file[]" class="form-control pdf-file-input w-full" accept="application/pdf" {{ isset($product) && count($existingPdfs ?? []) > 0 ? '' : 'required' }} multiple>
                                    </div>
                                </div>
                            </div>

                            <div class="text-xs text-slate-500 mt-2 flex items-center flex-wrap gap-1">
                                <span class="font-medium text-slate-600">💡 Tip:</span>
                                <span>You can select multiple PDF files together in the file dialog (holding <kbd class="px-1 py-0.5 bg-slate-200 rounded text-slate-700 text-[11px]">Ctrl</kbd> or <kbd class="px-1 py-0.5 bg-slate-200 rounded text-slate-700 text-[11px]">Shift</kbd>), or click <strong>"+ Add Another File Field"</strong> to pick files from different folders.</span>
                            </div>

                            {{-- Selected New Files Preview List --}}
                            <div id="new-pdf-preview" class="mt-3 p-3 bg-white border border-blue-200 rounded-lg shadow-sm hidden">
                                <div class="text-xs font-semibold text-primary mb-2 flex items-center">
                                    <i data-lucide="check-circle" class="w-4 h-4 mr-1 text-primary"></i>
                                    New PDF(s) Selected (will be saved when clicking Save):
                                </div>
                                <div id="new-pdf-list" class="grid grid-cols-1 md:grid-cols-2 gap-2"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 text-right">
                        <a href="{{ route('report-products-list') }}" class="btn btn-outline-secondary w-24 mr-1">Cancel</a>
                        <button type="submit" class="btn btn-primary w-24">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Hidden forms for PDF deletion -->
@if(isset($product) && !empty($product->pdf_file_path) && is_array($product->pdf_file_path))
    @foreach($product->pdf_file_path as $index => $pdf)
        <form id="delete-pdf-{{ $index }}" action="{{ route('delete-report-product-pdf') }}" method="POST" style="display: none;">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="pdf_index" value="{{ $index }}">
        </form>
    @endforeach
@endif
@endsection

@section('script')
<script>
    function formatBytes(bytes) {
        if (bytes === 0) return '0 B';
        var k = 1024;
        var sizes = ['B', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    function renderAllSelectedFiles() {
        var inputs = document.querySelectorAll('.pdf-file-input');
        var list = document.getElementById('new-pdf-list');
        var preview = document.getElementById('new-pdf-preview');
        if (!list || !preview) return;

        list.innerHTML = '';
        var totalFiles = 0;

        inputs.forEach(function(input) {
            if (input.files && input.files.length > 0) {
                for (var i = 0; i < input.files.length; i++) {
                    totalFiles++;
                    var file = input.files[i];
                    var card = document.createElement('div');
                    card.className = 'flex items-center justify-between p-2.5 bg-blue-50 border border-blue-200 rounded-md text-xs text-slate-700';
                    card.innerHTML = `
                        <div class="flex items-center truncate mr-2">
                            <i data-lucide="file-text" class="w-4 h-4 mr-1.5 text-primary shrink-0"></i>
                            <span class="font-medium text-slate-800 truncate mr-2">${file.name}</span>
                            <span class="text-slate-400 shrink-0">(${formatBytes(file.size)})</span>
                        </div>
                        <span class="badge bg-primary text-white text-[10px] px-2 py-0.5 rounded font-normal shrink-0">Ready to upload</span>
                    `;
                    list.appendChild(card);
                }
            }
        });

        if (totalFiles > 0) {
            preview.classList.remove('hidden');
        } else {
            preview.classList.add('hidden');
        }

        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
    }

    // Bind change listener to dynamic / existing pdf inputs
    function bindPdfInputEvents(input) {
        input.addEventListener('change', function() {
            renderAllSelectedFiles();
        });
    }

    // Attach to initial inputs
    document.querySelectorAll('.pdf-file-input').forEach(bindPdfInputEvents);

    // "+ Add Another File Field" button
    var addMoreBtn = document.getElementById('btn-add-more-pdf-inputs');
    if (addMoreBtn) {
        addMoreBtn.addEventListener('click', function() {
            var container = document.getElementById('pdf-inputs-container');
            var newRow = document.createElement('div');
            newRow.className = 'pdf-input-row flex items-center gap-2 mt-2';
            newRow.innerHTML = `
                <div class="relative flex-1">
                    <input type="file" name="pdf_file[]" class="form-control pdf-file-input w-full" accept="application/pdf">
                </div>
                <button type="button" class="btn btn-outline-danger btn-sm shrink-0 btn-remove-row text-xs flex items-center" title="Remove this field">
                    <i data-lucide="x" class="w-3.5 h-3.5 mr-1"></i> Remove
                </button>
            `;
            container.appendChild(newRow);

            var newInput = newRow.querySelector('.pdf-file-input');
            bindPdfInputEvents(newInput);

            newRow.querySelector('.btn-remove-row').addEventListener('click', function() {
                newRow.remove();
                renderAllSelectedFiles();
            });

            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    }

    // Delete existing PDF handler
    function deleteExistingPdf(productId, pdfIndex) {
        if (!confirm('Are you sure you want to permanently delete this PDF?')) {
            return;
        }

        var token = document.querySelector('input[name="_token"]').value;
        var row = document.getElementById('existing-pdf-row-' + pdfIndex);

        fetch("{{ route('delete-report-product-pdf') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                product_id: productId,
                pdf_index: pdfIndex
            })
        })
        .then(function(res) {
            return res.json();
        })
        .then(function(data) {
            if (data.success) {
                if (row) {
                    row.style.transition = 'all 0.3s ease';
                    row.style.opacity = '0';
                    setTimeout(function() {
                        row.remove();
                    }, 300);
                }

                var countEl = document.getElementById('existing-pdf-count');
                if (countEl && typeof data.remaining_count !== 'undefined') {
                    countEl.textContent = data.remaining_count;
                    if (data.remaining_count === 0) {
                        var listContainer = document.getElementById('existing-pdf-list');
                        if (listContainer) {
                            listContainer.innerHTML = '<div class="p-4 border border-dashed border-slate-300 rounded-lg text-slate-500 text-sm text-center bg-white w-full">No PDF attached yet. Please upload one or more PDFs below.</div>';
                        }
                        var primaryInput = document.querySelector('.pdf-file-input');
                        if (primaryInput) {
                            primaryInput.setAttribute('required', 'required');
                        }
                    }
                }
            } else {
                alert('Failed to delete PDF: ' + (data.error || 'Server error'));
            }
        })
        .catch(function(err) {
            console.error('Fetch error:', err);
            // Fallback to submitting standard form
            var fallbackForm = document.getElementById('delete-pdf-' + pdfIndex);
            if (fallbackForm) {
                fallbackForm.submit();
            }
        });
    }

    // Image Input
    var imageInput = document.getElementById('image');
    if (imageInput) {
        imageInput.addEventListener('change', function(event) {
            var fileNameSpan = this.nextElementSibling;
            var fileName = event.target.files.length ? event.target.files[0].name : "No Image uploaded yet. Max size 5MB.";
            fileNameSpan.innerHTML = '<span class="text-primary font-medium">Selected: ' + fileName + '</span>';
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
@endsection
