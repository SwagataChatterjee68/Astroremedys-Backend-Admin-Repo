<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\CallRequestController;
use App\Http\Controllers\API\User\ConsultationBookingController;
use App\Models\AstrologerModel\Astrologer;
use App\Models\ConsultationBooking;
use App\Models\ConsultationCallAttempt;
use App\Models\UserModel\User;
use App\Services\CallBillingService;
use App\Services\CallEventNotifier;
use App\Services\ConsultationNotifier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Staging-only verification of Booking Expiry (Consultation & Reiki) and
 * Wallet-Based Automatic Call Termination via `calls:process-billing`.
 */
class BookingExpiryAndWalletTerminationTest extends TestCase
{
    private array $callEvents = [];
    private array $consultEvents = [];
    private User $customer;
    private User $astroUser;
    private Astrologer $astrologer;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.unix_socket' => '/tmp/staging_mysql.sock',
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

        $this->ensureBookingTablesInStaging();

        // Clean staging tables
        foreach ([
            'call_billing_ledger',
            'callrequest',
            'consultation_call_attempts',
            'scheduled_booking_histories',
            'scheduled_slot_reservations',
            'consultation_bookings',
            'wallettransaction',
            'user_wallets',
            'user_device_details',
            'astrologers',
            'users',
        ] as $tbl) {
            DB::table($tbl)->delete();
        }
        Cache::flush();

