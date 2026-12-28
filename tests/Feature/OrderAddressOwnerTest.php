<?php

namespace Tests\Feature;

use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/** An address is always saved in the account that is logged in. */
class OrderAddressOwnerTest extends TestCase
{
    private const ADDRESS = ['name' => 'Asha', 'gotra' => 'Kashyap', 'phoneNumber' => '9800000001', 'locality' => 'Salt Lake', 'landmark' => 'Park', 'city' => 'Kolkata', 'pincode' => '700001'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        $tables = [
            'users' => 'name,contactNo,countryCode,password,gotra',
            'astrologers' => 'userId',
            'order_addresses' => 'userId,name,gotra,phoneNumber,email,phoneNumber2,flatNo,locality,landmark,city,state,country,city_state_country,pincode,createdBy,modifiedBy,countryCode,alternateCountryCode',
        ];
        foreach ($tables as $name => $columns) {
            Schema::create($name, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    $t->text($c)->nullable();
                }
                $t->integer('isActive')->default(1);
                $t->integer('isDelete')->default(0);
                $t->timestamp('deleted_at')->nullable();
                $t->timestamps();
            });
        }
        DB::table('users')->insert([['id' => 1, 'name' => 'Asha', 'gotra' => null], ['id' => 2, 'name' => 'Ravi', 'gotra' => 'Bharadwaj']]);
    }

    private function login(int $userId): self
    {
        return $this->withHeader('Authorization', 'Bearer ' . JWTAuth::fromUser(User::find($userId)));
    }

    public function test_nothing_is_saved_without_a_login(): void
    {
        foreach (['userId', 'user_id', 'id'] as $key) {
            $this->postJson('/api/orderAddress/add', self::ADDRESS + [$key => 2])->assertStatus(401);
        }
        $this->withHeader('Authorization', 'Bearer wrong')->postJson('/api/orderAddress/add', self::ADDRESS + ['userId' => 2])->assertStatus(401);
        $this->assertSame(0, DB::table('order_addresses')->count());
        $this->assertSame('Bharadwaj', DB::table('users')->where('id', 2)->value('gotra'));
    }

    public function test_another_customers_id_in_the_request_is_ignored(): void
    {
        $this->login(1)->postJson('/api/orderAddress/add', self::ADDRESS + ['userId' => 2, 'id' => 2])->assertOk();
        $this->assertEquals([1], DB::table('order_addresses')->pluck('userId')->all());
        $this->assertSame(['Kashyap', 'Bharadwaj'], DB::table('users')->orderBy('id')->pluck('gotra')->all());
    }

    public function test_app_and_website_forms_still_work(): void
    {
        // The app sends its login in the header, the website sends it in the address of the request
        $this->login(1)->postJson('/api/orderAddress/add', self::ADDRESS + ['userId' => 1])->assertOk()->assertJsonPath('recordList.name', 'Asha');
        $this->flushHeaders();
        $token = JWTAuth::fromUser(User::find(1));
        $this->post('/api/orderAddress/add?token=' . $token, self::ADDRESS + ['id' => 1, 'userId' => 1])->assertOk();
        $this->assertSame(2, DB::table('order_addresses')->where('userId', 1)->count());

        $address = (int) DB::table('order_addresses')->value('id');
        $this->login(1)->postJson("/api/orderAddress/update/$address", ['city' => 'Delhi'])->assertOk();
    }

    public function test_another_customers_address_can_not_be_changed(): void
    {
        $address = DB::table('order_addresses')->insertGetId(['userId' => 2, 'city' => 'Pune']);
        $this->login(1)->postJson("/api/orderAddress/update/$address", ['city' => 'Delhi', 'userId' => 2])->assertStatus(403);
        $this->assertSame('Pune', DB::table('order_addresses')->value('city'));
    }
}
