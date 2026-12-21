@extends('../layout/' . $layout)

@section('subhead')
    <title>Remedies Report</title>
@endsection

@section('subcontent')
    <div class="loader"></div>
    <h2 class="intro-y text-lg font-medium mt-10 d-inline">Remedies Report</h2>
    <a href="{{ route('add-report-product') }}" class="btn btn-primary shadow-md mr-2 mt-10 d-inline addbtn float-right">Add New PDF</a>
    
    @if ($totalRecords > 0)
    <div class="grid grid-cols-12 gap-6 mt-5">
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible list-table">
            <table class="table table-report mt-2">
                <thead>
                    <tr>
                        <th class="whitespace-nowrap">ID</th>
                        <th class="whitespace-nowrap">TITLE</th>
                        <th class="whitespace-nowrap">PRICE</th>
                        <th class="text-center whitespace-nowrap">STATUS</th>
                        <th class="text-center whitespace-nowrap">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr class="intro-x">
                            <td class="w-10">{{ $product->id }}</td>
                            <td>
                                <a href="{{ route('edit-report-product', $product->id) }}" class="font-medium text-slate-800 dark:text-slate-200 hover:text-primary">{{ $product->title }}</a>
                                @php
                                    $pdfs = is_array($product->pdf_file_path) ? $product->pdf_file_path : (!empty($product->pdf_file_path) ? [$product->pdf_file_path] : []);
                                @endphp
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @if(count($pdfs) > 0)
                                        @foreach($pdfs as $pdf)
                                            <a href="{{ asset($pdf) }}" target="_blank" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-normal bg-blue-50 text-primary border border-blue-200 hover:bg-blue-100" title="{{ basename($pdf) }}">
                                                <i data-lucide="file-text" class="w-3 h-3 mr-1"></i> PDF {{ $loop->iteration }}
                                            </a>
                                        @endforeach
                                    @else
                                        <span class="text-slate-400 text-xs italic">No PDF</span>
                                    @endif
                                </div>
                            </td>
                            <td>₹{{ $product->price }}</td>
                            <td class="w-40 text-center">
                                <div class="form-check form-switch justify-center w-full sm:w-auto sm:ml-auto mt-3 sm:mt-0 mr-3">
                                    <form action="{{ route('report-product-status') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="status_id" value="{{ $product->id }}">
                                        <input class="toggle-class show-code form-check-input mr-3 ml-3" type="checkbox" onchange="this.form.submit()" {{ $product->is_active ? 'checked' : '' }}>
                                    </form>
                                </div>
                            </td>
                            <td class="table-report__action w-56">
                                <div class="flex justify-center items-center">
                                    <a class="flex items-center mr-3" href="{{ route('edit-report-product', $product->id) }}">
                                        <i data-lucide="check-square" class="w-4 h-4 mr-1"></i> Edit
                                    </a>
                                    <form action="{{ route('delete-report-product') }}" method="POST" onsubmit="return confirm('Are you sure?');">
                                        @csrf
                                        <input type="hidden" name="del_id" value="{{ $product->id }}">
                                        <button type="submit" class="flex items-center text-danger">
                                            <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Delete
                                        </button>
                                    </form>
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
                    <a class="page-link" href="{{ route('report-products-list', ['page' => $page - 1]) }}">
                        <i class="w-4 h-4" data-lucide="chevron-left"></i>
                    </a>
                </li>
                @for ($i = 0; $i < $totalPages; $i++)
                    <li class="page-item {{ $page == $i + 1 ? 'active' : '' }} ">
                        <a class="page-link" href="{{ route('report-products-list', ['page' => $i + 1]) }}">{{ $i + 1 }}</a>
                    </li>
                @endfor
                <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ route('report-products-list', ['page' => $page + 1]) }}">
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
                    <img src="/build/assets/images/nodata.png" style="height:290px" alt="report">
                    <h3 class="text-center mt-4">No Data Available</h3>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('script')
<script type="text/javascript">
    var spinner = $('.loader');
</script>
<script>
    $(window).on('load', function () {
        $('.loader').hide();
    })
</script>
@endsection
