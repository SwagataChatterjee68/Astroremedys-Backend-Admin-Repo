<?php

namespace Tests\Feature;

use App\Http\Controllers\API\AiAstrologer\ApiAiAstrologerController;
use App\Http\Controllers\API\AiAstrologer\ApiMasterAiChatBotController;
use App\Http\Controllers\API\User\CustomerHomeController;
use App\Models\AiAstrologerModel\AiChatMessage;
use App\Models\AiAstrologerModel\AiChatSession;
use App\Models\UserModel\User;
use App\Services\AiChatBillingService;
use App\Services\AiChatService;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiChatHistoryPersistenceTest extends TestCase
{
    private User $customer;
    private User $customer2;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'queue.default' => 'sync',
            'ai.primary_provider' => 'gemini',
            'ai.gemini.models' => ['gemini-2.5-flash'],
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Cache::flush();

        $this->createSchema();

        $this->customer = User::create([
            'name' => 'Customer One',
            'contactNo' => '9800000011',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->customer2 = User::create([
            'name' => 'Customer Two',
            'contactNo' => '9800000022',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->customer->id, 'amount' => 100.00],
            ['userId' => $this->customer2->id, 'amount' => 100.00],
        ]);
        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '80'],
        ]);
        DB::table('aiastrologers')->insert([
            'id' => 41,
            'name' => 'Astro AI',
            'image' => 'uploads/astro_ai.png',
            'chat_charge' => 10.00,
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->default('+91');
            $t->string('appLanguage')->default('en');
            $t->string('password')->nullable();
            $t->timestamps();
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->unsignedBigInteger('modifiedBy')->nullable();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('value')->nullable();
        });
        Schema::create('aiastrologers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('image')->nullable();
            $t->decimal('chat_charge', 10, 2)->default(0);
            $t->text('system_intruction')->nullable();
            $t->string('type')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_chat_histories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('ai_astrologer_id');
            $t->string('session_id', 100)->nullable();
            $t->integer('chat_min')->nullable();
            $t->decimal('chat_rate', 10, 2)->default(0);
            $t->decimal('deduction', 10, 2)->default(0);
            $t->string('session_status', 32)->nullable();
            $t->string('termination_reason', 64)->nullable();
            $t->integer('chat_duration')->default(0);
            $t->tinyInteger('is_free')->default(0);
            $t->string('inr_usd_conversion_rate')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_chat_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('session_id', 100)->unique();
            $t->string('session_version', 64);
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('ai_astrologer_id');
            $t->decimal('rate_per_minute', 10, 2)->default(0);
            $t->decimal('initial_wallet', 10, 2)->default(0);
            $t->unsignedInteger('max_seconds')->default(0);
            $t->timestamp('started_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('ended_at')->nullable();
            $t->string('status', 32)->default('active');
            $t->string('termination_reason', 64)->nullable();
            $t->unsignedInteger('billable_seconds')->default(0);
            $t->decimal('deduction', 10, 2)->default(0);
            $t->unsignedBigInteger('history_id')->nullable();
            $t->boolean('is_read_only')->default(false);
            $t->timestamps();
        });
        Schema::create('ai_chat_messages', function (Blueprint $t) {
            $t->id();
            $t->string('session_id', 100);
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('ai_astrologer_id');
            $t->string('sender_type', 16);
            $t->longText('message');
            $t->unsignedInteger('sequence_no')->default(1);
            $t->string('status', 32)->default('sent');
            $t->string('idempotency_key', 128)->nullable();
            $t->string('provider', 64)->nullable();
            $t->string('model', 128)->nullable();
            $t->unsignedInteger('prompt_tokens')->nullable();
            $t->unsignedInteger('output_tokens')->nullable();
            $t->unsignedInteger('total_tokens')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'ai_astrologer_id', 'session_id', 'sender_type', 'idempotency_key'], 'ai_chat_msg_idem_uq');
        });
        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('orderType')->nullable();
            $t->decimal('totalPayable', 10, 2)->default(0);
            $t->string('orderStatus')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->unsignedBigInteger('callId')->nullable();
            $t->unsignedBigInteger('chatId')->nullable();
            $t->unsignedBigInteger('aiAstrologerId')->nullable();
            $t->integer('totalMin')->default(0);
            $t->string('inr_usd_conversion_rate')->nullable();
            $t->timestamps();
        });
        Schema::create('wallettransaction', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->boolean('isCredit')->default(false);
            $t->string('transactionType')->nullable();
            $t->unsignedBigInteger('orderId')->nullable();
            $t->unsignedBigInteger('aiAstrologerId')->nullable();
            $t->string('inr_usd_conversion_rate')->nullable();
            $t->timestamps();
        });
        Schema::create('intakeform', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('birthPlace')->nullable();
            $t->timestamps();
        });
        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('bannerTypeId')->default(1);
            $t->string('bannerImage')->nullable();
            $t->string('isActive')->default('1');
            $t->date('fromDate')->nullable();
            $t->date('ToDate')->nullable();
        });
        Schema::create('banner_types', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('blogs', function (Blueprint $t) {
            $t->id();
            $t->string('isActive')->default('1');
            $t->string('blogImage')->nullable();
        });
        Schema::create('product_categories', function (Blueprint $t) {
            $t->id();
            $t->string('isActive')->default('1');
            $t->string('categoryImage')->nullable();
        });
        Schema::create('astrotalk_in_news', function (Blueprint $t) {
            $t->id();
            $t->string('isActive')->default('1');
            $t->string('newsDate')->nullable();
            $t->string('newsImage')->nullable();
        });
        Schema::create('astrology_videos', function (Blueprint $t) {
            $t->id();
            $t->string('isActive')->default('1');
            $t->string('coverImage')->nullable();
        });
        Schema::create('app_home_sections', function (Blueprint $t) {
            $t->id();
            $t->tinyInteger('is_active')->default(1);
            $t->integer('displayOrder')->default(1);
        });
        Schema::create('chatrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->string('chatStatus')->nullable();
            $t->timestamps();
        });
        Schema::create('callrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->string('callStatus')->nullable();
            $t->string('call_type')->nullable();
            $t->timestamp('call_ended_at')->nullable();
            $t->timestamps();
        });
        Schema::create('consultation_bookings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('astrologer_id');
            $t->string('status')->nullable();
            $t->timestamp('session_end_time')->nullable();
            $t->timestamps();
        });
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('displayName')->nullable();
            $t->string('profileImage')->nullable();
            $t->tinyInteger('isDelete')->default(0);
            $t->decimal('charge', 10, 2)->default(0);
            $t->decimal('videoCallRate', 10, 2)->default(0);
            $t->decimal('reportRate', 10, 2)->default(0);
            $t->string('chatStatus')->nullable();
            $t->string('callStatus')->nullable();
            $t->tinyInteger('isActive')->default(1);
        });
    }

    private function mockAiProvider(array $responses): void
    {
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $client = new Client(['handler' => $stack]);

        $service = new AiChatService($client);
        $service->setKeys('test-gem-key', '', '');
        $this->app->instance(AiChatService::class, $service);
    }

    public function test_messages_persist_in_order_dedup_skip_failed_ai_and_survive_cache_flush(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:00:00'));

        $this->mockAiProvider([
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'Mars is strong in your chart.']]]]],
                'usageMetadata' => ['promptTokenCount' => 12, 'candidatesTokenCount' => 8, 'totalTokenCount' => 20],
            ])),
            new ConnectException('Timeout', new GuzzleRequest('POST', 'https://generativelanguage.googleapis.com')),
        ]);

        $btnCtrl = app(ApiAiAstrologerController::class);
        $masterCtrl = app(ApiMasterAiChatBotController::class);

        $this->actingAs($this->customer, 'api');
        $start = $btnCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', ['astrologerId' => 41]))->getData(true);
        $sessionId = $start['session_id'];

        // 1. Valid turn with idempotency_key
        $r1 = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'How is my Mars?',
            'session_id' => $sessionId,
            'idempotency_key' => 'turn-1',
        ]));
        $this->assertSame(200, $r1->getStatusCode());

        // Retry with same idempotency_key -> no duplicate DB rows
        $r1Dup = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'How is my Mars?',
            'session_id' => $sessionId,
            'idempotency_key' => 'turn-1',
        ]));
        $this->assertSame(200, $r1Dup->getStatusCode());

        // 2. Failed AI provider call -> customer message saved, failed AI reply NOT saved as completed
        $r2 = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Second question?',
            'session_id' => $sessionId,
            'idempotency_key' => 'turn-2',
        ]));
        $this->assertSame(502, $r2->getStatusCode());

        $msgs = AiChatMessage::where('session_id', $sessionId)->orderBy('sequence_no')->get();
        $this->assertCount(3, $msgs);
        $this->assertSame('customer', $msgs[0]->sender_type);
        $this->assertSame(1, $msgs[0]->sequence_no);
        $this->assertSame('ai', $msgs[1]->sender_type);
        $this->assertSame('completed', $msgs[1]->status);
        $this->assertSame(2, $msgs[1]->sequence_no);
        $this->assertSame('customer', $msgs[2]->sender_type);
        $this->assertSame(3, $msgs[2]->sequence_no);

        // Advance 70s and end session -> deduction 20 (2 started mins * Rs 10)
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:01:10'));
        $end = $btnCtrl->storeAiChatHistory(Request::create('/api/store-ai-chat-history', 'POST', [
            'astrologer_id' => 41,
            'session_id' => $sessionId,
            'actualDuration' => 10, // client underreports, server enforces 70s
        ]))->getData(true);
        $this->assertSame(200, $end['status']);
        $this->assertEquals(20.0, $end['deduction']);
        $this->assertEquals(80.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // Wipe Cache/Redis completely
        Cache::flush();

        // History API still loads session, billing, and messages without cache
        $msgRes = $btnCtrl->aiChatSessionMessages(Request::create("/api/ai-chat/sessions/{$sessionId}/messages", 'GET'), $sessionId);
        $this->assertSame(200, $msgRes->getStatusCode());
        $msgData = $msgRes->getData(true);
        $this->assertTrue($msgData['session']['is_read_only']);
        $this->assertSame('ended', $msgData['session']['status']);
        $this->assertEquals(20.0, $msgData['session']['deduction']);
        $this->assertCount(3, $msgData['messages']);

        // Re-finalizing after Cache::flush() does NOT double-deduct wallet
        $endAgain = $btnCtrl->storeAiChatHistory(Request::create('/api/store-ai-chat-history', 'POST', [
            'astrologer_id' => 41,
            'session_id' => $sessionId,
            'actualDuration' => 70,
        ]))->getData(true);
        $this->assertEquals(80.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
        $this->assertSame(1, DB::table('wallettransaction')->where('userId', $this->customer->id)->count());

        // Expired/read-only session blocks new messages
        $blocked = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Should fail',
            'session_id' => $sessionId,
        ]));
        $this->assertSame(400, $blocked->getStatusCode());

        Carbon::setTestNow();
    }

    public function test_my_astrologers_dedup_multiple_sessions_home_isolation_and_ownership(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 11:00:00'));

        $this->mockAiProvider([
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'Session 1 reply']]]]],
            ])),
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'Session 2 reply']]]]],
            ])),
        ]);

        $btnCtrl = app(ApiAiAstrologerController::class);
        $masterCtrl = app(ApiMasterAiChatBotController::class);
        $homeCtrl = app(CustomerHomeController::class);

        $this->actingAs($this->customer, 'api');

        // Session 1
        $s1 = $btnCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', ['astrologerId' => 41]))->getData(true);
        $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Hi S1',
            'session_id' => $s1['session_id'],
        ]));
        Carbon::setTestNow(Carbon::parse('2026-12-05 11:00:30'));
        $btnCtrl->storeAiChatHistory(Request::create('/api/store-ai-chat-history', 'POST', [
            'astrologer_id' => 41,
            'session_id' => $s1['session_id'],
        ]));

        // Session 2 with same AI astrologer
        Carbon::setTestNow(Carbon::parse('2026-12-05 11:05:00'));
        $s2 = $btnCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', ['astrologerId' => 41]))->getData(true);
        $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Hi S2',
            'session_id' => $s2['session_id'],
        ]));
        // Expire Session 2 by advancing time beyond remaining wallet (90 / 10 = 9 mins = 540s)
        Carbon::setTestNow(Carbon::parse('2026-12-05 11:15:00'));
        AiChatBillingService::sweepExpiredSessions();

        // My AI Astrologers lists Astro AI only ONCE with total_sessions = 2
        $myAiRes = $btnCtrl->myAiAstrologers(Request::create('/api/my-ai-astrologers', 'GET'));
        $this->assertSame(200, $myAiRes->getStatusCode());
        $myAi = $myAiRes->getData(true);
        $this->assertSame(1, $myAi['total_count']);
        $this->assertSame(41, $myAi['data'][0]['ai_astrologer_id']);
        $this->assertSame('Astro AI', $myAi['data'][0]['name']);
        $this->assertSame(2, $myAi['data'][0]['total_sessions']);

        // CustomerHome includes myAiAstrologers separately without mixing into normal myAstrologers
        $home = $homeCtrl->getCustomerHome(Request::create('/api/getCustomerHome', 'POST'))->getData(true);
        $this->assertSame(200, $home['status'], $home['message'] ?? '');
        $this->assertEmpty($home['myAstrologers']);
        $this->assertCount(1, $home['myAiAstrologers']);

        // Sessions list shows both sessions separately
        $sessRes = $btnCtrl->aiChatSessions(Request::create('/api/ai-chat/sessions', 'GET', ['ai_astrologer_id' => 41]))->getData(true);
        $this->assertCount(2, $sessRes['data']);
        $this->assertSame($s2['session_id'], $sessRes['data'][0]['session_id']);
        $this->assertSame('expired', $sessRes['data'][0]['status']);
        $this->assertTrue($sessRes['data'][0]['is_read_only']);
        $this->assertSame($s1['session_id'], $sessRes['data'][1]['session_id']);

        // Customer 2 cannot read Customer 1's session messages (403)
        $this->actingAs($this->customer2, 'api');
        $unauth = $btnCtrl->aiChatSessionMessages(Request::create("/api/ai-chat/sessions/{$s1['session_id']}/messages", 'GET'), $s1['session_id']);
        $this->assertSame(403, $unauth->getStatusCode());

        // Customer 2's sessions list is empty
        $c2Sess = $btnCtrl->aiChatSessions(Request::create('/api/ai-chat/sessions', 'GET'))->getData(true);
        $this->assertCount(0, $c2Sess['data']);

        Carbon::setTestNow();
    }
}
