<?php

namespace App\Services;

use App\Models\Referral;
use App\Models\ReferralSetting;
use App\Models\UserModel\User;
use App\Support\PhoneNumberNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ReferralService
{
    public const DEFAULT_REWARD_INR = 40.0;
    public const DEFAULT_MAX_REFERRALS = 100;

    /**
     * Authoritative referral program settings from referral_settings.
     */
    public function getSettings(): array
    {
        $row = Schema::hasTable('referral_settings') ? ReferralSetting::first() : null;

        $enabled = $row
            ? (Schema::hasColumn('referral_settings', 'is_active') ? (bool) $row->is_active : true)
            : true;

        $rewardAmount = $row && is_numeric($row->amount) ? round((float) $row->amount, 2) : self::DEFAULT_REWARD_INR;
        $maxLimit = $row && is_numeric($row->max_user_limit) ? (int) $row->max_user_limit : self::DEFAULT_MAX_REFERRALS;

        if ($rewardAmount < 0) {
            $rewardAmount = 0.0;
        }
        if ($maxLimit < 0) {
            $maxLimit = 0;
        }

        return [
            'enabled' => $enabled,
            'reward_amount' => $rewardAmount,
            'max_user_limit' => $maxLimit,
        ];
    }

    /**
     * Validate a referral code server-side without exposing private referrer info.
     */
    public function validateReferralCode(string $code, ?string $newCustomerPhone = null, ?int $newCustomerUserId = null): array
    {
        $code = trim($code);
        if ($code === '') {
            return [
                'valid' => false,
                'reason' => 'empty',
                'message' => 'Referral code is required.',
            ];
        }

        $settings = $this->getSettings();
        if (!$settings['enabled']) {
            return [
                'valid' => false,
                'reason' => 'disabled',
                'message' => 'Refer & Earn program is currently disabled.',
            ];
        }

        $referrer = User::query()
            ->join('user_roles', 'users.id', '=', 'user_roles.userId')
            ->where('users.referral_token', $code)
            ->where('user_roles.roleId', 3)
            ->where('users.isDelete', 0)
            ->whereNull('users.deleted_at')
            ->select('users.*')
            ->first();

        if (!$referrer) {
            return [
                'valid' => false,
                'reason' => 'not_found',
                'message' => 'Invalid referral code.',
            ];
        }

        if ($newCustomerUserId !== null && (int) $referrer->id === $newCustomerUserId) {
            return [
                'valid' => false,
                'reason' => 'self_referral',
                'message' => 'Self-referral is not allowed.',
            ];
        }

        if ($newCustomerPhone !== null && $newCustomerPhone !== '') {
            $refPhone = PhoneNumberNormalizer::normalizeForLookup((string) ($referrer->contactNo ?? ''));
            $newPhone = PhoneNumberNormalizer::normalizeForLookup($newCustomerPhone);
            if ($refPhone !== '' && $newPhone !== '' && $refPhone === $newPhone) {
                return [
                    'valid' => false,
                    'reason' => 'self_referral',
                    'message' => 'Self-referral is not allowed.',
                ];
            }
        }

        $rewardedCount = $this->countRewardedReferrals((int) $referrer->id);
        if ($rewardedCount >= $settings['max_user_limit']) {
            return [
                'valid' => false,
                'reason' => 'limit_reached',
                'message' => 'This referral code has reached its maximum referral limit.',
            ];
        }

        return [
            'valid' => true,
            'reason' => 'ok',
            'message' => 'Valid referral code.',
            'referrer' => $referrer,
            'settings' => $settings,
        ];
    }

    /**
     * Atomically attribute the referral to a newly registered, OTP-verified customer
     * and credit the referrer's spendable wallet balance (₹40 by default; ₹0 to new customer).
     */
    public function attributeAndRewardReferral(User $referrer, User $referredUser, string $referralCode): array
    {
        $referralCode = trim($referralCode);

        return DB::transaction(function () use ($referrer, $referredUser, $referralCode) {
            // Lock referrer row to serialize concurrent registrations against max_user_limit
            $lockedReferrer = DB::table('users')
                ->where('id', $referrer->id)
                ->lockForUpdate()
                ->first();

            if (!$lockedReferrer || (int) ($lockedReferrer->isDelete ?? 0) !== 0 || $lockedReferrer->deleted_at !== null) {
                throw new \RuntimeException('Referrer account is no longer active.');
            }

            if ((int) $referrer->id === (int) $referredUser->id) {
                throw new \RuntimeException('Self-referral is not allowed.');
            }

            $settings = $this->getSettings();
            if (!$settings['enabled']) {
                throw new \RuntimeException('Refer & Earn program is currently disabled.');
            }

            if (Schema::hasTable('referrals')) {
                $existing = DB::table('referrals')
                    ->where('referred_user_id', $referredUser->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return [
                        'ok' => $existing->status === 'rewarded',
                        'duplicate' => true,
                        'referral_id' => $existing->id,
                        'reward_amount' => (float) $existing->reward_amount,
                    ];
                }
            }

            $rewardedCount = $this->countRewardedReferrals((int) $referrer->id);
            if ($rewardedCount >= $settings['max_user_limit']) {
                throw new \RuntimeException('Referrer has reached the maximum referral limit.');
            }

            $rewardAmount = (float) $settings['reward_amount'];
            $ledgerRef = 'referral:' . $referredUser->id;
            $now = Carbon::now();

            // Persist referral relationship
            $referral = null;
            if (Schema::hasTable('referrals')) {
                $referral = Referral::create([
                    'referrer_user_id' => $referrer->id,
                    'referred_user_id' => $referredUser->id,
                    'referral_code' => $referralCode,
                    'status' => 'pending',
                    'reward_amount' => $rewardAmount,
                    'wallet_ledger_ref' => $ledgerRef,
                ]);
            }

            DB::table('users')
                ->where('id', $referredUser->id)
                ->update(['referrer_id' => $referrer->id]);

            // Credit spendable wallet balance (fundingSource = 'customer', NEVER 'cashback')
            $walletTxId = null;
            if ($rewardAmount > 0) {
                $creditResult = WalletBalanceService::credit(
                    (int) $referrer->id,
                    $rewardAmount,
                    'customer',
                    'referral_credit',
                    'referral',
                    $referral ? (int) $referral->id : (int) $referredUser->id,
                    'Referral bonus for referring customer #' . $referredUser->id,
                    $ledgerRef
                );

                if (empty($creditResult['ok'])) {
                    throw new \RuntimeException('Failed to credit referral reward to referrer wallet.');
                }

                $convRate = Schema::hasTable('systemflag')
                    ? (DB::table('systemflag')->where('name', 'UsdtoInr')->value('value') ?? '80')
                    : '80';

                $walletTxId = DB::table('wallettransaction')->insertGetId([
                    'userId' => $referrer->id,
                    'amount' => $rewardAmount,
                    'isCredit' => true,
                    'transactionType' => 'Referral',
                    'createdBy' => $referrer->id,
                    'modifiedBy' => $referrer->id,
                    'inr_usd_conversion_rate' => $convRate,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($referral) {
                $referral->update([
                    'status' => 'rewarded',
                    'wallet_transaction_id' => $walletTxId,
                    'credited_at' => $now,
                ]);
            }

            Log::info('Referral rewarded', [
                'referral_id' => $referral?->id,
                'referrer_user_id' => $referrer->id,
                'referred_user_id' => $referredUser->id,
                'reward_amount' => $rewardAmount,
                'wallet_transaction_id' => $walletTxId,
            ]);

            return [
                'ok' => true,
                'duplicate' => false,
                'referral_id' => $referral?->id,
                'reward_amount' => $rewardAmount,
                'wallet_transaction_id' => $walletTxId,
            ];
        });
    }

    public function countRewardedReferrals(int $referrerUserId): int
    {
        if (Schema::hasTable('referrals')) {
            return (int) DB::table('referrals')
                ->where('referrer_user_id', $referrerUserId)
                ->where('status', 'rewarded')
                ->count();
        }

        return (int) DB::table('users')
            ->where('referrer_id', $referrerUserId)
            ->count();
    }

    public function getStatsForCustomer(int $customerId): array
    {
        $settings = $this->getSettings();
        $totalReferrals = $this->countRewardedReferrals($customerId);
        $remaining = max(0, $settings['max_user_limit'] - $totalReferrals);

        $allReferralsCount = Schema::hasTable('referrals')
            ? (int) DB::table('referrals')->where('referrer_user_id', $customerId)->count()
            : $totalReferrals;

        $pendingReferralsCount = Schema::hasTable('referrals')
            ? (int) DB::table('referrals')->where('referrer_user_id', $customerId)->where('status', 'pending')->count()
            : 0;

        if (Schema::hasTable('referrals')) {
            $totalRewards = (float) DB::table('referrals')
                ->where('referrer_user_id', $customerId)
                ->where('status', 'rewarded')
                ->sum('reward_amount');
        } elseif (Schema::hasTable('wallettransaction')) {
            $totalRewards = (float) DB::table('wallettransaction')
                ->where('userId', $customerId)
                ->where('transactionType', 'Referral')
                ->where('isCredit', 1)
                ->sum('amount');
        } else {
            $totalRewards = 0.0;
        }

        return [
            'referral_program_enabled' => $settings['enabled'],
            'reward_per_referral' => $settings['reward_amount'],
            'max_referral_limit' => $settings['max_user_limit'],
            'total_referrals' => $allReferralsCount,
            'pending_referrals' => $pendingReferralsCount,
            'total_successful_referrals' => $totalReferrals,
            'remaining_referral_capacity' => $remaining,
            'total_referral_rewards_earned' => round($totalRewards, 2),
        ];
    }
}

