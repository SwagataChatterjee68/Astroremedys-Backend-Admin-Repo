<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Normal-chat free trial ("First Chat Free": the first chat_free_trial.free_seconds, once per customer + astrologer)
 * and the chat billing maths that go with it.
 * Used only by ChatRequestController. Voice and video calls never call this class.
 */
class ChatFreeTrialService
{
    public const LEGACY = 'legacy';
    public const PER_ASTROLOGER = 'per_astrologer';

    private const BILLING_COLUMNS = [
        'active_started_at', 'free_seconds', 'free_trial_applied', 'free_ends_at',
        'rate_snapshot', 'billed_seconds', 'billing_status', 'billed_at',
    ];

    private static ?bool $schemaReady = null;

    /** Both migrations present (checked with queries that also see session temporary tables). */
    public static function schemaReady(): bool
    {
        if (self::$schemaReady === null) {
            try {
                $cols = collect(DB::select('SHOW COLUMNS FROM chatrequest'))->pluck('Field')->all();
                $hasCols = count(array_diff(self::BILLING_COLUMNS, $cols)) === 0;
                $hasTable = $hasCols && DB::select('SELECT 1 FROM customer_astrologer_free_chats LIMIT 1') !== null;
                self::$schemaReady = $hasCols && $hasTable;
            } catch (\Throwable $e) {
                self::$schemaReady = false;
            }
        }
        return self::$schemaReady;
    }

    /** For tests only: forget the cached schema check. */
    public static function resetSchemaCache(): void
    {
        self::$schemaReady = null;
    }

    public static function mode(): string
    {
        if (config('chat_free_trial.mode') !== self::PER_ASTROLOGER) {
            return self::LEGACY;
        }
        if (!self::schemaReady()) {
            Log::warning('CHAT_FREE_TRIAL_MODE=per_astrologer but the chat free-trial migrations have not run; using legacy');
            return self::LEGACY;
        }
        return self::PER_ASTROLOGER;
    }

    public static function freeSeconds(): int
    {
        return (int) config('chat_free_trial.free_seconds', 120);
    }

    public static function maxChatSeconds(): int
    {
        return (int) config('chat_free_trial.max_chat_seconds', 7200);
    }

    /**
     * Per-minute chat rate for this customer, following endChatRequest's existing rules:
     * reportRate ("Chat Charge" in admin), emergency_chat_charge for emergency chats,
     * chat_discount % off for non-emergency chats when isDiscountedPrice is set.
     */
    public static function ratePerMinute(object $astrologer, int $customerId, bool $emergency): float
    {
        $isIndia = DB::table('users')->where('id', $customerId)->where('countryCode', '+91')->exists();

        $rate = $isIndia ? (float) $astrologer->reportRate : (float) convertusdtoinr($astrologer->reportRate);
        if ($emergency) {
            $rate = $isIndia ? (float) $astrologer->emergency_chat_charge : (float) convertinrtousd($astrologer->emergency_chat_charge);
        }
        if (!$emergency && !empty($astrologer->isDiscountedPrice) && (float) $astrologer->chat_discount > 0) {
            $rate -= $rate * (float) $astrologer->chat_discount / 100;
        }

        return round(max(0, $rate), 2);
    }

    /**
     * Total seconds a per_astrologer chat may run: the free seconds (trial only) plus every whole paid minute the
     * wallet balance covers at $rate, capped at max_chat_seconds. The app's requested chat_duration is ignored for
     * paid chats (current apps always ask for 120 s and never extend); it only matters when the rate is 0.
     */
    public static function grantSeconds(bool $trial, float $rate, float $balance, int $requested): int
    {
        $free = $trial ? self::freeSeconds() : 0;
        if ($rate <= 0) {
            return min(max($requested, $free), self::maxChatSeconds());
        }
        $paidMinutes = (int) floor((max(0, $balance) + 0.00001) / $rate);
        return min($free + $paidMinutes * 60, self::maxChatSeconds());
    }

    public static function hasUsedTrial(int $customerId, int $astrologerId): bool
    {
        return DB::table('customer_astrologer_free_chats')
            ->where('user_id', $customerId)
            ->where('astrologer_id', $astrologerId)
            ->exists();
    }

    /**
     * Build a lookup map [astrologerId => true] of astrologers whose First Chat Free
     * has already been used by this customer (or ['__legacy_used__' => true] in legacy mode).
     */
    public static function usedAstrologerMapForCustomer(?int $customerId): array
    {
        $enabled = (int) (DB::table('systemflag')->where('name', 'FirstFreeChat')->value('value') ?? 0) === 1;
        if (!$enabled) {
            return ['__disabled__' => true];
        }
        if (!$customerId || $customerId <= 0) {
            return [];
        }
        if (self::mode() === self::PER_ASTROLOGER) {
            return DB::table('customer_astrologer_free_chats')
                ->where('user_id', $customerId)
                ->pluck('astrologer_id')
                ->mapWithKeys(fn ($id) => [(int) $id => true])
                ->all();
        }
        $legacyUsed = DB::table('chatrequest')->where('userId', $customerId)->where('chatStatus', 'Completed')->exists()
            || DB::table('callrequest')->where('userId', $customerId)->where('callStatus', 'Completed')->exists();
        return $legacyUsed ? ['__legacy_used__' => true] : [];
    }

