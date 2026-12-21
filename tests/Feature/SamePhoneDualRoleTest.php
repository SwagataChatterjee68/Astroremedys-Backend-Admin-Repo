<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController;
use App\Http\Controllers\API\User\UserController;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\User;
use App\Models\UserModel\UserRole;
use App\Support\PhoneAccountLookup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class SamePhoneDualRoleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'otp.customer_verify_mode' => 'shadow',
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('contactNo')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->date('birthDate')->nullable();
            $table->string('birthTime')->nullable();
            $table->string('profile')->nullable();
            $table->string('birthPlace')->nullable();
            $table->text('addressLine1')->nullable();
            $table->string('location')->nullable();
            $table->string('pincode')->nullable();
            $table->string('gender')->nullable();
            $table->string('countryCode')->default('+91');
            $table->string('country')->default('india');
            $table->string('referral_token')->nullable();
            $table->string('referrer_id')->default('0');
            $table->boolean('isActive')->default(true);
            $table->tinyInteger('isDelete')->default(0);
            $table->string('isProfileComplete')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->unsignedBigInteger('roleId');
            $table->timestamps();
        });

        Schema::create('astrologers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->string('name')->nullable();
            $table->string('displayName')->nullable();
            $table->string('slug')->nullable();
            $table->string('email')->nullable();
            $table->string('contactNo')->nullable();
            $table->text('primarySkill')->nullable();
            $table->text('allSkill')->nullable();
            $table->text('languageKnown')->nullable();
            $table->text('astrologerCategoryId')->nullable();
            $table->text('astrologer_type')->nullable();
            $table->string('profileImage')->nullable();
            $table->string('pan_card')->nullable();
            $table->string('certificate')->nullable();
            $table->string('aadhar_card')->nullable();
            $table->string('aadhar_card_front')->nullable();
            $table->string('aadhar_card_back')->nullable();
            $table->boolean('isVerified')->default(false);
            $table->boolean('isActive')->default(true);
            $table->boolean('isDelete')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('languageName')->nullable();
        });
        Schema::create('astrologer_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });
        Schema::create('astrologer_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });
        Schema::create('astrologer_availabilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('astrologerId');
            $table->string('day')->nullable();
            $table->string('fromTime')->nullable();
            $table->string('toTime')->nullable();
        });
        Schema::create('astrologer_pujas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('astrologer_id');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('astrologer_consultation_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('astrologer_id');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('astrologer_reiki_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('astrologer_id');
            $table->boolean('is_active')->default(true);
        });
        Schema::create('astrologer_documents', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });

        Schema::create('user_device_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->integer('appId')->nullable();
            $table->string('deviceId')->nullable();
            $table->string('fcmToken')->nullable();
            $table->string('deviceLocation')->nullable();
            $table->string('deviceManufacturer')->nullable();
            $table->string('deviceModel')->nullable();
            $table->string('appVersion')->nullable();
            $table->string('subscription_id')->nullable();
            $table->boolean('isActive')->default(true);
            $table->timestamps();
        });

        Schema::create('user_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->decimal('amount', 12, 2)->default(0);
            $table->unsignedBigInteger('createdBy')->nullable();
            $table->unsignedBigInteger('modifiedBy')->nullable();
            $table->timestamps();
        });

        Schema::create('wallettransaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->decimal('amount', 12, 2)->default(0);
            $table->boolean('isCredit')->default(true);
            $table->string('transactionType')->nullable();
            $table->decimal('inr_usd_conversion_rate', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('referral_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('amount', 10, 2)->default(0);
            $table->integer('max_user_limit')->default(0);
            $table->timestamps();
        });

        Schema::create('systemflag', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('value')->nullable();
        });

        Schema::create('chatrequest', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->string('chatStatus')->nullable();
        });

        Schema::create('callrequest', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->string('callStatus')->nullable();
        });

        DB::table('systemflag')->insert([
            ['name' => 'defaultcalltime', 'value' => '300'],
            ['name' => 'FirstFreeChat', 'value' => '0'],
            ['name' => 'UsdtoInr', 'value' => '85'],
        ]);
    }

    public function test_phone_account_lookup_scopes_uniqueness_by_role(): void
    {
        $astroUser = User::create([
            'name' => 'Astro One',
            'contactNo' => '9876543210',
            'email' => 'astro1@example.com',
            'password' => Hash::make('secret'),
        ]);
        UserRole::create(['userId' => $astroUser->id, 'roleId' => 2]);
        Astrologer::create([
            'userId' => $astroUser->id,
            'name' => 'Astro One',
            'contactNo' => '9876543210',
            'email' => 'astro1@example.com',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);

        // Astrologer exists, customer does not
        $this->assertTrue(PhoneAccountLookup::astrologerContactExists('9876543210'));
        $this->assertFalse(PhoneAccountLookup::astrologerContactExists('9876543210', $astroUser->id));
        $this->assertFalse(PhoneAccountLookup::customerContactExists('9876543210'));
        $this->assertNull(PhoneAccountLookup::findCustomerByContactNo('9876543210'));

        // Now create customer with the same number
        $custUser = User::create([
            'name' => 'Customer One',
            'contactNo' => '9876543210',
            'password' => Hash::make('secret'),
        ]);
        UserRole::create(['userId' => $custUser->id, 'roleId' => 3]);

        $this->assertTrue(PhoneAccountLookup::customerContactExists('9876543210'));
        $this->assertFalse(PhoneAccountLookup::customerContactExists('9876543210', $custUser->id));
        $foundCustomer = PhoneAccountLookup::findCustomerByContactNo('9876543210');
        $this->assertNotNull($foundCustomer);
        $this->assertSame($custUser->id, $foundCustomer->id);
    }

    public function test_customer_can_login_and_auto_register_with_existing_astrologer_number(): void
    {
        $astroUser = User::create([
            'name' => 'Astro Two',
            'contactNo' => '9988776655',
            'email' => 'astro2@example.com',
            'password' => Hash::make('secret'),
        ]);
        UserRole::create(['userId' => $astroUser->id, 'roleId' => 2]);
        Astrologer::create([
            'userId' => $astroUser->id,
            'name' => 'Astro Two',
            'contactNo' => '9988776655',
            'email' => 'astro2@example.com',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);

        $userController = new UserController();

        // First customer OTP login auto-registers a separate customer account
        $res1 = $userController->verifyCustomerOtpAndLogin(new Request([
            'contactNo' => '9988776655',
            'otp' => '123456',
            'sentOtp' => '123456',
            'name' => 'Cust Two',
        ]));
        $data1 = $res1->getData(true);

        $this->assertSame(200, $res1->getStatusCode());
        $this->assertTrue($data1['isNewUser']);
        $this->assertNotEmpty($data1['token']);
        $custId = $data1['recordList']['id'];
        $this->assertNotSame($astroUser->id, $custId);

        $resolvedCustomer = JWTAuth::setToken($data1['token'])->toUser();
        $this->assertSame($custId, $resolvedCustomer->id);

        // Second customer login reuses the customer account (isNewUser = false)
        $res2 = $userController->verifyCustomerOtpAndLogin(new Request([
            'contactNo' => '9988776655',
            'otp' => '123456',
            'sentOtp' => '123456',
        ]));
        $data2 = $res2->getData(true);
        $this->assertSame(200, $res2->getStatusCode());
        $this->assertFalse($data2['isNewUser']);
        $this->assertSame($custId, $data2['recordList']['id']);
    }

    public function test_astrologer_can_check_and_login_with_existing_customer_number(): void
    {
        $custUser = User::create([
            'name' => 'Customer Three',
            'contactNo' => '9111222333',
            'password' => Hash::make('secret'),
        ]);
        UserRole::create(['userId' => $custUser->id, 'roleId' => 3]);

        $astroController = app(AstrologerController::class);

        // Pre-registration check should report number is available for astrologer
        $checkRes = $astroController->checkContactNoExist(new Request(['contactNo' => '9111222333']));
        $this->assertSame(200, $checkRes->getStatusCode());

        $webCheckRes = $astroController->checkemailContactExist(new Request([
            'contactNo' => '9111222333',
            'email' => 'astro3@example.com',
        ]));
        $this->assertSame(200, $webCheckRes->getStatusCode());

        // Create astrologer with the same number
        $astroUser = User::create([
            'name' => 'Astro Three',
            'contactNo' => '9111222333',
            'email' => 'astro3@example.com',
            'password' => Hash::make('secret'),
        ]);
        UserRole::create(['userId' => $astroUser->id, 'roleId' => 2]);
        Astrologer::create([
            'userId' => $astroUser->id,
            'name' => 'Astro Three',
            'contactNo' => '9111222333',
            'email' => 'astro3@example.com',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);

        // Astrologer login should succeed and return token for astrologer userId
        $loginRes = $astroController->loginAstrologerVerified(new Request(['contactNo' => '9111222333']));
        $loginData = $loginRes->getData(true);
        $this->assertSame(200, $loginRes->getStatusCode(), json_encode($loginData));
        $this->assertNotEmpty($loginData['token']);

        $resolvedAstro = JWTAuth::setToken($loginData['token'])->toUser();
        $this->assertSame($astroUser->id, $resolvedAstro->id);
    }
}
