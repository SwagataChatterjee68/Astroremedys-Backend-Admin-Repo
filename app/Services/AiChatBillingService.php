<?php

namespace App\Services;

use App\Jobs\ExpireAiChatSessionJob;
use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\AiAstrologerModel\AiChatHistory;
use App\Models\AiAstrologerModel\AiChatMessage;
use App\Models\AiAstrologerModel\AiChatSession;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Server-authoritative billing, affordability, concurrency locking, and idempotent
 * automatic termination for Astro AI Chat (`ai_chat_histories`, `user_wallets`, `wallettransaction`).
 */
class AiChatBillingService
{
    public const REGISTRY_CACHE_KEY = 'ai_chat_active_registry';

    public static function effectiveRatePerMinute(AiAstrologer $astrologer, int $userId): float
    {
        $isIndia = User::where('id', $userId)
            ->where(function ($q) {
                $q->where('countryCode', '+91')
                    ->orWhere('countryCode', '91');
            })
            ->exists();
        $rawRate = (float) ($astrologer->chat_charge ?? 0);
        if ($rawRate <= 0) {
            return 0.0;
        }
        $rate = $isIndia ? $rawRate : (float) convertusdtoinr($rawRate);
        return max(0.0, round($rate, 2));
    }

    public static function sessionCacheKey(int $userId, int $astrologerId): string
    {
        return "ai_chat_active:{$userId}:{$astrologerId}";
    }

    public static function sessionByIdCacheKey(string $sessionId): string
    {
        return "ai_chat_session_by_id:{$sessionId}";
    }

    public static function startSession(int $userId, int $astrologerId, float $rate, int $maxSeconds, float $walletAmount = 0.0): array
    {
        $now = now();
        $sessionId = 'aichat_' . $userId . '_' . $astrologerId . '_' . $now->timestamp . '_' . Str::lower(Str::random(6));
        $sessionVersion = Str::uuid()->toString();
        $expiresAt = $maxSeconds > 0 ? $now->copy()->addSeconds($maxSeconds) : $now->copy()->addHour();

        $session = [
            'session_id' => $sessionId,
            'session_version' => $sessionVersion,
            'user_id' => $userId,
            'astrologer_id' => $astrologerId,
            'rate' => $rate,
            'initial_wallet' => round($walletAmount, 2),
            'max_seconds' => $maxSeconds,
            'started_at' => $now->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
            'status' => 'active',
            'termination_reason' => null,
            'finalized' => false,
        ];

        $activeKey = self::sessionCacheKey($userId, $astrologerId);
        Cache::put($activeKey, $session, now()->addHours(4));
        Cache::put(self::sessionByIdCacheKey($sessionId), $session, now()->addHours(24));
        self::registerActiveKey($activeKey);
        self::persistSessionStart($session, $now, $expiresAt);

        if ($rate > 0 && $maxSeconds > 0 && config('queue.default', 'sync') !== 'sync') {
            ExpireAiChatSessionJob::dispatch($userId, $astrologerId, $sessionId, $sessionVersion)
                ->delay($expiresAt);
        }

        return $session;
    }

    public static function activeSession(int $userId, int $astrologerId): ?array
    {
        $session = Cache::get(self::sessionCacheKey($userId, $astrologerId));
        if (is_array($session)) {
            return $session;
        }

        if (Schema::hasTable('ai_chat_sessions')) {
            $row = AiChatSession::where('user_id', $userId)
                ->where('ai_astrologer_id', $astrologerId)
                ->where('status', 'active')
                ->where('is_read_only', false)
                ->orderByDesc('id')
                ->first();
            if ($row) {
                return self::sessionRowToArray($row);
            }
        }

        return null;
    }

    public static function getSessionById(string $sessionId): ?array
    {
        $session = Cache::get(self::sessionByIdCacheKey($sessionId));
        if (is_array($session)) {
            return $session;
        }

        if (Schema::hasTable('ai_chat_sessions')) {
            $row = AiChatSession::where('session_id', $sessionId)->first();
            if ($row) {
                return self::sessionRowToArray($row);
            }
        }

        return null;
    }

