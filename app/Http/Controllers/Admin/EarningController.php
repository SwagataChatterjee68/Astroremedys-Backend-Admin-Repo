<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EarningsReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AstrologerModel\WithdrawRequest;
use App\Models\UserModel\UserWallet;
use Illuminate\Support\Facades\DB;
use PDF;
use Response;
use Carbon\Carbon;
use Exception;

define('LOGINPATH', '/admin/login');

class EarningController extends Controller
{
    public $path;
    public $limit = 15;
    public $paginationStart;
    public function getEarning(Request $request)
    {

        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                $searchString = $request->searchString ?? null;
                $from_date = $request->from_date ?? null;
                $to_date = $request->to_date ?? null;

                $query = EarningsReportService::astrologerOrders($request->id)
                    ->when($searchString, fn ($q) => $q->where('users.name', 'LIKE', '%' . $searchString . '%'))
                    ->when($request->orderType, fn ($q) => $q->where('o.orderType', $request->orderType))
                    ->when($from_date, fn ($q) => $q->where('o.created_at', '>=', $from_date . ' 00:00:00'))
                    ->when($to_date, fn ($q) => $q->where('o.created_at', '<=', $to_date . ' 23:59:59'));

                $totalRecords = $query->count();
                $astrologerEarning = $query->skip($paginationStart)->take($this->limit)->get();
                foreach ($astrologerEarning as $earning) {
                    $earning->charge = $earning->totalMin > 0 ? $earning->totalPayable / $earning->totalMin : 0;
                }
                $totalPages = ceil($totalRecords / $this->limit);
                $astrologerId = $request->id;
                 // Get currency symbol
                 $currency = DB::table('systemflag')->where('name', 'currencySymbol')->select('value')->first();
                $start = ($this->limit * ($page - 1)) + 1;
                $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords ? ($this->limit * ($page - 1)) + $this->limit : $totalRecords;
                return view('pages.earning', compact('astrologerEarning', 'astrologerId', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page', 'currency', 'from_date', 'to_date'));
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function printPdf(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $astrologerEarning = EarningsReportService::astrologerOrders($req->id)->get();
                foreach ($astrologerEarning as $earning) {
                    $earning->charge = $earning->totalMin > 0 ? $earning->totalPayable / $earning->totalMin : 0;
                }
                $data = [
                    'title' => 'Earning Report',
                    'date' => Carbon::now()->format('d-m-Y h:i'),
                    'astrologerEarning' => $astrologerEarning,
                    'astrologerName' => DB::table('astrologers')->where('id', $req->id)->value('name'),
                ];
                $pdf = PDF::loadView('pages.astrologer-earning-report', $data);
                return $pdf->download('astrologerEarning.pdf');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception$e) {
            return dd($e->getMessage());
        }
    }

    public function exportAstrologerEarningCSV(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $astrologerEarning = EarningsReportService::astrologerOrders($request->id)->get();
                foreach ($astrologerEarning as $earning) {
                    $earning->charge = $earning->totalMin > 0 ? $earning->totalPayable / $earning->totalMin : 0;
                }
                $headers = array(
                    "Content-type" => "text/csv",
                );
                $filename = storage_path("app/export_" . uniqid() . "_astrologerEarning.csv");
                $handle = fopen($filename, 'w');
                fputcsv($handle, [
                    "ID",
                    "User",
                    "OrderType",
                    "OrderAmount",
                    "TotalMin",
                    "Charge",
                    "OrderDate",
                ]);

                for ($i = 0; $i < count($astrologerEarning); $i++) {
                    fputcsv($handle, [
                        $i + 1,
                        $astrologerEarning[$i]->userName,
                        $astrologerEarning[$i]->orderType,
                        number_format($astrologerEarning[$i]->totalPayable,2),
                        $astrologerEarning[$i]->totalMin,
                        number_format($astrologerEarning[$i]->charge,2),
                        date('d-m-Y h:i', strtotime($astrologerEarning[$i]->created_at)),
                    ]);
                }
                fclose($handle);
                return Response::download($filename, "astrologerEarning.csv", $headers)->deleteFileAfterSend(true);
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception$e) {
            return dd($e->getMessage());
        }
    }


    // Admin Earning

    public function adminEarnings(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ?? 1;
                $paginationStart = ($page - 1) * $this->limit;

                $searchString = $request->searchString ?? null;
                $from_date = $request->from_date ?? null;
                $to_date = $request->to_date ?? null;
                $orderTypes = EarningsReportService::TYPES;

                $query = EarningsReportService::adminRows($request);
                $totalRecords = $query->count();
                $earnings = EarningsReportService::withLabels($query->skip($paginationStart)->take($this->limit)->get());

                $totalPages = ceil($totalRecords / $this->limit);
                $start = ($this->limit * ($page - 1)) + 1;
                $end = min(($this->limit * $page), $totalRecords);

                // Get currency symbol
                $currency = DB::table('systemflag')->where('name', 'currencySymbol')->select('value')->first();

                return view('pages.admin-earnings', compact('earnings', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page', 'currency', 'from_date', 'to_date', 'orderTypes'));
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }


    public function printAdminEarnings(Request $request)
    {
        try {
            $earnings = EarningsReportService::withLabels(EarningsReportService::adminRows($request)->get());

            // Get currency symbol
            $currency = DB::table('systemflag')->where('name', 'currencySymbol')->select('value')->first();
            $data = [
                'title' => 'AdminEarnings',
                'date' => Carbon::now()->format('d-m-Y h:i a'),
                'earnings' => $earnings,
                'currency'=>$currency
            ];
            $pdf = PDF::loadView('pages.admin-earningsPdf', $data);
           return $pdf->download('CustomerList.pdf');

        } catch (\Exception$e) {
            return dd($e->getMessage());
        }
    }



      public function exportAdminEarningCSV(Request $request)
    {
        $earnings = EarningsReportService::withLabels(EarningsReportService::adminRows($request)->get());

        $headers = array(
            "Content-type" => "text/csv",
        );
        $filename = storage_path("app/export_" . uniqid() . "_CustomerList.csv");
        $handle = fopen($filename, 'w');
        fputcsv($handle, [
            "SN",
            "User Name",
            "Expert Name",
             "Order Type",
            "Duration",
            "Total Amount",
            "Expert Earning",
            "Admin Earning",
            "Date",
        ]);
        foreach ($earnings as $i => $earning) {
            fputcsv($handle, [
                $i + 1,
                $earning->userName,
                $earning->astrologerName,
                $earning->typeLabel,
                $earning->minutes,
                $earning->total,
                $earning->astrologer_earning,
                $earning->admin_earning,
                $earning->date,
            ]);
        }
        fclose($handle);
        return Response::download($filename, "customerList.csv", $headers)->deleteFileAfterSend(true);
    }

    // partner earning
    public function astrologerEarning(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ?? 1;
                $paginationStart = ($page - 1) * $this->limit;

                $astrologers = DB::table('astrologers')->where('isDelete', 0)->whereNull('deleted_at')->get();

                $all = EarningsReportService::perAstrologer($request->integer('astrologerId') ?: null);
                $totalRecords = $all->count();
                $totalPages = ceil($totalRecords / $this->limit);
                $start = $totalRecords ? $paginationStart + 1 : 0;
                $end = min($this->limit * $page, $totalRecords);

                $partnerWiseEarning = $all->slice($paginationStart, $this->limit)->values();
                foreach ($partnerWiseEarning as $earning) {
                    $earning->totalWithdrawal = WithdrawRequest::where('astrologerId', $earning->astrologerId)->sum('withdrawAmount');
                    $earning->totalbalance = UserWallet::where('userId', $earning->userId)->value('amount');
                }

                return view('pages.astrologer-earning', compact('partnerWiseEarning', 'astrologers', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return back()->with('error',$e->getMessage());
        }
    }


}
