<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\Astrologer;
use App\Models\Puja;
use App\Models\PujaCategory;
use App\Models\PujaSubCategory;
use App\Models\PujaOrder;
use App\Models\Pujapackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use App\Services\FCMService;
use App\Services\OneSignalService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Str;
use App\Helpers\StorageHelper;
use Illuminate\Support\Facades\Storage;



define('LOGINPATH', '/admin/login');

class PujaController extends Controller
{
    public function __construct()
    {
        $this->middleware(\App\Http\Middleware\EnsureAdminPanelLogin::class)
            ->only(['PujaOrderupdate', 'confirmOrder', 'rescheduleOrder', 'cancelOrder', 'getOrderDetails']);
    }


    public $limit = 15;
    public $paginationStart;
    public $path;
    public function AddPuja()
    {
        $pujaCategory= PujaCategory :: all();
        $pujaSubCategory= PujaSubCategory :: all();
        $packages= Pujapackage :: all();

        $currency = DB::table('systemflag')
        ->where('name', 'CurrencySymbol')
        ->select('value')
        ->first();

        return view('pages.add-puja',compact('pujaCategory','packages','currency','pujaSubCategory'));
    }
      #---------------------------------------------------------------------------------------------------------
      public function getPujaList(Request $request)
      {
          try {
              if (Auth::guard('web')->check()) {
                  $page = $request->page ?? 1;
                  $paginationStart = ($page - 1) * $this->limit;

                  $query = Puja::query()->where('created_by','admin');

                  $userCount = $query->count();
                  $totalPages = ceil($userCount / $this->limit);
                  $totalRecords = $userCount;
                  $start = ($this->limit * ($page - 1)) + 1;
                  $end = min(($this->limit * $page), $totalRecords);

                  $pujalist = $query->skip($paginationStart)
                                     ->take($this->limit)
                                     ->get();
                  return view('pages.puja-list', compact('pujalist',  'totalPages', 'totalRecords', 'start', 'end', 'page'));
              } else {
                  return redirect(LOGINPATH);
              }
          } catch (Exception $e) {
              return dd($e->getMessage());
          }
      }
      #---------------------------------------------------------------------------------------------------------------------------

public function store(Request $request)
{
    try {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'category_id' => 'required|integer',
            'place' => 'required|string|max:255',
            'puja_images' => 'required',
            'package_id' => 'required',
            'puja_start_datetime' => 'nullable',
            'puja_duration' => 'nullable',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput()->with('error', 'Please fix the errors below.');
        }
        // Prepare puja_benefits as JSON
        $benefits = [];
        if ($request->has('benefit_title') && $request->has('benefit_description')) {
            foreach ($request->benefit_title as $index => $title) {
                $description = $request->benefit_description[$index] ?? '';
                if ($title) {
                    $benefits[] = [
                        'title' => $title,
                        'description' => $description,
                    ];
                }
            }
        }
        // Handle file upload with StorageHelper
        $imagePaths = [];
        if ($request->hasFile('puja_images')) {
            foreach ($request->file('puja_images') as $file) {
                $imageContent = file_get_contents($file->getRealPath());
                $extension = $file->getClientOriginalExtension() ?? 'png';
                $imageName = 'puja_' . time() . rand() . '.' . $extension;

                try {
                    $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'puja_images');
                    $imagePaths[] = $path;
                } catch (Exception $ex) {
                    return redirect()->back()->with('error', $ex->getMessage());
                }
            }
        }
        $slug = Str::slug($request->title, '-');
        $originalSlug = $slug;
        $counter = 1;
        while (DB::table('pujas')->where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        $pujaStartDatetime = $request->puja_start_datetime ? Carbon::parse($request->puja_start_datetime) : null;
        $pujaEndDatetime = $pujaStartDatetime && $request->puja_duration ? $pujaStartDatetime->copy()->addMinutes($request->puja_duration) : null;
        if (Auth::guard('web')->check()) {
            Puja::create([
                'category_id' => $request->category_id,
                'sub_category_id' => $request->sub_category_id,
                'puja_title' => $request->title,
                'slug' => $slug,
                'puja_subtitle' => $request->subtitle,
                'puja_place' => $request->place,
                'long_description' => $request->description,
                'puja_benefits' => $benefits,
                'puja_images' => $imagePaths,
                'package_id' => $request->package_id,
                'puja_start_datetime' => $pujaStartDatetime,
                'puja_duration' => $request->puja_duration,
                'puja_end_datetime' => $pujaEndDatetime,
                'created_by' => 'admin',
                'isAdminApproved' => 'Approved',
            ]);
        } else {
            return redirect(LOGINPATH);
        }

    } catch (Exception $e) {
        return dd($e->getMessage());
    }

