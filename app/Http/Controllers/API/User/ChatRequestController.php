<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\CallRequest;
use App\Models\UserModel\ChatRequest;
use App\Services\FCMService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\ProfileBoost;
use App\Models\ProfileBoosted;
use App\Models\UserModel\User;
use App\Services\OneSignalService;
use Illuminate\Support\Facades\Validator;
use GuzzleHttp\Client;
use App\Models\Chat;
use App\Services\ChatEventNotifier;
use App\Services\ChatFreeTrialService;
use App\Services\ChatIntroMessageService;
use Illuminate\Support\Facades\Log;

class ChatRequestController extends Controller
{
    private function chatSessionId(ChatRequest $chatRequest, $astrologerUserId = null): string
    {
        $astrologerUserId ??= DB::table('astrologers')
            ->where('id', $chatRequest->astrologerId)
            ->value('userId');

        return 'chat_' . $chatRequest->userId . '_' . $astrologerUserId;
    }

    public function addChatRequest(Request $req)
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

            $isFreeChat = DB::table('systemflag')->where('name', 'FirstFreeChat')->select('value')->first();
            $isFreeAvailable=true;
            if ($isFreeChat->value == 1) {
                if ($id) {
                    $isChatRequest = DB::table('chatrequest')->where('userId', $id)->where('chatStatus', '=', 'Completed')->first();
                    $isCallRequest = DB::table('callrequest')->where('userId', $id)->where('callStatus', '=', 'Completed')->first();
                    if ($isChatRequest || $isCallRequest) {
                        $isFreeAvailable = false;
                    } else {
                        $isFreeAvailable = true;
                    }
                }
            } else {
                $isFreeAvailable = false;
            }

            $professionTitle = DB::table('systemflag')
            ->where('name', 'professionTitle')
            ->select('value')
            ->first();
            $professionTitle = $professionTitle ? $professionTitle->value : 'Partner';

            $astroId = $req->astrologer_id ?? $req->astrologerId;
            $chatDuration = ($req->has('chat_duration') && (int)$req->chat_duration > 0) ? (int)$req->chat_duration : 300;
            $req->merge(['astrologer_id' => $astroId, 'astrologerId' => $astroId, 'chat_duration' => $chatDuration]);
            $astrologerOnlineOffline = DB::table('astrologers')->where('id', '=', $astroId)->first();
            $timeout = config('app.astrologer_online_timeout', 180);
            // Heartbeat staleness is only a safety fallback — if the astrologer has explicitly
            // set chatStatus = 'Online', trust that and don't block due to a delayed heartbeat ping.
            $isExplicitlyOnline = $astrologerOnlineOffline && $astrologerOnlineOffline->chatStatus === 'Online';
            $isStale = !$isExplicitlyOnline && (
                !$astrologerOnlineOffline ||
                !$astrologerOnlineOffline->last_seen_at ||
                \Carbon\Carbon::parse($astrologerOnlineOffline->last_seen_at)->addSeconds($timeout)->isPast()
            );

            if(!$astrologerOnlineOffline || $astrologerOnlineOffline->chatStatus=="Offline" || $astrologerOnlineOffline->chatStatus=="Busy" || $isStale){
                return response()->json([
                    'recordList' => [
                        'message' => 'Chat request cannot be sent. The ' .$professionTitle.' is currently unavailable.',
                        'minAmount' => 0
                    ],
                    'status' => 400,
                ], 400);
            }


            $firstFreerecharge = DB::table('systemflag')->where('name', 'FirstFreeChatRecharge')->select('value')->first();
            $minAmount = DB::table('systemflag')->where('name', 'MinAmountFreeChatCall')->select('value')->first();
            $wallets = DB::table('user_wallets')->where('userId', $id)->first();
            $max_request = DB::table('systemflag')->where('name', 'MaxRequestNumber')->select('value')->first();
            $astrologerEmergency=DB::table('astrologers')->where('id',$req['astrologer_id'])->pluck('emergencyChatStatus')->first();
            $minAmountValue = (float) $minAmount->value; // Ensure proper type
            $walletAmount = $wallets ? (float) $wallets->amount : 0; // Set to 0 if wallet is null

            // Free chat is decided by the server only (the request's isFreeSession is ignored).
            //   legacy:         one free chat per customer for life (FirstFreeChat), as before.
            //   per_astrologer: First Chat Free (chat_free_trial.free_seconds) if this customer has not used the trial
            //                   with this astrologer
            //                   (preview only; the trial is claimed when the customer confirms the chat).
            // The new rules apply to normal chats only; an emergency chat keeps every legacy rule.
            $emergencyChat = (int) ($astrologerEmergency ?? 0) === 1;
            $newChatRules = ChatFreeTrialService::appliesTo($emergencyChat);
            if ($newChatRules) {
                $sessionFree = !ChatFreeTrialService::hasUsedTrial((int) $id, (int) $astroId);
            } else {
                $sessionFree = (bool) $isFreeAvailable;
            }

            // ₹50 minimum balance for the free chat: legacy rules only.
            if (!$newChatRules && $isFreeAvailable && $firstFreerecharge->value==1 && ($walletAmount < $minAmountValue)) {
                return response()->json([
                    'recordList' => [
                        'message' => 'Please Recharge First to use free chat',
                        'minAmount' => (int)$minAmount->value
                    ],
                        'status' => 400,
                ], 400);
            }

            // Paid chat: the wallet must cover at least one minute at the astrologer's chat rate.
            // (Previously compared against the call rate times a call_duration that chat requests never send.)
            if (!$sessionFree) {
                $chatRatePerMinute = ChatFreeTrialService::ratePerMinute($astrologerOnlineOffline, (int) $id, $emergencyChat);
                if ($chatRatePerMinute > 0 && $walletAmount < $chatRatePerMinute) {
                    return response()->json([
                        'recordList' => [
                            'message' => 'Insufficient Wallet Balance',
                            'minAmount' => (int) ceil($chatRatePerMinute)
                        ],
                            'status' => 400,
                    ], 400);
                }
            }

            // per_astrologer: store the projected total grant (free seconds + affordable paid minutes) instead of the
            // app's requested length, so the existing pushes carry it (type 8 to the astrologer now, type 3 to the
            // customer when the astrologer accepts). It is recalculated under lock when the customer confirms.
            if ($newChatRules) {
                $rateForGrant = $chatRatePerMinute ?? ChatFreeTrialService::ratePerMinute($astrologerOnlineOffline, (int) $id, false);
                $req->merge(['chat_duration' => ChatFreeTrialService::grantSeconds($sessionFree, $rateForGrant, $walletAmount, (int) $req->chat_duration)]);
            }


