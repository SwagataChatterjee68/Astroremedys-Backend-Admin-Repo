<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\AdminModel\Banner;
use Carbon\Carbon;
use App\Helpers\StorageHelper;

define('LOGINPATH', '/admin/login');

class BannerController extends Controller
{
    public $path;
    public $limit = 15;
    public $paginationStart;

    /** A wrong date, type or picture is explained on the banner page (a validation exception would only show "Something Went Wrong") */
    private function problemWith(Request $req)
    {
        $check = Validator::make($req->all(), [
            'fromDate' => 'required|date',
            'toDate' => 'required|date|after_or_equal:fromDate',
            'bannerTypeId' => 'required|integer',
            'bannerImage' => ($req->filled('filed_id') ? 'nullable' : 'required') . '|file|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'toDate.after_or_equal' => 'The To Date must be the same as or after the From Date.',
            'bannerTypeId.required' => 'Please choose a Banner Type.',
            'bannerImage.required' => 'Please choose a banner picture.',
            'bannerImage.mimes' => 'The banner picture must be a JPG, PNG or WEBP file.',
            'bannerImage.max' => 'The banner picture must be smaller than 5 MB.',
            'bannerImage.uploaded' => 'The banner picture could not be uploaded. Please choose a smaller picture.',
        ]);
        return $check->fails() ? $check->errors() : null;
    }

    /** Large banner pictures load slowly, so they are saved at most 1600 wide as WEBP. Returns [content, extension]. */
    private function lighterPicture($file): array
    {
        $original = [file_get_contents($file->getRealPath()), $file->getClientOriginalExtension()];
        try {
            $size = @getimagesizefromstring($original[0]);
            if (!$size || $size[0] * $size[1] > 24000000 || !function_exists('imagewebp')) {
                return $original;
            }
            $picture = imagecreatefromstring($original[0]);
            imagepalettetotruecolor($picture);
            if ($size[0] > 1600) {
                $picture = imagescale($picture, 1600, -1, IMG_BICUBIC);
            }
            imagealphablending($picture, false);
            imagesavealpha($picture, true);
            ob_start();
            try {
                $saved = imagewebp($picture, null, 82);
            } finally {
                $webp = ob_get_clean();
            }
            return $saved && $webp && strlen($webp) < strlen($original[0]) ? [$webp, 'webp'] : $original;
        } catch (\Throwable) {
            return $original;
        }
    }

    public function addBanner()
    {
        return view('pages.banner-list');
    }

    public function addBannerApi(Request $req)
{
    try {
        if (Auth::guard('web')->check()) {

            // Step 1: Validate inputs
            if ($problem = $this->problemWith($req)) {
                return redirect()->route('banners')->withErrors($problem);
            }

            // Step 2: Create banner record first (to get ID)
            $banner = Banner::create([
                'bannerImage' => '',
                'fromDate' => $req->fromDate,
                'toDate' => $req->toDate,
                'bannerTypeId' => $req->bannerTypeId,
                'createdBy' => Auth()->user()->id,
                'modifiedBy' => Auth()->user()->id,
            ]);

            $path = null;

            // Step 3: Handle image upload if provided
            if ($req->hasFile('bannerImage')) {

                // Get file and read binary content
                $file = $req->file('bannerImage');
                [$fileContent, $extension] = $this->lighterPicture($file);

                // Generate unique file name
                $time = Carbon::now()->timestamp;
                $fileName = 'banner_' . $banner->id . '_' . $time . '.' . $extension;

                // Upload to active storage or local
                $path = StorageHelper::uploadToActiveStorage($fileContent, $fileName, 'banners');
            }

            // Step 4: Update banner record with image path
            $banner->bannerImage = $path;
            $banner->save();

            return redirect()->route('banners')->with('success', 'Banner added successfully!');
        } else {
            return redirect(LOGINPATH);
        }

    } catch (Exception $e) {
        return dd('Error: ' . $e->getMessage());
    }
}

