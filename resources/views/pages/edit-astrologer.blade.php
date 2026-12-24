@extends('../layout/' . $layout)

@section('subhead')
@endsection

@section('subcontent')
    <style>
        .avail-wrapper {
            padding: 16px 8px;
        }
        .avail-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 18px 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .avail-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        .avail-title {
            font-size: 15px;
            font-weight: 600;
            color: #1e293b;
            margin: 0;
        }
        .avail-subtitle {
            font-size: 12px;
            color: #64748b;
            margin-top: 2px;
        }
        .avail-pill-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .avail-pill-option {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            cursor: pointer;
            font-size: 13px;
            color: #334155;
            transition: all 0.15s ease;
        }
        .avail-pill-option:hover {
            border-color: #1e40af;
            background: #eff6ff;
        }
        .avail-pill-option input:checked + span {
            font-weight: 600;
            color: #1e3a8a;
        }
        .avail-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .avail-btn-apply {
            background: #1e3a8a;
            color: #ffffff;
            border: 1px solid #1e3a8a;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
        }
        .avail-btn-apply:hover {
            background: #1e40af;
        }
        .avail-btn-clear {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
        }
        .avail-btn-clear:hover {
            background: #e2e8f0;
        }
        .avail-schedule-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 14px;
        }
        .avail-day-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 14px;
            background: #f8fafc;
        }
        .avail-day-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .avail-day-name {
            font-size: 14px;
            font-weight: 600;
            color: #0f172a;
        }
        .avail-btn-add-shift {
            background: #ffffff;
            color: #1e3a8a;
            border: 1px solid #93c5fd;
            padding: 3px 10px;
            border-radius: 5px;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
        }
        .avail-btn-add-shift:hover {
            background: #eff6ff;
        }
        .avail-shift-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            margin-top: 8px;
        }
        .avail-shift-row:first-child {
            margin-top: 0;
        }
        .avail-time-col {
            flex: 1;
            min-width: 115px;
        }
        .avail-time-label {
            display: block;
            font-size: 11px;
            font-weight: 500;
            color: #64748b;
            margin-bottom: 3px;
        }
        .avail-time-input {
            width: 100%;
            height: 36px;
            padding: 4px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            font-size: 13px;
            color: #1e293b;
        }
        .avail-btn-remove {
            height: 36px;
            width: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #fff1f2;
            color: #e11d48;
            border: 1px solid #fecdd3;
            border-radius: 6px;
            font-size: 13px;
            cursor: pointer;
            flex-shrink: 0;
        }
        .avail-btn-remove:hover {
            background: #ffe4e6;
        }
    </style>
    <div class="loader"></div>
    <form id="editastrologer" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="grid grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 overflow-auto lg:overflow-visible ">
            </div>
        </div>
        
        <!-- BEGIN: Profile Info -->
        <div class="intro-y box  pt-5 mt-5">
            <div id="link-tab" class="p-3">
                <button type="submit"class="btn btn-primary shadow-md mr-2 d-inline addbtn">Save
                </button>
                <ul class="nav nav-link-tabs" role="tablist">
                    <li id="example-1-tab" class="nav-item flex-1" role="presentation">
                        <button class="nav-link w-full py-2 active" data-tw-toggle="pill" data-tw-target="#example-tab-1"
                            type="button" role="tab" aria-controls="example-tab-1" aria-selected="true">
                            Personal Detail
                        </button>
                    </li>
                    <li id="example-2-tab" class="nav-item flex-1" role="presentation">
                        <button class="nav-link w-full py-2" data-tw-toggle="pill" data-tw-target="#example-tab-2"
                            type="button" role="tab" aria-controls="example-tab-2" aria-selected="false">
                            Skill Detail
                        </button>
                    </li>
                    <li id="example-5-tab" class="nav-item flex-1" role="presentation">
                        <button class="nav-link w-full py-2" data-tw-toggle="pill" data-tw-target="#example-tab-5"
                            type="button" role="tab" aria-controls="example-tab-5" aria-selected="false">
                            Bank Details
                        </button>
                    </li>

                    <li id="example-4-tab" class="nav-item flex-1" role="presentation">
                        <button class="nav-link w-full py-2" data-tw-toggle="pill" data-tw-target="#example-tab-4"
                            type="button" role="tab" aria-controls="example-tab-4" aria-selected="false">
                            Availability
                        </button>
                    </li>
                    <li id="example-6-tab" class="nav-item flex-1" role="presentation">
                        <button class="nav-link w-full py-2" data-tw-toggle="pill"
                            data-tw-target="#example-tab-6" type="button" role="tab"
                            aria-controls="example-tab-6" aria-selected="false">
                            Services
                        </button>
                    </li>
                </ul>

                <div class="tab-content mt-5 editastrologertab">
                     <div id="example-tab-1" class="tab-pane leading-relaxed active" role="tabpanel"
                        aria-labelledby="example-1-tab">
                        <div class="input">
                            <div>
                                <input type="hidden" name="id" id="id" class="form-control"
                                    placeholder="Customer Name" value="{{ $astrologer['id'] }}">
                                <label for="regular-form-1" class="form-label">Name</label>
                                <input type="text" name="name" id="name" class="form-control"
                                    placeholder="{{ucfirst($professionTitle)}} Name" value="{{ $astrologer['name'] }}"
                                    onkeypress="return Validate(event);" >
                            </div>
                        </div>
                        <div class="input mt-3">
                            <div>
                                <label for="displayName" class="form-label">Display Name</label>
                                <input type="text" name="displayName" id="displayName" class="form-control"
                                    placeholder="{{ucfirst($professionTitle)}} Display Name" value="{{ $astrologer['displayName'] ?? '' }}"
                                    onkeypress="return Validate(event);" >
                            </div>
                        </div>
                        <div class="input mt-3">
                            <div>
                                <label for="regular-form-1" class="form-label">Email</label>
                                <input type="text" name="email" id="email" class="form-control"
                                    placeholder="{{ucfirst($professionTitle)}} Email" onkeypress="return validateJavascript(event);" value="{{ $astrologer['email'] }}" >
                            </div>
                        </div>
                        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    {{-- <div> --}}
                                        <label for="regular-form-1" class="form-label">Mobile Number</label>

                                        <div class="input-group">
                                            <input type="text" id="countryCode1" value="{{ $astrologer['countryCode'] }}" placeholder="+91" name="countryCode"
                                            class="form-control rounded-left" style="max-width: 60px;"  oninput="this.value = this.value.replace(/[^0-9\+]/g, '').replace(/^(\+?)(\d{1,4})$/, '$1$2')"
                                            title="Country code should be a number, optionally prefixed with '+'." maxlength="5" onkeypress="return validateJavascript(event);">

                                        <input type="text" name="contactNo" id="contactNo" class="form-control"
                                            placeholder="ContactNo" value="{{ $astrologer['contactNo'] }}" >
                                    </div>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="title" class="form-label">Country</label>
                                        <select name="country" class="form-control select2 country"
                                            data-placeholder="Choose Your country" {{ !empty($astrologer['country']) ? 'disabled' : '' }}>
                                            <option>Select Country</option>
                                            @foreach ($country as $countryName)
                                                <option value={{ $countryName->nicename }} {{ $astrologer['country'] == $countryName->nicename ? 'selected' : '' }}>
                                                    {{ $countryName->nicename }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <label for="address" class="form-label">Address</label>
                                    <textarea name="address" id="address" class="form-control" rows="2"
                                        placeholder="Astrologer Address">{{ $astrologer['address'] ?? '' }}</textarea>
                                </div>
                            </div>



                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Whatsapp Number</label>
                                        <input inputmode="numeric" title="Phone number should contain only 10 digits numbers." 
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="10" onkeypress="return validateJavascript(event);" type="text" name="whatsappNo" id="whatsappNo" class="form-control"
                                            placeholder="whatsapp Number" value="{{ $astrologer['whatsappNo'] }}">
                                    </div>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Aadhar Number</label>
                                        <input inputmode="numeric" title="Aadhar number should contain only 10 digits numbers." 
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="12" onkeypress="return validateJavascript(event);" type="text" name="aadharNo" id="aadharNo" class="form-control"
                                            placeholder="Aadhar Number" value="{{ $astrologer['aadharNo'] }}">
                                    </div>
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Pan Number</label>
                                        <input inputmode="numeric" title="Pan number should contain only 10 digits numbers." 
                                             maxlength="10" onkeypress="return validateJavascript(event);" type="text" name="pancardNo" id="pancardNo" class="form-control"
                                            placeholder="Pan Card Number"  value="{{ $astrologer['pancardNo'] }}">
                                    </div>
                                </div>
                            </div>


                            <div class="intro-y col-span-12 md:col-span-12">
                                <div class="input mt-3">
                                    <label for="loginBio" class="form-label">Profile Summary</label>
                                    <textarea name="loginBio" id="loginBio" class="form-control" rows="4" placeholder="Profile Summary">{{ $astrologer['loginBio'] ?? '' }}</textarea>
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div>
                                    <label for="profile" class="form-label">Profile Image</label>
                                    @php
                                        $profileImage = \App\Helpers\StorageHelper::resolveMediaUrl($astrologer['profileImage'] ?? null, true);
                                    @endphp
                                    @if ($profileImage)
                                        <img id="thumb" width="150px" src="{{ $profileImage }}"
                                            alt="Customer image" onerror="this.style.display='none';" />
                                    @endif
                                    <input type="file" class="mt-2" name="profileImage" id="profileImage"
                                        onchange="preview()" accept="image/*">
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div>
                                    <label for="astro_video" class="form-label">Astrologer Video</label>
                                    @php
                                        $astroVideo = \App\Helpers\StorageHelper::resolveMediaUrl($astrologer['astro_video'] ?? null);
                                    @endphp
                                    @if ($astroVideo)
                                        <video width="260" controls preload="metadata" src="{{ $astroVideo }}"
                                            style="display:block;max-height:320px;" onerror="this.style.display='none';"></video>
                                    @endif
                                    <input type="file" class="mt-2" name="astro_video" accept="video/*">
                                </div>
                            </div>

                            @foreach ($documents as $document)
                            @php
                                $inputName = Str::snake(preg_replace('/[^a-zA-Z0-9]+/', ' ', $document->name));
                                $existingImage = $astrologer[$inputName] ?? null;
                                if (!$existingImage && $inputName === 'aadhar_card_front_page') {
                                    $existingImage = $astrologer['aadhar_card_front']
                                        ?? $astrologer['aadhar_card']
                                        ?? null;
                                } elseif (!$existingImage && $inputName === 'aadhar_card_back_page') {
                                    $existingImage = $astrologer['aadhar_card_back'] ?? null;
                                }
                                // full links are kept; saved files open through the admin-only document route
                                if ($existingImage && !Str::startsWith($existingImage, ['http://', 'https://'])) {
                                    $existingImage = route('admin.astrologer-document', ['filename' => basename($existingImage)]);
                                }
                            @endphp

                                <div class="intro-y col-span-6 md:col-span-6">
                                    <div>
                                        <label for="{{ $inputName }}" class="form-label">{{ $document->name }}</label>
                                        @if($existingImage)
                                            <img id="thumb_{{ $inputName }}" width="150px" src="{{ $existingImage }}"
                                                alt="{{ $document->name }} image" onerror="this.style.display='none';" />
                                        @endif
                                        <input type="file" class="mt-2" name="{{ $inputName }}" id="{{ $inputName }}"
                                            onchange="preview2('{{ $inputName }}')" accept="image/*">
                                    </div>
                                </div>
                            @endforeach

                            <div class="intro-y col-span-12 md:col-span-12 mt-4">
                                <label for="other_images" class="form-label font-medium">Other Images & Videos</label>
                                @php
                                    $existingOtherMedia = $astrologer['other_images'] ?? [];
                                    if (is_string($existingOtherMedia)) {
                                        $existingOtherMedia = json_decode($existingOtherMedia, true) ?? [];
                                    }
                                @endphp
                                @if (!empty($existingOtherMedia) && is_array($existingOtherMedia))
                                    <div class="mb-3">
                                        <div class="text-xs text-slate-500 mb-2 font-medium">Existing Uploaded Media:</div>
                                        <div class="grid grid-cols-12 gap-3">
                                            @foreach ($existingOtherMedia as $idx => $media)
                                                @php
                                                    $mediaPath = is_array($media) ? ($media['path'] ?? ($media['url'] ?? '')) : $media;
                                                    $mediaUrl = is_array($media) ? ($media['url'] ?? ($media['path'] ?? '')) : $media;
                                                    if (!Str::startsWith($mediaUrl, ['http://', 'https://'])) {
                                                        // stored as "public/storage/..."; that full path is what the web server serves
                                                        $mediaUrl = asset(ltrim($mediaUrl, '/'));
                                                    }
                                                    $ext = strtolower(pathinfo(parse_url($mediaPath, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                                                    $isVideo = in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']);
                                                @endphp
                                                <div class="col-span-4 md:col-span-3 border p-2 rounded text-center bg-slate-50 relative">
                                                    @if ($isVideo)
                                                        <video class="w-full h-24 object-cover rounded" controls src="{{ $mediaUrl }}"></video>
                                                    @else
                                                        <img src="{{ $mediaUrl }}" class="w-full h-24 object-cover rounded cursor-pointer" onclick="openImage('{{ $mediaUrl }}')">
                                                    @endif
                                                    <div class="mt-2 text-xs flex items-center justify-center">
                                                        {{-- not "text-danger": the submit handler removes every .text-danger element (old error messages) before reading the form --}}
                                                        <label class="flex items-center cursor-pointer" style="color:#dc2626;">
                                                            <input type="checkbox" name="delete_other_images[]" value="{{ $mediaPath }}" class="mr-1"
                                                                onchange="this.closest('.border').style.opacity = this.checked ? '0.4' : '1';"> Delete
                                                        </label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                <input type="file" class="form-control" name="other_images[]" id="other_images" multiple accept="image/*,video/*" onchange="previewOtherMedia(event)">
                                <div class="text-xs text-slate-500 mt-1">Upload additional photos and videos for the astrologer's gallery.</div>
                                <div id="other_media_preview" class="grid grid-cols-12 gap-3 mt-3"></div>
                            </div>

                        </div>


                    </div>

                    <div id="example-tab-2" class="tab-pane leading-relaxed" role="tabpanel"
                        aria-labelledby="example-2-tab">
                        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="title" class="form-label">Select Gender</label>
                                        <select data-minimum-results-for-search="Infinity" name="gender"
                                            class="form-control select2" data-placeholder="Gender">
                                            <option Value="Female"
                                                {{ $astrologer['gender'] == 'Female' ? 'selected' : '' }}>
                                                Female
                                            </option>
                                            <option Value="Male" {{ $astrologer['gender'] == 'Male' ? 'selected' : '' }}>
                                                Male
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label id="input-group" class="form-label">Birth Date</label>
                                        <input type="date" class="form-control" placeholder="Unit"
                                            aria-describedby="input-group-3" name="birthDate"
                                            value="{{ date('Y-m-d', strtotime($astrologer['birthDate'])) }}" >
                                    </div>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="preview mt-3">
                                    <label for="title" class="form-label">{{ucfirst($professionTitle)}} Specialization</label>
                                    <select name="astrologerCategoryId[]" class="form-control select2 category" multiple
                                        data-placeholder="Choose Your Specialization">
                                        @php $selectedCategories = $astrologer['astrologerCategoryId'] ? explode(',', $astrologer['astrologerCategoryId']) : []; @endphp
                                        @foreach ($astrologerCategory as $categroy)
                                            <option value="{{ $categroy->id }}" {{ in_array($categroy->id, $selectedCategories) ? 'selected' : '' }}>
                                                {{ $categroy->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="preview mt-3">
                                    <label for="title" class="form-label">Astrologer Type</label>
                                    <select name="astrologer_type[]" id="astrologer_type" class="form-control select2" multiple
                                        data-placeholder="Choose Your Astrologer Type" >
                                        @php $selectedTypes = $astrologer['astrologer_type'] ? explode(',', $astrologer['astrologer_type']) : []; @endphp
                                        @foreach ($astrologerType as $type)
                                            <option value="{{ $type->id }}" {{ in_array($type->id, $selectedTypes) ? 'selected' : '' }}>
                                                {{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="preview mt-3">
                                    <label for="title" class="form-label">Language</label>
                                    <select name="languageKnown[]" class="form-control select2 language" multiple
                                        data-placeholder="Choose Language">
                                        @php $selectedLanguages = $astrologer['languageKnown'] ? explode(',', $astrologer['languageKnown']) : []; @endphp
                                        @foreach ($language as $lang)
                                            <option value="{{ $lang->id }}" {{ in_array($lang->id, $selectedLanguages) ? 'selected' : '' }}>
                                                {{ $lang->languageName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                             <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Call Charge (As per Minute In INR)</label>
                                        <input onkeypress="return validateJavascript(event);" type="text" name="charge" id="charge" class="form-control"
                                            placeholder="Call Charge" value="{{ $astrologer['charge'] }}" >
                                    </div>
                                </div>
                            </div>



                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Chat Charge (As per Minute In INR)</label>
                                        <input onkeypress="return validateJavascript(event);" type="text" name="reportRate" id="reportRate" class="form-control"
                                            placeholder="Chat Charge" value="{{ $astrologer['reportRate'] }}" >
                                    </div>
                                </div>
                            </div>



                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Video Call Charge (As per Minute In INR)</label>
                                        <input onkeypress="return validateJavascript(event);" type="text" name="videoCallRate" id="videoCallRate" class="form-control"
                                            placeholder="Video Call Charge" value="{{ $astrologer['videoCallRate'] }}" >
                                    </div>
                                </div>
                            </div>



                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Experience In Years</label>
                                        <input onkeypress="return validateJavascript(event);" type="text" name="experienceInYears" id="experienceInYears"
                                            class="form-control" placeholder="Experience In Years"
                                            value="{{ $astrologer['experienceInYears'] }}" >
                                    </div>
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="flex flex-col sm:flex-row mt-2">
                                    <label for="regular-form-1" class="form-label">Are you working on any other
                                        platform?</label>
                                    <div class="flex flex-col sm:flex-row mt-2">
                                        <div class="form-check mr-2">
                                            <input class="form-check-input" type="radio"
                                                name="isWorkingOnAnotherPlatform" value=1
                                                {{ $astrologer['isWorkingOnAnotherPlatform'] ? 'checked' : '' }}>
                                            <label class="form-check-label" for="radio-switch-4">Yes</label>
                                        </div>
                                        <div class="form-check mr-2 mt-2 sm:mt-0">
                                            <input class="form-check-input" type="radio"
                                                name="isWorkingOnAnotherPlatform" value=0
                                                {{ !$astrologer['isWorkingOnAnotherPlatform'] ? 'checked' : '' }}>
                                            <label class="form-check-label" for="radio-switch-5">No</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="example-tab-5" class="tab-pane leading-relaxed" role="tabpanel"
                    aria-labelledby="example-5-tab">
                    <div class="intro-y grid grid-cols-12 gap-6 mt-5">

                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">IFSC Code</label>
                                    <input 
                                          onkeypress="return validateJavascript(event);" type="text" name="ifscCode" id="ifscCode" class="form-control"
                                        placeholder="IFSC Code"  value="{{ $astrologer['ifscCode'] }}">
                                </div>
                            </div>
                        </div>
                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Bank Name</label>
                                    <input 
                                        onkeypress="return validateJavascript(event);" type="text" name="bankName" id="bankName" class="form-control"
                                        placeholder="Bank Name" value="{{ $astrologer['bankName'] }}">
                                </div>
                            </div>
                        </div>

                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Bank Branch</label>
                                    <input 
                                        onkeypress="return validateJavascript(event);" type="text" name="bankBranch" id="bankBranch" class="form-control"
                                        placeholder="Bank Branch" value="{{ $astrologer['bankBranch'] }}">
                                </div>
                            </div>
                        </div>

                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Account Type</label>
                                    <select data-minimum-results-for-search="Infinity" id="accountType"
                                    name="accountType" class="form-control select"
                                    data-placeholder="Account Type">
                                    
                                        <option value='Savings' {{ in_array(strtolower(old('accountType',  $astrologer['accountType'] ?? '')), ['saving', 'savings']) ? 'selected' : '' }}>
                                            Savings</option>
                                        <option value='Current' {{ strtolower(old('accountType',  $astrologer['accountType'] ?? '')) == 'current' ? 'selected' : '' }}>
                                            Current</option>
                                </select>
                                </div>
                            </div>
                        </div>

                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Bank Account Number</label>
                                    <input inputmode="numeric" 
                                        oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="20" onkeypress="return validateJavascript(event);" type="text" name="accountNumber" id="accountNumber" class="form-control"
                                        placeholder="Bank Account Number"  value="{{ $astrologer['accountNumber'] }}">
                                </div>
                            </div>
                        </div>

                      


                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Account Holder Name</label>
                                    <input 
                                        onkeypress="return validateJavascript(event);" type="text" name="accountHolderName" id="accountHolderName" class="form-control"
                                        placeholder="Account Holder Name" value="{{ $astrologer['accountHolderName'] }}">
                                </div>
                            </div>
                        </div>

                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Upi Id</label>
                                    <input 
                                        onkeypress="return validateJavascript(event);" type="text" name="upi" id="upi" class="form-control"
                                        placeholder="Upi Id" value="{{ $astrologer['upi'] }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>



                    <div id="example-tab-4" class="tab-pane leading-relaxed" role="tabpanel"
                        aria-labelledby="example-4-tab">
                        <div class="avail-wrapper">
                            @php
                                $dailyVal = trim((string)($astrologer['dailyContribution'] ?? ''));
                                $normalizedDaily = '';
                                if (in_array($dailyVal, ['4-6 Hours', '4-6', '4', '5', '4 - 6 Hours', '4 Hours', '5 Hours'])) {
                                    $normalizedDaily = '4-6 Hours';
                                } elseif (in_array($dailyVal, ['6-8 Hours', '6-8', '6', '7', '6 - 8 Hours', '6 Hours', '7 Hours'])) {
                                    $normalizedDaily = '6-8 Hours';
                                } elseif (in_array($dailyVal, ['8-10 Hours', '8-10', '8 10 Hours', '8', '9', '8 - 10 Hours', '8 Hours', '9 Hours'])) {
                                    $normalizedDaily = '8-10 Hours';
                                } elseif (in_array($dailyVal, ['10-12 Hours', '10-12', '10', '11', '10 - 12 Hours', '10 Hours', '11 Hours'])) {
                                    $normalizedDaily = '10-12 Hours';
                                } elseif (in_array($dailyVal, ['12+ Hours', '12+', '12+Hours', '12', '12 Hours']) || (is_numeric($dailyVal) && (int)$dailyVal >= 12)) {
                                    $normalizedDaily = '12+ Hours';
                                } elseif (is_numeric($dailyVal)) {
                                    $num = (int)$dailyVal;
                                    if ($num >= 4 && $num < 6) $normalizedDaily = '4-6 Hours';
                                    elseif ($num >= 6 && $num < 8) $normalizedDaily = '6-8 Hours';
                                    elseif ($num >= 8 && $num < 10) $normalizedDaily = '8-10 Hours';
                                    elseif ($num >= 10 && $num < 12) $normalizedDaily = '10-12 Hours';
                                    elseif ($num >= 12) $normalizedDaily = '12+ Hours';
                                }
                            @endphp

                            <!-- Card 1: Daily Availability Commitment (Required by profile validation) -->
                            <div class="avail-card">
                                <div class="avail-header">
                                    <div>
                                        <h3 class="avail-title">Daily Availability Commitment *</h3>
                                        <div class="avail-subtitle">General daily online hours shown on practitioner profile</div>
                                    </div>
                                </div>
                                <div class="avail-pill-group">
                                    @foreach(['4-6 Hours', '6-8 Hours', '8-10 Hours', '10-12 Hours', '12+ Hours'] as $hoursOpt)
                                        <label class="avail-pill-option" for="dailyContribution-{{ Str::slug($hoursOpt) }}">
                                            <input class="form-check-input" type="radio" name="dailyContribution"
                                                id="dailyContribution-{{ Str::slug($hoursOpt) }}" value="{{ $hoursOpt }}"
                                                {{ ($normalizedDaily == $hoursOpt || old('dailyContribution') == $hoursOpt) ? 'checked' : '' }}>
                                            <span>{{ $hoursOpt }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Card 2: Weekly Working Schedule (Used to generate Consultation & Reiki appointment slots) -->
                            <div class="avail-card">
                                <div class="avail-header">
                                    <div>
                                        <h3 class="avail-title">Weekly Working Schedule</h3>
                                        <div class="avail-subtitle">Generates Consultation &amp; Reiki booking slots. Leave a day blank to mark it as an off-day.</div>
                                    </div>
                                    <div class="avail-actions">
                                        <button type="button" class="avail-btn-apply" onclick="applyDefaultSchedule()">Apply 10 AM – 7 PM (All Days)</button>
                                        <button type="button" class="avail-btn-clear" onclick="clearAllSchedule()">Clear All</button>
                                    </div>
                                </div>

                                <div class="avail-schedule-grid" id="weekly-schedule-container">
                                    @php
                                        $weekDaysList = $astrologer['astrologerAvailability'] ?? [];
                                        if (empty($weekDaysList)) {
                                            foreach (['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $dName) {
                                                $weekDaysList[] = ['day' => $dName, 'time' => [['fromTime' => null, 'toTime' => null]]];
                                            }
                                        }
                                    @endphp
                                    @foreach($weekDaysList as $dayIdx => $dayData)
                                        @php
                                            $dayName = $dayData['day'] ?? '';
                                            $daySlots = !empty($dayData['time']) ? $dayData['time'] : [['fromTime' => null, 'toTime' => null]];
                                        @endphp
                                        <div class="avail-day-card day-schedule-row" data-day-idx="{{ $dayIdx }}" data-day-name="{{ $dayName }}">
                                            <input type="hidden" name="astrologerAvailability[{{ $dayIdx }}][day]" value="{{ $dayName }}">
                                            <div class="avail-day-top">
                                                <span class="avail-day-name">{{ $dayName }}</span>
                                                <button type="button" class="avail-btn-add-shift" onclick="addDayShift({{ $dayIdx }}, '{{ $dayName }}')">+ Add Shift</button>
                                            </div>
                                            <div class="day-shifts-list" id="shifts-{{ $dayIdx }}">
                                                @foreach($daySlots as $tIdx => $slot)
                                                    <div class="avail-shift-row shift-item">
                                                        <div class="avail-time-col">
                                                            <label class="avail-time-label">From</label>
                                                            <input type="time" class="avail-time-input schedule-from"
                                                                name="astrologerAvailability[{{ $dayIdx }}][time][{{ $tIdx }}][fromTime]"
                                                                value="{{ $slot['fromTime'] ?? '' }}">
                                                        </div>
                                                        <div class="avail-time-col">
                                                            <label class="avail-time-label">To</label>
                                                            <input type="time" class="avail-time-input schedule-to"
                                                                name="astrologerAvailability[{{ $dayIdx }}][time][{{ $tIdx }}][toTime]"
                                                                value="{{ $slot['toTime'] ?? '' }}">
                                                        </div>
                                                        <button type="button" class="avail-btn-remove" onclick="removeDayShift(this)" title="Clear or remove shift">✕</button>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SERVICES TAB -->
                    <div id="example-tab-6" class="tab-pane leading-relaxed" role="tabpanel" aria-labelledby="example-6-tab">
                        
                        <!-- PUJAS SECTION -->
                        <div class="mt-3">
                            <div class="flex items-center justify-between pb-2 border-b border-gray-200">
                                <h2 class="text-lg font-medium">Puja Services</h2>
                                <button type="button" class="btn btn-primary btn-sm" onclick="showAddServiceRow('puja')">+ Add Puja</button>
                            </div>
                            
                            <!-- Add Row (Hidden by default) -->
                            <div id="add-puja-row" class="hidden mt-3 p-3 bg-gray-50 border rounded flex gap-3 items-end">
                                <div class="flex-1">
                                    <label class="form-label">Select Puja</label>
                                    <select id="new_puja_id" class="form-control">
                                        <option value="">-- Select --</option>
                                        @foreach($allPujas as $p)
                                            <option value="{{ $p->id }}">{{ $p->puja_title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="w-32">
                                    <label class="form-label">Price (₹)</label>
                                    <input type="number" id="new_puja_price" class="form-control">
                                </div>
                                <div class="w-24">
                                    <label class="form-label">Duration</label>
                                    <input type="number" id="new_puja_duration" class="form-control">
                                </div>
                                <div class="w-32">
                                    <label class="form-label">Unit</label>
                                    <select id="new_puja_unit" class="form-control">
                                        <option value="minutes">Minutes</option>
                                        <option value="hours">Hours</option>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-success" onclick="addServiceToList('puja')">Add</button>
                                <button type="button" class="btn btn-secondary" onclick="hideAddServiceRow('puja')">Cancel</button>
                            </div>

                            <!-- List -->
                            <div class="overflow-x-auto mt-3">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Puja</th>
                                            <th>Price</th>
                                            <th>Duration</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="puja-list-tbody">
                                        <!-- Saved Pujas -->
                                        @foreach($savedPujas as $sp)
                                        <tr id="saved-puja-{{ $sp->id }}">
                                            <td>{{ $sp->puja->puja_title }}</td>
                                            <td>₹{{ $sp->price }}</td>
                                            <td>{{ $sp->duration }} {{ ucfirst($sp->duration_unit) }}</td>
                                            <td>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="removeSavedService('puja', {{ $sp->id }})">Remove</button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- CONSULTATION SECTION -->
                        <div class="mt-8">
                            <div class="flex items-center justify-between pb-2 border-b border-gray-200">
                                <h2 class="text-lg font-medium">Consultation Services</h2>
                                <button type="button" class="btn btn-primary btn-sm" onclick="showAddServiceRow('consultation')">+ Add Consultation</button>
                            </div>
                            
                            <div id="add-consultation-row" class="hidden mt-3 p-3 bg-gray-50 border rounded flex gap-3 items-end">
                                <div class="flex-1">
                                    <label class="form-label">Select Type</label>
                                    <select id="new_consultation_id" class="form-control">
                                        <option value="">-- Select --</option>
                                        @foreach($allConsultationTypes as $c)
                                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="w-32">
                                    <label class="form-label">Price (₹)</label>
                                    <input type="number" id="new_consultation_price" class="form-control">
                                </div>
                                <div class="w-24">
                                    <label class="form-label">Duration</label>
                                    <input type="number" id="new_consultation_duration" class="form-control">
                                </div>
                                <div class="w-32">
                                    <label class="form-label">Unit</label>
                                    <select id="new_consultation_unit" class="form-control">
                                        <option value="minutes">Minutes</option>
                                        <option value="hours">Hours</option>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-success" onclick="addServiceToList('consultation')">Add</button>
                                <button type="button" class="btn btn-secondary" onclick="hideAddServiceRow('consultation')">Cancel</button>
                            </div>

                            <div class="overflow-x-auto mt-3">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Price</th>
                                            <th>Duration</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="consultation-list-tbody">
                                        @foreach($savedConsultations as $sc)
                                        <tr id="saved-consultation-{{ $sc->id }}">
                                            <td>{{ $sc->consultationType->name ?? '' }}</td>
                                            <td>₹{{ $sc->price }}</td>
                                            <td>{{ $sc->duration }} {{ ucfirst($sc->duration_unit) }}</td>
                                            <td>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="removeSavedService('consultation', {{ $sc->id }})">Remove</button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- REIKI SECTION -->
                        <div class="mt-8">
                            <div class="flex items-center justify-between pb-2 border-b border-gray-200">
                                <h2 class="text-lg font-medium">Reiki Services</h2>
                                <button type="button" class="btn btn-primary btn-sm" onclick="showAddServiceRow('reiki')">+ Add Reiki</button>
                            </div>
                            
                            <div id="add-reiki-row" class="hidden mt-3 p-3 bg-gray-50 border rounded flex gap-3 items-end">
                                <div class="flex-1">
                                    <label class="form-label">Select Service</label>
                                    <select id="new_reiki_id" class="form-control">
                                        <option value="">-- Select --</option>
                                        @foreach($allReikiServices as $r)
                                            <option value="{{ $r->id }}">{{ $r->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="w-32">
                                    <label class="form-label">Price (₹)</label>
                                    <input type="number" id="new_reiki_price" class="form-control">
                                </div>
                                <div class="w-24">
                                    <label class="form-label">Duration</label>
                                    <input type="number" id="new_reiki_duration" class="form-control">
                                </div>
                                <div class="w-32">
                                    <label class="form-label">Unit</label>
                                    <select id="new_reiki_unit" class="form-control">
                                        <option value="minutes">Minutes</option>
                                        <option value="hours">Hours</option>
                                    </select>
                                </div>
                                <button type="button" class="btn btn-success" onclick="addServiceToList('reiki')">Add</button>
                                <button type="button" class="btn btn-secondary" onclick="hideAddServiceRow('reiki')">Cancel</button>
                            </div>

                            <div class="overflow-x-auto mt-3">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Service</th>
                                            <th>Price</th>
                                            <th>Duration</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="reiki-list-tbody">
                                        @foreach($savedReikiServices as $sr)
                                        <tr id="saved-reiki-{{ $sr->id }}">
                                            <td>{{ $sr->reikiService->title ?? '' }}</td>
                                            <td>₹{{ $sr->price }}</td>
                                            <td>{{ $sr->duration }} {{ ucfirst($sr->duration_unit) }}</td>
                                            <td>
                                                <button type="button" class="btn btn-danger btn-sm" onclick="removeSavedService('reiki', {{ $sr->id }})">Remove</button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mt-8 text-right">
                            <button type="button" class="btn btn-primary" onclick="saveAllServices()">Save Services</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        </div>
    </form>
@endsection
@section('script')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"  ></script>
    <script type="text/javascript"></script>
    <script>
        var spinner = $('.loader');
        $(window).on('load', function() {
            $('.loader').hide();
        });
        var category = {{ Js::from($astrologer['astrologerCategoryId'] ?? '') }};
        var primarySkill = {{ Js::from($astrologer['primarySkill'] ?? '') }};
        var allSkill = {{ Js::from($astrologer['allSkill'] ?? '') }};
        var language = {{ Js::from($astrologer['languageKnown'] ?? '') }};
        var mainSourceOfBusiness = {{ Js::from($astrologer['mainSourceOfBusiness'] ?? '') }};
        var rawAccountType = {{ Js::from($astrologer['accountType'] ?? '') }};
        var accountType = rawAccountType;
        if (accountType) {
            if (accountType.toLowerCase() === 'saving' || accountType.toLowerCase() === 'savings') {
                accountType = 'Savings';
            } else if (accountType.toLowerCase() === 'current') {
                accountType = 'Current';
            }
        }
        var degree = {{ Js::from($astrologer['degree'] ?? '') }};
        var highestQualification = {{ Js::from($astrologer['highestQualification'] ?? '') }};
        var currentlyworkingfulltimejob = {{ Js::from($astrologer['currentlyworkingfulltimejob'] ?? '') }};
        var astrologer_type = {{ Js::from($astrologer['astrologer_type'] ?? '') }};
        var normalizedDaily = {{ Js::from($normalizedDaily ?? '') }};
        astrologer_type = astrologer_type ? astrologer_type.split(',') : [];
        category = category ? category.split(',') : [];
        primarySkill = primarySkill ? primarySkill.split(',') : [];
        allSkill = allSkill ? allSkill.split(',') : [];
        languageKnown = language ? language.split(',') : [];
        $('.category').val(category).trigger('change');
        $('.primary').val(primarySkill).trigger('change');
        $('.all').val(allSkill).trigger('change');
        $('.language').val(languageKnown).trigger('change');
        $('#mainSourceOfBusiness').val(mainSourceOfBusiness).trigger('change');
        $('#accountType').val(accountType).trigger('change');
        if (normalizedDaily) {
            $('input[name="dailyContribution"][value="' + normalizedDaily + '"]').prop('checked', true);
        }
        $('#degree').val(degree).trigger('change');
        $('#highestQualification').val(highestQualification).trigger('change');
        $('#currentlyworkingfulltimejob').val(currentlyworkingfulltimejob).trigger('change');
        $('#astrologer_type').val(astrologer_type).trigger('change');
    </script>
    <script>
        $(document).ready(function() {
            jQuery('.select2').select2({
                allowClear: true,
                tags: true,
                tokenSeparators: [',', ' ']
            });
        });
        jQuery(function() {
    // Edit form submission
    jQuery('#editastrologer').submit(function(e) {
        e.preventDefault();
        spinner.show();

        // Clear previous errors
        jQuery('.is-invalid').removeClass('is-invalid');
        jQuery('.text-danger').remove();

        var formData = new FormData(this);

        jQuery.ajax({
            type: 'POST',
            url: "{{ route('editAstrologerApi') }}",
            data: formData,
            dataType: 'JSON',
            processData: false,
            contentType: false,
            success: function(data) {
                if (jQuery.isEmptyObject(data.error)) {
                    spinner.hide();
                    location.href = "{{route('astrologers')}}";
                } else {
                    // Process errors and find first error field
                    var firstErrorTab = null;
                    
                    jQuery.each(data.error, function(key, value) {
                        var field = jQuery('[name="' + key + '"], [name="' + key + '[]"]');
                            field.addClass('is-invalid');

                            var errorElement = jQuery('<span class="text-danger">' + value[0] + '</span>');

                            if (key === 'astrologerCategoryId' || key === 'primarySkill' || 
                                key === 'allSkill' || key === 'languageKnown') {
                                var selectContainer = field.closest('.preview');
                                if (!selectContainer.find('.text-danger').length) {
                                    selectContainer.append(errorElement);
                                }
                            } else if (field.is(':radio') || field.is(':checkbox')) {
                                field.closest('.form-check').append(errorElement);
                            } else if (field.hasClass('select2-hidden-accessible')) {
                                field.next('.select2-container').after(errorElement);
                            } else if (key === 'countryCode' || key === 'contactNo') {
                                var inputGroup = field.closest('.input-group');
                                if (!inputGroup.next('.text-danger').length) {
                                    inputGroup.after('<div class="text-danger w-full mt-1">' + value[0] + '</div>');
                                }
                            } else {
                                field.after(errorElement);
                            }
                        
                        // Find the tab containing this field
                        if (!firstErrorTab) {
                            var tabPane = field.closest('.tab-pane');
                            if (tabPane.length) {
                                firstErrorTab = tabPane.attr('id');
                            }
                        }
                    });
                    
                    // Switch to tab with first error
                    if (firstErrorTab) {
                        var tabButton = jQuery('[aria-controls="' + firstErrorTab + '"]');
                        if (tabButton.length) {
                            tabButton.click();
                            
                            // Scroll to the error field
                            var errorField = jQuery('[name="' + Object.keys(data.error)[0] + '"]');
                            if (errorField.length) {
                                jQuery('html, body').animate({
                                    scrollTop: errorField.offset().top - 100
                                }, 500);
                            }
                        }
                    }
                    
                    spinner.hide();
                }
            },
            error: function(xhr) {
                spinner.hide();
                console.error(xhr.responseText);
                toastr.error('An unexpected error occurred. Please try again.');
            }
        });
    });

    // Clear errors when typing in edit form
    jQuery('#editastrologer').on('input', '[name="countryCode"], [name="contactNo"]', function() {
        var inputGroup = jQuery(this).closest('.input-group');
        inputGroup.find('input').removeClass('is-invalid');
        inputGroup.next('.text-danger').remove();
    });

    jQuery('#editastrologer').on('change', 'select.country', function() {
        var $select = jQuery(this);
        $select.removeClass('is-invalid');
        $select.next('.select2-container').removeClass('is-invalid');
        $select.closest('.input').find('.text-danger').remove();
    });

    jQuery('#editastrologer').on('input change', 'input:not([name="countryCode"], [name="contactNo"]), select, textarea', function() {
        jQuery(this).removeClass('is-invalid').next('.text-danger').remove();
    });
});

         function printErrorMsgs(msg) {
        toastr.clear(); // Clear previous toasts if any
        jQuery.each(msg, function(key, value) {
            toastr.warning(value[0]); // Display each validation error
        });
    }

        function preview() {
            document.getElementById("thumb").style.display = "block";
            thumb.src = URL.createObjectURL(event.target.files[0]);
        }

        function preview2(inputId) {
            const fileInput = document.getElementById(inputId);
            const thumb = document.getElementById(`thumb_${inputId}`);

            if (fileInput.files && fileInput.files[0]) {
                if (thumb) { // <- Check if thumb element exists
                    thumb.style.display = "block";
                    thumb.src = URL.createObjectURL(fileInput.files[0]);
                } else {
                    // If thumb doesn't exist, create and insert it
                    const previewContainer = fileInput.parentNode;
                    const newThumb = document.createElement("img");
                    newThumb.id = `thumb_${inputId}`;
                    newThumb.width = 150;
                    newThumb.style.display = "block";
                    newThumb.src = URL.createObjectURL(fileInput.files[0]);
                    previewContainer.insertBefore(newThumb, fileInput);
                }
            }
        }

        function previewOtherMedia(event) {
            const container = document.getElementById('other_media_preview');
            container.innerHTML = '';
            const files = event.target.files;
            if (!files || files.length === 0) return;

            for (let i = 0; i < files.length; i++) {
                const file = files[i];
                const col = document.createElement('div');
                col.className = 'col-span-4 md:col-span-3 border p-2 rounded text-center bg-slate-50';

                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.className = 'w-full h-24 object-cover rounded';
                    col.appendChild(img);
                } else if (file.type.startsWith('video/')) {
                    const video = document.createElement('video');
                    video.src = URL.createObjectURL(file);
                    video.className = 'w-full h-24 object-cover rounded';
                    video.controls = true;
                    col.appendChild(video);
                }

                const nameDiv = document.createElement('div');
                nameDiv.className = 'text-xs truncate mt-1 text-slate-600';
                nameDiv.title = file.name;
                nameDiv.innerText = file.name;
                col.appendChild(nameDiv);

                container.appendChild(col);
            }
        }
        function addDayShift(dayIdx, dayName) {
            const list = document.getElementById('shifts-' + dayIdx);
            if (!list) return;
            const nextIdx = list.querySelectorAll('.shift-item').length + Date.now();
            const row = document.createElement('div');
            row.className = 'avail-shift-row shift-item';
            row.innerHTML = `
                <div class="avail-time-col">
                    <label class="avail-time-label">From</label>
                    <input type="time" class="avail-time-input schedule-from"
                        name="astrologerAvailability[${dayIdx}][time][${nextIdx}][fromTime]" value="">
                </div>
                <div class="avail-time-col">
                    <label class="avail-time-label">To</label>
                    <input type="time" class="avail-time-input schedule-to"
                        name="astrologerAvailability[${dayIdx}][time][${nextIdx}][toTime]" value="">
                </div>
                <button type="button" class="avail-btn-remove" onclick="removeDayShift(this)" title="Clear or remove shift">✕</button>
            `;
            list.appendChild(row);
        }

        function removeDayShift(btn) {
            const item = btn.closest('.shift-item');
            const list = btn.closest('.day-shifts-list');
            if (!item || !list) return;
            if (list.querySelectorAll('.shift-item').length > 1) {
                item.remove();
            } else {
                const fromInput = item.querySelector('.schedule-from');
                const toInput = item.querySelector('.schedule-to');
                if (fromInput) fromInput.value = '';
                if (toInput) toInput.value = '';
            }
        }

        function applyDefaultSchedule() {
            document.querySelectorAll('.day-schedule-row').forEach(row => {
                const firstItem = row.querySelector('.shift-item');
                if (firstItem) {
                    const fromInput = firstItem.querySelector('.schedule-from');
                    const toInput = firstItem.querySelector('.schedule-to');
                    if (fromInput && !fromInput.value) fromInput.value = '10:00';
                    if (toInput && !toInput.value) toInput.value = '19:00';
                }
            });
        }

        function clearAllSchedule() {
            document.querySelectorAll('.schedule-from, .schedule-to').forEach(inp => inp.value = '');
        }
        function Validate(event) {
            var regex = new RegExp("^[0-9-!@#$%&<>*?]");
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


        document.getElementById('ifscCode').addEventListener('change', function(e) {
            var ifsccode = e.target.value;
            if (/^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifsccode.toUpperCase())) {
                fetch(`https://ifsc.razorpay.com/${ifsccode.toUpperCase()}`)
                    .then(response => {
                        if (!response.ok) {
                            alert('Network response was not ok');
                        }
                        return response.json();
                    })
                    .then(data => {
                        document.getElementById('bankName').value = data.BANK;
                        document.getElementById('bankBranch').value = data.BRANCH;
                    })
                    .catch(error => {
                        alert(`There was a problem with the fetch operation: ${error}`);
                    });
            } else {
                alert('Wrong IFSC code, please try again with the correct code');
            }
        });
    </script>

@php
$apikey = DB::table('systemflag')->where('name', 'googleMapApiKey')->first();
@endphp
<script src="https://maps.googleapis.com/maps/api/js?key={{ $apikey->value }}&libraries=places">
</script>
<script>
        // $(document).ready(function() {
        //     $('.select2').select2({
        //         width: '100%' // Ensure Select2 dropdown takes full width of the parent
        //     });
        // });
    function initializeAutocomplete(inputId) {
        var input = document.getElementById(inputId);
        var autocomplete = new google.maps.places.Autocomplete(input);

        autocomplete.addListener('place_changed', function(event) {
            var place = autocomplete.getPlace();
            if (place.hasOwnProperty('place_id')) {
                if (!place.geometry) {
                    return;
                }
                latitude.value = place.geometry.location.lat();
                longitude.value = place.geometry.location.lng();
            } else {
                var service = new google.maps.places.PlacesService(document.createElement('div'));
                service.textSearch({
                    query: place.name
                }, function(results, status) {
                    if (status == google.maps.places.PlacesServiceStatus.OK) {
                        latitude.value = results[0].geometry.location.lat();
                        longitude.value = results[0].geometry.location.lng();
                    }
                });
            }
        });
    }
    initializeAutocomplete('currentCity');

    // --- Services Tab JS ---
    let pendingServices = {
        puja: [],
        consultation: [],
        reiki: []
    };
    
    // We also need to keep track of existing ones to send them back so they don't get deactivated
    let existingServices = {
        puja: [
            @foreach($savedPujas as $sp)
                { id: {{ $sp->id }}, puja_id: {{ $sp->puja_id }}, price: {{ $sp->price }}, duration: {{ $sp->duration ?? 0 }}, duration_unit: '{{ $sp->duration_unit }}' },
            @endforeach
        ],
        consultation: [
            @foreach($savedConsultations as $sc)
                { id: {{ $sc->id }}, consultation_service_id: {{ $sc->consultation_service_id }}, price: {{ $sc->price }}, duration: {{ $sc->duration ?? 0 }}, duration_unit: '{{ $sc->duration_unit }}' },
            @endforeach
        ],
        reiki: [
            @foreach($savedReikiServices as $sr)
                { id: {{ $sr->id }}, reiki_service_id: {{ $sr->reiki_service_id }}, price: {{ $sr->price }}, duration: {{ $sr->duration ?? 0 }}, duration_unit: '{{ $sr->duration_unit }}' },
            @endforeach
        ]
    };

    function showAddServiceRow(type) {
        document.getElementById(`add-${type}-row`).classList.remove('hidden');
    }

    function hideAddServiceRow(type) {
        document.getElementById(`add-${type}-row`).classList.add('hidden');
        document.getElementById(`new_${type}_id`).value = '';
        document.getElementById(`new_${type}_price`).value = '';
        document.getElementById(`new_${type}_duration`).value = '';
    }

    function addServiceToList(type) {
        let select = document.getElementById(`new_${type}_id`);
        let idVal = select.value;
        let textVal = select.options[select.selectedIndex].text;
        let price = document.getElementById(`new_${type}_price`).value;
        let duration = document.getElementById(`new_${type}_duration`).value;
        let unit = document.getElementById(`new_${type}_unit`).value;

        if(!idVal || !price) {
            alert('Please select a service and enter a price.');
            return;
        }

        // Add to pending array
        let tempId = 'temp_' + Date.now();
        let obj = {
            tempId: tempId,
            price: price,
            duration: duration,
            duration_unit: unit
        };
        
        if (type === 'puja') obj.puja_id = idVal;
        if (type === 'consultation') obj.consultation_service_id = idVal;
        if (type === 'reiki') obj.reiki_service_id = idVal;

        pendingServices[type].push(obj);

        // Add to table
        let tbody = document.getElementById(`${type}-list-tbody`);
        let tr = document.createElement('tr');
        tr.id = `row-${tempId}`;
        tr.innerHTML = `
            <td>${textVal}</td>
            <td>₹${price}</td>
            <td>${duration} ${unit}</td>
            <td><button type="button" class="btn btn-danger btn-sm" onclick="removePendingService('${type}', '${tempId}')">Remove</button></td>
        `;
        tbody.appendChild(tr);

        hideAddServiceRow(type);
    }

    function removePendingService(type, tempId) {
        pendingServices[type] = pendingServices[type].filter(item => item.tempId !== tempId);
        document.getElementById(`row-${tempId}`).remove();
    }

    function removeSavedService(type, id) {
        if(confirm('Are you sure you want to remove this service?')) {
            // Optimistically remove from array
            existingServices[type] = existingServices[type].filter(item => item.id !== id);
            document.getElementById(`saved-${type}-${id}`).remove();
            
            // Call delete API
            fetch('{{ route("astrologer-service-delete") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ type: type, id: id })
            });
        }
    }

    function saveAllServices() {
        let astrologerId = {{ $astrologer['id'] }};
        
        // Combine pending and existing for the payload
        let payload = {
            pujas: [...existingServices.puja, ...pendingServices.puja],
            consultations: [...existingServices.consultation, ...pendingServices.consultation],
            reiki: [...existingServices.reiki, ...pendingServices.reiki]
        };

        fetch(`{{ url('admin/astrologer-services') }}/${astrologerId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                alert('Services saved successfully!');
                location.reload();
            } else {
                alert('Error saving services: ' + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('An error occurred while saving.');
        });
    }
    </script>
@endsection
