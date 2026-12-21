<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\WithDrawController;
use App\Models\UserModel\User;
use App\Services\CallBillingService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CallGiftLabelFixTest extends TestCase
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
            'contactNo' => '9800000201',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->astroUser = User::create([
            'name' => 'Rani Chatterjee',
            'contactNo' => '9800000202',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        DB::table('systemflag')->insert([
            ['name' => 'currencySymbol', 'value' => '₹'],
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'walletType', 'value' => 'Money'],
            ['name' => 'commission', 'value' => '30'],
        ]);

        DB::table('astrologers')->insert([
            'id' => 130,
            'userId' => $this->astroUser->id,
            'name' => 'Rani Chatterjee',
            'contactNo' => '9800000202',
            'charge' => 20,
            'videoCallRate' => 20,
            'isDelete' => 0,
        ]);

        DB::table('commissions')->insert([
            'astrologerId' => 130,
            'commissionTypeId' => 2,
            'commission' => 30,
            'isDelete' => 0,
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->customer->id, 'amount' => 200.00],
            ['userId' => $this->astroUser->id, 'amount' => 0.00],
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
            $t->string('contactNo')->nullable();
            $t->string('profileImage')->nullable();
            $t->decimal('charge', 10, 2)->default(0);
            $t->decimal('videoCallRate', 10, 2)->default(0);
            $t->tinyInteger('isDelete')->default(0);
            $t->timestamps();
        });
        Schema::create('commissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->unsignedBigInteger('commissionTypeId')->nullable();
            $t->decimal('commission', 5, 2)->default(30);
            $t->tinyInteger('isDelete')->default(0);
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
        });
        Schema::create('callrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->string('callStatus')->default('Confirmed');
            $t->integer('call_type')->default(10);
            $t->decimal('callRate', 10, 2)->default(20);
            $t->decimal('rate_per_minute', 10, 2)->default(20);
            $t->integer('billed_minutes')->default(0);
            $t->integer('totalMin')->default(0);
            $t->decimal('deduction', 10, 2)->default(0);
            $t->decimal('deductionFromAstrologer', 10, 2)->default(0);
            $t->integer('duration_seconds')->default(0);
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->boolean('isFreeSession')->default(false);
            $t->boolean('is_emergency')->default(false);
            $t->timestamp('call_started_at')->nullable();
            $t->timestamp('call_ended_at')->nullable();
            $t->timestamp('last_billed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('call_billing_ledger', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('callId');
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->integer('minute_number');
            $t->decimal('amount', 10, 2)->default(0);
            $t->decimal('astrologer_amount', 10, 2)->default(0);
            $t->decimal('admin_amount', 10, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('admin_get_commissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('commissionTypeId')->nullable();
            $t->decimal('amount', 10, 2)->default(0);
            $t->unsignedBigInteger('commissionId')->nullable();
            $t->unsignedBigInteger('orderId')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->timestamps();
        });
        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->string('orderType')->nullable();
            $t->string('orderStatus')->nullable();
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
        Schema::create('astrologer_boosted_profiles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->timestamp('boosted_datetime')->nullable();
            $t->timestamps();
        });
    }

    public function test_new_call_and_videocall_store_callid_createdby_and_never_render_as_gift(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-05 20:00:00'));

        // Audio Call (2 mins)
        $audioCallId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => 130,
            'callStatus' => 'Confirmed',
            'call_type' => 10,
            'callRate' => 20,
            'rate_per_minute' => 20,
            'call_started_at' => Carbon::now()->subSeconds(65),
            'created_at' => Carbon::now()->subSeconds(70),
            'updated_at' => Carbon::now(),
        ]);
        CallBillingService::processActiveCall($audioCallId);

        // Video Call (1 min)
        $videoCallId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => 130,
            'callStatus' => 'Confirmed',
            'call_type' => 11,
            'callRate' => 20,
            'rate_per_minute' => 20,
            'call_started_at' => Carbon::now()->subSeconds(10),
            'created_at' => Carbon::now()->subSeconds(15),
            'updated_at' => Carbon::now(),
        ]);
        CallBillingService::processActiveCall($videoCallId);

        // Verify DB callId and createdBy on both customer debit and astrologer credit rows
        $audioTxns = DB::table('wallettransaction')->where('callId', $audioCallId)->get();
        $this->assertCount(4, $audioTxns); // 2 mins * (1 debit + 1 credit)
        foreach ($audioTxns as $t) {
            $this->assertSame($this->customer->id, (int) $t->createdBy);
            $this->assertSame('Call', $t->transactionType);
        }
        $astroAudioCredits = $audioTxns->where('isCredit', 1);
        $this->assertCount(2, $astroAudioCredits);
        $this->assertEquals(28.0, $astroAudioCredits->sum('amount'));

        $videoTxns = DB::table('wallettransaction')->where('callId', $videoCallId)->get();
        $this->assertCount(2, $videoTxns);
        foreach ($videoTxns as $t) {
            $this->assertSame($this->customer->id, (int) $t->createdBy);
            $this->assertSame('VideoCall', $t->transactionType);
        }

        // Genuine Gift + Chat + Payments
        $chatOrderId = DB::table('order_request')->insertGetId([
            'userId' => $this->customer->id,
            'orderType' => 'chat',
            'orderStatus' => 'Complete',
            'totalMin' => 1,
        ]);
        DB::table('wallettransaction')->insert([
            ['userId' => $this->astroUser->id, 'amount' => 7.00, 'isCredit' => 1, 'transactionType' => 'Chat', 'orderId' => $chatOrderId, 'callId' => null, 'astrologerId' => 130, 'created_at' => Carbon::now()],
            ['userId' => $this->astroUser->id, 'amount' => 14.00, 'isCredit' => 1, 'transactionType' => 'Gift', 'orderId' => null, 'callId' => null, 'astrologerId' => 130, 'created_at' => Carbon::now()],
        ]);
        DB::table('payment')->insert([
            ['userId' => $this->astroUser->id, 'amount' => 100.00, 'paymentStatus' => 'success', 'paymentMode' => 'Razorpay', 'created_at' => Carbon::now()],
            ['userId' => $this->astroUser->id, 'amount' => 50.00, 'paymentStatus' => 'failed', 'paymentMode' => 'Razorpay', 'created_at' => Carbon::now()],
        ]);

        $this->actingAs($this->astroUser, 'api');
        $res = app(WithDrawController::class)->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', ['astrologerId' => 130]))->getData(true);
        $this->assertSame(200, $res['status'], $res['message'] ?? '');

        $rows = collect($res['recordList']['walletTransaction']);
        $callRow = $rows->firstWhere('transactionType', 'Call');
        $videoRow = $rows->firstWhere('transactionType', 'VideoCall');
        $chatRow = $rows->firstWhere('transactionType', 'Chat');
        $giftRow = $rows->firstWhere('transactionType', 'Gift');

        $this->assertSame($audioCallId, $callRow['callId']);
        $this->assertSame('Rekha Chatterjee', $callRow['name']);
        $this->assertSame(2, $callRow['totalMin']);
        $this->assertEquals(28.0, $callRow['amount']);
        $this->assertSame('success', $callRow['paymentStatus']);

        $this->assertSame($videoCallId, $videoRow['callId']);
        $this->assertSame('Rekha Chatterjee', $videoRow['name']);
        $this->assertSame(1, $videoRow['totalMin']);
        $this->assertSame('success', $videoRow['paymentStatus']);

        $this->assertSame('Rekha Chatterjee', $chatRow['name']);
        $this->assertEquals(1, $chatRow['totalMin']);
        $this->assertEquals(7.0, $chatRow['amount']);

        $this->assertNull($giftRow['name']);
        $this->assertEquals(14.0, $giftRow['amount']);

        $failedPay = $rows->first(fn ($r) => ($r['transactionType'] ?? '') === 'recharge' && (float) $r['amount'] === 50.0);
        $successPay = $rows->first(fn ($r) => ($r['transactionType'] ?? '') === 'recharge' && (float) $r['amount'] === 100.0);
        $this->assertSame('failed', $failedPay['paymentStatus']);
        $this->assertSame('success', $successPay['paymentStatus']);

        Carbon::setTestNow();
    }

    public function test_historical_call_matching_handles_single_match_ambiguous_and_unmatched_safely(): void
    {
        // 1. Single deterministic historical Call match
        $histCallId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => 130,
            'callStatus' => 'Completed',
            'call_type' => 10,
            'callRate' => 20,
            'rate_per_minute' => 20,
            'call_started_at' => '2026-12-04 10:00:00',
            'call_ended_at' => '2026-12-04 10:01:00',
            'created_at' => '2026-12-04 10:00:00',
            'updated_at' => '2026-12-04 10:01:00',
        ]);
        $singleTxId = DB::table('wallettransaction')->insertGetId([
            'userId' => $this->astroUser->id,
            'amount' => 14.00,
            'isCredit' => 1,
            'transactionType' => 'Call',
            'callId' => null,
            'createdBy' => null,
            'astrologerId' => 130,
            'created_at' => '2026-12-04 10:00:05',
        ]);

        // 2. Ambiguous window (two Completed calls overlapping same timestamp & rate)
        DB::table('callrequest')->insert([
            [
                'userId' => $this->customer->id, 'astrologerId' => 130, 'callStatus' => 'Completed',
                'call_type' => 10, 'callRate' => 20, 'rate_per_minute' => 20,
                'call_started_at' => '2026-12-04 12:00:00', 'call_ended_at' => '2026-12-04 12:02:00',
                'created_at' => '2026-12-04 12:00:00', 'updated_at' => '2026-12-04 12:02:00',
            ],
            [
                'userId' => $this->customer->id, 'astrologerId' => 130, 'callStatus' => 'Completed',
                'call_type' => 10, 'callRate' => 20, 'rate_per_minute' => 20,
                'call_started_at' => '2026-12-04 12:00:00', 'call_ended_at' => '2026-12-04 12:02:00',
                'created_at' => '2026-12-04 12:00:00', 'updated_at' => '2026-12-04 12:02:00',
            ],
        ]);
        $ambiguousTxId = DB::table('wallettransaction')->insertGetId([
            'userId' => $this->astroUser->id,
            'amount' => 14.00,
            'isCredit' => 1,
            'transactionType' => 'Call',
            'callId' => null,
            'createdBy' => null,
            'astrologerId' => 130,
            'created_at' => '2026-12-04 12:00:30',
        ]);

        // 3. Unmatched historical Call
        $unmatchedTxId = DB::table('wallettransaction')->insertGetId([
            'userId' => $this->astroUser->id,
            'amount' => 14.00,
            'isCredit' => 1,
            'transactionType' => 'Call',
            'callId' => null,
            'createdBy' => null,
            'astrologerId' => 130,
            'created_at' => '2026-12-03 08:00:00',
        ]);

        $this->actingAs($this->astroUser, 'api');
        $res = app(WithDrawController::class)->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', ['astrologerId' => 130]))->getData(true);
        $this->assertSame(200, $res['status'], $res['message'] ?? '');
        $rows = collect($res['recordList']['walletTransaction'])->keyBy('id');

        // Single match resolved
        $this->assertSame($histCallId, $rows[$singleTxId]['callId']);
        $this->assertSame('Rekha Chatterjee', $rows[$singleTxId]['name']);
        $this->assertSame('Call', $rows[$singleTxId]['transactionType']);

        // Ambiguous -> never guesses callId, neutral label 'Call earning'
        $this->assertNull($rows[$ambiguousTxId]['callId']);
        $this->assertSame('Call earning', $rows[$ambiguousTxId]['name']);
        $this->assertSame('Call', $rows[$ambiguousTxId]['transactionType']);

        // Unmatched -> neutral label 'Call earning', never Gift
        $this->assertNull($rows[$unmatchedTxId]['callId']);
        $this->assertSame('Call earning', $rows[$unmatchedTxId]['name']);
        $this->assertSame('Call', $rows[$unmatchedTxId]['transactionType']);

        // Historical DB rows were NOT mutated
        $this->assertNull(DB::table('wallettransaction')->where('id', $singleTxId)->value('callId'));
        $this->assertEquals(0.0, (float) DB::table('user_wallets')->where('userId', $this->astroUser->id)->value('amount'));
    }
}
