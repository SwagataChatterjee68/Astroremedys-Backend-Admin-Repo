<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\ReferralController;
use App\Http\Controllers\API\User\UserController;
use App\Models\Referral;
use App\Models\ReferralSetting;
use App\Models\UserModel\User;
use App\Services\OtpService;
use App\Services\ReferralService;
use App\Services\WalletBalanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReferAndEarnTest extends TestCase
{
    private User $referrer;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'otp.ttl' => 300,
            'otp.customer_verify_mode' => 'enforce',
            'otp.send_limits_enabled' => false,
            'otp.return_in_response' => false,
            'otp.login_app_user_require_otp' => true,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Cache::flush();

        $this->createSchema();

        $this->referrer = User::create([
            'name' => 'Existing Referrer',
            'contactNo' => '9810000001',
            'countryCode' => '+91',
            'email' => 'referrer@example.com',
            'password' => Hash::make('secret'),
            'referral_token' => 'REFEX1',
            'referrer_id' => 0,
        ]);
        DB::table('user_roles')->insert(['userId' => $this->referrer->id, 'roleId' => 3]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->default('+91');
            $t->string('country')->nullable();
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('birthTime')->nullable();
            $t->string('birthPlace')->nullable();
            $t->string('addressLine1')->nullable();
            $t->string('location')->nullable();
            $t->string('pincode')->nullable();
            $t->string('gender')->nullable();
            $t->string('profile')->nullable();
            $t->string('referral_token')->nullable();
            $t->unsignedBigInteger('referrer_id')->default(0);
            $t->boolean('isProfileComplete')->default(false);
            $t->tinyInteger('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('roleId');
            $t->timestamps();
        });
        Schema::create('user_device_details', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->integer('appId')->default(1);
            $t->string('deviceId')->nullable();
            $t->string('fcmToken')->nullable();
            $t->string('deviceLocation')->nullable();
            $t->string('deviceManufacturer')->nullable();
            $t->string('deviceModel')->nullable();
            $t->string('appVersion')->nullable();
            $t->string('subscription_id')->nullable();
            $t->timestamps();
        });
        Schema::create('referral_settings', function (Blueprint $t) {
            $t->id();
            $t->decimal('amount', 10, 2)->default(40);
            $t->decimal('amount_usd', 10, 2)->default(1);
            $t->integer('max_user_limit')->default(100);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        DB::table('referral_settings')->insert([
            'amount' => 40,
            'amount_usd' => 1,
            'max_user_limit' => 100,
            'is_active' => 1,
        ]);

        Schema::create('referrals', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('referrer_user_id');
            $t->unsignedBigInteger('referred_user_id');
            $t->string('referral_code', 64);
            $t->string('status', 32)->default('pending');
            $t->decimal('reward_amount', 10, 2)->default(0);
            $t->unsignedBigInteger('wallet_transaction_id')->nullable();
            $t->string('wallet_ledger_ref', 100)->nullable();
            $t->timestamp('credited_at')->nullable();
            $t->string('failure_reason', 255)->nullable();
            $t->timestamps();

            $t->unique('referred_user_id', 'referrals_referred_user_unique');
            $t->unique('wallet_ledger_ref', 'referrals_wallet_ledger_ref_unique');
        });

        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
            $t->decimal('customer_funded_balance', 10, 2)->default(0);
            $t->decimal('cashback_balance', 10, 2)->default(0);
            $t->decimal('pending_cashback_recovery', 10, 2)->default(0);
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });
        Schema::create('wallet_ledger', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('transaction_ref', 120)->unique();
            $t->string('transaction_type', 50);
            $t->string('direction', 16);
            $t->string('funding_source', 32);
            $t->decimal('amount', 10, 2);
            $t->decimal('balance_before', 10, 2)->default(0);
            $t->decimal('balance_after', 10, 2)->default(0);
            $t->string('service_type', 50)->nullable();
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('description')->nullable();
            $t->timestamps();
        });
        Schema::create('wallettransaction', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2);
            $t->boolean('isCredit')->default(true);
            $t->string('transactionType', 50);
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->timestamps();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        DB::table('systemflag')->insert([
            ['name' => 'defaultcalltime', 'value' => '180'],
            ['name' => 'FirstFreeChat', 'value' => '0'],
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'msg91AuthKey', 'value' => 'test-key'],
            ['name' => 'msg91SendOtpTemplateId', 'value' => '1234'],
        ]);
    }

    public function test_successful_otp_signup_with_referral_credits_40_to_referrer_and_0_to_new_customer(): void
    {
        Http::fake([
            OtpService::SMS_URL => Http::response(['return' => true], 200),
        ]);

        $ctrl = app(UserController::class);

        // Step 1: sendCustomerOtp preserves referral_token
        $sendRes = $ctrl->sendCustomerOtp(Request::create('/api/customer/sendOtp', 'POST', [
            'contactNo' => '9820000001',
            'referral_token' => 'REFEX1',
        ]));
        $this->assertSame(200, $sendRes->getStatusCode());

        // Step 2: verifyCustomerOtpAndLogin completes registration
        OtpService::record('9820000001', '123456', 'customer_login');
        $verifyRes = $ctrl->verifyCustomerOtpAndLogin(Request::create('/api/customer/verifyOtpAndLogin', 'POST', [
            'contactNo' => '9820000001',
            'otp' => '123456',
            'name' => 'New Referred User',
        ]));
        $this->assertSame(200, $verifyRes->getStatusCode(), $verifyRes->getContent());

        $newUser = User::where('contactNo', '9820000001')->first();
        $this->assertNotNull($newUser);
        $this->assertSame($this->referrer->id, (int) $newUser->referrer_id);
        $this->assertStringStartsWith('REF', (string) $newUser->referral_token);

        // Referrer receives ₹40 in spendable customer_funded_balance (0 cashback)
        $refBalances = WalletBalanceService::getBalances($this->referrer->id);
        $this->assertSame(40.0, $refBalances['wallet_balance']);
        $this->assertSame(40.0, $refBalances['customer_funded_balance']);
        $this->assertSame(0.0, $refBalances['cashback_balance']);

        // New customer receives ₹0
        $newBalances = WalletBalanceService::getBalances($newUser->id);
        $this->assertSame(0.0, $newBalances['wallet_balance']);

        // Referral row & wallettransaction recorded
        $referral = Referral::where('referred_user_id', $newUser->id)->first();
        $this->assertNotNull($referral);
        $this->assertSame('rewarded', $referral->status);
        $this->assertSame(40.0, $referral->reward_amount);
        $this->assertSame(1, DB::table('wallettransaction')->where('userId', $this->referrer->id)->where('transactionType', 'Referral')->count());
    }

    public function test_signup_without_referral_invalid_code_self_referral_and_existing_customer_rules(): void
    {
        $ctrl = app(UserController::class);

        // 1. Signup without referral code succeeds normally
        OtpService::record('9820000002', '111111', 'customer_login');
        $noRefRes = $ctrl->verifyCustomerOtpAndLogin(Request::create('/api/customer/verifyOtpAndLogin', 'POST', [
            'contactNo' => '9820000002',
            'otp' => '111111',
            'name' => 'Organic User',
        ]));
        $this->assertSame(200, $noRefRes->getStatusCode());
        $this->assertSame(0, (int) User::where('contactNo', '9820000002')->value('referrer_id'));

        // 2. Invalid referral code rejected with 422 (not silently discarded)
        OtpService::record('9820000003', '222222', 'customer_login');
        $invalidRes = $ctrl->verifyCustomerOtpAndLogin(Request::create('/api/customer/verifyOtpAndLogin', 'POST', [
            'contactNo' => '9820000003',
            'otp' => '222222',
            'referral_token' => 'INVALID999',
        ]));
        $this->assertSame(422, $invalidRes->getStatusCode());
        $this->assertNull(User::where('contactNo', '9820000003')->first());

        // 3. Self-referral attempt rejected (same phone as referrer)
        OtpService::record('9810000001', '333333', 'customer_login');
        $selfRes = $ctrl->verifyCustomerOtpAndLogin(Request::create('/api/customer/verifyOtpAndLogin', 'POST', [
            'contactNo' => '9810000001',
            'otp' => '333333',
            'referral_token' => 'REFEX1',
        ]));
        $this->assertSame(422, $selfRes->getStatusCode());

        // 4. Existing customer cannot use another user's referral code
        $otherRef = User::create([
            'name' => 'Other Referrer',
            'contactNo' => '9810000099',
            'referral_token' => 'REFOTHER',
            'password' => Hash::make('secret'),
        ]);
        DB::table('user_roles')->insert(['userId' => $otherRef->id, 'roleId' => 3]);

        OtpService::record('9820000002', '444444', 'customer_login');
        $existingRes = $ctrl->verifyCustomerOtpAndLogin(Request::create('/api/customer/verifyOtpAndLogin', 'POST', [
            'contactNo' => '9820000002',
            'otp' => '444444',
            'referral_token' => 'REFOTHER',
        ]));
        $this->assertSame(422, $existingRes->getStatusCode());
    }

    public function test_otp_failure_and_duplicate_callbacks_never_double_credit(): void
    {
        $ctrl = app(UserController::class);

        // OTP not verified / wrong OTP -> no user created, no reward
        OtpService::record('9820000004', '555555', 'customer_login');
        $failRes = $ctrl->verifyCustomerOtpAndLogin(Request::create('/api/customer/verifyOtpAndLogin', 'POST', [
            'contactNo' => '9820000004',
            'otp' => '000000',
            'referral_token' => 'REFEX1',
        ]));
        $this->assertSame(400, $failRes->getStatusCode());
        $this->assertSame(0.0, WalletBalanceService::getBalances($this->referrer->id)['wallet_balance']);

        // Valid OTP via loginAppUser -> addAppUser path
        OtpService::record('9820000004', '555555', 'customer_login');
        $regRes = $ctrl->loginAppUser(Request::create('/api/loginAppUser', 'POST', [
            'contactNo' => '9820000004',
            'otp' => '555555',
            'referral_token' => 'REFEX1',
        ]));
        $this->assertSame(200, $regRes->getStatusCode());
        $this->assertSame(40.0, WalletBalanceService::getBalances($this->referrer->id)['wallet_balance']);

        // Duplicate attributeAndRewardReferral call for same referred user is idempotent
        $newUser = User::where('contactNo', '9820000004')->first();
        $dup = app(ReferralService::class)->attributeAndRewardReferral($this->referrer, $newUser, 'REFEX1');
        $this->assertTrue($dup['duplicate']);
        $this->assertSame(40.0, WalletBalanceService::getBalances($this->referrer->id)['wallet_balance']);
        $this->assertSame(1, DB::table('wallettransaction')->where('userId', $this->referrer->id)->count());

        // Same referred customer attempting another referrer is blocked
        $otherRef = User::create([
            'name' => 'Another Referrer',
            'contactNo' => '9810000088',
            'referral_token' => 'REFANOTHER',
            'password' => Hash::make('secret'),
        ]);
        $dup2 = app(ReferralService::class)->attributeAndRewardReferral($otherRef, $newUser, 'REFANOTHER');
        $this->assertTrue($dup2['duplicate']);
        $this->assertSame(0.0, WalletBalanceService::getBalances($otherRef->id)['wallet_balance']);
    }

    public function test_max_100_referral_limit_disabled_program_and_config_changes(): void
    {
        $service = app(ReferralService::class);

        // Seed 99 rewarded referrals for referrer
        for ($i = 1; $i <= 99; $i++) {
            $u = User::create(['name' => 'R' . $i, 'contactNo' => '983000' . str_pad((string) $i, 4, '0', STR_PAD_LEFT)]);
            Referral::create([
                'referrer_user_id' => $this->referrer->id,
                'referred_user_id' => $u->id,
                'referral_code' => 'REFEX1',
                'status' => 'rewarded',
                'reward_amount' => 40,
                'wallet_ledger_ref' => 'referral:' . $u->id,
            ]);
        }

        // 100th referral succeeds
        $u100 = User::create(['name' => 'R100', 'contactNo' => '9830000100']);
        $res100 = $service->attributeAndRewardReferral($this->referrer, $u100, 'REFEX1');
        $this->assertTrue($res100['ok']);
        $this->assertSame(40.0, WalletBalanceService::getBalances($this->referrer->id)['wallet_balance']);

        // 101st referral is rejected by validation and service
        $val101 = $service->validateReferralCode('REFEX1', '9830000101');
        $this->assertFalse($val101['valid']);
        $this->assertSame('limit_reached', $val101['reason']);

        $u101 = User::create(['name' => 'R101', 'contactNo' => '9830000101']);
        $this->expectException(\RuntimeException::class);
        $service->attributeAndRewardReferral($this->referrer, $u101, 'REFEX1');
    }

    public function test_disabled_program_and_future_reward_amount_change(): void
    {
        $service = app(ReferralService::class);

        // Disable program
        ReferralSetting::first()->update(['is_active' => false]);
        $disabledVal = $service->validateReferralCode('REFEX1', '9840000001');
        $this->assertFalse($disabledVal['valid']);
        $this->assertSame('disabled', $disabledVal['reason']);

        // Re-enable and credit first referral at ₹40
        ReferralSetting::first()->update(['is_active' => true, 'amount' => 40]);
        $u1 = User::create(['name' => 'U1', 'contactNo' => '9840000001']);
        $service->attributeAndRewardReferral($this->referrer, $u1, 'REFEX1');

        // Change future reward to ₹75 -> previous ₹40 stays ₹40, new referral gets ₹75
        ReferralSetting::first()->update(['amount' => 75]);
        $u2 = User::create(['name' => 'U2', 'contactNo' => '9840000002']);
        $service->attributeAndRewardReferral($this->referrer, $u2, 'REFEX1');

        $this->assertSame(40.0, (float) Referral::where('referred_user_id', $u1->id)->value('reward_amount'));
        $this->assertSame(75.0, (float) Referral::where('referred_user_id', $u2->id)->value('reward_amount'));
        $this->assertSame(115.0, WalletBalanceService::getBalances($this->referrer->id)['wallet_balance']);
    }

    public function test_referral_apis_authorization_privacy_and_pagination(): void
    {
        $api = app(ReferralController::class);

        // Unauthenticated requests rejected
        $this->assertSame(401, $api->myReferral(Request::create('/api/myReferral', 'GET'))->getStatusCode());
        $this->assertSame(401, $api->referralHistory(Request::create('/api/referralHistory', 'GET'))->getStatusCode());
        $this->assertSame(401, $api->referralStats(Request::create('/api/referralStats', 'GET'))->getStatusCode());

        // checkReferral validates without exposing private referrer details
        $checkValid = $api->checkReferral(Request::create('/api/checkReferral', 'POST', ['referral_token' => 'REFEX1']));
        $this->assertSame(200, $checkValid->getStatusCode());
        $checkData = $checkValid->getData(true);
        $this->assertTrue($checkData['valid']);
        $this->assertArrayNotHasKey('user', $checkData);
        $this->assertArrayNotHasKey('contactNo', $checkData);

        $checkInvalid = $api->checkReferral(Request::create('/api/checkReferral', 'POST', ['referral_token' => 'NOPE']));
        $this->assertSame(400, $checkInvalid->getStatusCode());
        $this->assertFalse($checkInvalid->getData(true)['valid']);

        // checkReferral rejects contactNo belonging to an existing customer
        $existingPhoneCheck = $api->checkReferral(Request::create('/api/checkReferral', 'POST', [
            'referral_token' => 'REFEX1',
            'contactNo' => '9810000001',
        ]));
        $this->assertSame(400, $existingPhoneCheck->getStatusCode()); // self-referral
        $otherCust = User::create(['name' => 'Existing Other', 'contactNo' => '9899990001', 'referral_token' => 'REFOTHR1']);
        DB::table('user_roles')->insert(['userId' => $otherCust->id, 'roleId' => 3]);
        $existingOtherPhone = $api->checkReferral(Request::create('/api/checkReferral', 'POST', [
            'referral_token' => 'REFEX1',
            'contactNo' => '9899990001',
        ]));
        $this->assertSame(422, $existingOtherPhone->getStatusCode());

        // Seed 3 referrals for pagination test
        $service = app(ReferralService::class);
        for ($i = 1; $i <= 3; $i++) {
            $u = User::create(['name' => 'Friend' . $i, 'contactNo' => '985000000' . $i]);
            $service->attributeAndRewardReferral($this->referrer, $u, 'REFEX1');
        }

        // Authenticate as existing other customer -> checkReferral rejected (422) & history is isolated (0 rows)
        auth('api')->setUser($otherCust);
        $authCheck = $api->checkReferral(Request::create('/api/checkReferral', 'POST', ['referral_token' => 'REFEX1']));
        $this->assertSame(422, $authCheck->getStatusCode());
        $otherHist = $api->referralHistory(Request::create('/api/referralHistory', 'GET'));
        $this->assertSame(0, $otherHist->getData(true)['pagination']['total']);

        // Authenticate as referrer
        auth('api')->setUser($this->referrer);

        $myRef = $api->myReferral(Request::create('/api/myReferral', 'GET'));
        $this->assertSame(200, $myRef->getStatusCode());
        $myData = $myRef->getData(true)['data'];
        $this->assertSame('REFEX1', $myData['referral_code']);
        $this->assertSame(3, $myData['total_successful_referrals']);
        $this->assertSame(97, $myData['remaining_referral_capacity']);
        $this->assertSame(120.0, (float) $myData['total_referral_rewards_earned']);

        $stats = $api->referralStats(Request::create('/api/referralStats', 'GET'));
        $this->assertSame(200, $stats->getStatusCode());
        $statsData = $stats->getData(true)['data'];
        $this->assertSame(3, $statsData['total_referrals']);
        $this->assertSame(3, $statsData['total_successful_referrals']);
        $this->assertSame(0, $statsData['pending_referrals']);

        // Paginated history (per_page=2)
        $histReq = Request::create('/api/referralHistory', 'GET', ['per_page' => 2, 'page' => 1]);
        $histRes = $api->referralHistory($histReq);
        $this->assertSame(200, $histRes->getStatusCode());
        $histJson = $histRes->getData(true);
        $this->assertCount(2, $histJson['data']);
        $this->assertSame(3, $histJson['pagination']['total']);
        $this->assertSame(2, $histJson['pagination']['last_page']);
        $this->assertArrayNotHasKey('contactNo', $histJson['data'][0]);
    }

    public function test_pending_referral_cache_hygiene_and_atomic_wallet_rollback(): void
    {
        $ctrl = app(UserController::class);

        // 1. SMS failure must NOT cache pending referral
        Http::fake([
            OtpService::SMS_URL => Http::sequence()
                ->push(['return' => false], 500)
                ->push(['return' => true], 200),
        ]);
        $failSms = $ctrl->sendCustomerOtp(Request::create('/api/customer/sendOtp', 'POST', [
            'contactNo' => '9860000001',
            'referral_token' => 'REFEX1',
        ]));
        $this->assertSame(400, $failSms->getStatusCode());
        $this->assertNull(Cache::get('referral:pending:9860000001'));

        // 2. Subsequent sendCustomerOtp without referral_token clears stale pending referral
        Cache::put('referral:pending:9860000001', 'REFEX1', 300);
        $clearRes = $ctrl->sendCustomerOtp(Request::create('/api/customer/sendOtp', 'POST', [
            'contactNo' => '9860000001',
        ]));
        $this->assertSame(200, $clearRes->getStatusCode());
        $this->assertNull(Cache::get('referral:pending:9860000001'));

        // 3. Atomic rollback: if wallettransaction fails, user_wallets & referrals roll back completely
        Schema::drop('wallettransaction');
        $uFail = User::create(['name' => 'Rollback User', 'contactNo' => '9860000002']);
        try {
            app(ReferralService::class)->attributeAndRewardReferral($this->referrer, $uFail, 'REFEX1');
            $this->fail('Expected QueryException when wallettransaction table is missing');
        } catch (\Throwable $e) {
            // Expected failure
        }

        $this->assertSame(0.0, WalletBalanceService::getBalances($this->referrer->id)['wallet_balance']);
        $this->assertSame(0, Referral::where('referred_user_id', $uFail->id)->count());
        $this->assertSame(0, (int) User::where('id', $uFail->id)->value('referrer_id'));
    }
}
