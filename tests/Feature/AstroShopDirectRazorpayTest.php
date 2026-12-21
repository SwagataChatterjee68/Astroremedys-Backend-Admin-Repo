<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyApiAuth;
use App\Models\CashbackSetting;
use App\Models\CashbackTransaction;
use App\Models\UserModel\User;
use App\Services\CashbackService;
use App\Services\WalletBalanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AstroShopDirectRazorpayTest extends TestCase
{
    private User $customer;
    private User $otherCustomer;
    private int $product599Id;
    private int $addressId;
    private int $otherAddressId;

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
            $t->string('email')->nullable();
            $t->string('profile')->nullable();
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
            $t->decimal('amount', 12, 2)->default(0);
            $t->boolean('isCredit')->default(true);
            $t->string('transactionType')->nullable();
            $t->unsignedBigInteger('orderId')->nullable();
            $t->unsignedBigInteger('callId')->nullable();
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
            ['name' => 'Gst', 'value' => '18'],
            ['name' => 'PaymentMode', 'value' => 'Sandbox'],
            ['name' => 'razorpayTestingkeyId', 'value' => 'rzp_test_dummy_key'],
            ['name' => 'razorpayTestingSecretkey', 'value' => 'dummy_secret_key'],
        ]);

        Schema::create('astromall_products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedBigInteger('productCategoryId')->nullable();
            $t->decimal('amount', 12, 2);
            $t->decimal('delivery_charge', 12, 2)->default(0);
            $t->tinyInteger('isActive')->default(1);
            $t->tinyInteger('isDelete')->default(0);
            $t->timestamps();
        });

        Schema::create('order_addresses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('phoneNumber')->nullable();
            $t->timestamps();
        });

        Schema::create('order_request', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('contactNo')->nullable();
            $t->unsignedBigInteger('productCategoryId')->nullable();
            $t->unsignedBigInteger('productId')->nullable();
            $t->unsignedBigInteger('orderAddressId')->nullable();
            $t->unsignedBigInteger('pro_recommend_id')->nullable();
            $t->decimal('payableAmount', 12, 2)->default(0);
            $t->decimal('delivery_charge', 12, 2)->default(0);
            $t->decimal('walletBalanceDeducted', 12, 2)->default(0);
            $t->string('orderType')->default('astromall');
            $t->decimal('gstPercent', 8, 2)->default(0);
            $t->decimal('totalPayable', 12, 2)->default(0);
            $t->string('couponCode')->nullable();
            $t->string('paymentMethod')->nullable();
            $t->string('orderStatus')->default('Pending');
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->timestamps();
        });

        Schema::create('payment', function (Blueprint $t) {
            $t->id();
            $t->string('paymentMode')->nullable();
            $t->string('payment_for')->nullable();
            $t->string('paymentReference')->nullable();
            $t->string('inr_usd_conversion_rate')->default('80');
            $t->decimal('amount', 12, 2)->default(0);
            $t->unsignedBigInteger('userId');
            $t->string('paymentStatus')->default('pending');
            $t->string('signature')->nullable();
            $t->unsignedBigInteger('orderId')->nullable();
            $t->decimal('cashback_amount', 12, 2)->default(0);
            $t->text('payment_order_info')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });

        $migration = require base_path('database/migrations/2026_12_05_214000_create_cashback_wallet_tables.php');
        $migration->up();

        $this->customer = User::create([
            'name' => 'Shop Customer',
            'contactNo' => '9800000601',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
            'isDelete' => 0,
        ]);

        $this->otherCustomer = User::create([
            'name' => 'Other Customer',
            'contactNo' => '9800000602',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
            'isDelete' => 0,
        ]);

        DB::table('user_wallets')->insert([
            'userId' => $this->customer->id,
            'amount' => 100.00,
            'customer_funded_balance' => 80.00,
            'cashback_balance' => 20.00,
        ]);

        $this->product599Id = DB::table('astromall_products')->insertGetId([
            'name' => 'Money Magnet Zibu Bracelet',
            'productCategoryId' => 5,
            'amount' => 599.00,
            'delivery_charge' => 0.00,
            'isActive' => 1,
            'isDelete' => 0,
        ]);

        $this->addressId = DB::table('order_addresses')->insertGetId([
            'userId' => $this->customer->id,
            'name' => 'Shop Customer',
            'phoneNumber' => '9800000601',
        ]);

        $this->otherAddressId = DB::table('order_addresses')->insertGetId([
            'userId' => $this->otherCustomer->id,
            'name' => 'Other Customer',
            'phoneNumber' => '9800000602',
        ]);
    }

    private function actAsCustomer(User $user): void
    {
        Auth::guard('api')->setUser($user);
        $this->withoutMiddleware([VerifyApiAuth::class]);
    }

    private function bindMockRazorpay(
        string $orderId = 'order_test_599',
        bool $validSignature = true,
        string $paymentStatus = 'captured',
        int $fetchedAmountPaise = 59900,
        string $fetchedCurrency = 'INR',
        ?string $fetchedOrderId = null
    ): void {
        $fetchedOrderId = $fetchedOrderId ?? $orderId;
        $mock = new class($orderId, $validSignature, $paymentStatus, $fetchedAmountPaise, $fetchedCurrency, $fetchedOrderId) {
            public object $order;
            public object $utility;
            public object $payment;

            public function __construct($orderId, $validSignature, $paymentStatus, $fetchedAmountPaise, $fetchedCurrency, $fetchedOrderId)
            {
                $this->order = new class($orderId) {
                    public array $lastCreatedPayload = [];
                    private string $orderId;
                    public function __construct($orderId) { $this->orderId = $orderId; }
                    public function create(array $payload) {
                        $this->lastCreatedPayload = $payload;
                        return ['id' => $this->orderId, 'amount' => $payload['amount'], 'currency' => $payload['currency']];
                    }
                };
                $this->utility = new class($validSignature) {
                    private bool $valid;
                    public function __construct($valid) { $this->valid = $valid; }
                    public function verifyPaymentSignature(array $attrs) {
                        if (!$this->valid) {
                            throw new \Exception('Invalid Razorpay signature');
                        }
                    }
                };
                $this->payment = new class($paymentStatus, $fetchedAmountPaise, $fetchedCurrency, $fetchedOrderId) {
                    private string $status;
                    private int $amount;
                    private string $currency;
                    private string $orderId;
                    public function __construct($status, $amount, $currency, $orderId) {
                        $this->status = $status;
                        $this->amount = $amount;
                        $this->currency = $currency;
                        $this->orderId = $orderId;
                    }
                    public function fetch(string $paymentId) {
                        return [
                            'id' => $paymentId,
                            'status' => $this->status,
                            'amount' => $this->amount,
                            'currency' => $this->currency,
                            'order_id' => $this->orderId,
                        ];
                    }
                };
            }
        };

        app()->instance('astro_shop.razorpay_api', $mock);
    }

    public function test_599_tax_inclusive_product_creates_exact_599_razorpay_order_without_gst_or_wallet_changes(): void
    {
        $this->bindMockRazorpay('order_test_599');
        $this->actAsCustomer($this->customer);

        $res = $this->postJson('/api/astro-shop/razorpay/create-order', [
            'product_id' => $this->product599Id,
            'order_address_id' => $this->addressId,
            'quantity' => 1,
            'idempotency_key' => 'idem_599_1',
        ]);

        $res->assertStatus(200)
            ->assertJson([
                'status' => true,
                'data' => [
                    'razorpay_order_id' => 'order_test_599',
                    'amount' => 599.0,
                    'amount_paise' => 59900,
                    'currency' => 'INR',
                    'gst_percent' => 0.0,
                    'gst_amount' => 0.0,
                    'payable_amount' => 599.0,
                    'is_tax_inclusive' => true,
                ],
            ]);

        $this->assertSame(0, DB::table('order_request')->count());
        $this->assertSame(0, DB::table('wallettransaction')->count());
        $balances = WalletBalanceService::getBalances($this->customer->id);
        $this->assertSame(100.0, $balances['wallet_balance']);
        $this->assertSame(80.0, $balances['customer_funded_balance']);
        $this->assertSame(20.0, $balances['cashback_balance']);

        // Idempotent retry returns the same Razorpay order without creating a second payment row
        $retry = $this->postJson('/api/astro-shop/razorpay/create-order', [
            'product_id' => $this->product599Id,
            'order_address_id' => $this->addressId,
            'quantity' => 1,
            'idempotency_key' => 'idem_599_1',
        ]);
        $retry->assertStatus(200)->assertJsonPath('data.razorpay_order_id', 'order_test_599');
        $this->assertSame(1, DB::table('payment')->count());
    }

    public function test_checkout_breakdown_does_not_add_extra_gst_to_tax_inclusive_astro_shop_product(): void
    {
        $this->actAsCustomer($this->customer);

        $res = $this->postJson('/api/checkout/breakdown', [
            'service_type' => 'astro_shop',
            'product_id' => $this->product599Id,
            'quantity' => 1,
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('data.service_amount', 599)
            ->assertJsonPath('data.gst_amount', 0)
            ->assertJsonPath('data.payable_amount', 599);
    }

    public function test_invalid_product_and_cross_user_address_are_rejected(): void
    {
        $this->bindMockRazorpay('order_test_invalid');
        $this->actAsCustomer($this->customer);

        $this->postJson('/api/astro-shop/razorpay/create-order', [
            'product_id' => 999999,
            'order_address_id' => $this->addressId,
        ])->assertStatus(404);

        $this->postJson('/api/astro-shop/razorpay/create-order', [
            'product_id' => $this->product599Id,
            'order_address_id' => $this->otherAddressId,
        ])->assertStatus(404);
    }

    public function test_invalid_signature_uncaptured_and_amount_mismatch_are_rejected_without_creating_order(): void
    {
        $this->actAsCustomer($this->customer);

        // 1. Invalid signature
        $this->bindMockRazorpay('order_sig_fail', false);
        $this->postJson('/api/astro-shop/razorpay/create-order', [
            'product_id' => $this->product599Id,
            'order_address_id' => $this->addressId,
        ])->assertStatus(200);

        $this->postJson('/api/astro-shop/razorpay/verify-payment', [
            'razorpay_order_id' => 'order_sig_fail',
            'razorpay_payment_id' => 'pay_sig_fail',
            'razorpay_signature' => 'bad_sig',
        ])->assertStatus(400);
        $this->assertSame(0, DB::table('order_request')->count());

        // 2. Uncaptured payment
        $this->bindMockRazorpay('order_uncaptured', true, 'authorized', 59900);
        $this->postJson('/api/astro-shop/razorpay/create-order', [
            'product_id' => $this->product599Id,
            'order_address_id' => $this->addressId,
        ])->assertStatus(200);

        $this->postJson('/api/astro-shop/razorpay/verify-payment', [
            'razorpay_order_id' => 'order_uncaptured',
            'razorpay_payment_id' => 'pay_uncaptured',
            'razorpay_signature' => 'valid_sig',
        ])->assertStatus(400);
        $this->assertSame(0, DB::table('order_request')->count());

        // 3. Amount mismatch
        $this->bindMockRazorpay('order_amt_mismatch', true, 'captured', 50000);
        $this->postJson('/api/astro-shop/razorpay/create-order', [
            'product_id' => $this->product599Id,
            'order_address_id' => $this->addressId,
        ])->assertStatus(200);

        $this->postJson('/api/astro-shop/razorpay/verify-payment', [
            'razorpay_order_id' => 'order_amt_mismatch',
            'razorpay_payment_id' => 'pay_amt_mismatch',
            'razorpay_signature' => 'valid_sig',
        ])->assertStatus(400);
        $this->assertSame(0, DB::table('order_request')->count());
    }

    public function test_verified_payment_confirms_single_order_isolates_wallet_and_handles_cashback_on_delivery_only(): void
    {
        $this->bindMockRazorpay('order_ok_599', true, 'captured', 59900);
        $this->actAsCustomer($this->customer);

        $this->postJson('/api/astro-shop/razorpay/create-order', [
            'product_id' => $this->product599Id,
            'order_address_id' => $this->addressId,
        ])->assertStatus(200);

        $verify = $this->postJson('/api/astro-shop/razorpay/verify-payment', [
            'razorpay_order_id' => 'order_ok_599',
            'razorpay_payment_id' => 'pay_ok_599',
            'razorpay_signature' => 'valid_sig_599',
        ]);

        $verify->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('duplicate', false)
            ->assertJsonPath('order.orderType', 'astromall')
            ->assertJsonPath('order.paymentMethod', 'razorpay')
            ->assertJsonPath('order.orderStatus', 'Pending')
            ->assertJsonPath('order.totalPayable', 599);

        $orderId = (int) $verify->json('order.id');
        $this->assertSame(1, DB::table('order_request')->count());
        $this->assertSame(0, DB::table('wallettransaction')->count());
        $this->assertSame(0, CashbackTransaction::count());

        // Duplicate callback creates no duplicate order
        $dup = $this->postJson('/api/astro-shop/razorpay/verify-payment', [
            'razorpay_order_id' => 'order_ok_599',
            'razorpay_payment_id' => 'pay_ok_599',
            'razorpay_signature' => 'valid_sig_599',
        ]);
        $dup->assertStatus(200)->assertJsonPath('duplicate', true)->assertJsonPath('order.id', $orderId);
        $this->assertSame(1, DB::table('order_request')->count());

        // Wallet remains completely untouched
        $balances = WalletBalanceService::getBalances($this->customer->id);
        $this->assertSame(100.0, $balances['wallet_balance']);
        $this->assertSame(80.0, $balances['customer_funded_balance']);
        $this->assertSame(20.0, $balances['cashback_balance']);

        // When order is Delivered, eligible cashback is credited once to cashback wallet
        CashbackSetting::where('service_key', 'astro_shop')->update(['is_enabled' => true, 'percentage' => 10]);
        $cb1 = CashbackService::creditForService($this->customer->id, 'astro_shop', $orderId, 599.00, 'Delivered Astro Shop #' . $orderId);
        $cb2 = CashbackService::creditForService($this->customer->id, 'astro_shop', $orderId, 599.00, 'Delivered Astro Shop #' . $orderId);

        $this->assertTrue((bool) ($cb1['credited'] ?? false));
        $this->assertTrue((bool) ($cb2['duplicate'] ?? false));
        $this->assertSame(1, CashbackTransaction::where('user_id', $this->customer->id)->where('reference_id', $orderId)->count());

        $afterDelivery = WalletBalanceService::getBalances($this->customer->id);
        $this->assertSame(79.9, $afterDelivery['cashback_balance']);
        $this->assertSame(80.0, $afterDelivery['customer_funded_balance']);
    }
}

