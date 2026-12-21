@extends('../layout/' . $layout)

@section('subhead')
    <title>AI Reading Settings</title>
@endsection

@section('subcontent')
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">AI Reading Management & Settings</h2>
    </div>

    @if (session('success'))
        <div class="alert alert-success show mb-4 mt-4 text-green-700 bg-green-100 p-4 rounded flex items-center">
            <i data-lucide="check-circle" class="w-5 h-5 mr-2"></i> {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger show mb-4 mt-4 text-red-700 bg-red-100 p-4 rounded flex items-center">
            <i data-lucide="alert-circle" class="w-5 h-5 mr-2"></i> {{ session('error') }}
        </div>
    @endif
    @if (isset($errors) && $errors->any())
        <div class="alert alert-danger show mb-4 mt-4 text-red-700 bg-red-100 p-4 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $formatSettingImg = function ($path) {
            if (empty($path)) return null;
            if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) return $path;
            $clean = ltrim($path, '/');
            return \Illuminate\Support\Str::startsWith($clean, 'public/') ? asset($clean) : asset('public/' . $clean);
        };
    @endphp

    <!-- Navigation Tabs -->
    <div class="intro-y box p-5 mt-5">
        <ul class="nav nav-tabs flex-col sm:flex-row border-b border-slate-200" role="tablist">
            <li class="nav-item flex-1" role="presentation">
                <button class="nav-link w-full py-3 active text-sm font-semibold flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#palm-tab" onclick="activateTab('#palm-tab')" type="button" role="tab" aria-selected="true">
                    🖐 Palm Reading Settings
                </button>
            </li>
            <li class="nav-item flex-1" role="presentation">
                <button class="nav-link w-full py-3 text-sm font-semibold flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#face-tab" onclick="activateTab('#face-tab')" type="button" role="tab" aria-selected="false">
                    👤 Face Reading Settings
                </button>
            </li>
            <li class="nav-item flex-1" role="presentation">
                <button class="nav-link w-full py-3 text-sm font-semibold flex items-center justify-center" data-tw-toggle="pill" data-tw-target="#ai-api-tab" onclick="activateTab('#ai-api-tab')" type="button" role="tab" aria-selected="false">
                    🤖 AI Vision API Key
                </button>
            </li>
        </ul>

        <div class="tab-content mt-5">
            <!-- ========================================== -->
            <!-- 1. PALM READING TAB                        -->
            <!-- ========================================== -->
            <div id="palm-tab" class="tab-pane active" role="tabpanel">
                <!-- Palm Settings & Image Upload Form -->
                <form method="POST" action="{{ route('admin.aiReadingUpdateSettings') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="active_tab" value="palm-tab">
                    <div class="grid grid-cols-12 gap-6">
                        <!-- Palm Price, Status & Subtitle -->
                        <div class="col-span-12 sm:col-span-4 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700">Palm Reading Status</label>
                            <select name="isPalmReadingActive" class="form-select">
                                <option value="1" {{ ($flags['isPalmReadingActive'] ?? '1') == '1' ? 'selected' : '' }}>✅ Active in User App</option>
                                <option value="0" {{ ($flags['isPalmReadingActive'] ?? '1') == '0' ? 'selected' : '' }}>❌ Inactive</option>
                            </select>
                        </div>
                        <div class="col-span-12 sm:col-span-4 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700">Palm Reading Price (₹)</label>
                            <input type="number" step="0.01" name="palmReadingPrice" class="form-control" value="{{ $flags['palmReadingPrice'] ?? '199' }}" required>
                        </div>
                        <div class="col-span-12 sm:col-span-4 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700">Card Subtitle / Text</label>
                            <input type="text" name="palmReadingSubtitle" class="form-control" value="{{ $flags['palmReadingSubtitle'] ?? 'Palmistry, Lines' }}" placeholder="Palmistry, Lines">
                            <div class="text-[11px] text-slate-500 mt-1">১ম ছবির মতো নামের নিচে প্রদর্শিত লেখা।</div>
                        </div>

                        <!-- Palm Reading Profile Image (App Card Avatar Image) -->
                        <div class="col-span-12 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                                <span>🖼️ Palm Reading Profile Image (Home Screen Icon)</span>
                            </label>
                            <div class="text-[11px] text-slate-500 mb-3">
                                This image will appear inside the icon circle for <strong>Palm Reading AI</strong> on the mobile app home screen. Any image format is accepted.
                            </div>
                            <div class="flex items-center space-x-4">
                                <div class="relative w-16 h-16 rounded-full border-2 border-primary/40 overflow-hidden bg-white shadow-sm flex items-center justify-center flex-shrink-0">
                                    <span id="palm-profile-placeholder" class="text-2xl {{ !empty($flags['palmReadingProfileImage']) ? 'hidden' : '' }}">✋</span>
                                    <img id="palm-profile-preview" 
                                         src="{{ !empty($flags['palmReadingProfileImage']) ? $formatSettingImg($flags['palmReadingProfileImage']) : '' }}" 
                                         alt="Palm Profile" 
                                         class="w-full h-full object-cover {{ empty($flags['palmReadingProfileImage']) ? 'hidden' : '' }}" 
                                         onerror="this.classList.add('hidden'); const p = document.getElementById('palm-profile-placeholder'); if (p) p.classList.remove('hidden');">
                                </div>
                                <div class="flex-1">
                                    <input type="file" name="palm_profile_image" accept="image/*" class="form-control form-control-sm bg-white cursor-pointer text-xs py-1" onchange="previewSingleAvatar(this, 'palm-profile-preview', 'palm-profile-placeholder')">
                                    @if (!empty($flags['palmReadingProfileImage']))
                                        <div class="mt-1.5">
                                            <button type="button" onclick="deleteProfileAvatar('palm')" class="text-xs text-danger hover:underline font-semibold flex items-center">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5 mr-1"></i> Remove Image (Reset to default ✋)
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Multiple Banner Images Upload with Direct Upload Button -->
                        <div class="col-span-12 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                                <span>🖼️ Palm Reading Banners (Upload Multiple Images)</span>
                                <span class="text-xs font-normal text-slate-500">Formats: JPG, PNG, WEBP (Max 10MB each)</span>
                            </label>
                            
                            <!-- Compact Input Row -->
                            <div class="flex items-center gap-2 mt-1">
                                <input type="file" id="palm_banner_input" name="palm_images[]" class="form-control form-control-sm bg-white cursor-pointer w-full sm:w-auto text-xs py-1" multiple accept="image/*" onchange="handleBannerFileSelect(this, 'palm')">
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">Select one or multiple images to display in the customer mobile app carousel.</div>

                            <!-- Selected Images Instant Live Preview Container (Compact & Natural Ratio) -->
                            <div id="palm-preview-container" class="mt-2.5 pt-2 border-t border-slate-200 hidden">
                                <div class="text-[11px] font-semibold text-primary mb-1.5 flex items-center">
                                    <i data-lucide="image" class="w-3.5 h-3.5 mr-1"></i> Selected Images Ready for Upload (click ✕ to remove):
                                </div>
                                <div id="palm-preview-list" class="flex flex-wrap gap-2.5"></div>
                            </div>

                            <!-- Uploaded Palm Banners Gallery (Compact & Clean with Clear Delete Button) -->
                            @if ($palmBanners->count() > 0)
                                <div class="mt-2.5 pt-2 border-t border-slate-200">
                                    <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Currently Uploaded Banners ({{ $palmBanners->count() }}):</div>
                                    <div class="flex flex-wrap gap-2.5">
                                        @foreach ($palmBanners as $banner)
                                            <div class="w-32 border border-slate-200 rounded-md p-1 bg-white shadow-sm flex flex-col items-center">
                                                <div class="w-full h-20 bg-slate-50 rounded flex items-center justify-center overflow-hidden">
                                                    <img src="{{ $banner->image_url }}" alt="Banner" class="max-h-full max-w-full object-contain" onerror="this.onerror=null;this.src='{{ asset('public/' . ltrim($banner->image, '/')) }}';">
                                                </div>
                                                <button type="button" onclick="deleteBannerItem({{ $banner->id }})" class="btn btn-xs btn-outline-danger w-full mt-1.5 py-0.5 text-[11px] flex items-center justify-center" title="Delete banner">
                                                    <i data-lucide="trash-2" class="w-3 h-3 mr-1"></i> Delete
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Single Unified Save Button at the end of Palm Settings -->
                        <div class="col-span-12 flex justify-end pt-2">
                            <button type="submit" class="btn btn-primary px-8 py-2.5 font-semibold shadow-md">
                                <i data-lucide="save" class="w-4 h-4 mr-2"></i> Save Palm Reading Settings
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Palm "What It Reveals" Section -->
                <div class="mt-8 pt-6 border-t">
                    <div class="flex flex-col sm:flex-row items-center justify-between mb-4">
                        <div>
                            <h3 class="text-base font-bold text-amber-800 flex items-center">
                                🖐 "What It Reveals" - Palm Reading Cards ({{ $palmContents->count() }})
                            </h3>
                            <p class="text-xs text-slate-500 mt-1">Manage the informative headings and descriptions displayed on the Palm scanner screen.</p>
                        </div>
                        <button type="button" onclick="document.getElementById('add-palm-reveal-section').scrollIntoView({behavior: 'smooth'})" class="btn btn-sm btn-outline-primary mt-2 sm:mt-0">
                            <i data-lucide="plus" class="w-4 h-4 mr-1"></i> + Add Palm Reveal Section
                        </button>
                    </div>

                    <!-- Palm Reveals Table -->
                    <div class="overflow-x-auto mb-6">
                        <table class="table table-bordered table-hover">
                            <thead class="bg-slate-100">
                                <tr>
                                    <th class="w-48">Heading (Title)</th>
                                    <th>Description</th>
                                    <th class="w-20 text-center">Order</th>
                                    <th class="w-24 text-center">Status</th>
                                    <th class="w-32 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($palmContents as $item)
                                    <tr>
                                        <form method="POST" action="{{ route('admin.aiReadingUpdateContent', $item->id) }}">
                                            @csrf
                                            <td>
                                                <input type="text" name="title" class="form-control text-xs font-semibold" value="{{ $item->title }}" required>
                                            </td>
                                            <td>
                                                <textarea name="description" rows="2" class="form-control text-xs" required>{{ $item->description }}</textarea>
                                            </td>
                                            <td>
                                                <input type="number" name="display_order" class="form-control text-xs text-center" value="{{ $item->display_order }}">
                                            </td>
                                            <td>
                                                <select name="is_active" class="form-select text-xs">
                                                    <option value="1" {{ $item->is_active ? 'selected' : '' }}>On</option>
                                                    <option value="0" {{ !$item->is_active ? 'selected' : '' }}>Off</option>
                                                </select>
                                            </td>
                                            <td class="text-center">
                                                <button type="submit" class="btn btn-xs btn-primary mr-1" title="Save changes">Save</button>
                                                <button type="button" onclick="deleteContentItem({{ $item->id }})" class="btn btn-xs btn-outline-danger" title="Delete">✕</button>
                                            </td>
                                        </form>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Add New Palm Reveal Section Form -->
                    <div id="add-palm-reveal-section" class="box p-4 border rounded bg-slate-50">
                        <h4 class="font-bold text-amber-800 text-sm mb-3">+ Add New Palm Heading & Description</h4>
                        <form method="POST" action="{{ route('admin.aiReadingStoreContent') }}" class="grid grid-cols-12 gap-4">
                            @csrf
                            <input type="hidden" name="type" value="palm">
                            <div class="col-span-12 sm:col-span-5">
                                <label class="form-label text-xs font-semibold">Heading / Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control text-xs" placeholder="e.g. Sun Line (Surya Rekha)" required>
                            </div>
                            <div class="col-span-12 sm:col-span-2">
                                <label class="form-label text-xs font-semibold">Order</label>
                                <input type="number" name="display_order" class="form-control text-xs" placeholder="Auto">
                            </div>
                            <div class="col-span-12">
                                <label class="form-label text-xs font-semibold">Description <span class="text-danger">*</span></label>
                                <textarea name="description" rows="2" class="form-control text-xs" placeholder="Describe what this palm line reveals in Vedic Palmistry..." required></textarea>
                            </div>
                            <div class="col-span-12 flex justify-end">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i data-lucide="plus-circle" class="w-4 h-4 mr-1"></i> Add Palm Section
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- 2. FACE READING TAB                        -->
            <!-- ========================================== -->
            <div id="face-tab" class="tab-pane" role="tabpanel">
                <!-- Face Settings & Image Upload Form -->
                <form method="POST" action="{{ route('admin.aiReadingUpdateSettings') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="active_tab" value="face-tab">
                    <div class="grid grid-cols-12 gap-6">
                        <!-- Face Price, Status & Subtitle -->
                        <div class="col-span-12 sm:col-span-4 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700">Face Reading Status</label>
                            <select name="isFaceReadingActive" class="form-select">
                                <option value="1" {{ ($flags['isFaceReadingActive'] ?? '1') == '1' ? 'selected' : '' }}>✅ Active in User App</option>
                                <option value="0" {{ ($flags['isFaceReadingActive'] ?? '1') == '0' ? 'selected' : '' }}>❌ Inactive</option>
                            </select>
                        </div>
                        <div class="col-span-12 sm:col-span-4 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700">Face Reading Price (₹)</label>
                            <input type="number" step="0.01" name="faceReadingPrice" class="form-control" value="{{ $flags['faceReadingPrice'] ?? '299' }}" required>
                        </div>
                        <div class="col-span-12 sm:col-span-4 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700">Card Subtitle / Text</label>
                            <input type="text" name="faceReadingSubtitle" class="form-control" value="{{ $flags['faceReadingSubtitle'] ?? 'Face Reading, Features' }}" placeholder="Face Reading, Features">
                            <div class="text-[11px] text-slate-500 mt-1">১ম ছবির মতো নামের নিচে প্রদর্শিত লেখা।</div>
                        </div>

                        <!-- Face Reading Profile Image (App Card Avatar Image) -->
                        <div class="col-span-12 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                                <span>🖼️ Face Reading Profile Image (Home Screen Icon)</span>
                            </label>
                            <div class="text-[11px] text-slate-500 mb-3">
                                This image will appear inside the icon circle for <strong>Face Reading AI</strong> on the mobile app home screen. Any image format is accepted.
                            </div>
                            <div class="flex items-center space-x-4">
                                <div class="relative w-16 h-16 rounded-full border-2 border-primary/40 overflow-hidden bg-white shadow-sm flex items-center justify-center flex-shrink-0">
                                    <span id="face-profile-placeholder" class="text-2xl {{ !empty($flags['faceReadingProfileImage']) ? 'hidden' : '' }}">👤</span>
                                    <img id="face-profile-preview" 
                                         src="{{ !empty($flags['faceReadingProfileImage']) ? $formatSettingImg($flags['faceReadingProfileImage']) : '' }}" 
                                         alt="Face Profile" 
                                         class="w-full h-full object-cover {{ empty($flags['faceReadingProfileImage']) ? 'hidden' : '' }}" 
                                         onerror="this.classList.add('hidden'); const p = document.getElementById('face-profile-placeholder'); if (p) p.classList.remove('hidden');">
                                </div>
                                <div class="flex-1">
                                    <input type="file" name="face_profile_image" accept="image/*" class="form-control form-control-sm bg-white cursor-pointer text-xs py-1" onchange="previewSingleAvatar(this, 'face-profile-preview', 'face-profile-placeholder')">
                                    @if (!empty($flags['faceReadingProfileImage']))
                                        <div class="mt-1.5">
                                            <button type="button" onclick="deleteProfileAvatar('face')" class="text-xs text-danger hover:underline font-semibold flex items-center">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5 mr-1"></i> Remove Image (Reset to default 👤)
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Multiple Banner Images Upload with Direct Upload Button -->
                        <div class="col-span-12 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                                <span>🖼️ Face Reading Banners (Upload Multiple Images)</span>
                                <span class="text-xs font-normal text-slate-500">Formats: JPG, PNG, WEBP (Max 10MB each)</span>
                            </label>
                            
                            <!-- Compact Input Row -->
                            <div class="flex items-center gap-2 mt-1">
                                <input type="file" id="face_banner_input" name="face_images[]" class="form-control form-control-sm bg-white cursor-pointer w-full sm:w-auto text-xs py-1" multiple accept="image/*" onchange="handleBannerFileSelect(this, 'face')">
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1">Select one or multiple images to display in the customer mobile app carousel.</div>

                            <!-- Selected Images Instant Live Preview Container (Compact & Natural Ratio) -->
                            <div id="face-preview-container" class="mt-2.5 pt-2 border-t border-slate-200 hidden">
                                <div class="text-[11px] font-semibold text-primary mb-1.5 flex items-center">
                                    <i data-lucide="image" class="w-3.5 h-3.5 mr-1"></i> Selected Images Ready for Upload (click ✕ to remove):
                                </div>
                                <div id="face-preview-list" class="flex flex-wrap gap-2.5"></div>
                            </div>

                            <!-- Uploaded Face Banners Gallery (Compact & Clean with Clear Delete Button) -->
                            @if ($faceBanners->count() > 0)
                                <div class="mt-2.5 pt-2 border-t border-slate-200">
                                    <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Currently Uploaded Banners ({{ $faceBanners->count() }}):</div>
                                    <div class="flex flex-wrap gap-2.5">
                                        @foreach ($faceBanners as $banner)
                                            <div class="w-32 border border-slate-200 rounded-md p-1 bg-white shadow-sm flex flex-col items-center">
                                                <div class="w-full h-20 bg-slate-50 rounded flex items-center justify-center overflow-hidden">
                                                    <img src="{{ $banner->image_url }}" alt="Banner" class="max-h-full max-w-full object-contain" onerror="this.onerror=null;this.src='{{ asset('public/' . ltrim($banner->image, '/')) }}';">
                                                </div>
                                                <button type="button" onclick="deleteBannerItem({{ $banner->id }})" class="btn btn-xs btn-outline-danger w-full mt-1.5 py-0.5 text-[11px] flex items-center justify-center" title="Delete banner">
                                                    <i data-lucide="trash-2" class="w-3 h-3 mr-1"></i> Delete
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Single Unified Save Button at the end of Face Settings -->
                        <div class="col-span-12 flex justify-end pt-2">
                            <button type="submit" class="btn btn-primary px-8 py-2.5 font-semibold shadow-md">
                                <i data-lucide="save" class="w-4 h-4 mr-2"></i> Save Face Reading Settings
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Face "What It Reveals" Section -->
                <div class="mt-8 pt-6 border-t">
                    <div class="flex flex-col sm:flex-row items-center justify-between mb-4">
                        <div>
                            <h3 class="text-base font-bold text-indigo-800 flex items-center">
                                👤 "What It Reveals" - Face Reading Cards ({{ $faceContents->count() }})
                            </h3>
                            <p class="text-xs text-slate-500 mt-1">Manage the informative headings and descriptions displayed on the Face scanner screen.</p>
                        </div>
                        <button type="button" onclick="document.getElementById('add-face-reveal-section').scrollIntoView({behavior: 'smooth'})" class="btn btn-sm btn-outline-primary mt-2 sm:mt-0">
                            <i data-lucide="plus" class="w-4 h-4 mr-1"></i> + Add Face Reveal Section
                        </button>
                    </div>

                    <!-- Face Reveals Table -->
                    <div class="overflow-x-auto mb-6">
                        <table class="table table-bordered table-hover">
                            <thead class="bg-slate-100">
                                <tr>
                                    <th class="w-48">Heading (Title)</th>
                                    <th>Description</th>
                                    <th class="w-20 text-center">Order</th>
                                    <th class="w-24 text-center">Status</th>
                                    <th class="w-32 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($faceContents as $item)
                                    <tr>
                                        <form method="POST" action="{{ route('admin.aiReadingUpdateContent', $item->id) }}">
                                            @csrf
                                            <td>
                                                <input type="text" name="title" class="form-control text-xs font-semibold" value="{{ $item->title }}" required>
                                            </td>
                                            <td>
                                                <textarea name="description" rows="2" class="form-control text-xs" required>{{ $item->description }}</textarea>
                                            </td>
                                            <td>
                                                <input type="number" name="display_order" class="form-control text-xs text-center" value="{{ $item->display_order }}">
                                            </td>
                                            <td>
                                                <select name="is_active" class="form-select text-xs">
                                                    <option value="1" {{ $item->is_active ? 'selected' : '' }}>On</option>
                                                    <option value="0" {{ !$item->is_active ? 'selected' : '' }}>Off</option>
                                                </select>
                                            </td>
                                            <td class="text-center">
                                                <button type="submit" class="btn btn-xs btn-primary mr-1" title="Save changes">Save</button>
                                                <button type="button" onclick="deleteContentItem({{ $item->id }})" class="btn btn-xs btn-outline-danger" title="Delete">✕</button>
                                            </td>
                                        </form>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Add New Face Reveal Section Form -->
                    <div id="add-face-reveal-section" class="box p-4 border rounded bg-slate-50">
                        <h4 class="font-bold text-indigo-800 text-sm mb-3">+ Add New Face Heading & Description</h4>
                        <form method="POST" action="{{ route('admin.aiReadingStoreContent') }}" class="grid grid-cols-12 gap-4">
                            @csrf
                            <input type="hidden" name="type" value="face">
                            <div class="col-span-12 sm:col-span-5">
                                <label class="form-label text-xs font-semibold">Heading / Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control text-xs" placeholder="e.g. Eyebrows (Bhrumadhya)" required>
                            </div>
                            <div class="col-span-12 sm:col-span-2">
                                <label class="form-label text-xs font-semibold">Order</label>
                                <input type="number" name="display_order" class="form-control text-xs" placeholder="Auto">
                            </div>
                            <div class="col-span-12">
                                <label class="form-label text-xs font-semibold">Description <span class="text-danger">*</span></label>
                                <textarea name="description" rows="2" class="form-control text-xs" placeholder="Describe what this face feature reveals in Vedic Face Reading..." required></textarea>
                            </div>
                            <div class="col-span-12 flex justify-end">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i data-lucide="plus-circle" class="w-4 h-4 mr-1"></i> Add Face Section
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- 3. AI VISION API TAB (NO WHAT IT REVEALS) -->
            <!-- ========================================== -->
            <div id="ai-api-tab" class="tab-pane" role="tabpanel">
                <form method="POST" action="{{ route('admin.aiReadingUpdateSettings') }}">
                    @csrf
                    <input type="hidden" name="active_tab" value="ai-api-tab">
                    <div class="grid grid-cols-12 gap-6">
                        <div class="col-span-12 sm:col-span-4 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700">Vision AI Provider</label>
                            <select name="aiVisionProvider" class="form-select">
                                <option value="gemini" {{ ($flags['aiVisionProvider'] ?? 'gemini') == 'gemini' ? 'selected' : '' }}>Google Gemini 1.5 Flash (Free / Recommended)</option>
                                <option value="openai" {{ ($flags['aiVisionProvider'] ?? 'gemini') == 'openai' ? 'selected' : '' }}>OpenAI GPT-4o Vision</option>
                            </select>
                        </div>
                        <div class="col-span-12 sm:col-span-8 box p-4 border rounded bg-slate-50">
                            <label class="form-label font-bold text-slate-700">AI Vision API Key</label>
                            <input type="text" name="aiVisionApiKey" class="form-control" value="{{ $flags['aiVisionApiKey'] ?? '' }}" placeholder="Paste your Gemini (AIzaSy... / AQ...) or OpenAI (sk-proj-...) API Key">
                            <div class="text-xs text-slate-500 mt-2">
                                💡 <strong>Google Gemini Key:</strong> সম্পূর্ণ ফ্রিতে <a href="https://aistudio.google.com" target="_blank" class="text-primary underline font-medium">Google AI Studio</a> থেকে নেওয়া যায়।<br>
                                💡 <strong>OpenAI Key:</strong> <a href="https://platform.openai.com" target="_blank" class="text-primary underline font-medium">OpenAI Platform</a> থেকে নেওয়া যায় (শুরু হয় <code>sk-proj-...</code>)।
                            </div>
                        </div>

                        <div class="col-span-12 flex justify-end pt-3">
                            <button type="submit" class="btn btn-primary px-8 font-semibold">
                                <i data-lucide="save" class="w-4 h-4 mr-2"></i> Save AI Vision Key
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hidden Form for Banner Deletion -->
    <form id="delete-banner-form" method="POST" action="" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <!-- Hidden Form for Content Card Deletion -->
    <form id="delete-content-form" method="POST" action="" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <!-- Hidden Form for Profile Avatar Deletion -->
    <form id="delete-profile-form" method="POST" action="" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <script>
        function deleteProfileAvatar(type) {
            if (confirm('Are you sure you want to remove the ' + type + ' reading avatar and reset to default?')) {
                const form = document.getElementById('delete-profile-form');
                form.action = "{{ url('admin/ai-reading/profile-image') }}/" + type;
                form.submit();
            }
        }

        function previewSingleAvatar(input, imgId, placeholderId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById(imgId);
                    const placeholder = document.getElementById(placeholderId);
                    if (img) {
                        img.src = e.target.result;
                        img.classList.remove('hidden');
                    }
                    if (placeholder) {
                        placeholder.classList.add('hidden');
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        function deleteBannerItem(id) {
            if (confirm('Are you sure you want to delete this banner image?')) {
                const form = document.getElementById('delete-banner-form');
                form.action = "{{ url('admin/ai-reading/banners') }}/" + id;
                form.submit();
            }
        }

        function deleteContentItem(id) {
            if (confirm('Are you sure you want to delete this reveal section?')) {
                const form = document.getElementById('delete-content-form');
                form.action = "{{ url('admin/ai-reading/content') }}/" + id;
                form.submit();
            }
        }

        // Store selected files to allow removing individual items before upload
        const selectedFilesStore = {
            palm: [],
            face: []
        };

        function handleBannerFileSelect(input, type) {
            if (!input.files || input.files.length === 0) return;
            const newFiles = Array.from(input.files);
            newFiles.forEach(file => {
                const exists = selectedFilesStore[type].some(f => f.name === file.name && f.size === file.size);
                if (!exists) {
                    selectedFilesStore[type].push(file);
                }
            });

            // Sync with file input using DataTransfer
            const el = document.getElementById(type + '_banner_input');
            if (el && window.DataTransfer) {
                const dt = new DataTransfer();
                selectedFilesStore[type].forEach(file => dt.items.add(file));
                el.files = dt.files;
            }

            renderSelectedPreviews(type);
        }

        function removeSelectedFile(type, index) {
            selectedFilesStore[type].splice(index, 1);

            // Sync with file input using DataTransfer
            const input = document.getElementById(type + '_banner_input');
            if (input) {
                const dt = new DataTransfer();
                selectedFilesStore[type].forEach(file => dt.items.add(file));
                input.files = dt.files;
            }

            renderSelectedPreviews(type);
        }

        function renderSelectedPreviews(type) {
            const container = document.getElementById(type + '-preview-container');
            const list = document.getElementById(type + '-preview-list');
            const btnText = document.getElementById(type + '-upload-btn-text');
            const files = selectedFilesStore[type];

            if (!container || !list) return;
            list.innerHTML = '';

            if (files && files.length > 0) {
                container.classList.remove('hidden');
                if (btnText) {
                    btnText.innerText = 'Upload ' + files.length + ' Banner(s) & Save';
                }

                files.forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const card = document.createElement('div');
                        card.className = 'relative w-32 border border-slate-200 rounded-md p-1 bg-white shadow-sm flex flex-col items-center';

                        // Delete / Remove button on preview
                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'absolute -top-1.5 -right-1.5 bg-red-600 hover:bg-red-700 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs shadow z-10 font-bold';
                        removeBtn.title = 'Remove this image';
                        removeBtn.innerHTML = '✕';
                        removeBtn.onclick = function() { removeSelectedFile(type, index); };

                        // Image container with natural aspect ratio (object-contain)
                        const imgBox = document.createElement('div');
                        imgBox.className = 'w-full h-20 bg-slate-50 rounded flex items-center justify-center overflow-hidden';

                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = file.name;
                        img.className = 'max-h-full max-w-full object-contain';

                        imgBox.appendChild(img);

                        // File info
                        const infoBox = document.createElement('div');
                        infoBox.className = 'w-full text-center mt-1';

                        const nameDiv = document.createElement('div');
                        nameDiv.className = 'text-[10px] font-medium text-slate-700 truncate px-1';
                        nameDiv.innerText = file.name;
                        nameDiv.title = file.name;

                        const sizeDiv = document.createElement('div');
                        sizeDiv.className = 'text-[9px] text-green-600 font-bold';
                        const sizeKb = (file.size / 1024).toFixed(0);
                        sizeDiv.innerText = '✓ Ready (' + (sizeKb > 1024 ? (sizeKb / 1024).toFixed(1) + ' MB' : sizeKb + ' KB') + ')';

                        infoBox.appendChild(nameDiv);
                        infoBox.appendChild(sizeDiv);

                        card.appendChild(removeBtn);
                        card.appendChild(imgBox);
                        card.appendChild(infoBox);
                        list.appendChild(card);
                    };
                    reader.readAsDataURL(file);
                });
            } else {
                container.classList.add('hidden');
                if (btnText) {
                    btnText.innerText = 'Upload Banners & Save';
                }
            }
        }

        // Bulletproof Tab Switching: ensures "What It Reveals" only displays in Palm and Face tabs
        function activateTab(tabId) {
            if (!tabId) tabId = '#palm-tab';
            if (!tabId.startsWith('#')) tabId = '#' + tabId;

            // 1. Hide all tab pane containers explicitly
            document.querySelectorAll('.tab-pane').forEach(function(pane) {
                pane.classList.remove('active');
                pane.style.display = 'none';
            });

            // 2. Reset active tab buttons
            document.querySelectorAll('[data-tw-toggle="pill"]').forEach(function(btn) {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            });

            // 3. Display the target tab pane
            const targetPane = document.querySelector(tabId);
            if (targetPane) {
                targetPane.classList.add('active');
                targetPane.style.display = 'block';
            }

            // 4. Highlight the target tab button
            const targetBtn = document.querySelector('[data-tw-target="' + tabId + '"]');
            if (targetBtn) {
                targetBtn.classList.add('active');
                targetBtn.setAttribute('aria-selected', 'true');
            }

            // 5. Persist state
            localStorage.setItem('ai_reading_active_tab', tabId);
            if (history.replaceState) {
                history.replaceState(null, null, tabId);
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            const hash = window.location.hash;
            const savedTab = hash || localStorage.getItem('ai_reading_active_tab') || '#palm-tab';
            activateTab(savedTab);
        });
    </script>
@endsection
