<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Puja;
use App\Models\PujaOrder;
use App\Models\PujaOrderHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use App\Models\AdminModel\SystemFlag;
use Carbon\Carbon;
use App\Services\OneSignalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;


class PujaController extends Controller
{
    public function astrologerPujaList(Request $request)
    {
        try {
            $astroIdInput = $request->astrologerId ?? $request->astrologer_id ?? $request->userId;
            $astrologer = null;

            if ($astroIdInput) {
                $astrologer = DB::table('astrologers')
                    ->where('id', $astroIdInput)
                    ->orWhere('userId', $astroIdInput)
                    ->first();
            }

            if (!$astrologer && function_exists('resolveUserAndToken')) {
                $resolved = resolveUserAndToken($request);
                if (!empty($resolved['user'])) {
                    $astrologer = DB::table('astrologers')->where('userId', $resolved['user']->id)->first();
                }
            }

            if (!$astrologer && Auth::guard('api')->check()) {
                $astrologer = DB::table('astrologers')->where('userId', Auth::guard('api')->id())->first();
            }

            $astroId = $astrologer ? $astrologer->id : $astroIdInput;

            $assignedPujaIds = $astroId
                ? DB::table('astrologer_pujas')
                    ->where('astrologer_id', $astroId)
                    ->where(function ($q) {
                        $q->where('is_active', 1)->orWhereNull('is_active');
                    })
                    ->pluck('puja_id')
                    ->toArray()
                : [];

            $pujas = Puja::where(function ($q) use ($astroId, $assignedPujaIds) {
                    if ($astroId) {
                        $q->where(function ($sub) use ($astroId) {
                            $sub->where('astrologerId', $astroId)->where('created_by', 'astrologer');
                        });
                    }
                    if (!empty($assignedPujaIds)) {
                        $q->orWhereIn('id', $assignedPujaIds);
                    }
                })
                ->select('id', 'puja_title', 'puja_place', 'puja_price', 'long_description', 'puja_start_datetime', 'puja_end_datetime', 'isAdminApproved', 'puja_images', 'puja_duration')
                ->orderBy('id', 'DESC')
                ->get();

            // Enrich each puja with the astrologer's customized price/duration if mapped in astrologer_pujas
            if ($astroId) {
                $astroPujaMap = DB::table('astrologer_pujas')
                    ->where('astrologer_id', $astroId)
                    ->get()
                    ->keyBy('puja_id');

                $pujas->transform(function ($item) use ($astroPujaMap) {
                    if (isset($astroPujaMap[$item->id])) {
                        $map = $astroPujaMap[$item->id];
                        if (!empty($map->price)) {
                            $item->puja_price = $map->price;
                        }
                        if (!empty($map->duration)) {
                            $dur = (int) $map->duration;
                            if (!empty($map->duration_unit) && in_array(strtolower($map->duration_unit), ['hour', 'hours'])) {
                                $dur *= 60;
                            }
                            $item->puja_duration = $dur;
                        }
                    }
                    return $item;
                });
            }

            return response()->json([
                'recordList' => $pujas,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function addAstrologerPuja(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'puja_title' => 'required|string|max:255',
                'long_description' => 'required|string',
                'puja_start_datetime' => [
                    'required',
                    'date',
                    function ($attribute, $value, $fail) {
                        if (Carbon::parse($value) < Carbon::now()) {
                            $fail('The puja start datetime must be in the future.');
                        }
                    },
                ],
                'puja_duration' => 'required',
                // 'puja_place' => 'required|string|max:255',
                'puja_price' => 'required|numeric',
                'astrologerId' => 'required',
                'puja_images.*' => 'sometimes|image|mimes:jpeg,png,jpg,gif,avif,webp|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            DB::beginTransaction();

            // Generate slug
            $slug = Str::slug($request->puja_title, '-');
            $originalSlug = $slug;
            $counter = 1;
            
            $query = DB::table('pujas')->where('slug', $slug);
            if ($request->has('puja_id')) {
                $query->where('id', '!=', $request->puja_id);
            }
            
            while ($query->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
                $query = DB::table('pujas')->where('slug', $slug);
                if ($request->has('puja_id')) {
                    $query->where('id', '!=', $request->puja_id);
                }
            }

            // Handle image uploads - this will completely replace existing images
            $imagePaths = [];
            
            if ($request->hasFile('puja_images')) {
                // Delete old images if updating
                if ($request->has('puja_id')) {
                    $existingPuja = Puja::find($request->puja_id);
                    if ($existingPuja && $existingPuja->puja_images) {
                        foreach ($existingPuja->puja_images as $oldImage) {
                            if (file_exists(public_path($oldImage))) {
                                unlink(public_path($oldImage));
                            }
                        }
                    }
                }
                
                // Upload new images
                // foreach ($request->file('puja_images') as $file) {
                //     $name = time().rand().'.'.$file->getClientOriginalExtension();
                //     $destinationPath = public_path('storage/uploads');
                //         // Create directory if not exists
                //         // if (!file_exists($destinationPath)) {
                //         //     mkdir($destinationPath, 0755, true);
                //         // }
                //     $path = $file->move($destinationPath, $name);
                //     $imagePaths[] = '/storage/uploads/'.$name;
                // }
                foreach ($request->file('puja_images') as $file) {
                        $name = time() . rand() . '.' . $file->getClientOriginalExtension();
                        $destinationPath = public_path('storage/uploads');

                        

                        if (!file_exists($destinationPath)) {
                            Log::error('Directory does not exist', ['path' => $destinationPath]);
                            throw new \Exception('Upload directory missing');
                        }

                        if (!is_writable($destinationPath)) {
                            throw new \Exception('Upload directory not writable');
                        }

                        $path = $file->move($destinationPath, $name);

                        if (!$path) {
                            Log::error('File move returned false');
                            throw new \Exception('File move failed');
                        }

                        $imagePaths[] = '/public/storage/uploads/' . $name;

                   
                }
            } elseif ($request->has('puja_id')) {
                // Keep existing images if no new images are provided
                $existingPuja = Puja::find($request->puja_id);
                if ($existingPuja && $existingPuja->puja_images) {
                    $imagePaths = $existingPuja->puja_images;
                }
            }

            $pujaStartDatetime = Carbon::parse($request->puja_start_datetime);
            $pujaEndDatetime = $pujaStartDatetime->copy()->addMinutes($request->puja_duration);

            // Prepare puja data
            $pujaData = [
                'astrologerId' => $request->astrologerId, 
                'puja_title' => $request->puja_title,
                'slug' => $slug,
                'puja_price' => $request->puja_price,
                'long_description' => $request->long_description,
                'puja_start_datetime' => $request->puja_start_datetime,
                'puja_end_datetime' => $pujaEndDatetime,
                'puja_duration' => $request->puja_duration,
                'puja_place' => $request->puja_place,
                'puja_images' => $imagePaths,
                'created_by' => 'astrologer',
            ];

            // Determine if we're updating or creating
            $identifier = $request->has('puja_id') 
                ? ['id' => $request->puja_id, 'astrologerId' => $request->astrologerId]
                : ['astrologerId' => $request->astrologerId, 'puja_title' => $request->puja_title];

            $puja = Puja::updateOrCreate($identifier, $pujaData);

            DB::commit();

            return response()->json([
                'message' => $request->has('puja_id') ? 'Puja Updated Successfully' : 'Puja Added Successfully',
                'recordList' => $puja,
                'status' => 200,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error($e->getMessage());
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function deleteAstrologerPuja(Request $request)
    {
       
        try {
            $puja = Puja::where('id', $request->id)
            ->where('astrologerId', $request->astrologerId)
            ->where('created_by','astrologer')
            ->firstOrFail();
            if($puja){
                
                $puja->delete();
                return response()->json([
                    "status" => 200,
                    "message" => 'Puja deleted successfully',
                ]);
            }else{
                return response()->json([
                    "status" => 400,
                    "message" => 'No Puja Found',
                ]);
            }
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }

    }

    public function sendPujatoUser(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'astrologerId' => 'required',
                'userId' => 'required',
                'puja_id' => 'required',
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $puja = Puja::where('id', $request->puja_id)
            ->where('astrologerId', $request->astrologerId)
            ->where('created_by','astrologer')
            ->firstOrFail();
        
            if($puja){
                if($puja->isAdminApproved !="Approved"){
                    return response()->json([
                        "status" => 400,
                        "message" => 'Puja is not approved from admin',
                    ],400);
                }


                $existingPuja = DB::table('user_pujarequest_by_astrologers')
                ->where('astrologerId', $request->astrologerId)
                ->where('userId', $request->userId)
                ->where('puja_id', $request->puja_id)
                ->first();

                if ($existingPuja) {
                    return response()->json([
                    "status" => 400,
                        'message' => 'This puja is already suggested to user.'
                    ],400);
                }

                $pujaData = [
                    'astrologerId' => $request->astrologerId, 
                    'puja_id' => $request->puja_id,
                    'userId' => $request->userId,
                    'puja_start_datetime' => $puja->puja_start_datetime,
                    'puja_end_datetime' => $puja->puja_end_datetime,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ];

                DB::table('user_pujarequest_by_astrologers')->insert($pujaData);

                $userDeviceDetail = DB::table('user_device_details as device')
                ->JOIN('users', 'users.id', '=', 'device.userId')
                ->WHERE('users.id', '=', $request->userId)
                ->SELECT('device.*', 'users.id as userId', 'users.name')
                ->get();

                $astrologer = DB::table('astrologers')->where('id',$request->astrologerId)->first();

                if ($userDeviceDetail && count($userDeviceDetail) > 0) {

                    $oneSignalService = new OneSignalService();
                    $userPlayerIds = $userDeviceDetail->pluck('subscription_id')->merge($userDeviceDetail->pluck('subscription_id_web'))->values()->toArray();
                        $notification = [
                        'title' => 'Puja Received',
                        'body' => ['description' => 'Hey ' . $userDeviceDetail[0]->name . ', you have received puja from '. $astrologer->name],
                        ];
                        $response = $oneSignalService->sendNotification($userPlayerIds, $notification);

                        $notification = array(
                        'userId' => $userDeviceDetail[0]->userId,
                        'title' => 'Puja Received',
                        'description' => 'Hey ' . $userDeviceDetail[0]->name . ', you have received puja from '. $astrologer->name,
                        'notificationId' => null,
                        'createdBy' => $userDeviceDetail[0]->userId,
                        'modifiedBy' => $userDeviceDetail[0]->userId,
                        'notification_type' => 0,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
    
                    );
                        DB::table('user_notifications')->insert($notification);
                }

                return response()->json([
                    "status" => 200,
                    "message" => 'Puja sent successfully',
                ]);
            }else{
                return response()->json([
                    "status" => 400,
                    "message" => 'No Puja Found',
                ],400);
            }
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Show Suggested Puja to user
    public function suggestedAstrologerPuja(Request $request)
    {
        
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }

            $astrologerPujaList = Puja::join('user_pujarequest_by_astrologers','user_pujarequest_by_astrologers.puja_id','pujas.id')
            ->where('user_pujarequest_by_astrologers.userId',$id)
            ->join('astrologers','astrologers.id','user_pujarequest_by_astrologers.AstrologerId')
            ->select('pujas.*','astrologers.name as astrologername','astrologers.slug as astrologerslug','user_pujarequest_by_astrologers.id as puja_suggested_id')
            ->get();
            
            return response()->json([
                "status" => 200,
                "recordList" => $astrologerPujaList,
                "message" => 'Puja fetch successfully',
            ]);
        

        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
       
    }


    public function deleteSuggestedPuja(Request $request)
    {
       
        try {
            $puja = DB::table('user_pujarequest_by_astrologers')
            ->where('id',$request->id)
            ->delete();

            if ($puja) {
                return response()->json([
                    "status" => 200,
                    "message" => 'Suggested puja deleted successfully',
                ]);
            } else {
                return response()->json([
                    "status" => 400,
                    "message" => 'No suggested puja found with this ID',
                ], 400);
            }

        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }

    }
    
    public function getAstrologerPujaBookings(Request $request)
    {
        try {
            // Identity only from the authenticated JWT (api.auth); request astrologerId/userId are ignored.
            $authUser = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
            if (!$authUser || empty($authUser->id)) {
                return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
            }
            $astrologer = DB::table('astrologers')->where('userId', $authUser->id)->first();
            if (!$astrologer) {
                Log::warning('getAstrologerPujaBookings refused: caller is not an astrologer', ['userId' => $authUser->id]);
                return response()->json([
                    'error' => ['astrologerId' => ['Astrologer not found for the logged-in user.']],
                    'status' => 403
                ], 403);
            }

            $assignedToMe = function ($q) use ($astrologer) {
                $q->where('puja_orders.astrologer_id', $astrologer->id);
                if (!empty($astrologer->userId)) {
                    $q->orWhere('puja_orders.astrologer_id', $astrologer->userId);
                }
            };

            // Bookings this Astrologer rejected (astrologer_id is cleared on reject), from the rejection history.
            // An order that has since been reassigned back to this Astrologer is shown as active, not rejected.
            $rejectedIds = DB::table('puja_order_histories')
                ->where('action', 'rejected')
                ->where('performed_by_type', 'astrologer')
                ->where('performed_by_id', $astrologer->id)
                ->pluck('puja_order_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
            if ($rejectedIds) {
                $reassignedBack = DB::table('puja_orders')->whereIn('id', $rejectedIds)->where($assignedToMe)->pluck('id')->map(fn ($id) => (int) $id)->all();
                $rejectedIds = array_values(array_diff($rejectedIds, $reassignedBack));
            }
            $rejectedSet = array_flip($rejectedIds);

            $filter = strtolower(trim((string) ($request->filter ?? $request->status ?? '')));

            $query = DB::table('puja_orders')
                ->leftJoin('users', 'users.id', '=', 'puja_orders.user_id');
            if ($filter === 'rejected') {
                $query->whereIn('puja_orders.id', $rejectedIds ?: [0]);
            } elseif ($filter === '') {
                // Unfiltered list (app groups tabs itself): active bookings plus this Astrologer's rejected ones.
                $query->where(function ($q) use ($assignedToMe, $rejectedIds) {
                    $q->where($assignedToMe);
                    if ($rejectedIds) {
                        $q->orWhereIn('puja_orders.id', $rejectedIds);
                    }
                });
            } else {
                // Existing filters: only bookings currently assigned to this Astrologer (unchanged).
                $query->where($assignedToMe);
            }

            // Optional tab / status filter support
            if ($filter === 'upcoming') {
                $query->whereIn('puja_orders.status', ['placed', 'assigned_to_pandit', 'confirmed', 'in_progress']);
            } elseif ($filter === 'pending') {
                $query->where(function($q) {
                    $q->where('puja_orders.pandit_acceptance', 'pending')
                      ->orWhereIn('puja_orders.status', ['placed', 'assigned_to_pandit']);
                });
            } elseif ($filter === 'completed') {
                $query->where(function($q) {
                    $q->where('puja_orders.status', 'completed')
                      ->orWhere('puja_orders.puja_order_status', 'completed');
                });
            } elseif ($filter === 'cancelled') {
                $query->where(function($q) {
                    $q->where('puja_orders.status', 'cancelled')
                      ->orWhere('puja_orders.puja_order_status', 'cancelled');
                });
            }

            $pujaBookings = $query->select(
                    'puja_orders.*',
                    DB::raw("COALESCE(puja_orders.gotra, users.gotra) as gotra"),
                    'users.name as userName',
                    'users.profile as userProfile'
                )
                ->orderBy('puja_orders.id', 'DESC')
                ->get()
                ->map(function ($order) use ($rejectedSet, $astrologer) {
                    $order->order_price = (float) $order->order_price;
                    $order->order_total_price = (float) $order->order_total_price;
                    $order->order_gst_amount = (float) $order->order_gst_amount;
                    
                    $puja = \App\Models\Puja::find($order->puja_id);
                    $order->images = $puja ? $puja->puja_images : [];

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

                    // Format proof media URLs if available
                    $photos = !empty($order->completion_photos) ? (is_array($order->completion_photos) ? $order->completion_photos : json_decode($order->completion_photos, true)) : [];
                    $order->completion_photos = array_map($formatMediaUrl, $photos ?: []);

                    $videos = !empty($order->completion_videos) ? (is_array($order->completion_videos) ? $order->completion_videos : json_decode($order->completion_videos, true)) : [];
                    $order->completion_videos = array_map($formatMediaUrl, $videos ?: []);

                    $order->payment_status = $order->payment_status ?: 'Paid';
                    $order->paymentStatus = $order->payment_status;
                    $order->refund_status = $order->refund_status ?: ($order->puja_refund_status ? 'Refunded' : 'Not Applicable');
                    $order->refundStatus = $order->refund_status;

                    // Lifecycle status
                    $lifecycleStatus = $order->status ?? $order->puja_order_status ?? 'placed';
                    if ($lifecycleStatus === 'placed' && !empty($order->astrologer_id) && ($order->pandit_acceptance ?? 'pending') === 'pending') {
                        $lifecycleStatus = 'assigned_to_pandit';
                        $order->status = 'assigned_to_pandit';
                    }
                    $order->lifecycle_status = $lifecycleStatus;

                    $status = 'Not Started';
                    $now = \Carbon\Carbon::now();
                    $hasSchedule = !empty($order->puja_start_datetime) && !empty($order->puja_end_datetime);
                    $start = $hasSchedule ? \Carbon\Carbon::parse($order->puja_start_datetime) : null;
                    $end = $hasSchedule ? \Carbon\Carbon::parse($order->puja_end_datetime)->addHours(2) : null; // 2 hours grace time

                    if ($lifecycleStatus === 'completed' || ($puja && $puja->isPujaEnded)) {
                        $status = 'Completed';
                    } elseif ($lifecycleStatus === 'in_progress' || ($hasSchedule && $now >= $start && $now <= $end)) {
                        $status = 'In Progress';
                    } elseif ($lifecycleStatus === 'cancelled') {
                        $status = 'Cancelled';
                    } elseif ($hasSchedule && $now > $end) {
                        $status = 'Completed';
                    }
                    $order->progress_status = $status;

                    // Broadcast join link for Pandit
                    try {
                        $pujaOrderModel = PujaOrder::with(['user', 'orderAddress', 'astrologer', 'package'])->find($order->id);
                        if ($pujaOrderModel) {
                            $pujaOrderModel->enrichWithFormAndCustomerDetails(true); // Mask/hide phone number for Astrologers
                            $order->gotra = $pujaOrderModel->gotra;
                            $order->userGotra = $pujaOrderModel->gotra;
                            $order->billing_name = $pujaOrderModel->billing_name;
                            $order->billingName = $pujaOrderModel->billingName;
                            $order->customer_name = $pujaOrderModel->customer_name;
                            $order->customerName = $pujaOrderModel->customerName;
                            $order->userName = $pujaOrderModel->userName;
                            $order->email = $pujaOrderModel->email;
                            $order->user_email = $pujaOrderModel->user_email;
                            $order->userEmail = $pujaOrderModel->userEmail;
                            $order->mobile_number = null;
                            $order->mobileNumber = null;
                            $order->phoneNumber = null;
                            $order->phone_number = null;
                            $order->contact_number = null;
                            $order->contactNo = null;
                            $order->userContactNo = null;
                            $order->address_number = null;
                            $order->address_name = $pujaOrderModel->billing_name;
                            $order->flat_no = $pujaOrderModel->flat_no;
                            $order->flatNo = $pujaOrderModel->flatNo;
                            $order->building = $pujaOrderModel->building;
                            $order->address_flatno = $pujaOrderModel->flat_no;
                            $order->locality = $pujaOrderModel->locality;
                            $order->street = $pujaOrderModel->street;
                            $order->address_locality = $pujaOrderModel->locality;
                            $order->landmark = $pujaOrderModel->landmark;
                            $order->address_landmark = $pujaOrderModel->landmark;
                            $order->city = $pujaOrderModel->city;
                            $order->address_city = $pujaOrderModel->city;
                            $order->state = $pujaOrderModel->state;
                            $order->address_state = $pujaOrderModel->state;
                            $order->country = $pujaOrderModel->country;
                            $order->address_country = $pujaOrderModel->country;
                            $order->pincode = $pujaOrderModel->pincode;
                            $order->pin_code = $pujaOrderModel->pin_code;
                            $order->address_pincode = $pujaOrderModel->pincode;
                            $order->city_state_country = $pujaOrderModel->city_state_country;
                            $order->address = $pujaOrderModel->full_address;
                            $order->full_address = $pujaOrderModel->full_address;
                            $order->fullAddress = $pujaOrderModel->full_address;
                            $order->formatted_address = $pujaOrderModel->full_address;
                            $order->form_details = $pujaOrderModel->form_details;
                            $order->formDetails = $pujaOrderModel->form_details;
                            $order->customer_details = $pujaOrderModel->customer_details;
                            $order->customerDetails = $pujaOrderModel->customer_details;
                            $order->order_address = $pujaOrderModel->order_address;
                            $order->orderAddress = $pujaOrderModel->orderAddress;
                            $order->booking_date = $pujaOrderModel->booking_date;
                            $order->booking_time = $pujaOrderModel->booking_time;
                            $order->schedule_display = $pujaOrderModel->schedule_display;
                            $order->duration = $pujaOrderModel->duration;
                            $order->amount = $pujaOrderModel->amount;
                            $order->total_amount = $pujaOrderModel->total_amount;
                            $order->order_total_price = (float)$pujaOrderModel->order_total_price;
                            $order->order_price = (float)$pujaOrderModel->order_price;
                            $order->broadcast_url = $pujaOrderModel->Pujabroadcast($order->user_id, false);
                        } else {
                            $order->broadcast_url = null;
                        }
                    } catch (\Exception $e) {
                        $order->broadcast_url = null;
                    }

                    if (isset($rejectedSet[(int) $order->id])) {
                        $this->presentRejectedPujaBooking($order, (int) $astrologer->id);
                    } else {
                        $order->is_rejected = false;
                    }

                    return $order;
                });

            return response()->json([
                'recordList' => $pujaBookings,
                'status' => 200,
                'message' => 'Puja bookings fetched successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    /**
     * A booking the given Astrologer rejected: marked rejected for the Rejected tab, with the Customer's
     * phone, address and email removed, and no join link or current assignee. Booking details are kept.
     */
    private function presentRejectedPujaBooking(object $order, int $astrologerId): void
    {
        $history = DB::table('puja_order_histories')
            ->where('puja_order_id', $order->id)->where('action', 'rejected')
            ->where('performed_by_type', 'astrologer')->where('performed_by_id', $astrologerId)
            ->orderByDesc('id')->first(['notes', 'created_at']);
        $reason = null;
        if ($history && preg_match('/Reason:\s*(.*)$/s', (string) $history->notes, $m)) {
            $reason = trim($m[1]);
        }

        $order->status = 'rejected';
        $order->lifecycle_status = 'rejected';
        $order->pandit_acceptance = 'rejected';
        $order->progress_status = 'Rejected';
        $order->booking_status = 'rejected';
        $order->is_rejected = true;
        $order->rejected_at = $history->created_at ?? null;
        $order->rejection_reason = $reason;
        $order->pandit_rejection_reason = $reason;
        $order->astrologer_id = null; // never reveal a later assignee
        $order->broadcast_url = null;
        $order->pandit_accepted_at = null;

        // Privacy: no Customer phone, address or email on rejected bookings.
        foreach (['mobile_number', 'mobileNumber', 'phoneNumber', 'phone_number', 'contact_number', 'contactNo', 'userContactNo',
                  'address_id', 'address_number', 'address_flatno', 'address_ locality', 'address_city', 'address_state', 'address_country',
                  'address_pincode', 'address_landmark', 'addressCountryCode',
                  'flat_no', 'flatNo', 'building', 'locality', 'street', 'landmark', 'city', 'state', 'country', 'pincode', 'pin_code',
                  'address_locality', 'address_landmark', 'city_state_country', 'address', 'full_address', 'fullAddress', 'formatted_address',
                  'order_address', 'orderAddress', 'email', 'user_email', 'userEmail'] as $field) {
            $order->{$field} = null;
        }
        $safe = fn ($d) => is_array($d) ? array_intersect_key($d, array_flip(['billing_name', 'customer_name', 'gotra'])) : null;
        $order->customer_details = $safe($order->customer_details ?? null);
        $order->customerDetails = $safe($order->customerDetails ?? null);
        $order->form_details = $safe($order->form_details ?? null);
        $order->formDetails = $safe($order->formDetails ?? null);
    }

    /**
     * Pandit / Astrologer views full details of a specific Puja booking
     */
    public function getAstrologerPujaBookingDetails(Request $request)
    {
        try {
            $orderId = $request->order_id ?? $request->id ?? $request->orderId;
            if (!$orderId) {
                return response()->json([
                    'status' => 400,
                    'error' => ['order_id' => ['The order_id field is required.']],
                    'message' => 'The order_id field is required.'
                ], 400);
            }

            $order = PujaOrder::with(['user', 'orderAddress', 'astrologer', 'package', 'histories'])->find($orderId);
            if (!$order) {
                return response()->json([
                    'status' => 404,
                    'error' => 'Puja booking not found.',
                    'message' => 'Puja booking not found.'
                ], 404);
            }

            $order->enrichWithFormAndCustomerDetails(true); // Mask/hide phone number for Astrologers
            $order->mobile_number = null;
            $order->mobileNumber = null;
            $order->phoneNumber = null;
            $order->phone_number = null;
            $order->contact_number = null;
            $order->contactNo = null;
            $order->userContactNo = null;
            $order->address_number = null;

            $puja = \App\Models\Puja::find($order->puja_id);
            $images = $puja ? $puja->puja_images : [];
            if (is_string($images)) $images = json_decode($images, true) ?: explode(',', $images);
            $order->images = array_map(function($img) {
                return Str::startsWith($img, ['http://', 'https://']) ? $img : asset($img);
            }, (array)$images);
            $order->puja_images = $order->images;

            try {
                $order->broadcast_url = $order->Pujabroadcast($order->user_id, false);
            } catch (\Exception $e) {
                $order->broadcast_url = null;
            }

            return response()->json([
                'status' => 200,
                'message' => 'Puja booking details fetched successfully.',
                'order' => $order,
                'recordList' => $order,
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Pandit responds to assigned Puja booking (accept / reject)
     */
    public function respondPujaBooking(Request $request)
    {
        try {
            // ── Authentication: the Astrologer comes from the JWT (api.auth), never from the request body ──
            $authUser = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
            if (!$authUser || empty($authUser->id)) {
                Log::warning('respondPujaBooking refused: unauthenticated');
                return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
            }
            $caller = DB::table('astrologers')->where('userId', $authUser->id)->first();
            if (!$caller) {
                Log::warning('respondPujaBooking refused: caller is not an astrologer', ['userId' => $authUser->id]);
                return response()->json(['error' => 'Only the assigned astrologer can respond to this booking.', 'status' => 403], 403);
            }

            $validator = Validator::make($request->all(), [
                'order_id' => 'required',
                'action' => 'required|in:accept,reject',
                'reason' => 'required_if:action,reject',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $action = $request->action;
            $astrologerId = (int) $caller->id;
            $astroName = \App\Support\PujaOrderPresenter::displayName($caller) ?? 'Pandit';

            $result = DB::transaction(function () use ($request, $action, $astrologerId, $astroName) {
                $order = PujaOrder::whereKey($request->order_id)->lockForUpdate()->first();
                if (!$order) {
                    return [['error' => 'Puja order not found.', 'status' => 404], 404, null];
                }

                $assignedId = (int) $order->getRawOriginal('astrologer_id');
                $acceptance = (string) $order->getRawOriginal('pandit_acceptance');
                $status = (string) $order->getRawOriginal('status');

                // Repeated decisions are idempotent no-ops; a conflicting decision is 409.
                if ($acceptance === 'accepted' && $assignedId === $astrologerId) {
                    return $action === 'accept'
                        ? [['status' => 200, 'message' => 'Puja booking already accepted.', 'order' => $order], 200, null]
                        : [['error' => 'This booking has already been accepted and cannot be rejected.', 'status' => 409], 409, null];
                }
                if ($acceptance === 'rejected' && $assignedId === 0) {
                    $lastRejectedBy = (int) DB::table('puja_order_histories')->where('puja_order_id', $order->id)
                        ->where('action', 'rejected')->where('performed_by_type', 'astrologer')->orderByDesc('id')->value('performed_by_id');
                    if ($lastRejectedBy === $astrologerId) {
                        return $action === 'reject'
                            ? [['status' => 200, 'message' => 'Puja booking already declined.', 'order' => $order], 200, null]
                            : [['error' => 'This booking has already been declined and cannot be accepted.', 'status' => 409], 409, null];
                    }
                }

                // Ownership: only the currently assigned Astrologer may decide.
                if ($assignedId !== $astrologerId) {
                    Log::warning('respondPujaBooking refused: astrologer not assigned to order', ['orderId' => $order->id, 'astrologerId' => $astrologerId]);
                    return [['error' => 'Only the assigned astrologer can respond to this booking.', 'status' => 403], 403, null];
                }

                // Eligibility: a booking awaiting the Astrologer's decision.
                if (!in_array($status, ['placed', 'assigned_to_pandit'], true) || !in_array($acceptance, ['', 'pending'], true)) {
                    return [['error' => 'This booking can no longer be ' . ($action === 'accept' ? 'accepted' : 'declined') . ' (status: ' . \App\Support\PujaOrderPresenter::bookingStatus($order) . ').', 'status' => 409], 409, null];
                }

                if ($action === 'accept') {
                    $order->pandit_acceptance = 'accepted';
                    $order->pandit_accepted_at = Carbon::now();
                    $order->status = 'confirmed';
                    $order->save();

                    $order->logHistory('accepted', 'astrologer', $astrologerId, 'Pandit ' . $astroName . ' accepted the booking.', 'confirmed');

                    // Customer bell record (unchanged)
                    DB::table('user_notifications')->insert([
                        'userId' => $order->user_id,
                        'title' => 'Puja Booking Confirmed',
                        'description' => $astroName . ' has accepted your booking for ' . $order->puja_name . '.',
                        'notificationId' => null,
                        'createdBy' => $order->user_id,
                        'modifiedBy' => $order->user_id,
                        'notification_type' => 0,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ]);

                    \App\Services\PujaStatusNotifier::schedule((int) $order->id, 'accept', $astrologerId, $astroName, true);

                    return [['status' => 200, 'message' => 'Puja booking accepted successfully.', 'order' => $order], 200, null];
                }

                // Reject: unassign so an admin can reassign (unchanged behaviour)
                $order->pandit_acceptance = 'rejected';
                $order->pandit_rejection_reason = $request->reason;
                $order->status = 'placed';
                $order->astrologer_id = null;
                $order->save();

                $order->logHistory('rejected', 'astrologer', $astrologerId, 'Pandit rejected booking. Reason: ' . $request->reason, 'placed');

                // Admin bell record (unchanged)
                DB::table('user_notifications')->insert([
                    'userId' => 1, // Admin user ID
                    'title' => 'Puja Booking Rejected by Pandit',
                    'description' => $astroName . ' declined order #' . $order->id . ' (' . $order->puja_name . '). Reason: ' . $request->reason . '. Please reassign.',
                    'notificationId' => null,
                    'createdBy' => 1,
                    'modifiedBy' => 1,
                    'notification_type' => 0,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);

                // Customer bell record (new): the Customer is told about the rejection
                DB::table('user_notifications')->insert([
                    'userId' => $order->user_id,
                    'title' => 'Puja Booking Update',
                    'description' => 'Your ' . $order->puja_name . ' booking has been rejected by ' . $astroName . '.',
                    'notificationId' => null,
                    'createdBy' => $order->user_id,
                    'modifiedBy' => $order->user_id,
                    'notification_type' => 0,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);

                \App\Services\PujaStatusNotifier::schedule((int) $order->id, 'reject', $astrologerId, $astroName);

                return [['status' => 200, 'message' => 'Puja booking declined. Admin has been notified for reassignment.', 'order' => $order], 200, null];
            });

            [$body, $http] = $result;
            if ($http >= 400) {
                Log::warning('respondPujaBooking refused', ['orderId' => $request->order_id, 'action' => $action, 'http' => $http]);
            }
            return response()->json($body, $http);

        } catch (\Exception $e) {
            return response()->json(['error' => false, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    /**
     * Authenticated Astrologer for Puja lifecycle endpoints (from the JWT via api.auth, never from the body).
     * @return array{0: ?object, 1: ?\Illuminate\Http\JsonResponse}
     */
    private function pujaActingAstrologer(Request $request, string $endpoint): array
    {
        $authUser = $request->attributes->get('authenticated_user') ?? Auth::guard('api')->user();
        if (!$authUser || empty($authUser->id)) {
            Log::warning($endpoint . ' refused: unauthenticated');
            return [null, response()->json(['message' => 'Unauthenticated', 'status' => 401], 401)];
        }
        $caller = DB::table('astrologers')->where('userId', $authUser->id)->first();
        if (!$caller) {
            Log::warning($endpoint . ' refused: caller is not an astrologer', ['userId' => $authUser->id]);
            return [null, response()->json(['error' => 'Only the assigned astrologer can update this booking.', 'status' => 403], 403)];
        }
        return [$caller, null];
    }

    /** Customer bell row + existing OneSignal push (unchanged content), OneSignal after commit. */
    private function pujaCustomerBellAndOneSignal(PujaOrder $order, string $custTitle, string $custDesc, string $logLabel): void
    {
        DB::table('user_notifications')->insert([
            'userId' => $order->user_id,
            'title' => $custTitle,
            'description' => $custDesc,
            'notificationId' => null,
            'createdBy' => $order->user_id,
            'modifiedBy' => $order->user_id,
            'notification_type' => 0,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $userId = $order->user_id;
        DB::afterCommit(function () use ($userId, $custTitle, $custDesc, $logLabel) {
            try {
                $userDevice = DB::table('user_device_details')->where('userId', $userId)->get();
                if ($userDevice && count($userDevice) > 0) {
                    $playerIds = $userDevice->pluck('subscription_id')->merge($userDevice->pluck('subscription_id_web'))->filter()->values()->toArray();
                    if (!empty($playerIds)) {
                        (new OneSignalService())->sendNotification($playerIds, [
                            'title' => $custTitle,
                            'body' => ['description' => $custDesc]
                        ]);
                    }
                }
            } catch (\Exception $ex) {
                Log::error($logLabel . ' notif error: ' . $ex->getMessage());
            }
        });
    }

    /**
     * Pandit starts the live Puja ceremony
     */
    public function startPujaCeremony(Request $request)
    {
        try {
            [$caller, $denied] = $this->pujaActingAstrologer($request, 'startPujaCeremony');
            if ($denied) {
                return $denied;
            }

            $validator = Validator::make($request->all(), [
                'order_id' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $astrologerId = (int) $caller->id;
            $astroName = \App\Support\PujaOrderPresenter::displayName($caller) ?? 'Pandit';

            [$body, $http, $order] = DB::transaction(function () use ($request, $astrologerId, $astroName) {
                $order = PujaOrder::whereKey($request->order_id)->lockForUpdate()->first();
                if (!$order) {
                    return [['error' => 'Puja order not found.', 'status' => 404], 404, null];
                }
                if ((int) $order->getRawOriginal('astrologer_id') !== $astrologerId) {
                    Log::warning('startPujaCeremony refused: astrologer not assigned to order', ['orderId' => $order->id, 'astrologerId' => $astrologerId]);
                    return [['error' => 'Only the assigned astrologer can start this Puja.', 'status' => 403], 403, null];
                }

                $status = (string) $order->getRawOriginal('status');
                if ($status === 'in_progress') {
                    // Repeated start: no state change, no notification.
                    return [['status' => 200, 'message' => 'Puja ceremony already started.', 'order' => $order], 200, $order];
                }
                if ($status !== 'confirmed') {
                    return [['error' => 'This Puja cannot be started (status: ' . \App\Support\PujaOrderPresenter::bookingStatus($order) . ').', 'status' => 409], 409, null];
                }

                $order->status = 'in_progress';
                $order->actual_start_time = Carbon::now();
                $order->save();

                $order->logHistory('started', 'astrologer', $order->astrologer_id, 'Pandit commenced the live Puja ceremony.', 'in_progress');

                // Notify Customer to join broadcast (existing bell + OneSignal, unchanged text)
                try {
                    $this->pujaCustomerBellAndOneSignal($order, 'Puja Ceremony Started Live!', 'Your Puja (' . $order->puja_name . ') has begun live. Tap to join the ceremony.', 'Start ceremony');
                } catch (\Exception $ex) {
                    Log::error('Start ceremony notif error: ' . $ex->getMessage());
                }

                \App\Services\PujaStatusNotifier::schedule((int) $order->id, 'start', $astrologerId, $astroName);

                return [['status' => 200, 'message' => 'Puja ceremony started.', 'order' => $order], 200, $order];
            });

            if ($http >= 400) {
                return response()->json($body, $http);
            }
            $body['broadcast_url'] = $order->Pujabroadcast($order->user_id, false);
            return response()->json($body, 200);

        } catch (\Exception $e) {
            return response()->json(['error' => false, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }

    /**
     * Pandit uploads completion proof (photos, videos, notes)
     */
    public function uploadPujaProof(Request $request)
    {
        try {
            [$caller, $denied] = $this->pujaActingAstrologer($request, 'uploadPujaProof');
            if ($denied) {
                return $denied;
            }

            $validator = Validator::make($request->all(), [
                'order_id' => 'required',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $astrologerId = (int) $caller->id;
            $astroName = \App\Support\PujaOrderPresenter::displayName($caller) ?? 'Pandit';

            $order = PujaOrder::find($request->order_id);
            if (!$order) {
                return response()->json(['error' => 'Puja order not found.', 'status' => 404], 404);
            }
            if ((int) $order->getRawOriginal('astrologer_id') !== $astrologerId) {
                Log::warning('uploadPujaProof refused: astrologer not assigned to order', ['orderId' => $order->id, 'astrologerId' => $astrologerId]);
                return response()->json(['error' => 'Only the assigned astrologer can upload proof for this Puja.', 'status' => 403], 403);
            }
            // Eligibility checked before any file is stored (re-checked under lock below).
            if (!in_array((string) $order->getRawOriginal('status'), ['in_progress', 'confirmed', 'completed'], true)) {
                return response()->json(['error' => 'Proof cannot be uploaded for this Puja (status: ' . \App\Support\PujaOrderPresenter::bookingStatus($order) . ').', 'status' => 409], 409);
            }

            $uploadedPhotos = [];
            $uploadedVideos = [];

            // Existing proofs
            if (!empty($order->completion_photos)) {
                $uploadedPhotos = is_array($order->completion_photos) ? $order->completion_photos : (json_decode($order->completion_photos, true) ?: []);
                $uploadedPhotos = array_map(function($p) {
                    return (str_starts_with($p, 'http') || str_starts_with($p, 'public/')) ? $p : 'public/' . ltrim($p, '/');
                }, $uploadedPhotos);
            }
            if (!empty($order->completion_videos)) {
                $uploadedVideos = is_array($order->completion_videos) ? $order->completion_videos : (json_decode($order->completion_videos, true) ?: []);
                $uploadedVideos = array_map(function($v) {
                    return (str_starts_with($v, 'http') || str_starts_with($v, 'public/')) ? $v : 'public/' . ltrim($v, '/');
                }, $uploadedVideos);
            }

            $destinationPath = public_path('storage/uploads/puja_proofs');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            // Handle uploaded file photos
            if ($request->hasFile('photos')) {
                $files = $request->file('photos');
                if (!is_array($files)) $files = [$files];
                foreach ($files as $file) {
                    if ($file->isValid()) {
                        $filename = 'proof_' . $order->id . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
                        $file->move($destinationPath, $filename);
                        $uploadedPhotos[] = 'public/storage/uploads/puja_proofs/' . $filename;
                    }
                }
            }

            // Handle base64 photos if provided
            if ($request->has('base64_photos')) {
                $base64List = $request->base64_photos;
                if (!is_array($base64List)) $base64List = [$base64List];
                foreach ($base64List as $b64) {
                    if (!empty($b64)) {
                        $clean = preg_replace('#^data:image/\w+;base64,#i', '', $b64);
                        $filename = 'proof_' . $order->id . '_' . time() . '_' . Str::random(6) . '.png';
                        file_put_contents($destinationPath . '/' . $filename, base64_decode($clean));
                        $uploadedPhotos[] = 'public/storage/uploads/puja_proofs/' . $filename;
                    }
                }
            }

            // Handle video files
            if ($request->hasFile('videos')) {
                $vFiles = $request->file('videos');
                if (!is_array($vFiles)) $vFiles = [$vFiles];
                foreach ($vFiles as $vFile) {
                    if ($vFile->isValid()) {
                        $vname = 'proof_vid_' . $order->id . '_' . time() . '_' . Str::random(6) . '.' . $vFile->getClientOriginalExtension();
                        $vFile->move($destinationPath, $vname);
                        $uploadedVideos[] = 'public/storage/uploads/puja_proofs/' . $vname;
                    }
                }
            }

            // Handle video URLs
            if ($request->has('video_urls')) {
                $vUrls = $request->video_urls;
                if (!is_array($vUrls)) $vUrls = [$vUrls];
                foreach ($vUrls as $url) {
                    if (!empty($url)) $uploadedVideos[] = $url;
                }
            }

            [$body, $http] = DB::transaction(function () use ($request, $astrologerId, $astroName, $uploadedPhotos, $uploadedVideos) {
                $order = PujaOrder::whereKey($request->order_id)->lockForUpdate()->first();
                if (!$order || (int) $order->getRawOriginal('astrologer_id') !== $astrologerId) {
                    return [['error' => 'Only the assigned astrologer can upload proof for this Puja.', 'status' => 403], 403];
                }
                $status = (string) $order->getRawOriginal('status');
                if (!in_array($status, ['in_progress', 'confirmed', 'completed'], true)) {
                    return [['error' => 'Proof cannot be uploaded for this Puja (status: ' . \App\Support\PujaOrderPresenter::bookingStatus($order) . ').', 'status' => 409], 409];
                }
                $firstCompletion = $status !== 'completed';

                $order->completion_photos = json_encode(array_values(array_unique($uploadedPhotos)));
                $order->completion_videos = json_encode(array_values(array_unique($uploadedVideos)));
                if ($request->filled('notes')) {
                    $order->completion_notes = $request->notes;
                }
                $order->proof_uploaded_at = Carbon::now();
                if ($firstCompletion) {
                    $order->actual_end_time = Carbon::now();
                    $order->status = 'completed';
                    $order->puja_order_status = 'completed';
                    $order->is_puja_approved = 'approved';
                }
                $order->save();

                $order->logHistory('proof_uploaded', 'astrologer', $order->astrologer_id, 'Completion proof and photos uploaded.', 'completed');

                if ($firstCompletion) {
                    $netPujaPrice = (float) ($order->order_price ?? $order->package_price ?? max(0, (float) ($order->order_total_price ?? 0) - (float) ($order->gst_amount ?? 0)));
                    $cashbackSpent = \Illuminate\Support\Facades\Schema::hasTable('wallet_ledger')
                        ? (float) \App\Models\WalletLedger::where('service_type', 'puja')
                            ->where('reference_id', (int) $order->id)
                            ->where('transaction_type', 'cashback_spend')
                            ->sum('amount')
                        : 0.0;
                    $eligiblePujaAmount = max(0.0, $netPujaPrice - $cashbackSpent);
                    \App\Services\CashbackService::creditForService(
                        (int) $order->user_id,
                        'puja',
                        (int) $order->id,
                        $eligiblePujaAmount
                    );

                    // Notify Customer (existing bell + OneSignal, unchanged text) and FCM type 32 — first completion only
                    try {
                        $this->pujaCustomerBellAndOneSignal($order, 'Puja Completed & Proof Uploaded', 'Your Puja (' . $order->puja_name . ') is complete! You can view sacred photos and proof in your booking details.', 'Proof uploaded');
                    } catch (\Exception $ex) {
                        Log::error('Proof uploaded notif error: ' . $ex->getMessage());
                    }
                    \App\Services\PujaStatusNotifier::schedule((int) $order->id, 'complete', $astrologerId, $astroName);
                }

                return [[
                    'status' => 200,
                    'message' => 'Puja completion proof uploaded successfully.',
                    'order' => $order
                ], 200];
            });

            return response()->json($body, $http);

        } catch (\Exception $e) {
            return response()->json(['error' => false, 'message' => $e->getMessage(), 'status' => 500], 500);
        }
    }
}
