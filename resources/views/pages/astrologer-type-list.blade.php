@extends('../layout/' . $layout)

@section('subhead')
    <title>Astrologer Type</title>

    <!-- BEGIN: Delete Confirmation Modal -->
    <div id="delete-confirmation-modal" class="modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-body p-0">
                    <div class="p-5 text-center">
                        <i data-lucide="x-circle" class="w-16 h-16 text-danger mx-auto mt-3"></i>
                        <div class="text-3xl mt-5">Are you sure?</div>
                        <div class="text-slate-500 mt-2">Do you really want to delete this record? <br>This process cannot be undone.</div>
                    </div>
                    <form action="{{ route('deleteAstrologerType') }}" method="POST">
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

@section('subcontent')
    <div class="loader"></div>
    <h2 class="intro-y text-lg font-medium mt-10 d-inline">Astrologer Types</h2>
    <a href="javascript:;" data-tw-toggle="modal" data-tw-target="#add-type"
        class="btn btn-primary shadow-md mr-2 mt-10 d-inline addbtn"
        onclick="document.getElementById('add-data').reset();document.getElementById('thumb').style.display = 'none'">Add
        Astrologer Type</a>
    <div class="grid grid-cols-12 gap-6 ">
        <div class="intro-y col-span-12 flex flex-wrap sm:flex-nowrap items-center mt-2">
        </div>
    </div>
    <!-- BEGIN: Data List -->
    @if (count($types) > 0)
        <div class="intro-y col-span-12 overflow-auto lg:overflow-visible withoutsearch">
            <table class="table table-report -mt-2" aria-label="astrologer-type">
                <thead class="sticky-top">
                    <tr>
                        <th class="whitespace-nowrap">#</th>
                        <th class="whitespace-nowrap">IMAGE</th>
                        <th class="whitespace-nowrap">NAME</th>
                        <th class="text-center whitespace-nowrap">IN CONSULTATION</th>
                        <th class="text-center whitespace-nowrap">STATUS</th>
                        <th class="text-center whitespace-nowrap">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $no = 0;
                    @endphp
                    @foreach ($types as $type)
                        <tr class="intro-x">
                            <td>{{ ($page - 1) * 15 + ++$no }}</td>
                            <td>
                                <div class="flex">
                                    <div class="w-10 h-10 image-fit zoom-in">
                                        <img class="rounded-full cursor-pointer" 
                                     src="{{ $type->image ? (Str::startsWith($type->image, ['http://','https://']) ? $type->image : '/' . $type->image) : '/build/assets/images/person.png' }}"
                                     onerror="this.onerror=null;this.src='/build/assets/images/person.png';"
                                     alt="Astrologer type image"
                                     onclick="openImage('{{ $type->image ? (Str::startsWith($type->image, ['http://','https://']) ? $type->image : '/' . $type->image) : '/build/assets/images/person.png' }}')" />
                                    </div>
                                </div>
                            </td> 
                            <td>
                                <div class="font-medium whitespace-nowrap">{{ $type->name }}</div>
                            </td>
                            <td class="text-center">
                                @if($type->show_in_consultation)
                                    <span class="badge bg-success" style="background:#22c55e;color:#fff;padding:3px 10px;border-radius:20px;font-size:11px;">✓ Yes</span>
                                @else
                                    <span class="badge" style="background:#e5e7eb;color:#6b7280;padding:3px 10px;border-radius:20px;font-size:11px;">No</span>
                                @endif
                            </td>

                            <td class="w-40">
                                <div
                                    class="form-check form-switch justify-center w-full sm:w-auto sm:ml-auto
                                 mt-3 sm:mt-0">
                                    <input class="toggle-class show-code form-check-input mr-0 ml-3" type="checkbox"
                                        href="javascript:;" data-tw-toggle="modal" data-onstyle="success"
                                        data-offstyle="danger" data-toggle="toggle" data-on="Active" data-off="InActive"
                                        {{ $type->isActive ? 'checked' : '' }}
                                        onclick="editAstrologyType({{ $type->id }},{{ $type->isActive }})"
                                        data-tw-target="#verified">
                                </div>
                            </td>
                            <td class="table-report__action w-56">
                                <div class="flex justify-center items-center">
                                    <a id="editbtn" href="javascript:;"
                                        onclick="editbtn({{ $type->id }}, {{ json_encode($type->name) }}, {{ json_encode($type->image) }}, {{ json_encode($type->about ?? '') }}, {{ $type->show_in_consultation ? 1 : 0 }})"
                                        class="flex items-center mr-3 " data-tw-target="#edit-modal"
                                        data-tw-toggle="modal"><i data-lucide="check-square"
                                            class="editbtn w-4 h-4 mr-1"></i>Edit</a>
                                        <a class="flex items-center text-danger ml-3" href="javascript:;" data-tw-toggle="modal" data-tw-target="#delete-confirmation-modal" onclick="delbtn({{ $type->id }})">
                                            <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Delete
                                        </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Fullscreen Image Viewer -->
        <div class="image-overlay" id="imageOverlay">
            <img src="your-image.jpg" id="popupImage" alt="Full Screen Image">
            <span class="closebtn" id="closeBtn">&times;</span>
        </div>
        <script>
        const overlay = document.getElementById('imageOverlay');
        const closeBtn = document.getElementById('closeBtn');
        function openImage(src) {
            document.getElementById('popupImage').src = src;
            overlay.classList.add('active');
        }
        closeBtn.addEventListener('click', () => {
            overlay.classList.remove('active');
        });
        overlay.addEventListener('click', (e) => {
            if(e.target === overlay) {
                overlay.classList.remove('active');
            }
        });
        </script>

        @if ($totalRecords > 0)
            <div class="d-inline text-slate-500 pagecount">Showing {{ $start }} to {{ $end }} of
                {{ $totalRecords }} entries</div>
        @endif
        <div class="d-inline addbtn intro-y col-span-12">
            <nav class="w-full sm:w-auto sm:mr-auto">
                <ul class="pagination">
                    <li class="page-item {{ $page == 1 ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('astrologerTypes', ['page' => $page - 1]) }}">
                            <i class="w-4 h-4" data-lucide="chevron-left"></i>
                        </a>
                    </li>
                    @for ($i = 0; $i < $totalPages; $i++)
                        <li class="page-item {{ $page == $i + 1 ? 'active' : '' }} ">
                            <a class="page-link"
                                href="{{ route('astrologerTypes', ['page' => $i + 1]) }}">{{ $i + 1 }}</a>
                        </li>
                    @endfor
                    <li class="page-item {{ $page == $totalPages ? 'disabled' : '' }}">
                        <a class="page-link" href="{{ route('astrologerTypes', ['page' => $page + 1]) }}">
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

    <!-- Add Modal -->
    <div id="add-type" class="modal" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Add Astrologer Type</h2>
                </div>
                <form id="add-data" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div id="input" class="p-5">
                        <div class="preview">
                            <div class="mt-3">
                                <div class="sm:grid grid-cols gap-2">
                                    <div class="input">
                                        <div>
                                            <label for="name" class="form-label">Name</label>
                                            <input type="text" name="name" id="name" class="form-control"
                                                placeholder="Name" required>
                                            <div class="text-danger print-name-error-msg mb-2" style="display:none">
                                                <ul></ul>
                                            </div>
                                        </div>

                                        <div class="mt-3">
                                            <label for="about" class="form-label">About This Consultation <small class="text-slate-400">(Description shown in app)</small></label>
                                            <textarea name="about" id="about" class="form-control editor" rows="4" placeholder="Write a short description about this consultation category..."></textarea>
                                        </div>

                                        <div class="mt-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="show_in_consultation" id="show_in_consultation" value="1">
                                                <label class="form-check-label font-medium" for="show_in_consultation">
                                                    Show in <strong>Consultation with Experts</strong> section
                                                </label>
                                                <div class="text-slate-400" style="font-size:12px;margin-top:2px;">Check this to display this type in the app's Consultation with Experts screen.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-12 gap-6 py-4">
                                    <div class="intro-y col-span-12">
                                        <div>
                                            <label for="image" class="form-label">Type Image</label>
                                            <img id="thumb" width="150px" alt="astrologer-type"
                                                style="display:none" />
                                            <input type="file" class="mt-2" name="image" id="image"
                                                onchange="preview()" accept="image/*">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-5"><button class="btn btn-submit btn-primary shadow-md mr-2">Add Astrologer Type</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="edit-modal" class="modal" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="font-medium text-base mr-auto">Edit Astrologer Type</h2>
                </div>
                <form method="POST" enctype="multipart/form-data" action="{{ route('editAstrologerTypeApi') }}">
                    @csrf
                    <div id="input" class="p-5">
                        <div class="preview">
                            <div class="mt-3">
                                <div class="sm:grid grid-cols gap-2 py-4">
                                    <div class="input">
                                        <div>
                                            <input type="hidden" id="filed_id" name="filed_id">
                                            <label for="name" class="form-label">Name</label>
                                            <input type="text" name="name" id="editName" class="form-control"
                                                placeholder="Name" required>
                                            <div class="text-danger print-edit-name-error-msg mb-2" style="display:none">
                                                <ul></ul>
                                            </div>
                                        </div>

                                        <div class="mt-3">
                                            <label for="editAbout" class="form-label">About This Consultation <small class="text-slate-400">(Description shown in app)</small></label>
                                            <textarea name="about" id="editAbout" class="form-control editor" rows="4" placeholder="Write a short description about this consultation category..."></textarea>
                                        </div>

                                        <div class="mt-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="show_in_consultation" id="edit_show_in_consultation" value="1">
                                                <label class="form-check-label font-medium" for="edit_show_in_consultation">
                                                    Show in <strong>Consultation with Experts</strong> section
                                                </label>
                                                <div class="text-slate-400" style="font-size:12px;margin-top:2px;">Check this to display this type in the app's Consultation with Experts screen.</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-12 gap-6 mt-3">
                                        <div class="intro-y col-span-12">
                                            <div>
                                                <label class="form-label">Type Image</label>
                                                <img id="thumbs" width="150px" alt="astrologer-type"
                                                    onerror="this.style.display='none';" />
                                                <input type="file" class="mt-2" name="image"
                                                    onchange="previews()" accept="image/*">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-5"><button
                                    class="btn edit-btn-submit btn-primary shadow-md mr-2">Save</button>
                            </div>
                        </div>
                    </div>
                </form>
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
                        <div class="text-slate-500 mt-2" id="active">You want to change status!</div>
                    </div>
                    <form action="{{ route('astrologyTypeStatusApi') }}" method="POST">
                        @csrf
                        <input type="hidden" id="status_id" name="status_id">
                        <div class="px-5 pb-8 text-center">
                            <button class="btn btn-primary mr-3" id="btnActive">Yes</button>
                            <a type="button" data-tw-dismiss="modal" class="btn btn-secondary w-24"
                                onclick="location.reload();">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script type="text/javascript">
        function editbtn($id, $name, $image, $about, $showInConsultation) {
            document.getElementById('edit-modal').removeAttribute('tabindex');
            $('#filed_id').val($id);
            $('#editName').val($name);
            $('#editAbout').val($about);
            if (typeof window.editorEditAbout !== 'undefined') {
                window.editorEditAbout.setData($about);
            }
            // Use CKEditor 4 and pass the data so it sets after init if needed
            initEditors($about, 'editAbout');
            $('#edit_show_in_consultation').prop('checked', $showInConsultation == 1);
            if ($image && $image != 'null') {
                document.getElementById("thumbs").src = "/" + $image;
                document.getElementById("thumbs").style.display = "block";
            } else {
                document.getElementById("thumbs").style.display = "none";
            }
        }

        function editAstrologyType($id, $isActive) {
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
    </script>
    <script type="module">
        jQuery.ajaxSetup({
            headers:{
                'X-CSRF-TOKEN':$('meta[name="csrf-token"]').attr('content')
            }
        })
        jQuery("#add-data").submit(function(e) {
            e.preventDefault();
            if (typeof CKEDITOR !== 'undefined') {
                for (instance in CKEDITOR.instances) {
                    CKEDITOR.instances[instance].updateElement();
                }
            }
            jQuery.ajax({
                type: 'POST',
                url: "{{ route('addAstrologerTypeApi') }}",
                data: new FormData(this),
                processData: false,
                contentType: false,
                success: function(data) {
                    if (jQuery.isEmptyObject(data.error)) {
                        location.reload();
                    } else {
                        printErrorMsg(data.error);
                    }
                }
            });
        });

        function printErrorMsg (msg) {
            jQuery(".print-name-error-msg").find("ul").html('');
            jQuery.each( msg, function( key, value ) {
                if(key == 'name') {
                    jQuery(".print-name-error-msg").css('display','block');
                    jQuery(".print-name-error-msg").find("ul").append('<li>'+value+'</li>');
                }
            });
        }
    </script>
    <script>
        $(window).on('load', function() {
            $('.loader').hide();
        })
    </script>

    <script type="text/javascript">
        function delbtn(id) {
            $('#del_id').val(id);
        }

        // Initialize CKEditor dynamically function
        function initEditors(initialEditData = null, editorType = 'both') {
            setTimeout(() => {
                if (typeof CKEDITOR !== 'undefined') {
                    if ((editorType === 'about' || editorType === 'both') && !CKEDITOR.instances.about) {
                        CKEDITOR.replace('about');
                    }
                    if (editorType === 'editAbout' || editorType === 'both') {
                        if (CKEDITOR.instances.editAbout) {
                            CKEDITOR.instances.editAbout.destroy(true);
                        }
                        CKEDITOR.replace('editAbout', {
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
            document.querySelectorAll('.modal').forEach(modal => {
                const originalContains = modal.contains;
                modal.contains = function(node) {
                    // If the node is a document (like inside an iframe) or belongs to another document (iframe's content)
                    if (node && (node.nodeType === 9 || (node.ownerDocument && node.ownerDocument !== document))) {
                        return true;
                    }
                    // If it's a CKEditor dialog or element
                    if (node && node.closest && node.closest('.cke, .cke_dialog, .ck-editor')) {
                        return true;
                    }
                    return originalContains.call(this, node);
                };
            });

            // Robust focus trap bypass for CKEditor
            document.addEventListener('focusin', function(e) {
                let target = e.target;
                if (!target) return;
                
                // Allow focus if it's a document/window or inside an iframe
                if (target.nodeType === 9 || target === window || (target.ownerDocument && target.ownerDocument !== document)) {
                    e.stopImmediatePropagation();
                    return;
                }
                
                // Allow focus for CKEditor specific elements
                if (typeof target.closest === 'function') {
                    if (target.closest('.cke, .cke_dialog, .ck-editor, .tox')) {
                        e.stopImmediatePropagation();
                    }
                }
            }, true);

            // Dynamically remove tabindex from modals and dialogs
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
            
            // Add click listener for Add button
            document.querySelectorAll('.addbtn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('add-type').removeAttribute('tabindex');
                    initEditors(null, 'about');
                });
            });
            
            // Allow jQuery modal focus bypass if used
            if (typeof jQuery !== 'undefined' && jQuery.fn && jQuery.fn.modal && jQuery.fn.modal.Constructor) {
                jQuery.fn.modal.Constructor.prototype.enforceFocus = function() {};
                jQuery.fn.modal.Constructor.prototype._enforceFocus = function() {};
            }
        });
    </script>

@endsection
