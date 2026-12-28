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
use WpOrg\Requests\Capability;
use WpOrg\Requests\Requests;
use WpOrg\Requests\Transport;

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

        DB::table('pujas')->insert(['id' => 1, 'puja_title' => 'Rudrabhishek', 'puja_price' => 1000.00, 'package_id' => '["1"]']);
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
            ['name' => 'razorpayLivekeyId', 'value' => 'rzp_key'],
            ['name' => 'razorpayLiveSecretkey', 'value' => 'rzp_secret'],
        ]);

        // The Razorpay library is answered by FakeBookingRazorpay, never by the internet.
        Requests::$transport = [serialize([Capability::SSL => true]) => FakeBookingRazorpay::class];
        FakeBookingRazorpay::$payments = [];
        FakeBookingRazorpay::$ordersFail = false;
    }

    protected function tearDown(): void
    {
        Requests::$transport = [];
        parent::tearDown();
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
            $t->json('package_id')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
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
            $t->string('paymentMode')->nullable();
            $t->decimal('inr_usd_conversion_rate', 10, 2)->nullable();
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
        $usdAddress = DB::table('order_addresses')->insertGetId(['userId' => $this->usdCustomer->id]);
        $address2 = DB::table('order_addresses')->insertGetId(['userId' => $this->customer2->id]);
        $this->actingAs($this->usdCustomer, 'api');
        $req = Request::create('/api/userOrder/add', 'POST', [
            'productId' => 2,
            'quantity' => 1,
            'orderAddressId' => $usdAddress,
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
            'orderAddressId' => $address2,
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
        FakeBookingRazorpay::$ordersFail = true;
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

    /** Puja 23 costs 500 + 18% GST = 590 with astrologer 10. */
    private function createAstrologerPuja(): void
    {
        Schema::create('astrologer_pujas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->unsignedBigInteger('puja_id');
            $t->decimal('price', 10, 2)->nullable();
        });
        Schema::table('astrologers', fn (Blueprint $t) => $t->string('displayName')->nullable());
        Schema::create('user_pujarequest_by_astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('puja_id')->nullable();
        });
        DB::table('pujas')->insert(['id' => 23, 'puja_title' => 'Dhan Akarshan Lakshmi Puja', 'puja_price' => 0]);
        DB::table('astrologer_pujas')->insert(['astrologer_id' => 10, 'puja_id' => 23, 'price' => 500]);
    }

    public function test_promo_on_a_puja_priced_by_its_astrologer(): void
    {
        $this->createAstrologerPuja();
        PromoCode::create([
            'code' => 'WELCOME20',
            'discount_percentage' => 20,
            'applicable_services' => ['puja'],
            'per_user_usage_limit' => 5,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
            'is_active' => true,
        ]);
        $this->actingAs($this->customer, 'api');
        $svc = app(PromoCodeService::class);
        $validate = fn (array $extra) => $this->postJson('/api/promo-codes/validate', $extra + [
            'code' => 'WELCOME20', 'service_type' => 'puja', 'puja_id' => 23,
        ]);

        // 500 + 18% GST = 590, less 20% = 472. Also for app versions that do not send the astrologer.
        foreach ([['astrologer_id' => 10], []] as $extra) {
            $data = $validate($extra)->assertOk()->json('data');
            $this->assertEquals([590, 118, 472], [$data['original_amount'], $data['discount_amount'], $data['final_amount']]);
        }

        // Wallet: exactly that amount is charged, whatever amount the app sends.
        $ctrl = app(PujaController::class);
        $wallet = $ctrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 23, 'astrologer_id' => 10, 'payment_method' => 'wallet', 'payment_id' => 'WALLET',
            'amount' => 472, 'promo_code' => 'WELCOME20',
        ]));
        $this->assertSame(200, $wallet->getStatusCode(), $wallet->getContent());
        $this->assertEquals(5000 - 472, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // Online: the app sends the discounted total with its reservation; a paid booking must go through.
        $reserved = $svc->reserve('WELCOME20', 'puja', $this->customer->id, ['puja_id' => 23, 'astrologer_id' => 10]);
        $online = $ctrl->verifyPujaPayment(Request::create('/api/verifyPujaPayment', 'POST', [
            'pujaId' => 23, 'astrologer_id' => 10, 'payment_method' => 'gateway', 'razorpay_payment_id' => 'pay_23',
            'amount' => 472, 'promo_usage_id' => $reserved['usage_id'],
        ]));
        $this->assertSame(200, $online->getStatusCode(), $online->getContent());
        $this->assertSame(2, PromoCodeUsage::where('status', PromoCodeUsage::STATUS_USED)->count());

        // Two astrologers, two prices: each their own; without the astrologer it cannot be known.
        DB::table('astrologer_pujas')->insert(['astrologer_id' => 11, 'puja_id' => 23, 'price' => 1000]);
        $this->assertEquals(1180, $validate(['astrologer_id' => 11])->json('data.original_amount'));
        $validate([])->assertStatus(400)->assertJson(['message' => 'Please update the app to use a promo code for this puja.']);
    }

    public function test_puja_never_uses_a_wallet_without_login(): void
    {
        $body = ['pujaId' => 1, 'packageId' => 1, 'user_id' => $this->customer->id, 'payment_method' => 'wallet'];

        $this->postJson('/api/verifyPujaPayment', $body)->assertStatus(401);
        $this->postJson('/api/placedPujaOrder', $body)->assertStatus(401);

        // Logged in as somebody else: the login pays, not the user_id.
        $this->actingAs($this->usdCustomer, 'api');
        $this->createAstrologerPuja();
        $this->postJson('/api/verifyPujaPayment', ['pujaId' => 23, 'astrologer_id' => 10] + $body)->assertStatus(400); // package of another puja
        $this->postJson('/api/verifyPujaPayment', ['pujaId' => 23, 'astrologer_id' => 10, 'packageId' => null] + $body)->assertOk();
        $this->assertEquals([5000, 1410], [$this->walletOf($this->customer), $this->walletOf($this->usdCustomer)]);
    }

    public function test_puja_price_is_decided_by_the_server(): void
    {
        $this->createAstrologerPuja();
        $this->actingAs($this->customer, 'api');

        // One rupee sent for a 590 rupee puja: 590 is charged.
        $this->postJson('/api/verifyPujaPayment', [
            'pujaId' => 23, 'astrologer_id' => 10, 'payment_method' => 'wallet', 'amount' => 1, 'payableAmount' => 1,
        ])->assertOk();
        $this->assertEquals(4410, $this->walletOf($this->customer));

        // Puja made by an astrologer (own price, no package) through the other endpoint.
        $this->postJson('/api/placedPujaOrder', ['pujaId' => 1, 'astrologer_id' => 10, 'payableAmount' => 1])->assertOk();
        $this->assertEquals(3410, $this->walletOf($this->customer));

        // Online orders are created for the real price.
        $order = app(PujaController::class)->createRazorpayOrderForPuja(Request::create('/', 'POST', ['pujaId' => 23, 'astrologer_id' => 10, 'amount' => 1]));
        $this->assertSame(59000, $order->getData(true)['amount']);

        // The app pays pujas at the consultation endpoint too. Same number, both sold by this astrologer.
        DB::table('astrologer_consultation_services')->insert([
            'astrologer_id' => 10, 'consultation_service_id' => 23, 'price' => 100, 'duration' => 30, 'is_active' => 1,
        ]);
        $create = fn ($amount) => app(ConsultationBookingController::class)->createRazorpayOrder(Request::create('/', 'POST', [
            'astrologer_id' => 10, 'consultation_service_id' => 23, 'is_reiki' => 0, 'amount' => $amount,
        ]))->getData(true)['amount'];
        $this->assertSame([59000, 11800, 11800], [$create(590), $create(118), $create(1)]);
    }

    public function test_online_puja_needs_a_real_payment_of_the_full_price(): void
    {
        $this->createAstrologerPuja();
        $this->actingAs($this->customer, 'api');
        FakeBookingRazorpay::$payments = [
            'pay_ok' => ['amount' => 59000, 'order_id' => 'order_ok'],
            'pay_failed' => ['amount' => 59000, 'status' => 'failed'],
            'pay_cheap' => ['amount' => 100],
            'pay_old' => ['amount' => 59000, 'created_at' => time() - 3 * 86400],
            'pay_usd' => ['amount' => 59000, 'currency' => 'USD'],
            'pay_unknown' => null,
            'pay_consultation' => ['amount' => 59000],
            'pay_shop' => ['amount' => 59000, 'order_id' => 'order_shop'],
            'pay_custom' => ['amount' => 100000],
        ];
        DB::table('consultation_bookings')->insert(['payment_id' => 'pay_consultation', 'user_id' => 1, 'astrologer_id' => 10, 'booking_date' => '2026-01-01', 'booking_time' => '10:00']);
        DB::table('payment')->insert(['paymentReference' => 'order_shop', 'userId' => 1]);
        $pay = fn (string $id, array $extra = []) => $this->postJson('/api/verifyPujaPayment', $extra + [
            'pujaId' => 23, 'astrologer_id' => 10, 'payment_method' => 'gateway', 'payment_id' => $id, 'amount' => 590,
        ]);

        foreach (['made_up', 'pay_failed', 'pay_cheap', 'pay_old', 'pay_usd', 'pay_unknown', 'pay_consultation', 'pay_shop'] as $id) {
            $this->assertSame(400, $pay($id)->getStatusCode(), $id);
        }
        $this->assertSame(0, DB::table('puja_orders')->count());

        $pay('pay_ok')->assertOk();
        $pay('pay_ok')->assertStatus(400);
        $pay('pay_custom', ['pujaId' => 1, 'payableAmount' => 1000])->assertOk();

        $this->assertSame(2, DB::table('puja_orders')->count());
        $this->assertSame(['pay_ok', 'pay_custom'], DB::table('payment')->where('payment_for', 'puja')->orderBy('id')->pluck('paymentReference')->all());
        $this->assertEquals(5000, $this->walletOf($this->customer));
    }

    public function test_package_puja_takes_the_part_not_paid_online_from_the_wallet(): void
    {
        FakeBookingRazorpay::$payments = [
            'pay_part' => ['amount' => 97000], 'pay_little' => ['amount' => 90000], 'pay_abroad' => ['amount' => 118000],
        ];
        $pay = fn (string $id) => $this->postJson('/api/verifyPujaPayment', ['pujaId' => 1, 'packageId' => 1, 'payment_id' => $id]);

        // 1000 rupee package, 50 rupees in the wallet.
        $this->actingAs($this->customer2, 'api');
        $this->postJson('/api/placedPujaOrder', ['pujaId' => 1, 'packageId' => 1])->assertJson(['message' => 'Pay Online.']);
        $pay('pay_little')->assertStatus(400);
        $this->assertEquals(50, $this->walletOf($this->customer2));
        $pay('pay_part')->assertOk();
        $this->assertEquals(20, $this->walletOf($this->customer2));
        $this->assertSame(['success', 'pay_part'], array_values((array) DB::table('payment')->first(['paymentStatus', 'paymentReference'])));

        // Customer abroad: the app charges the rupee price.
        $this->actingAs($this->usdCustomer, 'api');
        $pay('pay_abroad')->assertOk();
        $this->assertEquals(2000, $this->walletOf($this->usdCustomer));
    }

    public function test_consultation_needs_a_login_and_a_real_payment_of_the_full_price(): void
    {
        // 500 + 18% GST = 590. Reiki service 1 has the same number but is not what is being booked.
        DB::table('reiki_services')->insert(['id' => 1, 'name' => 'Healing', 'isActive' => 1]);
        FakeBookingRazorpay::$payments = [
            'pay_ok' => ['amount' => 59000], 'pay_again' => ['amount' => 59000], 'pay_cheap' => ['amount' => 100],
            'pay_failed' => ['amount' => 59000, 'status' => 'failed'], 'pay_unknown' => null,
        ];
        $day = 1;
        $book = function (array $extra) use (&$day) {
            return $this->postJson('/api/bookConsultation', $extra + [
                'astrologer_id' => 10, 'consultation_service_id' => 1, 'is_reiki' => 0, 'user_id' => $this->customer->id,
                'booking_date' => now()->addDays(++$day)->format('Y-m-d'), 'booking_time' => '11:00', 'payment_method' => 'razorpay',
            ]);
        };

        $book(['payment_method' => 'wallet'])->assertStatus(401);

        $this->actingAs($this->customer, 'api');
        $this->assertSame(400, $book([])->json('status'));
        foreach (['made_up', 'pay_cheap', 'pay_failed', 'pay_unknown'] as $id) {
            $this->assertSame(400, $book(['payment_id' => $id])->json('status'), $id);
        }
        $this->assertSame(0, DB::table('consultation_bookings')->count());

        $ok = $book(['razorpay_payment_id' => 'pay_ok']);
        $this->assertSame(200, $ok->json('status'), $ok->getContent());
        $this->assertSame(400, $book(['razorpay_payment_id' => 'pay_ok'])->json('status'));
        $this->assertSame(['pay_ok'], DB::table('payment')->where('payment_for', 'consultation')->pluck('paymentReference')->all());

        // The same payment cannot buy a puja either.
        $this->postJson('/api/verifyPujaPayment', ['pujaId' => 1, 'payment_id' => 'pay_ok'])->assertStatus(400);
        $this->assertEquals(5000, $this->walletOf($this->customer));

        $this->assertSame(200, $book(['payment_method' => 'wallet'])->json('status'));
        $this->assertEquals(4410, $this->walletOf($this->customer));

        // Paid with a promo code: 590 - 20% of 500 = 490.
        PromoCode::create([
            'code' => 'CON20', 'discount_percentage' => 20, 'applicable_services' => ['consultation'], 'per_user_usage_limit' => 5,
            'starts_at' => now()->subDay(), 'expires_at' => now()->addDay(), 'is_active' => true,
        ]);
        FakeBookingRazorpay::$payments['pay_promo'] = ['amount' => 49000];
        $order = $this->postJson('/api/createRazorpayOrder', [
            'astrologer_id' => 10, 'consultation_service_id' => 1, 'is_reiki' => 0, 'amount' => 590, 'promo_code' => 'CON20',
        ])->assertOk();
        $this->assertSame(49000, $order->json('amount'));
        $paid = $book(['payment_id' => 'pay_promo', 'promo_usage_id' => $order->json('promo_usage_id')]);
        $this->assertSame(200, $paid->json('status'), $paid->getContent());
        $this->assertSame(3, DB::table('consultation_bookings')->count());
    }

    public function test_appointments_belong_to_their_customer_and_astrologer(): void
    {
        Schema::table('consultation_bookings', function (Blueprint $t) {
            foreach (['refund_status', 'refund_method', 'refund_txn_id', 'cancelled_by', 'cancellation_reason', 'cancelled_at'] as $column) {
                $t->string($column)->nullable();
            }
            $t->decimal('refund_amount', 10, 2)->nullable();
        });
        Schema::table('wallettransaction', fn (Blueprint $t) => $t->integer('astrologerId')->nullable());
        Schema::create('pages', fn (Blueprint $t) => [$t->id(), $t->boolean('isActive')->default(true)]);
        Schema::create('consultation_call_attempts', fn (Blueprint $t) => [$t->id(), $t->integer('booking_id')]);
        Schema::create('user_roles', fn (Blueprint $t) => [$t->id(), $t->integer('userId'), $t->integer('roleId')]);
        Schema::create('teammember', fn (Blueprint $t) => [$t->id(), $t->integer('userId')]);
        $astrologer = User::create(['name' => 'Acharya', 'contactNo' => '9800000009', 'countryCode' => '+91']);
        DB::table('astrologers')->where('id', 10)->update(['userId' => $astrologer->id]);
        $new = fn () => DB::table('consultation_bookings')->insertGetId([
            'user_id' => $this->customer->id, 'astrologer_id' => 10, 'consultation_service_id' => 1, 'status' => 'confirmed',
            'booking_date' => now()->addDays(3)->format('Y-m-d'), 'booking_time' => '11:00:00', 'end_time' => '11:30:00',
            'payment_status' => 'paid', 'total_amount' => 590, 'practitioner_acceptance' => 'pending', 'session_status' => 'pending',
        ]);
        // The login exactly as the apps send it.
        $as = fn (?User $user) => $user ? ['Authorization' => 'Bearer ' . \Tymon\JWTAuth\Facades\JWTAuth::fromUser($user)] : [];
        $call = function (string $api, array $body, ?User $user) use ($as) {
            $this->app['auth']->forgetGuards();
            return $this->postJson('/api/' . $api, $body, $as($user));
        };
        $id = $new();
        $claims = ['booking_id' => $id, 'reason' => 'not mine', 'new_date' => now()->addDays(5)->format('Y-m-d'), 'new_time' => '12:00',
            'user_id' => $this->customer->id, 'astrologer_id' => 10, 'astrologerId' => 10];

        // Nobody else can read, move or cancel it, whatever they claim to be.
        foreach ([null, $this->customer2] as $stranger) {
            foreach (['user', 'astrologer', 'admin'] as $role) {
                $this->assertContains($call('cancelAppointment', $claims + ['cancelled_by' => $role], $stranger)->getStatusCode(), [401, 404], $role);
            }
            foreach (['rescheduleAppointment', 'getAppointmentDetails', 'getSessionAvailability'] as $api) {
                $this->assertContains($call($api, $claims, $stranger)->getStatusCode(), [401, 403, 404], $api);
            }
            $call('getPractitionerAppointments', $claims, $stranger)->assertStatus(401);
        }
        $call('getCustomerAppointments', $claims, null)->assertStatus(401);
        $this->assertSame('confirmed', DB::table('consultation_bookings')->where('id', $id)->value('status'));
        $this->assertEquals(5000, $this->walletOf($this->customer));

        // Admin panel: not without a staff login.
        $this->app['auth']->forgetGuards();
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        foreach (['consultation-booking/cancel', 'consultation-booking/reschedule', 'consultation-booking/reassign', 'puja-order/cancel', 'puja-order/confirm', 'puja-order/reschedule', 'update-puja-order'] as $url) {
            $this->postJson('/admin/' . $url, $claims)->assertStatus(401);
        }
        $this->get("/admin/consultation-booking/{$id}/details")->assertRedirect('/admin/login');
        $this->get('/admin/puja-order/1/details')->assertRedirect('/admin/login');
        // Customer, astrologer, demo admin and team member are not admins.
        DB::table('teammember')->insert(['userId' => $this->customer2->id]);
        foreach ([3, 2, 5, 4] as $role) {
            DB::table('user_roles')->updateOrInsert(['userId' => $this->customer2->id], ['roleId' => $role]);
            $this->actingAs($this->customer2, 'web')->postJson('/admin/consultation-booking/cancel', $claims)->assertStatus(403);
            $this->actingAs($this->customer2, 'web')->postJson('/admin/puja-order/cancel', $claims)->assertStatus(403);
        }
        $this->assertSame('confirmed', DB::table('consultation_bookings')->where('id', $id)->value('status'));

        // The customer cancels: refunded once.
        $done = $call('cancelAppointment', ['booking_id' => $id, 'reason' => 'change of plan', 'cancelled_by' => 'user'], $this->customer);
        $this->assertSame(200, $done->getStatusCode(), $done->getContent());
        $this->assertEquals(5590, $this->walletOf($this->customer));
        $call('cancelAppointment', ['booking_id' => $id, 'reason' => 'again'], $this->customer)->assertStatus(400);

        // The astrologer cancels, with the login of the astrologer app.
        $id = $new();
        $call('cancelAppointment', ['booking_id' => $id, 'reason' => 'not available', 'cancelled_by' => 'astrologer'], $astrologer)->assertOk();
        $this->assertSame('astrologer', DB::table('consultation_bookings')->where('id', $id)->value('cancelled_by'));

        // An admin cancels in the admin panel.
        $id = $new();
        $staff = User::create(['name' => 'Staff', 'contactNo' => '9800000008', 'countryCode' => '+91']);
        DB::table('user_roles')->insert(['userId' => $staff->id, 'roleId' => 1]);
        $this->app['auth']->forgetGuards();
        $this->actingAs($staff, 'web')->postJson('/admin/consultation-booking/cancel', ['booking_id' => $id, 'reason' => 'by phone'])->assertOk();
        $this->assertSame('admin', DB::table('consultation_bookings')->where('id', $id)->value('cancelled_by'));
        $this->assertEquals(6770, $this->walletOf($this->customer));
    }

    private function walletOf(User $user): float
    {
        return (float) DB::table('user_wallets')->where('userId', $user->id)->value('amount');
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

/** Razorpay's answers. Payments not listed are captured payments large enough for any test; null does not exist. */
class FakeBookingRazorpay implements Transport
{
    public static array $payments = [];
    public static bool $ordersFail = false;

    public function request($url, $headers = [], $data = [], $options = [])
    {
        $id = basename($url);
        if ($id === 'orders') {
            $body = is_array($data) ? $data : (json_decode((string) $data, true) ?? []);
            if (!$body) {
                parse_str((string) $data, $body);
            }
            $answer = self::$ordersFail ? null : ['id' => 'order_new', 'entity' => 'order', 'amount' => (int) ($body['amount'] ?? 0)];
        } else {
            $answer = array_key_exists($id, self::$payments) ? self::$payments[$id] : [];
            if ($answer !== null) {
                $answer += ['id' => $id, 'entity' => 'payment', 'status' => 'captured', 'currency' => 'INR', 'amount' => 10000000, 'created_at' => time()];
            }
        }

        return $answer === null
            ? "HTTP/1.1 400 Bad Request\r\nContent-Type: application/json\r\n\r\n" . json_encode(['error' => ['code' => 'BAD_REQUEST_ERROR', 'description' => 'The id provided does not exist']])
            : "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\n\r\n" . json_encode($answer);
    }

    public function request_multiple($requests, $options)
    {
        return [];
    }

    public static function test($capabilities = [])
    {
        return true;
    }
}
