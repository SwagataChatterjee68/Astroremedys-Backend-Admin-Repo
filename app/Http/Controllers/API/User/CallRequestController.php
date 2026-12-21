<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\CallRequest;
use App\services\FCMService;
use Carbon\Carbon;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\ProfileBoost;
use App\Models\ProfileBoosted;
use App\Models\UserModel\User;
use App\services\OneSignalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use App\Models\UserModel\ChatRequest;
use App\services\HundredMsService;
use App\services\ZegoCloudService;
use Aws\S3\S3Client;
use Aws\Exception\AwsException;
use Illuminate\Support\Facades\Storage;
use GuzzleHttp\Client;
use App\AgoraToken\RtcTokenBuilder;
use Illuminate\Support\Facades\File;
use App\Helpers\StorageHelper;
use App\Services\CallBillingService;
use App\Services\CallEventNotifier;


class CallRequestController extends Controller
{

    protected $zegoApi;
    protected $hundredMsService;

    public function __construct(ZegoCloudService $zegoApi, HundredMsService $hundredMsService)
    {
        $this->zegoApi = $zegoApi;
        $this->hundredMsService = $hundredMsService;
    }

    private function normalizeCallType($value): ?int
    {
        $value = strtolower(trim((string) $value));
        return match ($value) {
            '10', 'audio', 'audio_call', 'audio call' => 10,
            '11', 'video', 'video_call', 'video call' => 11,
            default => null,
        };
    }

    private function resolveCallMethod(int $callType): string
    {
        if ($callType === 10) {
            $exotelFlags = [
                'ExotelKey',
                'ExotelToken',
                'ExotelSubdomain',
                'ExotelSid',
                'ExotelCallerId',
            ];

            $hasExotelConfiguration = collect($exotelFlags)
                ->every(fn (string $flag) => (bool) DB::table('systemflag')->where('name', $flag)->value('value'));

            if ($hasExotelConfiguration) {
                return 'exotel';
            }
        }

        return 'agora';
    }

    /**
     * One Agora channel per call, shared by both sides.
     * - Called without $appChannel/$appToken (call creation, accept, customer accept, storeToken): returns without
     *   changes when the call already has a channel and token; otherwise generates server credentials (channel
     *   astrowayGuruLive{astrologerId}_{userId} for instant audio, astro_call_{id} otherwise; token valid for any uid).
     * - Called WITH both $appChannel and $appToken: stores them, replacing existing credentials. No caller passes
     *   them any more (storeToken ignores client Agora credentials).
     */
    private function initializeAgoraCredentials(CallRequest $callRequest, $appChannel = null, $appToken = null): void
    {
        if ($callRequest->call_method !== 'agora') {
            return;
        }

        if (is_string($appChannel) && trim($appChannel) !== '' && is_string($appToken) && trim($appToken) !== '') {
            $callRequest->channelName = trim($appChannel);
            $callRequest->token = trim($appToken);
            $callRequest->save();
            return;
        }
        if (!empty($callRequest->channelName) && !empty($callRequest->token)) {
            return;
        }

        $channelName = 'astro_call_' . $callRequest->id;
        // Instant AUDIO: the Astrologer app always joins "astrowayGuruLive{astrologerId}_{userId}" and stores it via
        // storeToken only after the Customer has already fetched credentials. Use the same name so both meet.
        if ((int) $callRequest->call_type === 10 && empty($callRequest->IsSchedule)
            && !empty($callRequest->astrologerId) && !empty($callRequest->userId)) {
            $channelName = 'astrowayGuruLive' . $callRequest->astrologerId . '_' . $callRequest->userId;
        }
        $appId = systemflag('AgoraAppId');
        $certificate = systemflag('AgoraAppCertificate');

        if (!$appId || !$certificate) {
            throw new \RuntimeException('Agora credentials are not configured.');
        }

        $callRequest->channelName = $channelName;
        $callRequest->token = (new RtcTokenBuilder)->buildTokenWithUid(
            $appId,
            $certificate,
            $channelName,
            0,
            1,
            Carbon::now()->timestamp + 7200
        );
        $callRequest->save();
    }

    /**
     * Agora token for the CUSTOMER of an instant call: a server token for the same (astrologer-selected) channel,
     * built with the existing AgoraAppId/AgoraAppCertificate for uid 0, so the customer can join with any uid.
     * The astrologer's own token (stored in callrequest.token) is not changed. Falls back to the stored token when
     * the call is not Agora, has no channel, the credentials are missing, or the stored token belongs to another
     * Agora App ID (a token from this App ID would not be valid in that project).
     */
    private function customerAgoraToken($callRequest): ?string
    {
        $stored = $callRequest->token ?? null;
        if (($callRequest->call_method ?? null) !== 'agora' || empty($callRequest->channelName)) {
            return $stored;
        }
        try {
            $appId = (string) systemflag('AgoraAppId');
            $certificate = (string) systemflag('AgoraAppCertificate');
            if ($appId === '' || $certificate === '') {
                return $stored;
            }
            if (is_string($stored) && str_starts_with($stored, '006') && substr($stored, 3, 32) !== $appId) {
                return $stored;
            }
            return (new RtcTokenBuilder)->buildTokenWithUid($appId, $certificate, (string) $callRequest->channelName, 0, 1, Carbon::now()->timestamp + 7200);
        } catch (\Throwable $e) {
            logger()->warning('Customer Agora token generation failed', ['callId' => $callRequest->id ?? null, 'error' => class_basename($e)]);
            return $stored;
        }
    }

    /** $forCustomer: the token is the customer's own server token for the same channel (see customerAgoraToken). */
    private function callCredentialPayload(CallRequest $callRequest, bool $forCustomer = false): array
    {
        return [
            'token' => $forCustomer ? $this->customerAgoraToken($callRequest) : $callRequest->token,
            'channelName' => $callRequest->channelName,
            'requestType' => (int) $callRequest->call_type === 11 ? 'video' : 'audio',
            'requestId' => $callRequest->id,
            'callRequestId' => $callRequest->id,
            'callId' => $callRequest->id,
            'customerId' => $callRequest->userId,
            'astrologerId' => $callRequest->astrologerId,
            'call_type' => $callRequest->call_type,
            'call_method' => $callRequest->call_method,
            'call_duration' => (int) $callRequest->call_duration, // server-decided maximum length (seconds)
        ];
    }

    /**
     * Effective per-minute rate of an instant call, with exactly the rules endCall() bills with:
     * audio = charge / video = videoCallRate (USD-converted for non-+91 customers), emergency rates for emergency calls,
     * and the audio/video discount when isDiscountedPrice is set (never on emergency calls).
     */
    private function instantCallRatePerMinute($astrologer, int $customerId, int $callType, bool $isEmergency): float
    {
        $isIndian = User::where('id', $customerId)->where('countryCode', '=', '+91')->exists();
        if ($callType === 11) {
            $rate = $isIndian ? $astrologer->videoCallRate : convertusdtoinr($astrologer->videoCallRate_usd);
            if ($isEmergency) {
                $rate = $isIndian ? $astrologer->emergency_video_charge : convertinrtousd($astrologer->emergency_video_charge);
            }
            $discount = (float) $astrologer->video_discount;
        } else {
            $rate = $isIndian ? $astrologer->charge : convertusdtoinr($astrologer->charge_usd);
            if ($isEmergency) {
                $rate = $isIndian ? $astrologer->emergency_audio_charge : convertinrtousd($astrologer->emergency_audio_charge);
            }
            $discount = (float) $astrologer->audio_discount;
        }
        $rate = (float) $rate;
        if ($astrologer->isDiscountedPrice && !$isEmergency) {
            $rate -= $rate * $discount / 100;
        }
        return max(0.0, $rate);
    }

    private function notifyCustomerOfAcceptedCall(CallRequest $callRequest): void
    {
        $astrologer = DB::table('astrologers')->where('id', $callRequest->astrologerId)->first(['id', 'name']);
        CallEventNotifier::notifyCustomerAccepted(
            $callRequest,
            $this->customerAgoraToken($callRequest),
            $astrologer
        );
    }

