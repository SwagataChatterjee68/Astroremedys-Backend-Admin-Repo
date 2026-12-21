<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController as ApiAstrologerController;
use App\Http\Controllers\API\OtpController;
use App\Http\Controllers\API\User\UserController as ApiUserController;
use App\Models\UserModel\User;
use App\Services\OtpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TestAccountOtpBypassTest extends TestCase
{
    private User $testCustomer;
    private User $testAstro;
    private User $normalCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'otp.ttl' => 300,
            'otp.customer_verify_mode' => 'shadow',
            'otp.astro_login_require_otp' => true,
            'otp.test_accounts.customer' => '9999999901',
            'otp.test_accounts.astrologer' => '9999999902',
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Cache::flush();

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->default('+91');
            $t->string('email')->nullable();
            $t->string('password')->nullable();
            $t->string('referral_token')->nullable();
            $t->tinyInteger('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('roleId');
        });
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->tinyInteger('isVerified')->default(1);
            $t->tinyInteger('isDelete')->default(0);
            $t->string('allSkill')->nullable();
            $t->string('primarySkill')->nullable();
            $t->string('languageKnown')->nullable();
            $t->string('astrologerCategoryId')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('skills', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
        });
        Schema::create('languages', function (Blueprint $t) {
            $t->id();
            $t->string('languageName')->nullable();
        });
        Schema::create('astrologer_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
        });
        Schema::create('astrologer_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
        });
        Schema::create('astrologer_availabilities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId');
        });
        Schema::create('astrologer_documents', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('astrologer_pujas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->boolean('is_active')->default(true);
        });
        Schema::create('astrologer_consultation_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->boolean('is_active')->default(true);
        });
        Schema::create('astrologer_reiki_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
            $t->boolean('is_active')->default(true);
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        DB::table('systemflag')->insert([
            ['name' => 'defaultcalltime', 'value' => '180'],
            ['name' => 'FirstFreeChat', 'value' => '0'],
            ['name' => 'msg91AuthKey', 'value' => 'test-key'],
            ['name' => 'msg91SendOtpTemplateId', 'value' => '1234'],
        ]);

        $this->testCustomer = User::create([
            'name' => 'Test Customer',
            'contactNo' => '9999999901',
            'password' => Hash::make('secret'),
        ]);
        $this->testAstro = User::create([
            'name' => 'Test Astrologer',
            'contactNo' => '9999999902',
            'password' => Hash::make('secret'),
        ]);
        $this->normalCustomer = User::create([
            'name' => 'Normal Customer',
            'contactNo' => '9871111111',
            'password' => Hash::make('secret'),
        ]);

        DB::table('user_roles')->insert([
            ['userId' => $this->testCustomer->id, 'roleId' => 3],
            ['userId' => $this->testAstro->id, 'roleId' => 2],
            ['userId' => $this->normalCustomer->id, 'roleId' => 3],
        ]);
        DB::table('astrologers')->insert([
            'id' => 901,
            'userId' => $this->testAstro->id,
            'name' => 'Test Astrologer',
            'contactNo' => '9999999902',
            'isVerified' => 1,
            'isDelete' => 0,
            'allSkill' => '1',
            'primarySkill' => '1',
            'languageKnown' => '1',
            'astrologerCategoryId' => '1',
        ]);
    }

    public function test_customer_test_number_skips_real_sms_and_accepts_any_6_digit_otp(): void
    {
        Http::fake(); // Assert NO HTTP SMS call is made

        $ctrl = app(ApiUserController::class);

        $sendRes = $ctrl->sendCustomerOtp(Request::create('/api/customer/sendOtp', 'POST', [
            'contactNo' => '9999999901',
        ]));
        $this->assertSame(200, $sendRes->getStatusCode());
        $this->assertSame('123456', $sendRes->getData(true)['otp'] ?? null);
        Http::assertNothingSent();

        // Any 6-digit OTP logs in the test customer
        $verifyRes = $ctrl->verifyCustomerOtpAndLogin(Request::create('/api/customer/verifyOtpAndLogin', 'POST', [
            'contactNo' => '9999999901',
            'otp' => '654321',
        ]));
        $this->assertSame(200, $verifyRes->getStatusCode(), $verifyRes->getContent());
        $this->assertNotEmpty($verifyRes->getData(true)['token']);

        // Cross-role isolation: customer test number does NOT bypass astrologer_login
        $this->assertNotSame('ok', OtpService::verify('9999999901', '654321', 'astrologer_login'));
    }

    public function test_astrologer_test_number_skips_real_sms_and_accepts_any_6_digit_otp(): void
    {
        Http::fake(); // Assert NO HTTP SMS call is made

        $astroCtrl = app(ApiAstrologerController::class);
        $otpCtrl = app(OtpController::class);

        $sendRes = $astroCtrl->checkContactNoExistForUser(Request::create('/api/checkContactNoExistForUser', 'POST', [
            'contactNo' => '9999999902',
            'fromApp' => 'astrologer',
            'type' => 'login',
        ]));
        $this->assertSame(200, $sendRes->getStatusCode());
        $this->assertSame('123456', $sendRes->getData(true)['otp'] ?? null);
        Http::assertNothingSent();

        // Any 6-digit OTP verifies via /api/otp/verify and logs in via loginAppAstrologer
        $verifyRes = $otpCtrl->verify(Request::create('/api/otp/verify', 'POST', [
            'contactNo' => '9999999902',
            'otp' => '112233',
            'purpose' => 'astrologer_login',
        ]));
        $this->assertSame(200, $verifyRes->getStatusCode());
        $otpToken = $verifyRes->getData(true)['otp_token'];

        $loginRes = $astroCtrl->loginAstrologer(Request::create('/api/loginAppAstrologer', 'POST', [
            'contactNo' => '9999999902',
            'otp_token' => $otpToken,
        ]));
        $this->assertSame(200, $loginRes->getStatusCode());
        $this->assertNotEmpty($loginRes->getData(true)['token']);

        // Cross-role isolation: astrologer test number does NOT bypass customer_login
        $this->assertNotSame('ok', OtpService::verify('9999999902', '112233', 'customer_login'));
    }

    public function test_normal_numbers_still_use_real_sms_and_strict_otp_verification(): void
    {
        Http::fake([
            OtpService::SMS_URL => Http::response(['return' => true], 200),
        ]);

        $ctrl = app(ApiUserController::class);
        $sendRes = $ctrl->sendCustomerOtp(Request::create('/api/customer/sendOtp', 'POST', [
            'contactNo' => '9871111111',
        ]));
        $this->assertSame(200, $sendRes->getStatusCode());
        Http::assertSentCount(1);

        // Wrong OTP fails for normal number
        config(['otp.customer_verify_mode' => 'enforce']);
        $failRes = $ctrl->verifyCustomerOtpAndLogin(Request::create('/api/customer/verifyOtpAndLogin', 'POST', [
            'contactNo' => '9871111111',
            'otp' => '000000',
        ]));
        $this->assertSame(400, $failRes->getStatusCode());
    }
}
