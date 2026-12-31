@extends('../layout/' . $layout)

@section('subhead')
    <title>Report Plans</title>
@endsection

@section('subcontent')
    <div class="loader"></div>
    <h2 class="intro-y text-lg font-medium mt-10 d-inline">Report Plans</h2>
    <a href="javascript:;" data-tw-toggle="modal" data-tw-target="#add-plan"
        class="d-inline addbtn mt-10 btn btn-primary shadow-md mr-2"
        onclick="openAddModal()">
        <i data-lucide="plus-circle" class="w-4 h-4 mr-1"></i> Add Report Plan
    </a>

    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center justify-between mt-2">
            <!-- Filter by Type -->
            <div class="flex items-center gap-2">
                <a href="{{ route('report-plans-list', ['report_type' => 'all', 'searchString' => $searchString ?? '']) }}"
                    class="btn {{ empty($selectedType) || $selectedType == 'all' ? 'btn-primary' : 'btn-outline-secondary' }} shadow-sm text-xs py-1.5 px-3">
                    All Plans
                </a>
                <a href="{{ route('report-plans-list', ['report_type' => 'kundli', 'searchString' => $searchString ?? '']) }}"
                    class="btn {{ ($selectedType ?? '') == 'kundli' ? 'btn-primary' : 'btn-outline-secondary' }} shadow-sm text-xs py-1.5 px-3">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 mr-1 inline"></i> Kundli
                </a>
                <a href="{{ route('report-plans-list', ['report_type' => 'matchmaking', 'searchString' => $searchString ?? '']) }}"
                    class="btn {{ ($selectedType ?? '') == 'matchmaking' ? 'btn-primary' : 'btn-outline-secondary' }} shadow-sm text-xs py-1.5 px-3">
                    <i data-lucide="heart" class="w-3.5 h-3.5 mr-1 inline text-danger"></i> Matchmaking
                </a>

            </div>

            <!-- Search Bar -->
            <div class="w-full sm:w-auto mt-3 sm:mt-0 sm:ml-auto">
                <form action="{{ route('report-plans-list') }}" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="report_type" value="{{ $selectedType ?? '' }}">
                    <div class="w-56 relative text-slate-500" style="display:inline-block">
                        <input value="{{ $searchString ?? '' }}" type="text" class="form-control w-56 box pr-10"
                            placeholder="Search title, plan, price..." id="searchString" name="searchString">
                        @if (!empty($searchString))
                            <a href="{{ route('report-plans-list', ['report_type' => $selectedType ?? '']) }}">
                                <i class="w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0" data-lucide="x"></i>
                            </a>
                        @else
                            <i class="w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0" data-lucide="search"></i>
                        @endif
                    </div>
                    <button class="btn btn-primary shadow-md">Search</button>
                </form>
            </div>
        </div>
    </div>

    @if ($totalRecords > 0)
        <div class="grid grid-cols-12 gap-6 mt-5">
            <div class="intro-y col-span-12 overflow-auto lg:overflow-visible list-table">
                <table class="table table-report mt-2">
                    <thead>
                        <tr>
                            <th class="whitespace-nowrap">#</th>
                            <th class="whitespace-nowrap">IMAGE</th>
                            <th class="whitespace-nowrap">TYPE</th>
                            <th class="whitespace-nowrap">TITLE</th>
                            <th class="whitespace-nowrap">PLAN / DURATION</th>
                            <th class="whitespace-nowrap">PRICE</th>
                            <th class="text-center whitespace-nowrap">STATUS</th>
                            <th class="text-center whitespace-nowrap">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $no = 0;
                        @endphp
                        @foreach ($plans as $plan)
                            <tr class="intro-x">
                                <td class="w-10">{{ ($page - 1) * 15 + ++$no }}</td>
                                <td class="w-20">
                                    <div class="flex">
                                        <div class="w-12 h-12 image-fit zoom-in">
                                            @if($plan->image)
                                                <img class="rounded-md" src="{{ Str::startsWith($plan->image, ['http://','https://']) ? $plan->image : '/' . $plan->image }}"
                                                    onerror="this.onerror=null;this.src='{{ asset('build/assets/images/default.jpg') }}';"
                                                    alt="Plan image" />
                                            @else
                                                <div class="w-12 h-12 rounded-md bg-slate-200 flex items-center justify-center text-slate-500 font-bold">
                                                    @if($plan->report_type == 'matchmaking')
                                                        <i data-lucide="heart" class="w-6 h-6 text-danger"></i>
                                                    @elseif($plan->report_type == 'remedies')
                                                        <i data-lucide="sparkles" class="w-6 h-6 text-warning"></i>
                                                    @else
                                                        <i data-lucide="file-text" class="w-6 h-6 text-primary"></i>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($plan->report_type == 'matchmaking')
                                        <span class="badge px-2.5 py-1 rounded text-white font-medium shadow-sm" style="background:#e11d48; font-size: 11.5px;">
                                            <i data-lucide="heart" class="w-3 h-3 inline mr-1"></i> Matchmaking
                                        </span>
                                    @elseif($plan->report_type == 'remedies')
                                        <span class="badge px-2.5 py-1 rounded text-dark font-medium shadow-sm" style="background:#f59e0b; font-size: 11.5px;">
                                            <i data-lucide="sparkles" class="w-3 h-3 inline mr-1"></i> Remedies
                                        </span>
                                    @else
                                        <span class="badge px-2.5 py-1 rounded text-white font-medium shadow-sm" style="background:#2563eb; font-size: 11.5px;">
                                            <i data-lucide="file-text" class="w-3 h-3 inline mr-1"></i> Kundli
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="font-medium whitespace-nowrap text-dark font-14">{{ $plan->title }}</div>
                                    @if($plan->description)
                                        <div class="text-slate-500 text-xs truncate mt-0.5" style="max-width: 250px;">{{ $plan->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-primary/10 text-primary font-medium px-2 py-1 rounded" style="font-size: 13px; font-weight: 600;">
                                        <i data-lucide="clock" class="w-3.5 h-3.5 inline mr-1"></i> {{ $plan->plan }}
                                    </span>
                                </td>
                                <td>
                                    <div class="font-bold text-success font-14">₹{{ number_format($plan->price, 2) }}</div>
                                </td>
                                <td class="w-40 text-center">
                                    <div class="form-check form-switch justify-center w-full sm:w-auto sm:ml-auto mt-3 sm:mt-0 mr-3">
                                        <input class="toggle-class show-code form-check-input mr-3 ml-3" type="checkbox"
                                            href="javascript:;" data-tw-toggle="modal"
                                            {{ $plan->isActive ? 'checked' : '' }}
                                            onclick="editStatus({{ $plan->id }}, {{ $plan->isActive }})"
                                            data-tw-target="#verified">
                                    </div>
                                </td>
                                <td class="table-report__action w-56 text-center">
                                    <div class="flex justify-center items-center">
                                        <a class="flex items-center mr-3 text-primary" href="javascript:;"
                                            data-tw-target="#edit-plan" data-tw-toggle="modal"
                                            data-plan-id="{{ $plan->id }}"
                                            data-plan-image="{{ $plan->image ?? '' }}"
                                            data-plan-title="{{ $plan->title }}"
                                            data-plan-report-type="{{ $plan->report_type ?? 'kundli' }}"
                                            data-plan-duration="{{ $plan->plan }}"
                                            data-plan-price="{{ $plan->price }}"
                                            data-plan-mrp="{{ $plan->mrp }}"
                                            data-plan-description="{{ $plan->description ?? '' }}"
                                            data-plan-pdf="{{ $plan->pdf_file ?? '' }}"
                                            onclick="editbtn(this)">
                                            <i data-lucide="check-square" class="w-4 h-4 mr-1"></i> Edit
                                        </a>
                                        <a class="flex items-center text-danger" href="javascript:;"
                                            data-tw-target="#delete-confirmation-modal" data-tw-toggle="modal"
                                            onclick="delbtn({{ $plan->id }})">
                                            <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="d-inline text-slate-500 pagecount">Showing {{ $start }} to {{ $end }} of {{ $totalRecords }} entries</div>
        <div class="d-inline addbtn intro-y col-span-12 float-right">
            <nav class="w-full sm:w-auto sm:mr-auto">
                <ul class="pagination">
                    <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('report-plans-list', ['page' => $page - 1, 'searchString' => $searchString, 'report_type' => $selectedType ?? '']) }}">
                            <i class="w-4 h-4" data-lucide="chevron-left"></i>
                        </a>
                    </li>
                    @for ($i = 0; $i < $totalPages; $i++)
                        <li class="page-item {{ $page == $i + 1 ? 'active' : '' }} ">
                            <a class="page-link" href="{{ route('report-plans-list', ['page' => $i + 1, 'searchString' => $searchString, 'report_type' => $selectedType ?? '']) }}">{{ $i + 1 }}</a>
                        </li>
                    @endfor
                    <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('report-plans-list', ['page' => $page + 1, 'searchString' => $searchString, 'report_type' => $selectedType ?? '']) }}">
                            <i class="w-4 h-4" data-lucide="chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    @else
        <div class="intro-y mt-5" style="height:100%">
            <div style="display:flex;align-items:center;justify-content:center;height:100%;">
                <div style="text-align:center">
                    <img src="/build/assets/images/nodata.png" style="height:290px" alt="No data available">
                    <h3 class="text-center mt-4">No Report Plans Available</h3>
                    <p class="text-slate-500 mt-1">Click "Add Report Plan" to create a new duration/pricing plan.</p>
                </div>
            </div>
        </div>
    @endif

    <!-- ADD MODAL -->
    <div id="add-plan" class="modal" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Add New Report Plan</h2>
                </div>
                <form id="add-plan-form" action="{{ route('addReportPlan') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="p-5">
                        <div class="grid grid-cols-12 gap-4">
                            <!-- Image Upload & Preview -->
                            <div class="col-span-12">
                                <label for="image" class="form-label font-medium">Plan Image / Banner</label>
                                <div class="flex items-center gap-4">
                                    <img id="thumb" width="120px" class="rounded-md border p-1" alt="Preview" style="display:none" />
                                    <div>
                                        <input type="file" class="form-control p-2" name="image" id="image" onchange="preview()" accept="image/*">
                                        <small class="text-slate-500 block mt-1">Accepts JPG, PNG, WEBP, SVG (Max 5MB)</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Report Type Selection (Kundli or Matchmaking or Remedies) -->
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label for="report_type" class="form-label font-medium">Report Type / Category <span class="text-danger">*</span></label>
                                <select name="report_type" id="report_type" class="form-select font-medium" required>
                                    <option value="kundli">🔮 Kundli Report</option>
                                    <option value="matchmaking">❤️ Matchmaking Report</option>
                                    
                                </select>
                                <small class="text-slate-500">Choose whether this plan is for Kundli or Matchmaking</small>
                            </div>

                            <!-- Title -->
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label for="title" class="form-label font-medium">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" placeholder="e.g. 5-Year Kundli Horoscope Report" required>
                            </div>

                            <!-- Price -->
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label for="price" class="form-label font-medium">Price (₹ INR) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text">₹</div>
                                    <input type="number" step="0.01" min="0" name="price" class="form-control" placeholder="499" required>
                                </div>
                            </div>

                            @if(Schema::hasColumn('report_plans', 'mrp'))
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label class="form-label font-medium">Actual Price (₹ INR)</label>
                                <div class="input-group">
                                    <div class="input-group-text">₹</div>
                                    <input type="number" step="0.01" min="0" name="mrp" class="form-control" placeholder="e.g. 99">
                                </div>
                                <div class="form-help">Shown crossed out on the website. Leave empty if there is no discount.</div>
                            </div>
                            @endif

                            <!-- Plan / Duration with Dropdown Presets & Manual Text Input -->
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label class="form-label font-medium">Plan / Duration <span class="text-danger">*</span></label>
                                
                                <div class="grid grid-cols-12 gap-2">
                                    <div class="col-span-12 sm:col-span-5">
                                        <select id="addPlanPreset" class="form-select" onchange="applyPlanPreset(this.value, 'addPlanInput')">
                                            <option value="">-- Presets --</option>
                                            <option value="1 Month">1 Month</option>
                                            <option value="3 Months">3 Months</option>
                                            <option value="5 Months">5 Months</option>
                                            <option value="6 Months">6 Months</option>
                                            <option value="1 Year">1 Year</option>
                                            <option value="2 Years">2 Years</option>
                                            <option value="5 Years">5 Years</option>
                                            <option value="10 Years">10 Years</option>
                                            <option value="Lifetime">Lifetime</option>
                                            <option value="custom">✏️ Custom...</option>
                                        </select>
                                    </div>
                                    <div class="col-span-12 sm:col-span-7">
                                        <input type="text" name="plan" id="addPlanInput" list="planDatalist" class="form-control" placeholder="e.g. 1 Month, 5 Months" required>
                                    </div>
                                </div>

                                <datalist id="planDatalist">
                                    <option value="1 Month">
                                    <option value="3 Months">
                                    <option value="5 Months">
                                    <option value="6 Months">
                                    <option value="1 Year">
                                    <option value="2 Years">
                                    <option value="5 Years">
                                    <option value="10 Years">
                                    <option value="Lifetime">
                                </datalist>
                            </div>

                            <!-- PDF File -->
                            <div class="col-span-12 mt-3">
                                <label for="pdf_file" class="form-label font-medium">Upload PDF File</label>
                                <input type="file" name="pdf_file" id="pdf_file" class="form-file-control w-full p-2 border rounded" accept="application/pdf">
                                <small class="text-slate-500 block mt-1">Optional. Max size 20MB.</small>
                            </div>

                            <!-- Description -->
                            <div class="col-span-12 mt-3">
                                <label for="add_description" class="form-label font-medium">Description / Highlights</label>
                                <textarea name="description" id="add_description" class="form-control" rows="3" placeholder="Short description, key features included in this plan..."></textarea>
                            </div>
                        </div>

                        <div class="mt-5 text-right">
                            <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-2">Cancel</button>
                            <button type="submit" class="btn btn-primary shadow-md w-32">Add Plan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- EDIT MODAL -->
    <div id="edit-plan" class="modal" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Edit Report Plan</h2>
                </div>
                <form id="edit-plan-form" action="{{ route('editReportPlan') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="filed_id" name="filed_id">
                    <div class="p-5">
                        <div class="grid grid-cols-12 gap-4">
                            <!-- Existing Image & Replace Input -->
                            <div class="col-span-12">
                                <label class="form-label font-medium">Plan Image / Banner</label>
                                <div class="flex items-center gap-4">
                                    <img id="thumbs" width="120px" class="rounded-md border p-1" alt="Current image" onerror="this.style.display='none';" />
                                    <div>
                                        <input type="file" class="form-control p-2" name="image" onchange="previews()" accept="image/*">
                                        <small class="text-slate-500 block mt-1">Leave empty to keep current image</small>
                                    </div>
                                </div>
                            </div>

                            <!-- Report Type Selection -->
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label for="ereport_type" class="form-label font-medium">Report Type / Category <span class="text-danger">*</span></label>
                                <select name="report_type" id="ereport_type" class="form-select font-medium" required>
                                    <option value="kundli">🔮 Kundli Report</option>
                                    <option value="matchmaking">❤️ Matchmaking Report</option>
                                    
                                </select>
                            </div>

                            <!-- Title -->
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label for="etitle" class="form-label font-medium">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="etitle" class="form-control" required>
                            </div>

                            <!-- Price -->
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label for="eprice" class="form-label font-medium">Price (₹ INR) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <div class="input-group-text">₹</div>
                                    <input type="number" step="0.01" min="0" name="price" id="eprice" class="form-control" required>
                                </div>
                            </div>

                            @if(Schema::hasColumn('report_plans', 'mrp'))
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label class="form-label font-medium">Actual Price (₹ INR)</label>
                                <div class="input-group">
                                    <div class="input-group-text">₹</div>
                                    <input type="number" step="0.01" min="0" name="mrp" id="emrp" class="form-control" placeholder="e.g. 99">
                                </div>
                                <div class="form-help">Shown crossed out on the website. Leave empty if there is no discount.</div>
                            </div>
                            @endif

                            <!-- Plan / Duration -->
                            <div class="col-span-12 sm:col-span-6 mt-3">
                                <label class="form-label font-medium">Plan / Duration <span class="text-danger">*</span></label>
                                
                                <div class="grid grid-cols-12 gap-2">
                                    <div class="col-span-12 sm:col-span-5">
                                        <select id="editPlanPreset" class="form-select" onchange="applyPlanPreset(this.value, 'eplan')">
                                            <option value="">-- Presets --</option>
                                            <option value="1 Month">1 Month</option>
                                            <option value="3 Months">3 Months</option>
                                            <option value="5 Months">5 Months</option>
                                            <option value="6 Months">6 Months</option>
                                            <option value="1 Year">1 Year</option>
                                            <option value="2 Years">2 Years</option>
                                            <option value="5 Years">5 Years</option>
                                            <option value="10 Years">10 Years</option>
                                            <option value="Lifetime">Lifetime</option>
                                            <option value="custom">✏️ Custom...</option>
                                        </select>
                                    </div>
                                    <div class="col-span-12 sm:col-span-7">
                                        <input type="text" name="plan" id="eplan" list="planDatalist" class="form-control" required>
                                    </div>
                                </div>
                            </div>

                            <!-- PDF File -->
                            <div class="col-span-12 mt-3">
                                <label for="epdf_file" class="form-label font-medium">Upload PDF File</label>
                                <input type="file" name="pdf_file" id="epdf_file" class="form-file-control w-full p-2 border rounded" accept="application/pdf">
                                <small class="text-slate-500 block mt-1">Leave empty to keep current PDF.</small>
                                <div id="current_pdf_link" class="mt-2 text-sm text-primary font-medium" style="display:none;">
                                    <a href="#" target="_blank" id="epdf_anchor">View Current PDF</a>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="col-span-12 mt-3">
                                <label for="edit_description" class="form-label font-medium">Description / Highlights</label>
                                <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                        <div class="mt-5 text-right">
                            <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-2">Cancel</button>
                            <button type="submit" class="btn btn-primary shadow-md w-36">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- DELETE MODAL -->
    <div id="delete-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <div class="p-5 text-center">
                        <i data-lucide="x-circle" class="w-16 h-16 text-danger mx-auto mt-3"></i>
                        <div class="text-3xl mt-5">Are you sure?</div>
                        <div class="text-slate-500 mt-2">Do you really want to delete this report plan? <br>This action cannot be undone.</div>
                    </div>
                    <form action="{{ route('deleteReportPlan') }}" method="POST">
                        @csrf
                        <input type="hidden" id="del_id" name="del_id">
                        <div class="px-5 pb-8 text-center">
                            <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-1">Cancel</button>
                            <button type="submit" class="btn btn-danger w-24">Delete</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- STATUS TOGGLE MODAL -->
    <div id="verified" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <div class="p-5 text-center">
                        <div class="text-3xl mt-5">Confirm Status Change</div>
                        <div class="text-slate-500 mt-2" id="activeStatusText">You want to change status?</div>
                    </div>
                    <form action="{{ route('reportPlanStatus') }}" method="POST">
                        @csrf
                        <input type="hidden" id="status_id" name="status_id">
                        <div class="px-5 pb-8 text-center">
                            <button class="btn btn-primary mr-3" id="btnActive">Yes, Proceed</button>
                            <a type="button" data-tw-dismiss="modal" class="btn btn-secondary w-24" onclick="location.reload();">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.4/jquery.min.js"></script>
    <script type="text/javascript">
        function editbtn(button) {
            var editModal = document.getElementById('edit-plan');
            if (editModal) editModal.removeAttribute('tabindex');

            var planData = button.dataset;
            var plan = planData.planDuration || '';
            var description = planData.planDescription || '';
            var pdf_file = planData.planPdf || '';
            var image = planData.planImage || '';

            $('#filed_id').val(planData.planId);
            $('#etitle').val(planData.planTitle || '');
            $('#ereport_type').val(planData.planReportType || 'kundli');
            $('#eplan').val(plan);
            $('#eprice').val(planData.planPrice || '');
            $('#emrp').val(planData.planMrp || '');
            $('#edit_description').val(description);
            
            setTimeout(() => {
                if (typeof CKEDITOR !== 'undefined') {
                    if (CKEDITOR.instances.edit_description) {
                        CKEDITOR.instances.edit_description.destroy(true);
                    }
                    CKEDITOR.replace('edit_description', {
                        on: {
                            instanceReady: function(evt) {
                                evt.editor.setData(description || '');
                            }
                        }
                    });
                }
            }, 200);

            var pdfLink = document.getElementById("current_pdf_link");
            var pdfAnchor = document.getElementById("epdf_anchor");
            if (pdf_file && pdf_file.trim() !== '') {
                pdfLink.style.display = "block";
                pdfAnchor.href = pdf_file.startsWith('http') ? pdf_file : ('/' + pdf_file);
            } else {
                pdfLink.style.display = "none";
            }
            
            // Sync preset dropdown if match found
            $('#editPlanPreset').val(plan);
            if (!$('#editPlanPreset').val() && plan) {
                $('#editPlanPreset').val('custom');
            }

            var thumbImg = document.getElementById("thumbs");
            if (image && image.trim() !== '') {
                thumbImg.style.display = "block";
                thumbImg.src = image.startsWith('http') ? image : ('/' + image);
            } else {
                thumbImg.style.display = "none";
            }
        }

        function delbtn(id) {
            $('#del_id').val(id);
        }

        function editStatus(id, isActive) {
            var actionText = isActive ? 'deactivate (set Inactive)' : 'activate (set Active)';
            document.getElementById('activeStatusText').innerHTML = "Are you sure you want to " + actionText + " this report plan?";
            document.getElementById('btnActive').innerHTML = "Yes, " + (isActive ? 'Inactive' : 'Active') + " it";
            $('#status_id').val(id);
        }

        function applyPlanPreset(val, targetInputId) {
            if (val && val !== 'custom') {
                $('#' + targetInputId).val(val);
            } else if (val === 'custom') {
                $('#' + targetInputId).val('').focus();
            }
        }

        function preview() {
            var thumb = document.getElementById("thumb");
            if (event.target.files && event.target.files[0]) {
                thumb.style.display = "block";
                thumb.src = URL.createObjectURL(event.target.files[0]);
            }
        }

        function previews() {
            var thumbs = document.getElementById("thumbs");
            if (event.target.files && event.target.files[0]) {
                thumbs.style.display = "block";
                thumbs.src = URL.createObjectURL(event.target.files[0]);
            }
        }

        $(window).on('load', function() {
            $('.loader').hide();
        });

        document.getElementById('pdf_file').addEventListener('change', function(event) {
            var fileNameText = event.target.files.length ? '<span class="text-primary font-medium">Selected: ' + event.target.files[0].name + '</span>' : "Optional. Max size 20MB.";
            this.nextElementSibling.innerHTML = fileNameText;
        });

        document.getElementById('epdf_file').addEventListener('change', function(event) {
            var fileNameText = event.target.files.length ? '<span class="text-primary font-medium">Selected: ' + event.target.files[0].name + '</span>' : "Leave empty to keep current PDF.";
            this.nextElementSibling.innerHTML = fileNameText;
        });

        function openAddModal() {
            document.getElementById('add-plan-form').reset(); 
            document.getElementById('thumb').style.display='none';
            var addModal = document.getElementById('add-plan');
            if (addModal) addModal.removeAttribute('tabindex');
            
            setTimeout(() => {
                if (typeof CKEDITOR !== 'undefined') {
                    if (CKEDITOR.instances.add_description) {
                        CKEDITOR.instances.add_description.destroy(true);
                    }
                    CKEDITOR.replace('add_description', {
                        on: {
                            instanceReady: function(evt) {
                                evt.editor.setData('');
                            }
                        }
                    });
                }
            }, 200);
        }

        // Fix Tailwind/Bootstrap modal focus trap breaking CKEditor 4/5 (Enter key & dropdowns & iframe focus)
        $(window).on('load', function() {
            const observer = new MutationObserver((mutations) => {
                mutations.forEach((mutation) => {
                    if (mutation.type === 'attributes' && mutation.attributeName === 'tabindex') {
                        if (mutation.target.classList.contains('modal') || mutation.target.classList.contains('modal-dialog')) {
                            mutation.target.removeAttribute('tabindex');
                        }
                    }
                });
            });

            document.querySelectorAll('.modal, .modal-dialog').forEach(modal => {
                modal.removeAttribute('tabindex');
                observer.observe(modal, { attributes: true });
            });

            document.querySelectorAll('.modal').forEach(modal => {
                const originalContains = modal.contains;
                modal.contains = function(node) {
                    if (node && (node.nodeType === 9 || (node.ownerDocument && node.ownerDocument !== document))) {
                        return true;
                    }
                    if (node && node.closest && node.closest('.cke, .cke_dialog, .ck-editor')) {
                        return true;
                    }
                    return originalContains.call(this, node);
                };
            });

            document.addEventListener('focusin', function (e) {
                let target = e.target;
                if (!target) return;
                
                if (target.nodeType === 9 || target === window || (target.ownerDocument && target.ownerDocument !== document)) {
                    e.stopImmediatePropagation();
                    return;
                }
                
                if (typeof target.closest === 'function') {
                    if (target.closest('.ck-balloon-panel, .ck-dropdown__panel, .ck, .cke, .cke_dialog')) {
                        e.stopImmediatePropagation();
                    }
                }
            }, true);
        });
    </script>
@endsection
