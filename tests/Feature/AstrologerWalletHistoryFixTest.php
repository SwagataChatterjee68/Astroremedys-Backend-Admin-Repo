<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController;
use App\Http\Controllers\API\Astrologer\WalletController;
use App\Http\Controllers\API\Astrologer\WithDrawController;
use App\Models\UserModel\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AstrologerWalletHistoryFixTest extends TestCase
{
    private User $astroUserPlus91;
    private User $astroUser91;
    private User $astroUserNull;
    private User $intlCustomer;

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

        $this->astroUserPlus91 = User::create([
            'name' => 'Astro Plus91',
            'contactNo' => '9800000101',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->astroUser91 = User::create([
            'name' => 'Astro 91',
            'contactNo' => '9800000102',
            'countryCode' => '91',
            'password' => Hash::make('secret'),
        ]);
        $this->astroUserNull = User::create([
            'name' => 'Astro Null',
            'contactNo' => '9800000103',
            'countryCode' => null,
            'password' => Hash::make('secret'),
        ]);
        $this->intlCustomer = User::create([
            'name' => 'Intl Customer',
            'contactNo' => '1555000001',
            'countryCode' => '+1',
            'password' => Hash::make('secret'),
        ]);

        DB::table('systemflag')->insert([
            ['name' => 'currencySymbol', 'value' => '₹'],
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'walletType', 'value' => 'Money'],
        ]);

        DB::table('astrologers')->insert([
            ['id' => 130, 'userId' => $this->astroUserPlus91->id, 'name' => 'Astro 130', 'contactNo' => '9800000101', 'charge' => 20, 'isDelete' => 0],
            ['id' => 131, 'userId' => $this->astroUser91->id, 'name' => 'Astro 131', 'contactNo' => '9800000102', 'charge' => 10, 'isDelete' => 0],
            ['id' => 132, 'userId' => $this->astroUserNull->id, 'name' => 'Astro 132', 'contactNo' => '9800000103', 'charge' => 20, 'isDelete' => 0],
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->astroUserPlus91->id, 'amount' => 147.00],
            ['userId' => $this->astroUser91->id, 'amount' => 50.00],
            ['userId' => $this->astroUserNull->id, 'amount' => 70.00],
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
        Schema::create('chatrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->string('chatStatus')->nullable();
            $t->integer('totalMin')->default(0);
            $t->timestamps();
        });
        Schema::create('callrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->string('callStatus')->nullable();
            $t->integer('call_type')->default(10);
            $t->decimal('callRate', 10, 2)->default(20);
            $t->decimal('rate_per_minute', 10, 2)->default(20);
            $t->integer('totalMin')->default(0);
            $t->timestamp('call_started_at')->nullable();
            $t->timestamp('call_ended_at')->nullable();
            $t->timestamps();
        });
        Schema::create('user_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->integer('rating')->default(5);
            $t->string('user_name')->nullable();
            $t->tinyInteger('isActive')->default(1);
            $t->timestamps();
        });
        Schema::create('user_reports', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->timestamps();
        });
        Schema::create('astrologer_availabilities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId');
            $t->string('day')->nullable();
            $t->string('fromTime')->nullable();
            $t->string('toTime')->nullable();
        });
        Schema::create('puja_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id')->nullable();
            $t->timestamps();
        });
    }

    public function test_inr_amounts_preserved_across_country_codes_and_international_customer_preserved(): void
    {
        // Insert Chat ₹7, Call ₹14, Gift ₹14 for null countryCode astrologer (#132)
        DB::table('wallettransaction')->insert([
            ['userId' => $this->astroUserNull->id, 'amount' => 7.00, 'isCredit' => 1, 'transactionType' => 'Chat', 'astrologerId' => 132, 'inr_usd_conversion_rate' => '80', 'created_at' => now()],
            ['userId' => $this->astroUserNull->id, 'amount' => 14.00, 'isCredit' => 1, 'transactionType' => 'Call', 'astrologerId' => 132, 'inr_usd_conversion_rate' => '80', 'created_at' => now()],
            ['userId' => $this->astroUserNull->id, 'amount' => 14.00, 'isCredit' => 1, 'transactionType' => 'Gift', 'astrologerId' => 132, 'inr_usd_conversion_rate' => '80', 'created_at' => now()],
        ]);

        // Unauthenticated / null countryCode on getWithdrawRequest -> exact INR 7, 14, 14 (never 0.09 or 0.17)
        $withdrawCtrl = app(WithDrawController::class);
        $this->actingAs($this->astroUserNull, 'api');
        $res = $withdrawCtrl->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', ['astrologerId' => 132]))->getData(true);

        $this->assertSame(200, $res['status']);
        $this->assertSame('₹', $res['recordList']['currency']);
        $this->assertSame('INR', $res['recordList']['currencyCode']);
        $amounts = collect($res['recordList']['walletTransaction'])->pluck('amount', 'transactionType')->all();
        $this->assertEquals(7.0, $amounts['Chat']);
        $this->assertEquals(14.0, $amounts['Call']);
        $this->assertEquals(14.0, $amounts['Gift']);

        // CountryCode '91' (without +) -> exact INR
        DB::table('wallettransaction')->insert([
            ['userId' => $this->astroUser91->id, 'amount' => 7.00, 'isCredit' => 1, 'transactionType' => 'Chat', 'astrologerId' => 131, 'inr_usd_conversion_rate' => '80', 'created_at' => now()],
        ]);
        $this->actingAs($this->astroUser91, 'api');
        $res91 = $withdrawCtrl->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', ['astrologerId' => 131]))->getData(true);
        $this->assertEquals(7.0, $res91['recordList']['walletTransaction'][0]['amount']);

        // CountryCode '+91' on getAstrologerWallet -> exact INR
        DB::table('wallettransaction')->insert([
            ['userId' => $this->astroUserPlus91->id, 'amount' => 7.00, 'isCredit' => 1, 'transactionType' => 'Chat', 'astrologerId' => 130, 'inr_usd_conversion_rate' => '80', 'created_at' => now()],
        ]);
        $walletCtrl = app(WalletController::class);
        $this->actingAs($this->astroUserPlus91, 'api');
        $resWallet = $walletCtrl->getAstrologerWallet(Request::create('/api/getAstrologerWallet', 'POST', ['astrologerId' => 130]))->getData(true);
        $this->assertEquals(7.0, $resWallet['recordList']['walletTransactions'][0]['amount']);

        // International customer (+1) without asInr() still receives USD conversion (7 / 80 = 0.0875)
        $this->actingAs($this->intlCustomer, 'api');
        $tx = WalletTransaction::where('userId', $this->astroUserNull->id)->where('transactionType', 'Chat')->first();
        $this->assertEqualsWithDelta(0.0875, (float) $tx->amount, 0.0001);
        // With asInr(), returns raw 7.0
        $this->assertEquals(7.0, (float) $tx->asInr()->amount);
    }

    public function test_transaction_status_normalization_preserves_failed_payments_and_ignores_uncommitted_rows(): void
    {
        $cancelledOrderId = DB::table('order_request')->insertGetId([
            'userId' => $this->astroUserPlus91->id,
            'orderType' => 'chat',
            'orderStatus' => 'Cancelled',
        ]);

        DB::table('wallettransaction')->insert([
            ['userId' => $this->astroUserPlus91->id, 'amount' => 14.00, 'isCredit' => 1, 'transactionType' => 'Call', 'orderId' => null, 'astrologerId' => 130, 'created_at' => now()->subMinutes(5)],
            ['userId' => $this->astroUserPlus91->id, 'amount' => 7.00, 'isCredit' => 1, 'transactionType' => 'Chat', 'orderId' => null, 'astrologerId' => 130, 'created_at' => now()->subMinutes(4)],
            ['userId' => $this->astroUserPlus91->id, 'amount' => 14.00, 'isCredit' => 1, 'transactionType' => 'Gift', 'orderId' => null, 'astrologerId' => 130, 'created_at' => now()->subMinutes(3)],
            // Invalid / uncommitted ledger entries (0 amount or linked to Cancelled order)
            ['userId' => $this->astroUserPlus91->id, 'amount' => 0.00, 'isCredit' => 1, 'transactionType' => 'Call', 'orderId' => null, 'astrologerId' => 130, 'created_at' => now()->subMinutes(2)],
            ['userId' => $this->astroUserPlus91->id, 'amount' => 10.00, 'isCredit' => 1, 'transactionType' => 'Chat', 'orderId' => $cancelledOrderId, 'astrologerId' => 130, 'created_at' => now()->subMinutes(1)],
        ]);

        DB::table('payment')->insert([
            ['userId' => $this->astroUserPlus91->id, 'amount' => 100.00, 'paymentStatus' => 'failed', 'paymentMode' => 'Razorpay', 'created_at' => now()],
            ['userId' => $this->astroUserPlus91->id, 'amount' => 50.00, 'paymentStatus' => 'pending', 'paymentMode' => 'Razorpay', 'created_at' => now()],
        ]);

        $withdrawCtrl = app(WithDrawController::class);
        $this->actingAs($this->astroUserPlus91, 'api');
        $res = $withdrawCtrl->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', ['astrologerId' => 130]))->getData(true);

        $rows = collect($res['recordList']['walletTransaction']);
        $callRow = $rows->first(fn ($r) => ($r['transactionType'] ?? '') === 'Call' && (float) $r['amount'] === 14.0);
        $chatRow = $rows->first(fn ($r) => ($r['transactionType'] ?? '') === 'Chat' && (float) $r['amount'] === 7.0);
        $giftRow = $rows->first(fn ($r) => ($r['transactionType'] ?? '') === 'Gift' && (float) $r['amount'] === 14.0);

        $this->assertSame('success', $callRow['paymentStatus']);
        $this->assertSame('success', $chatRow['paymentStatus']);
        $this->assertSame('success', $giftRow['paymentStatus']);

        // Uncommitted / zero / cancelled-order rows are NOT marked 'success'
        $zeroRow = $rows->first(fn ($r) => ($r['transactionType'] ?? '') === 'Call' && (float) $r['amount'] === 0.0);
        $this->assertArrayNotHasKey('paymentStatus', $zeroRow);
        $cancelledRow = $rows->first(fn ($r) => ($r['orderId'] ?? null) == $cancelledOrderId);
        $this->assertArrayNotHasKey('paymentStatus', $cancelledRow);

        // Actual payment rows preserve failed and pending
        $failedPayment = $rows->first(fn ($r) => ($r['transactionType'] ?? '') === 'recharge' && (float) $r['amount'] === 100.0);
        $pendingPayment = $rows->first(fn ($r) => ($r['transactionType'] ?? '') === 'recharge' && (float) $r['amount'] === 50.0);
        $this->assertSame('failed', $failedPayment['paymentStatus']);
        $this->assertSame('pending', $pendingPayment['paymentStatus']);
    }

    public function test_wallet_summary_consistency_and_withdrawal_status_exclusions(): void
    {
        // Wallet balance is 147.00 (already after Pending withdrawal deduction)
        DB::table('withdrawrequest')->insert([
            ['astrologerId' => 130, 'withdrawAmount' => 100.00, 'status' => 'Pending'],
            ['astrologerId' => 130, 'withdrawAmount' => 200.00, 'status' => 'Released'],
            ['astrologerId' => 130, 'withdrawAmount' => 50.00, 'status' => 'Cancelled'],
            ['astrologerId' => 130, 'withdrawAmount' => 75.00, 'status' => 'Rejected'],
        ]);

        // Expected: walletAmount = 147, totalPending = 100, withdrawAmount (Released) = 200, totalEarning = 147 + 100 + 200 = 447
        $this->actingAs($this->astroUserPlus91, 'api');

        $r1 = app(WithDrawController::class)->getWithdrawRequest(Request::create('/api/withdrawlrequest/get', 'POST', ['astrologerId' => 130]))->getData(true)['recordList'];
        $r2 = app(WalletController::class)->getAstrologerWallet(Request::create('/api/getAstrologerWallet', 'POST', ['astrologerId' => 130]))->getData(true)['recordList'];
        $r3 = app(WalletController::class)->getTotalAstrologerWallet(Request::create('/api/getTotalAstrologerWallet', 'POST', ['astrologerId' => 130]))->getData(true)['recordList'];

        foreach ([$r1, $r2, $r3] as $r) {
            $this->assertEquals(147.0, (float) $r['walletAmount']);
            $this->assertEquals(147.0, (float) $r['totalWalletAmount']);
            $this->assertEquals(100.0, (float) $r['totalPending']);
            $this->assertEquals(200.0, (float) $r['withdrawAmount']);
            $this->assertEquals(447.0, (float) $r['totalEarning']);
        }

        // Read-only calls did not mutate user_wallets
        $this->assertEquals(147.0, (float) DB::table('user_wallets')->where('userId', $this->astroUserPlus91->id)->value('amount'));
    }
}
