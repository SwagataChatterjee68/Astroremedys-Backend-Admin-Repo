<?php

namespace App\Services;

use App\Models\WalletLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Central two-bucket wallet engine (customer_funded_balance + cashback_balance)
 * using integer-paise arithmetic, row-level locking, and idempotent wallet_ledger entries.
 */
class WalletBalanceService
{
    public static function hasSplitColumns(): bool
    {
        return Schema::hasTable('user_wallets')
            && Schema::hasColumn('user_wallets', 'customer_funded_balance')
            && Schema::hasColumn('user_wallets', 'cashback_balance');
    }

    public static function toPaise(float $amount): int
    {
        return (int) round(max(0.0, $amount) * 100);
    }

    public static function toRupees(int $paise): float
    {
        return round($paise / 100, 2);
    }

    /**
     * [customer-funded, cashback] in paise for a user_wallets row; they always add up to `amount`.
     *
     * Many flows (admin recharge, refunds, bookings, ...) change only `amount`. It is therefore the
     * real balance, and a difference is settled here: money taken out came from cashback first,
     * money added is customer-funded. Writers below store the corrected parts.
     */
    public static function bucketsInPaise(object $wallet): array
    {
        $cust = self::toPaise((float) ($wallet->customer_funded_balance ?? 0));
        $cb = self::toPaise((float) ($wallet->cashback_balance ?? 0));
        if (!isset($wallet->amount)) {
            return [$cust, $cb];
        }

        $difference = self::toPaise((float) $wallet->amount) - ($cust + $cb);
        if ($difference > 0) {
            $cust += $difference;
        } elseif ($difference < 0) {
            $fromCashback = min($cb, -$difference);
            $cb -= $fromCashback;
            $cust -= -$difference - $fromCashback;
        }

        return [$cust, $cb];
    }

    public static function getBalances(int $userId): array
    {
        $wallet = DB::table('user_wallets')->where('userId', $userId)->first();
        if (!$wallet) {
            return [
                'wallet_balance' => 0.0,
                'customer_funded_balance' => 0.0,
                'cashback_balance' => 0.0,
                'pending_cashback_recovery' => 0.0,
            ];
        }

        $total = round((float) ($wallet->amount ?? 0), 2);
        if (!self::hasSplitColumns()) {
            return [
                'wallet_balance' => $total,
                'customer_funded_balance' => $total,
                'cashback_balance' => 0.0,
                'pending_cashback_recovery' => 0.0,
            ];
        }

        [$custPaise, $cbPaise] = self::bucketsInPaise($wallet);
        $cust = self::toRupees($custPaise);
        $cb = self::toRupees($cbPaise);
        $rec = round((float) ($wallet->pending_cashback_recovery ?? 0), 2);

        return [
            'wallet_balance' => round($cust + $cb, 2),
            'customer_funded_balance' => $cust,
            'cashback_balance' => $cb,
            'pending_cashback_recovery' => $rec,
        ];
    }

