<?php

namespace App\Http\Controllers\API\AiAstrologer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\AiAstrologerModel\AiChatHistory;
use App\Models\UserModel\UserWallet;
use App\Services\AiChatBillingService;
use App\Models\Skill;
use App\Models\AstrologerCategory;
use Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Auth;
use DB;
use Symfony\Component\HttpFoundation\Session\Session;

class ApiAiAstrologerController extends Controller
{
    public function aiAstrologerList(){
        try {
            $userId='';
            if(authcheck()){
                $userId=authcheck()['id'];
            }
            
            // Read directly: calling our own API from here ties up a second server process and stalls when several apps open at once.
            $currency = \App\Models\AdminModel\SystemFlag::where('name', 'currencySymbol')->first();
                
                $astroAiBanners = \App\Models\AdminModel\AstroAiBanner::where('is_active', true)
                    ->orderBy('display_order', 'ASC')
                    ->get()
                    ->map(function ($b) { return $b->image_url; })
                    ->values()
                    ->toArray();

                $astroAiSkills = DB::table('systemflag')->where('name', 'astroAiSkills')->value('value');
                if (empty($astroAiSkills)) {
                    $astroAiSkills = DB::table('systemflag')->where('name', 'astroAiSubtitle')->value('value');
                }

                $screenFlags = DB::table('systemflag')
                    ->whereIn('name', [
                        'astroAiScreenTitle',
                        'astroAiScreenSubtitle',
                        'astroAiBannerTitle',
                        'astroAiBannerSubtitle',
                        'astroAiCardTitle',
                        'astroAiCardSubtitle',
                        'astroAiButtonText',
                    ])
                    ->pluck('value', 'name');

                $aiAstrologers                      = AiAstrologer::whereNull('type')
                ->orderBy('id','DESC')
                ->get()
                ->map(function($astro) use ($astroAiBanners, $astroAiSkills, $screenFlags) {
                    $isAstroAi = ($astro->id == 41 || \Illuminate\Support\Str::contains($astro->name, 'Astro AI'));

                    if ($isAstroAi && !empty($astroAiSkills)) {
                        $customSkillList = array_values(array_filter(array_map('trim', explode(',', $astroAiSkills))));
                        $astro->primary_skills_names    = $customSkillList;
                        $astro->all_skills_names        = $customSkillList;
                        $astro->skills                  = $astroAiSkills;
                        $astro->subtitle                = $astroAiSkills;
                        $astro->primarySkill            = $astroAiSkills;
                    } else {
                        $astro->primary_skills_names    = $astro->primarySkills()->pluck('name'); 
                        $astro->all_skills_names        = $astro->allSkills()->pluck('name'); 
                        $astro->skills                  = $astro->primary_skills_names->implode(', ');
                        $astro->subtitle                = $astro->primary_skills_names->implode(', ');
                        $astro->primarySkill            = $astro->primary_skills_names->implode(', ');
                    }

                    if ($isAstroAi) {
                        $astro->screen_title          = $screenFlags['astroAiScreenTitle'] ?? 'Chat with Astro AI';
                        $astro->screen_subtitle       = $screenFlags['astroAiScreenSubtitle'] ?? 'Get instant answers to all your Astrology-related questions';
                        $astro->banner_title          = $screenFlags['astroAiBannerTitle'] ?? 'Astroremedys AI Chat';
                        $astro->banner_subtitle       = $screenFlags['astroAiBannerSubtitle'] ?? 'Your 24/7 Personalized Astrology Guide';
                        $astro->card_title            = $screenFlags['astroAiCardTitle'] ?? 'Start Your Astro AI Chat';
                        $astro->card_subtitle         = $screenFlags['astroAiCardSubtitle'] ?? 'Ask about your career, love, finance, health, or any life question.';
                        $astro->button_text           = $screenFlags['astroAiButtonText'] ?? 'Chat with Astro AI';
                        $astro->astroAiScreenTitle    = $astro->screen_title;
                        $astro->astroAiScreenSubtitle = $astro->screen_subtitle;
                        $astro->astroAiBannerTitle    = $astro->banner_title;
                        $astro->astroAiBannerSubtitle = $astro->banner_subtitle;
                        $astro->astroAiCardTitle      = $astro->card_title;
                        $astro->astroAiCardSubtitle   = $astro->card_subtitle;
                        $astro->astroAiButtonText     = $astro->button_text;
                    }

                    $astro->categories_names        = $astro->astrologerCategories()->pluck('name'); 
                    if ($astro->image) {
                        $cleanImg = ltrim($astro->image, '/');
                        $astro->image = \Illuminate\Support\Str::startsWith($cleanImg, 'public/') ? asset($cleanImg) : asset('public/' . $cleanImg);
                    } else {
                        $astro->image = null;
                    }
                    $astro->banners                 = $isAstroAi ? $astroAiBanners : [];
                    $astro->is_active               = (bool) ($astro->is_active ?? true);
                    return $astro;
                });

                $isFreeChat = DB::table('systemflag')->where('name', 'FirstFreeChat')->select('value')->first(); // 1
                $isFreeAvailable=true;
                if ($isFreeChat->value == 1) {
                    if ($userId) {
                        $isChatRequest = DB::table('ai_chat_histories')->where('user_id', $userId)->first();
                        if ($isChatRequest) {
                            $isFreeAvailable = false;
                        } else {
                            $isFreeAvailable = true;
                        }
                    }
                } else {
                    $isFreeAvailable = false;
                }
                $wallet_amount = DB::table('user_wallets')->where('userId', $userId)->value('amount');
                
                return response()->json([
                    'recordList'        => $aiAstrologers,
                    'currency'          =>$currency,
                    'isFreeAvailable'   =>$isFreeAvailable,
                    'wallet_amount'     =>$wallet_amount,
                    'status' => 200,
                ], 200);
                
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('AI astrologer list failed', ['error' => $e->getMessage()]);
                return response()->json(['message' => 'Unable to load AI services. Please try again.', 'status' => 500], 500);
            }
        }
        