    return redirect()->route('puja-list')->with('success', 'Puja package added successfully!');
}

#------------------------------------------------------------

    public function update(Request $request, $id)
    {
        try {
            $validator = Validator::make($request->all(), [
                'title' => 'nullable|string|max:255',
                'subtitle' => 'nullable|string|max:255',
                'category_id' => 'nullable|integer',
                'package_id' => 'nullable',
                'place' => 'nullable|string|max:255',
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->getMessageBag()->toArray(),
                ]);
            }
    
            $puja = Puja::findOrFail($id);
    
            // Prepare puja_benefits as JSON
            $benefits = [];
            if ($request->has('benefit_title') && $request->has('benefit_description')) {
                foreach ($request->benefit_title as $index => $title) {
                    $description = $request->benefit_description[$index] ?? '';
                    if ($title) {
                        $benefits[] = [
                            'title' => $title,
                            'description' => $description,
                        ];
                    }
                }
            }
    
            // Handle file upload with StorageHelper
            $imagePaths = $request->input('existing_images', []); // keep existing images
    
            if ($request->hasFile('old_images')) {
                foreach ($request->file('old_images') as $file) {
                    $imageContent = file_get_contents($file->getRealPath());
                    $extension = $file->getClientOriginalExtension() ?? 'png';
                    $imageName = 'puja_' . time() . rand() . '.' . $extension;
    
                    try {
                        $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'puja_images');
                        $imagePaths[] = $path;
                    } catch (Exception $ex) {
                        return response()->json(['error' => $ex->getMessage()]);
                    }
                }
            }
    
            if ($request->hasFile('puja_images')) {
                foreach ($request->file('puja_images') as $file) {
                    $imageContent = file_get_contents($file->getRealPath());
                    $extension = $file->getClientOriginalExtension() ?? 'png';
                    $imageName = 'puja_' . time() . rand() . '.' . $extension;
    
                    try {
                        $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'puja_images');
                        $imagePaths[] = $path;
                    } catch (Exception $ex) {
                        return response()->json(['error' => $ex->getMessage()]);
                    }
                }
            }
    
            if (Auth::guard('web')->check()) {
                $slug = $request->title ? Str::slug($request->title, '-') : $puja->slug;
                $originalSlug = $slug;
                $counter = 1;
                while (DB::table('pujas')->where('slug', $slug)->where('id', '!=', $id)->exists()) {
                    $slug = $originalSlug . '-' . $counter;
                    $counter++;
                }
    
                // If no date is submitted (field is blank or removed), save NULL so puja shows without time limit
                $pujaStartDatetime = $request->filled('puja_start_datetime') ? Carbon::parse($request->puja_start_datetime) : null;
                $pujaEndDatetime = $pujaStartDatetime && $request->filled('puja_duration') ? $pujaStartDatetime->copy()->addMinutes($request->puja_duration) : null;
    
                $puja->update([
                    'category_id' => $request->category_id ?? $puja->category_id,
                    'sub_category_id' => $request->sub_category_id ?? $puja->sub_category_id,
                    'puja_title' => $request->title ?? $puja->puja_title,
                    'slug' => $slug,
                    'puja_subtitle' => $request->subtitle ?? $puja->puja_subtitle,
                    'puja_place' => $request->place ?? $puja->puja_place,
                    'long_description' => $request->description ?? $puja->long_description,
                    'puja_benefits' => $benefits ?: $puja->puja_benefits,
                    'puja_images' => $imagePaths,
                    'package_id' => $request->package_id ?? $puja->package_id,
                    'puja_start_datetime' => $pujaStartDatetime,
                    'puja_duration' => $request->puja_duration ?? $puja->puja_duration,
                    'puja_end_datetime' => $pujaEndDatetime,
                ]);
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    
        return redirect()->route('puja-list')->with('success', 'Puja package updated successfully!');
    }





        #------------------------------------------------------------------------------------------------------------------------------

        public function editpuja($id)
        {
            $puja = Puja::findOrFail($id);
            $pujaCategory = PujaCategory::all();
            $pujaSubCategory= PujaSubCategory :: all();
            $packages = Pujapackage::all();

            return view('pages.add-puja', compact('puja', 'pujaCategory', 'packages','pujaSubCategory'));
        }

        #-------------------------------------------------------------------------------------------------------------------------

        public function viewpuja($id)
        {
            $puja = Puja::findOrFail($id);
            $pujaCategory = PujaCategory::all();
            $pujaSubCategory= PujaSubCategory :: all();
            $packages = Pujapackage::all();

            return view('pages.view-puja', compact('puja', 'pujaCategory', 'packages','pujaSubCategory'));
        }


        #--------------------------------------------------------------------------------------------------------------------------

        public function PujaStatus(Request $request)
        {
            try {
                $pujastatus = Puja::find($request->status_id);
                if (Auth::guard('web')->check()) {
                    $pujastatus->puja_status = !$pujastatus->puja_status;
                    $pujastatus->update();
                    return redirect()->route('puja-list');
                } else {
                    return redirect(LOGINPATH);
                }
            } catch (Exception $e) {
                return dd($e->getMessage());
            }
        }

        #----------------------------------------------------------------------------------------------------------------------------------

        public function deletePuja(Request $request)
        {
            try {
                if (Auth::guard('web')->check()) {
                    $Puja = Puja::find($request->del_id);

                    if ($Puja) {
                        $image = $Puja->puja_images;
                        if($image){
                            // $length = count($image);
                            // for ($i = 0; $i < $length; $i++) {
                            //     unlink(($image[$i]));
                            // }
                             foreach ($image as $img) {

        \App\Helpers\MediaStorage::delete($img);
    }
                        }

                        $Puja->delete();
                    } else {
                        return redirect(LOGINPATH);
                    }
                    return redirect()->back();
                } else {
                    return redirect(LOGINPATH);
                }
            } catch (Exception $e) {
                return dd($e->getMessage());
            }
        }

        #-----------------------------------------------------------------------------------------------------------------------------------------

        private function sendNotificationToUser($userId, $title, $description)
        {
            try {
                DB::table('user_notifications')->insert([
                    'userId' => $userId,
                    'title' => $title,
                    'description' => $description,
                    'notificationId' => null,
                    'createdBy' => $userId,
                    'modifiedBy' => $userId,
                    'notification_type' => 0,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);

                $deviceDetails = DB::table('user_device_details')->where('userId', $userId)->get();
                if ($deviceDetails->isNotEmpty()) {
                    $playerIds = $deviceDetails->pluck('subscription_id')->merge($deviceDetails->pluck('subscription_id_web'))->filter()->values()->toArray();
                    if (!empty($playerIds)) {
                        $oneSignalService = new OneSignalService();
                        $oneSignalService->sendNotification($playerIds, [
                            'title' => $title,
                            'body' => ['description' => $description],
                        ]);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Admin PujaController user notification error: ' . $e->getMessage());
            }
        }

        private function sendNotificationToAstrologer($astrologerId, $title, $description)
        {
            try {
                $astrologer = DB::table('astrologers')->where('id', $astrologerId)->first();
                if (!$astrologer) return;

                DB::table('user_notifications')->insert([
                    'userId' => $astrologer->userId,
                    'title' => $title,
                    'description' => $description,
                    'notificationId' => null,
                    'createdBy' => $astrologer->userId,
                    'modifiedBy' => $astrologer->userId,
                    'notification_type' => 0,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]);

                $deviceDetails = DB::table('user_device_details')->where('userId', $astrologer->userId)->get();
                if ($deviceDetails->isNotEmpty()) {
                    $playerIds = $deviceDetails->pluck('subscription_id')->merge($deviceDetails->pluck('subscription_id_web'))->filter()->values()->toArray();
                    if (!empty($playerIds)) {
                        $oneSignalService = new OneSignalService();
                        $oneSignalService->sendNotification($playerIds, [
                            'title' => $title,
                            'body' => ['description' => $description],
                        ]);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Admin PujaController astrologer notification error: ' . $e->getMessage());
            }
        }

        public function getPujaOrderList(Request $request)
        {
            try {
                if (Auth::guard('web')->check()) {
                    $page = $request->page ?? 1;
                    $paginationStart = ($page - 1) * $this->limit;

                    $query = PujaOrder::with(['user', 'astrologer', 'puja', 'package', 'histories', 'orderAddress']);

                    // Date filter
                    $from_date = $request->from_date ?? null;
                    $to_date = $request->to_date ?? null;

                    if ($from_date && $to_date) {
                        $query->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
                    } elseif ($from_date) {
                        $query->where('created_at', '>=', $from_date . ' 00:00:00');
                    } elseif ($to_date) {
                        $query->where('created_at', '<=', $to_date . ' 23:59:59');
                    }

                    // Status filter
                    $currentStatus = $request->status ?? 'all';
                    if ($currentStatus && $currentStatus !== 'all') {
                        $query->where(function($q) use ($currentStatus) {
                            $q->where('status', $currentStatus)
                              ->orWhere('puja_order_status', $currentStatus);
                        });
                    }

                    // Search filter (puja_name, package_name, id, address_number, user)
                    $search = $request->search ?? null;
                    if ($search) {
                        $query->where(function($q) use ($search) {
                            $q->where('id', 'like', "%{$search}%")
                              ->orWhere('puja_name', 'like', "%{$search}%")
                              ->orWhere('package_name', 'like', "%{$search}%")
                              ->orWhere('address_number', 'like', "%{$search}%")
                              ->orWhereHas('user', function($uq) use ($search) {
                                  $uq->where('name', 'like', "%{$search}%")
                                     ->orWhere('contactNo', 'like', "%{$search}%");
                              });
                        });
                    }

                    $totalRecords = $query->count();
                    $totalPages = ceil($totalRecords / $this->limit);
                    $start = $totalRecords > 0 ? ($this->limit * ($page - 1)) + 1 : 0;
                    $end = min(($this->limit * $page), $totalRecords);

                    $pujaOrderlist = $query->orderBy('id', 'desc')
                        ->skip($paginationStart)
                        ->take($this->limit)
                        ->get();

                    $pujaOrderlist->each(function($o) {
                        $o->enrichWithFormAndCustomerDetails();
                    });

                    // Status counts for tabs
                    $statusCounts = [
                        'all' => PujaOrder::count(),
                        'placed' => PujaOrder::where(function($q){ $q->where('status', 'placed')->orWhere('puja_order_status', 'placed'); })->count(),
                        'assigned_to_pandit' => PujaOrder::where(function($q){ $q->where('status', 'assigned_to_pandit')->orWhere('puja_order_status', 'assigned_to_pandit'); })->count(),
                        'confirmed' => PujaOrder::where(function($q){ $q->where('status', 'confirmed')->orWhere('puja_order_status', 'confirmed'); })->count(),
                        'in_progress' => PujaOrder::where(function($q){ $q->where('status', 'in_progress')->orWhere('puja_order_status', 'in_progress'); })->count(),
                        'completed' => PujaOrder::where(function($q){ $q->where('status', 'completed')->orWhere('puja_order_status', 'completed'); })->count(),
                        'cancelled' => PujaOrder::where(function($q){ $q->where('status', 'cancelled')->orWhere('puja_order_status', 'cancelled'); })->count(),
                    ];

                    $astrologers = Astrologer::where('isVerified', 1)
                        ->where('isActive', 1)
                        ->where('isDelete', 0)
                        ->get();

                    $currency = DB::table('systemflag')
                        ->where('name', 'currencySymbol')
                        ->select('value')
                        ->first();

                    return view('pages.puja-order', compact(
                        'pujaOrderlist', 'totalPages', 'totalRecords', 'start', 'end', 'page',
                        'currency', 'astrologers', 'from_date', 'to_date', 'currentStatus', 'statusCounts', 'search'
                    ));
                } else {
                    return redirect(LOGINPATH);
                }
            } catch (Exception $e) {
                return dd($e->getMessage());
            }
        }

        #------------------------------------------------------------------------------------------------------------------------------------------------------

        public function PujaOrderupdate(Request $request)
        {
            $validator = Validator::make($request->all(), [
                'puja_order_id' => 'required|integer',
                'astrologer_id' => 'required|integer',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first(), 'success' => false], 422);
            }

            $pujaOrder = PujaOrder::find($request->puja_order_id);

            if ($pujaOrder) {
                $pujaOrder->astrologer_id = $request->astrologer_id;
                $pujaOrder->status = 'assigned_to_pandit';
                $pujaOrder->pandit_acceptance = 'pending';
                $pujaOrder->pandit_accepted_at = null;
                $pujaOrder->pandit_rejection_reason = null;
                $pujaOrder->save();

                $astrologer = Astrologer::find($request->astrologer_id);
                $astroName = $astrologer ? $astrologer->name : 'Pandit';

                $pujaOrder->logHistory('assigned_to_pandit', 'admin', Auth::guard('web')->id(), "Assigned to {$astroName} (ID: {$request->astrologer_id}) by Admin", 'assigned_to_pandit');

                // Send notification to Astrologer
                $this->sendNotificationToAstrologer($request->astrologer_id, 'New Puja Assignment', "Puja booking #{$pujaOrder->id} ({$pujaOrder->puja_name}) has been assigned to you. Please review and accept/reject.");

                // Send notification to User
                $this->sendNotificationToUser($pujaOrder->user_id, 'Pandit Assigned', "Pandit {$astroName} has been assigned for your Puja '{$pujaOrder->puja_name}'.");

                return response()->json(['message' => 'Puja order updated and pandit assigned successfully!', 'success' => true]);
            }

            return response()->json(['message' => 'Puja order not found.', 'success' => false], 404);
        }

        #------------------------------------------------------------------------------------------------------------------------------------------------------

        public function confirmOrder(Request $request)
        {
            $validator = Validator::make($request->all(), [
                'puja_order_id' => 'required|integer',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first(), 'success' => false], 422);
            }

            $order = PujaOrder::find($request->puja_order_id);
            if (!$order) {
                return response()->json(['message' => 'Puja order not found.', 'success' => false], 404);
            }

            $previousStatus = (string) $order->getRawOriginal('status');

            $order->status = 'confirmed';
            $order->puja_order_status = 'confirmed';
            $order->pandit_acceptance = 'accepted';
            $order->pandit_accepted_at = Carbon::now();
            $order->save();

            $order->logHistory('confirmed', 'admin', Auth::guard('web')->id(), 'Booking confirmed by Admin override', 'confirmed');

            // Customer FCM (type 32, puja_accepted) — only with an assigned Astrologer and not for a cancelled/completed
            // order. Sent after commit; deduplicated with an Astrologer's own acceptance (same order/action/astrologer).
            $assignedAstrologerId = (int) $order->getRawOriginal('astrologer_id');
            if ($assignedAstrologerId > 0 && !in_array($previousStatus, ['cancelled', 'completed'], true)) {
                $assignedAstrologer = DB::table('astrologers')->where('id', $assignedAstrologerId)->first(['id', 'name', 'displayName']);
                if ($assignedAstrologer) {
                    \App\Services\PujaStatusNotifier::schedule((int) $order->id, 'accept', $assignedAstrologerId, \App\Support\PujaOrderPresenter::displayName($assignedAstrologer));
                }
            }

            $this->sendNotificationToUser($order->user_id, 'Puja Confirmed', "Your Puja booking #{$order->id} ({$order->puja_name}) has been confirmed.");
            if ($order->astrologer_id) {
                $this->sendNotificationToAstrologer($order->astrologer_id, 'Puja Confirmed', "Puja booking #{$order->id} ({$order->puja_name}) is confirmed.");
            }

            return response()->json(['message' => 'Puja booking confirmed successfully!', 'success' => true]);
        }

        #------------------------------------------------------------------------------------------------------------------------------------------------------

        public function rescheduleOrder(Request $request)
        {
            $validator = Validator::make($request->all(), [
                'puja_order_id' => 'required|integer',
                'puja_start_datetime' => 'required',
                'puja_end_datetime' => 'nullable',
                'reason' => 'nullable|string|max:500',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first(), 'success' => false], 422);
            }

            $order = PujaOrder::find($request->puja_order_id);
            if (!$order) {
                return response()->json(['message' => 'Puja order not found.', 'success' => false], 404);
            }

            $oldStart = $order->puja_start_datetime;
            $newStart = Carbon::parse($request->puja_start_datetime)->format('Y-m-d H:i:s');
            $duration = (int)($order->puja_duration ?: 45);
            $newEnd = $request->puja_end_datetime ? Carbon::parse($request->puja_end_datetime)->format('Y-m-d H:i:s') : Carbon::parse($newStart)->addMinutes($duration)->format('Y-m-d H:i:s');

            $order->puja_start_datetime = $newStart;
            $order->puja_end_datetime = $newEnd;
            $order->save();

            $notes = "Rescheduled by Admin from {$oldStart} to {$newStart}. Reason: " . ($request->reason ?? 'Schedule change');
            $order->logHistory('rescheduled', 'admin', Auth::guard('web')->id(), $notes);

            $this->sendNotificationToUser($order->user_id, 'Puja Rescheduled', "Your Puja booking #{$order->id} has been rescheduled to " . Carbon::parse($newStart)->format('d M Y, h:i A'));
            if ($order->astrologer_id) {
                $this->sendNotificationToAstrologer($order->astrologer_id, 'Puja Rescheduled', "Puja booking #{$order->id} has been rescheduled to " . Carbon::parse($newStart)->format('d M Y, h:i A'));
            }

            return response()->json(['message' => 'Puja booking rescheduled successfully!', 'success' => true]);
        }

        #------------------------------------------------------------------------------------------------------------------------------------------------------

        public function cancelOrder(Request $request)
        {
            $validator = Validator::make($request->all(), [
                'puja_order_id' => 'required|integer',
                'reason' => 'required|string|max:500',
                'refund_type' => 'required|in:wallet,manual,none',
                'refund_amount' => 'nullable|numeric|min:0',
            ]);
            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first(), 'success' => false], 422);
            }

            $order = PujaOrder::find($request->puja_order_id);
            if (!$order) {
                return response()->json(['message' => 'Puja order not found.', 'success' => false], 404);
            }

            if (in_array(strtolower($order->status), ['completed', 'cancelled'])) {
                return response()->json(['message' => 'Cannot cancel an order that is already ' . $order->status, 'success' => false], 400);
            }

            $refundAmount = $request->filled('refund_amount') ? (float)$request->refund_amount : (float)$order->order_total_price;
            if ($refundAmount < 0) {
                $refundAmount = 0;
            }

            if ($request->refund_type == 'wallet' && $refundAmount > 0) {
                \App\Services\WalletBalanceService::credit(
                    (int) $order->user_id,
                    $refundAmount,
                    'customer',
                    'refund',
                    'puja',
                    (int) $order->id,
                    'Puja #' . $order->id . ' cancelled refund',
                    'puja_refund:' . $order->id
                );
                $isFullPujaRefund = $refundAmount >= (float) ($order->order_total_price ?? 0);
                \App\Services\CashbackService::reverseForRefund('puja', (int) $order->id, $refundAmount, $isFullPujaRefund);

                $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();
                DB::table('wallettransaction')->insert([
                    'userId' => $order->user_id,
                    'amount' => $refundAmount,
                    'isCredit' => true,
                    'transactionType' => 'pujaRefund',
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate ? $inr_usd_conv_rate->value : 1,
                ]);
                $order->puja_refund_status = 1;
                $order->refund_amount = $refundAmount;
                $order->refund_method = 'wallet';
            } elseif ($request->refund_type == 'manual' && $refundAmount > 0) {
                $isFullPujaRefund = $refundAmount >= (float) ($order->order_total_price ?? 0);
                \App\Services\CashbackService::reverseForRefund('puja', (int) $order->id, $refundAmount, $isFullPujaRefund);
                $order->puja_refund_status = 1;
                $order->refund_amount = $refundAmount;
                $order->refund_method = 'manual';
            }

            $order->status = 'cancelled';
            $order->puja_order_status = 'cancelled';
            $order->cancelled_by = 'admin';
            $order->cancellation_reason = $request->reason;
            $order->cancelled_at = Carbon::now();
            $order->save();

            $logNote = "Cancelled by Admin. Reason: {$request->reason}. Refund: {$order->refund_method} (₹{$refundAmount})";
            $order->logHistory('cancelled', 'admin', Auth::guard('web')->id(), $logNote, 'cancelled');

            $this->sendNotificationToUser($order->user_id, 'Puja Cancelled', "Your Puja booking #{$order->id} has been cancelled by Admin. Reason: {$request->reason}.");
            if ($order->astrologer_id) {
                $this->sendNotificationToAstrologer($order->astrologer_id, 'Puja Cancelled', "Puja booking #{$order->id} was cancelled by Admin.");
            }

            return response()->json(['message' => 'Puja booking cancelled and refund processed successfully!', 'success' => true]);
        }

        #------------------------------------------------------------------------------------------------------------------------------------------------------

        public function getOrderDetails(Request $request, $id)
        {
            $order = PujaOrder::with(['user', 'astrologer', 'puja', 'package', 'histories'])->find($id);
            if (!$order) {
                return response()->json(['message' => 'Puja order not found.', 'success' => false], 404);
            }

            $formatMediaUrl = function($path) {
                if (empty($path)) return '';
                if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) {
                    if (str_contains($path, '/storage/uploads/') && !str_contains($path, '/public/storage/uploads/')) {
                        return str_replace('/storage/uploads/', '/public/storage/uploads/', $path);
                    }
                    return $path;
                }
                $clean = ltrim($path, '/');
                if (!\Illuminate\Support\Str::startsWith($clean, 'public/')) {
                    $clean = 'public/' . $clean;
                }
                return asset($clean);
            };

            $photos = !empty($order->completion_photos) ? (is_array($order->completion_photos) ? $order->completion_photos : json_decode($order->completion_photos, true)) : [];
            $order->completion_photos = array_map($formatMediaUrl, $photos ?: []);

            $videos = !empty($order->completion_videos) ? (is_array($order->completion_videos) ? $order->completion_videos : json_decode($order->completion_videos, true)) : [];
            $order->completion_videos = array_map($formatMediaUrl, $videos ?: []);

            $order->payment_status = $order->payment_status ?: 'Paid';
            $order->refund_status = $order->refund_status ?: ($order->puja_refund_status ? 'Refunded' : 'Not Applicable');

            $broadcastLink = null;
            try {
                $broadcastLink = $order->Pujabroadcast($order->user_id, false);
            } catch (\Exception $e) {}

            return response()->json([
                'success' => true,
                'order' => $order,
                'broadcast_url' => $broadcastLink,
            ]);
        }



        public function pujaRecommend(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;

                $pujarecommend = DB::table('puja_recommends')
                ->join('users', 'users.id', 'puja_recommends.userId')
                ->join('astrologers', 'astrologers.id', 'puja_recommends.astrologerId')
                ->join('pujas', 'pujas.id', 'puja_recommends.puja_id')
                ->select(
                    'users.name as userName',
                    'puja_recommends.*',
                    'astrologers.name as astrologerName',
                    'pujas.puja_title',
                    'pujas.puja_images',

                )
                ->orderBy('puja_recommends.id', 'DESC')
                ->skip($paginationStart)
                ->take($this->limit)
                ->get();

                // dd( $pujarecommend );

                $totalRecords = $pujarecommend->count();

                $totalPages = ceil($totalRecords / $this->limit);
                $page = min($page, $totalPages);

                $start = ($this->limit * ($page - 1)) + 1;
                $end = min($this->limit * $page, $totalRecords);

                return view('pages.puja-recommends', compact('pujarecommend', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    // Get Astrologer Puja

    public function getAstrologerPuja(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ?? 1;
                $paginationStart = ($page - 1) * $this->limit;
                $searchString = $request->searchString ?? null;


                $query = Puja::query()->where('created_by','astrologer')->orderBy('id','DESC');


                if ($searchString) {
                    $query->where(function ($query) use ($searchString) {
                        $query
                            ->orWhereHas('astrologerRelation', function ($q) use ($searchString) {
                                $q->where('name', 'LIKE', '%' . $searchString . '%');
                            });
                    });
                }
                $userCount = $query->count();
                $totalPages = ceil($userCount / $this->limit);
                $totalRecords = $userCount;
                $start = ($this->limit * ($page - 1)) + 1;
                $end = min(($this->limit * $page), $totalRecords);

                $pujalist = $query->skip($paginationStart)
                                   ->take($this->limit)
                                   ->get();
                                //    dd($pujalist);
                return view('pages.astrologer-puja-list', compact('pujalist', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect(LOGINPATH);
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function adminPujaApproveStatus(Request $request)
    {
        $eid = $request->filed_id;
        $puja = Puja::find($eid);
        if (!$puja) {
            return redirect()->back()->with('error', 'Puja not found!');
        }

        // Get the previous status before changing it
        $previousStatus = $puja->isAdminApproved;

        // Toggle the status
        if ($puja->isAdminApproved === 'Pending' || $puja->isAdminApproved === 'Rejected') {
            $puja->isAdminApproved = 'Approved';
        } elseif ($puja->isAdminApproved === 'Approved') {
            $puja->isAdminApproved = 'Rejected';
        }

        $puja->save();

        // Send notification based on the new status
        $userDeviceDetail = DB::table('user_device_details as device')
            ->JOIN('astrologers', 'astrologers.userId', '=', 'device.userId')
            ->WHERE('astrologers.id', '=', $puja->astrologerId)
            ->SELECT('device.*', 'astrologers.userId as astrologerUserId', 'astrologers.name')
            ->get();
        // dd($userDeviceDetail);
        if ($userDeviceDetail && count($userDeviceDetail) > 0) {
            $oneSignalService = new OneSignalService();
            $userPlayerIds = $userDeviceDetail->pluck('subscription_id')->merge($userDeviceDetail->pluck('subscription_id_web'))->values()->toArray();

            // Customize notification based on approval status
            if ($puja->isAdminApproved === 'Approved') {
                $notificationTitle = 'Puja Approved';
                $notificationBody = 'Hey ' . $userDeviceDetail[0]->name . ', your puja has been approved by admin.';
            } else {
                $notificationTitle = 'Puja Rejected';
                $notificationBody = 'Hey ' . $userDeviceDetail[0]->name . ', your puja has been rejected by admin.';
            }

            // Send push notification
            $notification = [
                'title' => $notificationTitle,
                'body' => ['description' => $notificationBody],
            ];
            $response = $oneSignalService->sendNotification($userPlayerIds, $notification);

            // Save notification to database
            $notificationData = [
                'userId' => $userDeviceDetail[0]->astrologerUserId,
                'title' => $notificationTitle,
                'description' => $notificationBody,
                'notificationId' => null,
                'createdBy' => $userDeviceDetail[0]->astrologerUserId,
                'modifiedBy' => $userDeviceDetail[0]->astrologerUserId,
                'notification_type' => 0, // Assuming 0 is for puja notifications
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ];
            DB::table('user_notifications')->insert($notificationData);
            // dd($response);
        }

        return redirect()->back()->with('success', 'Puja status updated successfully!');
    }



}
