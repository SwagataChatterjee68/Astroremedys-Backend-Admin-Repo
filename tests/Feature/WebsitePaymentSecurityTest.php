<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserModel\Payment;
use App\Service\RazorpayService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Session\Session;
use Tests\TestCase;

/** The website gives money or orders only for payments that Razorpay itself confirms. */
class WebsitePaymentSecurityTest extends TestCase
{
    /** What Razorpay knows: payment id => data. An exception stands for "no answer". */
    public static array $razorpay = [];

    public static array $captured = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        HomeAndShopPagesTest::schema();
        HomeAndShopPagesTest::seedBasics();
        foreach ([
            'flaggroup' => 'flagGroupName,parentFlagGroupId',
            'courses' => 'name,course_price',
            'course_orders' => 'astrologerId,course_id,course_price,course_total_price,payment_type,course_order_status,course_completion_status,inr_usd_conversion_rate',
            'order_request' => 'userId,astrologerId,orderType,course_id,payableAmount,totalPayable,orderStatus,inr_usd_conversion_rate',
            'commissions' => 'commissionTypeId,astrologerId,commission',
            'admin_get_commissions' => 'commissionTypeId,amount,commissionId,orderId,createdBy,modifiedBy,inr_usd_conversion_rate',
            'puja_orders' => 'payment_id', 'consultation_bookings' => 'payment_id',
            'wallettransaction' => 'userId,amount,isCredit,orderId,astrologerId,transactionType,inr_usd_conversion_rate',
            'payment' => 'paymentMode,payment_for,paymentReference,inr_usd_conversion_rate,amount,userId,paymentStatus,orderId,cashback_amount,payment_order_info,createdBy,modifiedBy,durationchat,chatId,durationcall,callId',
        ] as $table => $columns) {
            Schema::dropIfExists($table);
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    in_array($c, ['userId', 'parentFlagGroupId']) ? $t->integer($c)->nullable() : $t->text($c)->nullable();
                }
                $t->integer('isActive')->default(1);
                $t->timestamps();
            });
        }
        Schema::table('systemflag', fn (Blueprint $t) => $t->integer('flagGroupId')->nullable());
        if (!Schema::hasColumn('user_wallets', 'modifiedBy')) {
            Schema::table('user_wallets', fn (Blueprint $t) => $t->integer('modifiedBy')->nullable());
        }
        DB::table('flaggroup')->insert([['id' => 37, 'flagGroupName' => 'razorpay', 'parentFlagGroupId' => 2, 'isActive' => 1], ['id' => 32, 'flagGroupName' => 'paypal', 'parentFlagGroupId' => 2, 'isActive' => 0]]);
        DB::table('systemflag')->insert([
            ['name' => 'UsdtoInr', 'value' => '85', 'flagGroupId' => null], ['name' => 'testMode37', 'value' => '1', 'flagGroupId' => 37],
            ['name' => 'razorpayTestingkeyId', 'value' => 'rzp_test_x', 'flagGroupId' => 37], ['name' => 'razorpayTestingSecretkey', 'value' => 'secret', 'flagGroupId' => 37],
            ['name' => 'testMode32', 'value' => '1', 'flagGroupId' => 32],
        ]);
        DB::table('systemflag')->where('name', 'Gst')->update(['value' => '0']);
        DB::table('users')->insert([['id' => 1, 'name' => 'Asha', 'countryCode' => '+91', 'contactNo' => '9111111111'], ['id' => 2, 'name' => 'Ravi', 'countryCode' => '+91', 'contactNo' => '9222222222']]);
        DB::table('user_wallets')->insert(['userId' => 1, 'amount' => 0]);
        DB::table('courses')->insert(['id' => 3, 'name' => 'Vedic', 'course_price' => '999']);
        self::$razorpay = self::$captured = [];
        $this->app->bind(RazorpayService::class, fn () => new class {
            public function api(): object
            {
                return WebsitePaymentSecurityTest::client();
            }
        });
        Cache::flush();
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        unset($_SESSION['_sf2_attributes']);
        parent::tearDown();
    }

    public static function client(): object
    {
        return new class {
            public object $payment;

            public function __construct()
            {
                $this->payment = new class {
                    public function fetch($id)
                    {
                        $p = WebsitePaymentSecurityTest::$razorpay[$id] ?? new \Razorpay\Api\Errors\BadRequestError('The id provided does not exist', 'BAD_REQUEST_ERROR', 400);
                        if ($p instanceof \Throwable) {
                            throw $p;
                        }

                        return new class($p) {
                            public function __construct(private array $p)
                            {
                            }

                            public function __get($k)
                            {
                                return $this->p[$k] ?? null;
                            }

                            public function __isset($k)
                            {
                                return isset($this->p[$k]);
                            }

                            public function capture(array $data)
                            {
                                WebsitePaymentSecurityTest::$captured[] = $data['amount'];
                                $this->p['status'] = 'captured';

                                return $this;
                            }
                        };
                    }
                };
            }
        };
    }

    private function due(float $amount = 100, array $more = []): Payment
    {
        return Payment::create($more + ['amount' => $amount, 'cashback_amount' => 0, 'userId' => 1, 'paymentStatus' => 'pending', 'payment_for' => 'wallet']);
    }

    private function paid(string $id, float $rupees, string $status = 'captured', array $more = []): void
    {
        self::$razorpay[$id] = $more + ['id' => $id, 'status' => $status, 'amount' => (int) round($rupees * 100), 'currency' => 'INR', 'created_at' => time()];
    }

    /** Posts what the payment page posts; the browser always claims a big captured payment. */
    private function payResponse(Payment $payment, string $id)
    {
        return $this->post('/payment-response?orderId=ORDS1&payid=' . $payment->id, [
            'paymentOption' => 'razorpay', 'response' => json_encode(['id' => $id, 'status' => 'captured', 'amount' => 99999900]),
        ]);
    }

    private function assertEndsAt(string $page, $response): void
    {
        $this->assertStringEndsWith('/' . $page, $response->headers->get('Location'));
    }

    private function wallet(): float
    {
        return (float) DB::table('user_wallets')->where('userId', 1)->value('amount');
    }

    public function test_a_real_payment_fills_the_wallet_once_and_logs_nobody_in(): void
    {
        $due = $this->due();
        $this->paid('pay_real', 100);
        $this->assertEndsAt('payment-success', $this->payResponse($due, 'pay_real'));
        $this->assertSame([100.0, 'success', 'pay_real'], [$this->wallet(), $due->fresh()->paymentStatus, $due->fresh()->paymentReference]);
        $this->assertNull((new Session)->get('token'));
        $this->get('/payment-success')->assertOk()->assertSee('Payment succeed');

        // Sent again, or used for another recharge
        $this->assertEndsAt('payment-success', $this->payResponse($due, 'pay_real'));
        $second = $this->due();
        $this->assertEndsAt('payment-failed', $this->payResponse($second, 'pay_real'));
        $this->assertSame([100.0, 'pending'], [$this->wallet(), $second->fresh()->paymentStatus]);
    }

    public function test_forged_razorpay_answers_give_nothing(): void
    {
        $due = $this->due(5000);
        $this->paid('pay_small', 1);
        $this->paid('pay_failed', 5000, 'failed');
        $this->paid('pay_open', 5000, 'authorized');
        $this->paid('pay_old', 5000, 'captured', ['created_at' => time() - 90000]);
        $this->paid('pay_usd', 5000, 'captured', ['currency' => 'USD']);
        DB::table('puja_orders')->insert(['payment_id' => 'pay_puja']);
        $this->paid('pay_puja', 5000);
        foreach (['pay_invented', '', 'x', 'pay_small', 'pay_failed', 'pay_open', 'pay_old', 'pay_usd', 'pay_puja'] as $id) {
            $this->assertEndsAt('payment-failed', $this->payResponse($due, $id));
        }
        self::$razorpay['pay_down'] = new \Exception('timeout');
        $this->assertEndsAt('payment-pending', $this->payResponse($due, 'pay_down'));

        // The customer can still pay it for real
        $this->assertSame([0.0, 'pending'], [$this->wallet(), $due->fresh()->paymentStatus]);
        $this->assertNull((new Session)->get('token'));
        $this->get('/payment-failed')->assertOk();
    }

    public function test_other_gateways_are_closed(): void
    {
        $due = $this->due(5000);
        foreach ([
            ['paymentOption' => 'paypal', 'payment_status' => 'Completed', 'invoice' => 'x', 'payment_gross' => 5000, 'txn_id' => 't', 'custom' => json_encode(['pay_id' => $due->id])],
            ['paymentOption' => 'mollie', 'order_id' => 'x', 'amount' => 5000, 'pay_id' => $due->id],
            ['paymentOption' => 'mercadopago', 'collection_status' => 'approved', 'order_id' => 'x', 'amount' => 5000, 'collection_id' => 1, 'pay_id' => $due->id],
            ['paymentOption' => 'authorize-net', 'order_id' => 'x', 'payid' => $due->id, 'response' => json_encode(['status' => 'success', 'amount' => 5000, 'transaction_id' => 1])],
            ['paymentOption' => 'authorize-net', 'order_id' => 'x', 'payid' => $due->id, 'response' => json_encode(['status' => 'no', 'amount' => 1, 'transaction_id' => 1])],
            ['payment_source' => 'payu', 'txnid' => 'x', 'udf5' => 'a`' . $due->id, 'status' => 'success'],
            ['paymentOption' => 'phonepe', 'pay_id' => $due->id, 'logtoken' => 'x'],
            [],
        ] as $forged) {
            $this->assertEndsAt('payment-failed', $this->post('/payment-response', $forged));
        }
        $this->assertSame([0.0, 'pending', null], [$this->wallet(), $due->fresh()->paymentStatus, (new Session)->get('token')]);
    }

    public function test_a_course_needs_its_full_price(): void
    {
        DB::table('user_wallets')->update(['amount' => 5000]);
        foreach ([1 => 0, 999 => 1] as $amount => $orders) {
            $this->paid('pay_c' . $amount, $amount);
            $this->payResponse($this->due($amount, ['payment_for' => 'course', 'payment_order_info' => ['course_id' => 3]]), 'pay_c' . $amount);
            $this->assertSame($orders, DB::table('order_request')->count());
        }
        $this->assertSame(5001.0, $this->wallet());
    }

    public function test_the_server_captures_only_what_covers_the_amount_due(): void
    {
        $service = (new \ReflectionClass(RazorpayService::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(RazorpayService::class, 'razorpayAPI'))->setValue($service, self::client());
        $due = $this->due(100);
        $this->paid('pay_a', 1, 'authorized');
        $this->paid('pay_b', 100, 'authorized');
        $this->paid('pay_c', 100);
        $this->assertSame('failed', $service->processRazorpayRequest(['razorpayPaymentId' => 'pay_a', 'razorpayAmount' => base64_encode('100'), 'pay_id' => $due->id])['message']);
        $this->assertSame([], self::$captured);
        $service->processRazorpayRequest(['razorpayPaymentId' => 'pay_b', 'pay_id' => $due->id]);
        $this->assertArrayNotHasKey('message', $service->processRazorpayRequest(['razorpayPaymentId' => 'pay_c', 'pay_id' => $due->id]));
        $this->assertSame([10000], self::$captured);
    }

    public function test_one_payment_buys_one_pdf_in_the_app(): void
    {
        foreach (['report_products' => 'title,description,price,pdf_file_path,image', 'report_purchases' => 'user_id,report_product_id,amount_paid,payment_status'] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    str_ends_with($c, '_id') ? $t->integer($c)->nullable() : $t->text($c)->nullable();
                }
                $t->integer('is_active')->default(1);
                $t->timestamps();
            });
        }
        DB::table('report_products')->insert([['id' => 5, 'title' => 'A', 'price' => '50'], ['id' => 6, 'title' => 'B', 'price' => '50']]);
        $this->app->bind(\Razorpay\Api\Api::class, fn () => self::client());
        $this->paid('pay_app', 50);
        $this->paid('pay_low', 1);
        $headers = ['Authorization' => 'Bearer ' . \Tymon\JWTAuth\Facades\JWTAuth::fromUser(User::find(1))];
        $buy = fn ($id, $pay) => $this->postJson('/api/purchaseReport', ['report_product_id' => $id, 'paymentMethod' => 'razorpay', 'razorpay_payment_id' => $pay], $headers);
        $buy(5, 'pay_low')->assertStatus(400);
        $buy(5, 'pay_app')->assertOk();
        $buy(6, 'pay_app')->assertStatus(400);
        $this->assertEndsAt('payment-failed', $this->payResponse($this->due(50), 'pay_app'));
        $this->assertSame([1, 0.0], [DB::table('report_purchases')->count(), $this->wallet()]);
    }

    public function test_the_app_cannot_name_its_own_cashback_or_payment_type(): void
    {
        $headers = ['Authorization' => 'Bearer ' . \Tymon\JWTAuth\Facades\JWTAuth::fromUser(User::find(1))];
        $this->postJson('/api/addpayment', ['amount' => 1, 'cashback_amount' => 100000, 'payment_for' => 'topupchat', 'chatId' => 5], $headers)->assertOk();
        $this->assertEquals([0, 'topupchat'], [Payment::latest('id')->first()->cashback_amount, Payment::latest('id')->first()->payment_for]);
        $this->postJson('/api/addpayment', ['amount' => 1, 'payment_for' => 'puja', 'payment_order_info' => ['pujaId' => 1]], $headers)->assertStatus(400);
        $this->assertSame(1, Payment::count());
    }
}
