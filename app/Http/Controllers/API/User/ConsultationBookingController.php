<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ConsultationService;
use App\Models\AstrologerConsultationService;
use App\Models\ConsultationBooking;
use App\Models\ConsultationCallAttempt;
use App\Models\UserModel\UserWallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\AstrologerModel\Astrologer;
use App\Models\AstrologerType;
use App\Models\AstrologerReikiService;
use App\Models\ReikiService;
use App\Models\AdminModel\Coupon;
use Carbon\Carbon;
use Illuminate\Support\Str;

class ConsultationBookingController extends Controller
{
    // 1. Get Consultation Services for an Astrologer
    public function getConsultationServices(Request $request)
    {
        // Support both astrologer_id and astrologerId
        if ($request->has('astrologerId') && !$request->has('astrologer_id')) {
            $request->merge(['astrologer_id' => $request->astrologerId]);
        }

        $astrologer = Astrologer::where('id', $request->astrologer_id)->orWhere('userId', $request->astrologer_id)->first();

        if (!$astrologer) {
            return response()->json([
                'status' => 400,
                'message' => 'The selected astrologer id is invalid.'
            ]);
        }

        $real_astrologer_id = $astrologer->id;

        $services = AstrologerConsultationService::where('astrologer_id', $real_astrologer_id)
            ->where('astrologer_consultation_services.is_active', true)
            ->join('astrologer_types', 'astrologer_consultation_services.consultation_service_id', '=', 'astrologer_types.id')
            ->select('astrologer_types.id', 'astrologer_types.name', 'astrologer_consultation_services.duration', 'astrologer_consultation_services.price as astrologer_price')
            ->get();

        $responseServices = $services->map(function ($service) {
            $price = (float) ($service->astrologer_price);
            $gst_amount = round($price * 0.18, 2);
            $offer_discount = 0; // Default to 0, can be expanded later
            $total_payable = round($price + $gst_amount - $offer_discount, 2);
            return [
                'id' => (int) $service->id,
                'name' => (string) $service->name,
                'duration' => (int) $service->duration,
                'price' => $price,
                'gst_percentage' => 18,
                'gst_amount' => (float) $gst_amount,
                'offer_discount' => (float) $offer_discount,
                'total_payable' => (float) $total_payable
            ];
        });

        return response()->json([
            'status' => 200,
            'message' => 'Consultation services fetched successfully.',
            'recordList' => $responseServices
        ]);
    }

    // 1b. Get All Consultation Services (Global List)
    // Returns Astrologer Types marked with show_in_consultation=1 - these are what the
    // admin manages under 'Astrologer Types > IN CONSULTATION = Yes'
    public function getAllConsultationServices(Request $request)
    {
        $formatImageUrl = function ($path) {
            if (empty($path)) return null;
            if (preg_match('/^https?:\/\//', $path)) {
                return $path;
            }
            return asset($path);
        };

        $query = AstrologerType::where('isActive', 1)
            ->where('show_in_consultation', 1)
            ->orderBy('id', 'ASC');

        // Optional search
        if ($s = $request->input('s')) {
            $query->where('name', 'LIKE', "%{$s}%");
        }

        $services = $query->get()->map(function ($item) use ($formatImageUrl) {
            return [
                'id'          => $item->id,
                'name'        => $item->name,
                'image'       => $formatImageUrl($item->image),
                'tag'         => $item->tag,
                'about'       => $item->about,
            ];
        });

        return response()->json([
            'status'      => 200,
            'message'     => 'Consultation services fetched successfully.',
            'recordList'  => $services,
            'totalRecords'=> $services->count(),
        ]);
    }


    // 2. Get Available Time Slots for Astrologer (Dynamic Availability Engine)
    public function getAstrologerTimeSlots(Request $request)
    {
        if ($request->has('astrologerId') && !$request->has('astrologer_id')) {
            $request->merge(['astrologer_id' => $request->astrologerId]);
        }
        if (!$request->has('astrologer_id') && $request->has('userId')) {
            $astroRec = DB::table('astrologers')->where('userId', $request->userId)->first();
            if ($astroRec) {
                $request->merge(['astrologer_id' => $astroRec->id]);
            }
        }
        if ($request->has('astrologer_id')) {
            $astroRec = DB::table('astrologers')->where('id', $request->astrologer_id)->orWhere('userId', $request->astrologer_id)->first();
            if ($astroRec) {
                $request->merge(['astrologer_id' => $astroRec->id]);
            }
        }
        if ($request->has('booking_date') && !$request->has('date')) {
            $request->merge(['date' => $request->booking_date]);
        } elseif ($request->has('bookingDate') && !$request->has('date')) {
            $request->merge(['date' => $request->bookingDate]);
        }
        if ($request->has('pujaId') && !$request->has('puja_id')) {
            $request->merge(['puja_id' => $request->pujaId]);
        }

        $validator = Validator::make($request->all(), [
            'astrologer_id' => 'required|exists:astrologers,id',
            'date' => 'required|date|after_or_equal:today',
            'consultation_service_id' => 'nullable|integer',
            'astrologer_type_id' => 'nullable|integer',
            'reiki_service_id' => 'nullable|integer',
            'puja_id' => 'nullable|integer',
            'is_reiki' => 'nullable|in:0,1',
            'is_puja' => 'nullable|in:0,1',
            'duration' => 'nullable|integer|min:5',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => $validator->errors()->first(),
                'data' => [],
                'slots' => [],
                'recordList' => []
            ], 400);
        }

        if ($request->has('puja_id') || $request->is_puja == 1) {
            $serviceMode = 2;
            $serviceTypeId = $request->puja_id;
        } elseif ($request->has('reiki_service_id') || $request->is_reiki == 1) {
            $serviceMode = 1;
            $serviceTypeId = $request->reiki_service_id ?? $request->consultation_service_id;
        } else {
            $serviceMode = 0;
            $serviceTypeId = $request->astrologer_type_id ?? $request->consultation_service_id;
        }

        $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
        $result = $slotService->getAvailableSlots(
            (int) $request->astrologer_id,
            $request->date,
            $serviceTypeId ? (int) $serviceTypeId : null,
            $serviceMode,
            $request->duration ? (int) $request->duration : null
        );

