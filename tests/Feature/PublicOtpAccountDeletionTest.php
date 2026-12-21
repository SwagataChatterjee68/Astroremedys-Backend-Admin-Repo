<?php

namespace Tests\Feature;

use App\Http\Controllers\frontend\PublicAccountDeletionController;
use App\Models\UserModel\User;
use App\Services\AccountDeletionService;
use App\Services\OtpService;
use App\Support\PhoneAccountLookup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicOtpAccountDeletionTest extends TestCase
{
    private User $customer;
    private User $astroUser;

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
            'otp.ttl' => 300,
            'otp.send_limits_enabled' => false,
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
            $t->string('displayName')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('aadharNo')->nullable();
            $t->tinyInteger('isVerified')->default(1);
            $t->tinyInteger('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
        });
        Schema::create('withdrawrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId');
            $t->decimal('withdrawAmount', 10, 2)->default(0);
            $t->string('status')->default('Pending');
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('value')->nullable();
        });
        DB::table('systemflag')->insert([
            ['name' => 'msg91AuthKey', 'value' => 'test-fast2sms-key'],
            ['name' => 'msg91SendOtpTemplateId', 'value' => '123456'],
            ['name' => 'AppName', 'value' => 'Astroremedys'],
            ['name' => 'AdminLogo', 'value' => 'logo.png'],
            ['name' => 'walletType', 'value' => 'Money'],
            ['name' => 'coinIcon', 'value' => ''],
            ['name' => 'wallet', 'value' => ''],
            ['name' => 'PlayStore', 'value' => 'https://play.google.com'],
            ['name' => 'AppStore', 'value' => 'https://apps.apple.com'],
            ['name' => 'FreeKundali', 'value' => ''],
            ['name' => 'KundaliMatching', 'value' => ''],
            ['name' => 'TodayPanchang', 'value' => ''],
            ['name' => 'BlogIcon', 'value' => ''],
            ['name' => 'Astromall', 'value' => ''],
            ['name' => 'DailyHoroscope', 'value' => ''],
            ['name' => 'PujaBookingIcon', 'value' => ''],
            ['name' => 'firebaseappId', 'value' => ''],
            ['name' => 'firebasemeasurementId', 'value' => ''],
            ['name' => 'firebasemessagingSenderId', 'value' => ''],
            ['name' => 'firebasestorageBucket', 'value' => ''],
            ['name' => 'firebaseprojectId', 'value' => ''],
            ['name' => 'firebaseauthDomain', 'value' => ''],
            ['name' => 'firebasedatabaseURL', 'value' => ''],
            ['name' => 'firebaseapiKey', 'value' => ''],
            ['name' => 'OneSignalAppId', 'value' => ''],
            ['name' => 'AiAstrologer', 'value' => '0'],
            ['name' => 'Facebook', 'value' => ''],
            ['name' => 'Apple', 'value' => ''],
            ['name' => 'Website', 'value' => ''],
            ['name' => 'Youtube', 'value' => ''],
            ['name' => 'LinkedIn', 'value' => ''],
            ['name' => 'Pintrest', 'value' => ''],
            ['name' => 'Instagram', 'value' => ''],
            ['name' => 'Whatsapp', 'value' => ''],
            ['name' => 'Telegram', 'value' => ''],
            ['name' => 'Twitter', 'value' => ''],
            ['name' => 'WebLanguage', 'value' => '["en"]'],
        ]);
        Schema::create('astrologer_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->tinyInteger('isActive')->default(1);
        });
        Schema::create('astrologer_types', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->tinyInteger('isActive')->default(1);
        });
        Schema::create('countries', function (Blueprint $t) {
            $t->id();
            $t->string('iso')->nullable();
            $t->string('name')->nullable();
            $t->string('nicename')->nullable();
            $t->integer('phonecode')->default(91);
        });
        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->string('slug')->nullable();
            $t->string('type')->nullable();
            $t->text('description')->nullable();
            $t->tinyInteger('isActive')->default(1);
        });

        $this->customer = User::create([
            'name' => 'Public Cust',
            'contactNo' => '9877777777',
            'email' => 'pubcust@example.com',
            'password' => Hash::make('secret'),
        ]);
        $this->astroUser = User::create([
            'name' => 'Public Astro',
            'contactNo' => '9888888888',
            'email' => 'pubastro@example.com',
            'password' => Hash::make('secret'),
        ]);
        DB::table('user_roles')->insert([
            ['userId' => $this->customer->id, 'roleId' => 3],
            ['userId' => $this->astroUser->id, 'roleId' => 2],
        ]);
        DB::table('astrologers')->insert([
            'id' => 801,
            'userId' => $this->astroUser->id,
            'name' => 'Public Astro',
            'displayName' => 'Public Astro',
            'contactNo' => '9888888888',
            'aadharNo' => '111122223333',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);
    }

    public function test_public_delete_account_page_renders_otp_and_triple_confirmation_ui(): void
    {
        $res = $this->get('/delete-account');
        $res->assertStatus(200);
        $html = $res->getContent();

        $this->assertStringContainsString('Delete Your Account via Mobile OTP', $html);
        $this->assertStringContainsString('Confirmation 1 of 3', $html);
        $this->assertStringContainsString('Confirmation 2 of 3', $html);
        $this->assertStringContainsString('Final Confirmation (3 of 3)', $html);
    }

    public function test_public_customer_otp_and_triple_confirmation_deletes_account(): void
    {
        Http::fake([
            OtpService::SMS_URL => Http::response(['return' => true, 'request_id' => 'sms-1'], 200),
        ]);

        DB::table('user_wallets')->insert(['userId' => $this->customer->id, 'amount' => 250]);

        $ctrl = app(PublicAccountDeletionController::class);

        // Unknown number rejected
        $notFound = $ctrl->sendOtp(Request::create('/delete-account/send-otp', 'POST', [
            'contactNo' => '9999999999',
            'accountType' => 'customer',
        ]));
        $this->assertSame(404, $notFound->getStatusCode());

        // Valid number sends OTP without exposing OTP in JSON
        $sendRes = $ctrl->sendOtp(Request::create('/delete-account/send-otp', 'POST', [
            'contactNo' => '+919877777777',
            'accountType' => 'customer',
        ]));
        $this->assertSame(200, $sendRes->getStatusCode());
        $sendJson = $sendRes->getData(true);
        $this->assertArrayNotHasKey('otp', $sendJson);

        // Record known OTP for verification test
        OtpService::record('9877777777', '445566', 'public_account_deletion');

        // Wrong OTP rejected
        $badOtp = $ctrl->verifyOtp(Request::create('/delete-account/verify-otp', 'POST', [
            'contactNo' => '9877777777',
            'accountType' => 'customer',
            'otp' => '000000',
        ]));
        $this->assertSame(400, $badOtp->getStatusCode());

        // Valid OTP returns single-use otp_token
        $verifyRes = $ctrl->verifyOtp(Request::create('/delete-account/verify-otp', 'POST', [
            'contactNo' => '9877777777',
            'accountType' => 'customer',
            'otp' => '445566',
        ]));
        $this->assertSame(200, $verifyRes->getStatusCode());
        $otpToken = $verifyRes->getData(true)['otp_token'];
        $this->assertNotEmpty($otpToken);

        // Less than 3 confirmations rejected
        $tooFew = $ctrl->confirmDelete(Request::create('/delete-account/confirm', 'POST', [
            'contactNo' => '9877777777',
            'accountType' => 'customer',
            'otp_token' => $otpToken,
            'confirmations' => 2,
        ]), app(AccountDeletionService::class));
        $this->assertSame(422, $tooFew->getStatusCode());

        // 3 confirmations deletes account & preserves wallet
        $delRes = $ctrl->confirmDelete(Request::create('/delete-account/confirm', 'POST', [
            'contactNo' => '9877777777',
            'accountType' => 'customer',
            'otp_token' => $otpToken,
            'confirmations' => 3,
        ]), app(AccountDeletionService::class));
        $this->assertSame(200, $delRes->getStatusCode());

        $userRow = DB::table('users')->where('id', $this->customer->id)->first();
        $this->assertSame(1, (int) $userRow->isDelete);
        $this->assertNull($userRow->contactNo);
        $this->assertSame(1, DB::table('user_wallets')->where('userId', $this->customer->id)->count());
        $this->assertFalse(PhoneAccountLookup::customerContactExists('9877777777'));

        // Replaying otp_token fails
        $replay = $ctrl->confirmDelete(Request::create('/delete-account/confirm', 'POST', [
            'contactNo' => '9877777777',
            'accountType' => 'customer',
            'otp_token' => $otpToken,
            'confirmations' => 3,
        ]), app(AccountDeletionService::class));
        $this->assertSame(401, $replay->getStatusCode());
    }

    public function test_public_astrologer_otp_deletion_works_with_pending_withdrawal(): void
    {
        DB::table('withdrawrequest')->insert([
            'astrologerId' => 801,
            'withdrawAmount' => 900,
            'status' => 'Pending',
        ]);

        $ctrl = app(PublicAccountDeletionController::class);
        OtpService::record('9888888888', '778899', 'public_account_deletion');

        $verifyRes = $ctrl->verifyOtp(Request::create('/delete-account/verify-otp', 'POST', [
            'contactNo' => '9888888888',
            'accountType' => 'astrologer',
            'otp' => '778899',
        ]));
        $this->assertSame(200, $verifyRes->getStatusCode());
        $otpToken = $verifyRes->getData(true)['otp_token'];

        $delRes = $ctrl->confirmDelete(Request::create('/delete-account/confirm', 'POST', [
            'contactNo' => '9888888888',
            'accountType' => 'astrologer',
            'otp_token' => $otpToken,
            'confirmations' => 3,
        ]), app(AccountDeletionService::class));
        $this->assertSame(200, $delRes->getStatusCode());

        $astro = DB::table('astrologers')->where('id', 801)->first();
        $this->assertSame(1, (int) $astro->isDelete);
        $this->assertNull($astro->aadharNo);
        $this->assertNull($astro->contactNo);
        $this->assertSame(1, DB::table('withdrawrequest')->where('astrologerId', 801)->count());
        $this->assertFalse(PhoneAccountLookup::astrologerContactExists('9888888888'));
    }
}