    private function notifyAstrologerOfCallRequest(CallRequest $callRequest): void
    {
        $customer = DB::table('users')->where('id', $callRequest->userId)->first();
        $devices = DB::table('user_device_details')
            ->where('userId', DB::table('astrologers')->where('id', $callRequest->astrologerId)->value('userId'))
            ->where('isActive', 1)
            ->whereNotNull('fcmToken')
            ->where('fcmToken', '<>', '')
            ->get();

        if ($devices->isEmpty()) {
            return;
        }

        $isVideo = (int) $callRequest->call_type === 11;
        FCMService::send($devices, [
            'title' => 'Incoming ' . ($isVideo ? 'video' : 'audio') . ' call request',
            'body' => [
                'notificationType' => 2,
                'requestType' => $isVideo ? 'video' : 'audio',
                'requestId' => $callRequest->id,
                'callRequestId' => $callRequest->id,
                'customerId' => $callRequest->userId,
                'astrologerId' => $callRequest->astrologerId,
                'callId' => $callRequest->id,
                'call_type' => (int) $callRequest->call_type,
                'call_duration' => $callRequest->call_duration,
                'call_method' => $callRequest->call_method,
                'name' => $customer->name ?? 'User',
                'profile' => ($customer && $customer->profile) ? asset($customer->profile) : asset('/build/assets/images/person.png'),
                'description' => 'You received an incoming ' . ($isVideo ? 'video' : 'audio') . ' call request.',
                'icon' => asset('public/notification-icon/telephone-call.png'),
                'sound' => 'app_sound',
            ],
        ]);
    }


public function addCallRequest(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'];
            $token = $auth['token'];
            if(!$token){
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = $user->id;
            }

            $astroId = $req->astrologer_id ?? $req->astrologerId;
            $req->merge(['astrologer_id' => $astroId, 'astrologerId' => $astroId]);

            $data = $req->only(
                'astrologer_id',
                'call_duration',
                'IsSchedule',
                'schedule_date',
                'schedule_time'
            );

            $validator = Validator::make($data, [
                'astrologer_id' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'message' => 'Validation Error',
                    'status' => 422
                ], 422);
            }
         
            $reponse = $this->processCallRequest($id, $req);
            if ($reponse->getStatusCode() !== 200) {
                \Illuminate\Support\Facades\Log::warning('addCallRequest non-200', [
                    'user_id' => $id,
                    'astrologer_id' => $req->astrologer_id ?? null,
                    'call_type' => $req->call_type ?? null,
                    'callType' => $req->callType ?? null,
                    'type' => $req->type ?? null,
                    'IsSchedule' => $req->IsSchedule ?? null,
                    'status' => $reponse->getStatusCode(),
                    'body' => $reponse->getData(true),
                ]);
            }

