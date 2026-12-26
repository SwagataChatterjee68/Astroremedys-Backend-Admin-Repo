<?php

namespace Tests\Feature;

use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class KundaliMatchingPdfTest extends TestCase
{
    private string $publicDir;

    protected function setUp(): void
    {
        parent::setUp();

        // Creates tables: only ever run against the in-memory database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        config(['cache.default' => 'array', 'filesystems.r2_enabled' => false, 'jwt.secret' => str_repeat('k', 40)]);
        config(['services.jyotisham.api_key' => 'test']);

        $this->publicDir = sys_get_temp_dir() . '/matching_pdf_' . uniqid();
        File::makeDirectory($this->publicDir);
        $this->app->usePublicPath($this->publicDir);

        $tables = [
            'users' => ['name', 'contactNo', 'countryCode', 'deleted_at'],
            'systemflag' => ['name', 'value'],
            'pages' => ['isActive'],
            'kundalis' => ['user_id', 'name', 'gender', 'birthDate', 'birthTime', 'birthPlace', 'latitude', 'longitude', 'timezone', 'forMatch', 'createdBy', 'modifiedBy'],
            'kundali_matchings' => ['boyName', 'girlName', 'createdBy'],
            'wallettransaction' => ['userId', 'amount', 'isCredit', 'transactionType'],
            'wallet_ledger' => ['user_id', 'transaction_ref', 'transaction_type', 'direction', 'funding_source', 'amount', 'balance_before', 'balance_after', 'service_type', 'reference_id', 'description'],
        ];
        foreach ($tables as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $column) {
                    $t->string($column)->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::table('users', function (Blueprint $t) {
            $t->integer('isActive')->default(1);
            $t->integer('isDelete')->default(0);
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->string('userId');
            foreach (['amount', 'customer_funded_balance', 'cashback_balance'] as $column) {
                $t->decimal($column, 12, 2)->default(0);
            }
            $t->string('modifiedBy')->nullable();
            $t->timestamps();
        });

        DB::table('users')->insert([['id' => 1, 'name' => 'Asha'], ['id' => 2, 'name' => 'Other']]);
        DB::table('user_wallets')->insert(['userId' => 1, 'amount' => 300, 'customer_funded_balance' => 290, 'cashback_balance' => 10]);
        $person = ['user_id' => 1, 'birthDate' => '1990-05-14', 'birthTime' => '10:20', 'birthPlace' => 'Pune', 'latitude' => '18.5', 'longitude' => '73.8', 'timezone' => '5.5'];
        DB::table('kundalis')->insert([$person + ['id' => 11, 'name' => 'Ravi'], $person + ['id' => 12, 'name' => 'Meera']]);
        DB::table('kundali_matchings')->insert([
            ['id' => 5, 'boyName' => 'Ravi', 'girlName' => 'Meera', 'createdBy' => 1],
            ['id' => 6, 'boyName' => 'Private', 'girlName' => 'Person', 'createdBy' => 2],
        ]);

        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['status' => 200, 'response' => ['score' => 20, 'bot_response' => 'Good match']])]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicDir);
        parent::tearDown();
    }

    private function api(string $path, array $body = [], int $userId = 1)
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . JWTAuth::fromUser(User::find($userId))])->postJson($path, $body);
    }

    public function test_paid_matching_reports_are_listed_for_their_owner_only(): void
    {
        $ids = ['male_kundli_id' => 11, 'female_kundli_id' => 12];
        $first = $this->api('/api/KundaliMatching/pdf', $ids + ['matching_id' => 5, 'language' => 'hi'])->assertOk()->json('pdf_url');
        $second = $this->api('/api/KundaliMatching/pdf', $ids + ['matching_id' => 6, 'language' => 'en'])->assertOk()->json('pdf_url');
        $this->assertStringStartsWith('%PDF', file_get_contents($this->publicDir . '/storage/uploads/' . basename($first)));
        $this->assertSame(3, DB::table('wallet_ledger')->count()); // the first one was paid partly with cashback
        DB::table('wallet_ledger')->insert(['user_id' => 1, 'transaction_ref' => 'kundali_matching_pdf_5_65a1b2c3.123:cust', 'direction' => 'debit', 'service_type' => 'kundali_matching_pdf', 'reference_id' => 5]);

        $pdfs = $this->api('/api/my-kundali-matching-pdfs')->assertOk()->json('recordList');
        $this->assertSame([$second, $first], array_column($pdfs, 'pdf_url'));
        $this->assertSame(['en', 'hi'], array_column($pdfs, 'language'));
        $this->assertSame([null, 'Ravi & Meera'], array_column($pdfs, 'name')); // never another customer's names

        $this->assertSame([], $this->api('/api/my-kundali-matching-pdfs', [], 2)->assertOk()->json('recordList'));
    }

    public function test_list_needs_a_login(): void
    {
        $this->postJson('/api/my-kundali-matching-pdfs')->assertStatus(401);
    }
}
