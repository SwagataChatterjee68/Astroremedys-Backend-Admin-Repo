<?php

namespace App\Http\Controllers;
use Auth;
use App\services\ApiOpenAIService;
use Illuminate\Http\Request;

class ApiChatGPTController extends Controller
{
    protected $apiOpenAIService;
    
    public function __construct(ApiOpenAIService $apiOpenAIService)
    {
        $this->apiOpenAIService = $apiOpenAIService;
    }
    
    public function ask(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'astrologerId' => 'required'
        ]);
        
        $auth = resolveUserAndToken($request);
        if ($auth['user']) {
            Auth::guard('api')->setUser($auth['user']);
            Auth::setUser($auth['user']);

            return $this->handleBilledAiAsk(
                $request,
                $auth['user'],
                (int) $validated['astrologerId'],
                $validated['message'],
                false
            );
        } else {
            return response()->json([
                'message' => 'Access Denied: You must be logged in to view this page. Please log in to continue.',
                'status'  => 403,
            ], 403);
        }
    }

    public function askMaster(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string',
        ]);
        
        $auth = resolveUserAndToken($request);
        if ($auth['user']) {
            Auth::guard('api')->setUser($auth['user']);
            Auth::setUser($auth['user']);

            $astrologerId = (int) ($request->astrologerId ?? 41);
            return $this->handleBilledAiAsk(
                $request,
                $auth['user'],
                $astrologerId,
                $validated['message'],
                true
            );
        } else {
            return response()->json([
                'message' => 'Access Denied: You must be logged in to view this page. Please log in to continue.',
                'status'  => 403,
            ], 403);
        }
    }

    private function handleBilledAiAsk(Request $request, $user, int $astrologerId, string $message, bool $isMaster)
    {
        $userId = (int) $user->id;
        $elapsed = $request->filled('elapsed_seconds') ? (int) $request->input('elapsed_seconds') : null;
        $clientSessionId = $request->input('session_id');
        $idempotencyKey = $request->input('idempotency_key') ?? $request->input('client_message_id');

        if ($idempotencyKey) {
            $dedupKey = "ai_chat_msg_dedup:{$userId}:{$astrologerId}:" . sha1((string) $idempotencyKey);
            if ($cached = \Illuminate\Support\Facades\Cache::get($dedupKey)) {
                return response()->json($cached, 200);
            }
        }

        $lockOutcome = \App\Services\AiChatBillingService::withMessageLock($userId, $astrologerId, function () use ($request, $user, $userId, $astrologerId, $message, $isMaster, $elapsed, $clientSessionId, $idempotencyKey) {
            $billingCheck = \App\Services\AiChatBillingService::validateMessageAccess($userId, $astrologerId, $clientSessionId, $elapsed);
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
                    \App\Services\AiChatBillingService::persistCustomerMessage(
                        (string) $resolvedSessionId,
                        $userId,
                        $astrologerId,
                        $message,
                        $idempotencyKey ? (string) $idempotencyKey : null
                    );
                } catch (\Throwable $persistEx) {
                    \Illuminate\Support\Facades\Log::warning('AI chat customer message persist failed', ['error' => $persistEx->getMessage()]);
                }
            }

            $customContext = $request->input('intake_data') ?? $request->input('intake') ?? null;
            $res = $isMaster
                ? $this->apiOpenAIService->askChatGPTMasterWithMeta($message, $user, $astrologerId, $customContext)
                : $this->apiOpenAIService->askChatGPTWithMeta($message, $astrologerId, $user, $customContext);

            if (empty($res['ok']) || trim((string) ($res['text'] ?? '')) === '') {
                $httpCode = ($res['error_code'] ?? '') === 'NO_PROVIDER_CONFIGURED' ? 503 : 502;
                return [
                    'http' => $httpCode,
                    'body' => [
                        'message' => 'AI astrology service is temporarily unavailable. Please retry.',
                        'error' => true,
                        'retryable' => true,
                        'error_code' => $res['error_code'] ?? 'PROVIDER_ERROR',
                        'status' => $httpCode,
                    ],
                ];
            }

            $postCheck = \App\Services\AiChatBillingService::checkOrTerminate($userId, $astrologerId, $elapsed);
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
            if (!empty($finalSessionId) && ($res['is_complete'] ?? true) !== false) {
                try {
                    \App\Services\AiChatBillingService::persistAiReply(
                        (string) $finalSessionId,
                        $userId,
                        $astrologerId,
                        (string) $res['text'],
                        $idempotencyKey ? (string) $idempotencyKey : null,
                        is_array($res) ? $res : []
                    );
                } catch (\Throwable $persistEx) {
                    \Illuminate\Support\Facades\Log::warning('AI chat reply persist failed', ['error' => $persistEx->getMessage()]);
                }
            }

            $payload = [
                'message' => $res['text'],
                'session_id' => $postCheck['session_id'] ?? null,
                'remaining_seconds' => $postCheck['remaining_seconds'] ?? null,
                'wallet_balance' => $postCheck['wallet_balance'] ?? null,
                'rate_per_minute' => $postCheck['rate_per_minute'] ?? null,
                'server_time' => $postCheck['server_time'] ?? now()->toIso8601String(),
                'is_complete' => $res['is_complete'] ?? true,
                'finish_reason' => $res['finish_reason'] ?? null,
                'provider' => $res['provider'] ?? null,
                'model' => $res['model'] ?? null,
                'usage' => [
                    'prompt_tokens' => $res['prompt_tokens'] ?? null,
                    'output_tokens' => $res['output_tokens'] ?? null,
                    'total_tokens' => $res['total_tokens'] ?? null,
                ],
                'status' => 200,
            ];

            if ($idempotencyKey) {
                $dedupKey = "ai_chat_msg_dedup:{$userId}:{$astrologerId}:" . sha1((string) $idempotencyKey);
                \Illuminate\Support\Facades\Cache::put($dedupKey, $payload, now()->addMinutes(2));
            }

            return ['http' => 200, 'body' => $payload];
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
}
