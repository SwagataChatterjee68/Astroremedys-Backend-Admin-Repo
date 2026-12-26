<?php

namespace App\Services;

use App\Models\AstrologerConsultationService;
use App\Models\AstrologerReikiService;
use App\Models\PromoCode;
use App\Models\PromoCodeUsage;
use App\Models\UserModel\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PromoCodeService
{
    public const ELIGIBLE_SERVICES = [
        'puja',
        'consultation',
        'reiki',
        'astro_shop',
    ];

    public static function isEnabled(): bool
    {
        return (bool) config('promo.enabled', false)
            && Schema::hasTable('promo_codes')
            && Schema::hasTable('promo_code_usages');
    }

    public static function normalizeServiceType(?string $serviceType, ?int $isReiki = null): ?string
    {
        $raw = strtolower(trim((string) $serviceType));
        if ($raw === 'consultation' && $isReiki === 1) {
            return 'reiki';
        }
        $map = [
            'puja' => 'puja',
            'puja_booking' => 'puja',
            'consultation' => 'consultation',
            'reiki' => 'reiki',
            'reiki_booking' => 'reiki',
            'astro_shop' => 'astro_shop',
            'astromall' => 'astro_shop',
            'shop' => 'astro_shop',
        ];
        return $map[$raw] ?? null;
    }

    /**
     * Authoritative server-side subtotal lookup (never trusts client amounts).
     * Returns ['ok' => bool, 'original_amount' => float, 'message' => ?string].
     */
    public function resolveServerAmount(string $serviceType, int $userId, array $context = []): array
    {
        $isIndia = User::where('id', $userId)->where('countryCode', '+91')->exists();

        if ($serviceType === 'puja') {
            if (!empty($context['booking_id'])) {
                $order = DB::table('puja_orders')->where('id', (int) $context['booking_id'])->where('user_id', $userId)->first();
                if ($order) {
                    $amt = (float) ($order->original_amount ?? $order->order_price ?? $order->order_total_price ?? 0);
                    if ($amt > 0) {
                        return ['ok' => true, 'original_amount' => round($amt, 2)];
                    }
                }
            }
            if (!empty($context['package_id'])) {
                $pkgTable = Schema::hasTable('puja_package') ? 'puja_package' : 'pujapackages';
                $pkg = DB::table($pkgTable)->where('id', (int) $context['package_id'])->first();
                if (!$pkg) {
                    return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Puja package not found.'];
                }
                $price = (float) $pkg->package_price;
                $amount = $isIndia ? $price : (float) convertusdtoinr($price);
                return ['ok' => true, 'original_amount' => round(max(0.0, $amount), 2)];
            }
            if (!empty($context['puja_id'])) {
                $puja = DB::table('pujas')->where('id', (int) $context['puja_id'])->first();
                if (!$puja) {
                    return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Puja not found.'];
                }
                // Pujas booked with an astrologer cost that astrologer's price (INR) + 18% GST.
                $astrologerPrice = $this->astrologerPujaPrice((int) $puja->id, (int) ($context['astrologer_id'] ?? 0));
                if ($astrologerPrice > 0) {
                    return ['ok' => true, 'original_amount' => round($astrologerPrice + round($astrologerPrice * 0.18, 2), 2)];
                }
                // puja_price is in INR: the app and the website charge this figure to every customer.
                $price = (float) ($puja->puja_price ?? 0);
                return $price > 0
                    ? ['ok' => true, 'original_amount' => round($price, 2)]
                    : $this->resolveUnpricedPuja((int) $puja->id);
            }
            return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Puja or package reference is required.'];
        }

        if ($serviceType === 'consultation' || $serviceType === 'reiki') {
            if (!empty($context['booking_id'])) {
                $booking = DB::table('consultation_bookings')->where('id', (int) $context['booking_id'])->where('user_id', $userId)->first();
                if ($booking) {
                    $expectedReiki = $serviceType === 'reiki' ? 1 : 0;
                    if ((int) ($booking->is_reiki ?? 0) !== $expectedReiki) {
                        return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Booking service type mismatch.'];
                    }
                    $amt = (float) ($booking->original_amount ?? $booking->amount ?? 0);
                    if ($amt > 0) {
                        return ['ok' => true, 'original_amount' => round($amt, 2)];
                    }
                }
            }
            $astroId = (int) ($context['astrologer_id'] ?? 0);
            $serviceId = (int) ($context['service_id'] ?? $context['consultation_service_id'] ?? $context['reiki_service_id'] ?? 0);
            if ($astroId <= 0 || $serviceId <= 0) {
                return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Astrologer and service reference are required.'];
            }
            if ($serviceType === 'reiki') {
                $svc = AstrologerReikiService::where('astrologer_id', $astroId)
                    ->where('reiki_service_id', $serviceId)
                    ->where('is_active', 1)
                    ->first();
            } else {
                $svc = AstrologerConsultationService::where('astrologer_id', $astroId)
                    ->where('consultation_service_id', $serviceId)
                    ->where('is_active', 1)
                    ->first();
            }
            if (!$svc) {
                return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Selected service is not active for this practitioner.'];
            }
            return ['ok' => true, 'original_amount' => round(max(0.0, (float) $svc->price), 2)];
        }

        if ($serviceType === 'astro_shop') {
            if (!empty($context['order_id'])) {
                $order = DB::table('order_request')
                    ->where('id', (int) $context['order_id'])
                    ->where('userId', $userId)
                    ->where('orderType', 'astromall')
                    ->first();
                if ($order) {
                    $amt = (float) ($order->original_amount ?? $order->payableAmount ?? 0);
                    if ($amt > 0) {
                        return ['ok' => true, 'original_amount' => round($amt, 2)];
                    }
                }
            }
            if (!empty($context['items']) && is_array($context['items'])) {
                $subtotal = 0.0;
                foreach ($context['items'] as $item) {
                    $pid = (int) ($item['product_id'] ?? $item['productId'] ?? 0);
                    $qty = max(1, (int) ($item['quantity'] ?? 1));
                    $prod = DB::table('astromall_products')->where('id', $pid)->where('isActive', 1)->where('isDelete', 0)->first();
                    if (!$prod) {
                        return ['ok' => false, 'original_amount' => 0.0, 'message' => 'One or more shop products are unavailable.'];
                    }
                    $unit = $isIndia ? (float) $prod->amount : (float) convertusdtoinr($prod->amount);
                    $subtotal += round($unit * $qty, 2);
                }
                return ['ok' => true, 'original_amount' => round($subtotal, 2)];
            }
            $productId = (int) ($context['product_id'] ?? $context['productId'] ?? 0);
            $qty = max(1, (int) ($context['quantity'] ?? 1));
            if ($productId <= 0) {
                return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Product reference is required for Astro Shop.'];
            }
            $prod = DB::table('astromall_products')->where('id', $productId)->where('isActive', 1)->where('isDelete', 0)->first();
            if (!$prod) {
                return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Product not found or inactive.'];
            }
            $unit = $isIndia ? (float) $prod->amount : (float) convertusdtoinr($prod->amount);
            return ['ok' => true, 'original_amount' => round(max(0.0, $unit * $qty), 2)];
        }

        return ['ok' => false, 'original_amount' => 0.0, 'message' => 'Promo codes are not supported for this service.'];
    }

    private function astrologerPujaPrice(int $pujaId, int $astrologerId): float
    {
        if ($astrologerId <= 0 || !Schema::hasTable('astrologer_pujas')) {
            return 0.0;
        }

        return (float) DB::table('astrologer_pujas')
            ->where('puja_id', $pujaId)
            ->where('astrologer_id', $astrologerId)
            ->value('price');
    }

    /**
     * App versions that do not send the astrologer with the promo code: the
     * price is still certain when every astrologer of this puja charges the same.
     */
    private function resolveUnpricedPuja(int $pujaId): array
    {
        $prices = Schema::hasTable('astrologer_pujas')
            ? DB::table('astrologer_pujas')->where('puja_id', $pujaId)->where('price', '>', 0)->distinct()->pluck('price')
            : collect();

        if ($prices->count() === 1) {
            $price = (float) $prices->first();

            return ['ok' => true, 'original_amount' => round($price + round($price * 0.18, 2), 2)];
        }

        return ['ok' => false, 'original_amount' => 0.0, 'message' => $prices->isEmpty()
            ? 'Puja price is not configured.'
            : 'Please update the app to use a promo code for this puja.'];
    }

    public function calculateDiscount(PromoCode $promo, float $originalAmount): array
    {
        $original = round(max(0.0, $originalAmount), 2);
        $percentage = round((float) $promo->discount_percentage, 2);
        $discount = round(($original * $percentage) / 100, 2);

        if ($promo->max_discount_amount !== null && (float) $promo->max_discount_amount >= 0) {
            $discount = min($discount, round((float) $promo->max_discount_amount, 2));
        }

        $discount = min($discount, $original);
        $final = max(0.0, round($original - $discount, 2));

        return [
            'discount_percentage' => $percentage,
            'original_amount' => $original,
            'discount_amount' => $discount,
            'final_amount' => $final,
        ];
    }

    /**
     * Validate a promo code against a resolved server-side amount (read-only or inside lock).
     */
    public function validateEligibility(string $rawCode, string $serviceType, int $userId, float $originalAmount, bool $lockForUpdate = false): array
    {
        if (!self::isEnabled()) {
            return ['ok' => false, 'code' => 'PROMO_DISABLED', 'message' => 'Promo codes are currently unavailable.'];
        }

        $normalizedCode = strtoupper(trim($rawCode));
        if ($normalizedCode === '') {
            return ['ok' => false, 'code' => 'INVALID_CODE', 'message' => 'Promo code is required.'];
        }

        if (!in_array($serviceType, self::ELIGIBLE_SERVICES, true)) {
            return ['ok' => false, 'code' => 'UNSUPPORTED_SERVICE', 'message' => 'Promo codes cannot be applied to this service.'];
        }

        $query = PromoCode::whereRaw('UPPER(code) = ?', [$normalizedCode]);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }
        $promo = $query->first();

        if (!$promo) {
            return ['ok' => false, 'code' => 'INVALID_CODE', 'message' => 'Invalid promo code.'];
        }
        if (!$promo->is_active) {
            return ['ok' => false, 'code' => 'INACTIVE_CODE', 'message' => 'This promo code is inactive.'];
        }

        $now = Carbon::now();
        if ($promo->starts_at && $now->lt($promo->starts_at)) {
            return ['ok' => false, 'code' => 'NOT_STARTED', 'message' => 'This promo code is not active yet.'];
        }
        if ($promo->expires_at && $now->gt($promo->expires_at)) {
            return ['ok' => false, 'code' => 'EXPIRED_CODE', 'message' => 'This promo code has expired.'];
        }

        $services = array_map('strtolower', (array) $promo->applicable_services);
        if (!in_array($serviceType, $services, true)) {
            return ['ok' => false, 'code' => 'SERVICE_NOT_ELIGIBLE', 'message' => 'This promo code is not valid for the selected service.'];
        }

        if ($originalAmount < (float) $promo->min_order_amount) {
            return [
                'ok' => false,
                'code' => 'MIN_ORDER_NOT_MET',
                'message' => 'Minimum order amount for this promo code is ' . number_format((float) $promo->min_order_amount, 2, '.', '') . '.',
            ];
        }

        // Expire stale reservations before counting active quota
        PromoCodeUsage::where('promo_code_id', $promo->id)
            ->where('status', PromoCodeUsage::STATUS_RESERVED)
            ->whereNotNull('reservation_expires_at')
            ->where('reservation_expires_at', '<', $now)
            ->update(['status' => PromoCodeUsage::STATUS_RELEASED, 'updated_at' => $now]);

        if ($promo->first_time_only && $this->hasCustomerCompletedPriorEligibleOrder($userId)) {
            return ['ok' => false, 'code' => 'FIRST_TIME_ONLY', 'message' => 'This promo code is valid for first-time customers only.'];
        }

        $activeStatuses = [PromoCodeUsage::STATUS_USED, PromoCodeUsage::STATUS_RESERVED];

        if ($promo->total_usage_limit !== null) {
            $totalUsedOrReserved = PromoCodeUsage::where('promo_code_id', $promo->id)
                ->whereIn('status', $activeStatuses)
                ->count();
            if ($totalUsedOrReserved >= (int) $promo->total_usage_limit) {
                return ['ok' => false, 'code' => 'TOTAL_LIMIT_REACHED', 'message' => 'This promo code has reached its maximum usage limit.'];
            }
        }

        if ($promo->per_user_usage_limit !== null) {
            $userUsedOrReserved = PromoCodeUsage::where('promo_code_id', $promo->id)
                ->where('user_id', $userId)
                ->whereIn('status', $activeStatuses)
                ->count();
            if ($userUsedOrReserved >= (int) $promo->per_user_usage_limit) {
                return ['ok' => false, 'code' => 'USER_LIMIT_REACHED', 'message' => 'You have already reached the usage limit for this promo code.'];
            }
        }

        $calc = $this->calculateDiscount($promo, $originalAmount);

        return array_merge([
            'ok' => true,
            'promo' => $promo,
            'code' => $promo->code,
            'service_type' => $serviceType,
        ], $calc);
    }

    /**
     * Validate and create a time-limited RESERVED usage inside a locked transaction.
     */
    public function reserve(string $rawCode, string $serviceType, int $userId, array $context = []): array
    {
        $amountRes = $this->resolveServerAmount($serviceType, $userId, $context);
        if (!$amountRes['ok']) {
            return ['ok' => false, 'code' => 'AMOUNT_RESOLUTION_FAILED', 'message' => $amountRes['message']];
        }

        $originalAmount = (float) $amountRes['original_amount'];

        return DB::transaction(function () use ($rawCode, $serviceType, $userId, $originalAmount, $context) {
            $check = $this->validateEligibility($rawCode, $serviceType, $userId, $originalAmount, true);
            if (!$check['ok']) {
                return $check;
            }

            /** @var PromoCode $promo */
            $promo = $check['promo'];
            $ttlMinutes = max(1, (int) config('promo.reservation_ttl_minutes', 15));

            $usage = PromoCodeUsage::create([
                'promo_code_id' => $promo->id,
                'user_id' => $userId,
                'service_type' => $serviceType,
                'booking_id' => !empty($context['booking_id']) ? (int) $context['booking_id'] : null,
                'order_id' => !empty($context['order_id']) ? (int) $context['order_id'] : null,
                'payment_reference' => $context['payment_reference'] ?? null,
                'original_amount' => $check['original_amount'],
                'discount_amount' => $check['discount_amount'],
                'final_amount' => $check['final_amount'],
                'status' => PromoCodeUsage::STATUS_RESERVED,
                'reservation_expires_at' => Carbon::now()->addMinutes($ttlMinutes),
            ]);

            return array_merge($check, ['usage' => $usage, 'usage_id' => $usage->id]);
        });
    }

    /**
     * Idempotently mark a RESERVED usage as USED once payment is verified.
     * Never throws to caller so a verified payment is never blocked by promo bookkeeping.
     */
    public function confirmUsage(int $usageId, array $refs = []): ?PromoCodeUsage
    {
        try {
            return DB::transaction(function () use ($usageId, $refs) {
                $usage = PromoCodeUsage::whereKey($usageId)->lockForUpdate()->first();
                if (!$usage) {
                    return null;
                }
                if ($usage->status === PromoCodeUsage::STATUS_USED) {
                    return $usage; // Idempotent retry
                }
                if ($usage->status === PromoCodeUsage::STATUS_RELEASED) {
                    return null;
                }

                $usage->status = PromoCodeUsage::STATUS_USED;
                $usage->reservation_expires_at = null;
                if (!empty($refs['booking_id'])) {
                    $usage->booking_id = (int) $refs['booking_id'];
                }
                if (!empty($refs['order_id'])) {
                    $usage->order_id = (int) $refs['order_id'];
                }
                if (!empty($refs['payment_reference'])) {
                    $usage->payment_reference = (string) $refs['payment_reference'];
                }
                $usage->save();

                return $usage;
            });
        } catch (\Throwable $e) {
            Log::warning('PromoCodeService::confirmUsage failed without blocking payment', [
                'usage_id' => $usageId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function confirmByPaymentReference(string $paymentReference, array $refs = []): ?PromoCodeUsage
    {
        $usage = PromoCodeUsage::where('payment_reference', $paymentReference)->latest('id')->first();
        return $usage ? $this->confirmUsage($usage->id, $refs) : null;
    }

    public function releaseUsage(?int $usageId = null, ?int $userId = null, ?string $serviceType = null, ?int $bookingId = null, ?int $orderId = null): int
    {
        try {
            $query = PromoCodeUsage::where('status', PromoCodeUsage::STATUS_RESERVED);
            if ($usageId) {
                $query->where('id', $usageId);
            }
            if ($userId) {
                $query->where('user_id', $userId);
            }
            if ($serviceType) {
                $query->where('service_type', $serviceType);
            }
            if ($bookingId) {
                $query->where('booking_id', $bookingId);
            }
            if ($orderId) {
                $query->where('order_id', $orderId);
            }

            if (!$usageId && !$bookingId && !$orderId && !$userId) {
                return 0;
            }

            return $query->update([
                'status' => PromoCodeUsage::STATUS_RELEASED,
                'updated_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('PromoCodeService::releaseUsage failed', ['error' => $e->getMessage()]);
            return 0;
        }
    }

    public function releaseByPaymentReference(string $paymentReference): int
    {
        try {
            return PromoCodeUsage::where('payment_reference', $paymentReference)
                ->where('status', PromoCodeUsage::STATUS_RESERVED)
                ->update([
                    'status' => PromoCodeUsage::STATUS_RELEASED,
                    'updated_at' => Carbon::now(),
                ]);
        } catch (\Throwable $e) {
            Log::warning('PromoCodeService::releaseByPaymentReference failed', ['error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * Promo codes the customer could currently apply to $serviceType (read-only listing for the app).
     *
     * Same rules as validateEligibility(): active, within start/expiry, service allowed, minimum order
     * (only when $orderAmount is given), first-time-only, total and per-customer limits. USED and
     * unexpired RESERVED usages count toward limits; RESERVED rows past reservation_expires_at do not
     * (validateEligibility releases exactly those before counting). Nothing is written here, and the
     * result is advisory: reserve()/validate remain authoritative under a row lock.
     *
     * @return array<int, array{promo: PromoCode}> eligible promos, best discount first
     */
    public function availableOffers(int $userId, string $serviceType, ?float $orderAmount = null): array
    {
        if (!in_array($serviceType, self::ELIGIBLE_SERVICES, true)) {
            return [];
        }

        $now = Carbon::now();
        $candidates = PromoCode::query()
            ->where('is_active', true)
            ->where('starts_at', '<=', $now)
            ->where('expires_at', '>=', $now)
            ->orderByDesc('discount_percentage')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->get()
            ->filter(fn (PromoCode $p) => in_array($serviceType, array_map('strtolower', (array) $p->applicable_services), true))
            ->filter(fn (PromoCode $p) => $orderAmount === null || $orderAmount >= (float) $p->min_order_amount)
            ->values();

        if ($candidates->isEmpty()) {
            return [];
        }

        $ids = $candidates->pluck('id')->all();
        $activeUsage = function ($q) use ($now) {
            $q->where('status', PromoCodeUsage::STATUS_USED)
                ->orWhere(function ($r) use ($now) {
                    $r->where('status', PromoCodeUsage::STATUS_RESERVED)
                        ->where(fn ($e) => $e->whereNull('reservation_expires_at')->orWhere('reservation_expires_at', '>=', $now));
                });
        };

        $limitedIds = $candidates->whereNotNull('total_usage_limit')->pluck('id')->all();
        $totalCounts = $limitedIds
            ? PromoCodeUsage::whereIn('promo_code_id', $limitedIds)->where($activeUsage)
                ->groupBy('promo_code_id')->selectRaw('promo_code_id, COUNT(*) as n')->pluck('n', 'promo_code_id')->all()
            : [];
        $userCounts = PromoCodeUsage::whereIn('promo_code_id', $ids)->where('user_id', $userId)->where($activeUsage)
            ->groupBy('promo_code_id')->selectRaw('promo_code_id, COUNT(*) as n')->pluck('n', 'promo_code_id')->all();

        $priorOrder = $candidates->contains(fn (PromoCode $p) => $p->first_time_only)
            ? $this->hasCustomerCompletedPriorEligibleOrder($userId)
            : false;

        return $candidates
            ->filter(fn (PromoCode $p) => !($p->first_time_only && $priorOrder))
            ->filter(fn (PromoCode $p) => $p->total_usage_limit === null || (int) ($totalCounts[$p->id] ?? 0) < (int) $p->total_usage_limit)
            ->filter(fn (PromoCode $p) => $p->per_user_usage_limit === null || (int) ($userCounts[$p->id] ?? 0) < (int) $p->per_user_usage_limit)
            ->map(fn (PromoCode $p) => ['promo' => $p])
            ->values()
            ->all();
    }

    private function hasCustomerCompletedPriorEligibleOrder(int $userId): bool
    {
        if (PromoCodeUsage::where('user_id', $userId)->where('status', PromoCodeUsage::STATUS_USED)->exists()) {
            return true;
        }
        if (Schema::hasTable('puja_orders') && DB::table('puja_orders')->where('user_id', $userId)->where('payment_status', 'Paid')->exists()) {
            return true;
        }
        if (Schema::hasTable('consultation_bookings') && DB::table('consultation_bookings')->where('user_id', $userId)->whereIn('payment_status', ['paid', 'Paid', 'success', 'successful'])->exists()) {
            return true;
        }
        if (Schema::hasTable('order_request') && DB::table('order_request')->where('userId', $userId)->where('orderType', 'astromall')->where('orderStatus', '!=', 'Cancelled')->exists()) {
            return true;
        }
        return false;
    }

    /**
     * Validate an existing RESERVED promo usage against authoritative server-side
     * ownership, service type, expiry, amount, discount calculation, and payment reference.
     */
    public function validateReservedUsage(
        int $usageId,
        int $userId,
        string $serviceType,
        float $expectedOriginalAmount,
        ?string $expectedPaymentReference = null
    ): array {
        $usage = PromoCodeUsage::with('promoCode')->find($usageId);
        if (!$usage) {
            return ['ok' => false, 'message' => 'Promo reservation not found.'];
        }

        if ((int) $usage->user_id !== $userId) {
            return ['ok' => false, 'message' => 'Promo reservation does not belong to this user.'];
        }

        $normalizedService = strtolower(trim($serviceType));
        if (strtolower((string) $usage->service_type) !== $normalizedService) {
            if ($usage->status === PromoCodeUsage::STATUS_RESERVED) {
                $this->releaseUsage($usage->id);
            }
            return ['ok' => false, 'message' => 'Promo reservation is not valid for this service.'];
        }

        if ($usage->status !== PromoCodeUsage::STATUS_RESERVED) {
            return ['ok' => false, 'message' => 'Promo reservation is no longer active.'];
        }

        $now = Carbon::now();
        if ($usage->reservation_expires_at !== null && Carbon::parse($usage->reservation_expires_at)->lt($now)) {
            $this->releaseUsage($usage->id);
            return ['ok' => false, 'message' => 'Promo reservation has expired.'];
        }

        if (!empty($usage->booking_id) || !empty($usage->order_id)) {
            $this->releaseUsage($usage->id);
            return ['ok' => false, 'message' => 'Promo reservation has already been linked to an order.'];
        }

        if ($expectedPaymentReference !== null && !empty($usage->payment_reference) && (string) $usage->payment_reference !== $expectedPaymentReference) {
            return ['ok' => false, 'message' => 'Promo reservation payment reference mismatch.'];
        }

        $expectedOriginalAmount = round($expectedOriginalAmount, 2);
        if (abs((float) $usage->original_amount - $expectedOriginalAmount) >= 0.01) {
            $this->releaseUsage($usage->id);
            return ['ok' => false, 'message' => 'Promo reservation amount mismatch.'];
        }

        $promo = $usage->promoCode;
        if (!$promo || !$promo->is_active) {
            $this->releaseUsage($usage->id);
            return ['ok' => false, 'message' => 'Promo code is no longer active.'];
        }

        if ($promo->expires_at && Carbon::parse($promo->expires_at)->lt($now)) {
            $this->releaseUsage($usage->id);
            return ['ok' => false, 'message' => 'Promo code has expired.'];
        }

        if ($expectedOriginalAmount < (float) $promo->min_order_amount) {
            $this->releaseUsage($usage->id);
            return ['ok' => false, 'message' => 'Order amount does not meet the promo minimum.'];
        }

        $calc = $this->calculateDiscount($promo, $expectedOriginalAmount);
        if (
            abs((float) $usage->discount_amount - $calc['discount_amount']) >= 0.01
            || abs((float) $usage->final_amount - $calc['final_amount']) >= 0.01
        ) {
            $this->releaseUsage($usage->id);
            return ['ok' => false, 'message' => 'Promo discount calculation mismatch.'];
        }

        return [
            'ok' => true,
            'message' => 'Promo reservation is valid.',
            'promo' => $promo,
            'usage' => $usage,
            'original_amount' => $expectedOriginalAmount,
            'discount_amount' => $calc['discount_amount'],
            'final_amount' => $calc['final_amount'],
        ];
    }
}

