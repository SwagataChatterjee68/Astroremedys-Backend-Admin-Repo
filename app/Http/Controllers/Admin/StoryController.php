<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\AstrologerStory;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class StoryController extends Controller
{
    public $limit = 15;
    public $paginationStart;
    public $path;

    //  public function addStory()
    // {
    //     $country = AstrologerStory::all();
    //     return view('pages.add-story');
    // }

    public function createStory()
{
    $astrologers = DB::table('astrologers')->select('id', 'name')->get();
    return view('pages.add-story', compact('astrologers'));
}

public function addStory(Request $request)
{
    try {
        $request->validate([
            'astrologerId' => 'required',
            'mediaType'    => 'required|in:image,video',
            'media'        => 'required|file|mimes:jpg,jpeg,png,mp4,mov,avi|max:20480', // 20MB
        ]);

        $story = new AstrologerStory();
        $story->astrologerId = $request->astrologerId;
        $story->mediaType   = $request->mediaType;

        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            \App\Helpers\MediaStorage::move($file, public_path('storage/uploads/'), $fileName);

            $story->media = 'storage/uploads/' . $fileName;
        }

        $story->save();

        return redirect()->route('story-list')->with('success', 'Story added successfully');
    } catch (\Exception $e) {
        return redirect()->back()->with('error', $e->getMessage());
    }
}


   public function getStory(Request $req)
{
    try {
        $page  = $req->page ?? 1;
        $limit = $this->limit;
        $offset = ($page - 1) * $limit;

        // ✅ Count query (separate)
        $totalRecords = AstrologerStory::count();
        $totalPages = (int) ceil($totalRecords / $limit);

        // ✅ Main data query
        $story = AstrologerStory::join(
                    'astrologers',
                    'astrologers.id',
                    '=',
                    'astrologer_stories.astrologerId'
                )
                ->select(
                    'astrologer_stories.id',
                    'astrologer_stories.astrologerId',
                    'astrologer_stories.media',
                    'astrologer_stories.mediaType',
                    'astrologer_stories.created_at',
                    'astrologers.name',
                    'astrologers.profileImage',
                    DB::raw('(
                        SELECT COUNT(story_view_counts.id)
                        FROM story_view_counts
                        WHERE story_view_counts.storyId = astrologer_stories.id
                    ) as StoryViewCount')
                )
                ->orderBy('astrologer_stories.id', 'DESC')
                ->offset($offset)
                ->limit($limit)
                ->get();

        $start = $offset + 1;
        $end   = min($offset + $limit, $totalRecords);

        return view('pages.story-list', compact(
            'story',
            'totalPages',
            'totalRecords',
            'start',
            'end',
            'page'
        ));
    } catch (\Exception $e) {
        dd($e->getMessage());
    }
}


    public function deleteStory(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $story = AstrologerStory::find($request->del_id);
                $path='';
                if ($story) {
                    if ($story->mediaType === 'image') {
                        $path = $story->media;
                    } elseif ($story->mediaType === 'video') {
                        $path = $story->media;
                    }
                    if (\App\Helpers\MediaStorage::has($path)) {
                        \App\Helpers\MediaStorage::delete($path);
                    }

                    $story->delete();
                }
                $story->delete();
                return redirect()->route('story-list');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }
}
