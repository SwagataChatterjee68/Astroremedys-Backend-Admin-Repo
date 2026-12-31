<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReportPlan;
use App\Models\UserModel\UserReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Helpers\StorageHelper;

define('LOGINPATH', '/admin/login');

class ReportPlanController extends Controller
{
    public $limit = 15;

    public function index(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? (int)$request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                $searchString = $request->searchString ?? '';
                $selectedType = $request->report_type ?? '';

                $query = ReportPlan::query()->where('isDelete', 0)->orderBy('id', 'DESC');

                if (!empty($selectedType) && $selectedType !== 'all') {
                    $query->where('report_type', $selectedType);
                }

                if (!empty($searchString)) {
                    $query->where(function ($q) use ($searchString) {
                        $q->where('title', 'LIKE', '%' . $searchString . '%')
                          ->orWhere('plan', 'LIKE', '%' . $searchString . '%')
                          ->orWhere('price', 'LIKE', '%' . $searchString . '%')
                          ->orWhere('report_type', 'LIKE', '%' . $searchString . '%');
                    });
                }

                $totalRecords = $query->count();
                $totalPages = ceil($totalRecords / $this->limit);

                $plans = $query->skip($paginationStart)
                    ->take($this->limit)
                    ->get();

                $start = $totalRecords > 0 ? ($paginationStart + 1) : 0;
                $end = min($paginationStart + $this->limit, $totalRecords);

                return view('pages.report-plans', compact('plans', 'totalPages', 'totalRecords', 'start', 'end', 'page', 'searchString', 'selectedType'));
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function store(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $req->validate([
                    'title' => 'required|string|max:255',
                    'report_type' => 'required|string|max:100',
                    'plan' => 'required|string|max:255',
                    'price' => 'required|numeric|min:0',
                    'mrp' => 'nullable|numeric|gt:price',
                    'image' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:5120',
                    'pdf_file' => 'nullable|mimes:pdf|max:20480',
                    'description' => 'nullable|string',
                ]);

                $plan = ReportPlan::create([
                    'title' => $req->title,
                    'report_type' => strtolower(trim($req->report_type)),
                    'plan' => $req->plan,
                    'price' => $req->price,
                    'description' => $req->description,
                    'isActive' => 1,
                    'isDelete' => 0,
                ]);

                $pdfPath = null;
                if ($req->hasFile('pdf_file')) {
                    $file = $req->file('pdf_file');
                    $docDir = public_path('storage/uploads/report_plans_pdf');
                    if (!File::exists($docDir)) {
                        File::makeDirectory($docDir, 0755, true);
                    }
                    $name = 'report_plan_pdf_' . time() . '_' . rand(100,999) . '.' . $file->getClientOriginalExtension();
                    \App\Helpers\MediaStorage::move($file, $docDir, $name);
                    $pdfPath = 'public/storage/uploads/report_plans_pdf/' . $name;
                }

                $path = null;
                if ($req->hasFile('image')) {
                    $file = $req->file('image');
                    $fileContent = file_get_contents($file->getRealPath());
                    $time = Carbon::now()->timestamp;
                    $fileName = 'report_plan_' . $plan->id . '_' . $time . '.' . $file->getClientOriginalExtension();
                    $path = StorageHelper::uploadToActiveStorage($fileContent, $fileName, 'report_plans');
                }

                $plan->image = $path;
                $plan->pdf_file = $pdfPath;
                if (Schema::hasColumn('report_plans', 'mrp')) {
                    $plan->mrp = $req->mrp;
                }
                $plan->save();

                return redirect()->route('report-plans-list')->with('success', 'Report Plan added successfully for ' . ucfirst($plan->report_type) . '!');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function update(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $req->validate([
                    'filed_id' => 'required|integer',
                    'title' => 'required|string|max:255',
                    'report_type' => 'required|string|max:100',
                    'plan' => 'required|string|max:255',
                    'price' => 'required|numeric|min:0',
                    'mrp' => 'nullable|numeric|gt:price',
                    'image' => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:5120',
                    'pdf_file' => 'nullable|mimes:pdf|max:20480',
                    'description' => 'nullable|string',
                ]);

                $plan = ReportPlan::find($req->filed_id);
                if (!$plan) {
                    return redirect()->route('report-plans-list')->with('error', 'Report Plan not found!');
                }

                $path = $plan->image;
                $pdfPath = $plan->pdf_file;

                if ($req->hasFile('pdf_file')) {
                    if ($pdfPath && \App\Helpers\MediaStorage::has(public_path($pdfPath))) {
                        \App\Helpers\MediaStorage::delete(public_path($pdfPath));
                    }
                    $file = $req->file('pdf_file');
                    $docDir = public_path('storage/uploads/report_plans_pdf');
                    if (!File::exists($docDir)) {
                        File::makeDirectory($docDir, 0755, true);
                    }
                    $name = 'report_plan_pdf_' . time() . '_' . rand(100,999) . '.' . $file->getClientOriginalExtension();
                    \App\Helpers\MediaStorage::move($file, $docDir, $name);
                    $pdfPath = 'public/storage/uploads/report_plans_pdf/' . $name;
                }

                if ($req->hasFile('image')) {
                    $file = $req->file('image');
                    $fileContent = file_get_contents($file->getRealPath());
                    $time = Carbon::now()->timestamp;
                    $fileName = 'report_plan_' . $plan->id . '_' . $time . '.' . $file->getClientOriginalExtension();

                    if ($plan->image && Str::contains($plan->image, 'storage')) {
                        $oldPath = public_path(str_replace('public/', '', $plan->image));
                        if (\App\Helpers\MediaStorage::has($oldPath)) {
                            \App\Helpers\MediaStorage::delete($oldPath);
                        }
                    }
                    $path = StorageHelper::uploadToActiveStorage($fileContent, $fileName, 'report_plans');
                }

                $plan->image = $path;
                $plan->pdf_file = $pdfPath;
                $plan->title = $req->title;
                $plan->report_type = strtolower(trim($req->report_type));
                $plan->plan = $req->plan;
                $plan->price = $req->price;
                if (Schema::hasColumn('report_plans', 'mrp')) {
                    $plan->mrp = $req->mrp;
                }
                $plan->description = $req->description;
                $plan->save();

                return redirect()->route('report-plans-list')->with('success', 'Report Plan updated successfully!');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function status(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $plan = ReportPlan::find($request->status_id);
                if ($plan) {
                    $plan->isActive = !$plan->isActive;
                    $plan->save();
                }
                return redirect()->route('report-plans-list')->with('success', 'Status updated successfully!');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $plan = ReportPlan::find($request->del_id);
                if ($plan) {
                    if ($plan->image && Str::contains($plan->image, 'storage')) {
                        $oldPath = public_path(str_replace('public/', '', $plan->image));
                        if (\App\Helpers\MediaStorage::has($oldPath)) {
                            \App\Helpers\MediaStorage::delete($oldPath);
                        }
                    }
                    if ($plan->pdf_file && \App\Helpers\MediaStorage::has(public_path($plan->pdf_file))) {
                        \App\Helpers\MediaStorage::delete(public_path($plan->pdf_file));
                    }
                    $plan->delete();
                }
                return redirect()->route('report-plans-list')->with('success', 'Report Plan deleted successfully!');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Tells the signed-in customer which plans they already ordered:
     * requestStatus is 'pending' until every ordered PDF is uploaded, then
     * 'completed' (requestFile = the newest PDF), and null when never ordered.
     */
    private function addCustomerRequests($plans, $user): void
    {
        // With an astrologer, reportType is a report_types id, not a plan id.
        $requests = $user
            ? UserReport::where('userId', $user->id)
                ->whereIn('reportType', $plans->pluck('id'))
                ->where(fn ($q) => $q->whereNull('astrologerId')->orWhere('astrologerId', 0))
                ->orderByDesc('id')
                ->toBase()
                ->get(['reportType', 'reportFile'])
                ->groupBy('reportType')
            : collect();

        foreach ($plans as $plan) {
            $files = $requests->get($plan->id)?->pluck('reportFile');
            $pending = $files?->contains(fn ($file) => empty($file));

            $plan->setAttribute('requestStatus', $files ? ($pending ? 'pending' : 'completed') : null);
            $plan->setAttribute('requestFile', $files && !$pending ? $files->first() : null);
        }
    }

    // API to fetch active report plans for mobile/frontend
    public function getReportPlansApi(Request $request)
    {
        try {
            $query = ReportPlan::where('isActive', 1)
                ->where('isDelete', 0);

            if ($request->has('report_type') && !empty($request->report_type)) {
                $type = strtolower(trim($request->report_type));
                $query->where('report_type', $type);
            }

            $plans = $query->orderBy('id', 'ASC')->get();
            $this->addCustomerRequests($plans, resolveUserAndToken($request)['user'] ?? null);

            return response()->json([
                'status' => 200,
                'message' => 'Report plans retrieved successfully',
                'recordList' => $plans,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => $e->getMessage(),
                'recordList' => [],
            ], 500);
        }
    }
}
