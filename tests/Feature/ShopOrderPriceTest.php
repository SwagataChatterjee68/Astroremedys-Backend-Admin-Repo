<?php

namespace Tests\Feature;

use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/** Wallet orders of shop products are priced by the server, never by the amounts in the request. */
class ShopOrderPriceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'promo.enabled' => false]);
        DB::purge('sqlite');
        $tables = [
            'systemflag' => 'name,value',
            'users' => 'name,contactNo,countryCode,password',
            'user_wallets' => 'createdBy,modifiedBy',
            'order_addresses' => 'userId,name,phoneNumber',
            'product_recommends' => 'userId,productId,recommDateTime',
            'astrologers' => 'userId',
            'user_roles' => 'userId,roleId',
            'astromall_products' => 'name,productCategoryId,amount,usd_amount,delivery_charge',
            'order_request' => 'userId,contactNo,productCategoryId,productId,orderAddressId,pro_recommend_id,payableAmount,delivery_charge,orderType,gstPercent,totalPayable,paymentMethod,orderStatus,inr_usd_conversion_rate',
            'wallettransaction' => 'userId,amount,isCredit,transactionType,inr_usd_conversion_rate',
        ];
        foreach ($tables as $name => $columns) {
            Schema::create($name, function (Blueprint $t) use ($name, $columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    $t->text($c)->nullable();
                }
                if ($name === 'user_wallets') {
                    $t->integer('userId');
                    $t->decimal('amount', 12, 2);
                }
                $t->integer('isActive')->default(1);
                $t->integer('isDelete')->default(0);
                $t->timestamp('deleted_at')->nullable();
                $t->timestamps();
            });
        }
        DB::table('systemflag')->insert([['name' => 'UsdtoInr', 'value' => '80'], ['name' => 'walletType', 'value' => 'Wallet'], ['name' => 'Gst', 'value' => '18']]);
        DB::table('users')->insert([['id' => 1, 'name' => 'Asha', 'countryCode' => '+91'], ['id' => 2, 'name' => 'Sam', 'countryCode' => '+1']]);
        DB::table('user_wallets')->insert([['userId' => 1, 'amount' => 5000], ['userId' => 2, 'amount' => 5000]]);
        DB::table('order_addresses')->insert([['id' => 1, 'userId' => 1, 'phoneNumber' => '9'], ['id' => 2, 'userId' => 2, 'phoneNumber' => '8']]);
        DB::table('astromall_products')->insert([
            ['id' => 1, 'name' => 'Bracelet', 'productCategoryId' => 6, 'amount' => '399', 'usd_amount' => '5', 'delivery_charge' => '45.00', 'isActive' => 1],
            ['id' => 2, 'name' => 'Ring', 'productCategoryId' => 6, 'amount' => '250', 'usd_amount' => '3', 'delivery_charge' => '0.00', 'isActive' => 1],
            ['id' => 3, 'name' => 'Hidden', 'productCategoryId' => 6, 'amount' => '100', 'usd_amount' => '1', 'delivery_charge' => '0.00', 'isActive' => 0],
        ]);
    }

    private function order(array $body, int $userId = 1)
    {
        return $this->withHeader('Authorization', 'Bearer ' . JWTAuth::fromUser(User::find($userId)))
            ->postJson('/api/userOrder/add', $body + ['productId' => 1, 'orderAddressId' => $userId, 'gstPercent' => 0, 'paymentMethod' => 'Wallet']);
    }

    private function wallet(int $userId = 1): float
    {
        return (float) DB::table('user_wallets')->where('userId', $userId)->value('amount');
    }

    public function test_order_with_delivery_is_charged_in_full(): void
    {
        // What the app sends (delivery inside both amounts), then what the website sends
        $this->order(['payableAmount' => 444.0, 'totalPayable' => 444.0])->assertOk();
        $this->order(['payableAmount' => '399.00', 'totalPayable' => '444.00'])->assertOk();

        foreach (DB::table('order_request')->get() as $order) {
            $this->assertEquals([399, 45, 444, 6], [$order->payableAmount, $order->delivery_charge, $order->totalPayable, $order->productCategoryId]);
        }
        $this->assertSame(5000.0 - 888, $this->wallet());
    }

    /** @dataProvider wrongRequests */
    public function test_a_changed_price_is_refused_and_nothing_is_charged(array $body): void
    {
        $this->order($body)->assertStatus(400)->assertJsonStructure(['message']);
        $this->assertSame(5000.0, $this->wallet());
        $this->assertSame(0, DB::table('order_request')->count());
    }

    public static function wrongRequests(): array
    {
        return [
            'one rupee' => [['payableAmount' => 1, 'totalPayable' => 1]],
            'low total, right price' => [['payableAmount' => 399, 'totalPayable' => 1]],
            'without the delivery charge' => [['payableAmount' => 399, 'totalPayable' => 399, 'delivery_charge' => 0]],
            'two for the price of one' => [['payableAmount' => 444, 'totalPayable' => 444, 'quantity' => 2]],
            'negative quantity' => [['payableAmount' => 444, 'totalPayable' => 444, 'quantity' => -1]],
            'negative total' => [['payableAmount' => -500, 'totalPayable' => -500]],
            'address of another customer' => [['orderAddressId' => 2, 'payableAmount' => 444, 'totalPayable' => 444]],
            'negative GST' => [['payableAmount' => 399, 'totalPayable' => 84.9, 'gstPercent' => -90]],
            'text' => [['payableAmount' => 'abc', 'totalPayable' => 'abc']],
            'hidden product' => [['productId' => 3, 'payableAmount' => 100, 'totalPayable' => 100]],
            'unknown product' => [['productId' => 99, 'payableAmount' => 100, 'totalPayable' => 100]],
        ];
    }

    public function test_the_number_of_pieces_is_saved_with_the_order(): void
    {
        // Before the new column exists an order works as before
        $this->order(['payableAmount' => 798, 'totalPayable' => 843, 'quantity' => 2])->assertOk();

        DB::table('astromall_products')->where('id', 1)->update(['name' => 'Kept']);
        Schema::table('astromall_products', fn (Blueprint $t) => $t->text('note')->nullable());
        $migration = require database_path('migrations/2026_12_28_180000_add_mrp_and_quantity_to_shop.php');
        $migration->up();
        $migration->up(); // running it twice is harmless
        $this->assertSame('Kept', DB::table('astromall_products')->where('id', 1)->value('name'));
        $this->assertSame(1, DB::table('order_request')->count());

        // The website sends the quantity, installed apps send only the total
        $this->order(['payableAmount' => 1197, 'totalPayable' => 1242, 'quantity' => 3])->assertOk();
        $this->order(['payableAmount' => 843, 'totalPayable' => 843])->assertOk();
        $this->assertEquals([null, 3, 2], DB::table('order_request')->orderBy('id')->pluck('quantity')->all());
    }

    private function cancel(int $orderId, int $userId = 1)
    {
        return $this->withHeader('Authorization', 'Bearer ' . JWTAuth::fromUser(User::find($userId)))
            ->postJson('/api/userOrder/cancel', ['orderId' => (string) $orderId, 'id' => $userId]);
    }

    public function test_an_order_is_refunded_once_and_only_to_its_owner(): void
    {
        Schema::create('wallet_ledger', function (Blueprint $t) {
            $t->id();
            foreach (explode(',', 'user_id,transaction_ref,transaction_type,direction,funding_source,amount,balance_before,balance_after,service_type,reference_id,description') as $c) {
                $t->text($c)->nullable();
            }
            $t->timestamps();
        });
        $this->order(['payableAmount' => 444, 'totalPayable' => 444])->assertOk();
        $orderId = (int) DB::table('order_request')->value('id');

        $this->cancel($orderId, 2)->assertStatus(404);
        $this->assertSame([4556.0, 5000.0], [$this->wallet(1), $this->wallet(2)]);
        $this->assertSame('Pending', DB::table('order_request')->value('orderStatus'));

        $this->cancel($orderId)->assertOk()->assertJsonPath('recordList.0.totalPayable', '444');
        $this->cancel($orderId)->assertStatus(400)->assertJsonPath('message', 'This order is already cancelled.');
        $this->assertSame(5000.0, $this->wallet());
        $this->assertSame(1, DB::table('wallettransaction')->where('isCredit', 1)->count());

        // Even if the order is made active again, the money is not paid a second time
        DB::table('order_request')->update(['orderStatus' => 'Confirmed']);
        $this->cancel($orderId)->assertOk();
        $this->assertSame(5000.0, $this->wallet());
        $this->assertSame(1, DB::table('wallettransaction')->where('isCredit', 1)->count());
    }

    public function test_only_shop_orders_that_are_not_packed_yet_can_be_cancelled(): void
    {
        foreach (['Packed' => 400, 'Dispatched' => 400, 'Delivered' => 400, 'Confirmed' => 200] as $status => $code) {
            $id = DB::table('order_request')->insertGetId(['userId' => 1, 'orderType' => 'astromall', 'totalPayable' => '100', 'orderStatus' => $status]);
            $this->cancel($id)->assertStatus($code);
        }
        $call = DB::table('order_request')->insertGetId(['userId' => 1, 'orderType' => 'call', 'totalPayable' => '100', 'orderStatus' => 'Pending']);
        $this->cancel($call)->assertStatus(404);
        $this->assertSame(5100.0, $this->wallet());
    }

    public function test_quantity_is_worked_out_from_the_total_for_installed_apps(): void
    {
        $this->order(['payableAmount' => 1242, 'totalPayable' => 1242])->assertOk(); // 3 x 399 + 45
        $order = DB::table('order_request')->first();
        $this->assertEquals([1197, 1242], [$order->payableAmount, $order->totalPayable]);
        $this->assertSame(5000.0 - 1242, $this->wallet());
    }

    public function test_total_is_calculated_when_only_the_price_is_sent(): void
    {
        $this->order(['payableAmount' => 399])->assertOk();
        $this->assertSame(5000.0 - 444, $this->wallet());
    }

    public function test_dollar_customer_is_charged_the_dollar_price_in_rupees(): void
    {
        $this->order(['productId' => 2, 'payableAmount' => 3, 'totalPayable' => 3], 2)->assertOk();
        $this->assertSame(5000.0 - 240, $this->wallet(2));
    }

    public function test_order_is_refused_when_the_wallet_is_short(): void
    {
        DB::table('user_wallets')->where('userId', 1)->update(['amount' => 443]);
        $this->order(['payableAmount' => 444, 'totalPayable' => 444])->assertStatus(400);
        $this->assertSame(443.0, $this->wallet());
        $this->assertSame(0, DB::table('order_request')->count());
    }
}
