<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class ReferralController extends Controller
{
    public function __construct(private ReferralService $referralService)
    {
    }

    /**
     * GET /api/myReferral (authenticated customer only)
     */
    public function myReferral(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => 401, 'message' => 'Unauthorized'], 401);
        }

        $referralCode = (string) ($user->referral_token ?? '');
        if ($referralCode === '' && function_exists('numberToCharacterString')) {
            $referralCode = 'REF' . numberToCharacterString($user->id);
            DB::table('users')->where('id', $user->id)->update(['referral_token' => $referralCode]);
        }

        $stats = $this->referralService->getStatsForCustomer((int) $user->id);
        $baseUrl = rtrim((string) config('app.url', 'https://astroremedys.com'), '/');
        $shareUrl = $baseUrl . '?ref=' . $referralCode;

        return response()->json([
            'status' => 200,
            'message' => 'Referral details fetched successfully.',
            'data' => [
                'referral_code' => $referralCode,
                'referral_program_enabled' => $stats['referral_program_enabled'],
                'reward_per_referral' => $stats['reward_per_referral'],
                'max_referral_limit' => $stats['max_referral_limit'],
                'total_successful_referrals' => $stats['total_successful_referrals'],
                'remaining_referral_capacity' => $stats['remaining_referral_capacity'],
                'total_referral_rewards_earned' => $stats['total_referral_rewards_earned'],
                'share_url' => $shareUrl,
                'share_message' => 'Join AstroRemedys using my referral code ' . $referralCode . ': ' . $shareUrl,
            ],
        ], 200);
    }

    /**
     * POST /api/checkReferral
     */
    public function checkReferral(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'referral_token' => 'required|string|max:64',
            'contactNo' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 422,
                'valid' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $authUser = Auth::guard('api')->user();
        $contactNo = $request->filled('contactNo') ? (string) $request->input('contactNo') : $authUser?->contactNo;

        $result = $this->referralService->validateReferralCode(
            (string) $request->input('referral_token'),
            $contactNo,
            $authUser ? (int) $authUser->id : null
        );

        if (empty($result['valid'])) {
            return response()->json([
                'status' => 400,
                'valid' => false,
                'message' => $result['message'],
            ], 400);
        }

        if ($authUser) {
            return response()->json([
                'status' => 422,
                'valid' => false,
                'message' => 'Referral code can only be used by new customers.',
            ], 422);
        }

        if ($request->filled('contactNo') && \App\Support\PhoneAccountLookup::findCustomerByContactNo((string) $request->input('contactNo'))) {
            return response()->json([
                'status' => 422,
                'valid' => false,
                'message' => 'Referral code can only be used by new customers.',
            ], 422);
        }

        return response()->json([
            'status' => 200,
            'valid' => true,
            'message' => 'Valid referral code.',
        ], 200);
    }

    /**
     * GET /api/referralHistory (authenticated customer only, paginated)
     */
    public function referralHistory(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => 401, 'message' => 'Unauthorized'], 401);
        }

        $perPage = max(1, min(50, (int) $request->query('per_page', 15)));

        if (!Schema::hasTable('referrals')) {
            return response()->json([
                'status' => 200,
                'message' => 'Referral history fetched successfully.',
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => $perPage,
                    'total' => 0,
                ],
            ], 200);
        }

        $paginator = DB::table('referrals')
            ->leftJoin('users', 'referrals.referred_user_id', '=', 'users.id')
            ->where('referrals.referrer_user_id', (int) $user->id)
            ->orderByDesc('referrals.id')
            ->select(
                'referrals.id',
                'referrals.status',
                'referrals.reward_amount',
                'referrals.credited_at',
                'referrals.created_at',
                'users.name as referred_name',
                'users.isDelete as referred_is_delete'
            )
            ->paginate($perPage);

        $items = collect($paginator->items())->map(function ($row) {
            $safeName = ((int) ($row->referred_is_delete ?? 0) === 1 || empty($row->referred_name))
                ? 'Customer'
                : $this->maskDisplayName((string) $row->referred_name);

            return [
                'referral_id' => (int) $row->id,
                'referral_date' => $row->created_at,
                'referred_customer_name' => $safeName,
                'referral_status' => $row->status,
                'reward_amount' => round((float) $row->reward_amount, 2),
                'reward_credit_status' => $row->status === 'rewarded' ? 'credited' : $row->status,
                'credited_at' => $row->credited_at,
            ];
        })->values();

        return response()->json([
            'status' => 200,
            'message' => 'Referral history fetched successfully.',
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
     * GET /api/referralStats (authenticated customer only)
     */
    public function referralStats(Request $request)
    {
        $user = Auth::guard('api')->user();
        if (!$user || (int) ($user->isDelete ?? 0) !== 0 || $user->deleted_at !== null) {
            return response()->json(['status' => 401, 'message' => 'Unauthorized'], 401);
        }

        $stats = $this->referralService->getStatsForCustomer((int) $user->id);

        return response()->json([
            'status' => 200,
            'message' => 'Referral statistics fetched successfully.',
            'data' => [
                'total_referrals' => $stats['total_referrals'],
                'total_successful_referrals' => $stats['total_successful_referrals'],
                'pending_referrals' => $stats['pending_referrals'],
                'total_rewards_credited' => $stats['total_referral_rewards_earned'],
                'remaining_referral_capacity' => $stats['remaining_referral_capacity'],
                'referral_program_enabled' => $stats['referral_program_enabled'],
                'reward_per_referral' => $stats['reward_per_referral'],
                'max_referral_limit' => $stats['max_referral_limit'],
            ],
        ], 200);
    }

    private function maskDisplayName(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return 'Customer';
        }
        $parts = preg_split('/\s+/', $trimmed);
        $first = $parts[0] ?? 'Customer';
        return mb_strlen($first) > 20 ? mb_substr($first, 0, 20) : $first;
    }
}

