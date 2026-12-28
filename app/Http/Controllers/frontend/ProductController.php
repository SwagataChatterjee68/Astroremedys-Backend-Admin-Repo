<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\SystemFlag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Session\Session;
use App\Models\Product;
use App\Models\UserModel\OrderAddress;
use App\Models\UserModel\ProductCategory;
use App\Models\UserModel\ProductSubCategory;
use App\Services\ProductRatingService;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function getproducts(Request $request)
    {

        $productCategoryId = (int) $request->input('productCategoryId');
        $subCategoryId = (int) $request->input('subCategoryId');
        $searchTerm = trim((string) (is_string($request->input('s')) ? $request->input('s') : ''));

        $categories = ProductCategory::where('isActive', 1)
            ->orderByRaw('displayOrder IS NULL')->orderBy('displayOrder')->orderBy('id')->get();
        $subCategories = $productCategoryId
            ? ProductSubCategory::where('isActive', 1)->where('productCategoryId', $productCategoryId)
                ->orderByRaw('displayOrder IS NULL')->orderBy('displayOrder')->orderBy('id')->get()
            : collect();

        $currency = SystemFlag::where('name', 'currencySymbol')->first();

        $productlist = Product::query()->where('isActive', 1)
            ->when($productCategoryId, fn ($q) => $q->where('productCategoryId', $productCategoryId))
            ->when($subCategoryId, fn ($q) => $q->where('productSubCategoryId', $subCategoryId))
            ->when($searchTerm !== '', fn ($q) => $q->where('name', 'like', '%' . addcslashes($searchTerm, '%_\\') . '%'))
            ->orderBy('created_at', 'desc')->orderBy('id', 'desc')
            ->paginate(12)->withQueryString();

        $banners = DB::table('banners')->join('banner_types', 'banner_types.id', '=', 'banners.bannerTypeId')
            ->where('banner_types.name', 'Astroshop')->where('banners.isActive', 1)
            ->whereDate('fromDate', '<=', now())->whereDate('toDate', '>=', now())
            ->orderByDesc('banners.id')->limit(5)->pluck('bannerImage');

        return view('frontend.pages.products', [
            'categories' => $categories,
            'subCategories' => $subCategories,
            'productCategoryId' => $productCategoryId,
            'subCategoryId' => $subCategoryId,
            'banners' => $banners,
            'productRatings' => ProductRatingService::forProducts($productlist->pluck('id')),
            'searchTerm' => $searchTerm,
            'currency' => $currency,
            'productlist' => $productlist,
        ]);
    }
    #-----------------------------------------------------------------------------------------------------------------------------------
    public function getproductDetails(Request $request)
    {
        // if(isset($request->ref))
        //     $cookie = cookie('productref_'.$request->id, $request->ref, 1440);
        $productdet=Product::where('slug',$request->slug)->first() ?? abort(404);
        if(isset($request->ref)) {
            setcookie('productref_'.$productdet->id, $request->ref, time() + (1440 * 60), "/");
        }



        // $getproductdetails = Http::withoutVerifying()->post(url('/') . '/api/getAstromallProductById', [
        //     'id' => $request->id,])->json();
        $getproductdetails = Product::join('product_categories', 'product_categories.id', '=', 'astromall_products.productCategoryId')
        ->where('astromall_products.slug', '=', $request->slug)
        ->select('astromall_products.*', 'product_categories.name as productCategory')
        ->first() ?? abort(404);
        $productfaq=DB::table('product_details')->where('astromallProductId',$getproductdetails->id)->get();
        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();

        $productlist = Product::query()->where('isActive', 1)->where('id', '!=', $getproductdetails->id)->orderBy('created_at', 'desc')->take(4)->get();
        

        return view('frontend.pages.product-details', [
            'getproductdetails' => $getproductdetails,
            'currency' => $currency,
            'productlist' => $productlist,
            'productRatings' => ProductRatingService::forProducts($productlist->pluck('id')->push($getproductdetails->id)),
            'reviews' => ProductRatingService::visible()->where('astromallProductId', $getproductdetails->id)
                ->orderByDesc('id')->limit(6)->get(['user_name', 'rating', 'review']),
            'productfaq' => $productfaq,

        ]);
    }
    public function checkout(Request $request)
    {
        if(!authcheck())
            return redirect()->route('front.home');

        $userId=authcheck()['id'];

        // Read directly. The address API needs a login token, so calling it from here returned no addresses.
        $getOrderAddress = ['recordList' => OrderAddress::where('userId', $userId)
            ->orderByDesc('updated_at')->orderByDesc('id')->get()->toArray()];

        $getproductdetails = Product::join('product_categories', 'product_categories.id', '=', 'astromall_products.productCategoryId')
        ->where('astromall_products.id', '=', $request->id)
        ->where('astromall_products.isActive', 1)
        ->select('astromall_products.*', 'product_categories.name as productCategory')
        ->first() ?? abort(404);

        $getsystemflag = SystemFlag::all();
        $gstvalue = $getsystemflag->where('name', 'Gst')->first();

        $currency = $getsystemflag->where('name', 'currencySymbol')->first();

        return view('frontend.pages.checkout', [
            'getproductdetails' => $getproductdetails,
            'getOrderAddress' => $getOrderAddress,
            'gstvalue' => $gstvalue,
            'currency' => $currency,


        ]);
    }

    public function myOrders(Request $request)
    {
        Artisan::call('cache:clear');

        if(!authcheck())
            return redirect()->route('front.home');

            $session = new Session();
            $token = $session->get('token');


        $getUserById = Http::withoutVerifying()->post(url('/') . '/api/getUserById',[
            'userId' => authcheck()['id'],
            'token' => $token,
        ])->json();

        $currency=SystemFlag::where('name','currencySymbol')->first();



        return view('frontend.pages.my-orders', [
            'getUserById' => $getUserById,
            'currency'=>$currency

        ]);
    }
}
