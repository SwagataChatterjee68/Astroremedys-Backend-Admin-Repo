<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserModel\ProductCategory;
use App\Models\UserModel\ProductSubCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Helpers\StorageHelper;

class ProductSubCategoryController extends Controller
{
    public $limit = 8;

    public function index(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                
                $query = ProductSubCategory::with('category');
                
                $searchString = $request->searchString ? $request->searchString : null;
                if ($searchString) {
                    $query->where('name', 'LIKE', '%' . $searchString . '%');
                }
                
                $totalRecords = $query->count();
                $totalPages = ceil($totalRecords / $this->limit);
                
                $subCategories = $query->skip($paginationStart)
                                       ->take($this->limit)
                                       ->orderBy('id', 'DESC')
                                       ->get();
                                       
                $start = ($this->limit * ($page - 1)) + 1;
                $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords ? ($this->limit * ($page - 1)) + $this->limit : $totalRecords;
                
                $categories = ProductCategory::where('isActive', 1)->get();
                
                return view('pages.productSubCategory', compact('subCategories', 'categories', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect('/admin/login');
            }
        } catch (\Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required',
                'productCategoryId' => 'required',
            ]);
            
            if ($validator->fails()) {
                return response()->json(['error' => $validator->getMessageBag()->toArray()]);
            }
            
            if (Auth::guard('web')->check()) {
                $path = null;
                $time = Carbon::now()->timestamp;
        
                if ($request->hasFile('categoryImage')) {
                    $imageContent = file_get_contents($request->file('categoryImage')->getRealPath());
                    $extension = $request->file('categoryImage')->getClientOriginalExtension() ?? 'png';
                    $imageName = 'subcatimg_' . $time . '.' . $extension;
        
                    try {
                        $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'categoryImage');
                    } catch (\Exception $ex) {
                        return response()->json(['error' => $ex->getMessage()]);
                    }
                }

                ProductSubCategory::create([
                    'productCategoryId' => $request->productCategoryId,
                    'name' => $request->name,
                    'categoryImage' => $path,
                    'createdBy' => Auth()->user()->id,
                    'modifiedBy' => Auth()->user()->id,
                ]);

                return redirect()->route('productSubCategories');
            } else {
                return redirect('/admin/login');
            }
        } catch (\Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function update(Request $request)
    {
        try {
            if (!Auth::guard('web')->check()) {
                return redirect('/admin/login');
            }

            $subCategory = ProductSubCategory::find($request->filed_id);
            if (!$subCategory) {
                return response()->json(['error' => 'Subcategory not found.'], 404);
            }

            $path = $subCategory->categoryImage;
            $time = Carbon::now()->timestamp;

            if ($request->hasFile('categoryImage')) {
                $imageContent = file_get_contents($request->file('categoryImage')->getRealPath());
                $extension = $request->file('categoryImage')->getClientOriginalExtension() ?? 'png';
                $imageName = 'subcatimg_' . $time . '.' . $extension;

                try {
                    $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'categoryImage');
                } catch (\Exception $ex) {
                    return response()->json(['error' => $ex->getMessage()]);
                }
            }

            $subCategory->name = $request->name;
            $subCategory->productCategoryId = $request->productCategoryId;
            $subCategory->categoryImage = $path;
            $subCategory->update();

            return redirect()->route('productSubCategories');

        } catch (\Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function status(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $subCategory = ProductSubCategory::find($request->status_id);
                if ($subCategory) {
                    $subCategory->isActive = !$subCategory->isActive;
                    $subCategory->update();
                }
                return redirect()->back();
            } else {
                return redirect('/admin/login');
            }
        } catch (\Exception $e) {
            return dd($e->getMessage());
        }
    }


    public function deleteProductSubCategory(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $id = $request->del_id ?? $request->id;
                DB::table('productsubcategories')->where('id', $id)->delete();
                return redirect()->back()->with('success', 'Product subcategory deleted successfully!');
            }
            return redirect('/admin/login');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

}
