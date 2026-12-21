<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\PromoCodeUsage;
use App\Services\PromoCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PromoCodeController extends Controller
{
    public function __construct(private readonly PromoCodeService $promoService)
    {
    }

    public function validateCode(Request $request)
    {
        $user = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'status' => 401, 'message' => 'Unauthorized.'], 401);
        }

        if (!PromoCodeService::isEnabled()) {
            return response()->json(['success' => false, 'status' => 400, 'message' => 'Promo codes are currently disabled.'], 400);
        }

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:64',
            'service_type' => 'required|string|max:32',
            'booking_id' => 'nullable|integer',
            'order_id' => 'nullable|integer',
            'package_id' => 'nullable|integer',
            'puja_id' => 'nullable|integer',
            'astrologer_id' => 'nullable|integer',
            'service_id' => 'nullable|integer',
            'consultation_service_id' => 'nullable|integer',
            'reiki_service_id' => 'nullable|integer',
            'product_id' => 'nullable|integer',
            'productId' => 'nullable|integer',
            'quantity' => 'nullable|integer|min:1|max:100',
            'items' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 400,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 400);
        }

        $serviceType = PromoCodeService::normalizeServiceType(
            $request->input('service_type'),
            $request->has('is_reiki') ? (int) $request->input('is_reiki') : null
        );
        if (!$serviceType) {
            return response()->json([
                'success' => false,
                'status' => 400,
                'message' => 'Promo codes are not supported for this service.',
            ], 400);
        }

        $amountRes = $this->promoService->resolveServerAmount($serviceType, (int) $user->id, $request->all());
        if (!$amountRes['ok']) {
            return response()->json([
                'success' => false,
                'status' => 400,
                'message' => $amountRes['message'],
            ], 400);
        }

        $result = $this->promoService->validateEligibility(
            (string) $request->input('code'),
            $serviceType,
            (int) $user->id,
            (float) $amountRes['original_amount']
        );

        if (!$result['ok']) {
            return response()->json([
                'success' => false,
                'status' => 400,
                'error_code' => $result['code'] ?? 'INVALID_PROMO',
                'message' => $result['message'],
            ], 400);
        }

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Promo code applied successfully',
            'data' => [
                'code' => $result['code'],
                'service_type' => $serviceType,
                'discount_percentage' => $result['discount_percentage'],
                'original_amount' => $result['original_amount'],
                'discount_amount' => $result['discount_amount'],
                'final_amount' => $result['final_amount'],
            ],
        ], 200);
    }

    /**
     * GET promo-codes/available?service=puja[&order_amount=1100]
     * Offers the authenticated customer can currently apply to a service. Display only:
     * the discount is decided by validate / checkout, never by this list.
     */
    public function availableOffers(Request $request)
    {
        $user = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'status' => 401, 'message' => 'Unauthorized.'], 401);
        }

        if (!PromoCodeService::isEnabled()) {
            return response()->json(['success' => false, 'status' => 400, 'message' => 'Promo codes are currently disabled.'], 400);
        }

        $validator = Validator::make($request->query(), [
            'service' => ['required', 'string', \Illuminate\Validation\Rule::in(PromoCodeService::ELIGIBLE_SERVICES)],
            'order_amount' => 'nullable|numeric|min:0|max:99999999.99',
        ], [
            'service.in' => 'The service must be one of: puja, consultation, reiki, astro_shop.',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 422,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $service = (string) $request->query('service');
        $orderAmount = $request->filled('order_amount') ? round((float) $request->query('order_amount'), 2) : null;

        $offers = array_map(fn (array $row) => [
            'code' => $row['promo']->code,
            'discount_percentage' => round((float) $row['promo']->discount_percentage, 2),
            'max_discount_amount' => $row['promo']->max_discount_amount === null ? null : round((float) $row['promo']->max_discount_amount, 2),
            'min_order_amount' => round((float) $row['promo']->min_order_amount, 2),
            'service' => $service,
            'first_time_only' => (bool) $row['promo']->first_time_only,
            'expires_at' => $row['promo']->expires_at?->toIso8601String(),
        ], $this->promoService->availableOffers((int) $user->id, $service, $orderAmount));

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => $offers ? 'Available promo offers retrieved successfully.' : 'No promo offers are available right now.',
            'service' => $service,
            'order_amount' => $orderAmount,
            'count' => count($offers),
            'data' => $offers,
        ], 200);
    }

    public function removeCode(Request $request)
    {
        $user = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'status' => 401, 'message' => 'Unauthorized.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'usage_id' => 'nullable|integer',
            'service_type' => 'nullable|string|max:32',
            'booking_id' => 'nullable|integer',
            'order_id' => 'nullable|integer',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'status' => 400, 'message' => $validator->errors()->first()], 400);
        }

        $serviceType = $request->filled('service_type')
            ? PromoCodeService::normalizeServiceType($request->input('service_type'))
            : null;

        $released = $this->promoService->releaseUsage(
            $request->filled('usage_id') ? (int) $request->input('usage_id') : null,
            (int) $user->id,
            $serviceType,
            $request->filled('booking_id') ? (int) $request->input('booking_id') : null,
            $request->filled('order_id') ? (int) $request->input('order_id') : null
        );

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => $released > 0 ? 'Promo code removed successfully.' : 'No active reserved promo code found.',
            'released_count' => $released,
        ], 200);
    }

    public function myUsage(Request $request)
    {
        $user = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'status' => 401, 'message' => 'Unauthorized.'], 401);
        }

        $usages = PromoCodeUsage::with('promoCode:id,code,discount_percentage')
            ->where('user_id', (int) $user->id)
            ->orderByDesc('id')
            ->paginate((int) ($request->input('per_page', 20)));

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Promo usage history retrieved successfully.',
            'data' => $usages,
        ], 200);
    }
}