        public function aiChatButton(Request $request){
            $auth = resolveUserAndToken($request);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $astrologerId = (int) $request->astrologerId;
            $aiAstrologer = AiAstrologer::find($astrologerId);
            if (!$aiAstrologer) {
                return response()->json(['message' => 'AI Astrologer not found.', 'status' => 404], 404);
            }

            $userId = (int) $user->id;
            $userName = $user->name ?? 'User';
            $walletAmount = (float) (DB::table('user_wallets')->where('userId', $userId)->value('amount') ?? 0);
            $rate = AiChatBillingService::effectiveRatePerMinute($aiAstrologer, $userId);
            if ($rate <= 0 && (float) $request->charge > 0) {
                $rate = (float) $request->charge;
            }

            if ($rate > 0 && ($walletAmount + 0.00001 < $rate)) {
                return response()->json([
                    'message' => 'Insufficient balance. Please recharge your wallet.',
                    'insufficient_balance' => true,
                    'needAmount' => (int) ceil($rate),
                    'userBalance' => round($walletAmount, 2),
                    'rate_per_minute' => $rate,
                    'status' => 400,
                ], 400);
            }

            $affordableMinutes = $rate > 0 ? (int) floor(($walletAmount + 0.00001) / $rate) : 60;
            $maxAffordableSeconds = $affordableMinutes * 60;
            $requestedDuration = (int) ($request->chat_duration ?? 0);
            $grantedDuration = $requestedDuration > 0
                ? min($requestedDuration, $maxAffordableSeconds)
                : $maxAffordableSeconds;

            if ($rate > 0 && $grantedDuration < 60) {
                return response()->json([
                    'message' => 'Insufficient balance. Please recharge your wallet.',
                    'insufficient_balance' => true,
                    'needAmount' => (int) ceil($rate),
                    'userBalance' => round($walletAmount, 2),
                    'rate_per_minute' => $rate,
                    'status' => 400,
                ], 400);
            }

            $session = AiChatBillingService::startSession($userId, $astrologerId, $rate, $maxAffordableSeconds, $walletAmount);

            return response()->json([
                'message' => 'Please wait for a second!',
                'userId' => $userId,
                'astrologerId' => $astrologerId,
                'charge' => $rate,
                'rate_per_minute' => $rate,
                'chat_duration' => $grantedDuration,
                'max_affordable_seconds' => $maxAffordableSeconds,
                'affordable_minutes' => $affordableMinutes,
                'userBalance' => round($walletAmount, 2),
                'session_id' => $session['session_id'],
                'expires_at' => $session['expires_at'],
                'server_time' => $session['started_at'],
                'userName' => $userName,
                'status' => 200,
            ], 200);
        }
        
        
        public function aiChattingPage(Request $request)
        {       
            $astrologerId               = $request->query('astrologerId');
            $charge                     = $request->query('charge');
            $chatDuration               = $request->query('chat_duration')/60;
            $astrologer                 = AiAstrologer::where('id', $astrologerId)->first();

            $screenTitle = DB::table('systemflag')->where('name', 'astroAiScreenTitle')->value('value') ?? 'Chat with Astro AI';
            if ($astrologer) {
                $astrologer->screen_title = $screenTitle;
                $astrologer->astroAiScreenTitle = $screenTitle;
            }

            return response()->json([
                'astrologerId'          =>$astrologerId,
                'charge'                =>$charge,
                'chatDuration'          =>$chatDuration,
                'recordList'            =>$astrologer,
                'screen_title'          =>$screenTitle,
                'astroAiScreenTitle'    =>$screenTitle,
                'status'                => 200,
            ], 200);
        }
        
