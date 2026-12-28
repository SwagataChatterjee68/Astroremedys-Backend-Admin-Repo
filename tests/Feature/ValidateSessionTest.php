<?php

namespace Tests\Feature;

use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/** The app start check always answers in JSON and only ever returns the logged-in customer. */
class ValidateSessionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'jwt.secret' => str_repeat('k', 64)]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        foreach ([
            'users' => ['name', 'contactNo', 'countryCode', 'country', 'profile', 'isProfileComplete', 'deleted_at'],
            'astrologers' => ['userId', 'countryCode'],
            'user_wallets' => ['userId', 'amount'],
            'user_roles' => ['userId', 'roleId'],
            'systemflag' => ['name', 'value', 'valueType'],
            'chatrequest' => ['userId', 'chatStatus'],
            'callrequest' => ['userId', 'callStatus'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $c) {
                    $t->string($c)->nullable();
                }
                $t->timestamps();
            });
        }
        DB::table('users')->insert([['id' => 1, 'name' => 'Asha', 'contactNo' => '901', 'countryCode' => '+91'], ['id' => 2, 'name' => 'Other', 'contactNo' => '902', 'countryCode' => '+91']]);
        DB::table('user_wallets')->insert([['userId' => 1, 'amount' => 50], ['userId' => 2, 'amount' => 999]]);
        DB::table('systemflag')->insert(['name' => 'FirstFreeChat', 'value' => '1']);
    }

    private function validateSession(?string $token, $id)
    {
        return $this->postJson('/api/validateSession', ['id' => $id], $token === null ? [] : ['Authorization' => "Bearer $token"]);
    }

    public function test_the_logged_in_customer_is_returned_whatever_id_is_sent(): void
    {
        $token = JWTAuth::fromUser(User::find(1));
        foreach ([1, 2, null] as $id) {
            $this->validateSession($token, $id)->assertOk()
                ->assertJsonPath('status', 200)
                ->assertJsonPath('recordList.id', 1)
                ->assertJsonPath('recordList.totalWalletAmount', 50);
        }
    }

    public function test_without_a_usable_login_the_app_is_told_to_log_in_again(): void
    {
        $this->validateSession(null, 2)->assertStatus(401)->assertJsonPath('status', 401)->assertJsonMissingPath('recordList');
        $this->validateSession('', 2)->assertStatus(401);
        $this->validateSession('not-a-token', 2)->assertStatus(401)->assertJsonPath('status', 401);
    }

    public function test_an_expired_login_must_log_in_again(): void
    {
        $token = JWTAuth::fromUser(User::find(1));
        $this->travel(31)->days();
        $this->validateSession($token, 1)->assertStatus(401)->assertJsonPath('status', 401);
    }

    public function test_a_deleted_customer_must_log_in_again(): void
    {
        $token = JWTAuth::fromUser(User::find(1));
        DB::table('users')->where('id', 1)->update(['deleted_at' => now()]);
        $this->validateSession($token, 1)->assertStatus(401)->assertJsonPath('status', 401);
    }

    public function test_a_server_problem_is_also_answered_in_json(): void
    {
        $token = JWTAuth::fromUser(User::find(1));
        Schema::drop('user_wallets');
        $this->validateSession($token, 1)->assertStatus(500)->assertJsonPath('status', 500);
    }
}