            $data = $req->only(
                'astrologer_id',
				'chat_duration',
            );
            $validator = Validator::make($data, [
                'astrologer_id' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(), 
                    'recordList' => [
                        'message' => 'Validation Error',
                        'minAmount' => 0
                    ],
                    'status' => 400
                ], 400);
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
                    'recordList' => [
                        'message' => 'You cannot send more than ' . $max_request->value . ' requests',
                        'minAmount' => 0
                    ],
                    'status' => 400,
                ], 400);
            }


            $astroUserId = DB::table('astrologers')->where('id', '=', $req->astrologer_id)->select('userId')->first();
            $conversationId = 'chat_' . $id . '_' . ($astroUserId->userId ?? $req->astrologer_id);

            $chatRequest = ChatRequest::create([
                'astrologerId' => $req->astrologer_id,
                'userId' => $id,
                'chatStatus' => 'Pending',
                'senderId' => '',
                'chatId' => $conversationId,
                'isFreeSession' => $sessionFree ? 1 : 0,
				'chat_duration' => $req->chat_duration,
				'is_emergency' => $astrologerEmergency ?? 0,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
            if ($newChatRules) {
                // Marks chat_duration as the grant already shown to both apps; the confirm step may not exceed it.
                DB::table('chatrequest')->where('id', $chatRequest->id)->update(['billing_status' => 'quoted']);
            }

            // Persist intake details against the conversation and idempotently create the introductory message.
            ChatIntroMessageService::ensureIntroMessage($chatRequest, $req->all());



            $userDeviceDetail = DB::table('user_device_details as device')
                ->JOIN('astrologers', 'astrologers.userId', '=', 'device.userId')
                ->where('device.isActive', 1)
                ->WHERE('astrologers.id', '=', $req->astrologer_id)
                ->SELECT('device.*', 'astrologers.userId as astrologerUserId', 'astrologers.name')
                ->get();

            $userInfo = DB::table('users')->where('id', '=', $id)->first();
            $userName = ($userInfo && $userInfo->name) ? $userInfo->name : 'User';
            $blankimg = '/build/assets/images/person.png';
            $userProfile = ($userInfo && $userInfo->profile) ? asset($userInfo->profile) : asset($blankimg);

            $astroUserId = $astroUserId ?: DB::table('astrologers')->where('id', '=', $chatRequest->astrologerId)->select('userId')->first();
            if ($userDeviceDetail && count($userDeviceDetail) > 0) {

                        try {
                            $oneSignalService = new \App\Services\OneSignalService();
                            $userPlayerIds = $userDeviceDetail->pluck('subscription_id')
                                ->merge($userDeviceDetail->pluck('subscription_id_web'))
                                ->filter()
                                ->values()->toArray();
                            if (!empty($userPlayerIds)) {
                                $oneSignalService->sendNotification(
                                    $userPlayerIds,
                                    [
                                    'title' => 'New Chat Request',
                                    'body' => [
                                        'description' => $userName . ' wants to chat with you.',
                                        'notificationType' => 8,
                                        'icon' => asset('public/notification-icon/chat.png'),
                                         "userName" => $userName,
                                         "profile" => $userProfile,
                                          "userId" => $chatRequest->userId,
                                          "astroUserId" => $astroUserId->userId,
                                          "astrologerId" => $chatRequest->astrologerId,
                                        "channelName" => $chatRequest->channelName,
                                        'chat_duration' => $chatRequest->chat_duration,
                                        "receiverId" => $chatRequest->receiverId,
                                        "senderId" => $chatRequest->senderId,
                                        'chatId' => $chatRequest->id,
                                        'conversation_id' => $conversationId,
                                        'fcmToken' => $userDeviceDetail[0]->fcmToken,
                                        'subscription_id' => $userDeviceDetail[0]->subscription_id,
                                         'sound' => 'app_sound'
                                    ],
                                    'priority' => 'custom',
                                ]);
                            }
                        } catch (\Throwable $e) {}

                ChatEventNotifier::notifyAstrologerNewRequest(
                    $userDeviceDetail,
                    $chatRequest,
                    $conversationId,
                    $userName,
                    $userProfile,
                    $astroUserId->userId ?? null
                );

                $notification = array(
                    'userId' => $userDeviceDetail[0]->astrologerUserId,
                    'title' => 'New Chat Request',
                    'description' => $userName . ' wants to chat with you.',
                    'notificationId' => null,
                    'createdBy' => $userDeviceDetail[0]->astrologerUserId,
                    'modifiedBy' => $userDeviceDetail[0]->astrologerUserId,
                    'notification_type' => 8,
					'chatRequestId' => $chatRequest->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                DB::table('user_notifications')->insert($notification);
            }
            return response()->json([
                'message' => 'Chat Request add successfully',
                'chatId' => $chatRequest->id,
                'chatRequestId' => $chatRequest->id,
                'request_id' => $chatRequest->id,
                'conversation_id' => $conversationId,
                'chatSessionId' => $conversationId,
                'astrologerId' => $chatRequest->astrologerId,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function getChatRequest(Request $req)
    {
        try {

            // if (!Auth::guard('api')->user()) {
            //     return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            // }
            $data = $req->only(
                'astrologerId',
            );
            $validator = Validator::make($data, [
                'astrologerId' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

             $chatRequest = DB::table('chatrequest')
                ->join('users', 'users.id', '=', 'chatrequest.userId')
                ->join('astrologers', 'astrologers.id', '=', 'chatrequest.astrologerId')
                ->leftJoin(
                    DB::raw('(SELECT * FROM intakeform WHERE id IN (SELECT MAX(id) FROM intakeform GROUP BY userId)) as intakeform'),
                    'intakeform.userId',
                    '=',
                    'chatrequest.userId'
                )
                // ->leftJoin('user_device_details', 'user_device_details.userId', 'users.id')
                  ->leftJoin(
                    DB::raw('(SELECT * FROM user_device_details WHERE id IN (SELECT MAX(id) FROM user_device_details GROUP BY userId)) as user_device_details'),
                    'user_device_details.userId',
                    '=',
                    'users.id'
                )
                ->where('chatrequest.astrologerId', '=', $req->astrologerId) // Explicitly reference chatrequest table
                ->where('chatrequest.chatStatus', '=', 'Pending')
                ->selectRaw(
                    'users.*,
                      chatrequest.id as chatId, chatrequest.senderId, user_device_details.fcmToken,user_device_details.subscription_id,
                     chatrequest.chat_duration, chatrequest.created_at as chatcreatedat, chatrequest.astrologerId,
                     chatrequest.userId,
                     astrologers.userId as astroUserId,
                     COALESCE(NULLIF(users.name, ""), intakeform.name) as name,
                     COALESCE(NULLIF(users.birthDate, NULL), intakeform.birthDate) as birthDate,
                     COALESCE(NULLIF(users.birthTime, NULL), intakeform.birthTime) as birthTime,
                     COALESCE(NULLIF(users.birthPlace, NULL), intakeform.birthPlace) as birthPlace'
                )
                ->orderByDesc('chatrequest.created_at');

            if ($req->startIndex >= 0 && $req->fetchRecord) {
                $chatRequest->skip($req->startIndex);
                $chatRequest->take($req->fetchRecord);
            }

            $keywords = DB::table('block-keywords')->get(['type','pattern']);

            return response()->json([
                'message' => 'getChatRequest Successfully',
                'status' => 200,
                'recordList' => (object)[
                    'chatRequest' => $chatRequest->get(),
                    'keywords' => json_decode($keywords),
                ]
            ], 200);

        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function rejectChatRequest(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            $token = $auth['token'] ?? $req->token ?? $req->bearerToken();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $requestId = $req->chatRequestId ?? $req->requestId ?? $req->chatId ?? $req->id;
            $data = ['requestId' => $requestId];
            $validator = Validator::make($data, [
                'requestId' => 'required|integer',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $chatRequest = ChatRequest::find($requestId);
            if (!$chatRequest) {
                return response()->json(['messge' => 'Chat Request Not Found', 'message' => 'Chat Request Not Found', 'status' => 404], 404);
            }
            $astroUserId = DB::table('astrologers')->where('id', $chatRequest->astrologerId)->value('userId');
            if (!$astroUserId || (int) $astroUserId !== (int) $user->id) {
                return response()->json(['message' => 'Unauthorized astrologer', 'status' => 403], 403);
            }
            if ($chatRequest->chatStatus !== 'Pending') {
                return response()->json(['message' => 'Chat request is no longer pending.', 'status' => 409], 409);
            }

            $currenttimestamp = Carbon::now();
            $rejected = DB::transaction(function () use ($chatRequest, $currenttimestamp) {
                $locked = ChatRequest::whereKey($chatRequest->id)->lockForUpdate()->first();
                if (!$locked || $locked->chatStatus !== 'Pending') {
                    return false;
                }
                $locked->chatStatus = 'Rejected';
                $locked->updated_at = $currenttimestamp;
                $locked->save();
                return true;
            });
            if (!$rejected) {
                return response()->json(['message' => 'Chat request is no longer pending.', 'status' => 409], 409);
            }

            $userDeviceDetail = DB::table('user_device_details as usd')
                ->where('usd.isActive', 1)
                ->WHERE('usd.userId', '=', $chatRequest->userId)
                ->SELECT('usd.*')
                ->get();
            $astrologer = DB::table('astrologers')
                ->where('id', '=', $chatRequest->astrologerId)
                ->select('astrologers.name')
                ->get();

            $astroName = ($astrologer && count($astrologer) > 0 && !empty($astrologer[0]->name)) ? $astrologer[0]->name : 'Astrologer';

            if ($userDeviceDetail && count($userDeviceDetail) > 0) {
                $conversationId = ChatIntroMessageService::conversationIdFor($chatRequest);
                ChatEventNotifier::notifyCustomerRejected(
                    $userDeviceDetail,
                    $chatRequest,
                    $conversationId,
                    $astroName
                );
                try {
                    $oneSignalService = new OneSignalService();
                    $userPlayerIds = $userDeviceDetail->pluck('subscription_id')->merge($userDeviceDetail->pluck('subscription_id_web'))->filter()->values()->toArray();
                    if (!empty($userPlayerIds)) {
                        $notification = [
                            'title' => 'Chat missed with ' . $astroName,
                            'body' => [
                                'description' => 'Sorry, your chat request was not accepted this time. Please try again later or explore other Experts.',
                                'icon' => 'public/notification-icon/chat.png',
                                'notification_type' => 8,
                            ],
                        ];
                        $oneSignalService->sendNotification($userPlayerIds, $notification);
                    }
                } catch (\Throwable $e) {}

                $notification = array(
                    'userId' => $chatRequest->userId,
                    'title' => 'Chat missed with ' . $astroName,
                    'description' => 'Sorry, your chat request was not accepted this time. Please try again later or explore other Experts.',
                    'notificationId' => null,
                    'createdBy' => $chatRequest->userId,
                    'modifiedBy' => $chatRequest->userId,
                    'notification_type' => 0,
                    'chatRequestId' => $chatRequest->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                DB::table('user_notifications')->insert($notification);
            }
            return response()->json([
                'messge' => 'Reject Chat Request Successfully',
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function removeFromWaitlist(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = $req->only(
                'chatId',
            );
            $validator = Validator::make($data, [
                'chatId' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $chatRequest = ChatRequest::find($req->chatId);
            $chatRequest->Delete();
            return response()->json([
                'messge' => 'Remove Chat Request Successfully',
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function acceptChatRequest(Request $req)
    {
        try {
            \Illuminate\Support\Facades\Log::info('acceptChatRequest called', ['req' => $req->all()]);
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $requestId = $req->chatRequestId ?? $req->requestId ?? $req->chatId ?? $req->id;

            $data = [
                'requestId' => $requestId,
            ];

            $validator = Validator::make($data, [
                'requestId' => 'required|integer',
            ]);
            if ($validator->fails()) {
                \Illuminate\Support\Facades\Log::error('acceptChatRequest validation failed', ['errors' => $validator->messages()]);
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $chatRequest = ChatRequest::find($requestId);
            if (!$chatRequest) {
                \Illuminate\Support\Facades\Log::warning('acceptChatRequest Chat Request Not Found', ['requestId' => $requestId]);
                return response()->json(['messge' => 'Chat Request Not Found', 'message' => 'Chat Request Not Found', 'status' => 404], 404);
            }

            $astroUserId = DB::table('astrologers')
                ->where('id', $chatRequest->astrologerId)
                ->value('userId');
            if (!$astroUserId || (int) $astroUserId !== (int) $user->id) {
                return response()->json(['message' => 'Unauthorized astrologer', 'status' => 403], 403);
            }

            if ($chatRequest->chatStatus !== 'Pending') {
                // Astrologer app calls storeChatId right before accept, which sets chatStatus = Accepted.
                // Return 200 idempotently for Accepted/Confirmed so the Astrologer app navigates into the chat screen.
                if (in_array($chatRequest->chatStatus, ['Accepted', 'Confirmed'], true)) {
                    if (!$chatRequest->chatId) {
                        $chatRequest->chatId = $this->chatSessionId($chatRequest);
                        $chatRequest->save();
                    }
                    ChatIntroMessageService::ensureIntroMessage($chatRequest);
                    $keywords = DB::table('block-keywords')->get(['type', 'pattern']);
                    $astroUserIdSocket = $chatRequest->astrologerId;

                    return response()->json([
                        'recordList' => (object)[
                            'customerId' => $chatRequest->userId,
                            'astroUserId' => $astroUserId,
                            'socket_astrologer_id' => $astroUserIdSocket,
                            'keywords' => $keywords,
                        ],
                        'chat' => $chatRequest,
                        'chatId' => $chatRequest->id,
                        'customerId' => $chatRequest->userId,
                        'astroUserId' => $astroUserId,
                        'socket_astrologer_id' => $astroUserIdSocket,
                        'message' => 'Chat Accepted Successfully',
                        'messge' => 'Chat Accepted Successfully',
                        'status' => 200,
                        'firebaseChatId' => $chatRequest->chatId,
                        'chatSessionId' => $chatRequest->chatId,
                        'conversation_id' => $chatRequest->chatId,
                        'requestType' => 'chat',
                        'requestId' => $chatRequest->id,
                        'request_id' => $chatRequest->id,
                        'chatRequestId' => $chatRequest->id,
                        'astrologerId' => $chatRequest->astrologerId,
                    ], 200);
                }

                return response()->json([
                    'message' => 'Chat request is no longer pending.',
                    'messge' => 'Chat request is no longer pending.',
                    'status' => 409,
                ], 409);
            }

            try {
                DB::table('astrologers')->where('id', $chatRequest->astrologerId)->update([
                    'chatStatus' => 'Busy',
                    'callStatus' => 'Busy'
                ]);
            } catch (\Throwable $e) {}

            $user_wallet=DB::table('user_wallets')->where('userId',$chatRequest->userId)->first();
            if($user_wallet){
                $walletamount=$user_wallet->amount;
            }else{
                $walletamount=0;
            }


            $currenttimestamp = Carbon::now();
            $accepted = DB::transaction(function () use ($chatRequest, $currenttimestamp) {
                $locked = ChatRequest::whereKey($chatRequest->id)->lockForUpdate()->first();
                if (!$locked || $locked->chatStatus !== 'Pending') {
                    return false;
                }
                $locked->chatStatus = 'Accepted';
                $locked->chatId = $this->chatSessionId($locked);
                $locked->updated_at = $currenttimestamp;
                $locked->save();
                return true;
            });
            if (!$accepted) {
                return response()->json(['message' => 'Chat request has already been accepted or is no longer pending.', 'status' => 409], 409);
            }
            if ($chatRequest) {
                $chatRequest->refresh();
                ChatIntroMessageService::ensureIntroMessage($chatRequest);
                $userDeviceDetail = DB::table('user_device_details as us')
                    ->where('us.isActive', 1)
                    ->WHERE('us.userId', '=', $chatRequest->userId)
                    ->SELECT('us.*')
                    ->get();

                $astrologer = DB::Table('astrologers')
                    ->leftjoin('user_device_details', 'user_device_details.userId', 'astrologers.userId')
                    ->where('astrologers.id', '=', $chatRequest->astrologerId)
                    ->select('astrologers.name', 'astrologers.profileImage', 'user_device_details.fcmToken','user_device_details.subscription_id','charge')
                    ->get();

                $astroName = ($astrologer && count($astrologer) > 0 && !empty($astrologer[0]->name)) ? $astrologer[0]->name : 'Astrologer';
                $astroProfile = ($astrologer && count($astrologer) > 0 && !empty($astrologer[0]->profileImage)) ? $astrologer[0]->profileImage : '/build/assets/images/person.png';
                $astroCharge = ($astrologer && count($astrologer) > 0) ? ($astrologer[0]->charge ?? 0) : 0;
                $astroFcmToken = ($astrologer && count($astrologer) > 0) ? ($astrologer[0]->fcmToken ?? '') : '';
                $astroSubId = ($astrologer && count($astrologer) > 0) ? ($astrologer[0]->subscription_id ?? '') : '';

                // Customer app auto-navigates to the chat screen on acceptance; skip redundant "Chat Request Accepted" FCM push.

                $notification = array(
                    'userId' => $chatRequest->userId,
                    'title' => 'Accept Chat Request From ' . $astroName,
                    'description' => '',
                    'notificationId' => null,
                    'createdBy' => $chatRequest->userId,
                    'modifiedBy' => $chatRequest->userId,
                    'notification_type' => 3,
                    'chatRequestId' => $chatRequest->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                );
                DB::table('user_notifications')->insert($notification);

                $keywords = DB::table('block-keywords')->get(['type','pattern']);
                $astroUserId = DB::table('astrologers')->where('id', $chatRequest->astrologerId)->value('userId');
                $astroUserIdSocket = DB::table('astrologers')->where('id', $chatRequest->astrologerId)->value('id');

                return response()->json([
                    'recordList' => (object)[
                        'customerId' => $chatRequest->userId,
                        'astroUserId' => $astroUserId,
                        'socket_astrologer_id' => $astroUserIdSocket,
                        'keywords' => $keywords,
                    ],
                    'chat' => $chatRequest,
                    'chatId' => $chatRequest->id,
                    'customerId' => $chatRequest->userId,
                    'astroUserId' => $astroUserId,
                    'socket_astrologer_id' => $astroUserIdSocket,
                    'message' => 'Chat Accepted Successfully',
                    'messge' => 'Chat Accepted Successfully',
                    'status' => 200,
                    'firebaseChatId' => $chatRequest->chatId,
                    'chatSessionId' => $chatRequest->chatId,
                    'conversation_id' => $chatRequest->chatId,
                    'requestType' => 'chat',
                    'requestId' => $chatRequest->id,
                    'request_id' => $chatRequest->id,
                    'chatRequestId' => $chatRequest->id,
                    'astrologerId' => $chatRequest->astrologerId,
                ], 200);
            }
        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function storeToken(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = $req->only(
                'chatId',
                'token',
                'channelName'
            );
            $validator = Validator::make($data, [
                'chatId' => 'required',
                'token' => 'required',
                'channelName' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $chatRequest = ChatRequest::find($req->chatId);
            $currenttimestamp = Carbon::now();
            if ($chatRequest) {
                $chatRequest->chatStatus = 'Accepted';
                $chatRequest->updated_at = $currenttimestamp;
                $chatRequest->token = $req->token;
                $chatRequest->channelName = $req->channelName;
                $chatRequest->update();

            }
            $userDeviceDetail = DB::table('user_device_details')
                ->where('isActive', 1)
                ->WHERE('user_device_details.userId', '=', $chatRequest->userId)
                ->SELECT('user_device_details.*')
                ->get();

            $astrologer = DB::Table('astrologers')
                ->where('id', '=', $chatRequest->astrologerId)
                ->select('name', 'profileImage')
                ->get();
              $blankimg='/build/assets/images/person.png';

            return response()->json([
                // 'messge' => $response,
                'requestType' => 'chat',
                'requestId' => $chatRequest->id,
                'chatRequestId' => $chatRequest->id,
                'chatId' => $chatRequest->id,
                'customerId' => $chatRequest->userId,
                'astrologerId' => $chatRequest->astrologerId,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function insertChatRequest(Request $req)
    {
        try {
            \Illuminate\Support\Facades\Log::info('insertChatRequest called', ['req' => $req->all()]);
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            $token = $auth['token'] ?? $req->token ?? $req->bearerToken();

            $partnerId = $req->id ?? $req->partnerId;
            $userId = $req->userId ?? $req->astrologerUserId ?? ($user ? $user->id : null);
            if ($partnerId) {
                $req->merge(['id' => $partnerId]);
            }
            if ($userId) {
                $req->merge(['userId' => $userId]);
            }

            $data = $req->only(
                'userId',
                'id',
            );
            $validator = Validator::make($data, [
                'userId' => 'required',
                'id' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            $firebaseChatData = ChatRequest::find($req->chatId);
            if (!$firebaseChatData) {
                $firebaseChatData = ChatRequest::where('userId', $req->id)
                    ->where('astrologerId', $req->userId)
                    ->orderByDesc('id')
                    ->first();
            }
            $chatData = DB::table('chatrequest')
                ->where('senderId', '=', $req->userId)
                ->where('receiverId', '=', $req->id)
                ->get();
            if (!($chatData && count($chatData) > 0)) {
                $partnerChatData = DB::table('chatrequest')
                    ->where('senderId', '=', $req->id)
                    ->where('receiverId', '=', $req->userId)
                    ->get();
                if (!($partnerChatData && count($partnerChatData) > 0)) {
                    $chatId = $req->userId . '_' . $req->id;

                } else {
                    $chatId = $partnerChatData[0]->chatId;
                }
            } else {
                $chatId = $chatData[0]->chatId;
            }
            $astrologerId = $firebaseChatData ? $firebaseChatData->astrologerId : ($req->astrologerId ?? $req->userId);
            $astrologer = DB::Table('astrologers')
                ->where('id', '=', $astrologerId)
                ->select('name', 'profileImage', 'userId')
                ->first();

            if ($firebaseChatData) {
                $firebaseChatData->senderId = $req->userId;
                $firebaseChatData->receiverId = $req->id;
                $firebaseChatData->chatId = $chatId;
                $firebaseChatData->chatStatus = 'Accepted';
                $firebaseChatData->updated_at = Carbon::now();
                $firebaseChatData->update();
                // Customer app auto-navigates on acceptance; skip duplicate "Chat Request Accepted" FCM push & duplicate notification row.
            }

            $blankimg = '/build/assets/images/person.png';

            return response()->json([
                "status" => 200,
                "recordList" => $chatId,
                "chatId" => $req->chatId,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function endChatRequest(Request $req)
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
                'chatId',
                'totalMin'
            );
            $validator = Validator::make($data, [
                'chatId' => 'required',
                // 'totalMin' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            // $user_country=User::where('id',$id)->where('country','India')->first();
            // The chat may be ended by the astrologer, who always sees (and is quoted) rupee rates.
            $user_country = accountUsesRupees($id);

            $inr_usd_conv_rate = DB::table('systemflag')->where('name','UsdtoInr')->select('value')->first();

            $chatRow = DB::table('chatrequest')
                ->join('astrologers', 'astrologers.id', '=', 'chatrequest.astrologerId')
                ->join('users', 'users.id', '=', 'chatrequest.userId')
                ->where('chatrequest.id', '=', $req->chatId)
                ->select('chatrequest.*', 'users.name', 'astrologers.name as astrologerName', 'astrologers.userId as astrologerUserId')
                ->first();
            if (!$chatRow) {
                return response()->json(['message' => 'Chat request not found.', 'status' => 404], 404);
            }

            // Only the chat's customer or astrologer may end it.
            if ((int) $id !== (int) $chatRow->userId && (int) $id !== (int) $chatRow->astrologerUserId) {
                return response()->json(['message' => 'You are not a participant in this chat.', 'status' => 403], 403);
            }

            // Ending an already completed chat returns the earlier result and never bills again.
            if ($chatRow->chatStatus === 'Completed') {
                return response()->json([
                    'message' => 'User Chat Request End Successfully',
                    'status' => 200,
                    'recordList' => (float) $chatRow->deduction,
                    'alreadyEnded' => true,
                ], 200);
            }
            // Only a running (Confirmed) chat can be ended and billed.
            if ($chatRow->chatStatus !== 'Confirmed') {
                return response()->json(['message' => 'Chat is not active.', 'status' => 409], 409);
            }

            // $astrologercountry=Astrologer::where('id', $chatData[0]->astrologerId)->where('country','India')->first();
            $astrologercountry=Astrologer::where('id', $chatRow->astrologerId)->where('countryCode', '+91')->first();

                $addCallStatus = Http::withoutVerifying()->post(url('/') . '/api/addCallStatus', [
                'token' => $req->token,
                'status'=>'Online',
                'astrologerId'=>$chatRow->astrologerId
            ])->json();

            $addChatStatus = Http::withoutVerifying()->post(url('/') . '/api/addStatus', [
                'token' => $req->token,
                'status'=>'Online',
                'astrologerId'=>$chatRow->astrologerId
                ])->json();

            $freeTrialMode = ChatFreeTrialService::mode();
            $billingColumns = ChatFreeTrialService::schemaReady();

            $result = DB::transaction(function () use ($req, $id, $user_country, $inr_usd_conv_rate, $chatRow, $freeTrialMode, $billingColumns) {
                // Lock the chat: a second end request waits here and then sees it Completed.
                $locked = DB::table('chatrequest')->where('id', $chatRow->id)->lockForUpdate()->first();
                if (!$locked || $locked->chatStatus !== 'Confirmed') {
                    return ['billed' => false, 'chatStatus' => $locked->chatStatus ?? null, 'deduction' => (float) ($locked->deduction ?? 0)];
                }
                $chatData = [(object) array_merge((array) $locked, ['astrologerUserId' => $chatRow->astrologerUserId])];
                $now = Carbon::now();

                $astrologerCommission = 0;
                $adminCommission = 0;
                $deduction = 0;
                $commission = null;
                $syscommission = null;
                $charge = Astrologer::query()
                    ->where('id', '=', $chatData[0]->astrologerId)
                    ->get();

                $perAstrologer = $freeTrialMode === ChatFreeTrialService::PER_ASTROLOGER && !empty($locked->active_started_at);
                $billableSeconds = null;
                if ($perAstrologer) {
                    // Server start time, saved rate and free seconds; only time after the free part is billed.
                    $quote = ChatFreeTrialService::quote($locked, $now);
                    $totalSeconds = $quote['active_seconds'];
                    $totalMin = $quote['total_minutes'];
                    $billableSeconds = $quote['billable_seconds'];
                    $chargeAmount = $quote['rate'];
                    $deduction = $quote['charge'];
                    $isPaid = $deduction > 0;
                } else {
                    // Legacy calculation, unchanged.
                    $updatedAt = Carbon::parse($chatData[0]->updated_at);
                    $totalSeconds = $updatedAt->diffInSeconds($now);

                    if($totalSeconds > $chatData[0]->chat_duration){
                        $totalSeconds=$chatData[0]->chat_duration;
                    }

                    $totalMin = $totalSeconds / 60;
                    $totalMin = round($totalMin);

                    $chargeAmount = $user_country ? $charge[0]->reportRate : convertusdtoinr($charge[0]->reportRate);
                    if($charge[0]->emergencyChatStatus){
                       $chargeAmount = $user_country ? $charge[0]->emergency_chat_charge : convertinrtousd($charge[0]->emergency_chat_charge);
                    }

                    if ($charge[0]->isDiscountedPrice && $charge[0]->chat_discount > 0 && !$chatData[0]->is_emergency) {
                        $discountedAmount = (float)$chargeAmount * (float)$charge[0]->chat_discount / 100;
                        $chargeAmount = $chargeAmount - $discountedAmount;
                    }

                    $isPaid = !$chatData[0]->isFreeSession || $charge[0]->emergencyChatStatus;
                    if ($isPaid) {
                        $deduction = $totalMin * $chargeAmount;
                    }
                }

                // Never take more than the customer's wallet holds.
                $customerWallet = DB::table('user_wallets')->where('userId', $chatData[0]->userId)->lockForUpdate()->first();
                if ($totalSeconds >= 45 && $chargeAmount > 0 && $isPaid) {
                    $available = $customerWallet ? max(0, (float) $customerWallet->amount) : 0;
                    if ($deduction > $available) {
                        Log::warning('endChatRequest: charge limited to wallet balance', ['chatRequestId' => $locked->id]);
                        $deduction = round($available, 2);
                    }
                }

                if ($isPaid) {
                    $commission = DB::table('commissions')
                        ->where('commissionTypeId', '=', '1')
                        ->where('astrologerId', '=', $chatData[0]->astrologerId)
                        ->get();

                    // NewCommission

                     $getBoostProfile = ProfileBoosted::where('astrologer_id', $chatData[0]->astrologerId)
                      ->where('boosted_datetime','>=', Carbon::now()->subHours(24))
                      ->first();

                      $syscommission = DB::table('systemflag')->where('name', 'ChatCommission')->select('value')->get(); // Fetch syscommission

                    if ($getBoostProfile) {
                        $boostCommission = ProfileBoost::first();
                        $adminCommission = ($boostCommission->chat_commission * $deduction) / 100;
                    } elseif ($commission && count($commission) > 0) {
                        $adminCommission = ($commission[0]->commission * $deduction) / 100;
                    } else {
                        $adminCommission = ($syscommission[0]->value * $deduction) / 100; // Use syscommission here
                    }

                    $astrologerCommission = $deduction - $adminCommission;
                }
                $charges = array(
                    'totalOrder' => $charge[0]->totalOrder + 1,
                );

                DB::table('astrologers')
                    ->where('id', $charge[0]->id)
                    ->update($charges);
                $chatDatas = array(
                    'totalMin' => $totalMin,
                    'chatStatus' => 'Completed',
                    'deduction' => $perAstrologer && $totalSeconds < 45 ? 0 : $deduction,
                    // 'chatRate' => !$chatData[0]->isFreeSession ? $charge[0]->charge : 0,
                    'chatRate' => $perAstrologer ? $chargeAmount : (($isPaid) ? $chargeAmount : 0),
                    'deductionFromAstrologer' => $astrologerCommission,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                );
                if ($billingColumns) {
                    $chatDatas['billing_status'] = 'billed';
                    $chatDatas['billed_at'] = $now->format('Y-m-d H:i:s');
                    $chatDatas['billed_seconds'] = $perAstrologer ? $billableSeconds : ($isPaid ? (int) $totalSeconds : 0);
                }
                DB::Table('chatrequest')
                    ->where('id', '=', $locked->id)
                    ->update($chatDatas);

              // A First Chat Free session that ended within its free part costs ₹0: no wallet writes and no ₹0
              // debit/credit ledger rows. The order row is still written so the chat appears in history.
              // Chats without First Chat Free keep their existing ledger behaviour.
              $noMoneyMoved = $perAstrologer && (int) $locked->free_seconds > 0 && $deduction <= 0;
              if($totalSeconds >= 45){
                if ($chargeAmount > 0 && !$noMoneyMoved) {
                    if ($isPaid && $deduction > 0) {
                        $debitRes = \App\Services\WalletBalanceService::debitCashbackFirst(
                            (int) $chatData[0]->userId,
                            (float) $deduction,
                            'chat',
                            (int) $locked->id,
                            'Chat #' . $locked->id . ' (' . $totalMin . ' min)',
                            'chat_debit:' . $locked->id
                        );
                        if (empty($debitRes['ok'])) {
                            throw new \RuntimeException('Insufficient wallet balance.');
                        }
                    }

                    $splitCols = \App\Services\WalletBalanceService::hasSplitColumns();
                    $astrologerWallet = DB::table('user_wallets')
                        ->where('userId', $chatData[0]->astrologerUserId)
                        ->lockForUpdate()
                        ->get();
                        $astrologerWall = array(
                            'userId' => $chatData[0]->astrologerUserId,
                            'amount' => $astrologerWallet && count($astrologerWallet) > 0 ? $astrologerWallet[0]->amount + $astrologerCommission : $astrologerCommission,
                            'createdBy' => $id,
                            'modifiedBy' => $id,
                        );
                        if ($splitCols) {
                            $astrologerWall['customer_funded_balance'] = $astrologerWallet && count($astrologerWallet) > 0
                                ? round((float) ($astrologerWallet[0]->customer_funded_balance ?? $astrologerWallet[0]->amount) + $astrologerCommission, 2)
                                : $astrologerCommission;
                            if (!($astrologerWallet && count($astrologerWallet) > 0)) {
                                $astrologerWall['cashback_balance'] = 0.00;
                            }
                        }

                    if ($astrologerWallet && count($astrologerWallet) > 0) {
                        DB::table('user_wallets')
                            ->where('userId', $chatData[0]->astrologerUserId)
                            ->update($astrologerWall);
                    } else {
                        DB::Table('user_wallets')->insert($astrologerWall);
                    }
                }
                $orderRequest = array(
                    'userId' => $chatData[0]->userId,
                    'astrologerId' => $chatData[0]->astrologerId,
                    'orderType' => 'chat',
                    'totalPayable' => $deduction,
                    'orderStatus' => 'Complete',
                    'totalMin' => $totalMin,
                    'chatId' => $locked->id,
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),

                );
                DB::Table('order_request')->insert($orderRequest);
                $Orderid = DB::getPdo()->lastInsertId();
                $transaction = array(
                    'userId' => $chatData[0]->userId,
                    'amount' => $deduction,
                    'isCredit' => false,
                    "transactionType" => 'Chat',
                    "orderId" => $Orderid,
                    "astrologerId" => $chatData[0]->astrologerId,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                );
                $astrologerTransaction = array(
                    'userId' => $chatData[0]->astrologerUserId,
                    'amount' => $astrologerCommission,
                    'isCredit' => true,
                    "transactionType" => 'Chat',
                    "orderId" => $Orderid,
                    "astrologerId" => $chatData[0]->astrologerId,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                );
                if ($isPaid) {

                    if ($commission && count($commission) > 0) {
                        $adminGetCommission = array(
                            'commissionTypeId' => 1,
                            "amount" => $adminCommission,
                            "commissionId" => $commission && count($commission) > 0 ? $commission[0]->id : null,
                            "orderId" => $Orderid,
                            "createdBy" => $charge[0]->userId,
                            "modifiedBy" => $charge[0]->userId,
                            'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        );
                        DB::table('admin_get_commissions')->insert($adminGetCommission);
                    }elseif($syscommission && count($syscommission) > 0){
                        $adminGetCommission = array(
                            'commissionTypeId' => 1,
                            "amount" => $adminCommission,
                            "commissionId" => null,
                            "orderId" => $Orderid,
                            "createdBy" => $charge[0]->userId,
                            "modifiedBy" => $charge[0]->userId,
                            'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now(),
                        );
                        DB::table('admin_get_commissions')->insert($adminGetCommission);
                    }
                }
                if (!$noMoneyMoved) {
                    DB::table('wallettransaction')->insert($transaction);
                    DB::table('wallettransaction')->insert($astrologerTransaction);
                }

              }

                return ['billed' => true, 'deduction' => $deduction];
            });

            if (!$result['billed']) {
                if (($result['chatStatus'] ?? null) === 'Completed') {
                    return response()->json([
                        'message' => 'User Chat Request End Successfully',
                        'status' => 200,
                        'recordList' => $result['deduction'],
                        'alreadyEnded' => true,
                    ], 200);
                }
                return response()->json(['message' => 'Chat is not active.', 'status' => 409], 409);
            }
            $deduction = $result['deduction'];

            // Firestore clean-up is best effort: the chat is already billed and must not be reported as failed.
            try {
                $firebaseProjectId = DB::table('systemflag')->where('name','firebaseprojectId')->select('value')->first();
                $apiEndpoint = "https://firestore.googleapis.com/v1/projects/". $firebaseProjectId->value . "/databases/(default)/documents/";
                $client = new Client();
                $client->delete($apiEndpoint . "updatechat/{$req->chatId}");
            } catch (\Throwable $e) {
                Log::warning('endChatRequest: Firestore delete failed', ['chatRequestId' => $chatRow->id, 'error' => substr($e->getMessage(), 0, 200)]);
            }

            return response()->json([
                'message' => 'User Chat Request End Successfully',
                'status' => 200,
                'recordList' => $deduction,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function rejectChatRequestFromCustomer(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = $user->id;
            }
            $data = $req->only(
                'chatId',
            );
            $validator = Validator::make($data, [
                'chatId' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }
            // $requestId was never set here, so every customer cancel failed with a 500 and the request stayed pending.
            $requestId = $req->chatId;
            $chatData = ChatRequest::find($requestId);
            if (!$chatData) {
                return response()->json([
                    'message' => 'Chat request not found or has already been removed.',
                    'status' => 404,
                ], 404);
            }
            if ((int) $chatData->userId !== (int) $user->id) {
                return response()->json(['message' => 'Unauthorized customer', 'status' => 403], 403);
            }
            if ($chatData->chatStatus === 'Rejected') {
                return response()->json(['message' => 'Chat Request Rejected Successfully', 'status' => 200], 200);
            }
            if ($chatData->chatStatus !== 'Pending') {
                return response()->json(['message' => 'Accepted chat requests cannot be rejected.', 'status' => 409], 409);
            }


            $userDeviceDetail = DB::table('user_device_details as device')
            ->JOIN('astrologers', 'astrologers.userId', '=', 'device.userId')
            ->where('device.isActive', 1)
            ->WHERE('astrologers.id', '=', $chatData->astrologerId)
            ->SELECT('device.*', 'astrologers.userId as astrologerUserId', 'astrologers.name')
            ->get();

            $response = FCMService::send(
                $userDeviceDetail,
                [
                    'title' => 'Chat Rejected By Customer',
                    'body' => ['description' => 'Chat Rejected By Customer'],

                ],

            );
            $addCallStatus = Http::withoutVerifying()->post(url('/') . '/api/addCallStatus', [
                'token' => $req->token,
                'status'=>'Online',
                'astrologerId'=>$chatData->astrologerId
            ])->json();

            $addChatStatus = Http::withoutVerifying()->post(url('/') . '/api/addStatus', [
                'token' => $req->token,
                'status'=>'Online',
                'astrologerId'=>$chatData->astrologerId
                ])->json();
            if ($chatData) {
                $chatData->delete();
            }
            return response()->json([
                'message' => 'Chat Request Rejected Successfully',
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    /**
     * Re-send the existing "chat request accepted" push (notificationType 3) to the customer, with the same payload
     * acceptChatRequest sends, so the customer app shows the current chat_duration. Best effort.
     */
    private function sendChatAcceptedPushToCustomer(ChatRequest $chatRequest): void
    {
        try {
            $userDeviceDetail = DB::table('user_device_details as us')
                ->where('us.isActive', 1)
                ->WHERE('us.userId', '=', $chatRequest->userId)
                ->SELECT('us.*')
                ->get();
            if (!$userDeviceDetail || count($userDeviceDetail) === 0) {
                return;
            }
            $astrologer = DB::Table('astrologers')
                ->leftjoin('user_device_details', 'user_device_details.userId', 'astrologers.userId')
                ->where('astrologers.id', '=', $chatRequest->astrologerId)
                ->select('astrologers.name', 'astrologers.profileImage', 'user_device_details.fcmToken','user_device_details.subscription_id','charge')
                ->get();
            $astroName = ($astrologer && count($astrologer) > 0 && !empty($astrologer[0]->name)) ? $astrologer[0]->name : 'Astrologer';
            $walletamount = (float) (DB::table('user_wallets')->where('userId', $chatRequest->userId)->value('amount') ?? 0);

            FCMService::send(
                $userDeviceDetail,
                [
                    'title' => 'Congrats, your chat request accepted by ' . $astroName,
                    'body' => [
                        "astrologerId" => $chatRequest->astrologerId,
                        "astrologerName" => $astroName,
                        "notificationType" => 3,
                        'chat_duration' => $chatRequest->chat_duration,
                        "profile" => ($astrologer && count($astrologer) > 0 && !empty($astrologer[0]->profileImage)) ? $astrologer[0]->profileImage : '/build/assets/images/person.png',
                        "token" => $chatRequest->token,
                        "channelName" => $chatRequest->channelName,
                        "receiverId" => $chatRequest->receiverId,
                        "senderId" => $chatRequest->senderId,
                        'description' => 'Your chat request has been accepted! Get ready to connect and engage in meaningful conversation',
                        "firebaseChatId" => $chatRequest->chatId,
                        "chatSessionId" => $chatRequest->chatId,
                        'chatId' => $chatRequest->chatId,
                        'chatRequestId' => $chatRequest->id,
                        'requestId' => $chatRequest->id,
                        'requestType' => 'chat',
                        'customerId' => $chatRequest->userId,
                        'charge' => ($astrologer && count($astrologer) > 0) ? ($astrologer[0]->charge ?? 0) : 0,
                        'walletamount' => $walletamount,
                        'fcmToken' => ($astrologer && count($astrologer) > 0) ? ($astrologer[0]->fcmToken ?? '') : '',
                        'subscription_id' => ($astrologer && count($astrologer) > 0) ? ($astrologer[0]->subscription_id ?? '') : '',
                        'icon' => 'public/notification-icon/chat.png',
                    ],
                    'priority' => 'custom',
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('sendChatAcceptedPushToCustomer failed', ['chatRequestId' => $chatRequest->id]);
        }
    }

    public function acceptChatRequestFromCustomer(Request $req)
    {
        try {
            \Illuminate\Support\Facades\Log::info('acceptChatRequestFromCustomer called', ['req' => $req->all()]);
            $auth = resolveUserAndToken($req);
            $user = $auth['user'] ?? (Auth::guard('api')->user() ?? (authcheck() ? User::find(authcheck()['id']) : null));
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = $user->id;
            }
            $requestId = $req->chatRequestId ?? $req->requestId ?? $req->chatId ?? $req->id;
            $data = [
                'requestId' => $requestId,
            ];
            $validator = Validator::make($data, [
                'requestId' => 'required|integer',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $chatData = ChatRequest::find($requestId);
            if (!$chatData) {
                return response()->json([
                    'message' => 'Chat request not found or has expired.',
                    'status' => 404,
                ], 404);
            }
            if ((int) $chatData->userId !== (int) $user->id) {
                return response()->json(['message' => 'Unauthorized customer', 'status' => 403], 403);
            }
            $customerId = $chatData->userId;
            $astroUserId = DB::table('astrologers')->where('id',$chatData->astrologerId)->value('userId');
            $astroUserIdSocket = DB::table('astrologers')->where('id',$chatData->astrologerId)->value('id');

            $userDeviceDetail = DB::table('user_device_details as device')
                ->JOIN('astrologers', 'astrologers.userId', '=', 'device.userId')
                ->where('device.isActive', 1)
                ->WHERE('astrologers.id', '=', $chatData->astrologerId)
                ->SELECT('device.*', 'astrologers.userId as astrologerUserId', 'astrologers.name')
                ->get();


            $currenttimestamp = Carbon::now();
            // The new rules apply to normal chats only; an emergency chat keeps the legacy start.
            $newChatRules = ChatFreeTrialService::appliesTo((int) $chatData->is_emergency === 1);
            $activation = null;
            try {
                $confirmed = DB::transaction(function () use ($chatData, $newChatRules, &$activation) {
                    $locked = ChatRequest::whereKey($chatData->id)->lockForUpdate()->first();
                    if (!$locked || !in_array($locked->chatStatus, ['Accepted', 'Confirmed'], true)) {
                        return false;
                    }

                    if ($newChatRules) {
                        if ($locked->chatStatus === 'Confirmed' && !empty($locked->active_started_at)) {
                            // Repeated confirm of a running chat: keep its start time, trial and grant unchanged.
                            $locked->chatId = $locked->chatId ?: $this->chatSessionId($locked);
                            $locked->save();
                            $chatData->setRawAttributes($locked->getAttributes());
                            return true;
                        }
                        // The chat starts now: claim the free trial (once per customer + astrologer), fix the rate,
                        // and calculate the final grant.
                        $activation = ChatFreeTrialService::activate($locked, (int) $locked->userId);
                        if (!$activation['ok']) {
                            // Roll back everything in this transaction, including any trial claim.
                            throw new \RuntimeException('chat-activation-refused', 4091);
                        }
                    }

                    $locked->chatStatus = 'Confirmed';
                    $locked->chatId = $locked->chatId ?: $this->chatSessionId($locked);
                    $locked->deduction = 0;
                    $locked->updated_at = Carbon::now();
                    $locked->totalMin = 0;
                    $locked->save();
                    $chatData->setRawAttributes($locked->getAttributes());
                    return true;
                });
            } catch (\RuntimeException $e) {
                if ($e->getCode() !== 4091) {
                    throw $e;
                }
                $confirmed = 'refused';
            }

            if ($confirmed === 'refused' && ($activation['reason'] ?? null) === 'insufficient') {
                return response()->json([
                    'message' => 'Insufficient Wallet Balance',
                    'status' => 400,
                    'minAmount' => $activation['min_amount'],
                    'recordList' => ['message' => 'Insufficient Wallet Balance', 'minAmount' => $activation['min_amount']],
                ], 400);
            }
            if ($confirmed === 'refused') {
                // The wallet now covers less than the chat time already shown. Store the new time, send it to the
                // customer through the existing "chat accepted" push, and ask for a new confirmation, so the chat only
                // ever starts with one duration that both apps have.
                $newDuration = (int) $activation['chat_duration'];
                $requoted = DB::transaction(function () use ($chatData, $newDuration) {
                    $l = ChatRequest::whereKey($chatData->id)->lockForUpdate()->first();
                    if (!$l || $l->chatStatus !== 'Accepted') {
                        return null;
                    }
                    $l->chat_duration = $newDuration;
                    $l->billing_status = 'quoted';
                    $l->save();
                    return $l;
                });
                if ($requoted) {
                    $this->sendChatAcceptedPushToCustomer($requoted);
                }
                return response()->json([
                    'message' => 'Your available chat time has changed. Please confirm again to start the chat.',
                    'status' => 409,
                    'error_code' => 'CHAT_DURATION_CHANGED',
                    'chat_duration' => $newDuration,
                    'chatRequestId' => (int) $chatData->id,
                ], 409);
            }
            if (!$confirmed) {
                return response()->json(['message' => 'Chat request is not accepted.', 'status' => 409], 409);
            }

            try {
                if ($userDeviceDetail && count($userDeviceDetail) > 0) {
                    $timerBody = ['description' => 'Chat Timer Started', 'notificationType' => 8, 'icon' => 'public/notification-icon/chat.png', 'timeInInt' => $chatData->chat_duration];
                    if ($newChatRules) {
                        // Additional keys only: the same final duration and start time the customer receives.
                        $timerBody['chat_duration'] = (int) $chatData->chat_duration;
                        $timerBody['active_started_at'] = Carbon::parse($chatData->active_started_at)->toIso8601String();
                        $timerBody['chatRequestId'] = (int) $chatData->id;
                    }
                    $response = FCMService::send(
                        $userDeviceDetail,
                        [
                            'title' => 'Chat Timer Started',
                            'body' => $timerBody,
                        ]
                    );
                }
            } catch (\Throwable $e) {
                // Ignore FCM notification error so chat start process completes cleanly
            }

            // dd($response);
             $keywords = DB::table('block-keywords')->get(['type','pattern']);

            $responseData = [
                'message' => 'Chat Request Accepted Successfully',
                'status' => 200,
                'requestType' => 'chat',
                'requestId' => $chatData->id,
                'chatRequestId' => $chatData->id,
                'chatId' => $chatData->id,
                'chatSessionId' => $chatData->chatId,
                'firebaseChatId' => $chatData->chatId,
                'customerId' => $chatData->userId,
                'astrologerId' => $chatData->astrologerId,
                'recordList' => (object)[
                    'customerId' =>$customerId,
                    'astroUserId' =>$astroUserId,
                    'socket_astrologer_id' => $astroUserIdSocket,
                    'keywords' => json_decode($keywords),
                    ]
            ];
            if ($newChatRules) {
                // Additional fields only; existing keys are unchanged.
                $responseData['free_trial_applied'] = (bool) $chatData->free_trial_applied;
                $responseData['free_seconds'] = (int) $chatData->free_seconds;
                $responseData['free_ends_at'] = $chatData->free_ends_at ? Carbon::parse($chatData->free_ends_at)->toIso8601String() : null;
                $responseData['active_started_at'] = $chatData->active_started_at ? Carbon::parse($chatData->active_started_at)->toIso8601String() : null;
                $responseData['chat_duration'] = (int) $chatData->chat_duration;
                $responseData['rate_snapshot'] = (float) $chatData->rate_snapshot;
                $responseData['server_now'] = Carbon::now()->toIso8601String();
            }

            return response()->json($responseData, 200);
        } catch (\Exception$e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function endLiveChatrequest(Request $req)
    {
        try {
            DB::beginTransaction();
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $data = $req->only(
                'userId',
                'astrologerId',
                'totalMin'
            );
            $validator = Validator::make($data, [
                'userId' => 'required',
                'astrologerId' => 'required',
                'totalMin' => 'required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            if ($req->filled('userId') && (int) $req->userId !== (int) $id) {
                DB::rollBack();
                return response()->json(['error' => 'Forbidden', 'status' => 403], 403);
            }

            // $user_country=User::where('id',$id)->where('country','India')->first();
            $user_country=User::where('id',$id)->where('countryCode','+91')->first();
            $inr_usd_conv_rate = DB::table('systemflag')->where('name','UsdtoInr')->select('value')->first();
            // $astrologercountry=Astrologer::where('id', $req->astrologerId)->where('country','India')->first();
            $astrologercountry=Astrologer::where('id', $req->astrologerId)->where('countryCode','+91')->first();

            $chargeAmount = 0;

            $charge = Astrologer::query()
                ->where('id', '=', $req->astrologerId)
                ->get();
            if ($charge->isEmpty()) {
                DB::rollBack();
                return response()->json(['error' => 'Astrologer not found', 'status' => 404], 404);
            }

            // Authoritative server-side duration validation for live chat
            $now = Carbon::now();
            $sessionStart = null;
            $maxAllowedDuration = null;

            if ($req->filled('chatId')) {
                $chatSession = DB::table('chatrequest')->where('id', $req->chatId)->first();
                if ($chatSession) {
                    if ((int) $chatSession->userId !== (int) $id) {
                        DB::rollBack();
                        return response()->json(['error' => 'Forbidden', 'status' => 403], 403);
                    }
                    $sessionStart = $chatSession->active_started_at ?? $chatSession->updated_at ?? $chatSession->created_at;
                    $maxAllowedDuration = !empty($chatSession->chat_duration) ? (int) $chatSession->chat_duration : null;
                }
            }

            if ($sessionStart === null && \Illuminate\Support\Facades\Schema::hasTable('liveuser')) {
                $liveRow = DB::table('liveuser')
                    ->where('userId', $id)
                    ->when($req->filled('channelName'), fn ($q) => $q->where('channelName', $req->channelName))
                    ->orderByDesc('id')
                    ->first();
                if ($liveRow) {
                    $sessionStart = $liveRow->created_at ?? $liveRow->updated_at;
                }
            }

            if ($sessionStart === null) {
                DB::rollBack();
                return response()->json([
                    'error' => 'Active live chat session not found for duration verification.',
                    'status' => 400,
                ], 400);
            }

            $serverElapsedSeconds = max(0, Carbon::parse($sessionStart)->diffInSeconds($now));
            if ($maxAllowedDuration !== null && $serverElapsedSeconds > $maxAllowedDuration) {
                $serverElapsedSeconds = $maxAllowedDuration;
            }
            $clientSeconds = max(0, (int) $req->totalMin);
            $authoritativeSeconds = min($clientSeconds, $serverElapsedSeconds);

            $totalMin = (int) round($authoritativeSeconds / 60);
                if($req->callType=='Video'){
                    $chargeAmount = $user_country ? $charge[0]->videoCallRate : convertusdtoinr($charge[0]->videoCallRate);
                }else{
                    $chargeAmount = $user_country ? $charge[0]->charge : convertusdtoinr($charge[0]->charge);
                }
                $syscommission = null;
                $deduction = $totalMin * $chargeAmount;
                $commission = DB::table('commissions')
                    ->where('commissionTypeId', '=', '1')
                    ->where('astrologerId', '=', $req->astrologerId)
                    ->get();
                if ($commission && count($commission) > 0) {
                    $adminCommission = ($commission[0]->commission * $deduction) / 100;
                } else {
                    $syscommission = DB::table('systemflag')->where('name', 'ChatCommission')->select('value')->get();
                    $adminCommission = ($syscommission[0]->value * $deduction) / 100;
                }
                $astrologerCommission = $deduction - $adminCommission;
                $chatData = CallRequest::create([
                    'astrologerId' => $req->astrologerId,
                    'userId' => $id,
                    'totalMin' => $totalMin,
                    'callStatus' => 'Completed',
                    // 'callRate' => $charge[0]->charge,
                    'callRate' => $chargeAmount,
                    'deductionFromAstrologer' => $astrologerCommission,
                    'deduction' => $deduction,
                    'chatId' => $req->chatId,
                    'sId' => $req->sId,
                    'sId1' => $req->sId1,
                    'channelName' => $req->channelName,
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                    'created_at' => Carbon::now(),
				'updated_at' => Carbon::now(),
                ]);

                $charges = array(
                    'totalOrder' => $charge[0]->totalOrder + 1,
                );
                DB::table('astrologers')
                    ->where('id', $charge[0]->id)
                    ->update($charges);
                $charge[0]->totalOrder = $charge[0]->totalOrder ? $charge[0]->totalOrder + 1 : 1;
                $astrologerUserId = DB::table('astrologers')
                    ->where('id', '=', $req->astrologerId)
                    ->get();
                if ($chargeAmount > 0 && $deduction > 0) {
                    $debitRes = \App\Services\WalletBalanceService::debitCashbackFirst(
                        (int) $req->userId,
                        (float) $deduction,
                        'chat',
                        (int) ($req->chatId ?? 0),
                        'Chat #' . ($req->chatId ?? 0) . ' (' . $totalMin . ' min)',
                        !empty($req->chatId) ? ('chat_debit:' . $req->chatId) : null
                    );
                    if (empty($debitRes['ok'])) {
                        throw new \RuntimeException('Insufficient wallet balance.');
                    }

                    $splitCols = \App\Services\WalletBalanceService::hasSplitColumns();
                    $astrologerWallet = DB::table('user_wallets')
                        ->join('astrologers', 'astrologers.userId', '=', 'user_wallets.userId')
                        ->where('astrologers.id', $req->astrologerId)
                        ->select('user_wallets.*')
                        ->get();
                        $astrologerWall = array(
                            'userId' => $astrologerUserId[0]->userId,
                            'amount' => $astrologerWallet && count($astrologerWallet) > 0 ? $astrologerWallet[0]->amount + $astrologerCommission : $astrologerCommission,
                            'createdBy' => $id,
                            'modifiedBy' => $id,
                        );
                        if ($splitCols) {
                            $astrologerWall['customer_funded_balance'] = $astrologerWallet && count($astrologerWallet) > 0
                                ? round((float) ($astrologerWallet[0]->customer_funded_balance ?? $astrologerWallet[0]->amount) + $astrologerCommission, 2)
                                : $astrologerCommission;
                            if (!($astrologerWallet && count($astrologerWallet) > 0)) {
                                $astrologerWall['cashback_balance'] = 0.00;
                            }
                        }

                    if ($astrologerWallet && count($astrologerWallet) > 0) {
                        DB::table('user_wallets')
                            ->where('id', $astrologerWallet[0]->id)
                            ->update($astrologerWall);
                    } else {
                        DB::Table('user_wallets')->insert($astrologerWall);
                    }
                }
                $orderRequest = array(
                    'userId' => $req->userId,
                    'astrologerId' => $req->astrologerId,
                    'orderType' => 'chat',
                    'totalPayable' => $deduction,
                    'orderStatus' => 'Complete',
                    'totalMin' => $totalMin,
                    'callId' => $chatData->id,
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                    'created_at' => Carbon::now(),
				'updated_at' => Carbon::now(),

                );
                DB::Table('order_request')->insert($orderRequest);
                $id = DB::getPdo()->lastInsertId();
                $transaction = array(
                    'userId' => $req->userId,
                    'amount' => $deduction,
                    'isCredit' => false,
                    "transactionType" => $req->transactionType,
                    "orderId" => $id,
                    "astrologerId" => $req->astrologerId,
					'created_at' => Carbon::now(),
					'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                );
                $astrologerTransaction = array(
                    'userId' => $astrologerUserId[0]->userId,
                    'amount' => $astrologerCommission,
                    'isCredit' => true,
                    "transactionType" => $req->transactionType,
                    "orderId" => $id,
                    "astrologerId" => $req->astrologerId,
					'created_at' => Carbon::now(),
					'updated_at' => Carbon::now(),
                    'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                );
                if ($adminCommission > 0) {
                    $adminGetCommission = array(
                        'commissionTypeId' => 1,
                        "amount" => $adminCommission,
                        "commissionId" => $commission && count($commission) > 0 ? $commission[0]->id : null,
                        "orderId" => $id,
                        // "description"=>"Commission for chat between ".$charge[0]->name ." and ".$chatData[0]->name ." for ".$totalMin . " Minutes",
                        "createdBy" => $charge[0]->userId,
                        "modifiedBy" => $charge[0]->userId,
                        'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                        'created_at' => Carbon::now(),
				'updated_at' => Carbon::now(),
                    );
                    DB::table('admin_get_commissions')->insert($adminGetCommission);
                }elseif($syscommission && count($syscommission) > 0){
                    $adminGetCommission = array(
                        'commissionTypeId' => 1,
                        "amount" => $adminCommission,
                        "commissionId" => null,
                        "orderId" => $id,
                        "createdBy" => $charge[0]->userId,
                        "modifiedBy" => $charge[0]->userId,
                        'inr_usd_conversion_rate'=>$inr_usd_conv_rate->value,
                        'created_at' => Carbon::now(),
				'updated_at' => Carbon::now(),
                    );
                    DB::table('admin_get_commissions')->insert($adminGetCommission);
                }

                DB::table('wallettransaction')->insert($transaction);
                DB::table('wallettransaction')->insert($astrologerTransaction);
                DB::commit();
                $data = array(
                    'deduction' => $deduction,
                    'callId' => $chatData->id,
                );

                return response()->json([
                    'message' => 'Chat Request End Successfully',
                    'status' => 200,
                    'recordList' => $data,
                ], 200);
            // } else {
            //     return response()->json([
            //         'message' => 'Chat Request End Successfully',
            //         'status' => 200,
            //         'recordList' => [],
            //     ], 200);
            // }
        } catch (\Exception$e) {
            DB::rollback();
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    public function intakeForm(Request $req)
{
    try {
        $auth = resolveUserAndToken($req);
        if (!$auth['status']) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
        }
        $user = $auth['user'];
        $id = $user->id;
        // $id = Auth::guard('api')->check() ? Auth::guard('api')->user()->id : $req->userId;

        $validator = Validator::make($req->all(), [
            'name' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
        }

        $phone = $req->phoneNumber ?: ($user->contactNo ?: ($user->phoneNumber ?: '0000000000'));
        $countryCode = $req->countryCode ?: ($user->countryCode ?: '+91');

        $lat = $req->latitude;
        $lon = $req->longitude;
        $place = $req->birthPlace ?: '';

        // Auto-geocode if coordinates not provided
        if ((empty($lat) || empty($lon) || ((float)$lat == 0.0 && (float)$lon == 0.0)) && !empty($place)) {
            $coords = $this->geocodePlace($place);
            $lat = $coords['lat'];
            $lon = $coords['lon'];
        }

        $intakeForm = [
            'name'              => $req->name,
            'phoneNumber'       => $phone,
            'countryCode'       => $countryCode,
            'gender'            => $req->gender ?: ($user->gender ?: 'Male'),
            'birthDate'         => $this->normalizeDate($req->birthDate) ?: ($this->normalizeDate($user->birthDate) ?: '2000-01-01'),
            'birthTime'         => $this->normalizeTime($req->birthTime) ?: ($this->normalizeTime($user->birthTime) ?: '12:00:00'),
            'birthPlace'        => $place,
            'maritalStatus'     => $req->maritalStatus,
            'occupation'        => $req->occupation ?: '',
            'topicOfConcern'    => $req->topicOfConcern,
            'partnerName'       => $req->partnerName,
            'partnerBirthDate'  => $this->normalizeDate($req->partnerBirthDate),
            'partnerBirthTime'  => $this->normalizeTime($req->partnerBirthTime),
            'partnerBirthPlace' => $req->partnerBirthPlace,
            'longitude'         => $lon ?: 88.3639,
            'latitude'          => $lat ?: 22.5726,
            'timezone'          => $req->timezone ?? 5.5,
            'userId'            => $id,
            'updated_at'        => now(),
        ];

        $intake = DB::table('intakeform')->where('userId', $id)->first();
        if ($intake) {
            DB::table('intakeform')->where('userId', $id)->update($intakeForm);
        } else {
            $intakeForm['created_at'] = now();
            DB::table('intakeform')->insert($intakeForm);
        }

        $latestRecord = DB::table('intakeform')->where('userId', $id)->latest()->first();

        return response()->json([
            'message'    => 'Chat Intake Form Add Successfully',
            'status'     => 200,
            'recordList' => $latestRecord ?: $intakeForm,
            'data'       => $latestRecord ?: $intakeForm,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'message' => $e->getMessage(),
            'status' => 500,
            'error' => true,
        ], 500);
    }
}


    public function getUserIntakForm(Request $req)
    {
        try {
            $auth = resolveUserAndToken($req);
            if (!$auth['status']) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $user = $auth['user'];
            $id = $user->id;
            
            $intakeRecord = DB::table('intakeform')
                ->where('userId', '=', $id)
                ->latest()
                ->first();

            $default_time = DB::table('systemflag')
                ->where('name', '=', 'defaultcalltime')
                ->value('value');

            return response()->json([
                'message'      => 'Chat Intake Form Get Successfully',
                'status'       => 200,
                'recordList'   => $intakeRecord ?: (object)[],
                'data'         => $intakeRecord ?: (object)[],
                'default_time' => $default_time
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    protected function geocodePlace(string $place): array
    {
        try {
            $apiKey = DB::table('systemflag')->where('name', 'googleMapApiKey')->value('value');
            if ($apiKey) {
                $response = Http::timeout(4)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => $place,
                    'key'     => $apiKey,
                ]);
                if ($response->successful()) {
                    $json = $response->json();
                    if (!empty($json['results'][0]['geometry']['location'])) {
                        return [
                            'lat' => $json['results'][0]['geometry']['location']['lat'],
                            'lon' => $json['results'][0]['geometry']['location']['lng'],
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fallback
        }

        return ['lat' => 22.5726, 'lon' => 88.3639];
    }

    protected function normalizeDate($raw): ?string
    {
        if (empty($raw)) return null;
        $raw = trim($raw);
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $raw, $m)) {
            return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
        }
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $raw, $m)) {
            return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
        }
        $ts = strtotime($raw);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    protected function normalizeTime($raw): ?string
    {
        if (empty($raw)) return null;
        $raw = trim($raw);
        $ts = strtotime($raw);
        if ($ts !== false) {
            return date('H:i:s', $ts);
        }
        if (preg_match('/^(\d{1,2}):(\d{1,2})/', $raw, $m)) {
            return sprintf('%02d:%02d:00', (int)$m[1], (int)$m[2]);
        }
        return '12:00:00';
    }

    public function saveToken(Request $req)
    {
        try {
            $data = array(
                'fcm_token' => $req->token,
            );
            DB::table('users')
                ->where('id', '=', $req->id)
                ->update($data);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function checkChatSessionTaken(Request $req)
    {
        try {
            \Illuminate\Support\Facades\Log::info('checkChatSessionTaken Hit', [
                'headers' => $req->headers->all(),
                'bearerToken' => $req->bearerToken(),
                'requestData' => $req->all()
            ]);

            $auth = resolveUserAndToken($req);
            if (!$auth['status']) {
                \Illuminate\Support\Facades\Log::error('checkChatSessionTaken: resolveUserAndToken failed', ['message' => $auth['message'] ?? 'Unknown error']);
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $user = $auth['user'];
            $id = $user->id;
            \Illuminate\Support\Facades\Log::info('checkChatSessionTaken: Authenticated via resolveUserAndToken. User ID: ' . $id);

            $session = DB::table('chatrequest')
                ->where('userId', '=', $id)
                ->where('astrologerId', '=', $req->astrologerId)
                ->where('chatStatus', '=', 'Pending')
                ->get();
            $isAvailable = false;
            if ($session && count($session) > 0) {
                $isAvailable = true;
            }
            return response()->json([
                'status' => 200,
                'recordList' => $isAvailable,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function checkCallSessionTaken(Request $req)
    {
        try {
            \Illuminate\Support\Facades\Log::info('checkCallSessionTaken Hit', [
                'headers' => $req->headers->all(),
                'bearerToken' => $req->bearerToken(),
                'requestData' => $req->all()
            ]);

            $auth = resolveUserAndToken($req);
            if (!$auth['status']) {
                \Illuminate\Support\Facades\Log::error('checkCallSessionTaken: resolveUserAndToken failed', ['message' => $auth['message'] ?? 'Unknown error']);
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $user = $auth['user'];
            $id = $user->id;
            \Illuminate\Support\Facades\Log::info('checkCallSessionTaken: Authenticated via resolveUserAndToken. User ID: ' . $id);

            $session = DB::table('callrequest')
                ->where('userId', '=', $id)
                ->where('astrologerId', '=', $req->astrologerId)
                ->where('callStatus', '=', 'Pending')
                ->get();
            $isAvailable = false;
            if ($session && count($session) > 0) {
                $isAvailable = true;
            }
            return response()->json([
                'status' => 200,
                'recordList' => $isAvailable,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function addChatStatus(Request $req)
    {
        try {
            // if (!Auth::guard('api')->user()) {
            //     return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            // } else {
            //     Auth::guard('api')->user()->id;
            // }

            $status = array(
                'chatStatus' => $req->status,
                'chatWaitTime' => ($req->status == 'Offline' || $req->status == 'Online') ? null : $req->waitTime,
            );


            // Same update as before; when astrologer_online.enabled, a genuine Offline→Online change by the
            // authenticated astrologer also sends the global "is now online" push (after commit).
            \App\Services\AstrologerOnlineNotifier::updateStatus($req, $req->astrologerId, $status);




            return response()->json([
                "message" => "Update Astrologer",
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

    public function checkFreeSessionAvailable(Request $req)
    {
        try {
            // Identity: the JWT user when a token is sent (a different body id is never trusted); without a token
            // the body id is used as before (current app builds). No session/token is issued for the user any more
            // (previously auth('api')->login() logged in as whatever id was posted).
            $tokenUser = null;
            $bearer = $req->bearerToken() ?: (is_string($req->input('token')) ? $req->input('token') : null);
            if ($bearer) {
                try {
                    $tokenUser = \Tymon\JWTAuth\Facades\JWTAuth::setToken($bearer)->authenticate() ?: null;
                } catch (\Throwable $e) {
                    $tokenUser = null;
                }
                if (!$tokenUser) {
                    return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
                }
            }
            $user = $tokenUser ?: User::find($req->id);
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            if ($tokenUser && $req->filled('id') && (int) $req->id !== (int) $tokenUser->id) {
                \Illuminate\Support\Facades\Log::warning('checkFreeSessionAvailable: body id differs from token user; token user used');
            }
            $id = (int) $user->id;

            // Only a recent Pending request blocks a new one. Requests left Pending longer than the clean-up window
            // (call-chat:delete rejects them after 10 minutes, when a scheduler runs it) no longer block the customer.
            // updated_at can be empty on old rows, so created_at is the fallback.
            $staleBefore = Carbon::now()->subMinutes(10);
            $recent = function ($q) use ($staleBefore) {
                $q->where('updated_at', '>=', $staleBefore)
                  ->orWhere(function ($q2) use ($staleBefore) {
                      $q2->whereNull('updated_at')->where('created_at', '>=', $staleBefore);
                  });
            };
            $isAddNewRequest = true;
            $isChatRequest = DB::table('chatrequest')->where('userId', $id)->where('chatStatus', '=', 'Pending')->where($recent)->first();
            $isCallRequest = DB::table('callrequest')->where('userId', $id)->where('callStatus', '=', 'Pending')->where($recent)->first();
            if ($isChatRequest || $isCallRequest) {
                $isAddNewRequest = false;
            }
            return response()->json([
                "isAddNewRequest" => $isAddNewRequest,
                "message" => "Update Astrologer",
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


     // New Auto Delete call chat
     public function deleteChatCallRequest(Request $request)
     {
         $oneMinuteAgo = Carbon::now()->subMinutes(10);

         $acceptedchatrequest=ChatRequest::where('chatStatus', 'Accepted')
             ->where('updated_at', '<', $oneMinuteAgo)
             ->get();

           foreach ($acceptedchatrequest as $acceptedchat) {
             $rejectchatfromcustomer = Http::withoutVerifying()->post(url('/') . '/api/chatRequest/rejectChatRequest',[
                 'chatId' => $acceptedchat->id,
             ])->json();
           }

          $acceptedcallrequest=CallRequest::where('callStatus', 'Accepted')
         ->where('updated_at', '<', $oneMinuteAgo)
         ->get();

          foreach ($acceptedcallrequest as $acceptedcall) {
             $rejectcallfromcustomer = Http::withoutVerifying()->post(url('/') . '/api/callRequest/rejectCallRequest',[
                 'callId' => $acceptedcall->id,
             ])->json();

           }



          // Handle Chat Requests
         $pendingChatRequests = ChatRequest::where('chatStatus', 'Pending')
             ->where('updated_at', '<', $oneMinuteAgo)
             ->get();

         foreach ($pendingChatRequests as $chatRequest) {
             $rejectchatrequest = Http::withoutVerifying()->post(url('/') . '/api/chatRequest/reject',[
                 'chatId' => $chatRequest->id,
             ])->json();
         //  dd($chatRequest->id);
         }

         //     // Handle Call Requests
         $pendingCallRequests = CallRequest::where('callStatus', 'Pending')
             ->where('updated_at', '<', $oneMinuteAgo)
             ->get();

         foreach ($pendingCallRequests as $callRequest) {
             $rejectcallRequest = Http::withoutVerifying()->post(url('/') . '/api/callRequest/reject',[
                 'callId' => $callRequest->id,
             ])->json();

         }


         return response()->json(['message' => 'Old chat and call requests deleted successfully.']);
     }


      // for topup
   public function updateChatMinute(Request $request)
   {
       $request->validate([
           'chatId' => 'required|integer|exists:chatrequest,id',
           'chat_duration' => 'required|integer|min:1',
       ]);

       // Route is api.auth; only the chat's customer or astrologer may extend it.
       $authUser = $request->attributes->get('authenticated_user') ?? (resolveUserAndToken($request)['user'] ?? null);
       if (!$authUser) {
           return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
       }

       $chat = DB::table('chatrequest')->where('id', $request->chatId)->first();
       if (!$chat) {
           return response()->json(['message' => 'Chat request not found.','status' => 400,], 400);
       }
       $astroUserId = DB::table('astrologers')->where('id', $chat->astrologerId)->value('userId');
       if ((int) $authUser->id !== (int) $chat->userId && (int) $authUser->id !== (int) $astroUserId) {
           return response()->json(['message' => 'You are not a participant in this chat.', 'status' => 403], 403);
       }

       $freeTrialMode = ChatFreeTrialService::mode();

       $outcome = DB::transaction(function () use ($request, $freeTrialMode) {
           $locked = DB::table('chatrequest')->where('id', $request->chatId)->lockForUpdate()->first();
           if (!$locked || $locked->chatStatus !== 'Confirmed') {
               return ['http' => 409, 'body' => ['message' => 'Chat is no longer active.', 'status' => 409]];
           }

           $wallet = DB::table('user_wallets')->where('userId', $locked->userId)->lockForUpdate()->first();
           $balance = $wallet ? (float) $wallet->amount : 0.0;
           $extension = (int) $request->chat_duration;

           if ($freeTrialMode === ChatFreeTrialService::PER_ASTROLOGER && !empty($locked->active_started_at)) {
               // Free and paid time: the wallet must cover every paid minute granted so far plus this extension,
               // at the rate saved when the chat started.
               $extension = min($extension, (int) config('chat_free_trial.max_extension_seconds', 600));
               $newTotal = (int) $locked->chat_duration + $extension;
               if ($newTotal > ChatFreeTrialService::maxChatSeconds()) {
                   return ['http' => 400, 'body' => ['message' => 'Maximum chat duration reached.', 'status' => 400]];
               }
               $rate = (float) $locked->rate_snapshot;
               $paidSeconds = max(0, $newTotal - (int) $locked->free_seconds);
               $total_charge = round(ceil($paidSeconds / 60) * $rate, 2);
               if ($rate > 0 && $total_charge > $balance) {
                   return ['http' => 400, 'body' => ['message' => 'Insufficient Funds', 'status' => 400, 'total_charge' => $total_charge, 'remainingWalletAmount' => $balance]];
               }
           } else {
               // Legacy rule, now at the astrologer's chat rate (reportRate) instead of the call rate.
               $astrologer = DB::table('astrologers')->where('id', $locked->astrologerId)->first();
               $rate = $astrologer ? ChatFreeTrialService::ratePerMinute($astrologer, (int) $locked->userId, (int) $locked->is_emergency === 1) : 0.0;
               $remainingWalletAmount = $balance - (((int) $locked->chat_duration / 60) * $rate);
               $total_charge = $rate * ($extension / 60);
               if ($total_charge >= $remainingWalletAmount && $total_charge != $remainingWalletAmount) {
                   return ['http' => 400, 'body' => ['message' => 'Insufficient Funds','status' => 400, 'total_charge'=>$total_charge,  'remainingWalletAmount'=> $remainingWalletAmount]];
               }
               $newTotal = (int) $locked->chat_duration + $extension;
           }

           DB::table('chatrequest')->where('id', $locked->id)->update(['chat_duration' => $newTotal]);

           return ['http' => 200, 'newTotal' => $newTotal, 'chat' => $locked];
       });

       if ($outcome['http'] !== 200) {
           return response()->json($outcome['body'], $outcome['http']);
       }
       $chat = $outcome['chat'];
       $updatedDuration = $outcome['newTotal'];

       // What getcurrentDuration recorded when it was called from here.
       DB::table('chat_last_interactions')->updateOrInsert(
           ['chatId' => $request->chatId],
           ['last_interaction_time' => Carbon::now(), 'updated_at' => Carbon::now()]
       );

       // Firestore sync and FCM push are best effort; the extension is already saved.
       try {
           $apiEndpoint = "https://firestore.googleapis.com/v1/projects/". env('FIREBASE_PROJECT_ID') . "/databases/(default)/documents/";
           $client = new Client();
           $firestoreData = [
               'fields' => [
                   'chatId' => ['integerValue' => $request->chatId],
                   'duration' => ['integerValue' => $updatedDuration],
                   'updatedAt' => ['timestampValue' => now()->toIso8601String()],
                   'userId' => ['integerValue' => $chat->userId],
                   'astrologerId' => ['integerValue' => $chat->astrologerId]
               ]
           ];
           $query = "updateMask.fieldPaths=duration&updateMask.fieldPaths=updatedAt&currentDocument.exists=true";
           try {
               $client->patch($apiEndpoint . "updatechat/{$request->chatId}?" . $query, [
                   'json' => [
                       'fields' => [
                           'duration' => ['integerValue' => $updatedDuration],
                           'updatedAt' => ['timestampValue' => now()->toIso8601String()]
                       ]
                   ]
               ]);
           } catch (\Exception $e) {
               if ($e->getCode() == 404 || str_contains($e->getMessage(), 'NOT_FOUND')) {
                   $client->post($apiEndpoint . "updatechat?documentId={$request->chatId}", ['json' => $firestoreData]);
               } else {
                   throw $e;
               }
           }
       } catch (\Throwable $e) {
           Log::warning('updateChatMinute: Firestore sync failed', ['chatRequestId' => $request->chatId, 'error' => substr($e->getMessage(), 0, 200)]);
       }

       try {
           $userDeviceDetail = DB::table('user_device_details as device')
               ->JOIN('astrologers', 'astrologers.userId', '=', 'device.userId')
               ->where('device.isActive', 1)
               ->WHERE('astrologers.id', '=', $chat->astrologerId)
               ->SELECT('device.*', 'astrologers.userId as astrologerUserId', 'astrologers.name')
               ->get();

           FCMService::send(
               $userDeviceDetail,
               [
                   'title' => 'Chat Timer Started',
                   'body' => [
                        'description' => 'Chat Timer Started',
                        'notificationType' => 8,
                        'icon' => 'public/notification-icon/chat.png',
                        'timeInInt' => $updatedDuration,
                   ],
               ]
           );
       } catch (\Throwable $e) {
           Log::warning('updateChatMinute: FCM push failed', ['chatRequestId' => $request->chatId]);
       }

       return response()->json(['message' => 'Chat duration updated successfully.','status' => 200, 'chat_duration' => $updatedDuration], 200);
   }

   // get currenct duration
    public function getcurrentDuration(Request $request)
   {
       $request->validate([
           'chatId' => 'required|integer|exists:chatrequest,id',

       ]);

       $chatconfirmed = DB::table('chatrequest')
           ->where('id', $request->chatId)
           ->where('chatStatus', 'Confirmed')
           ->first();

       if ($chatconfirmed) {
           DB::table('chat_last_interactions')->updateOrInsert(
               ['chatId' => $request->chatId],
               [
                   'last_interaction_time' => Carbon::now(),
                   'updated_at' => Carbon::now(),
               ]
           );
       }



       $chat = DB::table('chatrequest')->where('id', $request->chatId)->select("chat_duration")->first();

           return response()->json([
               "chatDuration" => $chat->chat_duration,
               "message" => "Chat Duration",
               'status' => 200,
           ], 200);


       return response()->json(['message' => 'Chat request not found.'], 404);
   }

    /**
     * POST chatRequest/billingState (api.auth)
     * Server-authoritative timer and billing figures for one chat, for the chat's customer or astrologer only.
     * Read-only: never changes the chat or any wallet.
     */
    public function billingState(Request $request)
    {
        try {
            $authUser = $request->attributes->get('authenticated_user') ?? (resolveUserAndToken($request)['user'] ?? null);
            if (!$authUser) {
                return response()->json(['message' => 'Unauthenticated', 'status' => 401], 401);
            }

            $chatRequestId = $request->chatRequestId ?? $request->chatId ?? $request->requestId ?? $request->id;
            if (!is_numeric($chatRequestId)) {
                return response()->json(['message' => 'chatRequestId is required.', 'status' => 400], 400);
            }

            $chat = DB::table('chatrequest')->where('id', (int) $chatRequestId)->first();
            if (!$chat) {
                return response()->json(['message' => 'Chat request not found.', 'status' => 404], 404);
            }
            $astroUserId = DB::table('astrologers')->where('id', $chat->astrologerId)->value('userId');
            if ((int) $authUser->id !== (int) $chat->userId && (int) $authUser->id !== (int) $astroUserId) {
                return response()->json(['message' => 'You are not a participant in this chat.', 'status' => 403], 403);
            }

            $now = Carbon::now();
            $iso = fn ($v) => $v ? Carbon::parse($v)->toIso8601String() : null;
            $hasState = ChatFreeTrialService::schemaReady() && !empty($chat->active_started_at ?? null);

            $state = [
                'chatRequestId' => (int) $chat->id,
                'chatStatus' => $chat->chatStatus,
                'free_trial_mode' => ChatFreeTrialService::mode(),
                'server_now' => $now->toIso8601String(),
                'active_started_at' => null,
                'free_trial_applied' => false,
                'free_seconds' => 0,
                'free_ends_at' => null,
                'chat_duration' => (int) $chat->chat_duration,
                'granted_until' => null,
                'rate_snapshot' => null,
                'elapsed_seconds' => 0,
                'billable_seconds' => 0,
                'estimated_charge' => 0,
                'billing_status' => $chat->billing_status ?? null,
                'status' => 200,
            ];

            if ($hasState) {
                $start = Carbon::parse($chat->active_started_at);
                $state['active_started_at'] = $iso($chat->active_started_at);
                $state['free_trial_applied'] = (bool) $chat->free_trial_applied;
                $state['free_seconds'] = (int) $chat->free_seconds;
                $state['free_ends_at'] = $iso($chat->free_ends_at);
                $state['granted_until'] = $start->copy()->addSeconds((int) $chat->chat_duration)->toIso8601String();
                $state['rate_snapshot'] = (float) $chat->rate_snapshot;

                if ($chat->chatStatus === 'Completed') {
                    $state['elapsed_seconds'] = (int) round(((float) $chat->totalMin) * 60);
                    $state['billable_seconds'] = (int) ($chat->billed_seconds ?? 0);
                    $state['estimated_charge'] = (float) $chat->deduction;
                } elseif ($chat->chatStatus === 'Confirmed') {
                    $quote = ChatFreeTrialService::quote($chat, $now);
                    $state['elapsed_seconds'] = $quote['active_seconds'];
                    $state['billable_seconds'] = $quote['billable_seconds'];
                    $state['estimated_charge'] = $quote['charge'];
                }
            } elseif ($chat->chatStatus === 'Confirmed') {
                // Chat started in legacy mode: the clock is updated_at; a legacy free session is free throughout.
                $start = Carbon::parse($chat->updated_at);
                $astrologer = DB::table('astrologers')->where('id', $chat->astrologerId)->first();
                $rate = $astrologer ? ChatFreeTrialService::ratePerMinute($astrologer, (int) $chat->userId, (int) $chat->is_emergency === 1) : 0.0;
                $active = (int) min(max(0, $start->diffInSeconds($now, false)), (int) $chat->chat_duration);
                $legacyFree = (bool) $chat->isFreeSession && !(int) $chat->is_emergency;
                $state['active_started_at'] = $start->toIso8601String();
                $state['free_trial_applied'] = $legacyFree;
                $state['granted_until'] = $start->copy()->addSeconds((int) $chat->chat_duration)->toIso8601String();
                $state['rate_snapshot'] = $rate;
                $state['elapsed_seconds'] = $active;
                $state['billable_seconds'] = $legacyFree ? 0 : $active;
                $state['estimated_charge'] = ($legacyFree || $active < 45) ? 0 : round(round($active / 60) * $rate, 2);
            } elseif ($chat->chatStatus === 'Completed') {
                $state['estimated_charge'] = (float) $chat->deduction;
            }

            return response()->json($state, 200);
        } catch (\Throwable $e) {
            Log::error('billingState failed: ' . $e->getMessage());
            return response()->json(['message' => 'Could not load billing state.', 'status' => 500], 500);
        }
    }

    public function getChatMessages(Request $req)
    {
        try {
            $data = $req->only('userId', 'astrologerId');
            $validator = Validator::make($data, [
                'userId' => 'required',
                'astrologerId' => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->messages(),
                    'status' => 400,
                ], 400);
            }

            // Resolve the real userId from chatrequest table.
            // The Flutter app sends the chatrequest.id (primary key) as the
            // 'userId' parameter, NOT the actual users.id. We try multiple strategies.
            $resolvedUserId = $req->userId;

            $conversationId = $req->conversation_id ?? $req->chatId ?? null;
            $chatRequestId = null;

            // Strategy 1: If chatId / conversation_id string is provided (e.g. "chat_82_161"), resolve from chatrequest
            if (!empty($conversationId)) {
                $chatRequest = DB::table('chatrequest')
                    ->where('chatId', $conversationId)
                    ->orderBy('id', 'desc')
                    ->select('id', 'userId', 'chatId')
                    ->first();
                if ($chatRequest) {
                    $resolvedUserId = $chatRequest->userId;
                    $chatRequestId = $chatRequest->id;
                    $conversationId = $chatRequest->chatId;
                }
            }

            // Strategy 2: Treat userId as chatrequest primary key (id)
            // This is what the Flutter Astrologer app does — it passes chatrequest.id as userId
            if ($resolvedUserId == $req->userId) {
                $chatRequest = DB::table('chatrequest')
                    ->where('id', $req->userId)
                    ->where('astrologerId', $req->astrologerId)
                    ->select('id', 'userId', 'chatId')
                    ->first();
                if ($chatRequest) {
                    $resolvedUserId = $chatRequest->userId;
                    $chatRequestId = $chatRequest->id;
                    $conversationId = $conversationId ?: $chatRequest->chatId;
                }
            }

            // Strategy 3: Fallback — match userId in any chatrequest column
            if ($resolvedUserId == $req->userId) {
                $chatRequest = DB::table('chatrequest')
                    ->where('astrologerId', $req->astrologerId)
                    ->where(function ($q) use ($req) {
                        $q->where('userId', $req->userId)
                          ->orWhere('senderId', $req->userId)
                          ->orWhere('receiverId', $req->userId);
                    })
                    ->orderBy('id', 'desc')
                    ->select('id', 'userId', 'chatId')
                    ->first();
                if ($chatRequest) {
                    $resolvedUserId = $chatRequest->userId;
                    $chatRequestId = $chatRequest->id;
                    $conversationId = $conversationId ?: $chatRequest->chatId;
                }
            }

            $hasConvCols = ChatIntroMessageService::hasConversationColumns();
            $messages = Chat::where(function ($q) use ($resolvedUserId, $req, $conversationId, $chatRequestId, $hasConvCols) {
                $q->where(function ($pair) use ($resolvedUserId, $req) {
                    $pair->whereIn('senderId', [$resolvedUserId, $req->astrologerId])
                         ->whereIn('receiverId', [$resolvedUserId, $req->astrologerId]);
                });
                if ($hasConvCols && !empty($conversationId)) {
                    $q->orWhere('conversation_id', $conversationId);
                }
                if ($hasConvCols && !empty($chatRequestId)) {
                    $q->orWhere('chat_request_id', $chatRequestId);
                }
            })->orderBy('id', 'asc')->get();

            return response()->json([
                'status' => 200,
                'message' => 'Chat messages retrieved successfully',
                'recordList' => $messages,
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
