@extends('../layout/' . $layout)

@section('subhead')
    <title>Report Request History</title>
@endsection

@section('subcontent')
    @php
        $currency = DB::table('systemflag')
            ->where('name', 'currencySymbol')
            ->select('value')
            ->first();
    @endphp
    <div class="loader"></div>
    <h2 class="intro-y text-lg font-medium mt-10 d-inline">Report Request History</h2>
    @if ($totalRecords > 0)
        <a data-tw-toggle="modal" data-tw-target="#add-skill"
            class="btn btn-primary shadow-md mr-2 mt-10 d-inline addbtn printpdf">PDF</a>
        <a class="btn btn-primary shadow-md mr-2 mt-10 d-inline addbtn downloadcsv">CSV</a>
    @endif
    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-2">
            <div class="w-full sm:w-auto mt-3 sm:mt-0 sm:ml-auto md:ml-0">
                <form action="{{ route('reportrequest') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="w-56 relative text-slate-500" style="display:inline-block">
                        <input value="{{ $searchString }}" type="text" class="form-control w-56 box pr-10"
                            placeholder="Search..." id="searchString" name="searchString">
                        @if (!$searchString)
                            <i class="w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0" data-lucide="search"></i>
                        @else
                            <a href="{{ route('reportrequest') }}"><i
                                    class="w-4 h-4 absolute my-auto inset-y-0 mr-3 right-0" data-lucide="x"></i></a>
                        @endif
                    </div>
                    <button class="btn btn-primary shadow-md mr-2">Search</button>
                </form>
            </div>
             <!-- Separate Date Range Filter Form -->
             <div class="w-full sm:w-auto mt-3 sm:mt-0 sm:ml-auto md:ml-auto">
                <form action="{{ route('reportrequest') }}" method="GET" enctype="multipart/form-data" id="filterForm">
                    <!-- From Date -->
                    <label for="from_date" class="font-bold">From :</label>
                    <div class="relative inline-block mr-2">
                        <input type="text" name="from_date" id="from_date" value="{{ $from_date ? \Carbon\Carbon::parse($from_date)->format('d-m-Y') : '' }}"
                            class="form-control w-56 box pr-10" placeholder="dd-mm-yyyy" inputmode="numeric"
                            pattern="(0[1-9]|[12][0-9]|3[01])-(0[1-9]|1[0-2])-[0-9]{4}">
                        <button type="button" class="absolute inset-y-0 right-0 px-3 text-slate-500" aria-label="Choose from date"
                            onclick="openDatePicker('from_date', 'from_date_picker')">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                        </button>
                        <input type="date" id="from_date_picker" class="absolute opacity-0 pointer-events-none" tabindex="-1"
                            onchange="setDateValue('from_date', this.value)">
                    </div>

                    <!-- To Date -->
                    <label for="to_date" class="font-bold">To :</label>
                    <div class="relative inline-block mr-2">
                        <input type="text" name="to_date" id="to_date" value="{{ $to_date ? \Carbon\Carbon::parse($to_date)->format('d-m-Y') : '' }}"
                            class="form-control w-56 box pr-10" placeholder="dd-mm-yyyy" inputmode="numeric"
                            pattern="(0[1-9]|[12][0-9]|3[01])-(0[1-9]|1[0-2])-[0-9]{4}">
                        <button type="button" class="absolute inset-y-0 right-0 px-3 text-slate-500" aria-label="Choose to date"
                            onclick="openDatePicker('to_date', 'to_date_picker')">
                            <i data-lucide="calendar" class="w-4 h-4"></i>
                        </button>
                        <input type="date" id="to_date_picker" class="absolute opacity-0 pointer-events-none" tabindex="-1"
                            onchange="setDateValue('to_date', this.value)">
                    </div>

                    <button class="btn btn-primary shadow-md mr-2">Filter</button>
                    <button type="button" id="clearButton" class="btn btn-secondary">
                        <i data-lucide="x"  class="w-4 h-4 mr-1"></i> Clear
                    </button>
                </form>
              </div>
        </div>
    </div>
    <!-- BEGIN: Data List -->
    @if ($totalRecords > 0)
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible list-table">
            <table class="table table-report -mt-2" aria-label="call-history">
                <thead class="sticky-top">
                    <tr>
                        <th class="whitespace-nowrap">#</th>
                        <th class=" whitespace-nowrap">USER</th>
                        <th class="text-center whitespace-nowrap">{{ucwords($professionTitle)}}</th>
                        <th class="text-center whitespace-nowrap">REPORT TYPE</th>
                        <th class="text-center whitespace-nowrap">REPORT DATE</th>
                        <th class="text-center whitespace-nowrap">REPORT CHARGE</th>
                        <th class="text-center whitespace-nowrap">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $no = 0;
                    @endphp
                    @foreach ($reportRequest as $req)
                        <tr class="intro-x">
                            <td>{{ ($page - 1) * 15 + ++$no }}</td>

                            <td>
                                <div class="font-medium whitespace-nowrap">{{ $req->userName ?? 'Customer' }}</div>
                                @if(!empty($req->userContactNo) && $req->userContactNo != '-')
                                    <div class="text-slate-500 text-xs whitespace-nowrap mt-0.5"><i data-lucide="phone" class="w-3 h-3 inline mr-1"></i>{{ $req->userContactNo }}</div>
                                @endif
                                @if(!empty($req->whatsapp_no))
                                    <div class="text-emerald-600 text-xs whitespace-nowrap mt-0.5"><i data-lucide="message-circle" class="w-3 h-3 inline mr-1"></i>WA: {{ $req->whatsapp_no }}</div>
                                @endif
                                @if(!empty($req->email))
                                    <div class="text-slate-500 text-xs whitespace-nowrap mt-0.5"><i data-lucide="mail" class="w-3 h-3 inline mr-1"></i>{{ $req->email }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($req->astrologerName && $req->astrologerName != 'System / Store Plan' && $req->astrologerName != '-')
                                    <div class="font-medium whitespace-nowrap">{{ $req->astrologerName }}</div>
                                    @if(!empty($req->astrologerContactNo) && $req->astrologerContactNo != '-')
                                        <div class="text-slate-500 text-xs whitespace-nowrap mt-0.5">{{ $req->astrologerContactNo }}</div>
                                    @endif
                                @else
                                    <span class="py-1 px-2.5 rounded-full text-xs bg-slate-100 text-slate-600 font-medium inline-block border border-slate-200">
                                        System / Store Plan
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                {{ $req->title }}
                            </td>
                            <td class="text-center">
                                {{ date('d-m-Y', strtotime($req->created_at)) ? date('d-m-Y ', strtotime($req->created_at)) : '--' }}
                            </td>
                            <td class="text-center">
                                {{ $currency->value }} {{ number_format($req->reportRate,2) }}
                            </td>
                            <td class="table-report__action w-56">
                                <div class="flex justify-center items-center">
                                    <button
                                        onclick='showReportDetail(@json($req))'
                                        data-tw-target="#detail" data-tw-toggle="modal"
                                        class="flex items-center mr-3 text-success">
                                        <i data-lucide="eye" class="w-4 h-4 mr-1"></i>View
                                    </button>
                                    @if ($req->reportFile)
                                        <a class="flex items-center mr-3 text-success" href="/{{ $req->reportFile }}"
                                            target="_blank">
                                            <i data-lucide="download" class="w-4 h-4 mr-1"></i>Download
                                        </a>
                                    @endif
                                    <a class="flex items-center text-danger" href="javascript:;" data-tw-toggle="modal" data-tw-target="#delete-confirmation-modal" onclick="delbtn({{ $req->id }})">
                                        <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i>Delete
                                    </a>
                                </div>
                            </td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-inline text-slate-500 pagecount">Showing {{ $start }} to {{ $end }} of
            {{ $totalRecords }} entries</div>
        <div class="d-inline addbtn intro-y col-span-12">
            <nav class="w-full sm:w-auto sm:mr-auto">
                <ul class="pagination" id="pagination">
                    <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                        <a class="page-link"
                            href="{{ route('reportrequest', ['page' => $page - 1, 'searchString' => $searchString]) }}">
                            <i class="w-4 h-4" data-lucide="chevron-left"></i>
                        </a>
                    </li>
                    @for ($i = 0; $i < $totalPages; $i++)
                        <li class="page-item {{ $page == $i + 1 ? 'active' : '' }} ">
                            <a class="page-link"
                                href="{{ route('reportrequest', ['page' => $i + 1, 'searchString' => $searchString]) }}">{{ $i + 1 }}</a>
                        </li>
                    @endfor
                    <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                        <a class="page-link"
                            href="{{ route('reportrequest', ['page' => $page + 1, 'searchString' => $searchString]) }}">
                            <i class="w-4 h-4" data-lucide="chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    @else
        <div class="intro-y mt-5" style="height:100%">
            <div style="display:flex;align-items:center;height:100%;">
                <div style="margin:auto">
                    <img src="/build/assets/images/nodata.png" style="height:290px" alt="noData">
                    <h3 class="text-center">No Data Available</h3>
                </div>
            </div>
        </div>
    @endif
    <div id="detail" class="modal " tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Request Data</h2>
                </div>
                <div id="details" class="p-3">
                </div>
                <div class="px-5 pb-8"><a type="button" data-tw-dismiss="modal" class="btn btn-secondary w-24">Cancel</a>
                </div>
            </div>
        </div>
    </div>
    <!-- BEGIN: Delete Confirmation Modal -->
    <div id="delete-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <div class="p-5 text-center">
                        <i data-lucide="x-circle" class="w-16 h-16 text-danger mx-auto mt-3"></i>
                        <div class="text-3xl mt-5">Are you sure?</div>
                        <div class="text-slate-500 mt-2">Do you really want to delete this report request? <br>This process cannot be undone.</div>
                    </div>
                    <form action="{{ route('deleteReportRequest') }}" method="POST">
                        @method('DELETE')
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
    <!-- END: Delete Confirmation Modal -->
@endsection
@section('script')
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.4/jquery.min.js"  ></script>
    <script type="text/javascript">
        var spinner = $('.loader');

        function delbtn(id) {
            $('#del_id').val(id);
        }

        function formatBirthDate(value) {
            if (!value) return '-';

            var datePart = String(value).split('T')[0].split(' ')[0];
            var parts = datePart.split('-');
            if (parts.length === 3 && parts[0].length === 4) {
                return parts[2] + '-' + parts[1] + '-' + parts[0];
            }

            return value;
        }

        function showReportDetail(data) {
            var name = ((data.firstName || '') + ' ' + (data.lastName || '')).trim();
            if (!name) name = data.userName || '-';
            
            var locParts = [data.city, data.state, data.country].filter(Boolean);
            var loc = locParts.length > 0 ? locParts.join(', ') : (data.birthPlace || '-');

            var html = "<table class='table table-report'><tbody>" +
                "<tr class='intro-x'><td class='font-bold w-48'>Name</td><td>" + name + "</td></tr>" +
                "<tr><td class='font-bold'>DOB (Birth Date)</td><td>" + formatBirthDate(data.birthDate) + "</td></tr>" +
                "<tr><td class='font-bold'>Time (Birth Time)</td><td>" + (data.birthTime || '-') + "</td></tr>" +
                "<tr><td class='font-bold'>Place (Birth Place)</td><td>" + (data.birthPlace || '-') + "</td></tr>" +
                "<tr><td class='font-bold'>Calling NO.</td><td>" + (data.contactNo || data.userContactNo || '-') + "</td></tr>" +
                "<tr><td class='font-bold'>WP. NO (WhatsApp)</td><td>" + (data.whatsapp_no || '-') + "</td></tr>" +
                "<tr><td class='font-bold'>Email</td><td>" + (data.email || '-') + "</td></tr>" +
                "<tr><td class='font-bold'>PIN (Pincode)</td><td>" + (data.pincode || '-') + "</td></tr>" +
                "<tr><td class='font-bold'>City / State / Country</td><td>" + loc + "</td></tr>" +
                "<tr><td class='font-bold'>Gender</td><td>" + (data.gender || '-') + "</td></tr>" +
                "<tr><td class='font-bold'>Answer Language</td><td>" + (data.answerLanguage || '-') + "</td></tr>" +
                "<tr><td class='font-bold'>Report Details / Comments</td><td>" + (data.comments || data.title || '-') + "</td></tr>";
                
            if (data.partnerName) {
                html += "<tr><td class='font-bold'>Partner Name</td><td>" + data.partnerName + "</td></tr>" +
                    "<tr><td class='font-bold'>Partner BirthDate</td><td>" + formatBirthDate(data.partnerBirthDate) + "</td></tr>" +
                    "<tr><td class='font-bold'>Partner BirthTime</td><td>" + (data.partnerBirthTime || '-') + "</td></tr>" +
                    "<tr><td class='font-bold'>Partner Birth Place</td><td>" + (data.partnerBirthPlace || '-') + "</td></tr>";
            }
            
            html += "</tbody></table>";
            document.getElementById('details').innerHTML = html;
        }

        // Backward-compatible getDetail
        function getDetail($firstName, $lastName, $contactNo, $gender, $birthDate, $birthTime, $birthPlace, $occupation,
            $maritalStatus, $answerLanguage, $partnerName, $partnerBirthDate, $partnerBirthTime, $partnerBirthPlace,
            $comments) {
            showReportDetail({
                firstName: $firstName,
                lastName: $lastName,
                contactNo: $contactNo,
                gender: $gender,
                birthDate: $birthDate,
                birthTime: $birthTime,
                birthPlace: $birthPlace,
                occupation: $occupation,
                maritalStatus: $maritalStatus,
                answerLanguage: $answerLanguage,
                partnerName: $partnerName,
                partnerBirthDate: $partnerBirthDate,
                partnerBirthTime: $partnerBirthTime,
                partnerBirthPlace: $partnerBirthPlace,
                comments: $comments
            });
        }
        jQuery(function() {
            jQuery('.printpdf').click(function(e) {
                e.preventDefault();
                spinner.show();
                var searchString = $("#searchString").val();
                jQuery.ajax({
                    type: 'GET',
                    url: "{{ route('printReport') }}",
                    data: {
                        "searchString": searchString,
                    },
                    xhrFields: {
                        responseType: 'blob'
                    },
                    success: function(data) {
                        if (jQuery.isEmptyObject(data.error)) {
                            var blob = new Blob([data]);
                            var link = document.createElement('a');
                            link.href = window.URL.createObjectURL(blob);
                            link.download = "ReportHistory.pdf";
                            link.click();
                            spinner.hide();
                            location.reload();
                        } else {
                            spinner.hide();
                        }
                    }
                });
            });
            jQuery('.downloadcsv').click(function(e) {
                e.preventDefault();
                spinner.show();
                var searchString = $("#searchString").val();
                jQuery.ajax({
                    type: 'GET',
                    url: "{{ route('exportReportCSV') }}",
                    data: {
                        "searchString": searchString,
                    },
                    xhrFields: {
                        responseType: 'blob'
                    },
                    success: function(data) {
                        if (jQuery.isEmptyObject(data.error)) {
                            var blob = new Blob([data]);
                            var link = document.createElement('a');
                            link.href = window.URL.createObjectURL(blob);
                            link.download = "reportHistory.csv";
                            link.click();
                            spinner.hide();
                        } else {
                            spinner.hide();
                        }
                    }
                });
            });
        });
    </script>
    <script>
        $(window).on('load', function() {
            $('.loader').hide();
        });

        function openDatePicker(displayId, pickerId) {
            var display = document.getElementById(displayId);
            var picker = document.getElementById(pickerId);
            var parts = display.value.split('-');

            if (parts.length === 3 && parts[0].length === 2) {
                picker.value = parts[2] + '-' + parts[1] + '-' + parts[0];
            }

            if (typeof picker.showPicker === 'function') {
                picker.showPicker();
            } else {
                picker.click();
            }
        }

        function setDateValue(displayId, value) {
            if (!value) return;

            var parts = value.split('-');
            document.getElementById(displayId).value = parts[2] + '-' + parts[1] + '-' + parts[0];
        }

        $('#filterForm').on('submit', function(event) {
            var valid = true;

            ['from_date', 'to_date'].forEach(function(id) {
                var input = document.getElementById(id);
                var value = input.value.trim();
                input.setCustomValidity('');

                if (!value) return;

                var match = value.match(/^(\d{2})-(\d{2})-(\d{4})$/);
                if (!match) {
                    input.setCustomValidity('Enter the date in dd-mm-yyyy format.');
                    valid = false;
                    return;
                }

                input.value = match[3] + '-' + match[2] + '-' + match[1];
            });

            if (!valid) {
                event.preventDefault();
                this.reportValidity();
            }
        });

        document.getElementById('clearButton').addEventListener('click', function () {
            const form = document.getElementById('filterForm');
            form.reset(); // Reset the form fields to their default values
            window.location.href = "{{ route('reportrequest') }}"; // Redirect to remove query parameters
        });
    </script>
@endsection
