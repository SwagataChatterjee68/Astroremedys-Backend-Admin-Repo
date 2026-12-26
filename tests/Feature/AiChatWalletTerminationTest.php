<?php

namespace Tests\Feature;

use App\Console\Commands\ProcessAiChatBilling;
use App\Http\Controllers\API\AiAstrologer\ApiAiAstrologerController;
use App\Http\Controllers\API\AiAstrologer\ApiMasterAiChatBotController;
use App\Http\Controllers\ApiChatGPTController;
use App\Jobs\ExpireAiChatSessionJob;
use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\UserModel\User;
use App\Services\AiChatBillingService;
use App\Services\AiChatService;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiChatWalletTerminationTest extends TestCase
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
            'name' => 'Customer 1',
            'contactNo' => '9800000001',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->customer2 = User::create([
            'name' => 'Customer 2',
            'contactNo' => '9800000002',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->customer->id, 'amount' => 10.00],
            ['userId' => $this->customer2->id, 'amount' => 100.00],
        ]);
        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '80'],
        ]);
        DB::table('aiastrologers')->insert([
            'id' => 41,
            'name' => 'Astro AI',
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
            $t->string('password')->nullable();
            $t->timestamps();
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        Schema::create('aiastrologers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->decimal('chat_charge', 10, 2)->default(10);
            $t->text('system_intruction')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_chat_histories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('ai_astrologer_id');
            $t->integer('chat_min')->nullable();
            $t->decimal('chat_rate', 10, 2)->default(0);
            $t->decimal('deduction', 10, 2)->nullable();
            $t->integer('chat_duration')->default(0);
            $t->boolean('is_free')->default(false);
            $t->string('inr_usd_conversion_rate')->nullable();
            $t->timestamps();
        });
        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('orderType')->nullable();
            $t->decimal('totalPayable', 10, 2)->default(0);
            $t->string('orderStatus')->nullable();
            $t->unsignedBigInteger('aiAstrologerId')->nullable();
            $t->integer('totalMin')->nullable();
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
            $t->timestamps();
        });
        Schema::create('kundalis', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->timestamps();
        });
    }

    private function mockAiProvider(array $responses, array &$history = []): void
    {
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $svc = new AiChatService(new Client(['handler' => $stack]));
        $svc->setKeys('test-gem-key', '', '');
        $this->app->instance(AiChatService::class, $svc);
    }

    public function test_ai_chat_charge_reaches_the_balance_shown_in_the_app(): void
    {
        (require base_path('database/migrations/2026_12_05_214000_create_cashback_wallet_tables.php'))->up();
        $id = $this->customer->id;
        DB::table('user_wallets')->where('userId', $id)
            ->update(['amount' => 69, 'customer_funded_balance' => 64, 'cashback_balance' => 5]);

        $start = Carbon::create(2026, 12, 26, 11, 52, 0);
        Carbon::setTestNow($start);
        $session = AiChatBillingService::startSession($id, 41, 10, 360, 69);
        Carbon::setTestNow($start->copy()->addSeconds(196));

        $end = AiChatBillingService::finalizeAndDeduct($id, 41, 196, $session['session_id']);
        $this->assertEquals([40, 29], [$end['deduction'], $end['walletAmount']]);

        $shown = \App\Services\WalletBalanceService::getBalances($id);
        $this->assertSame([29.0, 29.0, 0.0], [$shown['wallet_balance'], $shown['customer_funded_balance'], $shown['cashback_balance']]);
        $this->assertEquals(40, DB::table('wallet_ledger')->where('user_id', $id)->where('service_type', 'ai_chat')->sum('amount'));

        // Ending the same chat again charges nothing
        AiChatBillingService::finalizeAndDeduct($id, 41, 196, $session['session_id']);
        $this->assertEquals(29, DB::table('user_wallets')->where('userId', $id)->value('amount'));
        Carbon::setTestNow();
    }

    public function test_wallet_affordability_matrix_at_rate_10_per_minute(): void
    {
        $btnCtrl = app(ApiAiAstrologerController::class);
        $this->actingAs($this->customer, 'api');

        $cases = [
            ['wallet' => 10.0, 'ok' => true, 'seconds' => 60],
            ['wallet' => 20.0, 'ok' => true, 'seconds' => 120],
            ['wallet' => 30.0, 'ok' => true, 'seconds' => 180],
            ['wallet' => 50.0, 'ok' => true, 'seconds' => 300],
            ['wallet' => 100.0, 'ok' => true, 'seconds' => 600],
            ['wallet' => 15.0, 'ok' => true, 'seconds' => 60],
            ['wallet' => 5.0, 'ok' => false, 'seconds' => 0],
            ['wallet' => 0.0, 'ok' => false, 'seconds' => 0],
        ];

        foreach ($cases as $c) {
            Cache::flush();
            DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => $c['wallet']]);
            $res = $btnCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', ['astrologerId' => 41]));
            if ($c['ok']) {
                $this->assertSame(200, $res->getStatusCode(), "Wallet {$c['wallet']} should start");
                $this->assertSame($c['seconds'], $res->getData(true)['max_affordable_seconds']);
                $this->assertNotEmpty($res->getData(true)['session_id']);
            } else {
                $this->assertSame(400, $res->getStatusCode(), "Wallet {$c['wallet']} should be rejected");
                $this->assertTrue($res->getData(true)['insufficient_balance']);
            }
        }
    }

    public function test_expiry_reconnect_ownership_dedup_concurrency_and_ask_endpoints(): void
    {
        $aiHistory = [];
        $this->mockAiProvider([
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'First reply.']]]]],
                'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5, 'totalTokenCount' => 15],
            ])),
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'Second reply.']]]]],
                'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5, 'totalTokenCount' => 15],
            ])),
        ], $aiHistory);

        $btnCtrl = app(ApiAiAstrologerController::class);
        $masterCtrl = app(ApiMasterAiChatBotController::class);
        $chatCtrl = app(ApiChatGPTController::class);

        $this->actingAs($this->customer, 'api');
        $startRes = $btnCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', ['astrologerId' => 41]));
        $sessionId = $startRes->getData(true)['session_id'];

        // 1. Valid message with idempotency_key -> calls provider once; duplicate retry returns cached without calling provider
        $msg1 = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Hello',
            'session_id' => $sessionId,
            'idempotency_key' => 'msg-key-1',
        ]));
        $this->assertSame(200, $msg1->getStatusCode());
        $this->assertCount(1, $aiHistory);

        $msg1Dup = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Hello',
            'session_id' => $sessionId,
            'idempotency_key' => 'msg-key-1',
        ]));
        $this->assertSame(200, $msg1Dup->getStatusCode());
        $this->assertCount(1, $aiHistory);

        // 2. Customer 2 cannot use Customer 1's session_id -> 403
        $this->actingAs($this->customer2, 'api');
        $forbid = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Hijack',
            'session_id' => $sessionId,
        ]));
        $this->assertSame(403, $forbid->getStatusCode());

        // 3. Concurrent lock held -> 409
        $this->actingAs($this->customer, 'api');
        $heldLock = Cache::lock("ai_chat_msg_lock:{$this->customer->id}:41", 15);
        $this->assertTrue($heldLock->get());
        $busyRes = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Concurrent',
            'session_id' => $sessionId,
        ]));
        $this->assertSame(409, $busyRes->getStatusCode());
        $heldLock->release();

        // 4. Advance server time past 60s -> next message (master + ask-chatgpt + ask-master) MUST be rejected & auto-deduct ₹10
        Carbon::setTestNow(now()->addSeconds(65));
        $expiredMaster = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'After expiry',
            'session_id' => $sessionId,
        ]));
        $this->assertSame(400, $expiredMaster->getStatusCode());
        $this->assertTrue($expiredMaster->getData(true)['chat_ended']);
        $this->assertEquals(10.0, (float) $expiredMaster->getData(true)['deduction']);
        $this->assertEquals(0.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
        $this->assertCount(1, $aiHistory); // Provider was NEVER called after expiry!

        // Reconnect / ask-chatgpt / ask-master after expiry -> rejected without calling provider
        $afterAsk = $chatCtrl->ask(Request::create('/api/ask-chatgpt', 'POST', [
            'astrologerId' => 41,
            'message' => 'Bypass?',
            'session_id' => $sessionId,
        ]));
        $this->assertSame(400, $afterAsk->getStatusCode());

        $afterAskMaster = $chatCtrl->askMaster(Request::create('/api/ask-master', 'POST', [
            'astrologerId' => 41,
            'message' => 'Bypass master?',
            'session_id' => $sessionId,
        ]));
        $this->assertSame(400, $afterAskMaster->getStatusCode());
        $this->assertCount(1, $aiHistory);

        // Duplicate finalization / job retry does NOT double-deduct
        $dupFinal = AiChatBillingService::finalizeAndDeduct($this->customer->id, 41, 120, $sessionId);
        $this->assertTrue($dupFinal['already_finalized']);
        $this->assertSame(1, DB::table('ai_chat_histories')->where('user_id', $this->customer->id)->count());
        $this->assertSame(1, DB::table('wallettransaction')->where('userId', $this->customer->id)->count());

        Carbon::setTestNow();
    }

    public function test_wallet_changes_mid_session_delayed_job_version_check_scheduler_and_provider_timeout(): void
    {
        $btnCtrl = app(ApiAiAstrologerController::class);
        $masterCtrl = app(ApiMasterAiChatBotController::class);
        $this->actingAs($this->customer, 'api');

        // Start with Rs 10 -> 60s
        $s1 = $btnCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', ['astrologerId' => 41]))->getData(true);
        $session1 = AiChatBillingService::activeSession($this->customer->id, 41);

        // Recharge mid-session to Rs 30 -> checkOrTerminate extends cap to 180s
        DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => 30.00]);
        $midUp = AiChatBillingService::checkOrTerminate($this->customer->id, 41);
        $this->assertTrue($midUp['ok']);
        $this->assertSame(180, $midUp['max_affordable_seconds']);

        // Wallet reduced mid-session to Rs 5 (< rate 10) -> auto-terminates
        DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => 5.00]);
        $midDown = AiChatBillingService::checkOrTerminate($this->customer->id, 41);
        $this->assertFalse($midDown['ok']);
        $this->assertGreaterThanOrEqual(0.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // Start a brand-new session on customer2 (Rs 100 -> 600s); stale job from old version cannot terminate it
        $this->actingAs($this->customer2, 'api');
        $s2 = $btnCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', ['astrologerId' => 41]))->getData(true);
        $staleJob = new ExpireAiChatSessionJob($this->customer2->id, 41, $s2['session_id'], 'old-wrong-version');
        $staleJob->handle();
        $this->assertNotNull(AiChatBillingService::activeSession($this->customer2->id, 41));

        // Provider timeout returns 502 and does NOT deduct extra
        $hTimeout = [];
        $this->mockAiProvider([
            new ConnectException('Timeout', new GuzzleRequest('POST', 'https://generativelanguage.googleapis.com')),
        ], $hTimeout);
        $masterCtrl = app(ApiMasterAiChatBotController::class);
        $tRes = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'astrologerId' => 41,
            'message' => 'Timeout test',
            'session_id' => $s2['session_id'],
        ]));
        $this->assertSame(502, $tRes->getStatusCode());
        $this->assertEquals(100.0, (float) DB::table('user_wallets')->where('userId', $this->customer2->id)->value('amount'));

        // Advance time past 600s -> scheduler fallback (ai-chat:process-billing) terminates & bills
        Carbon::setTestNow(now()->addSeconds(605));
        $this->artisan('ai-chat:process-billing')->assertExitCode(0);
        $this->assertNull(AiChatBillingService::activeSession($this->customer2->id, 41));
        $this->assertEquals(0.0, (float) DB::table('user_wallets')->where('userId', $this->customer2->id)->value('amount'));

        Carbon::setTestNow();
    }
}
