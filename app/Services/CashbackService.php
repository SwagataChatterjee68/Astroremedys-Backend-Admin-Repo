<?php

namespace App\Services;

use App\Models\CashbackSetting;
use App\Models\CashbackTransaction;
use App\Models\ConsultationBooking;
use App\Models\PujaOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized, server-authoritative Cashback engine for Astro Shop, Puja, Expert Reiki, and Consultation.
 */
class CashbackService
{
    public const SERVICES = [
        'astro_shop' => 'Astro Shop',
        'puja' => 'Puja',
        'reiki' => 'Expert Reiki',
        'consultation' => 'Consultation with Expert',
    ];

    public static function getSetting(string $serviceKey): ?CashbackSetting
    {
        if (!Schema::hasTable('cashback_settings')) {
            return null;
        }
        return CashbackSetting::where('service_key', $serviceKey)->first();
    }

    public static function calculateCashback(float $eligibleAmount, float $percentage, float $minOrderAmount = 0.0): float
    {
        if ($eligibleAmount <= 0 || $percentage <= 0) {
            return 0.0;
        }
        if ($minOrderAmount > 0 && $eligibleAmount + 0.00001 < $minOrderAmount) {
            return 0.0;
        }
        $eligiblePaise = WalletBalanceService::toPaise($eligibleAmount);
        $basisPoints = (int) round(min(100.0, max(0.0, $percentage)) * 100);
        $cashbackPaise = (int) round(($eligiblePaise * $basisPoints) / 10000);
        return WalletBalanceService::toRupees($cashbackPaise);
    }

    /** Consultation / Reiki price the customer paid without GST, after the promo discount. */
    public static function bookingPriceBeforeGst(ConsultationBooking $booking): float
    {
        $price = (float) $booking->getRawOriginal('amount');
        if ($price > 0) {
            return max(0.0, round($price - (float) $booking->getRawOriginal('coupon_discount'), 2));
        }

        return max(0.0, round((float) $booking->getRawOriginal('total_amount') - (float) $booking->getRawOriginal('gst'), 2));
    }

    /**
     * Puja price the customer paid without GST, after the promo discount.
     *
     * A puja booked at an astrologer's price is saved with 18% GST already inside
     * order_price (PromoCodeService::resolveServerAmount). Packages and pujas sold at
     * their own puja_price are charged without adding GST.
     */
    public static function pujaPriceBeforeGst(PujaOrder $order): float
    {
        $paid = (float) $order->getRawOriginal('order_price');
        $total = (float) $order->getRawOriginal('order_total_price');
        if ($paid <= 0) {
            $paid = $total;
        }
        $gstIsSeparate = $total - $paid > 0.01;
        if ($gstIsSeparate || (int) $order->getRawOriginal('package_id') > 0) {
            return max(0.0, round($paid, 2));
        }

        $fullPrice = (float) ($order->getRawOriginal('original_amount') ?: $paid);
        $ownPrice = (float) DB::table('pujas')->where('id', (int) $order->getRawOriginal('puja_id'))->value('puja_price');
        if ($ownPrice > 0 && abs($fullPrice - $ownPrice) <= 0.01) {
            return max(0.0, round($paid, 2));
        }

        return max(0.0, round($paid / 1.18, 2));
    }

