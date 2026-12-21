<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Admin\AdminPromoCodeController;
use App\Http\Controllers\API\User\ConsultationBookingController;
use App\Http\Controllers\API\User\PromoCodeController;
use App\Http\Controllers\API\User\PujaController;
use App\Http\Controllers\API\User\UserOrderController;
use App\Models\PromoCode;
use App\Models\PromoCodeUsage;
use App\Models\UserModel\User;
use App\Services\PromoCodeService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PromoCodeSystemTest extends TestCase
{
    private User $customer;
    private User $customer2;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'promo.enabled' => true,
            'promo.reservation_ttl_minutes' => 15,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createTestSchema();

        $this->customer = User::create([
            'name' => 'Customer One',
            'contactNo' => '9800000001',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->customer2 = User::create([
            'name' => 'Customer Two',
            'contactNo' => '9800000002',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->admin = User::create([
            'name' => 'Admin User',
            'contactNo' => '9800000099',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        DB::table('user_roles')->insert([
            ['userId' => $this->customer->id, 'roleId' => 3],
            ['userId' => $this->customer2->id, 'roleId' => 3],
            ['userId' => $this->admin->id, 'roleId' => 1],
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->customer->id, 'amount' => 5000.00, 'createdBy' => 1, 'modifiedBy' => 1],
            ['userId' => $this->customer2->id, 'amount' => 5000.00, 'createdBy' => 1, 'modifiedBy' => 1],
        ]);

        DB::table('pujas')->insert(['id' => 1, 'puja_title' => 'Rudrabhishek', 'puja_price' => 1000.00]);
        DB::table('pujapackages')->insert(['id' => 1, 'package_price' => 1000.00]);

        DB::table('astrologers')->insert(['id' => 10, 'userId' => 99, 'name' => 'Acharya', 'isActive' => 1]);
        DB::table('astrologer_types')->insert(['id' => 1, 'name' => 'Career', 'isActive' => 1]);
        DB::table('reiki_services')->insert(['id' => 1, 'name' => 'Reiki Healing', 'isActive' => 1]);
        DB::table('astrologer_consultation_services')->insert([
            'astrologer_id' => 10,
            'consultation_service_id' => 1,
            'price' => 500.00,
            'duration' => 30,
            'is_active' => 1,
        ]);
        DB::table('astrologer_reiki_services')->insert([
            'astrologer_id' => 10,
            'reiki_service_id' => 1,
            'price' => 1500.00,
            'duration' => 45,
            'is_active' => 1,
        ]);

        DB::table('astromall_products')->insert([
            'id' => 1,
            'name' => 'Rudraksha',
            'productCategoryId' => 1,
            'amount' => 400.00,
            'delivery_charge' => 50.00,
            'isActive' => 1,
            'isDelete' => 0,
        ]);
        DB::table('order_addresses')->insert([
            'id' => 1,
            'userId' => $this->customer->id,
            'phoneNumber' => '9800000001',
        ]);
    }

    private function createTestSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->nullable();
            $t->string('password')->nullable();
            $t->boolean('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->boolean('isActive')->default(true);
        });
        Schema::create('user_roles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->integer('roleId');
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });
        Schema::create('wallettransaction', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->boolean('isCredit')->default(false);
            $t->string('transactionType')->nullable();
            $t->unsignedBigInteger('orderId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->string('inr_usd_conversion_rate')->nullable();
            $t->timestamps();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        DB::table('systemflag')->insert(['name' => 'UsdtoInr', 'value' => '80']);

        Schema::create('pujas', function (Blueprint $t) {
            $t->id();
            $t->string('puja_title')->nullable();
            $t->decimal('puja_price', 10, 2)->default(0);
        });
        Schema::create('pujapackages', function (Blueprint $t) {
            $t->id();
            $t->decimal('package_price', 10, 2)->default(0);
        });
        Schema::create('puja_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('payment_status')->nullable();
            $t->decimal('order_price', 10, 2)->default(0);
            $t->decimal('order_total_price', 10, 2)->default(0);
            $t->unsignedBigInteger('promo_code_id')->nullable();
            $t->string('promo_code')->nullable();
            $t->decimal('original_amount', 10, 2)->nullable();
            $t->decimal('discount_amount', 10, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->boolean('isActive')->default(true);
            $t->timestamps();
        });
        Schema::create('astrologer_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->boolean('isActive')->default(true);
        });
        Schema::create('reiki_services', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->boolean('isActive')->default(true);
        });
        Schema::create('astrologer_consultation_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->unsignedBigInteger('consultation_service_id');
            $t->decimal('price', 10, 2)->default(0);
            $t->integer('duration')->default(30);
            $t->boolean('is_active')->default(true);
        });
        Schema::create('astrologer_reiki_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->unsignedBigInteger('reiki_service_id');
            $t->decimal('price', 10, 2)->default(0);
            $t->integer('duration')->default(45);
            $t->boolean('is_active')->default(true);
        });
        Schema::create('consultation_bookings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('astrologer_id');
            $t->unsignedBigInteger('consultation_service_id');
            $t->boolean('is_reiki')->default(0);
            $t->decimal('amount', 10, 2)->default(0);
            $t->decimal('gst', 10, 2)->default(0);
            $t->decimal('coupon_discount', 10, 2)->default(0);
            $t->decimal('total_amount', 10, 2)->default(0);
            $t->string('coupon_code')->nullable();
            $t->unsignedBigInteger('promo_code_id')->nullable();
            $t->string('promo_code')->nullable();
            $t->decimal('original_amount', 10, 2)->nullable();
            $t->decimal('discount_amount', 10, 2)->nullable();
            $t->string('payment_status')->nullable();
            $t->string('status')->nullable();
            $t->timestamps();
        });
        Schema::create('astromall_products', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->unsignedBigInteger('productCategoryId')->nullable();
            $t->decimal('amount', 10, 2)->default(0);
            $t->decimal('delivery_charge', 10, 2)->default(0);
            $t->boolean('isActive')->default(true);
            $t->boolean('isDelete')->default(false);
        });
        Schema::create('order_addresses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('phoneNumber')->nullable();
        });
        Schema::create('product_recommends', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('productId');
            $t->dateTime('recommDateTime')->nullable();
        });
        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('contactNo')->nullable();
            $t->unsignedBigInteger('productCategoryId')->nullable();
            $t->unsignedBigInteger('productId')->nullable();
            $t->unsignedBigInteger('orderAddressId')->nullable();
            $t->unsignedBigInteger('pro_recommend_id')->nullable();
            $t->decimal('payableAmount', 10, 2)->default(0);
            $t->decimal('delivery_charge', 10, 2)->default(0);
            $t->string('orderType')->nullable();
            $t->decimal('gstPercent', 5, 2)->nullable();
            $t->decimal('totalPayable', 10, 2)->default(0);
            $t->string('paymentMethod')->nullable();
            $t->string('orderStatus')->nullable();
            $t->string('couponCode')->nullable();
            $t->unsignedBigInteger('promo_code_id')->nullable();
            $t->string('promo_code')->nullable();
            $t->decimal('original_amount', 10, 2)->nullable();
            $t->decimal('discount_amount', 10, 2)->nullable();
            $t->string('inr_usd_conversion_rate')->nullable();
            $t->timestamps();
        });

        // Run our actual new migration
        (require database_path('migrations/2026_11_30_200000_create_promo_codes_tables.php'))->up();
    }

    public function test_promo_validation_calculation_limits_and_service_restrictions(): void
    {
        $ctrl = app(PromoCodeController::class);
        $this->actingAs($this->customer, 'api');

        $promo = PromoCode::create([
            'code' => 'WELCOME20',
            'discount_percentage' => 20,
            'max_discount_amount' => 150,
            'min_order_amount' => 500,
            'total_usage_limit' => 2,
            'per_user_usage_limit' => 1,
            'applicable_services' => ['puja', 'consultation'],
            'first_time_only' => false,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(5),
            'is_active' => true,
        ]);

        // 1. Valid promo (case-insensitive) + max discount cap (20% of 1000 = 200 -> capped at 150)
        $res = $ctrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
            'code' => 'welcome20',
            'service_type' => 'puja',
            'package_id' => 1,
        ]));
        $this->assertSame(200, $res->getStatusCode());
        $data = $res->getData(true)['data'];
        $this->assertEquals(1000.0, $data['original_amount']);
        $this->assertEquals(150.0, $data['discount_amount']);
        $this->assertEquals(850.0, $data['final_amount']);

        // 2. Unsupported services (chat, call, video, kundali, wallet_recharge)
        foreach (['chat', 'call', 'audio_call', 'video_call', 'kundali', 'wallet_recharge'] as $bad) {
            $r = $ctrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
                'code' => 'WELCOME20',
                'service_type' => $bad,
            ]));
            $this->assertSame(400, $r->getStatusCode(), "Expected 400 for {$bad}");
        }

        // 3. Consultation vs Reiki separation (promo only allows puja & consultation, NOT reiki)
        $reikiDenied = $ctrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
            'code' => 'WELCOME20',
            'service_type' => 'reiki',
            'astrologer_id' => 10,
            'service_id' => 1,
        ]));
        $this->assertSame(400, $reikiDenied->getStatusCode());

        // 4. Invalid, expired, not-yet-active, inactive, min order
        $this->assertSame(400, $ctrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
            'code' => 'NOPE',
            'service_type' => 'puja',
            'package_id' => 1,
        ]))->getStatusCode());

        PromoCode::create([
            'code' => 'EXPIRED10',
            'discount_percentage' => 10,
            'applicable_services' => ['puja'],
            'starts_at' => now()->subDays(5),
            'expires_at' => now()->subMinute(),
            'is_active' => true,
        ]);
        $this->assertSame(400, $ctrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
            'code' => 'EXPIRED10',
            'service_type' => 'puja',
            'package_id' => 1,
        ]))->getStatusCode());

        PromoCode::create([
            'code' => 'FUTURE10',
            'discount_percentage' => 10,
            'applicable_services' => ['puja'],
            'starts_at' => now()->addHour(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $this->assertSame(400, $ctrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
            'code' => 'FUTURE10',
            'service_type' => 'puja',
            'package_id' => 1,
        ]))->getStatusCode());

        $promo->update(['is_active' => false]);
        $this->assertSame(400, $ctrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
            'code' => 'WELCOME20',
            'service_type' => 'puja',
            'package_id' => 1,
        ]))->getStatusCode());
        $promo->update(['is_active' => true]);

        // Min order check (400 < 500)
        PromoCode::create([
            'code' => 'SHOP500',
            'discount_percentage' => 10,
            'min_order_amount' => 500,
            'applicable_services' => ['astro_shop'],
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $this->assertSame(400, $ctrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
            'code' => 'SHOP500',
            'service_type' => 'astro_shop',
            'product_id' => 1, // ₹400
        ]))->getStatusCode());
    }

    public function test_reservation_idempotent_confirm_release_limits_and_first_time_only(): void
    {
        $svc = app(PromoCodeService::class);
        $promo = PromoCode::create([
            'code' => 'FIRST10',
            'discount_percentage' => 10,
            'total_usage_limit' => 1,
            'per_user_usage_limit' => 1,
            'applicable_services' => ['puja', 'reiki'],
            'first_time_only' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        // Reserve for customer 1
        $r1 = $svc->reserve('FIRST10', 'puja', $this->customer->id, ['puja_id' => 1, 'package_id' => 1]);
        $this->assertTrue($r1['ok']);
        $this->assertEquals(900.0, $r1['final_amount']);

        // Second reservation for same or different user blocked by total_usage_limit=1
        $r2 = $svc->reserve('FIRST10', 'puja', $this->customer2->id, ['puja_id' => 1, 'package_id' => 1]);
        $this->assertFalse($r2['ok']);

        // Release on payment failure restores quota
        $svc->releaseUsage($r1['usage_id']);
        $r3 = $svc->reserve('FIRST10', 'reiki', $this->customer2->id, ['astrologer_id' => 10, 'service_id' => 1]);
        $this->assertTrue($r3['ok']);
        $this->assertEquals(150.0, $r3['discount_amount']); // 10% of 1500

        // Confirm usage -> idempotent on callback retry
        $u1 = $svc->confirmUsage($r3['usage_id'], ['booking_id' => 55, 'payment_reference' => 'pay_123']);
        $u2 = $svc->confirmUsage($r3['usage_id'], ['booking_id' => 55, 'payment_reference' => 'pay_123']);
        $this->assertSame(PromoCodeUsage::STATUS_USED, $u1->status);
        $this->assertSame(PromoCodeUsage::STATUS_USED, $u2->status);
        $this->assertSame(1, PromoCodeUsage::where('promo_code_id', $promo->id)->where('status', PromoCodeUsage::STATUS_USED)->count());

        // First-time-only blocks customer2 on a different first_time_only promo
        PromoCode::create([
            'code' => 'FIRST20',
            'discount_percentage' => 20,
            'applicable_services' => ['puja'],
            'first_time_only' => true,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $ftBlock = $svc->reserve('FIRST20', 'puja', $this->customer2->id, ['puja_id' => 1, 'package_id' => 1]);
        $this->assertFalse($ftBlock['ok']);
    }

    public function test_astro_shop_checkout_and_admin_authorization(): void
    {
        PromoCode::create([
            'code' => 'SHOP20',
            'discount_percentage' => 20,
            'applicable_services' => ['astro_shop'],
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        // Shop checkout: product ₹400 * qty 2 = ₹800; 20% discount = ₹160 -> ₹640 + ₹50 delivery = ₹690 (delivery NOT discounted)
        $orderCtrl = app(UserOrderController::class);
        $this->actingAs($this->customer, 'api');
        $req = Request::create('/api/userOrder/add', 'POST', [
            'productId' => 1,
            'quantity' => 2,
            'orderAddressId' => 1,
            'payableAmount' => 800,
            'promo_code' => 'SHOP20',
        ]);
        $res = $orderCtrl->addUserOrder($req);
        $this->assertSame(200, $res->getStatusCode(), $res->getContent());
        $order = DB::table('order_request')->latest('id')->first();
        $this->assertEquals(690.0, (float) $order->totalPayable);
        $this->assertEquals('SHOP20', $order->promo_code);
        $this->assertEquals(160.0, (float) $order->discount_amount);
        $this->assertEquals(4310.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // Customer cannot access admin promo route (403)
        $custToken = auth('api')->login($this->customer);
        $adminRouteRes = $this->withHeader('Authorization', 'Bearer ' . $custToken)
            ->postJson('/api/admin/promo-codes', ['code' => 'HACK50']);
        $adminRouteRes->assertStatus(403);

        // Unauthorized unauthenticated customer blocked (401)
        auth('api')->logout();
        $this->withHeaders([])->postJson('/api/promo-codes/validate', ['code' => 'SHOP20', 'service_type' => 'astro_shop'])
            ->assertStatus(401);

        // Admin CRUD succeeds
        $adminCtrl = app(AdminPromoCodeController::class);
        $this->actingAs($this->admin, 'api');
        $created = $adminCtrl->store(Request::create('/api/admin/promo-codes', 'POST', [
            'code' => 'ADMIN25',
            'discount_percentage' => 25,
            'applicable_services' => ['puja', 'reiki'],
            'starts_at' => now()->toDateTimeString(),
            'expires_at' => now()->addDays(7)->toDateTimeString(),
        ]));
        $this->assertSame(201, $created->getStatusCode());
    }
}
