@extends('../layout/' . $layout)

@section('subhead')
    <title>Daily Horoscope</title>
@endsection

@section('subcontent')
    <div class="loader"></div>
    <div class="grid-cols-12 mt-10" style="width:100%">
        <h2 class="d-inline intro-y text-lg font-medium  mr-2 dailytitle">Daily Horoscope</h2>
        <form action="{{ route('dailyHoroscope') }}" method="POST" enctype="multipart/form-data" class="addbtn">
            @csrf
            <div class="relative w-56 mx-auto horodate" style="display: inline-block; margin-left: 13px;
        ">
                <div
                    class="absolute rounded-l w-10 h-full flex items-center justify-center bg-slate-100 border text-slate-500 dark:bg-darkmode-700 dark:border-darkmode-800 dark:text-slate-400">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                </div>
                <input type="text" id="filterDate" name="filterDate" class="datepicker form-control pl-12"
                    data-single-mode="true" value={{ $filterDate }}>
            </div>
            {{-- <div style="display: inline-block" class="input mt-2 sm:mt-0">
                <select class="form-control w-full" id="filterSign" name="filterSign" value="filterSign">
                    @foreach ($signs as $sign)
                        <option id="signId" @if ($sign['id'] == $selectedId) selected @endif
                            value="{{ $sign['id'] }}">
                            {{ $sign['name'] }}</option>
                    @endforeach
                </select>
            </div> --}}
            <button style="display:inline-flex;top: 4px; position: relative;" id="deletebtn"
                class="btn btn-primary mr-2 mb-2"><i data-lucide="filter" class="deletebtn w-4 h-4 mr-2"></i>Apply</button>
        </form>
    </div>
 

@if ($totalRecords > 0)
    <div class="intro-y col-span-12 overflow-auto lg:overflow-visible list-table mt-5">
        <table class="table table-report -mt-2" aria-label="call-history">
            <thead class="sticky-top">
            
<tr>
<th class="whitespace-nowrap">#</th>
<th class="whitespace-nowrap">Sign ID</th>
<th class="whitespace-nowrap">Lucky Color</th>
<th class="whitespace-nowrap">Color Code</th>
<th class="whitespace-nowrap">Lucky Number</th>
<th class="whitespace-nowrap">Love</th>
<th class="whitespace-nowrap">Career</th>
<th class="whitespace-nowrap">Health</th>
<th class="whitespace-nowrap">Money</th>
<th class="whitespace-nowrap">Travel</th>
<th class="whitespace-nowrap">Mood</th>
<th class="whitespace-nowrap">Date</th>
</tr>
</thead>
            <tbody>
                @php
                    $no = 0;
                @endphp
                @foreach ($dailyHoroscope as $horoscope)
                    <tr class="intro-x">
                        <td>{{ ($page - 1) * 15 + ++$no }}</td>

                        <td>
                            {{ $horoscope->horoscopeSignId }}
                        </td>
						  <td>
                            {{ $horoscope->luckyColor }}
                        </td>
                        <td>
                            <h6
                            style="background-color:{{ $horoscope->lucky_color_code }};color:{{ $horoscope->lucky_color_code }}
                            ">
                            {{ $horoscope->lucky_color_code }}
                        </h6>
                        </td>
                        <td class="text-center">{{ $horoscope->luckyNumber }}</td>
                        <td class="text-center">
                            {{ $horoscope->love }}
                        </td>
                        <td class="text-center">
                            {{ $horoscope->career }}
                        </td>
                        <td class="text-center">
                            {{ $horoscope->health }}
                        </td>
                        <td class="text-center">
                            {{ $horoscope->money }}
                        </td>
                        <td class="text-center">
                            {{ $horoscope->travel }}
                        </td>
                        <td class="text-center">
                            {{ $horoscope->moodday }}
                        </td>
                        <td class="text-center">
                            {{ $horoscope->horoscopeDate }}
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
                    href="{{ route('dailyHoroscope', ['page' => $page - 1, 'searchString' => $searchString]) }}">
                    <i class="w-4 h-4" data-lucide="chevron-left"></i>
                </a>
            </li>
            
            @php
                $startPage = max(1, $page - 2); // Start from 2 pages before the current page
                $endPage = min($totalPages, $page + 18); // End at totalPages or 2 pages after the current page
            @endphp

            @if ($startPage > 1)
                <li class="page-item"><a class="page-link" href="{{ route('dailyHoroscope', ['page' => 1, 'searchString' => $searchString]) }}">1</a></li>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            @endif

            @for ($i = $startPage; $i <= $endPage; $i++)
                <li class="page-item {{ $page == $i ? 'active' : '' }}">
                    <a class="page-link"
                        href="{{ route('dailyHoroscope', ['page' => $i, 'searchString' => $searchString]) }}">{{ $i }}</a>
                </li>
            @endfor

            @if ($endPage < $totalPages)
                <li class="page-item disabled"><span class="page-link">...</span></li>
                <li class="page-item"><a class="page-link" href="{{ route('dailyHoroscope', ['page' => $totalPages, 'searchString' => $searchString]) }}">{{ $totalPages }}</a></li>
            @endif

            <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                <a class="page-link"
                    href="{{ route('dailyHoroscope', ['page' => $page + 1, 'searchString' => $searchString]) }}">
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



@endsection
@section('script')
    <script type="text/javascript">
        @if (Session::has('error'))
            toastr.options = {
                "closeButton": true,
                "progressBar": true
            }
            toastr.warning("{{ session('error') }}");
        @endif
        $(document).ready(function() {
            CKEDITOR.config.removeButtons = 'Image';
        });

        function getDate() {
            $(".datepicker").on("change", function() {
                let pickedDate = $("input").val();
            });
        }

        function editbtn($id, $category, $signId, $description, $horoscopeDate, $percentage) {
            $('#horoscopeId').val($id);
            $('#category').val($category);
            $('#horoscopeSignId').val($signId);
            $('#description').val($description);
            $('#percentage').val($percentage);
            var newdate = $horoscopeDate.split("-");
            var date = newdate[2].split(" ");
            date = newdate[0] + '-' + newdate[1] + '-' + date[0]
            $('#horoscopeDate').val(date);
            var editor = CKEDITOR.instances['editdescription'];
            if (editor) {
                editor.destroy(true);
            }
            CKEDITOR.replace('editdescription');
            var editor = CKEDITOR.instances['editdescription'];
            CKEDITOR.instances['editdescription'].setData($description)
        }

        function deletebtn($id, $horoscopeDate) {
            $('#del_id').val($id);
            $('#horoscope_date').val($horoscopeDate);
        }

        function showEditor() {
            var editor = CKEDITOR.instances['description'];
            if (editor) {
                editor.destroy(true);
            }
            CKEDITOR.replace('description', {
                toolbar: 'simple'
            });
            var editor = CKEDITOR.instances['description'];
            CKEDITOR.config.removeButtons = 'Image';
        }

        function numbersOnly(e) {
            var keycode = e.keyCode;
            if ((keycode < 48 || keycode > 57) && keycode != 9 && keycode != 8) {
                e.preventDefault();
            }
        }
    </script>
    <script>
        $(window).on('load', function() {
            $('.loader').hide();
        })
    </script>
@endsection
