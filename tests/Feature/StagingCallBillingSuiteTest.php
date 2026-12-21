<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\WithDrawController;
use App\Http\Controllers\API\User\CallRequestController;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\User;
use App\Services\CallBillingService;
use App\Services\CallEventNotifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Runs all 13 call billing & lifecycle verification tests against the isolated
 * MySQL 8.0.46 staging database (astroremedys_staging via /tmp/staging_mysql.sock).
 */
class StagingCallBillingSuiteTest extends TestCase
{
    private array $sentEvents = [];
    private array $agoraKicks = [];
    private User $customer;
    private User $astroUser;
    private Astrologer $astrologer;

    protected function setUp(): void
    {
        parent::setUp();

        $socket = '/tmp/staging_mysql.sock';
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.unix_socket' => $socket,
            'database.connections.mysql.database' => 'astroremedys_staging',
            'database.connections.mysql.username' => 'staging_user',
            'database.connections.mysql.password' => 'staging_pass',
            'cache.default' => 'array',
        ]);
        DB::purge('mysql');
        DB::reconnect('mysql');

        $dbName = DB::selectOne('SELECT DATABASE() as db')->db ?? '';
        if ($dbName !== 'astroremedys_staging') {
            $this->fail("SAFETY ABORT: Expected astroremedys_staging, got {$dbName}");
        }

        // Ensure clean minimal staging tables exist with production-matching callrequest ON UPDATE behaviour
        DB::statement('DROP TABLE IF EXISTS call_billing_ledger');
        DB::statement('DROP TABLE IF EXISTS callrequest');
        DB::statement('DROP TABLE IF EXISTS order_request');
        DB::statement('DROP TABLE IF EXISTS admin_get_commissions');
        DB::statement('DROP TABLE IF EXISTS user_notifications');
        DB::statement('DROP TABLE IF EXISTS payment');
        DB::statement('DROP TABLE IF EXISTS withdrawrequest');
        DB::statement('DROP TABLE IF EXISTS intakeform');
        DB::statement('DROP TABLE IF EXISTS user_device_details');
        DB::statement('DROP TABLE IF EXISTS wallettransaction');
        DB::statement('DROP TABLE IF EXISTS user_wallets');
        DB::statement('DROP TABLE IF EXISTS astrologers');
        DB::statement('DROP TABLE IF EXISTS users');

        DB::statement('CREATE TABLE IF NOT EXISTS users (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name varchar(50) DEFAULT NULL,
            contactNo varchar(50) DEFAULT NULL,
            countryCode varchar(45) DEFAULT "+91",
            password varchar(255) DEFAULT NULL,
            birthDate date DEFAULT NULL,
            birthTime time DEFAULT NULL,
            birthPlace varchar(50) DEFAULT NULL,
            deleted_at timestamp NULL DEFAULT NULL,
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE callrequest (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned DEFAULT NULL,
            astrologerId bigint unsigned DEFAULT NULL,
            callStatus varchar(45) DEFAULT NULL,
            channelName varchar(100) DEFAULT NULL,
            token varchar(400) DEFAULT NULL,
            totalMin varchar(45) DEFAULT NULL,
            inr_usd_conversion_rate varchar(255) DEFAULT "1",
            callRate varchar(45) DEFAULT NULL,
            deduction varchar(255) DEFAULT NULL,
            call_duration varchar(255) DEFAULT NULL,
            created_at datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            deductionFromAstrologer varchar(255) DEFAULT NULL,
            sId varchar(45) DEFAULT NULL,
            sId1 varchar(45) DEFAULT NULL,
            chatId varchar(200) DEFAULT NULL,
            isFreeSession tinyint DEFAULT 0,
            call_type int DEFAULT 10,
            call_method varchar(100) DEFAULT "agora",
            validated_till varchar(255) DEFAULT NULL,
            is_emergency tinyint DEFAULT 0,
            IsSchedule tinyint DEFAULT 0,
            schedule_date date DEFAULT NULL,
            schedule_time time DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        // Run the exact lifecycle migration on staging MySQL
        $migration = require database_path('migrations/2026_11_27_100000_add_call_lifecycle_columns_to_callrequest.php');
        $migration->up();

        DB::statement('CREATE TABLE IF NOT EXISTS astrologers (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned NOT NULL,
            name varchar(255) DEFAULT NULL,
            profileImage varchar(255) DEFAULT NULL,
            contactNo varchar(255) DEFAULT NULL,
            charge decimal(10,2) DEFAULT 20.00,
            charge_usd decimal(10,2) DEFAULT 1.00,
            videoCallRate decimal(10,2) DEFAULT 40.00,
            videoCallRate_usd decimal(10,2) DEFAULT 2.00,
            emergency_audio_charge decimal(10,2) DEFAULT 30.00,
            emergency_video_charge decimal(10,2) DEFAULT 60.00,
            audio_discount decimal(10,2) DEFAULT 0,
            video_discount decimal(10,2) DEFAULT 0,
            isDiscountedPrice tinyint(1) DEFAULT 0,
            callStatus varchar(255) DEFAULT "Online",
            chatStatus varchar(255) DEFAULT "Online",
            totalOrder int DEFAULT 0,
            isDelete tinyint(1) DEFAULT 0,
            deleted_at timestamp NULL DEFAULT NULL,
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE IF NOT EXISTS user_wallets (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned NOT NULL,
            amount decimal(12,2) DEFAULT 0.00,
            createdBy bigint unsigned DEFAULT NULL,
            modifiedBy bigint unsigned DEFAULT NULL,
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE IF NOT EXISTS wallettransaction (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned DEFAULT NULL,
            amount decimal(12,2) DEFAULT 0.00,
            isCredit tinyint(1) DEFAULT 0,
            transactionType varchar(100) DEFAULT NULL,
            orderId bigint unsigned DEFAULT NULL,
            astrologerId bigint unsigned DEFAULT NULL,
            inr_usd_conversion_rate varchar(255) DEFAULT "1",
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE order_request (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned NOT NULL,
            astrologerId bigint unsigned NOT NULL,
            orderType varchar(50) DEFAULT NULL,
            totalPayable decimal(12,2) DEFAULT 0.00,
            orderStatus varchar(50) DEFAULT NULL,
            totalMin int DEFAULT 0,
            callId bigint unsigned DEFAULT NULL,
            inr_usd_conversion_rate varchar(255) DEFAULT "1",
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE admin_get_commissions (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            commissionTypeId int NOT NULL,
            amount decimal(12,2) DEFAULT 0.00,
            commissionId bigint unsigned DEFAULT NULL,
            orderId bigint unsigned DEFAULT NULL,
            createdBy bigint unsigned DEFAULT NULL,
            modifiedBy bigint unsigned DEFAULT NULL,
            inr_usd_conversion_rate varchar(255) DEFAULT "1",
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE user_device_details (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned NOT NULL,
            fcmToken varchar(255) DEFAULT NULL,
            isActive tinyint(1) DEFAULT 1,
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE withdrawrequest (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            astrologerId bigint unsigned NOT NULL,
            withdrawAmount decimal(12,2) DEFAULT 0.00,
            status varchar(50) DEFAULT "Pending",
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE payment (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned NOT NULL,
            amount decimal(12,2) DEFAULT 0.00,
            paymentStatus varchar(50) DEFAULT "Success",
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE intakeform (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned NOT NULL,
            name varchar(100) DEFAULT NULL,
            birthDate date DEFAULT NULL,
            birthTime time DEFAULT NULL,
            birthPlace varchar(100) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::statement('CREATE TABLE user_notifications (
            id bigint unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,
            userId bigint unsigned NOT NULL,
            title varchar(255) DEFAULT NULL,
            description text,
            notificationId bigint unsigned DEFAULT NULL,
            createdBy bigint unsigned DEFAULT NULL,
            modifiedBy bigint unsigned DEFAULT NULL,
            notification_type int DEFAULT NULL,
            callRequestId bigint unsigned DEFAULT NULL,
            created_at timestamp NULL DEFAULT NULL,
            updated_at timestamp NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        DB::table('users')->truncate();
        DB::table('astrologers')->truncate();
        DB::table('user_wallets')->truncate();
        DB::table('wallettransaction')->truncate();
        DB::table('commissions')->truncate();
        DB::table('systemflag')->truncate();

        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'CallCommission', 'value' => '20'],
            ['name' => 'currencySymbol', 'value' => '₹'],
            ['name' => 'AgoraAppId', 'value' => '0123456789abcdef0123456789abcdef'],
            ['name' => 'AgoraAppCertificate', 'value' => 'fedcba9876543210fedcba9876543210'],
        ]);

        $this->customer = User::create(['name' => 'Customer', 'contactNo' => '9000000001', 'countryCode' => '+91', 'password' => Hash::make('x')]);
        $this->astroUser = User::create(['name' => 'Astro', 'contactNo' => '9000000002', 'countryCode' => '91', 'password' => Hash::make('x')]);
        $this->astrologer = Astrologer::create([
            'userId' => $this->astroUser->id,
            'name' => 'Pandit Staging',
            'contactNo' => '9000000002',
            'charge' => 20,
            'videoCallRate' => 40,
        ]);

        DB::table('user_wallets')->insert([
            ['userId' => $this->customer->id, 'amount' => 120.00],
            ['userId' => $this->astroUser->id, 'amount' => 84.00],
        ]);
        DB::table('user_device_details')->insert([
            ['userId' => $this->customer->id, 'fcmToken' => 'cust-tok', 'isActive' => 1],
            ['userId' => $this->astroUser->id, 'fcmToken' => 'astro-tok', 'isActive' => 1],
        ]);

        $this->sentEvents = [];
        $this->agoraKicks = [];
        CallEventNotifier::$sender = function ($devices, array $payload) {
            $this->sentEvents[] = ['tokens' => $devices->pluck('fcmToken')->all(), 'payload' => $payload];
        };
        CallBillingService::$agoraKicker = function (string $channelName, int $callId) {
            $this->agoraKicks[] = ['channel' => $channelName, 'callId' => $callId];
            return ['ok' => true, 'status' => 200];
        };
    }

    protected function tearDown(): void
    {
        CallEventNotifier::$sender = null;
        CallBillingService::$agoraKicker = null;
        parent::tearDown();
    }

    public function test_mysql_created_at_no_longer_auto_updates_on_update(): void
    {
        $col = DB::selectOne("SHOW COLUMNS FROM callrequest WHERE Field = 'created_at'");
        $upd = DB::selectOne("SHOW COLUMNS FROM callrequest WHERE Field = 'updated_at'");
        $this->assertStringNotContainsString('on update', strtolower($col->Extra ?? ''));
        $this->assertStringContainsString('on update', strtolower($upd->Extra ?? ''));
    }

    public function test_01_auto_terminate_at_360s_with_120_wallet_and_20_per_min(): void
    {
        $callId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 10,
            'call_method' => 'agora',
            'channelName' => 'astro_call_t1',
            'call_started_at' => Carbon::now()->subSeconds(360),
            'call_duration' => 360,
            'created_at' => Carbon::now()->subSeconds(370),
            'updated_at' => Carbon::now(),
        ]);

        Artisan::call('calls:process-billing', ['--once' => true]);

        $call = DB::table('callrequest')->where('id', $callId)->first();
        $this->assertSame('Completed', $call->callStatus);
        $this->assertSame('insufficient_balance', $call->termination_reason);
        $this->assertSame(120.0, (float) $call->deduction);
        $this->assertSame(0.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
        $this->assertSame(6, DB::table('call_billing_ledger')->where('callId', $callId)->count());
        $this->assertNotEmpty($this->agoraKicks);
        $this->assertSame('astro_call_t1', $this->agoraKicks[0]['channel']);
    }

    public function test_02_03_04_07_manual_end_6min_2min_astrologer_end_and_idempotency(): void
    {
        $controller = app(CallRequestController::class);
        $custToken = auth('api')->login($this->customer);
        $astroToken = auth('api')->login($this->astroUser);

        // TEST 2: 6 minutes -> 120 deducted, 0 remaining
        $c6 = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 10,
            'call_method' => 'agora',
            'channelName' => 'astro_call_t2',
            'call_started_at' => Carbon::now()->subSeconds(360),
            'call_duration' => 360,
            'created_at' => Carbon::now()->subSeconds(365),
        ]);
        $r6 = $controller->endCall(Request::create('/api/callRequest/end', 'POST', ['callId' => $c6, 'token' => $custToken]))->getData(true);
        $this->assertSame(120.0, (float) $r6['total_deduction']);
        $this->assertSame(0.0, (float) $r6['remaining_customer_balance']);
        $this->assertGreaterThanOrEqual(360, $r6['duration_seconds']);

        // TEST 7: Duplicate endCall -> idempotent
        $r6dup = $controller->endCall(Request::create('/api/callRequest/end', 'POST', ['callId' => $c6, 'token' => $custToken]))->getData(true);
        $this->assertTrue($r6dup['alreadyCompleted']);
        $this->assertSame(120.0, (float) $r6dup['total_deduction']);
        $this->assertSame(0.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // TEST 3: 2 minutes -> 40 deducted, 80 remaining
        DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => 120.00]);
        $c2 = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 10,
            'call_method' => 'agora',
            'channelName' => 'astro_call_t3',
            'call_started_at' => Carbon::now()->subSeconds(120),
            'call_duration' => 360,
            'created_at' => Carbon::now()->subSeconds(125),
        ]);
        $r2 = $controller->endCall(Request::create('/api/callRequest/end', 'POST', ['callId' => $c2, 'token' => $custToken]))->getData(true);
        $this->assertSame(40.0, (float) $r2['total_deduction']);
        $this->assertSame(80.0, (float) $r2['remaining_customer_balance']);

        // TEST 4: Astrologer ends call -> both participants notified
        $this->sentEvents = [];
        $c4 = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 10,
            'call_method' => 'agora',
            'channelName' => 'astro_call_t4',
            'call_started_at' => Carbon::now()->subSeconds(55),
            'call_duration' => 360,
        ]);
        $r4 = $controller->endCall(Request::create('/api/callRequest/end', 'POST', ['callId' => $c4, 'token' => $astroToken]))->getData(true);
        $this->assertSame('astrologer_ended', $r4['end_reason']);
        $tokens = array_merge(...array_column($this->sentEvents, 'tokens'));
        $this->assertContains('cust-tok', $tokens);
        $this->assertContains('astro-tok', $tokens);
    }

    public function test_05_06_08_09_10_11_12_13_lifecycle_concurrency_video_and_currency(): void
    {
        $controller = app(CallRequestController::class);
        $custToken = auth('api')->login($this->customer);
        $astroToken = auth('api')->login($this->astroUser);

        // TEST 5 & 11: Customer cancels before accept -> no billing, not in getCallRequest, stale accept fails 409
        $c5 = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Pending',
            'call_type' => 10,
            'validated_till' => Carbon::now()->addMinutes(5),
        ]);
        $controller->rejectCallRequestFromCustomer(Request::create('/api/callRequest/rejectCallRequest', 'POST', ['callId' => $c5, 'token' => $custToken]));
        $pending = $controller->getCallRequest(Request::create('/api/callRequest/get', 'POST', ['astrologer_id' => $this->astrologer->id]))->getData(true);
        $this->assertCount(0, $pending['recordList']);
        $staleAccept = $controller->acceptCallRequest(Request::create('/api/callRequest/accept', 'POST', ['callId' => $c5, 'token' => $astroToken]));
        $this->assertSame(409, $staleAccept->getStatusCode());
        $this->assertSame(0, DB::table('call_billing_ledger')->where('callId', $c5)->count());

        // TEST 6: Astrologer rejects -> no billing
        $c6 = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Pending',
            'call_type' => 10,
            'validated_till' => Carbon::now()->addMinutes(5),
        ]);
        $controller->rejectCallRequest(Request::create('/api/callRequest/reject', 'POST', ['callId' => $c6, 'token' => $astroToken]));
        $this->assertSame('Rejected', DB::table('callrequest')->where('id', $c6)->value('callStatus'));
        $this->assertSame(0, DB::table('call_billing_ledger')->where('callId', $c6)->count());

        // TEST 8 & 12: Concurrent billing calls on Video call (₹40/min) -> zero duplicate minutes
        DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => 120.00]);
        $cVid = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 11,
            'call_method' => 'agora',
            'channelName' => 'astro_call_vid',
            'call_started_at' => Carbon::now()->subSeconds(120), // 2 completed video minutes = ₹80
            'call_duration' => 180,
        ]);
        CallBillingService::processActiveCall($cVid);
        CallBillingService::processActiveCall($cVid); // second concurrent run
        $this->assertSame(2, DB::table('call_billing_ledger')->where('callId', $cVid)->count());
        $this->assertSame(40.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // TEST 9 & 10: Wallet drops mid-call below ₹40 -> next processActiveCall terminates cleanly at 180s boundary
        DB::table('callrequest')->where('id', $cVid)->update(['call_started_at' => Carbon::now()->subSeconds(181)]);
        DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => 10.00]);
        CallBillingService::processActiveCall($cVid);
        $this->assertSame('Completed', DB::table('callrequest')->where('id', $cVid)->value('callStatus'));
        $this->assertSame('insufficient_balance', DB::table('callrequest')->where('id', $cVid)->value('termination_reason'));
        $this->assertSame(10.0, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));

        // TEST 13: Astrologer wallet currency returns INR (84.00 INR, not $1.05)
        $wdController = app(WithDrawController::class);
        $wd = $wdController->getWithdrawRequest(Request::create('/api/withdrawl/get', 'POST', ['astrologerId' => $this->astrologer->id]))->getData(true);
        $this->assertArrayHasKey('recordList', $wd, json_encode($wd));
        $this->assertSame('₹', $wd['recordList']['currency']);
        $this->assertSame('INR', $wd['recordList']['currencyCode']);
    }
}
