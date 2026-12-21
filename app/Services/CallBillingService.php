<?php

namespace App\Services;

use App\Models\AstrologerModel\Astrologer;
use App\Models\ProfileBoost;
use App\Models\ProfileBoosted;
use App\Models\UserModel\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Authoritative server-side call timer, incremental per-minute ledger billing,
 * Agora server-side termination, and idempotent call finalizer.
 */
class CallBillingService
{
    /** Test seam for Agora REST kick: callable(string $channelName, int $callId): array */
    public static $agoraKicker = null;

    public static function hasLifecycleColumns(): bool
    {
        return Schema::hasColumn('callrequest', 'call_started_at');
    }

    public static function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $mins = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;
        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $mins, $secs);
        }
        return sprintf('%02d:%02d', $mins, $secs);
    }

    /**
     * Effective per-minute rate for an instant call (preserves audio, video, emergency, discount, and USD/INR rules).
     */
    public static function effectiveRatePerMinute(object $astrologer, int $customerId, int $callType, bool $isEmergency): float
    {
        $isIndian = User::where('id', $customerId)->where('countryCode', '=', '+91')->exists();
        if ($callType === 11) {
            $rate = $isIndian ? ($astrologer->videoCallRate ?? 0) : convertusdtoinr($astrologer->videoCallRate_usd ?? 0);
            if ($isEmergency) {
                $rate = $isIndian ? ($astrologer->emergency_video_charge ?? 0) : convertinrtousd($astrologer->emergency_video_charge ?? 0);
            }
            $discount = (float) ($astrologer->video_discount ?? 0);
        } else {
            $rate = $isIndian ? ($astrologer->charge ?? 0) : convertusdtoinr($astrologer->charge_usd ?? 0);
            if ($isEmergency) {
                $rate = $isIndian ? ($astrologer->emergency_audio_charge ?? 0) : convertinrtousd($astrologer->emergency_audio_charge ?? 0);
            }
            $discount = (float) ($astrologer->audio_discount ?? 0);
        }

        $rate = (float) $rate;
        if (!empty($astrologer->isDiscountedPrice) && !$isEmergency) {
            $rate -= $rate * $discount / 100;
        }

        return max(0.0, round($rate, 2));
    }

    /**
     * Compute platform commission % for a call (preserves boost, astrologer custom commission, and system CallCommission).
     */
    public static function resolveCommissionPercent(int $astrologerId): float
    {
        $getBoostProfile = ProfileBoosted::where('astrologer_id', $astrologerId)
            ->where('boosted_datetime', '>=', Carbon::now()->subHours(24))
            ->first();

        if ($getBoostProfile) {
            $boostCommission = ProfileBoost::first();
            return (float) ($boostCommission->call_commission ?? 0);
        }

        $commission = DB::table('commissions')
            ->where('commissionTypeId', '=', '2')
            ->where('astrologerId', '=', $astrologerId)
            ->first();

        if ($commission) {
            return (float) ($commission->commission ?? 0);
        }

        return (float) (DB::table('systemflag')->where('name', 'CallCommission')->value('value') ?? 0);
    }

    /**
     * Authoritative elapsed seconds since call_started_at. Returns 0 before the call is active.
     */
    public static function connectedSeconds(object $call): int
    {
        $startRaw = $call->call_started_at ?? null;
        if (empty($startRaw)) {
            return 0;
        }

        $start = Carbon::parse($startRaw);
        $end = !empty($call->call_ended_at) ? Carbon::parse($call->call_ended_at) : Carbon::now();

        return max(0, $start->diffInSeconds($end, false));
    }

    /**
     * Authoritative billing & timer snapshot for both Customer and Astrologer apps.
     */
    public static function billingSnapshot(object $call, bool $includeCustomerWallet = false): array
    {
        $connectedSeconds = self::connectedSeconds($call);
        $billableMinutes = $connectedSeconds > 0 ? intdiv($connectedSeconds + 30, 60) : 0;
        $billedMinutes = (int) ($call->billed_minutes ?? $call->totalMin ?? 0);
        $totalCharged = (float) ($call->deduction ?? 0);

        $astrologer = DB::table('astrologers')->where('id', $call->astrologerId)->first();
        $isFree = !empty($call->isFreeSession) && empty($call->is_emergency);
        $rate = ($astrologer && !$isFree)
            ? self::effectiveRatePerMinute($astrologer, (int) $call->userId, (int) $call->call_type, !empty($call->is_emergency))
            : 0.0;

        $walletBalance = (float) (DB::table('user_wallets')->where('userId', $call->userId)->value('amount') ?? 0);
        $isActive = in_array($call->callStatus, ['Pending', 'Accepted', 'Confirmed'], true);
        $nextMinuteEligible = $isActive && ($isFree || $rate <= 0 || ($walletBalance + 0.00001 >= $rate));

        $payload = [
            'callId' => (int) $call->id,
            'callStatus' => (string) $call->callStatus,
            'callType' => (int) $call->call_type === 11 ? 'video' : 'audio',
            'call_type' => (int) $call->call_type,
            'callMethod' => (string) ($call->call_method ?? 'agora'),
            'channelName' => $call->channelName ?? null,
            'requestedAt' => !empty($call->requested_at) ? Carbon::parse($call->requested_at)->toIso8601String() : null,
            'acceptedAt' => !empty($call->accepted_at) ? Carbon::parse($call->accepted_at)->toIso8601String() : null,
            'callStartedAt' => !empty($call->call_started_at) ? Carbon::parse($call->call_started_at)->toIso8601String() : null,
            'callEndedAt' => !empty($call->call_ended_at) ? Carbon::parse($call->call_ended_at)->toIso8601String() : null,
            'serverTime' => Carbon::now()->toIso8601String(),
            'connectedSeconds' => $connectedSeconds,
            'formattedDuration' => self::formatDuration($connectedSeconds),
            'billableMinutes' => $billableMinutes,
            'billedMinutes' => $billedMinutes,
            'ratePerMinute' => $rate,
            'totalChargedAmount' => round($totalCharged, 2),
            'billingStatus' => $call->callStatus === 'Completed' ? 'completed' : ($isActive ? 'active' : 'closed'),
            'terminationReason' => $call->termination_reason ?? null,
            'endedBy' => $call->ended_by ?? null,
            'nextMinuteEligible' => $nextMinuteEligible,
        ];

        if ($includeCustomerWallet) {
            $payload['customerWalletBalance'] = round($walletBalance, 2);
        }

        return $payload;
    }

    /**
     * Bill one minute idempotently inside an already-locked transaction (callrequest + customer user_wallets locked).
     * Returns ['billed' => bool, 'insufficient' => bool, 'amount' => float, 'astrologer_amount' => float, 'admin_amount' => float].
     */
    private static function billSingleMinuteInTx(
        object $callData,
        int $minuteNumber,
        float $rate,
        float $commissionPercent,
        string $inrUsdRate,
        Carbon $now
    ): array {
        if (Schema::hasTable('call_billing_ledger')) {
            $exists = DB::table('call_billing_ledger')
                ->where('callId', $callData->id)
                ->where('minute_number', $minuteNumber)
                ->exists();
            if ($exists) {
                return ['billed' => false, 'duplicate' => true, 'insufficient' => false, 'amount' => 0.0, 'astrologer_amount' => 0.0, 'admin_amount' => 0.0];
            }
        }

        $walletRow = DB::table('user_wallets')->where('userId', $callData->userId)->lockForUpdate()->first();
        $splitCols = WalletBalanceService::hasSplitColumns();
        $walletNow = $walletRow
            ? ($splitCols
                ? (float) ($walletRow->customer_funded_balance ?? 0) + (float) ($walletRow->cashback_balance ?? 0)
                : (float) ($walletRow->amount ?? 0))
            : 0.0;
        if ($splitCols && $walletRow && (float) ($walletRow->customer_funded_balance ?? 0) == 0.0 && (float) ($walletRow->cashback_balance ?? 0) == 0.0 && (float) ($walletRow->amount ?? 0) > 0) {
            $walletNow = (float) $walletRow->amount;
        }

        if ($walletNow + 0.00001 < $rate) {
            return ['billed' => false, 'duplicate' => false, 'insufficient' => true, 'amount' => 0.0, 'astrologer_amount' => 0.0, 'admin_amount' => 0.0];
        }

        $adminAmount = round(($commissionPercent * $rate) / 100, 2);
        $astroAmount = round($rate - $adminAmount, 2);

        if (Schema::hasTable('call_billing_ledger')) {
            $inserted = DB::table('call_billing_ledger')->insertOrIgnore([
                'callId' => (int) $callData->id,
                'userId' => (int) $callData->userId,
                'astrologerId' => (int) $callData->astrologerId,
                'minute_number' => $minuteNumber,
                'amount' => $rate,
                'astrologer_amount' => $astroAmount,
                'admin_amount' => $adminAmount,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            if ($inserted === 0) {
                return ['billed' => false, 'duplicate' => true, 'insufficient' => false, 'amount' => 0.0, 'astrologer_amount' => 0.0, 'admin_amount' => 0.0];
            }
        }

        $serviceType = ((int) ($callData->call_type ?? 10) === 11) ? 'video_call' : 'audio_call';
        $debitRes = WalletBalanceService::debitCashbackFirst(
            (int) $callData->userId,
            $rate,
            $serviceType,
            (int) $callData->id,
            ucfirst(str_replace('_', ' ', $serviceType)) . ' #' . $callData->id . ' (Min ' . $minuteNumber . ')',
            'call_debit:' . $callData->id . ':m' . $minuteNumber
        );
        if (empty($debitRes['ok'])) {
            return ['billed' => false, 'duplicate' => false, 'insufficient' => true, 'amount' => 0.0, 'astrologer_amount' => 0.0, 'admin_amount' => 0.0];
        }

        $astroUserId = $callData->astrologerUserId ?? DB::table('astrologers')->where('id', $callData->astrologerId)->value('userId');
        if ($astroUserId) {
            $astroWallet = DB::table('user_wallets')->where('userId', $astroUserId)->lockForUpdate()->first();
            if ($astroWallet) {
                $newAstroAmt = round((float) $astroWallet->amount + $astroAmount, 2);
                $astroUpdate = [
                    'amount' => $newAstroAmt,
                    'modifiedBy' => $callData->userId,
                ];
                if ($splitCols) {
                    $astroUpdate['customer_funded_balance'] = round((float) ($astroWallet->customer_funded_balance ?? 0) + $astroAmount, 2);
                }
                DB::table('user_wallets')->where('id', $astroWallet->id)->update($astroUpdate);
            } else {
                $astroInsert = [
                    'userId' => $astroUserId,
                    'amount' => $astroAmount,
                    'createdBy' => $callData->userId,
                    'modifiedBy' => $callData->userId,
                ];
                if ($splitCols) {
                    $astroInsert['customer_funded_balance'] = $astroAmount;
                    $astroInsert['cashback_balance'] = 0.00;
                }
                DB::table('user_wallets')->insert($astroInsert);
            }
        }

        $transactionType = ((int) $callData->call_type === 11) ? 'VideoCall' : 'Call';
        $hasCallIdCol = Schema::hasColumn('wallettransaction', 'callId');
        $hasCreatedByCol = Schema::hasColumn('wallettransaction', 'createdBy');

        $debitRow = [
            'userId' => $callData->userId,
            'amount' => $rate,
            'isCredit' => false,
            'transactionType' => $transactionType,
            'orderId' => null,
            'astrologerId' => $callData->astrologerId,
            'created_at' => $now,
            'updated_at' => $now,
            'inr_usd_conversion_rate' => $inrUsdRate,
        ];
        $creditRow = [
            'userId' => $astroUserId,
            'amount' => $astroAmount,
            'isCredit' => true,
            'transactionType' => $transactionType,
            'orderId' => null,
            'astrologerId' => $callData->astrologerId,
            'created_at' => $now,
            'updated_at' => $now,
            'inr_usd_conversion_rate' => $inrUsdRate,
        ];
        if ($hasCallIdCol) {
            $debitRow['callId'] = $callData->id;
            $creditRow['callId'] = $callData->id;
        }
        if ($hasCreatedByCol) {
            $debitRow['createdBy'] = $callData->userId;
            $creditRow['createdBy'] = $callData->userId;
        }

        DB::table('wallettransaction')->insert([$debitRow, $creditRow]);

        return [
            'billed' => true,
            'duplicate' => false,
            'insufficient' => false,
            'amount' => $rate,
            'astrologer_amount' => $astroAmount,
            'admin_amount' => $adminAmount,
        ];
    }

    /**
     * Incrementally bill started minutes for an active call and auto-terminate when wallet is exhausted.
     */
    public static function processActiveCall(int $callId): array
    {
        $call = DB::table('callrequest')->where('id', $callId)->first();
        if (!$call || !in_array($call->callStatus, ['Accepted', 'Confirmed'], true)) {
            return ['status' => 'skipped'];
        }

        if (empty($call->call_started_at)) {
            return ['status' => 'not_started'];
        }

        $elapsed = self::connectedSeconds($call);
        $isFree = !empty($call->isFreeSession) && empty($call->is_emergency);

        if ($isFree) {
            $maxFree = max(60, (int) ($call->call_duration ?? 60));
            if ($elapsed >= $maxFree) {
                return self::finalizeCall($callId, 'system', 'free_session_ended');
            }
            return ['status' => 'active', 'elapsed' => $elapsed];
        }

        $astrologer = DB::table('astrologers')->where('id', $call->astrologerId)->first();
        if (!$astrologer) {
            return ['status' => 'missing_astrologer'];
        }

        $rate = self::effectiveRatePerMinute($astrologer, (int) $call->userId, (int) $call->call_type, !empty($call->is_emergency));
        if ($rate <= 0) {
            return ['status' => 'zero_rate', 'elapsed' => $elapsed];
        }

        // 30s threshold rounding: 0-29s => 0 min, 30-89s (1m 29s) => 1 min, 90s (1m 30s)-149s => 2 min, etc.
        $startedMinutes = $elapsed > 0 ? intdiv($elapsed + 30, 60) : 0;
        $commissionPercent = self::resolveCommissionPercent((int) $call->astrologerId);
        $inrUsdRate = (string) (DB::table('systemflag')->where('name', 'UsdtoInr')->value('value') ?? '1');

        $outcome = DB::transaction(function () use ($callId, $startedMinutes, $rate, $commissionPercent, $inrUsdRate) {
            $locked = DB::table('callrequest')
                ->join('astrologers', 'astrologers.id', '=', 'callrequest.astrologerId')
                ->where('callrequest.id', $callId)
                ->select('callrequest.*', 'astrologers.userId as astrologerUserId')
                ->lockForUpdate()
                ->first();

            if (!$locked || !in_array($locked->callStatus, ['Accepted', 'Confirmed'], true)) {
                return ['inactive' => true];
            }

            $now = Carbon::now();
            $exhausted = false;
            $billedCount = (int) ($locked->billed_minutes ?? 0);
            $totalDeduction = (float) ($locked->deduction ?? 0);
            $totalAstro = (float) ($locked->deductionFromAstrologer ?? 0);

            for ($m = 1; $m <= $startedMinutes; $m++) {
                $step = self::billSingleMinuteInTx($locked, $m, $rate, $commissionPercent, $inrUsdRate, $now);
                if (!empty($step['insufficient'])) {
                    $exhausted = true;
                    break;
                }
                if (!empty($step['billed'])) {
                    $billedCount = max($billedCount, $m);
                    $totalDeduction = round($totalDeduction + $step['amount'], 2);
                    $totalAstro = round($totalAstro + $step['astrologer_amount'], 2);
                }
            }

            // Re-check wallet balance at exact full-minute boundary (e.g. elapsed == 360s after 6th minute billed)
            $walletNow = (float) (DB::table('user_wallets')->where('userId', $locked->userId)->lockForUpdate()->value('amount') ?? 0);
            $elapsedNow = self::connectedSeconds($locked);
            if ($billedCount > 0 && $elapsedNow >= ($billedCount * 60) && ($walletNow + 0.00001 < $rate)) {
                $exhausted = true;
            }

            if (self::hasLifecycleColumns()) {
                DB::table('callrequest')->where('id', $callId)->update([
                    'billed_minutes' => $billedCount,
                    'totalMin' => $billedCount,
                    'deduction' => $totalDeduction,
                    'deductionFromAstrologer' => $totalAstro,
                    'rate_per_minute' => $rate,
                    'callRate' => $rate,
                    'last_billed_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return [
                'exhausted' => $exhausted,
                'billedMinutes' => $billedCount,
                'walletRemaining' => $walletNow,
            ];
        });

        if (!empty($outcome['inactive'])) {
            return ['status' => 'skipped'];
        }

        if (!empty($outcome['exhausted'])) {
            return self::finalizeCall($callId, 'system', 'insufficient_balance');
        }

        return ['status' => 'active', 'elapsed' => $elapsed, 'billedMinutes' => $outcome['billedMinutes'] ?? 0];
    }

    /**
     * Attempt server-side Agora channel termination (Kicking Rule REST API).
     */
    public static function agoraServerKick(?string $channelName, int $callId): array
    {
        if (empty($channelName)) {
            return ['ok' => false, 'reason' => 'missing_channel'];
        }

        if (self::$agoraKicker) {
            return (array) call_user_func(self::$agoraKicker, $channelName, $callId);
        }

        $appId = (string) (config('services.agora.app_id') ?: DB::table('systemflag')->where('name', 'AgoraAppId')->value('value'));
        $customerId = (string) env('AGORA_CUSTOMER_ID', '');
        $customerSecret = (string) env('AGORA_CUSTOMER_SECRET', '');

        if ($appId === '' || $customerId === '' || $customerSecret === '') {
            Log::warning('Agora server kick skipped: AGORA_CUSTOMER_ID or AGORA_CUSTOMER_SECRET not configured', ['callId' => $callId]);
            return ['ok' => false, 'reason' => 'missing_agora_rest_credentials'];
        }

        try {
            $resp = Http::withBasicAuth($customerId, $customerSecret)
                ->timeout(5)
                ->post('https://api.agora.io/dev/v1/kicking-rule', [
                    'appid' => $appId,
                    'cname' => $channelName,
                    'time' => 1,
                    'privileges' => ['join_channel'],
                ]);

            return [
                'ok' => $resp->successful(),
                'status' => $resp->status(),
                'body' => $resp->json(),
            ];
        } catch (\Throwable $e) {
            Log::warning('Agora server kick failed', ['callId' => $callId, 'error' => class_basename($e)]);
            return ['ok' => false, 'reason' => $e->getMessage()];
        }
    }

    /**
     * Single idempotent finalizer for manual endCall (customer/astrologer) and automatic wallet exhaustion.
     */
    public static function finalizeCall(
        int $callId,
        string $endedBy,
        string $terminationReason,
        ?string $sId = null,
        ?string $sId1 = null
    ): array {
        $result = DB::transaction(function () use ($callId, $endedBy, $terminationReason, $sId, $sId1) {
            $callData = DB::table('callrequest')
                ->join('astrologers', 'astrologers.id', '=', 'callrequest.astrologerId')
                ->join('users', 'users.id', '=', 'callrequest.userId')
                ->where('callrequest.id', '=', $callId)
                ->select(
                    'callrequest.*',
                    'users.name',
                    'astrologers.name as astrologerName',
                    'astrologers.userId as astrologerUserId'
                )
                ->lockForUpdate()
                ->first();

            if (!$callData) {
                return ['not_found' => true];
            }

            if ($callData->callStatus === 'Completed') {
                $walletNow = (float) (DB::table('user_wallets')->where('userId', $callData->userId)->value('amount') ?? 0);
                return [
                    'already_completed' => true,
                    'deduction' => (float) ($callData->deduction ?? 0),
                    'connectedSeconds' => (int) ($callData->duration_seconds ?? self::connectedSeconds($callData)),
                    'walletRemaining' => round($walletNow, 2),
                    'call' => $callData,
                ];
            }

            if (!in_array($callData->callStatus, ['Accepted', 'Confirmed'], true)) {
                return ['inactive' => true, 'call' => $callData];
            }

            $now = Carbon::now();
            $start = !empty($callData->call_started_at)
                ? Carbon::parse($callData->call_started_at)
                : Carbon::parse($callData->created_at ?? $callData->updated_at ?? $now);

            $totalSeconds = !empty($callData->call_started_at)
                ? max(0, $start->diffInSeconds($now, false))
                : (($callData->callStatus === 'Confirmed') ? max(0, $start->diffInSeconds($now, false)) : 0);

            if (!empty($callData->call_duration) && (int) $callData->call_duration > 0 && $totalSeconds > (int) $callData->call_duration) {
                // Allow up to actual elapsed when connected, capped only by max_instant_call_seconds
                $maxSec = (int) config('calls.max_instant_call_seconds', 7200);
                if ($totalSeconds > $maxSec) {
                    $totalSeconds = $maxSec;
                }
            }

            $totalMin = $totalSeconds > 0
                ? (empty($callData->IsSchedule) ? intdiv($totalSeconds + 30, 60) : (int) round($totalSeconds / 60))
                : 0;

            $astrologer = Astrologer::where('id', '=', $callData->astrologerId)->first();
            $isFree = !empty($callData->isFreeSession) && empty($callData->is_emergency);
            $chargeAmount = ($astrologer && !$isFree)
                ? self::effectiveRatePerMinute($astrologer, (int) $callData->userId, (int) $callData->call_type, !empty($callData->is_emergency))
                : 0.0;

            $commissionPercent = self::resolveCommissionPercent((int) $callData->astrologerId);
            $inrUsdRate = (string) (DB::table('systemflag')->where('name', 'UsdtoInr')->value('value') ?? '1');

            $deduction = (float) ($callData->deduction ?? 0);
            $astrologerCommission = (float) ($callData->deductionFromAstrologer ?? 0);
            $adminCommissionTotal = max(0.0, round($deduction - $astrologerCommission, 2));
            $billedMinutes = (int) ($callData->billed_minutes ?? 0);

            // Bill any remaining started minutes not yet in call_billing_ledger (never double-bills!)
            if (!$isFree && $chargeAmount > 0 && $totalMin > 0) {
                for ($m = 1; $m <= $totalMin; $m++) {
                    $step = self::billSingleMinuteInTx($callData, $m, $chargeAmount, $commissionPercent, $inrUsdRate, $now);
                    if (!empty($step['insufficient'])) {
                        break;
                    }
                    if (!empty($step['billed'])) {
                        $billedMinutes = max($billedMinutes, $m);
                        $deduction = round($deduction + $step['amount'], 2);
                        $astrologerCommission = round($astrologerCommission + $step['astrologer_amount'], 2);
                        $adminCommissionTotal = round($adminCommissionTotal + $step['admin_amount'], 2);
                    }
                }
            }

            if (Schema::hasTable('call_billing_ledger')) {
                $ledgerAgg = DB::table('call_billing_ledger')
                    ->where('callId', $callId)
                    ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount),0) as total_amt, COALESCE(SUM(astrologer_amount),0) as astro_amt, COALESCE(SUM(admin_amount),0) as admin_amt')
                    ->first();
                if ($ledgerAgg && (int) $ledgerAgg->cnt > 0) {
                    $billedMinutes = (int) $ledgerAgg->cnt;
                    $deduction = round((float) $ledgerAgg->total_amt, 2);
                    $astrologerCommission = round((float) $ledgerAgg->astro_amt, 2);
                    $adminCommissionTotal = round((float) $ledgerAgg->admin_amt, 2);
                }
            }

            if ($billedMinutes > 0 && $astrologer) {
                DB::table('astrologers')
                    ->where('id', $astrologer->id)
                    ->update(['totalOrder' => ((int) ($astrologer->totalOrder ?? 0)) + 1]);

                $existingOrder = DB::table('order_request')->where('callId', $callId)->first();
                if (!$existingOrder) {
                    $orderId = DB::table('order_request')->insertGetId([
                        'userId' => $callData->userId,
                        'astrologerId' => $callData->astrologerId,
                        'orderType' => 'call',
                        'totalPayable' => $deduction,
                        'orderStatus' => 'Complete',
                        'totalMin' => $billedMinutes,
                        'callId' => $callId,
                        'inr_usd_conversion_rate' => $inrUsdRate,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    DB::table('admin_get_commissions')->insert([
                        'commissionTypeId' => 2,
                        'amount' => $adminCommissionTotal,
                        'commissionId' => null,
                        'orderId' => $orderId,
                        'createdBy' => $callData->astrologerUserId,
                        'modifiedBy' => $callData->astrologerUserId,
                        'inr_usd_conversion_rate' => $inrUsdRate,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            $updateFields = [
                'totalMin' => $billedMinutes,
                'callStatus' => 'Completed',
                'deduction' => $deduction,
                'callRate' => !$isFree ? $chargeAmount : 0,
                'deductionFromAstrologer' => $astrologerCommission,
                'sId' => $sId,
                'sId1' => $sId1,
                'inr_usd_conversion_rate' => $inrUsdRate,
                'updated_at' => $now,
            ];
            if (self::hasLifecycleColumns()) {
                $updateFields['call_ended_at'] = $now;
                $updateFields['duration_seconds'] = $totalSeconds;
                $updateFields['rate_per_minute'] = !$isFree ? $chargeAmount : 0;
                $updateFields['termination_reason'] = $terminationReason;
                $updateFields['ended_by'] = $endedBy;
                $updateFields['billed_minutes'] = $billedMinutes;
                $updateFields['last_billed_at'] = $now;
                if (empty($callData->call_started_at) && $callData->callStatus === 'Confirmed') {
                    $updateFields['call_started_at'] = $start;
                }
            }

            DB::table('callrequest')->where('id', '=', $callId)->update($updateFields);

            $freshCall = DB::table('callrequest')->where('id', $callId)->first();
            $walletRemaining = (float) (DB::table('user_wallets')->where('userId', $callData->userId)->value('amount') ?? 0);

            return [
                'completed' => true,
                'deduction' => $deduction,
                'astrologerEarning' => $astrologerCommission,
                'ratePerMinute' => !$isFree ? $chargeAmount : 0.0,
                'billableMinutes' => $billedMinutes,
                'connectedSeconds' => $totalSeconds,
                'walletRemaining' => round($walletRemaining, 2),
                'call' => $freshCall,
                'astrologerId' => (int) $callData->astrologerId,
            ];
        });

        if (!empty($result['completed']) && !empty($result['call'])) {
            $agoraKick = self::agoraServerKick($result['call']->channelName ?? null, $callId);
            $result['agoraKick'] = $agoraKick;

            try {
                DB::table('astrologers')
                    ->where('id', $result['astrologerId'])
                    ->update(['callStatus' => 'Online', 'chatStatus' => 'Online', 'updated_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning('Call finalize: astrologer status reset failed', ['callId' => $callId, 'error' => class_basename($e)]);
            }

            CallEventNotifier::notifyCallEnded(
                $result['call'],
                $terminationReason,
                $endedBy,
                (float) ($result['deduction'] ?? 0),
                (int) ($result['connectedSeconds'] ?? 0)
            );
        }

        return $result;
    }
}
