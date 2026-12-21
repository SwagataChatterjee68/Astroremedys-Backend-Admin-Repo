@extends('../layout/' . $layout)

@section('subhead')
    <title>App Home Sections</title>
@endsection

@section('subcontent')
    <div class="loader"></div>
    <h2 class="intro-y text-lg font-medium mt-10 d-inline">App Home Sections</h2>
    <a href="javascript:;" data-tw-toggle="modal" data-tw-target="#add-section"
        class="d-inline addbtn mt-10 btn btn-primary shadow-md mr-2">Add Section
    </a>
    
    <div class="grid grid-cols-12 gap-6 mt-5 grid-table-without-search">
        @if(isset($sections) && count($sections) > 0)
            @foreach ($sections as $section)
                <div class="intro-y col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3">
                    <div class="box">
                        <div class="p-5">
                            <div class="h-40 2xl:h-56 image-fit rounded-md overflow-hidden before:block before:absolute before:w-full before:h-full before:top-0 before:left-0 before:z-10 before:bg-gradient-to-t before:from-black before:to-black/10">
                                <img class="rounded-md cursor-pointer" src="{{ Str::startsWith($section->image_path, ['http://','https://']) ? $section->image_path : '/' . $section->image_path }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Section image" onclick="openImage('{{ $section->image_path }}')" />
                            </div>
                            <div class="text-slate-600 dark:text-slate-500 mt-5">
                                <div class="flex items-center">
                                    <i data-lucide="layers" class="w-4 h-4 mr-2"></i>
                                    Group: <span class="font-bold ml-1">{{ $section->section_group }}</span>
                                </div>
                                <div class="flex items-center mt-2">
                                    <i data-lucide="file-text" class="w-4 h-4 mr-2"></i>
                                    Title: <span class="ml-1">{{ $section->title }}</span>
                                </div>
                                <div class="flex items-center mt-2">
                                    <i data-lucide="link" class="w-4 h-4 mr-2"></i>
                                    Route: <span class="ml-1">{{ $section->app_route }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-center lg:justify-center items-center p-5 border-t border-slate-200/60 dark:border-darkmode-400">
                            <a id="editbtn" href="javascript:;"
                                onclick="editbtn({{ $section->id }}, '{{ $section->section_group }}', '{{ $section->title }}', '{{ $section->image_path }}', '{{ $section->app_route }}')"
                                class="flex items-center mr-3" data-tw-target="#edit-section" data-tw-toggle="modal"><i
                                    data-lucide="check-square" class="editbtn w-4 h-4 mr-1"></i>Edit</a>
                                    
                            <a id="delbtn" href="javascript:;"
                                onclick="delbtn({{ $section->id }})"
                                class="flex items-center mr-3 text-danger" data-tw-target="#delete-section" data-tw-toggle="modal"><i
                                    data-lucide="trash-2" class="editbtn w-4 h-4 mr-1"></i>Delete</a>
                                    
                            <div class="form-check form-switch justify-center w-full sm:w-auto sm:ml-auto mt-3 sm:mt-0">
                                <input class="toggle-class show-code form-check-input mr-0 ml-3" type="checkbox"
                                    href="javascript:;" data-tw-toggle="modal" data-onstyle="success" data-offstyle="danger"
                                    data-toggle="toggle" data-on="Active" data-off="InActive"
                                    {{ $section->is_active ? 'checked' : '' }}
                                    onclick="editSectionStatus({{ $section->id }},{{ $section->is_active }})" href="$section->id"
                                    data-tw-target="#verified">
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            <div class="intro-y col-span-12 mt-5" style="height:100%">
                <div style="display:flex;align-items:center;height:100%;">
                    <div style="margin:auto">
                        <img src="/build/assets/images/nodata.png" style="height:290px" alt="noData">
                        <h3 class="text-center">No Data Available</h3>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Add Modal -->
    <div id="add-section" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Add App Home Section</h2>
                </div>
                <form action="{{ route('addAppHomeSectionApi') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div id="input" class="p-5">
                        <div class="preview">
                            <div class="mt-3">
                                <div>
                                    <label for="section_group" class="form-label">Section Group (e.g. Astro Education)</label>
                                    <input type="text" name="section_group" class="form-control" placeholder="Astro Education" required>
                                </div>
                                <div class="mt-3">
                                    <label for="title" class="form-label">Title (e.g. Astrology Courses)</label>
                                    <input type="text" name="title" class="form-control" placeholder="Astrology Courses" required>
                                </div>
                                <div class="mt-3">
                                    <label for="app_route" class="form-label">App Route (Optional)</label>
                                    <input type="text" name="app_route" class="form-control" placeholder="course_list">
                                </div>
                                <div class="mt-3">
                                    <label for="image_path" class="form-label">Image</label>
                                    <img id="thumb" width="150px" alt="Section Image" style="display:none" class="mb-2" />
                                    <input type="file" class="p-2 form-control" name="image_path" id="image_path" onchange="preview()" accept="image/*" required>
                                </div>
                            </div>
                            <div class="mt-5"><button class="btn btn-primary shadow-md mr-2">Add Section</button></div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="edit-section" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Edit App Home Section</h2>
                </div>
                <form id="editForm" action="{{ route('editAppHomeSectionApi', ['id' => 0]) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="edit_id" name="id">
                    <div id="input" class="p-5">
                        <div class="preview">
                            <div class="mt-3">
                                <div>
                                    <label for="section_group" class="form-label">Section Group</label>
                                    <input type="text" id="edit_section_group" name="section_group" class="form-control" required>
                                </div>
                                <div class="mt-3">
                                    <label for="title" class="form-label">Title</label>
                                    <input type="text" id="edit_title" name="title" class="form-control" required>
                                </div>
                                <div class="mt-3">
                                    <label for="app_route" class="form-label">App Route (Optional)</label>
                                    <input type="text" id="edit_app_route" name="app_route" class="form-control">
                                </div>
                                <div class="mt-3">
                                    <label for="image_path" class="form-label">Image</label>
                                    <img id="thumbs" width="150px" alt="Section Image" class="mb-2" onerror="this.style.display='none';" />
                                    <input type="file" class="p-2 form-control" name="image_path" onchange="previews()" accept="image/*">
                                </div>
                            </div>
                            <div class="mt-5"><button class="btn btn-primary shadow-md mr-2">Save</button></div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="delete-section" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <div class="p-5 text-center">
                        <i data-lucide="x-circle" class="w-16 h-16 text-danger mx-auto mt-3"></i>
                        <div class="text-3xl mt-5">Are you sure?</div>
                        <div class="text-slate-500 mt-2">Do you really want to delete these records? <br>This process cannot be undone.</div>
                    </div>
                    <form action="{{ route('deleteAppHomeSectionApi') }}" method="POST">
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

    <!-- Status Modal -->
    <div id="verified" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <div class="p-5 text-center">
                        <div class="text-3xl mt-5">Are You Sure?</div>
                        <div class="text-slate-500 mt-2" id="active">You want Active!</div>
                    </div>
                    <form action="{{ route('appHomeSectionStatusApi') }}" method="POST">
                        @csrf
                        <input type="hidden" id="status_id" name="id">
                        <input type="hidden" id="is_active_val" name="is_active">
                        <div class="px-5 pb-8 text-center">
                            <button type="submit" class="btn btn-primary mr-3" id="btnActive">Yes, Active it!</button>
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
        function editbtn($id, $section_group, $title, $image_path, $app_route) {
            $('#edit_id').val($id);
            $('#edit_section_group').val($section_group);
            $('#edit_title').val($title);
            $('#edit_app_route').val($app_route);
            
            var editUrl = "{{ url('admin/editAppHomeSectionApi') }}/" + $id;
            $('#editForm').attr('action', editUrl);

            document.getElementById("thumbs").src = "/" + $image_path;
            document.getElementById("thumbs").style.display = "block";
        }

        function delbtn($id) {
            $('#del_id').val($id);
        }

        function editSectionStatus($id, $isActive) {
            var active = $isActive ? 'Inactive' : 'Active';
            var val = $isActive ? 0 : 1;
            document.getElementById('active').innerHTML = "You want to " + active;
            document.getElementById('btnActive').innerHTML = "Yes, " + active + " it";

            $('#status_id').val($id);
            $('#is_active_val').val(val);
        }

        function preview() {
            document.getElementById("thumb").style.display = "block";
            thumb.src = URL.createObjectURL(event.target.files[0]);
        }

        function previews() {
            document.getElementById("thumbs").style.display = "block";
            thumbs.src = URL.createObjectURL(event.target.files[0]);
        }
    </script>
    <script>
        $(window).on('load', function() {
            $('.loader').hide();
        })
    </script>
@endsection