        public function storeAiChatHistory(Request $request){
            $auth = resolveUserAndToken($request);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $res = AiChatBillingService::finalizeAndDeduct(
                (int) $user->id,
                (int) $request->astrologer_id,
                (int) ($request->actualDuration ?? $request->chat_duration ?? 0),
                $request->input('session_id'),
                $request->filled('chatDuration') ? (int) $request->chatDuration : null
            );

            if (!empty($res['not_found'])) {
                return response()->json(['message' => 'AI Astrologer not found.', 'status' => 404], 404);
            }
            if (!empty($res['wallet_missing'])) {
                return response()->json(['message' => 'Wallet not found.', 'status' => 404], 404);
            }

            return response()->json([
                'message' => 'Chat ended successfully.',
                'data' => $res['history'],
                'deduction' => $res['deduction'],
                'walletAmount' => $res['walletAmount'],
                'session_id' => $res['session_id'] ?? null,
                'session_status' => $res['session_status'] ?? 'ended',
                'termination_reason' => $res['termination_reason'] ?? 'customer_ended',
                'billable_seconds' => $res['billable_seconds'] ?? 0,
                'server_time' => $res['server_time'] ?? now()->toIso8601String(),
                'status' => 200,
            ], 200);
        }

        public function myAiAstrologers(Request $request)
        {
            $auth = resolveUserAndToken($request);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $items = AiChatBillingService::getMyAiAstrologersForCustomer((int) $user->id);

            return response()->json([
                'status' => 200,
                'total_count' => count($items),
                'data' => $items,
            ], 200);
        }