    private static function persistSessionStart(array $session, Carbon $startedAt, Carbon $expiresAt): void
    {
        if (!Schema::hasTable('ai_chat_sessions')) {
            return;
        }

        AiChatSession::updateOrCreate(
            ['session_id' => $session['session_id']],
            [
                'session_version' => $session['session_version'],
                'user_id' => $session['user_id'],
                'ai_astrologer_id' => $session['astrologer_id'],
                'rate_per_minute' => $session['rate'],
                'initial_wallet' => $session['initial_wallet'],
                'max_seconds' => $session['max_seconds'],
                'started_at' => $startedAt,
                'expires_at' => $expiresAt,
                'status' => 'active',
                'termination_reason' => null,
                'billable_seconds' => 0,
                'deduction' => 0,
                'is_read_only' => false,
            ]
        );
    }

    private static function sessionRowToArray(AiChatSession $row): array
    {
        return [
            'session_id' => $row->session_id,
            'session_version' => $row->session_version,
            'user_id' => (int) $row->user_id,
            'astrologer_id' => (int) $row->ai_astrologer_id,
            'rate' => (float) $row->rate_per_minute,
            'initial_wallet' => (float) $row->initial_wallet,
            'max_seconds' => (int) $row->max_seconds,
            'started_at' => $row->started_at ? $row->started_at->toIso8601String() : null,
            'expires_at' => $row->expires_at ? $row->expires_at->toIso8601String() : null,
            'status' => $row->status,
            'termination_reason' => $row->termination_reason,
            'finalized' => (bool) $row->is_read_only || $row->status !== 'active',
        ];
    }

