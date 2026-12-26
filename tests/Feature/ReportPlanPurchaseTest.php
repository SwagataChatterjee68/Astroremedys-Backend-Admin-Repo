<?php

namespace Tests\Feature;

use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;
use WpOrg\Requests\Capability;
use WpOrg\Requests\Requests;
use WpOrg\Requests\Transport;

/** Kundli / Match Making reports bought in the customer app (POST /api/userReport/add). */
class ReportPlanPurchaseTest extends TestCase
{
    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        // Creates tables: only ever run against the in-memory database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        config(['cache.default' => 'array', 'jwt.secret' => str_repeat('k', 40)]);
        Http::fake();

        $tables = [
            'users' => ['name', 'contactNo', 'countryCode', 'email', 'deleted_at'],
            'systemflag' => ['name', 'value'],
            'pages' => ['isActive'],
            'astrologers' => ['userId', 'reportRate'],
            'report_types' => ['title'],
            'report_plans' => ['title', 'report_type', 'plan', 'price', 'pdf_file', 'isActive', 'isDelete'],
            'user_reports' => ['userId', 'firstName', 'lastName', 'contactNo', 'whatsapp_no', 'email', 'gender', 'birthDate', 'birthTime', 'birthPlace', 'pincode', 'city', 'state', 'country', 'occupation', 'maritalStatus', 'answerLanguage', 'partnerName', 'partnerBirthDate', 'partnerBirthTime', 'partnerBirthPlace', 'comments', 'reportFile', 'createdBy', 'modifiedBy', 'reportType', 'astrologerId', 'countryCode', 'reportRate', 'inr_usd_conversion_rate'],
            'wallettransaction' => ['userId', 'amount', 'isCredit', 'transactionType', 'orderId', 'astrologerId', 'inr_usd_conversion_rate'],
            'wallet_ledger' => ['user_id', 'transaction_ref', 'transaction_type', 'direction', 'funding_source', 'amount', 'balance_before', 'balance_after', 'service_type', 'reference_id', 'description'],
            'order_request' => ['userId', 'astrologerId', 'orderType', 'totalPayable', 'orderStatus', 'totalMin', 'callId', 'inr_usd_conversion_rate'],
            'admin_get_commissions' => ['commissionTypeId', 'amount', 'commissionId', 'orderId', 'createdBy', 'modifiedBy', 'inr_usd_conversion_rate'],
            'payment' => ['paymentMode', 'payment_for', 'paymentReference', 'inr_usd_conversion_rate', 'amount', 'userId', 'paymentStatus', 'cashback_amount', 'payment_order_info', 'createdBy', 'modifiedBy'],
        ];
        foreach ($tables as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $column) {
                    $column === 'reportType' ? $t->integer($column)->nullable() : $t->text($column)->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            foreach (['amount', 'customer_funded_balance', 'cashback_balance', 'pending_cashback_recovery'] as $column) {
                $t->decimal($column, 12, 2)->default(0);
            }
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });

        $user = User::create(['name' => 'Asha', 'contactNo' => '9800000001']);
        DB::table('users')->update(['countryCode' => '+91']);
        DB::table('user_wallets')->insert(['userId' => 1, 'amount' => 115, 'customer_funded_balance' => 115]);
        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '80'], ['name' => 'PaymentMode', 'value' => 'live'],
            ['name' => 'razorpayLivekeyId', 'value' => 'k'], ['name' => 'razorpayLiveSecretkey', 'value' => 's'],
        ]);
        DB::table('report_plans')->insert(['id' => 6, 'title' => 'Personalized Kundli', 'report_type' => 'kundli', 'price' => 51, 'isActive' => 1, 'isDelete' => 0]);
        $this->headers = ['Authorization' => 'Bearer ' . JWTAuth::fromUser($user)];
    }

    private function buy(array $values = [])
    {
        return $this->postJson('/api/userReport/add', $values + [
            'userId' => 1, 'firstName' => 'Asha', 'contactNo' => '9800000001', 'gender' => 'Female',
            'birthDate' => '2000-01-31', 'birthTime' => '14:58', 'birthPlace' => 'Howrah', 'answerLanguage' => 'English',
            'comments' => 'Report: Personalized Kundli', 'reportType' => 6, 'reportRate' => 1, 'quantity' => 1,
        ], $this->headers);
    }

    private function balance(): float
    {
        return (float) DB::table('user_wallets')->value('amount');
    }

    protected function tearDown(): void
    {
        Requests::$transport = [];
        parent::tearDown();
    }

    public function test_wallet_purchase_charges_the_plan_price_set_by_the_admin(): void
    {
        $this->buy()->assertOk()->assertJson(['status' => 200]);

        $this->assertSame(64.0, $this->balance());
        $this->assertEquals(51, DB::table('user_reports')->value('reportRate'));
        $this->assertSame(1, DB::table('order_request')->count());
    }

    public function test_plan_price_is_rupees_for_customers_abroad_too(): void
    {
        DB::table('users')->update(['countryCode' => '+1']);
        $this->buy()->assertOk();
        $this->assertSame(64.0, $this->balance());
    }

    public function test_too_little_money_gives_the_reason_and_no_order(): void
    {
        $this->buy(['quantity' => 3])->assertStatus(400)->assertJson(['message' => 'Insufficient wallet balance.']);
        $this->assertSame(115.0, $this->balance());
        $this->assertSame(0, DB::table('user_reports')->count());
    }

    public function test_an_unavailable_plan_cannot_be_bought(): void
    {
        DB::table('report_plans')->update(['isActive' => 0]);
        $this->buy()->assertStatus(400);
        $this->assertSame(115.0, $this->balance());
    }

    public function test_plan_list_tells_which_reports_the_customer_requested(): void
    {
        DB::table('report_plans')->insert(['id' => 7, 'title' => 'Travel', 'report_type' => 'kundli', 'price' => 51, 'isActive' => 1, 'isDelete' => 0]);
        // Not this customer's request for plan 7, and an astrologer's report type 7.
        DB::table('user_reports')->insert(['userId' => 2, 'reportType' => 7]);
        DB::table('user_reports')->insert(['userId' => 1, 'reportType' => 7, 'astrologerId' => 3]);
        $plans = function (array $headers) {
            $this->app['auth']->forgetGuards();

            return collect($this->postJson('/api/getReportPlans', ['report_type' => 'kundli'], $headers)
                ->assertOk()->json('recordList'))->keyBy('id');
        };

        $this->assertNull($plans($this->headers)[6]['requestStatus']);

        $this->buy()->assertOk();
        $list = $plans($this->headers);
        $this->assertSame('pending', $list[6]['requestStatus']);
        $this->assertNull($list[7]['requestStatus']);

        DB::table('user_reports')->where('reportType', 6)->update(['reportFile' => 'public/storage/reports/a.pdf']);
        $list = $plans($this->headers);
        $this->assertSame('completed', $list[6]['requestStatus']);
        $this->assertSame('public/storage/reports/a.pdf', $list[6]['requestFile']);

        // Not signed in: the list still works and shows nobody's request.
        $this->flushHeaders();
        $this->assertNull($plans([])[6]['requestStatus']);
    }

    public function test_a_razorpay_payment_buys_exactly_one_report(): void
    {
        // Every request of the Razorpay library is answered by FakeRazorpay, never by the internet.
        Requests::$transport = [serialize([Capability::SSL => true]) => FakeRazorpay::class];
        $paid = ['paymentMethod' => 'razorpay', 'razorpay_payment_id' => 'pay_1'];

        $this->buy($paid)->assertOk();
        $this->buy($paid)->assertStatus(400);
        $this->buy(['quantity' => 2, 'razorpay_payment_id' => 'pay_2'] + $paid)->assertStatus(400); // paid for one

        $this->assertSame(1, DB::table('user_reports')->count());
        $this->assertSame('pay_1', DB::table('payment')->value('paymentReference'));
        $this->assertSame(1, DB::table('payment')->count());
        $this->assertSame(115.0, $this->balance());
    }
}

/** Razorpay's answer for a captured payment of 51 rupees. */
class FakeRazorpay implements Transport
{
    public function request($url, $headers = [], $data = [], $options = [])
    {
        return "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\n\r\n"
            . json_encode(['id' => basename($url), 'entity' => 'payment', 'status' => 'captured', 'amount' => 5100]);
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
