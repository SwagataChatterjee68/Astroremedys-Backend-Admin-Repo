@extends('../layout/' . $layout)

@section('subhead')
@endsection

@section('subcontent')
    <div class="loader"></div>
    <form id="addastrologer" method="POST" enctype="multipart/form-data">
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
                    <li id="example-3-tab" class="nav-item flex-1" role="presentation">
                        <button class="nav-link w-full py-2" data-tw-toggle="pill" data-tw-target="#example-tab-3"
                            type="button" role="tab" aria-controls="example-tab-3" aria-selected="false">
                            Bank Details
                        </button>
                    </li>

                    <li id="example-5-tab" class="nav-item flex-1" role="presentation">
                        <button class="nav-link w-full py-2" data-tw-toggle="pill" data-tw-target="#example-tab-5"
                            type="button" role="tab" aria-controls="example-tab-5" aria-selected="false">
                            Availability
                        </button>
                    </li>
                    <li id="example-6-tab" class="nav-item flex-1" role="presentation">
                        <button class="nav-link w-full py-2" data-tw-toggle="pill" data-tw-target="#example-tab-6"
                            type="button" role="tab" aria-controls="example-tab-6" aria-selected="false">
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
                                    placeholder="Customer Name">
                                <label for="regular-form-1" class="form-label">Name</label>
                                <input type="text" name="name" id="name" class="form-control"
                                    placeholder="{{ ucfirst($professionTitle) }} Name" onkeypress="return Validate(event); "
                                    >
                            </div>
                        </div>
                        <div class="input mt-3">
                            <div>
                                <label for="displayName" class="form-label">Display Name</label>
                                <input type="text" name="displayName" id="displayName" class="form-control"
                                    placeholder="{{ ucfirst($professionTitle) }} Display Name" value="{{ old('displayName') }}"
                                    onkeypress="return Validate(event); ">
                            </div>
                        </div>
                        <div class="input mt-3">
                            <div>
                                <label for="regular-form-1" class="form-label">Email</label>
                                <input type="text" name="email" id="email" class="form-control"
                                    placeholder="{{ ucfirst($professionTitle) }} Email"
                                    onkeypress="return validateJavascript(event);" >
                            </div>
                        </div>
                        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <label for="regular-form-1" class="form-label">Mobile Number</label>
                                        <div class="input-group">
                                            <input type="text" id="countryCode1" value="" placeholder="+91" name="countryCode"
                                            class="form-control rounded-left" style="max-width: 60px;"  oninput="this.value = this.value.replace(/[^0-9\+]/g, '').replace(/^(\+?)(\d{1,4})$/, '$1$2')"
                                            title="Country code should be a number, optionally prefixed with '+'." maxlength="5" onkeypress="return validateJavascript(event);">

                                        <input type="text" name="contactNo" id="contactNo" class="form-control"
                                            placeholder="ContactNo" pattern="\d{10}"
                                            inputmode="numeric" title="Phone number should contain only 10 digits numbers." 
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="10" onkeypress="return validateJavascript(event);">
                                    </div>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="title" class="form-label">Country</label>
                                        <select name="country" class="form-control select2 country"
                                            data-placeholder="Choose Your country" >
                                            <option value="">Select Country</option>
                                            @foreach ($country as $countryName)
                                                <option value={{ $countryName->nicename }}>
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
                                        placeholder="Astrologer Address"></textarea>
                                </div>
                            </div>


                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Whatsapp Number</label>
                                        <input inputmode="numeric" title="Phone number should contain only 10 digits numbers." 
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="10" onkeypress="return validateJavascript(event);" type="text" name="whatsappNo" id="whatsappNo" class="form-control"
                                            placeholder="whatsapp Number"  >
                                    </div>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Aadhar Number</label>
                                        <input inputmode="numeric" title="Aadhar number should contain only 10 digits numbers." 
                                            oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="12" onkeypress="return validateJavascript(event);" type="text" name="aadharNo" id="aadharNo" class="form-control"
                                            placeholder="Aadhar Number"  >
                                    </div>
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Pan Number</label>
                                        <input inputmode="numeric" title="Pan number should contain only 10 digits numbers." 
                                             maxlength="10" onkeypress="return validateJavascript(event);" type="text" name="pancardNo" id="pancardNo" class="form-control"
                                            placeholder="Pan Card Number"  >
                                    </div>
                                </div>
                            </div>


                            <div class="intro-y col-span-12 md:col-span-12">
                                <div class="input mt-3">
                                    <label for="loginBio" class="form-label">Profile Summary</label>
                                    <textarea name="loginBio" id="loginBio" class="form-control" rows="4" placeholder="Profile Summary"></textarea>
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div>
                                    <label for="profile" class="form-label">Profile Image</label>
                                    <img id="thumb" width="150px" src="" alt="Customer image"
                                        onerror="this.style.display='none';" />
                                    <input type="file" class="mt-2" name="profileImage" id="profileImage"
                                        onchange="preview()" accept="image/*">
                                </div>
                            </div>

                            @foreach ($documents as $document)
                            @php
                                $inputName = Str::snake($document->name);
                            @endphp

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div>
                                    <label for="{{ $inputName }}" class="form-label">{{ $document->name }}</label>
                                    <img id="thumb_{{ $inputName }}" width="150px" src="" alt="{{ $document->name }} image"
                                        onerror="this.style.display='none';" />
                                    <input type="file" class="mt-2" name="{{ $inputName }}" id="{{ $inputName }}"
                                        onchange="preview2('{{ $inputName }}')" accept="image/*">
                                </div>
                            </div>
                        @endforeach

                            <div class="intro-y col-span-12 md:col-span-12 mt-3">
                                <div>
                                    <label for="other_images" class="form-label font-medium">Other Images & Videos</label>
                                    <input type="file" class="form-control" name="other_images[]" id="other_images" multiple accept="image/*,video/*" onchange="previewOtherMedia(event)">
                                    <div class="text-xs text-slate-500 mt-1">Upload multiple photos and videos for the astrologer's gallery.</div>
                                    <div id="other_media_preview" class="grid grid-cols-12 gap-3 mt-3"></div>
                                </div>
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
                                            class="form-control select2" data-placeholder="Gender" >
                                            <option Value="Female"
                                                >
                                                Female
                                            </option>
                                            <option Value="Male" >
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
                                            >
                                    </div>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="preview mt-3">
                                    <label for="title" class="form-label">{{ucfirst($professionTitle)}} Specialization</label>
                                    <select name="astrologerCategoryId[]" class="form-control select2 category" multiple
                                        data-placeholder="Choose Your Specialization" >
                                        @foreach ($astrologerCategory as $categroy)
                                            <option value={{ $categroy->id }}>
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
                                        @foreach ($astrologerType as $type)
                                            <option value="{{ $type->id }}">
                                                {{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="preview mt-3">
                                    <label for="title" class="form-label">Language</label>
                                    <select name="languageKnown[]" class="form-control select2 language" multiple
                                        data-placeholder="Choose Language" >
                                        @foreach ($language as $lang)
                                            <option value={{ $lang->id }}>
                                                {{ $lang->languageName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="intro-y col-span-6 md:col-span-6">
                             <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Call Charge (As per Minute In INR)</label>
                                        <input onkeypress="return validateJavascript(event);" type="text"
                                            name="charge" id="charge" class="form-control" placeholder="Call Charge"
                                            >
                                    </div>
                                </div>
                            </div>



                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Chat Charge (As per Minute In INR)</label>
                                        <input onkeypress="return validateJavascript(event);" type="text" name="reportRate" id="reportRate" class="form-control"
                                            placeholder="Chat Charge" >
                                    </div>
                                </div>
                            </div>



                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Video Call Charge (As per Minute In INR)</label>
                                        <input onkeypress="return validateJavascript(event);" type="text" name="videoCallRate" id="videoCallRate" class="form-control"
                                            placeholder="Video Call Charge" >
                                    </div>
                                </div>
                            </div>



                            <div class="intro-y col-span-6 md:col-span-6">
                                <div class="input mt-3">
                                    <div>
                                        <label for="regular-form-1" class="form-label">Experience In Years</label>
                                        <input onkeypress="return validateJavascript(event);" type="text" name="experienceInYears" id="experienceInYears"
                                            class="form-control" placeholder="Experience In Years"
                                             >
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
                                                >
                                            <label class="form-check-label" for="radio-switch-4">Yes</label>
                                        </div>
                                        <div class="form-check mr-2 mt-2 sm:mt-0">
                                            <input class="form-check-input" type="radio"
                                                name="isWorkingOnAnotherPlatform" value=0
                                               >
                                            <label class="form-check-label" for="radio-switch-5">No</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="example-tab-3" class="tab-pane leading-relaxed" role="tabpanel"
                    aria-labelledby="example-3-tab">
                    <div class="intro-y grid grid-cols-12 gap-6 mt-5">

                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">IFSC Code</label>
                                    <input 
                                          onkeypress="return validateJavascript(event);" type="text" name="ifscCode" id="ifscCode" class="form-control"
                                        placeholder="IFSC Code"  >
                                </div>
                            </div>
                        </div>
                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Bank Name</label>
                                    <input 
                                        onkeypress="return validateJavascript(event);" type="text" name="bankName" id="bankName" class="form-control"
                                        placeholder="Bank Name">
                                </div>
                            </div>
                        </div>

                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Bank Branch</label>
                                    <input 
                                        onkeypress="return validateJavascript(event);" type="text" name="bankBranch" id="bankBranch" class="form-control"
                                        placeholder="Bank Branch">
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
                                    
                                        <option value='Savings'>
                                            Savings</option>
                                        <option value='Current'>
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
                                        placeholder="Bank Account Number"  >
                                </div>
                            </div>
                        </div>

                        {{-- <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Confirm Bank Account Number</label>
                                    <input inputmode="numeric" 
                                        oninput="this.value = this.value.replace(/[^0-9]/g, '')" maxlength="20" onkeypress="return validateJavascript(event);" type="text" name="confirmaccountNumber" id="confirmaccountNumber" class="form-control"
                                        placeholder="Confirm Bank Account Number" >
                                </div>
                            </div>
                        </div> --}}


                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Account Holder Name</label>
                                    <input 
                                        onkeypress="return validateJavascript(event);" type="text" name="accountHolderName" id="accountHolderName" class="form-control"
                                        placeholder="Account Holder Name">
                                </div>
                            </div>
                        </div>

                        <div class="intro-y col-span-6 md:col-span-6">
                            <div class="input mt-3">
                                <div>
                                    <label for="regular-form-1" class="form-label">Upi Id</label>
                                    <input 
                                        onkeypress="return validateJavascript(event);" type="text" name="upi" id="upi" class="form-control"
                                        placeholder="Upi Id">
                                </div>
                            </div>
                        </div>


                        

                    </div>
                </div>
                        



                    <div id="example-tab-5" class="tab-pane leading-relaxed" role="tabpanel" aria-labelledby="example-5-tab">
                        <div class="intro-y grid grid-cols-12 gap-6 mt-5">
                            <div class="intro-y col-span-12 md:col-span-6">
                                <label class="form-label font-medium text-lg">Availability *</label>
                                <div class="text-gray-600 mb-4">How many hours can you be available daily?</div>
                                <div class="flex flex-col gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="dailyContribution" id="dailyContribution-4-6" value="4-6 Hours">
                                        <label class="form-check-label" for="dailyContribution-4-6">4-6 Hours</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="dailyContribution" id="dailyContribution-6-8" value="6-8 Hours">
                                        <label class="form-check-label" for="dailyContribution-6-8">6-8 Hours</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="dailyContribution" id="dailyContribution-8-10" value="8-10 Hours">
                                        <label class="form-check-label" for="dailyContribution-8-10">8-10 Hours</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="dailyContribution" id="dailyContribution-10-12" value="10-12 Hours">
                                        <label class="form-check-label" for="dailyContribution-10-12">10-12 Hours</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="dailyContribution" id="dailyContribution-12plus" value="12+ Hours">
                                        <label class="form-check-label" for="dailyContribution-12plus">12+ Hours</label>
                                    </div>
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
                                    </tbody>
                                </table>
                            </div>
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
        var category = {{ Js::from($astrologer['astrologerCategoryId']) }};
        var language = {{ Js::from($astrologer['languageKnown']) }};
        var mainSourceOfBusiness = {{ Js::from($astrologer['mainSourceOfBusiness']) }};
        var degree = {{ Js::from($astrologer['degree']) }};
        var highestQualification = {{ Js::from($astrologer['highestQualification']) }};
        var currentlyworkingfulltimejob = {{ Js::from($astrologer['currentlyworkingfulltimejob']) }};
        category = category.split(',')
        languageKnown = language.split(',')
        $('.category').val(category).trigger('change');
        $('.language').val(languageKnown).trigger('change');
        $('#mainSourceOfBusiness').val(mainSourceOfBusiness).trigger('change');
        $('#degree').val(degree).trigger('change');
        $('#highestQualification').val(highestQualification).trigger('change');
        $('#currentlyworkingfulltimejob').val(currentlyworkingfulltimejob).trigger('change');
    </script>
    <script>
        $(document).ready(function() {
            jQuery('.select2').select2({
                allowClear: true,
                tags: true,
                tokenSeparators: [',', ' ']
            });
        });



        jQuery('#addastrologer').submit(function(e) {
            e.preventDefault();
            spinner.show();

            // Clear previous errors
            jQuery('.is-invalid').removeClass('is-invalid');
            jQuery('.text-danger').remove();

            var formData = new FormData(this);
            formData.append('services_json', JSON.stringify(pendingServices));

            jQuery.ajax({
                type: 'POST',
                url: "{{ route('addAstrologerApi') }}",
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
                            
                            // Find the tab containing this field (if not already found)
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
                                tabButton.click(); // Switch to the tab
                                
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

        // Clear errors when typing
        jQuery('#addastrologer').on('input', '[name="countryCode"], [name="contactNo"] , [name="country"]', function() {
            var inputGroup = jQuery(this).closest('.input-group');
            inputGroup.find('input').removeClass('is-invalid');
            inputGroup.next('.text-danger').remove();
        });

        jQuery('#addastrologer').on('change', 'select.country', function() {
            var $select = jQuery(this);
            $select.removeClass('is-invalid');
            $select.next('.select2-container').removeClass('is-invalid');
            $select.closest('.input').find('.text-danger').remove();
        });

        jQuery('#addastrologer').on('input change', 'input:not([name="countryCode"], [name="contactNo"]), select, textarea', function() {
            jQuery(this).removeClass('is-invalid').next('.text-danger').remove();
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
                thumb.style.display = "block";
                thumb.src = URL.createObjectURL(fileInput.files[0]);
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

        var times = {{ Js::from($astrologer['astrologerAvailability']) }};
        var dayTime = [];


        function addField($day) {
            if (times && times.length > 0) {
                dayTime = times.find(c => c.day == $day)['time'];
                dayTime.push({
                    fromTime: null,
                    toTime: null
                })
            }
            html = '';
            htmlto = '';
            html +=
                " <div class=" + $day + "_fromTime" + (dayTime.length - 1) +
                " intro-y col-span-6 md:col-span-6 mt-5'> <label id='input-group' class='mt-5 astrologerAvailability_" +
                $day +
                "_time" + (dayTime.length - 1) +
                "_fromTime form-label'>FromTime<button style='padding: 2px 7px;border-radius: 50%'class='btn btn-sm btn-primary add-field d-inline' type='button' onclick=removeField('" +
                $day + "'," + (dayTime.length - 1) +
                ")>-</button></label> <input id='astrologerAvailability[" + $day + "_" + (dayTime.length - 1) +
                "][day]' type='hidden' class='form-control' placeholder='FromTime' name='astrologerAvailability[" +
                $day + "_" + (dayTime.length - 1) + "][day]' aria-describedby='input-group-4' value=" + $day +
                "><input type = 'time' class = 'form-control' placeholder = 'FromTime' id='astrologerAvailability_" +
                $day + "_time" + (dayTime.length - 1) + "_fromTime' name = 'astrologerAvailability[" +
                $day + "_" + (dayTime.length - 1) + "][time][" + (dayTime.length - 1) +
                "][fromTime]' aria-describedby = 'input-group-4'></div>";
            htmlto +=
                ' <div class=' + $day + '_toTime' + (dayTime.length - 1) +
                ' intro-y col-span-6 md:col-span-6 mt-5"><label id="input-group" class="mt-5 form-label astrologerAvailability_' +
                $day + '_time' + (dayTime.length - 1) +
                '_toTime">ToTime</label><input type = "time" class = "form-control"  placeholder = "ToTime" name = "astrologerAvailability[' +
                $day + '_' + (dayTime.length - 1) + '][time][' + (dayTime.length - 1) +
                '][toTime]" id="astrologerAvailability_' +
                $day + '_time' + (dayTime.length - 1) + '_toTime"></div>'
            $('.' + $day + '_fromTime' + (dayTime.length - 2)).append(
                html
            );
            $('.' + $day + '_toTime' + (dayTime.length - 2)).append(
                htmlto
            );
        }

        function removeField($day, $index) {
            if (dayTime.length == 0)
                dayTime = times.filter(c => c.day == $day)[0]['time'];
            dayTime.splice($index, 1);

            $('#astrologerAvailability_' + $day + '_time' + $index + '_fromTime').remove();
            $('#astrologerAvailability_' + $day + '_time' + $index + '_toTime').remove();

            $('.astrologerAvailability_' + $day + '_time' + $index + '_fromTime').remove();
            $('.astrologerAvailability_' + $day + '_time' + $index + '_toTime').remove();
            $('#astrologerAvailability[' + $day + '_' + $index + '][day]').remove();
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

</script>
@endsection