    public static function persistCustomerMessage(
        string $sessionId,
        int $userId,
        int $astrologerId,
        string $message,
        ?string $idempotencyKey = null
    ): ?AiChatMessage {
        if (!Schema::hasTable('ai_chat_messages') || trim($sessionId) === '') {
            return null;
        }

        $cleanKey = $idempotencyKey !== null && trim($idempotencyKey) !== '' ? trim($idempotencyKey) : null;

        return DB::transaction(function () use ($sessionId, $userId, $astrologerId, $message, $cleanKey) {
            if ($cleanKey !== null) {
                $existing = AiChatMessage::where('user_id', $userId)
                    ->where('ai_astrologer_id', $astrologerId)
                    ->where('session_id', $sessionId)
                    ->where('sender_type', 'customer')
                    ->where('idempotency_key', $cleanKey)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $nextSeq = ((int) AiChatMessage::where('session_id', $sessionId)->max('sequence_no')) + 1;

            return AiChatMessage::create([
                'session_id' => $sessionId,
                'user_id' => $userId,
                'ai_astrologer_id' => $astrologerId,
                'sender_type' => 'customer',
                'message' => $message,
                'sequence_no' => $nextSeq,
                'status' => 'sent',
                'idempotency_key' => $cleanKey,
            ]);
        });
    }

    public static function persistAiReply(
        string $sessionId,
        int $userId,
        int $astrologerId,
        string $reply,
        ?string $idempotencyKey = null,
        array $meta = []
    ): ?AiChatMessage {
        if (!Schema::hasTable('ai_chat_messages') || trim($sessionId) === '' || trim($reply) === '') {
            return null;
        }
        if (array_key_exists('is_complete', $meta) && $meta['is_complete'] === false) {
            return null;
        }

        $cleanKey = $idempotencyKey !== null && trim($idempotencyKey) !== '' ? trim($idempotencyKey) : null;

        return DB::transaction(function () use ($sessionId, $userId, $astrologerId, $reply, $cleanKey, $meta) {
            if ($cleanKey !== null) {
                $existing = AiChatMessage::where('user_id', $userId)
                    ->where('ai_astrologer_id', $astrologerId)
                    ->where('session_id', $sessionId)
                    ->where('sender_type', 'ai')
                    ->where('idempotency_key', $cleanKey)
                    ->first();
                if ($existing) {
                    return $existing;
                }
            }

            $nextSeq = ((int) AiChatMessage::where('session_id', $sessionId)->max('sequence_no')) + 1;

            return AiChatMessage::create([
                'session_id' => $sessionId,
                'user_id' => $userId,
                'ai_astrologer_id' => $astrologerId,
                'sender_type' => 'ai',
                'message' => $reply,
                'sequence_no' => $nextSeq,
                'status' => 'completed',
                'idempotency_key' => $cleanKey,
                'provider' => $meta['provider'] ?? null,
                'model' => $meta['model'] ?? null,
                'prompt_tokens' => isset($meta['prompt_tokens']) ? (int) $meta['prompt_tokens'] : null,
                'output_tokens' => isset($meta['output_tokens']) ? (int) $meta['output_tokens'] : null,
                'total_tokens' => isset($meta['total_tokens']) ? (int) $meta['total_tokens'] : null,
            ]);
        });
    }

    /**
     * Validate whether an AI message request is allowed to proceed.
     * Enforces ownership of any supplied session_id, non-ended status, and remaining wallet/duration.
     */
    public static function validateMessageAccess(
        int $userId,
        int $astrologerId,
        ?string $clientSessionId = null,
        ?int $clientElapsedSeconds = null
    ): array {
        if ($clientSessionId !== null && trim($clientSessionId) !== '') {
            $byId = self::getSessionById(trim($clientSessionId));
            if ($byId) {
                if ((int) ($byId['user_id'] ?? 0) !== $userId) {
                    return [
                        'ok' => false,
                        'http_status' => 403,
                        'reason' => 'forbidden_session',
                        'termination_reason' => 'forbidden_session',
                        'message' => 'You do not have access to this AI chat session.',
                    ];
                }
                if (($byId['status'] ?? '') !== 'active' || !empty($byId['finalized'])) {
                    $walletNow = (float) (DB::table('user_wallets')->where('userId', $userId)->value('amount') ?? 0);
                    return [
                        'ok' => false,
                        'http_status' => 400,
                        'reason' => $byId['termination_reason'] ?? 'session_expired',
                        'termination_reason' => $byId['termination_reason'] ?? 'duration_expired',
                        'session_id' => $byId['session_id'],
                        'session_status' => $byId['status'] ?? 'expired',
                        'should_end' => true,
                        'insufficient_balance' => true,
                        'wallet_balance' => round($walletNow, 2),
                        'remaining_seconds' => 0,
                        'message' => 'AI chat session has ended. Please recharge or start a new session.',
                    ];
                }
            }
        }

        return self::checkOrTerminate($userId, $astrologerId, $clientElapsedSeconds);
    }

    /**
     * Serialize concurrent AI message requests for the same customer+astrologer.
     */
    public static function withMessageLock(int $userId, int $astrologerId, callable $callback)
    {
        $lockKey = "ai_chat_msg_lock:{$userId}:{$astrologerId}";
        $lock = Cache::lock($lockKey, 15);
        if (!$lock->get()) {
            return [
                'lock_busy' => true,
            ];
        }

        try {
            return $callback();
        } finally {
            try {
                $lock->release();
            } catch (\Throwable $e) {
                // Lock TTL ensures release
            }
        }
    }

    /**
     * Check whether the user can continue chatting with the AI astrologer.
     * If wallet is insufficient or server duration expired, auto-finalizes and deducts idempotently.
     */
    public static function checkOrTerminate(int $userId, int $astrologerId, ?int $clientElapsedSeconds = null): array
    {
        $astrologer = AiAstrologer::find($astrologerId);
        if (!$astrologer) {
            return ['ok' => false, 'reason' => 'not_found', 'http_status' => 404];
        }

        $rate = self::effectiveRatePerMinute($astrologer, $userId);
        $wallet = (float) (DB::table('user_wallets')->where('userId', $userId)->value('amount') ?? 0);
        $session = self::activeSession($userId, $astrologerId);

        $elapsed = $clientElapsedSeconds !== null ? max(0, $clientElapsedSeconds) : 0;
        if ($session && !empty($session['started_at'])) {
            $serverElapsed = max(0, Carbon::parse($session['started_at'])->diffInSeconds(now(), false));
            $elapsed = max($elapsed, $serverElapsed);
        }

        if ($rate <= 0) {
            return [
                'ok' => true,
                'session_id' => $session['session_id'] ?? null,
                'session_status' => 'active',
                'rate_per_minute' => 0.0,
                'wallet_balance' => round($wallet, 2),
                'elapsed_seconds' => $elapsed,
                'remaining_seconds' => 3600,
                'server_time' => now()->toIso8601String(),
                'should_end' => false,
            ];
        }

        $affordableMinutes = (int) floor(($wallet + 0.00001) / $rate);
        $maxAffordableSeconds = $affordableMinutes * 60;
        $startedMinutes = $elapsed > 0 ? (int) ceil($elapsed / 60) : 1;
        $requiredAmount = round($startedMinutes * $rate, 2);

        $sessionExpiredByCap = $session && !empty($session['max_seconds']) && $elapsed >= (int) $session['max_seconds'] && ($wallet + 0.00001 < (($startedMinutes + 1) * $rate));
        $exhausted = ($wallet + 0.00001 < $rate)
            || ($elapsed >= $maxAffordableSeconds && $maxAffordableSeconds > 0)
            || ($elapsed > 0 && $wallet + 0.00001 < $requiredAmount)
            || $sessionExpiredByCap;

        if ($exhausted) {
            $terminationReason = ($elapsed >= $maxAffordableSeconds && $maxAffordableSeconds > 0)
                ? 'duration_expired'
                : 'wallet_exhausted';
            $billSeconds = $elapsed > 0 ? min($elapsed, max(60, $maxAffordableSeconds)) : 0;
            $final = $billSeconds > 0
                ? self::finalizeAndDeduct($userId, $astrologerId, $billSeconds, $session['session_id'] ?? null, null, $terminationReason)
                : ['deduction' => 0.0, 'walletAmount' => round($wallet, 2), 'history' => null, 'billable_seconds' => 0];

            if ($billSeconds === 0 && $session) {
                self::markSessionTerminated($session, $terminationReason);
            }

            return [
                'ok' => false,
                'http_status' => 400,
                'reason' => 'insufficient_balance',
                'termination_reason' => $terminationReason,
                'session_id' => $session['session_id'] ?? null,
                'session_status' => 'expired',
                'should_end' => true,
                'insufficient_balance' => true,
                'rate_per_minute' => $rate,
                'elapsed_seconds' => $elapsed,
                'billable_seconds' => $final['billable_seconds'] ?? $billSeconds,
                'remaining_seconds' => 0,
                'deduction' => $final['deduction'],
                'wallet_balance' => $final['walletAmount'],
                'server_time' => now()->toIso8601String(),
                'history' => $final['history'],
            ];
        }

        // If wallet grew mid-session (recharge), update session cap dynamically while preserving started_at
        if ($session && $maxAffordableSeconds > (int) ($session['max_seconds'] ?? 0)) {
            $session['max_seconds'] = $maxAffordableSeconds;
            $newExpiresAt = Carbon::parse($session['started_at'])->addSeconds($maxAffordableSeconds);
            $session['expires_at'] = $newExpiresAt->toIso8601String();
            Cache::put(self::sessionCacheKey($userId, $astrologerId), $session, now()->addHours(4));
            if (!empty($session['session_id'])) {
                Cache::put(self::sessionByIdCacheKey($session['session_id']), $session, now()->addHours(24));
                if (Schema::hasTable('ai_chat_sessions')) {
                    AiChatSession::where('session_id', $session['session_id'])->update([
                        'max_seconds' => $maxAffordableSeconds,
                        'expires_at' => $newExpiresAt,
                    ]);
                }
            }
        }

        return [
            'ok' => true,
            'session_id' => $session['session_id'] ?? null,
            'session_status' => 'active',
            'rate_per_minute' => $rate,
            'wallet_balance' => round($wallet, 2),
            'elapsed_seconds' => $elapsed,
            'remaining_seconds' => max(0, $maxAffordableSeconds - $elapsed),
            'max_affordable_seconds' => $maxAffordableSeconds,
            'expires_at' => $session['expires_at'] ?? now()->addSeconds(max(0, $maxAffordableSeconds - $elapsed))->toIso8601String(),
            'server_time' => now()->toIso8601String(),
            'should_end' => false,
        ];
    }

    /**
     * Terminate a session only if exact session_id and session_version match (prevents stale job interference).
     */
    public static function terminateOnExpiry(int $userId, int $astrologerId, string $sessionId, string $sessionVersion): array
    {
        $session = self::activeSession($userId, $astrologerId);
        if (!$session || ($session['session_id'] ?? '') !== $sessionId || ($session['session_version'] ?? '') !== $sessionVersion) {
            return ['skipped' => true, 'reason' => 'session_mismatch_or_already_ended'];
        }

        return self::checkOrTerminate($userId, $astrologerId);
    }

    /**
     * Scheduler fallback: sweep all active AI chat sessions and terminate any that have expired.
     */
    public static function sweepExpiredSessions(): int
    {
        $keys = Cache::get(self::REGISTRY_CACHE_KEY, []);
        $finalized = 0;
        $remaining = [];
        $checkedPairs = [];

        if (is_array($keys)) {
            foreach ($keys as $key) {
                $session = Cache::get($key);
                if (!is_array($session) || ($session['status'] ?? '') !== 'active') {
                    continue;
                }
                $pairKey = $session['user_id'] . ':' . $session['astrologer_id'];
                $checkedPairs[$pairKey] = true;
                $res = self::checkOrTerminate((int) $session['user_id'], (int) $session['astrologer_id']);
                if (empty($res['ok'])) {
                    $finalized++;
                } else {
                    $remaining[] = $key;
                }
            }
        }

        if (Schema::hasTable('ai_chat_sessions')) {
            $dbActive = AiChatSession::where('status', 'active')
                ->where('is_read_only', false)
                ->get();
            foreach ($dbActive as $row) {
                $pairKey = $row->user_id . ':' . $row->ai_astrologer_id;
                if (isset($checkedPairs[$pairKey])) {
                    continue;
                }
                $checkedPairs[$pairKey] = true;
                $res = self::checkOrTerminate((int) $row->user_id, (int) $row->ai_astrologer_id);
                if (empty($res['ok'])) {
                    $finalized++;
                }
            }
        }

        Cache::put(self::REGISTRY_CACHE_KEY, array_values(array_unique($remaining)), now()->addHours(12));
        return $finalized;
    }

    /**
     * Atomically and idempotently record AI chat history, order_request, wallettransaction,
     * and deduct from user_wallets (never negative). Uses server elapsed time when an active session exists.
     */
    public static function finalizeAndDeduct(
        int $userId,
        int $astrologerId,
        int $actualDurationSeconds,
        ?string $sessionId = null,
        ?int $chatMin = null,
        string $terminationReason = 'customer_ended'
    ): array {
        $astrologer = AiAstrologer::find($astrologerId);
        if (!$astrologer) {
            return ['not_found' => true, 'deduction' => 0.0, 'walletAmount' => 0.0, 'history' => null];
        }

        $session = self::activeSession($userId, $astrologerId);
        $resolvedSessionId = $sessionId ?: ($session['session_id'] ?? null);
        if ($resolvedSessionId) {
            $finalKey = "ai_chat_finalized:{$resolvedSessionId}";
            if ($cached = Cache::get($finalKey)) {
                $walletNow = (float) (DB::table('user_wallets')->where('userId', $userId)->value('amount') ?? 0);
                return [
                    'already_finalized' => true,
                    'session_id' => $resolvedSessionId,
                    'session_status' => 'ended',
                    'termination_reason' => $cached['termination_reason'] ?? $terminationReason,
                    'billable_seconds' => (int) ($cached['billable_seconds'] ?? 0),
                    'deduction' => (float) ($cached['deduction'] ?? 0),
                    'walletAmount' => round($walletNow, 2),
                    'server_time' => now()->toIso8601String(),
                    'history' => AiChatHistory::find($cached['history_id'] ?? 0),
                ];
            }

            if (Schema::hasTable('ai_chat_sessions')) {
                $existingDbSession = AiChatSession::where('session_id', $resolvedSessionId)
                    ->where('user_id', $userId)
                    ->first();
                if ($existingDbSession && ($existingDbSession->is_read_only || $existingDbSession->status !== 'active')) {
                    $walletNow = (float) (DB::table('user_wallets')->where('userId', $userId)->value('amount') ?? 0);
                    return [
                        'already_finalized' => true,
                        'session_id' => $resolvedSessionId,
                        'session_status' => $existingDbSession->status,
                        'termination_reason' => $existingDbSession->termination_reason ?? $terminationReason,
                        'billable_seconds' => (int) $existingDbSession->billable_seconds,
                        'deduction' => (float) $existingDbSession->deduction,
                        'walletAmount' => round($walletNow, 2),
                        'server_time' => now()->toIso8601String(),
                        'history' => $existingDbSession->history_id ? AiChatHistory::find($existingDbSession->history_id) : null,
                    ];
                }
            }
        }

        $rate = self::effectiveRatePerMinute($astrologer, $userId);
        $seconds = max(0, $actualDurationSeconds);
        // Server-authoritative duration when active session exists (ignore client-underreported durations)
        if ($session && !empty($session['started_at']) && (!$sessionId || $sessionId === ($session['session_id'] ?? null))) {
            $serverElapsed = max(0, Carbon::parse($session['started_at'])->diffInSeconds(now(), false));
            $seconds = max($seconds, $serverElapsed);
            if (!empty($session['max_seconds']) && $terminationReason !== 'customer_ended') {
                $seconds = min($seconds, (int) $session['max_seconds']);
            }
        }

        $minutes = $seconds > 0 ? (int) ceil($seconds / 60) : 0;
        $requestedDeduction = round($minutes * $rate, 2);
        $inrUsdRate = (string) (DB::table('systemflag')->where('name', 'UsdtoInr')->value('value') ?? '80');

        $sessionStatus = $terminationReason === 'customer_ended' ? 'ended' : 'expired';
        $hasHistorySessionCols = Schema::hasTable('ai_chat_histories') && Schema::hasColumn('ai_chat_histories', 'session_id');
        $hasSessionsTable = Schema::hasTable('ai_chat_sessions');

        $result = DB::transaction(function () use ($userId, $astrologerId, $seconds, $chatMin, $rate, $requestedDeduction, $inrUsdRate, $resolvedSessionId, $sessionStatus, $terminationReason, $hasHistorySessionCols, $hasSessionsTable) {
            $wallet = DB::table('user_wallets')->where('userId', $userId)->lockForUpdate()->first();
            if (!$wallet) {
                return ['wallet_missing' => true];
            }

            // Another request may have ended and billed this chat while we waited for the wallet.
            if ($hasSessionsTable && $resolvedSessionId) {
                $sessionRow = AiChatSession::where('session_id', $resolvedSessionId)
                    ->where('user_id', $userId)
                    ->lockForUpdate()
                    ->first();
                if ($sessionRow && ($sessionRow->is_read_only || $sessionRow->status !== 'active')) {
                    return ['already_billed' => true];
                }
            }

            $currentBalance = max(0.0, (float) $wallet->amount);
            $actualDeduction = min($currentBalance, $requestedDeduction);
            $newBalance = round($currentBalance, 2);
            if ($actualDeduction > 0) {
                $debit = WalletBalanceService::debitCashbackFirst(
                    $userId,
                    $actualDeduction,
                    'ai_chat',
                    $astrologerId,
                    'Astro AI Chat (' . (int) ceil($seconds / 60) . ' min)',
                    $resolvedSessionId ? 'ai_chat:' . $resolvedSessionId : null
                );
                if (empty($debit['ok'])) {
                    throw new \RuntimeException('AI chat could not be charged.');
                }
                $newBalance = $debit['wallet_balance'];
            }

            $now = Carbon::now();
            $historyData = [
                'user_id' => $userId,
                'ai_astrologer_id' => $astrologerId,
                'chat_duration' => $seconds,
                'chat_min' => $chatMin,
                'chat_rate' => $rate,
                'deduction' => $actualDeduction,
                'is_free' => 0,
                'inr_usd_conversion_rate' => $inrUsdRate,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasHistorySessionCols) {
                $historyData['session_id'] = $resolvedSessionId;
                $historyData['session_status'] = $sessionStatus;
                $historyData['termination_reason'] = $terminationReason;
            }
            $history = AiChatHistory::create($historyData);

            $orderId = DB::table('order_request')->insertGetId([
                'userId' => $userId,
                'orderType' => 'aiChat',
                'totalPayable' => $actualDeduction,
                'orderStatus' => 'Complete',
                'aiAstrologerId' => $astrologerId,
                'totalMin' => $seconds > 0 ? (int) ceil($seconds / 60) : 0,
                'inr_usd_conversion_rate' => $inrUsdRate,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($actualDeduction > 0) {
                DB::table('wallettransaction')->insert([
                    'userId' => $userId,
                    'amount' => $actualDeduction,
                    'isCredit' => false,
                    'transactionType' => 'aiChat',
                    'orderId' => $orderId,
                    'aiAstrologerId' => $astrologerId,
                    'created_at' => $now,
                    'updated_at' => $now,
                    'inr_usd_conversion_rate' => $inrUsdRate,
                ]);
            }

            if ($hasSessionsTable && $resolvedSessionId) {
                AiChatSession::where('session_id', $resolvedSessionId)
                    ->where('user_id', $userId)
                    ->update([
                        'status' => $sessionStatus,
                        'termination_reason' => $terminationReason,
                        'billable_seconds' => $seconds,
                        'deduction' => $actualDeduction,
                        'ended_at' => $now,
                        'history_id' => $history->id,
                        'is_read_only' => true,
                    ]);
            }

            return [
                'history' => $history,
                'billable_seconds' => $seconds,
                'deduction' => $actualDeduction,
                'walletAmount' => $newBalance,
                'server_time' => $now->toIso8601String(),
            ];
        });

        if (!empty($result['wallet_missing'])) {
            return $result;
        }
        if (!empty($result['already_billed'])) {
            // The session row is closed now, so this returns the recorded result.
            return self::finalizeAndDeduct($userId, $astrologerId, $actualDurationSeconds, $resolvedSessionId, $chatMin, $terminationReason);
        }

        if ($resolvedSessionId && !empty($result['history'])) {
            Cache::put("ai_chat_finalized:{$resolvedSessionId}", [
                'history_id' => $result['history']->id,
                'deduction' => $result['deduction'],
                'billable_seconds' => $seconds,
                'termination_reason' => $terminationReason,
            ], now()->addHours(24));
        }

        if ($session) {
            self::markSessionTerminated($session, $terminationReason);
        }

        $result['session_id'] = $resolvedSessionId;
        $result['session_status'] = $terminationReason === 'customer_ended' ? 'ended' : 'expired';
        $result['termination_reason'] = $terminationReason;

        return $result;
    }

    public static function getMyAiAstrologersForCustomer(int $userId): array
    {
        if ($userId <= 0 || !Schema::hasTable('aiastrologers')) {
            return [];
        }

        $stats = [];

        if (Schema::hasTable('ai_chat_sessions')) {
            $sessions = AiChatSession::where('user_id', $userId)
                ->orderByDesc('id')
                ->get();

            foreach ($sessions as $s) {
                $astroId = (int) $s->ai_astrologer_id;
                if (!isset($stats[$astroId])) {
                    $ts = $s->started_at ?? $s->created_at;
                    $stats[$astroId] = [
                        'total_sessions' => 0,
                        'last_session_id' => $s->session_id,
                        'last_session_status' => $s->status,
                        'last_session_at' => $ts ? Carbon::parse($ts)->toIso8601String() : null,
                    ];
                }
                $stats[$astroId]['total_sessions']++;
            }
        }

        if (Schema::hasTable('ai_chat_histories')) {
            $histories = DB::table('ai_chat_histories')
                ->where('user_id', $userId)
                ->orderByDesc('id')
                ->get();

            foreach ($histories as $h) {
                $astroId = (int) $h->ai_astrologer_id;
                if (!isset($stats[$astroId])) {
                    $ts = $h->created_at ?? null;
                    $stats[$astroId] = [
                        'total_sessions' => 1,
                        'last_session_id' => $h->session_id ?? null,
                        'last_session_status' => $h->session_status ?? 'ended',
                        'last_session_at' => $ts ? Carbon::parse($ts)->toIso8601String() : null,
                    ];
                } elseif (!Schema::hasTable('ai_chat_sessions')) {
                    $stats[$astroId]['total_sessions']++;
                }
            }
        }

        if (empty($stats)) {
            return [];
        }

        $astrologers = AiAstrologer::whereIn('id', array_keys($stats))->get()->keyBy('id');
        $items = [];

        foreach ($stats as $astroId => $meta) {
            $astro = $astrologers->get($astroId);
            if (!$astro) {
                continue;
            }
            $profileImage = self::formatAiAstrologerImage($astro->image ?? null);
            $items[] = [
                'ai_astrologer_id' => (int) $astro->id,
                'name' => $astro->name ?? 'Astro AI',
                'profile_image' => $profileImage,
                'rate_per_minute' => self::effectiveRatePerMinute($astro, $userId),
                'total_sessions' => $meta['total_sessions'],
                'last_session_id' => $meta['last_session_id'],
                'last_session_status' => $meta['last_session_status'],
                'last_session_at' => $meta['last_session_at'],
                'is_ai' => true,
            ];
        }

        usort($items, fn ($a, $b) => strcmp((string) ($b['last_session_at'] ?? ''), (string) ($a['last_session_at'] ?? '')));
        return $items;
    }

    public static function formatAiAstrologerImage(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }
        $clean = ltrim($path, '/');
        return Str::startsWith($clean, 'public/') ? asset($clean) : asset('public/' . $clean);
    }

    private static function markSessionTerminated(array $session, string $terminationReason): void
    {
        $status = $terminationReason === 'customer_ended' ? 'ended' : 'expired';
        $session['status'] = $status;
        $session['termination_reason'] = $terminationReason;
        $session['finalized'] = true;

        if (!empty($session['session_id'])) {
            Cache::put(self::sessionByIdCacheKey($session['session_id']), $session, now()->addHours(24));
            if (Schema::hasTable('ai_chat_sessions')) {
                AiChatSession::where('session_id', $session['session_id'])
                    ->where('status', 'active')
                    ->update([
                        'status' => $status,
                        'termination_reason' => $terminationReason,
                        'ended_at' => now(),
                        'is_read_only' => true,
                    ]);
            }
        }
        $activeKey = self::sessionCacheKey((int) $session['user_id'], (int) $session['astrologer_id']);
        Cache::forget($activeKey);
        self::unregisterActiveKey($activeKey);
    }

    private static function registerActiveKey(string $activeKey): void
    {
        $keys = Cache::get(self::REGISTRY_CACHE_KEY, []);
        if (!is_array($keys)) {
            $keys = [];
        }
        if (!in_array($activeKey, $keys, true)) {
            $keys[] = $activeKey;
            Cache::put(self::REGISTRY_CACHE_KEY, $keys, now()->addHours(12));
        }
    }

    private static function unregisterActiveKey(string $activeKey): void
    {
        $keys = Cache::get(self::REGISTRY_CACHE_KEY, []);
        if (!is_array($keys)) {
            return;
        }
        $filtered = array_values(array_filter($keys, fn ($k) => $k !== $activeKey));
        Cache::put(self::REGISTRY_CACHE_KEY, $filtered, now()->addHours(12));
    }
}