        $this->customer = User::create([
            'name' => 'Test Customer',
            'contactNo' => '9111111111',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->astroUser = User::create([
            'name' => 'Test Astrologer',
            'contactNo' => '9222222222',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->astrologer = Astrologer::create([
            'userId' => $this->astroUser->id,
            'name' => 'Test Astrologer',
            'contactNo' => '9222222222',
            'charge' => 20.00,
            'videoCallRate' => 20.00,
            'callStatus' => 'Online',
            'chatStatus' => 'Online',
            'isActive' => 1,
        ]);

        DB::table('user_device_details')->insert([
            [
                'userId' => $this->customer->id,
                'fcmToken' => 'cust-fcm-token-1',
                'isActive' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'userId' => $this->astroUser->id,
                'fcmToken' => 'astro-fcm-token-1',
                'isActive' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->callEvents = [];
        $this->consultEvents = [];

        CallEventNotifier::$sender = function ($devices, array $payload): void {
            foreach ($devices as $d) {
                $this->callEvents[] = ['userId' => (int) $d->userId, 'payload' => $payload];
            }
        };
        ConsultationNotifier::$fcmSender = function ($devices, array $notification): array {
            foreach ($devices as $d) {
                $this->consultEvents[] = ['userId' => (int) $d->userId, 'notification' => $notification];
            }
            return [['name' => 'ok']];
        };
        CallBillingService::$agoraKicker = fn () => ['ok' => false, 'reason' => 'missing_agora_rest_credentials'];
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CallEventNotifier::$sender = null;
        ConsultationNotifier::$fcmSender = null;
        CallBillingService::$agoraKicker = null;
        parent::tearDown();
    }

    private function ensureBookingTablesInStaging(): void
    {
        if (!Schema::hasColumn('commissions', 'isActive')) {
            Schema::table('commissions', function ($table) {
                $table->boolean('isActive')->default(1);
            });
        }

        if (!Schema::hasTable('consultation_bookings')) {
            Schema::create('consultation_bookings', function ($table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('astrologer_id');
                $table->unsignedBigInteger('consultation_service_id')->nullable();
                $table->boolean('is_reiki')->default(0);
                $table->date('booking_date');
                $table->string('booking_time', 20);
                $table->string('end_time', 20)->nullable();
                $table->integer('duration')->default(30);
                $table->decimal('amount', 10, 2)->default(0);
                $table->decimal('total_amount', 10, 2)->default(0);
                $table->string('payment_status', 30)->default('paid');
                $table->string('status', 30)->default('confirmed');
                $table->string('practitioner_acceptance', 30)->default('accepted');
                $table->string('session_status', 30)->default('not_started');
                $table->string('session_channel', 50)->nullable();
                $table->string('channel_name', 120)->nullable();
                $table->dateTime('accepted_at')->nullable();
                $table->dateTime('call_initiated_at')->nullable();
                $table->dateTime('call_accepted_at')->nullable();
                $table->integer('call_attempts_count')->default(0);
                $table->dateTime('customer_joined_at')->nullable();
                $table->dateTime('astrologer_joined_at')->nullable();
                $table->dateTime('session_start_time')->nullable();
                $table->dateTime('session_end_time')->nullable();
                $table->integer('actual_duration')->nullable();
                $table->decimal('commission_percentage', 8, 2)->nullable();
                $table->decimal('commission_amount', 10, 2)->nullable();
                $table->decimal('astrologer_earning', 10, 2)->nullable();
                $table->string('settlement_status', 30)->default('pending');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('consultation_call_attempts')) {
            Schema::create('consultation_call_attempts', function ($table) {
                $table->id();
                $table->unsignedBigInteger('booking_id');
                $table->integer('attempt_number')->default(1);
                $table->string('channel_name', 120)->nullable();
                $table->string('call_type', 20)->default('audio');
                $table->unsignedBigInteger('initiated_by')->nullable();
                $table->string('status', 30)->default('ringing');
                $table->string('end_reason', 60)->nullable();
                $table->dateTime('initiated_at')->nullable();
                $table->dateTime('accepted_at')->nullable();
                $table->dateTime('connected_at')->nullable();
                $table->dateTime('customer_joined_at')->nullable();
                $table->dateTime('astrologer_joined_at')->nullable();
                $table->dateTime('ended_at')->nullable();
                $table->integer('duration_seconds')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('scheduled_booking_histories')) {
            Schema::create('scheduled_booking_histories', function ($table) {
                $table->id();
                $table->unsignedBigInteger('booking_id');
                $table->string('action', 60);
                $table->string('old_status', 30)->nullable();
                $table->string('new_status', 30)->nullable();
                $table->unsignedBigInteger('performed_by')->nullable();
                $table->string('performed_by_type', 30)->nullable();
                $table->text('reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        } else {
            Schema::table('scheduled_booking_histories', function ($table) {
                if (!Schema::hasColumn('scheduled_booking_histories', 'old_status')) {
                    $table->string('old_status', 30)->nullable();
                }
                if (!Schema::hasColumn('scheduled_booking_histories', 'performed_by')) {
                    $table->unsignedBigInteger('performed_by')->nullable();
                }
            });
        }

        if (!Schema::hasTable('astrologer_types')) {
            Schema::create('astrologer_types', function ($table) {
                $table->id();
                $table->string('name', 100)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('scheduled_slot_reservations')) {
            Schema::create('scheduled_slot_reservations', function ($table) {
                $table->id();
                $table->unsignedBigInteger('astrologer_id');
                $table->date('booking_date');
                $table->string('booking_time', 20);
                $table->timestamps();
            });
        }
    }

    private function createConnectedBooking(Carbon $slotStart, int $durationMinutes, int $isReiki = 0, string $channel = 'sched_chan_1'): ConsultationBooking
    {
        $slotEnd = $slotStart->copy()->addMinutes($durationMinutes);
        $booking = ConsultationBooking::create([
            'user_id' => $this->customer->id,
            'astrologer_id' => $this->astrologer->id,
            'consultation_service_id' => 1,
            'is_reiki' => $isReiki,
            'booking_date' => $slotStart->toDateString(),
            'booking_time' => $slotStart->format('H:i:s'),
            'end_time' => $slotEnd->format('H:i:s'),
            'duration' => $durationMinutes,
            'amount' => 500.00,
            'total_amount' => 500.00,
            'payment_status' => 'paid',
            'status' => 'confirmed',
            'practitioner_acceptance' => 'accepted',
            'session_status' => 'in_progress',
            'channel_name' => $channel,
            'session_start_time' => $slotStart->copy()->addSeconds(15),
            'customer_joined_at' => $slotStart->copy()->addSeconds(10),
            'astrologer_joined_at' => $slotStart->copy()->addSeconds(15),
            'settlement_status' => 'pending',
        ]);

        ConsultationCallAttempt::create([
            'booking_id' => $booking->id,
            'attempt_number' => 1,
            'channel_name' => $channel,
            'call_type' => $isReiki ? 'video' : 'audio',
            'initiated_by' => $this->customer->id,
            'status' => 'connected',
            'initiated_at' => $slotStart,
            'accepted_at' => $slotStart->copy()->addSeconds(5),
            'connected_at' => $slotStart->copy()->addSeconds(15),
        ]);

        return $booking;
    }

    public function test_01_02_03_booking_expiry_timing_late_scheduler_and_notifications(): void
    {
        $slotStart = Carbon::create(2026, 11, 28, 10, 0, 0);
        Carbon::setTestNow($slotStart->copy()->addMinutes(10)); // 10:10 (before 10:30 expiry)

        DB::table('astrologers')->where('id', $this->astrologer->id)->update(['callStatus' => 'Busy']);
        $booking = $this->createConnectedBooking($slotStart, 30, 0, 'sched_chan_101');

        // Scenario 2: Must NOT end before allowed duration
        Artisan::call('calls:process-billing', ['--once' => true]);
        $booking->refresh();
        $this->assertEquals('confirmed', $booking->getRawOriginal('status'));
        $this->assertEquals('in_progress', $booking->getRawOriginal('session_status'));
        $this->assertEmpty($this->consultEvents);

        // Scenario 1 & 3: Scheduler runs late (10:35:00 for a 10:00-10:30 slot) -> caps session_end_time at 10:30:00
        Carbon::setTestNow($slotStart->copy()->addMinutes(35));
        Artisan::call('calls:process-billing', ['--once' => true]);
        $this->assertSame('', trim(Artisan::output()), 'Artisan output: ' . Artisan::output());

        $booking->refresh();
        $this->assertEquals('completed', $booking->getRawOriginal('status'));
        $this->assertEquals('completed', $booking->getRawOriginal('session_status'));
        $this->assertEquals('2026-11-28 10:30:00', Carbon::parse($booking->session_end_time)->toDateTimeString());
        $this->assertEquals(29, (int) $booking->actual_duration);
        $this->assertEquals('settled', $booking->settlement_status);

        // Scenario 10: Astrologer status restored
        $this->assertEquals('Online', DB::table('astrologers')->where('id', $this->astrologer->id)->value('callStatus'));

        // Scenario 9: Customer & Astrologer receive session_ended with channelName, terminationReason, leaveChannel, duration
        $endedForCust = collect($this->consultEvents)->first(fn ($e) => $e['userId'] === $this->customer->id && ($e['notification']['body']['event'] ?? '') === 'session_ended');
        $endedForAstro = collect($this->consultEvents)->first(fn ($e) => $e['userId'] === $this->astroUser->id && ($e['notification']['body']['event'] ?? '') === 'session_ended');
        $this->assertNotNull($endedForCust);
        $this->assertNotNull($endedForAstro);
        $this->assertEquals('sched_chan_101', $endedForCust['notification']['body']['channelName']);
        $this->assertEquals('slot_end', $endedForCust['notification']['body']['terminationReason']);
        $this->assertTrue($endedForCust['notification']['body']['leaveChannel']);
        $this->assertEquals(29, $endedForCust['notification']['body']['actualDuration']);
        $this->assertEquals(1785, $endedForCust['notification']['body']['durationSeconds']);

        // Scenario 6 & 7: Duplicate scheduler run + manual endScheduledSession do not conflict or double-settle
        $astroWalletBefore = (float) DB::table('user_wallets')->where('userId', $this->astroUser->id)->value('amount');
        Artisan::call('calls:process-billing', ['--once' => true]);
        $this->actingAs($this->customer, 'api');
        $endReq = new Request([
            'booking_id' => $booking->id,
            'user_id' => $this->customer->id,
        ]);
        $endResp = app(ConsultationBookingController::class)->endScheduledSession($endReq);
        $this->assertEquals(200, $endResp->getStatusCode());
        $astroWalletAfter = (float) DB::table('user_wallets')->where('userId', $this->astroUser->id)->value('amount');
        $this->assertEquals($astroWalletBefore, $astroWalletAfter);
    }

    public function test_04_05_06_07_08_09_10_11_wallet_termination_audio_video_and_legacy(): void
    {
        // Scenario 4 & 8 (Audio): Wallet 120, rate 20/min -> ends after 6 billable mins (360s)
        $start = Carbon::create(2026, 11, 28, 12, 0, 0);
        Carbon::setTestNow($start);
        DB::table('user_wallets')->insert(['userId' => $this->customer->id, 'amount' => 120.00]);
        DB::table('astrologers')->where('id', $this->astrologer->id)->update(['callStatus' => 'Busy']);

        $audioCallId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 10,
            'call_method' => 'agora',
            'channelName' => 'audio_chan_120',
            'rate_per_minute' => 20.00,
            'call_started_at' => $start,
            'billed_minutes' => 0,
            'deduction' => 0,
            'created_at' => $start,
            'updated_at' => $start,
        ]);

        // Scenario 11: Legacy call without call_started_at must remain untouched
        $legacyCallId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Accepted',
            'call_type' => 10,
            'channelName' => 'legacy_chan',
            'call_started_at' => null,
            'created_at' => $start->copy()->subDays(5),
            'updated_at' => $start->copy()->subDays(5),
        ]);

        Carbon::setTestNow($start->copy()->addSeconds(360));
        Artisan::call('calls:process-billing', ['--once' => true]);

        $audioCall = DB::table('callrequest')->where('id', $audioCallId)->first();
        $this->assertEquals('Completed', $audioCall->callStatus);
        $this->assertEquals('insufficient_balance', $audioCall->termination_reason);
        $this->assertEquals(6, (int) $audioCall->billed_minutes);
        $this->assertEquals(120.00, (float) $audioCall->deduction);
        $this->assertEquals(0.00, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
        $this->assertEquals('Online', DB::table('astrologers')->where('id', $this->astrologer->id)->value('callStatus'));

        // Legacy untouched
        $this->assertEquals('Accepted', DB::table('callrequest')->where('id', $legacyCallId)->value('callStatus'));

        // Scenario 9: Customer & Astrologer received termination event with channelName, callId, leaveChannel, duration
        $custEnd = collect($this->callEvents)->first(fn ($e) => $e['userId'] === $this->customer->id && ($e['payload']['body']['callId'] ?? 0) === $audioCallId);
        $astroEnd = collect($this->callEvents)->first(fn ($e) => $e['userId'] === $this->astroUser->id && ($e['payload']['body']['callId'] ?? 0) === $audioCallId);
        $this->assertNotNull($custEnd);
        $this->assertNotNull($astroEnd);
        $this->assertEquals('audio_chan_120', $custEnd['payload']['body']['channelName']);
        $this->assertEquals('insufficient_balance', $custEnd['payload']['body']['terminationReason']);
        $this->assertTrue($custEnd['payload']['body']['leaveChannel']);
        $this->assertEquals(360, $custEnd['payload']['body']['durationSeconds']);

        // Scenario 6 & 7: Duplicate scheduler run + manual endCall do not double-deduct
        Artisan::call('calls:process-billing', ['--once' => true]);
        app(CallRequestController::class)->endCall(new Request(['callId' => $audioCallId]));
        $this->assertEquals(6, DB::table('call_billing_ledger')->where('callId', $audioCallId)->count());

        // Scenario 5 & 8 (Video): Wallet 40, rate 20/min -> ends after 2 billable mins (120s)
        $this->callEvents = [];
        DB::table('user_wallets')->where('userId', $this->customer->id)->update(['amount' => 40.00]);
        $vStart = Carbon::create(2026, 11, 28, 13, 0, 0);
        Carbon::setTestNow($vStart);
        $videoCallId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Confirmed',
            'call_type' => 11,
            'call_method' => 'agora',
            'channelName' => 'video_chan_40',
            'rate_per_minute' => 20.00,
            'call_started_at' => $vStart,
            'billed_minutes' => 0,
            'deduction' => 0,
            'created_at' => $vStart,
            'updated_at' => $vStart,
        ]);

        Carbon::setTestNow($vStart->copy()->addSeconds(120));
        Artisan::call('calls:process-billing', ['--once' => true]);

        $videoCall = DB::table('callrequest')->where('id', $videoCallId)->first();
        $this->assertEquals('Completed', $videoCall->callStatus);
        $this->assertEquals(2, (int) $videoCall->billed_minutes);
        $this->assertEquals(40.00, (float) $videoCall->deduction);
        $this->assertEquals(0.00, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
    }

    public function test_12_store_token_starts_call_timer_even_without_accept_from_customer(): void
    {
        $t0 = Carbon::create(2026, 11, 29, 12, 30, 32);
        Carbon::setTestNow($t0);
        DB::table('user_wallets')->insert(['userId' => $this->customer->id, 'amount' => 60.00]);

        $callId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Accepted',
            'call_type' => 10,
            'call_method' => 'agora',
            'rate_per_minute' => 20.00,
            'accepted_at' => $t0->copy()->addSeconds(8),
            'created_at' => $t0,
            'updated_at' => $t0,
        ]);

        Carbon::setTestNow($t0->copy()->addSeconds(14));
        $this->actingAs($this->astroUser, 'api');
        $storeReq = Request::create('/api/callRequest/storeToken', 'POST', [
            'callId' => $callId,
            'channelName' => 'chan_store_60',
            'token' => 'agora_astro_tok',
        ]);
        $hundredMs = app(\App\Services\HundredMsService::class);
        $storeRes = app(CallRequestController::class)->storeToken($storeReq, $hundredMs);
        $this->assertEquals(200, $storeRes->getStatusCode());

        $afterStore = DB::table('callrequest')->where('id', $callId)->first();
        $this->assertEquals('Confirmed', $afterStore->callStatus);
        $this->assertNotNull($afterStore->call_started_at);

        // After 180s (3 mins) with ₹60 wallet @ ₹20/min -> auto-terminates and deducts ₹60
        Carbon::setTestNow($t0->copy()->addSeconds(14 + 180));
        Artisan::call('calls:process-billing', ['--once' => true]);

        $ended = DB::table('callrequest')->where('id', $callId)->first();
        $this->assertEquals('Completed', $ended->callStatus);
        $this->assertEquals('insufficient_balance', $ended->termination_reason);
        $this->assertEquals(3, (int) $ended->billed_minutes);
        $this->assertEquals(60.00, (float) $ended->deduction);
        $this->assertEquals(0.00, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
    }

    public function test_13_video_call_without_store_token_starts_timer_on_billing_status(): void
    {
        $t0 = Carbon::create(2026, 11, 29, 12, 54, 48);
        Carbon::setTestNow($t0);
        DB::table('user_wallets')->insert(['userId' => $this->customer->id, 'amount' => 60.00]);

        $callId = DB::table('callrequest')->insertGetId([
            'userId' => $this->customer->id,
            'astrologerId' => $this->astrologer->id,
            'callStatus' => 'Accepted',
            'call_type' => 11,
            'call_method' => 'agora',
            'rate_per_minute' => 20.00,
            'accepted_at' => $t0->copy()->addSeconds(8),
            'created_at' => $t0,
            'updated_at' => $t0,
        ]);

        // Video call polls billingStatus without calling storeToken or acceptCallRequestFromCustomer
        Carbon::setTestNow($t0->copy()->addSeconds(10));
        $this->actingAs($this->customer, 'api');
        $statusReq = Request::create('/api/callRequest/billingStatus', 'POST', ['callId' => $callId]);
        $statusRes = app(CallRequestController::class)->billingStatus($statusReq);
        $this->assertEquals(200, $statusRes->getStatusCode());

        $afterPoll = DB::table('callrequest')->where('id', $callId)->first();
        $this->assertEquals('Confirmed', $afterPoll->callStatus);
        $this->assertNotNull($afterPoll->call_started_at);

        // After 180s (3 mins) with ₹60 wallet @ ₹20/min -> auto-terminates and deducts ₹60
        Carbon::setTestNow($t0->copy()->addSeconds(10 + 180));
        Artisan::call('calls:process-billing', ['--once' => true]);

        $ended = DB::table('callrequest')->where('id', $callId)->first();
        $this->assertEquals('Completed', $ended->callStatus);
        $this->assertEquals('insufficient_balance', $ended->termination_reason);
        $this->assertEquals(3, (int) $ended->billed_minutes);
        $this->assertEquals(60.00, (float) $ended->deduction);
        $this->assertEquals(0.00, (float) DB::table('user_wallets')->where('userId', $this->customer->id)->value('amount'));
    }
}
