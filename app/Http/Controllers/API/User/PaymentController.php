<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\UserModel\Payment;
use App\Models\RechargeAmount;
use App\Models\UserModel\UserWallet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\RechargeAmountResource;

class PaymentController extends Controller
{

    public function addPayment(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);

            if (isset($auth['status']) && $auth['status'] === false) {
                return response()->json(['error' => $auth['message'], 'status' => 401], 401);
            }

            $user = $auth['user'];
            $token = $auth['token'];
            // Get user id
            if (!$token) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = $user->id;
            }

            $data = $req->only(
                'amount',
                'cashback_amount',
            );

            $validator = Validator::make($data, [
                'amount' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            // Pujas and shop orders make their own payment, with the price worked out by the server
            if ($req->payment_for && !in_array($req->payment_for, ['wallet', 'topupchat', 'topupcall', 'course'], true)) {
                return response()->json(['error' => 'Invalid payment type', 'status' => 400], 400);
            }

            $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();

            $isRupeeAccount = accountUsesRupees($id);
            $paymentAmount = $isRupeeAccount ? $req->amount : convertusdtoinr($req->amount);
            $cashbackAmount = $isRupeeAccount ? $req->cashback_amount : convertusdtoinr($req->cashback_amount);

            // Wallet payments: cashback is never taken from the client (the customer app sends the
            // percentage, e.g. 20, as cashback_amount). Package recharge: cashback = package amount x
            // package cashback % / 100. Other wallet top-ups (shop checkout, reports) get no cashback;
            // a non-package amount that claims cashback is rejected.
            if (!$req->payment_for || $req->payment_for === 'wallet') {
                $packageCashback = $this->packageCashbackAmount($req->amount, $isRupeeAccount);
                if ($packageCashback !== null) {
                    $cashbackAmount = $isRupeeAccount ? $packageCashback : convertusdtoinr($packageCashback);
                } elseif ((float) $req->cashback_amount > 0) {
                    return response()->json([
                        'error' => 'Invalid recharge package',
                        'status' => 400,
                    ], 400);
                } else {
                    $cashbackAmount = 0;
                }
            } else {
                $cashbackAmount = 0; // only recharge packages give cashback
            }

            // Create a new payment record
            $payment = Payment::create([
                // 'amount' => $req->amount,
                'amount' => $paymentAmount,
                // 'cashback_amount' => $req->cashback_amount,
                'cashback_amount' => $cashbackAmount,
                'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                'userId' => $id,
                'paymentStatus' => 'pending',
                'createdBy' => $id,
                'modifiedBy' => $id,
                'payment_for' => $req->payment_for ? $req->payment_for : 'wallet',
                'payment_order_info' => $req->payment_order_info,
                'durationchat' => $req->durationchat,
                'chatId' => $req->chatId,
                'callId' => $req->callId,
                'durationcall' => $req->durationcall,
            ]);

            $lastPayment = Payment::where('userId', $id)->latest()->first();

            return response()->json([
                'status' => 200,
                'message' => 'Click on url to add payment',
                'recordList' => $lastPayment,
                'url' => url('/') . "/payment?payid={$lastPayment->id}"

            ], 200);
        } catch (\Exception $e) {
            error_log($e->getMessage());
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    /**
     * Cashback in rupees (or USD) for the recharge package whose amount + GST equals $paidAmount,
     * or null when the paid amount matches no package (then the request value is kept as before).
     */
    private function packageCashbackAmount($paidAmount, bool $isInr): ?float
    {
        $paid = (float) str_replace(',', '', (string) $paidAmount);
        if ($paid <= 0) {
            return null;
        }
        $gst = (float) DB::table('systemflag')->where('name', 'Gst')->value('value');
        $base = $paid / (1 + ($gst / 100));
        $column = $isInr ? 'amount' : 'amount_usd';

        foreach (RechargeAmount::get() as $package) {
            $packageAmount = (float) $package->$column;
            if ($packageAmount > 0 && abs($packageAmount - $base) < 0.5) {
                return round($packageAmount * (float) $package->cashback / 100, 2);
            }
        }

        return null;
    }

    public function getRechargeAmount()
    {
        try {
            $rechargeAmount = RechargeAmount::orderByRaw('CAST(amount AS DECIMAL(12,2)) ASC')->get();
             return response()->json([
                'recordList' => RechargeAmountResource::collection($rechargeAmount),
                'status' => 200,
                'message' => 'Recharge Amount Get Successfully',
            ],200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
}
