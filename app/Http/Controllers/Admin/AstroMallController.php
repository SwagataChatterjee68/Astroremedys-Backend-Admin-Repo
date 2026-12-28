<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserModel\AstromallProduct;
use App\Models\UserModel\ProductCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Helpers\StorageHelper;

define('DESTINATIONPATH', 'public/storage/images/');
define('LOGINPATH', '/admin/login');

class AstroMallController extends Controller
{
    public $path;
    public $limit = 8;
    public $paginationStart;
    public function addAstroMall()
    {
        return view('pages.astroMall');
    }

    public function addAstroMallApi(Request $req)
    {
        try {
            $validator = Validator::make($req->all(), [
                'name' => 'required|unique:product_categories',
                'categoryImage' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->getMessageBag()->toArray(),
                ]);
            }
            if (Auth::guard('web')->check()) {
                if (request('categoryImage')) {
                    $image = base64_encode(file_get_contents($req->file('categoryImage')));
                } else {
                    $image = null;
                }
                $productCategory = ProductCategory::create([
                    'name' => $req->name,
                    'displayOrder' => null,
                    'categoryImage' => '',
                    'createdBy' => Auth()->user()->id,
                    'modifiedBy' => Auth()->user()->id,
                ]);

                // Handle categoryImage upload
                $path = null;
                $time = Carbon::now()->timestamp;
        
                if ($req->hasFile('categoryImage')) {
                    $imageContent = file_get_contents($req->file('categoryImage')->getRealPath());
                    $extension = $req->file('categoryImage')->getClientOriginalExtension() ?? 'png';
                    $imageName = 'catimg_' . $time . '.' . $extension;
        
                    try {
                        // Upload to active storage (local / external)
                        $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'categoryImage');
                    } catch (Exception $ex) {
                        return response()->json(['error' => $ex->getMessage()]);
                    }
                }

                $productCategory->categoryImage = $path;
                $productCategory->update();
                return redirect()->route('productCategories');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    //Get AstroMall
    public function getastroMall(Request $request)
    {

        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                $productCategory = ProductCategory::query();
                $searchString = $request->searchString ? $request->searchString : null;
                if ($searchString) {
                    $productCategory->where('name', 'like', '%' . $request->searchString . '%');
                }
                $productCategoryCount = $productCategory->count();
                $productCategory = $productCategory->skip($paginationStart);
                $productCategory = $productCategory->take($this->limit);
                $totalPages = ceil($productCategoryCount / $this->limit);
                $totalRecords = $productCategoryCount;
                $productCategory->orderBy('id', 'DESC');
                $astroMall = $productCategory->get();
                $start = ($this->limit * ($page - 1)) + 1;
                $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords ? ($this->limit * ($page - 1)) + $this->limit : $totalRecords;
                return view('pages.astroMall', compact('astroMall', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    //Get AstroMall Category

    public function getastroMallCategory(Request $request)
    {

        try {
            if (Auth::guard('web')->check()) {
                $productCategory = ProductCategory::query()->where('isActive', 1)->get();
                $subCategories = \App\Models\UserModel\ProductSubCategory::query()->where('isActive', 1)->get();
                return view('pages.add-product')->with(['result' => $productCategory, 'subCategories' => $subCategories]);
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function getCategoryById(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $productDetail = DB::table('astromall_products')
                    ->join('product_categories', 'product_categories.id', '=', 'astromall_products.productCategoryId')
                    ->where('astromall_products.id', '=', $req->id)
                    ->select('astromall_products.*', 'product_categories.name as productCategory')
                    ->get();
                $questionAnswer = DB::Table('product_details')
                    ->where('astromallProductId', '=', $req->id)
                    ->where('isActive', '=', 1)
                    ->select('question', 'answer', 'id')
                    ->get();
                $productDetail[0]->questionAnswer = $questionAnswer;

                $productReview = DB::table('user_reviews')
                    ->join('users', 'users.id', '=', 'user_reviews.userId')
                    ->where('astromallProductId', '=', $req->id)
                    ->select('user_reviews.*', 'users.name as userName', 'users.profile')
                    ->get();
                $productDetail[0]->productReview = $productReview;
                $astroMallDetail = $productDetail;
                return view('pages.product-detail', compact('astroMallDetail'));
            } else {
                return redirect(LOGINPATH);
            }
           
        } catch (\Exception$e) {
            return dd($e->getMessage());
        }
    }

    //Delete AstroMall

    //Update AstroMall

    public function editAstroMall()
    {
        return view('pages.astroMall');
    }

   public function editAstroMallApi(Request $request)
{
    try {
        if (!Auth::guard('web')->check()) {
            return redirect(LOGINPATH);
        }

        // Fetch existing category record
        $astromallProduct = DB::table('product_categories')
            ->where('id', '=', $request->filed_id)
            ->first();

        $productCategory = ProductCategory::find($request->filed_id);

        if (!$productCategory) {
            return response()->json(['error' => 'Product category not found.'], 404);
        }

        /* ------------------------------------------------
               CATEGORY IMAGE UPLOAD LOGIC (Your Required)
        -------------------------------------------------- */

        $path = $productCategory->categoryImage; // default old image path
        $time = Carbon::now()->timestamp;

        if ($request->hasFile('categoryImage')) {

            $imageContent = file_get_contents($request->file('categoryImage')->getRealPath());
            $extension = $request->file('categoryImage')->getClientOriginalExtension() ?? 'png';
            $imageName = 'catimg_' . $time . '.' . $extension;

            try {
                // Upload to active storage (local/external)
                $path = StorageHelper::uploadToActiveStorage(
                    $imageContent,
                    $imageName,
                    'categoryImage'
                );
            } catch (Exception $ex) {
                return response()->json(['error' => $ex->getMessage()]);
            }
        }

        /* ------------------------------------------------
                       UPDATE CATEGORY DATA
        -------------------------------------------------- */

        $productCategory->name = $request->name;
        $productCategory->displayOrder = null;
        $productCategory->categoryImage = $path;
        $productCategory->update();

        return redirect()->route('productCategories');

    } catch (Exception $e) {
        return dd($e->getMessage());
    }
}

    //Get Product

    public function getProduct(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                $astromallProduct = AstromallProduct::query();
                $astromallProduct = $astromallProduct->join('product_categories','product_categories.id','=','astromall_products.productCategoryId')->select('astromall_products.*','product_categories.name as productCategory');
                $astromallProduct = $astromallProduct->orderBy('id', 'DESC');
                $searchString = $request->searchString ? $request->searchString : null;
                if ($searchString) {
                    $astromallProduct->where('astromall_products.name', 'like', '%' . $request->searchString . '%');
                }
                $astromallProductCount = $astromallProduct->count();
                $astromallProduct->skip($paginationStart);
                $astromallProduct->take($this->limit);
                $astromallProduct = $astromallProduct->get();
                  // Fetch product details for each product
                foreach ($astromallProduct as $product) {
                    $product->details = DB::table('product_details')
                        ->where('astromallProductId', $product->id)
                        ->get();
                }
                // dd($astromallProduct);
                $totalPages = ceil($astromallProductCount / $this->limit);
                $totalRecords = $astromallProductCount;
                $start = ($this->limit * ($page - 1)) + 1;
                $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords ? ($this->limit * ($page - 1)) + $this->limit : $totalRecords;
                return view('pages.product', compact('astromallProduct', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    //Add Product

    public function addProduct()
    {
        return view('pages.add-product');
    }

    public function addProductApi(Request $req)
{
    try {
        if (!Auth::guard('web')->check()) {
            return redirect(LOGINPATH);
        }

        /* -----------------------------------------
              IMAGE HANDLING VARIABLES
        ----------------------------------------- */
        $path = null;
        $time = Carbon::now()->timestamp;

        /* -----------------------------------------
               PRODUCT IMAGE UPLOAD LOGIC
        ----------------------------------------- */

        // 1️⃣ If normal file uploaded
        if ($req->hasFile('productImage')) {

            $file = $req->file('productImage');
            $imageContent = file_get_contents($file->getRealPath());
            $extension = $file->getClientOriginalExtension() ?? 'png';
            $imageName = 'product_' . $time . '.' . $extension;

            try {
                $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'productImage');
            } catch (Exception $ex) {
                return response()->json(['error' => $ex->getMessage()]);
            }

        }
        // 2️⃣ If Base64 string uploaded
        elseif ($req->productImage) {

            $imageContent = base64_decode($req->productImage);
            $imageName = 'product_' . $time . '.png';

            try {
                $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'productImage');
            } catch (Exception $ex) {
                return response()->json(['error' => $ex->getMessage()]);
            }
        }

        /* -----------------------------------------
               AUTO SLUG CREATION
        ----------------------------------------- */
        $slug = Str::slug($req->name, '-');
        $originalSlug = $slug;
        $counter = 1;

        while (DB::table('astromall_products')->where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        /* -----------------------------------------
              CREATE PRODUCT RECORD
        ----------------------------------------- */

        $astromallProduct = AstromallProduct::create([
            'name' => $req->name,
            'features' => $req->features,
            'slug' => $slug,
            'productImage' => $path,
            'productCategoryId' => $req->productCategoryId,
            'productSubCategoryId' => $req->productSubCategoryId,
            'amount' => $req->amount,
            'usd_amount' => $req->usd_amount ?? 0,
            'delivery_charge' => $req->delivery_charge ?? 0,
            'description' => $req->description,
            'createdBy' => Auth()->user()->id,
            'modifiedBy' => Auth()->user()->id,
            'is_best_selling' => $req->has('is_best_selling') ? 1 : 0,
        ]);

        if (Schema::hasColumn('astromall_products', 'mrp')) {
            DB::table('astromall_products')->where('id', $astromallProduct->id)->update(['mrp' => $req->filled('mrp') ? (float) $req->mrp : null]);
        }

        // Handle multiple other images & videos
        if ($req->hasFile('other_images')) {
            $otherMediaList = [];
            $files = $req->file('other_images');
            if (!is_array($files)) {
                $files = [$files];
            }
            foreach ($files as $index => $mediaFile) {
                if ($mediaFile && $mediaFile->isValid()) {
                    $extension = strtolower($mediaFile->getClientOriginalExtension() ?? 'png');
                    $isVideo = in_array($extension, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']);
                    $mediaType = $isVideo ? 'video' : 'image';
                    $folder = $isVideo ? 'product_videos' : 'product_images';
                    $mediaName = 'product_other_' . $astromallProduct->id . '_' . time() . '_' . $index . '.' . $extension;
                    $content = file_get_contents($mediaFile->getRealPath());

                    try {
                        $savedPath = StorageHelper::uploadToActiveStorage($content, $mediaName, $folder);
                        $otherMediaList[] = [
                            'url' => $savedPath,
                            'path' => $savedPath,
                            'type' => $mediaType
                        ];
                    } catch (Exception $e) {
                        \Illuminate\Support\Facades\Log::error('Error uploading product other media: ' . $e->getMessage());
                    }
                }
            }
            if (!empty($otherMediaList)) {
                $astromallProduct->other_images = json_encode($otherMediaList);
                $astromallProduct->save();
            }
        }

        return redirect()->route('products');

    } catch (Exception $e) {
        return dd($e->getMessage());
    }
}


    public function astroMallStatus(Request $request)
    {
        return view('pages.astroMall');
    }

    public function astroMallStatusApi(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $productCategory = ProductCategory::find($request->status_id);
                if ($productCategory) {
                    $productCategory->isActive = !$productCategory->isActive;
                    $productCategory->update();
                }
                return redirect()->back();
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function productStatus(Request $request)
    {
        return view('pages.product');
    }

    public function productStatusApi(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $astromallProduct = AstromallProduct::find($request->status_id);
                if ($astromallProduct) {
                    $astromallProduct->isActive = !$astromallProduct->isActive;
                    $astromallProduct->update();
                }
                return redirect()->route('products');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function editProduct(Request $req)
    {
        $product = AstromallProduct::find($req->id);
        $product_faqs=DB::table('product_details')->where('astromallProductId',$product->id)->get();
        $productCategory = ProductCategory::query()->where('isActive', '=', true)->get();
        $subCategories = \App\Models\UserModel\ProductSubCategory::query()->where('isActive', 1)->get();
        return view('pages.edit-product')->with(['product' => $product, 'result' => $productCategory, 'subCategories' => $subCategories, 'product_faqs'=>$product_faqs]);
    }

    public function editProductApi(Request $request)
{
    try {
        if (!Auth::guard('web')->check()) {
            return redirect(LOGINPATH);
        }

        $product = AstromallProduct::find($request->field_id);
        if (!$product) {
            return back()->with('error', 'Product not found');
        }

        /* -----------------------------------------
            IMAGE HANDLING (Base64 + File Upload)
        ------------------------------------------ */

        $path = $product->productImage; // default old image
        $time = Carbon::now()->timestamp;

        // 1. If new file uploaded (from form)
        if ($request->hasFile('productImage')) {

            $file = $request->file('productImage');
            $imageContent = file_get_contents($file->getRealPath());
            $extension = $file->getClientOriginalExtension() ?? 'png';
            $imageName = 'product_' . $product->id . '_' . $time . '.' . $extension;

            // Upload new image
            $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'productImage');
        }

        // 2. If Base64 image is sent
        elseif ($request->productImage && !Str::contains($request->productImage, 'storage')) {

            $imageContent = base64_decode($request->productImage);
            $imageName = 'product_' . $product->id . '_' . $time . '.png';

            // Upload new image
            $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'productImage');
        }

        // 3. Else keep old image (no change)

        /* -----------------------------
              AUTO SLUG HANDLING
        ------------------------------ */

        $slug = Str::slug($request->name, '-');
        $originalSlug = $slug;
        $counter = 1;

        while (
            DB::table('astromall_products')
            ->where('slug', $slug)
            ->where('id', '!=', $product->id) // ignore current
            ->exists()
        ) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        /* -----------------------------
            UPDATE PRODUCT DATA
        ------------------------------ */

        $product->name = $request->name;
        $product->slug = $slug;
        $product->features = $request->features;
        $product->productImage = $path;
        $product->productCategoryId = $request->productCategoryId;
        $product->productSubCategoryId = $request->productSubCategoryId;
        $product->amount = $request->amount;
        $product->usd_amount = $request->usd_amount ?? 0;
        $product->delivery_charge = $request->delivery_charge ?? 0;
        if ($request->has('mrp') && Schema::hasColumn('astromall_products', 'mrp')) {
            $product->mrp = $request->filled('mrp') ? (float) $request->mrp : null;
        }
        $product->description = $request->description;
        $product->is_best_selling = $request->has('is_best_selling') ? 1 : 0;

        // Handle existing other_images and deletions
        $existingOther = $product->getRawOriginal('other_images') ?? $product->other_images;
        if (is_string($existingOther)) {
            $existingOther = json_decode($existingOther, true) ?? [];
        } elseif (!is_array($existingOther)) {
            $existingOther = [];
        }

        $deleteOtherList = $request->input('delete_other_images', []);
        if (!is_array($deleteOtherList)) {
            $deleteOtherList = [$deleteOtherList];
        }

        if (!empty($deleteOtherList)) {
            $existingOther = array_values(array_filter($existingOther, function ($item) use ($deleteOtherList) {
                $path = is_array($item) ? ($item['path'] ?? ($item['url'] ?? '')) : $item;
                return !in_array($path, $deleteOtherList);
            }));
        }

        // Handle newly uploaded other_images & videos
        if ($request->hasFile('other_images')) {
            $files = $request->file('other_images');
            if (!is_array($files)) {
                $files = [$files];
            }
            foreach ($files as $index => $mediaFile) {
                if ($mediaFile && $mediaFile->isValid()) {
                    $extension = strtolower($mediaFile->getClientOriginalExtension() ?? 'png');
                    $isVideo = in_array($extension, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']);
                    $mediaType = $isVideo ? 'video' : 'image';
                    $folder = $isVideo ? 'product_videos' : 'product_images';
                    $mediaName = 'product_other_' . $product->id . '_' . time() . '_' . $index . '.' . $extension;
                    $content = file_get_contents($mediaFile->getRealPath());

                    try {
                        $savedPath = StorageHelper::uploadToActiveStorage($content, $mediaName, $folder);
                        $existingOther[] = [
                            'url' => $savedPath,
                            'path' => $savedPath,
                            'type' => $mediaType
                        ];
                    } catch (Exception $e) {
                        \Illuminate\Support\Facades\Log::error('Error uploading product other media in edit: ' . $e->getMessage());
                    }
                }
            }
        }

        $product->other_images = !empty($existingOther) ? json_encode(array_values($existingOther)) : null;

        $product->update();

        /* -----------------------------
              UPDATE FAQ SECTION
        ------------------------------ */

        $existingDbFaqs = DB::table('product_details')
            ->where('astromallProductId', $product->id)
            ->pluck('id')
            ->toArray();

        $faqsToKeep = [];

        foreach ($request->faqs ?? [] as $faqData) {
            if (!empty($faqData['id'])) {

                DB::table('product_details')
                    ->where('id', $faqData['id'])
                    ->update([
                        'question' => $faqData['question'],
                        'answer'   => $faqData['answer']
                    ]);

                $faqsToKeep[] = $faqData['id'];
            }
        }

        $faqsToDelete = array_diff($existingDbFaqs, $faqsToKeep);

        if (!empty($faqsToDelete)) {
            DB::table('product_details')
                ->where('astromallProductId', $product->id)
                ->whereIn('id', $faqsToDelete)
                ->delete();
        }

        return redirect()->route('products');

    } catch (Exception $e) {
        return dd($e->getMessage());
    }
}

    public function addProductDetailApi(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $productDetail = array(
                    'astromallProductId' => $req->astromallProductId,
                    'question' => $req->question,
                    'answer' => $req->answer,
                );
                DB::Table('product_details')->insert($productDetail);
                return redirect()->back();
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }



    public function bestSellingProducts(Request $request)
    {
        try {
            if (!Auth::guard('web')->check()) {
                return redirect(LOGINPATH);
            }

            $page = $request->page ? $request->page : 1;
            $paginationStart = ($page - 1) * $this->limit;
            $searchString = $request->searchString ? $request->searchString : null;
            $productCategoryId = $request->productCategoryId ? $request->productCategoryId : null;

            $availableQuery = AstromallProduct::query()
                ->join('product_categories', 'product_categories.id', '=', 'astromall_products.productCategoryId')
                ->select('astromall_products.*', 'product_categories.name as productCategory')
                ->where('astromall_products.is_best_selling', 0)
                ->where('astromall_products.isDelete', false)
                ->orderBy('astromall_products.id', 'DESC');

            if ($searchString) {
                $availableQuery->where('astromall_products.name', 'LIKE', '%' . $searchString . '%');
            }
            if ($productCategoryId) {
                $availableQuery->where('astromall_products.productCategoryId', $productCategoryId);
            }

            $availableCount = (clone $availableQuery)->count();
            $availableProducts = $availableQuery->skip($paginationStart)->take($this->limit)->get();
            $totalPages = ceil($availableCount / $this->limit);
            $totalRecords = $availableCount;
            $start = ($this->limit * ($page - 1)) + 1;
            $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords
                ? ($this->limit * ($page - 1)) + $this->limit
                : $totalRecords;

            $bestSellingProducts = AstromallProduct::query()
                ->join('product_categories', 'product_categories.id', '=', 'astromall_products.productCategoryId')
                ->select('astromall_products.*', 'product_categories.name as productCategory')
                ->where('astromall_products.is_best_selling', 1)
                ->where('astromall_products.isDelete', false)
                ->orderBy('astromall_products.id', 'DESC')
                ->get();

            $categories = ProductCategory::query()->where('isActive', 1)->get();

            return view('pages.best-selling-products', compact(
                'availableProducts',
                'bestSellingProducts',
                'categories',
                'searchString',
                'productCategoryId',
                'totalPages',
                'totalRecords',
                'start',
                'end',
                'page'
            ));
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function addBestSellingProducts(Request $request)
    {
        try {
            if (!Auth::guard('web')->check()) {
                return redirect(LOGINPATH);
            }

            $productIds = array_filter(array_map('intval', (array) $request->product_ids));
            if (empty($productIds)) {
                return redirect()->route('best-selling-products')->with('error', 'Please select at least one product.');
            }

            AstromallProduct::whereIn('id', $productIds)
                ->where('isDelete', false)
                ->update(['is_best_selling' => 1]);

            return redirect()->route('best-selling-products')->with('success', 'Selected products marked as best selling.');
        } catch (Exception $e) {
            return redirect()->route('best-selling-products')->with('error', $e->getMessage());
        }
    }

    public function removeBestSellingProduct(Request $request)
    {
        try {
            if (!Auth::guard('web')->check()) {
                return redirect(LOGINPATH);
            }

            $productId = (int) $request->product_id;
            if (!$productId) {
                return redirect()->route('best-selling-products')->with('error', 'Product not found.');
            }

            AstromallProduct::where('id', $productId)->update(['is_best_selling' => 0]);

            return redirect()->route('best-selling-products')->with('success', 'Product removed from best selling.');
        } catch (Exception $e) {
            return redirect()->route('best-selling-products')->with('error', $e->getMessage());
        }
    }

    public function deleteProduct(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $id = $request->del_id ?? $request->id;
                DB::table('products')->where('id', $id)->delete();
                return redirect()->back()->with('success', 'Product deleted successfully!');
            }
            return redirect('/admin/login');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }


    public function deleteCategory(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $id = $request->del_id ?? $request->id;
                DB::table('productcategories')->where('id', $id)->delete();
                return redirect()->back()->with('success', 'Product category deleted successfully!');
            }
            return redirect('/admin/login');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

}
