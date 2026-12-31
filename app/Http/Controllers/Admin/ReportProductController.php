<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\ReportProduct;
use App\Models\UserModel\ReportType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ReportProductController extends Controller
{
    public $limit = 15;

    public function index(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;

                $query = ReportProduct::orderBy('id', 'DESC');
                
                $totalRecords = $query->count();
                $totalPages = ceil($totalRecords / $this->limit);
                
                $products = $query->skip($paginationStart)->take($this->limit)->get();

                $start = ($this->limit * ($page - 1)) + 1;
                $end = min(($this->limit * $page), $totalRecords);

                return view('pages.report-products', compact('products', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            }
            return redirect(LOGINPATH);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Resolve the absolute path on disk for a relative storage path.
     * Prevents public/public doubling when public_path() is used.
     */
    protected function getDiskPath($relativePath)
    {
        if (empty($relativePath)) {
            return null;
        }
        $cleaned = ltrim(preg_replace('/^public\//', '', $relativePath), '/');
        return public_path($cleaned);
    }

    public function store(Request $request)
    {
        try {
            if (!Auth::guard('web')->check()) {
                return redirect(LOGINPATH);
            }

            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'price' => 'required|numeric|min:0',
                'mrp' => 'nullable|numeric|gt:price',
                'pdf_file' => 'required|array|min:1',
                'pdf_file.*' => 'required|mimes:pdf|max:30720', // 30MB limit per file
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:5120', // 5MB limit
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $imagePath = null;
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $docDir = public_path('storage/uploads/report_products');
                if (!File::exists($docDir)) {
                    File::makeDirectory($docDir, 0755, true);
                }
                
                $name = 'report_product_img_' . time() . '_' . rand(100,999) . '.' . $file->getClientOriginalExtension();
                \App\Helpers\MediaStorage::move($file, $docDir, $name);
                $imagePath = 'public/storage/uploads/report_products/' . $name;
            }

            $pdfPaths = [];
            if ($request->hasFile('pdf_file')) {
                $files = $request->file('pdf_file');
                $docDir = public_path('storage/uploads/report_products');
                if (!File::exists($docDir)) {
                    File::makeDirectory($docDir, 0755, true);
                }
                
                foreach ($files as $file) {
                    if ($file && $file->isValid()) {
                        $name = 'report_product_' . time() . '_' . rand(100,999) . '.' . $file->getClientOriginalExtension();
                        \App\Helpers\MediaStorage::move($file, $docDir, $name);
                        $pdfPaths[] = 'public/storage/uploads/report_products/' . $name;
                    }
                }
            }

            $product = new ReportProduct([
                'title' => $request->title,
                'description' => $request->description,
                'price' => $request->price,
                'pdf_file_path' => empty($pdfPaths) ? null : array_values($pdfPaths),
                'image' => $imagePath,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
            if (Schema::hasColumn('report_products', 'mrp')) {
                $product->mrp = $request->mrp;
            }
            $product->save();

            return redirect()->route('report-products-list')->with('success', 'Report Product added successfully!');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(Request $request, $id = null)
    {
        try {
            if (Auth::guard('web')->check()) {
                $product = $id ? ReportProduct::findOrFail($id) : null;
                return view('pages.add-report-product', compact('product'));
            }
            return redirect(LOGINPATH);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        try {
            if (!Auth::guard('web')->check()) {
                return redirect(LOGINPATH);
            }

            $validator = Validator::make($request->all(), [
                'title' => 'required|string|max:255',
                'description' => 'nullable|string',
                'price' => 'required|numeric|min:0',
                'mrp' => 'nullable|numeric|gt:price',
                'pdf_file' => 'nullable|array',
                'pdf_file.*' => 'nullable|mimes:pdf|max:30720',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:5120',
            ]);

            if ($validator->fails()) {
                return back()->withErrors($validator)->withInput();
            }

            $product = ReportProduct::findOrFail($id);
            $imagePath = $product->image;

            if ($request->hasFile('image')) {
                $oldDiskPath = $this->getDiskPath($imagePath);
                if ($oldDiskPath && \App\Helpers\MediaStorage::has($oldDiskPath)) {
                    \App\Helpers\MediaStorage::delete($oldDiskPath);
                }

                $file = $request->file('image');
                $docDir = public_path('storage/uploads/report_products');
                if (!File::exists($docDir)) {
                    File::makeDirectory($docDir, 0755, true);
                }
                
                $name = 'report_product_img_' . time() . '_' . rand(100,999) . '.' . $file->getClientOriginalExtension();
                \App\Helpers\MediaStorage::move($file, $docDir, $name);
                $imagePath = 'public/storage/uploads/report_products/' . $name;
            }

            // Keep existing PDFs
            $existingPdfs = is_array($product->pdf_file_path) ? $product->pdf_file_path : (!empty($product->pdf_file_path) ? [$product->pdf_file_path] : []);

            // Remove any PDFs explicitly flagged for removal
            if ($request->has('remove_existing_pdfs') && is_array($request->remove_existing_pdfs)) {
                $remaining = [];
                foreach ($existingPdfs as $idx => $p) {
                    if (in_array((string)$idx, $request->remove_existing_pdfs) || in_array((int)$idx, $request->remove_existing_pdfs)) {
                        $diskPath = $this->getDiskPath($p);
                        if ($diskPath && \App\Helpers\MediaStorage::has($diskPath)) {
                            \App\Helpers\MediaStorage::delete($diskPath);
                        }
                    } else {
                        $remaining[] = $p;
                    }
                }
                $existingPdfs = $remaining;
            }

            // Append newly uploaded PDFs
            if ($request->hasFile('pdf_file')) {
                $files = $request->file('pdf_file');
                $docDir = public_path('storage/uploads/report_products');
                if (!File::exists($docDir)) {
                    File::makeDirectory($docDir, 0755, true);
                }
                
                foreach ($files as $file) {
                    if ($file && $file->isValid()) {
                        $name = 'report_product_' . time() . '_' . rand(100,999) . '.' . $file->getClientOriginalExtension();
                        \App\Helpers\MediaStorage::move($file, $docDir, $name);
                        $existingPdfs[] = 'public/storage/uploads/report_products/' . $name;
                    }
                }
            }

            if (Schema::hasColumn('report_products', 'mrp')) {
                $product->mrp = $request->mrp;
            }
            $product->update([
                'title' => $request->title,
                'description' => $request->description,
                'price' => $request->price,
                'pdf_file_path' => empty($existingPdfs) ? null : array_values($existingPdfs),
                'image' => $imagePath,
                'updated_at' => Carbon::now(),
            ]);

            return redirect()->route('report-products-list')->with('success', 'Report Product updated successfully!');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function status(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $product = ReportProduct::find($request->status_id);
                if ($product) {
                    $product->is_active = !$product->is_active;
                    $product->save();
                }
                return redirect()->route('report-products-list');
            }
            return redirect(LOGINPATH);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $product = ReportProduct::find($request->del_id);
                if ($product) {
                    if ($product->pdf_file_path && is_array($product->pdf_file_path)) {
                        foreach ($product->pdf_file_path as $oldFile) {
                            $diskPath = $this->getDiskPath($oldFile);
                            if ($diskPath && \App\Helpers\MediaStorage::has($diskPath)) {
                                \App\Helpers\MediaStorage::delete($diskPath);
                            }
                        }
                    } elseif ($product->pdf_file_path && is_string($product->pdf_file_path)) {
                        $diskPath = $this->getDiskPath($product->pdf_file_path);
                        if ($diskPath && \App\Helpers\MediaStorage::has($diskPath)) {
                            \App\Helpers\MediaStorage::delete($diskPath);
                        }
                    }
                    if ($product->image) {
                        $diskPath = $this->getDiskPath($product->image);
                        if ($diskPath && \App\Helpers\MediaStorage::has($diskPath)) {
                            \App\Helpers\MediaStorage::delete($diskPath);
                        }
                    }
                    $product->delete();
                }
                return redirect()->route('report-products-list')->with('success', 'Report Product deleted successfully!');
            }
            return redirect(LOGINPATH);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function deletePdf(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $product = ReportProduct::find($request->product_id);
                if ($product && is_array($product->pdf_file_path)) {
                    $pdfs = $product->pdf_file_path;
                    $index = $request->pdf_index;
                    
                    if (isset($pdfs[$index])) {
                        $pdfToDelete = $pdfs[$index];
                        $diskPath = $this->getDiskPath($pdfToDelete);
                        if ($diskPath && \App\Helpers\MediaStorage::has($diskPath)) {
                            \App\Helpers\MediaStorage::delete($diskPath);
                        }
                        unset($pdfs[$index]);
                        $product->pdf_file_path = empty($pdfs) ? null : array_values($pdfs);
                        $product->save();
                    }
                }
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 200,
                        'success' => true,
                        'message' => 'PDF deleted successfully!',
                        'remaining_count' => count($product->pdf_file_path ?? [])
                    ]);
                }
                return redirect()->back()->with('success', 'PDF deleted successfully!');
            }
            return redirect(LOGINPATH);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 500,
                    'success' => false,
                    'error' => $e->getMessage()
                ], 500);
            }
            return back()->with('error', $e->getMessage());
        }
    }
}