    //Get Banner

    public function getBanner(Request $request)
    {
    
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                
                // Constructing the query with proper joins and selections
                $banners = Banner::leftJoin('banner_types', 'banners.bannerTypeId', '=', 'banner_types.id')
                            ->select('banner_types.name as bannerType', 'banner_types.appId', 'banners.*')
                            ->orderBy('banners.id', 'DESC')
                            ->skip($paginationStart)
                            ->take($this->limit)
                            ->get();
                
                // Counting total banners
                $bannerCount = Banner::leftJoin('banner_types', 'banners.bannerTypeId', '=', 'banner_types.id')->count();
                
                // Calculating pagination details
                $totalPages = ceil($bannerCount / $this->limit);
                $totalRecords = $bannerCount;
                $start = $paginationStart + 1;
                $end = min($paginationStart + $this->limit, $totalRecords);
                
                // The type for the website's shop page is added the first time this page is opened
                if (!DB::table('banner_types')->where('name', Banner::WEBSITE_SHOP)->exists()) {
                    DB::table('banner_types')->insert([
                        'name' => Banner::WEBSITE_SHOP, 'appId' => 1, 'isActive' => 1, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                // Fetching banner types
                $bannerType = DB::table('banner_types')->where('isActive', '=', 1)->get();
                
                // Returning view with data
                return view('pages.banner-list', compact('banners', 'bannerType', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }
    

    public function editBanner()
    {
        return view('pages.banner-list');
    }

    public function editBannerApi(Request $req)
{
    try {
        if (Auth::guard('web')->check()) {

            if ($problem = $this->problemWith($req)) {
                return redirect()->route('banners')->withErrors($problem);
            }

            // Step 1: Find existing banner
            $banner = Banner::find($req->filed_id);
            if (!$banner) {
                return redirect()->route('banners')->with('error', 'Banner not found!');
            }

            $path = $banner->bannerImage;

            // Step 2: Handle new uploaded image if exists
            if ($req->hasFile('bannerImage')) {

                // Get file content
                $file = $req->file('bannerImage');
                [$fileContent, $extension] = $this->lighterPicture($file);

                // Generate unique file name
                $time = Carbon::now()->timestamp;
                $fileName = 'banner_' . $banner->id . '_' . $time . '.' . $extension;

                // Delete old local file if existed
                if ($banner->bannerImage && Str::contains($banner->bannerImage, 'storage')) {
                    $oldPath = public_path(str_replace('public/', '', $banner->bannerImage));
                    if (\App\Helpers\MediaStorage::has($oldPath)) {
                        \App\Helpers\MediaStorage::delete($oldPath);
                    }
                }

                // Upload file to active bucket or fallback to local
                $path = StorageHelper::uploadToActiveStorage($fileContent, $fileName, 'banners');
            }

            // Step 3: Update record fields
            $banner->bannerImage = $path;
            $banner->fromDate = $req->fromDate;
            $banner->toDate = $req->toDate;
            $banner->bannerTypeId = $req->bannerTypeId;
            $banner->modifiedBy = Auth()->user()->id;
            $banner->update();

            return redirect()->route('banners')->with('success', 'Banner updated successfully!');
        } else {
            return redirect(LOGINPATH);
        }
    } catch (Exception $e) {
        return dd('Error: ' . $e->getMessage());
    }
}



    public function bannerStatus(Request $request)
    {
        return view('pages.banner-list');
    }

    public function bannerStatusApi(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $banner = Banner::find($request->status_id);
                if ($banner) {
                    $banner->isActive = !$banner->isActive;
                    $banner->update();
                }
                return redirect()->route('banners');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }


    public function deleteBanner(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $id = $request->del_id ?? $request->id;
                DB::table('banners')->where('id', $id)->delete();
                return redirect()->back()->with('success', 'Banner deleted successfully!');
            }
            return redirect('/admin/login');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

}
