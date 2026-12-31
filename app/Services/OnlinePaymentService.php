<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Whether a booking (puja, consultation, reiki) was really paid online.
 * A payment id sent by a client is never proof: Razorpay is asked.
 */
class OnlinePaymentService
{
    /** A booking follows its payment within seconds; an older payment belongs to something else. */
    private const MAX_PAYMENT_AGE_HOURS = 24;

    /** MySQL lock name: one payment is handled by one request at a time, whatever it pays for. */
    public static function lockKey(string $paymentId): string
    {
        return 'puja_pay_' . md5($paymentId);
    }

    /**
     * Ask Razorpay about a payment.
     * Returns ['ok' => true, 'paid' => rupees, 'status' => captured|authorized] or ['ok' => false, 'message' => string];
     * 'retry' => true means Razorpay gave no answer. $api: the Razorpay client, when the caller already has one.
     */
    public static function verify(string $service, string $paymentId, ?object $api = null): array
    {
        $refuse = function (string $message, string $reason) use ($service, $paymentId) {
            Log::warning(ucfirst($service) . ' payment refused', ['payment_id' => $paymentId, 'reason' => $reason]);

            return ['ok' => false, 'message' => $message];
        };

        if (!preg_match('/^pay_\w+$/', $paymentId)) {
            return $refuse('Payment could not be verified.', 'not a Razorpay payment id');
        }

        if (!$api) {
            [$keyId, $keySecret] = self::razorpayKeys();
            if (!$keyId || !$keySecret) {
                return $refuse('Razorpay credentials are not configured.', 'no keys');
            }
            $api = app(\Razorpay\Api\Api::class, ['key' => $keyId, 'secret' => $keySecret]);
        }

        try {
            $payment = $api->payment->fetch($paymentId);
        } catch (\Throwable $e) {
            return $refuse(
                "Your payment could not be verified right now. If money was deducted, please contact support with payment ID {$paymentId}.",
                $e->getMessage()
            ) + ['retry' => !$e instanceof \Razorpay\Api\Errors\BadRequestError];
        }

        if (!in_array((string) $payment->status, ['captured', 'authorized'], true)) {
            return $refuse('Payment was not successful.', 'status ' . $payment->status);
        }
        if (strtoupper((string) $payment->currency) !== 'INR') {
            return $refuse('Payment could not be verified.', 'currency ' . $payment->currency);
        }
        if ((int) $payment->created_at < Carbon::now()->subHours(self::MAX_PAYMENT_AGE_HOURS)->timestamp) {
            return $refuse('This payment is too old to be used for a new booking.', 'old payment');
        }
        if (self::isUsed([$paymentId, (string) ($payment->order_id ?? '')])) {
            return $refuse('Duplicate payment: this payment ID has already been processed.', 'already used');
        }

        return ['ok' => true, 'paid' => round(((int) $payment->amount) / 100, 2), 'status' => (string) $payment->status];
    }

    /** Run $work while nobody else uses this payment id. Returns null when it stays busy. */
    public static function locked(string $paymentId, callable $work): mixed
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return $work();
        }
        $key = self::lockKey($paymentId);
        if ((int) (DB::select('SELECT GET_LOCK(?, 5) as acquired', [$key])[0]->acquired ?? 0) !== 1) {
            return null;
        }
        try {
            return $work();
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$key]);
        }
    }

    /** Remember the payment, so it cannot buy anything else (reports look here too). */
    public static function record(string $service, int $userId, string $paymentId, float $paid, int $bookingId): void
    {
        $data = [
            'paymentReference' => $paymentId,
            'paymentStatus' => 'success',
            'amount' => $paid,
            'updated_at' => Carbon::now(),
        ];

        // placedPujaOrder left a pending payment behind when it answered "Pay Online."
        $pending = DB::table('payment')->where('userId', $userId)->where('payment_for', $service)
            ->where('paymentStatus', 'pending')->orderByDesc('id')->value('id');
        if ($pending) {
            DB::table('payment')->where('id', $pending)->update($data);
            return;
        }

        DB::table('payment')->insert($data + [
            'paymentMode' => 'RazorPay',
            'payment_for' => $service,
            'inr_usd_conversion_rate' => DB::table('systemflag')->where('name', 'UsdtoInr')->value('value'),
            'userId' => $userId,
            'cashback_amount' => 0,
            'payment_order_info' => json_encode(['booking_id' => $bookingId]),
            'createdBy' => $userId,
            'modifiedBy' => $userId,
            'created_at' => Carbon::now(),
        ]);
    }

    private static function isUsed(array $references): bool
    {
        $references = array_values(array_filter($references));

        return DB::table('puja_orders')->whereIn('payment_id', $references)->exists()
            || DB::table('consultation_bookings')->whereIn('payment_id', $references)->exists()
            || DB::table('payment')->whereIn('paymentReference', $references)->exists();
    }

    private static function razorpayKeys(): array
    {
        $flags = DB::table('systemflag')->whereIn('name', [
            'PaymentMode', 'razorpayTestingkeyId', 'razorpayTestingSecretkey', 'razorpayLivekeyId', 'razorpayLiveSecretkey',
        ])->pluck('value', 'name');
        $test = [$flags['razorpayTestingkeyId'] ?? null, $flags['razorpayTestingSecretkey'] ?? null];
        $live = [$flags['razorpayLivekeyId'] ?? null, $flags['razorpayLiveSecretkey'] ?? null];

        if (in_array(strtolower((string) ($flags['PaymentMode'] ?? '')), ['sandbox', 'test'], true) || !$live[0] || !$live[1]) {
            return $test;
        }

        return $live;
    }
}
