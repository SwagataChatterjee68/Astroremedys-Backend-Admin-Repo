@extends('../layout/' . $layout)

@section('subhead')
<title>Add Story</title>
@endsection

@section('subcontent')

<div class="grid grid-cols-12 gap-6 mt-5">
    <div class="intro-y col-span-12 mt-2">
        <div class="intro-y box">
            <div class="flex items-center p-5 border-b">
                <h2 class="font-medium text-base mr-auto">Add Story</h2>
            </div>

            <form method="POST" action="{{ route('story-add') }}" enctype="multipart/form-data">
                @csrf

                <div class="p-5">

                    {{-- Astrologer --}}
                    <div class="mt-3">
                        <label class="form-label">Select Astrologer <span class="text-red-500">*</span></label>
                        <select name="astrologerId" class="form-control" required>
                            <option value="">-- Select Astrologer --</option>
                            @foreach($astrologers as $astrologer)
                                <option value="{{ $astrologer->id }}">
                                    {{ $astrologer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Media Type --}}
                    <div class="mt-3">
                        <label class="form-label">Media Type <span class="text-red-500">*</span></label>
                        <select name="mediaType" class="form-control" required>
                            <option value="">-- Select Media Type --</option>
                            <option value="image">Image</option>
                            <option value="video">Video</option>
                        </select>
                    </div>

                    {{-- Media Upload --}}
                    <div class="mt-3">
                        <label class="form-label">Upload Media <span class="text-red-500">*</span></label>
                        <input type="file" name="media" class="form-control" required>
                        <small class="text-gray-500">Allowed: jpg, png, mp4</small>
                    </div>

                </div>

                <div class="p-5 border-t">
                    <button type="submit" class="btn btn-primary">
                        Add Story
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

@endsection
