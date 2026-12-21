<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController;
use App\Http\Controllers\frontend\Astrologer\AuthController as AstroAuthController;
use App\Http\Controllers\frontend\AuthController as CustomerAuthController;
use App\Models\UserModel\User;
use App\Services\OtpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Session\Session;
use Tests\TestCase;

class AstrologerWebsiteOtpLoginTest extends TestCase
{
    private User $astroUser;
    private User $unverifiedAstroUser;
    private User $customerUser;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'otp.ttl' => 300,
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Cache::flush();

        $this->createSchema();

        $this->astroUser = User::create([
            'name' => 'Verified Astro',
            'contactNo' => '9800000501',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->unverifiedAstroUser = User::create([
            'name' => 'Unverified Astro',
            'contactNo' => '9800000502',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->customerUser = User::create([
            'name' => 'Customer Only',
            'contactNo' => '9800000503',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        DB::table('user_roles')->insert([
            ['userId' => $this->astroUser->id, 'roleId' => 2],
            ['userId' => $this->unverifiedAstroUser->id, 'roleId' => 2],
            ['userId' => $this->customerUser->id, 'roleId' => 3],
        ]);

        DB::table('astrologers')->insert([
            [
                'id' => 501,
                'userId' => $this->astroUser->id,
                'name' => 'Verified Astro',
                'contactNo' => '9800000501',
                'isVerified' => 1,
                'isDelete' => 0,
                'allSkill' => '1',
                'primarySkill' => '1',
                'languageKnown' => '1',
                'astrologerCategoryId' => '1',
            ],
            [
                'id' => 502,
                'userId' => $this->unverifiedAstroUser->id,
                'name' => 'Unverified Astro',
                'contactNo' => '9800000502',
                'isVerified' => 0,
                'isDelete' => 0,
                'allSkill' => '1',
                'primarySkill' => '1',
                'languageKnown' => '1',
                'astrologerCategoryId' => '1',
            ],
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
            $t->string('profileImage')->nullable();
            $t->string('allSkill')->nullable();
            $t->string('primarySkill')->nullable();
            $t->string('languageKnown')->nullable();
            $t->string('astrologerCategoryId')->nullable();
            $t->string('astrologer_type')->nullable();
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
            $t->string('day')->nullable();
            $t->string('fromTime')->nullable();
            $t->string('toTime')->nullable();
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
        ]);
    }

    public function test_valid_otp_logs_in_astrologer_persists_session_and_redirects_even_with_customer_session(): void
    {
        $session = new Session();
        $session->remove('astrotoken');
        $session->set('token', 'some-customer-jwt-token'); // pre-existing customer session

        OtpService::record('9800000501', '654321', 'astrologer_login');

        $ctrl = app(AstroAuthController::class);
        $res = $ctrl->verifyOTLAstro(Request::create('/verifyOTLAstro', 'POST', [
            'fromWeb' => 1,
            'contactNo' => '+919800000501',
            'otp' => '654321',
            'countryCode' => '+91',
        ]));

        $this->assertSame(200, $res->getStatusCode());
        $data = $res->getData(true);
        $this->assertSame(200, $data['status']);
        $this->assertSame(route('front.astrologerindex'), $data['redirect']);

        $astroToken = $session->get('astrotoken');
        $this->assertNotEmpty($astroToken);

        // Session persists and astroauthcheck() succeeds
        $authed = astroauthcheck();
        $this->assertNotFalse($authed);
        $this->assertSame($this->astroUser->id, (int) $authed->id);

        // Existing customer session does NOT block redirect to Astrologer dashboard
        $loginPageRes = $ctrl->astrologerlogin();
        $this->assertTrue($loginPageRes->isRedirect(route('front.astrologerindex')));

        $session->remove('astrotoken');
        $session->remove('token');
    }

    public function test_expired_invalid_missing_otp_unverified_non_astrologer_and_ambiguous_rejected(): void
    {
        $session = new Session();
        $session->remove('astrotoken');
        $ctrl = app(AstroAuthController::class);

        // 1. Expired / missing OTP
        $expired = $ctrl->verifyOTLAstro(Request::create('/verifyOTLAstro', 'POST', [
            'fromWeb' => 1,
            'contactNo' => '9800000501',
            'otp' => '111111',
        ]));
        $this->assertSame(400, $expired->getStatusCode());
        $this->assertNull($session->get('astrotoken'));

        // 2. Invalid OTP
        OtpService::record('9800000501', '654321', 'astrologer_login');
        $invalid = $ctrl->verifyOTLAstro(Request::create('/verifyOTLAstro', 'POST', [
            'fromWeb' => 1,
            'contactNo' => '9800000501',
            'otp' => '999999',
        ]));
        $this->assertSame(400, $invalid->getStatusCode());
        $this->assertNull($session->get('astrotoken'));

        // 3. Missing OTP
        $missing = $ctrl->verifyOTLAstro(Request::create('/verifyOTLAstro', 'POST', [
            'fromWeb' => 1,
            'contactNo' => '9800000501',
            'otp' => '',
        ]));
        $this->assertSame(400, $missing->getStatusCode());
        $this->assertNull($session->get('astrotoken'));

        // 4. Unverified astrologer
        OtpService::record('9800000502', '123456', 'astrologer_login');
        $unverified = $ctrl->verifyOTLAstro(Request::create('/verifyOTLAstro', 'POST', [
            'fromWeb' => 1,
            'contactNo' => '9800000502',
            'otp' => '123456',
        ]));
        $this->assertSame(400, $unverified->getStatusCode());
        $this->assertNull($session->get('astrotoken'));

        // 5. Non-astrologer account (roleId = 3)
        OtpService::record('9800000503', '123456', 'astrologer_login');
        $nonAstro = $ctrl->verifyOTLAstro(Request::create('/verifyOTLAstro', 'POST', [
            'fromWeb' => 1,
            'contactNo' => '9800000503',
            'otp' => '123456',
        ]));
        $this->assertSame(400, $nonAstro->getStatusCode());
        $this->assertNull($session->get('astrotoken'));

        // 6. Ambiguous phone lookup rejected (409)
        $dupUser = User::create([
            'name' => 'Dup Astro',
            'contactNo' => '+919800000501',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        DB::table('user_roles')->insert(['userId' => $dupUser->id, 'roleId' => 2]);
        DB::table('astrologers')->insert([
            'id' => 509,
            'userId' => $dupUser->id,
            'name' => 'Dup Astro',
            'contactNo' => '+919800000501',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);
        $ambig = app(AstrologerController::class)->loginAstrologerVerified(Request::create('/internal', 'POST', [
            'contactNo' => '9800000501',
        ]));
        $this->assertSame(409, $ambig->getStatusCode());
    }

    public function test_phone_normalization_variants_and_customer_website_login_compatibility(): void
    {
        // +91, 91, 0-prefixed, and 10-digit all resolve to same astrologer
        $apiCtrl = app(AstrologerController::class);
        foreach (['9800000501', '+919800000501', '919800000501', '09800000501'] as $variant) {
            $res = $apiCtrl->loginAstrologerVerified(Request::create('/internal', 'POST', [
                'contactNo' => $variant,
            ]));
            $this->assertSame(200, $res->getStatusCode(), "Variant {$variant} failed");
        }

        // Customer website OTP login (web_login) remains functional
        OtpService::record('9800000503', '222333', 'web_login');
        $custRes = app(CustomerAuthController::class)->verifyOTL(Request::create('/verifyOTL', 'POST', [
            'fromWeb' => 1,
            'contactNo' => '9800000503',
            'otp' => '222333',
            'countryCode' => '+91',
        ]));
        $this->assertSame(200, $custRes->getStatusCode(), $custRes->getContent());
        $session = new Session();
        $this->assertNotEmpty($session->get('token'));
        $session->remove('token');
    }

    public function test_frontend_blade_has_no_undefined_error_callback_or_reload_or_otp_log(): void
    {
        $blade = file_get_contents(resource_path('views/frontend/astrologers/pages/astrologers-login.blade.php'));
        $this->assertIsString($blade);
        $this->assertStringNotContainsString('error: function ()', $blade);
        $this->assertStringNotContainsString('location.reload()', $blade);
        $this->assertStringNotContainsString('console.log("ddd ::', $blade);
        $this->assertStringContainsString('X-CSRF-TOKEN', $blade);
    }
}
