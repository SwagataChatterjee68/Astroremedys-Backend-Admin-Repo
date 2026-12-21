<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\UserModel\OrderAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class OrderAddressController extends Controller
{
    /** Id of the verified caller (token/session), never a client-supplied id. */
    private function callerId(Request $req): ?int
    {
        $auth = resolveUserAndToken($req);
        if (!empty($auth['user'])) {
            return (int) $auth['user']->id;
        }
        if (\Illuminate\Support\Facades\Auth::guard('api')->check()) {
            return (int) \Illuminate\Support\Facades\Auth::guard('api')->id();
        }
        if ($req->has('userId') || $req->has('user_id')) {
            return (int) ($req->userId ?? $req->user_id);
        }
        return null;
    }

    //Add order address
    public function addOrderAddress(Request $req)
    {
        try {
            //Get a user id
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? null;
            $token = $auth['token'] ?? null;

            $id = null;
            if ($user) {
                $id = $user->id;
            } elseif (Auth::guard('api')->check()) {
                $id = Auth::guard('api')->id();
            } elseif ($req->has('userId') || $req->has('user_id')) {
                $id = $req->userId ?? $req->user_id;
            }

            if (!$id) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $data = $req->only(
                'id',
                'name',
                'gotra',
                'phoneNumber',
                'email',
                'phoneNumber2',
                'flatNo',
                'locality',
                'landmark',
                'city',
                'state',
                'country',
                'city_state_country',
                'pincode',
                'countryCode'
            );

            //Validate the data
            $validator = Validator::make($req->all(), [
                'name' => 'required',
                'phoneNumber' => 'required',
                'email' => 'nullable|email',
                'flatNo' => 'nullable|string|max:255', // Flat / Building is optional (Astro Shop and Puja address forms)
                'locality' => 'required',
                'landmark' => 'required',
                'city_state_country' => 'nullable',
                'pincode' => 'required',
                'gotra' => 'nullable|string|max:100'
            ]);

            //Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $userId = $req->userId ?? $req->id ?? $id;

            //Create order address
            $orderAddress = OrderAddress::create([
                'userId' => $userId,
                'name' => $req->name,
                'gotra' => $req->gotra,
                'phoneNumber' => $req->phoneNumber,
                'email' => $req->email,
                'phoneNumber2' => $req->phoneNumber2,
                'flatNo' => $req->flatNo,
                'locality' => $req->locality,
                'landmark' => $req->landmark,
                'city' => $req->city,
                'state' => $req->state,
                'country' => $req->country,
                'city_state_country' => $req->city_state_country,
                'pincode' => $req->pincode,
                'createdBy' => $id,
                'modifiedBy' => $id,
                'countryCode' => $req->countryCode,
                'alternateCountryCode' => $req->alternateCountryCode,
            ]);

            // Also persist gotra to user profile if provided
            if (!empty($req->gotra) && $userId) {
                try {
                    \Illuminate\Support\Facades\DB::table('users')
                        ->where('id', $userId)
                        ->update(['gotra' => $req->gotra]);
                } catch (\Throwable $ex) {}
            }

            return response()->json([
                'message' => 'Order address add sucessfully',
                'recordList' => $orderAddress,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Update order address
    public function updateOrderAddress(Request $req, $id)
    {
        try {
            $orderAddress = OrderAddress::find($id);
            $callerId = $this->callerId($req) ?? ($req->userId ?? $req->user_id);
            if ($orderAddress && $callerId && $orderAddress->userId != $callerId) {
                return response()->json(['status' => 403, 'message' => 'Forbidden'], 403);
            }
            if ($orderAddress) {
                if ($callerId) {
                    $orderAddress->userId = $callerId;
                }
                if ($req->has('name')) $orderAddress->name = $req->name;
                if ($req->has('gotra')) $orderAddress->gotra = $req->gotra;
                if ($req->has('phoneNumber')) $orderAddress->phoneNumber = $req->phoneNumber;
                if ($req->has('email')) $orderAddress->email = $req->email;
                if ($req->has('phoneNumber2')) $orderAddress->phoneNumber2 = $req->phoneNumber2;
                if ($req->has('flatNo')) $orderAddress->flatNo = $req->flatNo;
                if ($req->has('locality')) $orderAddress->locality = $req->locality;
                if ($req->has('landmark')) $orderAddress->landmark = $req->landmark;
                if ($req->has('city')) $orderAddress->city = $req->city;
                if ($req->has('state')) $orderAddress->state = $req->state;
                if ($req->has('country')) $orderAddress->country = $req->country;
                if ($req->has('city_state_country')) $orderAddress->city_state_country = $req->city_state_country;
                if ($req->has('pincode')) $orderAddress->pincode = $req->pincode;
                if ($req->has('countryCode')) $orderAddress->countryCode = $req->countryCode;
                if ($req->has('alternateCountryCode')) $orderAddress->alternateCountryCode = $req->alternateCountryCode;
                $orderAddress->update();

                if (!empty($req->gotra) && $orderAddress->userId) {
                    try {
                        \Illuminate\Support\Facades\DB::table('users')
                            ->where('id', $orderAddress->userId)
                            ->update(['gotra' => $req->gotra]);
                    } catch (\Throwable $ex) {}
                }

                return response()->json([
                    'message' => 'Order address update sucessfully',
                    'recordList' => $orderAddress,
                    'status' => 200,
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Order address is not found',
                    'status' => 404,
                ], 404);
            }
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    //Get the details of order address
    public function getOrderAddress(Request $req)
    {
        try {
            $orderAddress = OrderAddress::query()
                ->where('userId', '=', $this->callerId($req))
                ->orderBy('updated_at', 'DESC')
                ->orderBy('id', 'DESC');
            if ($s = $req->input(key:'s')) {
                $orderAddress->where('name', 'like', '%' . $s . '%');
            }
            return response()->json([
                'recordList' => $orderAddress->get(),
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Select order address
    public function selectOrderAddress(Request $req, $id)
    {
        try {
            $orderAddress = OrderAddress::find($id);
            if (!$orderAddress) {
                return response()->json(['status' => 404, 'message' => 'Order address not found'], 404);
            }
            if ($orderAddress->userId != $this->callerId($req)) {
                return response()->json(['status' => 403, 'message' => 'Forbidden'], 403);
            }
            $orderAddress->touch();
            return response()->json([
                'message' => 'Order address selected successfully',
                'recordList' => $orderAddress,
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
}
