<?php

namespace Tests\Feature;

use App\Http\Controllers\API\AiAstrologer\ApiAiAstrologerController;
use App\Http\Controllers\API\AiAstrologer\ApiMasterAiChatBotController;
use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\UserModel\User;
use App\Services\AiChatBillingService;
use App\services\OpenAIService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiChatBillingTest extends TestCase
{
    private User $customer;
    private AiAstrologer $aiAstro;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Cache::flush();

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->nullable();
            $t->string('password')->nullable();
            $t->timestamps();
        });
        Schema::create('aiastrologers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('slug')->nullable();
            $t->decimal('chat_charge', 10, 2)->default(10);
            $t->string('type')->nullable();
            $t->timestamps();
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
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
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        DB::table('systemflag')->insert(['name' => 'UsdtoInr', 'value' => '80']);

        $this->customer = User::create([
            'name' => 'AI Test User',
            'contactNo' => '9999999999',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->aiAstro = AiAstrologer::create([
            'name' => 'Astro AI',
            'chat_charge' => 10.00,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_low_balance_blocks_start_and_auto_terminates_ongoing_ai_chat_with_exact_deduction(): void
    {
        $aiCtrl = app(ApiAiAstrologerController::class);
        $mockOpenAi = \Mockery::mock(OpenAIService::class);
        $mockOpenAi->shouldReceive('askChatGPT')->andReturn('Astro AI reply');
        $masterCtrl = new ApiMasterAiChatBotController($mockOpenAi);

        $this->actingAs($this->customer, 'api');

        // 1. Wallet ₹5 < ₹10/min rate -> blocked immediately even on first AI chat
        DB::table('user_wallets')->insert(['userId' => $this->customer->id, 'amount' => 5.00]);
        $blockedRes = $aiCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', [
            'astrologerId' => $this->aiAstro->id,
            'charge' => 10,
            'chat_duration' => 300,
        ]));
        $this->assertSame(400, $blockedRes->getStatusCode());
        $this->assertTrue($blockedRes->getData(true)['insufficient_balance']);

        // 2. Wallet ₹20 @ ₹10/min -> granted max 120s (2 mins)
        DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => 20.00]);
        $t0 = Carbon::create(2026, 11, 30, 19, 0, 0);
        Carbon::setTestNow($t0);

        $startRes = $aiCtrl->aiChatButton(Request::create('/api/ai-chat-button', 'POST', [
            'astrologerId' => $this->aiAstro->id,
            'charge' => 10,
            'chat_duration' => 300,
        ]));
        $this->assertSame(200, $startRes->getStatusCode());
        $startData = $startRes->getData(true);
        $this->assertSame(120, $startData['chat_duration']);
        $this->assertSame(2, $startData['affordable_minutes']);
        $sessionId = $startData['session_id'];

        // 3. Message at 30s -> succeeds (remaining 90s)
        Carbon::setTestNow($t0->copy()->addSeconds(30));
        $msgOk = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'message' => 'Hello',
            'astrologerId' => $this->aiAstro->id,
        ]));
        $this->assertSame(200, $msgOk->getStatusCode());
        $this->assertSame(90, $msgOk->getData(true)['remaining_seconds']);

        // 4. At 120s (₹20 exhausted) -> masterAiResponse auto-terminates & deducts ₹20 (wallet -> ₹0)
        Carbon::setTestNow($t0->copy()->addSeconds(120));
        $msgEnd = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'message' => 'Another question',
            'astrologerId' => $this->aiAstro->id,
        ]));
        $this->assertSame(400, $msgEnd->getStatusCode());
        $endData = $msgEnd->getData(true);
        $this->assertTrue($endData['insufficient_balance']);
        $this->assertTrue($endData['chat_ended']);
        $this->assertEquals(20.00, $endData['deduction']);
        $this->assertEquals(0.00, $endData['walletAmount']);
        $this->assertEquals(0.00, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // 5. Idempotent history store on screen exit does NOT double-deduct
        $dupStore = $aiCtrl->storeAiChatHistory(Request::create('/api/store-ai-chat-history', 'POST', [
            'astrologer_id' => $this->aiAstro->id,
            'actualDuration' => 120,
            'session_id' => $sessionId,
        ]));
        $this->assertSame(200, $dupStore->getStatusCode());
        $this->assertSame(1, DB::table('ai_chat_histories')->where('user_id', $this->customer->id)->count());
        $this->assertEquals(20.00, (float) DB::table('ai_chat_histories')->where('user_id', $this->customer->id)->value('deduction'));
        $this->assertEquals(0.00, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
    }
}
