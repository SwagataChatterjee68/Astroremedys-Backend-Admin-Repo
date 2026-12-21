@extends('../layout/' . $layout)

@section('subhead')
<title>Add Puja</title>
@endsection

@section('subcontent')
<style>
    .upload__inputfile {
        width: 0.1px;
        height: 0.1px;
        opacity: 0;
        overflow: hidden;
        position: absolute;
        z-index: -1;
    }

    .upload__btn {
        display: inline-block;
        font-weight: 600;
        color: #fff;
        text-align: center;
        min-width: 116px;
        padding: 5px;
        transition: all 0.3s ease;
        cursor: pointer;
        border: 2px solid;
        background-color: #4045ba;
        border-color: #4045ba;
        border-radius: 10px;
        line-height: 26px;
        font-size: 14px;
    }

    .upload__btn:hover {
        background-color: unset;
        color: #4045ba;
        transition: all 0.3s ease;
    }

    .upload__btn-box {
        margin-bottom: 10px;
    }

    .upload__img-wrap {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -10px;
    }

    .upload__img-box {
        width: 200px;
        padding: 0 10px;
        margin-bottom: 12px;
    }

    .upload__img-close {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: rgba(0, 0, 0, 0.5);
        position: absolute;
        top: 10px;
        right: 10px;
        text-align: center;
        line-height: 24px;
        z-index: 1;
        cursor: pointer;
    }

    .upload__img-close:after {
        content: "✖";
        font-size: 14px;
        color: white;
    }

    .img-bg {
        background-repeat: no-repeat;
        background-position: center;
        background-size: cover;
        position: relative;
        padding-bottom: 100%;
    }
</style>