        public function aiChatSessions(Request $request)
        {
            $auth = resolveUserAndToken($request);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $userId = (int) $user->id;
            $astrologerId = (int) ($request->input('ai_astrologer_id') ?? $request->input('astrologerId') ?? 0);
            $perPage = max(1, min(100, (int) ($request->input('per_page') ?? 20)));

            if (!\Illuminate\Support\Facades\Schema::hasTable('ai_chat_sessions')) {
                $histQuery = AiChatHistory::with('astrologer')
                    ->where('user_id', $userId)
                    ->orderByDesc('id');
                if ($astrologerId > 0) {
                    $histQuery->where('ai_astrologer_id', $astrologerId);
                }
                $paginated = $histQuery->paginate($perPage);
                $sessions = $paginated->getCollection()->map(function ($h) {
                    $astro = $h->astrologer;
                    $ts = $h->created_at ? \Carbon\Carbon::parse($h->created_at)->toIso8601String() : null;
                    return [
                        'session_id' => $h->session_id ?? ('history_' . $h->id),
                        'ai_astrologer_id' => (int) $h->ai_astrologer_id,
                        'astrologer_name' => $astro ? $astro->name : 'Astro AI',
                        'profile_image' => AiChatBillingService::formatAiAstrologerImage($astro ? $astro->image : null),
                        'started_at' => $ts,
                        'ended_at' => $ts,
                        'expires_at' => $ts,
                        'status' => $h->session_status ?? 'ended',
                        'is_read_only' => true,
                        'termination_reason' => $h->termination_reason ?? 'customer_ended',
                        'billable_seconds' => (int) ($h->chat_duration ?? 0),
                        'rate_per_minute' => (float) ($h->chat_rate ?? 0),
                        'deduction' => (float) ($h->getRawOriginal('deduction') ?? 0),
                        'message_count' => 0,
                    ];
                })->values();

                return response()->json([
                    'status' => 200,
                    'data' => $sessions,
                    'pagination' => [
                        'current_page' => $paginated->currentPage(),
                        'per_page' => $paginated->perPage(),
                        'total' => $paginated->total(),
                        'last_page' => $paginated->lastPage(),
                        'has_more' => $paginated->hasMorePages(),
                    ],
                ], 200);
            }

            $sessionRows = \App\Models\AiAstrologerModel\AiChatSession::with('astrologer')
                ->where('user_id', $userId)
                ->when($astrologerId > 0, fn ($q) => $q->where('ai_astrologer_id', $astrologerId))
                ->orderByDesc('id')
                ->get();

            $sessionIds = $sessionRows->pluck('session_id')->all();
            $linkedHistoryIds = $sessionRows->pluck('history_id')->filter()->map(fn ($v) => (int) $v)->all();
            $messageCounts = empty($sessionIds)
                ? collect()
                : \App\Models\AiAstrologerModel\AiChatMessage::whereIn('session_id', $sessionIds)
                    ->selectRaw('session_id, COUNT(*) as cnt')
                    ->groupBy('session_id')
                    ->pluck('cnt', 'session_id');

            $merged = $sessionRows->map(function ($s) use ($messageCounts) {
                $astro = $s->astrologer;
                return [
                    'session_id' => $s->session_id,
                    'ai_astrologer_id' => (int) $s->ai_astrologer_id,
                    'astrologer_name' => $astro ? $astro->name : 'Astro AI',
                    'profile_image' => AiChatBillingService::formatAiAstrologerImage($astro ? $astro->image : null),
                    'started_at' => $s->started_at ? $s->started_at->toIso8601String() : null,
                    'ended_at' => $s->ended_at ? $s->ended_at->toIso8601String() : null,
                    'expires_at' => $s->expires_at ? $s->expires_at->toIso8601String() : null,
                    'status' => $s->status,
                    'is_read_only' => (bool) $s->is_read_only || $s->status !== 'active',
                    'termination_reason' => $s->termination_reason,
                    'billable_seconds' => (int) $s->billable_seconds,
                    'rate_per_minute' => (float) $s->rate_per_minute,
                    'deduction' => (float) $s->deduction,
                    'message_count' => (int) ($messageCounts[$s->session_id] ?? 0),
                ];
            });

            $legacyHistories = AiChatHistory::with('astrologer')
                ->where('user_id', $userId)
                ->when($astrologerId > 0, fn ($q) => $q->where('ai_astrologer_id', $astrologerId))
                ->when(!empty($linkedHistoryIds), fn ($q) => $q->whereNotIn('id', $linkedHistoryIds))
                ->orderByDesc('id')
                ->get();

            foreach ($legacyHistories as $h) {
                $astro = $h->astrologer;
                $ts = $h->created_at ? \Carbon\Carbon::parse($h->created_at)->toIso8601String() : null;
                $merged->push([
                    'session_id' => $h->session_id ?? ('history_' . $h->id),
                    'ai_astrologer_id' => (int) $h->ai_astrologer_id,
                    'astrologer_name' => $astro ? $astro->name : 'Astro AI',
                    'profile_image' => AiChatBillingService::formatAiAstrologerImage($astro ? $astro->image : null),
                    'started_at' => $ts,
                    'ended_at' => $ts,
                    'expires_at' => $ts,
                    'status' => $h->session_status ?? 'ended',
                    'is_read_only' => true,
                    'termination_reason' => $h->termination_reason ?? 'customer_ended',
                    'billable_seconds' => (int) ($h->chat_duration ?? 0),
                    'rate_per_minute' => (float) ($h->chat_rate ?? 0),
                    'deduction' => (float) ($h->getRawOriginal('deduction') ?? 0),
                    'message_count' => 0,
                ]);
            }

            $page = max(1, (int) ($request->input('page') ?? 1));
            $total = $merged->count();
            $lastPage = max(1, (int) ceil($total / $perPage));
            $sessions = $merged->forPage($page, $perPage)->values();

            return response()->json([
                'status' => 200,
                'data' => $sessions,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => $lastPage,
                    'has_more' => $page < $lastPage,
                ],
            ], 200);
        }

        public function aiChatSessionMessages(Request $request, string $sessionId)
        {
            $auth = resolveUserAndToken($request);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            if (!\Illuminate\Support\Facades\Schema::hasTable('ai_chat_sessions')
                || !\Illuminate\Support\Facades\Schema::hasTable('ai_chat_messages')) {
                return response()->json([
                    'message' => 'AI chat session history storage is not initialized yet.',
                    'status' => 404,
                ], 404);
            }

            $session = \App\Models\AiAstrologerModel\AiChatSession::with('astrologer')
                ->where('session_id', $sessionId)
                ->first();

            if (!$session && \Illuminate\Support\Str::startsWith($sessionId, 'history_')) {
                $histId = (int) substr($sessionId, 8);
                $legacy = AiChatHistory::with('astrologer')->find($histId);
                if (!$legacy) {
                    return response()->json(['message' => 'AI chat session not found.', 'status' => 404], 404);
                }
                if ((int) $legacy->user_id !== (int) $user->id) {
                    return response()->json(['message' => 'You do not have access to this AI chat session.', 'status' => 403], 403);
                }
                $astro = $legacy->astrologer;
                $ts = $legacy->created_at ? \Carbon\Carbon::parse($legacy->created_at)->toIso8601String() : null;
                return response()->json([
                    'status' => 200,
                    'session' => [
                        'session_id' => $sessionId,
                        'ai_astrologer_id' => (int) $legacy->ai_astrologer_id,
                        'status' => $legacy->session_status ?? 'ended',
                        'is_read_only' => true,
                        'termination_reason' => $legacy->termination_reason ?? 'customer_ended',
                        'billable_seconds' => (int) ($legacy->chat_duration ?? 0),
                        'rate_per_minute' => (float) ($legacy->chat_rate ?? 0),
                        'deduction' => (float) ($legacy->getRawOriginal('deduction') ?? 0),
                        'started_at' => $ts,
                        'ended_at' => $ts,
                        'expires_at' => $ts,
                    ],
                    'astrologer' => [
                        'id' => (int) $legacy->ai_astrologer_id,
                        'name' => $astro ? $astro->name : 'Astro AI',
                        'profile_image' => AiChatBillingService::formatAiAstrologerImage($astro ? $astro->image : null),
                    ],
                    'messages' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'per_page' => 50,
                        'total' => 0,
                        'last_page' => 1,
                        'has_more' => false,
                    ],
                ], 200);
            }

            if (!$session) {
                return response()->json([
                    'message' => 'AI chat session not found.',
                    'status' => 404,
                ], 404);
            }

            if ((int) $session->user_id !== (int) $user->id) {
                return response()->json([
                    'message' => 'You do not have access to this AI chat session.',
                    'status' => 403,
                ], 403);
            }

            $perPage = max(1, min(100, (int) ($request->input('per_page') ?? 50)));
            $paginated = \App\Models\AiAstrologerModel\AiChatMessage::where('session_id', $sessionId)
                ->where('user_id', (int) $user->id)
                ->orderBy('sequence_no', 'asc')
                ->orderBy('id', 'asc')
                ->paginate($perPage);

            $messages = $paginated->getCollection()->map(function ($m) {
                return [
                    'id' => (int) $m->id,
                    'sender_type' => $m->sender_type,
                    'message' => $m->message,
                    'sequence_no' => (int) $m->sequence_no,
                    'status' => $m->status,
                    'provider' => $m->provider,
                    'model' => $m->model,
                    'created_at' => $m->created_at ? $m->created_at->toIso8601String() : null,
                ];
            })->values();

            $astro = $session->astrologer;

            return response()->json([
                'status' => 200,
                'session' => [
                    'session_id' => $session->session_id,
                    'ai_astrologer_id' => (int) $session->ai_astrologer_id,
                    'status' => $session->status,
                    'is_read_only' => (bool) $session->is_read_only || $session->status !== 'active',
                    'termination_reason' => $session->termination_reason,
                    'billable_seconds' => (int) $session->billable_seconds,
                    'rate_per_minute' => (float) $session->rate_per_minute,
                    'deduction' => (float) $session->deduction,
                    'started_at' => $session->started_at ? $session->started_at->toIso8601String() : null,
                    'ended_at' => $session->ended_at ? $session->ended_at->toIso8601String() : null,
                    'expires_at' => $session->expires_at ? $session->expires_at->toIso8601String() : null,
                ],
                'astrologer' => [
                    'id' => (int) $session->ai_astrologer_id,
                    'name' => $astro ? $astro->name : 'Astro AI',
                    'profile_image' => AiChatBillingService::formatAiAstrologerImage($astro ? $astro->image : null),
                ],
                'messages' => $messages,
                'pagination' => [
                    'current_page' => $paginated->currentPage(),
                    'per_page' => $paginated->perPage(),
                    'total' => $paginated->total(),
                    'last_page' => $paginated->lastPage(),
                    'has_more' => $paginated->hasMorePages(),
                ],
            ], 200);
        }

        public function aiChatBillingState(Request $request)
        {
            $auth = resolveUserAndToken($request);
            $user = $auth['user'] ?? Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $astrologerId = (int) ($request->input('astrologerId') ?? $request->input('astrologer_id') ?? 0);
            $elapsed = $request->filled('elapsed_seconds') ? (int) $request->input('elapsed_seconds') : null;
            $state = AiChatBillingService::checkOrTerminate((int) $user->id, $astrologerId, $elapsed);

            return response()->json(array_merge(['status' => $state['ok'] ? 200 : 400], $state), $state['ok'] ? 200 : 400);
        }

        public function getAstroAiConfig()
        {
            try {
                $astro = AiAstrologer::find(41);
                if (!$astro) {
                    $astro = AiAstrologer::where('name', 'like', '%Astro AI%')
                        ->orWhere('slug', 'like', '%astro%')
                        ->first();
                }

                $bannerModels = \App\Models\AdminModel\AstroAiBanner::where('is_active', true)
                    ->orderBy('display_order', 'ASC')
                    ->get();

                $bannerUrls = $bannerModels->map(function ($b) {
                    return $b->image_url;
                })->values()->toArray();

                $formatImg = function ($path) {
                    if (empty($path)) return null;
                    if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://'])) return $path;
                    $clean = ltrim($path, '/');
                    return \Illuminate\Support\Str::startsWith($clean, 'public/') ? asset($clean) : asset('public/' . $clean);
                };

                $profileUrl = $astro && $astro->image ? $formatImg($astro->image) : null;
                $isActive = $astro ? (bool) ($astro->is_active ?? true) : true;
                $chatCharge = $astro ? (string) $astro->chat_charge : '10';
                $systemInstruction = $astro ? $astro->system_intruction : '';
                $name = $astro ? $astro->name : 'Astro AI';
                $id = $astro ? $astro->id : 41;

                $screenFlags = DB::table('systemflag')
                    ->whereIn('name', [
                        'astroAiScreenTitle',
                        'astroAiScreenSubtitle',
                        'astroAiBannerTitle',
                        'astroAiBannerSubtitle',
                        'astroAiCardTitle',
                        'astroAiCardSubtitle',
                        'astroAiButtonText',
                    ])
                    ->pluck('value', 'name');

                $screenTitle = $screenFlags['astroAiScreenTitle'] ?? 'Chat with Astro AI';
                $screenSubtitle = $screenFlags['astroAiScreenSubtitle'] ?? 'Get instant answers to all your Astrology-related questions';
                $bannerTitle = $screenFlags['astroAiBannerTitle'] ?? 'Astroremedys AI Chat';
                $bannerSubtitle = $screenFlags['astroAiBannerSubtitle'] ?? 'Your 24/7 Personalized Astrology Guide';
                $cardTitle = $screenFlags['astroAiCardTitle'] ?? 'Start Your Astro AI Chat';
                $cardSubtitle = $screenFlags['astroAiCardSubtitle'] ?? 'Ask about your career, love, finance, health, or any life question.';
                $buttonText = $screenFlags['astroAiButtonText'] ?? 'Chat with Astro AI';

                $skillsText = DB::table('systemflag')->where('name', 'astroAiSkills')->value('value');
                if (empty($skillsText)) {
                    $skillsText = DB::table('systemflag')->where('name', 'astroAiSubtitle')->value('value');
                }
                if (empty($skillsText) && $astro) {
                    $skillsText = $astro->primarySkills()->pluck('name')->implode(', ');
                }
                $skillList = !empty($skillsText) ? array_values(array_filter(array_map('trim', explode(',', $skillsText)))) : [];

                $data = [
                    'id'                 => $id,
                    'name'               => $name,
                    'chat_charge'        => $chatCharge,
                    'price'              => $chatCharge,
                    'image'              => $profileUrl,
                    'profile_image'      => $profileUrl,
                    'banners'            => $bannerUrls,
                    'banner_details'     => $bannerModels,
                    'system_intruction'  => $systemInstruction,
                    'system_instruction' => $systemInstruction,
                    'about'              => $astro ? $astro->about : '',
                    'skills'             => $skillsText,
                    'subtitle'           => $skillsText,
                    'primary_skills_names' => $skillList,
                    'is_active'          => $isActive,
                    // Screen text configuration
                    'screen_title'       => $screenTitle,
                    'screen_subtitle'    => $screenSubtitle,
                    'banner_title'       => $bannerTitle,
                    'banner_subtitle'    => $bannerSubtitle,
                    'card_title'         => $cardTitle,
                    'card_subtitle'      => $cardSubtitle,
                    'button_text'        => $buttonText,
                    // camelCase aliases for mobile app convenience
                    'astroAiScreenTitle'    => $screenTitle,
                    'astroAiScreenSubtitle' => $screenSubtitle,
                    'astroAiBannerTitle'    => $bannerTitle,
                    'astroAiBannerSubtitle' => $bannerSubtitle,
                    'astroAiCardTitle'      => $cardTitle,
                    'astroAiCardSubtitle'   => $cardSubtitle,
                    'astroAiButtonText'     => $buttonText,
                    'astroAiSkills'         => $skillsText,
                    'astroAiSubtitle'       => $skillsText,
                ];

                return response()->json([
                    'status'                => 200,
                    'data'                  => $data,
                    'id'                    => $id,
                    'name'                  => $name,
                    'chat_charge'           => $chatCharge,
                    'image'                 => $profileUrl,
                    'banners'               => $bannerUrls,
                    'system_intruction'     => $systemInstruction,
                    'is_active'             => $isActive,
                    'skills'                => $skillsText,
                    'subtitle'              => $skillsText,
                    'primary_skills_names'  => $skillList,
                    'screen_title'          => $screenTitle,
                    'screen_subtitle'       => $screenSubtitle,
                    'banner_title'          => $bannerTitle,
                    'banner_subtitle'       => $bannerSubtitle,
                    'card_title'            => $cardTitle,
                    'card_subtitle'         => $cardSubtitle,
                    'button_text'           => $buttonText,
                    'astroAiScreenTitle'    => $screenTitle,
                    'astroAiScreenSubtitle' => $screenSubtitle,
                    'astroAiBannerTitle'    => $bannerTitle,
                    'astroAiBannerSubtitle' => $bannerSubtitle,
                    'astroAiCardTitle'      => $cardTitle,
                    'astroAiCardSubtitle'   => $cardSubtitle,
                    'astroAiButtonText'     => $buttonText,
                    'astroAiSkills'         => $skillsText,
                    'astroAiSubtitle'       => $skillsText,
                ], 200);
            } catch (\Throwable $e) {
                return response()->json([
                    'status'  => 500,
                    'message' => 'Failed to fetch Astro AI config: ' . $e->getMessage()
                ], 500);
            }
        }
    }
    