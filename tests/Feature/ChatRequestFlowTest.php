<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\ChatRequestController;
use App\Models\AstrologerModel\Astrologer;
use App\Models\Chat;
use App\Models\UserModel\User;
use App\Services\ChatEventNotifier;
use App\Services\ChatIntroMessageService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChatRequestFlowTest extends TestCase
{
    private array $fcmEvents = [];
    private array $realtimeMessages = [];
    private User $customer;
    private User $astroUser;
    private User $otherAstroUser;
    private Astrologer $astrologer;
    private Astrologer $otherAstrologer;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'chat_free_trial.mode' => 'legacy',
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createMinimalSchema();

        $this->customer = User::create([
            'name' => 'Rani Chatterjee',
            'contactNo' => '9876543210',
            'countryCode' => '+91',
            'gender' => 'Female',
            'birthDate' => '1994-01-01',
            'birthTime' => '12:30:00',
            'birthPlace' => 'Andul, Howrah, West Bengal',
            'password' => Hash::make('secret'),
        ]);

        $this->astroUser = User::create([
            'name' => 'Swagata Astro',
            'contactNo' => '9123456789',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->astrologer = Astrologer::create([
            'userId' => $this->astroUser->id,
            'name' => 'Swagata Astro',
            'contactNo' => '9123456789',
            'charge' => 20,
            'reportRate' => 20,
            'chatStatus' => 'Online',
            'callStatus' => 'Online',
            'isActive' => 1,
        ]);

        $this->otherAstroUser = User::create([
            'name' => 'Other Astro',
            'contactNo' => '9000000001',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->otherAstrologer = Astrologer::create([
            'userId' => $this->otherAstroUser->id,
            'name' => 'Other Astro',
            'contactNo' => '9000000001',
            'charge' => 20,
            'reportRate' => 20,
            'chatStatus' => 'Online',
            'callStatus' => 'Online',
            'isActive' => 1,
        ]);

        DB::table('user_wallets')->insert([
            'userId' => $this->customer->id,
            'amount' => 100.00,
            'createdBy' => $this->customer->id,
            'modifiedBy' => $this->customer->id,
        ]);

        DB::table('user_device_details')->insert([
            [
                'userId' => $this->customer->id,
                'fcmToken' => 'cust-fcm-1',
                'isActive' => 1,
            ],
            [
                'userId' => $this->astroUser->id,
                'fcmToken' => 'astro-fcm-1',
                'isActive' => 1,
            ],
        ]);

        DB::table('intakeform')->insert([
            'userId' => $this->customer->id,
            'name' => 'Rani Chatterjee',
            'gender' => 'Female',
            'birthDate' => '1994-01-01',
            'birthTime' => '12:30:00',
            'birthPlace' => 'Andul, Howrah, West Bengal',
            'maritalStatus' => 'Married',
            'topicOfConcern' => 'Marriage',
            'partnerName' => 'Rahul Sen',
            'partnerBirthDate' => '1992-05-14',
            'partnerBirthTime' => '09:15:00',
            'partnerBirthPlace' => 'Kolkata',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->fcmEvents = [];
        $this->realtimeMessages = [];

        ChatEventNotifier::$sender = function ($devices, array $notification): void {
            foreach ($devices as $d) {
                $this->fcmEvents[] = [
                    'userId' => (int) $d->userId,
                    'notification' => $notification,
                ];
            }
        };

        ChatIntroMessageService::$realtimePublisher = function (string $conversationId, Chat $chat): void {
            $this->realtimeMessages[] = [
                'conversation_id' => $conversationId,
                'chat_id' => $chat->id,
                'message' => $chat->message,
            ];
        };
    }

    protected function tearDown(): void
    {
        ChatEventNotifier::$sender = null;
        ChatIntroMessageService::$realtimePublisher = null;
        parent::tearDown();
    }

    private function createMinimalSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->nullable();
            $t->string('gender')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('birthTime')->nullable();
            $t->string('birthPlace')->nullable();
            $t->string('profile')->nullable();
            $t->string('password')->nullable();
            $t->timestamps();
        });

        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('profileImage')->nullable();
            $t->decimal('charge', 10, 2)->default(20);
            $t->decimal('reportRate', 10, 2)->default(20);
            $t->decimal('emergency_chat_charge', 10, 2)->default(0);
            $t->decimal('chat_discount', 5, 2)->default(0);
            $t->boolean('isDiscountedPrice')->default(false);
            $t->string('chatStatus')->default('Online');
            $t->string('callStatus')->default('Online');
            $t->boolean('emergencyChatStatus')->default(false);
            $t->boolean('isActive')->default(true);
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

        Schema::create('user_device_details', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('fcmToken')->nullable();
            $t->string('subscription_id')->nullable();
            $t->string('subscription_id_web')->nullable();
            $t->boolean('isActive')->default(true);
            $t->timestamps();
        });

        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        DB::table('systemflag')->insert([
            ['name' => 'FirstFreeChat', 'value' => '0'],
            ['name' => 'FirstFreeChatRecharge', 'value' => '0'],
            ['name' => 'MinAmountFreeChatCall', 'value' => '0'],
            ['name' => 'MaxRequestNumber', 'value' => '5'],
            ['name' => 'UsdtoInr', 'value' => '80'],
        ]);

        Schema::create('chatrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId');
            $t->unsignedBigInteger('userId');
            $t->string('chatStatus')->default('Pending');
            $t->decimal('chatRate', 10, 2)->nullable();
            $t->integer('totalMin')->default(0);
            $t->decimal('deduction', 10, 2)->default(0);
            $t->decimal('deductionFromAstrologer', 10, 2)->default(0);
            $t->boolean('isFreeSession')->default(false);
            $t->boolean('is_emergency')->default(false);
            $t->integer('chat_duration')->default(300);
            $t->string('senderId')->nullable();
            $t->string('receiverId')->nullable();
            $t->string('chatId')->nullable();
            $t->string('channelName')->nullable();
            $t->string('token')->nullable();
            $t->timestamps();
        });

        Schema::create('callrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('callStatus')->default('Pending');
            $t->timestamps();
        });

        Schema::create('intakeform', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('conversation_id', 120)->nullable();
            $t->unsignedBigInteger('chat_request_id')->nullable();
            $t->string('name')->nullable();
            $t->string('phoneNumber')->nullable();
            $t->string('countryCode')->nullable();
            $t->string('gender')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('birthTime')->nullable();
            $t->string('birthPlace')->nullable();
            $t->string('maritalStatus')->nullable();
            $t->string('topicOfConcern')->nullable();
            $t->string('partnerName')->nullable();
            $t->string('partnerBirthDate')->nullable();
            $t->string('partnerBirthTime')->nullable();
            $t->string('partnerBirthPlace')->nullable();
            $t->timestamps();
        });

        Schema::create('chats', function (Blueprint $t) {
            $t->id();
            $t->string('senderId');
            $t->string('senderName')->nullable();
            $t->text('message');
            $t->unsignedBigInteger('receiverId');
            $t->string('conversation_id', 120)->nullable();
            $t->unsignedBigInteger('chat_request_id')->nullable();
            $t->integer('type')->default(0);
            $t->boolean('is_intro')->default(false);
            $t->string('intro_key', 100)->nullable()->unique();
            $t->timestamps();
        });

        Schema::create('user_notifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('title')->nullable();
            $t->text('description')->nullable();
            $t->unsignedBigInteger('notificationId')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->integer('notification_type')->default(0);
            $t->unsignedBigInteger('chatRequestId')->nullable();
            $t->timestamps();
        });

        Schema::create('block-keywords', function (Blueprint $t) {
            $t->id();
            $t->string('type')->nullable();
            $t->string('pattern')->nullable();
        });
    }

    public function test_chat_request_creation_fcm_intro_message_and_accept_flow(): void
    {
        $controller = app(ChatRequestController::class);
        $this->actingAs($this->customer, 'api');

        $addReq = Request::create('/api/chatRequest/add', 'POST', [
            'astrologer_id' => $this->astrologer->id,
            'chat_duration' => 300,
        ]);
        $addRes = $controller->addChatRequest($addReq);
        $this->assertSame(200, $addRes->getStatusCode(), $addRes->getContent());
        $addData = $addRes->getData(true);

        $expectedConvId = 'chat_' . $this->customer->id . '_' . $this->astroUser->id;
        $this->assertSame($expectedConvId, $addData['conversation_id']);
        $this->assertNotEmpty($addData['request_id']);

        $requestId = (int) $addData['request_id'];

        // Wallet must NOT be deducted at creation
        $this->assertEquals(100.00, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // Intake linked to conversation
        $intakeRow = DB::table('intakeform')->where('userId', $this->customer->id)->first();
        $this->assertSame($expectedConvId, $intakeRow->conversation_id);
        $this->assertEquals($requestId, (int) $intakeRow->chat_request_id);

        // FCM sent to astrologer with exact title, body & required payload fields
        $astroPush = collect($this->fcmEvents)->firstWhere('userId', $this->astroUser->id);
        $this->assertNotNull($astroPush);
        $this->assertSame('New Chat Request', $astroPush['notification']['title']);
        $this->assertSame('Rani Chatterjee wants to chat with you.', $astroPush['notification']['description']);
        $body = $astroPush['notification']['body'];
        $this->assertSame(8, $body['notification_type']);
        $this->assertSame('chat', $body['request_type']);
        $this->assertSame($requestId, $body['request_id']);
        $this->assertSame($expectedConvId, $body['conversation_id']);
        $this->assertSame($this->customer->id, $body['customer_id']);
        $this->assertSame($this->astrologer->id, $body['astrologer_id']);

        // Intro message persisted in chats immediately (before accept / before chat ends) with all fields + partner details
        $this->assertCount(1, $this->realtimeMessages);
        $introMsg = DB::table('chats')->where('chat_request_id', $requestId)->first();
        $this->assertNotNull($introMsg);
        $this->assertSame($expectedConvId, $introMsg->conversation_id);
        $this->assertStringContainsString('Name: Rani Chatterjee', $introMsg->message);
        $this->assertStringContainsString('Gender: Female', $introMsg->message);
        $this->assertStringContainsString('DOB: 01 Jan 1994', $introMsg->message);
        $this->assertStringContainsString('TOB: 12:30 pm', $introMsg->message);
        $this->assertStringContainsString('POB: Andul, Howrah, West Bengal', $introMsg->message);
        $this->assertStringContainsString('Marital Status: Married', $introMsg->message);
        $this->assertStringContainsString('Topic of Concern: Marriage', $introMsg->message);
        $this->assertStringContainsString('Partner Name: Rahul Sen', $introMsg->message);

        // Retrieve immediately via getChatMessages BEFORE chat ends
        $this->actingAs($this->astroUser, 'api');
        $msgsRes = $controller->getChatMessages(Request::create('/api/chatRequest/getChatMessages', 'POST', [
            'userId' => $requestId,
            'astrologerId' => $this->astrologer->id,
            'conversation_id' => $expectedConvId,
        ]));
        $this->assertSame(200, $msgsRes->getStatusCode());
        $this->assertCount(1, $msgsRes->getData(true)['recordList']);

        // Unauthorized astrologer cannot accept
        $this->actingAs($this->otherAstroUser, 'api');
        $unauthAccept = $controller->acceptChatRequest(Request::create('/api/chatRequest/accept', 'POST', [
            'requestId' => $requestId,
        ]));
        $this->assertSame(403, $unauthAccept->getStatusCode());

        // Authorized astrologer accepts
        $this->fcmEvents = [];
        $this->actingAs($this->astroUser, 'api');
        $acceptRes = $controller->acceptChatRequest(Request::create('/api/chatRequest/accept', 'POST', [
            'requestId' => $requestId,
        ]));
        $this->assertSame(200, $acceptRes->getStatusCode(), $acceptRes->getContent());
        $acceptData = $acceptRes->getData(true);
        $this->assertSame($expectedConvId, $acceptData['conversation_id']);
        $this->assertSame($expectedConvId, $acceptData['firebaseChatId']);
        $this->assertSame($expectedConvId, $acceptData['chatSessionId']);
        $this->assertSame($this->customer->id, (int) $acceptData['recordList']['customerId']);
        $this->assertSame($this->astroUser->id, (int) $acceptData['recordList']['astroUserId']);
        $this->assertSame($this->astrologer->id, (int) $acceptData['recordList']['socket_astrologer_id']);
        $this->assertSame('Accepted', DB::table('chatrequest')->where('id', $requestId)->value('chatStatus'));

        // Redundant customer-facing "Chat Request Accepted" FCM push is NOT sent
        $custPush = collect($this->fcmEvents)->firstWhere('userId', $this->customer->id);
        $this->assertNull($custPush);

        // Idempotent re-accept returns 200 with conversation payload & keeps intro message idempotent
        $dupAccept = $controller->acceptChatRequest(Request::create('/api/chatRequest/accept', 'POST', [
            'requestId' => $requestId,
        ]));
        $this->assertSame(200, $dupAccept->getStatusCode());
        $this->assertSame($expectedConvId, $dupAccept->getData(true)['conversation_id']);
        $this->assertSame(1, DB::table('chats')->where('chat_request_id', $requestId)->count());

        // insertChatRequest does not duplicate customer user_notifications or send customer acceptance push
        $storeRes = $controller->insertChatRequest(Request::create('/api/insertChatRequest', 'POST', [
            'userId' => $this->astroUser->id,
            'id' => $this->customer->id,
            'chatId' => $requestId,
        ]));
        $this->assertSame(200, $storeRes->getStatusCode());
        $this->assertCount(0, $this->fcmEvents);
        $this->assertSame(1, DB::table('user_notifications')->where('chatRequestId', $requestId)->where('userId', $this->customer->id)->count());
    }

    public function test_reject_api_ownership_and_duplicate_prevention(): void
    {
        $controller = app(ChatRequestController::class);
        $this->actingAs($this->customer, 'api');

        $addRes = $controller->addChatRequest(Request::create('/api/chatRequest/add', 'POST', [
            'astrologer_id' => $this->astrologer->id,
            'chat_duration' => 300,
        ]));
        $requestId = (int) $addRes->getData(true)['request_id'];

        // Wrong astrologer cannot reject
        $this->actingAs($this->otherAstroUser, 'api');
        $unauthReject = $controller->rejectChatRequest(Request::create('/api/chatRequest/reject', 'POST', [
            'requestId' => $requestId,
        ]));
        $this->assertSame(403, $unauthReject->getStatusCode());

        // Authorized astrologer rejects
        $this->fcmEvents = [];
        $this->actingAs($this->astroUser, 'api');
        $rejectRes = $controller->rejectChatRequest(Request::create('/api/chatRequest/reject', 'POST', [
            'requestId' => $requestId,
        ]));
        $this->assertSame(200, $rejectRes->getStatusCode());
        $this->assertSame('Rejected', DB::table('chatrequest')->where('id', $requestId)->value('chatStatus'));

        // Customer notified immediately via FCM
        $custPush = collect($this->fcmEvents)->firstWhere('userId', $this->customer->id);
        $this->assertNotNull($custPush);
        $this->assertSame('Rejected', $custPush['notification']['body']['chatStatus']);
        $this->assertSame($requestId, $custPush['notification']['body']['request_id']);

        // Duplicate rejection prevented (409)
        $dupReject = $controller->rejectChatRequest(Request::create('/api/chatRequest/reject', 'POST', [
            'requestId' => $requestId,
        ]));
        $this->assertSame(409, $dupReject->getStatusCode());
    }
}
