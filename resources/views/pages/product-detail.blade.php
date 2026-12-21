@extends('../layout/' . $layout)

@section('subhead')
    <title>Product Detail</title>
@endsection

@section('subcontent')
    @php
        $currency = DB::table('systemflag')
            ->where('name', 'currencySymbol')
            ->select('value')
            ->first();
    @endphp
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">Product Details</h2>
    </div>
    <!-- BEGIN: Transaction Details -->
    @foreach ($astroMallDetail as $astroMall)
        <div class="box p-5 rounded-md mt-4">

            <div class="intro-y grid grid-cols-11 gap-5 mt-5">
                <div class="col-span-12 lg:col-span-4 2xl:col-span-3">
                    <img class="tooltip rounded" src="/{{ $astroMall->productImage }}"
                        onerror="this.onerror=null;this.src='/build/assets/images/demo.png';" alt="Product image" />

                </div>
                <div class="col-span-12 lg:col-span-7">
                    <div class=" items-center ">
                        <div class="font-medium text-base truncate" style="font-size: 25px">{{ $astroMall->name }}</div>
                        <div class="font text-base truncate mt-4">{{ $astroMall->features }}</div>
                        <div class="font-medium text-base truncate mt-3">{{ $currency->value }} {{ $astroMall->amount }}
                        </div>
                    </div>
                </div>
            </div>

            @php
                $gallery = $astroMall->other_images ?? [];
                if (is_string($gallery)) {
                    $gallery = json_decode($gallery, true) ?? [];
                }
            @endphp
            @if (!empty($gallery) && count($gallery) > 0)
                <div class="mt-6 border-t pt-4">
                    <div class="font-medium text-base mb-2">Product Gallery & Videos (scroll horizontally):</div>
                    <div class="flex gap-4 overflow-x-auto pb-3 scroll-smooth" style="scrollbar-width: thin;">
                        @foreach ($gallery as $media)
                            @php
                                $mediaPath = is_array($media) ? ($media['path'] ?? ($media['url'] ?? '')) : $media;
                                $mediaUrl = is_array($media) ? ($media['url'] ?? '') : $media;
                                if (!Str::startsWith($mediaUrl, ['http://', 'https://'])) {
                                    $mediaUrl = '/' . ltrim($mediaUrl, '/');
                                }
                                $ext = strtolower(pathinfo(parse_url($mediaPath, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                $isVideo = (is_array($media) && ($media['type'] ?? '') === 'video') || in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']);
                            @endphp
                            <div class="flex-shrink-0 w-44 border p-2 rounded-md bg-slate-50 shadow-sm text-center">
                                @if ($isVideo)
                                    <div class="w-full h-32 rounded overflow-hidden bg-black flex items-center justify-center">
                                        <video class="w-full h-full object-cover" controls src="{{ $mediaUrl }}"></video>
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1 font-medium">Video</div>
                                @else
                                    <div class="w-full h-32 rounded overflow-hidden bg-white flex items-center justify-center">
                                        <img class="w-full h-full object-cover cursor-pointer hover:opacity-90"
                                            src="{{ $mediaUrl }}"
                                            alt="Product gallery image"
                                            onclick="openGalleryImage('{{ $mediaUrl }}')" />
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1 font-medium">Photo</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            @foreach ($astroMall->questionAnswer as $product)
                <div class="card border p-2 mt-5 rounded">
                    <div class="col-span-12 lg:col-span-7">
                        <div class=" items-center ">
                            <div class="font-medium text-base truncate" style="font-size: 16px">{{ $product->question }}
                            </div>
                            <div class="font text-base truncate ">{{ $product->answer }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
            <div class="mt-5">
                @foreach ($astroMall->productReview as $review)
                    <div class="intro-y">
                        <div class="card border px-4 py-4 mb-3 flex items-center rounded">

                            <div class="w-10 h-10 flex-none image-fit rounded-md overflow-hidden">
                                <img class="rounded-full" src="/{{ $review->profile }}"
                                    onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                                    alt="{{ucfirst($professionTitle)}} image" />
                            </div>

                            <div class="ml-4 mr-auto">
                                <div class="font-medium">{{ $review->userName }}</div>
                                <div class="flex items-center">
                                    <div class="flex items-center">
                                        <i data-lucide="star" class="text-pending fill-pending/30 w-4 h-4 mr-1"></i>
                                        <i data-lucide="star" class="text-pending fill-pending/30 w-4 h-4 mr-1"></i>
                                        <i data-lucide="star" class="text-pending fill-pending/30 w-4 h-4 mr-1"></i>
                                        <i data-lucide="star" class="text-pending fill-pending/30 w-4 h-4 mr-1"></i>
                                        <i data-lucide="star" class="text-slate-400 fill-slate/30 w-4 h-4 mr-1"></i>
                                    </div>
                                    <div class="text-slate-500 text-xs mt-0.5">({{ $review->rating }})</div>
                                    <div class="text-slate-500 text-xs mt-0.5 pl-3">
                                        {{ date('j F Y', strtotime($review->created_at)) }}</div>

                                </div>
                                <div class="font text-base mt-2">{{ $review->review }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach

            </div>
        </div>
    @endforeach
    <!-- END: Transaction Details -->

    <!-- Modal for full size view -->
    <div id="galleryImageModal" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.85); justify-content: center; align-items: center; z-index: 1000;">
        <div style="position: relative; max-width: 90%; max-height: 90%;">
            <img id="galleryModalImage" src="" alt="Full View" style="max-width: 100%; max-height: 85vh; object-fit: contain; border-radius: 8px;" />
            <button onclick="closeGalleryModal()" style="position: absolute; top: -15px; right: -15px; background: red; color: white; border: none; border-radius: 50%; width: 32px; height: 32px; cursor: pointer; font-size: 18px; line-height: 32px; text-align: center;">×</button>
        </div>
    </div>
@endsection

@section('script')
    <script>
        function openGalleryImage(src) {
            document.getElementById('galleryModalImage').src = src;
            document.getElementById('galleryImageModal').style.display = 'flex';
        }
        function closeGalleryModal() {
            document.getElementById('galleryImageModal').style.display = 'none';
        }
    </script>
@endsection
