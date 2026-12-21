<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController;
use App\Http\Controllers\API\Astrologer\WalletController;
use App\Http\Controllers\API\Astrologer\WithDrawController;
use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SessionWiseWalletHistoryTest extends TestCase
{
    private User $customer;
    private User $astroUser;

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

        $this->createSchema();

        $this->customer = User::create([
            'name' => 'Rekha Chatterjee',
            'contactNo' => '9800000301',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->astroUser = User::create([
            'name' => 'Rani Chatterjee',
            'contactNo' => '9800000302',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        DB::table('systemflag')->insert([
            ['name' => 'currencySymbol', 'value' => '₹'],
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'walletType', 'value' => 'Money'],
        ]);

        DB::table('astrologers')->insert([
            'id' => 130,
            'userId' => $this->astroUser->id,
            'name' => 'Rani Chatterjee',
            'contactNo' => '9800000302',
            'charge' => 20,
            'isDelete' => 0,
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->astroUser->id, 'amount' => 147.00],
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->nullable();
            $t->string('country')->nullable();
            $t->string('profile')->nullable();
            $t->string('password')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('value')->nullable();
        });
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('displayName')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('profileImage')->nullable();
            $t->decimal('charge', 10, 2)->default(0);
            $t->tinyInteger('isDelete')->default(0);
            $t->timestamps();
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->unsignedBigInteger('modifiedBy')->nullable();
        });
        Schema::create('callrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->string('callStatus')->default('Completed');
            $t->integer('call_type')->default(10);
            $t->decimal('callRate', 10, 2)->default(20);
            $t->decimal('rate_per_minute', 10, 2)->default(20);
            $t->integer('billed_minutes')->default(0);
            $t->integer('totalMin')->default(0);
            $t->timestamp('call_started_at')->nullable();
            $t->timestamp('call_ended_at')->nullable();
            $t->timestamps();
        });
        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->string('orderType')->nullable();
            $t->string('orderStatus')->nullable();
            $t->unsignedBigInteger('chatId')->nullable();
            $t->integer('totalMin')->default(0);
            $t->timestamps();
        });
        Schema::create('wallettransaction', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->boolean('isCredit')->default(true);
            $t->string('transactionType')->nullable();
            $t->unsignedBigInteger('orderId')->nullable();
            $t->unsignedBigInteger('callId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->timestamps();
        });
        Schema::create('payment', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->string('paymentStatus')->nullable();
            $t->string('paymentMode')->nullable();
            $t->timestamps();
        });
        Schema::create('withdrawrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId');
            $t->decimal('withdrawAmount', 10, 2)->default(0);
            $t->string('status')->default('Pending');
            $t->timestamps();
        });
    }

    public function test_session_wise_grouping_for_calls_videocalls_chats_gifts_and_pagination(): void
    {
        // Call #770: 3 mins -> three ₹14 credits = one ₹42 entry
        DB::table('callrequest')->insert([
            'id' => 770, 'userId' => $this->customer->id, 'astrologerId' => 130,
            'callStatus' => 'Completed', 'call_type' => 10, 'totalMin' => 3, 'billed_minutes' => 3,
            'created_at' => '2026-12-04 21:43:38', 'updated_at' => '2026-12-04 21:46:00',
        ]);
        // Call #769: 2 mins -> two ₹14 credits = one ₹28 entry
        DB::table('callrequest')->insert([
            'id' => 769, 'userId' => $this->customer->id, 'astrologerId' => 130,
            'callStatus' => 'Completed', 'call_type' => 10, 'totalMin' => 2, 'billed_minutes' => 2,
            'created_at' => '2026-12-04 21:23:57', 'updated_at' => '2026-12-04 21:25:36',
        ]);
        // Call #771: 1 min -> one ₹14 entry
        DB::table('callrequest')->insert([
            'id' => 771, 'userId' => $this->customer->id, 'astrologerId' => 130,
            'callStatus' => 'Completed', 'call_type' => 10, 'totalMin' => 1, 'billed_minutes' => 1,
            'created_at' => '2026-12-04 22:40:19', 'updated_at' => '2026-12-04 22:40:58',
        ]);
        // VideoCall #785: 1 min -> separate from Audio Call
        DB::table('callrequest')->insert([
            'id' => 785, 'userId' => $this->customer->id, 'astrologerId' => 130,
            'callStatus' => 'Completed', 'call_type' => 11, 'totalMin' => 1, 'billed_minutes' => 1,
            'created_at' => '2026-12-05 09:00:00', 'updated_at' => '2026-12-05 09:01:00',
        ]);

        // Chat #564 (order 784): 2 mins -> ₹14
        $orderId = DB::table('order_request')->insertGetId([
            'id' => 784, 'userId' => $this->customer->id, 'orderType' => 'chat',
            'orderStatus' => 'Complete', 'chatId' => 564, 'totalMin' => 2,
        ]);

        DB::table('wallettransaction')->insert([
            // Call #769 (2 credits)
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Call', 'callId' => 769, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-04 21:24:17'],
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Call', 'callId' => 769, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-04 21:25:19'],
            // Call #770 (3 credits)
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Call', 'callId' => 770, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-04 21:43:57'],
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Call', 'callId' => 770, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-04 21:44:59'],
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Call', 'callId' => 770, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-04 21:45:58'],
            // Call #771 (1 credit)
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Call', 'callId' => 771, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-04 22:40:53'],
            // VideoCall #785 (1 credit)
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'VideoCall', 'callId' => 785, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-05 09:00:30'],
            // Chat #564 (1 credit)
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Chat', 'callId' => null, 'orderId' => $orderId, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-05 13:09:27'],
            // Genuine Gift (separate)
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Gift', 'callId' => null, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-05 13:15:00'],
            // Other type (aiChat) preserved untouched
            ['userId' => $this->astroUser->id, 'amount' => 21, 'isCredit' => 1, 'transactionType' => 'aiChat', 'callId' => null, 'orderId' => null, 'astrologerId' => 130, 'createdBy' => $this->customer->id, 'created_at' => '2026-12-05 13:20:00'],
        ]);

        // Ambiguous historical rows with NULL callId must NOT be merged
        DB::table('callrequest')->insert([
            [
                'id' => 790, 'userId' => $this->customer->id, 'astrologerId' => 130, 'callStatus' => 'Completed',
                'call_type' => 10, 'callRate' => 20, 'rate_per_minute' => 20, 'totalMin' => 1, 'billed_minutes' => 1,
                'call_started_at' => '2026-12-03 10:00:00', 'call_ended_at' => '2026-12-03 10:02:00',
                'created_at' => '2026-12-03 10:00:00', 'updated_at' => '2026-12-03 10:02:00',
            ],
            [
                'id' => 791, 'userId' => $this->customer->id, 'astrologerId' => 130, 'callStatus' => 'Completed',
                'call_type' => 10, 'callRate' => 20, 'rate_per_minute' => 20, 'totalMin' => 1, 'billed_minutes' => 1,
                'call_started_at' => '2026-12-03 10:00:00', 'call_ended_at' => '2026-12-03 10:02:00',
                'created_at' => '2026-12-03 10:00:00', 'updated_at' => '2026-12-03 10:02:00',
            ],
        ]);
        DB::table('wallettransaction')->insert([
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Call', 'callId' => null, 'astrologerId' => 130, 'created_at' => '2026-12-03 10:00:20'],
            ['userId' => $this->astroUser->id, 'amount' => 14, 'isCredit' => 1, 'transactionType' => 'Call', 'callId' => null, 'astrologerId' => 130, 'created_at' => '2026-12-03 10:01:20'],
        ]);

        $this->actingAs($this->astroUser, 'api');
        $withdrawCtrl = app(WithDrawController::class);

        $res = $withdrawCtrl->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', ['astrologerId' => 130]))->getData(true);
        $this->assertSame(200, $res['status']);
        $rows = collect($res['recordList']['walletTransaction']);

        // Total grouped rows: Call 770 (1), Call 769 (1), Call 771 (1), VideoCall 785 (1), Chat 564 (1), Gift (1), aiChat (1), 2 ambiguous Calls (2) = 9
        $this->assertCount(9, $rows);
        $this->assertSame(9, $res['recordList']['walletTransactionTotal']);

        // Call #770 = ₹42, 3 min
        $c770 = $rows->firstWhere('callId', 770);
        $this->assertEquals(42.0, $c770['amount']);
        $this->assertSame(3, $c770['totalMin']);
        $this->assertSame('Rekha Chatterjee', $c770['name']);
        $this->assertSame('Call', $c770['transactionType']);
        $this->assertSame('success', $c770['paymentStatus']);

        // Call #769 = ₹28, 2 min (separate from #770 even though same customer!)
        $c769 = $rows->firstWhere('callId', 769);
        $this->assertEquals(28.0, $c769['amount']);
        $this->assertSame(2, $c769['totalMin']);

        // Call #771 = ₹14, 1 min
        $c771 = $rows->firstWhere('callId', 771);
        $this->assertEquals(14.0, $c771['amount']);
        $this->assertSame(1, $c771['totalMin']);

        // VideoCall #785 = ₹14, separate from Audio Calls
        $v785 = $rows->firstWhere('callId', 785);
        $this->assertSame('VideoCall', $v785['transactionType']);
        $this->assertEquals(14.0, $v785['amount']);

        // Chat #564 = ₹14, 2 min
        $chat = $rows->firstWhere('transactionType', 'Chat');
        $this->assertEquals(14.0, $chat['amount']);
        $this->assertSame(2, $chat['totalMin']);
        $this->assertSame(564, $chat['sessionId']);

        // Gift & aiChat preserved separately
        $this->assertCount(1, $rows->where('transactionType', 'Gift'));
        $this->assertCount(1, $rows->where('transactionType', 'aiChat'));

        // Ambiguous historical Calls kept separate (2 rows, name = 'Call earning', never Gift)
        $ambig = $rows->filter(fn ($r) => ($r['transactionType'] ?? '') === 'Call' && empty($r['callId']));
        $this->assertCount(2, $ambig);
        foreach ($ambig as $a) {
            $this->assertSame('Call earning', $a['name']);
        }

        // Pagination slices grouped sessions without splitting a session
        $page1 = $withdrawCtrl->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', [
            'astrologerId' => 130, 'walletStartIndex' => 0, 'walletFetchRecord' => 4,
        ]))->getData(true);
        $page2 = $withdrawCtrl->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', [
            'astrologerId' => 130, 'walletStartIndex' => 4, 'walletFetchRecord' => 5,
        ]))->getData(true);
        $this->assertCount(4, $page1['recordList']['walletTransaction']);
        $this->assertCount(5, $page2['recordList']['walletTransaction']);
        $this->assertSame(9, $page1['recordList']['walletTransactionTotal']);

        // Grouped sum == exact raw ledger sum (14*6 + 14 + 14 + 14 + 21 + 14*2 = 175)
        $this->assertEquals(175.0, $rows->sum('amount'));

        // Wallet balance & totalEarning unchanged
        $this->assertEquals(147.0, (float) $res['recordList']['walletAmount']);
        $this->assertEquals(147.0, (float) $res['recordList']['totalEarning']);
        $this->assertEquals(147.0, (float) DB::table('user_wallets')->where('userId', $this->astroUser->id)->value('amount'));
    }
}