    /**
     * Credit cashback idempotently upon authoritative service completion.
     * Never trusts client-supplied percentages or amounts.
     */
    public static function creditForService(
        int $userId,
        string $serviceKey,
        int $referenceId,
        float $eligibleAmount,
        ?string $description = null
    ): array {
        if ($userId <= 0 || $referenceId <= 0 || $eligibleAmount <= 0) {
            return ['credited' => false, 'reason' => 'invalid_input'];
        }

        $setting = self::getSetting($serviceKey);
        if (!$setting || !$setting->is_enabled || (float) $setting->percentage <= 0) {
            return ['credited' => false, 'reason' => 'cashback_disabled'];
        }

        $percentage = (float) $setting->percentage;
        $minOrderAmount = (float) ($setting->min_order_amount ?? 0);
        if ($minOrderAmount > 0 && $eligibleAmount + 0.00001 < $minOrderAmount) {
            return ['credited' => false, 'reason' => 'below_min_amount', 'min_order_amount' => $minOrderAmount];
        }
        $cashbackAmount = self::calculateCashback($eligibleAmount, $percentage, $minOrderAmount);
        if ($cashbackAmount <= 0) {
            return ['credited' => false, 'reason' => 'zero_cashback'];
        }

        $idempotencyKey = "cb:{$serviceKey}:{$referenceId}";

        return DB::transaction(function () use ($userId, $serviceKey, $referenceId, $eligibleAmount, $percentage, $cashbackAmount, $idempotencyKey, $description) {
            if (Schema::hasTable('cashback_transactions')) {
                $existing = CashbackTransaction::where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();
                if ($existing) {
                    return ['credited' => false, 'duplicate' => true, 'transaction' => $existing];
                }
            }

            $label = self::SERVICES[$serviceKey] ?? $serviceKey;
            $desc = $description ?: "{$label} Cashback ({$percentage}%) for #{$referenceId}";

            $walletRes = WalletBalanceService::credit(
                $userId,
                $cashbackAmount,
                'cashback',
                'cashback_credit',
                $serviceKey,
                $referenceId,
                $desc,
                $idempotencyKey
            );

            $cbTx = null;
            if (Schema::hasTable('cashback_transactions')) {
                $cbTx = CashbackTransaction::create([
                    'user_id' => $userId,
                    'service_type' => $serviceKey,
                    'reference_id' => $referenceId,
                    'eligible_amount' => round($eligibleAmount, 2),
                    'cashback_percentage' => $percentage,
                    'cashback_amount' => $cashbackAmount,
                    'reversed_amount' => 0.0,
                    'status' => 'credited',
                    'idempotency_key' => $idempotencyKey,
                    'credited_at' => now(),
                ]);
            }

            if (Schema::hasTable('wallettransaction')) {
                $convRate = (string) (DB::table('systemflag')->where('name', 'UsdtoInr')->value('value') ?? '80');
                DB::table('wallettransaction')->insert([
                    'userId' => $userId,
                    'amount' => $cashbackAmount,
                    'isCredit' => true,
                    'transactionType' => 'Cashback',
                    'orderId' => $referenceId,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'inr_usd_conversion_rate' => $convRate,
                ]);
            }

            return [
                'credited' => true,
                'cashback_amount' => $cashbackAmount,
                'transaction' => $cbTx,
                'wallet' => $walletRes,
            ];
        });
    }

