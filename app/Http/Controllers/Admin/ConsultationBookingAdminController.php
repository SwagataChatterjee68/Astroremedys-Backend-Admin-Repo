<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConsultationBooking;
use App\Models\AstrologerModel\Astrologer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Support\Facades\DB;

class ConsultationBookingAdminController extends Controller
{
    public $limit = 15;

    public function __construct()
    {
        $this->middleware(\App\Http\Middleware\EnsureAdminPanelLogin::class)
            ->except(['getConsultationBookings']); // the list checks the panel login itself
    }

    public function getConsultationBookings(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ?? 1;
                $paginationStart = ($page - 1) * $this->limit;

                // Load with user and astrologer
                $query = ConsultationBooking::with(['user', 'astrologer'])
                    ->join('users', 'users.id', '=', 'consultation_bookings.user_id')
                    ->select('consultation_bookings.*');

                // Search String
                $searchString = $request->searchString ?? null;
                if ($searchString) {
                    $query->where(function ($q) use ($searchString) {
                        $q->where('users.name', 'LIKE', '%' . $searchString . '%')
                          ->orWhere('users.contactNo', 'LIKE', '%' . $searchString . '%');
                    });
                }

                // Date filter
                $from_date = $request->from_date ?? null;
                $to_date = $request->to_date ?? null;

                if ($from_date && $to_date) {
                    $query->whereBetween('consultation_bookings.created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
                } elseif ($from_date) {
                    $query->where('consultation_bookings.created_at', '>=', $from_date . ' 00:00:00');
                } elseif ($to_date) {
                    $query->where('consultation_bookings.created_at', '<=', $to_date . ' 23:59:59');
                }

                $userCount = $query->count();
                $totalPages = ceil($userCount / $this->limit);
                $totalRecords = $userCount;
                $start = ($this->limit * ($page - 1)) + 1;
                $end = min(($this->limit * $page), $totalRecords);

                $bookingsList = $query->orderBy('consultation_bookings.created_at', 'desc')
                    ->skip($paginationStart)
                    ->take($this->limit)
                    ->get();

                $astrologers = Astrologer::where('isVerified', 1)
                    ->where('isActive', 1)
                    ->where('isDelete', 0)
                    ->get();

                $currency = DB::table('systemflag')
                    ->where('name', 'currencySymbol')
                    ->select('value')
                    ->first();

                return view('pages.consultation-bookings', compact('bookingsList', 'totalPages', 'totalRecords', 'start', 'end', 'page', 'currency', 'astrologers', 'from_date', 'to_date', 'searchString'));
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function reassignPractitioner(Request $request)
    {
        try {
            $request->validate([
                'booking_id' => 'required|exists:consultation_bookings,id',
                'new_astrologer_id' => 'required|exists:astrologers,id',
            ]);

            $booking = ConsultationBooking::with(['user', 'astrologer'])->find($request->booking_id);
            if (!$booking) {
                return response()->json(['success' => false, 'message' => 'Booking not found.'], 404);
            }

            if (in_array($booking->status, ['cancelled', 'completed'])) {
                return response()->json(['success' => false, 'message' => 'Cannot reassign a ' . $booking->status . ' appointment.'], 400);
            }

            $newAstrologer = Astrologer::where('id', $request->new_astrologer_id)
                ->where('isActive', 1)
                ->where('isDelete', 0)
                ->first();

            if (!$newAstrologer) {
                return response()->json(['success' => false, 'message' => 'Selected practitioner is inactive or deleted.'], 400);
            }

            // Verify mapping exists for new practitioner
            if ($booking->is_reiki) {
                $mapped = \App\Models\AstrologerReikiService::where('astrologer_id', $newAstrologer->id)
                    ->where('reiki_service_id', $booking->consultation_service_id)
                    ->where('is_active', 1)
                    ->exists();
            } else {
                $mapped = \App\Models\AstrologerConsultationService::where('astrologer_id', $newAstrologer->id)
                    ->where('consultation_service_id', $booking->consultation_service_id)
                    ->where('is_active', 1)
                    ->exists();
            }

            if (!$mapped) {
                return response()->json(['success' => false, 'message' => 'Selected practitioner is not mapped to this service.'], 400);
            }

            // Check availability on existing booking date and time
            $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
            $duration = (int) ($booking->duration ?: 30);
            if (!$slotService->isSlotAvailable($newAstrologer->id, $booking->booking_date, $booking->booking_time, $duration)) {
                return response()->json(['success' => false, 'message' => 'New practitioner is not available on ' . $booking->booking_date . ' at ' . $booking->booking_time . '.'], 400);
            }

            $oldAstrologerId = $booking->astrologer_id;
            $oldAstroName = $booking->astrologer ? $booking->astrologer->name : 'Unassigned';

            $booking->astrologer_id = $newAstrologer->id;
            $booking->practitioner_acceptance = 'pending';
            $booking->rejection_reason = null;
            $booking->save();

            // Log history
            $booking->logHistory(
                'reassigned',
                'admin',
                Auth::guard('web')->id() ?? 1,
                'Admin reassigned practitioner from ' . $oldAstroName . ' to ' . $newAstrologer->name . '.',
                $booking->status,
                [
                    'old_astrologer_id' => $oldAstrologerId,
                    'new_astrologer_id' => $newAstrologer->id,
                ]
            );

            // Notify Customer & New Practitioner
            $serviceName = $booking->is_reiki ? 'Reiki' : 'Consultation';
            $formattedDate = date('d M Y, h:i A', strtotime($booking->booking_date . ' ' . $booking->booking_time));

            DB::table('user_notifications')->insert([
                'userId' => $booking->user_id,
                'title' => "{$serviceName} Practitioner Reassigned",
                'description' => "Your appointment has been reassigned to {$newAstrologer->name} for {$formattedDate}.",
                'notificationId' => null,
                'createdBy' => $booking->user_id,
                'modifiedBy' => $booking->user_id,
                'notification_type' => 0,
                'created_at' => \Carbon\Carbon::now(),
                'updated_at' => \Carbon\Carbon::now(),
            ]);

            $astroUserId = $newAstrologer->userId ?? $newAstrologer->id;
            DB::table('user_notifications')->insert([
                'userId' => $astroUserId,
                'title' => "New {$serviceName} Appointment Assigned",
                'description' => "New appointment booked by " . ($booking->user ? $booking->user->name : 'Customer') . " on {$formattedDate}. Please accept or reject.",
                'notificationId' => null,
                'createdBy' => $booking->user_id,
                'modifiedBy' => $booking->user_id,
                'notification_type' => 1,
                'created_at' => \Carbon\Carbon::now(),
                'updated_at' => \Carbon\Carbon::now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Practitioner reassigned successfully.',
                'booking' => $booking->fresh(['user', 'astrologer'])
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function adminReschedule(Request $request)
    {
        try {
            $request->validate([
                'booking_id' => 'required|exists:consultation_bookings,id',
                'new_date' => 'required|date',
                'new_time' => 'required',
                'reason' => 'nullable|string',
            ]);

            $booking = ConsultationBooking::with(['user', 'astrologer'])->find($request->booking_id);
            if (!$booking) {
                return response()->json(['success' => false, 'message' => 'Booking not found.'], 404);
            }

            if (in_array($booking->status, ['cancelled', 'completed'])) {
                return response()->json(['success' => false, 'message' => 'Cannot reschedule a ' . $booking->status . ' appointment.'], 400);
            }

            $slotService = app(\App\Services\ScheduledAppointmentSlotService::class);
            $newStart = \Carbon\Carbon::parse($request->new_date . ' ' . $request->new_time);
            $duration = (int) ($booking->duration ?: 30);
            $newEnd = $newStart->copy()->addMinutes($duration);

            if (!$slotService->isSlotAvailable($booking->astrologer_id, $request->new_date, $request->new_time, $duration, $booking->id)) {
                return response()->json(['success' => false, 'message' => 'Selected slot is not available for this practitioner.'], 400);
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
                'admin',
                Auth::guard('web')->id() ?? 1,
                'Admin rescheduled appointment from ' . $oldDate . ' ' . $oldTime . ' to ' . $request->new_date . ' ' . $request->new_time . ($request->reason ? '. Reason: ' . $request->reason : ''),
                $booking->status,
                [
                    'old_date' => $oldDate,
                    'old_time' => $oldTime,
                    'new_date' => $request->new_date,
                    'new_time' => $newStart->format('H:i:s'),
                    'new_end_time' => $newEnd->format('H:i:s'),
                    'reason' => $request->reason,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Appointment rescheduled successfully.',
                'booking' => $booking->fresh(['user', 'astrologer'])
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function getBookingDetails(Request $request, $id)
    {
        $booking = ConsultationBooking::with(['user', 'astrologer', 'histories'])->find($id);
        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'booking' => $booking
        ]);
    }

    public function cancelBooking(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|exists:consultation_bookings,id',
            'reason' => 'required|string',
        ]);

        $apiController = app(\App\Http\Controllers\API\User\ConsultationBookingController::class);
        $request->merge([
            'cancelled_by' => 'admin',
            'performed_by_type' => 'admin',
            'performed_by_id' => Auth::guard('web')->id() ?? 1,
        ]);

        // Not a request field: a client of the public API cannot set it.
        $request->attributes->set('consult_admin_cancel', true);
        $response = $apiController->cancelAppointment($request);
        $resData = json_decode($response->getContent(), true);

        if (isset($resData['status']) && $resData['status'] == 200) {
            return response()->json([
                'success' => true,
                'message' => $resData['message'],
                'booking' => $resData['data'] ?? null
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $resData['message'] ?? 'Cancellation failed.'
        ], 400);
    }
}
