<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReferralSetting;
use App\Models\ReferralSettingAudit;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

if (!defined('LOGINPATH')) {
    define('LOGINPATH', '/admin/login');
}

class ReferralController extends Controller
{
    public function editReferral(Request $request)
    {
        if (!Auth::guard('web')->check()) {
            return redirect(LOGINPATH);
        }

        if (!$this->hasEditPermission()) {
            return redirect()->route('no.permission');
        }

        $referral = Schema::hasTable('referral_settings') ? ReferralSetting::first() : null;
        if (!$referral) {
            $referral = new ReferralSetting([
                'amount' => ReferralService::DEFAULT_REWARD_INR,
                'amount_usd' => 1,
                'max_user_limit' => ReferralService::DEFAULT_MAX_REFERRALS,
                'is_active' => true,
            ]);
        }

        $stats = $this->getOverviewStats();
        $audits = Schema::hasTable('referral_setting_audits')
            ? ReferralSettingAudit::orderByDesc('id')->limit(25)->get()
            : collect();

        return view('pages.referral-settings', compact('referral', 'stats', 'audits'));
    }

    public function updateReferral(Request $req)
    {
        if (!Auth::guard('web')->check()) {
            return $req->expectsJson()
                ? response()->json(['error' => 'Unauthorized', 'status' => 401], 401)
                : redirect(LOGINPATH);
        }

        if (!$this->hasEditPermission()) {
            return $req->expectsJson()
                ? response()->json(['error' => 'Forbidden', 'status' => 403], 403)
                : redirect()->route('no.permission');
        }

        // Reject decimal strings for max_user_limit (Laravel integer rule rejects 10.5, and we validate strictly)
        $validator = Validator::make($req->all(), [
            'is_active' => 'required|boolean',
            'amount' => 'required|numeric|gt:0|max:10000',
            'max_user_limit' => 'required|integer|min:1|max:100000',
            'amount_usd' => 'nullable|numeric|min:0|max:1000',
        ], [
            'amount.gt' => 'Reward amount must be greater than ₹0.',
            'amount.max' => 'Reward amount cannot exceed ₹10,000.',
            'max_user_limit.integer' => 'Maximum referral limit must be a positive integer.',
            'max_user_limit.min' => 'Maximum referral limit must be at least 1.',
        ]);

        if ($validator->fails()) {
            if ($req->expectsJson()) {
                return response()->json([
                    'error' => $validator->errors()->toArray(),
                    'message' => $validator->errors()->first(),
                    'status' => 422,
                ], 422);
            }
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $admin = Auth::guard('web')->user();
        $newActive = (bool) $req->boolean('is_active');
        $newAmount = round((float) $req->input('amount'), 2);
        $newLimit = (int) $req->input('max_user_limit');
        $newUsd = $req->filled('amount_usd') ? round((float) $req->input('amount_usd'), 2) : null;

        try {
            $setting = DB::transaction(function () use ($admin, $newActive, $newAmount, $newLimit, $newUsd) {
                $existing = ReferralSetting::lockForUpdate()->first();

                $oldActive = $existing
                    ? (Schema::hasColumn('referral_settings', 'is_active') ? (bool) $existing->is_active : true)
                    : null;
                $oldAmount = $existing ? (float) $existing->amount : null;
                $oldLimit = $existing ? (int) $existing->max_user_limit : null;

                $payload = [
                    'amount' => $newAmount,
                    'max_user_limit' => $newLimit,
                    'amount_usd' => $newUsd ?? ($existing->amount_usd ?? 1),
                ];

                if (Schema::hasColumn('referral_settings', 'is_active')) {
                    $payload['is_active'] = $newActive;
                }

                if ($existing) {
                    $existing->update($payload);
                    $updated = $existing->fresh();
                } else {
                    $updated = ReferralSetting::create($payload);
                }

                if (Schema::hasTable('referral_setting_audits')) {
                    ReferralSettingAudit::create([
                        'admin_id' => $admin?->id,
                        'admin_name' => $admin?->name ?? 'Admin',
                        'old_is_active' => $oldActive,
                        'new_is_active' => $newActive,
                        'old_amount' => $oldAmount,
                        'new_amount' => $newAmount,
                        'old_max_user_limit' => $oldLimit,
                        'new_max_user_limit' => $newLimit,
                    ]);
                }

                Log::info('Admin referral settings updated', [
                    'admin_id' => $admin?->id,
                    'previous' => [
                        'is_active' => $oldActive,
                        'amount' => $oldAmount,
                        'max_user_limit' => $oldLimit,
                    ],
                    'new' => [
                        'is_active' => $newActive,
                        'amount' => $newAmount,
                        'max_user_limit' => $newLimit,
                    ],
                ]);

                return $updated;
            });

            if ($req->expectsJson()) {
                return response()->json([
                    'status' => 200,
                    'success' => 'Refer & Earn settings updated successfully.',
                    'setting' => $setting,
                ], 200);
            }

            return redirect()->route('referral-settings')->with('success', 'Refer & Earn settings updated successfully.');
        } catch (\Throwable $e) {
            Log::error('Admin referral settings update failed', ['error' => $e->getMessage()]);
            if ($req->expectsJson()) {
                return response()->json([
                    'status' => 500,
                    'message' => 'Unable to save Refer & Earn settings right now. Please try again.',
                ], 500);
            }
            return redirect()->back()->with('error', 'Unable to save Refer & Earn settings right now.');
        }
    }

    private function hasEditPermission(): bool
    {
        $user = Auth::guard('web')->user();
        if (!$user) {
            return false;
        }

        if (!Schema::hasTable('role_has_permissions') || !Schema::hasTable('permissions') || !Schema::hasTable('user_roles')) {
            return true;
        }

        $permissions = DB::table('role_has_permissions')
            ->join('permissions', 'role_has_permissions.permission_id', '=', 'permissions.id')
            ->join('user_roles', 'role_has_permissions.role_id', '=', 'user_roles.roleId')
            ->where('user_roles.userId', $user->id)
            ->pluck('permissions.name');

        return $permissions->contains('edit');
    }

    private function getOverviewStats(): array
    {
        if (Schema::hasTable('referrals')) {
            $totalSuccessful = (int) DB::table('referrals')->where('status', 'rewarded')->count();
            $totalRewards = (float) DB::table('referrals')->where('status', 'rewarded')->sum('reward_amount');
            $totalReferrers = (int) DB::table('referrals')
                ->where('status', 'rewarded')
                ->distinct('referrer_user_id')
                ->count('referrer_user_id');

            $maxExisting = (int) (DB::table('referrals')
                ->where('status', 'rewarded')
                ->selectRaw('COUNT(*) as cnt')
                ->groupBy('referrer_user_id')
                ->orderByDesc('cnt')
                ->value('cnt') ?? 0);

            return [
                'total_successful_referrals' => $totalSuccessful,
                'total_rewards_credited' => round($totalRewards, 2),
                'total_referrers' => $totalReferrers,
                'max_existing_referrer_count' => $maxExisting,
            ];
        }

        $totalSuccessful = Schema::hasTable('users') && Schema::hasColumn('users', 'referrer_id')
            ? (int) DB::table('users')->where('referrer_id', '>', 0)->count()
            : 0;

        $totalReferrers = Schema::hasTable('users') && Schema::hasColumn('users', 'referrer_id')
            ? (int) DB::table('users')->where('referrer_id', '>', 0)->distinct('referrer_id')->count('referrer_id')
            : 0;

        $maxExisting = Schema::hasTable('users') && Schema::hasColumn('users', 'referrer_id')
            ? (int) (DB::table('users')
                ->where('referrer_id', '>', 0)
                ->selectRaw('COUNT(*) as cnt')
                ->groupBy('referrer_id')
                ->orderByDesc('cnt')
                ->value('cnt') ?? 0)
            : 0;

        $totalRewards = Schema::hasTable('wallettransaction')
            ? (float) DB::table('wallettransaction')
                ->where('transactionType', 'Referral')
                ->where('isCredit', 1)
                ->sum('amount')
            : 0.0;

        return [
            'total_successful_referrals' => $totalSuccessful,
            'total_rewards_credited' => round($totalRewards, 2),
            'total_referrers' => $totalReferrers,
            'max_existing_referrer_count' => $maxExisting,
        ];
    }
}