    /**
     * Debit wallet consuming cashback_balance first, then customer_funded_balance.
     */
    public static function debitCashbackFirst(
        int $userId,
        float $amount,
        string $serviceType,
        ?int $referenceId = null,
        string $description = 'Service payment',
        ?string $idempotencyRef = null
    ): array {
        $debitPaise = self::toPaise($amount);
        if ($debitPaise <= 0) {
            return ['ok' => true, 'cashback_used' => 0.0, 'customer_used' => 0.0] + self::getBalances($userId);
        }

        return DB::transaction(function () use ($userId, $debitPaise, $serviceType, $referenceId, $description, $idempotencyRef) {
            if ($idempotencyRef && Schema::hasTable('wallet_ledger')) {
                $existing = WalletLedger::where('transaction_ref', $idempotencyRef . ':cb')
                    ->orWhere('transaction_ref', $idempotencyRef . ':cust')
                    ->first();
                if ($existing) {
                    return ['ok' => true, 'duplicate' => true, 'cashback_used' => 0.0, 'customer_used' => 0.0] + self::getBalances($userId);
                }
            }

            $wallet = DB::table('user_wallets')->where('userId', $userId)->lockForUpdate()->first();
            if (!$wallet) {
                return ['ok' => false, 'insufficient' => true, 'available' => 0.0];
            }

            $split = self::hasSplitColumns();
            $totalPaise = self::toPaise((float) ($wallet->amount ?? 0));
            [$custPaise, $cbPaise] = $split ? self::bucketsInPaise($wallet) : [$totalPaise, 0];

            $effectiveTotalPaise = $split ? ($custPaise + $cbPaise) : $totalPaise;

            if ($effectiveTotalPaise < $debitPaise) {
                return ['ok' => false, 'insufficient' => true, 'available' => self::toRupees($effectiveTotalPaise)];
            }

            $cbUsedPaise = min($cbPaise, $debitPaise);
            $custUsedPaise = $debitPaise - $cbUsedPaise;

            $newCbPaise = $cbPaise - $cbUsedPaise;
            $newCustPaise = $custPaise - $custUsedPaise;
            $newTotalPaise = $newCbPaise + $newCustPaise;

            $update = ['amount' => self::toRupees($newTotalPaise), 'modifiedBy' => $userId];
            if ($split) {
                $update['customer_funded_balance'] = self::toRupees($newCustPaise);
                $update['cashback_balance'] = self::toRupees($newCbPaise);
            }
            DB::table('user_wallets')->where('id', $wallet->id)->update($update);

            if (Schema::hasTable('wallet_ledger')) {
                $runningPaise = $effectiveTotalPaise;
                $baseRef = $idempotencyRef ?: ('debit_' . $serviceType . '_' . ($referenceId ?? 0) . '_' . uniqid('', true));
                if ($cbUsedPaise > 0) {
                    $afterPaise = $runningPaise - $cbUsedPaise;
                    WalletLedger::create([
                        'user_id' => $userId,
                        'transaction_ref' => $baseRef . ':cb',
                        'transaction_type' => 'cashback_spend',
                        'direction' => 'debit',
                        'funding_source' => 'cashback',
                        'amount' => self::toRupees($cbUsedPaise),
                        'balance_before' => self::toRupees($runningPaise),
                        'balance_after' => self::toRupees($afterPaise),
                        'service_type' => $serviceType,
                        'reference_id' => $referenceId,
                        'description' => $description . ' (Cashback)',
                    ]);
                    $runningPaise = $afterPaise;
                }
                if ($custUsedPaise > 0) {
                    $afterPaise = $runningPaise - $custUsedPaise;
                    WalletLedger::create([
                        'user_id' => $userId,
                        'transaction_ref' => $baseRef . ':cust',
                        'transaction_type' => 'customer_spend',
                        'direction' => 'debit',
                        'funding_source' => 'customer',
                        'amount' => self::toRupees($custUsedPaise),
                        'balance_before' => self::toRupees($runningPaise),
                        'balance_after' => self::toRupees($afterPaise),
                        'service_type' => $serviceType,
                        'reference_id' => $referenceId,
                        'description' => $description . ' (Recharge/Customer)',
                    ]);
                }
            }

            return [
                'ok' => true,
                'cashback_used' => self::toRupees($cbUsedPaise),
                'customer_used' => self::toRupees($custUsedPaise),
                'wallet_balance' => self::toRupees($newTotalPaise),
                'customer_funded_balance' => self::toRupees($newCustPaise),
                'cashback_balance' => self::toRupees($newCbPaise),
            ];
        });
    }

