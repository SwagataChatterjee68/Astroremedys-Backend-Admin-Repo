@extends('../layout/' . $layout)

@section('subhead')
    <title>Reiki Services</title>
@endsection

@section('subcontent')
    <div class="loader"></div>
    <h2 class="intro-y text-lg font-medium mt-10 d-inline">Reiki Services</h2>
    <a href="javascript:;" data-tw-toggle="modal" data-tw-target="#add-service"
        class="d-inline addbtn mt-10 btn btn-primary shadow-md mr-2">Add Reiki Service
    </a>
    <div class="grid grid-cols-12 gap-6">
        <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-2">
        </div>
    </div>
    @if ($totalRecords > 0)
        <div class="grid grid-cols-12 gap-6 mt-5 grid-table-without-search">
            @foreach ($services as $service)
                <div class="intro-y col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3">
                    <div class="box">
                        <div class="p-5">
                            <div
                                class="h-40 2xl:h-56 image-fit rounded-md overflow-hidden before:block before:absolute before:w-full before:h-full before:top-0 before:left-0 before:z-10 before:bg-gradient-to-t before:from-black before:to-black/10">
                                <img class="rounded-full cursor-pointer" src="{{ Str::startsWith($service->image, ['http://','https://']) ? $service->image : '/' . $service->image }}" onerror="this.onerror=null;this.src='/build/assets/images/person.png';" alt="Service image" onclick="openImage('{{ $service->image }}')" />
                            </div>
                            <div class="text-slate-600 dark:text-slate-500 mt-5">
                                <div class="flex items-center">
                                    <i data-lucide="edit" class="w-4 h-4 mr-2"></i>
                                    <strong>{{$service->title}}</strong>
                                </div>
                                <div class="flex items-center mt-2 text-xs truncate" style="display: none;">
                                </div>
                            </div>
                        </div>
                        <div
                            class="flex justify-center lg:justify-center items-center p-5 border-t border-slate-200/60 dark:border-darkmode-400">
                            <a id="editbtn" href="javascript:;"
                                onclick="editbtn({{ $service->id }} ,'{{ $service->image }}' , {{ json_encode($service->title) }} , {{ json_encode($service->about_description ?? '') }})"
                                class="flex items-center mr-3 " data-tw-target="#edit-service" data-tw-toggle="modal"><i
                                    data-lucide="check-square" class="editbtn w-4 h-4 mr-1"></i>Edit</a>
                            
                            <a id="delbtn" href="javascript:;"
                                onclick="delbtn({{ $service->id }})"
                                class="flex items-center mr-3 text-danger" data-tw-target="#delete-confirmation-modal" data-tw-toggle="modal"><i
                                    data-lucide="trash-2" class="editbtn w-4 h-4 mr-1"></i>Delete</a>
                                    
                            <div
                                class="form-check form-switch justify-center w-full sm:w-auto sm:ml-auto
                                 mt-3 sm:mt-0">
                                <input class="toggle-class show-code form-check-input mr-0 ml-3" type="checkbox"
                                    href="javascript:;" data-tw-toggle="modal" data-onstyle="success" data-offstyle="danger"
                                    data-toggle="toggle" data-on="Active" data-off="InActive"
                                    {{ $service->isActive ? 'checked' : '' }}
                                    onclick="editStatus({{ $service->id }},{{ $service->isActive }})"
                                    data-tw-target="#verified">
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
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
    @if ($totalRecords > 0)
        <div class="d-inline text-slate-500 pagecount">Showing {{ $start }} to {{ $end }} of
            {{ $totalRecords }} entries</div>
        <div class="d-inline addbtn intro-y col-span-12">
            <nav class="w-full sm:w-auto sm:mr-auto">
                <ul class="pagination">
                    <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('reikiServices', ['page' => $page - 1]) }}">
                            <i class="w-4 h-4" data-lucide="chevron-left"></i>
                        </a>
                    </li>
                    @for ($i = 0; $i < $totalPages; $i++)
                        <li class="page-item {{ $page == $i + 1 ? 'active' : '' }} ">
                            <a class="page-link" href="{{ route('reikiServices', ['page' => $i + 1]) }}">{{ $i + 1 }}</a>
                        </li>
                    @endfor
                    <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('reikiServices', ['page' => $page + 1]) }}">
                            <i class="w-4 h-4" data-lucide="chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    @endif

    <!-- ADD MODAL -->
    <div id="add-service" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Add Reiki Service</h2>
                </div>
                <form action="{{ route('addReikiService') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div id="input" class="p-5">
                        <div class="preview">
                            <div class="mt-3">
                                <div>
                                    <label for="image" class="form-label">Icon Image</label>
                                    <img id="thumb" width="150px" alt="image" style="display:none" />
                                    <input type="file" class="p-2" name="image" id="image"
                                        onchange="preview()" accept="image/*" required>
                                </div>
                                <div class="mt-3">
                                    <label for="title" class="form-label">Title</label>
                                    <input type="text" name="title" class="form-control" placeholder="Child Birth Healing" required>
                                </div>
                                <div class="mt-3">
                                    <label for="about_description" class="form-label">About This Healing Service (Long Description)</label>
                                    <textarea name="about_description" id="about_description" class="form-control editor" rows="5" placeholder="Full details..."></textarea>
                                </div>
                            </div>
                            <div class="mt-5"><button class="btn btn-primary shadow-md mr-2">Add Service</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- EDIT MODAL -->
    <div id="edit-service" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Edit Reiki Service</h2>
                </div>
                <form action="{{ route('editReikiService') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="filed_id" name="filed_id">
                    <div id="input" class="p-5">
                        <div class="preview">
                            <div class="mt-3">
                                <div>
                                    <label for="image" class="form-label">Icon Image</label>
                                    <img id="thumbs" width="150px" alt="image" onerror="this.style.display='none';" />
                                    <input type="file" class="p-2" name="image" onchange="previews()" accept="image/*">
                                </div>
                                <div class="mt-3">
                                    <label for="title" class="form-label">Title</label>
                                    <input type="text" name="title" id="etitle" class="form-control" required>
                                </div>
                                <div class="mt-3">
                                    <label for="about_description" class="form-label">About Description</label>
                                    <textarea name="about_description" id="eabout" class="form-control editor" rows="5"></textarea>
                                </div>
                            </div>
                            <div class="mt-5"><button class="btn btn-primary shadow-md mr-2">Save</button>
                            </div>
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
                        <div class="text-slate-500 mt-2">Do you really want to delete this record? <br>This process cannot be undone.</div>
                    </div>
                    <form action="{{ route('deleteReikiService') }}" method="POST">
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

    <!-- STATUS MODAL -->
    <div id="verified" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <div class="p-5 text-center">
                        <div class="text-3xl mt-5">Are You Sure?</div>
                        <div class="text-slate-500 mt-2" id="active">You want Active!</div>
                    </div>
                    <form action="{{ route('reikiServiceStatus') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" id="status_id" name="status_id">
                        <div class="px-5 pb-8 text-center"><button class="btn btn-primary mr-3" id="btnActive">Yes, Active it!</button>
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
        function editbtn($id, $image, $title, $about) {
            $('#filed_id').val($id);
            $('#etitle').val($title);
            $('#eabout').val($about);
            document.getElementById("thumbs").src = "/" + $image;
            
            initEditors($about, 'eabout');
        }

        function delbtn($id) {
            $('#del_id').val($id);
        }

        function editStatus($id, $isActive) {
            var active = $isActive ? 'Inactive' : 'Active';
            document.getElementById('active').innerHTML = "You want to " + active;
            document.getElementById('btnActive').innerHTML = "Yes, " + active + " it";
            $('#status_id').val($id);
        }

        function preview() {
            document.getElementById("thumb").style.display = "block";
            thumb.src = URL.createObjectURL(event.target.files[0]);
        }

        function previews() {
            document.getElementById("thumbs").style.display = "block";
            thumbs.src = URL.createObjectURL(event.target.files[0]);
        }

        // Initialize CKEditor dynamically function
        function initEditors(initialEditData = null, editorType = 'both') {
            setTimeout(() => {
                if (typeof CKEDITOR !== 'undefined') {
                    if ((editorType === 'about_description' || editorType === 'both') && !CKEDITOR.instances.about_description) {
                        CKEDITOR.replace('about_description');
                    }
                    if (editorType === 'eabout' || editorType === 'both') {
                        if (CKEDITOR.instances.eabout) {
                            CKEDITOR.instances.eabout.destroy(true);
                        }
                        CKEDITOR.replace('eabout', {
                            on: {
                                instanceReady: function(evt) {
                                    if (initialEditData !== null) {
                                        evt.editor.setData(initialEditData);
                                    }
                                }
                            }
                        });
                    }
                }
            }, 200); // Wait for modal to be visible
        }

        document.addEventListener("DOMContentLoaded", function() {
            // Add click listener for Add button
            document.querySelectorAll('.addbtn').forEach(btn => {
                btn.addEventListener('click', () => {
                    initEditors(null, 'about_description');
                });
            });
            
            // Bypass focus trap for CKEditor if needed
            document.addEventListener('focusin', function(e) {
                let target = e.target;
                if (!target) return;
                if (target.nodeType === 9 || target === window || (target.ownerDocument && target.ownerDocument !== document)) {
                    e.stopImmediatePropagation();
                    return;
                }
                if (typeof target.closest === 'function') {
                    if (target.closest('.cke, .cke_dialog, .ck-editor, .tox')) {
                        e.stopImmediatePropagation();
                    }
                }
            }, true);
            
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
        });

        $(window).on('load', function() {
            $('.loader').hide();
        })
    </script>
@endsection
