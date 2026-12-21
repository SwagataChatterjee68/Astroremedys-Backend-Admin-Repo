<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ReferralController as AdminReferralController;
use App\Http\Controllers\API\User\ReferralController as ApiReferralController;
use App\Models\Referral;
use App\Models\ReferralSetting;
use App\Models\ReferralSettingAudit;
use App\Models\UserModel\User;
use App\Services\ReferralService;
use App\Services\WalletBalanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminReferralSettingsTest extends TestCase
{
    private User $adminUser;
    private User $nonEditUser;
    private User $referrer;

    protected function setUp(): void
    {
        parent::setUp();

        if (!is_dir('/tmp/phpunit_views')) {
            mkdir('/tmp/phpunit_views', 0777, true);
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'view.compiled' => '/tmp/phpunit_views',
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createSchema();

        $this->adminUser = User::create([
            'name' => 'Super Admin',
            'contactNo' => '9800000001',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret'),
        ]);
        $this->nonEditUser = User::create([
            'name' => 'Read Only Staff',
            'contactNo' => '9800000002',
            'email' => 'staff@example.com',
            'password' => Hash::make('secret'),
        ]);
        $this->referrer = User::create([
            'name' => 'Referrer Customer',
            'contactNo' => '9800000003',
            'referral_token' => 'REFADM1',
            'password' => Hash::make('secret'),
        ]);

        DB::table('permissions')->insert([
            ['id' => 1, 'name' => 'edit'],
            ['id' => 2, 'name' => 'view'],
        ]);
        DB::table('role_has_permissions')->insert([
            ['role_id' => 1, 'permission_id' => 1],
            ['role_id' => 4, 'permission_id' => 2],
        ]);
        DB::table('user_roles')->insert([
            ['userId' => $this->adminUser->id, 'roleId' => 1],
            ['userId' => $this->nonEditUser->id, 'roleId' => 4],
            ['userId' => $this->referrer->id, 'roleId' => 3],
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->default('+91');
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->string('referral_token')->nullable();
            $t->unsignedBigInteger('referrer_id')->default(0);
            $t->tinyInteger('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('roleId');
        });
        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('role_has_permissions', function (Blueprint $t) {
            $t->unsignedBigInteger('role_id');
            $t->unsignedBigInteger('permission_id');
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
        Schema::create('referral_setting_audits', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->string('admin_name')->nullable();
            $t->boolean('old_is_active')->nullable();
            $t->boolean('new_is_active');
            $t->decimal('old_amount', 10, 2)->nullable();
            $t->decimal('new_amount', 10, 2);
            $t->integer('old_max_user_limit')->nullable();
            $t->integer('new_max_user_limit');
            $t->timestamps();
        });
        Schema::create('referrals', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('referrer_user_id');
            $t->unsignedBigInteger('referred_user_id')->unique();
            $t->string('referral_code', 64);
            $t->string('status', 32)->default('pending');
            $t->decimal('reward_amount', 10, 2)->default(0);
            $t->unsignedBigInteger('wallet_transaction_id')->nullable();
            $t->string('wallet_ledger_ref', 100)->nullable()->unique();
            $t->timestamp('credited_at')->nullable();
            $t->string('failure_reason')->nullable();
            $t->timestamps();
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
            ['name' => 'UsdtoInr', 'value' => '80'],
            ['name' => 'AdminLogo', 'value' => 'logo.png'],
            ['name' => 'AppName', 'value' => 'Astroremedys'],
        ]);
    }

    public function test_admin_authorization_for_viewing_and_updating_referral_settings(): void
    {
        $ctrl = app(AdminReferralController::class);

        // Unauthenticated
        Auth::guard('web')->logout();
        $unauthView = $ctrl->editReferral(Request::create('/admin/referral-settings', 'GET'));
        $this->assertTrue($unauthView->isRedirect());

        $unauthUpdate = $ctrl->updateReferral(Request::create('/admin/update-referral-settings', 'POST', [
            'is_active' => 1,
            'amount' => 50,
            'max_user_limit' => 100,
        ], [], [], ['HTTP_ACCEPT' => 'application/json']));
        $this->assertSame(401, $unauthUpdate->getStatusCode());

        // Authenticated without edit permission
        Auth::guard('web')->login($this->nonEditUser);
        $forbidView = $ctrl->editReferral(Request::create('/admin/referral-settings', 'GET'));
        $this->assertTrue($forbidView->isRedirect());

        $forbidUpdate = $ctrl->updateReferral(Request::create('/admin/update-referral-settings', 'POST', [
            'is_active' => 1,
            'amount' => 50,
            'max_user_limit' => 100,
        ], [], [], ['HTTP_ACCEPT' => 'application/json']));
        $this->assertSame(403, $forbidUpdate->getStatusCode());

        // Authorized admin
        Auth::guard('web')->login($this->adminUser);
        $view = $ctrl->editReferral(Request::create('/admin/referral-settings', 'GET'));
        $this->assertSame('pages.referral-settings', $view->name());
    }

    public function test_admin_validation_persistence_and_audit_logging(): void
    {
        Auth::guard('web')->login($this->adminUser);
        $ctrl = app(AdminReferralController::class);

        // Invalid reward amounts & limits rejected
        foreach ([
            ['is_active' => 1, 'amount' => 0, 'max_user_limit' => 100],
            ['is_active' => 1, 'amount' => -10, 'max_user_limit' => 100],
            ['is_active' => 1, 'amount' => 25000, 'max_user_limit' => 100],
            ['is_active' => 1, 'amount' => 40, 'max_user_limit' => 0],
            ['is_active' => 1, 'amount' => 40, 'max_user_limit' => -5],
            ['is_active' => 1, 'amount' => 40, 'max_user_limit' => '10.5'],
        ] as $invalidPayload) {
            $res = $ctrl->updateReferral(Request::create('/admin/update-referral-settings', 'POST', $invalidPayload, [], [], ['HTTP_ACCEPT' => 'application/json']));
            $this->assertSame(422, $res->getStatusCode());
        }

        // Valid update + arbitrary key ignored
        $ok = $ctrl->updateReferral(Request::create('/admin/update-referral-settings', 'POST', [
            'is_active' => 1,
            'amount' => 50,
            'max_user_limit' => 50,
            'arbitrary_field' => 'hacked',
        ], [], [], ['HTTP_ACCEPT' => 'application/json']));
        $this->assertSame(200, $ok->getStatusCode());

        $setting = ReferralSetting::first();
        $this->assertTrue($setting->is_active);
        $this->assertSame(50.0, $setting->amount);
        $this->assertSame(50, $setting->max_user_limit);

        $audit = ReferralSettingAudit::first();
        $this->assertNotNull($audit);
        $this->assertSame($this->adminUser->id, (int) $audit->admin_id);
        $this->assertSame(40.0, $audit->old_amount);
        $this->assertSame(50.0, $audit->new_amount);
        $this->assertSame(100, $audit->old_max_user_limit);
        $this->assertSame(50, $audit->new_max_user_limit);
    }

    public function test_admin_changes_immediately_affect_customer_apis_without_altering_past_rewards(): void
    {
        $service = app(ReferralService::class);
        $api = app(ApiReferralController::class);
        $adminCtrl = app(AdminReferralController::class);
        Auth::guard('web')->login($this->adminUser);

        // 1. First referral at ₹40
        $u1 = User::create(['name' => 'Ref1', 'contactNo' => '9811110001']);
        $service->attributeAndRewardReferral($this->referrer, $u1, 'REFADM1');
        $this->assertSame(40.0, WalletBalanceService::getBalances($this->referrer->id)['customer_funded_balance']);

        // 2. Admin changes reward to ₹50 and limit to 1
        $adminCtrl->updateReferral(Request::create('/admin/update-referral-settings', 'POST', [
            'is_active' => 1,
            'amount' => 50,
            'max_user_limit' => 1,
        ], [], [], ['HTTP_ACCEPT' => 'application/json']));

        // Past reward remains ₹40; checkReferral now rejects due to limit 1
        $this->assertSame(40.0, (float) Referral::where('referred_user_id', $u1->id)->value('reward_amount'));
        $limitCheck = $api->checkReferral(Request::create('/api/checkReferral', 'POST', ['referral_token' => 'REFADM1']));
        $this->assertSame(400, $limitCheck->getStatusCode());

        // 3. Admin increases limit to 5 -> new referral receives ₹50
        $adminCtrl->updateReferral(Request::create('/admin/update-referral-settings', 'POST', [
            'is_active' => 1,
            'amount' => 50,
            'max_user_limit' => 5,
        ], [], [], ['HTTP_ACCEPT' => 'application/json']));

        $u2 = User::create(['name' => 'Ref2', 'contactNo' => '9811110002']);
        $service->attributeAndRewardReferral($this->referrer, $u2, 'REFADM1');
        $this->assertSame(50.0, (float) Referral::where('referred_user_id', $u2->id)->value('reward_amount'));
        $this->assertSame(90.0, WalletBalanceService::getBalances($this->referrer->id)['customer_funded_balance']);

        // 4. Admin disables program -> checkReferral rejected, history remains accessible
        $adminCtrl->updateReferral(Request::create('/admin/update-referral-settings', 'POST', [
            'is_active' => 0,
            'amount' => 50,
            'max_user_limit' => 5,
        ], [], [], ['HTTP_ACCEPT' => 'application/json']));

        $disabledCheck = $api->checkReferral(Request::create('/api/checkReferral', 'POST', ['referral_token' => 'REFADM1']));
        $this->assertSame(400, $disabledCheck->getStatusCode());

        auth('api')->setUser($this->referrer);
        $hist = $api->referralHistory(Request::create('/api/referralHistory', 'GET'));
        $this->assertSame(200, $hist->getStatusCode());
        $this->assertSame(2, $hist->getData(true)['pagination']['total']);

        $stats = $api->referralStats(Request::create('/api/referralStats', 'GET'));
        $this->assertFalse($stats->getData(true)['data']['referral_program_enabled']);
        $this->assertSame(90.0, (float) $stats->getData(true)['data']['total_rewards_credited']);
    }

    public function test_admin_and_customer_stats_exclude_pending_failed_and_work_with_wallettransaction_fallback(): void
    {
        $service = app(ReferralService::class);
        $adminCtrl = app(AdminReferralController::class);
        Auth::guard('web')->login($this->adminUser);

        // Path 1: referrals table exists -> pending & failed rows must be excluded, ₹40 + ₹50 = ₹90
        $u1 = User::create(['name' => 'Ok1', 'contactNo' => '9822220001']);
        $service->attributeAndRewardReferral($this->referrer, $u1, 'REFADM1');

        $adminCtrl->updateReferral(Request::create('/admin/update-referral-settings', 'POST', [
            'is_active' => 1,
            'amount' => 50,
            'max_user_limit' => 100,
        ], [], [], ['HTTP_ACCEPT' => 'application/json']));

        $u2 = User::create(['name' => 'Ok2', 'contactNo' => '9822220002']);
        $service->attributeAndRewardReferral($this->referrer, $u2, 'REFADM1');

        $uPending = User::create(['name' => 'Pend', 'contactNo' => '9822220003']);
        Referral::create([
            'referrer_user_id' => $this->referrer->id,
            'referred_user_id' => $uPending->id,
            'referral_code' => 'REFADM1',
            'status' => 'pending',
            'reward_amount' => 50,
            'wallet_ledger_ref' => 'referral:' . $uPending->id,
        ]);
        $uFailed = User::create(['name' => 'Fail', 'contactNo' => '9822220004']);
        Referral::create([
            'referrer_user_id' => $this->referrer->id,
            'referred_user_id' => $uFailed->id,
            'referral_code' => 'REFADM1',
            'status' => 'failed',
            'reward_amount' => 50,
            'wallet_ledger_ref' => 'referral:' . $uFailed->id,
        ]);

        $viewWithTable = $adminCtrl->editReferral(Request::create('/admin/referral-settings', 'GET'));
        $tableStats = $viewWithTable->getData()['stats'];
        $this->assertSame(2, $tableStats['total_successful_referrals']);
        $this->assertSame(90.0, $tableStats['total_rewards_credited']);
        $this->assertSame(1, $tableStats['total_referrers']);

        // Path 2: referrals table does NOT exist -> fallback sums actual wallettransaction Referral credits (₹90, NOT 2*50=100)
        Schema::drop('referrals');

        // Insert an unrelated non-referral credit that must NOT be counted
        DB::table('wallettransaction')->insert([
            'userId' => $this->referrer->id,
            'amount' => 500,
            'isCredit' => true,
            'transactionType' => 'Recharge',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $viewFallback = $adminCtrl->editReferral(Request::create('/admin/referral-settings', 'GET'));
        $fallbackStats = $viewFallback->getData()['stats'];
        $this->assertSame(2, $fallbackStats['total_successful_referrals']);
        $this->assertSame(90.0, $fallbackStats['total_rewards_credited']);
        $this->assertSame(1, $fallbackStats['total_referrers']);
        $this->assertSame(2, $fallbackStats['max_existing_referrer_count']);

        $custFallbackStats = $service->getStatsForCustomer($this->referrer->id);
        $this->assertSame(90.0, $custFallbackStats['total_referral_rewards_earned']);
    }
}

