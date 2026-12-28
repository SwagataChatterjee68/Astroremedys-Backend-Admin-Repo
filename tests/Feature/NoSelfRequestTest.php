<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\ChatRequestController;
use App\Models\UserModel\User;
use App\Services\AstrologerOnlineNotifier;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Ending or cancelling frees the astrologer without the server calling its own API. */
class NoSelfRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'astrologer_online.enabled' => false]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        foreach ([
            'users' => ['name', 'contactNo', 'countryCode', 'deleted_at'],
            'astrologers' => ['userId', 'name', 'chatStatus', 'chatWaitTime', 'callStatus', 'callWaitTime'],
            'chatrequest' => ['userId', 'astrologerId', 'chatStatus'],
            'user_device_details' => ['userId', 'isActive', 'fcmToken', 'subscription_id', 'subscription_id_web'],
            'systemflag' => ['name', 'value'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $c) {
                    $t->string($c)->nullable();
                }
                $t->timestamps();
            });
        }
        DB::table('users')->insert([['id' => 1, 'contactNo' => '900', 'countryCode' => '+91'], ['id' => 3, 'contactNo' => '902', 'countryCode' => '+91']]);
        DB::table('astrologers')->insert([
            ['id' => 7, 'userId' => 2, 'name' => 'Guru', 'chatStatus' => 'Busy', 'chatWaitTime' => '5', 'callStatus' => 'Busy', 'callWaitTime' => '5'],
            ['id' => 8, 'userId' => 4, 'name' => 'Other', 'chatStatus' => 'Busy', 'chatWaitTime' => '5', 'callStatus' => 'Busy', 'callWaitTime' => '5'],
        ]);
        Http::fake();
    }

    private function as(int $userId, array $data): Request
    {
        $user = User::find($userId);
        Auth::guard('api')->setUser($user);
        $request = new Request($data);
        $request->attributes->set('authenticated_user', $user);

        return $request;
    }

    private function availability(int $id): array
    {
        return array_values((array) DB::table('astrologers')->where('id', $id)->first(['chatStatus', 'chatWaitTime', 'callStatus', 'callWaitTime']));
    }

    public function test_only_this_astrologer_becomes_available_and_nothing_is_sent(): void
    {
        AstrologerOnlineNotifier::markAvailable(new Request(), 7);
        $this->assertSame(['Online', null, 'Online', null], $this->availability(7));
        $this->assertSame(['Busy', '5', 'Busy', '5'], $this->availability(8));
        Http::assertNothingSent();
    }

    public function test_a_status_problem_does_not_stop_the_caller(): void
    {
        Schema::drop('astrologers');
        AstrologerOnlineNotifier::markAvailable(new Request(), 7);
        $this->assertTrue(true);
    }

    public function test_customer_cancels_a_chat_request(): void
    {
        DB::table('chatrequest')->insert(['id' => 5, 'userId' => 1, 'astrologerId' => 7, 'chatStatus' => 'Pending']);
        $response = app(ChatRequestController::class)->rejectChatRequestFromCustomer($this->as(1, ['chatId' => 5]));
        $this->assertSame(200, $response->status(), $response->content());
        $this->assertSame(['Online', null, 'Online', null], $this->availability(7));
        Http::assertNothingSent();
    }
}