    public static function isFreeAvailableForAstrologer(?int $customerId, int $astrologerId, ?array $usedMap = null): bool
    {
        $usedMap ??= self::usedAstrologerMapForCustomer($customerId);
        if (!empty($usedMap['__disabled__']) || !empty($usedMap['__legacy_used__'])) {
            return false;
        }
        if (!$customerId || $customerId <= 0) {
            return true;
        }
        return empty($usedMap[$astrologerId]);
    }

    /**
     * Start an accepted NORMAL chat in per_astrologer mode (emergency chats never come here; they keep the legacy
     * path). Must run inside the caller's transaction with the chatrequest row locked.
     *
     * Claims the pair's trial (an insert made atomic by the unique key), fixes the rate and start time, and
     * calculates the final grant. The final grant must equal what the customer was already shown: the value stored
     * when the request was created ("quoted") and sent in the existing pushes. If the wallet now covers less (or the
     * trial was taken by another chat meanwhile), the chat is NOT started: the caller rolls the transaction back,
     * stores the new value, re-sends it and asks the customer to confirm again. A larger grant is limited to the
     * quoted value, so neither side's timer ever changes after the request.
     *
     * @return array{ok: bool, reason?: string, free_trial_applied?: bool, free_seconds?: int, rate?: float, chat_duration?: int, min_amount?: int}
     */
    public static function activate($locked, int $customerId): array
    {
        $now = Carbon::now();
        $astrologerId = (int) $locked->astrologerId;

        $astrologer = DB::table('astrologers')->where('id', $astrologerId)->first();
        $rate = $astrologer ? self::ratePerMinute($astrologer, $customerId, false) : 0.0;

        $trial = DB::table('customer_astrologer_free_chats')->insertOrIgnore([
            'user_id' => $customerId,
            'astrologer_id' => $astrologerId,
            'chat_request_id' => (int) $locked->id,
            'used_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]) === 1;
        $free = $trial ? self::freeSeconds() : 0;

        $wallet = DB::table('user_wallets')->where('userId', $customerId)->lockForUpdate()->first();
        $balance = $wallet ? max(0, (float) $wallet->amount) : 0.0;

        $published = (int) $locked->chat_duration;
        $requested = $published > 0 ? $published : self::freeSeconds();
        $authoritative = self::grantSeconds($trial, $rate, $balance, $requested);
        if (!$trial && $rate > 0 && $authoritative < 60) {
            return ['ok' => false, 'reason' => 'insufficient', 'min_amount' => (int) ceil($rate)];
        }

        // Quoted at request time (per_astrologer request): may only stay equal or shrink → refuse if it shrinks.
        // Not quoted (request made before the switch to per_astrologer): any difference must be re-sent first.
        $quoted = ($locked->billing_status ?? null) === 'quoted';
        if ($quoted ? $authoritative < $published : $authoritative !== $published) {
            return ['ok' => false, 'reason' => 'grant_changed', 'chat_duration' => $authoritative];
        }
        $duration = $quoted ? min($authoritative, $published) : $authoritative;

        $locked->active_started_at = $now->format('Y-m-d H:i:s');
        $locked->free_seconds = $free;
        $locked->free_trial_applied = $trial ? 1 : 0;
        $locked->free_ends_at = $now->copy()->addSeconds($free)->format('Y-m-d H:i:s');
        $locked->rate_snapshot = $rate;
        $locked->billing_status = 'pending';
        $locked->billed_seconds = null;
        $locked->billed_at = null;
        $locked->isFreeSession = $trial ? 1 : 0;
        $locked->chat_duration = $duration;

        return [
            'ok' => true,
            'free_trial_applied' => $trial,
            'free_seconds' => $free,
            'rate' => $rate,
            'chat_duration' => $duration,
        ];
    }

    /** New free-trial / automatic-grant logic applies to normal chats only; emergency chats stay on legacy. */
    public static function appliesTo(bool $emergency): bool
    {
        return !$emergency && self::mode() === self::PER_ASTROLOGER;
    }

    /**
     * Billing figures for a per_astrologer chat at $now. The active time is measured from the server start time and
     * capped at the granted chat_duration.
     *
     * First Chat Free (free_seconds > 0): the free part is never billed; every started minute after it is billed,
     * with no 45-second minimum:  paid_minutes = ceil((active - free_seconds) / 60).
     *   120 s -> 0, 121 s -> 1, 150 s -> 1, 180 s -> 1, 181 s -> 2, 250 s -> 3, 600 s -> 8 minutes.
     *
     * Every other chat (free_seconds = 0): unchanged existing rule, minutes = round(seconds / 60), nothing charged
     * under 45 seconds.
     */
    public static function quote(object $chat, Carbon $now): array
    {
        $start = Carbon::parse($chat->active_started_at);
        $elapsed = max(0, $start->diffInSeconds($now, false));
        $active = (int) min($elapsed, (int) $chat->chat_duration);
        $free = (int) $chat->free_seconds;
        $billable = max(0, $active - $free);
        $rate = (float) $chat->rate_snapshot;

        if ($free > 0) {
            $minutes = $billable > 0 ? intdiv($billable + 30, 60) : 0;
            $charge = round($minutes * $rate, 2);
        } else {
            $minutes = $billable > 0 ? intdiv($billable + 30, 60) : 0;
            $charge = $billable >= 45 ? round($minutes * $rate, 2) : 0.0;
        }

        return [
            'elapsed_seconds' => (int) $elapsed,
            'active_seconds' => $active,
            'free_seconds' => $free,
            'billable_seconds' => $billable,
            'billable_minutes' => $minutes,
            'total_minutes' => (int) round($active / 60),
            'rate' => $rate,
            'charge' => $charge,
        ];
    }
}
