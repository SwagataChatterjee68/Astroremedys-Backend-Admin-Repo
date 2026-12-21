<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\CallRequestController;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\User;
use App\Services\CallBillingService;
use App\Services\CallEventNotifier;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CallLifecycleFlowTest extends TestCase
{
    private array $sentEvents = [];
    private User $customer;
    private User $astroUser;
    private Astrologer $astrologer;
    private User $otherUser;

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

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('contactNo')->nullable();
            $table->string('countryCode')->default('+91');
            $table->string('password')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('astrologers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->string('name')->nullable();
            $table->string('contactNo')->nullable();
            $table->decimal('charge', 10, 2)->default(10);
            $table->decimal('charge_usd', 10, 2)->default(1);
            $table->decimal('videoCallRate', 10, 2)->default(20);
            $table->decimal('videoCallRate_usd', 10, 2)->default(2);
            $table->decimal('emergency_audio_charge', 10, 2)->default(15);
            $table->decimal('emergency_video_charge', 10, 2)->default(30);
            $table->decimal('audio_discount', 10, 2)->default(0);
            $table->decimal('video_discount', 10, 2)->default(0);
            $table->boolean('isDiscountedPrice')->default(false);
            $table->string('callStatus')->default('Online');
            $table->string('chatStatus')->default('Online');
            $table->integer('totalOrder')->default(0);
            $table->boolean('isDelete')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('callrequest', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->unsignedBigInteger('astrologerId');
            $table->string('callStatus')->default('Pending');
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('call_started_at')->nullable();
            $table->timestamp('call_ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->decimal('rate_per_minute', 10, 2)->default(0);
            $table->string('termination_reason', 64)->nullable();
            $table->string('ended_by', 32)->nullable();
            $table->unsignedInteger('billed_minutes')->default(0);
            $table->timestamp('last_billed_at')->nullable();
            $table->string('channelName')->nullable();
            $table->text('token')->nullable();
            $table->integer('totalMin')->default(0);
            $table->decimal('deduction', 12, 2)->default(0);
            $table->decimal('callRate', 12, 2)->default(0);
            $table->decimal('deductionFromAstrologer', 12, 2)->default(0);
            $table->integer('call_duration')->default(60);
            $table->integer('call_type')->default(10);
            $table->string('call_method')->default('agora');
            $table->boolean('isFreeSession')->default(false);
            $table->boolean('is_emergency')->default(false);
            $table->boolean('IsSchedule')->default(false);
            $table->string('validated_till')->nullable();
            $table->string('sId')->nullable();
            $table->string('sId1')->nullable();
            $table->string('inr_usd_conversion_rate')->default('1');
            $table->timestamps();
        });

        Schema::create('call_billing_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('callId');
            $table->unsignedBigInteger('userId');
            $table->unsignedBigInteger('astrologerId');
            $table->unsignedInteger('minute_number');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('astrologer_amount', 12, 2)->default(0);
            $table->decimal('admin_amount', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['callId', 'minute_number']);
        });

        Schema::create('user_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->decimal('amount', 12, 2)->default(0);
            $table->unsignedBigInteger('createdBy')->nullable();
            $table->unsignedBigInteger('modifiedBy')->nullable();
            $table->timestamps();
        });

        Schema::create('user_device_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->string('fcmToken')->nullable();
            $table->boolean('isActive')->default(true);
            $table->timestamps();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->integer('commissionTypeId');
            $table->unsignedBigInteger('astrologerId');
            $table->decimal('commission', 5, 2)->default(20);
        });

        Schema::create('astrologer_boosted_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('astrologer_id');
            $table->timestamp('boosted_datetime')->nullable();
        });

        Schema::create('call_request_apoinments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('callId')->nullable();
            $table->unsignedBigInteger('userId')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status')->nullable();
            $table->integer('call_duration')->default(0);
            $table->timestamps();
        });

        Schema::create('systemflag', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('value')->nullable();
        });

        Schema::create('order_request', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->unsignedBigInteger('astrologerId');
            $table->string('orderType')->nullable();
            $table->decimal('totalPayable', 12, 2)->default(0);
            $table->string('orderStatus')->nullable();
            $table->integer('totalMin')->default(0);
            $table->unsignedBigInteger('callId')->nullable();
            $table->string('inr_usd_conversion_rate')->default('1');
            $table->timestamps();
        });

        Schema::create('wallettransaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('isCredit')->default(false);
            $table->string('transactionType')->nullable();
            $table->unsignedBigInteger('orderId')->nullable();
            $table->unsignedBigInteger('astrologerId')->nullable();
            $table->string('inr_usd_conversion_rate')->default('1');
            $table->timestamps();
        });

        Schema::create('admin_get_commissions', function (Blueprint $table) {
            $table->id();
            $table->integer('commissionTypeId');
            $table->decimal('amount', 12, 2)->default(0);
            $table->unsignedBigInteger('commissionId')->nullable();
            $table->unsignedBigInteger('orderId')->nullable();
            $table->unsignedBigInteger('createdBy')->nullable();
            $table->unsignedBigInteger('modifiedBy')->nullable();
            $table->string('inr_usd_conversion_rate')->default('1');
            $table->timestamps();
        });

        Schema::create('user_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('notificationId')->nullable();
            $table->unsignedBigInteger('createdBy')->nullable();
            $table->unsignedBigInteger('modifiedBy')->nullable();
            $table->integer('notification_type')->nullable();
            $table->unsignedBigInteger('callRequestId')->nullable();
            $table->timestamps();
        });

        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '85'],
            ['name' => 'CallCommission', 'value' => '20'],
            ['name' => 'AgoraAppId', 'value' => '0123456789abcdef0123456789abcdef'],
            ['name' => 'AgoraAppCertificate', 'value' => 'fedcba9876543210fedcba9876543210'],
        ]);

        $this->customer = User::create(['name' => 'Customer', 'contactNo' => '9000000001', 'countryCode' => '+91', 'password' => Hash::make('x')]);
        $this->astroUser = User::create(['name' => 'Astro', 'contactNo' => '9000000002', 'countryCode' => '+91', 'password' => Hash::make('x')]);
        $this->otherUser = User::create(['name' => 'Intruder', 'contactNo' => '9000000003', 'countryCode' => '+91', 'password' => Hash::make('x')]);

        $this->astrologer = Astrologer::create([
            'userId' => $this->astroUser->id,
            'name' => 'Pandit Ji',
            'contactNo' => '9000000002',
            'charge' => 10,
            'videoCallRate' => 20,
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->customer->id, 'amount' => 100],
            ['userId' => $this->astroUser->id, 'amount' => 0],
        ]);

        DB::table('user_device_details')->insert([
            ['userId' => $this->customer->id, 'fcmToken' => 'cust-fcm-token', 'isActive' => 1],
            ['userId' => $this->astroUser->id, 'fcmToken' => 'astro-fcm-token', 'isActive' => 1],
        ]);

        $this->sentEvents = [];
        CallEventNotifier::$sender = function ($devices, array $payload) {
            $this->sentEvents[] = [
                'tokens' => $devices->pluck('fcmToken')->all(),
                'payload' => $payload,
            ];
        };
    }

    protected function tearDown(): void
    {
        CallEventNotifier::$sender = null;
        parent::tearDown();
    }

    public function test_voice_and_video_accept_sends_silent_data_only_and_syncs_upward_timer(): void
    {
        $controller = app(CallRequestController::class);
        $astroToken = auth('api')->login($this->astroUser);
        $custToken = auth('api')->login($this->customer);
        $intruderToken = auth('api')->login($this->otherUser);

        foreach ([10 => 'audio', 11 => 'video'] as $callType => $expectedLabel) {
            $this->sentEvents = [];
            $callId = DB::table('callrequest')->insertGetId([
                'userId' => $this->customer->id,
                'astrologerId' => $this->astrologer->id,
                'callStatus' => 'Pending',
                'call_type' => $callType,
                'call_method' => 'agora',
                'call_duration' => 300,
                'validated_till' => Carbon::now()->addMinutes(5),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);

            // Astrologer accepts
            $acceptReq = Request::create('/api/callRequest/accept', 'POST', ['callId' => $callId, 'token' => $astroToken]);
            $acceptRes = $controller->acceptCallRequest($acceptReq);
            $this->assertSame(200, $acceptRes->getStatusCode(), $acceptRes->getContent());

            // Customer must receive a silent data_only call.accepted push (NO ringing notification)
            $this->assertNotEmpty($this->sentEvents);
            $acceptedEvent = $this->sentEvents[0];
            $this->assertSame(['cust-fcm-token'], $acceptedEvent['tokens']);
            $this->assertTrue($acceptedEvent['payload']['data_only']);
            $this->assertSame('call.accepted', $acceptedEvent['payload']['body']['event']);
            $this->assertSame($expectedLabel, $acceptedEvent['payload']['body']['requestType']);

            $callRow = DB::table('callrequest')->where('id', $callId)->first();
            $this->assertNotNull($callRow->accepted_at);
            $this->assertNull($callRow->call_started_at);

            // Customer connects / reconnects (sets call_started_at once, idempotent on reconnect)
            $custAcceptReq = Request::create('/api/callRequest/acceptCallRequest', 'POST', ['callId' => $callId, 'token' => $custToken]);
            $custAcceptRes = $controller->acceptCallRequestFromCustomer($custAcceptReq);
            $this->assertSame(200, $custAcceptRes['status']);
            $initialStartedAt = DB::table('callrequest')->where('id', $callId)->value('call_started_at');
            $this->assertNotNull($initialStartedAt);
            $custReconnectRes = $controller->acceptCallRequestFromCustomer($custAcceptReq);
            $this->assertSame(200, $custReconnectRes['status']);
            $this->assertSame($initialStartedAt, DB::table('callrequest')->where('id', $callId)->value('call_started_at'));

            // Billing status exposes synchronized upward timer + hides wallet from astrologer
            $custStatus = $controller->billingStatus(Request::create('/api/callRequest/billingStatus', 'POST', ['callId' => $callId, 'token' => $custToken]))->getData(true);
            $this->assertSame(200, $custStatus['status']);
            $this->assertSame($expectedLabel, $custStatus['callType']);
            $this->assertArrayHasKey('customerWalletBalance', $custStatus);
            $this->assertGreaterThanOrEqual(0, $custStatus['connectedSeconds']);

            $astroStatus = $controller->billingStatus(Request::create('/api/callRequest/billingStatus', 'POST', ['callId' => $callId, 'token' => $astroToken]))->getData(true);
            $this->assertSame(200, $astroStatus['status']);
            $this->assertArrayNotHasKey('customerWalletBalance', $astroStatus);

            $intruderStatus = $controller->billingStatus(Request::create('/api/callRequest/billingStatus', 'POST', ['callId' => $callId, 'token' => $intruderToken]));
            $this->assertSame(403, $intruderStatus->getStatusCode());
        }
    }

    public function test_manual_end_notifies_both_participants_and_is_idempotent(): void
    {
        $controller = app(CallRequestController::class);
        $astroToken = auth('api')->login($this->astroUser);

        $callId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 11, // video: rate 20/min
            'call_method' => 'agora',
            'call_started_at' => Carbon::now()->subSeconds(65), // 1 completed minute -> 20
            'call_duration' => 300,
            'created_at' => Carbon::now()->subSeconds(70),
            'updated_at' => Carbon::now(),
        ]);

        $res = $controller->endCall(Request::create('/api/callRequest/end', 'POST', ['callId' => $callId, 'token' => $astroToken]));
        $data = $res->getData(true);

        $this->assertSame(200, $res->getStatusCode(), $res->getContent());
        $this->assertSame(20.0, (float) $data['recordList']);
        $this->assertSame('astrologer_ended', $data['terminationReason']);
        $this->assertSame('astrologer', $data['endedBy']);

        // Wallet deducted once: 100 - 20 = 80
        $this->assertSame(80.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // Both customer and astrologer received silent call.completed event
        $allTokens = array_merge(...array_column($this->sentEvents, 'tokens'));
        $this->assertContains('cust-fcm-token', $allTokens);
        $this->assertContains('astro-fcm-token', $allTokens);
        $this->assertSame('call.completed', $this->sentEvents[0]['payload']['body']['event']);

        // Duplicate endCall must not double-charge
        $res2 = $controller->endCall(Request::create('/api/callRequest/end', 'POST', ['callId' => $callId, 'token' => $astroToken]));
        $data2 = $res2->getData(true);
        $this->assertTrue($data2['alreadyCompleted']);
        $this->assertSame(80.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
    }

    public function test_insufficient_balance_scheduler_terminates_call_and_prevents_negative_wallet(): void
    {
        // Customer has 10 INR, audio rate is 10/min -> 1 affordable minute
        DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => 10]);

        $callId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 10,
            'call_method' => 'agora',
            'call_started_at' => Carbon::now()->subSeconds(62), // past 1 minute boundary
            'call_duration' => 120,
            'created_at' => Carbon::now()->subSeconds(65),
            'updated_at' => Carbon::now(),
        ]);

        Artisan::call('calls:process-billing', ['--once' => true]);
        $cmdOut = Artisan::output();

        $call = DB::table('callrequest')->where('id', $callId)->first();
        $this->assertSame('Completed', $call->callStatus, $cmdOut);
        $this->assertSame('insufficient_balance', $call->termination_reason);
        $this->assertSame('system', $call->ended_by);

        // Wallet deducted only 10 (never negative)
        $this->assertSame(0.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // Both participants notified with call.insufficient_balance
        $allTokens = array_merge(...array_column($this->sentEvents, 'tokens'));
        $this->assertContains('cust-fcm-token', $allTokens);
        $this->assertContains('astro-fcm-token', $allTokens);
        $this->assertSame('call.insufficient_balance', $this->sentEvents[0]['payload']['body']['event']);
    }

    public function test_reject_and_customer_cancel_notify_counterpart(): void
    {
        $controller = app(CallRequestController::class);
        $astroToken = auth('api')->login($this->astroUser);
        $custToken = auth('api')->login($this->customer);

        $call1 = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Pending',
            'call_type' => 10,
            'call_method' => 'agora',
            'call_duration' => 60,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $rejRes = $controller->rejectCallRequest(Request::create('/api/callRequest/reject', 'POST', ['callId' => $call1, 'token' => $astroToken]));
        $this->assertSame(200, $rejRes->getStatusCode(), $rejRes->getContent());
        $this->assertSame('call.rejected', $this->sentEvents[0]['payload']['body']['event']);
        $this->assertSame(['cust-fcm-token'], $this->sentEvents[0]['tokens']);

        $this->sentEvents = [];
        $call2 = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Pending',
            'call_type' => 11,
            'call_method' => 'agora',
            'call_duration' => 60,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $cancelRes = $controller->rejectCallRequestFromCustomer(Request::create('/api/callRequest/rejectCallRequest', 'POST', ['callId' => $call2, 'token' => $custToken]));
        $this->assertSame(200, $cancelRes->getStatusCode());
        $this->assertSame('call.cancelled', $this->sentEvents[0]['payload']['body']['event']);
        $this->assertSame(['astro-fcm-token'], $this->sentEvents[0]['tokens']);
    }

    public function test_accept_and_end_work_without_lifecycle_columns_migrated(): void
    {
        Schema::table('callrequest', function (Blueprint $table) {
            $table->dropColumn(['call_started_at', 'call_ended_at', 'termination_reason', 'ended_by', 'billed_minutes', 'last_billed_at']);
        });

        $controller = app(CallRequestController::class);
        $astroToken = auth('api')->login($this->astroUser);

        $callId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Pending',
            'call_type' => 10,
            'call_method' => 'agora',
            'call_duration' => 120,
            'validated_till' => Carbon::now()->addMinutes(5),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $acceptRes = $controller->acceptCallRequest(Request::create('/api/callRequest/accept', 'POST', ['callId' => $callId, 'token' => $astroToken]));
        $this->assertSame(200, $acceptRes->getStatusCode(), $acceptRes->getContent());

        $endRes = $controller->endCall(Request::create('/api/callRequest/end', 'POST', ['callId' => $callId, 'token' => $astroToken]));
        $this->assertSame(200, $endRes->getStatusCode(), $endRes->getContent());
    }
}
