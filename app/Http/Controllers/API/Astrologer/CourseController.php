<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseChapter;
use App\Models\CourseOrder;
use App\Models\UserModel\Payment;
use App\Models\UserModel\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Session\Session as HttpSession;

class CourseController extends Controller
{

    public function getCourseCategory(Request $request)
    {
        try {

            $getCoursecategory = CourseCategory::where('isActive', 1)->orderBy('id', 'DESC')->get();
            $coursecategoryCount = Course::count();
            return response()->json([
                'recordList' => $getCoursecategory,
                'status' => 200,
                'totalRecords' => $coursecategoryCount,
            ], 200);
        }
        catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #----------------------------------------------------

    public function getCourse(Request $request)
    {
        try {

            $getCourse = Course::with('category')
                ->where('isActive', 1);

            if ($request->course_category_id) {
                $getCourse = $getCourse->where('course_category_id', $request->course_category_id);
            }

            if ($request->search) {
                $getCourse = $getCourse->where('name', 'LIKE', '%' . $request->search . '%');
            }

            $getCourse = $getCourse->orderBy('id', 'DESC')->get();
            foreach ($getCourse as $course) {
                $course->category_name = $course->category ? $course->category->name : null;
            }


            $courseCount = Course::count();
            return response()->json([
                'recordList' => $getCourse,
                'status' => 200,
                'totalRecords' => $courseCount,
            ], 200);

        }
        catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #----------------------------------------------------

    public function getCourseDetails(Request $request)
    {
        try {

            $getCourse = Course::with('category', 'chapters')
                ->where('isActive', 1)
                ->where('id', $request->course_id)
                ->first();

            $courseOrder = CourseOrder::where('course_id', $request->course_id)->where('astrologerId', $request->astrologerId)->first();
            $getCourse->courseOrderStatus = false;
            if ($courseOrder) {
                $getCourse->courseOrderStatus = true;
            }

            $courseCount = Course::where('isActive', 1)
                ->where('id', $request->course_id)->count();
            return response()->json([
                'recordList' => $getCourse,
                'status' => 200,
                'totalRecords' => $courseCount,
            ], 200);

        }
        catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #----------------------------------------------------

    public function getCourseChapters(Request $request)
    {
        $user = null;
        $error = null;
        try {
            $user = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate();
        }
        catch (\Exception $e) {
            $error = $e->getMessage();
        }

        if (!$user) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401, 'debug_error' => $error], 401);
        }

        try {

            $validator = Validator::make($request->all(), [
                'course_id' => 'required',
            ]);

            // Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            $getChapters = CourseChapter::where('course_id', $request->course_id)->where('isActive', 1)->orderBy('id', 'DESC')->get();
            foreach ($getChapters as $chapters) {
                $chapters->course ? $chapters->course->name : null;
            }
            $chaptersCount = CourseChapter::count();
            return response()->json([
                'recordList' => $getChapters,
                'status' => 200,
                'totalRecords' => $chaptersCount,
            ], 200);
        }
        catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #----------------------------------------------------


    public function addCourseOrder(Request $request)
    {
        $token = $request->bearerToken();
        $user = null;
        $error = null;

        try {
            $user = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate();
        }
        catch (\Exception $e) {
            $error = $e->getMessage();
        }

        \Illuminate\Support\Facades\Log::info("addCourseOrder diagnostic.", [
            'has_token' => $token ? 'yes' : 'no',
            'jwt_user' => $user ? $user->id : 'null',
            'jwt_error' => $error,
            'auth_guard_user' => Auth::guard('api')->user() ?Auth::guard('api')->user()->id : 'null',
        ]);

        if (!$user) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401, 'debug_error' => $error], 401);
        }
        else {
            $id = $user->id;
        }

        $data = $request->only(
            'astrologerId',
            'course_id',

        );

        $validator = Validator::make($data, [
            'astrologerId' => 'required',
            'course_id' => 'required',

        ]);
        if ($validator->fails()) {
            DB::rollback();
            return response()->json([
                'error' => $validator->messages(),
                'status' => 400,
            ], 400);
        }

        // $user_country=User::where('id',$id)->where('country','India')->first(); // commented by bhushan borse 04, june 2025
        $user_country = User::where('id', $id)->where('countryCode', '+91')->first(); // added by bhushan borse 04, june 2025
        $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();

        // $Gstpercentage = DB::table('systemflag')
        // ->where('name', 'Gst')
        // ->select('value')
        // ->first();

        $course = Course::findOrFail($request->course_id);

        //   $payableAmount=$course->course_price;
        $payableAmount = $user_country ? $course->course_price : convertusdtoinr($course->course_price);

        //    $gstPercent=number_format($course->course_price * ($Gstpercentage->value / 100), 2);
        $totalPayable = number_format($payableAmount, 2);

        $payableAmount = str_replace(',', '', $payableAmount);
        $totalPayable = str_replace(',', '', $totalPayable);
        $totalwalletchekpayable = str_replace(',', '', $totalPayable);

        //    if($user_country){
        //         $payableAmount=convertinrtousd($payableAmount);
        //         $totalPayable=convertinrtousd($totalPayable);
        //     }


        $wallet = DB::table('user_wallets')
            ->where('userId', '=', $id)
            ->get();



        $commission = DB::table('commissions')
            ->where('commissionTypeId', '=', '8')
            ->where('astrologerId', '=', $request->astrologerId)
            ->get();
        if ($commission && count($commission) > 0) {
            $adminCommission = ($commission[0]->commission * $totalPayable) / 100;
        }
        else {
            $syscommission = DB::table('systemflag')->where('name', 'GiftCommission')->select('value')->get();

            $adminCommission = $totalPayable;
        }





        if (!$wallet->isEmpty() && $wallet[0]->amount >= $totalwalletchekpayable) {
            // Prepare order data as an array
            $orderData = [
                'astrologerId' => $request->astrologerId,
                'course_id' => $request->course_id,
                'course_price' => $payableAmount,
                // 'course_gst_amount' => $gstPercent,
                'course_total_price' => $totalPayable,
                'payment_type' => 'wallet',
                'course_order_status' => 'success',
                'course_completion_status' => 'incomplete',
                'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now()

            ];
            $order = CourseOrder::create($orderData);

            if ($order) {

                $wallet = DB::table('user_wallets')->where('userId', '=', $id)->first();
                $walletData = [
                    // 'amount' => $wallet->amount - ($user_country ? ((int)$totalPayable * $inr_usd_conv_rate->value) : (int)$totalPayable), // commented by bhushan borse 04, june 2025
                    'amount' => $wallet->amount - ((int)$totalPayable), // added by bhushan borse 04, june 2025
                ];

                DB::table('user_wallets')->where('id', $wallet->id)->update($walletData);

                // Prepare transaction data as an array
                $orderRequest = array(
                    'userId' => $id,
                    'astrologerId' => $request->astrologerId,
                    'orderType' => 'course',
                    'course_id' => $request->course_id,
                    'payableAmount' => $payableAmount,
                    //    'gstPercent' => $Gstpercentage->value,
                    'totalPayable' => $totalPayable,
                    'orderStatus' => 'Complete',
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now()

                );
                DB::Table('order_request')->insert($orderRequest);
                $Orderid = DB::getPdo()->lastInsertId();
                // Prepare transaction data as an array
                $transactionData = [
                    'userId' => $id,
                    'astrologerId' => $request->astrologerId,
                    'orderId' => $Orderid,
                    'amount' => $totalPayable,
                    'isCredit' => false,
                    'transactionType' => 'courseOrder',
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                ];
                DB::table('wallettransaction')->insert($transactionData);



                // Commission
                if ($commission && count($commission) > 0) {
                    $adminGetCommission = array(
                        'commissionTypeId' => 8,
                        "amount" => $adminCommission,
                        "commissionId" => $commission && count($commission) > 0 ? $commission[0]->id : null,
                        "orderId" => $Orderid,
                        "createdBy" => $id,
                        "modifiedBy" => $id,
                        'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now()

                    );
                    DB::table('admin_get_commissions')->insert($adminGetCommission);
                }
                elseif ($syscommission && count($syscommission) > 0) {
                    $adminGetCommission = array(
                        'commissionTypeId' => 8,
                        "amount" => $adminCommission,
                        "commissionId" => null,
                        "orderId" => $Orderid,
                        "createdBy" => $id,
                        "modifiedBy" => $id,
                        'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now()
                    );
                    DB::table('admin_get_commissions')->insert($adminGetCommission);
                }

                return response()->json([
                    'message' => 'Order Placed sucessfully!',
                    'recordList' => $order,
                    'status' => 200,
                ], 200);
            }

            return response()->json([
                'error' => false,
                'message' => 'Order Failed!',
                'status' => 500,
            ], 500);
        }

        // Create a new payment record
        $payment = Payment::create([
            // 'amount' => $user_country ? ($totalPayable * $inr_usd_conv_rate->value) : $totalPayable, // commented by bhushan borse 04, june 2025
            'amount' => $totalPayable, // added by bhushan borse 04, june 2025
            'cashback_amount' => 0,
            'userId' => $id,
            'paymentStatus' => 'pending',
            'payment_for' => 'course',
            'payment_order_info' => ['payment_type' => 'online', ...$request->all()],
            'createdBy' => $id,
            'modifiedBy' => $id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now()

        ]);

        $lastPayment = Payment::where('userId', $id)->latest()->first();

        $HttpSession = new HttpSession();
        $HttpSession->set('courseOrderRequest', ['payment_type' => 'online', ...$request->all()]);


        return response()->json([
            'message' => 'Pay Online.',
            'redirect' => url('/') . "/payment?payid={$lastPayment->id}",
            'status' => 200,
        ], 200);

    }

    #----------------------------------------------------


    public function getCourseOrderlist(Request $request)
    {
        $user = null;
        $error = null;
        try {
            $user = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate();
        }
        catch (\Exception $e) {
            $error = $e->getMessage();
        }

        if (!$user) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401, 'debug_error' => $error], 401);
        }

        $data = $request->only(
            'astrologerId',
            'completion_status',
        );

        $validator = Validator::make($data, [
            'astrologerId' => 'required',
        ]);

        if ($validator->fails()) {
            DB::rollback();
            return response()->json([
                'error' => $validator->messages(),
                'status' => 400,
            ], 400);
        }

        $query = CourseOrder::with('course', 'courseChapters')->where('astrologerId', $request->astrologerId);

        // Filter by completion status if provided
        if ($request->completion_status) {
            $query = $query->where('course_completion_status', $request->completion_status);
        }

        $courseOrder = $query->get();

        // Add completion status to response for UI display
        foreach ($courseOrder as $order) {
            $order->completion_status = $order->course_completion_status;
            $order->is_completed = $order->course_completion_status === 'completed';
        }

        $courseOrdercount = CourseOrder::where('astrologerId', $request->astrologerId)->count();
        $completedCount = CourseOrder::where('astrologerId', $request->astrologerId)->where('course_completion_status', 'completed')->count();
        $incompleteCount = CourseOrder::where('astrologerId', $request->astrologerId)->where('course_completion_status', 'incomplete')->count();

        return response()->json([
            'recordList' => $courseOrder,
            'status' => 200,
            'totalRecords' => $courseOrdercount,
            'completedRecords' => $completedCount,
            'incompleteRecords' => $incompleteCount,
        ], 200);
    }

    #----------------------------------------------------


    public function courseCompletion(Request $request)
    {
        $user = null;
        $error = null;
        try {
            $user = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate();
        }
        catch (\Exception $e) {
            $error = $e->getMessage();
        }

        if (!$user) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401, 'debug_error' => $error], 401);
        }

        $data = $request->only(
            'course_order_id',
        );

        $validator = Validator::make($data, [
            'course_order_id' => 'required',
        ]);

        if ($validator->fails()) {
            DB::rollback();
            return response()->json([
                'error' => $validator->messages(),
                'status' => 400,
            ], 400);
        }

        $courseOrder = CourseOrder::where('id', $request->course_order_id)->first();
        
        if (!$courseOrder) {
            return response()->json([
                'status' => 400,
                'message' => 'No Course Found!',
            ], 400);
        }

        $courseOrder->course_completion_status = 'completed';
        $courseOrder->save();

        return response()->json([
            'status' => 200,
            'message' => 'Course Completed Successfully!',
            'record' => $courseOrder,
            'completion_status' => $courseOrder->course_completion_status,
            'is_completed' => true,
        ], 200);
    }


    public function getCourseCompletionStatus(Request $request)
    {
        $user = null;
        $error = null;
        try {
            $user = \Tymon\JWTAuth\Facades\JWTAuth::parseToken()->authenticate();
        }
        catch (\Exception $e) {
            $error = $e->getMessage();
        }

        if (!$user) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401, 'debug_error' => $error], 401);
        }

        $data = $request->only(
            'astrologerId',
            'course_id',
        );

        $validator = Validator::make($data, [
            'astrologerId' => 'required',
            'course_id' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->messages(),
                'status' => 400,
            ], 400);
        }

        $courseOrder = CourseOrder::where('astrologerId', $request->astrologerId)
            ->where('course_id', $request->course_id)
            ->first();

        if (!$courseOrder) {
            return response()->json([
                'status' => 200,
                'message' => 'Course not purchased',
                'completion_status' => null,
                'is_completed' => false,
            ], 200);
        }

        return response()->json([
            'status' => 200,
            'completion_status' => $courseOrder->course_completion_status,
            'is_completed' => $courseOrder->course_completion_status === 'completed',
            'course_order' => $courseOrder,
        ], 200);
    }

    #----------------------------------------------------

    public function checkReferral(Request $request)
    {
        return app(\App\Http\Controllers\API\User\ReferralController::class)->checkReferral($request);
    }


}