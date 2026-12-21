@extends('../layout/' . $layout)

@section('subhead')
    <title>Astro AI Settings</title>
@endsection

@section('subcontent')
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">🤖 Astro AI Chat Management & Settings</h2>
        <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
            <a href="{{ route('admin.astroAiChatHistory') }}" class="btn btn-outline-primary shadow-sm flex items-center">
                <i data-lucide="message-square" class="w-4 h-4 mr-1.5"></i> View Astro AI Chat History
            </a>
        </div>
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
        $profileImgUrl = $astroAi->image ? $formatSettingImg($astroAi->image) : null;
    @endphp

    <div class="intro-y box p-5 mt-5">
        <form method="POST" action="{{ route('admin.astroAiUpdateSettings') }}" enctype="multipart/form-data">
            @csrf
            <div class="grid grid-cols-12 gap-6">

                <!-- 1. Astro AI Status -->
                <div class="col-span-12 sm:col-span-6 box p-4 border rounded bg-slate-50">
                    <label class="form-label font-bold text-slate-700">Astro AI Status</label>
                    <select name="is_active" class="form-select">
                        <option value="1" {{ ($astroAi->is_active ?? true) ? 'selected' : '' }}>✅ Active in User App</option>
                        <option value="0" {{ !($astroAi->is_active ?? true) ? 'selected' : '' }}>❌ Inactive (Temporarily Closed)</option>
                    </select>
                    <div class="text-[11px] text-slate-500 mt-1.5">When active, Astro AI is visible to users on the mobile customer app.</div>
                </div>

                <!-- 2. Chat Charge (Price per min) -->
                <div class="col-span-12 sm:col-span-6 box p-4 border rounded bg-slate-50">
                    <label class="form-label font-bold text-slate-700">
                        Chat Charge (₹ / min) <span class="text-danger">*</span>
                    </label>
                    <input type="number" step="0.01" name="chat_charge" class="form-control" value="{{ $astroAi->chat_charge ?? '10' }}" required>
                    <div class="text-[11px] text-slate-500 mt-1.5">Per-minute rate directly shown in the app badge (e.g. ₹10/min, ₹15/min).</div>
                </div>

                <!-- 3. Chatbot Name -->
                <div class="col-span-12 sm:col-span-6 box p-4 border rounded bg-slate-50">
                    <label class="form-label font-bold text-slate-700">
                        Chatbot Display Name <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="name" class="form-control" value="{{ $astroAi->name ?? 'Astro AI' }}" required>
                    <div class="text-[11px] text-slate-500 mt-1.5">Name displayed to customers on the AI Astrologers list and chat screen.</div>
                </div>

                <!-- 4. Profile Avatar Image -->
                <div class="col-span-12 sm:col-span-6 box p-4 border rounded bg-slate-50">
                    <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                        <span>👤 Astro AI Profile Avatar (Single Image)</span>
                        <span class="text-xs font-normal text-slate-500">Max 20MB</span>
                    </label>
                    <div class="text-[11px] text-slate-500 mb-2.5">
                        Avatar image shown on cards and in the chat header.
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="relative w-16 h-16 rounded-full border-2 border-primary/40 overflow-hidden bg-white shadow-sm flex items-center justify-center flex-shrink-0">
                            <span id="astro-profile-placeholder" class="text-2xl {{ !empty($profileImgUrl) ? 'hidden' : '' }}">🤖</span>
                            <img id="astro-profile-preview" 
                                 src="{{ $profileImgUrl ?? '' }}" 
                                 alt="Astro AI Avatar" 
                                 class="w-full h-full object-cover {{ empty($profileImgUrl) ? 'hidden' : '' }}" 
                                 onerror="this.classList.add('hidden'); const p = document.getElementById('astro-profile-placeholder'); if (p) p.classList.remove('hidden');">
                        </div>
                        <div class="flex-1">
                            <input type="file" name="image" accept="image/*" class="form-control form-control-sm bg-white cursor-pointer text-xs py-1" onchange="previewSingleAvatar(this, 'astro-profile-preview', 'astro-profile-placeholder')">
                            @if (!empty($astroAi->image))
                                <div class="mt-1.5">
                                    <button type="button" onclick="deleteProfileAvatar()" class="text-xs text-danger hover:underline font-semibold flex items-center">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5 mr-1"></i> Reset Avatar to Default
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Astro AI Subtitle / Skills (Card Subtitle on Home Screen) -->
                <div class="col-span-12 box p-4 border rounded bg-slate-50">
                    <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                        <span>🏷️ Astro AI Subtitle / Skills (হোম স্ক্রিন কার্ডে নামের নিচে যা দেখাবে)</span>
                        <span class="text-xs font-normal text-slate-500">e.g. Palmistry, Lines বা Vedic Astrology, Kundli</span>
                    </label>
                    <div class="text-[11px] text-slate-500 mb-2">
                        💡 <strong>কাস্টমার অ্যাপ হোম স্ক্রিন:</strong> ১ম ছবির মতো কার্ডে <strong>Astro AI</strong> নামের ঠিক নিচে এই লেখাটি প্রদর্শিত হবে (যেমন Palm Reading AI-এর নিচে <code>Palmistry, Lines</code> রয়েছে)। আপনি নিজের ইচ্ছামতো যেকোনো লেখা টাইপ করতে পারেন অথবা নিচের স্কিলগুলোতে ক্লিক করে সরাসরি যোগ করতে পারেন:
                    </div>
                    <input type="text" id="astro_ai_skills_input" name="skills" class="form-control" value="{{ $currentSkillsText ?? 'Tarot Reading, Numerology, Vedic Astrology' }}" placeholder="e.g. Palmistry, Lines or Vedic Astrology, Kundli, Tarot">
                    
                    <!-- Quick-add skill badges -->
                    @if (isset($availableSkills) && count($availableSkills) > 0)
                        <div class="flex flex-wrap gap-1.5 mt-2.5 items-center">
                            <span class="text-[11px] font-semibold text-slate-600 mr-1">দ্রুত যোগ করুন (Quick Add):</span>
                            @foreach ($availableSkills as $skill)
                                <button type="button" onclick="appendSkillToInput('{{ addslashes($skill->name) }}')" class="badge bg-amber-100 text-amber-900 hover:bg-amber-200 border border-amber-300 rounded px-2 py-0.5 text-[11px] font-medium transition cursor-pointer">
                                    + {{ $skill->name }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- 5. Multiple Banners Upload -->
                <div class="col-span-12 box p-4 border rounded bg-slate-50">
                    <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                        <span>🖼️ Astro AI Chat Banners (Upload Multiple Images)</span>
                        <span class="text-xs font-normal text-slate-500">Formats: JPG, PNG, WEBP (Max 10MB each)</span>
                    </label>
                    
                    <!-- Compact Input Row -->
                    <div class="flex items-center gap-2 mt-1">
                        <input type="file" id="astro_banner_input" name="banners[]" class="form-control form-control-sm bg-white cursor-pointer w-full sm:w-auto text-xs py-1" multiple accept="image/*" onchange="handleBannerFileSelect(this)">
                    </div>
                    <div class="text-[11px] text-slate-500 mt-1">
                        Select one or multiple banner images to display in the customer mobile app carousel. Images auto-slide every 2.2 seconds.
                    </div>

                    <!-- Selected Images Instant Live Preview Container -->
                    <div id="astro-preview-container" class="mt-2.5 pt-2 border-t border-slate-200 hidden">
                        <div class="text-[11px] font-semibold text-primary mb-1.5 flex items-center">
                            <i data-lucide="image" class="w-3.5 h-3.5 mr-1"></i> Selected Images Ready for Upload (click ✕ to remove):
                        </div>
                        <div id="astro-preview-list" class="flex flex-wrap gap-2.5"></div>
                    </div>

                    <!-- Uploaded Banners Gallery -->
                    @if ($banners->count() > 0)
                        <div class="mt-2.5 pt-2 border-t border-slate-200">
                            <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Currently Uploaded Banners ({{ $banners->count() }}):</div>
                            <div class="flex flex-wrap gap-2.5">
                                @foreach ($banners as $banner)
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

                <!-- 6. Mobile Customer App Screen Text Settings (Image 2 - স্ক্রিনের লেখা পরিবর্তন) -->
                <div class="col-span-12 box p-4 border rounded bg-slate-50">
                    <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                        <span>📱 Customer App Screen Text Manager (অ্যাপ স্ক্রিনের লেখা পরিবর্তন)</span>
                    </label>
                    <div class="text-[11px] text-slate-500 mb-3">
                        কাস্টমার মোবাইল অ্যাপের চ্যাট স্ক্রিনে যে লেখাগুলো প্রদর্শিত হয়, তা এখান থেকে নিজের ইচ্ছামতো পরিবর্তন করতে পারবেন:
                    </div>
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 sm:col-span-6">
                            <label class="form-label text-xs font-semibold text-slate-600">Header Title (স্ক্রিনের মূল হেডিং)</label>
                            <input type="text" name="astroAiScreenTitle" class="form-control text-xs" value="{{ $flags['astroAiScreenTitle'] ?? 'Chat with Astro AI' }}" placeholder="Chat with Astro AI">
                        </div>
                        <div class="col-span-12 sm:col-span-6">
                            <label class="form-label text-xs font-semibold text-slate-600">Header Subtitle (সাব-হেডিং)</label>
                            <input type="text" name="astroAiScreenSubtitle" class="form-control text-xs" value="{{ $flags['astroAiScreenSubtitle'] ?? 'Get instant answers to all your Astrology-related questions' }}" placeholder="Get instant answers...">
                        </div>
                        <div class="col-span-12 sm:col-span-6">
                            <label class="form-label text-xs font-semibold text-slate-600">Banner Card Title (ব্যানার বক্সের টাইটেল)</label>
                            <input type="text" name="astroAiBannerTitle" class="form-control text-xs" value="{{ $flags['astroAiBannerTitle'] ?? 'Astroremedys AI Chat' }}" placeholder="Astroremedys AI Chat">
                        </div>
                        <div class="col-span-12 sm:col-span-6">
                            <label class="form-label text-xs font-semibold text-slate-600">Banner Card Subtitle (ব্যানার বক্সের সাবটাইটেল)</label>
                            <input type="text" name="astroAiBannerSubtitle" class="form-control text-xs" value="{{ $flags['astroAiBannerSubtitle'] ?? 'Your 24/7 Personalized Astrology Guide' }}" placeholder="Your 24/7 Personalized...">
                        </div>
                        <div class="col-span-12 sm:col-span-6">
                            <label class="form-label text-xs font-semibold text-slate-600">Feature Card Title (ফিচার কার্ডের নাম)</label>
                            <input type="text" name="astroAiCardTitle" class="form-control text-xs" value="{{ $flags['astroAiCardTitle'] ?? 'Start Your Astro AI Chat' }}" placeholder="Start Your Astro AI Chat">
                        </div>
                        <div class="col-span-12 sm:col-span-6">
                            <label class="form-label text-xs font-semibold text-slate-600">Feature Card Subtitle (ফিচার কার্ডের বর্ণনা)</label>
                            <input type="text" name="astroAiCardSubtitle" class="form-control text-xs" value="{{ $flags['astroAiCardSubtitle'] ?? 'Ask about your career, love, finance, health, or any life question.' }}" placeholder="Ask about your career...">
                        </div>
                        <div class="col-span-12 sm:col-span-6">
                            <label class="form-label text-xs font-semibold text-slate-600">Chat Button Label (বাটনের টেক্সট)</label>
                            <input type="text" name="astroAiButtonText" class="form-control text-xs" value="{{ $flags['astroAiButtonText'] ?? 'Chat with Astro AI' }}" placeholder="Chat with Astro AI">
                        </div>
                    </div>
                </div>

                <!-- 7. System Instruction (Hidden AI Prompt - চ্যাটবটের ব্যাকগ্রাউন্ড নির্দেশিকা) -->
                <div class="col-span-12 box p-4 border rounded bg-slate-50">
                    <label class="form-label font-bold text-slate-700 flex flex-wrap items-center justify-between mb-1">
                        <span>🧠 System Instruction (Hidden Background AI Prompt)</span>
                    </label>
                    <div class="text-[11px] text-slate-500 mb-2">
                        💡 <strong>এটি স্ক্রিনে দেখায় না:</strong> এটি হলো AI চ্যাটবটকে দেওয়া ব্যাকগ্রাউন্ড ইনস্ট্রাকশন (গোপন প্রম্পট), যা পড়ে চ্যাটবট ইউজারের জন্মছক বিশ্লেষণ করে বৈদিক জ্যোতিষীর মতো উত্তর দেয়।
                    </div>
                    <textarea name="system_intruction" rows="5" class="form-control text-xs" placeholder="You are a helpful Vedic Astrology AI...">{{ $astroAi->system_intruction ?? '' }}</textarea>
                </div>

                <!-- Single Unified Save Button at bottom -->
                <div class="col-span-12 flex justify-end pt-2">
                    <button type="submit" class="btn btn-primary px-8 py-2.5 font-semibold shadow-md">
                        <i data-lucide="save" class="w-4 h-4 mr-2"></i> Save Astro AI Settings
                    </button>
                </div>

            </div>
        </form>
    </div>

    <!-- Hidden Form for Banner Deletion -->
    <form id="delete-banner-form" method="POST" action="" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <!-- Hidden Form for Avatar Deletion -->
    <form id="delete-avatar-form" method="POST" action="{{ route('admin.astroAiDeleteProfileImage') }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    <script>
        function appendSkillToInput(skillName) {
            const input = document.getElementById('astro_ai_skills_input');
            if (!input) return;
            let current = input.value.trim();
            if (!current) {
                input.value = skillName;
            } else {
                const parts = current.split(',').map(s => s.trim().toLowerCase());
                if (!parts.includes(skillName.toLowerCase())) {
                    input.value = current + ', ' + skillName;
                }
            }
            input.focus();
        }

        function deleteProfileAvatar() {
            if (confirm('Are you sure you want to reset Astro AI avatar to default?')) {
                document.getElementById('delete-avatar-form').submit();
            }
        }

        function deleteBannerItem(id) {
            if (confirm('Are you sure you want to delete this banner image?')) {
                const form = document.getElementById('delete-banner-form');
                form.action = "{{ url('admin/astro-ai/banners') }}/" + id;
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

        // Selected files store for multiple banner previews
        let selectedBannerFiles = [];

        function handleBannerFileSelect(input) {
            if (!input.files || input.files.length === 0) return;
            const newFiles = Array.from(input.files);
            newFiles.forEach(file => {
                const exists = selectedBannerFiles.some(f => f.name === file.name && f.size === file.size);
                if (!exists) {
                    selectedBannerFiles.push(file);
                }
            });

            syncInputFiles();
            renderSelectedPreviews();
        }

        function syncInputFiles() {
            const input = document.getElementById('astro_banner_input');
            if (input && window.DataTransfer) {
                const dt = new DataTransfer();
                selectedBannerFiles.forEach(file => dt.items.add(file));
                input.files = dt.files;
            }
        }

        function removeSelectedFile(index) {
            selectedBannerFiles.splice(index, 1);
            syncInputFiles();
            renderSelectedPreviews();
        }

        function renderSelectedPreviews() {
            const container = document.getElementById('astro-preview-container');
            const list = document.getElementById('astro-preview-list');

            if (!container || !list) return;
            list.innerHTML = '';

            if (selectedBannerFiles && selectedBannerFiles.length > 0) {
                container.classList.remove('hidden');

                selectedBannerFiles.forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const card = document.createElement('div');
                        card.className = 'relative w-32 border border-slate-200 rounded-md p-1 bg-white shadow-sm flex flex-col items-center';

                        const removeBtn = document.createElement('button');
                        removeBtn.type = 'button';
                        removeBtn.className = 'absolute -top-1.5 -right-1.5 bg-red-600 hover:bg-red-700 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs shadow z-10 font-bold';
                        removeBtn.title = 'Remove this image';
                        removeBtn.innerHTML = '✕';
                        removeBtn.onclick = function() { removeSelectedFile(index); };

                        const imgBox = document.createElement('div');
                        imgBox.className = 'w-full h-20 bg-slate-50 rounded flex items-center justify-center overflow-hidden';

                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.alt = file.name;
                        img.className = 'max-h-full max-w-full object-contain';
                        imgBox.appendChild(img);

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
            }
        }
    </script>
@endsection

