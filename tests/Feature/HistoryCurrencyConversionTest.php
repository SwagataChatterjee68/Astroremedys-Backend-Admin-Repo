<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController;
use App\Models\UserModel\CallRequest;
use App\Models\UserModel\ChatRequest;
use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HistoryCurrencyConversionTest extends TestCase
{
    private User $customerPlus91;
    private User $customer91;
    private User $customerPlus1;
    private User $customerPlus44;
    private User $customerUnknown;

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
        DB::connection('sqlite')->getPdo()->sqliteCreateFunction('CONVERT_TZ', fn ($dt, $from, $to) => $dt, 3);

        $this->createSchema();

        $this->customerPlus91 = User::create(['name' => 'IN +91', 'countryCode' => '+91', 'password' => Hash::make('s')]);
        $this->customer91 = User::create(['name' => 'IN 91', 'countryCode' => '91', 'password' => Hash::make('s')]);
        $this->customerPlus1 = User::create(['name' => 'US +1', 'countryCode' => '+1', 'password' => Hash::make('s')]);
        $this->customerPlus44 = User::create(['name' => 'UK +44', 'countryCode' => '+44', 'password' => Hash::make('s')]);
        $this->customerUnknown = User::create(['name' => 'Unknown', 'countryCode' => '', 'password' => Hash::make('s')]);

        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'walletType', 'value' => 'Money'],
            ['name' => 'InrToCoin', 'value' => '10'],
            ['name' => 'UsdToCoin', 'value' => '800'],
        ]);
        DB::table('flaggroup')->insert(['flagGroupName' => 'Agora', 'isActive' => 1]);

        DB::table('astrologers')->insert([
            'id' => 50,
            'userId' => 999,
            'name' => 'Acharya Test',
            'charge' => 10,
            'isDelete' => 0,
        ]);

        DB::table('chatrequest')->insert([
            'id' => 1,
            'userId' => $this->customerPlus91->id,
            'astrologerId' => 50,
            'chatStatus' => 'Completed',
            'chatRate' => 10,
            'deduction' => 10,
            'deductionFromAstrologer' => 7,
            'totalMin' => 1,
            'inr_usd_conversion_rate' => 80,
            'created_at' => now(),
        ]);

        DB::table('callrequest')->insert([
            'id' => 1,
            'userId' => $this->customerPlus91->id,
            'astrologerId' => 50,
            'callStatus' => 'Completed',
            'callRate' => 10,
            'deduction' => 10,
            'deductionFromAstrologer' => 7,
            'totalMin' => 1,
            'inr_usd_conversion_rate' => 80,
            'created_at' => now(),
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->nullable();
            $t->string('profile')->nullable();
            $t->string('gotra')->nullable();
            $t->string('password')->nullable();
            $t->timestamps();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->string('name')->nullable();
            $t->decimal('charge', 10, 2)->default(10);
            $t->string('allSkill')->nullable();
            $t->string('primarySkill')->nullable();
            $t->string('languageKnown')->nullable();
            $t->string('astrologerCategoryId')->nullable();
            $t->string('astrologer_type')->nullable();
            $t->tinyInteger('isDelete')->default(0);
            $t->timestamps();
        });
        Schema::create('chatrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->string('chatStatus')->nullable();
            $t->decimal('chatRate', 10, 2)->default(0);
            $t->decimal('deduction', 10, 2)->default(0);
            $t->decimal('deductionFromAstrologer', 10, 2)->default(0);
            $t->integer('totalMin')->default(0);
            $t->decimal('inr_usd_conversion_rate', 10, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('callrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->string('callStatus')->nullable();
            $t->decimal('callRate', 10, 2)->default(0);
            $t->decimal('deduction', 10, 2)->default(0);
            $t->decimal('deductionFromAstrologer', 10, 2)->default(0);
            $t->integer('totalMin')->default(0);
            $t->decimal('inr_usd_conversion_rate', 10, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('course_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->unsignedBigInteger('course_id')->nullable();
            $t->string('course_completion_status')->nullable();
        });
        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('course_badge')->nullable();
        });
        Schema::create('blockastrologer', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
        });
        Schema::create('skills', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('languages', function (Blueprint $t) { $t->id(); $t->string('languageName'); });
        Schema::create('astrologer_categories', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('astrologer_types', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('astrologer_availabilities', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('astrologerId'); $t->string('day')->nullable();
            $t->string('fromTime')->nullable(); $t->string('toTime')->nullable();
        });
        Schema::create('astrologer_pujas', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('astrologer_id'); $t->boolean('is_active')->default(true);
        });
        Schema::create('astrologer_consultation_services', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('astrologer_id'); $t->boolean('is_active')->default(true);
        });
        Schema::create('astrologer_reiki_services', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('astrologer_id'); $t->boolean('is_active')->default(true);
        });
        Schema::create('wallettransaction', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('userId'); $t->unsignedBigInteger('orderId')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable(); $t->string('transactionType')->nullable();
            $t->timestamps();
        });
        Schema::create('order_request', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('userId'); $t->integer('totalMin')->nullable();
        });
        Schema::create('user_reviews', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('userId')->nullable(); $t->unsignedBigInteger('astrologerId')->nullable();
            $t->string('user_name')->nullable(); $t->boolean('isActive')->default(true); $t->boolean('isDelete')->default(false);
        });
        Schema::create('user_reports', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('userId'); $t->unsignedBigInteger('astrologerId');
            $t->unsignedBigInteger('reportType');
        });
        Schema::create('report_types', function (Blueprint $t) {
            $t->id(); $t->string('reportImage')->nullable(); $t->string('title')->nullable();
        });
        Schema::create('payment', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('userId');
        });
        Schema::create('puja_orders', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('astrologer_id')->nullable(); $t->unsignedBigInteger('package_id')->nullable();
            $t->unsignedBigInteger('puja_id')->nullable(); $t->unsignedBigInteger('user_id')->nullable();
            $t->string('gotra')->nullable();
        });
        Schema::create('puja_package', function (Blueprint $t) {
            $t->id(); $t->string('title')->nullable(); $t->text('description')->nullable();
        });
        Schema::create('pujas', function (Blueprint $t) {
            $t->id(); $t->string('puja_images')->nullable();
        });
        Schema::create('astrologer_gifts', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('astrologerId'); $t->unsignedBigInteger('userId')->nullable();
        });
        Schema::create('customer_astrologer_free_chats', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->unsignedBigInteger('astrologer_id');
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('userId'); $t->decimal('amount', 10, 2)->default(0);
        });
        Schema::create('astrologer_followers', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('astrologerId'); $t->unsignedBigInteger('userId');
        });
        Schema::create('withdrawrequest', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('astrologerId'); $t->decimal('withdrawAmount', 10, 2)->default(0);
            $t->string('status')->nullable();
        });
        Schema::create('flaggroup', function (Blueprint $t) {
            $t->id(); $t->string('flagGroupName'); $t->boolean('isActive')->default(true);
        });
    }

    public function test_unauthenticated_and_viewer_country_currency_conversion(): void
    {
        // 1. Unauthenticated getAstrologerById -> MUST return INR (10), NOT USD (0.125)
        app('auth')->forgetGuards();
        $ctrl = app(AstrologerController::class);
        $res = $ctrl->getAstrologerById(Request::create('/api/getAstrologerById', 'POST', ['astrologerId' => 50]));
        $this->assertSame(200, $res->getStatusCode());
        $payload = $res->getData(true)['recordList'][0];
        $this->assertEquals(10.0, (float) $payload['chatHistory'][0]['chatRate']);
        $this->assertEquals(10.0, (float) $payload['chatHistory'][0]['deduction']);
        $this->assertEquals(7.0, (float) $payload['chatHistory'][0]['deductionFromAstrologer']);
        $this->assertEquals(10.0, (float) $payload['callHistory'][0]['callRate']);
        $this->assertEquals(10.0, (float) $payload['callHistory'][0]['deduction']);
        $this->assertEquals(7.0, (float) $payload['callHistory'][0]['deductionFromAstrologer']);

        $chat = ChatRequest::find(1);
        $call = CallRequest::find(1);

        // 2. +91 viewer -> INR
        Auth::guard('api')->setUser($this->customerPlus91);
        $this->assertEquals(10.0, (float) $chat->chatRate);
        $this->assertEquals(10.0, (float) $chat->deduction);
        $this->assertEquals(10.0, (float) $call->callRate);
        $this->assertEquals(10.0, (float) $call->deduction);

        // 3. '91' (without +) viewer -> INR
        Auth::guard('api')->setUser($this->customer91);
        $this->assertEquals(10.0, (float) $chat->chatRate);
        $this->assertEquals(10.0, (float) $chat->deduction);
        $this->assertEquals(10.0, (float) $call->callRate);
        $this->assertEquals(10.0, (float) $call->deduction);

        // 4. Unknown / empty countryCode viewer -> INR
        Auth::guard('api')->setUser($this->customerUnknown);
        $this->assertEquals(10.0, (float) $chat->chatRate);
        $this->assertEquals(10.0, (float) $call->callRate);

        // 5. Genuine +1 international viewer -> USD (10 / 80 = 0.125)
        Auth::guard('api')->setUser($this->customerPlus1);
        $this->assertEquals(0.125, (float) $chat->chatRate);
        $this->assertEquals(0.125, (float) $chat->deduction);
        $this->assertEquals(0.125, (float) $call->callRate);
        $this->assertEquals(0.125, (float) $call->deduction);

        // 6. Other verified international (+44) -> USD (0.125)
        Auth::guard('api')->setUser($this->customerPlus44);
        $this->assertEquals(0.125, (float) $chat->chatRate);
        $this->assertEquals(0.125, (float) $call->callRate);

        // 7. Coin wallet behavior preserved (10 INR * 10 = 100 coins; 0.125 USD * 800 = 100 coins)
        DB::table('systemflag')->where('name', 'walletType')->update(['value' => 'Coin']);
        Auth::guard('api')->setUser($this->customerPlus91);
        $this->assertEquals(100.0, (float) $chat->deduction);
        $this->assertEquals(100.0, (float) $call->deduction);
        Auth::guard('api')->setUser($this->customerPlus1);
        $this->assertEquals(100.0, (float) $chat->deduction);
        $this->assertEquals(100.0, (float) $call->deduction);

        // 8. Stored DB records remain completely unchanged
        $rawChat = DB::table('chatrequest')->where('id', 1)->first();
        $rawCall = DB::table('callrequest')->where('id', 1)->first();
        $this->assertEquals(10.0, (float) $rawChat->deduction);
        $this->assertEquals(7.0, (float) $rawChat->deductionFromAstrologer);
        $this->assertEquals(10.0, (float) $rawCall->deduction);
        $this->assertEquals(7.0, (float) $rawCall->deductionFromAstrologer);
    }
}

