<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\Puja;
use App\Models\Pujafaq;
use Illuminate\Http\Request;
use App\Models\PujaCategory;
use App\Models\PujaSubCategory;
use App\Models\UserModel\Payment;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Pujapackage;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Session\Session as HttpSession;
use Illuminate\Support\Facades\Cache;
use App\Models\ProfileBoost;
use App\Models\ProfileBoosted;
use App\Models\PujaOrder;
use App\Models\PujaOrderHistory;
use App\Models\UserModel\User;
use App\Services\OneSignalService;
use Illuminate\Support\Str;
use App\Services\OnlinePaymentService;
use App\Services\PujaPriceService;

class PujaController extends Controller
{
    public function getPujaCategory(Request $request)
    {
        try {
            $pujaCategory = PujaCategory::where('isActive', 1)->get();

            // Convert image paths to full URL
            foreach ($pujaCategory as $category) {
                if ($category->image) {
                    $category->image = asset($category->image);
                }

                $minPrice = null;
                $pujas = \App\Models\Puja::where('category_id', $category->id)->where('puja_status', 1)->get();
                foreach ($pujas as $puja) {
                    if (is_array($puja->package_id) && count($puja->package_id) > 0) {
                        $packages = $puja->package();
                        if ($packages && count($packages) > 0) {
                            $pMin = $packages->min('package_price');
                            if ($minPrice === null || $pMin < $minPrice) {
                                $minPrice = $pMin;
                            }
                        }
                    }
                }
                
                if ($minPrice !== null) {
                    $category->price = round($minPrice);
                    $category->puja_price = round($minPrice);
                    $category->starting_price = round($minPrice);
                    $category->price_string = "₹" . round($minPrice);
                } else {
                    $category->price = null;
                    $category->puja_price = null;
                    $category->starting_price = null;
                    $category->price_string = null;
                }
            }

            return response()->json([
                'recordList' => $pujaCategory,
                'status' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }



    public function getPujaSubCategory(Request $request)
    {
        try {

            $data = $request->only('category_id');
            $validator = Validator::make($data, [
                'category_id' => 'required'
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $pujaSubCategory = PujaSubCategory::where('category_id', $request->category_id)->where('isActive', 1)->get();

            return response()->json([
                'recordList' => $pujaSubCategory,
                'status' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }

    public function getPujaList(Request $request)
    {
        try {
            $currentDatetime = \Carbon\Carbon::now();

            // Upcoming puja fetch
            $Pujalist = Puja::where('puja_status', 1)
                ->where('created_by', 'admin')
                ->when($request->category_id, function ($query) use ($request) {
                    $query->where('category_id', $request->category_id);
                })
                ->whereRaw('(puja_start_datetime IS NULL OR puja_end_datetime IS NULL OR puja_start_datetime != puja_end_datetime)')
                ->get()
                ->filter(function ($puja) {
                    // Skip if start and end datetime are equal
                    if ($puja->puja_start_datetime && $puja->puja_end_datetime && $puja->puja_start_datetime == $puja->puja_end_datetime) {
                        return false;
                    }
                    return true;
                })
                ->map(function ($puja) {
                    $puja->packages = $puja->package(); // Assuming relation or method

                    $minPrice = null;
                    if ($puja->packages && count($puja->packages) > 0) {
                        $minPrice = $puja->packages->min('package_price');
                    }
                    if ($minPrice !== null) {
                        $puja->price = round($minPrice);
                        $puja->puja_price = round($minPrice);
                        $puja->starting_price = round($minPrice);
                        $puja->price_string = "₹" . round($minPrice);
                    } else {
                        $puja->price = null;
                        $puja->puja_price = null;
                        $puja->starting_price = null;
                        $puja->price_string = null;
                    }

                    // Convert puja_images paths to full URLs
                    if ($puja->puja_images && is_array($puja->puja_images)) {
                        $puja->puja_images = array_map(function ($image) {
                            return asset($image);
                        }, $puja->puja_images);
                    }

                    // Strip HTML tags and decode HTML entities from description
                    if ($puja->long_description) {
                        $puja->long_description = html_entity_decode(strip_tags($puja->long_description));
                    }

                    return $puja;
                });

            return response()->json([
                'recordList' => $Pujalist,
                'status' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }



    public function getPujaDeatails(Request $request)
    {
        try {

            $data = $request->only('id');
            $validator = Validator::make($data, [
                'id' => 'required'
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $PujaDetails = Puja::where('id', $request->id)->first();
            if ($PujaDetails) {
                $PujaDetails->packages = $PujaDetails->package();
                // Strip HTML tags and decode HTML entities so the mobile app shows clean text
                if ($PujaDetails->long_description) {
                    $PujaDetails->long_description = html_entity_decode(strip_tags($PujaDetails->long_description));
                }
            }


            return response()->json([
                'recordList' => $PujaDetails,
                'status' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }


    #-------------------------------------------------------------------------------------------------------------------------------

    /**
     * Get list of astrologers available for a given puja.
     * Called when the customer clicks "BOOK NOW" on the puja detail screen.
     *
     * Request: POST /api/getAstrologersForPuja
     * Params:  puja_id (required)
     *
     * Response fields per astrologer:
     *   id, name, profileImage, allSkill (comma-separated),
     *   languageKnown (comma-separated), experienceInYears,
     *   puja_duration (in minutes), puja_price, rating, reviews
     */
    public function getAstrologersForPuja(Request $request)
    {
        try {
            $data = $request->only('puja_id');
            $validator = Validator::make($data, [
                'puja_id' => 'required|integer',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            // Fetch the puja to get duration & price
            $puja = Puja::where('id', $request->puja_id)
                ->where('puja_status', 1)
                ->first();

            if (!$puja) {
                return response()->json([
                    'error'   => true,
                    'message' => 'Puja not found or inactive.',
                    'status'  => 404,
                ], 404);
            }

            // Fetch all verified, active astrologers who are mapped to this specific puja
            $astrologersQuery = DB::table('astrologers')
                ->join('astrologer_pujas', 'astrologers.id', '=', 'astrologer_pujas.astrologer_id')
                ->leftJoin('user_reviews', function ($join) {
                    $join->on('astrologers.id', '=', 'user_reviews.astrologerId')
                        ->where(fn($q) => $q->whereNull('user_reviews.isActive')->orWhere('user_reviews.isActive', 1))
                        ->where(fn($q) => $q->whereNull('user_reviews.isDelete')->orWhere('user_reviews.isDelete', 0));
                })
                ->where('astrologer_pujas.puja_id', $request->puja_id)
                ->where('astrologers.isVerified', true)
                ->where('astrologers.isDelete', false);
            \App\Models\AstrologerModel\Astrologer::applyExcludeTestProfiles($astrologersQuery);
            $astrologers = $astrologersQuery->select(
                    'astrologers.id',
                    DB::raw("COALESCE(NULLIF(astrologers.displayName, ''), astrologers.name) as name"),
                    'astrologers.displayName',
                    'astrologers.profileImage',
                    'astrologers.astrologer_type as allSkill',
                    'astrologers.languageKnown',
                    'astrologers.experienceInYears',
                    'astrologer_pujas.price as specific_price',
                    'astrologer_pujas.duration as specific_duration',
                    'astrologer_pujas.duration_unit',
                    DB::raw('COALESCE(AVG(user_reviews.rating), 0) as rating'),
                    DB::raw('COUNT(user_reviews.id) as reviews')
                )
                ->groupBy(
                    'astrologers.id',
                    'astrologers.name',
                    'astrologers.displayName',
                    'astrologers.profileImage',
                    'astrologers.astrologer_type',
                    'astrologers.languageKnown',
                    'astrologers.experienceInYears',
                    'astrologer_pujas.price',
                    'astrologer_pujas.duration',
                    'astrologer_pujas.duration_unit'
                )
                ->orderBy('rating', 'DESC')
                ->get();

            // Enrich each astrologer with readable skill/language names
            $result = $astrologers->map(function ($astro) use ($puja) {
                // Profile image – return full URL
                if (!empty($astro->profileImage) && !str_starts_with($astro->profileImage, 'http')) {
                    $astro->profileImage = asset($astro->profileImage);
                }

                // Resolve skill IDs → names
                $skillIds = array_filter(array_map('intval', explode(',', $astro->allSkill ?? '')));
                if (!empty($skillIds)) {
                    $skillNames = DB::table('astrologer_types')
                        ->whereIn('id', $skillIds)
                        ->pluck('name')
                        ->all();
                    $astro->allSkill = implode(', ', $skillNames);
                } else {
                    $astro->allSkill = '';
                }

                // Resolve language IDs → names
                $langIds = array_filter(array_map('intval', explode(',', $astro->languageKnown ?? '')));
                if (!empty($langIds)) {
                    $langNames = DB::table('languages')
                        ->whereIn('id', $langIds)
                        ->pluck('languageName')
                        ->all();
                    $astro->languageKnown = implode(', ', $langNames);
                } else {
                    $astro->languageKnown = '';
                }

                // Experience label
                $astro->experience_label = $astro->experienceInYears
                    ? $astro->experienceInYears . '+ years'
                    : 'N/A';

                // Specific Duration calculation (convert to minutes for consistency or return as is)
                // Assuming duration_unit could be 'Hours' or 'Minutes'
                $durationInMinutes = $astro->specific_duration ?? 0;
                if (strtolower($astro->duration_unit ?? '') == 'hours' || strtolower($astro->duration_unit ?? '') == 'hour') {
                    $durationInMinutes = $durationInMinutes * 60;
                }

                $price = (float) ($astro->specific_price ?? 0);
                $gst_amount = round($price * 0.18, 2);
                $total_payable = round($price + $gst_amount, 2);

                // Puja-specific and Flutter model compatibility details
                $astro->astrologer_id = $astro->id;
                $astro->price         = $price;
                $astro->duration      = $durationInMinutes;
                $astro->duration_unit = $astro->duration_unit ?: 'Minutes';
                $astro->puja_duration = $durationInMinutes;
                $astro->puja_price    = $price;
                $astro->rating        = round($astro->rating, 1);
                $astro->is_scheduled  = 1;
                $astro->is_slot_booking = 1;
                $astro->has_slots     = 1;
                $astro->service_details = [
                    'puja_id'        => $puja->id,
                    'service_name'   => $puja->puja_title,
                    'price'          => $price,
                    'gst_percentage' => 18,
                    'gst_amount'     => $gst_amount,
                    'offer_discount' => 0,
                    'total_payable'  => $total_payable,
                    'duration'       => $durationInMinutes,
                    'duration_unit'  => $astro->duration_unit ?: 'Minutes',
                ];

                return $astro;
            });

            return response()->json([
                'puja_id'    => $puja->id,
                'puja_title' => $puja->puja_title,
                'recordList' => $result,
                'status'     => 200,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
                'status'  => 500,
            ], 500);
        }
    }

    /**
     * Get Available Time Slots for a Puja + Astrologer on a given date
     * Matches Consultation & Reiki slot availability contract.
     */
    public function getPujaTimeSlots(Request $request)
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
            'puja_id' => 'nullable|integer',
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

        $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
        $result = $slotService->getAvailableSlots(
            (int) $request->astrologer_id,
            $request->date,
            $request->puja_id ? (int) $request->puja_id : null,
            2,
            $request->duration ? (int) $request->duration : null
        );

        return response()->json([
            'status' => 200,
            'message' => $result['message'],
            'duration' => $result['duration'],
            'data' => $result['data'],
            'slots' => $result['slots'],
            'recordList' => $result['slots'],
            'time_slots' => $result['slots'],
        ], 200);
    }

    /**
     * Reserve a Puja time slot for 10 minutes for concurrency protection.
     */
    public function reservePujaSlot(Request $request)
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

        $validator = Validator::make($request->all(), [
            'astrologer_id' => 'required|exists:astrologers,id',
            'booking_date' => 'required|date|after_or_equal:today',
            'booking_time' => 'required',
            'puja_id' => 'nullable|integer',
            'duration' => 'nullable|integer|min:5',
            'user_id' => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 400,
                'message' => $validator->errors()->first()
            ], 400);
        }

        $userId = Auth::guard('api')->id() ?? $request->user_id;
        $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
        $duration = $slotService->resolveDuration(
            (int) $request->astrologer_id,
            $request->puja_id ? (int) $request->puja_id : null,
            2,
            $request->duration ? (int) $request->duration : null
        );

        $reservation = $slotService->reserveSlot(
            (int) $request->astrologer_id,
            $request->booking_date,
            $request->booking_time,
            $duration,
            $userId,
            2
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

    /**
     * Validate Puja slot availability (and reservation token if provided) when date/time is supplied.
     */
    private function validatePujaSlotIfProvided(Request $req, int $userId): ?\Illuminate\Http\JsonResponse
    {
        $astrologerId = $req->astrologer_id ?? $req->astrologerId ?? null;
        if (!$astrologerId) {
            return null;
        }

        $bookingDate = $req->booking_date ?? null;
        $bookingTime = $req->booking_time ?? null;
        if ((!$bookingDate || !$bookingTime) && !empty($req->puja_start_datetime)) {
            try {
                $dt = Carbon::parse($req->puja_start_datetime);
                $bookingDate = $dt->format('Y-m-d');
                $bookingTime = $dt->format('H:i:s');
            } catch (\Exception $e) {
                return response()->json([
                    'status' => 400,
                    'message' => 'Invalid puja date/time format.'
                ], 400);
            }
        }

        if (!$bookingDate || !$bookingTime) {
            return null;
        }

        $pujaId = $req->pujaId ?? $req->puja_id ?? null;
        $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
        $duration = $slotService->resolveDuration(
            (int) $astrologerId,
            $pujaId ? (int) $pujaId : null,
            2,
            $req->duration ? (int) $req->duration : null
        );

        $reservationToken = $req->reservation_token ?? null;
        if ($reservationToken) {
            $validated = $slotService->validateReservationToken(
                $reservationToken,
                (int) $astrologerId,
                $bookingDate,
                $bookingTime,
                $duration,
                $userId,
                2
            );
            if (!$validated) {
                $isAvailable = $slotService->isSlotAvailable((int) $astrologerId, $bookingDate, $bookingTime, $duration, null, $reservationToken);
                if (!$isAvailable) {
                    return response()->json([
                        'status' => 400,
                        'message' => 'Your slot reservation has expired or is invalid. Please select the slot again.'
                    ], 400);
                }
            }
        }

        if (!$slotService->isSlotAvailable((int) $astrologerId, $bookingDate, $bookingTime, $duration, null, $reservationToken)) {
            return response()->json([
                'status' => 400,
                'message' => 'This time slot is no longer available or overlaps with an existing booking.'
            ], 400);
        }

        return null;
    }

    #-------------------------------------------------------------------------------------------------------------------------------


    public function getPujafaq(Request $request)
    {
        try {
            $pujafaq = Pujafaq::all();

            return response()->json([
                'recordList' => $pujafaq,
                'status' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }

    #-------------------------------------------------------------------------------------------------------------------------------------

    public function formatPujaOrderConfirmation($order)
    {
        if (!$order) {
            return null;
        }

        $startDt = !empty($order->puja_start_datetime) ? Carbon::parse($order->puja_start_datetime) : null;
        $bookingDate = $startDt ? $startDt->format('d-m-Y') : date('d-m-Y');
        $bookingTime = $startDt ? $startDt->format('H:i:s') : '10:00:00';
        $duration = (int) ($order->puja_duration ?: 20);

        $order->booking_id = $order->id;
        $order->service = $order->puja_name;
        $order->service_name = $order->puja_name;
        $order->date = $bookingDate;
        $order->booking_date = $bookingDate;
        $order->time = $bookingTime;
        $order->booking_time = $bookingTime;
        $order->duration = $duration . ' Minutes';
        $order->duration_minutes = $duration;
        $order->session_type = 'Puja Ceremony';
        $order->booking_type = 'puja';
        $order->type = 'puja';
        $order->amount_paid = (float) $order->order_total_price;
        $order->total_amount = (float) $order->order_total_price;
        $order->payable_amount = (float) $order->order_total_price;
        $order->payment_method = strtoupper($order->payment_type ?? 'ONLINE');
        $order->payment_status = 'PAID';
        // Real booking state (PENDING until the Astrologer accepts); was always 'CONFIRMED' before.
        $order->booking_status = strtoupper(\App\Support\PujaOrderPresenter::bookingStatus($order));
        $order->order_id = (int) $order->id;
        $order->confirmation_title = 'Puja Ceremony Booked! 🎉';
        $order->confirmation_subtitle = 'Booking ID: #' . $order->id;
        $order->confirmation_caption = 'A notification has been sent to the pandit.';

        return $order;
    }

    public function placedPujaOrder(Request $req)
    {

        try {

            $user = Auth::guard('api')->user();
            if (!$user) {
                if (function_exists('resolveUserAndToken')) {
                    $authResult = resolveUserAndToken($req);
                    $user = $authResult['user'] ?? null;
                }
            }
            
            // Never trust a user_id sent by the client: it would open another customer's wallet.
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'message' => 'Please login again to continue.', 'status' => 401], 401);
            }
            $id = $user->id;


            $data = $req->only(
                'pujaId',
                'orderAddressId',
                'packageId'

            );

            $validator = Validator::make($data, [
                'pujaId' => 'required',
                // 'packageId'=>'required',
                'orderAddressId' => 'nullable',

            ]);



            if ($validator->fails()) {
                DB::rollback();
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            if ($slotError = $this->validatePujaSlotIfProvided($req, (int) $id)) {
                return $slotError;
            }

            // $user_country=User::where('id',$id)->where('country','India')->first();  // commented
            $user_country = User::where('id', $id)->where('countryCode', '+91')->first(); // added
            $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();


            // $Gstpersantage = DB::table('systemflag')
            // ->where('name', 'Gst')
            // ->select('value')
            // ->first();

            if ($req->packageId) {
                $Pujapackage = Pujapackage::findOrFail($req->packageId);
                $payableAmount = $Pujapackage->package_price;
                $payableAmount = $user_country ? $payableAmount : convertusdtoinr($payableAmount);
                if (!PujaPriceService::packageBelongsToPuja((int) $req->pujaId, (int) $req->packageId)) {
                    return response()->json(['status' => 400, 'message' => 'This package is not available for this puja.'], 400);
                }
            } else {
                $price = PujaPriceService::price((int) $req->pujaId, PujaPriceService::astrologerId($req), (int) $id);
                if (!$price['ok']) {
                    return response()->json(['status' => 400, 'message' => $price['message']], 400);
                }
                $payableAmount = $price['original_amount'];
            }

            $payableAmount = (float) str_replace(',', '', (string) $payableAmount);
            $promoResult = null;
            if (\App\Services\PromoCodeService::isEnabled() && ($req->filled('promo_code') || $req->filled('promo_usage_id'))) {
                $promoSvc = app(\App\Services\PromoCodeService::class);
                if ($req->filled('promo_usage_id')) {
                    $res = $promoSvc->validateReservedUsage(
                        (int) $req->promo_usage_id,
                        (int) $id,
                        'puja',
                        (float) $payableAmount
                    );
                    if (!$res['ok']) {
                        return response()->json(['status' => 400, 'message' => $res['message']], 400);
                    }
                    $payableAmount = (float) $res['final_amount'];
                    $promoResult = [
                        'usage' => $res['usage'],
                        'promo' => $res['promo'],
                        'code' => $res['promo']->code,
                        'original_amount' => $res['original_amount'],
                        'discount_amount' => $res['discount_amount'],
                        'final_amount' => $res['final_amount'],
                    ];
                } else {
                    $res = $promoSvc->reserve((string) $req->promo_code, 'puja', (int) $id, [
                        'puja_id' => $req->pujaId,
                        'package_id' => $req->packageId,
                        'astrologer_id' => PujaPriceService::astrologerId($req),
                        'amount' => (float) $payableAmount,
                    ]);
                    if (!$res['ok']) {
                        return response()->json(['status' => 400, 'message' => $res['message']], 400);
                    }
                    $payableAmount = (float) $res['final_amount'];
                    $promoResult = $res;
                }
            }

            //    $gstPercent=number_format($Pujapackage->package_price * ($Gstpersantage->value / 100), 2);
            $totalPayable = number_format($payableAmount, 2);



            $req['payableAmount'] = str_replace(',', '', $payableAmount);
            $req['totalPayable'] = str_replace(',', '', $totalPayable);
            $totalwalletchekpayable = str_replace(',', '', $totalPayable);


            // commented by bhushan borse on 03 june 2025
            /*
            if($user_country){
                $req['payableAmount']=convertinrtousd($req['payableAmount']);
                $req['totalPayable']=convertinrtousd($req['totalPayable']);
            }
            */

            // $req['gstPercent'] =  $gstPercent;

            $walletResult = DB::transaction(function () use ($id, $req, $payableAmount, $totalPayable, $totalwalletchekpayable, $inr_usd_conv_rate, $promoResult) {
                $wallet = DB::table('user_wallets')
                    ->where('userId', '=', $id)
                    ->lockForUpdate()
                    ->first();

                if (!$wallet || (float) $wallet->amount < (float) $totalwalletchekpayable) {
                    return ['fallback_online' => true];
                }

                $order = PlacePujaOrder(['payment_type' => 'wallet', 'payableAmount' => $payableAmount, 'totalPayable' => $totalPayable, ...$req->all()], $id);
                if (!$order) {
                    throw new \RuntimeException('Order Failed!');
                }

                $debitRes = \App\Services\WalletBalanceService::debitCashbackFirst(
                    (int) $id,
                    (float) $req['totalPayable'],
                    'puja',
                    (int) $order->id,
                    'Puja booking #' . $order->id,
                    'puja_debit:' . $order->id
                );
                if (empty($debitRes['ok'])) {
                    throw new \RuntimeException('Insufficient wallet balance.');
                }

                $orderRequest = array(
                    'userId' => $id,
                    'orderType' => 'puja',
                    'puja_id' => $req->pujaId,
                    'package_id' => $req->packageId,
                    'orderAddressId' => $req->orderAddressId,
                    'payableAmount' => $req['payableAmount'],
                    'totalPayable' => $req['totalPayable'],
                    'orderStatus' => 'Complete',
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                if ($promoResult && !empty($promoResult['usage']) && \Illuminate\Support\Facades\Schema::hasColumn('order_request', 'promo_code_id')) {
                    $orderRequest['promo_code_id'] = $promoResult['promo']->id ?? null;
                    $orderRequest['promo_code'] = $promoResult['code'] ?? null;
                    $orderRequest['original_amount'] = $promoResult['original_amount'] ?? $req['payableAmount'];
                    $orderRequest['discount_amount'] = $promoResult['discount_amount'] ?? 0;
                }
                DB::Table('order_request')->insert($orderRequest);
                $Orderid = DB::getPdo()->lastInsertId();

                $transactionData = [
                    'userId' => $id,
                    'orderId' => $Orderid,
                    'amount' => $req['totalPayable'],
                    'isCredit' => false,
                    'transactionType' => 'pujaOrder',
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                ];
                DB::table('wallettransaction')->insert($transactionData);

                if ($promoResult && !empty($promoResult['usage'])) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('puja_orders', 'promo_code_id')) {
                        DB::table('puja_orders')->where('id', $order->id)->update([
                            'promo_code_id' => $promoResult['promo']->id ?? null,
                            'promo_code' => $promoResult['code'] ?? null,
                            'original_amount' => $promoResult['original_amount'] ?? $req['payableAmount'],
                            'discount_amount' => $promoResult['discount_amount'] ?? 0,
                        ]);
                    }

                    $confirmed = app(\App\Services\PromoCodeService::class)->confirmUsage((int) $promoResult['usage']->id, [
                        'booking_id' => (int) $order->id,
                        'order_id' => (int) $Orderid,
                        'payment_reference' => 'wallet_puja_' . $order->id,
                    ]);
                    if (!$confirmed) {
                        throw new \RuntimeException('Failed to confirm promo code usage.');
                    }
                }

                return ['fallback_online' => false, 'order' => $order, 'order_request_id' => (int) $Orderid];
            });

            if (empty($walletResult['fallback_online']) && !empty($walletResult['order'])) {
                $order = $walletResult['order'];
                $formattedOrder = $this->formatPujaOrderConfirmation($order);

                return response()->json([
                    'message' => 'Puja Ceremony Booked Successfully!',
                    'recordList' => $formattedOrder,
                    'data' => $formattedOrder,
                    'order' => $formattedOrder,
                    'booking' => $formattedOrder,
                    'status' => 200,
                ], 200);
            }

            // Create a new payment record
            $paymentOrderInfo = ['payment_type' => 'online', ...$req->all()];
            if ($promoResult && !empty($promoResult['usage'])) {
                $paymentOrderInfo['promo_usage_id'] = (int) $promoResult['usage']->id;
                $paymentOrderInfo['promo_code_id'] = $promoResult['promo']->id ?? null;
                $paymentOrderInfo['promo_code'] = $promoResult['code'] ?? null;
                $paymentOrderInfo['original_amount'] = $promoResult['original_amount'] ?? $req['payableAmount'];
                $paymentOrderInfo['discount_amount'] = $promoResult['discount_amount'] ?? 0;
            }
            $payment = Payment::create([
                // 'amount' => $user_country ? ($req['totalPayable'] * $inr_usd_conv_rate->value) : $req['totalPayable'],
                'amount' => $req['totalPayable'],
                'cashback_amount' => 0,
                'userId' => $id,
                'paymentStatus' => 'pending',
                'payment_for' => 'puja',
                'payment_order_info' => $paymentOrderInfo,
                'createdBy' => $id,
                'modifiedBy' => $id,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            $lastPayment = Payment::where('userId', $id)->latest()->first();

            $HttpSession = new HttpSession();

            $HttpSession->set('pujaOrderRequest', ['payment_type' => 'online', ...$req->all()]);


            return response()->json([
                'message' => 'Pay Online.',
                'redirect' => url('/') . "/payment?payid={$lastPayment->id}",
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            if (!empty($promoResult['usage'])) {
                app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
            }
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function verifyPujaPayment(Request $req)
    {
        \Illuminate\Support\Facades\Log::info('verifyPujaPayment hit: ' . json_encode($req->all()));
        try {
            $user = Auth::guard('api')->user();
            if (!$user) {
                // Try resolving with custom helper just in case
                if (function_exists('resolveUserAndToken')) {
                    $authResult = resolveUserAndToken($req);
                    $user = $authResult['user'] ?? null;
                }
            }
            
            // Never trust a user_id sent by the client: it would open another customer's wallet.
            if (!$user) {
                \Illuminate\Support\Facades\Log::warning('verifyPujaPayment Unauthorized');
                return response()->json(['error' => 'Unauthorized', 'message' => 'Please login again to continue.', 'status' => 401], 401);
            }
            $id = $user->id;

            $data = $req->only(
                'pujaId',
                'orderAddressId',
                'packageId',
                'payment_id'
            );

            $validator = Validator::make($data, [
                'pujaId' => 'required',
                'orderAddressId' => 'nullable',
                // Make payment_id optional if they are sending razorpay details instead
                'payment_id' => 'nullable',
            ]);

            if ($validator->fails()) {
                $response = response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
                \Illuminate\Support\Facades\Log::info('verifyPujaPayment response: ' . $response->getContent());
                return $response;
            }

            $user_country = User::where('id', $id)->where('countryCode', '+91')->first();
            $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();

            if ($req->packageId) {
                $Pujapackage = Pujapackage::findOrFail($req->packageId);
                $payableAmount = $Pujapackage->package_price;
                $payableAmount = $user_country ? $payableAmount : convertusdtoinr($payableAmount);
                if (!PujaPriceService::packageBelongsToPuja((int) $req->pujaId, (int) $req->packageId)) {
                    return response()->json(['status' => 400, 'message' => 'This package is not available for this puja.'], 400);
                }
            } else {
                // The amount sent by the app is never charged or trusted, only the server's own price.
                $price = PujaPriceService::price((int) $req->pujaId, PujaPriceService::astrologerId($req), (int) $id);
                if (!$price['ok']) {
                    return response()->json(['status' => 400, 'message' => $price['message']], 400);
                }
                $payableAmount = $price['original_amount'];
            }

            $payableAmount = (float)$payableAmount;
            $promoResult = null;
            if (\App\Services\PromoCodeService::isEnabled() && ($req->filled('promo_code') || $req->filled('promo_usage_id'))) {
                $promoSvc = app(\App\Services\PromoCodeService::class);
                if ($req->filled('promo_usage_id')) {
                    $expectedPaymentRef = $req->filled('razorpay_order_id') ? (string) $req->razorpay_order_id : null;
                    $res = $promoSvc->validateReservedUsage(
                        (int) $req->promo_usage_id,
                        (int) $id,
                        'puja',
                        (float) $payableAmount,
                        $expectedPaymentRef
                    );
                    if (!$res['ok']) {
                        return response()->json(['status' => 400, 'message' => $res['message']], 400);
                    }
                    $payableAmount = (float) $res['final_amount'];
                    $promoResult = [
                        'usage' => $res['usage'],
                        'promo' => $res['promo'],
                        'code' => $res['promo']->code,
                        'original_amount' => $res['original_amount'],
                        'discount_amount' => $res['discount_amount'],
                    ];
                } else {
                    $res = $promoSvc->reserve((string) $req->promo_code, 'puja', (int) $id, [
                        'puja_id' => $req->pujaId,
                        'package_id' => $req->packageId,
                        'astrologer_id' => PujaPriceService::astrologerId($req),
                    ]);
                    if (!$res['ok']) {
                        return response()->json(['status' => 400, 'message' => $res['message']], 400);
                    }
                    $payableAmount = (float) $res['final_amount'];
                    $promoResult = $res;
                }
            }
            $totalPayable = number_format($payableAmount, 2, '.', '');

            $req['payableAmount'] = $payableAmount;
            $req['totalPayable'] = $totalPayable;

            $rawPaymentType = strtolower(trim((string) ($req->payment_type ?? $req->payment_method ?? '')));
            $isWalletPayment = $rawPaymentType === 'wallet'
                || filter_var($req->is_wallet ?? false, FILTER_VALIDATE_BOOLEAN)
                || filter_var($req->use_wallet ?? false, FILTER_VALIDATE_BOOLEAN)
                || strtolower(trim((string) ($req->razorpay_payment_id ?? ''))) === 'wallet'
                || strtolower(trim((string) ($req->razorpay_signature ?? ''))) === 'wallet';

            // Verify Razorpay Signature if provided for online gateway payments
            if (!$isWalletPayment && $req->filled('razorpay_payment_id') && $req->filled('razorpay_order_id') && $req->filled('razorpay_signature')) {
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
                        'razorpay_order_id' => $req->razorpay_order_id,
                        'razorpay_payment_id' => $req->razorpay_payment_id,
                        'razorpay_signature' => $req->razorpay_signature,
                    ];
                    
                    try {
                        $api->utility->verifyPaymentSignature($attributes);
                        // If verified successfully, override the legacy payment_id with razorpay_payment_id
                        $req->merge(['payment_id' => $req->razorpay_payment_id]);
                    } catch (\Exception $e) {
                        if (!empty($promoResult['usage'])) {
                            app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                        }
                        $response = response()->json([
                            'status' => 400,
                            'message' => 'Invalid payment signature.'
                        ]);
                        \Illuminate\Support\Facades\Log::info('verifyPujaPayment response: ' . $response->getContent());
                        return $response;
                    }
                }
            }

            // Create order directly
            if ($slotError = $this->validatePujaSlotIfProvided($req, (int) $id)) {
                if (!empty($promoResult['usage'])) {
                    app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                }
                \Illuminate\Support\Facades\Log::info('verifyPujaPayment slot validation failed: ' . $slotError->getContent());
                return $slotError;
            }

            if ($isWalletPayment) {
                $walletResult = DB::transaction(function () use ($id, $req, $payableAmount, $totalPayable, $inr_usd_conv_rate) {
                    $wallet = DB::table('user_wallets')->where('userId', '=', $id)->lockForUpdate()->first();
                    if (!$wallet || (float) $wallet->amount < (float) $totalPayable) {
                        return ['error' => 'Insufficient wallet balance. Please recharge your wallet.'];
                    }

                    DB::table('user_wallets')->where('id', $wallet->id)->update([
                        'amount' => round((float) $wallet->amount - (float) $totalPayable, 2),
                    ]);

                    $walletPayId = ($req->payment_id && strtolower((string) $req->payment_id) !== 'wallet')
                        ? $req->payment_id
                        : ('wallet_' . time());

                    $order = PlacePujaOrder([
                        ...$req->all(),
                        'payment_type' => 'wallet',
                        'payment_id' => $walletPayId,
                        'payableAmount' => $payableAmount,
                        'totalPayable' => $totalPayable,
                    ], $id);

                    if (!$order) {
                        throw new \RuntimeException('Order Failed!');
                    }

                    DB::table('order_request')->insert([
                        'userId' => $id,
                        'orderType' => 'puja',
                        'puja_id' => $req->pujaId,
                        'package_id' => $req->packageId,
                        'orderAddressId' => $req->orderAddressId,
                        'payableAmount' => $req['payableAmount'],
                        'totalPayable' => $req['totalPayable'],
                        'orderStatus' => 'Complete',
                        'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);
                    $Orderid = DB::getPdo()->lastInsertId();

                    DB::table('wallettransaction')->insert([
                        'userId' => $id,
                        'orderId' => $Orderid,
                        'amount' => $req['totalPayable'],
                        'isCredit' => false,
                        'transactionType' => 'pujaOrder',
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                        'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                    ]);

                    return ['order' => $order];
                });

                if (!empty($walletResult['error'])) {
                    if (!empty($promoResult['usage'])) {
                        app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                    }
                    return response()->json([
                        'status' => 400,
                        'message' => $walletResult['error'],
                    ], 400);
                }

                if (!empty($promoResult['usage'])) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('puja_orders', 'promo_code_id')) {
                        DB::table('puja_orders')->where('id', $walletResult['order']->id)->update([
                            'promo_code_id' => $promoResult['promo']?->id,
                            'promo_code' => $promoResult['code'] ?? null,
                            'original_amount' => $promoResult['original_amount'] ?? $payableAmount,
                            'discount_amount' => $promoResult['discount_amount'] ?? 0,
                        ]);
                    }
                    app(\App\Services\PromoCodeService::class)->confirmUsage((int) $promoResult['usage']->id, [
                        'booking_id' => $walletResult['order']->id,
                        'payment_reference' => $walletResult['order']->payment_id ?? null,
                    ]);
                }

                $formattedOrder = $this->formatPujaOrderConfirmation($walletResult['order']);

                $response = response()->json([
                    'message' => 'Puja Ceremony Booked Successfully!',
                    'recordList' => $formattedOrder,
                    'data' => $formattedOrder,
                    'order' => $formattedOrder,
                    'booking' => $formattedOrder,
                    'status' => 200,
                ], 200);
                \Illuminate\Support\Facades\Log::info('verifyPujaPayment wallet response: ' . $response->getContent());
                return $response;
            }

            $resolvedOnlinePaymentId = $req->razorpay_payment_id ?? $req->payment_id ?? null;
            if (!$isWalletPayment) {
                if (empty($resolvedOnlinePaymentId) && $payableAmount > 0) {
                    if (!empty($promoResult['usage'])) {
                        app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                    }
                    return response()->json([
                        'status' => 400,
                        'message' => 'Payment ID is required for online payments.',
                    ], 400);
                }

                if (!empty($resolvedOnlinePaymentId)) {
                    $existingPujaOrder = PujaOrder::where('payment_id', $resolvedOnlinePaymentId)->first();
                    if ($existingPujaOrder) {
                        if (!empty($promoResult['usage']) && (int) $promoResult['usage']->booking_id !== (int) $existingPujaOrder->id) {
                            app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                        }
                        return response()->json([
                            'status' => 400,
                            'message' => 'Duplicate payment: this payment ID has already been processed.',
                        ], 400);
                    }
                }
            }

            $onlineLockKey = (!$isWalletPayment && !empty($resolvedOnlinePaymentId))
                ? OnlinePaymentService::lockKey((string) $resolvedOnlinePaymentId)
                : null;
            $onlineLockAcquired = false;
            if ($onlineLockKey) {
                try {
                    $lockRes = DB::select('SELECT GET_LOCK(?, 5) as acquired', [$onlineLockKey]);
                    $onlineLockAcquired = !empty($lockRes) && (int) ($lockRes[0]->acquired ?? 0) === 1;
                    if (!$onlineLockAcquired) {
                        return response()->json([
                            'status' => 409,
                            'message' => 'Payment verification is already in progress. Please retry shortly.',
                        ], 409);
                    }
                } catch (\Throwable $e) {
                    if (DB::connection()->getDriverName() !== 'sqlite') {
                        return response()->json([
                            'status' => 409,
                            'message' => 'Unable to acquire payment lock. Please retry shortly.',
                        ], 409);
                    }
                    $onlineLockAcquired = false;
                }
            }

            $paidAmount = 0.0;
            try {
                if (!$isWalletPayment && !empty($resolvedOnlinePaymentId)) {
                    $existingPujaOrder = PujaOrder::where('payment_id', $resolvedOnlinePaymentId)->first();
                    if ($existingPujaOrder) {
                        if (!empty($promoResult['usage']) && (int) $promoResult['usage']->booking_id !== (int) $existingPujaOrder->id) {
                            app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                        }
                        return response()->json([
                            'status' => 400,
                            'message' => 'Duplicate payment: this payment ID has already been processed.',
                        ], 400);
                    }
                }

                $fromWallet = 0.0;
                if ($payableAmount > 0) {
                    $paymentCheck = OnlinePaymentService::verify('puja', (string) $resolvedOnlinePaymentId);
                    if (!$paymentCheck['ok']) {
                        if (!empty($promoResult['usage'])) {
                            app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                        }
                        return response()->json(['status' => 400, 'message' => $paymentCheck['message']], 400);
                    }
                    $paidAmount = $paymentCheck['paid'];

                    // Customers abroad pay the package's rupee price, exactly as the app shows it.
                    if (!empty($Pujapackage) && !$user_country) {
                        $payableAmount = min($payableAmount, (float) $Pujapackage->getRawOriginal('package_price'));
                        $totalPayable = number_format($payableAmount, 2, '.', '');
                        $req['payableAmount'] = $payableAmount;
                        $req['totalPayable'] = $totalPayable;
                    }

                    // For packages the app charges online only what the wallet does not cover:
                    // the rest is taken from the wallet. Up to Rs 1 is rounding.
                    $missing = round($payableAmount - $paidAmount, 2);
                    if ($missing > 1) {
                        $walletAmount = (float) DB::table('user_wallets')->where('userId', $id)->value('amount');
                        if (!$req->packageId || $walletAmount < $missing) {
                            \Illuminate\Support\Facades\Log::warning('Puja payment refused', ['payment_id' => $resolvedOnlinePaymentId, 'reason' => 'underpaid', 'paid' => $paidAmount, 'price' => $payableAmount]);
                            if (!empty($promoResult['usage'])) {
                                app(\App\Services\PromoCodeService::class)->releaseUsage((int) $promoResult['usage']->id);
                            }
                            return response()->json([
                                'status' => 400,
                                'message' => "The paid amount is less than the puja price. If money was deducted, please contact support with payment ID {$resolvedOnlinePaymentId}.",
                            ], 400);
                        }
                        $fromWallet = $missing;
                    }
                }

                $order = DB::transaction(function () use ($req, $id, $resolvedOnlinePaymentId, $payableAmount, $totalPayable, $fromWallet, $paidAmount) {
                    $order = PlacePujaOrder(['payment_type' => 'online', ...$req->all(), 'payment_id' => $resolvedOnlinePaymentId, 'payableAmount' => $payableAmount, 'totalPayable' => $totalPayable], $id);
                    if ($order && $fromWallet > 0) {
                        $debit = \App\Services\WalletBalanceService::debitCashbackFirst((int) $id, $fromWallet, 'puja', (int) $order->id, 'Puja booking #' . $order->id, 'puja_debit:' . $order->id);
                        if (empty($debit['ok'])) {
                            throw new \RuntimeException('Insufficient wallet balance.');
                        }
                    }
                    if ($order && $paidAmount > 0) {
                        OnlinePaymentService::record('puja', (int) $id, (string) $resolvedOnlinePaymentId, $paidAmount, (int) $order->id);
                    }

                    return $order;
                });
            } finally {
                if ($onlineLockKey && $onlineLockAcquired) {
                    try {
                        DB::select('SELECT RELEASE_LOCK(?)', [$onlineLockKey]);
                    } catch (\Throwable $e) {}
                }
            }

            if ($order) {
                if (!empty($promoResult['usage'])) {
                    if (\Illuminate\Support\Facades\Schema::hasColumn('puja_orders', 'promo_code_id')) {
                        DB::table('puja_orders')->where('id', $order->id)->update([
                            'promo_code_id' => $promoResult['promo']?->id,
                            'promo_code' => $promoResult['code'] ?? null,
                            'original_amount' => $promoResult['original_amount'] ?? $payableAmount,
                            'discount_amount' => $promoResult['discount_amount'] ?? 0,
                        ]);
                    }
                    app(\App\Services\PromoCodeService::class)->confirmUsage((int) $promoResult['usage']->id, [
                        'booking_id' => $order->id,
                        'payment_reference' => $req->razorpay_order_id ?? $req->payment_id ?? null,
                    ]);
                }
                // Record transaction
                $orderRequest = array(
                    'userId' => $id,
                    'orderType' => 'puja',
                    'puja_id' => $req->pujaId,
                    'package_id' => $req->packageId,
                    'orderAddressId' => $req->orderAddressId,
                    'payableAmount' => $req['payableAmount'],
                    'totalPayable' => $req['totalPayable'],
                    'orderStatus' => 'Complete',
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                DB::Table('order_request')->insert($orderRequest);
                $Orderid = DB::getPdo()->lastInsertId();

                $transactionData = [
                    'userId' => $id,
                    'orderId' => $Orderid,
                    'amount' => $req['totalPayable'],
                    'isCredit' => false,
                    'transactionType' => 'pujaOrder_online',
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                ];
                DB::table('wallettransaction')->insert($transactionData);

                $formattedOrder = $this->formatPujaOrderConfirmation($order);

                $response = response()->json([
                    'message' => 'Puja Ceremony Booked Successfully!',
                    'recordList' => $formattedOrder,
                    'data' => $formattedOrder,
                    'order' => $formattedOrder,
                    'booking' => $formattedOrder,
                    'status' => 200,
                ], 200);
                \Illuminate\Support\Facades\Log::info('verifyPujaPayment response: ' . $response->getContent());
                return $response;
            }

            $response = response()->json([
                'error' => false,
                'message' => 'Order Failed!',
                'status' => 500,
            ], 500);
            \Illuminate\Support\Facades\Log::info('verifyPujaPayment response: ' . $response->getContent());
            return $response;

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('verifyPujaPayment Error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #-----------------------------------------------------------------------------------------------------------------------------------
    public function getProfileboost(Request $request)
    {
        try {
            $auth = resolveUserAndToken($request);
            $user = $auth['user'];
            $token = $auth['token'];
            if (!$token) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $profileboostListing = ProfileBoost::first();

            $monthlyBoostCount = ProfileBoosted::where('astrologer_id', $request->astrologer_id)
                ->whereYear('boosted_datetime', Carbon::now()->year)
                ->whereMonth('boosted_datetime', Carbon::now()->month)
                ->count();

            $profileboostListing->remaining_boost = $profileboostListing->profile_boost - $monthlyBoostCount;

            return response()->json([
                'recordList' => $profileboostListing,
                'status' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }
    #-----------------------------------------------------------------------------------------------------------------------------------
    public function boostProfile(Request $request)
    {
        try {
            $auth = resolveUserAndToken($request);
            $user = $auth['user'];
            $token = $auth['token'];
            if (!$token) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = $request->only(
                'astrologer_id'
            );

            $validator = Validator::make($data, [
                'astrologer_id' => 'required'
            ]);

            if ($validator->fails()) {
                DB::rollback();
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            if ($slotError = $this->validatePujaSlotIfProvided($req, (int) $id)) {
                return $slotError;
            }

            $astrologerId = $request->astrologer_id;
            $lastBoostedProfile = ProfileBoosted::where('astrologer_id', $astrologerId)->latest()->first();
            if ($lastBoostedProfile) {
                $lastBoostedTime = Carbon::parse($lastBoostedProfile->boosted_datetime);
                if ($lastBoostedTime->diffInHours(Carbon::now()) < 24) {
                    return response()->json([
                        'error' => 'You can only boost your profile once after 24 hours.',
                        'status' => 400,
                    ], 400);
                }
            }


            $profileBoost = ProfileBoost::first();


            if (!$profileBoost) {
                return response()->json(['message' => 'Profile boost not found.'], 404);
            }
            $currentMonth = Carbon::now()->format('Y-m');
            $monthlyBoostCount = ProfileBoosted::where('astrologer_id', $astrologerId)
                ->whereYear('boosted_datetime', Carbon::now()->year)
                ->whereMonth('boosted_datetime', Carbon::now()->month)
                ->count();

            $monthlyBoostLimit = $profileBoost->profile_boost;



            if ($monthlyBoostCount >= $monthlyBoostLimit) {
                return response()->json([
                    'error' => 'You have exceeded your monthly boost limit.',
                    'status' => 400,
                ], 400);
            }


            // Create a new ProfileBoosted record
            $profileBoosted = ProfileBoosted::create([
                'astrologer_id' => $astrologerId,
                'chat_commission' => $profileBoost->chat_commission,
                'call_commission' => $profileBoost->call_commission,
                'video_call_commission' => $profileBoost->video_call_commission,
                'boosted_datetime' => Carbon::now(),
            ]);

            return response()->json([
                'massage' => 'Your Profile Boosted Successfully !',
                'status' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }
    #-----------------------------------------------------------------------------------------------------------------------------------------------------
    public function Profileboosthistory(Request $request)
    {
        try {
             $auth = resolveUserAndToken($request);
            $user = $auth['user'];
            $token = $auth['token'];
            if(!$token){
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            
            }
            $data = $request->only(
                'astrologer_id'
            );

            $validator = Validator::make($data, [
                'astrologer_id' => 'required'
            ]);

            if ($validator->fails()) {
                DB::rollback();
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            if ($slotError = $this->validatePujaSlotIfProvided($req, (int) $id)) {
                return $slotError;
            }

            $profileboostListing = ProfileBoosted::where('astrologer_id', $request->astrologer_id)->latest()
                ->get();

            return response()->json([
                'recordList' => $profileboostListing,
                'status' => 200
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }

    // Get Puja Refund
    /**
     * Amount the customer was charged, in the customer's wallet currency.
     * Mirrors PujaOrder::getOrderTotalPriceAttribute(), but evaluated for the order OWNER
     * instead of whoever is calling, so admin and customer refunds credit the same value.
     */
    private function pujaRefundableAmount(PujaOrder $order): float
    {
        $raw = $order->getAttributes();
        $rawPrice = $raw['order_total_price'] ?? ($raw['order_price'] ?? 0);

        $ownerCountryCode = DB::table('users')->where('id', $order->user_id)->value('countryCode') ?? '+91';
        $international = strtolower((string) $ownerCountryCode) !== '+91';

        if ($international) {
            $usd = convertinrtousd($rawPrice, ($raw['inr_usd_conversion_rate'] ?? null) ?: 1);
            return (float) (systemflag('walletType') == 'Coin' ? convertusdtocoin($usd) : $usd);
        }

        return (float) (systemflag('walletType') == 'Coin' ? convertinrtocoin($rawPrice) : $rawPrice);
    }

    public function getPujaRefund(Request $request)
    {
        try {
            $data = $request->only('id', 'refund_amount', 'reason');
            $validator = Validator::make($data, [
                'id' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            // ── Authorisation: order owner (customer) or verified admin (user_roles.roleId = 1) ──
            $authUser = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
            if (!$authUser || empty($authUser->id)) {
                return response()->json(['error' => 'Unauthenticated', 'status' => 401], 401);
            }
            $isAdmin = \App\Http\Middleware\EnsureApiAdmin::isAdmin($authUser->id);

            $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();

            // Row locks on the order and wallet make concurrent/duplicate refund requests safe.
            $result = DB::transaction(function () use ($request, $authUser, $isAdmin, $inr_usd_conv_rate) {
                $order = PujaOrder::whereKey($request->id)->lockForUpdate()->first();
                if (!$order) {
                    return [['error' => 'Puja order not found.', 'status' => 404], 404, null, null];
                }

                if (!$isAdmin && (int) $order->user_id !== (int) $authUser->id) {
                    \Illuminate\Support\Facades\Log::warning('Puja refund refused: caller does not own order', ['userId' => $authUser->id, 'orderId' => $order->id]);
                    return [['error' => 'You are not allowed to refund this puja order.', 'status' => 403], 403, null, null];
                }

                $raw = $order->getAttributes();
                if (!empty($raw['puja_refund_status']) || (float) ($raw['refund_amount'] ?? 0) > 0
                    || ($raw['refund_status'] ?? null) === 'Refunded' || ($raw['status'] ?? null) === 'cancelled') {
                    return [['error' => 'Puja order has already been refunded.', 'status' => 400], 400, null, null];
                }

                if (($raw['payment_status'] ?? null) !== 'Paid') {
                    return [['error' => 'Puja order is not paid and cannot be refunded.', 'status' => 400], 400, null, null];
                }

                if (($raw['status'] ?? null) === 'completed' || ($raw['puja_order_status'] ?? null) === 'completed') {
                    return [['error' => 'Completed puja orders cannot be refunded.', 'status' => 400], 400, null, null];
                }

                // Customers may only refund what the website offers: an "Incomplete Puja".
                if (!$isAdmin && $order->Pujabroadcast($order->user_id, false) !== 'Incomplete Puja') {
                    return [['error' => 'This puja order is not eligible for a refund.', 'status' => 400], 400, null, null];
                }

                // Amount is always derived from the order (owner's wallet currency); client input is never trusted.
                $eligibleAmount = round($this->pujaRefundableAmount($order), 2);
                if ($eligibleAmount <= 0) {
                    return [['error' => 'No refundable amount for this puja order.', 'status' => 400], 400, null, null];
                }

                $refundAmount = $eligibleAmount;
                if ($isAdmin && $request->filled('refund_amount')) {
                    $requested = (float) $request->refund_amount;
                    if ($requested <= 0 || round($requested, 2) > $eligibleAmount) {
                        return [['error' => 'Refund amount must be greater than 0 and not exceed ' . $eligibleAmount . '.', 'status' => 400], 400, null, null];
                    }
                    $refundAmount = round($requested, 2);
                }

                $wallet = DB::table('user_wallets')->where('userId', '=', $order->user_id)->lockForUpdate()->first();
                if (!$wallet) {
                    return [['error' => 'User wallet not found.', 'status' => 404], 404, null, null];
                }

                DB::table('user_wallets')->where('id', $wallet->id)->update([
                    'amount' => $wallet->amount + $refundAmount,
                ]);

                DB::table('wallettransaction')->insert([
                    'userId' => $order->user_id,
                    'amount' => $refundAmount,
                    'isCredit' => true,
                    'transactionType' => 'pujaRefund',
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate ? $inr_usd_conv_rate->value : 1,
                ]);

                $order->puja_refund_status = true;
                $order->refund_amount = $refundAmount;
                $order->refund_method = 'wallet';
                $order->status = 'cancelled';
                $order->puja_order_status = 'cancelled';
                if ($request->filled('reason')) {
                    $order->cancellation_reason = $request->reason;
                }
                $order->save();

                $order->logHistory('refunded', $isAdmin ? 'admin' : 'customer', $authUser->id, 'Refund of ' . $refundAmount . ' credited to wallet. Reason: ' . ($request->reason ?? ($isAdmin ? 'Admin refund' : 'Customer refund')), 'cancelled');

                return [null, 200, $order, $refundAmount];
            });

            [$errorBody, $httpStatus, $order, $refundAmount] = $result;
            if ($errorBody !== null) {
                return response()->json($errorBody, $httpStatus);
            }

            // Send notification to customer
            try {
                $notifTitle = 'Puja Refund Processed';
                $notifBody = 'A refund of ₹' . number_format($refundAmount, 2) . ' for ' . $order->puja_name . ' has been credited to your wallet.';
                DB::table('user_notifications')->insert([
                    'userId' => $order->user_id,
                    'title' => $notifTitle,
                    'description' => $notifBody,
                    'notificationId' => null,
                    'createdBy' => $order->user_id,
                    'modifiedBy' => $order->user_id,
                    'notification_type' => 0,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);
            } catch (\Exception $ex) {}

            return response()->json([
                'message' => 'Puja amount refunded successfully.',
                'refund_amount' => $refundAmount,
                'status' => 200
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500
            ], 500);
        }
    }

    /**
     * Customer cancels their Puja booking
     */
    public function cancelPujaBooking(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required',
                'reason' => 'required|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $userId = Auth::id() ?? $request->userId;
            $order = PujaOrder::where('id', $request->order_id)
                ->where('user_id', $userId)
                ->first();

            if (!$order) {
                return response()->json(['error' => 'Puja booking not found.', 'status' => 404], 404);
            }

            if (in_array($order->status, ['completed', 'cancelled'])) {
                return response()->json(['error' => 'Cannot cancel an order that is already ' . $order->status . '.', 'status' => 400], 400);
            }

            // Cancellation Policy calculation
            $startTime = Carbon::parse($order->puja_start_datetime);
            $now = Carbon::now();
            $totalAmount = (float)$order->order_total_price;
            $refundPercentage = 100;
            $refundPolicyNote = '';

            if ($now >= $startTime) {
                // Pandit no show or missed schedule
                $refundPercentage = 100;
                $refundPolicyNote = 'Full refund due to cancellation on/after scheduled start.';
            } else {
                $hoursDiff = $now->diffInHours($startTime, false);
                if ($hoursDiff >= 24) {
                    $refundPercentage = 100;
                    $refundPolicyNote = 'Full refund for cancellation more than 24 hours prior.';
                } elseif ($hoursDiff >= 12) {
                    $refundPercentage = 80;
                    $refundPolicyNote = '80% refund for cancellation between 12 and 24 hours prior.';
                } else {
                    $refundPercentage = 50;
                    $refundPolicyNote = '50% refund for late cancellation within 12 hours.';
                }
            }

            $refundAmount = round(($totalAmount * $refundPercentage) / 100, 2);

            // Execute refund to user wallet
            if ($refundAmount > 0) {
                $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();
                $wallet = DB::table('user_wallets')->where('userId', '=', $userId)->first();
                if ($wallet) {
                    DB::table('user_wallets')->where('id', $wallet->id)->update([
                        'amount' => $wallet->amount + $refundAmount
                    ]);
                    DB::table('wallettransaction')->insert([
                        'userId' => $userId,
                        'amount' => $refundAmount,
                        'isCredit' => true,
                        'transactionType' => 'pujaRefund',
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                        'inr_usd_conversion_rate' => $inr_usd_conv_rate ? $inr_usd_conv_rate->value : 1,
                    ]);
                }
            }

            $order->status = 'cancelled';
            $order->puja_order_status = 'cancelled';
            $order->cancelled_by = 'customer';
            $order->cancellation_reason = $request->reason;
            $order->cancelled_at = Carbon::now();
            $order->refund_amount = $refundAmount;
            $order->refund_method = 'wallet';
            $order->puja_refund_status = ($refundAmount > 0);
            $order->save();

            $order->logHistory('cancelled', 'user', $userId, 'Cancelled by customer. Reason: ' . $request->reason . '. ' . $refundPolicyNote, 'cancelled');

            // Notify Pandit if one was assigned
            if ($order->astrologer_id) {
                try {
                    $astroDevice = DB::table('user_device_details as device')
                        ->join('astrologers', 'astrologers.userId', '=', 'device.userId')
                        ->where('astrologers.id', $order->astrologer_id)
                        ->select('device.*', 'astrologers.userId as astroUserId', 'astrologers.name')
                        ->get();

                    if ($astroDevice && count($astroDevice) > 0) {
                        $oneSignal = new OneSignalService();
                        $playerIds = $astroDevice->pluck('subscription_id')->merge($astroDevice->pluck('subscription_id_web'))->filter()->values()->toArray();
                        $astroTitle = 'Puja Booking Cancelled';
                        $astroDesc = 'Puja booking for ' . $order->puja_name . ' has been cancelled by customer.';
                        if (!empty($playerIds)) {
                            $oneSignal->sendNotification($playerIds, [
                                'title' => $astroTitle,
                                'body' => ['description' => $astroDesc]
                            ]);
                        }
                        DB::table('user_notifications')->insert([
                            'userId' => $astroDevice[0]->astroUserId,
                            'title' => $astroTitle,
                            'description' => $astroDesc,
                            'notificationId' => null,
                            'createdBy' => $userId,
                            'modifiedBy' => $userId,
                            'notification_type' => 0,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        ]);
                    }
                } catch (\Exception $ex) {
                    Log::error('Astro cancel notif error: ' . $ex->getMessage());
                }
            }

            return response()->json([
                'status' => 200,
                'message' => 'Puja booking cancelled successfully.',
                'refund_amount' => $refundAmount,
                'refund_percentage' => $refundPercentage,
                'refund_policy' => $refundPolicyNote,
                'order' => $order
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    /**
     * Customer fetches their Puja Booking History
     */
    public function getMyPujaBookings(Request $request)
    {
        try {
            // Identity only from the authenticated user (api.auth); client userId / astrologerId are ignored.
            $authUser = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
            $userId = $authUser ? (int) $authUser->id : null;
            if (!$userId) {
                return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
            }
            $astrologer = DB::table('astrologers')->where('userId', $userId)->first();

            $query = PujaOrder::with(['astrologer', 'package', 'user', 'orderAddress', 'histories']);

            if ($astrologer) {
                $query->where(function ($q) use ($userId, $astrologer) {
                    $q->where('puja_orders.astrologer_id', $astrologer->id);
                    if (!empty($astrologer->userId)) {
                        $q->orWhere('puja_orders.astrologer_id', $astrologer->userId);
                    }
                    if ($userId) {
                        $q->orWhere('puja_orders.user_id', $userId);
                    }
                });
            } else {
                $query->where('puja_orders.user_id', $userId);
            }

            $filter = $request->filter ?? 'all';
            if ($filter === 'upcoming') {
                $query->whereIn('puja_orders.status', ['placed', 'assigned_to_pandit', 'confirmed', 'in_progress']);
            } elseif ($filter === 'completed') {
                $query->where(function($q) {
                    $q->where('puja_orders.status', 'completed')->orWhere('puja_orders.puja_order_status', 'completed');
                });
            } elseif ($filter === 'cancelled') {
                $query->where(function($q) {
                    $q->where('puja_orders.status', 'cancelled')->orWhere('puja_orders.puja_order_status', 'cancelled');
                });
            }

            $orders = $query->orderBy('puja_orders.id', 'DESC')->paginate(15);

            $formatMediaUrl = function($path) {
                if (empty($path)) return '';
                if (Str::startsWith($path, ['http://', 'https://'])) {
                    if (str_contains($path, '/storage/uploads/') && !str_contains($path, '/public/storage/uploads/')) {
                        return str_replace('/storage/uploads/', '/public/storage/uploads/', $path);
                    }
                    return $path;
                }
                $clean = ltrim($path, '/');
                if (!Str::startsWith($clean, 'public/')) {
                    $clean = 'public/' . $clean;
                }
                return asset($clean);
            };

            $orders->getCollection()->transform(function ($order) use ($userId, $formatMediaUrl) {
                $order->enrichWithFormAndCustomerDetails();

                $puja = Puja::find($order->puja_id);
                $images = $puja ? $puja->puja_images : [];
                if (is_string($images)) $images = json_decode($images, true) ?: explode(',', $images);
                $order->puja_images = array_map(function($img) {
                    return Str::startsWith($img, ['http://', 'https://']) ? $img : asset($img);
                }, (array)$images);
                $order->images = $order->puja_images;

                // Broadcast join URL
                try {
                    $order->broadcast_url = $order->Pujabroadcast($userId ?: $order->user_id, false);
                } catch (\Exception $e) {
                    $order->broadcast_url = null;
                }

                // Normalized status, astrologer name and safe relation fields
                $presented = \App\Support\PujaOrderPresenter::present($order, (int) $order->getRawOriginal('user_id') === $userId);
                \App\Services\ReviewService::annotate([$presented], 'puja', fn($o) => $o->id, $userId, fn($o) => (object) $o->getRawOriginal());
                return $presented;
            });

            return response()->json([
                'status' => 200,
                'message' => 'Puja bookings fetched successfully.',
                'recordList' => $orders,
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    /**
     * Customer / General Puja Order Details by ID
     */
    public function getPujaOrderDetails(Request $request)
    {
        try {
            $orderId = $request->order_id ?? $request->id ?? $request->orderId;

            if (!$orderId) {
                return response()->json([
                    'error' => ['order_id' => ['The order_id field is required.']],
                    'status' => 400
                ], 400);
            }

            $authUser = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
            $userId = $authUser ? (int) $authUser->id : null;
            if (!$userId) {
                return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
            }

            $order = PujaOrder::with(['astrologer', 'package', 'user', 'orderAddress', 'histories'])->find($orderId);

            // Ownership: the Customer who booked it, or the currently assigned Astrologer.
            // Anyone else gets the same 404 as a missing order (no enumeration of order ids).
            $isOwner = $order && (int) $order->getRawOriginal('user_id') === $userId;
            $callerAstrologerId = DB::table('astrologers')->where('userId', $userId)->value('id');
            $isAssignedAstrologer = $order && $callerAstrologerId && (int) $order->getRawOriginal('astrologer_id') === (int) $callerAstrologerId;
            if (!$order || (!$isOwner && !$isAssignedAstrologer)) {
                if ($order) {
                    \Illuminate\Support\Facades\Log::warning('getPujaOrderDetails refused: not owner', ['userId' => $userId]);
                }
                return response()->json(['error' => 'Puja order not found.', 'status' => 404], 404);
            }

            $order->enrichWithFormAndCustomerDetails();

            $puja = Puja::find($order->puja_id);
            $images = $puja ? $puja->puja_images : [];
            if (is_string($images)) $images = json_decode($images, true) ?: explode(',', $images);
            $order->puja_images = array_map(function($img) {
                return Str::startsWith($img, ['http://', 'https://']) ? $img : asset($img);
            }, (array)$images);
            $order->images = $order->puja_images;

            $order->broadcast_url = $order->Pujabroadcast($order->user_id, false);

            \App\Support\PujaOrderPresenter::present($order, $isOwner);
            \App\Services\ReviewService::annotate([$order], 'puja', fn($o) => $o->id, $userId, fn($o) => (object) $o->getRawOriginal());

            return response()->json([
                'status' => 200,
                'message' => 'Puja order details fetched successfully.',
                'order' => $order,
                'recordList' => $order,
                'cashback_summary' => $isOwner ? \App\Services\CashbackService::getBookingCashbackSummary('puja', (int) $order->id, $userId) : null,
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    public function createRazorpayOrderForPuja(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('createRazorpayOrderForPuja hit:', $request->all());

        $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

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

            $payableAmount = (float) $request->amount;
            $promoMeta = [];
            $pujaId = (int) ($request->puja_id ?? $request->pujaId);
            if ($pujaId > 0 && !($request->package_id ?? $request->packageId)) {
                $price = PujaPriceService::price($pujaId, PujaPriceService::astrologerId($request), (int) (resolveUserAndToken($request)['user']->id ?? 0));
                if (!$price['ok']) {
                    return response()->json(['status' => 400, 'message' => $price['message']], 400);
                }
                $payableAmount = $price['original_amount'];
            }
            if (\App\Services\PromoCodeService::isEnabled() && $request->filled('promo_code')) {
                $authUser = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
                if (!$authUser && function_exists('resolveUserAndToken')) {
                    $authUser = resolveUserAndToken($request)['user'] ?? null;
                }
                $uid = (int) ($authUser->id ?? 0);
                if ($uid <= 0) {
                    return response()->json(['status' => 401, 'message' => 'Unauthorized.'], 401);
                }
                $res = app(\App\Services\PromoCodeService::class)->reserve((string) $request->promo_code, 'puja', $uid, [
                    'puja_id' => $request->puja_id ?? $request->pujaId,
                    'package_id' => $request->package_id ?? $request->packageId,
                    'astrologer_id' => PujaPriceService::astrologerId($request),
                ]);
                if (!$res['ok']) {
                    return response()->json(['status' => 400, 'message' => $res['message']], 400);
                }
                $payableAmount = (float) $res['final_amount'];
                if ($payableAmount < 1.0) {
                    app(\App\Services\PromoCodeService::class)->releaseUsage((int) $res['usage_id']);
                    return response()->json([
                        'status' => 400,
                        'message' => 'Razorpay order is not required when final payable amount is below Rs 1 (100% discount). Complete booking directly.',
                    ], 400);
                }
                $promoMeta = [
                    'promo_usage_id' => $res['usage_id'],
                    'promo_code' => $res['code'],
                    'original_amount' => $res['original_amount'],
                    'discount_amount' => $res['discount_amount'],
                    'final_amount' => $res['final_amount'],
                ];
            }

            $amountInPaise = (int) round($payableAmount * 100);

            $api = new \Razorpay\Api\Api($keyId, $keySecret);

            $order = $api->order->create([
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => 'puja_' . time(),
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
                'message' => 'Unable to create Razorpay order.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
