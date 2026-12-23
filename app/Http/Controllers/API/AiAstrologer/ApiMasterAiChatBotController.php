<?php

namespace App\Http\Controllers\API\AiAstrologer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\OpenAIService;
use Auth;

use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\AiAstrologerModel\AiChatHistory;
use App\Models\UserModel\UserWallet;
use App\Services\AiChatBillingService;
use Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use DB;
use Symfony\Component\HttpFoundation\Session\Session;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PDF;
use Response;

class ApiMasterAiChatBotController extends Controller
{
    protected $openAIService;
    
    public function __construct(OpenAIService $openAIService)
    {
        $this->openAIService = $openAIService;
    }
    
    public function masterAiResponse(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'astrologerId' => 'required|integer'
        ]);
        
        $auth = resolveUserAndToken($request);
        if (!$auth['user']) {
            return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
        }
        
        Auth::guard('api')->setUser($auth['user']);
        Auth::setUser($auth['user']);

        $userId = (int) $auth['user']->id;
        $astrologerId = (int) $validated['astrologerId'];
        $elapsed = $request->filled('elapsed_seconds') ? (int) $request->input('elapsed_seconds') : null;
        $clientSessionId = $request->input('session_id');
        $idempotencyKey = $request->input('idempotency_key') ?? $request->input('client_message_id');

        if ($idempotencyKey) {
            $dedupKey = "ai_chat_msg_dedup:{$userId}:{$astrologerId}:" . sha1((string) $idempotencyKey);
            if ($cached = \Illuminate\Support\Facades\Cache::get($dedupKey)) {
                return response()->json($cached, 200);
            }
        }

        $lockOutcome = AiChatBillingService::withMessageLock($userId, $astrologerId, function () use ($request, $validated, $auth, $userId, $astrologerId, $elapsed, $clientSessionId, $idempotencyKey) {
            $billingCheck = AiChatBillingService::validateMessageAccess($userId, $astrologerId, $clientSessionId, $elapsed);
            if (!$billingCheck['ok']) {
                $http = (int) ($billingCheck['http_status'] ?? 400);
                return [
                    'http' => $http,
                    'body' => [
                        'message' => $billingCheck['message'] ?? 'Insufficient wallet balance. Chat ended automatically.',
                        'insufficient_balance' => true,
                        'chat_ended' => true,
                        'auto_ended' => true,
                        'session_id' => $billingCheck['session_id'] ?? $clientSessionId,
                        'session_status' => $billingCheck['session_status'] ?? 'expired',
                        'termination_reason' => $billingCheck['termination_reason'] ?? 'wallet_exhausted',
                        'deduction' => $billingCheck['deduction'] ?? 0.0,
                        'walletAmount' => $billingCheck['wallet_balance'] ?? 0.0,
                        'server_time' => $billingCheck['server_time'] ?? now()->toIso8601String(),
                        'status' => $http,
                    ],
                ];
            }

            $resolvedSessionId = $billingCheck['session_id'] ?? $clientSessionId;
            if (!empty($resolvedSessionId)) {
                try {
                    AiChatBillingService::persistCustomerMessage(
                        (string) $resolvedSessionId,
                        $userId,
                        $astrologerId,
                        $validated['message'],
                        $idempotencyKey ? (string) $idempotencyKey : null
                    );
                } catch (\Throwable $persistEx) {
                    \Illuminate\Support\Facades\Log::warning('AI chat customer message persist failed', ['error' => $persistEx->getMessage()]);
                }
            }

            try {
                $customContext = $request->input('intake_data') ?? $request->input('intake') ?? null;
                $response = $this->openAIService->askChatGPT($validated['message'], $astrologerId, $auth['user'], $customContext);
                $meta = app(\App\Services\AiChatService::class)->getLastResult();

                if (trim((string) $response) === '') {
                    return [
                        'http' => 502,
                        'body' => [
                            'message' => 'AI astrology service returned an empty response. Please retry.',
                            'error' => true,
                            'retryable' => true,
                            'error_code' => 'EMPTY_RESPONSE',
                            'status' => 502,
                        ],
                    ];
                }

                // Re-verify session did not expire while AI provider was generating
                $postCheck = AiChatBillingService::checkOrTerminate($userId, $astrologerId, $elapsed);
                if (!$postCheck['ok']) {
                    return [
                        'http' => 400,
                        'body' => [
                            'message' => 'AI chat session expired while generating response.',
                            'insufficient_balance' => true,
                            'chat_ended' => true,
                            'auto_ended' => true,
                            'session_id' => $postCheck['session_id'] ?? $clientSessionId,
                            'session_status' => $postCheck['session_status'] ?? 'expired',
                            'termination_reason' => $postCheck['termination_reason'] ?? 'duration_expired',
                            'deduction' => $postCheck['deduction'] ?? 0.0,
                            'walletAmount' => $postCheck['wallet_balance'] ?? 0.0,
                            'server_time' => $postCheck['server_time'] ?? now()->toIso8601String(),
                            'status' => 400,
                        ],
                    ];
                }

                $finalSessionId = $postCheck['session_id'] ?? $resolvedSessionId;
                if (!empty($finalSessionId) && (!is_array($meta) || ($meta['is_complete'] ?? true) !== false)) {
                    try {
                        AiChatBillingService::persistAiReply(
                            (string) $finalSessionId,
                            $userId,
                            $astrologerId,
                            (string) $response,
                            $idempotencyKey ? (string) $idempotencyKey : null,
                            is_array($meta) ? $meta : []
                        );
                    } catch (\Throwable $persistEx) {
                        \Illuminate\Support\Facades\Log::warning('AI chat reply persist failed', ['error' => $persistEx->getMessage()]);
                    }
                }

                $payload = [
                    'message' => $response,
                    'session_id' => $postCheck['session_id'] ?? null,
                    'remaining_seconds' => $postCheck['remaining_seconds'] ?? null,
                    'wallet_balance' => $postCheck['wallet_balance'] ?? null,
                    'rate_per_minute' => $postCheck['rate_per_minute'] ?? null,
                    'server_time' => $postCheck['server_time'] ?? now()->toIso8601String(),
                    'status' => 200,
                ];
                if (is_array($meta)) {
                    $payload['is_complete'] = $meta['is_complete'] ?? true;
                    $payload['finish_reason'] = $meta['finish_reason'] ?? null;
                    $payload['provider'] = $meta['provider'] ?? null;
                    $payload['model'] = $meta['model'] ?? null;
                    $payload['usage'] = [
                        'prompt_tokens' => $meta['prompt_tokens'] ?? null,
                        'output_tokens' => $meta['output_tokens'] ?? null,
                        'total_tokens' => $meta['total_tokens'] ?? null,
                    ];
                }

                if ($idempotencyKey) {
                    $dedupKey = "ai_chat_msg_dedup:{$userId}:{$astrologerId}:" . sha1((string) $idempotencyKey);
                    \Illuminate\Support\Facades\Cache::put($dedupKey, $payload, now()->addMinutes(2));
                }

                return ['http' => 200, 'body' => $payload];
            } catch (\Throwable $e) {
                $meta = app(\App\Services\AiChatService::class)->getLastResult();
                $errorCode = $meta['error_code'] ?? 'PROVIDER_ERROR';
                $httpCode = $errorCode === 'NO_PROVIDER_CONFIGURED' ? 503 : 502;

                return [
                    'http' => $httpCode,
                    'body' => [
                        'message' => 'AI astrology service is temporarily unavailable. Please retry.',
                        'error' => true,
                        'retryable' => true,
                        'error_code' => $errorCode,
                        'status' => $httpCode,
                    ],
                ];
            }
        });

        if (!empty($lockOutcome['lock_busy'])) {
            return response()->json([
                'message' => 'Another AI message is already being processed. Please wait.',
                'error' => true,
                'retryable' => true,
                'status' => 409,
            ], 409);
        }

        return response()->json($lockOutcome['body'], $lockOutcome['http']);
    }
    
    
    
    public function checkUserBalanceApi(Request $request){
        
        $auth = resolveUserAndToken($request);
        if ($auth['user']) {
            $userId=$auth['user']->id;
            $session        = new Session();
            $token          = $session->get('token');
            $getsystemflag  = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag',[
                'token' => $token,
                ])->json();
                
                $getsystemflag  = collect($getsystemflag['recordList']);
                $currency       = $getsystemflag->where('name', 'currencySymbol')->first();
                
                $user_balance   = UserWallet::where('userId', $userId)->value('amount');
                $astrologer     = AiAstrologer::where('type','master')->first();
                
                $userDetails    = User::where('id', $userId)->first();
                $intakeDetails  = DB::table('intakeform')->where('userId', $userId)->latest()->first();
                $hasProfile = ($userDetails && $userDetails->name !== null && $userDetails->birthDate !== null && $userDetails->birthPlace !== null);
                $hasIntake  = ($intakeDetails && $intakeDetails->name !== null && $intakeDetails->birthDate !== null && $intakeDetails->birthPlace !== null);
                
                if (!$hasProfile && !$hasIntake) {
                    return response()->json([
                        'message' => 'Please update your profile.',
                        'status' => 400,
                        'statusName' => 'updateProfile',
                        'recordList' => $userDetails
                    ], 400);
                }else{
                    if($astrologer->chat_charge == null){
                        return response()->json([
                            'message'   => 'This chat is free.',
                            'status' => 200,
                            'statusName' => 'chatFree'
                        ],200);
                    }else{
                        if ($user_balance < $astrologer->chat_charge) {
                            return response()->json([
                                'message'   => 'Balance too low! Please top up your wallet to proceed.',
                                'status' => 400,
                                 'statusName' => 'lowBalance'
                            ],400);
                        } else {
                            return response()->json([
                                'balance'   => $astrologer->chat_charge,
                                'message'   => 'This chat is charged at ' . $currency['value'] . '' . $astrologer->chat_charge . ' per minute. Ready to continue?',
                                'status' => 200,
                                 'statusName' => 'readyForChat'
        
                            ],200);
                        }
                    }
                }
            } else {
                return response()->json([
                    'status'    => '403',
                    'message'   => 'You must be logged in to view this page. Please log in to continue.',
                    'statusName' => 'unauthorized'
                ],403);
            }
        }
        
        public function masterChatPageApi(Request $request)
        {
           $auth = resolveUserAndToken($request);
           if ($auth['user']) {
                $userId         = $auth['user']->id;
                $session        = new Session();
                $token          = $session->get('token');
                $getsystemflag  = Http::withoutVerifying()->post(url('/') . '/api/getSystemFlag',[
                    'token' => $token,
                    ])->json();
                    $getsystemflag  = collect($getsystemflag['recordList']);
                    $currency       = $getsystemflag->where('name', 'currencySymbol')->first();
                    
                    $user_balance   = UserWallet::where('userId', $userId)->value('amount');
                    $astrologer     = AiAstrologer::where('type','master')->first();
                    $questions      = [
                        'मेरे राशि चिह्न के अनुसार मेरी सबसे बड़ी ताकतें और कमजोरियाँ क्या हैं?',
                        'मेरे राशि चिह्न के अनुसार मेरे व्यक्तित्व में कौन-सी अनोखी विशेषताएँ होती हैं?',
                        'मेरे लिए सबसे अनुकूल करियर कौन-सा रहेगा?',
                        'मेरे राशि चिह्न के अनुसार मुझे अपने प्रेम संबंधों में किन चीजों पर ध्यान देना चाहिए?',
                        'मेरी राशि के अनुसार मेरे लिए कौन-सी स्वास्थ्य आदतें लाभदायक होंगी?',
                        'किस तरह की आध्यात्मिक या मानसिक प्रथाएँ मेरे राशि चिह्न के अनुसार मेरे लिए फायदेमंद होंगी?',
                        'आने वाले समय में मेरे राशि चिह्न के लिए कौन-से महत्वपूर्ण बदलाव या अवसर हो सकते हैं?',
                        'आने वाले ग्रह गोचर मेरे जीवन में कौन-से बदलाव ला सकते हैं?',
                        'मेरे राशि चिह्न के अनुसार मैं अपने व्यक्तिगत विकास में कैसे सुधार कर सकता हूँ?',
                        'मुझे अपने करियर में सफलता पाने के लिए किन कदमों को उठाना चाहिए?',
                        'मेरे राशि चिह्न के हिसाब से क्या मेरी विवाह या परिवार के जीवन में कोई बड़ा बदलाव हो सकता है?',
                        'मेरे जन्मकुंडली के अनुसार मुझे कौन-सी विशेष ग्रह स्थिति का सामना करना पड़ सकता है?',
                        'मेरी जन्म कुंडली में ग्रहों की स्थिति के आधार पर मुझे किस प्रकार के जीवनसाथी के साथ तालमेल रहेगा?',
                        'क्या मेरी जन्मकुंडली में कोई विशेष राजयोग या लाभ योग है?',
                        'क्या मेरे जीवन में किसी ग्रह की शांति के लिए उपायों की आवश्यकता है?',
                        'मेरी जन्म कुंडली के अनुसार, मुझे किन ग्रहों के मंत्र जाप या तंत्र प्रयोग करने चाहिए?',
                        'मेरे ग्रहों की स्थिति के आधार पर मुझे कौन-सी पूजा या अनुष्ठान करने चाहिए?',
                        'मेरी कुंडली के अनुसार, मेरे लिए कौन-सी राशि का जीवनसाथी सबसे उपयुक्त रहेगा?',
                        'क्या मेरी कुंडली में कोई विवाह दोष (Manglik Dosha) है, और इसका समाधान क्या है?',
                        'क्या मेरी जन्मकुंडली में संतान सुख के लिए शुभ योग हैं?',
                        'मेरे ग्रहों के अनुसार विवाह के लिए कोई विशेष तारीख या समय कौन सा शुभ रहेगा?'
                    ];
                    return response()->json([
                        'user_balance'  => $user_balance,
                        'recordList'    => $astrologer,
                        'currency'      => $currency,
                        'status' => 200,
                    ], 200); 
                } else {
                    return response()->json([
                        'message' => 'Access Denied: You must be logged in to view this page. Please log in to continue.',
                        'status' => 403,
                        'statusName' => 'unauthorized'
                    ], 403); 
                }
            }
            
            public function storeMasterAiChatHistoryApi(Request $request){
                $auth = resolveUserAndToken($request);
                if (!$auth['user']) {
                    return response()->json([
                        'message' => 'Access Denied: You must be logged in to view this page. Please log in to continue.',
                        'status' => 403,
                        'statusName' => 'unauthorized'
                    ], 403);
                }

                $res = AiChatBillingService::finalizeAndDeduct(
                    (int) $auth['user']->id,
                    (int) $request->astrologer_id,
                    (int) ($request->chat_duration ?? $request->actualDuration ?? 0),
                    $request->input('session_id')
                );

                if (!empty($res['not_found'])) {
                    return response()->json(['message' => 'AI Astrologer not found.', 'status' => 404], 404);
                }
                if (!empty($res['wallet_missing'])) {
                    return response()->json(['message' => 'Wallet not found.', 'status' => 404], 404);
                }

                return response()->json([
                    'message' => 'Chat ended successfully!',
                    'deduction' => $res['deduction'],
                    'walletAmount' => $res['walletAmount'],
                    'data' => $res['history'],
                    'status' => 200,
                ], 200);
            }
        }
        