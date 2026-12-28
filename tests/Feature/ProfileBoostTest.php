<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\PujaController;
use App\Models\ProfileBoost;
use App\Models\ProfileBoosted;
use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/** An astrologer can boost their profile and see their boost history. */
class ProfileBoostTest extends TestCase
{
    public function test_boost_and_history_work(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'jwt.secret' => str_repeat('k', 64)]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        $commissions = ['chat_commission', 'call_commission', 'video_call_commission'];
        foreach ([
            'users' => ['name', 'contactNo', 'countryCode', 'deleted_at'],
            'astrologers' => ['userId'],
            (new ProfileBoost)->getTable() => ['profile_boost', ...$commissions],
            (new ProfileBoosted)->getTable() => ['astrologer_id', 'boosted_datetime', ...$commissions],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $c) {
                    $t->string($c)->nullable();
                }
                $t->timestamps();
            });
        }
        DB::table('users')->insert([['id' => 2, 'contactNo' => '901', 'countryCode' => '+91'], ['id' => 3, 'contactNo' => '902', 'countryCode' => '+91'], ['id' => 4, 'contactNo' => '903', 'countryCode' => '+91']]);
        DB::table('astrologers')->insert([['id' => 7, 'userId' => 2], ['id' => 8, 'userId' => 3]]);
        DB::table((new ProfileBoost)->getTable())->insert(['profile_boost' => 5, 'chat_commission' => 10, 'call_commission' => 10, 'video_call_commission' => 10]);
        $request = fn (int $userId = 2) => Request::create('/api/boostProfile', 'POST', ['astrologer_id' => 7, 'token' => JWTAuth::fromUser(User::find($userId))]);

        $boost = app(PujaController::class)->boostProfile($request());
        $this->assertSame(200, $boost->status(), $boost->content());
        $this->assertSame(400, app(PujaController::class)->boostProfile($request())->status()); // once in 24 hours
        $history = app(PujaController::class)->Profileboosthistory($request());
        $this->assertSame(200, $history->status(), $history->content());
        $this->assertCount(1, $history->getData(true)['recordList']);

        // Everybody above and below sends astrologer_id 7; only the login decides.
        $this->assertSame(200, app(PujaController::class)->boostProfile($request(3))->status());
        $this->assertEquals([7, 8], ProfileBoosted::orderBy('id')->pluck('astrologer_id')->all());
        $this->assertSame(4, app(PujaController::class)->getProfileboost($request(3))->getData(true)['recordList']['remaining_boost']);
        foreach (['getProfileboost', 'boostProfile', 'Profileboosthistory'] as $method) {
            $this->assertSame(403, app(PujaController::class)->{$method}($request(4))->status()); // customer
            $this->assertSame(401, app(PujaController::class)->{$method}(new Request(['astrologer_id' => 7]))->status());
        }
    }
}
