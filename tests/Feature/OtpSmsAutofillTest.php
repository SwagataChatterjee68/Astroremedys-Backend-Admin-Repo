<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\UserController;
use App\Services\OtpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OtpSmsAutofillTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array',
            'otp.return_in_response' => true, 'otp.customer_verify_mode' => 'shadow', 'otp.astro_login_require_otp' => false,
            'otp.sms_autofill' => ['customer' => ['template' => null, 'hash' => null], 'astrologer' => ['template' => null, 'hash' => null]],
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Cache::flush();
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        DB::table('systemflag')->insert([['name' => 'msg91AuthKey', 'value' => 'key'], ['name' => 'msg91SendOtpTemplateId', 'value' => '100']]);
        Http::fake(['*' => Http::response(['return' => true])]);
    }

    private function sent(?string $purpose): array
    {
        OtpService::sendSms('9876543210', '123456', $purpose);
        $request = Http::recorded()->last()[0];

        return [$request['message'], $request['variables_values']];
    }

    public function test_sms_is_unchanged_until_an_app_template_is_configured(): void
    {
        config(['otp.sms_autofill.customer.hash' => 'CUSTOMERhsh']); // a hash alone must not break the old template
        foreach (['customer_login', 'astrologer_login', 'web_login', null] as $purpose) {
            $this->assertEquals(['100', '123456|'], $this->sent($purpose));
        }
    }

    public function test_each_app_gets_its_own_template_and_hash(): void
    {
        config(['otp.sms_autofill' => [
            'customer' => ['template' => '200', 'hash' => 'Cust+/hash1'],
            'astrologer' => ['template' => '300', 'hash' => null], // hash is fixed text in this template
        ]]);
        $this->assertEquals(['200', '123456|Cust+/hash1|'], $this->sent('customer_login'));
        $this->assertEquals(['300', '123456|'], $this->sent('astrologer_login'));
        $this->assertEquals(['300', '123456|'], $this->sent('astrologer_register'));
        $this->assertEquals(['100', '123456|'], $this->sent('web_login'));
        $this->assertEquals(['100', '123456|'], $this->sent('public_account_deletion'));
    }

    public function test_otp_is_not_returned_once_the_server_verifies_it(): void
    {
        $send = fn (string $mobile) => app(UserController::class)->sendCustomerOtp(new Request(['contactNo' => $mobile]))->getData(true);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $send('9876543210')['otp']);

        config(['otp.customer_verify_mode' => 'enforce']);
        $reply = $send('9876543211');
        $this->assertSame(200, $reply['status']);
        $this->assertArrayNotHasKey('otp', $reply);

        // Old way in (any number, any made-up matching pair) no longer works.
        $login = app(UserController::class)->verifyCustomerOtpAndLogin(new Request(['contactNo' => '9876543211', 'otp' => '000000', 'sentOtp' => '000000']));
        $this->assertSame(400, $login->getStatusCode());

        $this->assertTrue(OtpService::mayReturnOtp('9876543210', ['astrologer_login']));
        config(['otp.astro_login_require_otp' => true]);
        $this->assertFalse(OtpService::mayReturnOtp('9876543210', ['astrologer_login']));
        $this->assertFalse(OtpService::mayReturnOtp('9876543210', ['web_login', 'customer_login']));
        $this->assertTrue(OtpService::mayReturnOtp('9876543210', ['web_login']));
    }
}
