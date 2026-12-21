<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ReportProduct;
use App\Models\ReportPurchase;
use App\Models\UserModel\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ReportProductApiController extends Controller
{
    // Get all report products for a specific report_type_id
    public function getReportProducts(Request $req)
    {
        try {
            $userId = null;
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if ($user) {
                $userId = $user->id;
            }

            $products = ReportProduct::where('is_active', 1)->get();

            $products->transform(function ($product) use ($userId) {
                $isPurchased = false;
                
                // If price is 0, consider it automatically purchased/available
                if ($product->price == 0) {
                    $isPurchased = true;
                } else if ($userId) {
                    $purchase = ReportPurchase::where('user_id', $userId)
                        ->where('report_product_id', $product->id)
                        ->where('payment_status', 'success')
                        ->first();
                    
                    if ($purchase) {
                        $isPurchased = true;
                    }
                }

                $rawPdfs = is_array($product->pdf_file_path) ? $product->pdf_file_path : (!empty($product->pdf_file_path) ? [$product->pdf_file_path] : []);
                $pdfCount = count($rawPdfs);
                $isMulti = $pdfCount > 1;
                $countBadge = $isMulti ? ($pdfCount . ' PDFs Bundle') : ($pdfCount . ' PDF');
                $countText = $isMulti ? ($pdfCount . ' PDFs Included') : '1 PDF Included';

                $partsOverview = [];
                $pdfList = [];
                foreach ($rawPdfs as $idx => $p) {
                    $partNum = $idx + 1;
                    $partTitle = $isMulti ? ($product->title . ' - Part ' . $partNum) : $product->title;
                    $downloadName = $isMulti ? ($product->title . ' - Part ' . $partNum . '.pdf') : ($product->title . '.pdf');
                    
                    $partsOverview[] = [
                        'id' => $partNum,
                        'part_number' => $partNum,
                        'title' => $partTitle,
                        'name' => $partTitle,
                    ];

                    $pdfList[] = [
                        'id' => $partNum,
                        'part_number' => $partNum,
                        'file_name' => basename($p),
                        'title' => $partTitle,
                        'name' => $partTitle,
                        'download_name' => $downloadName,
                        'url' => asset($p),
                    ];
                }

                $mainFileName = $isMulti ? ($product->title . ' - Part 1.pdf') : ($product->title . '.pdf');

                return [
                    'id' => $product->id,
                    'title' => $product->title,
                    'product_name' => $product->title,
                    'name' => $product->title,
                    'download_name' => $mainFileName,
                    'file_name' => $mainFileName,
                    'actual_pdf_name' => $mainFileName,
                    'suggested_filename' => $mainFileName,
                    'price' => $product->price,
                    'description' => $product->description,
                    'image' => empty($product->image) ? null : (preg_match('/^https?:\/\//', $product->image) ? $product->image : asset($product->image)),
                    'is_purchased' => $isPurchased,
                    'total_pdfs' => $pdfCount,
                    'total_files' => $pdfCount,
                    'pdf_count' => $pdfCount,
                    'file_count' => $pdfCount,
                    'totalPdfs' => $pdfCount,
                    'totalFiles' => $pdfCount,
                    'pdf_count_text' => $countText,
                    'badge_text' => $countBadge,
                    'is_bundle' => $isMulti,
                    'has_multiple_pdfs' => $isMulti,
                    'parts_list' => $partsOverview,
                    'pdf_urls' => $isPurchased ? $pdfList : [],
                    'files' => $isPurchased ? $pdfList : [],
                    'pdf_url' => ($isPurchased && !empty($rawPdfs)) ? asset($rawPdfs[0]) : null,
                ];
            });

            return response()->json([
                'recordList' => $products,
                'status' => 200,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Purchase a report product
    public function purchaseReport(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $userId = $user->id;

            $quantity = max(1, (int) ($req->quantity ?? 1));

            // If the app sends a pre-calculated total `amount` (e.g. price × qty),
            // use it directly. Otherwise fall back to price × quantity.
            // This supports both app versions: ones that send quantity and ones that send amount.
            $requestedAmount = !empty($req->amount) ? (float) $req->amount : null;

            $validator = Validator::make($req->all(), [
                'report_product_id' => 'required|integer',
                'quantity'          => 'nullable|integer|min:1',
                'amount'            => 'nullable|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $product = ReportProduct::where('id', $req->report_product_id)->where('is_active', 1)->first();

            if (!$product) {
                return response()->json([
                    'error' => true,
                    'message' => 'Report product not found or inactive',
                    'status' => 404,
                ], 404);
            }

            // Check if already purchased
            if ($product->price > 0) {
                $existingPurchase = ReportPurchase::where('user_id', $userId)
                    ->where('report_product_id', $product->id)
                    ->where('payment_status', 'success')
                    ->first();

                if ($existingPurchase) {
                    return response()->json([
                        'error' => true,
                        'message' => 'You have already purchased this report.',
                        'status' => 400,
                    ], 400);
                }

                $paymentMethod = $req->paymentMethod ?? 'wallet';

                if ($paymentMethod === 'razorpay' || !empty($req->razorpay_payment_id)) {
                    if (empty($req->razorpay_payment_id)) {
                        return response()->json([
                            'error' => true,
                            'message' => 'razorpay_payment_id is required for razorpay payment',
                            'status' => 400,
                        ], 400);
                    }

                    // Verify Razorpay Payment
                    $paymentModeFlag = DB::table('systemflag')->where('name', 'PaymentMode')->value('value');
                    
                    if (strtolower($paymentModeFlag) == 'sandbox' || strtolower($paymentModeFlag) == 'test') {
                        $razorpaykeyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                        $razorpaySecretkey = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
                    } else {
                        $razorpaykeyId = DB::table('systemflag')->where('name', 'razorpayLivekeyId')->value('value');
                        $razorpaySecretkey = DB::table('systemflag')->where('name', 'razorpayLiveSecretkey')->value('value');
                        
                        // Fallback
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
                    
                    if ($payment->status !== 'captured' && $payment->status !== 'authorized') {
                        return response()->json([
                            'error' => true,
                            'message' => 'Razorpay payment is not successful.',
                            'status' => 400,
                        ], 400);
                    }

                    $paidAmount = $payment->amount / 100;
                    // Resolve total price for Razorpay verification
                    $totalPrice = ($requestedAmount !== null && $requestedAmount >= $product->price)
                        ? $requestedAmount
                        : ($product->price * $quantity);
                    if ((float)$paidAmount < $totalPrice) {
                        return response()->json([
                            'error' => true,
                            'message' => 'Paid amount is less than the total report cost (price × quantity).',
                            'status' => 400,
                        ], 400);
                    }
                } else {
                    // Resolve total price: use requested amount if valid, else price × quantity
                    $totalPrice = ($requestedAmount !== null && $requestedAmount >= $product->price)
                        ? $requestedAmount
                        : ($product->price * $quantity);

                    // Deduct from split wallet (cashback first, then main) and record wallet_ledger
                    $debitRes = \App\Services\WalletBalanceService::debitCashbackFirst(
                        (int) $userId,
                        (float) $totalPrice,
                        'remedies_pdf',
                        (int) $product->id,
                        'Remedies PDF: ' . $product->title . ($quantity > 1 ? ' (Qty: ' . $quantity . ')' : '')
                    );
                    if (empty($debitRes['ok'])) {
                        return response()->json([
                            'error' => true,
                            'message' => 'Insufficient wallet balance.',
                            'status' => 400,
                        ], 400);
                    }
                }

                // Create transaction record
                $totalPrice = isset($totalPrice) ? $totalPrice : ($product->price * $quantity);
                DB::table('wallettransaction')->insert([
                    'userId'          => $userId,
                    'amount'          => $totalPrice,
                    'isCredit'        => false,
                    'orderId'         => $product->id,
                    'transactionType' => 'Remedies PDF: ' . $product->title . ($quantity > 1 ? ' (Qty: ' . $quantity . ')' : ''),
                    'created_at'      => Carbon::now(),
                    'updated_at'      => Carbon::now(),
                ]);
            }

            // Record purchase
            $totalPrice = isset($totalPrice) ? $totalPrice : ($product->price * $quantity);
            $purchase = ReportPurchase::create([
                'user_id'           => $userId,
                'report_product_id' => $product->id,
                'amount_paid'       => $totalPrice,
                'payment_status'    => 'success'
            ]);

            return response()->json([
                'message' => 'Report purchased successfully',
                'report_type' => 'Remedies Report',
                'report_category' => 'Remedies PDF',
                'notification_title' => 'Download Complete',
                'notification_body' => 'Click to open the ' . $product->title,
                'notification_subtitle' => 'Click to open the Remedies Report',
                'status' => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Download/Get the PDF URL
    public function downloadReport(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $userId = $user->id;

            $validator = Validator::make($req->all(), [
                'report_product_id' => 'required|integer'
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $product = ReportProduct::find($req->report_product_id);
            if (!$product) {
                return response()->json([
                    'error' => true,
                    'message' => 'Report product not found',
                    'status' => 404,
                ], 404);
            }

            $isPurchased = false;
            if ($product->price == 0) {
                $isPurchased = true;
            } else {
                $purchase = ReportPurchase::where('user_id', $userId)
                    ->where('report_product_id', $product->id)
                    ->where('payment_status', 'success')
                    ->first();
                if ($purchase) {
                    $isPurchased = true;
                }
            }

            if (!$isPurchased) {
                return response()->json([
                    'error' => true,
                    'message' => 'You must purchase this report to download it.',
                    'status' => 403,
                ], 403);
            }

            $rawPdfs = is_array($product->pdf_file_path) ? $product->pdf_file_path : (!empty($product->pdf_file_path) ? [$product->pdf_file_path] : []);

            if (empty($rawPdfs)) {
                return response()->json([
                    'error' => true,
                    'message' => 'PDF file not available.',
                    'status' => 404,
                ], 404);
            }

            $pdfUrl = asset($rawPdfs[0]);
            $isMulti = count($rawPdfs) > 1;
            $pdfUrls = [];
            foreach ($rawPdfs as $idx => $p) {
                $partNum = $idx + 1;
                $partTitle = $isMulti ? ($product->title . ' - Part ' . $partNum) : $product->title;
                $downloadName = $isMulti ? ($product->title . ' - Part ' . $partNum . '.pdf') : ($product->title . '.pdf');
                $pdfUrls[] = [
                    'id' => $partNum,
                    'part_number' => $partNum,
                    'file_name' => basename($p),
                    'title' => $partTitle,
                    'name' => $partTitle,
                    'download_name' => $downloadName,
                    'url' => asset($p),
                ];
            }

            $mainFileName = $isMulti ? ($product->title . ' - Part 1.pdf') : ($product->title . '.pdf');

            $pdfCount = count($pdfUrls);
            $countBadge = $isMulti ? ($pdfCount . ' PDFs Bundle') : ($pdfCount . ' PDF');
            $countText = $isMulti ? ($pdfCount . ' PDFs Included') : '1 PDF Included';

            return response()->json([
                'title' => $product->title,
                'product_name' => $product->title,
                'name' => $product->title,
                'download_name' => $mainFileName,
                'file_name' => $mainFileName,
                'pdf_name' => $product->title,
                'actual_pdf_name' => $mainFileName,
                'suggested_filename' => $mainFileName,
                'storage_file_name' => basename($rawPdfs[0]),
                'pdf_url' => $pdfUrl,
                'pdf_urls' => $pdfUrls,
                'files' => $pdfUrls,
                'total_files' => $pdfCount,
                'total_pdfs' => $pdfCount,
                'pdf_count' => $pdfCount,
                'file_count' => $pdfCount,
                'totalPdfs' => $pdfCount,
                'totalFiles' => $pdfCount,
                'pdf_count_text' => $countText,
                'badge_text' => $countBadge,
                'is_bundle' => $isMulti,
                'has_multiple_pdfs' => $isMulti,
                'report_type' => 'Remedies Report',
                'report_category' => 'Remedies PDF',
                'notification_title' => 'Download Complete',
                'notification_body' => 'Click to open the ' . $product->title,
                'notification_subtitle' => 'Click to open the Remedies Report',
                'status' => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
}