            return $reponse;
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }


    private function processCallRequest($id, $req)
    {
        try{
        $IsSchedule = $req->IsSchedule ?? 0;
        $callType = $this->normalizeCallType($req->call_type ?? $req->callType ?? $req->type ?? null);
        if ($callType === null) {
            return response()->json([
                'message' => 'call_type must be audio, video, 10, or 11.',
                'status' => 422,
            ], 422);
        }

        $call_method = $this->resolveCallMethod($callType);
        // $methods = ['zegocloud', 'hms'];
        // $call_method = $methods[array_rand($methods)];

        if ($IsSchedule == 1) {
            // 1. Get Astrologer
            $astrologer = DB::table('astrologers')->where('id', $req['astrologer_id'])->first();
            if (!$astrologer) {
                return response()->json([
                    'message' => 'Astrologer not found',
                    'status'  => 404
                ], 404);
            }

            $callRate = $callType === 11 ? $astrologer->videoCallRate : $astrologer->charge;

            // 2. Calculate total charge
            $callDurationMinutes = $req->call_duration / 60;
            $totalCharge = $callRate * $callDurationMinutes;

            // 3. Check User Wallet
            $wallet = DB::table('user_wallets')->where('userId', $id)->first();
            $walletAmount = $wallet ? (float) $wallet->amount : 0;

            if ($walletAmount < $totalCharge) {
                return response()->json([
                    'recordList' => [
                        'message' => 'Insufficient wallet balance to schedule this call.',
                        'minAmount' => (int)$totalCharge
                    ],
                    'requiredAmount' => $totalCharge,
                    'availableAmount' => $walletAmount,
                    'status' => 400
                ], 400);
            }

            // 4. Deduct wallet amount
            DB::table('user_wallets')->where('userId', $id)->update([
                'amount'     => $walletAmount - $totalCharge,
                'updated_at' => Carbon::now()
            ]);

            // 5. Create Call Request
            $callRequest = CallRequest::create([
                'astrologerId'   => $req['astrologer_id'],
                'userId'         => $id,
                'callStatus'     => 'Pending',
                'created_at'     => Carbon::now(),
                'updated_at'     => Carbon::now(),
                'isFreeSession'  => 0,
                'call_type'      => $callType,
                'call_duration'  => $req['call_duration'],
                'call_method'    => $call_method,
                'is_emergency'   => 0,
                'IsSchedule'     => 1,
                'schedule_date'  => $req['schedule_date'],
                'schedule_time'  => $req['schedule_time'],
                'deduction'      => $totalCharge,
            ]);
            $this->initializeAgoraCredentials($callRequest);

            // Update AstroFreePaid = 1 for this astrologer
            DB::table('astrologers')->where('id', $req['astrologer_id'])->increment('AstroFreePaid',1);
                
            // 6. Save deduction in call_request_apoinments
            DB::table('call_request_apoinments')->insert([
                'callId'        => $callRequest->id,
                'userId'        => $id,
                'astrologerId'  => $req['astrologer_id'],
                'amount'        => $totalCharge,
                'call_duration' => $req['call_duration'],
                'call_method'   => $call_method,
                'status'        => 'Pending',
                'IsActive'      => 1,
                'created_at'    => Carbon::now(),
                'updated_at'    => Carbon::now(),
            ]);

            $this->notifyAstrologerOfCallRequest($callRequest);

            return response()->json([
                'message' => 'Scheduled Call Appointment Created Successfully',
                'callId' => $callRequest->id,
                'channelName' => $callRequest->channelName,
                'token' => $callRequest->token,
                'call_method' => $callRequest->call_method,
                'call_type' => $callRequest->call_type,
                'deductedAmount' => $totalCharge,
                'remainingWalletBalance' => $walletAmount - $totalCharge,
                'schedule' => [
                    'date' => $req['schedule_date'],
                    'time' => $req['schedule_time'],
                ],
                'status' => 200,
            ], 200);
        }

        // Instant Call Flow (First Free applies to Chat only, never Calls)
        $isFreeAvailable = false;


        $professionTitle = DB::table('systemflag')->where('name', 'professionTitle')->value('value') ?? 'Partner';
        $astrologerOnlineOffline = DB::table('astrologers')->where('id', '=', $req['astrologer_id'])->first();
        
        $timeout = config('app.astrologer_online_timeout', 180);
        // Heartbeat staleness is only a safety fallback — if the astrologer has explicitly
        // set callStatus = 'Online', trust that and don't block due to a delayed heartbeat ping.
        $isExplicitlyOnline = $astrologerOnlineOffline && $astrologerOnlineOffline->callStatus === 'Online';
        $isStale = !$isExplicitlyOnline && (
            !$astrologerOnlineOffline ||
            !$astrologerOnlineOffline->last_seen_at ||
            \Carbon\Carbon::parse($astrologerOnlineOffline->last_seen_at)->addSeconds($timeout)->isPast()
        );

        if ($astrologerOnlineOffline->callStatus == "Offline" || $astrologerOnlineOffline->callStatus == "Busy" || $isStale) {
            if ($astrologerOnlineOffline->callStatus == "Offline" && $astrologerOnlineOffline->emergencyCallStatus) {
                // allow emergency call
            } else {
                return response()->json([
                    'message' => 'Call request cannot be sent. The ' . $professionTitle . ' is currently unavailable.',
                    'recordList' => [
                        'message' => 'Call request cannot be sent. The ' . $professionTitle . ' is currently unavailable.',
                    ],
                    'status' => 409,
                ], 409);
            }
        }
         
        $firstFreerecharge = DB::table('systemflag')->where('name', 'FirstFreeChatRecharge')->select('value')->first();
        $minAmount = DB::table('systemflag')->where('name', 'MinAmountFreeChatCall')->select('value')->first();
        $wallets = DB::table('user_wallets')->where('userId', $id)->first();
        $astrologerEmergency = DB::table('astrologers')->where('id', $req['astrologer_id'])->value('emergencyCallStatus');

        $minAmountValue = (float) $minAmount->value;
        $walletAmount = $wallets ? (float) $wallets->amount : 0;

        if ($isFreeAvailable && $firstFreerecharge->value == 1 && ($walletAmount < $minAmountValue)) {
            return response()->json([
                'recordList' => [
                    'message' => 'Please Recharge First to use free call',
                    'minAmount' => (int) $minAmount->value
                ],
                'status' => 400,
            ], 400);
        }

        $astrologer = DB::table('astrologers')->where('id', $req['astrologer_id'])->first();
        $isPaidCall = true;
        $callDurationSeconds = (int) ($req['call_duration'] ?? 0);

        if ($isPaidCall) {
            // Paid instant call: no fixed length from the app. The call may last as many whole minutes as the
            // wallet can pay at the effective rate (same rules as endCall), capped by the Agora token lifetime.
            $ratePerMinute = $this->instantCallRatePerMinute($astrologer, (int) $id, (int) $callType, (bool) $astrologerEmergency);
            if ($ratePerMinute > 0) {
                $affordableMinutes = (int) floor(($walletAmount + 0.00001) / $ratePerMinute);
                if ($affordableMinutes < 1) {
                    return response()->json([
                        'recordList' => [
                            'message' => 'Insufficient Wallet Balance',
                            'minAmount' => (int) ceil($ratePerMinute)
                        ],
                        'status' => 400,
                    ], 400);
                }
                // Initial grant: the length the app asked for (it extends minute by minute via updatecallMinute),
                // but never more than the wallet can pay; at least one minute.
                $maxSeconds = (int) config('calls.max_instant_call_seconds', 7200);
                $requested = $callDurationSeconds > 0 ? $callDurationSeconds : 60;
                $callDurationSeconds = max(60, min($requested, $affordableMinutes * 60, $maxSeconds));
            } elseif ($callDurationSeconds <= 0) {
                $callDurationSeconds = (int) config('calls.max_instant_call_seconds', 7200); // zero-rate astrologer
            }
        } else {
            // Genuine First Free Call: MinAmountFreeChatCall (₹50) was already verified above; do not charge full call_duration against wallet.
            if ($callDurationSeconds <= 0) {
                $callDurationSeconds = 300;
            }
        }

        $apiKey = DB::table('systemflag')->where('name', 'ExotelKey')->pluck('value')->first();
        $apiToken = DB::table('systemflag')->where('name', 'ExotelToken')->pluck('value')->first();
        $subdomain = DB::table('systemflag')->where('name', 'ExotelSubdomain')->pluck('value')->first();
        $sid = DB::table('systemflag')->where('name', 'ExotelSid')->pluck('value')->first();
        $callerId = DB::table('systemflag')->where('name', 'ExotelCallerId')->pluck('value')->first();

        $userNo = DB::table('users')->where('id', $id)->pluck('contactNo')->first();
        $astrologerNo = DB::table('astrologers')->where('id', $req['astrologer_id'])->pluck('contactNo')->first();
        $max_request = DB::table('systemflag')->where('name', 'MaxRequestNumber')->select('value')->first();


        if ($apiKey && $apiToken && $subdomain && $sid && $callerId && $callType === 10 && $userNo && $astrologerNo) {
            $call_method = "exotel";
        }

        // Count pending call requests
        $pendingChatRequests = ChatRequest::where('userId', $id)
            ->where('chatStatus', 'Pending')
            ->count();

        // Count pending call requests
        $pendingCallRequests = CallRequest::where('userId', $id)
            ->where('callStatus', 'Pending')
            ->count();

        // Calculate total pending requests
        $totalPendingRequests = $pendingChatRequests + $pendingCallRequests;

        if ($totalPendingRequests >= $max_request->value) {
            return response()->json([
                'message' => 'You cannot send more than ' . $max_request->value . ' requests',
                'recordList' => [
                    'message' => 'You cannot send more than ' . $max_request->value . ' requests',
                ],
                'status' => 409,
            ], 409);
        }

        // Create Call Request
        $callDataToCreate = [
            'astrologerId' => $req['astrologer_id'],
            'userId' => $id,
            'callStatus' => 'Pending',
            'isFreeSession' => 0,
            'call_type' => $callType,
            'call_duration' => $callDurationSeconds,
            'call_method' => $call_method,
            'is_emergency' => $astrologerEmergency ?? 0,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
            'validated_till' => Carbon::now()->addMinute(5),
            'IsSchedule' => 0,
        ];
        if (CallBillingService::hasLifecycleColumns()) {
            $callDataToCreate['requested_at'] = Carbon::now();
        }
        $callrequestdata = CallRequest::create($callDataToCreate);
        $this->initializeAgoraCredentials($callrequestdata);


        // Update AstroFreePaid = 1 for this astrologer
        // DB::table('astrologers')->where('id', $req['astrologerId'])->update(['AstroFreePaid' => 1]);

        DB::table('astrologers')
            ->where('id', $req['astrologer_id'])
            ->update([
                'AstroFreePaid' => DB::raw('COALESCE(AstroFreePaid, 0) + 1'),
                'updated_at'    => now(),
            ]);

        // Send Instant Notification to Astrologer
        $astrologer = DB::table('astrologers')->where('id', $req['astrologer_id'])->first();
        $astrologerUser = DB::table('users')->where('id', $astrologer->userId)->first();
        $user = DB::table('users')->where('id', $id)->first();

        // Astrologer ke devices
        $astrologerDevices = DB::table('user_device_details')->where('userId', $astrologer->userId)->where('isActive', 1)->get();
        // User ke devices (fcmToken ke liye)
        $userDevices = DB::table('user_device_details')->where('userId', $user->id)->get();

        $blankimg = asset('public/blank.png');
  $call='';
            if($callType === 10){
                $call='audio call';
            }else if($callType === 11){
                $call='video call';
            }


            $blankimg='/build/assets/images/person.png';


            $userInfo = DB::table('users')->where('id', '=', $id)->first();
            $userDevice = DB::table('user_device_details')->where('userId', '=', $id)->first();
            $userName = ($userInfo && $userInfo->name) ? $userInfo->name : 'User';
            $userProfile = ($userInfo && $userInfo->profile) ? $userInfo->profile : $blankimg;
            $userFcmToken = $userDevice ? $userDevice->fcmToken : null;

            $userDeviceDetail = DB::table('user_device_details')
            ->JOIN('astrologers', 'astrologers.userId', '=', 'user_device_details.userId')
            ->where('user_device_details.isActive', 1)
            ->WHERE('astrologers.id', '=', $req['astrologer_id'])
            ->SELECT('user_device_details.*','astrologers.userId as astrologerUserId', 'astrologers.name')
            ->get();

            $astrologer = DB::Table('astrologers')
                ->leftjoin('user_device_details', 'user_device_details.userId', 'astrologers.userId')
                ->where('astrologers.id', '=', $callrequestdata->astrologerId)
                ->select('astrologers.name', 'astrologers.profileImage', 'user_device_details.fcmToken')
                ->get();

            if ($userDeviceDetail && count($userDeviceDetail) > 0) {
                $oneSignalService = new \App\services\OneSignalService();
                $userPlayerIds = $userDeviceDetail->pluck('subscription_id')
                    ->merge($userDeviceDetail->pluck('subscription_id_web'))
                    ->values()->toArray();
                
                $oneSignalService->sendNotification(
                    $userPlayerIds,
                    [
                        'title' => 'Hey '.$userDeviceDetail[0]->name.', you received a '.$call.' request from ' . $userName,
						'body' => [
                            "notificationType" => 2,
                            "id" => $id,
                            "name" => $userName,
                            "profile" => $userProfile,
                            "token" => $callrequestdata->token,
                            "callId" => $callrequestdata->id,
                            "call_type" => $callrequestdata->call_type,
                            "requestType" => $callType === 11 ? 'video' : 'audio',
                            "requestId" => $callrequestdata->id,
                            "customerId" => $callrequestdata->userId,
                            "astrologerId" => $callrequestdata->astrologerId,
                            "call_duration" => $callrequestdata->call_duration,
                            'fcmToken' => $userFcmToken,
                            'description' => 'Hey '.$userDeviceDetail[0]->name.', you received a '.$call.' request from ' . $userName,
                            'icon' => asset('public/notification-icon/telephone-call.png'),
                            'call_method'=>$call_method??'agora',
                            'sound' => 'app_sound',
                        ],
                        'priority' => 'custom'
                    ]
                );

                FCMService::send(
                    $userDeviceDetail,
                    [
                        'title' => 'Hey '.$userDeviceDetail[0]->name.', you received a '.$call.' request from ' . $userName,
                        'body' => [
                            'notificationType' => 2,
                            'requestType' => $callType === 11 ? 'video' : 'audio',
                            'requestId' => $callrequestdata->id,
                            'callRequestId' => $callrequestdata->id,
                            'customerId' => $callrequestdata->userId,
                            'astrologerId' => $callrequestdata->astrologerId,
                            'id' => $callrequestdata->userId,
                            'name' => $userName,
                            'profile' => $userProfile,
                            'callId' => $callrequestdata->id,
                            'call_type' => $callrequestdata->call_type,
                            'call_duration' => $callrequestdata->call_duration,
                            'call_method' => $callrequestdata->call_method,
                            'description' => 'Hey '.$userDeviceDetail[0]->name.', you received a '.$call.' request from ' . $userName,
                            'icon' => asset('public/notification-icon/telephone-call.png'),
                            'sound' => 'app_sound',
                        ],
                    ]
                );

				 $notification = array(
                    'userId' => $userDeviceDetail[0]->astrologerUserId,
                    'title' => 'Receive '.ucwords($call).'  ',
                    'description' => 'Hey '.$userDeviceDetail[0]->name.', you received '.$call.' request from ' . $userName,
                    'notificationId' => null,
                    'createdBy' => $userDeviceDetail[0]->astrologerUserId,
                    'modifiedBy' => $userDeviceDetail[0]->astrologerUserId,
                    'notification_type' => 1,
					 'callRequestId' => $callrequestdata->id,
                     'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                DB::table('user_notifications')->insert($notification);
            }

            $agoraToken = $this->customerAgoraToken($callrequestdata);
            $serverTime = Carbon::now()->toIso8601String();
            $requestType = $callType === 11 ? 'video' : 'audio';

            $callPayload = [
                'id' => $callrequestdata->id,
                'callId' => $callrequestdata->id,
                'astrologerId' => $callrequestdata->astrologerId,
                'userId' => $callrequestdata->userId,
                'callStatus' => $callrequestdata->callStatus,
                'channelName' => $callrequestdata->channelName,
                'token' => $agoraToken,
                'call_type' => $callrequestdata->call_type,
                'call_duration' => $callrequestdata->call_duration,
                'requestType' => $requestType,
                'call_method' => $callrequestdata->call_method,
                'serverTime' => $serverTime,
            ];

            return response()->json([
                'message' => 'Instant Call Request Sent Successfully',
                'callId' => $callrequestdata->id,
                'callStatus' => $callrequestdata->callStatus,
                'channelName' => $callrequestdata->channelName,
                'token' => $agoraToken,
                'call_type' => $callrequestdata->call_type,
                'requestType' => $requestType,
                'call_method' => $callrequestdata->call_method,
                'serverTime' => $serverTime,
                'recordList' => $callPayload,
                'status' => 200,
            ], 200);
         } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }


    public function randomCall(Request $request)
{
    try {
        // Check if user is authenticated
        $user = Auth::guard('api')->user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
        }

        $userId = $user->id;
            $callType = $this->normalizeCallType($request->call_type ?? $request->type ?? 10);
            if ($callType === null) {
                return response()->json(['message' => 'call_type must be audio, video, 10, or 11.', 'status' => 400], 400);
            }

        // Check if user already has pending or completed chat/call
        $hasChat = DB::table('chatrequest')
            ->where('userId', $userId)
            ->whereIn('chatStatus', ['Completed', 'Pending'])
            ->exists();

        $hasCall = DB::table('callrequest')
            ->where('userId', $userId)
            ->whereIn('callStatus', ['Completed', 'Pending'])
            ->exists();

        if ($hasChat || $hasCall) {
            return response()->json([
                'message' => 'You already have an active chat or call request.',
                'status' => 400
            ], 400);
        }

        // Get maximum concurrent chat/call limit from systemflag
        $maxChatCallLimit = (int) DB::table('systemflag')
            ->where('name', 'MaxChatCallRequest')
            ->value('value') ?? 3;

        $timeout = config('app.astrologer_online_timeout', 180);

        // Fetch eligible astrologers
        $eligibleAstrologers = DB::table('astrologers')
            ->where('callStatus', 'Online')
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', \Carbon\Carbon::now()->subSeconds($timeout))
            ->where('isVerified', '1')
            ->whereRaw('COALESCE(AstroFreePaid, 0) < ?', [$maxChatCallLimit]) // Skip astrologers who reached their limit
            ->get();

        if ($eligibleAstrologers->isEmpty()) {
            return response()->json([
                'message' => 'No astrologer available right now. Please try again later.',
                'status' => 400
            ], 400);
        }

        // Filter astrologers who have not exceeded active request limit
        $availableAstrologers = $eligibleAstrologers->filter(function ($astro) use ($maxChatCallLimit) {
            $activeCalls = DB::table('callrequest')
                ->where('astrologerId', $astro->id)
                ->whereIn('callStatus', ['Pending', 'Ongoing'])
                ->count();

            $activeChats = DB::table('chatrequest')
                ->where('astrologerId', $astro->id)
                ->whereIn('chatStatus', ['Pending', 'Ongoing'])
                ->count();

            $totalActive = $activeCalls + $activeChats;

            return $totalActive < $maxChatCallLimit;
        });

        // Pick a random eligible astrologer
        $astrologer = $availableAstrologers->shuffle()->first();

        if (!$astrologer) {
            return response()->json([
                'message' => 'All astrologers are busy at the moment. Please try again shortly.',
                'status' => 400
            ], 400);
        }

        // Determine call method (default manual)
        $call_method = $this->resolveCallMethod($callType);
        $apiKey = DB::table('systemflag')->where('name', 'ExotelKey')->value('value');
        $apiToken = DB::table('systemflag')->where('name', 'ExotelToken')->value('value');
        $subdomain = DB::table('systemflag')->where('name', 'ExotelSubdomain')->value('value');
        $sid = DB::table('systemflag')->where('name', 'ExotelSid')->value('value');
        $callerId = DB::table('systemflag')->where('name', 'ExotelCallerId')->value('value');

        if ($apiKey && $apiToken && $subdomain && $sid && $callerId && $callType === 10) {
            $call_method = "exotel";
        }

        $defaultCallTime = DB::table('systemflag')->where('name', 'defaultcalltime')->value('value') ?? 60;

        // Create instant call request
        $callRequest = CallRequest::create([
            'astrologerId'   => $astrologer->id,
            'userId'         => $userId,
            'callStatus'     => 'Pending',
            'isFreeSession'  => 0,
            'call_type'      => $callType,
            'call_duration'  => $request->call_duration ?? (int) $defaultCallTime,
            'call_method'    => $call_method,
            'is_emergency'   => $astrologer->emergencyCallStatus ?? 0,
            'created_at'     => Carbon::now(),
            'updated_at'     => Carbon::now(),
            'IsSchedule'     => 0,
        ]);
        $this->initializeAgoraCredentials($callRequest);

        // Increase astrologer’s AstroFreePaid count (usage)
        DB::table('astrologers')->where('id', $astrologer->id)->update([
            'AstroFreePaid' => DB::raw('COALESCE(AstroFreePaid, 0) + 1'),
            'updated_at'    => Carbon::now()
        ]);

        $this->notifyAstrologerOfCallRequest($callRequest);

        return response()->json([
            'message'        => 'Call Request Sent Successfully',
            'callId'         => $callRequest->id,
            'astrologerId'   => $astrologer->id,
            'astrologerName' => $astrologer->name,
            'requestType'    => $callType === 11 ? 'video' : 'audio',
            'requestId'      => $callRequest->id,
            'callRequestId'  => $callRequest->id,
            'channelName'    => $callRequest->channelName,
            'token'          => $callRequest->token,
            'call_type'      => $callType,
            'call_method'    => $callRequest->call_method,
            'status'         => 200,
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'message' => $e->getMessage(),
            'status'  => 500
        ], 500);
    }
}

    public function getCallRequest(Request $req)
    {
        try {
            $data = $req->only(
                'astrologer_id',
            );
            $validator = Validator::make($data, [
                'astrologer_id' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $now = Carbon::now();
            $expiredUpdate = ['callStatus' => 'Rejected', 'updated_at' => $now];
            if (CallBillingService::hasLifecycleColumns()) {
                $expiredUpdate['call_ended_at'] = $now;
                $expiredUpdate['termination_reason'] = 'expired';
                $expiredUpdate['ended_by'] = 'system';
            }
            DB::table('callrequest')
                ->where('astrologerId', '=', $req->astrologer_id)
                ->where('callStatus', '=', 'Pending')
                ->whereNotNull('validated_till')
                ->where('validated_till', '<', $now)
                ->update($expiredUpdate);

            $callRequest = DB::table('callrequest')
                ->join('users', 'users.id', '=', 'callrequest.userId')
                ->leftJoin(
                    DB::raw('(SELECT * FROM intakeform WHERE id IN (SELECT MAX(id) FROM intakeform GROUP BY userId)) as intakeform'),
                    'intakeform.userId',
                    '=',
                    'callrequest.userId'
                )
                // ->leftJoin('user_device_details', 'user_device_details.userId', 'users.id')
                ->leftJoin(
    DB::raw('(SELECT * FROM user_device_details WHERE id IN (SELECT MAX(id) FROM user_device_details GROUP BY userId)) as user_device_details'),
    'user_device_details.userId',
    '=',
    'users.id'
)

                ->where('astrologerId', '=', $req->astrologer_id)
                ->where('callStatus', '=', 'Pending')
                ->where(function ($q) use ($now) {
                    $q->whereNull('callrequest.validated_till')
                        ->orWhere('callrequest.validated_till', '>=', $now);
                })
                ->selectRaw(
                    'users.*,
                 callrequest.id as callId, callrequest.userId, callrequest.astrologerId,
                 callrequest.callStatus, callrequest.channelName, callrequest.token, callrequest.totalMin,
                 callrequest.inr_usd_conversion_rate, callrequest.callRate, callrequest.deduction,
                 callrequest.call_duration, callrequest.created_at as callcreatedat, callrequest.updated_at,
                 callrequest.deductionFromAstrologer, callrequest.sId, callrequest.sId1,
                 callrequest.chatId, callrequest.isFreeSession, callrequest.call_type, callrequest.call_method,
                 callrequest.validated_till, callrequest.is_emergency, callrequest.IsSchedule,
                 CONCAT(callrequest.schedule_date, " ", callrequest.schedule_time) as schedule_datetime,
                 COALESCE(NULLIF(users.name, NULL), intakeform.name) as name,
                 COALESCE(NULLIF(users.birthDate, NULL), intakeform.birthDate) as birthDate,
                 COALESCE(NULLIF(users.birthTime, NULL), intakeform.birthTime) as birthTime,
                 COALESCE(NULLIF(users.birthPlace, NULL), intakeform.birthPlace) as birthPlace'
                )
                ->orderByDesc('callrequest.created_at');

            if ($req->startIndex >= 0 && $req->fetchRecord) {
                $callRequest->skip($req->startIndex);
                $callRequest->take($req->fetchRecord);
            }
            $callRequest = $callRequest->get();

            if ($callRequest && count($callRequest) > 0) {
                for ($i = 0; $i < count($callRequest); $i++) {
                    $userDeviceDetail = DB::table('user_device_details')->where('userId', $callRequest[$i]->id)->first();
                    if ($userDeviceDetail)
                        $callRequest[$i]->fcmToken = $userDeviceDetail->fcmToken;
                }
            }

            return response()->json([
                'messge' => 'getCallRequest Successfully',
                'status' => 200,
                'recordList' => $callRequest,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }


    public function rejectCallRequest(Request $req)
    {
        try {
              $auth = resolveUserAndToken($req);
            $user = $auth['user'];
            $token = $auth['token'];
            if(!$token){
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            
            $data = $req->only('callId');
            $validator = Validator::make($data, [
                'callId' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $callRequest = CallRequest::find($req->callId);
            $currenttimestamp = Carbon::now();
            if ($callRequest) {
                $astroUserId = DB::table('astrologers')->where('id', $callRequest->astrologerId)->value('userId');
                if (!$astroUserId || (int) $astroUserId !== (int) $user->id) {
                    return response()->json(['message' => 'Unauthorized astrologer', 'status' => 403], 403);
                }
                if ($callRequest->callStatus !== 'Pending') {
                    return response()->json(['message' => 'Call request is no longer pending.', 'status' => 409], 409);
                }
                $callRequest->callStatus = 'Rejected';
                if (CallBillingService::hasLifecycleColumns()) {
                    $callRequest->call_ended_at = $currenttimestamp;
                    $callRequest->termination_reason = 'rejected';
                    $callRequest->ended_by = 'astrologer';
                }
                $callRequest->updated_at = $currenttimestamp;
                $callRequest->update();
                CallEventNotifier::notifyCustomerRejected($callRequest);
                $appointment = DB::table('call_request_apoinments')
                    ->where('callId', $callRequest->id)
                    ->where('status', 'Pending')
                    ->first();
                // 🔹 Call private refund function
                if ($appointment) {
                    $this->processRefund($callRequest->id, $appointment);
                }



                // by bhusan
                $userDeviceDetail = DB::table('user_device_details as usd')
                    ->where('usd.isActive', 1)
                    ->where('usd.userId', '=', $callRequest->userId)
                    ->select('usd.*')
                    ->get();
                $astrologer = DB::table('astrologers')
                    ->where('id', '=', $callRequest->astrologerId)
                    ->select('astrologers.name')
                    ->get();
                $call = DB::table('callrequest')
                    ->where('id', $req->callId)
                    ->select('call_type')
                    ->get();

                $call_type = '';
                if ($call[0]->call_type == '10') {
                    $call_type = 'audio call';
                } else if ($call[0]->call_type == '11') {
                    $call_type = 'video call';
                }

                if ($userDeviceDetail && count($userDeviceDetail) > 0) {
                    try {
                        $oneSignalService = new OneSignalService();
                        $userPlayerIds = $userDeviceDetail->pluck('subscription_id')
                            ->merge($userDeviceDetail->pluck('subscription_id_web'))
                            ->values()->toArray();
                        $notification = [
                            'title' => '' . ucwords($call_type) . ' missed with ' . $astrologer[0]->name,
                            'body' => [
                                'description' => 'Sorry, your ' . $call_type . ' request was not accepted this time. Please try again later or explore other conversations.',
                                'icon' => 'public/notification-icon/telephone-call.png',
                                'notification_type' => 8,
                            ],
                        ];
                        $response = $oneSignalService->sendNotification($userPlayerIds, $notification);
                    } catch (\Throwable $e) {
                        logger()->warning('Call reject OneSignal failed', ['callId' => $callRequest->id, 'error' => class_basename($e)]);
                    }
                    $notification = [
                        'userId' => $callRequest->userId,
                        'title' => '' . ucwords($call_type) . ' missed with ' . $astrologer[0]->name,
                        'description' => 'Sorry, your ' . $call_type . ' request was not accepted this time. Please try again later or explore other conversations.',
                        'notificationId' => null,
                        'createdBy' => $callRequest->userId,
                        'modifiedBy' => $callRequest->userId,
                        'notification_type' => 1,
                        'callRequestId' => $callRequest->id,
                        'created_at' => Carbon::now(),
                        'updated_at' => Carbon::now(),
                    ];
                    DB::table('user_notifications')->insert($notification);
                }

                return response()->json([
                    'messge' => 'Reject Call Request Successfully',
                    'status' => 200,
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    private function processRefund($callId, $appointment)
    {
        $currenttimestamp = Carbon::now();

        // 2️⃣ Update appointment status to "Refunded"
        DB::table('call_request_apoinments')
            ->where('id', $appointment->id)
            ->update([
                'status' => 'Refunded',
                'updated_at' => $currenttimestamp,
            ]);

        // 3️⃣ Add refunded amount to user's wallet
        $wallet = DB::table('user_wallets')->where('userId', $appointment->userId)->first();
        if ($wallet) {
            $newAmount = (float)$wallet->amount + (float)$appointment->amount;
            DB::table('user_wallets')->where('userId', $appointment->userId)->update([
                'amount' => $newAmount,
                'updated_at' => $currenttimestamp,
                'modifiedBy' => $appointment->userId,
            ]);
        } else {
            // Insert new wallet record if not exists
            DB::table('user_wallets')->insert([
                'userId' => $appointment->userId,
                'amount' => $appointment->amount,
                'isActive' => 1,
                'isDelete' => 0,
                'createdBy' => $appointment->userId,
                'modifiedBy' => $appointment->userId,
                'created_at' => $currenttimestamp,
                'updated_at' => $currenttimestamp,
            ]);
        }
        $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();
        // 4️⃣ Insert refund record in payments table
        DB::table('payment')->insert([
            'paymentMode' => 'Refund',
            'payment_for' => 'wallet',
            'paymentReference' => 'REFUND-' . $callId . '-' . time(),
            'inr_usd_conversion_rate' => $inr_usd_conv_rate->value, // optional, can be set if needed
            'amount' => $appointment->amount,
            'userId' => $appointment->userId,
            'paymentStatus' => 'Success',
            'signature' => null,
            'orderId' => 'ORDER-' . $callId . '-' . time(),
            'cashback_amount' => 0,
            'payment_order_info' => 'Refund for rejected callId ' . $callId,
            'durationchat' => null,
            'chatId' => null,
            'durationcall' => $appointment->call_duration,
            'callId' => $callId,
            'created_at' => $currenttimestamp,
            'updated_at' => $currenttimestamp,
            'createdBy' => $appointment->userId,
            'modifiedBy' => $appointment->userId,
        ]);
    }



    public function removeFromWaitlist(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = $req->only(
                'callId',
            );
            $validator = Validator::make($data, [
                'callId' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $callRequest = CallRequest::find($req->callId);
            $callRequest->Delete();
            return response()->json([
                'messge' => 'Remove Call Request Successfully',
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

     public function acceptCallRequest(Request $req)
    {
        try {
             $auth = resolveUserAndToken($req);
            $user = $auth['user'];
            $token = $auth['token'];
            if(!$token){
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = $user->id;
            }
            $data = $req->only(
                'callId',
            );
            $validator = Validator::make($data, [
                'callId' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $callRequest = CallRequest::find($req->callId);
            if (!$callRequest) {
                return response()->json(['message' => 'Call request not found.', 'status' => 404], 404);
            }
            $astroUserId = DB::table('astrologers')->where('id', $callRequest->astrologerId)->value('userId');
            if (!$astroUserId || (int) $astroUserId !== (int) $id) {
                return response()->json(['message' => 'Unauthorized astrologer', 'status' => 403], 403);
            }
            $currenttimestamp = Carbon::now();
            $accepted = DB::transaction(function () use ($callRequest, $currenttimestamp) {
                $locked = CallRequest::whereKey($callRequest->id)->lockForUpdate()->first();
                if (!$locked || $locked->callStatus !== 'Pending') {
                    return false;
                }
                if ($locked->validated_till && Carbon::parse($locked->validated_till)->isPast()) {
                    $locked->callStatus = 'Rejected';
                    $locked->updated_at = $currenttimestamp;
                    $locked->save();
                    return false;
                }
                $locked->callStatus = 'Accepted';
                if (CallBillingService::hasLifecycleColumns() && empty($locked->accepted_at)) {
                    $locked->accepted_at = $currenttimestamp;
                }
                $locked->updated_at = $currenttimestamp;
                $locked->save();
                return true;
            });
            if (!$accepted) {
                return response()->json(['message' => 'Call request has already been accepted, rejected, or expired.', 'status' => 409], 409);
            }
            $callRequest->refresh();
            $this->initializeAgoraCredentials($callRequest);

            DB::table('callrequest')
                ->where('userId', $callRequest->userId)
                ->where('id', '!=', $callRequest->id)
                ->whereIn('callStatus', ['Pending', 'Accepted'])
                ->delete();

            DB::table('astrologers')->where('id', $callRequest->astrologerId)->update([
                'callStatus' => 'Busy',
                'chatStatus' => 'Busy',
                'updated_at' => $currenttimestamp,
            ]);

            $this->notifyCustomerOfAcceptedCall($callRequest);
            CallEventNotifier::notifyAstrologerAccepted($callRequest);

            return response()->json(array_merge([
                'messge' => 'call Request Accept Successfully',
                'status' => 200,
            ], $this->callCredentialPayload($callRequest)), 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }
   public function storeToken(Request $req, HundredMsService $hundredMsService)
    {
        try {

            $data = $req->only(
                'callId',
                'token',
                'channelName'
            );

            $validator = Validator::make($data, [
                'callId' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $callRequest = CallRequest::find($req->callId);
            if (!$callRequest) {
                return response()->json(['message' => 'Call request not found.', 'status' => 404], 404);
            }

            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            $astrologerUserId = DB::table('astrologers')
                ->where('id', $callRequest->astrologerId)
                ->value('userId');
            if (!$user || ((int) $callRequest->userId !== (int) $user->id && (int) $astrologerUserId !== (int) $user->id)) {
                return response()->json(['message' => 'Unauthorized', 'status' => 403], 403);
            }

            // Agora: storeToken is read-only. It never replaces the call's Agora channel/token (issued at call
            // creation and already sent to the customer), never changes the call status, and never starts billing
            // (billing starts through callRequest/billingStatus or the customer's acceptCallRequest).
            // HMS, Zego and Exotel keep the existing behaviour below.
            if ($callRequest->call_method === 'agora') {
                if (!in_array($callRequest->callStatus, ['Accepted', 'Confirmed'], true)) {
                    return response()->json([
                        'message' => $callRequest->callStatus === 'Pending'
                            ? 'Call request has not been accepted yet.'
                            : 'Call request is no longer active.',
                        'status' => 409,
                        'callStatus' => $callRequest->callStatus,
                        'callId' => $callRequest->id,
                    ], 409);
                }

                // Creates credentials only when the call has none; existing ones are never overwritten.
                $this->initializeAgoraCredentials($callRequest);

                if (is_string($req->channelName) && trim($req->channelName) !== '' && trim($req->channelName) !== (string) $callRequest->channelName) {
                    logger()->warning('storeToken: client-supplied Agora channel ignored', ['callId' => $callRequest->id]);
                }

                return response()->json(array_merge([
                    'channelName' => $callRequest->channelName,
                    'requestType' => (int) $callRequest->call_type === 11 ? 'video' : 'audio',
                    'requestId' => $callRequest->id,
                    'callRequestId' => $callRequest->id,
                    'callId' => $callRequest->id,
                    'customerId' => $callRequest->userId,
                    'astrologerId' => $callRequest->astrologerId,
                    'call_type' => $callRequest->call_type,
                    'status' => 200,
                ], $this->callCredentialPayload($callRequest)), 200);
            }

            $shouldNotify = $callRequest->callStatus === 'Pending';

            if ($callRequest->call_method == 'exotel') {
                $connectCall = Http::withoutVerifying()->post(url('/') . '/api/connectCall', [
                    'callId' => $req->callId,
                ])->json();
            }

            $call_type = '';
            if ($callRequest->call_type == '10') {
                $call_type = 'audio call';
            } else if ($callRequest->call_type == '11') {
                $call_type = 'video call';
            }
            if ($req->fromWeb && $callRequest->call_method !== 'agora') {
               $req->channelName = 'AstroWayGuru_'.$callRequest->astrologerId.'_'.$req->callId;
            }
            
            $astrologer = DB::Table('astrologers')
                ->leftjoin('user_device_details', 'user_device_details.userId', 'astrologers.userId')
                ->where('astrologers.id', '=', $callRequest->astrologerId)
                ->select('astrologers.name as name', 'astrologers.profileImage', 'user_device_details.fcmToken', 'astrologers.charge', 'astrologers.videoCallRate')
                ->get();
            if ($callRequest->call_method == 'hms') {

                if ($callRequest->call_duration < 120) {
                    return response()->json([
                        'message' => 'HundredMS allowed minimum 2 min call duration',
                        'status' => 400,
                        'error' => true,
                    ], 400);
                }

                if ($callRequest->call_type == '11') {
                    $hmsReponse  = $hundredMsService->createHmsRoom(systemflag('hmsVideoRole') ?? 'video-moderator', $req->channelName, $callRequest->call_duration);
                } else if ($callRequest->call_type == '10') {
                    $hmsReponse  = $hundredMsService->createHmsRoom(systemflag('hmsAudioRole') ?? 'audio-moderator', $req->channelName, $callRequest->call_duration);
                }
                if ($hmsReponse['success'] == false) {
                    return $hmsReponse;
                }
                $req->token = $hmsReponse['auth_token'];
            }
			 if ($callRequest->call_method == 'zegocloud') {
                $token = $this->zegoApi->generateToken($req->callId, $req->channelName, $callRequest->call_duration);
                $req->token = $token;
            }
            if ($callRequest->call_method == 'agora') {
                // Keep the channel/token the Astrologer app generated and is joining (sent here); the Customer gets the same.
                $this->initializeAgoraCredentials($callRequest, $req->channelName, $req->token);
                $req->token = $callRequest->token;
                $req->channelName = $callRequest->channelName;
            }
            $currenttimestamp = Carbon::now()->toDateTimeString();
            if (in_array($callRequest->callStatus, ['Pending', 'Accepted'], true)) {
                if (CallBillingService::hasLifecycleColumns() && empty($callRequest->accepted_at)) {
                    $callRequest->accepted_at = $currenttimestamp;
                }
                if (CallBillingService::hasLifecycleColumns() && empty($callRequest->call_started_at)) {
                    $callRequest->call_started_at = $currenttimestamp;
                }
                $callRequest->callStatus = 'Confirmed';
            }
            $callRequest->updated_at = $currenttimestamp;
            if ($callRequest->call_method !== 'agora') {
                $callRequest->token = $req->token;
                $callRequest->channelName = $req->channelName;
            }
            $callRequest->save();
            $userDeviceDetail = DB::table('user_device_details')
                ->WHERE('user_device_details.userId', '=', $callRequest->userId)
                ->where('isActive', 1)
                ->SELECT('user_device_details.*')
                ->get();

            $user_wallet = DB::table('user_wallets')->where('userId', $callRequest->userId)->first();
            if ($user_wallet) {
                $walletamount = $user_wallet->amount;
            } else {
                $walletamount = 0;
            }


            $blankimg = '/build/assets/images/person.png';

            if ($shouldNotify && $userDeviceDetail && count($userDeviceDetail) > 0) {
                CallEventNotifier::notifyCustomerAccepted(
                    $callRequest,
                    $this->customerAgoraToken($callRequest),
                    $astrologer[0] ?? null
                );
                // by bhusan
                $notification = array(
                    'userId' => $callRequest->userId,
                    'title' => 'Congrats, your ' . $call_type . ' request accepted by ' . $astrologer[0]->name,
                    'description' => 'Get ready to connect and engage in meaningful conversation',
                    'notificationId' => null,
                    'createdBy' => $userDeviceDetail[0]->id,
                    'modifiedBy' => $userDeviceDetail[0]->id,
                    'notification_type' => 1,
                    'callRequestId' => $callRequest->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                DB::table('user_notifications')->insert($notification);
                // end
            } elseif ($shouldNotify) {

                $notification = array(
                    'userId' => $callRequest->userId,
                    'title' => 'Congrats, your ' . $call_type . ' request accepted by ' . $astrologer[0]->name,
                    'description' => 'Get ready to connect and engage in meaningful conversation',
                    'notificationId' => null,
                    'createdBy' => $callRequest->userId,
                    'modifiedBy' => $callRequest->userId,
                    'notification_type' => 1,
                    'callRequestId' => $callRequest->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                DB::table('user_notifications')->insert($notification);
            }
            return response()->json(array_merge([
                'channelName' => $callRequest->channelName,
                'requestType' => (int) $callRequest->call_type === 11 ? 'video' : 'audio',
                'requestId' => $callRequest->id,
                'callRequestId' => $callRequest->id,
                'callId' => $callRequest->id,
                'customerId' => $callRequest->userId,
                'astrologerId' => $callRequest->astrologerId,
                'call_type' => $callRequest->call_type,
                'status' => 200,
            ], $this->callCredentialPayload($callRequest)), 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function endCall(Request $req)
    {
        try {
            $data = $req->only(
                'callId',
                'totalMin'
            );
            $validator = Validator::make($data, [
                'callId' => 'required',
                // 'totalMin' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $callData = DB::table('callrequest')->where('id', '=', $req->callId)->first();
            if (!$callData) {
                return response()->json(['message' => 'Call request not found.', 'status' => 404], 404);
            }

            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            $astrologerId = $user
                ? Astrologer::where('userId', $user->id)->value('id')
                : null;
            if (!$user || ((int) $callData->userId !== (int) $user->id && (int) $callData->astrologerId !== (int) $astrologerId)) {
                return response()->json(['message' => 'Unauthorized', 'status' => 403], 403);
            }

            $isCustomer = (int) $callData->userId === (int) $user->id;
            $endedBy = $isCustomer ? 'customer' : 'astrologer';
            $terminationReason = $isCustomer ? 'customer_ended' : 'astrologer_ended';

            $final = CallBillingService::finalizeCall(
                (int) $req->callId,
                $endedBy,
                $terminationReason,
                $req->sId ?? null,
                $req->sId1 ?? null
            );

            if (!empty($final['already_completed'])) {
                $existing = $final['call'];
                $secs = (int) ($final['connectedSeconds'] ?? 0);
                return response()->json([
                    'message' => 'Call Request End Successfully',
                    'status' => 200,
                    'recordList' => (float) ($final['deduction'] ?? 0),
                    'alreadyCompleted' => true,
                    'call_id' => (int) $existing->id,
                    'call_status' => (string) $existing->callStatus,
                    'call_started_at' => !empty($existing->call_started_at) ? Carbon::parse($existing->call_started_at)->toIso8601String() : null,
                    'ended_at' => !empty($existing->call_ended_at) ? Carbon::parse($existing->call_ended_at)->toIso8601String() : null,
                    'duration_seconds' => $secs,
                    'formatted_duration' => CallBillingService::formatDuration($secs),
                    'billable_minutes' => (int) ($existing->billed_minutes ?? $existing->totalMin ?? 0),
                    'rate_per_minute' => (float) ($existing->rate_per_minute ?? $existing->callRate ?? 0),
                    'total_deduction' => (float) ($final['deduction'] ?? 0),
                    'remaining_customer_balance' => (float) ($final['walletRemaining'] ?? 0),
                    'astrologer_earning' => (float) ($existing->deductionFromAstrologer ?? 0),
                    'end_reason' => $existing->termination_reason ?? null,
                ], 200);
            }
            if (!empty($final['inactive'])) {
                return response()->json(['message' => 'Call request is not active.', 'status' => 409], 409);
            }

            $deduction = (float) ($final['deduction'] ?? 0);

            foreach (['/api/addCallStatus', '/api/addStatus'] as $statusPath) {
                try {
                    Http::withoutVerifying()->timeout(5)->post(url('/') . $statusPath, [
                        'token' => $req->token,
                        'status' => 'Online',
                        'astrologerId' => $callData->astrologerId
                    ]);
                } catch (\Throwable $e) {
                    logger()->warning('Call end: astrologer status reset failed', ['callId' => $req->callId, 'path' => $statusPath, 'error' => class_basename($e)]);
                }
            }

            try {
                $firebaseProjectId = DB::table('systemflag')->where('name', 'firebaseprojectId')->select('value')->first();
                if ($firebaseProjectId && !empty($firebaseProjectId->value)) {
                    $apiEndpoint = "https://firestore.googleapis.com/v1/projects/" . $firebaseProjectId->value . "/databases/(default)/documents/";
                    $client = new Client(['timeout' => 5, 'connect_timeout' => 3]);
                    $client->delete($apiEndpoint . "updatecall/{$req->callId}");
                }
            } catch (\Throwable $e) {
                logger()->warning('Call Firestore cleanup failed after completion', [
                    'callId' => $req->callId,
                    'error' => $e->getMessage(),
                ]);
            }

            $endedCall = $final['call'];
            $secs = (int) ($final['connectedSeconds'] ?? 0);
            $reason = $endedCall->termination_reason ?? $terminationReason;

            return response()->json([
                'message' => 'Call Request End Successfully',
                'status' => 200,
                'recordList' => $deduction,
                'call_id' => (int) $endedCall->id,
                'call_status' => (string) $endedCall->callStatus,
                'call_started_at' => !empty($endedCall->call_started_at) ? Carbon::parse($endedCall->call_started_at)->toIso8601String() : null,
                'ended_at' => !empty($endedCall->call_ended_at) ? Carbon::parse($endedCall->call_ended_at)->toIso8601String() : null,
                'duration_seconds' => $secs,
                'formatted_duration' => CallBillingService::formatDuration($secs),
                'billable_minutes' => (int) ($final['billableMinutes'] ?? 0),
                'rate_per_minute' => (float) ($final['ratePerMinute'] ?? 0),
                'total_deduction' => $deduction,
                'remaining_customer_balance' => (float) ($final['walletRemaining'] ?? 0),
                'astrologer_earning' => (float) ($final['astrologerEarning'] ?? 0),
                'end_reason' => $reason,
                'connectedSeconds' => $secs,
                'terminationReason' => $reason,
                'endedBy' => $endedCall->ended_by ?? $endedBy,
                'agora_kicked' => !empty($final['agoraKick']['ok']),
            ], 200);
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function rejectCallRequestFromCustomer(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = $req->only(
                'callId',
            );
            $validator = Validator::make($data, [
                'callId' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $callData = CallRequest::find($req->callId);
            if (!$callData) {
                return response()->json([
                    'message' => 'Call request not found or has already been removed.',
                    'status' => 404,
                ], 404);
            }
            if ((int) $callData->userId !== (int) $user->id) {
                return response()->json(['message' => 'Unauthorized customer', 'status' => 403], 403);
            }

            $callData->callStatus = 'Rejected';
            if (CallBillingService::hasLifecycleColumns()) {
                $callData->call_ended_at = Carbon::now();
                $callData->termination_reason = 'cancelled';
                $callData->ended_by = 'customer';
            }
            $callData->updated_at = Carbon::now();
            $callData->save();

            CallEventNotifier::notifyAstrologerCancelled($callData);

            foreach (['/api/addCallStatus', '/api/addStatus'] as $statusPath) {
                try {
                    Http::withoutVerifying()->timeout(5)->post(url('/') . $statusPath, [
                        'token' => $req->token,
                        'status' => 'Online',
                        'astrologerId' => $callData->astrologerId
                    ])->json();
                } catch (\Throwable $e) {
                    logger()->warning('Call cancel: astrologer status reset failed', ['callId' => $callData->id, 'path' => $statusPath, 'error' => class_basename($e)]);
                }
            }
            DB::table('astrologers')->where('id', $callData->astrologerId)->update([
                'callStatus' => 'Online',
                'chatStatus' => 'Online',
                'updated_at' => Carbon::now(),
            ]);


            return response()->json([
                'message' => 'Call Request Rejected Successfully',
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function acceptCallRequestFromCustomer(Request $request)
    {
        try {
            $auth = resolveUserAndToken($request);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $callData = CallRequest::find($request->callId);
            if (!$callData) {
                return response()->json(['message' => 'Call request not found.', 'status' => 404], 404);
            }
            if ((int) $callData->userId !== (int) $user->id) {
                return response()->json(['message' => 'Unauthorized customer', 'status' => 403], 403);
            }
            $currenttimestamp = Carbon::now();
            if (!in_array($callData->callStatus, ['Pending', 'Accepted', 'Confirmed'], true)) {
                return response()->json(['message' => 'Call request is no longer active.', 'status' => 409], 409);
            }
            // Idempotent connect/reconnect: never wipe existing billing state or overwrite call_started_at
            if ($callData->callStatus !== 'Confirmed') {
                $callData->callStatus = 'Confirmed';
                if (CallBillingService::hasLifecycleColumns() && empty($callData->call_started_at)) {
                    $callData->call_started_at = $currenttimestamp;
                }
                $callData->updated_at = $currenttimestamp;
                $callData->update();
            }
            $this->initializeAgoraCredentials($callData);
            return array_merge([
                'success' => true,
                'message' => 'Call Request Accepted Successfully',
                'callStatus' => $callData->callStatus,
                'callStartedAt' => !empty($callData->call_started_at) ? Carbon::parse($callData->call_started_at)->toIso8601String() : null,
                'serverTime' => Carbon::now()->toIso8601String(),
                'connectedSeconds' => CallBillingService::connectedSeconds($callData),
                'status' => 200,
            ], $this->callCredentialPayload($callData, true));
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }



public function storeCallRecording(Request $req)
{
    try {
        // Validate that file is uploaded
        if (!$req->hasFile('recording')) {
            return response()->json([
                'message' => 'No recording file uploaded.',
                'status' => 400
            ], 400);
        }

        $file = $req->file('recording');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $fileContent = file_get_contents($file->getRealPath());

        // Upload file to active storage or fallback to local
        $uploadPath = StorageHelper::uploadToActiveStorage($fileContent, $fileName, 'callRecording');

        return response()->json([
            'message' => 'Recording saved successfully.',
            'path' => $uploadPath,
            'status' => 200
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'message' => $e->getMessage(),
            'status' => 500,
            'error' => false,
        ], 500);
    }
}


    public function getCallById(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $callData = DB::table('callrequest')
                ->join('astrologers', 'astrologers.id', '=', 'callrequest.astrologerId')
                ->select('callrequest.*', 'astrologers.name as astrologerName', 'astrologers.userId as astrologerUserId')
                ->where('callrequest.id', '=', $req->callId)
                ->get();

            if ($callData->isEmpty()) {
                return response()->json(['message' => 'Call request not found.', 'status' => 404], 404);
            }

            $call = $callData[0];
            $isCustomer = (int) $call->userId === (int) $user->id;
            $isAstrologer = (int) $call->astrologerUserId === (int) $user->id;
            if (!$isCustomer && !$isAstrologer) {
                return response()->json(['message' => 'Unauthorized', 'status' => 403], 403);
            }

            $call->callStartedAt = !empty($call->call_started_at) ? Carbon::parse($call->call_started_at)->toIso8601String() : null;
            $call->serverTime = Carbon::now()->toIso8601String();
            $call->connectedSeconds = CallBillingService::connectedSeconds($call);
            $call->callType = (int) $call->call_type === 11 ? 'video' : 'audio';
            $call->terminationReason = $call->termination_reason ?? null;
            $call->endedBy = $call->ended_by ?? null;

            return response()->json([
                'recordList' => $callData,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function billingStatus(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $validator = Validator::make($req->only('callId'), [
                'callId' => 'required|integer',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $call = DB::table('callrequest')->where('id', $req->callId)->first();
            if (!$call) {
                return response()->json(['message' => 'Call request not found.', 'status' => 404], 404);
            }

            $astroUserId = DB::table('astrologers')->where('id', $call->astrologerId)->value('userId');
            $isCustomer = (int) $call->userId === (int) $user->id;
            $isAstrologer = $astroUserId && (int) $astroUserId === (int) $user->id;
            if (!$isCustomer && !$isAstrologer) {
                return response()->json(['message' => 'Unauthorized', 'status' => 403], 403);
            }

            // Video calls (and client builds that skip storeToken/acceptCallRequestFromCustomer)
            // enter the Agora call immediately after acceptCallRequest and poll billingStatus.
            if ($call->callStatus === 'Accepted' && CallBillingService::hasLifecycleColumns() && empty($call->call_started_at)) {
                $nowStr = Carbon::now()->toDateTimeString();
                DB::table('callrequest')
                    ->where('id', $call->id)
                    ->where('callStatus', 'Accepted')
                    ->whereNull('call_started_at')
                    ->update([
                        'callStatus' => 'Confirmed',
                        'call_started_at' => $nowStr,
                        'updated_at' => $nowStr,
                    ]);
                $call = DB::table('callrequest')->where('id', $req->callId)->first();
            }

            return response()->json(array_merge(
                ['status' => 200],
                CallBillingService::billingSnapshot($call, $isCustomer)
            ), 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function addCallStatus(Request $req)
    {
        try {
            // if (!Auth::guard('api')->user()) {
            //     return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            // } else {
            //     Auth::guard('api')->user()->id;
            // }
            $status = array(
                'callStatus' => $req->status,
                'callWaitTime' => ($req->status == 'Offline' || $req->status == 'Online') ? null : $req->waitTime,
            );
            // Same update as before; when astrologer_online.enabled, a genuine Offline→Online change by the
            // authenticated astrologer also sends the global "is now online" push (after commit).
            \App\Services\AstrologerOnlineNotifier::updateStatus($req, $req->astrologerId, $status);
            return response()->json([
                "message" => "Update Astrologer",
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


    // for topup
    public function updateCallMinute(Request $request)
    {
        // Per-minute extension requested by the apps during a call. The call keeps running while the customer's wallet
        // can pay for ALL granted time (existing + extension) at the effective rate used by endCall().
        $request->validate([
            'callId' => 'required|integer|exists:callrequest,id',
            'call_duration' => 'required|integer|min:1',
        ]);

        $auth = resolveUserAndToken($request);
        $user = $auth['user'] ?? Auth::guard('api')->user();
        $call = DB::table('callrequest')->where('id', $request->callId)->first();
        if (!$call) {
            return response()->json(['message' => 'Call request not found.', 'status' => 400,], 400);
        }
        $callerAstrologerId = $user ? Astrologer::where('userId', $user->id)->value('id') : null;
        if (!$user || ((int) $call->userId !== (int) $user->id && (int) $call->astrologerId !== (int) $callerAstrologerId)) {
            return response()->json(['message' => 'Unauthorized', 'status' => 403], 403);
        }
        if (!in_array($call->callStatus, ['Accepted', 'Confirmed'], true)) {
            return response()->json(['message' => 'Call request is no longer active.', 'status' => 409], 409);
        }
        if ($call->isFreeSession && !$call->is_emergency) {
            // Free sessions keep their fixed free length (they are never charged).
            return response()->json(['message' => 'Free session time is over', 'status' => 400, 'total_charge' => 0, 'remainingWalletAmount' => 0], 400);
        }

        $extension = min((int) $request->call_duration, 600);
        $result = DB::transaction(function () use ($call, $extension) {
            $locked = DB::table('callrequest')->where('id', $call->id)->lockForUpdate()->first();
            if (!$locked || !in_array($locked->callStatus, ['Accepted', 'Confirmed'], true)) {
                return ['inactive' => true];
            }
            $astrologer = DB::table('astrologers')->where('id', $locked->astrologerId)->first();
            $rate = $this->instantCallRatePerMinute($astrologer, (int) $locked->userId, (int) $locked->call_type, (bool) $locked->is_emergency);
            $wallet = (float) (DB::table('user_wallets')->where('userId', $locked->userId)->lockForUpdate()->value('amount') ?? 0);
            $current = (int) $locked->call_duration;
            $newTotal = $current + $extension;
            $maxSeconds = (int) config('calls.max_instant_call_seconds', 7200);
            $costOfAllGranted = (int) ceil($newTotal / 60) * $rate;
            if ($newTotal > $maxSeconds || $costOfAllGranted > $wallet + 0.00001) {
                return [
                    'insufficient' => true,
                    'total_charge' => round((int) ceil($extension / 60) * $rate, 2),
                    'remainingWalletAmount' => round($wallet - (int) ceil($current / 60) * $rate, 2),
                ];
            }
            DB::table('callrequest')->where('id', $locked->id)->update(['call_duration' => $newTotal]);
            return ['ok' => true, 'newTotal' => $newTotal, 'call' => $locked];
        });

        if (!empty($result['inactive'])) {
            return response()->json(['message' => 'Call request is no longer active.', 'status' => 409], 409);
        }
        if (!empty($result['insufficient'])) {
            return response()->json(['message' => 'Insufficient Funds', 'status' => 400, 'total_charge' => $result['total_charge'], 'remainingWalletAmount' => $result['remainingWalletAmount']], 400);
        }

        $updatedDuration = $result['newTotal'];

        // Best effort only (Firestore rules / network must never fail the extension).
        try {
            $firebaseProjectId = DB::table('systemflag')->where('name', 'firebaseprojectId')->value('value');
            if ($firebaseProjectId) {
                $apiEndpoint = "https://firestore.googleapis.com/v1/projects/" . $firebaseProjectId . "/databases/(default)/documents/";
                $client = new Client(['timeout' => 5, 'connect_timeout' => 3]);
                $query = "updateMask.fieldPaths=duration&updateMask.fieldPaths=updatedAt";
                $client->patch($apiEndpoint . "updatecall/{$call->id}?" . $query, [
                    'json' => ['fields' => [
                        'duration' => ['integerValue' => $updatedDuration],
                        'updatedAt' => ['timestampValue' => now()->toIso8601String()],
                    ]],
                ]);
            }
        } catch (\Throwable $e) {
            logger()->warning('Call extension Firestore update failed', ['callId' => $call->id, 'error' => class_basename($e)]);
        }

        try {
            $userDeviceDetail = DB::table('user_device_details as device')
                ->JOIN('astrologers', 'astrologers.userId', '=', 'device.userId')
                ->where('device.isActive', 1)
                ->WHERE('astrologers.id', '=', $call->astrologerId)
                ->SELECT('device.*', 'astrologers.userId as astrologerUserId', 'astrologers.name')
                ->get();
            FCMService::send(
                $userDeviceDetail,
                [
                    'title' => 'Start simple call timer',
                    'body' => [
                        'description' => 'Start simple call timer',
                        'notificationType' => 2,
                        'icon' => 'public/notification-icon/telephone-call.png',
                        'timeInInt' => $updatedDuration,
                    ],
                ]
            );
        } catch (\Throwable $e) {
            logger()->warning('Call extension push failed', ['callId' => $call->id, 'error' => class_basename($e)]);
        }

        return response()->json(['message' => 'Call duration updated successfully.', 'status' => 200, 'call_duration' => $updatedDuration], 200);
    }


    // get currenct duration
    public function getcurrentCallDuration(Request $request)
    {
        $request->validate([
            'callId' => 'required|integer|exists:callrequest,id',

        ]);

        $callconfirmed = DB::table('callrequest')
            ->where('id', $request->callId)
            ->where('callStatus', 'Confirmed')
            ->first();

        if ($callconfirmed) {
            DB::table('call_last_interactions')->updateOrInsert(
                ['callId' => $request->callId],
                [
                    'last_interaction_time' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ]
            );
        }


        $call = DB::table('callrequest')->where('id', $request->callId)->select("call_duration")->first();

        return response()->json([
            "callDuration" => $call->call_duration,
            "message" => "Call Duration",
            'status' => 200,
        ], 200);


        return response()->json(['message' => 'Call request not found.'], 404);
    }
}
