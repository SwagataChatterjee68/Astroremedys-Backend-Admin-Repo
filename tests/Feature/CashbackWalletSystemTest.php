<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CashbackSettingController;
use App\Http\Controllers\API\User\UserController;
use App\Models\CashbackSetting;
use App\Models\CashbackSettingAudit;
use App\Models\CashbackTransaction;
use App\Models\UserModel\User;
use App\Models\WalletLedger;
use App\Services\CashbackService;
use App\Services\WalletBalanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CashbackWalletSystemTest extends TestCase
{
    private User $customer;
    private User $admin;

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
            $t->string('profile')->nullable();
            $t->string('password')->nullable();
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
        ]);

        $this->customer = User::create([
            'name' => 'Customer One',
            'contactNo' => '9800000401',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->admin = User::create([
            'name' => 'Admin User',
            'contactNo' => '9800000402',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        // Pre-existing wallet balance BEFORE migration
        DB::table('user_wallets')->insert([
            'userId' => $this->customer->id,
            'amount' => 1000.00,
        ]);

        // Run the actual migration
        $migration = require base_path('database/migrations/2026_12_05_214000_create_cashback_wallet_tables.php');
        $migration->up();
    }

    public function test_migration_preserves_existing_balance_and_defaults_settings_off_at_20_percent(): void
    {
        $balances = WalletBalanceService::getBalances($this->customer->id);
        $this->assertEquals(1000.0, $balances['customer_funded_balance']);
        $this->assertEquals(0.0, $balances['cashback_balance']);
        $this->assertEquals(1000.0, $balances['wallet_balance']);

        $settings = CashbackSetting::orderBy('id')->get();
        $this->assertCount(4, $settings);
        foreach ($settings as $s) {
            $this->assertFalse($s->is_enabled);
            $this->assertEquals(20.0, $s->percentage);
        }
    }

    public function test_balance_follows_the_total_when_a_flow_changed_only_the_total(): void
    {
        $id = $this->customer->id;
        $set = fn ($amount, $cust, $cb) => DB::table('user_wallets')->where('userId', $id)->update([
            'amount' => $amount, 'customer_funded_balance' => $cust, 'cashback_balance' => $cb,
        ]);
        $parts = function () use ($id) {
            $b = WalletBalanceService::getBalances($id);

            return [$b['wallet_balance'], $b['customer_funded_balance'], $b['cashback_balance']];
        };

        $set(29, 69, 0); // 40 spent
        $this->assertSame([29.0, 29.0, 0.0], $parts());
        $set(29, 50, 19); // 40 spent: cashback goes first
        $this->assertSame([29.0, 29.0, 0.0], $parts());
        $set(60, 50, 50);
        $this->assertSame([60.0, 50.0, 10.0], $parts());
        $set(0, 50, 19);
        $this->assertSame([0.0, 0.0, 0.0], $parts());
        $set(120, 50, 20); // 50 recharged or refunded
        $this->assertSame([120.0, 100.0, 20.0], $parts());

        // The next payment must not bring spent money back, and stores the corrected parts
        $set(29, 69, 0);
        $this->assertFalse(WalletBalanceService::debitCashbackFirst($id, 30, 'puja')['ok']);
        $this->assertTrue(WalletBalanceService::debitCashbackFirst($id, 9, 'puja')['ok']);
        $row = DB::table('user_wallets')->where('userId', $id)->first();
        $this->assertEquals([20, 20, 0], [$row->amount, $row->customer_funded_balance, $row->cashback_balance]);

        $set(29, 69, 0);
        WalletBalanceService::credit($id, 5, 'cashback', 'cashback_credit', 'puja', 1, 'Cashback', 'cb-1');
        $this->assertSame([34.0, 29.0, 5.0], $parts());

        $set(34, 74, 5);
        WalletBalanceService::debitCashbackWithRecovery($id, 5, 'puja', 1, 'Reversal', 'rev-1');
        $row = DB::table('user_wallets')->where('userId', $id)->first();
        $this->assertEquals($row->amount, $row->customer_funded_balance + $row->cashback_balance);
    }

    public function test_cashback_first_spending_priority_insufficient_and_idempotency(): void
    {
        WalletBalanceService::credit($this->customer->id, 200.00, 'cashback', 'cashback_credit', 'recharge', 1, 'Recharge CB', 'rcb:1');

        $b = WalletBalanceService::getBalances($this->customer->id);
        $this->assertEquals(1200.0, $b['wallet_balance']);
        $this->assertEquals(1000.0, $b['customer_funded_balance']);
        $this->assertEquals(200.0, $b['cashback_balance']);

        // Spend ₹500 -> ₹200 cashback + ₹300 customer-funded -> ₹700 customer, ₹0 cashback
        $d1 = WalletBalanceService::debitCashbackFirst($this->customer->id, 500.00, 'astro_shop', 10, 'Order #10', 'ord:10');
        $this->assertTrue($d1['ok']);
        $this->assertEquals(200.0, $d1['cashback_used']);
        $this->assertEquals(300.0, $d1['customer_used']);
        $this->assertEquals(700.0, $d1['wallet_balance']);
        $this->assertEquals(700.0, $d1['customer_funded_balance']);
        $this->assertEquals(0.0, $d1['cashback_balance']);

        // Duplicate debit idempotency
        $d1Dup = WalletBalanceService::debitCashbackFirst($this->customer->id, 500.00, 'astro_shop', 10, 'Order #10', 'ord:10');
        $this->assertTrue($d1Dup['duplicate']);
        $this->assertEquals(700.0, WalletBalanceService::getBalances($this->customer->id)['wallet_balance']);

        // Insufficient balance (> 700) rejected cleanly
        $fail = WalletBalanceService::debitCashbackFirst($this->customer->id, 800.00, 'puja', 11, 'Puja #11', 'puja:11');
        $this->assertFalse($fail['ok']);
        $this->assertTrue($fail['insufficient']);
        $this->assertEquals(700.0, WalletBalanceService::getBalances($this->customer->id)['wallet_balance']);
    }

    public function test_cashback_service_enable_disable_idempotency_and_refund_reversals_including_spent_cashback(): void
    {
        // 1. Disabled by default -> no cashback credited
        $disabled = CashbackService::creditForService($this->customer->id, 'astro_shop', 101, 500.00);
        $this->assertFalse($disabled['credited']);
        $this->assertSame('cashback_disabled', $disabled['reason']);

        // 2. Admin enables Astro Shop at 20% and records audit
        $this->actingAs($this->admin, 'web');
        $adminCtrl = app(CashbackSettingController::class);
        $updRes = $adminCtrl->update(Request::create('/admin/update-cashback-settings', 'POST', [
            'service_key' => 'astro_shop',
            'is_enabled' => true,
            'percentage' => 20,
        ]));
        $this->assertSame(200, $updRes->getStatusCode());
        $this->assertSame(1, CashbackSettingAudit::where('service_key', 'astro_shop')->count());

        // 3. Credit 20% of ₹500 = ₹100
        $c1 = CashbackService::creditForService($this->customer->id, 'astro_shop', 101, 500.00);
        $this->assertTrue($c1['credited']);
        $this->assertEquals(100.0, $c1['cashback_amount']);
        $this->assertEquals(100.0, WalletBalanceService::getBalances($this->customer->id)['cashback_balance']);

        // Duplicate completion event -> idempotent
        $c1Dup = CashbackService::creditForService($this->customer->id, 'astro_shop', 101, 500.00);
        $this->assertFalse($c1Dup['credited']);
        $this->assertTrue($c1Dup['duplicate']);

        // 4. Partial refund (₹200 of ₹500 -> remaining ₹300 -> 20% = ₹60 -> reverse ₹40)
        $partRev = CashbackService::reverseForRefund('astro_shop', 101, 200.00, false, 'rev_part_101');
        $this->assertTrue($partRev['reversed']);
        $this->assertEquals(40.0, $partRev['reversed_amount']);
        $this->assertEquals(60.0, WalletBalanceService::getBalances($this->customer->id)['cashback_balance']);
        $this->assertSame('partially_reversed', CashbackTransaction::where('reference_id', 101)->value('status'));

        // 5. Spend remaining ₹60 cashback, then trigger FULL refund of remaining ₹60
        WalletBalanceService::debitCashbackFirst($this->customer->id, 60.00, 'puja', 202, 'Puja #202', 'puja_d:202');
        $this->assertEquals(0.0, WalletBalanceService::getBalances($this->customer->id)['cashback_balance']);
        $this->assertEquals(1000.0, WalletBalanceService::getBalances($this->customer->id)['customer_funded_balance']);

        $fullRev = CashbackService::reverseForRefund('astro_shop', 101, 300.00, true, 'rev_full_101');
        $this->assertTrue($fullRev['reversed']);
        $this->assertEquals(60.0, $fullRev['reversed_amount']);
        $this->assertEquals(0.0, $fullRev['wallet_deducted']);
        $this->assertEquals(60.0, $fullRev['pending_recovery_added']);
        // Customer-funded balance untouched!
        $bAfter = WalletBalanceService::getBalances($this->customer->id);
        $this->assertEquals(1000.0, $bAfter['customer_funded_balance']);
        $this->assertEquals(0.0, $bAfter['cashback_balance']);
        $this->assertEquals(60.0, $bAfter['pending_cashback_recovery']);

        // Duplicate refund callback does not reverse again
        $dupRev = CashbackService::reverseForRefund('astro_shop', 101, 300.00, true, 'rev_full_101');
        $this->assertFalse($dupRev['reversed']);
    }

    public function test_all_four_services_credit_only_when_enabled_and_zero_pct_does_not_credit(): void
    {
        foreach (['puja', 'reiki', 'consultation'] as $idx => $svc) {
            CashbackSetting::where('service_key', $svc)->update(['is_enabled' => true, 'percentage' => 10]);
            $res = CashbackService::creditForService($this->customer->id, $svc, 500 + $idx, 300.00);
            $this->assertTrue($res['credited']);
            $this->assertEquals(30.0, $res['cashback_amount']);
        }

        // 0% setting -> no credit
        CashbackSetting::where('service_key', 'astro_shop')->update(['is_enabled' => true, 'percentage' => 0]);
        $zero = CashbackService::creditForService($this->customer->id, 'astro_shop', 999, 500.00);
        $this->assertFalse($zero['credited']);

        // Customer getProfile exposes wallet_balance, customer_funded_balance, cashback_balance
        $this->actingAs($this->customer, 'api');
        $profile = app(UserController::class)->getProfile(Request::create('/api/getProfile', 'POST'))->getData(true);
        $this->assertEquals(1090.0, (float) $profile['data']['totalWalletAmount']);
        $this->assertEquals(1090.0, (float) $profile['data']['wallet_balance']);
        $this->assertEquals(1000.0, (float) $profile['data']['customer_funded_balance']);
        $this->assertEquals(90.0, (float) $profile['data']['cashback_balance']);
    }
}