    public static function credit(
        int $userId,
        float $amount,
        string $fundingSource,
        string $transactionType,
        ?string $serviceType,
        ?int $referenceId,
        string $description,
        string $transactionRef
    ): array {
        $creditPaise = self::toPaise($amount);
        if ($creditPaise <= 0) {
            return ['ok' => false, 'reason' => 'zero_amount'] + self::getBalances($userId);
        }

        return DB::transaction(function () use ($userId, $creditPaise, $fundingSource, $transactionType, $serviceType, $referenceId, $description, $transactionRef) {
            if (Schema::hasTable('wallet_ledger') && WalletLedger::where('transaction_ref', $transactionRef)->exists()) {
                return ['ok' => true, 'duplicate' => true] + self::getBalances($userId);
            }

            $wallet = DB::table('user_wallets')->where('userId', $userId)->lockForUpdate()->first();
            $split = self::hasSplitColumns();

            if (!$wallet) {
                $custPaise = $fundingSource === 'customer' ? $creditPaise : 0;
                $cbPaise = $fundingSource === 'cashback' ? $creditPaise : 0;
                $insert = [
                    'userId' => $userId,
                    'amount' => self::toRupees($creditPaise),
                    'createdBy' => $userId,
                    'modifiedBy' => $userId,
                ];
                if ($split) {
                    $insert['customer_funded_balance'] = self::toRupees($custPaise);
                    $insert['cashback_balance'] = self::toRupees($cbPaise);
                    $insert['pending_cashback_recovery'] = 0;
                }
                DB::table('user_wallets')->insert($insert);

                if (Schema::hasTable('wallet_ledger')) {
                    WalletLedger::create([
                        'user_id' => $userId,
                        'transaction_ref' => $transactionRef,
                        'transaction_type' => $transactionType,
                        'direction' => 'credit',
                        'funding_source' => $fundingSource,
                        'amount' => self::toRupees($creditPaise),
                        'balance_before' => 0.0,
                        'balance_after' => self::toRupees($creditPaise),
                        'service_type' => $serviceType,
                        'reference_id' => $referenceId,
                        'description' => $description,
                    ]);
                }

                return [
                    'ok' => true,
                    'wallet_balance' => self::toRupees($creditPaise),
                    'customer_funded_balance' => self::toRupees($custPaise),
                    'cashback_balance' => self::toRupees($cbPaise),
                ];
            }

            $totalPaise = self::toPaise((float) ($wallet->amount ?? 0));
            [$custPaise, $cbPaise] = $split ? self::bucketsInPaise($wallet) : [$totalPaise, 0];
            $recoveryPaise = $split ? self::toPaise((float) ($wallet->pending_cashback_recovery ?? 0)) : 0;

            $beforeTotalPaise = $split ? ($custPaise + $cbPaise) : $totalPaise;

            $recoveredPaise = 0;
            if ($fundingSource === 'cashback') {
                if ($transactionType === 'cashback_credit' && $recoveryPaise > 0) {
                    $recoveredPaise = min($recoveryPaise, $creditPaise);
                    $recoveryPaise -= $recoveredPaise;
                }
                $cbPaise += ($creditPaise - $recoveredPaise);
            } else {
                $custPaise += $creditPaise;
            }

            $afterTotalPaise = $custPaise + $cbPaise;
            $update = ['amount' => self::toRupees($afterTotalPaise), 'modifiedBy' => $userId];
            if ($split) {
                $update['customer_funded_balance'] = self::toRupees($custPaise);
                $update['cashback_balance'] = self::toRupees($cbPaise);
                $update['pending_cashback_recovery'] = self::toRupees($recoveryPaise);
            }
            DB::table('user_wallets')->where('id', $wallet->id)->update($update);

            if (Schema::hasTable('wallet_ledger')) {
                WalletLedger::create([
                    'user_id' => $userId,
                    'transaction_ref' => $transactionRef,
                    'transaction_type' => $transactionType,
                    'direction' => 'credit',
                    'funding_source' => $fundingSource,
                    'amount' => self::toRupees($creditPaise - $recoveredPaise),
                    'balance_before' => self::toRupees($beforeTotalPaise),
                    'balance_after' => self::toRupees($afterTotalPaise),
                    'service_type' => $serviceType,
                    'reference_id' => $referenceId,
                    'description' => $description . ($recoveredPaise > 0 ? ' (Recovered ₹' . self::toRupees($recoveredPaise) . ')' : ''),
                ]);
            }

            return [
                'ok' => true,
                'recovered_amount' => self::toRupees($recoveredPaise),
                'wallet_balance' => self::toRupees($afterTotalPaise),
                'customer_funded_balance' => self::toRupees($custPaise),
                'cashback_balance' => self::toRupees($cbPaise),
            ];
        });
    }

