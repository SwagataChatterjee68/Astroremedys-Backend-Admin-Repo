<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController;
use App\Models\UserModel\User;
use App\Services\AstrologerOnlineNotifier;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Customers hear once that an astrologer is online, not every time the astrologer app is reopened. */
class AstrologerOnlineOnceTest extends TestCase
{
    private int $devicePushes = 0;
    private int $topicPushes = 0;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array',
            'cache.stores.notification_cooldown' => ['driver' => 'file', 'path' => sys_get_temp_dir() . '/astro_cooldown_' . getmypid()],
            'astrologer_online.enabled' => true, 'astrologer_online.live_enabled' => true, 'astrologer_online.notify_on_resume' => true,
            'astrologer_online.resume_after_minutes' => 360, 'astrologer_online.cooldown_minutes' => 30, 'astrologer_online.device_fanout' => true,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        foreach ([
            'users' => ['name', 'contactNo', 'deleted_at'],
            'astrologers' => ['userId', 'name', 'displayName', 'profileImage', 'chatStatus', 'callStatus', 'isActive', 'isDelete', 'isVerified', 'last_seen_at'],
            'user_roles' => ['userId', 'roleId'],
            'user_device_details' => ['userId', 'isActive', 'fcmToken'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $c) {
                    $t->string($c)->nullable();
                }
                $t->timestamps();
            });
        }
        DB::table('users')->insert(['id' => 2, 'name' => 'Guru']);
        DB::table('astrologers')->insert(['id' => 7, 'userId' => '2', 'name' => 'Guru', 'chatStatus' => 'Online', 'callStatus' => 'Online', 'isActive' => '1', 'isDelete' => '0', 'isVerified' => '1']);
        DB::table('user_roles')->insert(['userId' => '5', 'roleId' => '3']);
        DB::table('user_device_details')->insert(['userId' => '5', 'isActive' => '1', 'fcmToken' => 'phone-5']);

        Redis::shouldReceive('connection')->andThrow(new \RuntimeException('Redis down'));
        Cache::store('notification_cooldown')->flush();
        AstrologerOnlineNotifier::$deviceSender = function ($devices) {
            $this->devicePushes += count($devices);
        };
        AstrologerOnlineNotifier::$topicSender = function () {
            $this->topicPushes++;
            return ['ok' => true];
        };
    }

    protected function tearDown(): void
    {
        AstrologerOnlineNotifier::$deviceSender = null;
        AstrologerOnlineNotifier::$topicSender = null;
        Cache::store('notification_cooldown')->flush();
        parent::tearDown();
    }

    private function heartbeatAfter(int $minutes): void
    {
        DB::table('astrologers')->where('id', 7)->update(['last_seen_at' => now()->subMinutes($minutes)->toDateTimeString()]);
        $user = User::find(2);
        Auth::guard('api')->setUser($user);
        $request = new Request();
        $request->attributes->set('authenticated_user', $user);
        $response = app(AstrologerController::class)->heartbeat($request);
        $this->assertSame(200, $response->status(), $response->content());
    }

    public function test_opening_after_a_long_break_notifies_each_phone_once(): void
    {
        $this->heartbeatAfter(600);
        $this->assertSame([1, 0], [$this->devicePushes, $this->topicPushes]);
    }

    public function test_reopening_soon_sends_nothing(): void
    {
        foreach ([1, 4, 35, 120, 350] as $minutes) {
            $this->heartbeatAfter($minutes);
        }
        $this->assertSame([0, 0], [$this->devicePushes, $this->topicPushes]);
    }

    public function test_clearing_the_website_cache_does_not_end_the_cooldown(): void
    {
        AstrologerOnlineNotifier::broadcast(7);
        Cache::flush();
        AstrologerOnlineNotifier::broadcast(7);
        $this->assertSame(1, $this->devicePushes);
    }

    public function test_live_push_also_goes_one_way_and_topic_is_used_when_devices_are_off(): void
    {
        AstrologerOnlineNotifier::broadcastLive(7);
        $this->assertSame([1, 0], [$this->devicePushes, $this->topicPushes]);
        config(['astrologer_online.device_fanout' => false]);
        AstrologerOnlineNotifier::broadcast(7);
        $this->assertSame([1, 1], [$this->devicePushes, $this->topicPushes]);
    }
}
