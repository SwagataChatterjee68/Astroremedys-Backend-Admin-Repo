<?php

namespace Tests\Feature;

use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/** Customers see and delete only their own earlier Kundli matches. */
class KundaliMatchingListTest extends TestCase
{
    private const COUPLE = ['boyName' => 'Ravi', 'boyBirthDate' => '2000-06-21', 'boyBirthTime' => '13:09', 'boyBirthPlace' => 'Howrah', 'girlName' => 'Asha', 'girlBirthDate' => '2002-11-21', 'girlBirthTime' => '20:30', 'girlBirthPlace' => 'Howrah'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'jwt.secret' => str_repeat('k', 64)]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        foreach ([
            'users' => ['name', 'contactNo', 'countryCode', 'deleted_at'],
            'kundali_matchings' => [...array_keys(self::COUPLE), 'isDelete', 'createdBy', 'modifiedBy'],
            'kundalis' => ['name', 'gender', 'birthDate', 'birthTime', 'birthPlace', 'forMatch', 'createdBy', 'user_id'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $c) {
                    $t->string($c)->nullable();
                }
                $t->timestamps();
            });
        }
        DB::table('users')->insert([['id' => 1, 'contactNo' => '901', 'countryCode' => '+91'], ['id' => 2, 'contactNo' => '902', 'countryCode' => '+91']]);
        foreach ([[10, 1, []], [11, 1, []], [12, 1, ['boyName' => 'Raj']], [13, 2, ['boyName' => 'Private']], [14, 1, ['boyName' => 'Hidden', 'isDelete' => 1]]] as [$id, $owner, $changes]) {
            DB::table('kundali_matchings')->insert(['id' => $id, 'createdBy' => $owner, ...self::COUPLE, 'isDelete' => 0, ...$changes]);
        }
        foreach ([[20, 1, 'Ravi', 'Male', '2000-06-21', '13:09:00'], [21, 1, 'Asha', 'Female', '2002-11-21', '20:30:00'], [22, 2, 'Raj', 'Male', '2000-06-21', '13:09:00']] as [$id, $owner, $name, $gender, $date, $time]) {
            DB::table('kundalis')->insert(['id' => $id, 'createdBy' => $owner, 'user_id' => $owner, 'name' => $name, 'gender' => $gender, 'birthDate' => $date, 'birthTime' => $time, 'birthPlace' => 'Howrah', 'forMatch' => '1']);
        }
    }

    private function send(string $path, int $userId, array $data = [])
    {
        return $this->postJson("/api/$path", $data, ['Authorization' => 'Bearer ' . JWTAuth::fromUser(User::find($userId))]);
    }

    public function test_only_own_matches_are_listed_once_with_their_kundlis(): void
    {
        $matches = $this->send('my-kundali-matchings', 1)->assertOk()->json('recordList');

        $this->assertSame([12, 11], array_column($matches, 'matching_id'));
        $this->assertSame(['Raj', 'Ravi'], array_column($matches, 'boy_name'));
        $this->assertSame('21-06-2000', $matches[1]['boy_birth_date']);
        $this->assertSame([20, 21], [$matches[1]['male_kundli_id'], $matches[1]['female_kundli_id']]);
        $this->assertNull($matches[0]['male_kundli_id']); // somebody else's Raj is not used
    }

    public function test_deleting_hides_the_match_and_its_repeats_but_keeps_the_rows(): void
    {
        $this->send('my-kundali-matchings/delete', 1, ['matching_id' => 11])->assertOk();
        $this->assertSame([12], array_column($this->send('my-kundali-matchings', 1)->json('recordList'), 'matching_id'));
        $this->assertSame(5, DB::table('kundali_matchings')->count());

        $this->send('my-kundali-matchings/delete', 1, ['matching_id' => 13])->assertNotFound(); // another customer's
        $this->assertSame([13], array_column($this->send('my-kundali-matchings', 2)->json('recordList'), 'matching_id'));
    }

    public function test_login_is_required(): void
    {
        $this->postJson('/api/my-kundali-matchings')->assertUnauthorized();
        $this->postJson('/api/my-kundali-matchings/delete', ['matching_id' => 11])->assertUnauthorized();
    }
}
