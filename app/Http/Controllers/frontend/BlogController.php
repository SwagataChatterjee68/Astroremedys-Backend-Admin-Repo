<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use App\Models\AstrologerModel\Blog;
use App\Models\PujaCategory;
use App\Services\BlogViewService;

class BlogController extends Controller
{
    public function getBlog(Request $request)
    {
        $bloglist = Blog::query()->where('isActive', 1)->orderBy('created_at', 'desc')->paginate(6);
        return view('frontend.pages.blogs', [
            'bloglist' => $bloglist
        ]);
    }
    public function getBlogDetails(Request $request,$slug)
    {

        $blog = Blog::where('slug',$slug)->first();

        // View count is now handled by the recordView API called via JS
        
        $latestBlogs = Blog::where('slug','!=', $slug)->where('isActive', 1)->latest()->take(5)->get();
        return view('frontend.pages.blog-details', [
            'blog' => $blog,
            'latestBlogs'=>$latestBlogs

        ]);
    }


    public function pujaCategory(Request $request)
    {
        $currentDatetime = \Carbon\Carbon::now();
        $pujaCategories = PujaCategory::where('isActive',1)->paginate(6);
        return view('frontend.pages.puja-category-list', compact('pujaCategories'));
    }

    public function recordView(Request $request, BlogViewService $blogViewService)
    {
        $request->validate([
            'blog_id' => 'required|integer'
        ]);

        $userId = auth()->id(); // will be null if not logged in
        $sessionId = $request->session()->getId();
        $ipAddress = $request->ip();

        $recorded = $blogViewService->recordView($request->blog_id, $userId, $sessionId, $ipAddress);

        return response()->json([
            'success' => true,
            'recorded' => $recorded
        ]);
    }
}