<div class="grid grid-cols-12 gap-6 mt-5">
    <div class="intro-y col-span-12 mt-2">
        <div class="intro-y box">
            <div
                class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60 dark:border-darkmode-400">
                <h2 class="font-medium text-base mr-auto">Add Puja</h2>
            </div>
            <div class="p-5">
                <form action="{{ isset($puja) ? route('puja.update', $puja->id) : route('puja.store') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf
                    <!-- Title and Subtitle (Col-6 Col-6) -->
                    <div class="grid grid-cols-12 gap-6">
                        <div class="col-span-12 sm:col-span-6">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="title" class="form-control w-full" required
                                value="{{old('title',@$puja->puja_title)}}" placeholder="Enter title">
                        </div>
                        <div class="col-span-12 sm:col-span-6">
                            <label for="subtitle" class="form-label">Subtitle <span class="text-danger">*</span></label>
                            <input type="text" name="subtitle" id="subtitle" class="form-control w-full" required
                                value="{{old('subtitle',@$puja->puja_subtitle)}}" placeholder="Enter subtitle">
                        </div>
                    </div>
                    <div class="grid grid-cols-12 gap-6 mt-5">

                        {{-- <div class="intro-y col-span-6 md:col-span-6">
                            <label id="input-group" class="form-label">End Date Time <span class="text-danger">*</span></label>
                            <input type="datetime-local" class="form-control" placeholder="FromTime"
                                name="puja_end_datetime" id="puja_end_datetime" aria-describedby="input-group-4"
                                value="{{ isset($puja) ? date('Y-m-d\TH:i', strtotime($puja->puja_end_datetime)) : '' }}">
                        </div> --}}

                        <div class="intro-y col-span-6 md:col-span-6">
                            <label id="input-group" class="form-label">Puja Duration (in minutes) <span class="text-danger">*</span></label>
                            <input type="text" name="puja_duration" id="puja_duration" class="form-control w-full"
                                value="{{old('puja_duration',@$puja->puja_duration)}}" placeholder="120" required>
                        </div>

                    </div>

                    <!-- Category and Place (Col-6 Col-6) -->
                    <div class="grid grid-cols-12 gap-6 mt-5">
                        <div class="col-span-12 sm:col-span-4">
                            <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="category_id" class="form-select w-full" required>
                                <option value="">Select Category</option>
                                @foreach ($pujaCategory as $pujacat)
                                    <option value="{{ $pujacat->id }}" {{ (isset($puja) && $puja->category_id == $pujacat->id) ? 'selected' : (old('category_id') == $pujacat->id ? 'selected' : '')}}>
                                        {{ $pujacat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                       {{-- <div class="col-span-12 sm:col-span-4">
                            <label for="sub_category_id" class="form-label">Subcategory</label>
                            <select name="sub_category_id" id="sub_category_id" class="form-select w-full">
                                <option value="">Select Subcategory</option>
                                @if(isset($puja) && $puja->sub_category_id)
                                    @foreach ($pujaSubCategory as $pujasubcat)
                                        @if($pujasubcat->category_id == $puja->category_id)  <!-- Check category_id match -->
                                            <option value="{{ $pujasubcat->id }}" {{ $puja->sub_category_id == $pujasubcat->id ? 'selected' : '' }}>
                                                {{ $pujasubcat->name }}
                                            </option>
                                        @endif
                                    @endforeach
                                @endif
                            </select>
                        </div> --}}
                        <div class="col-span-12 sm:col-span-4">
                            <label for="place" class="form-label">Place <span class="text-danger">*</span></label>
                            <input type="text" name="place" id="place" value="{{old('place',@$puja->puja_place)}}"
                                class="form-control w-full" placeholder="Enter place" required>
                        </div>
                        <div class="col-span-12 sm:col-span-4">
                            <label for="package_id" class="form-label">Select Package <span class="text-danger">*</span></label>
                            <select name="package_id[]" id="package_id" class="form-control select2" multiple required>
                                @foreach ($packages as $package)
                                    <option value="{{ $package->id }}"
                                        @if (is_array(old('package_id')) && in_array($package->id, old('package_id')))
                                            selected
                                        @elseif (isset($puja) && is_array($puja->package_id) && in_array($package->id, $puja->package_id))
                                            selected
                                        @endif>
                                        {{ $package->title }} - {{ $package->package_price }}
                                    </option>
                                @endforeach
                            </select>

                        </div>
                    </div>
                    <!-- Description (Full Width) -->
                    <div class="mt-5">
                        <label for="description" class="form-label">Description</label>
                        <textarea name="description" id="description" class="form-control editor w-full"
                            placeholder="Enter description">{{old('description',@$puja->long_description)}}</textarea>
                    </div>

                    <!-- end sections -->
                    <div class="upload__box mt-5">
                        <div class="upload__btn-box">
                            <label class="upload__btn">
                                <p>Upload images</p>
                                <input type="file" multiple="" name="puja_images[]" data-max_length="20"
                                    class="upload__inputfile">
                            </label>
                        </div>
                        <div class="upload__img-wrap">
                            @if(isset($puja) && !empty($puja->puja_images) && is_array($puja->puja_images))
                                @foreach ($puja->puja_images as $imgkey => $img)
                                    <div class="upload__img-box">
                                        <div style="background-image: url('{{ asset($img) }}');" class="img-bg"
                                            data-file="{{ $img }}">
                                            <input type="file" name="old_images[]" multiple  style="display:none;">
                                            <input type="hidden" name="existing_images[]" value="{{ $img }}">
                                            <div class="upload__img-close" name="removed_images">×</div>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>
                    <!-- Submit Button -->
                    <div class="mt-5">
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
    <script>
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
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>

    $(document).ready(function () {
        jQuery('.select2').select2({
            allowClear: true,
            tokenSeparators: [',', ' ']
        });
    });

    jQuery(document).ready(function () {
        ImgUpload();
    });

    function ImgUpload() {
        var imgWrap = "";
        var imgArray = [];

        $('.upload__inputfile').each(function () {
            $(this).on('change', function (e) {
                imgWrap = $(this).closest('.upload__box').find('.upload__img-wrap');
                var maxLength = $(this).attr('data-max_length');

                var files = e.target.files;
                var filesArr = Array.prototype.slice.call(files);
                var iterator = 0;
                filesArr.forEach(function (f) {

                    if (!f.type.match('image.*')) {
                        return;
                    }

                    if (imgArray.length >= maxLength) {
                        return false;
                    } else {
                        imgArray.push(f);

                        var reader = new FileReader();
                        reader.onload = function (e) {
                            var html = "<div class='upload__img-box'><div style='background-image: url(" + e.target.result + ")' data-file='" + f.name + "' class='img-bg'><div class='upload__img-close'></div></div></div>";
                            imgWrap.append(html);
                            iterator++;
                        }
                        reader.readAsDataURL(f);
                    }
                });
            });
        });

        $('body').on('click', ".upload__img-close", function () {
            var file = $(this).parent().data("file");
            imgArray = imgArray.filter(f => f.name !== file);
            $(this).closest('.upload__img-box').remove();
        });

        // Optionally reset imgArray on form submit
        $('form').on('submit', function () {
            imgArray = [];
        });
    }





</script>
<script>
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            toastr.error("{{ $error }}");
        @endforeach
    @endif
</script>
{{--
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const categorySelect = document.getElementById('category_id');
        const subCategorySelect = document.getElementById('sub_category_id');

        // Function to load subcategories
        const loadSubcategories = (categoryId, selectedSubId = null) => {
            subCategorySelect.innerHTML = '<option value="">Select Subcategory</option>';

            if (categoryId) {
                // Prepare form data
                const formData = new FormData();
                formData.append('category_id', categoryId);

                // Add CSRF token if needed
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

                fetch('/api/getPujaSubCategory', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        ...(csrfToken ? {'X-CSRF-TOKEN': csrfToken} : {})
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.recordList && data.recordList.length > 0) {
                        data.recordList.forEach(subcategory => {
                            const option = new Option(subcategory.name, subcategory.id);
                            if (selectedSubId && subcategory.id == selectedSubId) {
                                option.selected = true;
                            }
                            subCategorySelect.add(option);
                        });
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        };

        // Handle category change
        categorySelect.addEventListener('change', function() {
            loadSubcategories(this.value);
        });

        // On page load, if editing with preselected category
        if (categorySelect.value) {
            const selectedSubId = {{ isset($puja) && $puja->sub_category_id ? $puja->sub_category_id : 'null' }};
            loadSubcategories(categorySelect.value, selectedSubId);
        }
    });
    </script>
    --}}

@endsection

