<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;
use App\Services\Agora\RtcTokenBuilder;

use App\Models\UserModel\User;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\UserWallet;
use App\Models\UserModel\Call;
use App\Services\FCMService;

class AgoraController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 1️⃣ CUSTOMER INITIATE CALL
    |--------------------------------------------------------------------------
    */

    public function initiate(Request $request): JsonResponse
    {
        DB::beginTransaction();

        try {
            $auth = resolveUserAndToken($request);
            $customer = $auth['user'] ?? Auth::guard('api')->user();
            if (!$customer) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }

            $request->validate([
                'astrologer_id' => 'required|integer',
                'type' => 'required|in:audio,video'
            ]);

            /*
            |--------------------------------------------------------------------------
            | Get Astrologer Profile
            |--------------------------------------------------------------------------
            */

            $astrologerProfile = Astrologer::where('id', $request->astrologer_id)
                ->where('isActive', 1)
                ->where('isDelete', 0)
                ->first();

            if (!$astrologerProfile) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Astrologer not found'
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | Get Astrologer User
            |--------------------------------------------------------------------------
            */

            $astrologerUser = User::where('id', $astrologerProfile->userId)
                ->where('isDelete', 0)
                ->first();

            if (!$astrologerUser) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Astrologer user not found'
                ], 404);
            }

            /*
            |--------------------------------------------------------------------------
            | Get Rate
            |--------------------------------------------------------------------------
            */

            $rate = $request->type == 'audio'
                ? $astrologerProfile->charge
                : $astrologerProfile->videoCallRate;

            if (!$rate || $rate <= 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Rate not configured'
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Check Customer Wallet
            |--------------------------------------------------------------------------
            */

            $customerWallet = UserWallet::where('userId', $customer->id)
                ->where('isActive', 1)
                ->where('isDelete', 0)
                ->first();
            if (!$customerWallet) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Wallet not found'
                ]);
            }

            if ((float)$customerWallet->amount < ($rate * 5)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Minimum 5 minutes balance required'
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Generate Channel + Token
            |--------------------------------------------------------------------------
            */

            $channelName = "call_" . uniqid();
            $token = $this->generateToken($channelName);

            /*
            |--------------------------------------------------------------------------
            | Create Call Record
            |--------------------------------------------------------------------------
            */

            $call = Call::create([
                'customer_id' => $customer->id,
                'astrologer_id' => $astrologerProfile->id,
                'channel_name' => $channelName,
                'agora_token' => $token,
                'type' => $request->type,
                'status' => 'ringing',
                'rate_per_min' => $rate
            ]);

            DB::commit();

            $devices = DB::table('user_device_details')
                ->where('userId', $astrologerUser->id)
                ->where('isActive', 1)
                ->whereNotNull('fcmToken')
                ->where('fcmToken', '<>', '')
                ->get();
            if ($devices->isNotEmpty()) {
                FCMService::send($devices, [
                    'title' => 'Incoming ' . $request->type . ' call request',
                    'body' => [
                        'notificationType' => 2,
                        'requestType' => $request->type,
                        'requestId' => $call->id,
                        'callRequestId' => $call->id,
                        'callId' => $call->id,
                        'customerId' => $customer->id,
                        'astrologerId' => $astrologerProfile->id,
                        'name' => $customer->name,
                        'description' => 'You received an incoming ' . $request->type . ' call request.',
                    ],
                ]);
            }

            return response()->json([
                'success' => true,
                'requestType' => $call->type,
                'requestId' => $call->id,
                'callRequestId' => $call->id,
                'callId' => $call->id,
                'customerId' => $call->customer_id,
                'astrologerId' => $call->astrologer_id,
                'channelName' => $call->channel_name,
                'token' => $call->agora_token,
                'call_type' => $call->type,
                'call' => $call
            ]);

        } catch (\Exception $e) {

            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 2️⃣ ACCEPT CALL (Astrologer Side)
    |--------------------------------------------------------------------------
    */

    public function accept($id)
{
        DB::beginTransaction();
        try {
            $auth = resolveUserAndToken(request());
            $user = $auth['user'] ?? Auth::guard('api')->user();
            $call = Call::whereKey($id)->lockForUpdate()->first();

            if (!$call) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Call not found'], 404);
            }
            $astrologerId = $user ? Astrologer::where('userId', $user->id)->value('id') : null;
            if (!$user || (int) $call->astrologer_id !== (int) $astrologerId) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            if ($call->status !== 'ringing') {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Call is no longer ringing'], 409);
            }
            $call->status = 'ongoing';
            $call->started_at = now();
            $call->save();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }

   return response()->json([
        'success' => true,
        'call' => $call
    ]);
}

    /*
    |--------------------------------------------------------------------------
    | 3️⃣ END CALL + BILLING
    |--------------------------------------------------------------------------
    */

    public function end($id): JsonResponse
    {
        DB::beginTransaction();

        try {
            $call = Call::find($id);

            if (!$call) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Call not found'], 404);
            }
            $auth = resolveUserAndToken(request());
            $user = $auth['user'] ?? Auth::guard('api')->user();
            $astrologerId = $user ? Astrologer::where('userId', $user->id)->value('id') : null;
            if (!$user || ((int) $call->customer_id !== (int) $user->id && (int) $call->astrologer_id !== (int) $astrologerId)) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            if ($call->status !== 'ongoing') {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Call is not active'], 409);
            }
            $call->status = 'completed';
            $call->ended_at = now();
            $call->save();
            DB::commit();

            return response()->json(['success' => true]);

        } catch (\Exception $e) {

            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 4️⃣ REJECT CALL
    |--------------------------------------------------------------------------
    */

public function reject($id)
{
    $auth = resolveUserAndToken(request());
    $user = $auth['user'] ?? Auth::guard('api')->user();
    $call = Call::find($id);

    if (!$call) {
        return response()->json(['success' => false, 'message' => 'Call not found'], 404);
    }
    $astrologerId = $user ? Astrologer::where('userId', $user->id)->value('id') : null;
    if (!$user || (int) $call->astrologer_id !== (int) $astrologerId) {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
    }
    if ($call->status !== 'ringing') {
        return response()->json(['success' => false, 'message' => 'Call is no longer ringing'], 409);
    }

    $call->status = 'rejected';
    $call->save();

    return response()->json(['success' => true]);
}

    /*
    |--------------------------------------------------------------------------
    | 5️⃣ Generate Agora Token
    |--------------------------------------------------------------------------
    */

    private function generateToken($channelName)
    {
        $appId = config('services.agora.app_id');
        $appCertificate = config('services.agora.certificate');

        // UID 0 lets each client join with its own Agora UID while sharing this channel token.
        $uid = 0;
        $role = RtcTokenBuilder::RolePublisher;
        $expireTime = now()->timestamp + (int) config('services.agora.expiry', 3600);

        return RtcTokenBuilder::buildTokenWithUid(
            $appId,
            $appCertificate,
            $channelName,
            $uid,
            $role,
            $expireTime
        );
    }

    public function checkIncoming(Request $request)
    {
        $auth = resolveUserAndToken($request);
        $user = $auth['user'] ?? Auth::guard('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $astrologerId = Astrologer::where('userId', $user->id)->value('id');
        $call = Call::where('astrologer_id', $astrologerId)
                    ->where('status', 'ringing')
                    ->latest()
                    ->first();

        return response()->json([
            'success' => true,
            'call' => $call
        ]);
    }

}
