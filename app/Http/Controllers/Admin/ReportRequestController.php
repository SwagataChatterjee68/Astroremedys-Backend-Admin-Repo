<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserModel\UserReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PDF;
use Response;
use Carbon\Carbon;

class ReportRequestController extends Controller
{
    public $path;
    public $limit = 15;
    public $paginationStart;
    public function getReportRequest(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                $report = UserReport::leftJoin('astrologers as ast', 'ast.id', '=', 'user_reports.astrologerId')
                    ->leftJoin('users as ur', 'ur.id', '=', 'user_reports.userId')
                    ->leftJoin('report_types', 'report_types.id', '=', 'user_reports.reportType')
                    ->leftJoin('report_plans', 'report_plans.id', '=', 'user_reports.reportType')
                    ->select(
                        DB::raw("COALESCE(ur.name, TRIM(CONCAT(COALESCE(user_reports.firstName,''), ' ', COALESCE(user_reports.lastName,''))), 'Customer') as userName"),
                        DB::raw("COALESCE(ur.contactNo, user_reports.contactNo, '') as userContactNo"),
                        DB::raw("COALESCE(ast.name, 'System / Store Plan') as astrologerName"),
                        DB::raw("COALESCE(ast.contactNo, '-') as astrologerContactNo"),
                        'user_reports.*',
                        DB::raw("COALESCE(report_plans.title, report_types.title, user_reports.comments, 'Report Plan') as title")
                    )
                    ->orderBy('user_reports.id', 'DESC');
                $searchString = $request->searchString ? $request->searchString : null;
                if ($searchString) {
                    $report = $report->where(function ($q) use ($searchString) {
                        $q->where('ur.name', 'LIKE', '%' . $searchString . '%')
                            ->orWhere('ur.contactNo', 'LIKE', '%' . $searchString . '%')
                            ->orWhere('ast.name', 'LIKE', '%' . $searchString . '%')
                            ->orWhere('ast.contactNo', 'LIKE', '%' . $searchString . '%');
                    });
                }
                 // Clone query for counting records
                 $countQuery = clone $report;
                 // Date filter
                 $normalizeDate = static function ($value) {
                     if (!$value) {
                         return null;
                     }

                     foreach (['Y-m-d', 'd-m-Y'] as $format) {
                         try {
                             return Carbon::createFromFormat($format, $value)->format('Y-m-d');
                         } catch (\Exception $e) {
                             continue;
                         }
                     }

                     return null;
                 };
                 $from_date = $normalizeDate($request->from_date);
                 $to_date = $normalizeDate($request->to_date);

                 if ($from_date && $to_date) {
                     $report->whereBetween('user_reports.created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
                     $countQuery->whereBetween('user_reports.created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
                 } elseif ($from_date) {
                     $report->where('user_reports.created_at', '>=', $from_date . ' 00:00:00');
                     $countQuery->where('user_reports.created_at', '>=', $from_date . ' 00:00:00');
                 } elseif ($to_date) {
                     $report->where('user_reports.created_at', '<=', $to_date . ' 23:59:59');
                     $countQuery->where('user_reports.created_at', '<=', $to_date . ' 23:59:59');
                 }
                $report = $report->skip($paginationStart);
                $report = $report->take($this->limit);
                $reportRequest = $report->get();
                $reportCount = $countQuery->count();
                $totalPages = ceil($reportCount / $this->limit);
                $totalRecords = $reportCount;
                $start = ($this->limit * ($page - 1)) + 1;
                $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords
                ? ($this->limit * ($page - 1)) + $this->limit : $totalRecords;
                return view('pages.report-request', compact('reportRequest', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page','from_date', 'to_date'));
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function printPdf(Request $request)
    {
        try {
            $reportHistory = UserReport::leftJoin('astrologers as astr', 'astr.id', '=', 'user_reports.astrologerId')
                ->leftJoin('users as u', 'u.id', '=', 'user_reports.userId')
                ->leftJoin('report_types', 'report_types.id', '=', 'user_reports.reportType')
                ->leftJoin('report_plans', 'report_plans.id', '=', 'user_reports.reportType')
                ->select(
                    DB::raw("COALESCE(u.name, TRIM(CONCAT(COALESCE(user_reports.firstName,''), ' ', COALESCE(user_reports.lastName,''))), 'Customer') as userName"),
                    DB::raw("COALESCE(u.contactNo, user_reports.contactNo, '') as userContactNo"),
                    DB::raw("COALESCE(astr.name, 'System / Store Plan') as astrologerName"),
                    DB::raw("COALESCE(astr.contactNo, '-') as astrologerContactNo"),
                    'user_reports.*',
                    DB::raw("COALESCE(report_plans.title, report_types.title, user_reports.comments, 'Report Plan') as title")
                )
                ->orderBy('user_reports.id', 'DESC');
            $searchString = $request->searchString ? $request->searchString : null;
            if ($searchString) {
                $reportHistory = $reportHistory->where(function ($q) use ($searchString) {
                    $q->where('u.name', 'LIKE', '%' . $searchString . '%')
                        ->orWhere('u.contactNo', 'LIKE', '%' . $searchString . '%')
                        ->orWhere('astr.name', 'LIKE', '%' . $searchString . '%')
                        ->orWhere('astr.contactNo', 'LIKE', '%' . $searchString . '%');
                });
            }
            $reportHistory = $reportHistory->get();
            $data = [
                'title' => 'Report History Report',
                'date' => Carbon::now()->format('d-m-Y h:i'),
                'reportHistory' => $reportHistory,
            ];
            $pdf = PDF::loadView('pages.report-history', $data);
            return $pdf->download('reportHistory.pdf');

        } catch (\Exception$e) {
            return dd($e->getMessage());
        }
    }

    public function exportCSV(Request $request)
    {
        $this->path = env('API_URL');
        $reportHistory = UserReport::leftJoin('astrologers as astr', 'astr.id', '=', 'user_reports.astrologerId')
            ->leftJoin('users as u', 'u.id', '=', 'user_reports.userId')
            ->leftJoin('report_types', 'report_types.id', '=', 'user_reports.reportType')
            ->leftJoin('report_plans', 'report_plans.id', '=', 'user_reports.reportType')
            ->select('u.name as userName','u.contactNo as userContactNo', 'astr.name as astrologerName','astr.contactNo as astrologerContactNo', 'user_reports.*', DB::raw("COALESCE(report_plans.title, report_types.title, user_reports.comments, 'Report Plan') as title"))
            ->orderBy('user_reports.id', 'DESC');
        $searchString = $request->searchString ? $request->searchString : null;
        if ($searchString) {
            $reportHistory = $reportHistory->where(function ($q) use ($searchString) {
                $q->where('u.name', 'LIKE', '%' . $searchString . '%')
                    ->orWhere('u.contactNo', 'LIKE', '%' . $searchString . '%')
                    ->orWhere('astr.name', 'LIKE', '%' . $searchString . '%')
                    ->orWhere('astr.contactNo', 'LIKE', '%' . $searchString . '%');
            });
        }
        $reportHistory = $reportHistory->get();
        // $callHistory =

        $headers = array(
            "Content-type" => "text/csv",
        );
        $filename = public_path("reportHistory.csv");
        $handle = fopen($filename, 'w');
        fputcsv($handle, [
            "ID",
            "User",
            "Astrologer",
            "Report Type",
            "Report Date",
            "Report Charge",
        ]);
        for ($i = 0; $i < count($reportHistory); $i++) {
            fputcsv($handle, [
                $i + 1,
                $reportHistory[$i]->userName,
                $reportHistory[$i]->astrologerName,
                $reportHistory[$i]->title,
                date('d-m-Y h:i', strtotime($reportHistory[$i]->created_at)),
                number_format($reportHistory[$i]->reportRate,2),
            ]);
        }
        fclose($handle);
        return Response::download($filename, "reportHistory.csv", $headers);
    }

    public function deleteReportRequest(Request $request)
    {
        try {
            $id = $request->del_id ?? $request->id;
            if ($id) {
                $report = UserReport::find($id);
                if ($report) {
                    if (!empty($report->reportFile) && \App\Helpers\MediaStorage::has(public_path($report->reportFile))) {
                        \App\Helpers\MediaStorage::delete(public_path($report->reportFile));
                    }
                    $report->delete();
                }
                return redirect()->back()->with('success', 'Report request deleted successfully!');
            }
            return redirect()->back()->with('error', 'Report request ID not found.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
