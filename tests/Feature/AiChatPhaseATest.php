<?php

namespace Tests\Feature;

use App\Http\Controllers\API\AiAstrologer\ApiMasterAiChatBotController;
use App\Http\Controllers\ApiChatGPTController;
use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\UserModel\User;
use App\Services\AiChatService;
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

class AiChatPhaseATest extends TestCase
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
            'ai.primary_provider' => 'gemini',
            'ai.astrologyapi.enabled' => false,
            'ai.gemini.models' => ['gemini-2.5-flash', 'gemini-2.0-flash'],
            'ai.max_continuations' => 1,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Cache::flush();

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->default('+91');
            $t->string('password')->nullable();
            $t->timestamps();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('value')->nullable();
        });
        Schema::create('aiastrologers', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('slug')->nullable();
            $t->decimal('chat_charge', 10, 2)->default(10);
            $t->text('system_intruction')->nullable();
            $t->string('type')->nullable();
            $t->timestamps();
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(100);
            $t->timestamps();
        });
        Schema::create('intakeform', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('birthTime')->nullable();
            $t->string('birthPlace')->nullable();
            $t->string('latitude')->nullable();
            $t->string('longitude')->nullable();
            $t->string('timezone')->nullable();
            $t->string('gender')->nullable();
            $t->string('maritalStatus')->nullable();
            $t->string('occupation')->nullable();
            $t->string('topicOfConcern')->nullable();
            $t->timestamps();
        });
        Schema::create('kundalis', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('name')->nullable();
            $t->timestamps();
        });

        $this->customer = User::create([
            'name' => 'Rani',
            'contactNo' => '9800000001',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        DB::table('user_wallets')->insert(['userId' => $this->customer->id, 'amount' => 100.00]);
        DB::table('aiastrologers')->insert([
            'id' => 41,
            'name' => 'Astro AI',
            'chat_charge' => 10,
            'system_intruction' => 'Be concise and helpful.',
        ]);
        $this->aiAstro = AiAstrologer::find(41);
    }

    private function makeMockService(array $queue, array &$history = [], ?string $geminiKey = 'test-gem', ?string $openAiKey = '', ?string $astroKey = ''): AiChatService
    {
        $mock = new MockHandler($queue);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($history));
        $client = new Client(['handler' => $stack]);

        $svc = new AiChatService($client);
        $svc->setKeys($geminiKey, $openAiKey, $astroKey);
        $this->app->instance(AiChatService::class, $svc);
        return $svc;
    }

    public function test_astrologyapi_401_falls_back_to_gemini_with_token_tracking(): void
    {
        config(['ai.primary_provider' => 'astrologyapi']);
        $history = [];
        $svc = $this->makeMockService([
            new GuzzleResponse(401, [], json_encode(['success' => false, 'error' => 'Insufficient credit'])),
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => 'Your career looks promising next quarter.']]],
                ]],
                'usageMetadata' => [
                    'promptTokenCount' => 42,
                    'candidatesTokenCount' => 12,
                    'totalTokenCount' => 54,
                ],
            ])),
        ], $history, 'gem-key', '', 'astro-key');

        $res = $svc->ask('When will I get a job?', 41, $this->customer);

        $this->assertTrue($res['ok']);
        $this->assertSame('gemini', $res['provider']);
        $this->assertSame('gemini-2.5-flash', $res['model']);
        $this->assertSame('STOP', $res['finish_reason']);
        $this->assertTrue($res['is_complete']);
        $this->assertSame(42, $res['prompt_tokens']);
        $this->assertSame(12, $res['output_tokens']);
        $this->assertSame(54, $res['total_tokens']);
        $this->assertSame('short_qa', $res['question_type']);
        $this->assertCount(2, $history);
    }

    public function test_invalid_model_404_falls_back_to_next_gemini_model(): void
    {
        $history = [];
        $svc = $this->makeMockService([
            new GuzzleResponse(404, [], json_encode(['error' => ['message' => 'Model not found']])),
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => 'Namaste! How can I help you today?']]],
                ]],
                'usageMetadata' => ['promptTokenCount' => 30, 'candidatesTokenCount' => 9, 'totalTokenCount' => 39],
            ])),
        ], $history);

        $res = $svc->ask('hello', 41, $this->customer);

        $this->assertTrue($res['ok']);
        $this->assertSame('gemini-2.0-flash', $res['model']);
        $this->assertSame('greeting', $res['question_type']);
        $reqBody = json_decode((string) $history[1]['request']->getBody(), true);
        $this->assertSame(250, $reqBody['generationConfig']['maxOutputTokens']);
        $this->assertStringNotContainsString('বিস্তারিত শুভ-অশুভ', $reqBody['contents'][0]['parts'][0]['text']);
    }

    public function test_max_tokens_triggers_single_safe_continuation_and_sums_tokens(): void
    {
        $history = [];
        $svc = $this->makeMockService([
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [[
                    'finishReason' => 'MAX_TOKENS',
                    'content' => ['parts' => [['text' => 'First part of analysis.']]],
                ]],
                'usageMetadata' => ['promptTokenCount' => 50, 'candidatesTokenCount' => 200, 'totalTokenCount' => 250],
            ])),
            new GuzzleResponse(200, [], json_encode([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => 'Final conclusion.']]],
                ]],
                'usageMetadata' => ['promptTokenCount' => 80, 'candidatesTokenCount' => 40, 'totalTokenCount' => 120],
            ])),
        ], $history);

        $res = $svc->ask('Give me a detailed career analysis', 41, $this->customer);

        $this->assertTrue($res['ok']);
        $this->assertSame("First part of analysis.\nFinal conclusion.", $res['text']);
        $this->assertSame('STOP', $res['finish_reason']);
        $this->assertTrue($res['is_complete']);
        $this->assertSame(130, $res['prompt_tokens']);
        $this->assertSame(240, $res['output_tokens']);
        $this->assertSame(370, $res['total_tokens']);
    }

    public function test_provider_failure_empty_response_and_timeout_return_502_never_200(): void
    {
        // 1. Both Gemini models fail (500 + empty) -> ask-chatgpt returns 502 (never Bengali 200)
        $history = [];
        $this->makeMockService([
            new GuzzleResponse(500, [], 'Internal error'),
            new GuzzleResponse(200, [], json_encode(['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => []]]]])),
        ], $history);

        $chatCtrl = app(ApiChatGPTController::class);
        $this->actingAs($this->customer, 'api');
        $res1 = $chatCtrl->ask(Request::create('/api/ask-chatgpt', 'POST', [
            'message' => 'Will I change jobs?',
            'astrologerId' => 41,
        ]));
        $this->assertSame(502, $res1->getStatusCode());
        $this->assertTrue($res1->getData(true)['error']);

        // 2. Timeout (ConnectException) -> master-ai-response returns 502 with PROVIDER_TIMEOUT
        $history2 = [];
        $this->makeMockService([
            new ConnectException('cURL error 28: timed out', new GuzzleRequest('POST', 'https://generativelanguage.googleapis.com')),
            new ConnectException('cURL error 28: timed out', new GuzzleRequest('POST', 'https://generativelanguage.googleapis.com')),
        ], $history2);

        $masterCtrl = app(ApiMasterAiChatBotController::class);
        $res2 = $masterCtrl->masterAiResponse(Request::create('/api/master-ai-response', 'POST', [
            'message' => 'Tell me about marriage',
            'astrologerId' => 41,
        ]));
        $this->assertSame(502, $res2->getStatusCode(), $res2->getContent());
        $this->assertSame('PROVIDER_TIMEOUT', $res2->getData(true)['error_code']);
    }

    public function test_provider_without_usage_metadata_records_null_tokens_and_openai_fallback_works(): void
    {
        config(['ai.primary_provider' => 'astrologyapi']);
        $history = [];
        $svc = $this->makeMockService([
            new GuzzleResponse(200, [], json_encode(['response' => 'AstrologyAPI direct reply.'])),
        ], $history, '', '', 'astro-key');

        $res = $svc->ask('How is today?', 41, $this->customer);
        $this->assertTrue($res['ok']);
        $this->assertSame('astrologyapi', $res['provider']);
        $this->assertNull($res['prompt_tokens']);
        $this->assertNull($res['output_tokens']);
        $this->assertNull($res['total_tokens']);

        // OpenAI fallback when Gemini fails
        $history2 = [];
        $svc2 = $this->makeMockService([
            new GuzzleResponse(503, [], 'Unavailable'),
            new GuzzleResponse(503, [], 'Unavailable'),
            new GuzzleResponse(200, [], json_encode([
                'choices' => [[
                    'finish_reason' => 'stop',
                    'message' => ['content' => 'OpenAI fallback reply.'],
                ]],
                'usage' => ['prompt_tokens' => 21, 'completion_tokens' => 7, 'total_tokens' => 28],
            ])),
        ], $history2, 'gem-key', 'sk-openai-test', '');
        config(['ai.primary_provider' => 'gemini']);

        $res2 = $svc2->ask('How is my health?', 41, $this->customer);
        $this->assertTrue($res2['ok']);
        $this->assertSame('openai', $res2['provider']);
        $this->assertSame('OpenAI fallback reply.', $res2['text']);
        $this->assertSame(28, $res2['total_tokens']);
    }
}
