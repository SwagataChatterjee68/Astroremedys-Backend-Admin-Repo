<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\User;
use App\Models\UserModel\UserReport;
use App\Services\FCMService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\OneSignalService;

class UserReportController extends Controller
{
    //Add a report
    public function addReport(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = $user->id;
            }

            $data = $req->only(
                'userId',
                'firstName',
                'lastName',
                'contactNo',
                'gender',
                'birthDate',
                'birthTime',
                'birthPlace',
                'occupation',
                'maritalStatus',
                'answerLanguage',
                'comments',
                'reportFile',
            );

            //Validate the data
            $validator = Validator::make($data, [
                'userId' => 'required',
                'firstName' => 'required',
                'contactNo' => 'required',
                'gender' => 'required',
                'birthDate' => 'required',
                'birthTime' => 'required',
                'birthPlace' => 'required',
                'comments' => 'required',
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $user_country = User::where('id', $id)->where('countryCode', '+91')->first();
            $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->value('value') ?? 1;

            $astrologer = $req->filled('astrologerId')
                ? Astrologer::where('id', '=', $req->astrologerId)->first()
                : null;

            // The Kundli / Match Making reports sold in the app are report plans, priced in INR by the admin.
            $plan = !$astrologer && !empty($req->reportType)
                ? \App\Models\ReportPlan::where('id', $req->reportType)->where('isActive', 1)->where('isDelete', 0)->first()
                : null;

            $reportRate = 0.0;
            if ($plan) {
                $reportRate = (float) $plan->price;
            } elseif ($astrologer) {
                $reportRate = (float) ($astrologer->reportRate ?? 0);
            } else {
                // No astrologer assigned: resolve authoritative rate from server configuration/report_types only (never client-supplied)
                if (!empty($req->reportType) && \Illuminate\Support\Facades\Schema::hasTable('report_types') && \Illuminate\Support\Facades\Schema::hasColumn('report_types', 'reportRate')) {
                    $reportRate = (float) (DB::table('report_types')->where('id', $req->reportType)->value('reportRate') ?? 0);
                }
                if ($reportRate <= 0) {
                    $reportRate = (float) (DB::table('systemflag')->where('name', 'ReportRate')->value('value')
                        ?? DB::table('systemflag')->where('name', 'defaultReportRate')->value('value')
                        ?? 0);
                }
                if ($reportRate <= 0) {
                    return response()->json([
                        'error' => true,
                        'message' => 'A valid astrologer or server-configured report rate is required.',
                        'status' => 400,
                    ], 400);
                }
            }

            $finalReportRate = ($user_country || $plan) ? $reportRate : convertusdtoinr($reportRate);

            // Handle quantity (default 1); never allow client-supplied amount/rate to override server pricing
            $quantity = max(1, (int) ($req->quantity ?? 1));
            $totalCharge = round($finalReportRate * $quantity, 2);

            //Create a user report
            $userReport = UserReport::create([
                'userId' => $id,
                'firstName' => $req->firstName,
                'lastName' => $req->lastName ?? '',
                'contactNo' => $req->contactNo,
                'whatsapp_no' => $req->whatsapp_no ?? null,
                'email' => $req->email ?? ($user->email ?? null),
                'gender' => $req->gender,
                'birthDate' => $req->birthDate,
                'birthTime' => $req->birthTime,
                'birthPlace' => $req->birthPlace,
                'pincode' => $req->pincode ?? null,
                'city' => $req->city ?? null,
                'state' => $req->state ?? null,
                'country' => $req->country ?? 'India',
                'occupation' => $req->occupation ?? 'N/A',
                'maritalStatus' => $req->maritalStatus ?? 'Single',
                'answerLanguage' => $req->answerLanguage ?? 'English',
                'partnerName' => $req->partnerName ?? null,
                'partnerBirthDate' => $req->partnerBirthDate ?? null,
                'partnerBirthTime' => $req->partnerBirthTime ?? null,
                'partnerBirthPlace' => $req->partnerBirthPlace ?? null,
                'comments' => $req->comments,
                'reportFile' => $plan?->pdf_file ?: null,
                'createdBy' => $id,
                'modifiedBy' => $id,
                'reportType' => $req->reportType,
                'astrologerId' => $req->astrologerId,
                'countryCode' => $req->countryCode ?? ($user->countryCode ?? '+91'),
                'reportRate' => $finalReportRate,
                'inr_usd_conversion_rate' => $inr_usd_conv_rate,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            // Without a valid payment there must be no report request.
            $reject = function (string $message) use ($userReport) {
                $userReport->delete();

                return response()->json(['error' => true, 'message' => $message, 'status' => 400], 400);
            };

            if ($totalCharge > 0) {
                // Payment Method Handling (Default to 'wallet')
                $paymentMethod = $req->paymentMethod ?? 'wallet';

                if ($paymentMethod === 'razorpay') {
                    // Verify Razorpay Payment
                    if (empty($req->razorpay_payment_id)) {
                        return $reject('razorpay_payment_id is required when using razorpay payment method');
                    }

                    // One payment buys one order.
                    $razorpayPaymentId = (string) $req->razorpay_payment_id;
                    if (DB::table('payment')->where('paymentReference', $razorpayPaymentId)->exists()) {
                        return $reject('This payment was already used for a report.');
                    }

                    try {
                        $paymentModeFlag = DB::table('systemflag')->where('name', 'PaymentMode')->value('value');
                        if (strtolower($paymentModeFlag) == 'sandbox' || strtolower($paymentModeFlag) == 'test') {
                            $razorpaykeyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                            $razorpaySecretkey = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
                        } else {
                            $razorpaykeyId = DB::table('systemflag')->where('name', 'razorpayLivekeyId')->value('value');
                            $razorpaySecretkey = DB::table('systemflag')->where('name', 'razorpayLiveSecretkey')->value('value');
                            
                            // Fallback to test keys if live keys are empty
                            if (!$razorpaykeyId || !$razorpaySecretkey) {
                                $razorpaykeyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                                $razorpaySecretkey = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
                            }
                        }

                        if (!$razorpaykeyId || !$razorpaySecretkey) {
                            throw new \Exception('Razorpay keys not configured.');
                        }

                        $api = new \Razorpay\Api\Api($razorpaykeyId, $razorpaySecretkey);
                        $payment = $api->payment->fetch($req->razorpay_payment_id);
                        
                        // Check if payment is successful/captured
                        if ($payment->status !== 'captured' && $payment->status !== 'authorized') {
                             return $reject('Razorpay payment is not successful.');
                        }
                        
                        // Check amount (Razorpay uses paise, so divide by 100)
                        $paidAmount = $payment->amount / 100;
                        if (round((float) $paidAmount, 2) < $totalCharge) {
                             return $reject('Paid amount is less than the report rate.');
                        }

                        DB::table('payment')->insert([
                            'paymentMode' => 'RazorPay',
                            'payment_for' => 'report',
                            'paymentReference' => $razorpayPaymentId,
                            'inr_usd_conversion_rate' => $inr_usd_conv_rate,
                            'amount' => $paidAmount,
                            'userId' => $id,
                            'paymentStatus' => 'success',
                            'cashback_amount' => 0,
                            'payment_order_info' => json_encode(['user_report_id' => $userReport->id, 'title' => $req->comments]),
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                            'createdBy' => $id,
                            'modifiedBy' => $id,
                        ]);

                    } catch (\Exception $e) {
                         return $reject('Razorpay verification failed: ' . $e->getMessage());
                    }

                } else {
                    // Wallet Payment (cashback-first via WalletBalanceService for authenticated user $id)
                    $debitRes = \App\Services\WalletBalanceService::debitCashbackFirst(
                        (int) $id,
                        (float) $totalCharge,
                        'report',
                        (int) $userReport->id,
                        'Report request #' . $userReport->id,
                        'report:' . $userReport->id
                    );
                    if (empty($debitRes['ok'])) {
                        return $reject('Insufficient wallet balance.');
                    }
                }

                // Log Wallet Transaction (Regardless of payment method, log the transaction for record)
                $transaction = array(
                    'userId'                  => $id,
                    'amount'                  => $totalCharge,
                    'isCredit'                => false,
                    "transactionType"         => 'Report' . ($quantity > 1 ? ' (Qty: ' . $quantity . ')' : ''),
                    "orderId"                 => null,
                    "astrologerId"            => $req->astrologerId ?? null,
                    'created_at'              => Carbon::now(),
                    'updated_at'              => Carbon::now(),
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate,
                );
                DB::table('wallettransaction')->insert($transaction);

                // Insert order_request
                $orderRequest = array(
                    'userId'                  => $id,
                    'astrologerId'            => $req->astrologerId ?? null,
                    'orderType'               => 'report',
                    'totalPayable'            => $totalCharge,
                    'orderStatus'             => 'Complete',
                    'totalMin'                => null,
                    'callId'                  => null,
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate,
                    'created_at'              => Carbon::now(),
                    'updated_at'              => Carbon::now(),
                );
                DB::table('order_request')->insert($orderRequest);
                $orderId = DB::getPdo()->lastInsertId();

                if (!empty($req->astrologerId)) {
                    $commission = DB::table('commissions')
                        ->where('commissionTypeId', '=', '3')
                        ->where('astrologerId', '=', $req->astrologerId)
                        ->first();
                    if ($commission) {
                        $adminCommission = ($commission->commission * $totalCharge) / 100;
                    } else {
                        $syscommission = DB::table('systemflag')->where('name', 'ReportCommission')->value('value') ?? 10;
                        $adminCommission = ($syscommission * $totalCharge) / 100;
                    }
                    $astrologerCommission = $totalCharge - $adminCommission;

                    $astrologerUser = DB::table('astrologers')->where('id', $req->astrologerId)->first();
                    if ($astrologerUser && !empty($astrologerUser->userId)) {
                        $astroUserId = $astrologerUser->userId;
                        $astrologerWallet = DB::table('user_wallets')->where('userId', '=', $astroUserId)->first();
                        if ($astrologerWallet) {
                            DB::table('user_wallets')->where('userId', $astroUserId)->update([
                                'amount' => (float)$astrologerWallet->amount + $astrologerCommission,
                            ]);
                        } else {
                            DB::table('user_wallets')->insert([
                                'userId' => $astroUserId,
                                'amount' => $astrologerCommission,
                                'createdBy' => $id,
                                'modifiedBy' => $id,
                            ]);
                        }

                        $astrologerTransaction = array(
                            'userId' => $astroUserId,
                            'amount' => $astrologerCommission,
                            'isCredit' => true,
                            "transactionType" => 'Report',
                            "orderId" => $orderId,
                            "astrologerId" => $req->astrologerId,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                            'inr_usd_conversion_rate' => $inr_usd_conv_rate,
                        );
                        DB::table('wallettransaction')->insert($astrologerTransaction);
                    }

                    if (isset($adminCommission) && $adminCommission > 0 && !empty($astroUserId)) {
                        $adminGetCommission = array(
                            'commissionTypeId' => 3,
                            "amount" => $adminCommission,
                            "commissionId" => $commission ? $commission->id : null,
                            "orderId" => $orderId,
                            "createdBy" => $astroUserId,
                            "modifiedBy" => $astroUserId,
                            'inr_usd_conversion_rate' => $inr_usd_conv_rate,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        );
                        DB::table('admin_get_commissions')->insert($adminGetCommission);
                    }

                    $userDeviceDetail = DB::table('user_device_details')
                        ->join('astrologers', 'astrologers.userId', '=', 'user_device_details.userId')
                        ->where('astrologers.id', '=', $req->astrologerId)
                        ->select('user_device_details.*', 'astrologers.userId as astrologerUserId', 'astrologers.name')
                        ->get();

                    $customerName = $user->name ?? ($req->firstName ?? 'Customer');

                    if ($userDeviceDetail && count($userDeviceDetail) > 0) {
                        try {
                            $oneSignalService = new OneSignalService();
                            $userPlayerIds = $userDeviceDetail->pluck('subscription_id')->merge($userDeviceDetail->pluck('subscription_id_web'))->filter()->values()->toArray();
                            if (!empty($userPlayerIds)) {
                                $notification = [
                                    'title' => 'Hey ' . $userDeviceDetail[0]->name . ', you received a report request from ' . $customerName,
                                    'body' => [
                                        "notificationType" => 9,
                                        'call_duration' => 100,
                                        'description' => 'Hey ' . $userDeviceDetail[0]->name . ', you received a report request from ' . $customerName,
                                    ],
                                ];
                                $oneSignalService->sendNotification($userPlayerIds, $notification);
                            }
                        } catch (\Exception $ex) {}

                        DB::table('user_notifications')->insert([
                            'userId' => $userDeviceDetail[0]->astrologerUserId,
                            'title' => 'Hey ' . $userDeviceDetail[0]->name . ', you received a report request from ' . $customerName,
                            'description' => 'Hey ' . $userDeviceDetail[0]->name . ', you received a report request from ' . $customerName,
                            'notificationId' => null,
                            'createdBy' => $userDeviceDetail[0]->astrologerUserId,
                            'modifiedBy' => $userDeviceDetail[0]->astrologerUserId,
                            'notification_type' => 9,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        ]);
                    }
                } else {
                    $adminGetCommission = array(
                        'commissionTypeId'        => 3,
                        "amount"                  => $totalCharge,
                        "commissionId"            => null,
                        "orderId"                 => $orderId,
                        "createdBy"               => $req->userId,
                        "modifiedBy"              => $req->userId,
                        'inr_usd_conversion_rate' => $inr_usd_conv_rate,
                        'created_at'              => Carbon::now(),
                        'updated_at'              => Carbon::now(),
                    );
                    DB::table('admin_get_commissions')->insert($adminGetCommission);
                }
            }

            return response()->json([
                'message' => 'User report add sucessfully',
                'recordList' => $userReport,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Get user's own report requests (for users to see their reports)
    // public function getUserReports(Request $req)
    // {
    //     try {
    //         // Get authenticated user
    //         if (!Auth::guard('api')->user()) {
    //             return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
    //         }
    //         $userId = Auth::guard('api')->user()->id;

    //         $data = $req->only(
    //             'searchByName',
    //             'searchByBirthDate',
    //             'reportTypeId',
    //             'status',
    //             'startIndex',
    //             'fetchRecord'
    //         );
    //         $validator = Validator::make($data, [
    //             'searchByName' => 'nullable|string|max:255',
    //             'searchByBirthDate' => 'nullable|date_format:Y-m-d',
    //             'reportTypeId' => 'nullable|integer',
    //             'status' => 'nullable|in:pending,completed,all',
    //             'startIndex' => 'nullable|integer|min:0',
    //             'fetchRecord' => 'nullable|integer|min:1|max:100',
    //         ]);

    //         //Send failed response if request is not valid
    //         if ($validator->fails()) {
    //             return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
    //         }

    //         // Set default pagination values
    //         $startIndex = $req->startIndex ?? 0;
    //         $fetchRecord = $req->fetchRecord ?? 20;
    //         $status = $req->status ?? 'pending';

    //         // Build base query - Filter by userId (user's own reports)
    //         $query = UserReport::join('users', 'users.id', '=', 'user_reports.userId')
    //             ->join('report_types', 'report_types.id', '=', 'user_reports.reportType')
    //             ->join('astrologers', 'astrologers.id', '=', 'user_reports.astrologerId')
    //             ->where('user_reports.userId', '=', $userId);

    //         // Apply status filter
    //         if ($status === 'pending') {
    //             $query->whereNull('user_reports.reportFile');
    //         } elseif ($status === 'completed') {
    //             $query->whereNotNull('user_reports.reportFile');
    //         }
    //         // if status is 'all', no status filter applied

    //         // Apply search by astrologer name
    //         if ($req->filled('searchByName')) {
    //             $query->where('astrologers.name', 'LIKE', '%' . $req->searchByName . '%');
    //         }

    //         // Apply search by birth date
    //         if ($req->filled('searchByBirthDate')) {
    //             $query->where('user_reports.birthDate', '=', $req->searchByBirthDate);
    //         }

    //         // Apply report type filter
    //         if ($req->filled('reportTypeId')) {
    //             $query->where('user_reports.reportType', '=', $req->reportTypeId);
    //         }

    //         // Get total count before pagination
    //         $totalRecords = $query->count();

    //         // Apply pagination
    //         $userReport = $query->select(
    //             'user_reports.*',
    //             'astrologers.name as astrologerName',
    //             'astrologers.profile as astrologerProfile',
    //             'astrologers.profileImage as astrologerImage',
    //             'report_types.reportImage',
    //             'report_types.title as reportType'
    //         )
    //             ->orderBy('user_reports.id', 'DESC')
    //             ->skip($startIndex)
    //             ->take($fetchRecord)
    //             ->get();

    //         return response()->json([
    //             'recordList' => $userReport,
    //             'totalRecords' => $totalRecords,
    //             'startIndex' => $startIndex,
    //             'fetchRecord' => $fetchRecord,
    //             'totalPages' => ceil($totalRecords / $fetchRecord),
    //             'currentPage' => floor($startIndex / $fetchRecord) + 1,
    //             'status' => 200,
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'error' => false,
    //             'message' => $e->getMessage(),
    //             'status' => 500,
    //         ], 500);
    //     }
    // }

    public function getUserReports(Request $req)
{
    try {
        // 1. Authentication Check
        if (!Auth::guard('api')->user()) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
        }
        $userId = Auth::guard('api')->user()->id;

        // 2. Validation
        $data = $req->only(
            'astrologerId', // Added this
            'searchByName',
            'searchByBirthDate',
            'reportTypeId',
            'status',
            'startIndex',
            'fetchRecord'
        );

        $validator = Validator::make($data, [
            'astrologerId' => 'nullable|integer', // Added validation
            'searchByName' => 'nullable|string|max:255',
            'searchByBirthDate' => 'nullable|date_format:Y-m-d',
            'reportTypeId' => 'nullable|integer',
            'status' => 'nullable|in:pending,completed,all',
            'startIndex' => 'nullable|integer|min:0',
            'fetchRecord' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
        }

        // 3. Pagination & Filter Defaults
        $startIndex = $req->startIndex ?? 0;
        $fetchRecord = $req->fetchRecord ?? 20;
        $status = $req->status ?? 'pending';

        // 4. Build Base Query
        $query = UserReport::join('users', 'users.id', '=', 'user_reports.userId')
            ->leftJoin('report_types', 'report_types.id', '=', 'user_reports.reportType')
            ->leftJoin('report_plans', 'report_plans.id', '=', 'user_reports.reportType')
            ->leftJoin('astrologers', 'astrologers.id', '=', 'user_reports.astrologerId')
            ->where('user_reports.userId', '=', $userId);

        // --- Filter by Astrologer ID if provided ---
        if ($req->filled('astrologerId')) {
            $query->where('user_reports.astrologerId', '=', $req->astrologerId);
        }

        // 5. Apply Status Filters
        if ($status === 'pending') {
            $query->whereNull('user_reports.reportFile');
        } elseif ($status === 'completed') {
            $query->whereNotNull('user_reports.reportFile');
        }

        // 6. Apply Search Filters
        if ($req->filled('searchByName')) {
            $query->where('astrologers.name', 'LIKE', '%' . $req->searchByName . '%');
        }

        if ($req->filled('searchByBirthDate')) {
            $query->where('user_reports.birthDate', '=', $req->searchByBirthDate);
        }

        if ($req->filled('reportTypeId')) {
            $query->where('user_reports.reportType', '=', $req->reportTypeId);
        }

        // 7. Get Total and Fetch Data
        $totalRecords = $query->count();

        $userReport = $query->select(
            'user_reports.*',
            DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name, 'Astrologer') as astrologerName"),
            'astrologers.profileImage as astrologerImage',
            'report_types.reportImage',
            DB::raw("COALESCE(report_plans.title, report_types.title, user_reports.comments, 'Kundli Report') as title"),
            DB::raw("COALESCE(report_plans.title, report_types.title, user_reports.comments, 'Kundli Report') as reportType")
        )
            ->orderBy('user_reports.id', 'DESC')
            ->skip($startIndex)
            ->take($fetchRecord)
            ->get();

        $userReport->transform(function ($item) {
            $exactName = $item->title;
            if (preg_match('/^Report:\s*([^|]+)/i', $exactName, $matches)) {
                $exactName = trim($matches[1]);
            }

            $isMatchMaking = (
                $item->reportType == 8 ||
                $item->reportType == 23 ||
                $item->reportType == 24 ||
                $item->reportType == 27 ||
                $item->reportType == 28 ||
                stripos($exactName, 'Match Making') !== false ||
                stripos($exactName, 'Kundli Matching') !== false ||
                stripos($exactName, 'Compatibility') !== false ||
                stripos($item->comments ?? '', 'Match Making') !== false ||
                stripos($item->comments ?? '', 'Kundli Matching') !== false
            );

            $reportCategory = $isMatchMaking ? 'Match Making Report' : 'Kundli PDF';
            $reportTypeCategory = $isMatchMaking ? 'Match Making Report' : 'Kundli PDF';
            $reportKind = $isMatchMaking ? 'matchmaking' : 'kundli';
            $pendingName = $isMatchMaking ? 'Match Making Report (Pending)' : 'Kundli Report (Pending)';

            $hasFile = !empty($item->reportFile);
            $pdfUrl = $hasFile ? (Str::startsWith($item->reportFile, ['http://', 'https://']) ? $item->reportFile : asset($item->reportFile)) : null;
            $pdfName = $hasFile ? basename($item->reportFile) : $pendingName;

            $kRate = $item->reportRate ?: ($item->charge ?: 0);
            $kRateFloat = (float) $kRate;
            $kRateFormatted = (floor($kRateFloat) == $kRateFloat) ? (string) ((int) $kRateFloat) : (string) $kRateFloat;

            $item->exact_name = $exactName;
            $item->report_name = $exactName;
            $item->title = $exactName;
            $item->reportTypeName = $isMatchMaking ? $exactName : ('Kundli PDF - ' . $exactName);
            $item->report_type_category = $reportTypeCategory;
            $item->report_category = $reportCategory;
            $item->report_kind = $reportKind;
            $item->is_kundli_pdf = !$isMatchMaking;
            $item->is_matchmaking = $isMatchMaking;
            $item->is_remedies_pdf = false;
            $item->actual_pdf_name = $pdfName;
            $item->pdf_name = $pdfName;
            $item->pdf_url = $pdfUrl;
            $item->status = $hasFile ? 'Completed' : 'Pending';
            $item->isFileUpload = $hasFile;
            $item->reportRate = $kRateFormatted;
            $item->reportPrice = $kRateFormatted;
            $item->charge = $kRateFormatted;
            $item->price = $kRateFormatted;
            $item->amount = $kRateFormatted;
            return $item;
        });

        return response()->json([
            'recordList' => $userReport,
            'totalRecords' => $totalRecords,
            'startIndex' => $startIndex,
            'fetchRecord' => $fetchRecord,
            'totalPages' => ceil($totalRecords / $fetchRecord),
            'currentPage' => floor($startIndex / $fetchRecord) + 1,
            'status' => 200,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => false,
            'message' => $e->getMessage(),
            'status' => 500,
        ], 500);
    }
}

    //Get all report data with advanced filtering, search, and pagination (For Astrologers)
    public function getUserReportRequest(Request $req)
    {
        try {
            // if (!Auth::guard('api')->user()) {
            //     return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            // }
            $data = $req->only(
                'astrologerId',
                'searchByName',
                'searchByBirthDate',
                'reportTypeId',
                'status',
                'startIndex',
                'fetchRecord'
            );
            $validator = Validator::make($data, [
                'astrologerId' => 'required|integer',
                'searchByName' => 'nullable|string|max:255',
                'searchByBirthDate' => 'nullable|date_format:Y-m-d',
                'reportTypeId' => 'nullable|integer',
                'status' => 'nullable|in:pending,completed,all',
                'startIndex' => 'nullable|integer|min:0',
                'fetchRecord' => 'nullable|integer|min:1|max:100',
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            // Set default pagination values
            $startIndex = $req->startIndex ?? 0;
            $fetchRecord = $req->fetchRecord ?? 20;
            $status = $req->status ?? 'pending';

            // Build base query
            $query = UserReport::join('users', 'users.id', '=', 'user_reports.userId')
                ->join('report_types', 'report_types.id', '=', 'user_reports.reportType')
                ->where('user_reports.astrologerId', '=', $req->astrologerId);

            // Apply status filter
            if ($status === 'pending') {
                $query->whereNull('user_reports.reportFile');
            } elseif ($status === 'completed') {
                $query->whereNotNull('user_reports.reportFile');
            }
            // if status is 'all', no status filter applied

            // Apply search by user name (case-insensitive)
            if ($req->filled('searchByName')) {
                $query->where(function($q) use ($req) {
                    $q->where('user_reports.firstName', 'LIKE', '%' . $req->searchByName . '%')
                      ->orWhere('user_reports.lastName', 'LIKE', '%' . $req->searchByName . '%');
                });
            }

            // Apply search by birth date
            if ($req->filled('searchByBirthDate')) {
                $query->where('user_reports.birthDate', '=', $req->searchByBirthDate);
            }

            // Apply report type filter
            if ($req->filled('reportTypeId')) {
                $query->where('user_reports.reportType', '=', $req->reportTypeId);
            }

            // Get total count before pagination (for client-side pagination info)
            $totalRecords = $query->count();

            // Apply pagination
            $userReport = $query->select(
                'user_reports.*',
                'users.name as userName',
                'users.profile',
                'users.contactNo',
                'report_types.reportImage',
                'report_types.title as reportType'
            )
                ->orderBy('user_reports.id', 'DESC')
                ->skip($startIndex)
                ->take($fetchRecord)
                ->get();

            $response = [
                'recordList' => $userReport,
                'totalRecords' => $totalRecords,
                'startIndex' => $startIndex,
                'fetchRecord' => $fetchRecord,
                'totalPages' => ceil($totalRecords / $fetchRecord),
                'currentPage' => floor($startIndex / $fetchRecord) + 1,
                'status' => 200,
            ];
            return response()->json($response, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Update user report
    public function updateUserReport(Request $req, $id)
    {
        try {
            //Get a user id
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $req->validate = ([
                'userId',
                'firstName',
                'lastName',
                'contactNo',
                'gender',
                'birthDate',
                'birthTime',
                'birthPlace',
                'occupation',
                'maritalStatus',
                'answerLanguage',
                'partnerName',
                'partnerBirthDate',
                'partnerBirthTime',
                'partnerBirthPlace',
                'comments',
                'reportFile',
            ]);

            $userReport = UserReport::find($id);
            if ($userReport) {
                $userReport->userId = $req->userId;
                $userReport->firstName = $req->firstName;
                $userReport->lastName = $req->lastName;
                $userReport->contactNo = $req->contactNo;
                $userReport->gender = $req->gender;
                $userReport->birthDate = $req->birthDate;
                $userReport->birthTime = $req->birthTime;
                $userReport->birthPlace = $req->birthPlace;
                $userReport->occupation = $req->occupation;
                $userReport->maritalStatus = $req->maritalStatus;
                $userReport->answerLanguage = $req->answerLanguage;
                $userReport->partnerName = $req->partnerName;
                $userReport->partnerBirthDate = $req->partnerBirthDate;
                $userReport->partnerBirthTime = $req->partnerBirthTime;
                $userReport->partnerBirthPlace = $req->partnerBirthPlace;
                $userReport->comments = $req->comments;
                $userReport->update();

                


                return response()->json([
                    'message' => 'User report update sucessfully',
                    'recordList' => $userReport,
                    'status' => 200,
                ], 200);
            } else {
                return response()->json([
                    'message' => 'User report is not found',
                    'status' => 404,
                ], 404);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function addUserReportFile(Request $req)
    {
        try {
            $data = $req->only(
                'id',
                'reportFile'
            );
            //Validate the data
            $validator = Validator::make($data, [
                'id' => 'required',
                'reportFile' => 'required',
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }
            $reportRequest = UserReport::find($req->id);
            if ($reportRequest) {
                if ($req->reportFile) {
                    if (Str::contains($req->reportFile, 'storage')) {
                        $path = $req->reportFile;
                    } else {
                        $destinationpath = 'public/storage/reports/';
                        
                        $time = Carbon::now()->timestamp;
                        $imageName = 'report_' . $req->id;
                        $path = $destinationpath . $imageName . $time . '.pdf';
                        
                        // Delete old file if exists
                        if (\App\Helpers\MediaStorage::has($path)) {
                            \App\Helpers\MediaStorage::delete($path);
                        }
                        
                        // Decode and save the PDF
                        $pdfContent = base64_decode($req->reportFile, true);
                        if ($pdfContent === false) {
                            return response()->json([
                                'error' => 'Invalid base64 encoded PDF',
                                'status' => 400,
                            ], 400);
                        }
                        
                        // Verify PDF magic number (should start with %PDF)
                        $pdfHeader = substr($pdfContent, 0, 4);
                        if ($pdfHeader !== '%PDF') {
                            return response()->json([
                                'error' => 'Invalid PDF format. Expected file size is too small or file is corrupted. Please ensure you are sending a valid PDF file encoded in base64.',
                                'received_size' => strlen($pdfContent),
                                'status' => 400,
                            ], 400);
                        }
                        
                        $saved = \App\Helpers\MediaStorage::put($path, $pdfContent);
                        if (!$saved) {
                            return response()->json([
                                'error' => 'Failed to save PDF file',
                                'status' => 500,
                            ], 500);
                        }
                    }
                } else {
                    $path = null;
                }
                $reportRequest->reportFile = $path;
                $reportRequest->updated_at = Carbon::now()->timestamp;
                $reportRequest->update();

                $userDeviceDetail = DB::table('user_device_details')
                ->JOIN('users', 'users.id', '=', 'user_device_details.userId')
                ->WHERE('users.id', '=', $reportRequest->userId)
                ->SELECT('user_device_details.*')
                ->get();

                if ($userDeviceDetail && count($userDeviceDetail) > 0) {

                    // One signal FOr notification send
                $oneSignalService = new OneSignalService();
                //  $userPlayerIds = $userDeviceDetail->pluck('subscription_id')->all();
                $userPlayerIds = $userDeviceDetail->pluck('subscription_id')->merge($userDeviceDetail->pluck('subscription_id_web'))->values()->toArray();
                $notification = [
                    'title' => 'Received Report',
                    'body' => [
                        "notificationType" => 9,
                        'description' => 'Report has been received',
                    ],
                ];
                // Send the push notification using the OneSignalService
                $response = $oneSignalService->sendNotification($userPlayerIds, $notification);

                $notification = array(
                    'userId' => $reportRequest->userId,
                    'title' => 'Received Report',
                    'description' => 'Your Report has been received',
                    'notificationId' => null,
                    'createdBy' => $reportRequest->userId,
                    'modifiedBy' => $reportRequest->userId,
                    'notification_type' => 9,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                DB::table('user_notifications')->insert($notification);
                }

                return response()->json([
                    'message' => 'User report update sucessfully',
                    'recordList' => $reportRequest,
                    'status' => 200,
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }


    public function getUserReportRequestById(Request $req)
    {
        try {
            // if (!Auth::guard('api')->user()) {
            //     return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            // }
            $data = $req->only(
                'id'
            );
            $validator = Validator::make($data, [
                'id' => 'required',
            ]);
            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $userReport = UserReport::join('users', 'users.id', '=', 'user_reports.userId')
                ->join('report_types', 'report_types.id', '=', 'user_reports.reportType')
                ->where('user_reports.id', '=', $req->id)
                ->whereNull('reportFile')
                ->select('user_reports.*', 'users.name as userName', 'users.profile', 'users.contactNo', 'report_types.reportImage', 'report_types.title as reportType')
                ->orderBy('user_reports.id', 'DESC')
                ->get();
            return response()->json([
                'recordList' => $userReport,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function createRazorpayOrderForReport(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('createRazorpayOrderForReport hit:', $request->all());

        $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        try {
            $paymentModeFlag = DB::table('systemflag')->where('name', 'PaymentMode')->value('value');
            
            if (strtolower($paymentModeFlag) == 'sandbox' || strtolower($paymentModeFlag) == 'test') {
                $keyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                $keySecret = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
            } else {
                $keyId = DB::table('systemflag')->where('name', 'razorpayLivekeyId')->value('value');
                $keySecret = DB::table('systemflag')->where('name', 'razorpayLiveSecretkey')->value('value');
                
                // Fallback to test keys if live keys are empty
                if (!$keyId || !$keySecret) {
                    $keyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                    $keySecret = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
                }
            }

            if (!$keyId || !$keySecret) {
                return response()->json([
                    'status' => 500,
                    'message' => 'Razorpay credentials are not configured.'
                ], 500);
            }

            $amountInPaise = (int) round($request->amount * 100);

            $api = new \Razorpay\Api\Api($keyId, $keySecret);

            $order = $api->order->create([
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => 'report_' . time(),
            ]);

            return response()->json([
                'status' => 200,
                'message' => 'Razorpay order created successfully.',
                'order_id' => $order['id'],
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'key' => $keyId,
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Razorpay Order Error: ' . $e->getMessage());
            return response()->json([
                'status' => 500,
                'message' => 'Unable to create Razorpay order.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
