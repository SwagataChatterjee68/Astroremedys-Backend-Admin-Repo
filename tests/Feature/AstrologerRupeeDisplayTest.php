<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\WalletController;
use App\Http\Controllers\API\User\PaymentController;
use App\Models\AdminModel\SystemFlag;
use App\Models\AstrologerModel\Astrologer;
use App\Models\AstrologerModel\AstrologerGift;
use App\Models\AstrologerModel\WithdrawRequest;
use App\Models\PujaOrder;
use App\Models\UserModel\CallRequest;
use App\Models\UserModel\ChatRequest;
use App\Models\UserModel\User;
use App\Models\UserModel\UserReport;
use App\Models\UserModel\UserWallet;
use App\Models\WalletTransaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Astrologers always see (and are charged) rupees; customers abroad keep seeing dollars. */
class AstrologerRupeeDisplayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('countryCode')->nullable();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2);
        });
        Schema::create('withdrawrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId');
            $t->string('status');
            $t->decimal('withdrawAmount', 10, 2);
        });
        Schema::create('rechargeamount', function (Blueprint $t) {
            $t->id();
            $t->decimal('amount', 10, 2);
            $t->decimal('amount_usd', 10, 2);
            $t->decimal('cashback', 10, 2)->default(0);
        });
        Schema::create('payment', function (Blueprint $t) {
            $t->id();
            foreach (['amount', 'cashback_amount', 'inr_usd_conversion_rate', 'userId', 'paymentStatus', 'createdBy', 'modifiedBy', 'payment_for', 'payment_order_info', 'durationchat', 'chatId', 'callId', 'durationcall'] as $column) {
                $t->string($column)->nullable();
            }
            $t->timestamps();
        });
        DB::table('systemflag')->insert([
            ['name' => 'currencySymbol', 'value' => '₹'],
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'walletType', 'value' => 'Wallet'],
            ['name' => 'Gst', 'value' => '0'],
        ]);
    }

    private function login(?string $code, bool $astrologer): User
    {
        $user = User::create(['name' => 'U', 'contactNo' => '9' . random_int(100000, 999999), 'countryCode' => $code]);
        if ($astrologer) {
            DB::table('astrologers')->insert(['userId' => $user->id, 'countryCode' => $code]);
        }
        DB::table('user_wallets')->insert(['userId' => $user->id, 'amount' => 800]);
        $token = rtrim(strtr(base64_encode('{}'), '+/', '-_'), '=') . '.' . base64_encode(json_encode(['sub' => $user->id])) . '.x';
        request()->headers->set('Authorization', 'Bearer ' . $token);
        Auth::guard('api')->setUser($user);

        return $user;
    }

    /** Everything the app shows, each stored as 800 rupees. */
    private function shown(User $user): array
    {
        $make = fn (string $class, array $attributes) => (new $class())->setRawAttributes($attributes + ['inr_usd_conversion_rate' => 80], true);

        return array_map(fn ($v) => round((float) $v, 2), [
            'wallet' => UserWallet::where('userId', $user->id)->first()->amount,
            'transaction' => $make(WalletTransaction::class, ['amount' => 800])->amount,
            'gift' => $make(AstrologerGift::class, ['giftAmount' => 800])->giftAmount,
            'withdraw' => $make(WithdrawRequest::class, ['withdrawAmount' => 800])->withdrawAmount,
            'report' => $make(UserReport::class, ['reportRate' => 800])->reportRate,
            'call' => $make(CallRequest::class, ['deduction' => 800])->deduction,
            'chat' => $make(ChatRequest::class, ['deduction' => 800])->deduction,
            'puja' => $make(PujaOrder::class, ['order_price' => 800])->order_price,
            'charge' => $make(Astrologer::class, ['charge' => 800, 'charge_usd' => 10])->charge,
        ]);
    }

    public static function codes(): array
    {
        return ['+91' => ['+91'], '91' => ['91'], 'empty' => [''], 'null' => [null], '+1' => ['+1'], '+971' => ['+971']];
    }

    /** @dataProvider codes */
    public function test_astrologer_always_sees_rupees(?string $code): void
    {
        $user = $this->login($code, true);

        $this->assertSame('₹', SystemFlag::where('name', 'currencySymbol')->first()->value);
        foreach ($this->shown($user) as $what => $amount) {
            $this->assertSame(800.0, $amount, $what);
        }

        $id = DB::table('astrologers')->where('userId', $user->id)->value('id');
        DB::table('withdrawrequest')->insert(['astrologerId' => $id, 'status' => 'Released', 'withdrawAmount' => 200]);
        $data = app(WalletController::class)->getTotalAstrologerWallet(new Request(['astrologerId' => $id]))->getData(true)['recordList'];
        $this->assertSame('₹', $data['currency']);
        $this->assertEquals(800, $data['walletAmount']);
        $this->assertEquals(1000, $data['totalEarning']);
    }

    public function test_foreign_customer_still_sees_dollars(): void
    {
        $user = $this->login('+1', false);

        $this->assertSame('$', SystemFlag::where('name', 'currencySymbol')->first()->value);
        foreach ($this->shown($user) as $what => $amount) {
            $this->assertSame(10.0, $amount, $what);
        }
    }

    public function test_amounts_stay_in_rupees_when_nobody_is_logged_in(): void
    {
        $this->assertEquals(800, (new WithdrawRequest())->setRawAttributes(['withdrawAmount' => 800, 'inr_usd_conversion_rate' => 80])->withdrawAmount);
        $this->assertEquals(800, (new WalletTransaction())->setRawAttributes(['amount' => 800, 'inr_usd_conversion_rate' => 80])->amount);
        $this->assertEquals(800, (new AstrologerGift())->setRawAttributes(['giftAmount' => 800, 'inr_usd_conversion_rate' => 80])->giftAmount);
    }

    public function test_recharge_is_charged_in_the_currency_that_is_shown(): void
    {
        $pay = function (User $user) {
            $this->tokenBelongsTo($user);
            $response = app(PaymentController::class)->addPayment(new Request(['amount' => 500]));
            $this->assertSame(200, $response->getStatusCode(), $response->getContent());

            return (float) DB::table('payment')->where('userId', $user->id)->value('amount');
        };

        $this->assertSame(500.0, $pay($this->login('+1', true)), 'astrologer abroad: 500 rupees, not 500 dollars');
        $this->assertSame(40000.0, $pay($this->login('+1', false)), 'customer abroad: 500 dollars');
        $this->assertSame(500.0, $pay($this->login('+91', false)));

        // Same rule decides the chat bill (when the astrologer ends the chat), courses and Kundli PDFs.
        $this->assertTrue(accountUsesRupees($this->login('+1', true)->id));
        $this->assertFalse(accountUsesRupees($this->login('+1', false)->id));
    }

    private function tokenBelongsTo(User $user): void
    {
        $jwt = \Mockery::mock();
        $jwt->shouldReceive('setToken')->andReturnSelf();
        $jwt->shouldReceive('check')->andReturn(true);
        $jwt->shouldReceive('toUser')->andReturn($user);
        \Tymon\JWTAuth\Facades\JWTAuth::swap($jwt);
    }
}
