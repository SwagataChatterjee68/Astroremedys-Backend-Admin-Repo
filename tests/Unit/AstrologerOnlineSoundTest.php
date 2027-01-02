<?php

namespace Tests\Unit;

use App\services\FCMService;
use App\Services\AstrologerOnlineNotifier;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AstrologerOnlineSoundTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'cache.stores.notification_cooldown' => ['driver' => 'array'],
            'astrologer_online.enabled' => true,
            'astrologer_online.live_enabled' => true,
            'astrologer_online.device_fanout' => false,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('astrologers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('displayName')->nullable();
            $table->string('profileImage')->nullable();
            $table->string('chatStatus')->default('Online');
            $table->string('callStatus')->default('Online');
            $table->boolean('isActive')->default(true);
            $table->boolean('isDelete')->default(false);
            $table->boolean('isVerified')->default(true);
        });

        DB::table('astrologers')->insert([
            'id' => 101,
            'name' => 'Pandit Test',
            'displayName' => 'Pandit Test',
            'chatStatus' => 'Online',
            'callStatus' => 'Online',
            'isActive' => 1,
            'isDelete' => 0,
            'isVerified' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        AstrologerOnlineNotifier::$topicSender = null;
        parent::tearDown();
    }

    public function test_other_notifications_still_keep_app_sound(): void
    {
        $payload = FCMService::buildMessage('tok-1', [
            'title' => 'Incoming call',
            'body' => ['notificationType' => 2, 'description' => 'Call'],
        ], 'high_importance_channel');

        $this->assertSame('app_sound', $payload['message']['android']['notification']['sound']);
        $this->assertSame('app_sound.wav', $payload['message']['apns']['payload']['aps']['sound']);
    }

    public function test_online_and_live_notifications_use_single_default_sound(): void
    {
        $captured = [];
        AstrologerOnlineNotifier::$topicSender = function (string $topic, array $notification) use (&$captured) {
            $fcmPayload = FCMService::buildTopicMessage($topic, $notification, 'high_importance_channel');
            $captured[] = $fcmPayload;
            return ['ok' => true, 'message_id' => 'msg-1'];
        };

        AstrologerOnlineNotifier::broadcast(101, 'jwt');
        AstrologerOnlineNotifier::broadcastLive(101, 'chan-101');

        $this->assertCount(2, $captured);
        foreach ($captured as $msg) {
            $this->assertSame('default', $msg['message']['android']['notification']['sound']);
            $this->assertSame('default', $msg['message']['apns']['payload']['aps']['sound']);
        }
    }
}
