<?php

namespace App\Http\Controllers\API\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use App\Services\PromoCodeAdminService;
use Illuminate\Http\Request;

/**
 * Admin JSON API for promo codes. Routes add api.auth + api.admin (role 1).
 * Works while customer redemption (PROMO_CODES_ENABLED) is off, so codes can be prepared in advance;
 * refuses with 503 only when the promo tables are missing.
 */
class AdminPromoCodeController extends Controller
{
    public function __construct(private readonly PromoCodeAdminService $admin)
    {
        $this->middleware(function ($request, $next) {
            if (!PromoCodeAdminService::schemaReady()) {
                return response()->json([
                    'success' => false,
                    'status' => 503,
                    'message' => 'Promo code management is not available yet.',
                ], 503);
            }
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $promos = $this->admin->listQuery([
            'search' => $request->input('search'),
            'status' => $request->has('is_active') ? $request->input('is_active') : $request->input('status'),
            'service' => $request->input('service_type'),
        ])->paginate(PromoCodeAdminService::perPage($request->input('per_page')));

        return response()->json(['success' => true, 'status' => 200, 'data' => $promos], 200);
    }

    public function store(Request $request)
    {
        $result = $this->admin->create($request->all());
        if (!$result['ok']) {
            return $this->validationError($result['errors']);
        }

        return response()->json([
            'success' => true,
            'status' => 201,
            'message' => 'Promo code created successfully.',
            'data' => $result['promo'],
        ], 201);
    }

    public function show($id)
    {
        $promo = $this->find($id);
        if (!$promo) {
            return $this->notFound();
        }

        $promo->setAttribute('usage_summary', $this->admin->usageSummary($promo));
        $promo->setAttribute('used_count', $promo->usage_summary['used']);
        $promo->setAttribute('reserved_count', $promo->usage_summary['reserved']);

        return response()->json(['success' => true, 'status' => 200, 'data' => $promo], 200);
    }

    public function update(Request $request, $id)
    {
        $promo = $this->find($id);
        if (!$promo) {
            return $this->notFound();
        }

        $result = $this->admin->update($promo, $request->all());
        if (!$result['ok']) {
            return $this->validationError($result['errors']);
        }

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Promo code updated successfully.',
            'data' => $result['promo'],
        ], 200);
    }

    public function destroy($id)
    {
        $promo = $this->find($id);
        if (!$promo) {
            return $this->notFound();
        }

        $result = $this->admin->delete($promo);

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => $result['message'],
            'deleted' => $result['deleted'],
            'deactivated' => $result['deactivated'],
            'data' => $result['deleted'] ? null : $promo->fresh(),
        ], 200);
    }

    public function toggleStatus(Request $request, $id)
    {
        $promo = $this->find($id);
        if (!$promo) {
            return $this->notFound();
        }

        $active = null;
        if ($request->has('is_active')) {
            $active = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($active === null) {
                return response()->json(['success' => false, 'status' => 422, 'message' => 'is_active must be true or false.'], 422);
            }
        }

        return response()->json([
            'success' => true,
            'status' => 200,
            'message' => 'Promo code status updated.',
            'data' => $this->admin->setActive($promo, $active),
        ], 200);
    }

    public function usage(Request $request, $id)
    {
        $promo = $this->find($id);
        if (!$promo) {
            return $this->notFound();
        }

        $usages = $this->admin->usageHistory($promo, ['status' => $request->input('status')], PromoCodeAdminService::perPage($request->input('per_page')));

        return response()->json([
            'success' => true,
            'status' => 200,
            'summary' => $this->admin->usageSummary($promo),
            'per_user' => $this->admin->perUserUsage($promo),
            'data' => $usages,
        ], 200);
    }

    private function find($id): ?PromoCode
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        return ($id === false || $id < 1) ? null : PromoCode::find($id);
    }

    private function notFound()
    {
        return response()->json(['success' => false, 'status' => 404, 'message' => 'Promo code not found.'], 404);
    }

    private function validationError($errors)
    {
        return response()->json([
            'success' => false,
            'status' => 422,
            'message' => $errors->first(),
            'errors' => $errors,
        ], 422);
    }
}
