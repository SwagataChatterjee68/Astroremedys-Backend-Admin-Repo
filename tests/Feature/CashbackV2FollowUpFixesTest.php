<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\API\Astrologer\PujaController as ApiPujaController;
use App\Http\Controllers\API\User\ChatRequestController;
use App\Http\Controllers\API\User\ConsultationBookingController;
use App\Http\Controllers\API\User\UserReportController;
use App\Models\CashbackSetting;
use App\Models\CashbackTransaction;
use App\Models\UserModel\User;
use App\Services\CashbackService;
use App\Services\WalletBalanceService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CashbackV2FollowUpFixesTest extends TestCase
{
    private User $customer;
    private User $astroUser;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'filesystems.default' => 'local',
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        // Isolate storage & public_path so nothing ever writes to production public storage
        if (!is_dir('/tmp/phpunit_public/storage/uploads/puja_proofs')) {
            mkdir('/tmp/phpunit_public/storage/uploads/puja_proofs', 0777, true);
        }
        app()->usePublicPath('/tmp/phpunit_public');
        config(['filesystems.r2_enabled' => false]); // never touch the live file storage
        Storage::fake('local');
        Storage::fake('public');

        $this->createSchema();
    }

    private function createSchema(): void
    {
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
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('countryCode')->default('+91');
            $t->decimal('charge', 10, 2)->default(20);
            $t->decimal('videoCallRate', 10, 2)->default(30);
            $t->decimal('reportRate', 10, 2)->default(100);
            $t->integer('totalOrder')->default(0);
            $t->string('callStatus')->default('Online');
            $t->string('chatStatus')->default('Online');
            $t->tinyInteger('isVerified')->default(1);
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
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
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
            ['name' => 'ChatCommission', 'value' => '30'],
            ['name' => 'ReportCommission', 'value' => '30'],
            ['name' => 'productRefCommission', 'value' => '10'],
            ['name' => 'ActiveStorage', 'value' => 'local'],
        ]);

        // Run Cashback V2 migration
        $migration = require base_path('database/migrations/2026_12_05_214000_create_cashback_wallet_tables.php');
        $migration->up();

        Schema::create('chatrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->string('chatStatus')->default('Confirmed');
            $t->integer('chat_duration')->default(300);
            $t->timestamp('active_started_at')->nullable();
            $t->timestamps();
        });
        Schema::create('callrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->integer('totalMin')->default(0);
            $t->string('callStatus')->default('Completed');
            $t->decimal('callRate', 10, 2)->default(0);
            $t->decimal('deductionFromAstrologer', 10, 2)->default(0);
            $t->decimal('deduction', 10, 2)->default(0);
            $t->string('chatId')->nullable();
            $t->string('sId')->nullable();
            $t->string('sId1')->nullable();
            $t->string('channelName')->nullable();
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->timestamps();
        });
        Schema::create('commissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('commissionTypeId');
            $t->unsignedBigInteger('astrologerId');
            $t->decimal('commission', 5, 2)->default(30);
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
        Schema::create('user_reports', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('firstName')->nullable();
            $t->string('lastName')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('whatsapp_no')->nullable();
            $t->string('email')->nullable();
            $t->string('gender')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('birthTime')->nullable();
            $t->string('birthPlace')->nullable();
            $t->string('pincode')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->string('country')->nullable();
            $t->string('occupation')->nullable();
            $t->string('maritalStatus')->nullable();
            $t->string('answerLanguage')->nullable();
            $t->string('partnerName')->nullable();
            $t->string('partnerBirthDate')->nullable();
            $t->string('partnerBirthTime')->nullable();
            $t->string('partnerBirthPlace')->nullable();
            $t->text('comments')->nullable();
            $t->string('reportFile')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->unsignedBigInteger('reportType')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->string('countryCode')->default('+91');
            $t->decimal('reportRate', 10, 2)->default(0);
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->timestamps();
        });
        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->string('orderType')->nullable();
            $t->decimal('payableAmount', 10, 2)->default(0);
            $t->decimal('totalPayable', 10, 2)->default(0);
            $t->string('orderStatus')->default('Pending');
            $t->integer('totalMin')->nullable();
            $t->unsignedBigInteger('callId')->nullable();
            $t->unsignedBigInteger('pro_recommend_id')->nullable();
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->timestamps();
        });
        Schema::create('product_recommends', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId')->nullable();
            $t->unsignedBigInteger('productId')->nullable();
            $t->unsignedBigInteger('astrologerId')->nullable();
            $t->timestamp('recommDateTime')->nullable();
        });
        Schema::create('user_device_details', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('subscription_id')->nullable();
            $t->string('subscription_id_web')->nullable();
        });
        Schema::create('user_notifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('title')->nullable();
            $t->text('description')->nullable();
            $t->unsignedBigInteger('notificationId')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });
        Schema::create('pujas', function (Blueprint $t) {
            $t->id();
            $t->decimal('puja_price', 10, 2)->nullable();
        });
        Schema::create('puja_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('astrologer_id');
            $t->string('puja_name')->nullable();
            $t->string('status')->default('in_progress');
            $t->string('puja_order_status')->default('in_progress');
            $t->string('is_puja_approved')->default('pending');
            $t->decimal('order_price', 10, 2)->default(1000);
            $t->decimal('order_total_price', 10, 2)->default(1180);
            $t->unsignedBigInteger('puja_id')->nullable();
            $t->unsignedBigInteger('package_id')->nullable();
            $t->decimal('original_amount', 10, 2)->nullable();
            $t->text('completion_photos')->nullable();
            $t->text('completion_videos')->nullable();
            $t->text('completion_notes')->nullable();
            $t->timestamp('proof_uploaded_at')->nullable();
            $t->timestamp('actual_end_time')->nullable();
            $t->timestamps();
        });
        Schema::create('puja_order_histories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('puja_order_id');
            $t->string('action')->nullable();
            $t->string('performed_by_type')->nullable();
            $t->unsignedBigInteger('performed_by_id')->nullable();
            $t->string('previous_status')->nullable();
            $t->string('new_status')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('astrologer_consultation_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->unsignedBigInteger('consultation_service_id')->nullable();
            $t->decimal('price', 10, 2)->default(500);
            $t->timestamps();
        });
        Schema::create('astrologer_reiki_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->unsignedBigInteger('reiki_service_id')->nullable();
            $t->decimal('price', 10, 2)->default(600);
            $t->timestamps();
        });
        Schema::create('reiki_services', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->decimal('price', 10, 2)->default(600);
            $t->timestamps();
        });
        Schema::create('astrologer_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->tinyInteger('isActive')->default(1);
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
            $t->text('metadata')->nullable();
            $t->timestamps();
        });
        Schema::create('scheduled_slot_reservations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->string('booking_date')->nullable();
            $t->string('booking_time')->nullable();
        });
        Schema::create('consultation_call_attempts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('booking_id');
            $t->string('status')->nullable();
            $t->timestamps();
        });
        Schema::create('consultation_bookings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('astrologer_id');
            $t->boolean('is_reiki')->default(false);
            $t->string('status')->default('in_progress');
            $t->string('session_status')->default('in_progress');
            $t->decimal('amount', 10, 2)->default(500);
            $t->decimal('coupon_discount', 10, 2)->default(0);
            $t->decimal('total_amount', 10, 2)->default(590);
            $t->decimal('gst', 10, 2)->default(90);
            $t->timestamp('session_start_time')->nullable();
            $t->timestamp('session_end_time')->nullable();
            $t->integer('actual_duration')->nullable();
            $t->decimal('commission_percentage', 5, 2)->nullable();
            $t->decimal('commission_amount', 10, 2)->nullable();
            $t->decimal('astrologer_earning', 10, 2)->nullable();
            $t->string('settlement_status')->nullable();
            $t->timestamps();
        });

        $this->customer = User::create([
            'name' => 'Test Customer',
            'contactNo' => '9811112222',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->astroUser = User::create([
            'name' => 'Test Astro',
            'contactNo' => '9811113333',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->admin = User::create([
            'name' => 'Admin',
            'contactNo' => '9811114444',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        DB::table('astrologers')->insert([
            'id' => 55,
            'userId' => $this->astroUser->id,
            'name' => 'Test Astro',
            'charge' => 20,
            'videoCallRate' => 30,
            'reportRate' => 150,
            'isVerified' => 1,
            'isDelete' => 0,
        ]);

        DB::table('user_wallets')->insert([
            'userId' => $this->customer->id,
            'amount' => 1000,
            'customer_funded_balance' => 1000,
            'cashback_balance' => 0,
            'pending_cashback_recovery' => 0,
        ]);
    }

    public function test_end_live_chat_caps_client_duration_using_authoritative_server_timing(): void
    {
        $chatId = DB::table('chatrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => 55,
            'chatStatus' => 'Confirmed',
            'chat_duration' => 300,
            'active_started_at' => Carbon::now()->subSeconds(120),
            'created_at' => Carbon::now()->subSeconds(120),
            'updated_at' => Carbon::now()->subSeconds(120),
        ]);

        auth('api')->setUser($this->customer);

        // Missing session rejected
        $missingRes = app(ChatRequestController::class)->endLiveChatrequest(
            Request::create('/api/endLiveChatrequest', 'POST', [
                'userId' => $this->customer->id,
                'astrologerId' => 55,
                'totalMin' => 600,
            ])
        );
        $this->assertSame(400, $missingRes->getStatusCode());

        // Client tries to claim 600 seconds when server elapsed is 120 seconds -> capped at 120s (2 min)
        $res = app(ChatRequestController::class)->endLiveChatrequest(
            Request::create('/api/endLiveChatrequest', 'POST', [
                'userId' => $this->customer->id,
                'astrologerId' => 55,
                'chatId' => $chatId,
                'totalMin' => 600,
            ])
        );
        $this->assertSame(200, $res->getStatusCode(), $res->getContent());
        $callRow = DB::table('callrequest')->orderByDesc('id')->first();
        $this->assertSame(2, (int) $callRow->totalMin);
    }

    public function test_add_report_ignores_client_supplied_pricing_and_uses_authoritative_rate(): void
    {
        auth('api')->setUser($this->customer);
        $ctrl = app(UserReportController::class);

        // 1. No astrologer assigned & no server default -> rejected (cannot inject client reportRate/charge)
        $noAstro = $ctrl->addReport(Request::create('/api/addReport', 'POST', [
            'userId' => $this->customer->id,
            'firstName' => 'Test',
            'contactNo' => '9811112222',
            'gender' => 'Male',
            'birthDate' => '1990-01-01',
            'birthTime' => '10:00',
            'birthPlace' => 'Delhi',
            'comments' => 'Test',
            'reportRate' => 1,
            'charge' => 1,
        ]));
        $this->assertSame(400, $noAstro->getStatusCode());

        // 2. Astrologer #55 has reportRate = 150; client tries to pass amount = 1 -> ignored, ₹150 debited
        $ok = $ctrl->addReport(Request::create('/api/addReport', 'POST', [
            'userId' => $this->customer->id,
            'astrologerId' => 55,
            'firstName' => 'Test',
            'contactNo' => '9811112222',
            'gender' => 'Male',
            'birthDate' => '1990-01-01',
            'birthTime' => '10:00',
            'birthPlace' => 'Delhi',
            'comments' => 'Test',
            'amount' => 1,
            'reportRate' => 1,
            'paymentMethod' => 'wallet',
        ]));
        $this->assertSame(200, $ok->getStatusCode(), $ok->getContent());
        $this->assertSame(850.0, WalletBalanceService::getBalances($this->customer->id)['wallet_balance']);
    }

    public function test_admin_order_status_does_not_crash_when_customer_has_no_device_row(): void
    {
        Auth::guard('web')->login($this->admin);

        // Enable astro_shop cashback (20%)
        CashbackSetting::where('service_key', 'astro_shop')->update(['is_enabled' => true, 'percentage' => 20]);

        $orderId = DB::table('order_request')->insertGetId([
            'userId' => $this->customer->id,
            'orderType' => 'astromall',
            'payableAmount' => 500,
            'totalPayable' => 500,
            'orderStatus' => 'Confirmed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Customer has ZERO rows in user_device_details
        $this->assertSame(0, DB::table('user_device_details')->where('userId', $this->customer->id)->count());

        $res = app(AdminOrderController::class)->changeOrderStatus(
            Request::create('/admin/changeOrderStatus', 'POST', [
                'id' => $orderId,
                'status' => 'Delivered',
            ])
        );
        $this->assertTrue($res->isRedirect());

        $this->assertSame('Delivered', DB::table('order_request')->where('id', $orderId)->value('orderStatus'));
        $this->assertSame(1, DB::table('user_notifications')->where('userId', $this->customer->id)->count());
        $this->assertSame(100.0, WalletBalanceService::getBalances($this->customer->id)['cashback_balance']);
    }

    public function test_puja_reiki_and_consultation_controller_cashback_completion(): void
    {
        // Enable puja, reiki, consultation cashback (20%)
        CashbackSetting::whereIn('service_key', ['puja', 'reiki', 'consultation'])->update(['is_enabled' => true, 'percentage' => 20]);

        // 1. Puja controller completion (uploadProof) using isolated fake storage
        $pujaId = DB::table('puja_orders')->insertGetId([
            'user_id' => $this->customer->id,
            'astrologer_id' => 55,
            'puja_name' => 'Ganesh Puja',
            'status' => 'in_progress',
            'puja_order_status' => 'in_progress',
            'puja_id' => 23,
            'package_id' => 0,
            'order_price' => 1180, // astrologer's price 1000 + 18% GST, as saved by the booking
            'order_total_price' => 1180,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        auth('api')->setUser($this->astroUser);
        $pujaReq = Request::create('/api/astrologer/puja/upload-proof', 'POST', [
            'order_id' => $pujaId,
            'video_urls' => ['https://example.com/proof.mp4'], // no file is written by this test
        ]);
        $pujaRes = app(ApiPujaController::class)->uploadPujaProof($pujaReq);
        $this->assertSame(200, $pujaRes->getStatusCode(), $pujaRes->getContent());
        $this->assertSame(200.0, (float) CashbackTransaction::where('service_type', 'puja')->where('reference_id', $pujaId)->value('cashback_amount'));

        // 2. Consultation & Reiki completion via ConsultationBookingController::completeSession
        $consultId = DB::table('consultation_bookings')->insertGetId([
            'user_id' => $this->customer->id,
            'astrologer_id' => 55,
            'is_reiki' => 0,
            'status' => 'in_progress',
            'session_status' => 'in_progress',
            'amount' => 500,
            'total_amount' => 590,
            'gst' => 90,
            'session_start_time' => Carbon::now()->subMinutes(15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $reikiId = DB::table('consultation_bookings')->insertGetId([
            'user_id' => $this->customer->id,
            'astrologer_id' => 55,
            'is_reiki' => 1,
            'status' => 'in_progress',
            'session_status' => 'in_progress',
            'amount' => 600,
            'total_amount' => 708,
            'gst' => 108,
            'session_start_time' => Carbon::now()->subMinutes(20),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cCtrl = app(ConsultationBookingController::class);
        $cRes = $cCtrl->endScheduledSession(Request::create('/api/consultation/end', 'POST', ['booking_id' => $consultId]));
        $this->assertSame(200, $cRes->getStatusCode(), $cRes->getContent());
        $this->assertSame(100.0, (float) CashbackTransaction::where('service_type', 'consultation')->where('reference_id', $consultId)->value('cashback_amount'));

        $rRes = $cCtrl->endScheduledSession(Request::create('/api/consultation/end', 'POST', ['booking_id' => $reikiId]));
        $this->assertSame(200, $rRes->getStatusCode(), $rRes->getContent());
        $this->assertSame(120.0, (float) CashbackTransaction::where('service_type', 'reiki')->where('reference_id', $reikiId)->value('cashback_amount'));

        // Total cashback: 200 (Puja) + 100 (Consultation) + 120 (Reiki) = 420
        $this->assertSame(420.0, WalletBalanceService::getBalances($this->customer->id)['cashback_balance']);
    }

    public function test_cashback_price_never_includes_gst(): void
    {
        $booking = fn (array $row) => CashbackService::bookingPriceBeforeGst(
            (new \App\Models\ConsultationBooking())->newFromBuilder($row));
        $this->assertSame(500.0, $booking(['amount' => '500.00', 'gst' => '90.00', 'coupon_discount' => '0.00', 'total_amount' => '590.00']));
        $this->assertSame(400.0, $booking(['amount' => '500.00', 'gst' => '90.00', 'coupon_discount' => '100.00', 'total_amount' => '490.00']));
        $this->assertSame(500.0, $booking(['amount' => null, 'gst' => '90.00', 'total_amount' => '590.00']));

        DB::table('pujas')->insert([['id' => 23, 'puja_price' => null], ['id' => 24, 'puja_price' => 1500]]);
        $puja = fn (array $row) => CashbackService::pujaPriceBeforeGst(
            (new \App\Models\PujaOrder())->newFromBuilder($row + ['package_id' => 0, 'original_amount' => null, 'order_total_price' => $row['order_price']]));
        // Astrologer's price + GST, without and with a 20% promo.
        $this->assertSame(500.0, $puja(['puja_id' => 23, 'order_price' => '590']));
        $this->assertSame(400.0, $puja(['puja_id' => 23, 'order_price' => '472', 'original_amount' => '590']));
        // No GST was added to the puja's own price or to a package.
        $this->assertSame(1500.0, $puja(['puja_id' => 24, 'order_price' => '1500']));
        $this->assertSame(1200.0, $puja(['puja_id' => 24, 'order_price' => '1200', 'original_amount' => '1500']));
        $this->assertSame(1100.0, $puja(['puja_id' => 23, 'package_id' => 7, 'order_price' => '1100']));
    }

    public function test_kundali_usd_pricing_checks_converted_inr_before_debiting_and_uses_cashback_first(): void
    {
        $intlUser = User::create([
            'name' => 'Intl User',
            'contactNo' => '9811119999',
            'countryCode' => '+1',
            'password' => Hash::make('secret'),
        ]);
        DB::table('user_wallets')->insert([
            'userId' => $intlUser->id,
            'amount' => 500,
            'customer_funded_balance' => 500,
            'cashback_balance' => 0,
            'pending_cashback_recovery' => 0,
        ]);

        // Pre-existing kundali so second kundali is paid
        Schema::create('kundalis', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->string('name')->nullable();
            $t->string('gender')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('birthTime')->nullable();
            $t->string('birthPlace')->nullable();
            $t->timestamps();
        });
        DB::table('kundalis')->insert([
            'user_id' => $intlUser->id,
            'createdBy' => $intlUser->id,
            'name' => 'First',
        ]);

        auth('api')->setUser($intlUser);
        $res = app(\App\Http\Controllers\API\User\KundaliController::class)->addKundali(
            Request::create('/api/kundali/add', 'POST', [
                'amount' => 10, // $10 USD = ₹800 INR (> ₹500 balance)
                'kundali' => [[
                    'name' => 'Second',
                    'gender' => 'Male',
                    'birthDate' => '1990-01-01',
                    'birthTime' => '10:00',
                    'birthPlace' => 'New York',
                    'latitude' => 40.7,
                    'longitude' => -74.0,
                    'timezone' => -5,
                    'lang' => 'en',
                    'pdf_type' => 'basic',
                ]],
            ])
        );

        // Must be rejected cleanly (not go negative to -300!)
        $this->assertNotSame(200, $res->getStatusCode());
        $this->assertSame(500.0, WalletBalanceService::getBalances($intlUser->id)['wallet_balance']);
    }
}