    /**
     * Reverse cashback on refund without ever deducting unrelated customer_funded_balance.
     * Any shortfall (already spent cashback) is recorded in pending_cashback_recovery.
     */
    public static function debitCashbackWithRecovery(
        int $userId,
        float $reversalAmount,
        string $serviceType,
        ?int $referenceId,
        string $description,
        string $transactionRef
    ): array {
        $reversalPaise = self::toPaise($reversalAmount);
        if ($reversalPaise <= 0) {
            return ['ok' => true, 'reversed_from_wallet' => 0.0, 'pending_recovery_added' => 0.0];
        }

        return DB::transaction(function () use ($userId, $reversalPaise, $serviceType, $referenceId, $description, $transactionRef) {
            if (Schema::hasTable('wallet_ledger') && WalletLedger::where('transaction_ref', $transactionRef)->exists()) {
                return ['ok' => true, 'duplicate' => true, 'reversed_from_wallet' => 0.0, 'pending_recovery_added' => 0.0];
            }

            $wallet = DB::table('user_wallets')->where('userId', $userId)->lockForUpdate()->first();
            if (!$wallet) {
                return ['ok' => true, 'reversed_from_wallet' => 0.0, 'pending_recovery_added' => self::toRupees($reversalPaise)];
            }

            $split = self::hasSplitColumns();
            $totalPaise = self::toPaise((float) ($wallet->amount ?? 0));
            [$custPaise, $cbPaise] = $split ? self::bucketsInPaise($wallet) : [$totalPaise, 0];
            $recoveryPaise = $split ? self::toPaise((float) ($wallet->pending_cashback_recovery ?? 0)) : 0;

            $beforeTotalPaise = $custPaise + $cbPaise;

            $deductedPaise = min($cbPaise, $reversalPaise);
            $shortfallPaise = $reversalPaise - $deductedPaise;
            $newCbPaise = $cbPaise - $deductedPaise;
            $newTotalPaise = $custPaise + $newCbPaise;
            $newRecoveryPaise = $recoveryPaise + $shortfallPaise;

            $update = ['amount' => self::toRupees($newTotalPaise), 'modifiedBy' => $userId];
            if ($split) {
                $update['customer_funded_balance'] = self::toRupees($custPaise);
                $update['cashback_balance'] = self::toRupees($newCbPaise);
                $update['pending_cashback_recovery'] = self::toRupees($newRecoveryPaise);
            }
            DB::table('user_wallets')->where('id', $wallet->id)->update($update);

            if (Schema::hasTable('wallet_ledger')) {
                WalletLedger::create([
                    'user_id' => $userId,
                    'transaction_ref' => $transactionRef,
                    'transaction_type' => 'cashback_reversal',
                    'direction' => 'debit',
                    'funding_source' => 'cashback',
                    'amount' => self::toRupees($deductedPaise),
                    'balance_before' => self::toRupees($beforeTotalPaise),
                    'balance_after' => self::toRupees($newTotalPaise),
                    'service_type' => $serviceType,
                    'reference_id' => $referenceId,
                    'description' => $description . ($shortfallPaise > 0 ? ' (Pending recovery ₹' . self::toRupees($shortfallPaise) . ')' : ''),
                ]);
            }

            return [
                'ok' => true,
                'reversed_from_wallet' => self::toRupees($deductedPaise),
                'pending_recovery_added' => self::toRupees($shortfallPaise),
                'wallet_balance' => self::toRupees($newTotalPaise),
                'customer_funded_balance' => self::toRupees($custPaise),
                'cashback_balance' => self::toRupees($newCbPaise),
                'pending_cashback_recovery' => self::toRupees($newRecoveryPaise),
            ];
        });
    }
}

