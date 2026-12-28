<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyApiAuth;
use App\Models\CashbackSetting;
use App\Models\CashbackTransaction;
use App\Models\UserModel\User;
use App\Models\WalletLedger;
use App\Services\CashbackService;
use App\Services\WalletBalanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CashbackV2CustomerApiTest extends TestCase
{
    private User $customer;
    private User $otherCustomer;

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

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->default('+91');
            $t->string('email')->nullable();
            $t->string('profile')->nullable();
            $t->string('password')->nullable();
            $t->tinyInteger('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });

        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 12, 2)->default(0);
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });

        Schema::create('wallettransaction', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 12, 2)->default(0);
            $t->boolean('isCredit')->default(true);
            $t->string('transactionType')->nullable();
            $t->unsignedBigInteger('orderId')->nullable();
            $t->unsignedBigInteger('callId')->nullable();
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->timestamps();
        });

        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('value')->nullable();
        });
        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'currencySymbol', 'value' => '₹'],
            ['name' => 'Gst', 'value' => '18'],
        ]);

        Schema::create('rechargeamount', function (Blueprint $t) {
            $t->id();
            $t->decimal('amount', 12, 2);
            $t->decimal('amount_usd', 12, 2)->default(0);
            $t->decimal('cashback', 8, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('astromall_products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->decimal('amount', 12, 2);
            $t->decimal('delivery_charge', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('pujas', function (Blueprint $t) {
            $t->id();
            $t->string('puja_title')->nullable();
            $t->decimal('puja_price', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('pujapackages', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('puja_id')->nullable();
            $t->string('title')->nullable();
            $t->decimal('package_price', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->string('name')->nullable();
            $t->string('profileImage')->nullable();
            $t->timestamps();
        });

        Schema::create('puja_order_histories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('puja_order_id');
            $t->string('status')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });

        Schema::create('order_addresses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->string('name')->nullable();
            $t->string('phoneNumber')->nullable();
            $t->text('flatNo')->nullable();
            $t->text('locality')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('country')->nullable();
            $t->string('pincode')->nullable();
            $t->timestamps();
        });

        Schema::create('user_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->string('review')->nullable();
            $t->decimal('rating', 3, 2)->default(5);
            $t->unsignedBigInteger('puja_order_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('booking_id')->nullable();
            $t->string('service_type')->nullable();
            $t->timestamps();
        });

        Schema::create('puja_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('astrologer_id')->nullable();
            $t->unsignedBigInteger('puja_id')->nullable();
            $t->unsignedBigInteger('package_id')->nullable();
            $t->unsignedBigInteger('address_id')->nullable();
            $t->string('puja_name')->nullable();
            $t->decimal('order_total_price', 12, 2)->default(0);
            $t->string('puja_order_status')->default('placed');
            $t->string('puja_start_datetime')->nullable();
            $t->string('puja_end_datetime')->nullable();
            $t->timestamps();
        });

        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('totalPayable', 12, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('consultation_bookings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('booking_type')->default('consultation');
            $t->timestamps();
        });

        $migration = require base_path('database/migrations/2026_12_05_214000_create_cashback_wallet_tables.php');
        $migration->up();

        $minMigration = require base_path('database/migrations/2026_12_11_214800_add_min_order_amount_to_cashback_settings.php');
        $minMigration->up();

        $this->customer = User::create([
            'name' => 'Customer One',
            'contactNo' => '9800000501',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
            'isDelete' => 0,
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Customer Two',
            'contactNo' => '9800000502',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
            'isDelete' => 0,
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->customer->id, 'amount' => 350.00, 'customer_funded_balance' => 350.00, 'cashback_balance' => 0.00],
            ['userId' => $this->otherCustomer->id, 'amount' => 200.00, 'customer_funded_balance' => 200.00, 'cashback_balance' => 0.00],
        ]);
    }

    private function actAsCustomer(User $user): void
    {
        Auth::guard('api')->setUser($user);
        $this->withoutMiddleware([VerifyApiAuth::class]);
    }

    public function test_wallet_summary_with_zero_cashback(): void
    {
        $this->actAsCustomer($this->customer);

        $res = $this->getJson('/api/wallet/summary');

        $res->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [
                    'total_balance' => 350.0,
                    'main_balance' => 350.0,
                    'cashback_balance' => 0.0,
                    'currency' => 'INR',
                ],
            ]);
    }

    public function test_wallet_summary_with_split_main_and_cashback_balance(): void
    {
        DB::table('user_wallets')->where('userId', $this->customer->id)->update([
            'amount' => 500.00,
            'customer_funded_balance' => 350.00,
            'cashback_balance' => 150.00,
        ]);

        $this->actAsCustomer($this->customer);

        $res = $this->getJson('/api/wallet/summary');

        $res->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [
                    'total_balance' => 500.0,
                    'main_balance' => 350.0,
                    'cashback_balance' => 150.0,
                    'currency' => 'INR',
                ],
            ]);
    }

    public function test_recharge_packages_api_includes_cashback_and_gst_preserving_legacy_fields(): void
    {
        DB::table('rechargeamount')->insert([
            'amount' => 500,
            'amount_usd' => 6,
            'cashback' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actAsCustomer($this->customer);

        $res = $this->postJson('/api/getRechargeAmount');

        $res->assertStatus(200)
            ->assertJsonPath('status', 200)
            ->assertJsonPath('recordList.0.amount', 500)
            ->assertJsonPath('recordList.0.cashback', 10)
            ->assertJsonPath('recordList.0.cashback_percentage', 10)
            ->assertJsonPath('recordList.0.cashback_amount', 50)
            ->assertJsonPath('recordList.0.total_credited_amount', 550)
            ->assertJsonPath('recordList.0.gst_percent', 18)
            ->assertJsonPath('recordList.0.gst_amount', 90)
            ->assertJsonPath('recordList.0.final_payable_amount', 590)
            ->assertJsonPath('recordList.0.currency', 'INR');
    }

    public function test_cashback_history_empty_state(): void
    {
        $this->actAsCustomer($this->customer);

        $res = $this->getJson('/api/cashback/history');

        $res->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'total' => 0,
                ],
            ]);
    }

    public function test_cashback_history_pagination_and_service_filter(): void
    {
        CashbackSetting::where('service_key', 'puja')->update(['is_enabled' => true, 'percentage' => 10]);
        CashbackSetting::where('service_key', 'astro_shop')->update(['is_enabled' => true, 'percentage' => 20]);

        CashbackService::creditForService($this->customer->id, 'puja', 101, 1000.00, 'Puja #101');
        CashbackService::creditForService($this->customer->id, 'astro_shop', 202, 500.00, 'Order #202');

        $this->actAsCustomer($this->customer);

        $res = $this->getJson('/api/cashback/history?per_page=1&page=1');
        $res->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('data.0.transaction_type', 'CASHBACK_EARNED')
            ->assertJsonPath('data.0.service_type', 'astro_shop')
            ->assertJsonPath('data.0.cashback_earned', 100);

        $filtered = $this->getJson('/api/cashback/history?service_type=puja');
        $filtered->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.service_type', 'puja')
            ->assertJsonPath('data.0.cashback_earned', 100);
    }

    public function test_wallet_history_distinguishes_main_cashback_and_refund_sources(): void
    {
        DB::table('user_wallets')->where('userId', $this->customer->id)->update([
            'amount' => 500.00,
            'customer_funded_balance' => 350.00,
            'cashback_balance' => 150.00,
        ]);

        WalletBalanceService::debitCashbackFirst($this->customer->id, 200.00, 'puja', 42, 'Puja payment', 'pay_puja_42');
        WalletBalanceService::credit($this->customer->id, 150.00, 'cashback', 'refund', 'puja', 42, 'Puja cashback refund', 'ref_cb_42');
        WalletBalanceService::credit($this->customer->id, 50.00, 'customer', 'refund', 'puja', 42, 'Puja main refund', 'ref_cust_42');

        $this->actAsCustomer($this->customer);

        $res = $this->getJson('/api/wallet/history');
        $res->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('pagination.total', 4);

        $types = collect($res->json('data'))->pluck('funding_source')->all();
        $this->assertContains('cashback', $types);
        $this->assertContains('customer', $types);

        $cbRes = $this->getJson('/api/cashback/history');
        $cbTypes = collect($cbRes->json('data'))->pluck('transaction_type')->all();
        $this->assertContains('CASHBACK_USED', $cbTypes);
        $this->assertContains('CASHBACK_REFUNDED', $cbTypes);
    }

    public function test_checkout_breakdown_uses_cashback_first_then_main_balance(): void
    {
        DB::table('user_wallets')->where('userId', $this->customer->id)->update([
            'amount' => 500.00,
            'customer_funded_balance' => 350.00,
            'cashback_balance' => 150.00,
        ]);
        CashbackSetting::where('service_key', 'puja')->update(['is_enabled' => true, 'percentage' => 10]);
        $pujaId = DB::table('pujas')->insertGetId(['puja_title' => 'Rudrabhishek', 'puja_price' => 1000.00]);

        $this->actAsCustomer($this->customer);

        $res = $this->postJson('/api/checkout/breakdown', [
            'service_type' => 'puja',
            'puja_id' => $pujaId,
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [
                    'service_type' => 'puja',
                    'service_amount' => 1000.0,
                    'discount_amount' => 0.0,
                    'gst_amount' => 180.0,
                    'payable_amount' => 1180.0,
                    'total_balance_available' => 500.0,
                    'main_balance_available' => 350.0,
                    'cashback_balance_available' => 150.0,
                    'cashback_balance_used' => 150.0,
                    'main_balance_used' => 350.0,
                    'wallet_amount_used' => 500.0,
                    'remaining_payable' => 680.0,
                    'cashback_enabled' => true,
                    'estimated_cashback_percentage' => 10.0,
                    'eligible_cashback_amount' => 850.0,
                    'estimated_cashback_amount' => 85.0,
                    'currency' => 'INR',
                ],
            ]);
    }

    public function test_consultation_breakdown_shows_what_the_booking_charges(): void
    {
        config(['promo.enabled' => true]);
        foreach (['promo_codes', 'promo_code_usages'] as $table) {
            Schema::create($table, fn (Blueprint $t) => $t->id());
        }
        $this->partialMock(\App\Services\PromoCodeService::class, function ($mock) {
            $mock->shouldReceive('validateEligibility')->andReturn(['ok' => true, 'discount_amount' => 100.0]);
        });
        $this->actAsCustomer($this->customer);

        // Booking: 500 + 18% GST (90) - promo 100.
        $this->postJson('/api/checkout/breakdown', ['service_type' => 'consultation', 'amount' => 500, 'promo_code' => 'WELCOME20'])
            ->assertOk()
            ->assertJsonPath('data.gst_amount', 90)
            ->assertJsonPath('data.payable_amount', 490)
            ->assertJsonPath('data.total_balance_available', 350);
    }

    public function test_old_cashback_in_the_wallet_does_not_hide_the_new_cashback(): void
    {
        DB::table('user_wallets')->where('userId', $this->customer->id)->update([
            'amount' => 860.00,
            'customer_funded_balance' => 762.00,
            'cashback_balance' => 98.00,
        ]);
        CashbackSetting::whereIn('service_key', ['consultation', 'reiki', 'puja'])
            ->update(['is_enabled' => true, 'percentage' => 20, 'min_order_amount' => 500]);
        $this->actAsCustomer($this->customer);

        foreach (['consultation', 'reiki'] as $service) {
            $this->postJson('/api/checkout/breakdown', ['service_type' => $service, 'amount' => 500])
                ->assertOk()
                ->assertJsonPath('data.cashback_balance_used', 98)
                ->assertJsonPath('data.estimated_cashback_amount', 100)
                ->assertJsonPath('data.estimated_cashback_amount_online', 100);
            // The minimum order amount still applies.
            $this->postJson('/api/checkout/breakdown', ['service_type' => $service, 'amount' => 499])
                ->assertOk()
                ->assertJsonPath('data.estimated_cashback_amount', 0)
                ->assertJsonPath('data.estimated_cashback_amount_online', 0);
        }

        // Puja: 500 - 98 old cashback is below the minimum when paid from the wallet only.
        $pujaId = DB::table('pujas')->insertGetId(['puja_title' => 'Lakshmi Puja', 'puja_price' => 500.00]);
        $this->postJson('/api/checkout/breakdown', ['service_type' => 'puja', 'puja_id' => $pujaId])
            ->assertOk()
            ->assertJsonPath('data.estimated_cashback_amount', 0)
            ->assertJsonPath('data.estimated_cashback_amount_online', 100);
    }

    public function test_checkout_breakdown_when_cashback_disabled(): void
    {
        CashbackSetting::where('service_key', 'astro_shop')->update(['is_enabled' => false, 'percentage' => 20]);
        $productId = DB::table('astromall_products')->insertGetId([
            'name' => 'Rudraksha',
            'amount' => 500.00,
            'delivery_charge' => 50.00,
        ]);

        $this->actAsCustomer($this->customer);

        $res = $this->postJson('/api/checkout/breakdown', [
            'service_type' => 'astro_shop',
            'product_id' => $productId,
            'quantity' => 1,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.cashback_enabled', false)
            ->assertJsonPath('data.estimated_cashback_percentage', 0)
            ->assertJsonPath('data.estimated_cashback_amount', 0);
    }

    public function test_booking_cashback_status_and_puja_order_details(): void
    {
        CashbackSetting::where('service_key', 'puja')->update(['is_enabled' => true, 'percentage' => 10]);

        $pujaId = DB::table('pujas')->insertGetId(['puja_title' => 'Navgrah Puja', 'puja_price' => 1000.00]);
        $orderId = DB::table('puja_orders')->insertGetId([
            'user_id' => $this->customer->id,
            'puja_id' => $pujaId,
            'puja_name' => 'Navgrah Puja',
            'order_total_price' => 1000.00,
            'puja_order_status' => 'completed',
        ]);

        CashbackService::creditForService($this->customer->id, 'puja', $orderId, 1000.00, 'Navgrah Puja');

        $this->actAsCustomer($this->customer);

        $statusRes = $this->getJson('/api/cashback/booking-status?service_type=puja&reference_id=' . $orderId);
        $statusRes->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.service_type', 'puja')
            ->assertJsonPath('data.reference_id', $orderId)
            ->assertJsonPath('data.cashback_earned', 100)
            ->assertJsonPath('data.cashback_status', 'credited');

        $detailRes = $this->postJson('/api/getPujaOrderDetails', ['id' => $orderId]);
        $detailRes->assertStatus(200)
            ->assertJsonPath('cashback_summary.reference_id', $orderId)
            ->assertJsonPath('cashback_summary.cashback_earned', 100)
            ->assertJsonPath('cashback_summary.cashback_status', 'credited');
    }

    public function test_unauthorized_access_is_rejected_with_401(): void
    {
        $this->getJson('/api/wallet/summary')->assertStatus(401);
        $this->postJson('/api/checkout/breakdown', ['service_type' => 'puja'])->assertStatus(401);
        $this->getJson('/api/cashback/history')->assertStatus(401);
        $this->getJson('/api/wallet/history')->assertStatus(401);
        $this->getJson('/api/cashback/booking-status?service_type=puja&reference_id=1')->assertStatus(401);
    }

    public function test_cross_customer_isolation_blocks_other_users_booking_and_history(): void
    {
        CashbackSetting::where('service_key', 'puja')->update(['is_enabled' => true, 'percentage' => 10]);
        $orderId = DB::table('puja_orders')->insertGetId([
            'user_id' => $this->otherCustomer->id,
            'puja_name' => 'Private Puja',
            'order_total_price' => 1000.00,
        ]);
        CashbackService::creditForService($this->otherCustomer->id, 'puja', $orderId, 1000.00, 'Private Puja');

        $this->actAsCustomer($this->customer);

        $this->getJson('/api/cashback/booking-status?service_type=puja&reference_id=' . $orderId)
            ->assertStatus(404);

        $this->getJson('/api/cashback/history')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_duplicate_cashback_transaction_is_prevented(): void
    {
        CashbackSetting::where('service_key', 'puja')->update(['is_enabled' => true, 'percentage' => 10]);

        $first = CashbackService::creditForService($this->customer->id, 'puja', 999, 1000.00, 'Puja #999');
        $second = CashbackService::creditForService($this->customer->id, 'puja', 999, 1000.00, 'Puja #999');

        $this->assertTrue((bool) ($first['credited'] ?? false));
        $this->assertTrue((bool) ($second['duplicate'] ?? false));
        $this->assertSame(1, CashbackTransaction::where('user_id', $this->customer->id)->where('reference_id', 999)->count());
    }

    public function test_minimum_order_amount_blocks_cashback_below_500_and_is_admin_configurable(): void
    {
        CashbackSetting::where('service_key', 'astro_shop')->update([
            'is_enabled' => true,
            'percentage' => 20,
            'min_order_amount' => 500,
        ]);

        $p499 = DB::table('astromall_products')->insertGetId(['name' => 'Small Item', 'amount' => 499.00, 'delivery_charge' => 0]);
        $p500 = DB::table('astromall_products')->insertGetId(['name' => 'Eligible Item', 'amount' => 500.00, 'delivery_charge' => 0]);

        $this->actAsCustomer($this->customer);

        // Below 500 -> estimated cashback is 0
        $this->postJson('/api/checkout/breakdown', ['service_type' => 'astro_shop', 'product_id' => $p499])
            ->assertStatus(200)
            ->assertJsonPath('data.min_order_amount', 500)
            ->assertJsonPath('data.estimated_cashback_amount', 0);

        // At 500 -> estimated cashback is 100 (20% of 500)
        $this->postJson('/api/checkout/breakdown', ['service_type' => 'astro_shop', 'product_id' => $p500])
            ->assertStatus(200)
            ->assertJsonPath('data.min_order_amount', 500)
            ->assertJsonPath('data.estimated_cashback_amount', 100);

        // Service-level credit below 500 is rejected
        $below = CashbackService::creditForService($this->customer->id, 'astro_shop', 701, 499.00);
        $this->assertFalse((bool) ($below['credited'] ?? true));
        $this->assertSame('below_min_amount', $below['reason'] ?? null);

        // Admin lowers min_order_amount to 300 -> 499 now qualifies
        $this->actingAs($this->customer, 'web');
        $adminCtrl = app(\App\Http\Controllers\Admin\CashbackSettingController::class);
        $req = \Illuminate\Http\Request::create('/admin/update-cashback-settings', 'POST', [
            'service_key' => 'astro_shop',
            'is_enabled' => true,
            'percentage' => 20,
            'min_order_amount' => 300,
        ]);
        $adminRes = $adminCtrl->update($req);
        $this->assertSame(200, $adminRes->getStatusCode());

        $this->assertSame(300.0, (float) CashbackSetting::where('service_key', 'astro_shop')->value('min_order_amount'));
        $after = CashbackService::creditForService($this->customer->id, 'astro_shop', 702, 499.00);
        $this->assertTrue((bool) ($after['credited'] ?? false));
    }
}
