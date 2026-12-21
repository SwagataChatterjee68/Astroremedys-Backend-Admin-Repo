<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\ConsultationBookingController;
use App\Http\Controllers\API\User\PromoCodeController;
use App\Http\Controllers\API\User\PujaController;
use App\Http\Controllers\API\User\UserOrderController;
use App\Models\PromoCode;
use App\Models\PromoCodeUsage;
use App\Models\UserModel\User;
use App\Services\PromoCodeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PromoCodeSecurityAndFlowTest extends TestCase
{
    private User $customer;
    private User $customer2;
    private User $usdCustomer;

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
        $pdo = DB::connection('sqlite')->getPdo();
        $pdo->sqliteCreateFunction('GET_LOCK', fn ($k, $t) => 1, 2);
        $pdo->sqliteCreateFunction('RELEASE_LOCK', fn ($k) => 1, 1);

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
        $this->usdCustomer = User::create([
            'name' => 'USD Customer',
            'contactNo' => '5550000003',
            'countryCode' => '+1',
            'password' => Hash::make('secret'),
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->customer->id, 'amount' => 5000.00, 'createdBy' => 1, 'modifiedBy' => 1],
            ['userId' => $this->customer2->id, 'amount' => 50.00, 'createdBy' => 1, 'modifiedBy' => 1],
            ['userId' => $this->usdCustomer->id, 'amount' => 2000.00, 'createdBy' => 1, 'modifiedBy' => 1],
        ]);

        DB::table('pujas')->insert(['id' => 1, 'puja_title' => 'Rudrabhishek', 'puja_price' => 1000.00]);
        DB::table('puja_package')->insert(['id' => 1, 'package_price' => 1000.00]);

        DB::table('astrologers')->insert(['id' => 10, 'userId' => 99, 'name' => 'Acharya', 'isActive' => 1, 'isVerified' => 1, 'isDelete' => 0]);
        DB::table('astrologer_types')->insert(['id' => 1, 'name' => 'Career', 'isActive' => 1]);
        DB::table('astrologer_consultation_services')->insert([
            'astrologer_id' => 10,
            'consultation_service_id' => 1,
            'price' => 500.00,
            'duration' => 30,
            'is_active' => 1,
        ]);

        DB::table('astromall_products')->insert([
            ['id' => 1, 'name' => 'Rudraksha', 'amount' => 400.00, 'delivery_charge' => 50.00, 'isActive' => 1, 'isDelete' => 0],
            ['id' => 2, 'name' => 'USD Mala', 'amount' => 10.00, 'delivery_charge' => 2.00, 'isActive' => 1, 'isDelete' => 0],
        ]);
        DB::table('order_addresses')->insert([
            'id' => 1,
            'userId' => $this->customer->id,
            'name' => 'Home',
            'phoneNumber' => '9800000001',
        ]);
        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'UsdToInr', 'value' => '80'],
            ['name' => 'Gst', 'value' => '0'],
            ['name' => 'currencySymbol', 'value' => '₹'],
            ['name' => 'pujaRefCommission', 'value' => '0'],
        ]);
    }

    private function createTestSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->default('+91');
            $t->string('email')->nullable();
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
            $t->unsignedBigInteger('orderId')->nullable();
            $t->decimal('amount', 12, 2);
            $t->boolean('isCredit')->default(false);
            $t->string('transactionType')->nullable();
            $t->decimal('inr_usd_conversion_rate', 10, 2)->nullable();
            $t->timestamps();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        Schema::create('pujas', function (Blueprint $t) {
            $t->id();
            $t->string('puja_title')->nullable();
            $t->decimal('puja_price', 10, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('puja_package', function (Blueprint $t) {
            $t->id();
            $t->decimal('package_price', 10, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('puja_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('astrologer_id')->nullable();
            $t->unsignedBigInteger('puja_id')->nullable();
            $t->string('puja_name')->nullable();
            $t->unsignedBigInteger('package_id')->nullable();
            $t->string('package_name')->nullable();
            $t->string('package_person')->nullable();
            $t->decimal('order_price', 10, 2)->default(0);
            $t->decimal('order_total_price', 10, 2)->default(0);
            $t->string('payment_type')->nullable();
            $t->string('payment_status')->nullable();
            $t->string('puja_order_status')->nullable();
            $t->string('status')->nullable();
            $t->string('pandit_acceptance')->nullable();
            $t->string('refund_status')->nullable();
            $t->decimal('refund_amount', 10, 2)->default(0);
            $t->decimal('inr_usd_conversion_rate', 10, 2)->nullable();
            $t->integer('puja_duration')->nullable();
            $t->unsignedBigInteger('address_id')->nullable();
            $t->string('address_name')->nullable();
            $t->string('gotra')->nullable();
            $t->string('address_number')->nullable();
            $t->string('address_flatno')->nullable();
            $t->string('address_city')->nullable();
            $t->string('address_state')->nullable();
            $t->string('address_country')->nullable();
            $t->string('address_pincode')->nullable();
            $t->string('address_landmark')->nullable();
            $t->string('payment_id')->nullable();
            $t->string('puja_start_datetime')->nullable();
            $t->string('puja_end_datetime')->nullable();
            $t->unsignedBigInteger('promo_code_id')->nullable();
            $t->string('promo_code')->nullable();
            $t->decimal('original_amount', 10, 2)->nullable();
            $t->decimal('discount_amount', 10, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->string('name')->nullable();
            $t->boolean('isActive')->default(true);
            $t->boolean('isVerified')->default(true);
            $t->boolean('isDelete')->default(false);
            $t->timestamps();
        });
        Schema::create('astrologer_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->boolean('isActive')->default(true);
            $t->timestamps();
        });
        Schema::create('reiki_services', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->boolean('isActive')->default(true);
            $t->timestamps();
        });
        Schema::create('astrologer_consultation_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->unsignedBigInteger('consultation_service_id');
            $t->decimal('price', 10, 2);
            $t->integer('duration')->default(30);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('consultation_bookings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('astrologer_id');
            $t->unsignedBigInteger('consultation_service_id')->nullable();
            $t->unsignedBigInteger('service_type_id')->nullable();
            $t->tinyInteger('is_reiki')->default(0);
            $t->string('booking_date');
            $t->string('booking_time');
            $t->dateTime('slot_start_datetime')->nullable();
            $t->dateTime('slot_end_datetime')->nullable();
            $t->integer('duration')->default(30);
            $t->integer('duration_minutes')->default(30);
            $t->string('end_time')->nullable();
            $t->string('consultation_mode')->nullable();
            $t->string('status')->default('confirmed');
            $t->string('payment_method')->nullable();
            $t->string('payment_status')->nullable();
            $t->string('payment_id')->nullable();
            $t->decimal('amount', 10, 2)->default(0);
            $t->decimal('gst', 10, 2)->default(0);
            $t->decimal('gst_amount', 10, 2)->default(0);
            $t->decimal('coupon_discount', 10, 2)->default(0);
            $t->decimal('total_amount', 10, 2)->default(0);
            $t->string('coupon_code')->nullable();
            $t->decimal('discount_amount', 10, 2)->default(0);
            $t->unsignedBigInteger('promo_code_id')->nullable();
            $t->string('promo_code')->nullable();
            $t->decimal('original_amount', 10, 2)->nullable();
            $t->string('practitioner_acceptance')->nullable();
            $t->string('session_status')->nullable();
            $t->string('settlement_status')->nullable();
            $t->text('user_notes')->nullable();
            $t->string('agora_channel_name')->nullable();
            $t->string('booked_by')->nullable();
            $t->timestamps();
        });
        Schema::create('scheduled_booking_histories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('booking_id');
            $t->string('action')->nullable();
            $t->string('old_status')->nullable();
            $t->string('new_status')->nullable();
            $t->unsignedBigInteger('performed_by')->nullable();
            $t->string('performed_by_type')->nullable();
            $t->text('reason')->nullable();
            $t->json('metadata')->nullable();
            $t->timestamps();
        });
        Schema::create('scheduled_slot_reservations', function (Blueprint $t) {
            $t->id();
            $t->string('token')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('astrologer_id')->nullable();
            $t->string('booking_date')->nullable();
            $t->string('booking_time')->nullable();
            $t->dateTime('slot_start_datetime')->nullable();
            $t->dateTime('slot_end_datetime')->nullable();
            $t->string('status')->nullable();
            $t->dateTime('expires_at')->nullable();
            $t->timestamps();
        });
        Schema::create('astromall_products', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->decimal('amount', 10, 2)->default(0);
            $t->decimal('delivery_charge', 10, 2)->default(0);
            $t->tinyInteger('isActive')->default(1);
            $t->tinyInteger('isDelete')->default(0);
            $t->timestamps();
        });
        Schema::create('order_addresses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('phoneNumber')->nullable();
        });
        Schema::create('product_recommends', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('productId');
            $t->dateTime('recommDateTime')->nullable();
        });
        Schema::create('puja_recommends', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('puja_id')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->string('isPurchased')->default('0');
            $t->dateTime('recommDateTime')->nullable();
        });
        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('contactNo')->nullable();
            $t->unsignedBigInteger('productCategoryId')->nullable();
            $t->unsignedBigInteger('productId')->nullable();
            $t->unsignedBigInteger('puja_id')->nullable();
            $t->unsignedBigInteger('package_id')->nullable();
            $t->unsignedBigInteger('orderAddressId')->nullable();
            $t->unsignedBigInteger('pro_recommend_id')->nullable();
            $t->decimal('payableAmount', 10, 2)->default(0);
            $t->decimal('delivery_charge', 10, 2)->default(0);
            $t->string('orderType')->nullable();
            $t->decimal('gstPercent', 5, 2)->nullable();
            $t->decimal('totalPayable', 10, 2)->default(0);
            $t->string('paymentMethod')->nullable();
            $t->string('orderStatus')->nullable();
            $t->decimal('inr_usd_conversion_rate', 10, 2)->nullable();
            $t->string('couponCode')->nullable();
            $t->unsignedBigInteger('promo_code_id')->nullable();
            $t->string('promo_code')->nullable();
            $t->decimal('original_amount', 10, 2)->nullable();
            $t->decimal('discount_amount', 10, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('payment', function (Blueprint $t) {
            $t->id();
            $t->decimal('amount', 10, 2)->default(0);
            $t->decimal('cashback_amount', 10, 2)->default(0);
            $t->unsignedBigInteger('userId');
            $t->string('paymentStatus')->nullable();
            $t->string('paymentReference')->nullable();
            $t->string('payment_for')->nullable();
            $t->json('payment_order_info')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });
        Schema::create('user_notifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('title')->nullable();
            $t->text('description')->nullable();
            $t->unsignedBigInteger('notificationId')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->integer('notification_type')->default(0);
            $t->timestamps();
        });
        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('couponCode');
            $t->string('name')->nullable();
            $t->decimal('minAmount', 10, 2)->nullable();
            $t->decimal('maxAmount', 10, 2)->nullable();
            $t->dateTime('validFrom')->nullable();
            $t->dateTime('validTo')->nullable();
            $t->boolean('isActive')->default(true);
            $t->boolean('isDelete')->default(false);
        });
        Schema::create('promo_codes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 64)->unique();
            $t->decimal('discount_percentage', 5, 2);
            $t->decimal('max_discount_amount', 10, 2)->nullable();
            $t->decimal('min_order_amount', 10, 2)->default(0);
            $t->unsignedInteger('total_usage_limit')->nullable();
            $t->unsignedInteger('per_user_usage_limit')->default(1);
            $t->json('applicable_services');
            $t->boolean('first_time_only')->default(false);
            $t->dateTime('starts_at');
            $t->dateTime('expires_at');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('promo_code_usages', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('promo_code_id');
            $t->unsignedBigInteger('user_id');
            $t->string('service_type', 32);
            $t->unsignedBigInteger('booking_id')->nullable();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->string('payment_reference', 120)->nullable();
            $t->decimal('original_amount', 10, 2);
            $t->decimal('discount_amount', 10, 2);
            $t->decimal('final_amount', 10, 2);
            $t->string('status', 16)->default('RESERVED');
            $t->dateTime('reservation_expires_at')->nullable();
            $t->timestamps();
        });
    }

    public function test_validate_reserved_usage_blocks_all_tampering_vectors(): void
    {
        $svc = app(PromoCodeService::class);
        $promo = PromoCode::create([
            'code' => 'SEC20',
            'discount_percentage' => 20,
            'per_user_usage_limit' => 10,
            'applicable_services' => ['puja', 'consultation'],
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $res = $svc->reserve('SEC20', 'puja', $this->customer->id, [
            'puja_id' => 1,
            'package_id' => 1,
            'payment_reference' => 'order_rzp_111',
        ]);
        $this->assertTrue($res['ok']);
        $usageId = $res['usage_id'];

        // 1. Another user cannot use customer1's reservation, and customer1's reservation stays RESERVED
        $otherUser = $svc->validateReservedUsage($usageId, $this->customer2->id, 'puja', 1000.00, 'order_rzp_111');
        $this->assertFalse($otherUser['ok']);
        $this->assertSame(PromoCodeUsage::STATUS_RESERVED, PromoCodeUsage::find($usageId)->status);

        // 2. Payment reference mismatch (Razorpay order_id tampered)
        $refMismatch = $svc->validateReservedUsage($usageId, $this->customer->id, 'puja', 1000.00, 'order_rzp_999');
        $this->assertFalse($refMismatch['ok']);

        // 3. Valid check passes
        $valid = $svc->validateReservedUsage($usageId, $this->customer->id, 'puja', 1000.00, 'order_rzp_111');
        $this->assertTrue($valid['ok']);
        $this->assertEquals(800.00, $valid['final_amount']);

        // 4. Amount mismatch releases reservation
        $amtMismatch = $svc->validateReservedUsage($usageId, $this->customer->id, 'puja', 2000.00, 'order_rzp_111');
        $this->assertFalse($amtMismatch['ok']);
        $this->assertSame(PromoCodeUsage::STATUS_RELEASED, PromoCodeUsage::find($usageId)->status);

        // 5. Expired reservation is rejected & released
        $res2 = $svc->reserve('SEC20', 'consultation', $this->customer->id, ['astrologer_id' => 10, 'service_id' => 1]);
        PromoCodeUsage::where('id', $res2['usage_id'])->update(['reservation_expires_at' => now()->subMinute()]);
        $expired = $svc->validateReservedUsage($res2['usage_id'], $this->customer->id, 'consultation', 500.00);
        $this->assertFalse($expired['ok']);
        $this->assertSame(PromoCodeUsage::STATUS_RELEASED, PromoCodeUsage::find($res2['usage_id'])->status);

        // 6. Wrong service_type is rejected & released
        $res3 = $svc->reserve('SEC20', 'puja', $this->customer->id, ['puja_id' => 1, 'package_id' => 1]);
        $wrongSvc = $svc->validateReservedUsage($res3['usage_id'], $this->customer->id, 'consultation', 1000.00);
        $this->assertFalse($wrongSvc['ok']);
        $this->assertSame(PromoCodeUsage::STATUS_RELEASED, PromoCodeUsage::find($res3['usage_id'])->status);

        // 7. Already USED reservation cannot be reused
        $res4 = $svc->reserve('SEC20', 'puja', $this->customer->id, ['puja_id' => 1, 'package_id' => 1]);
        $svc->confirmUsage($res4['usage_id'], ['booking_id' => 77]);
        $reused = $svc->validateReservedUsage($res4['usage_id'], $this->customer->id, 'puja', 1000.00);
        $this->assertFalse($reused['ok']);
    }

    public function test_consultation_and_puja_release_reservation_on_early_failure(): void
    {
        PromoCode::create([
            'code' => 'REL20',
            'discount_percentage' => 20,
            'applicable_services' => ['consultation', 'puja'],
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        // customer2 has only Rs 50; consultation after 20% off Rs 500 is Rs 400 -> insufficient wallet
        $consultCtrl = app(ConsultationBookingController::class);
        $this->actingAs($this->customer2, 'api');
        $req = Request::create('/api/consultation/book', 'POST', [
            'astrologer_id' => 10,
            'consultation_service_id' => 1,
            'is_reiki' => 0,
            'booking_date' => now()->addDays(2)->format('Y-m-d'),
            'booking_time' => '10:00',
            'consultation_mode' => 'video',
            'payment_method' => 'wallet',
            'promo_code' => 'REL20',
        ]);
        $res = $consultCtrl->bookConsultation($req);
        $this->assertSame(400, $res->getData(true)['status'], $res->getContent());
        $this->assertSame(0, PromoCodeUsage::where('user_id', $this->customer2->id)->where('status', PromoCodeUsage::STATUS_RESERVED)->count());
        $this->assertSame(1, PromoCodeUsage::where('user_id', $this->customer2->id)->where('status', PromoCodeUsage::STATUS_RELEASED)->count());

        // Puja verifyPujaPayment with mismatched razorpay_order_id rejects tampered usage
        $svc = app(PromoCodeService::class);
        $pujaRes = $svc->reserve('REL20', 'puja', $this->customer->id, [
            'puja_id' => 1,
            'package_id' => 1,
            'payment_reference' => 'order_real_1',
        ]);
        $pujaCtrl = app(PujaController::class);
        $this->actingAs($this->customer, 'api');
        $pujaReq = Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'payment_type' => 'wallet',
            'promo_usage_id' => $pujaRes['usage_id'],
            'razorpay_order_id' => 'order_tampered_2',
        ]);
        $pujaVerify = $pujaCtrl->verifyPujaPayment($pujaReq);
        $this->assertSame(400, $pujaVerify->getStatusCode());
    }

    public function test_placed_puja_order_with_promo_and_feature_flag_disabled_regression(): void
    {
        PromoCode::create([
            'code' => 'PUJA20',
            'discount_percentage' => 20,
            'applicable_services' => ['puja'],
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $pujaCtrl = app(PujaController::class);
        $this->actingAs($this->customer, 'api');
        $req = Request::create('/api/placedPujaOrder', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'PUJA20',
        ]);
        $res = $pujaCtrl->placedPujaOrder($req);
        $this->assertSame(200, $res->getStatusCode(), $res->getContent());

        $order = DB::table('puja_orders')->latest('id')->first();
        $this->assertEquals(800.0, (float) $order->order_price);
        $this->assertEquals('PUJA20', $order->promo_code);
        $this->assertEquals(200.0, (float) $order->discount_amount);
        $this->assertEquals(4200.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
        $this->assertSame(1, PromoCodeUsage::where('user_id', $this->customer->id)->where('status', PromoCodeUsage::STATUS_USED)->count());

        // When feature flag is OFF, promo_code is ignored and full Rs 1000 is charged
        config(['promo.enabled' => false]);
        $req2 = Request::create('/api/placedPujaOrder', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'PUJA20',
        ]);
        $res2 = $pujaCtrl->placedPujaOrder($req2);
        $this->assertSame(200, $res2->getStatusCode(), $res2->getContent());
        $this->assertEquals(3200.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // Promo validation endpoint blocked when feature flag is OFF
        $promoCtrl = app(PromoCodeController::class);
        $valOff = $promoCtrl->validateCode(Request::create('/api/promo-codes/validate', 'POST', [
            'code' => 'PUJA20',
            'service_type' => 'puja',
        ]));
        $this->assertSame(400, $valOff->getStatusCode());
    }

    public function test_astro_shop_non_91_single_currency_conversion_and_insufficient_wallet(): void
    {
        PromoCode::create([
            'code' => 'USD25',
            'discount_percentage' => 25,
            'applicable_services' => ['astro_shop'],
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        // Product 2: $10 -> Rs 800. 25% off = Rs 200 -> Rs 600 subtotal.
        // Delivery: $2 -> Rs 160 (converted ONCE).
        // GST 10% on discounted subtotal (Rs 600) = Rs 60.
        // Total payable = 600 + 160 + 60 = Rs 820.
        $orderCtrl = app(UserOrderController::class);
        $this->actingAs($this->usdCustomer, 'api');
        $req = Request::create('/api/userOrder/add', 'POST', [
            'productId' => 2,
            'quantity' => 1,
            'orderAddressId' => 1,
            'gstPercent' => 10,
            'payableAmount' => 10,
            'promo_code' => 'USD25',
        ]);
        $res = $orderCtrl->addUserOrder($req);
        $this->assertSame(200, $res->getStatusCode(), $res->getContent());

        $order = DB::table('order_request')->latest('id')->first();
        $this->assertEquals(600.0, (float) $order->payableAmount);
        $this->assertEquals(160.0, (float) $order->delivery_charge);
        $this->assertEquals(820.0, (float) $order->totalPayable);
        $this->assertEquals(1180.0, (float) DB::table('user_wallets')->where('userId', $this->usdCustomer->id)->value('amount'));

        // Insufficient wallet for customer2 (balance Rs 50 vs Rs 350): no order created, wallet untouched, promo RELEASED
        $this->actingAs($this->customer2, 'api');
        $failReq = Request::create('/api/userOrder/add', 'POST', [
            'productId' => 1,
            'quantity' => 1,
            'orderAddressId' => 1,
            'payableAmount' => 400,
            'promo_code' => 'USD25',
        ]);
        $failRes = $orderCtrl->addUserOrder($failReq);
        $this->assertSame(400, $failRes->getStatusCode());
        $this->assertEquals(50.0, (float) DB::table('user_wallets')->where('userId', $this->customer2->id)->value('amount'));
        $this->assertSame(0, DB::table('order_request')->where('userId', $this->customer2->id)->count());
        $this->assertSame(1, PromoCodeUsage::where('user_id', $this->customer2->id)->where('status', PromoCodeUsage::STATUS_RELEASED)->count());
    }

    public function test_puja_duplicate_callback_100_percent_discount_and_gateway_exception_release(): void
    {
        PromoCode::create([
            'code' => 'FREE100',
            'discount_percentage' => 100,
            'applicable_services' => ['puja'],
            'per_user_usage_limit' => 5,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);
        PromoCode::create([
            'code' => 'GATE20',
            'discount_percentage' => 20,
            'applicable_services' => ['puja', 'consultation'],
            'per_user_usage_limit' => 5,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        DB::table('systemflag')->insert([
            ['name' => 'PaymentMode', 'value' => 'sandbox'],
            ['name' => 'razorpayTestingkeyId', 'value' => 'rzp_test_dummy'],
            ['name' => 'razorpayTestingSecretkey', 'value' => 'rzp_secret_dummy'],
        ]);

        $pujaCtrl = app(PujaController::class);
        $this->actingAs($this->customer, 'api');

        // 1. 100% discount refused by createRazorpayOrderForPuja (no silent Rs 1 charge) & reservation released
        $rzpFree = $pujaCtrl->createRazorpayOrderForPuja(Request::create('/api/puja/create-razorpay-order', 'POST', [
            'amount' => 1000,
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'FREE100',
        ]));
        $this->assertSame(400, $rzpFree->getStatusCode());
        $this->assertSame(0, PromoCodeUsage::where('user_id', $this->customer->id)->where('status', PromoCodeUsage::STATUS_RESERVED)->count());

        // 2. 100% discount succeeds via placedPujaOrder at Rs 0.00
        $freeWallet = $pujaCtrl->placedPujaOrder(Request::create('/api/placedPujaOrder', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'FREE100',
        ]));
        $this->assertSame(200, $freeWallet->getStatusCode(), $freeWallet->getContent());
        $this->assertEquals(5000.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // 3. Razorpay order creation exception in createRazorpayOrderForPuja releases reservation
        $rzpErr = $pujaCtrl->createRazorpayOrderForPuja(Request::create('/api/puja/create-razorpay-order', 'POST', [
            'amount' => 1000,
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'GATE20',
        ]));
        $this->assertSame(500, $rzpErr->getStatusCode());
        $this->assertSame(0, PromoCodeUsage::where('user_id', $this->customer->id)->where('status', PromoCodeUsage::STATUS_RESERVED)->count());

        // 4. Consultation createRazorpayOrder exception releases reservation
        $consultCtrl = app(ConsultationBookingController::class);
        $cRzpErr = $consultCtrl->createRazorpayOrder(Request::create('/api/consultation/create-razorpay-order', 'POST', [
            'amount' => 500,
            'astrologer_id' => 10,
            'consultation_service_id' => 1,
            'promo_code' => 'GATE20',
        ]));
        $this->assertSame(500, $cRzpErr->getStatusCode());
        $this->assertSame(0, PromoCodeUsage::where('user_id', $this->customer->id)->where('status', PromoCodeUsage::STATUS_RESERVED)->count());

        // 5. Duplicate verifyPujaPayment callback with same payment_id (even WITHOUT promo_usage_id) is blocked
        $firstVerify = $pujaCtrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'payment_type' => 'online',
            'payment_id' => 'pay_dup_999',
            'promo_code' => 'GATE20',
        ]));
        $this->assertSame(200, $firstVerify->getStatusCode(), $firstVerify->getContent());
        $countBefore = DB::table('puja_orders')->where('payment_id', 'pay_dup_999')->count();
        $this->assertSame(1, $countBefore);

        $dupVerify = $pujaCtrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'payment_type' => 'online',
            'payment_id' => 'pay_dup_999',
        ]));
        $this->assertSame(400, $dupVerify->getStatusCode());
        $this->assertSame(1, DB::table('puja_orders')->where('payment_id', 'pay_dup_999')->count());
    }

    public function test_puja_rollback_on_exception_legacy_redirect_and_shop_delivery_tamper(): void
    {
        PromoCode::create([
            'code' => 'SAFE20',
            'discount_percentage' => 20,
            'applicable_services' => ['puja', 'astro_shop', 'consultation'],
            'per_user_usage_limit' => 5,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        // 1. Injected exception inside placedPujaOrder transaction rolls back wallet & puja_orders and releases promo
        DB::connection('sqlite')->getPdo()->exec('CREATE TRIGGER fail_wallet_tx BEFORE INSERT ON wallettransaction BEGIN SELECT RAISE(ABORT, "Injected tx failure"); END;');
        $pujaCtrl = app(PujaController::class);
        $this->actingAs($this->customer, 'api');
        $pujaCountBefore = DB::table('puja_orders')->count();
        $rollbackRes = $pujaCtrl->placedPujaOrder(Request::create('/api/placedPujaOrder', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'SAFE20',
        ]));
        $this->assertSame(500, $rollbackRes->getStatusCode());
        $this->assertEquals(5000.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
        $this->assertSame($pujaCountBefore, DB::table('puja_orders')->count());
        $this->assertSame(0, PromoCodeUsage::where('user_id', $this->customer->id)->where('status', PromoCodeUsage::STATUS_RESERVED)->count());
        DB::connection('sqlite')->getPdo()->exec('DROP TRIGGER fail_wallet_tx;');

        // 2. Insufficient wallet on placedPujaOrder creates pending Payment redirect and keeps promo RESERVED (not USED)
        $this->actingAs($this->customer2, 'api');
        $redirectRes = $pujaCtrl->placedPujaOrder(Request::create('/api/placedPujaOrder', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'SAFE20',
        ]));
        $this->assertSame(200, $redirectRes->getStatusCode());
        $this->assertStringContainsString('/payment?payid=', $redirectRes->getData(true)['redirect']);
        $this->assertSame(1, PromoCodeUsage::where('user_id', $this->customer2->id)->where('status', PromoCodeUsage::STATUS_RESERVED)->count());
        $this->assertSame(0, PromoCodeUsage::where('user_id', $this->customer2->id)->where('status', PromoCodeUsage::STATUS_USED)->count());

        // 3. Astro Shop ignores tampered client delivery_charge=0 (uses server Rs 50)
        $orderCtrl = app(UserOrderController::class);
        $this->actingAs($this->customer, 'api');
        $shopRes = $orderCtrl->addUserOrder(Request::create('/api/userOrder/add', 'POST', [
            'productId' => 1,
            'quantity' => 1,
            'orderAddressId' => 1,
            'delivery_charge' => 0,
            'payableAmount' => 400,
            'promo_code' => 'SAFE20',
        ]));
        $this->assertSame(200, $shopRes->getStatusCode(), $shopRes->getContent());
        $order = DB::table('order_request')->latest('id')->first();
        $this->assertEquals(50.0, (float) $order->delivery_charge);
        // 400 - 20% (80) = 320 + 50 delivery = 370
        $this->assertEquals(370.0, (float) $order->totalPayable);
        $this->assertEquals(4630.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // 4. Legacy coupon works when PROMO_CODES_ENABLED=false, and does not stack when enabled
        DB::table('coupons')->insert([
            'couponCode' => 'LEG10',
            'name' => '10% Off',
            'isActive' => 1,
            'isDelete' => 0,
        ]);
        $consultCtrl = app(ConsultationBookingController::class);
        // With promo enabled + both promo_code & coupon_code: only promo_code (20% of 500 = 100) applies, NOT 100 + 50
        $noStackRes = $consultCtrl->bookConsultation(Request::create('/api/consultation/book', 'POST', [
            'astrologer_id' => 10,
            'consultation_service_id' => 1,
            'is_reiki' => 0,
            'booking_date' => now()->addDays(4)->format('Y-m-d'),
            'booking_time' => '11:00',
            'consultation_mode' => 'video',
            'payment_method' => 'wallet',
            'promo_code' => 'SAFE20',
            'coupon_code' => 'LEG10',
        ]));
        $this->assertSame(200, $noStackRes->getStatusCode(), $noStackRes->getContent());
        $booking = DB::table('consultation_bookings')->latest('id')->first();
        $this->assertEquals(100.0, (float) $booking->coupon_discount);
        $this->assertNotNull($booking->promo_code_id);
        $this->assertSame('SAFE20', $booking->promo_code);
        $this->assertEquals(500.0, (float) $booking->original_amount);
        $this->assertEquals(100.0, (float) $booking->discount_amount);

        // With promo disabled, legacy coupon_code applies (10% of 500 = 50)
        config(['promo.enabled' => false]);
        $legRes = $consultCtrl->bookConsultation(Request::create('/api/consultation/book', 'POST', [
            'astrologer_id' => 10,
            'consultation_service_id' => 1,
            'is_reiki' => 0,
            'booking_date' => now()->addDays(5)->format('Y-m-d'),
            'booking_time' => '12:00',
            'consultation_mode' => 'video',
            'payment_method' => 'wallet',
            'coupon_code' => 'LEG10',
        ]));
        $this->assertSame(200, $legRes->getStatusCode(), $legRes->getContent());
        $legBooking = DB::table('consultation_bookings')->latest('id')->first();
        $this->assertEquals(50.0, (float) $legBooking->coupon_discount);
    }

    public function test_get_lock_timeout_release_on_exception_payment_id_and_confirm_failure(): void
    {
        $promo = PromoCode::create([
            'code' => 'LOCK20',
            'discount_percentage' => 20,
            'applicable_services' => ['puja'],
            'per_user_usage_limit' => 10,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);

        $pujaCtrl = app(PujaController::class);
        $this->actingAs($this->customer, 'api');

        // 1. Missing payment ID for >0 online verifyPujaPayment is rejected (400) & releases promo
        $missingPay = $pujaCtrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'payment_type' => 'online',
            'promo_code' => 'LOCK20',
        ]));
        $this->assertSame(400, $missingPay->getStatusCode());
        $this->assertSame(0, PromoCodeUsage::where('user_id', $this->customer->id)->where('status', PromoCodeUsage::STATUS_RESERVED)->count());

        // 2. GET_LOCK timeout (returns 0) -> returns 409 and creates NO order
        $pdo = DB::connection('sqlite')->getPdo();
        $pdo->sqliteCreateFunction('GET_LOCK', fn ($k, $t) => 0, 2);
        $lockTimeout = $pujaCtrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'payment_type' => 'online',
            'razorpay_payment_id' => 'pay_timeout_1',
        ]));
        $this->assertSame(409, $lockTimeout->getStatusCode());
        $this->assertSame(0, DB::table('puja_orders')->where('payment_id', 'pay_timeout_1')->count());

        // 3. GET_LOCK acquired (1) + exception during PlacePujaOrder -> RELEASE_LOCK called in finally
        $releasedKey = null;
        $pdo->sqliteCreateFunction('GET_LOCK', fn ($k, $t) => 1, 2);
        $pdo->sqliteCreateFunction('RELEASE_LOCK', function ($k) use (&$releasedKey) {
            $releasedKey = $k;
            return 1;
        }, 1);
        $pdo->exec('CREATE TRIGGER fail_puja_insert BEFORE INSERT ON puja_orders BEGIN SELECT RAISE(ABORT, "Simulated insert crash"); END;');
        try {
            $pujaCtrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
                'pujaId' => 1,
                'packageId' => 1,
                'payment_type' => 'online',
                'razorpay_payment_id' => 'pay_ex_1',
            ]));
        } catch (\Throwable $e) {
            // expected
        }
        $pdo->exec('DROP TRIGGER fail_puja_insert;');
        $this->assertSame('puja_pay_' . md5('pay_ex_1'), $releasedKey);

        // 4. razorpay_payment_id without razorpay_signature persists resolved payment_id and blocks duplicate
        $okOnline = $pujaCtrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'payment_type' => 'online',
            'razorpay_payment_id' => 'pay_rzp_resolved_1',
        ]));
        $this->assertSame(200, $okOnline->getStatusCode(), $okOnline->getContent());
        $this->assertSame(1, DB::table('puja_orders')->where('payment_id', 'pay_rzp_resolved_1')->count());

        $dupOnline = $pujaCtrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'payment_type' => 'online',
            'razorpay_payment_id' => 'pay_rzp_resolved_1',
        ]));
        $this->assertSame(400, $dupOnline->getStatusCode());
        $this->assertSame(1, DB::table('puja_orders')->where('payment_id', 'pay_rzp_resolved_1')->count());

        // 5. Redirect metadata on placedPujaOrder includes promo_code_id
        $this->actingAs($this->customer2, 'api');
        $redirectRes = $pujaCtrl->placedPujaOrder(Request::create('/api/placedPujaOrder', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'LOCK20',
        ]));
        $this->assertSame(200, $redirectRes->getStatusCode());
        $payRow = DB::table('payment')->where('userId', $this->customer2->id)->latest('id')->first();
        $payInfo = json_decode((string) $payRow->payment_order_info, true);
        $this->assertSame($promo->id, $payInfo['promo_code_id'] ?? null);

        // 6. confirmUsage failure inside placedPujaOrder rolls back wallet & order and releases reservation
        $this->actingAs($this->customer, 'api');
        $walletBefore = (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount');
        $ordersBefore = DB::table('puja_orders')->count();

        $mockSvc = $this->getMockBuilder(\App\Services\PromoCodeService::class)
            ->onlyMethods(['confirmUsage'])
            ->getMock();
        $mockSvc->method('confirmUsage')->willReturn(null);
        $this->app->instance(\App\Services\PromoCodeService::class, $mockSvc);

        $confirmFailRes = $pujaCtrl->placedPujaOrder(Request::create('/api/placedPujaOrder', 'POST', [
            'pujaId' => 1,
            'packageId' => 1,
            'promo_code' => 'LOCK20',
        ]));
        $this->assertSame(500, $confirmFailRes->getStatusCode());
        $this->assertEquals($walletBefore, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
        $this->assertSame($ordersBefore, DB::table('puja_orders')->count());
        $this->assertSame(0, PromoCodeUsage::where('user_id', $this->customer->id)->where('status', PromoCodeUsage::STATUS_RESERVED)->count());
    }
}
