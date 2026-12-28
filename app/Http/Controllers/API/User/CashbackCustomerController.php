<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\CashbackTransaction;
use App\Models\WalletLedger;
use App\Services\CashbackService;
use App\Services\PromoCodeService;
use App\Services\WalletBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class CashbackCustomerController extends Controller
{
    /**
     * GET /api/wallet/summary
     */
    public function walletSummary(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $balances = WalletBalanceService::getBalances((int) $user->id);

        return response()->json([
            'status' => true,
            'data' => [
                'total_balance' => round((float) $balances['wallet_balance'], 2),
                'main_balance' => round((float) $balances['customer_funded_balance'], 2),
                'cashback_balance' => round((float) $balances['cashback_balance'], 2),
                'currency' => 'INR',
            ],
        ], 200);
    }

    /**
     * POST /api/checkout/breakdown
     * Authoritative server-side breakdown for Astro Shop, Puja, Reiki, or Consultation.
     */
    public function checkoutBreakdown(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        // Normalize camelCase / alias parameters sent by Flutter clients
        $normalized = [];
        if (!$request->filled('product_id') && ($request->filled('productId') || $request->filled('astromall_product_id') || $request->filled('item_id') || $request->filled('id'))) {
            $normalized['product_id'] = $request->input('productId') ?? $request->input('astromall_product_id') ?? $request->input('item_id') ?? $request->input('id');
        }
        if (!$request->filled('puja_id') && $request->filled('pujaId')) {
            $normalized['puja_id'] = $request->input('pujaId');
        }
        if (!$request->filled('package_id') && $request->filled('packageId')) {
            $normalized['package_id'] = $request->input('packageId');
        }
        if (!$request->filled('astrologer_id') && $request->filled('astrologerId')) {
            $normalized['astrologer_id'] = $request->input('astrologerId');
        }
        if (!$request->filled('reiki_service_id') && ($request->filled('reikiServiceId') || $request->filled('serviceId') || $request->filled('service_id'))) {
            $normalized['reiki_service_id'] = $request->input('reikiServiceId') ?? $request->input('serviceId') ?? $request->input('service_id');
        }
        if (!$request->filled('consultation_service_id') && ($request->filled('consultationServiceId') || $request->filled('serviceId') || $request->filled('service_id'))) {
            $normalized['consultation_service_id'] = $request->input('consultationServiceId') ?? $request->input('serviceId') ?? $request->input('service_id');
        }
        if (!empty($normalized)) {
            $request->merge($normalized);
        }

        $validator = Validator::make($request->all(), [
            'service_type' => 'required|string|in:astro_shop,puja,reiki,consultation',
            'product_id' => 'nullable|integer',
            'amount' => 'nullable|numeric|min:0',
            'service_amount' => 'nullable|numeric|min:0',
            'price' => 'nullable|numeric|min:0',
            'payable_amount' => 'nullable|numeric|min:0',
            'quantity' => 'nullable|integer|min:1|max:50',
            'puja_id' => 'nullable|integer',
            'package_id' => 'nullable|integer',
            'astrologer_id' => 'nullable|integer',
            'reiki_service_id' => 'nullable|integer',
            'consultation_service_id' => 'nullable|integer',
            'promo_code' => 'nullable|string|max:64',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $serviceType = (string) $request->input('service_type');
        $resolved = $this->resolveServicePricing($serviceType, $request);
        if (!$resolved['ok']) {
            \Illuminate\Support\Facades\Log::warning('checkoutBreakdown unmatched', [
                'service_type' => $serviceType,
                'keys' => array_keys($request->except(['token'])),
                'message' => $resolved['message'],
            ]);
            return response()->json([
                'status' => false,
                'message' => $resolved['message'],
            ], $resolved['status']);
        }

        $serviceAmount = round((float) $resolved['service_amount'], 2);
        $deliveryCharge = round((float) ($resolved['delivery_charge'] ?? 0.0), 2);
        $gstPercent = round((float) ($resolved['gst_percent'] ?? 0.0), 2);
        $discountAmount = 0.0;

        if ($request->filled('promo_code') && class_exists(PromoCodeService::class) && PromoCodeService::isEnabled()) {
            $promoPreview = app(PromoCodeService::class)->validateEligibility(
                (string) $request->input('promo_code'),
                $serviceType,
                (int) $user->id,
                $serviceAmount
            );
            if (!empty($promoPreview['ok'])) {
                $discountAmount = round((float) ($promoPreview['discount_amount'] ?? 0.0), 2);
            }
        }

        $netAfterDiscount = max(0.0, round($serviceAmount - $discountAmount, 2));
        // Consultation / Reiki bookings charge GST on the undiscounted price
        // (ConsultationBookingController): show the amount really charged.
        $taxableAmount = in_array($serviceType, ['consultation', 'reiki'], true) ? $serviceAmount : $netAfterDiscount;
        $gstAmount = round($taxableAmount * ($gstPercent / 100), 2);
        $payableAmount = round($netAfterDiscount + $deliveryCharge + $gstAmount, 2);

        $balances = WalletBalanceService::getBalances((int) $user->id);
        $cashbackBalance = round((float) $balances['cashback_balance'], 2);
        $mainBalance = round((float) $balances['customer_funded_balance'], 2);

        $cashbackUsed = min($payableAmount, $cashbackBalance);
        $remainingAfterCb = max(0.0, round($payableAmount - $cashbackUsed, 2));
        $mainUsed = min($remainingAfterCb, $mainBalance);
        $walletUsed = round($cashbackUsed + $mainUsed, 2);
        $remainingPayable = max(0.0, round($payableAmount - $walletUsed, 2));

        $cbSetting = CashbackService::getSetting($serviceType);
        $cbEnabled = $cbSetting && $cbSetting->is_enabled && (float) $cbSetting->percentage > 0;
        $cbPct = $cbEnabled ? round((float) $cbSetting->percentage, 2) : 0.0;
        $minOrderAmount = $cbSetting ? round((float) ($cbSetting->min_order_amount ?? 0.0), 2) : 0.0;
        // Old cashback spent on the order earns no new cashback. Consultation / Reiki
        // bookings record no such spend, so nothing is deducted when they are credited.
        $cashbackDeducted = in_array($serviceType, ['consultation', 'reiki'], true) ? 0.0 : $cashbackUsed;
        $eligibleAmount = max(0.0, round($netAfterDiscount - $cashbackDeducted, 2));
        $estimatedCashback = $cbEnabled ? CashbackService::calculateCashback($eligibleAmount, $cbPct, $minOrderAmount) : 0.0;
        // Paid online, the wallet (and the old cashback in it) is not touched.
        $estimatedCashbackOnline = $cbEnabled ? CashbackService::calculateCashback($netAfterDiscount, $cbPct, $minOrderAmount) : 0.0;

        return response()->json([
            'status' => true,
            'data' => [
                'service_type' => $serviceType,
                'service_amount' => $serviceAmount,
                'discount_amount' => $discountAmount,
                'delivery_charge' => $deliveryCharge,
                'gst_amount' => $gstAmount,
                'payable_amount' => $payableAmount,
                // The app compares these with payable_amount for wallet payments.
                'total_balance_available' => round((float) $balances['wallet_balance'], 2),
                'main_balance_available' => $mainBalance,
                'cashback_balance_available' => $cashbackBalance,
                'main_balance_used' => round($mainUsed, 2),
                'cashback_balance_used' => round($cashbackUsed, 2),
                'wallet_amount_used' => $walletUsed,
                'remaining_payable' => $remainingPayable,
                'cashback_enabled' => (bool) $cbEnabled,
                'estimated_cashback_percentage' => $cbPct,
                'min_order_amount' => $minOrderAmount,
                'eligible_cashback_amount' => $eligibleAmount,
                'estimated_cashback_amount' => $estimatedCashback,
                'estimated_cashback_amount_online' => $estimatedCashbackOnline,
                'currency' => 'INR',
            ],
        ], 200);
    }

    /**
     * GET /api/cashback/history
     */
    public function cashbackHistory(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));
        $serviceFilter = $request->query('service_type');

        if (!Schema::hasTable('wallet_ledger')) {
            return response()->json([
                'status' => true,
                'data' => [],
                'pagination' => ['current_page' => 1, 'last_page' => 1, 'per_page' => $perPage, 'total' => 0],
            ], 200);
        }

        $query = WalletLedger::where('user_id', (int) $user->id)
            ->where('funding_source', 'cashback')
            ->orderByDesc('id');

        if (!empty($serviceFilter) && is_string($serviceFilter)) {
            $query->where('service_type', $serviceFilter);
        }

        $paginator = $query->paginate($perPage);

        $items = collect($paginator->items())->map(function ($row) {
            $amt = round((float) $row->amount, 2);
            $mappedType = match ($row->transaction_type) {
                'cashback_credit' => 'CASHBACK_EARNED',
                'cashback_spend' => 'CASHBACK_USED',
                'refund' => 'CASHBACK_REFUNDED',
                'cashback_reversal' => 'CASHBACK_REVERSED',
                default => strtoupper((string) $row->transaction_type),
            };

            return [
                'transaction_id' => (int) $row->id,
                'transaction_type' => $mappedType,
                'direction' => (string) $row->direction,
                'is_credit' => $row->direction === 'credit',
                'amount' => $amt,
                'cashback_amount' => $amt,
                'cashback_earned' => $mappedType === 'CASHBACK_EARNED' ? $amt : 0.0,
                'cashback_used' => $mappedType === 'CASHBACK_USED' ? $amt : 0.0,
                'cashback_refunded' => $mappedType === 'CASHBACK_REFUNDED' ? $amt : 0.0,
                'cashback_reversed' => $mappedType === 'CASHBACK_REVERSED' ? $amt : 0.0,
                'service_type' => $row->service_type,
                'service_name' => CashbackService::SERVICES[$row->service_type] ?? ucfirst(str_replace('_', ' ', (string) $row->service_type)),
                'reference_id' => $row->reference_id ? (int) $row->reference_id : null,
                'status' => 'completed',
                'transaction_date' => $row->created_at?->toDateTimeString(),
                'description' => $row->description,
                'currency' => 'INR',
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data' => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 200);
    }

    /**
     * GET /api/wallet/history
     * Distinguishes main vs cashback balance movements for the authenticated customer.
     */
    public function walletHistory(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));

        if (Schema::hasTable('wallet_ledger') && WalletLedger::where('user_id', (int) $user->id)->exists()) {
            $paginator = WalletLedger::where('user_id', (int) $user->id)
                ->orderByDesc('id')
                ->paginate($perPage);

            $items = collect($paginator->items())->map(function ($row) {
                $amt = round((float) $row->amount, 2);
                $isCashback = $row->funding_source === 'cashback';
                return [
                    'transaction_id' => (int) $row->id,
                    'direction' => $row->direction,
                    'funding_source' => $row->funding_source,
                    'transaction_type' => $row->transaction_type,
                    'amount' => $amt,
                    'main_amount' => $isCashback ? 0.0 : $amt,
                    'cashback_amount' => $isCashback ? $amt : 0.0,
                    'balance_before' => round((float) $row->balance_before, 2),
                    'balance_after' => round((float) $row->balance_after, 2),
                    'service_type' => $row->service_type,
                    'reference_id' => $row->reference_id ? (int) $row->reference_id : null,
                    'description' => $row->description,
                    'transaction_date' => $row->created_at?->toDateTimeString(),
                    'currency' => 'INR',
                ];
            })->values();

            return response()->json([
                'status' => true,
                'data' => $items,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                ],
            ], 200);
        }

        $paginator = DB::table('wallettransaction')
            ->where('userId', (int) $user->id)
            ->orderByDesc('id')
            ->paginate($perPage);

        $items = collect($paginator->items())->map(function ($row) {
            $amt = round((float) $row->amount, 2);
            return [
                'transaction_id' => (int) $row->id,
                'direction' => !empty($row->isCredit) ? 'credit' : 'debit',
                'funding_source' => 'customer',
                'transaction_type' => $row->transactionType,
                'amount' => $amt,
                'main_amount' => $amt,
                'cashback_amount' => 0.0,
                'service_type' => strtolower((string) $row->transactionType),
                'reference_id' => $row->orderId ? (int) $row->orderId : ($row->callId ? (int) $row->callId : null),
                'description' => (string) $row->transactionType,
                'transaction_date' => (string) $row->created_at,
                'currency' => 'INR',
            ];
        })->values();

        return response()->json([
            'status' => true,
            'data' => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 200);
    }

    /**
     * GET /api/cashback/booking-status
     */
    public function bookingCashbackStatus(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => false, 'message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->query(), [
            'service_type' => 'required|string|in:astro_shop,puja,reiki,consultation',
            'reference_id' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => false, 'message' => $validator->errors()->first()], 422);
        }

        $serviceType = (string) $request->query('service_type');
        $referenceId = (int) $request->query('reference_id');
        $userId = (int) $user->id;

        if (!$this->ownsBookingOrOrder($serviceType, $referenceId, $userId)) {
            return response()->json(['status' => false, 'message' => 'Order or booking not found.'], 404);
        }

        return response()->json([
            'status' => true,
            'data' => CashbackService::getBookingCashbackSummary($serviceType, $referenceId, $userId),
        ], 200);
    }

    private function ownsBookingOrOrder(string $serviceType, int $referenceId, int $userId): bool
    {
        return match ($serviceType) {
            'astro_shop' => Schema::hasTable('order_request') && DB::table('order_request')->where('id', $referenceId)->where('userId', $userId)->exists(),
            'puja' => Schema::hasTable('puja_orders') && DB::table('puja_orders')->where('id', $referenceId)->where('user_id', $userId)->exists(),
            'reiki', 'consultation' => Schema::hasTable('consultation_bookings') && DB::table('consultation_bookings')->where('id', $referenceId)->where('user_id', $userId)->exists(),
            default => false,
        };
    }

    private function resolveServicePricing(string $serviceType, Request $request): array
    {
        $gstPercent = Schema::hasTable('systemflag')
            ? (float) (DB::table('systemflag')->where('name', 'Gst')->value('value') ?? 0)
            : 0.0;

        $fallbackAmount = (float) ($request->input('service_amount')
            ?? $request->input('amount')
            ?? $request->input('price')
            ?? $request->input('payable_amount')
            ?? 0);

        if ($serviceType === 'astro_shop') {
            if ($request->filled('product_id') && Schema::hasTable('astromall_products')) {
                $product = DB::table('astromall_products')->where('id', (int) $request->input('product_id'))->first();
                if ($product) {
                    $qty = max(1, (int) ($request->input('quantity') ?? 1));
                    $isTaxInclusive = property_exists($product, 'is_tax_inclusive')
                        ? (bool) $product->is_tax_inclusive
                        : (property_exists($product, 'tax_inclusive') ? (bool) $product->tax_inclusive : true);
                    return [
                        'ok' => true,
                        'service_amount' => (float) ($product->amount ?? 0) * $qty,
                        'delivery_charge' => (float) ($product->delivery_charge ?? 0),
                        'gst_percent' => $isTaxInclusive ? 0.0 : $gstPercent,
                    ];
                }
            }
            if ($fallbackAmount > 0) {
                $qty = max(1, (int) ($request->input('quantity') ?? 1));
                return [
                    'ok' => true,
                    'service_amount' => $fallbackAmount * $qty,
                    'delivery_charge' => (float) ($request->input('delivery_charge') ?? 0),
                    'gst_percent' => 0.0,
                ];
            }
            return ['ok' => false, 'status' => 404, 'message' => 'Product not found.'];
        }

        if ($serviceType === 'puja') {
            if ($request->filled('package_id') && Schema::hasTable('pujapackages')) {
                $pkg = DB::table('pujapackages')->where('id', (int) $request->input('package_id'))->first();
                if ($pkg) {
                    return ['ok' => true, 'service_amount' => (float) ($pkg->package_price ?? 0), 'delivery_charge' => 0.0, 'gst_percent' => $gstPercent];
                }
            }
            if ($request->filled('puja_id') && Schema::hasTable('pujas')) {
                $puja = DB::table('pujas')->where('id', (int) $request->input('puja_id'))->first();
                if ($puja) {
                    return ['ok' => true, 'service_amount' => (float) ($puja->puja_price ?? 0), 'delivery_charge' => 0.0, 'gst_percent' => $gstPercent];
                }
            }
            if ($fallbackAmount > 0) {
                return ['ok' => true, 'service_amount' => $fallbackAmount, 'delivery_charge' => 0.0, 'gst_percent' => $gstPercent];
            }
            return ['ok' => false, 'status' => 404, 'message' => 'Puja or package not found.'];
        }

        if ($serviceType === 'reiki') {
            if (Schema::hasTable('astrologer_reiki_services') && $request->filled('astrologer_id')) {
                $svc = DB::table('astrologer_reiki_services')
                    ->where('astrologer_id', (int) $request->input('astrologer_id'))
                    ->when($request->filled('reiki_service_id'), function ($q) use ($request) {
                        $svcId = (int) $request->input('reiki_service_id');
                        $q->where(function ($sub) use ($svcId) {
                            $sub->where('reiki_service_id', $svcId)->orWhere('id', $svcId);
                        });
                    })
                    ->first();
                if ($svc) {
                    return ['ok' => true, 'service_amount' => (float) ($svc->price ?? 0), 'delivery_charge' => 0.0, 'gst_percent' => $gstPercent];
                }
            }
            if ($fallbackAmount > 0) {
                return ['ok' => true, 'service_amount' => $fallbackAmount, 'delivery_charge' => 0.0, 'gst_percent' => $gstPercent];
            }
            return ['ok' => false, 'status' => 404, 'message' => 'Reiki service not found for this astrologer.'];
        }

        if ($serviceType === 'consultation') {
            if (Schema::hasTable('astrologer_consultation_services') && $request->filled('astrologer_id')) {
                $svc = DB::table('astrologer_consultation_services')
                    ->where('astrologer_id', (int) $request->input('astrologer_id'))
                    ->when($request->filled('consultation_service_id'), function ($q) use ($request) {
                        $svcId = (int) $request->input('consultation_service_id');
                        $q->where(function ($sub) use ($svcId) {
                            $sub->where('consultation_service_id', $svcId)->orWhere('id', $svcId);
                        });
                    })
                    ->first();
                if ($svc) {
                    return ['ok' => true, 'service_amount' => (float) ($svc->price ?? 0), 'delivery_charge' => 0.0, 'gst_percent' => $gstPercent];
                }
            }
            if ($fallbackAmount > 0) {
                return ['ok' => true, 'service_amount' => $fallbackAmount, 'delivery_charge' => 0.0, 'gst_percent' => $gstPercent];
            }
            return ['ok' => false, 'status' => 404, 'message' => 'Consultation service not found for this astrologer.'];
        }

        return ['ok' => false, 'status' => 422, 'message' => 'Unsupported service type.'];
    }
}
