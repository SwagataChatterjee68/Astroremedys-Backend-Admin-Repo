<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAiReadingJob;
use App\Models\AdminModel\AiReadingBanner;
use App\Models\AdminModel\AiReadingContent;
use App\Models\AdminModel\SystemFlag;
use App\Models\UserModel\AiReadingOrder;
use App\Models\UserModel\UserWallet;
use App\Models\WalletTransaction;
use App\Services\WalletBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class AiReadingController extends Controller
{
    /**
     * Get module configuration, pricing, active flags, banners, and content setup
     */
    public function getConfig(Request $request)
    {
        try {
            $flags = SystemFlag::whereIn('name', [
                'palmReadingPrice',
                'faceReadingPrice',
                'isPalmReadingActive',
                'isFaceReadingActive',
                'palmReadingProfileImage',
                'faceReadingProfileImage',
                'palmReadingSubtitle',
                'faceReadingSubtitle',
            ])->pluck('value', 'name');

            $palmAmt = (float) ($flags['palmReadingPrice'] ?? 199);
            $faceAmt = (float) ($flags['faceReadingPrice'] ?? 299);
            $palmActive = ($flags['isPalmReadingActive'] ?? '1') == '1';
            $faceActive = ($flags['isFaceReadingActive'] ?? '1') == '1';
            $palmSubtitle = $flags['palmReadingSubtitle'] ?? 'Palmistry, Lines';
            $faceSubtitle = $flags['faceReadingSubtitle'] ?? 'Face Reading, Features';

            $formatImageUrl = function ($path) {
                if (empty($path)) return null;
                if (Str::startsWith($path, ['http://', 'https://'])) {
                    return $path;
                }
                $clean = ltrim($path, '/');
                $withPublic = Str::startsWith($clean, 'public/') ? $clean : 'public/' . $clean;
                return asset($withPublic);
            };

            $palmProfile = $flags['palmReadingProfileImage'] ?? null;
            $faceProfile = $flags['faceReadingProfileImage'] ?? null;
            $palmProfileUrl = $formatImageUrl($palmProfile);
            $faceProfileUrl = $formatImageUrl($faceProfile);

            $palmBanners = AiReadingBanner::where('banner_type', 'palm')
                ->where('is_active', true)
                ->orderBy('display_order', 'ASC')
                ->get();

            $faceBanners = AiReadingBanner::where('banner_type', 'face')
                ->where('is_active', true)
                ->orderBy('display_order', 'ASC')
                ->get();

            $formatBanner = function ($banner) {
                $raw = ltrim($banner->image, '/');
                $withPublic = Str::startsWith($raw, 'public/') ? $raw : 'public/' . $raw;
                $fullUrl = asset($withPublic);

                return [
                    'id'             => $banner->id,
                    'banner_type'    => $banner->banner_type,
                    'image'          => $withPublic,
                    'bannerImage'    => $withPublic,
                    'image_url'      => $fullUrl,
                    'full_image_url' => $fullUrl,
                    'title'          => $banner->title,
                    'display_order'  => (int) $banner->display_order,
                    'is_active'      => (bool) $banner->is_active,
                ];
            };

            $palmContent = AiReadingContent::where('type', 'palm')
                ->where('is_active', true)
                ->orderBy('display_order', 'ASC')
                ->get();

            $faceContent = AiReadingContent::where('type', 'face')
                ->where('is_active', true)
                ->orderBy('display_order', 'ASC')
                ->get();

            return response()->json([
                'status' => 200,
                'data' => [
                    'palm_reading' => [
                        'is_active'      => $palmActive,
                        'price'          => $palmAmt,
                        'subtitle'       => $palmSubtitle,
                        'tagline'        => $palmSubtitle,
                        'profile_image'  => $palmProfileUrl,
                        'profileImage'   => $palmProfileUrl,
                        'image'          => $palmProfileUrl,
                        'avatar'         => $palmProfileUrl,
                        'image_path'     => $palmProfileUrl,
                        'raw_profile'    => $palmProfile,
                        'banners'        => $palmBanners->map($formatBanner),
                        'content'        => $palmContent,
                    ],
                    'face_reading' => [
                        'is_active'      => $faceActive,
                        'price'          => $faceAmt,
                        'subtitle'       => $faceSubtitle,
                        'tagline'        => $faceSubtitle,
                        'profile_image'  => $faceProfileUrl,
                        'profileImage'   => $faceProfileUrl,
                        'image'          => $faceProfileUrl,
                        'avatar'         => $faceProfileUrl,
                        'image_path'     => $faceProfileUrl,
                        'raw_profile'    => $faceProfileImage ?? $faceProfile,
                        'banners'        => $faceBanners->map($formatBanner),
                        'content'        => $faceContent,
                    ],
                ]
            ], 200);
        } catch (Throwable $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Failed to fetch AI reading config: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create AI Reading Order and Upload Photos
     */
    public function createOrder(Request $request)
    {
        $user = Auth::guard('api')->user() ?: Auth::user() ?: $request->attributes->get('authenticated_user');
        if (!$user) {
            return response()->json(['status' => 401, 'message' => 'Unauthenticated'], 401);
        }

        $validator = Validator::make($request->all(), [
            'reading_type'      => 'required|in:palm,face',
            'amount'            => 'nullable|numeric|min:0',
            'right_hand_image'  => 'required_if:reading_type,palm|image|mimes:jpeg,png,jpg,webp|max:10240',
            'left_hand_image'   => 'nullable|image|mimes:jpeg,png,jpg,webp|max:10240',
            'face_image'        => 'required_if:reading_type,face|image|mimes:jpeg,png,jpg,webp|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 422,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors()
            ], 422);
        }

        $type = $request->reading_type;

        // Check if module is active
        $flagName = $type === 'palm' ? 'isPalmReadingActive' : 'isFaceReadingActive';
        $isActive = SystemFlag::where('name', $flagName)->value('value') ?? '1';
        if ($isActive == '0') {
            return response()->json([
                'status'  => 400,
                'message' => ucfirst($type) . ' reading is currently inactive.'
            ], 400);
        }

        // Determine authoritative price from SystemFlag
        $priceFlag = $type === 'palm' ? 'palmReadingPrice' : 'faceReadingPrice';
        $configuredPrice = (float) (SystemFlag::where('name', $priceFlag)->value('value') ?? ($type === 'palm' ? 199 : 299));
        $amountToCharge = max(0.0, $configuredPrice);

        // Check Wallet Balance (split main + cashback total)
        UserWallet::firstOrCreate(
            ['userId' => $user->id],
            ['amount' => 0]
        );
        $balances = WalletBalanceService::getBalances((int) $user->id);
        $availableBalance = (float) ($balances['wallet_balance'] ?? 0);

        if ($availableBalance < $amountToCharge) {
            return response()->json([
                'status'            => 400,
                'message'           => 'Insufficient wallet balance',
                'required_amount'   => $amountToCharge,
                'wallet_balance'    => $availableBalance,
            ], 400);
        }

        // Destination Directory
        $uploadDir = public_path('storage/uploads/ai_reading');
        if (!File::exists($uploadDir)) {
            File::makeDirectory($uploadDir, 0775, true, true);
        }

        DB::beginTransaction();
        try {
            // 1. Upload images
            $rightHandPath = null;
            $leftHandPath = null;
            $facePath = null;

            if ($type === 'palm') {
                if ($request->hasFile('right_hand_image')) {
                    $file = $request->file('right_hand_image');
                    $filename = 'palm_right_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    \App\Helpers\MediaStorage::move($file, $uploadDir, $filename);
                    @chmod($uploadDir . '/' . $filename, 0664);
                    $rightHandPath = 'storage/uploads/ai_reading/' . $filename;
                }
                if ($request->hasFile('left_hand_image')) {
                    $file = $request->file('left_hand_image');
                    $filename = 'palm_left_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    \App\Helpers\MediaStorage::move($file, $uploadDir, $filename);
                    @chmod($uploadDir . '/' . $filename, 0664);
                    $leftHandPath = 'storage/uploads/ai_reading/' . $filename;
                }
            } else {
                if ($request->hasFile('face_image')) {
                    $file = $request->file('face_image');
                    $filename = 'face_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    \App\Helpers\MediaStorage::move($file, $uploadDir, $filename);
                    @chmod($uploadDir . '/' . $filename, 0664);
                    $facePath = 'storage/uploads/ai_reading/' . $filename;
                }
            }

            // 2. Create Order
            $order = AiReadingOrder::create([
                'user_id'               => $user->id,
                'reading_type'          => $type,
                'right_hand_image'      => $rightHandPath,
                'left_hand_image'       => $leftHandPath,
                'face_image'            => $facePath,
                'amount'                => $amountToCharge,
                'wallet_transaction_id' => null,
                'status'                => 'processing',
            ]);

            // 3. Deduct wallet via WalletBalanceService (updates split balances + wallet_ledger)
            $newWalletBalance = $availableBalance;
            $walletTxId = null;
            if ($amountToCharge > 0) {
                $typeLabel = $type === 'palm' ? 'Palm' : 'Face';
                $debit = WalletBalanceService::debitCashbackFirst(
                    (int) $user->id,
                    $amountToCharge,
                    'ai_reading',
                    (int) $order->id,
                    "AI {$typeLabel} Reading Order",
                    'ai_reading_' . $order->id
                );

                if (!($debit['ok'] ?? false)) {
                    DB::rollBack();
                    return response()->json([
                        'status'          => 400,
                        'message'         => 'Insufficient wallet balance',
                        'required_amount' => $amountToCharge,
                        'wallet_balance'  => (float) ($debit['available'] ?? 0),
                    ], 400);
                }

                $newWalletBalance = (float) ($debit['wallet_balance'] ?? 0);

                $transaction = WalletTransaction::create([
                    'userId'          => $user->id,
                    'amount'          => $amountToCharge,
                    'isCredit'        => 0,
                    'transactionType' => "AI {$typeLabel} Reading Order",
                    'transactionId'   => 'AIR-' . time() . '-' . rand(1000, 9999),
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
                $walletTxId = $transaction->id ?? null;

                if ($walletTxId) {
                    $order->wallet_transaction_id = $walletTxId;
                    $order->save();
                }
            }

            DB::commit();

            // 4. Dispatch Async Processing Job (with afterResponse safety)
            ProcessAiReadingJob::dispatch($order->id)->afterResponse();

            return response()->json([
                'status'        => 200,
                'message'       => 'Order created successfully',
                'order_id'      => $order->id,
                'order_status'  => 'processing',
                'wallet_balance'=> $newWalletBalance,
            ], 200);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('AiReadingController::createOrder Error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'status'  => 500,
                'message' => 'Failed to create order: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check Order Status (Polling endpoint)
     */
    public function getOrderStatus(Request $request, $orderId)
    {
        $user = Auth::guard('api')->user() ?: Auth::user() ?: $request->attributes->get('authenticated_user');
        if (!$user) {
            return response()->json(['status' => 401, 'message' => 'Unauthenticated'], 401);
        }

        $order = AiReadingOrder::where('id', $orderId)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return response()->json([
                'status'  => 404,
                'message' => 'Order not found'
            ], 404);
        }

        ProcessAiReadingJob::recoverIfStuck($order);

        $message = match ($order->status) {
            'completed'  => 'Report is ready',
            'failed'     => $order->failure_reason ?: 'Analysis failed and amount refunded',
            'processing' => 'Analysis is in progress',
            default      => 'Order received',
        };

        return response()->json([
            'status'         => 200,
            'order_id'       => $order->id,
            'order_status'   => $order->status,
            'reading_type'   => $order->reading_type,
            'amount'         => (float) $order->amount,
            'pdf_url'        => $order->pdf_url,
            'failure_reason' => $order->failure_reason,
            'message'        => $message,
            'created_at'     => $order->created_at ? $order->created_at->toDateTimeString() : null,
        ], 200);
    }

    /**
     * Get All Completed/Past Reports for the Logged-in User
     */
    public function getUserReports(Request $request)
    {
        $user = Auth::guard('api')->user() ?: Auth::user() ?: $request->attributes->get('authenticated_user');
        if (!$user) {
            return response()->json(['status' => 401, 'message' => 'Unauthenticated'], 401);
        }

        $query = AiReadingOrder::where('user_id', $user->id)
            ->orderBy('id', 'DESC');

        if ($request->filled('reading_type')) {
            $query->where('reading_type', $request->reading_type);
        }

        $orders = $query->paginate($request->input('per_page', 20));

        $reports = $orders->getCollection()->map(function ($order) {
            ProcessAiReadingJob::recoverIfStuck($order);

            return [
                'id'              => $order->id,
                'reading_type'    => $order->reading_type,
                'amount'          => (float) $order->amount,
                'status'          => $order->status,
                'pdf_url'         => $order->pdf_url,
                'failure_reason'  => $order->failure_reason,
                'right_hand_image'=> $order->right_hand_image_url,
                'left_hand_image' => $order->left_hand_image_url,
                'face_image'      => $order->face_image_url,
                'created_at'      => $order->created_at ? $order->created_at->toDateTimeString() : null,
            ];
        });

        return response()->json([
            'status'       => 200,
            'reports'      => $reports,
            'current_page' => $orders->currentPage(),
            'total_pages'  => $orders->lastPage(),
            'total_records'=> $orders->total(),
        ], 200);
    }

    /**
     * Get Detailed Report Data (JSON for Mobile App In-App UI)
     */
    public function getReportDetails(Request $request, $orderId = null)
    {
        $user = Auth::guard('api')->user() ?: Auth::user() ?: $request->attributes->get('authenticated_user');
        if (!$user) {
            return response()->json(['status' => 401, 'message' => 'Unauthenticated'], 401);
        }

        $id = $orderId ?: $request->input('order_id');
        if (!$id) {
            return response()->json(['status' => 400, 'message' => 'Order ID is required'], 400);
        }

        $order = AiReadingOrder::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return response()->json([
                'status'  => 404,
                'message' => 'Order not found'
            ], 404);
        }

        ProcessAiReadingJob::recoverIfStuck($order);

        return response()->json([
            'status'          => 200,
            'order_id'        => $order->id,
            'reading_type'    => $order->reading_type,
            'order_status'    => $order->status,
            'amount'          => (float) $order->amount,
            'pdf_url'         => $order->pdf_url,
            'failure_reason'  => $order->failure_reason,
            'right_hand_image'=> $order->right_hand_image_url,
            'left_hand_image' => $order->left_hand_image_url,
            'face_image'      => $order->face_image_url,
            'analysis'        => $order->ai_response_json,
            'created_at'      => $order->created_at ? $order->created_at->toDateTimeString() : null,
        ], 200);
    }
}