    /**
     * Reverse cashback (full or partial) when a completed order/booking is refunded.
     * Idempotent and safe even if customer already spent the cashback.
     */
    public static function reverseForRefund(
        string $serviceKey,
        int $referenceId,
        float $refundedEligibleAmount = 0.0,
        bool $isFullRefund = true,
        ?string $refundIdempotencyKey = null
    ): array {
        if (!Schema::hasTable('cashback_transactions')) {
            return ['reversed' => false, 'reason' => 'no_cashback_table'];
        }

        return DB::transaction(function () use ($serviceKey, $referenceId, $refundedEligibleAmount, $isFullRefund, $refundIdempotencyKey) {
            $cbTx = CashbackTransaction::where('service_type', $serviceKey)
                ->where('reference_id', $referenceId)
                ->lockForUpdate()
                ->first();

            if (!$cbTx || $cbTx->status === 'reversed') {
                return ['reversed' => false, 'reason' => 'not_found_or_already_reversed'];
            }

            $remainingCreditedPaise = WalletBalanceService::toPaise((float) $cbTx->cashback_amount)
                - WalletBalanceService::toPaise((float) $cbTx->reversed_amount);
            if ($remainingCreditedPaise <= 0) {
                return ['reversed' => false, 'reason' => 'nothing_to_reverse'];
            }

            if ($isFullRefund) {
                $toReversePaise = $remainingCreditedPaise;
            } else {
                $newEligible = max(0.0, (float) $cbTx->eligible_amount - max(0.0, $refundedEligibleAmount));
                $targetKeepPaise = WalletBalanceService::toPaise(
                    self::calculateCashback($newEligible, (float) $cbTx->cashback_percentage)
                );
                $toReversePaise = max(0, $remainingCreditedPaise - $targetKeepPaise);
            }

            if ($toReversePaise <= 0) {
                return ['reversed' => false, 'reason' => 'zero_excess'];
            }

            $toReverseAmount = WalletBalanceService::toRupees($toReversePaise);
            $revRef = $refundIdempotencyKey ?: ("cb_rev:{$serviceKey}:{$referenceId}:" . ($isFullRefund ? 'full' : (string) $toReversePaise));

            $debitRes = WalletBalanceService::debitCashbackWithRecovery(
                (int) $cbTx->user_id,
                $toReverseAmount,
                $serviceKey,
                $referenceId,
                "Cashback reversal for {$serviceKey} #{$referenceId}",
                $revRef
            );

            if (!empty($debitRes['duplicate'])) {
                return ['reversed' => false, 'duplicate' => true];
            }

            $newReversedAmount = WalletBalanceService::toRupees(
                WalletBalanceService::toPaise((float) $cbTx->reversed_amount) + $toReversePaise
            );
            $fullyReversed = WalletBalanceService::toPaise($newReversedAmount) >= WalletBalanceService::toPaise((float) $cbTx->cashback_amount);

            $cbTx->reversed_amount = $newReversedAmount;
            $cbTx->status = $fullyReversed ? 'reversed' : 'partially_reversed';
            $cbTx->reversed_at = now();
            $cbTx->save();

            return [
                'reversed' => true,
                'reversed_amount' => $toReverseAmount,
                'wallet_deducted' => $debitRes['reversed_from_wallet'] ?? 0.0,
                'pending_recovery_added' => $debitRes['pending_recovery_added'] ?? 0.0,
                'transaction' => $cbTx,
            ];
        });
    }

    /**
     * Summarize cashback earned, used, refunded, and reversed for a customer's booking/order.
     */
    public static function getBookingCashbackSummary(string $serviceKey, int $referenceId, int $userId): array
    {
        $cbTx = Schema::hasTable('cashback_transactions')
            ? CashbackTransaction::where('service_type', $serviceKey)
                ->where('reference_id', $referenceId)
                ->where('user_id', $userId)
                ->first()
            : null;

        $cashbackUsed = 0.0;
        $cashbackRefunded = 0.0;
        if (Schema::hasTable('wallet_ledger')) {
            $cashbackUsed = (float) \App\Models\WalletLedger::where('user_id', $userId)
                ->where('service_type', $serviceKey)
                ->where('reference_id', $referenceId)
                ->where('transaction_type', 'cashback_spend')
                ->sum('amount');

            $cashbackRefunded = (float) \App\Models\WalletLedger::where('user_id', $userId)
                ->where('service_type', $serviceKey)
                ->where('reference_id', $referenceId)
                ->where('funding_source', 'cashback')
                ->where('transaction_type', 'refund')
                ->sum('amount');
        }

        return [
            'service_type' => $serviceKey,
            'service_name' => self::SERVICES[$serviceKey] ?? $serviceKey,
            'reference_id' => $referenceId,
            'cashback_earned' => $cbTx ? round((float) $cbTx->cashback_amount, 2) : 0.0,
            'cashback_percentage' => $cbTx ? round((float) $cbTx->cashback_percentage, 2) : 0.0,
            'cashback_used' => round($cashbackUsed, 2),
            'cashback_refunded' => round($cashbackRefunded, 2),
            'cashback_reversed' => $cbTx ? round((float) $cbTx->reversed_amount, 2) : 0.0,
            'cashback_status' => $cbTx ? (string) $cbTx->status : 'none',
            'credited_at' => $cbTx?->credited_at?->toDateTimeString(),
            'currency' => 'INR',
        ];
    }
}