        return response()->json([
            'status' => 200,
            'message' => $result['message'],
            'duration' => $result['duration'],
            'data' => $result['data'],      // Array of 24h strings for backward compatibility
            'slots' => $result['slots'],    // Detailed objects with 12h display and duration
            'recordList' => $result['slots'],
            'time_slots' => $result['slots'],
        ], 200);
    }

    // Reserve slot for concurrency protection
    public function reserveAppointmentSlot(Request $request)
    {
        if (!$this->resolveAuthenticatedActor($request)['user']
            && ($denied = $this->consultGuard('reserveAppointmentSlot', 'no token', 401))) {
            return $denied;
        }
        if ($request->has('astrologerId') && !$request->has('astrologer_id')) {
            $request->merge(['astrologer_id' => $request->astrologerId]);
        }
        if (!$request->has('astrologer_id') && $request->has('userId')) {
            $astroRec = DB::table('astrologers')->where('userId', $request->userId)->first();
            if ($astroRec) {
                $request->merge(['astrologer_id' => $astroRec->id]);
            }
        }
        if ($request->has('astrologer_id')) {
            $astroRec = DB::table('astrologers')->where('id', $request->astrologer_id)->orWhere('userId', $request->astrologer_id)->first();
            if ($astroRec) {
                $request->merge(['astrologer_id' => $astroRec->id]);
            }
        }
        if ($request->has('date') && !$request->has('booking_date')) {
            $request->merge(['booking_date' => $request->date]);
        } elseif ($request->has('bookingDate') && !$request->has('booking_date')) {
            $request->merge(['booking_date' => $request->bookingDate]);
        }
        if ($request->has('time') && !$request->has('booking_time')) {
            $request->merge(['booking_time' => $request->time]);
        }
        if ($request->has('pujaId') && !$request->has('puja_id')) {
            $request->merge(['puja_id' => $request->pujaId]);
        }
        if ($request->has('reiki_id') && !$request->has('reiki_service_id')) {
            $request->merge(['reiki_service_id' => $request->reiki_id]);
        }
        if ($request->has('reikiId') && !$request->has('reiki_service_id')) {
            $request->merge(['reiki_service_id' => $request->reikiId]);
        }
        if ($request->has('reikiServiceId') && !$request->has('reiki_service_id')) {
            $request->merge(['reiki_service_id' => $request->reikiServiceId]);
        }
        if ($request->has('isReiki') && !$request->has('is_reiki')) {
            $request->merge(['is_reiki' => $request->isReiki]);
        }

        $serviceTypeId = $request->puja_id
            ?? $request->reiki_service_id
            ?? $request->consultation_service_id
            ?? $request->astrologer_type_id
            ?? $request->service_id
            ?? $request->serviceId;

        $isReikiBool = ($request->is_reiki == 1 || $request->is_reiki === '1' || $request->is_reiki === true || $request->is_reiki === 'true' || $request->has('reiki_service_id'));
        if (!$isReikiBool && !empty($serviceTypeId)) {
            if (\App\Models\ReikiService::where('id', $serviceTypeId)->exists()) {
                $isReikiBool = true;
            }
        }

        if ($isReikiBool && !$request->has('is_reiki')) {
            $request->merge(['is_reiki' => 1]);
        }

        $validator = Validator::make($request->all(), [
            'astrologer_id' => 'required|exists:astrologers,id',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time' => 'required',
            'duration' => 'nullable|integer|min:5',
            'is_reiki' => 'nullable',
            'is_puja' => 'nullable',
            'puja_id' => 'nullable|integer',
            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $userId = \Illuminate\Support\Facades\Auth::guard('api')->id() ?? $request->user_id;
        $serviceMode = ($request->has('puja_id') || $request->is_puja == 1)
            ? 2
            : ($isReikiBool ? 1 : 0);
        $serviceTypeId = $serviceMode === 2
            ? $request->puja_id
            : ($request->reiki_service_id ?? $request->consultation_service_id ?? $request->astrologer_type_id);

        $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
        $duration = $slotService->resolveDuration(
            (int) $request->astrologer_id,
            $serviceTypeId ? (int) $serviceTypeId : null,
            $serviceMode,
            $request->duration ? (int) $request->duration : null
        );

        $reservation = $slotService->reserveSlot(
            (int) $request->astrologer_id,
            $request->booking_date,
            $request->booking_time,
            $duration,
            $userId,
            $serviceMode
        );

        if (!$reservation) {
            return response()->json([
                'status' => 400,
                'message' => 'The selected time slot is no longer available or overlaps with another appointment.'
            ], 400);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Slot reserved for 10 minutes.',
            'reservation_token' => $reservation->token,
            'expires_at' => $reservation->expires_at->toIso8601String(),
            'booking_time' => $reservation->booking_time,
            'end_time' => $reservation->end_time,
        ], 200);
    }

    // 3. Book Consultation / Reiki (Phase 3 Hardened)
    public function bookConsultation(Request $request)
    {
        // 1. Resolve and Enforce Authenticated User
        $authUser = Auth::guard('api')->user();
        if (!$authUser && function_exists('resolveUserAndToken')) {
            $authResult = resolveUserAndToken($request);
            $authUser = $authResult['user'] ?? null;
        }

        // Support backward compatibility if user_id is passed, but enforce auth when token present
        $userId = $authUser ? $authUser->id : $request->user_id;

        if (!$userId) {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthenticated user. Please login to book an appointment.'
            ], 401);
        }

        $user = \App\Models\UserModel\User::find($userId);
        if (!$user) {
            return response()->json([
                'status' => 404,
                'message' => 'User not found.'
            ], 404);
        }

        // Normalize payment_method so mobile apps sending 'razorpay', 'online', 'Razorpay', etc. succeed cleanly
        if ($request->has('payment_method')) {
            $rawPm = strtolower(trim((string) $request->payment_method));
            if ($rawPm === 'wallet') {
                $request->merge(['payment_method' => 'wallet']);
            } elseif (in_array($rawPm, ['gateway', 'razorpay', 'online', 'upi', 'card', 'netbanking'])) {
                $request->merge(['payment_method' => $rawPm === 'gateway' ? 'gateway' : 'razorpay']);
            }
        }

        $validator = Validator::make($request->all(), [
            'astrologer_id' => 'required|exists:astrologers,id',
            'consultation_service_id' => 'sometimes|required',
            'astrologer_type_id' => 'sometimes|required',
            'reiki_service_id' => 'sometimes|required',
            'is_reiki' => 'sometimes|in:0,1',
            'booking_date' => 'required|date',
            'booking_time' => 'required',
            'payment_method' => 'required|in:wallet,gateway,razorpay,online',
            'reservation_token' => 'nullable|string',
            'coupon_code' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => $validator->errors()->first()
            ]);
        }

        $astrologerId = (int) $request->astrologer_id;
        $astrologer = Astrologer::where('id', $astrologerId)->where('isDelete', 0)->first();
        if (!$astrologer) {
            return response()->json([
                'status' => 404,
                'message' => 'Astrologer not found or inactive.'
            ]);
        }

        if ($request->has('reiki_id') && !$request->has('reiki_service_id')) {
            $request->merge(['reiki_service_id' => $request->reiki_id]);
        }
        if ($request->has('reikiId') && !$request->has('reiki_service_id')) {
            $request->merge(['reiki_service_id' => $request->reikiId]);
        }
        if ($request->has('reikiServiceId') && !$request->has('reiki_service_id')) {
            $request->merge(['reiki_service_id' => $request->reikiServiceId]);
        }
        if ($request->has('isReiki') && !$request->has('is_reiki')) {
            $request->merge(['is_reiki' => $request->isReiki]);
        }

        // Determine if this is Reiki or Consultation
        $isReiki = 0;
        if ($request->has('is_reiki') && ($request->is_reiki == 1 || $request->is_reiki === '1' || $request->is_reiki === true || $request->is_reiki === 'true')) {
            $isReiki = 1;
        } elseif ($request->has('reiki_service_id')) {
            $isReiki = 1;
        }

        $serviceTypeId = $request->reiki_service_id ?? $request->astrologer_type_id ?? $request->consultation_service_id ?? $request->service_id ?? $request->serviceId;

        if (!$isReiki && !empty($serviceTypeId) && \App\Models\ReikiService::where('id', $serviceTypeId)->exists()) {
            $isReiki = 1;
        }

        if (!$serviceTypeId) {
            return response()->json([
                'status' => 400,
                'message' => 'Service ID is required (consultation_service_id, astrologer_type_id, or reiki_service_id).'
            ]);
        }

        // 2. Strict Practitioner-Service Mapping Validation
        if ($isReiki === 1) {
            $reikiCatalogue = ReikiService::where('id', $serviceTypeId)->where('isActive', 1)->first();
            if (!$reikiCatalogue) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Selected Reiki service does not exist or is inactive in catalogue.'
                ]);
            }

            $serviceMapping = AstrologerReikiService::where('astrologer_id', $astrologerId)
                ->where('reiki_service_id', $serviceTypeId)
                ->where('is_active', 1)
                ->first();

            if (!$serviceMapping) {
                return response()->json([
                    'status' => 400,
                    'message' => 'This Reiki service is not mapped or active for this practitioner.'
                ]);
            }
        } else {
            $typeCatalogue = AstrologerType::where('id', $serviceTypeId)->where('isActive', 1)->first();
            if (!$typeCatalogue) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Selected Consultation service type does not exist or is inactive.'
                ]);
            }

            $serviceMapping = AstrologerConsultationService::where('astrologer_id', $astrologerId)
                ->where('consultation_service_id', $serviceTypeId)
                ->where('is_active', 1)
                ->first();

            if (!$serviceMapping) {
                return response()->json([
                    'status' => 400,
                    'message' => 'This Consultation service is not mapped or active for this practitioner.'
                ]);
            }
        }

        // 3. Server-Side Price & Duration Resolution
        $basePrice = (float) $serviceMapping->price;
        $duration = (int) ($serviceMapping->duration ?: 30);
        if (!empty($serviceMapping->duration_unit) && in_array(strtolower($serviceMapping->duration_unit), ['hour', 'hours'])) {
            $duration *= 60;
        }

        // 4. Server-Side GST Calculation (18%)
        $gstAmount = round($basePrice * 0.18, 2);

        // 5. Server-Side Promo / Coupon Validation & Calculation
        $couponDiscount = 0;
        $couponCodeApplied = null;
        $promoReservation = null;
        $promoServiceType = $isReiki === 1 ? 'reiki' : 'consultation';

        if (\App\Services\PromoCodeService::isEnabled() && ($request->filled('promo_code') || $request->filled('promo_usage_id'))) {
            $promoSvc = app(\App\Services\PromoCodeService::class);
            if ($request->filled('promo_usage_id')) {
                $expectedPaymentRef = $request->filled('razorpay_order_id') ? (string) $request->razorpay_order_id : null;
                $res = $promoSvc->validateReservedUsage(
                    (int) $request->promo_usage_id,
                    (int) $userId,
                    $promoServiceType,
                    (float) $basePrice,
                    $expectedPaymentRef
                );
                if (!$res['ok']) {
                    return response()->json(['status' => 400, 'message' => $res['message']], 400);
                }
                $couponDiscount = (float) $res['discount_amount'];
                $couponCodeApplied = $res['promo']->code;
                $promoReservation = [
                    'usage' => $res['usage'],
                    'promo' => $res['promo'],
                    'code' => $couponCodeApplied,
                    'original_amount' => $res['original_amount'],
                    'discount_amount' => $couponDiscount,
                ];
            } else {
                $res = $promoSvc->reserve((string) $request->promo_code, $promoServiceType, (int) $userId, [
                    'astrologer_id' => $astrologerId,
                    'service_id' => $serviceTypeId,
                ]);
                if (!$res['ok']) {
                    return response()->json(['status' => 400, 'message' => $res['message']], 400);
                }
                $couponDiscount = (float) $res['discount_amount'];
                $couponCodeApplied = $res['code'];
                $promoReservation = $res;
            }
        } elseif (!empty($request->coupon_code)) {
            $coupon = Coupon::where('couponCode', trim($request->coupon_code))
                ->where('isActive', 1)
                ->where('isDelete', 0)
                ->first();

            if (!$coupon) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Invalid or inactive coupon code.'
                ]);
            }

            $now = Carbon::now();
            if (!empty($coupon->validFrom) && $now->lt(Carbon::parse($coupon->validFrom))) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Coupon code is not valid yet.'
                ]);
            }
            if (!empty($coupon->validTo) && $now->gt(Carbon::parse($coupon->validTo))) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Coupon code has expired.'
                ]);
            }
            if (!empty($coupon->minAmount) && $basePrice < (float) $coupon->minAmount) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Minimum order amount for this coupon is ' . $coupon->minAmount
                ]);
            }

            if (preg_match('/(\d+)%/', $coupon->name, $matches)) {
                $discountPercent = (float) $matches[1];
                $couponDiscount = round(($basePrice * $discountPercent) / 100, 2);
            } else {
                $couponDiscount = round($basePrice * 0.10, 2);
            }

            if (!empty($coupon->maxAmount) && $couponDiscount > (float) $coupon->maxAmount) {
                $couponDiscount = (float) $coupon->maxAmount;
            }

            $couponCodeApplied = $coupon->couponCode;
        }

        $finalPrice = max(0, round($basePrice + $gstAmount - $couponDiscount, 2));
        $releasePromo = function () use ($promoReservation): void {
            if (!empty($promoReservation['usage'])) {
                app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoReservation['usage']->id);
            }
        };

        // 6. Slot Reservation & Availability Check
        $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
        $reservationToken = $request->reservation_token ? trim($request->reservation_token) : null;

        if ($reservationToken) {
            $validatedReservation = $slotService->validateReservationToken(
                $reservationToken,
                $astrologerId,
                $request->booking_date,
                $request->booking_time,
                $duration,
                $userId,
                $isReiki
            );

            if (!$validatedReservation) {
                // Graceful fallback: check if slot is still available for this astrologer and date
                $isAvailable = $slotService->isSlotAvailable($astrologerId, $request->booking_date, $request->booking_time, $duration, null, $reservationToken);
                if ($isAvailable) {
                    $validatedReservation = \App\Models\ScheduledSlotReservation::where('token', $reservationToken)
                        ->where('astrologer_id', $astrologerId)
                        ->where('booking_date', $request->booking_date)
                        ->first();
                } else {
                    $releasePromo();
                    return response()->json([
                        'status' => 400,
                        'message' => 'Your slot reservation has expired or is invalid. Please select the slot again.'
                    ]);
                }
            }
        } else {
            if (!$slotService->isSlotAvailable($astrologerId, $request->booking_date, $request->booking_time, $duration)) {
                $releasePromo();
                return response()->json([
                    'status' => 400,
                    'message' => 'This time slot is no longer available or overlaps with an existing appointment.'
                ]);
            }
        }

        $slotStart = Carbon::parse($request->booking_date . ' ' . $request->booking_time);
        $slotEnd = $slotStart->copy()->addMinutes($duration);

        // 7. Atomic Concurrency Lock and Payment Processing
        $lockKey = "slot_book_{$astrologerId}_{$request->booking_date}_" . $slotStart->format('Hi');

        DB::beginTransaction();
        $lockAcquired = false;

        try {
            $lockRes = DB::select("SELECT GET_LOCK(?, 5) as acquired", [$lockKey]);
            $lockAcquired = !empty($lockRes) && $lockRes[0]->acquired == 1;

            // Re-verify availability inside lock to prevent race conditions
            if (!$slotService->isSlotAvailable($astrologerId, $request->booking_date, $request->booking_time, $duration, null, $reservationToken)) {
                DB::rollBack();
                $releasePromo();
                return response()->json([
                    'status' => 400,
                    'message' => 'This time slot was just booked by another user. Please choose another slot.'
                ]);
            }

            // Wallet payment
            if ($request->payment_method === 'wallet') {
                $userWallet = UserWallet::where('userId', $userId)->lockForUpdate()->first();
                if (!$userWallet || (float) $userWallet->amount < $finalPrice) {
                    DB::rollBack();
                    $releasePromo();
                    return response()->json([
                        'status' => 400,
                        'message' => 'Insufficient wallet balance. Please recharge your wallet.'
                    ]);
                }

                $userWallet->amount -= $finalPrice;
                $userWallet->save();

                WalletTransaction::create([
                    'userId' => $userId,
                    'amount' => $finalPrice,
                    'isCredit' => 0,
                    'transactionType' => ($isReiki ? 'Reiki Booking' : 'Consultation Booking'),
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);
            }

            // Gateway (Razorpay / Online) payment
            $resolvedPaymentId = $request->razorpay_payment_id ?? $request->payment_id ?? $request->razorpayPaymentId ?? $request->transaction_id ?? null;
            if (in_array($request->payment_method, ['gateway', 'razorpay', 'online'])) {
                $paymentId = $resolvedPaymentId;

                if (!$paymentId) {
                    DB::rollBack();
                    $releasePromo();
                    return response()->json([
                        'status' => 400,
                        'message' => 'Payment ID is required for online payments.'
                    ]);
                }

                // Idempotency: Prevent duplicate payment consumption
                $alreadyUsed = ConsultationBooking::where('payment_id', $paymentId)->exists()
                    || DB::table('payment')->where('paymentReference', $paymentId)->exists();
                if ($alreadyUsed) {
                    DB::rollBack();
                    $releasePromo();
                    return response()->json([
                        'status' => 400,
                        'message' => 'Duplicate payment: this payment ID has already been processed.'
                    ]);
                }

                $enforcePaymentProof = config('consultation.require_payment_signature', false);
                if (empty($request->razorpay_order_id) || empty($request->razorpay_signature)) {
                    \Illuminate\Support\Facades\Log::warning('bookConsultation: gateway payment without razorpay_order_id/razorpay_signature' . ($enforcePaymentProof ? ' (refused)' : ' (accepted: CONSULT_REQUIRE_PAYMENT_SIGNATURE=false)'));
                    if ($enforcePaymentProof) {
                        DB::rollBack();
                        $releasePromo();
                        return response()->json([
                            'status' => 400,
                            'message' => 'Payment verification failed: razorpay_order_id and razorpay_signature are required.'
                        ], 400);
                    }
                }
                if (!empty($request->razorpay_order_id) && !empty($request->razorpay_signature)) {
                    $paymentModeFlag = DB::table('systemflag')->where('name', 'PaymentMode')->value('value');
                    if (strtolower($paymentModeFlag) == 'sandbox' || strtolower($paymentModeFlag) == 'test') {
                        $keyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                        $keySecret = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
                    } else {
                        $keyId = DB::table('systemflag')->where('name', 'razorpayLivekeyId')->value('value');
                        $keySecret = DB::table('systemflag')->where('name', 'razorpayLiveSecretkey')->value('value');
                        if (!$keyId || !$keySecret) {
                            $keyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                            $keySecret = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
                        }
                    }

                    if ($keyId && $keySecret) {
                        $api = new \Razorpay\Api\Api($keyId, $keySecret);
                        $attributes = [
                            'razorpay_order_id' => $request->razorpay_order_id,
                            'razorpay_payment_id' => $paymentId,
                            'razorpay_signature' => $request->razorpay_signature,
                        ];
                        $api->utility->verifyPaymentSignature($attributes);
                        if ($enforcePaymentProof) {
                            // Amount and status must match the server-computed price (paise)
                            $rzpOrder = $api->order->fetch($request->razorpay_order_id);
                            $rzpPayment = $api->payment->fetch($paymentId);
                            $expectedPaise = (int) round($finalPrice * 100);
                            if ((int) $rzpOrder->amount !== $expectedPaise
                                || (string) $rzpPayment->order_id !== (string) $request->razorpay_order_id
                                || !in_array((string) $rzpPayment->status, ['captured', 'authorized'], true)) {
                                \Illuminate\Support\Facades\Log::warning('bookConsultation: Razorpay amount/status mismatch', ['expected_paise' => $expectedPaise, 'order_paise' => (int) $rzpOrder->amount, 'payment_status' => (string) $rzpPayment->status]);
                                DB::rollBack();
                                $releasePromo();
                                return response()->json([
                                    'status' => 400,
                                    'message' => 'Payment verification failed: amount or payment status does not match this booking.'
                                ], 400);
                            }
                        }
                    }
                }
            }

            // 8. Create ConsultationBooking record with full lifecycle snapshot
            $bookingAttrs = [
                'user_id' => $userId,
                'astrologer_id' => $astrologerId,
                'consultation_service_id' => $serviceTypeId,
                'is_reiki' => $isReiki,
                'booking_date' => $request->booking_date,
                'booking_time' => $slotStart->format('H:i:s'),
                'duration' => $duration,
                'end_time' => $slotEnd->format('H:i:s'),
                'amount' => $basePrice,
                'gst' => $gstAmount,
                'coupon_discount' => $couponDiscount,
                'total_amount' => $finalPrice,
                'coupon_code' => $couponCodeApplied,
                'payment_method' => $request->payment_method,
                'payment_id' => $resolvedPaymentId,
                'payment_status' => 'paid',
                'status' => 'confirmed',
                'practitioner_acceptance' => 'pending',
                'session_status' => 'pending',
                'settlement_status' => 'pending',
            ];
            if (!empty($promoReservation['usage']) && \Illuminate\Support\Facades\Schema::hasColumn('consultation_bookings', 'promo_code_id')) {
                $bookingAttrs['promo_code_id'] = $promoReservation['promo']?->id;
                $bookingAttrs['promo_code'] = $promoReservation['code'] ?? $couponCodeApplied;
                $bookingAttrs['original_amount'] = $promoReservation['original_amount'] ?? $basePrice;
                $bookingAttrs['discount_amount'] = $couponDiscount;
            }
            $booking = ConsultationBooking::create($bookingAttrs);

            // Single-use token enforcement: mark reservation as 'booked'
            if ($reservationToken) {
                $slotService->releaseReservation($reservationToken, 'booked');
            }

            // Audit history
            $booking->logHistory(
                'created',
                'user',
                $userId,
                'Appointment confirmed via ' . $request->payment_method . ' (' . ($isReiki ? 'Reiki' : 'Consultation with Expert') . ')',
                'confirmed',
                [
                    'service_type_id' => $serviceTypeId,
                    'base_price' => $basePrice,
                    'gst' => $gstAmount,
                    'coupon_discount' => $couponDiscount,
                    'total_amount' => $finalPrice,
                    'duration' => $duration,
                    'payment_method' => $request->payment_method,
                    'reservation_token' => $reservationToken,
                ]
            );

            DB::commit();

            if (!empty($promoReservation['usage'])) {
                app(\App\Services\PromoCodeService::class)->confirmUsage((int) $promoReservation['usage']->id, [
                    'booking_id' => $booking->id,
                    'payment_reference' => $request->razorpay_order_id ?? $resolvedPaymentId ?? null,
                ]);
            }

            // 9. Dispatch notifications to customer and practitioner
            try {
                $this->sendAppointmentNotifications($booking, $user, $astrologer, (bool)$isReiki);
            } catch (\Exception $notifEx) {
                \Illuminate\Support\Facades\Log::warning('Appointment notification dispatch warning: ' . $notifEx->getMessage());
            }

            return response()->json([
                'status' => 200,
                'message' => ($isReiki ? 'Reiki' : 'Consultation') . ' appointment successfully booked and confirmed.',
                'data' => $booking->fresh()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            if (!empty($promoReservation['usage'])) {
                app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoReservation['usage']->id);
            }
            return response()->json([
                'status' => 500,
                'message' => 'Failed to book appointment: ' . $e->getMessage()
            ], 500);
        } finally {
            if ($lockAcquired) {
                try {
                    DB::select("SELECT RELEASE_LOCK(?)", [$lockKey]);
                } catch (\Exception $e) {}
            }
        }
    }

    /**
     * Send in-app and push notifications for a newly created scheduled appointment.
     */
    private function sendAppointmentNotifications(ConsultationBooking $booking, $user, $astrologer, bool $isReiki)
    {
        $serviceName = $isReiki ? 'Reiki' : 'Consultation';
        $formattedDate = date('d M Y, h:i A', strtotime($booking->booking_date . ' ' . $booking->booking_time));

        // 1. In-app notification to Customer
        DB::table('user_notifications')->insert([
            'userId' => $user->id,
            'title' => "{$serviceName} Appointment Confirmed",
            'description' => "Your {$serviceName} appointment with {$astrologer->name} is confirmed for {$formattedDate}.",
            'notificationId' => null,
            'createdBy' => $user->id,
            'modifiedBy' => $user->id,
            'notification_type' => 0,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // 2. In-app notification to Practitioner
        $astrologerUserId = $astrologer->userId ?? $astrologer->id;
        DB::table('user_notifications')->insert([
            'userId' => $astrologerUserId,
            'title' => "New {$serviceName} Appointment Assigned",
            'description' => "New appointment booked by {$user->name} on {$formattedDate}. Please accept or reject.",
            'notificationId' => null,
            'createdBy' => $user->id,
            'modifiedBy' => $user->id,
            'notification_type' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        // 3. Push notifications via OneSignal if device subscriptions exist
        try {
            $userDevice = DB::table('user_device_details')
                ->where('userId', $user->id)
                ->whereNotNull('subscription_id')
                ->pluck('subscription_id')
                ->toArray();

            if (!empty($userDevice) && class_exists('\App\Services\OneSignalService')) {
                $oneSignal = new \App\Services\OneSignalService();
                $oneSignal->sendNotification($userDevice, [
                    'title' => "{$serviceName} Appointment Confirmed",
                    'body' => ['description' => "Your appointment with {$astrologer->name} is confirmed for {$formattedDate}."],
                ]);
            }

            $astroDevice = DB::table('user_device_details')
                ->where('userId', $astrologerUserId)
                ->whereNotNull('subscription_id')
                ->pluck('subscription_id')
                ->toArray();

            if (!empty($astroDevice) && class_exists('\App\Services\OneSignalService')) {
                $oneSignal = new \App\Services\OneSignalService();
                $oneSignal->sendNotification($astroDevice, [
                    'title' => "New {$serviceName} Appointment",
                    'body' => ['description' => "New {$serviceName} appointment with {$user->name} on {$formattedDate}."],
                ]);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('OneSignal push notification skipped: ' . $e->getMessage());
        }

        // 4. FCM (after commit, de-duplicated): new booking request to the Astrologer, booking received to the Customer
        \App\Services\ConsultationNotifier::notify((int) $booking->id, 'consultation_requested', 'astrologer');
        \App\Services\ConsultationNotifier::notify((int) $booking->id, 'consultation_booked', 'customer');
    }

    /** Legacy 'type' values used by callers -> ConsultationNotifier events. */
    private const NOTIFY_EVENT_MAP = [
        'appointment_accepted' => 'consultation_accepted',
        'appointment_rejected' => 'consultation_rejected',
        'appointment_cancelled' => 'consultation_cancelled',
        'appointment_rescheduled' => 'consultation_rescheduled',
        'session_completed' => 'consultation_completed',
    ];

    /**
     * Send in-app and push notification to Customer.
     * Bell row is written immediately (same transaction); pushes are sent only after commit.
     */
    private function notifyCustomer($userId, $title, $description, $extraData = [])
    {
        $this->notifyParty('customer', $userId, $title, $description, $extraData, 0);
    }

    /**
     * Send in-app and push notification to Practitioner.
     * Bell row is written immediately (same transaction); pushes are sent only after commit.
     */
    private function notifyPractitioner($astrologerUserId, $title, $description, $extraData = [])
    {
        $this->notifyParty('astrologer', $astrologerUserId, $title, $description, $extraData, 1);
    }

    private function notifyParty(string $recipient, $userId, $title, $description, array $extraData, int $bellType): void
    {
        try {
            DB::table('user_notifications')->insert([
                'userId' => $userId,
                'title' => $title,
                'description' => $description,
                'notificationId' => null,
                'createdBy' => $userId,
                'modifiedBy' => $userId,
                'notification_type' => $bellType,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('notify' . ucfirst($recipient) . ' bell error: ' . $e->getMessage());
        }

        // 1. FCM: typed, de-duplicated, after commit (ConsultationNotifier) when the event is known;
        //    otherwise the previous payload, now also sent only after commit.
        $event = $extraData['event'] ?? (self::NOTIFY_EVENT_MAP[$extraData['type'] ?? ''] ?? null);
        $bookingId = (int) ($extraData['booking_id'] ?? 0);
        if ($event && $bookingId > 0) {
            \App\Services\ConsultationNotifier::notify($bookingId, $event, $recipient, ['description' => $description]);
        } else {
            DB::afterCommit(function () use ($userId, $title, $description, $extraData) {
                try {
                    $devices = DB::table('user_device_details')
                        ->where('userId', $userId)
                        ->where('isActive', 1)
                        ->whereNotNull('fcmToken')
                        ->where('fcmToken', '!=', '')
                        ->get();
                    if ($devices->isNotEmpty()) {
                        \App\Services\FCMService::send($devices, [
                            'title' => $title,
                            'body' => array_merge(['description' => $description], $extraData),
                        ]);
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Consultation legacy push failed', ['error' => class_basename($e)]);
                }
            });
        }

        // 2. OneSignal (secondary, unchanged content), after commit
        DB::afterCommit(function () use ($userId, $title, $description) {
            try {
                $subs = DB::table('user_device_details')
                    ->where('userId', $userId)
                    ->whereNotNull('subscription_id')
                    ->where('subscription_id', '!=', '')
                    ->pluck('subscription_id')
                    ->toArray();
                if (!empty($subs) && class_exists('\App\Services\OneSignalService')) {
                    $result = (new \App\Services\OneSignalService())->sendNotification($subs, [
                        'title' => $title,
                        'body' => ['description' => $description],
                    ]);
                    if (!is_array($result) || !empty($result['errors'])) {
                        \Illuminate\Support\Facades\Log::warning('Consultation OneSignal push failed');
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Consultation OneSignal push failed', ['error' => class_basename($e)]);
            }
        });
    }

    /**
     * Security switch (config consultation.require_auth / CONSULT_REQUIRE_AUTH).
     * Off: logs what would be refused and returns null (current app builds keep working).
     * On: returns the error response (401 unauthenticated, 404 not a party to the booking).
     */
    private function consultGuard(string $endpoint, string $reason, int $http): ?\Illuminate\Http\JsonResponse
    {
        if (config('consultation.require_auth', false)) {
            \Illuminate\Support\Facades\Log::warning($endpoint . ' refused: ' . $reason);
            $message = $http === 401 ? 'Authentication is required.' : ($http === 404 ? 'Booking not found.' : 'Unauthorized.');
            return response()->json(['status' => $http, 'message' => $message], $http);
        }
        \Illuminate\Support\Facades\Log::warning($endpoint . ' would be refused when CONSULT_REQUIRE_AUTH=true: ' . $reason);
        return null;
    }

    private function isBookingParty(ConsultationBooking $booking, array $actor): bool
    {
        return $actor['user'] && (
            (int) $booking->user_id === (int) $actor['user_id']
            || ($actor['astrologer_id'] && (int) $booking->astrologer_id === (int) $actor['astrologer_id'])
        );
    }

    /**
     * Resolve the authenticated Astrologer from verified token/session.
     * Never trusts astrologer_id sent in the request body.
     */
    private function resolveAuthenticatedAstrologer(Request $request)
    {
        $authUser = $request->attributes->get('authenticated_user');
        if (!$authUser) {
            $authUser = Auth::guard('api')->user();
        }
        if (!$authUser && function_exists('resolveUserAndToken')) {
            $auth = resolveUserAndToken($request);
            $authUser = $auth['user'] ?? null;
        }
        if (!$authUser) {
            $authUser = Auth::guard('web')->user();
        }

        if (!$authUser) {
            return null;
        }

        return Astrologer::where('userId', $authUser->id)
            ->first();
    }

    /**
     * POST /api/acceptConsultationBooking
     * Accepts a scheduled Consultation (is_reiki=0) or Reiki (is_reiki=1) booking.
     */
    public function acceptConsultationBooking(Request $request)
    {
        // 1. Authenticate Astrologer strictly from Bearer token
        $astrologer = $this->resolveAuthenticatedAstrologer($request);
        if (!$astrologer) {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthenticated: Valid astrologer Bearer token is required.'
            ], 401);
        }

        // 2. Normalize and validate booking_id
        $bookingId = $request->booking_id ?? $request->bookingId ?? $request->id;
        if (empty($bookingId) || !is_numeric($bookingId)) {
            return response()->json([
                'status' => 400,
                'message' => 'The booking_id field is required and must be a valid integer.'
            ], 400);
        }

        // 3. Find booking
        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($bookingId);
        if (!$booking) {
            return response()->json([
                'status' => 404,
                'message' => 'Consultation booking not found.'
            ], 404);
        }

        // 4. Verify ownership - Astrologer can ONLY accept bookings assigned to them
        if ((int)$booking->astrologer_id !== (int)$astrologer->id) {
            return response()->json([
                'status' => 403,
                'message' => 'Unauthorized: This appointment is not assigned to you.'
            ], 403);
        }

        $serviceName = $booking->is_reiki ? 'Reiki' : 'Consultation';

        // 5. Eligibility & Duplicate / Conflict Checks
        if ($booking->practitioner_acceptance === 'accepted') {
            return response()->json([
                'status' => 400,
                'message' => "Cannot accept: This {$serviceName} appointment has already been accepted."
            ], 400);
        }

        if ($booking->practitioner_acceptance === 'rejected') {
            return response()->json([
                'status' => 400,
                'message' => "Cannot accept: This {$serviceName} appointment has already been rejected."
            ], 400);
        }

        $statusLower = strtolower((string)$booking->status);
        if (in_array($statusLower, ['cancelled', 'completed', 'failed'])) {
            return response()->json([
                'status' => 400,
                'message' => "Cannot accept: This appointment is already {$statusLower}."
            ], 400);
        }

        $sessionStatusLower = strtolower((string)$booking->session_status);
        if (in_array($sessionStatusLower, ['completed', 'missed'])) {
            return response()->json([
                'status' => 400,
                'message' => "Cannot accept: This session is already {$sessionStatusLower}."
            ], 400);
        }

        // 6. DB Transaction with row locking
        return DB::transaction(function () use ($booking, $astrologer, $serviceName) {
            $lockedBooking = ConsultationBooking::with(['user', 'astrologer'])
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            // Re-verify under lock to prevent concurrent races
            if ($lockedBooking->practitioner_acceptance === 'accepted') {
                return response()->json([
                    'status' => 400,
                    'message' => "Cannot accept: This {$serviceName} appointment has already been accepted."
                ], 400);
            }
            if ($lockedBooking->practitioner_acceptance === 'rejected' || in_array(strtolower((string)$lockedBooking->status), ['cancelled', 'completed', 'failed'])) {
                return response()->json([
                    'status' => 400,
                    'message' => "Cannot accept: This appointment is no longer eligible for acceptance."
                ], 400);
            }

            $now = Carbon::now();
            $lockedBooking->practitioner_acceptance = 'accepted';
            $lockedBooking->accepted_at = $now;
            $lockedBooking->rejection_reason = null;
            $lockedBooking->status = 'confirmed';
            $lockedBooking->save();

            // Record booking history
            $lockedBooking->logHistory(
                'accepted',
                'astrologer',
                (int) $astrologer->id,
                $astrologer->name . " accepted the {$serviceName} appointment.",
                'confirmed',
                ['accepted_at' => $now->toDateTimeString(), 'is_reiki' => (int) $lockedBooking->is_reiki]
            );

            // Trigger Customer Notification (in-app, FCM, OneSignal)
            $formattedDate = date('d M Y, h:i A', strtotime($lockedBooking->booking_date . ' ' . $lockedBooking->booking_time));
            $this->notifyCustomer(
                $lockedBooking->user_id,
                "{$serviceName} Appointment Confirmed",
                "{$astrologer->name} has accepted your {$serviceName} appointment for {$formattedDate}.",
                [
                    'booking_id' => $lockedBooking->id,
                    'type' => 'appointment_accepted',
                    'is_reiki' => (int) $lockedBooking->is_reiki
                ]
            );

            $freshBooking = $lockedBooking->fresh(['user', 'astrologer']);
            if ($freshBooking->astrologer) {
                $freshBooking->astrologer->makeHidden([
                    'aadharNo', 'pancardNo', 'aadhar_card', 'pan_card', 'certificate', 'ifscCode',
                    'bankBranch', 'bankName', 'accountType', 'accountNumber', 'upi', 'accountHolderName',
                    'email', 'contactNo', 'whatsappNo', 'address', 'minimumEarning', 'maximumEarning',
                ]);
            }

            return response()->json([
                'status' => 200,
                'message' => "{$serviceName} booking accepted successfully.",
                'data' => $freshBooking
            ], 200);
        });
    }

    /**
     * POST /api/rejectConsultationBooking
     * Rejects a scheduled Consultation (is_reiki=0) or Reiki (is_reiki=1) booking.
     */
    public function rejectConsultationBooking(Request $request)
    {
        // 1. Authenticate Astrologer strictly from Bearer token
        $astrologer = $this->resolveAuthenticatedAstrologer($request);
        if (!$astrologer) {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthenticated: Valid astrologer Bearer token is required.'
            ], 401);
        }

        // 2. Normalize and validate booking_id
        $bookingId = $request->booking_id ?? $request->bookingId ?? $request->id;
        if (empty($bookingId) || !is_numeric($bookingId)) {
            return response()->json([
                'status' => 400,
                'message' => 'The booking_id field is required and must be a valid integer.'
            ], 400);
        }

        // 3. Validate rejection reason
        $reason = trim((string)($request->reason ?? $request->rejection_reason ?? ''));
        if (empty($reason)) {
            return response()->json([
                'status' => 400,
                'message' => 'Rejection reason is required.'
            ], 400);
        }

        // 4. Find booking
        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($bookingId);
        if (!$booking) {
            return response()->json([
                'status' => 404,
                'message' => 'Consultation booking not found.'
            ], 404);
        }

        // 5. Verify ownership - Astrologer can ONLY reject bookings assigned to them
        if ((int)$booking->astrologer_id !== (int)$astrologer->id) {
            return response()->json([
                'status' => 403,
                'message' => 'Unauthorized: This appointment is not assigned to you.'
            ], 403);
        }

        $serviceName = $booking->is_reiki ? 'Reiki' : 'Consultation';

        // 6. Eligibility & Duplicate / Conflict Checks
        if ($booking->practitioner_acceptance === 'rejected') {
            return response()->json([
                'status' => 400,
                'message' => "Cannot reject: This {$serviceName} appointment has already been rejected."
            ], 400);
        }

        if ($booking->practitioner_acceptance === 'accepted') {
            return response()->json([
                'status' => 400,
                'message' => "Cannot reject an appointment that has already been accepted."
            ], 400);
        }

        $statusLower = strtolower((string)$booking->status);
        if (in_array($statusLower, ['completed', 'failed'])) {
            return response()->json([
                'status' => 400,
                'message' => "Cannot reject an appointment that is already {$statusLower}."
            ], 400);
        }

        // 7. DB Transaction with row locking
        return DB::transaction(function () use ($booking, $astrologer, $serviceName, $reason) {
            $lockedBooking = ConsultationBooking::with(['user', 'astrologer'])
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            // Re-verify under lock
            if ($lockedBooking->practitioner_acceptance === 'rejected') {
                return response()->json([
                    'status' => 400,
                    'message' => "Cannot reject: This {$serviceName} appointment has already been rejected."
                ], 400);
            }
            if ($lockedBooking->practitioner_acceptance === 'accepted') {
                return response()->json([
                    'status' => 400,
                    'message' => "Cannot reject an appointment that has already been accepted."
                ], 400);
            }

            $refundAmount = 0;
            $paymentStatusLower = strtolower((string)$lockedBooking->payment_status);
            $isPaid = in_array($paymentStatusLower, ['paid', 'success', 'successful']) && (float)$lockedBooking->total_amount > 0;

            // Prevent double refund: only refund if paid, not already refunded, and refund_amount is 0
            if ($isPaid && $lockedBooking->refund_status !== 'refunded' && (float)$lockedBooking->refund_amount <= 0) {
                $refundAmount = (float) $lockedBooking->total_amount;
                $customerWallet = DB::table('user_wallets')->where('userId', $lockedBooking->user_id)->lockForUpdate()->first();

                if ($customerWallet) {
                    DB::table('user_wallets')->where('id', $customerWallet->id)->update([
                        'amount' => $customerWallet->amount + $refundAmount,
                        'updated_at' => Carbon::now()
                    ]);
                } else {
                    DB::table('user_wallets')->insert([
                        'userId' => $lockedBooking->user_id,
                        'amount' => $refundAmount,
                        'createdBy' => $lockedBooking->user_id,
                        'modifiedBy' => $lockedBooking->user_id,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now()
                    ]);
                }

                $refundTxnId = 'REF-' . strtoupper(Str::random(10));
                DB::table('wallettransaction')->insert([
                    'userId' => $lockedBooking->user_id,
                    'amount' => $refundAmount,
                    'isCredit' => 1,
                    'transactionType' => 'Appointment Rejection Refund',
                    'astrologerId' => $lockedBooking->astrologer_id,
                    'orderId' => $lockedBooking->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now()
                ]);

                $lockedBooking->refund_amount = $refundAmount;
                $lockedBooking->refund_status = 'refunded';
                $lockedBooking->refund_method = 'wallet';
                $lockedBooking->refund_txn_id = $refundTxnId;
            }

            $now = Carbon::now();
            $lockedBooking->practitioner_acceptance = 'rejected';
            $lockedBooking->rejection_reason = $reason;
            $lockedBooking->status = 'cancelled';
            $lockedBooking->cancelled_by = 'astrologer';
            $lockedBooking->cancelled_at = $now;
            if ($lockedBooking->session_status !== 'completed') {
                $lockedBooking->session_status = 'cancelled';
            }
            $lockedBooking->save();

            // Release slot reservation if lingering
            DB::table('scheduled_slot_reservations')
                ->where('astrologer_id', $lockedBooking->astrologer_id)
                ->where('booking_date', $lockedBooking->booking_date)
                ->where('booking_time', $lockedBooking->booking_time)
                ->delete();

            // Record booking history
            $lockedBooking->logHistory(
                'rejected',
                'astrologer',
                (int) $astrologer->id,
                "Practitioner rejected {$serviceName} appointment. Reason: {$reason}" . ($refundAmount > 0 ? ". Refunded ₹{$refundAmount}" : ''),
                'cancelled',
                [
                    'rejection_reason' => $reason,
                    'refund_amount' => $refundAmount,
                    'refund_txn_id' => $lockedBooking->refund_txn_id ?? null,
                    'is_reiki' => (int) $lockedBooking->is_reiki,
                ]
            );

            // Trigger Customer Notification (in-app, FCM, OneSignal)
            $refundMsg = $refundAmount > 0 ? " A full refund of ₹{$refundAmount} has been credited to your wallet." : "";
            $this->notifyCustomer(
                $lockedBooking->user_id,
                "{$serviceName} Appointment Rejected",
                "{$astrologer->name} was unable to accept your {$serviceName} appointment ({$reason}).{$refundMsg}",
                [
                    'booking_id' => $lockedBooking->id,
                    'type' => 'appointment_rejected',
                    'is_reiki' => (int) $lockedBooking->is_reiki,
                ]
            );

            $freshBooking = $lockedBooking->fresh(['user', 'astrologer']);
            if ($freshBooking->astrologer) {
                $freshBooking->astrologer->makeHidden([
                    'aadharNo', 'pancardNo', 'aadhar_card', 'pan_card', 'certificate', 'ifscCode',
                    'bankBranch', 'bankName', 'accountType', 'accountNumber', 'upi', 'accountHolderName',
                    'email', 'contactNo', 'whatsappNo', 'address', 'minimumEarning', 'maximumEarning',
                ]);
            }

            return response()->json([
                'status' => 200,
                'message' => "{$serviceName} booking rejected successfully." . ($refundAmount > 0 ? " ₹{$refundAmount} refunded to user wallet." : ""),
                'data' => $freshBooking
            ], 200);
        });
    }

    /**
     * Legacy responder alias.
     */
    public function respondAppointment(Request $request)
    {
        $action = strtolower((string)($request->action ?? ''));
        if ($action === 'accept') {
            return $this->acceptConsultationBooking($request);
        }
        if ($action === 'reject') {
            return $this->rejectConsultationBooking($request);
        }

        return response()->json([
            'status' => 400,
            'message' => 'Invalid action specified. Must be accept or reject.'
        ], 400);
    }

    public function practitionerAcceptAppointment(Request $request)
    {
        return $this->acceptConsultationBooking($request);
    }

    public function practitionerRejectAppointment(Request $request)
    {
        return $this->rejectConsultationBooking($request);
    }

    /**
     * Get appointments for a practitioner (filtered by status, date, type).
     */
    public function getPractitionerAppointments(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'astrologer_id' => 'sometimes|required',
            'astrologerId' => 'sometimes|required',
            'filter' => 'nullable|in:pending,upcoming,completed,cancelled,missed,all',
            'is_reiki' => 'nullable|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => $validator->errors()->first()
            ]);
        }

        $astrologerId = $request->astrologer_id ?? $request->astrologerId;
        if (!$astrologerId) {
            $authUser = Auth::guard('api')->user();
            if ($authUser) {
                $astro = Astrologer::where('userId', $authUser->id)->first();
                $astrologerId = $astro ? $astro->id : $authUser->id;
            }
        }

        $authAstro = $this->resolveAuthenticatedAstrologer($request);
        if (!$authAstro) {
            if ($denied = $this->consultGuard('getPractitionerAppointments', 'no astrologer token', 401)) {
                return $denied;
            }
        } elseif ($astrologerId && (int) $astrologerId !== (int) $authAstro->id) {
            if ($denied = $this->consultGuard('getPractitionerAppointments', 'astrologer_id in request differs from token', 404)) {
                return $denied;
            }
        }
        if ($authAstro && config('consultation.require_auth', false)) {
            $astrologerId = (int) $authAstro->id; // never trust the request when enforcing
        }

        if (!$astrologerId) {
            return response()->json([
                'status' => 400,
                'message' => 'astrologer_id is required.'
            ]);
        }

        $query = ConsultationBooking::with(['user', 'astrologer', 'histories'])
            ->where('astrologer_id', $astrologerId);

        if ($request->has('is_reiki') && $request->is_reiki !== null && $request->is_reiki !== '') {
            $query->where('is_reiki', (int) $request->is_reiki);
        }

        $filter = strtolower((string)($request->filter ?? 'all'));
        $today = Carbon::today()->toDateString();

        switch ($filter) {
            case 'pending':
                $query->where('practitioner_acceptance', 'pending')
                      ->whereNotIn('status', ['cancelled', 'completed', 'failed']);
                break;
            case 'upcoming':
                $query->where('practitioner_acceptance', 'accepted')
                      ->where('booking_date', '>=', $today)
                      ->whereNotIn('status', ['cancelled', 'completed', 'failed'])
                      ->whereNotIn('session_status', ['completed', 'missed']);
                break;
            case 'completed':
                $query->where(function ($q) {
                    $q->where('status', 'completed')->orWhere('session_status', 'completed');
                });
                break;
            case 'missed':
                $query->where('session_status', 'missed');
                break;
            case 'cancelled':
                $query->where('status', 'cancelled');
                break;
        }

        $page = (int) ($request->page ?? 1);
        $limit = (int) ($request->limit ?? 15);

        $totalRecords = $query->count();
        $appointments = $query->orderBy('booking_date', $filter === 'upcoming' ? 'asc' : 'desc')
            ->orderBy('booking_time', $filter === 'upcoming' ? 'asc' : 'desc')
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get()
            ->each(function ($booking) {
                $booking->checkAndMarkMissed();
        $state = $booking->computeSessionState();
        if ($state['availability_state'] === 'ready' && in_array(strtolower((string)$booking->getRawOriginal('session_status')), ['pending', 'not_started', ''])) {
            $booking->session_status = 'ready';
            $booking->save();
        }

                $astro = $booking->astrologer;
                $astroName = $astro ? (!empty($astro->displayName) ? $astro->displayName : (!empty($astro->name) ? $astro->name : 'Expert')) : 'Expert';
                $astroProfile = $astro && !empty($astro->profileImage) ? $astro->profileImage : null;

                if ($booking->astrologer) {
                    $booking->astrologer->makeHidden([
                        'aadharNo', 'pancardNo', 'aadhar_card', 'aadhar_card_front_page', 'aadhar_card_back_page',
                        'aadhar_card_front', 'aadhar_card_back', 'pan_card', 'certificate', 'certificate_test',
                        'ifscCode', 'bankBranch', 'bankName', 'accountType', 'accountNumber', 'upi', 'accountHolderName',
                        'email', 'contactNo', 'whatsappNo', 'address', 'minimumEarning', 'maximumEarning', 'monthlyEarning',
                        'hearAboutAstroguru', 'whyOnBoard', 'interviewSuitableTime', 'isWorkingOnAnotherPlatform',
                        'mainSourceOfBusiness', 'isAnyBodyRefer', 'referedPerson', 'nameofplateform', 'deleted_at',
                    ]);
                }

                $astroDetails = $booking->astrologer ? clone $booking->astrologer : null;
                $booking->unsetRelation('astrologer');
                $booking->astrologer = $astroName;
                $booking->astrologerName = $astroName;
                $booking->astrologer_name = $astroName;
                $booking->practitioner = $astroName;
                $booking->practitioner_name = $astroName;
                $booking->astrologer_details = $astroDetails;
                $booking->astrologerProfileImage = $astroProfile;
                $booking->astrologer_profile_image = $astroProfile;
                $booking->profileImage = $astroProfile;
                $booking->profile_image = $astroProfile;
                $booking->astrologerId = (int) $booking->astrologer_id;

                if ($booking->user) {
                    $booking->user->contactNo = null;
                    $booking->user->phone_number = null;
                    $booking->user->mobile_number = null;
                    $booking->user->makeHidden(['contactNo', 'phone_number', 'mobile_number', 'address', 'birthDate', 'birthTime', 'birthPlace']);
                }

                $booking->append([
                    // astrologer / practitioner / practitioner_name / astrologer_details are plain fields set above
                    // (already in the JSON); append() only accepts accessors, so they must not be listed here.
                    'service_name',
                    'images',
                    'astrologerName',
                    'astrologer_name',
                    'astrologerProfileImage',
                    'astrologer_profile_image',
                    'profileImage',
                    'profile_image',
                    'astrologerId',
                ]);
            });

        return response()->json([
            'status' => 200,
            'message' => 'Practitioner appointments retrieved successfully.',
            'total' => $totalRecords,
            'page' => $page,
            'limit' => $limit,
            'data' => $appointments,
            'recordList' => $appointments
        ]);
    }

    /**
     * Get Consultation / Reiki appointments for the authenticated Customer.
     */
    public function getCustomerAppointments(Request $request)
    {
        $authUser = Auth::guard('api')->user();
        if (!$authUser && function_exists('resolveUserAndToken')) {
            $authResult = resolveUserAndToken($request);
            $authUser = $authResult['user'] ?? null;
        }

        if (!$authUser && ($denied = $this->consultGuard('getCustomerAppointments', 'no token (user_id taken from request)', 401))) {
            return $denied;
        }
        $userId = $authUser ? $authUser->id : ($request->user_id ?? $request->userId);
        if (!$userId) {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthenticated user or user_id is required.'
            ], 401);
        }

        $query = ConsultationBooking::with(['astrologer', 'histories'])
            ->where('user_id', (int) $userId);

        if ($request->has('is_reiki') && $request->is_reiki !== null && $request->is_reiki !== '') {
            $query->where('is_reiki', (int) $request->is_reiki);
        }

        $filter = strtolower((string) ($request->filter ?? $request->status ?? $request->tab ?? 'all'));
        $today = Carbon::today()->toDateString();

        switch ($filter) {
            case 'upcoming':
                $query->where('booking_date', '>=', $today)
                      ->whereNotIn('status', ['cancelled', 'completed', 'failed'])
                      ->whereNotIn('session_status', ['completed', 'missed']);
                break;
            case 'pending':
                $query->where('practitioner_acceptance', 'pending')
                      ->whereNotIn('status', ['cancelled', 'completed', 'failed']);
                break;
            case 'completed':
                $query->where(function ($q) {
                    $q->where('status', 'completed')->orWhere('session_status', 'completed');
                });
                break;
            case 'missed':
                $query->where('session_status', 'missed');
                break;
            case 'cancelled':
                $query->where('status', 'cancelled');
                break;
        }

        $page = max(1, (int) ($request->page ?? 1));
        $limit = max(1, (int) ($request->limit ?? 15));

        $totalRecords = $query->count();
        $appointments = $query->orderBy('booking_date', $filter === 'upcoming' ? 'asc' : 'desc')
            ->orderBy('booking_time', $filter === 'upcoming' ? 'asc' : 'desc')
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get()
            ->each(function ($booking) {
                $booking->checkAndMarkMissed();
        $state = $booking->computeSessionState();
        if ($state['availability_state'] === 'ready' && in_array(strtolower((string)$booking->getRawOriginal('session_status')), ['pending', 'not_started', ''])) {
            $booking->session_status = 'ready';
            $booking->save();
        }

                $astro = $booking->astrologer;
                $astroName = $astro ? (!empty($astro->displayName) ? $astro->displayName : (!empty($astro->name) ? $astro->name : 'Expert')) : 'Expert';
                $astroProfile = $astro && !empty($astro->profileImage) ? $astro->profileImage : null;

                if ($booking->astrologer) {
                    $booking->astrologer->makeHidden([
                        'aadharNo', 'pancardNo', 'aadhar_card', 'aadhar_card_front_page', 'aadhar_card_back_page',
                        'aadhar_card_front', 'aadhar_card_back', 'pan_card', 'certificate', 'certificate_test',
                        'ifscCode', 'bankBranch', 'bankName', 'accountType', 'accountNumber', 'upi', 'accountHolderName',
                        'email', 'contactNo', 'whatsappNo', 'address', 'minimumEarning', 'maximumEarning', 'monthlyEarning',
                        'hearAboutAstroguru', 'whyOnBoard', 'interviewSuitableTime', 'isWorkingOnAnotherPlatform',
                        'mainSourceOfBusiness', 'isAnyBodyRefer', 'referedPerson', 'nameofplateform', 'deleted_at',
                    ]);
                }

                $astroDetails = $booking->astrologer ? clone $booking->astrologer : null;
                $booking->unsetRelation('astrologer');
                $booking->astrologer = $astroName;
                $booking->astrologerName = $astroName;
                $booking->astrologer_name = $astroName;
                $booking->practitioner = $astroName;
                $booking->practitioner_name = $astroName;
                $booking->astrologer_details = $astroDetails;
                $booking->astrologerProfileImage = $astroProfile;
                $booking->astrologer_profile_image = $astroProfile;
                $booking->profileImage = $astroProfile;
                $booking->profile_image = $astroProfile;
                $booking->astrologerId = (int) $booking->astrologer_id;

                if ($booking->user) {
                    $booking->user->contactNo = null;
                    $booking->user->phone_number = null;
                    $booking->user->mobile_number = null;
                    $booking->user->makeHidden(['contactNo', 'phone_number', 'mobile_number', 'address', 'birthDate', 'birthTime', 'birthPlace']);
                }

                $booking->append([
                    // astrologer / practitioner / practitioner_name / astrologer_details are plain fields set above
                    // (already in the JSON); append() only accepts accessors, so they must not be listed here.
                    'service_name',
                    'images',
                    'astrologerName',
                    'astrologer_name',
                    'astrologerProfileImage',
                    'astrologer_profile_image',
                    'profileImage',
                    'profile_image',
                    'astrologerId',
                ]);
            });

        // review fields from the RAW booking columns (accessors change status values); only the authenticated customer can review
        \App\Services\ReviewService::annotate(
            $appointments,
            fn($b) => (int) $b->getRawOriginal('is_reiki') === 1 ? 'reiki' : 'consultation',
            fn($b) => $b->id,
            $authUser ? (int) $authUser->id : null,
            fn($b) => (object) $b->getRawOriginal()
        );

        return response()->json([
            'status' => 200,
            'message' => 'Customer appointments retrieved successfully.',
            'total' => $totalRecords,
            'page' => $page,
            'limit' => $limit,
            'data' => $appointments,
            'recordList' => $appointments,
        ]);
    }

    /**
     * Reschedule an appointment to a new date and time.
     */
    public function rescheduleAppointment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:consultation_bookings,id',
            'new_date' => 'required|date',
            'new_time' => 'required',
            'reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => $validator->errors()->first()
            ]);
        }

        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($request->booking_id);
        if (!$booking) {
            return response()->json(['status' => 404, 'message' => 'Booking not found.'], 404);
        }
        if (!$this->isBookingParty($booking, $this->resolveAuthenticatedActor($request))
            && ($denied = $this->consultGuard('rescheduleAppointment', 'caller is not a party to booking ' . $booking->id, 404))) {
            return $denied;
        }

        if (in_array($booking->status, ['cancelled', 'completed', 'failed'])) {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot reschedule an appointment that is ' . $booking->status . '.'
            ]);
        }

        if ($booking->session_status === 'in_progress') {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot reschedule a session that is currently in progress.'
            ]);
        }

        $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
        $newStart = Carbon::parse($request->new_date . ' ' . $request->new_time);
        $duration = (int) ($booking->duration ?: 30);
        $newEnd = $newStart->copy()->addMinutes($duration);

        if (!$slotService->isSlotAvailable($booking->astrologer_id, $request->new_date, $request->new_time, $duration, $booking->id)) {
            return response()->json([
                'status' => 400,
                'message' => 'The selected new time slot is not available for this practitioner.'
            ]);
        }

        $oldDate = $booking->booking_date;
        $oldTime = $booking->booking_time;

        $booking->booking_date = $request->new_date;
        $booking->booking_time = $newStart->format('H:i:s');
        $booking->end_time = $newEnd->format('H:i:s');
        $booking->practitioner_acceptance = 'pending';
        $booking->save();

        $booking->logHistory(
            'rescheduled',
            $request->performed_by_type ?? 'user',
            $request->performed_by_id ?? $booking->user_id,
            'Appointment rescheduled from ' . $oldDate . ' ' . $oldTime . ' to ' . $request->new_date . ' ' . $request->new_time . ($request->reason ? '. Reason: ' . $request->reason : ''),
            $booking->status,
            [
                'old_date' => $oldDate,
                'old_time' => $oldTime,
                'new_date' => $request->new_date,
                'new_time' => $newStart->format('H:i:s'),
                'new_end_time' => $newEnd->format('H:i:s'),
                'reason' => $request->reason
            ]
        );

        $serviceName = $booking->is_reiki ? 'Reiki' : 'Consultation';
        $formattedNew = date('d M Y, h:i A', strtotime($request->new_date . ' ' . $request->new_time));

        $this->notifyCustomer(
            $booking->user_id,
            "{$serviceName} Rescheduled",
            "Your appointment has been rescheduled to {$formattedNew}.",
            ['booking_id' => $booking->id, 'type' => 'appointment_rescheduled']
        );

        $astroUserId = $booking->astrologer->userId ?? $booking->astrologer_id;
        $this->notifyPractitioner(
            $astroUserId,
            "Appointment Rescheduled",
            "Appointment #{$booking->id} has been rescheduled to {$formattedNew}. Please accept or reject.",
            ['booking_id' => $booking->id, 'type' => 'appointment_rescheduled']
        );

        return response()->json([
            'status' => 200,
            'message' => 'Appointment rescheduled successfully.',
            'data' => $booking->fresh(['user', 'astrologer'])
        ]);
    }

    /**
     * Resolve authenticated actor (user or astrologer) strictly from token / session.
     */
    private function resolveAuthenticatedActor(Request $request): array
    {
        $actor = [
            'user' => null,
            'astrologer' => null,
            'user_id' => null,
            'astrologer_id' => null,
            'role' => null,
            'is_authenticated' => false,
        ];

        // 1. Try resolveUserAndToken helper
        $resolved = function_exists('resolveUserAndToken') ? resolveUserAndToken($request) : null;
        $user = $resolved['user'] ?? null;

        // 2. Try API guard
        if (!$user) {
            $user = Auth::guard('api')->user();
        }

        // 3. Try Web guard
        if (!$user) {
            $user = Auth::guard('web')->user();
        }

        if ($user) {
            $actor['user'] = $user;
            $actor['user_id'] = (int) $user->id;
            $actor['is_authenticated'] = true;

            $astrologer = Astrologer::where('userId', $user->id)->first();
            if ($astrologer) {
                $actor['astrologer'] = $astrologer;
                $actor['astrologer_id'] = (int) $astrologer->id;
                $actor['role'] = 'astrologer';
            } else {
                $actor['role'] = 'customer';
            }
        }

        return $actor;
    }

    /**
     * Get detailed appointment view for Customer / Astrologer.
     */
    public function getAppointmentDetails(Request $request)
    {
        $id = $request->id ?? $request->booking_id ?? $request->bookingId;
        if (!$id) {
            return response()->json(['status' => 400, 'message' => 'Booking ID is required.'], 400);
        }

        $booking = ConsultationBooking::with(['user', 'astrologer', 'histories', 'callAttempts'])->find($id);
        if (!$booking) {
            return response()->json(['status' => 404, 'message' => 'Booking not found.'], 404);
        }
        if (!$this->isBookingParty($booking, $this->resolveAuthenticatedActor($request))
            && ($denied = $this->consultGuard('getAppointmentDetails', 'caller is not a party to booking ' . $booking->id, 404))) {
            return $denied;
        }

        $booking->checkAndMarkMissed();
        $state = $booking->computeSessionState();
        if ($state['availability_state'] === 'ready' && in_array(strtolower((string)$booking->getRawOriginal('session_status')), ['pending', 'not_started', ''])) {
            $booking->session_status = 'ready';
            $booking->save();
        }

        $channelName = $booking->channel_name ?: ('consultation_session_' . $booking->id);
        $agoraData = null;
        // Credentials only while the slot is running (a ringing call after the slot end gets none).
        if ($booking->is_session_active) {
            $appId = DB::table('systemflag')->where('name', 'AgoraAppId')->value('value');
            $appCert = DB::table('systemflag')->where('name', 'AgoraAppCertificate')->value('value');
            // Agora token only for the booking's own Customer or Astrologer (never for other callers).
            $tokActor = $this->resolveAuthenticatedActor($request);
            $tokIsCustomer = $tokActor['user'] && (int) $booking->user_id === (int) $tokActor['user_id'];
            $tokIsAstrologer = $tokActor['user'] && $tokActor['astrologer_id'] && (int) $booking->astrologer_id === (int) $tokActor['astrologer_id'];
            if (!$tokIsCustomer && !$tokIsAstrologer) {
                \Illuminate\Support\Facades\Log::warning('getAppointmentDetails: Agora token withheld from non-participant', ['bookingId' => $booking->id]);
            }
            if ($appId && $appCert && ($tokIsCustomer || $tokIsAstrologer)) {
                try {
                    $uid = $tokIsCustomer ? (int) $booking->user_id : ((int) $booking->astrologer_id) + 500000;
                    $expireTs = $booking->sessionTokenExpiresAt();
                    $rtc = new \App\AgoraToken\RtcTokenBuilder();
                    $token = $rtc->buildTokenWithUid($appId, $appCert, $channelName, $uid, \App\AgoraToken\RtcTokenBuilder::ROLEPUBLISHER, $expireTs);

                    $agoraData = [
                        'appId' => $appId,
                        'channelName' => $channelName,
                        'token' => $token,
                        'uid' => $uid,
                        'tokenExpiresAt' => $expireTs,
                        'session_end_at' => $booking->computeSessionState()['end_dt']->toDateTimeString(),
                    ];
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::warning('Agora token generation error: ' . $e->getMessage());
                }
            }
        }
        $booking->channel_name = $channelName;
        $booking->agora = $agoraData;

        $astro = $booking->astrologer;
        $astroName = $astro ? (!empty($astro->displayName) ? $astro->displayName : (!empty($astro->name) ? $astro->name : 'Expert')) : 'Expert';
        $astroProfile = $astro && !empty($astro->profileImage) ? $astro->profileImage : null;

        $booking->astrologerName = $astroName;
        $booking->astrologer_name = $astroName;
        $booking->astrologerProfileImage = $astroProfile;
        $booking->astrologer_profile_image = $astroProfile;
        $booking->profileImage = $astroProfile;
        $booking->profile_image = $astroProfile;
        $booking->astrologerId = (int) $booking->astrologer_id;

        if ($booking->astrologer) {
            $booking->astrologer->makeHidden([
                'aadharNo', 'pancardNo', 'aadhar_card', 'aadhar_card_front_page', 'aadhar_card_back_page',
                'aadhar_card_front', 'aadhar_card_back', 'pan_card', 'certificate', 'certificate_test',
                'ifscCode', 'bankBranch', 'bankName', 'accountType', 'accountNumber', 'upi', 'accountHolderName',
                'email', 'contactNo', 'whatsappNo', 'address', 'minimumEarning', 'maximumEarning', 'monthlyEarning',
                'hearAboutAstroguru', 'whyOnBoard', 'interviewSuitableTime', 'isWorkingOnAnotherPlatform',
                'mainSourceOfBusiness', 'isAnyBodyRefer', 'referedPerson', 'nameofplateform', 'deleted_at',
            ]);
        }

        $actor = $this->resolveAuthenticatedActor($request);
        if ($actor['role'] === 'astrologer' && $booking->user) {
            $booking->user->contactNo = null;
            $booking->user->phone_number = null;
            $booking->user->mobile_number = null;
            $booking->user->makeHidden(['contactNo', 'phone_number', 'mobile_number', 'address', 'birthDate', 'birthTime', 'birthPlace']);
        }

        \App\Services\ReviewService::annotate(
            [$booking],
            fn($b) => (int) $b->getRawOriginal('is_reiki') === 1 ? 'reiki' : 'consultation',
            fn($b) => $b->id,
            $actor['user_id'] ?? null,
            fn($b) => (object) $b->getRawOriginal()
        );

        return response()->json([
            'status' => 200,
            'message' => 'Booking details retrieved successfully.',
            'data' => $booking
        ]);
    }

    /**
     * Phase 3: Session Availability API.
     * Evaluates real-time availability states and permissions.
     */
    public function getSessionAvailability(Request $request)
    {
        $id = $request->id ?? $request->booking_id ?? $request->bookingId;
        if (!$id) {
            return response()->json(['status' => 400, 'message' => 'Booking ID is required.'], 400);
        }

        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($id);
        if (!$booking) {
            return response()->json(['status' => 404, 'message' => 'Booking not found.'], 404);
        }

        $actor = $this->resolveAuthenticatedActor($request);
        if (!$actor['user'] && ($denied = $this->consultGuard('getSessionAvailability', 'no token', 404))) {
            return $denied;
        }
        if ($actor['user_id'] && (int)$booking->user_id !== $actor['user_id'] && (int)$booking->astrologer_id !== $actor['astrologer_id'] && $actor['role'] !== 'admin') {
            return response()->json(['status' => 403, 'message' => 'Unauthorized to access this session availability.'], 403);
        }

        $booking->checkAndMarkMissed();
        $state = $booking->computeSessionState();
        if ($state['availability_state'] === 'ready' && in_array(strtolower((string)$booking->getRawOriginal('session_status')), ['pending', 'not_started', ''])) {
            $booking->session_status = 'ready';
            $booking->save();
        }
        $state = $booking->computeSessionState();

        return response()->json([
            'status' => 200,
            'message' => 'Session availability retrieved successfully.',
            'data' => [
                'booking_id' => $booking->id,
                'service_name' => $booking->service_name,
                'is_reiki' => (int) $booking->is_reiki,
                'booking_status' => $booking->status,
                'practitioner_acceptance' => $booking->practitioner_acceptance,
                'session_status' => $booking->session_status,
                'scheduled_start_time' => $state['start_dt']->toDateTimeString(),
                'scheduled_end_time' => $state['end_dt']->toDateTimeString(),
                'session_duration' => $state['duration'],
                'availability_state' => $state['availability_state'],
                'can_initiate_call' => $state['can_initiate_call'],
                'is_ringing' => $state['is_ringing'],
                'is_ongoing' => $state['is_ongoing'],
                'expect_incoming_call' => $state['expect_incoming_call'],
                'seconds_until_window_opens' => $state['seconds_until_window_opens'],
                'seconds_until_window_expires' => $state['seconds_until_window_expires'],
                'early_join_minutes' => $state['early_join_minutes'],
                'late_grace_minutes' => $state['late_grace_minutes'],
                'ringing_timeout_seconds' => $state['ringing_timeout_seconds'],
                'call_attempts_count' => $state['call_attempts_count'],
                'max_call_attempts' => $state['max_call_attempts'],
                'permitted_call_types' => ['audio', 'video'],
                'session_message' => $state['session_message'],
            ]
        ], 200);
    }

    /**
     * Phase 3: Customer Initiated Session API.
     * Validates scheduled window, ownership, payment, creates unique call attempt, sets ringing state,
     * dispatches high-priority incoming call notification to Astrologer, and returns Agora credentials.
     */
    public function initiateScheduledSession(Request $request)
    {
        if ($request->has('id') && !$request->has('booking_id')) {
            $request->merge(['booking_id' => $request->id]);
        }
        if ($request->has('bookingId') && !$request->has('booking_id')) {
            $request->merge(['booking_id' => $request->bookingId]);
        }

        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:consultation_bookings,id',
            'call_type' => 'nullable',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($request->booking_id);
        if (!$booking) {
            return response()->json(['status' => 404, 'message' => 'Booking not found.'], 404);
        }

        // 1. Authenticate caller: Customer ownership check
        $actor = $this->resolveAuthenticatedActor($request);
        if (!$actor['user'] || ((int)$booking->user_id !== $actor['user_id'] && $actor['role'] !== 'admin')) {
            return response()->json([
                'status' => 403,
                'message' => 'Unauthorized: You can only initiate calls for your own appointments.'
            ], 403);
        }

        // Slot-end processing first, so an ended slot is never treated as callable.
        if ($this->settleIfSlotEnded($booking)) {
            $booking->refresh();
            $booking->forgetSessionState();
        }

        // 2. Booking status must be confirmed
        if (strtolower((string)$booking->status) !== 'confirmed') {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot initiate call: Booking status is ' . $booking->status . '. Only confirmed appointments can be called.'
            ], 400);
        }

        // 3. Astrologer must have accepted
        if (strtolower((string)$booking->practitioner_acceptance) !== 'accepted') {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot initiate call: Astrologer has not yet accepted this booking.'
            ], 400);
        }

        // 4. Payment must be successful
        $payStatus = strtolower((string)$booking->payment_status);
        if (!in_array($payStatus, ['paid', 'success', 'successful']) && (float)$booking->total_amount > 0) {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot initiate call: Booking payment has not been confirmed.'
            ], 400);
        }

        // 5. Session must not be completed
        if (strtolower((string)$booking->session_status) === 'completed' || strtolower((string)$booking->status) === 'completed') {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot initiate call: This session has already been completed.'
            ], 400);
        }

        // 6. Session must not already be ongoing
        if (strtolower((string)$booking->session_status) === 'in_progress') {
            return response()->json([
                'status' => 400,
                'message' => 'Session is already in progress.'
            ], 400);
        }

        // 7. Check availability state and time window
        $state = $booking->computeSessionState();
        if ($state['availability_state'] === 'too_early') {
            // Exact slot start (booking_date + booking_time, Asia/Kolkata): no early calls.
            return response()->json([
                'status' => 400,
                'message' => 'Scheduled session has not started yet.',
                'session_message' => $state['session_message'],
                'availability_state' => 'too_early',
                'slot_start_datetime' => $state['start_dt']->toDateTimeString(),
                'seconds_until_window_opens' => $state['seconds_until_window_opens']
            ], 400);
        }

        if (in_array($state['availability_state'], ['expired', 'missed'])) {
            $booking->checkAndMarkMissed();
        $state = $booking->computeSessionState();
        if ($state['availability_state'] === 'ready' && in_array(strtolower((string)$booking->getRawOriginal('session_status')), ['pending', 'not_started', ''])) {
            $booking->session_status = 'ready';
            $booking->save();
        }
            return response()->json([
                'status' => 400,
                'message' => 'Appointment slot has expired. The scheduled session was missed.',
                'availability_state' => 'missed'
            ], 400);
        }

        // 8. Handle existing ringing attempt and timeouts
        $ringingTimeoutSeconds = $state['ringing_timeout_seconds'];
        $maxAttempts = $state['max_call_attempts'];

        if ($booking->session_status === 'ringing' && $booking->call_initiated_at) {
            $elapsedSeconds = Carbon::parse($booking->call_initiated_at)->diffInSeconds(Carbon::now(), false);
            if ($elapsedSeconds <= $ringingTimeoutSeconds) {
                // Already ringing, return existing credentials to avoid duplicates
                $appId = DB::table('systemflag')->where('name', 'AgoraAppId')->value('value');
                $appCert = DB::table('systemflag')->where('name', 'AgoraAppCertificate')->value('value');
                $rtc = new \App\AgoraToken\RtcTokenBuilder();
                $customerUid = (int) $booking->user_id;
                $expireTs = $booking->sessionTokenExpiresAt();
                $token = $rtc->buildTokenWithUid($appId, $appCert, $booking->channel_name, $customerUid, \App\AgoraToken\RtcTokenBuilder::ROLEPUBLISHER, $expireTs);

                return response()->json([
                    'status' => 200,
                    'message' => 'Call is already ringing. Waiting for practitioner to connect.',
                    'data' => [
                        'booking_id' => $booking->id,
                        'channel_name' => $booking->channel_name,
                        'call_type' => ($booking->session_channel === 'agora_call' ? 'audio' : 'video'),
                        'agora' => [
                            'appId' => $appId,
                            'channelName' => $booking->channel_name,
                            'token' => $token,
                            'uid' => $customerUid,
                        ],
                        'session_status' => 'ringing',
                        'ringing_timeout_seconds' => max(0, $ringingTimeoutSeconds - $elapsedSeconds),
                        'attempt' => (int) $booking->call_attempts_count,
                    ]
                ], 200);
            }
        }

        // 9. Max attempts check
        $currentAttempts = (int) ($booking->call_attempts_count ?? 0);
        if ($currentAttempts >= $maxAttempts) {
            return response()->json([
                'status' => 400,
                'message' => "Maximum call attempts ({$maxAttempts}) reached for this scheduled booking."
            ], 400);
        }

        // 10. Check if astrologer is currently engaged in another ongoing session today
        $busy = ConsultationBooking::where('astrologer_id', $booking->astrologer_id)
            ->where('id', '!=', $booking->id)
            ->where('session_status', 'in_progress')
            ->where('booking_date', Carbon::today()->toDateString())
            ->get()
            ->filter(function ($b) {
                return $b->is_session_active;
            })
            ->isNotEmpty();
        if ($busy) {
            return response()->json([
                'status' => 400,
                'message' => 'Practitioner is currently engaged in another ongoing session. Please try again in a few moments.'
            ], 400);
        }

        // Resolve requested call channel (audio vs video) and strictly validate type
        $rawChannel = strtolower((string)($request->call_type ?? $request->session_channel ?? $request->type ?? 'video'));
        if (in_array($rawChannel, ['call', 'audio', 'audio_call', 'agora_call', '10', 10])) {
            $sessionChannel = 'agora_call';
            $callTypeLabel = 'audio';
        } elseif (in_array($rawChannel, ['video', 'video_call', 'agora_video', '11', 11, ''])) {
            $sessionChannel = 'agora_video';
            $callTypeLabel = 'video';
        } else {
            return response()->json([
                'status' => 400,
                'message' => 'Invalid call_type. Must be audio or video.'
            ], 400);
        }

        return DB::transaction(function () use ($booking, $sessionChannel, $callTypeLabel, $ringingTimeoutSeconds) {
            $lockedBooking = ConsultationBooking::with(['user', 'astrologer'])
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            $attemptNumber = ((int) $lockedBooking->call_attempts_count) + 1;
            $channelName = 'consultation_' . $lockedBooking->id . '_att' . $attemptNumber . '_' . substr(md5(uniqid()), 0, 8);

            // Generate Customer Agora Token
            $appId = DB::table('systemflag')->where('name', 'AgoraAppId')->value('value');
            $appCert = DB::table('systemflag')->where('name', 'AgoraAppCertificate')->value('value');
            $customerUid = (int) $lockedBooking->user_id;
            $expireTs = $lockedBooking->sessionTokenExpiresAt();
            $rtc = new \App\AgoraToken\RtcTokenBuilder();
            $token = $rtc->buildTokenWithUid($appId, $appCert, $channelName, $customerUid, \App\AgoraToken\RtcTokenBuilder::ROLEPUBLISHER, $expireTs);

            // Update booking call attempt fields
            $lockedBooking->session_status = 'ringing';
            $lockedBooking->session_channel = $sessionChannel;
            $lockedBooking->channel_name = $channelName;
            $lockedBooking->call_initiated_at = Carbon::now();
            $lockedBooking->call_accepted_at = null;
            $lockedBooking->customer_joined_at = null;
            $lockedBooking->astrologer_joined_at = null;
            $lockedBooking->call_attempts_count = $attemptNumber;
            $lockedBooking->save();

            // Record in dedicated consultation_call_attempts table (Issue 3)
            $attemptRecord = ConsultationCallAttempt::create([
                'booking_id' => $lockedBooking->id,
                'attempt_number' => $attemptNumber,
                'channel_name' => $channelName,
                'call_type' => $callTypeLabel,
                'status' => 'ringing',
                'initiated_at' => Carbon::now(),
            ]);

            // Log attempt in history
            $lockedBooking->logHistory(
                'call_initiated',
                'user',
                $lockedBooking->user_id,
                "Customer initiated {$callTypeLabel} call attempt #{$attemptNumber}.",
                $lockedBooking->status,
                [
                    'attempt' => $attemptNumber,
                    'attempt_id' => $attemptRecord->id,
                    'call_type' => $callTypeLabel,
                    'channel_name' => $channelName,
                    'customer_uid' => $customerUid,
                    'initiated_at' => Carbon::now()->toDateTimeString()
                ]
            );

            // Dispatch High-Priority FCM Incoming Call Notification to Astrologer
            $astroUserId = $lockedBooking->astrologer->userId ?? $lockedBooking->astrologer_id;
            $astroDevices = DB::table('user_device_details')
                ->where('userId', $astroUserId)
                ->whereNotNull('fcmToken')
                ->where('fcmToken', '!=', '')
                ->get();

            $serviceName = $lockedBooking->is_reiki ? 'Reiki' : 'Consultation';
            $customerName = $lockedBooking->user ? $lockedBooking->user->name : 'Customer';

            // Incoming-call push to the Astrologer: after commit, type 36, once per attempt.
            // Data-only (full-screen call UI) when CONSULT_INCOMING_CALL_DATA_ONLY=true.
            \App\Services\ConsultationNotifier::notify((int) $lockedBooking->id, 'incoming_call', 'astrologer', [
                'legacyType' => 'incoming_scheduled_call',
                'notification_id' => 'call_' . $lockedBooking->id . '_att' . $attemptNumber,
                'channel_name' => $channelName,
                'call_type' => $callTypeLabel,
                'callType' => $callTypeLabel,
                'customer_name' => $customerName,
                'customer_id' => (int) $lockedBooking->user_id,
                'service_name' => $serviceName,
                'attempt_id' => (int) $attemptRecord->id,
                'attempt' => $attemptNumber,
                'ringing_timeout' => $ringingTimeoutSeconds,
                'tokenExpiresAt' => $expireTs,
            ], [
                'data_only' => (bool) config('consultation.incoming_call_data_only', false),
                'ttl_seconds' => max(15, (int) $ringingTimeoutSeconds),
                'dedupe_suffix' => 'att' . $attemptRecord->id,
            ]);

            return response()->json([
                'status' => 200,
                'message' => 'Call initiated. Waiting for practitioner to connect.',
                'data' => [
                    'booking_id' => $lockedBooking->id,
                    'channel_name' => $channelName,
                    'call_type' => $callTypeLabel,
                    'agora' => [
                        'appId' => $appId,
                        'channelName' => $channelName,
                        'token' => $token,
                        'uid' => $customerUid,
                        'tokenExpiresAt' => $expireTs,
                    ],
                    'session_end_at' => $lockedBooking->computeSessionState()['end_dt']->toDateTimeString(),
                    'session_status' => 'ringing',
                    'ringing_timeout_seconds' => $ringingTimeoutSeconds,
                    'attempt_id' => $attemptRecord->id,
                    'attempt' => $attemptNumber,
                ]
            ], 200);
        });
    }

    /**
     * Helper to format incoming call attempt payload conforming to Phase 4 contract.
     */
    private function formatIncomingCallPayload(ConsultationCallAttempt $attempt, ConsultationBooking $booking, int $secondsRemaining): array
    {
        $user = $booking->user;
        $customerName = $user ? $user->name : 'Customer';
        $customerProfile = $user ? $user->profile : null;
        if ($customerProfile && !preg_match('/^https?:\/\//', $customerProfile)) {
            $customerProfile = asset($customerProfile);
        }

        $serviceType = $booking->is_reiki ? 'reiki' : 'consultation';
        $serviceName = $booking->service_name;

        $rawCallType = strtolower((string)($attempt->call_type ?: ($booking->session_channel === 'agora_call' ? 'audio' : 'video')));
        $isAudio = in_array($rawCallType, ['audio', '10', 'call', 'agora_call']);
        $callTypeStr = $isAudio ? 'audio' : 'video';
        $callTypeNumeric = $isAudio ? 10 : 11;

        return [
            'attempt_id' => (int) $attempt->id,
            'booking_id' => (int) $booking->id,
            'status' => (string) $attempt->status,
            'is_reiki' => (int) $booking->is_reiki,
            'service_type' => $serviceType,
            'service_name' => $serviceName,
            'call_type' => $callTypeStr,
            'call_type_numeric' => $callTypeNumeric,
            'callType' => $callTypeStr,
            'is_video' => !$isAudio,
            'is_audio' => $isAudio,
            'expires_in_seconds' => max(0, $secondsRemaining),
            'channel_name' => (string) $attempt->channel_name,
            'customer' => [
                'id' => (int) $booking->user_id,
                'name' => $customerName,
                'profile' => $customerProfile,
            ],
        ];
    }

    /**
     * Phase 4: Astrologer checks currently ringing incoming scheduled calls.
     * Supports querying a specific attempt_id and/or booking_id or listing all ringing calls.
     */
    public function getIncomingScheduledCalls(Request $request)
    {
        // 1. Authenticate Astrologer strictly from Bearer token
        $astrologer = $this->resolveAuthenticatedAstrologer($request);
        if (!$astrologer) {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthenticated: Valid astrologer Bearer token is required.'
            ], 401);
        }

        $bookingId = $request->booking_id ?? $request->bookingId ?? $request->id;
        $attemptId = $request->attempt_id ?? $request->attemptId;

        // 2. Validate input formats if provided
        if (!empty($bookingId) && !is_numeric($bookingId)) {
            return response()->json([
                'status' => 400,
                'message' => 'The booking_id field must be an integer.'
            ], 400);
        }
        if (!empty($attemptId) && !is_numeric($attemptId)) {
            return response()->json([
                'status' => 400,
                'message' => 'The attempt_id field must be an integer.'
            ], 400);
        }

        $ringingTimeoutSeconds = (int) (DB::table('systemflag')->where('name', 'ConsultationRingingTimeoutSeconds')->value('value') ?? 60);

        // 3. If a specific attempt_id is provided
        if (!empty($attemptId)) {
            $attempt = ConsultationCallAttempt::find($attemptId);
            if (!$attempt) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Call attempt not found.'
                ], 404);
            }

            // Verify booking match if booking_id was also provided
            if (!empty($bookingId) && (int)$attempt->booking_id !== (int)$bookingId) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Call attempt does not belong to the specified booking.'
                ], 400);
            }

            $booking = ConsultationBooking::with(['user'])->find($attempt->booking_id);
            if (!$booking) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Associated consultation booking not found.'
                ], 404);
            }

            // Ownership check: Astrologer can ONLY inspect their own booking attempts
            if ((int)$booking->astrologer_id !== (int)$astrologer->id) {
                return response()->json([
                    'status' => 403,
                    'message' => 'Unauthorized: This booking attempt is not assigned to you.'
                ], 403);
            }

            $elapsed = Carbon::parse($attempt->initiated_at ?? $attempt->created_at)->diffInSeconds(Carbon::now(), false);
            if ($elapsed > $ringingTimeoutSeconds || $attempt->status !== 'ringing') {
                if ($attempt->status === 'ringing') {
                    $attempt->update([
                        'status' => 'unanswered',
                        'end_reason' => 'ringing_timeout',
                        'ended_at' => Carbon::now(),
                    ]);
                    if ($booking->session_status === 'ringing') {
                        $booking->session_status = 'ready';
                        $booking->save();
                    }
                    $this->notifyRingingTimeout($attempt);
                }

                return response()->json([
                    'status' => 400,
                    'message' => 'Call attempt is no longer ringing or has expired.',
                    'attempt_status' => $attempt->status,
                ], 400);
            }

            $data = $this->formatIncomingCallPayload($attempt, $booking, $ringingTimeoutSeconds - $elapsed);

            return response()->json([
                'status' => 200,
                'message' => 'Incoming scheduled call retrieved successfully.',
                'data' => $data,
            ], 200);
        }

        // 4. If booking_id is provided without attempt_id
        if (!empty($bookingId)) {
            $booking = ConsultationBooking::with(['user'])->find($bookingId);
            if (!$booking) {
                return response()->json([
                    'status' => 404,
                    'message' => 'Consultation booking not found.'
                ], 404);
            }

            if ((int)$booking->astrologer_id !== (int)$astrologer->id) {
                return response()->json([
                    'status' => 403,
                    'message' => 'Unauthorized: This booking is not assigned to you.'
                ], 403);
            }

            $attempt = ConsultationCallAttempt::where('booking_id', $booking->id)
                ->where('status', 'ringing')
                ->latest('id')
                ->first();

            if (!$attempt) {
                return response()->json([
                    'status' => 200,
                    'message' => 'No currently ringing call attempt found for this booking.',
                    'data' => null,
                ], 200);
            }

            $elapsed = Carbon::parse($attempt->initiated_at ?? $attempt->created_at)->diffInSeconds(Carbon::now(), false);
            if ($elapsed > $ringingTimeoutSeconds) {
                $attempt->update([
                    'status' => 'unanswered',
                    'end_reason' => 'ringing_timeout',
                    'ended_at' => Carbon::now(),
                ]);
                if ($booking->session_status === 'ringing') {
                    $booking->session_status = 'ready';
                    $booking->save();
                }
                $this->notifyRingingTimeout($attempt);

                return response()->json([
                    'status' => 200,
                    'message' => 'Call attempt has expired.',
                    'data' => null,
                ], 200);
            }

            $data = $this->formatIncomingCallPayload($attempt, $booking, $ringingTimeoutSeconds - $elapsed);

            return response()->json([
                'status' => 200,
                'message' => 'Incoming scheduled call retrieved successfully.',
                'data' => $data,
            ], 200);
        }

        // 5. If called without IDs: list all currently ringing attempts for this astrologer
        $attempts = ConsultationCallAttempt::with(['booking.user'])
            ->whereHas('booking', function ($q) use ($astrologer) {
                $q->where('astrologer_id', $astrologer->id);
            })
            ->where('status', 'ringing')
            ->orderBy('id', 'desc')
            ->get();

        $activeCalls = [];
        foreach ($attempts as $att) {
            $b = $att->booking;
            if (!$b) continue;
            if (!$b->computeSessionState()['is_active']) continue; // slot not running (ended/closed): not an incoming call

            $elapsed = Carbon::parse($att->initiated_at ?? $att->created_at)->diffInSeconds(Carbon::now(), false);
            if ($elapsed > $ringingTimeoutSeconds) {
                $att->update([
                    'status' => 'unanswered',
                    'end_reason' => 'ringing_timeout',
                    'ended_at' => Carbon::now(),
                ]);
                if ($b->session_status === 'ringing') {
                    $b->session_status = 'ready';
                    $b->save();
                }
                $this->notifyRingingTimeout($att);
                continue;
            }

            $activeCalls[] = $this->formatIncomingCallPayload($att, $b, $ringingTimeoutSeconds - $elapsed);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Incoming scheduled calls retrieved successfully.',
            'total' => count($activeCalls),
            'data' => !empty($activeCalls) ? $activeCalls[0] : null,
            'calls' => $activeCalls,
        ], 200);
    }

    /**
     * Phase 3: Get specific scheduled call details.
     */
    public function getScheduledCallDetails(Request $request)
    {
        $id = $request->id ?? $request->booking_id ?? $request->bookingId;
        if (!$id) {
            return response()->json(['status' => 400, 'message' => 'Booking ID is required.'], 400);
        }

        $booking = ConsultationBooking::with(['user', 'astrologer', 'callAttempts'])->find($id);
        if (!$booking) {
            return response()->json(['status' => 404, 'message' => 'Booking not found.'], 404);
        }

        $actor = $this->resolveAuthenticatedActor($request);
        if (!$actor['user']) {
            return response()->json(['status' => 401, 'message' => 'Authentication is required.'], 401);
        }

        $isCust = $actor['user_id'] && (int)$booking->user_id === $actor['user_id'];
        $isAstro = $actor['astrologer_id'] && (int)$booking->astrologer_id === $actor['astrologer_id'];
        $isAdmin = $actor['role'] === 'admin';

        if (!$isCust && !$isAstro && !$isAdmin) {
            return response()->json(['status' => 403, 'message' => 'Unauthorized to view this call details.'], 403);
        }

        if ($this->settleIfSlotEnded($booking)) {
            $booking->refresh();
            $booking->forgetSessionState();
        }
        $state = $booking->computeSessionState();

        // Retrieve latest attempt
        $latestAttempt = ConsultationCallAttempt::where('booking_id', $booking->id)
            ->latest('id')
            ->first();

        // Check if ringing attempt has expired
        if ($latestAttempt && $latestAttempt->status === 'ringing') {
            $ringingTimeoutSeconds = (int) (DB::table('systemflag')->where('name', 'ConsultationRingingTimeoutSeconds')->value('value') ?? 60);
            $elapsed = Carbon::parse($latestAttempt->initiated_at ?? $latestAttempt->created_at)->diffInSeconds(Carbon::now(), false);
            if ($elapsed > $ringingTimeoutSeconds) {
                $latestAttempt->update([
                    'status' => 'unanswered',
                    'end_reason' => 'ringing_timeout',
                    'ended_at' => Carbon::now(),
                ]);
                if ($booking->session_status === 'ringing') {
                    $booking->session_status = 'ready';
                    $booking->save();
                }
                $this->notifyRingingTimeout($latestAttempt);
            }
        }

        $activeAttemptData = null;
        $agoraCredentials = null;

        if ($latestAttempt) {
            $rawCallType = strtolower((string)($latestAttempt->call_type ?: ($booking->session_channel === 'agora_call' ? 'audio' : 'video')));
            $isAudio = in_array($rawCallType, ['audio', '10', 'call', 'agora_call']);
            $callTypeStr = $isAudio ? 'audio' : 'video';
            $callTypeNumeric = $isAudio ? 10 : 11;

            $channelName = $latestAttempt->channel_name ?: $booking->channel_name;
            // Credentials only while the slot is running (never after the slot end or for a closed booking).
            $isValidActiveAttempt = in_array($latestAttempt->status, ['ringing', 'accepted', 'connected']) && !empty($channelName)
                && $booking->computeSessionState()['is_active'];

            if ($isValidActiveAttempt) {
                $appId = DB::table('systemflag')->where('name', 'AgoraAppId')->value('value');
                $appCert = DB::table('systemflag')->where('name', 'AgoraAppCertificate')->value('value');
                $rtc = new \App\AgoraToken\RtcTokenBuilder();
                $expireTs = $booking->sessionTokenExpiresAt();

                if ($isCust) {
                    $customerUid = (int) $booking->user_id;
                    $token = $rtc->buildTokenWithUid($appId, $appCert, $channelName, $customerUid, \App\AgoraToken\RtcTokenBuilder::ROLEPUBLISHER, $expireTs);
                    $agoraCredentials = [
                        'appId' => $appId,
                        'channelName' => $channelName,
                        'token' => $token,
                        'uid' => $customerUid,
                        'role' => 'customer',
                    ];
                } elseif ($isAstro) {
                    $astrologerUid = ((int)$booking->astrologer_id) + 500000;
                    $token = $rtc->buildTokenWithUid($appId, $appCert, $channelName, $astrologerUid, \App\AgoraToken\RtcTokenBuilder::ROLEPUBLISHER, $expireTs);
                    $agoraCredentials = [
                        'appId' => $appId,
                        'channelName' => $channelName,
                        'token' => $token,
                        'uid' => $astrologerUid,
                        'role' => 'astrologer',
                    ];
                }
            }

            $activeAttemptData = [
                'attempt_id' => (int) $latestAttempt->id,
                'attempt_number' => (int) $latestAttempt->attempt_number,
                'status' => $latestAttempt->status,
                'channel_name' => $channelName,
                'call_type' => $callTypeStr,
                'call_type_numeric' => $callTypeNumeric,
                'callType' => $callTypeStr,
                'is_video' => !$isAudio,
                'is_audio' => $isAudio,
                'initiated_at' => $latestAttempt->initiated_at ? Carbon::parse($latestAttempt->initiated_at)->toDateTimeString() : null,
                'accepted_at' => $latestAttempt->accepted_at ? Carbon::parse($latestAttempt->accepted_at)->toDateTimeString() : null,
                'customer_joined_at' => $latestAttempt->customer_joined_at ? Carbon::parse($latestAttempt->customer_joined_at)->toDateTimeString() : null,
                'astrologer_joined_at' => $latestAttempt->astrologer_joined_at ? Carbon::parse($latestAttempt->astrologer_joined_at)->toDateTimeString() : null,
                'connected_at' => $latestAttempt->connected_at ? Carbon::parse($latestAttempt->connected_at)->toDateTimeString() : null,
                'agora' => $agoraCredentials,
            ];
        }

        return response()->json([
            'status' => 200,
            'message' => 'Call details retrieved.',
            'data' => [
                'booking_id' => $booking->id,
                'session_status' => $booking->session_status,
                'channel_name' => $booking->channel_name,
                'call_initiated_at' => $booking->call_initiated_at,
                'call_accepted_at' => $booking->call_accepted_at,
                'customer_joined_at' => $booking->customer_joined_at,
                'astrologer_joined_at' => $booking->astrologer_joined_at,
                'session_start_time' => $booking->session_start_time,
                'is_connected' => (!empty($booking->customer_joined_at) && !empty($booking->astrologer_joined_at)),
                'availability_state' => $state['availability_state'],
                'call_attempts' => $booking->callAttempts,
                'active_attempt' => $activeAttemptData,
                'agora' => $agoraCredentials,
            ]
        ], 200);
    }

    /**
     * Phase 4: Astrologer Accepts Incoming Call Attempt.
     * Verifies ringing window, generates Astrologer Agora token on the same channel,
     * updates attempt state to accepted, and notifies Customer.
     * DOES NOT mark session connected or start session timer.
     */
    public function acceptScheduledCall(Request $request)
    {
        // 1. Authenticate Astrologer strictly from Bearer token
        $astrologer = $this->resolveAuthenticatedAstrologer($request);
        if (!$astrologer) {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthenticated: Valid astrologer Bearer token is required.'
            ], 401);
        }

        $bookingId = $request->booking_id ?? $request->bookingId ?? $request->id;
        $attemptId = $request->attempt_id ?? $request->attemptId;

        // 2. Validate input fields
        if (empty($bookingId) || !is_numeric($bookingId)) {
            return response()->json([
                'status' => 400,
                'message' => 'The booking_id field is required and must be an integer.'
            ], 400);
        }

        $booking = ConsultationBooking::with(['user'])->find($bookingId);
        if (!$booking) {
            return response()->json([
                'status' => 404,
                'message' => 'Consultation booking not found.'
            ], 404);
        }

        // Ownership verification
        if ((int)$booking->astrologer_id !== (int)$astrologer->id) {
            return response()->json([
                'status' => 403,
                'message' => 'Unauthorized: This booking is not assigned to you.'
            ], 403);
        }

        // Locate attempt
        if (!empty($attemptId)) {
            if (!is_numeric($attemptId)) {
                return response()->json(['status' => 400, 'message' => 'The attempt_id field must be an integer.'], 400);
            }
            $attempt = ConsultationCallAttempt::find($attemptId);
            if (!$attempt) {
                return response()->json(['status' => 404, 'message' => 'Call attempt not found.'], 404);
            }
            if ((int)$attempt->booking_id !== (int)$booking->id) {
                return response()->json(['status' => 400, 'message' => 'Call attempt does not belong to the specified booking.'], 400);
            }
        } else {
            // Find latest attempt for this booking
            $attempt = ConsultationCallAttempt::where('booking_id', $booking->id)->latest('id')->first();
            if (!$attempt) {
                return response()->json(['status' => 404, 'message' => 'No call attempt found for this booking.'], 404);
            }
        }

        // Duplicate acceptance check
        if ($attempt->status === 'accepted') {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot accept: Call attempt has already been accepted.',
                'attempt_status' => 'accepted'
            ], 400);
        }

        // Ringing check
        if ($attempt->status !== 'ringing') {
            return response()->json([
                'status' => 400,
                'message' => "Cannot accept: Call attempt is no longer ringing (Current status: {$attempt->status}).",
                'attempt_status' => $attempt->status
            ], 400);
        }

        // Slot check: a call still ringing when the slot has ended cannot be accepted.
        if ($this->settleIfSlotEnded($booking)) {
            $booking->refresh();
            $booking->forgetSessionState();
        }
        if ($denied = $this->rejectJoinOutsideSlot($booking)) {
            return $denied;
        }

        // Expiration check
        $ringingTimeoutSeconds = (int) (DB::table('systemflag')->where('name', 'ConsultationRingingTimeoutSeconds')->value('value') ?? 60);
        $elapsed = Carbon::parse($attempt->initiated_at ?? $attempt->created_at)->diffInSeconds(Carbon::now(), false);
        if ($elapsed > $ringingTimeoutSeconds) {
            $attempt->update([
                'status' => 'unanswered',
                'end_reason' => 'ringing_timeout',
                'ended_at' => Carbon::now(),
            ]);
            if ($booking->session_status === 'ringing') {
                $booking->session_status = 'ready';
                $booking->save();
            }
            $this->notifyRingingTimeout($attempt);
            return response()->json([
                'status' => 400,
                'message' => 'Cannot accept: Call attempt has expired.',
                'attempt_status' => 'unanswered'
            ], 400);
        }

        // 3. Database Transaction with row locking
        return DB::transaction(function () use ($booking, $attempt, $astrologer) {
            $lockedAttempt = ConsultationCallAttempt::where('id', $attempt->id)->lockForUpdate()->first();
            $lockedBooking = ConsultationBooking::where('id', $booking->id)->lockForUpdate()->first();

            if ($lockedAttempt->status === 'accepted') {
                return response()->json([
                    'status' => 400,
                    'message' => 'Cannot accept: Call attempt has already been accepted.',
                    'attempt_status' => 'accepted'
                ], 400);
            }
            if ($lockedAttempt->status !== 'ringing') {
                return response()->json([
                    'status' => 400,
                    'message' => "Cannot accept: Call attempt is no longer ringing (Current status: {$lockedAttempt->status}).",
                    'attempt_status' => $lockedAttempt->status
                ], 400);
            }

            $now = Carbon::now();
            $lockedAttempt->status = 'accepted';
            $lockedAttempt->accepted_at = $now;
            $lockedAttempt->save();

            $lockedBooking->call_accepted_at = $now;
            $lockedBooking->save();

            // CRITICAL ARCHITECTURAL CONSTRAINTS:
            // - Do not mark the session as connected (customer_joined_at / astrologer_joined_at remain null until actual RTC join)
            // - Do not start the session timer (session_start_time remains null)
            // - Do not perform billing or settlement (settlement_status remains pending/null)
            // - Do not automatically mark the booking completed (status remains 'confirmed')

            // Generate Astrologer Agora token on the same channel
            $channelName = $lockedAttempt->channel_name ?: $lockedBooking->channel_name;
            $appId = DB::table('systemflag')->where('name', 'AgoraAppId')->value('value');
            $appCert = DB::table('systemflag')->where('name', 'AgoraAppCertificate')->value('value');
            $astrologerUid = ((int)$lockedBooking->astrologer_id) + 500000;
            $expireTs = $lockedBooking->sessionTokenExpiresAt();
            $rtc = new \App\AgoraToken\RtcTokenBuilder();
            $token = $rtc->buildTokenWithUid($appId, $appCert, $channelName, $astrologerUid, \App\AgoraToken\RtcTokenBuilder::ROLEPUBLISHER, $expireTs);

            // Log attempt history
            $lockedBooking->logHistory(
                'call_accepted',
                'astrologer',
                (int) $astrologer->id,
                'Practitioner accepted the incoming call attempt #' . $lockedAttempt->id,
                $lockedBooking->status,
                [
                    'attempt_id' => $lockedAttempt->id,
                    'channel_name' => $channelName,
                    'astrologer_uid' => $astrologerUid,
                    'accepted_at' => $now->toDateTimeString(),
                ]
            );

            // Notify Customer via FCMService
            $userDevices = DB::table('user_device_details')
                ->where('userId', $lockedBooking->user_id)
                ->whereNotNull('fcmToken')
                ->where('fcmToken', '!=', '')
                ->get();

            $astroName = !empty($astrologer->displayName) ? $astrologer->displayName : $astrologer->name;

            \App\Services\ConsultationNotifier::notify((int) $lockedBooking->id, 'call_accepted', 'customer', [
                'legacyType' => 'scheduled_call_accepted',
                'attempt_id' => (int) $lockedAttempt->id,
                'channel_name' => $channelName,
            ], ['dedupe_suffix' => 'att' . $lockedAttempt->id]);

            $rawCallType = strtolower((string)($lockedAttempt->call_type ?: ($lockedBooking->session_channel === 'agora_call' ? 'audio' : 'video')));
            $isAudio = in_array($rawCallType, ['audio', '10', 'call', 'agora_call']);
            $callTypeStr = $isAudio ? 'audio' : 'video';
            $callTypeNumeric = $isAudio ? 10 : 11;

            return response()->json([
                'status' => 200,
                'message' => 'Call attempt accepted successfully.',
                'data' => [
                    'attempt_id' => (int) $lockedAttempt->id,
                    'booking_id' => (int) $lockedBooking->id,
                    'status' => 'accepted',
                    'channel_name' => $channelName,
                    'call_type' => $callTypeStr,
                    'call_type_numeric' => $callTypeNumeric,
                    'callType' => $callTypeStr,
                    'is_video' => !$isAudio,
                    'is_audio' => $isAudio,
                    'agora' => [
                        'appId' => $appId,
                        'channelName' => $channelName,
                        'token' => $token,
                        'uid' => $astrologerUid,
                        'tokenExpiresAt' => $expireTs,
                    ],
                    'session_end_at' => $lockedBooking->computeSessionState()['end_dt']->toDateTimeString(),
                ]
            ], 200);
        });
    }

    /**
     * Phase 4: Astrologer Rejects Incoming Call Attempt.
     * Ends current call attempt without cancelling entire booking, allows customer to retry while slot is valid.
     * DOES NOT process refund or cancel booking.
     */
    public function rejectScheduledCall(Request $request)
    {
        // 1. Authenticate Astrologer strictly from Bearer token
        $astrologer = $this->resolveAuthenticatedAstrologer($request);
        if (!$astrologer) {
            return response()->json([
                'status' => 401,
                'message' => 'Unauthenticated: Valid astrologer Bearer token is required.'
            ], 401);
        }

        $bookingId = $request->booking_id ?? $request->bookingId ?? $request->id;
        $attemptId = $request->attempt_id ?? $request->attemptId;

        // 2. Validate input fields
        if (empty($bookingId) || !is_numeric($bookingId)) {
            return response()->json([
                'status' => 400,
                'message' => 'The booking_id field is required and must be an integer.'
            ], 400);
        }

        $booking = ConsultationBooking::with(['user'])->find($bookingId);
        if (!$booking) {
            return response()->json([
                'status' => 404,
                'message' => 'Consultation booking not found.'
            ], 404);
        }

        // Ownership verification
        if ((int)$booking->astrologer_id !== (int)$astrologer->id) {
            return response()->json([
                'status' => 403,
                'message' => 'Unauthorized: This booking is not assigned to you.'
            ], 403);
        }

        // Locate attempt
        if (!empty($attemptId)) {
            if (!is_numeric($attemptId)) {
                return response()->json(['status' => 400, 'message' => 'The attempt_id field must be an integer.'], 400);
            }
            $attempt = ConsultationCallAttempt::find($attemptId);
            if (!$attempt) {
                return response()->json(['status' => 404, 'message' => 'Call attempt not found.'], 404);
            }
            if ((int)$attempt->booking_id !== (int)$booking->id) {
                return response()->json(['status' => 400, 'message' => 'Call attempt does not belong to the specified booking.'], 400);
            }
        } else {
            // Find latest attempt for this booking
            $attempt = ConsultationCallAttempt::where('booking_id', $booking->id)->latest('id')->first();
            if (!$attempt) {
                return response()->json(['status' => 404, 'message' => 'No call attempt found for this booking.'], 404);
            }
        }

        // Duplicate rejection check
        if ($attempt->status === 'rejected') {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot reject: Call attempt has already been rejected.',
                'attempt_status' => 'rejected'
            ], 400);
        }

        // Already accepted check
        if ($attempt->status === 'accepted') {
            return response()->json([
                'status' => 400,
                'message' => 'Cannot reject: Call attempt has already been accepted.',
                'attempt_status' => 'accepted'
            ], 400);
        }

        // Ringing check
        if ($attempt->status !== 'ringing') {
            return response()->json([
                'status' => 400,
                'message' => "Cannot reject: Call attempt is no longer ringing (Current status: {$attempt->status}).",
                'attempt_status' => $attempt->status
            ], 400);
        }

        // 3. Database Transaction with row locking
        return DB::transaction(function () use ($booking, $attempt, $astrologer, $request) {
            $lockedAttempt = ConsultationCallAttempt::where('id', $attempt->id)->lockForUpdate()->first();
            $lockedBooking = ConsultationBooking::where('id', $booking->id)->lockForUpdate()->first();

            if ($lockedAttempt->status === 'rejected') {
                return response()->json([
                    'status' => 400,
                    'message' => 'Cannot reject: Call attempt has already been rejected.',
                    'attempt_status' => 'rejected'
                ], 400);
            }
            if ($lockedAttempt->status !== 'ringing') {
                return response()->json([
                    'status' => 400,
                    'message' => "Cannot reject: Call attempt is no longer ringing (Current status: {$lockedAttempt->status}).",
                    'attempt_status' => $lockedAttempt->status
                ], 400);
            }

            $reason = trim((string)($request->reason ?: 'Practitioner declined call attempt'));
            $now = Carbon::now();

            // Update only this attempt
            $lockedAttempt->status = 'rejected';
            $lockedAttempt->end_reason = $reason;
            $lockedAttempt->ended_at = $now;
            $lockedAttempt->save();

            // Reset booking session status to 'ready' so customer can retry while slot is valid
            $lockedBooking->session_status = 'ready';
            $lockedBooking->save();

            // CRITICAL CONSTRAINTS:
            // - Do not cancel the entire confirmed booking (status remains 'confirmed')
            // - Do not refund the customer for rejecting an individual call attempt
            // - Allow a new attempt if the booking is still eligible

            // Log attempt history
            $lockedBooking->logHistory(
                'call_attempt_rejected',
                'astrologer',
                (int) $astrologer->id,
                'Practitioner declined call attempt #' . $lockedAttempt->id . '. Reason: ' . $reason,
                $lockedBooking->status,
                [
                    'attempt_id' => $lockedAttempt->id,
                    'channel_name' => $lockedAttempt->channel_name,
                    'reason' => $reason,
                    'rejected_at' => $now->toDateTimeString(),
                ]
            );

            // Notify Customer via FCMService
            $userDevices = DB::table('user_device_details')
                ->where('userId', $lockedBooking->user_id)
                ->whereNotNull('fcmToken')
                ->where('fcmToken', '!=', '')
                ->get();

            $astroName = !empty($astrologer->displayName) ? $astrologer->displayName : $astrologer->name;

            \App\Services\ConsultationNotifier::notify((int) $lockedBooking->id, 'call_declined', 'customer', [
                'legacyType' => 'scheduled_call_rejected',
                'attempt_id' => (int) $lockedAttempt->id,
            ], ['dedupe_suffix' => 'att' . $lockedAttempt->id]);

            return response()->json([
                'status' => 200,
                'message' => 'Call attempt rejected successfully. Customer may retry while slot remains eligible.',
                'data' => [
                    'attempt_id' => (int) $lockedAttempt->id,
                    'booking_id' => (int) $lockedBooking->id,
                    'status' => 'rejected',
                    'reason' => $reason,
                    'session_status' => 'ready',
                ]
            ], 200);
        });
    }

    /**
     * Phase 3: Join Agora Media Channel & Connection Tracking.
     * Distinguishes the 3 separate events:
     * 1. Call accepted.
     * 2. Participants joining Agora media.
     * 3. Both participants connected -> Timer officially starts and session transitions to in_progress!
     */
    public function joinScheduledSession(Request $request)
    {
        if ($request->has('id') && !$request->has('booking_id')) {
            $request->merge(['booking_id' => $request->id]);
        }
        if ($request->has('bookingId') && !$request->has('booking_id')) {
            $request->merge(['booking_id' => $request->bookingId]);
        }

        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:consultation_bookings,id',
            'participant' => 'required|in:customer,astrologer,user',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 400, 'message' => $validator->errors()->first()], 400);
        }

        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($request->booking_id);
        if (!$booking) {
            return response()->json(['status' => 404, 'message' => 'Booking not found.'], 404);
        }

        $participant = strtolower($request->participant);
        if ($participant === 'user') $participant = 'customer';

        $actor = $this->resolveAuthenticatedActor($request);
        if (!$actor['user']) {
            return response()->json(['status' => 401, 'message' => 'Authentication is required.'], 401);
        }
        if ($participant === 'customer' && (int)$booking->user_id !== $actor['user_id'] && $actor['role'] !== 'admin') {
            return response()->json(['status' => 403, 'message' => 'Unauthorized: Invalid customer participant credentials.'], 403);
        }
        if ($participant === 'astrologer' && (int)$booking->astrologer_id !== $actor['astrologer_id'] && $actor['role'] !== 'admin') {
            return response()->json(['status' => 403, 'message' => 'Unauthorized: Invalid astrologer participant credentials.'], 403);
        }

        // Join / rejoin only inside the booked slot of an accepted, still-open booking (slot-end processing first).
        if ($this->settleIfSlotEnded($booking)) {
            $booking->refresh();
            $booking->forgetSessionState();
        }
        if ($denied = $this->rejectJoinOutsideSlot($booking)) {
            return $denied;
        }

        return DB::transaction(function () use ($booking, $participant) {
            $lockedBooking = ConsultationBooking::with(['user', 'astrologer'])
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            $now = Carbon::now();

            if ($participant === 'customer') {
                $lockedBooking->customer_joined_at = $now;
            } elseif ($participant === 'astrologer') {
                $lockedBooking->astrologer_joined_at = $now;
            }

            // Update call attempt
            $attempt = ConsultationCallAttempt::where('booking_id', $lockedBooking->id)
                ->where('channel_name', $lockedBooking->channel_name)
                ->latest()
                ->first();
            if ($attempt) {
                if ($participant === 'customer') {
                    $attempt->customer_joined_at = $now;
                } elseif ($participant === 'astrologer') {
                    $attempt->astrologer_joined_at = $now;
                }
            }

            $bothConnected = !empty($lockedBooking->customer_joined_at) && !empty($lockedBooking->astrologer_joined_at);

            // EVENT 3: Official Connection & Timer Start
            if ($bothConnected && $lockedBooking->session_status !== 'in_progress') {
                $lockedBooking->session_status = 'in_progress';
                // Preserve status = 'confirmed' during ongoing session (Issue 2)
                if ($lockedBooking->status !== 'confirmed') {
                    $lockedBooking->status = 'confirmed';
                }
                if (!$lockedBooking->session_start_time) {
                    $lockedBooking->session_start_time = $now;
                }

                if ($attempt) {
                    $attempt->status = 'connected';
                    if (!$attempt->connected_at) {
                        $attempt->connected_at = $now;
                    }
                    $attempt->save();
                }

                $lockedBooking->logHistory(
                    'session_connected',
                    'system',
                    null,
                    'Both customer and practitioner connected to Agora channel. Official session timer started.',
                    'confirmed',
                    [
                        'channel_name' => $lockedBooking->channel_name,
                        'customer_joined_at' => $lockedBooking->customer_joined_at,
                        'astrologer_joined_at' => $lockedBooking->astrologer_joined_at,
                        'session_start_time' => $lockedBooking->session_start_time->toDateTimeString(),
                    ]
                );

                // Notify both participants that timer has started
                $serviceName = $lockedBooking->is_reiki ? 'Reiki' : 'Consultation';
                $allUserIds = array_filter([$lockedBooking->user_id, $lockedBooking->astrologer->userId ?? null]);
                $devices = DB::table('user_device_details')
                    ->whereIn('userId', $allUserIds)
                    ->whereNotNull('fcmToken')
                    ->where('fcmToken', '!=', '')
                    ->get();

                foreach (['customer', 'astrologer'] as $who) {
                    \App\Services\ConsultationNotifier::notify((int) $lockedBooking->id, 'session_connected', $who, [
                        'legacyType' => 'session_timer_started',
                        'session_start_time' => $lockedBooking->session_start_time->toDateTimeString(),
                        'sessionEndAt' => $lockedBooking->computeSessionState()['end_dt']->toDateTimeString(),
                    ]);
                }
            }

            $lockedBooking->save();

            return response()->json([
                'status' => 200,
                'message' => $bothConnected ? 'Session is fully connected and ongoing.' : 'Waiting for peer to join media channel.',
                'data' => [
                    'booking_id' => $lockedBooking->id,
                    'participant' => $participant,
                    'is_connected' => $bothConnected,
                    'session_status' => $lockedBooking->session_status,
                    'session_start_time' => $lockedBooking->session_start_time ? Carbon::parse($lockedBooking->session_start_time)->toDateTimeString() : null,
                    'customer_joined' => !empty($lockedBooking->customer_joined_at),
                    'astrologer_joined' => !empty($lockedBooking->astrologer_joined_at),
                ]
            ], 200);
        });
    }

    /**
     * Phase 3: End Scheduled Session API.
     * Computes actual connected duration, sets session_status & status to completed,
     * settles practitioner earnings idempotently, and notifies participants.
     */
    public function endScheduledSession(Request $request)
    {
        if ($request->has('id') && !$request->has('booking_id')) {
            $request->merge(['booking_id' => $request->id]);
        }
        if ($request->has('bookingId') && !$request->has('booking_id')) {
            $request->merge(['booking_id' => $request->bookingId]);
        }

        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:consultation_bookings,id',
            'notes' => 'nullable|string',
            'reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 400, 'message' => $validator->errors()->first()], 400);
        }

        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($request->booking_id);
        if (!$booking) {
            return response()->json(['status' => 404, 'message' => 'Booking not found.'], 404);
        }

        $actor = $this->resolveAuthenticatedActor($request);
        if (!$actor['user']) {
            return response()->json(['status' => 401, 'message' => 'Authentication is required.'], 401);
        }
        $isCustomer = (int)$booking->user_id === $actor['user_id'];
        $isAstrologer = (int)$booking->astrologer_id === $actor['astrologer_id'];
        $isAdmin = $actor['role'] === 'admin';

        if (!$isCustomer && !$isAstrologer && !$isAdmin) {
            return response()->json(['status' => 403, 'message' => 'Unauthorized: You do not have permission to end this session.'], 403);
        }

        return DB::transaction(function () use ($request, $booking, $actor) {
            $lockedBooking = ConsultationBooking::with(['user', 'astrologer'])
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            if ($lockedBooking->status === 'cancelled') {
                return response()->json(['status' => 400, 'message' => 'Cannot end a cancelled appointment.'], 400);
            }

            // Already completed (e.g. automatically at slot end): idempotent, no second settlement or notification
            if ($lockedBooking->getRawOriginal('status') === 'completed' || $lockedBooking->getRawOriginal('session_status') === 'completed') {
                return response()->json([
                    'status' => 200,
                    'message' => 'Appointment session already completed.',
                    'data' => $lockedBooking->fresh(['user', 'astrologer'])
                ], 200);
            }

            // Ordinary disconnect (leaveScheduledSession, or endScheduledSession with mode=leave / final=false):
            // a connected session inside its slot is NOT finished. It stays in_progress and both parties can rejoin
            // until the slot end, when it is completed automatically. An explicit End (default) is unchanged.
            $isConnected = $lockedBooking->getRawOriginal('session_start_time')
                || strtolower((string) $lockedBooking->getRawOriginal('session_status')) === 'in_progress';
            if ($this->isLeaveRequest($request) && $isConnected && !$lockedBooking->computeSessionState()['slot_over']) {
                $who = (int) $lockedBooking->user_id === (int) $actor['user_id'] ? 'customer'
                    : ((int) $lockedBooking->astrologer_id === (int) $actor['astrologer_id'] ? 'astrologer' : 'admin');
                if ($who === 'customer') {
                    $lockedBooking->customer_joined_at = null;
                } elseif ($who === 'astrologer') {
                    $lockedBooking->astrologer_joined_at = null;
                }
                $lockedBooking->save();
                $lockedBooking->logHistory(
                    'participant_left',
                    $who === 'admin' ? 'admin' : $who,
                    $who === 'astrologer' ? $actor['astrologer_id'] : $actor['user_id'],
                    ucfirst($who) . ' left the session (' . mb_substr((string) ($request->reason ?? 'disconnected'), 0, 60) . '). The session stays active until the slot end and can be rejoined.',
                    $lockedBooking->status,
                    ['reason' => $request->reason, 'slot_end' => $lockedBooking->computeSessionState()['end_dt']->toDateTimeString()]
                );
                return response()->json([
                    'status' => 200,
                    'message' => 'You left the session. It stays active until the scheduled end time and can be rejoined.',
                    'data' => $lockedBooking->fresh(['user', 'astrologer'])
                ], 200);
            }

            // Case A: Session was never connected (ended while ringing or before connection)
            if (!$lockedBooking->session_start_time && $lockedBooking->session_status !== 'in_progress') {
                $lockedBooking->session_status = 'ready';
                $attempt = ConsultationCallAttempt::where('booking_id', $lockedBooking->id)
                    ->where('channel_name', $lockedBooking->channel_name)
                    ->latest()
                    ->first();
                if ($attempt) {
                    $attempt->update([
                        'status' => 'failed',
                        'end_reason' => $request->reason ?? 'call_ended_before_connection',
                        'ended_at' => Carbon::now(),
                    ]);
                }

                $lockedBooking->channel_name = null;
                $lockedBooking->call_initiated_at = null;
                $lockedBooking->save();

                $lockedBooking->logHistory(
                    'call_ended_before_connection',
                    $actor['role'] ?: 'user',
                    $actor['user_id'] ?? $actor['astrologer_id'],
                    'Call attempt ended before media connection was established.',
                    $lockedBooking->status,
                    ['reason' => $request->reason ?? $request->notes]
                );

                return response()->json([
                    'status' => 200,
                    'message' => 'Call attempt ended before connection. Booking remains active.',
                    'data' => $lockedBooking->fresh(['user', 'astrologer'])
                ], 200);
            }

            // Case B: Session was connected -> Process completion and settlement
            $this->finalizeConnectedSession(
                $lockedBooking,
                $actor['role'] ?: 'system',
                $actor['user_id'] ?? $actor['astrologer_id'],
                $request->reason,
                $request->notes
            );

            return response()->json([
                'status' => 200,
                'message' => 'Appointment session completed and settled successfully.',
                'data' => $lockedBooking->fresh(['user', 'astrologer'])
            ], 200);
        });
    }

    /**
     * Completes a connected Consultation/Reiki session: closes the call attempt, settles the practitioner
     * (paid bookings only, idempotent), marks the booking completed (duration capped at the slot end),
     * logs history and notifies both parties after commit. Caller must hold the row lock.
     */
    private function finalizeConnectedSession(ConsultationBooking $lockedBooking, string $performedByType, $performedById, ?string $reason, ?string $notes): void
    {
        // End time is capped at the scheduled slot end (sessions cannot run past the slot)
        $slotEnd = $lockedBooking->computeSessionState()['end_dt'];
        $endTime = Carbon::now()->greaterThan($slotEnd) ? $slotEnd->copy() : Carbon::now();
        $scheduledDuration = (int) ($lockedBooking->duration ?: 30);
        $diffMinutes = Carbon::parse($lockedBooking->session_start_time)->diffInMinutes($endTime);
        // Cap at scheduled duration (confirmed business rule: End at originally scheduled end time)
        $actualDuration = min($scheduledDuration, max(1, (int) round($diffMinutes)));

        // Update call attempt in consultation_call_attempts
        $attempt = ConsultationCallAttempt::where('booking_id', $lockedBooking->id)
            ->where('channel_name', $lockedBooking->channel_name)
            ->latest()
            ->first();
        $durationSecs = (int) Carbon::parse($lockedBooking->session_start_time)->diffInSeconds($endTime);
        if ($attempt) {
            $attempt->update([
                'ended_at' => $endTime,
                'duration_seconds' => $durationSecs,
                'status' => 'ended',
                'end_reason' => $reason ?: 'normal_end',
            ]);
        }

        // Idempotent settlement: only credit if not already settled
        $astrologerEarning = (float) ($lockedBooking->astrologer_earning ?? 0);
        $commissionAmount = (float) ($lockedBooking->commission_amount ?? 0);
        $commissionPct = (float) ($lockedBooking->commission_percentage ?? 0);

        // Settle the practitioner only for a paid booking (or a free one)
        $isPaidBooking = in_array(strtolower((string) $lockedBooking->payment_status), ['paid', 'success', 'successful'], true)
            || (float) $lockedBooking->total_amount <= 0;
        if (!$isPaidBooking) {
            \Illuminate\Support\Facades\Log::warning('Consultation completed without settlement: booking not paid', ['bookingId' => $lockedBooking->id]);
        }
        if ($isPaidBooking && $lockedBooking->settlement_status !== 'settled') {
            $commRecord = DB::table('commissions')
                ->where('astrologerId', $lockedBooking->astrologer_id)
                ->whereIn('commissionTypeId', [4, 2])
                ->where('isActive', 1)
                ->first();

            if ($commRecord && isset($commRecord->commission)) {
                $commissionPct = (float) $commRecord->commission;
            } else {
                $sysFlagName = $lockedBooking->is_reiki ? 'VideoCallCommission' : 'CallCommission';
                $sysComm = DB::table('systemflag')->where('name', $sysFlagName)->value('value');
                $commissionPct = $sysComm ? (float) $sysComm : 20.0;
            }

            $baseAmount = (float) $lockedBooking->amount;
            $commissionAmount = round($baseAmount * ($commissionPct / 100), 2);
            $astrologerEarning = max(0, round($baseAmount - $commissionAmount, 2));

            $astrologer = Astrologer::find($lockedBooking->astrologer_id);
            $astroUserId = $astrologer->userId ?? $astrologer->id;

            $wallet = DB::table('user_wallets')->where('userId', $astroUserId)->lockForUpdate()->first();
            if ($wallet) {
                DB::table('user_wallets')->where('id', $wallet->id)->update([
                    'amount' => $wallet->amount + $astrologerEarning,
                    'updated_at' => Carbon::now()
                ]);
            } else {
                DB::table('user_wallets')->insert([
                    'userId' => $astroUserId,
                    'amount' => $astrologerEarning,
                    'createdBy' => $astroUserId,
                    'modifiedBy' => $astroUserId,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now()
                ]);
            }

            $serviceType = $lockedBooking->is_reiki ? 'Reiki Appointment Earnings' : 'Consultation Appointment Earnings';
            DB::table('wallettransaction')->insert([
                'userId' => $astroUserId,
                'amount' => $astrologerEarning,
                'isCredit' => 1,
                'transactionType' => $serviceType,
                'astrologerId' => $lockedBooking->astrologer_id,
                'orderId' => $lockedBooking->id,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()
            ]);

            $lockedBooking->commission_percentage = $commissionPct;
            $lockedBooking->commission_amount = $commissionAmount;
            $lockedBooking->astrologer_earning = $astrologerEarning;
            $lockedBooking->settlement_status = 'settled';
        }

        $lockedBooking->session_status = 'completed';
        $lockedBooking->status = 'completed';
        $lockedBooking->session_end_time = $endTime;
        $lockedBooking->actual_duration = $actualDuration;
        $lockedBooking->save();

        $cbServiceKey = $lockedBooking->is_reiki ? 'reiki' : 'consultation';
        $netBookingAmount = (float) ($lockedBooking->base_amount ?? $lockedBooking->subtotal ?? max(0, (float) ($lockedBooking->total_amount ?? 0) - (float) ($lockedBooking->gst_amount ?? 0)));
        $cashbackSpent = \Illuminate\Support\Facades\Schema::hasTable('wallet_ledger')
            ? (float) \App\Models\WalletLedger::where('service_type', $cbServiceKey)
                ->where('reference_id', (int) $lockedBooking->id)
                ->where('transaction_type', 'cashback_spend')
                ->sum('amount')
            : 0.0;
        \App\Services\CashbackService::creditForService(
            (int) $lockedBooking->user_id,
            $cbServiceKey,
            (int) $lockedBooking->id,
            max(0.0, $netBookingAmount - $cashbackSpent)
        );

        // Restore astrologer availability if they have no other active call
        $hasOtherActiveCall = DB::table('callrequest')
            ->where('astrologerId', $lockedBooking->astrologer_id)
            ->whereIn('callStatus', ['Accepted', 'Confirmed'])
            ->exists();
        if (!$hasOtherActiveCall) {
            DB::table('astrologers')
                ->where('id', $lockedBooking->astrologer_id)
                ->update(['callStatus' => 'Online', 'chatStatus' => 'Online', 'updated_at' => Carbon::now()]);
        }

        // Release any lingering slot reservations
        DB::table('scheduled_slot_reservations')
            ->where('astrologer_id', $lockedBooking->astrologer_id)
            ->where('booking_date', $lockedBooking->booking_date)
            ->where('booking_time', $lockedBooking->booking_time)
            ->delete();


        $lockedBooking->logHistory(
            'session_completed',
            $performedByType,
            $performedById,
            "Session completed. Actual duration: {$actualDuration} mins. Settled ₹{$astrologerEarning}" . ($notes ? ". Notes: {$notes}" : ''),
            'completed',
            [
                'actual_duration' => $actualDuration,
                'session_start_time' => $lockedBooking->session_start_time ? Carbon::parse($lockedBooking->session_start_time)->toDateTimeString() : null,
                'session_end_time' => $endTime->toDateTimeString(),
                'astrologer_earning' => $astrologerEarning,
                'commission_amount' => $commissionAmount,
                'notes' => $notes,
                'reason' => $reason,
            ]
        );

        // Notify Customer & Astrologer: session_ended (Type 38) for every end path (manual end or slot end),
        // then consultation_completed (Type 39). All pushes go out after commit and are de-duplicated.
        $endReason = $reason ?: 'normal_end';
        $sessionEndedExtra = [
            'callId' => (int) ($attempt->id ?? $lockedBooking->id),
            'channelName' => (string) ($lockedBooking->channel_name ?? ''),
            'channel_name' => (string) ($lockedBooking->channel_name ?? ''),
            'endReason' => $endReason,
            'terminationReason' => $endReason,
            'leaveChannel' => true,
            'actualDuration' => $actualDuration,
            'durationSeconds' => $durationSecs,
            'sessionStartTime' => $lockedBooking->session_start_time ? Carbon::parse($lockedBooking->session_start_time)->toIso8601String() : null,
            'sessionEndTime' => $endTime->toIso8601String(),
        ];
        foreach (['customer', 'astrologer'] as $who) {
            \App\Services\ConsultationNotifier::notify((int) $lockedBooking->id, 'session_ended', $who, $sessionEndedExtra);
        }
        $serviceName = $lockedBooking->is_reiki ? 'Reiki' : 'Consultation';
        $astroName = $lockedBooking->astrologer ? $lockedBooking->astrologer->name : 'Practitioner';

        $this->notifyCustomer(
            $lockedBooking->user_id,
            "{$serviceName} Session Concluded",
            "Your {$serviceName} session with {$astroName} has concluded. Thank you for choosing AstroRemedys!",
            ['booking_id' => $lockedBooking->id, 'type' => 'session_completed']
        );

        $astroUserId = $lockedBooking->astrologer->userId ?? $lockedBooking->astrologer_id;
        $this->notifyPractitioner(
            $astroUserId,
            "Session Completed & Settled",
            "Appointment #{$lockedBooking->id} completed. ₹{$astrologerEarning} credited to your wallet.",
            ['booking_id' => $lockedBooking->id, 'type' => 'session_completed']
        );
    }

    /**
     * System end of a scheduled session at slot end (consultation:process-sessions). Not routed.
     * Connected session -> completed (+ session_ended push). Returns the outcome string.
     */
    /**
     * Ringing timeout detected inside a request (incoming-call poll, call details, late accept): same pushes and
     * de-dup keys as consultation:process-sessions, so the Customer is told once whichever path expires the attempt.
     */
    private function notifyRingingTimeout(ConsultationCallAttempt $attempt): void
    {
        // Only recent attempts (same 30-min window as the command): an old stale attempt expired by a poll must not
        // send a "no answer" push about a call from hours or days ago.
        $initiated = $attempt->initiated_at ?? $attempt->created_at;
        if (!$initiated || Carbon::parse($initiated)->lt(Carbon::now()->subMinutes(30))) {
            return;
        }
        $opts = ['dedupe_suffix' => 'att' . $attempt->id];
        \App\Services\ConsultationNotifier::notify((int) $attempt->booking_id, 'call_unanswered', 'customer', ['attempt_id' => (int) $attempt->id], $opts);
        \App\Services\ConsultationNotifier::notify((int) $attempt->booking_id, 'call_missed', 'astrologer', ['attempt_id' => (int) $attempt->id], $opts);
    }

    /**
     * Ordinary disconnect instead of an explicit End: route leaveScheduledSession, or endScheduledSession with
     * mode = leave|disconnect|disconnected, or final = false.
     */
    private function isLeaveRequest(Request $request): bool
    {
        if ($request->attributes->get('consult_leave') === true) {
            return true;
        }
        $mode = strtolower(trim((string) $request->input('mode', '')));
        $final = $request->input('final');
        if (in_array($mode, ['leave', 'disconnect', 'disconnected'], true)) {
            return true;
        }
        return $final === false || $final === 0 || (is_string($final) && in_array(strtolower(trim($final)), ['0', 'false'], true));
    }

    /**
     * POST leaveScheduledSession {booking_id, reason?}: a participant's call dropped / app closed. The session stays
     * active and rejoinable until the slot end (then it is completed automatically). Same auth as endScheduledSession.
     */
    public function leaveScheduledSession(Request $request)
    {
        $request->attributes->set('consult_leave', true);
        return $this->endScheduledSession($request);
    }

    /**
     * Join / rejoin / accept-call gate: allowed only for an accepted, open booking while the slot is running
     * (start inclusive, end exclusive). Returns a 400 response to send, or null when joining is allowed.
     */
    private function rejectJoinOutsideSlot(ConsultationBooking $booking)
    {
        $state = $booking->computeSessionState();
        $av = $state['availability_state'];
        if (in_array($av, ['ready', 'ringing', 'ongoing'], true) && $state['is_active']) {
            return null;
        }
        $messages = [
            'too_early' => 'Scheduled session has not started yet.',
            'completed' => 'This session has ended and can no longer be joined.',
            'expired' => 'The scheduled slot has ended. This session can no longer be joined.',
            'missed' => 'The scheduled slot has ended. This session can no longer be joined.',
            'cancelled' => 'This appointment is cancelled and can no longer be joined.',
            'pending_acceptance' => 'The astrologer has not accepted this booking yet.',
        ];
        return response()->json([
            'status' => 400,
            'message' => $messages[$av] ?? 'This session can no longer be joined.',
            'session_message' => $state['session_message'],
            'availability_state' => $av,
            'booking_status' => $booking->booking_status,
            'can_rejoin' => false,
            'slot_start_datetime' => $state['start_dt']->toDateTimeString(),
            'slot_end_datetime' => $state['end_dt']->toDateTimeString(),
        ], 400);
    }

    /** Same window as consultation:process-sessions: older stuck bookings are left for an explicit decision. */
    private const SLOT_END_SETTLE_LOOKBACK_HOURS = 6;

    /**
     * Slot-end processing on access (works without the scheduler). For an accepted booking whose slot ended within
     * the last 6 hours: connected at least once -> completed + settled once (session_ended + consultation_completed);
     * never connected -> missed (consultation_missed). Idempotent; returns true when this call changed the booking.
     */
    public function settleIfSlotEnded(ConsultationBooking $booking): bool
    {
        $status = strtolower((string) $booking->getRawOriginal('status'));
        $session = strtolower((string) $booking->getRawOriginal('session_status'));
        $acceptance = strtolower((string) $booking->getRawOriginal('practitioner_acceptance'));
        if ($acceptance !== 'accepted' || in_array($status, ['cancelled', 'failed', 'completed'], true)
            || in_array($session, ['completed', 'missed', 'cancelled'], true)) {
            return false;
        }
        $endedAgo = $booking->computeSessionState()['end_dt']->diffInSeconds(Carbon::now(), false);
        if ($endedAgo < 0 || $endedAgo > self::SLOT_END_SETTLE_LOOKBACK_HOURS * 3600) {
            return false;
        }
        if ($session === 'in_progress' || $booking->getRawOriginal('session_start_time')) {
            return $this->completeSessionAtSlotEnd((int) $booking->id) === 'completed';
        }
        return $this->markMissedAtSlotEnd((int) $booking->id);
    }

    /**
     * Never-connected accepted booking past its slot -> missed (ringing attempts closed), both parties get
     * consultation_missed (de-duplicated). Returns true when this call marked it missed.
     */
    public function markMissedAtSlotEnd(int $bookingId): bool
    {
        return DB::transaction(function () use ($bookingId) {
            $locked = ConsultationBooking::where('id', $bookingId)->lockForUpdate()->first();
            if (!$locked) {
                return false;
            }
            $s = strtolower((string) $locked->getRawOriginal('session_status'));
            $st = strtolower((string) $locked->getRawOriginal('status'));
            if ($locked->getRawOriginal('session_start_time') || in_array($s, ['in_progress', 'completed', 'cancelled'], true)
                || in_array($st, ['cancelled', 'failed', 'completed'], true)
                || strtolower((string) $locked->getRawOriginal('practitioner_acceptance')) !== 'accepted'
                || Carbon::now()->lessThan($locked->computeSessionState()['end_dt'])) {
                return false;
            }
            $now = Carbon::now();
            $marked = false;
            if ($s !== 'missed') {
                ConsultationCallAttempt::where('booking_id', $locked->id)->where('status', 'ringing')
                    ->update(['status' => 'unanswered', 'end_reason' => 'slot_expired', 'ended_at' => $now]);
                $locked->session_status = 'missed';
                $locked->save();
                $locked->logHistory('missed', 'system', null, 'Appointment marked missed: the session was not connected before the slot ended.', $locked->status);
                $marked = true;
            }
            \App\Services\ConsultationNotifier::notify((int) $locked->id, 'consultation_missed', 'customer');
            \App\Services\ConsultationNotifier::notify((int) $locked->id, 'consultation_missed', 'astrologer');
            return $marked;
        });
    }

    public function completeSessionAtSlotEnd(int $bookingId): string
    {
        return DB::transaction(function () use ($bookingId) {
            $locked = ConsultationBooking::with(['user', 'astrologer'])->where('id', $bookingId)->lockForUpdate()->first();
            if (!$locked) {
                return 'not_found';
            }
            $status = strtolower((string) $locked->getRawOriginal('status'));
            $session = strtolower((string) $locked->getRawOriginal('session_status'));
            if (in_array($status, ['completed', 'cancelled', 'failed'], true) || in_array($session, ['completed', 'missed'], true)) {
                return 'skipped';
            }
            if (!$locked->session_start_time && $session !== 'in_progress') {
                return 'not_connected';
            }
            $slotEnd = $locked->computeSessionState()['end_dt'];
            if (Carbon::now()->lessThan($slotEnd)) {
                return 'not_expired';
            }
            $this->finalizeConnectedSession($locked, 'system', null, 'slot_end', null); // sends session_ended + completed
            return 'completed';
        });
    }

    /**
     * Backward-compatible alias for startAppointmentSession.
     */
    public function startAppointmentSession(Request $request)
    {
        return $this->initiateScheduledSession($request);
    }

    /**
     * Backward-compatible alias for completeAppointmentSession.
     */
    public function completeAppointmentSession(Request $request)
    {
        return $this->endScheduledSession($request);
    }

    /**
     * Cancel Consultation / Reiki appointment.
     * Executes 100% wallet refund to customer, updates booking audit trail, and notifies parties.
     */
    public function cancelAppointment(Request $request)
    {
        // Normalize aliases
        if ($request->has('id') && !$request->has('booking_id')) {
            $request->merge(['booking_id' => $request->id]);
        }
        if ($request->has('bookingId') && !$request->has('booking_id')) {
            $request->merge(['booking_id' => $request->bookingId]);
        }
        if ($request->has('cancellation_reason') && !$request->has('reason')) {
            $request->merge(['reason' => $request->cancellation_reason]);
        }

        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:consultation_bookings,id',
            'reason' => 'required|string|min:3',
            'cancelled_by' => 'nullable|in:user,customer,astrologer,admin',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $booking = ConsultationBooking::with(['user', 'astrologer'])->find($request->booking_id);
        if (!$booking) {
            return response()->json(['status' => 404, 'message' => 'Booking not found.'], 404);
        }

        $statusLower = strtolower((string)$booking->status);
        if ($statusLower === 'cancelled') {
            return response()->json(['status' => 400, 'message' => 'Appointment is already cancelled.'], 400);
        }

        if ($statusLower === 'completed' || strtolower((string)$booking->session_status) === 'completed') {
            return response()->json(['status' => 400, 'message' => 'Cannot cancel an appointment that is already completed.'], 400);
        }

        // Determine & verify caller identity
        $authUser = Auth::guard('api')->user() ?? Auth::guard('web')->user();
        if (!$authUser && ($denied = $this->consultGuard('cancelAppointment', 'no token (user_id/astrologer_id taken from request)', 401))) {
            return $denied;
        }
        $callerUserId = $authUser ? $authUser->id : ($request->user_id ?? $request->userId);
        $callerAstroId = $request->astrologer_id ?? $request->astrologerId;
        if ($authUser && !$callerAstroId) {
            $astroRec = Astrologer::where('userId', $authUser->id)->first();
            if ($astroRec) {
                $callerAstroId = $astroRec->id;
            }
        }

        $requestedCancelledBy = strtolower((string)($request->cancelled_by ?? ''));
        if ($requestedCancelledBy === 'customer') {
            $requestedCancelledBy = 'user';
        }

        if ($requestedCancelledBy === 'admin') {
            $cancelledBy = 'admin';
        } elseif ($requestedCancelledBy === 'astrologer') {
            $cancelledBy = 'astrologer';
        } elseif ($requestedCancelledBy === 'user') {
            $cancelledBy = 'user';
        } else {
            if ($callerUserId && (int)$callerUserId === (int)$booking->user_id) {
                $cancelledBy = 'user';
            } elseif ($callerAstroId && (int)$callerAstroId === (int)$booking->astrologer_id) {
                $cancelledBy = 'astrologer';
            } else {
                $cancelledBy = 'user';
            }
        }

        // Authorization check
        if ($cancelledBy === 'user') {
            if ($callerUserId && (int)$callerUserId !== (int)$booking->user_id) {
                return response()->json([
                    'status' => 403,
                    'message' => 'Unauthorized: You can only cancel your own appointments.'
                ], 403);
            }
        } elseif ($cancelledBy === 'astrologer') {
            if ($callerAstroId && (int)$callerAstroId !== (int)$booking->astrologer_id) {
                return response()->json([
                    'status' => 403,
                    'message' => 'Unauthorized: This appointment is not assigned to you.'
                ], 403);
            }
        }

        if ($booking->session_status === 'in_progress' && $cancelledBy !== 'admin') {
            return response()->json(['status' => 400, 'message' => 'A session in progress can only be cancelled by an administrator.'], 400);
        }

        return DB::transaction(function () use ($request, $booking, $cancelledBy, $callerUserId, $callerAstroId) {
            $lockedBooking = ConsultationBooking::with(['user', 'astrologer'])
                ->where('id', $booking->id)
                ->lockForUpdate()
                ->first();

            $refundAmount = 0;
            // 100% refund of total_amount if payment was made
            $payStatus = strtolower((string)$lockedBooking->payment_status);
            if (in_array($payStatus, ['paid', 'success', 'successful']) && (float)$lockedBooking->total_amount > 0 && $lockedBooking->refund_status !== 'refunded') {
                $refundAmount = (float) $lockedBooking->total_amount;
                $customerWallet = DB::table('user_wallets')->where('userId', $lockedBooking->user_id)->lockForUpdate()->first();

                if ($customerWallet) {
                    DB::table('user_wallets')->where('id', $customerWallet->id)->update([
                        'amount' => $customerWallet->amount + $refundAmount,
                        'updated_at' => Carbon::now()
                    ]);
                } else {
                    DB::table('user_wallets')->insert([
                        'userId' => $lockedBooking->user_id,
                        'amount' => $refundAmount,
                        'createdBy' => $lockedBooking->user_id,
                        'modifiedBy' => $lockedBooking->user_id,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now()
                    ]);
                }

                $refundTxnId = 'REF-' . strtoupper(\Illuminate\Support\Str::random(10));
                \App\Services\CashbackService::reverseForRefund(
                    $lockedBooking->is_reiki ? 'reiki' : 'consultation',
                    (int) $lockedBooking->id,
                    $refundAmount,
                    true
                );
                DB::table('wallettransaction')->insert([
                    'userId' => $lockedBooking->user_id,
                    'amount' => $refundAmount,
                    'isCredit' => 1,
                    'transactionType' => 'Appointment Refund',
                    'astrologerId' => $lockedBooking->astrologer_id,
                    'orderId' => $lockedBooking->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now()
                ]);

                $lockedBooking->refund_amount = $refundAmount;
                $lockedBooking->refund_status = 'refunded';
                $lockedBooking->refund_method = 'wallet';
                $lockedBooking->refund_txn_id = $refundTxnId;
            }

            $lockedBooking->status = 'cancelled';
            $lockedBooking->cancelled_by = $cancelledBy;
            $lockedBooking->cancellation_reason = $request->reason;
            $lockedBooking->cancelled_at = Carbon::now();
            if ($lockedBooking->session_status !== 'completed') {
                $lockedBooking->session_status = 'cancelled';
            }
            $lockedBooking->save();

            // Release lingering reservation if any
            DB::table('scheduled_slot_reservations')
                ->where('astrologer_id', $lockedBooking->astrologer_id)
                ->where('booking_date', $lockedBooking->booking_date)
                ->where('booking_time', $lockedBooking->booking_time)
                ->delete();

            $performedByType = $cancelledBy;
            $performedById = $cancelledBy === 'admin' ? 1 : ($cancelledBy === 'astrologer' ? ($callerAstroId ?? $lockedBooking->astrologer_id) : ($callerUserId ?? $lockedBooking->user_id));

            $lockedBooking->logHistory(
                'cancelled',
                $performedByType,
                $performedById,
                'Appointment cancelled by ' . $cancelledBy . '. Reason: ' . $request->reason . ($refundAmount > 0 ? '. Refund credited: ₹' . $refundAmount : ''),
                'cancelled',
                [
                    'cancelled_by' => $cancelledBy,
                    'reason' => $request->reason,
                    'refund_amount' => $refundAmount,
                    'refund_txn_id' => $lockedBooking->refund_txn_id ?? null,
                ]
            );

            // Notify Customer & Practitioner
            $serviceName = $lockedBooking->is_reiki ? 'Reiki' : 'Consultation';
            $astroName = $lockedBooking->astrologer ? $lockedBooking->astrologer->name : 'Practitioner';

            $this->notifyCustomer(
                $lockedBooking->user_id,
                "{$serviceName} Appointment Cancelled",
                "Your appointment #{$lockedBooking->id} has been cancelled." . ($refundAmount > 0 ? " A refund of ₹{$refundAmount} has been credited to your wallet." : ""),
                ['booking_id' => $lockedBooking->id, 'type' => 'appointment_cancelled']
            );

            $astroUserId = $lockedBooking->astrologer->userId ?? $lockedBooking->astrologer_id;
            $this->notifyPractitioner(
                $astroUserId,
                "Appointment Cancelled",
                "Appointment #{$lockedBooking->id} for {$lockedBooking->booking_date} has been cancelled ({$request->reason}).",
                ['booking_id' => $lockedBooking->id, 'type' => 'appointment_cancelled']
            );

            return response()->json([
                'status' => 200,
                'message' => 'Appointment cancelled successfully.' . ($refundAmount > 0 ? " ₹{$refundAmount} refunded to user wallet." : ""),
                'data' => $lockedBooking->fresh(['user', 'astrologer'])
            ], 200);
        });
    }

    // 4. Get Astrologers for a specific Astrologer Type (used in Consultation with Experts)
    // Accepts: astrologer_type_id (the ID from the astrologer_types table, e.g. 13 for Palmistry)
    // Also accepts legacy consultation_service_id for backward compatibility
    public function getAstrologersByConsultationService(Request $request)
    {
        $formatImageUrl = function ($path) {
            if (empty($path)) return null;
            if (preg_match('/^https?:\/\//', $path)) return $path;
            return asset($path);
        };

        // Support both new astrologer_type_id and legacy consultation_service_id
        if ($request->has('astrologer_type_id')) {
            // New flow: query by astrologer_consultation_services which uses astrologer_type_id
            // as consultation_service_id. This is how the admin panel stores price & duration.
            $typeId = (int) $request->astrologer_type_id;

            $astrologerType = AstrologerType::where('id', $typeId)->first();
            if (!$astrologerType) {
                return response()->json([
                    'status' => 400,
                    'message' => 'The selected astrologer type is invalid.'
                ]);
            }

            // JOIN astrologer_consultation_services to get the admin-configured price & duration
            // consultation_service_id in that table equals the astrologer_type_id
            $astrologersQuery = DB::table('astrologers')
                ->join('astrologer_consultation_services as acs', function ($join) use ($typeId) {
                    $join->on('acs.astrologer_id', '=', 'astrologers.id')
                         ->where('acs.consultation_service_id', '=', $typeId)
                         ->where('acs.is_active', '=', 1);
                })
                ->where('astrologers.isActive', 1)
                ->where('astrologers.isDelete', 0);
            \App\Models\AstrologerModel\Astrologer::applyExcludeTestProfiles($astrologersQuery);
            $astrologers = $astrologersQuery->select(
                    'astrologers.id as astrologer_id',
                    DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as name"),
                    'astrologers.displayName',
                    'astrologers.profileImage as profile_image',
                    'astrologers.astrologer_type as skills',
                    'astrologers.languageKnown as languages',
                    'astrologers.experienceInYears as experience',
                    'astrologers.chatStatus',
                    'astrologers.callStatus',
                    'acs.price as service_price',
                    'acs.duration as service_duration',
                    'acs.duration_unit as duration_unit'
                )
                ->get();

            // Compute average rating from user_reviews
            $astrologerIds = $astrologers->pluck('astrologer_id')->toArray();
            $ratings = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                ->whereIn('astrologerId', $astrologerIds)
                ->groupBy('astrologerId')
                ->select('astrologerId', DB::raw('AVG(rating) as avg_rating'))
                ->pluck('avg_rating', 'astrologerId');

            $responseAstrologers = $astrologers->map(function ($astrologer) use ($formatImageUrl, $ratings, $astrologerType) {
                $price = (float) $astrologer->service_price;
                $gst_amount = round($price * 0.18, 2);
                $offer_discount = 0;
                $total_payable = round($price + $gst_amount - $offer_discount, 2);

                // Resolve astrologer_type IDs to names
                $typeIds = array_filter(array_map('intval', explode(',', $astrologer->skills ?? '')));
                $skillNames = '';
                if (!empty($typeIds)) {
                    $names = DB::table('astrologer_types')
                        ->whereIn('id', $typeIds)
                        ->pluck('name')
                        ->all();
                    $skillNames = implode(', ', $names);
                }

                // Resolve language IDs to names
                $langIds = array_filter(array_map('intval', explode(',', $astrologer->languages ?? '')));
                $langNamesStr = '';
                if (!empty($langIds)) {
                    $langNames = DB::table('languages')
                        ->whereIn('id', $langIds)
                        ->pluck('languageName')
                        ->all();
                    $langNamesStr = implode(', ', $langNames);
                }

                return [
                    'astrologer_id'   => $astrologer->astrologer_id,
                    'name'            => $astrologer->name,
                    'profile_image'   => $formatImageUrl($astrologer->profile_image),
                    'skills'          => $skillNames,
                    'languages'       => $langNamesStr,
                    'experience'      => $astrologer->experience,
                    'chatStatus'      => $astrologer->chatStatus,
                    'callStatus'      => $astrologer->callStatus,
                    'rating'          => round((float)($ratings[$astrologer->astrologer_id] ?? 0), 1), // no reviews -> 0 (was a fake 5.0)
                    // Adding price and duration at the root level for Flutter model compatibility
                    'price'           => $price,
                    'duration'        => (int) $astrologer->service_duration,
                    'duration_unit'   => $astrologer->duration_unit ?? 'minutes',
                    'service_details' => [
                        'astrologer_type_id' => $astrologerType->id,
                        'service_name'       => $astrologerType->name,
                        'price'              => $price,
                        'gst_percentage'     => 18,
                        'gst_amount'         => $gst_amount,
                        'offer_discount'     => $offer_discount,
                        'total_payable'      => $total_payable,
                        'duration'           => (int) $astrologer->service_duration,
                        'duration_unit'      => $astrologer->duration_unit ?? 'minutes',
                    ]
                ];
            });

            return response()->json([
                'status'  => 200,
                'message' => 'Astrologers fetched successfully.',
                'data'    => $responseAstrologers
            ]);

        } else {
            // Legacy flow: kept for backward compatibility
            $validator = Validator::make($request->all(), [
                'consultation_service_id' => 'required|exists:consultation_services,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 400,
                    'message' => $validator->errors()->first()
                ]);
            }

            $baseService = ConsultationService::find($request->consultation_service_id);

            $astrologersQuery = DB::table('astrologer_consultation_services')
                ->join('astrologers', 'astrologer_consultation_services.astrologer_id', '=', 'astrologers.id')
                ->where('astrologer_consultation_services.consultation_service_id', $request->consultation_service_id)
                ->where('astrologer_consultation_services.is_active', true);
            \App\Models\AstrologerModel\Astrologer::applyExcludeTestProfiles($astrologersQuery);
            $astrologers = $astrologersQuery->select(
                    'astrologers.id as astrologer_id',
                    DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as name"),
                    'astrologers.displayName',
                    'astrologers.profileImage as profile_image',
                    'astrologers.astrologer_type as skills',
                    'astrologers.languageKnown as languages',
                    'astrologers.experienceInYears as experience',
                    'astrologers.chatStatus',
                    'astrologers.callStatus',
                    'astrologer_consultation_services.price as custom_price'
                )
                ->get();

            $ratingSummaries = \App\Services\ReviewService::ratingSummaries($astrologers->pluck('astrologer_id')->map(fn($v) => (int) $v)->all());
            $responseAstrologers = $astrologers->map(function ($astrologer) use ($baseService, $formatImageUrl, $ratingSummaries) {
                $price = (float) ($astrologer->custom_price ?? $baseService->price);
                $gst_amount = round($price * 0.18, 2);
                $offer_discount = 0;
                $total_payable = round($price + $gst_amount - $offer_discount, 2);

                // Resolve astrologer_type IDs to names
                $typeIds = array_filter(array_map('intval', explode(',', $astrologer->skills ?? '')));
                $skillNames = '';
                if (!empty($typeIds)) {
                    $names = DB::table('astrologer_types')
                        ->whereIn('id', $typeIds)
                        ->pluck('name')
                        ->all();
                    $skillNames = implode(', ', $names);
                }

                // Resolve language IDs to names
                $langIds = array_filter(array_map('intval', explode(',', $astrologer->languages ?? '')));
                $langNamesStr = '';
                if (!empty($langIds)) {
                    $langNames = DB::table('languages')
                        ->whereIn('id', $langIds)
                        ->pluck('languageName')
                        ->all();
                    $langNamesStr = implode(', ', $langNames);
                }

                return [
                    'astrologer_id'   => $astrologer->astrologer_id,
                    'name'            => $astrologer->name,
                    'profile_image'   => $formatImageUrl($astrologer->profile_image),
                    'skills'          => $skillNames,
                    'languages'       => $langNamesStr,
                    'experience'      => $astrologer->experience,
                    'chatStatus'      => $astrologer->chatStatus,
                    'callStatus'      => $astrologer->callStatus,
                    'rating'          => $ratingSummaries[(int) $astrologer->astrologer_id]['average'] ?? 0.0, // was hard-coded 5.0
                    // Added to root for flutter app compatibility
                    'price'           => $price,
                    'duration'        => (int) $baseService->duration,
                    'duration_unit'   => 'minutes',
                    'service_details' => [
                        'service_id'       => $baseService->id,
                        'duration_minutes' => $baseService->duration,
                        'price'            => $price,
                        'gst_percentage'     => 18,
                        'gst_amount'         => $gst_amount,
                        'offer_discount'     => $offer_discount,
                        'total_payable'      => $total_payable,
                    ]
                ];
            });

            return response()->json([
                'status'  => 200,
                'message' => 'Astrologers fetched successfully.',
                'data'    => $responseAstrologers
            ]);
        }
    }

    public function createRazorpayOrder(Request $request)
    {
        if (!$this->resolveAuthenticatedActor($request)['user']
            && ($denied = $this->consultGuard('createRazorpayOrder', 'no token', 401))) {
            return $denied;
        }
        \Illuminate\Support\Facades\Log::info('createRazorpayOrder hit:', $request->all());

        $payableAmount = $request->amount;
        $promoMeta = [];

        // Authoritative server-side price calculation if service details are provided
        if ($request->has('astrologer_id') && ($request->has('consultation_service_id') || $request->has('astrologer_type_id') || $request->has('reiki_service_id'))) {
            $astrologerId = (int) $request->astrologer_id;
            $typeId = $request->reiki_service_id ?? $request->astrologer_type_id ?? $request->consultation_service_id;
            $isReiki = ($request->is_reiki == 1 || $request->has('reiki_service_id')) ? 1 : 0;

            if ($isReiki === 1) {
                $service = AstrologerReikiService::where('astrologer_id', $astrologerId)
                    ->where('reiki_service_id', $typeId)
                    ->where('is_active', 1)
                    ->first();
            } else {
                $service = AstrologerConsultationService::where('astrologer_id', $astrologerId)
                    ->where('consultation_service_id', $typeId)
                    ->where('is_active', 1)
                    ->first();
            }

            $promoMeta = [];
            if ($service) {
                $base = (float) $service->price;
                $gst = round($base * 0.18, 2);
                $couponDisc = 0;
                if (\App\Services\PromoCodeService::isEnabled() && $request->filled('promo_code')) {
                    $actor = $this->resolveAuthenticatedActor($request);
                    $uid = (int) ($actor['user_id'] ?? $request->user_id ?? 0);
                    if ($uid <= 0) {
                        return response()->json(['status' => 401, 'message' => 'Unauthorized.'], 401);
                    }
                    $svcType = $isReiki === 1 ? 'reiki' : 'consultation';
                    $res = app(\App\Services\PromoCodeService::class)->reserve((string) $request->promo_code, $svcType, $uid, [
                        'astrologer_id' => $astrologerId,
                        'service_id' => $typeId,
                    ]);
                    if (!$res['ok']) {
                        return response()->json(['status' => 400, 'message' => $res['message']], 400);
                    }
                    $couponDisc = (float) $res['discount_amount'];
                    $promoMeta = [
                        'promo_usage_id' => $res['usage_id'],
                        'promo_code' => $res['code'],
                        'original_amount' => $res['original_amount'],
                        'discount_amount' => $couponDisc,
                    ];
                } elseif (!empty($request->coupon_code)) {
                    $coupon = Coupon::where('couponCode', trim($request->coupon_code))->where('isActive', 1)->first();
                    if ($coupon) {
                        if (preg_match('/(\d+)%/', $coupon->name, $matches)) {
                            $couponDisc = round(($base * (float)$matches[1]) / 100, 2);
                        } else {
                            $couponDisc = round($base * 0.10, 2);
                        }
                        if (!empty($coupon->maxAmount) && $couponDisc > (float)$coupon->maxAmount) {
                            $couponDisc = (float)$coupon->maxAmount;
                        }
                    }
                }
                $payableAmount = max(1, round($base + $gst - $couponDisc, 2));
            }
        }

        if (!$payableAmount || (float)$payableAmount < 1) {
            return response()->json([
                'status' => 400,
                'message' => 'A valid payable amount is required.'
            ], 400);
        }

        try {
            $paymentModeFlag = DB::table('systemflag')->where('name', 'PaymentMode')->value('value');
            
            if (strtolower($paymentModeFlag) == 'sandbox' || strtolower($paymentModeFlag) == 'test') {
                $keyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                $keySecret = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
            } else {
                $keyId = DB::table('systemflag')->where('name', 'razorpayLivekeyId')->value('value');
                $keySecret = DB::table('systemflag')->where('name', 'razorpayLiveSecretkey')->value('value');
                
                // Fallback to test keys if live keys are empty
                if (!$keyId || !$keySecret) {
                    $keyId = DB::table('systemflag')->where('name', 'razorpayTestingkeyId')->value('value');
                    $keySecret = DB::table('systemflag')->where('name', 'razorpayTestingSecretkey')->value('value');
                }
            }

            if (!$keyId || !$keySecret) {
                return response()->json([
                    'status' => 500,
                    'message' => 'Razorpay credentials are not configured.'
                ], 500);
            }

            $amountInPaise = (int) round($payableAmount * 100);

            $api = new \Razorpay\Api\Api($keyId, $keySecret);

            $order = $api->order->create([
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => 'consultation_' . time(),
            ]);

            if (!empty($promoMeta['promo_usage_id'])) {
                \App\Models\PromoCodeUsage::where('id', $promoMeta['promo_usage_id'])
                    ->update(['payment_reference' => $order['id']]);
            }

            return response()->json(array_merge([
                'status' => 200,
                'message' => 'Razorpay order created successfully.',
                'order_id' => $order['id'],
                'amount' => $amountInPaise,
                'final_amount' => $payableAmount,
                'currency' => 'INR',
                'key' => $keyId,
            ], $promoMeta));

        } catch (\Exception $e) {
            if (!empty($promoMeta['promo_usage_id'])) {
                app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoMeta['promo_usage_id']);
            }
            \Illuminate\Support\Facades\Log::error('Razorpay Order Error: ' . $e->getMessage());
            return response()->json([
                'status' => 500,
                'message' => 'Unable to create Razorpay order: ' . $e->getMessage(),
            ], 500);
        }
    }
}
