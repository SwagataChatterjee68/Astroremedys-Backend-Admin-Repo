<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController as ApiAstrologerController;
use App\Http\Controllers\API\User\UserController as ApiUserController;
use App\Http\Controllers\frontend\AccountController;
use App\Http\Controllers\frontend\Astrologer\AstrologerController as FrontendAstrologerController;
use App\Models\UserModel\User;
use App\Services\AccountDeletionService;
use App\Services\OtpService;
use App\Support\PhoneAccountLookup;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Session\Session;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class AccountDeletionFlowTest extends TestCase
{
    private User $customerUser;
    private User $otherCustomerUser;
    private User $astroUser;
    private User $otherAstroUser;
    private User $dualRoleUser;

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
            'jwt.blacklist_enabled' => true,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');
        Cache::flush();

        $this->createSchema();
        $this->seedData();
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
            $t->string('profile')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('birthTime')->nullable();
            $t->string('birthPlace')->nullable();
            $t->string('addressLine1')->nullable();
            $t->string('location')->nullable();
            $t->string('pincode')->nullable();
            $t->string('gender')->nullable();
            $t->string('fcm_token')->nullable();
            $t->text('token')->nullable();
            $t->string('referral_token')->nullable();
            $t->string('remember_token')->nullable();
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
            $t->string('email')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('whatsappNo')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('address')->nullable();
            $t->string('currentCity')->nullable();
            $t->string('aadharNo')->nullable();
            $t->string('aadhar_card_front')->nullable();
            $t->string('aadhar_card_back')->nullable();
            $t->string('pancardNo')->nullable();
            $t->string('pan_card')->nullable();
            $t->string('bankName')->nullable();
            $t->string('accountNumber')->nullable();
            $t->string('ifscCode')->nullable();
            $t->string('upi')->nullable();
            $t->string('profileImage')->nullable();
            $t->string('allSkill')->nullable();
            $t->string('primarySkill')->nullable();
            $t->string('languageKnown')->nullable();
            $t->string('astrologerCategoryId')->nullable();
            $t->tinyInteger('isVerified')->default(1);
            $t->tinyInteger('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });

        // Personal tables to purge/anonymize
        Schema::create('intakeform', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
        });
        Schema::create('kundalis', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('createdBy');
            $t->string('name')->nullable();
        });
        Schema::create('order_addresses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('phoneNumber')->nullable();
        });
        Schema::create('ai_reading_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('face_image')->nullable();
        });
        Schema::create('ai_chat_sessions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
        });
        Schema::create('ai_chat_messages', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('session_id');
            $t->text('message')->nullable();
        });
        Schema::create('user_device_details', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('fcmToken')->nullable();
        });
        Schema::create('user_reviews', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('user_name')->nullable();
        });
        Schema::create('astrologer_availabilities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId');
            $t->string('day')->nullable();
        });

        // Financial & booking tables to PRESERVE
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
        });
        Schema::create('wallettransaction', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->decimal('amount', 10, 2)->default(0);
        });
        Schema::create('payment', function (Blueprint $t) {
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
        Schema::create('reiki_bookings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedBigInteger('astrologer_id');
            $t->string('status')->default('Confirmed');
        });
        Schema::create('callrequest', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->unsignedBigInteger('astrologerId');
            $t->string('callStatus')->default('Pending');
        });

        // Support tables for auth & layout
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('value')->nullable();
        });
        DB::table('systemflag')->insert([
            ['name' => 'defaultcalltime', 'value' => '180'],
            ['name' => 'FirstFreeChat', 'value' => '0'],
            ['name' => 'AppName', 'value' => 'Astroremedys'],
            ['name' => 'AdminLogo', 'value' => 'logo.png'],
            ['name' => 'walletType', 'value' => 'Money'],
            ['name' => 'coinIcon', 'value' => ''],
            ['name' => 'wallet', 'value' => ''],
            ['name' => 'PlayStore', 'value' => 'https://play.google.com'],
            ['name' => 'AppStore', 'value' => 'https://apps.apple.com'],
            ['name' => 'PartnerPlayStore', 'value' => 'https://play.google.com'],
            ['name' => 'PartnerAppStore', 'value' => 'https://apps.apple.com'],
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
            ['name' => 'AiAstrologer', 'value' => '0'],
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
        Schema::create('skills', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
        });
        Schema::create('languages', function (Blueprint $t) {
            $t->id();
            $t->string('languageName')->nullable();
        });
        Schema::create('astrologer_documents', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('astrologer_pujas', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
        });
        Schema::create('astrologer_consultation_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
        });
        Schema::create('astrologer_reiki_services', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologer_id');
        });
        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->string('slug')->nullable();
            $t->string('type')->nullable();
            $t->text('description')->nullable();
            $t->tinyInteger('isActive')->default(1);
        });
    }

    private function seedData(): void
    {
        $this->customerUser = User::create([
            'name' => 'Customer One',
            'contactNo' => '9811111111',
            'email' => 'cust1@example.com',
            'birthDate' => '1995-01-01',
            'birthPlace' => 'Kolkata',
            'password' => Hash::make('secret'),
        ]);
        $this->otherCustomerUser = User::create([
            'name' => 'Customer Two',
            'contactNo' => '9822222222',
            'email' => 'cust2@example.com',
            'password' => Hash::make('secret'),
        ]);
        $this->astroUser = User::create([
            'name' => 'Astro One',
            'contactNo' => '9833333333',
            'email' => 'astro1@example.com',
            'password' => Hash::make('secret'),
        ]);
        $this->otherAstroUser = User::create([
            'name' => 'Astro Two',
            'contactNo' => '9844444444',
            'email' => 'astro2@example.com',
            'password' => Hash::make('secret'),
        ]);
        $this->dualRoleUser = User::create([
            'name' => 'Dual Role User',
            'contactNo' => '9855555555',
            'email' => 'dual@example.com',
            'birthDate' => '1992-05-05',
            'password' => Hash::make('secret'),
        ]);

        DB::table('user_roles')->insert([
            ['userId' => $this->customerUser->id, 'roleId' => 3],
            ['userId' => $this->otherCustomerUser->id, 'roleId' => 3],
            ['userId' => $this->astroUser->id, 'roleId' => 2],
            ['userId' => $this->otherAstroUser->id, 'roleId' => 2],
            ['userId' => $this->dualRoleUser->id, 'roleId' => 2],
            ['userId' => $this->dualRoleUser->id, 'roleId' => 3],
        ]);

        DB::table('astrologers')->insert([
            'id' => 701,
            'userId' => $this->astroUser->id,
            'name' => 'Astro One',
            'displayName' => 'Astro One',
            'email' => 'astro1@example.com',
            'contactNo' => '9833333333',
            'aadharNo' => '123456789012',
            'pancardNo' => 'ABCDE1234F',
            'accountNumber' => '999988887777',
            'ifscCode' => 'SBIN0000001',
            'upi' => 'astro1@upi',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);
        DB::table('astrologers')->insert([
            'id' => 702,
            'userId' => $this->otherAstroUser->id,
            'name' => 'Astro Two',
            'displayName' => 'Astro Two',
            'email' => 'astro2@example.com',
            'contactNo' => '9844444444',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);
        DB::table('astrologers')->insert([
            'id' => 703,
            'userId' => $this->dualRoleUser->id,
            'name' => 'Dual Astro',
            'displayName' => 'Dual Astro',
            'email' => 'dual@example.com',
            'contactNo' => '9855555555',
            'aadharNo' => '987654321098',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);
    }

    public function test_customer_can_delete_own_account_invalidates_session_and_preserves_financial_records(): void
    {
        DB::table('intakeform')->insert(['userId' => $this->customerUser->id, 'name' => 'Secret Intake']);
        DB::table('kundalis')->insert(['createdBy' => $this->customerUser->id, 'name' => 'My Kundli']);
        DB::table('ai_reading_orders')->insert(['user_id' => $this->customerUser->id, 'face_image' => 'face.jpg']);
        $aiSessId = DB::table('ai_chat_sessions')->insertGetId(['user_id' => $this->customerUser->id]);
        DB::table('ai_chat_messages')->insert(['session_id' => $aiSessId, 'message' => 'Hello AI']);
        DB::table('user_device_details')->insert(['userId' => $this->customerUser->id, 'fcmToken' => 'fcm-1']);
        DB::table('user_reviews')->insert(['userId' => $this->customerUser->id, 'user_name' => 'Customer One']);

        // Financial / booking records that MUST be preserved
        DB::table('user_wallets')->insert(['userId' => $this->customerUser->id, 'amount' => 500.00]);
        DB::table('wallettransaction')->insert(['userId' => $this->customerUser->id, 'amount' => 500.00]);
        DB::table('payment')->insert(['userId' => $this->customerUser->id, 'amount' => 500.00]);
        DB::table('reiki_bookings')->insert(['user_id' => $this->customerUser->id, 'astrologer_id' => 701, 'status' => 'Confirmed']);

        $token = auth('api')->login($this->customerUser);
        $session = new Session();
        $session->set('token', $token);
        $session->save();

        // Attempt to manipulate request userId/id must NOT delete otherCustomerUser
        $res = app(AccountController::class)->destroyCustomerAccount(
            Request::create('/my-account/delete', 'POST', [
                'id' => $this->otherCustomerUser->id,
                'userId' => $this->otherCustomerUser->id,
            ]),
            app(AccountDeletionService::class)
        );
        $this->assertTrue($res->isRedirect());

        // Own account scrubbed & marked deleted
        $deleted = DB::table('users')->where('id', $this->customerUser->id)->first();
        $this->assertSame(1, (int) $deleted->isDelete);
        $this->assertNotNull($deleted->deleted_at);
        $this->assertNull($deleted->contactNo);
        $this->assertNull($deleted->email);
        $this->assertNull($deleted->birthDate);

        // Other customer untouched
        $other = DB::table('users')->where('id', $this->otherCustomerUser->id)->first();
        $this->assertSame(0, (int) $other->isDelete);
        $this->assertSame('9822222222', $other->contactNo);

        // Personal data purged/anonymized
        $this->assertSame(0, DB::table('intakeform')->where('userId', $this->customerUser->id)->count());
        $this->assertSame(0, DB::table('kundalis')->where('createdBy', $this->customerUser->id)->count());
        $this->assertSame(0, DB::table('ai_reading_orders')->where('user_id', $this->customerUser->id)->count());
        $this->assertSame(0, DB::table('ai_chat_messages')->where('session_id', $aiSessId)->count());
        $this->assertSame(0, DB::table('user_device_details')->where('userId', $this->customerUser->id)->count());
        $this->assertSame('Deleted User', DB::table('user_reviews')->where('userId', $this->customerUser->id)->value('user_name'));

        // Financial & booking records preserved
        $this->assertSame(1, DB::table('user_wallets')->where('userId', $this->customerUser->id)->count());
        $this->assertSame(1, DB::table('wallettransaction')->where('userId', $this->customerUser->id)->count());
        $this->assertSame(1, DB::table('payment')->where('userId', $this->customerUser->id)->count());
        $this->assertSame(1, DB::table('reiki_bookings')->where('user_id', $this->customerUser->id)->count());

        // Session & authcheck invalidated
        $this->assertNull((new Session())->get('token'));
        $this->assertFalse(authcheck());

        // Deleted customer cannot log in again via old token, and future registration with same mobile is allowed
        $this->assertNull(PhoneAccountLookup::findCustomerByContactNo('9811111111'));
        $this->assertFalse(PhoneAccountLookup::customerContactExists('9811111111'));
    }

    public function test_unauthenticated_and_get_delete_account_are_safe(): void
    {
        $session = new Session();
        $session->remove('token');
        $session->remove('astrotoken');
        $session->save();

        // Unauthenticated POST rejected
        $custUnauth = app(AccountController::class)->destroyCustomerAccount(
            Request::create('/my-account/delete', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']),
            app(AccountDeletionService::class)
        );
        $this->assertSame(401, $custUnauth->getStatusCode());

        $astroUnauth = app(FrontendAstrologerController::class)->deleteAstrologerAccount(
            Request::create('/astrologer/delete-account', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']),
            app(AccountDeletionService::class)
        );
        $this->assertSame(401, $astroUnauth->getStatusCode());

        // Legacy GET /deleteAccount is non-destructive
        $token = auth('api')->login($this->customerUser);
        $session->set('token', $token);
        $session->save();
        $getRes = app(AccountController::class)->deleteAccount(Request::create('/deleteAccount', 'GET'));
        $this->assertTrue($getRes->isRedirect());
        $this->assertSame(0, (int) DB::table('users')->where('id', $this->customerUser->id)->value('isDelete'));
        $session->remove('token');
        $session->save();
    }

    public function test_astrologer_deletion_allows_pending_withdrawals_and_bookings_scrubs_kyc_and_blocks_relogin(): void
    {
        // Pending withdrawal & active/pending bookings MUST NOT block deletion
        DB::table('withdrawrequest')->insert(['astrologerId' => 701, 'withdrawAmount' => 1500.00, 'status' => 'Pending']);
        DB::table('callrequest')->insert(['userId' => $this->customerUser->id, 'astrologerId' => 701, 'callStatus' => 'Pending']);
        DB::table('reiki_bookings')->insert(['user_id' => $this->customerUser->id, 'astrologer_id' => 701, 'status' => 'Confirmed']);
        DB::table('astrologer_availabilities')->insert(['astrologerId' => 701, 'day' => 'Monday']);
        DB::table('user_device_details')->insert(['userId' => $this->astroUser->id, 'fcmToken' => 'astro-fcm']);

        $token = auth('api')->login($this->astroUser);
        $session = new Session();
        $session->set('astrotoken', $token);
        $session->save();

        // Manipulating id/userId must NOT delete otherAstroUser (#702)
        $res = app(FrontendAstrologerController::class)->deleteAstrologerAccount(
            Request::create('/astrologer/delete-account', 'POST', ['id' => 702, 'userId' => $this->otherAstroUser->id]),
            app(AccountDeletionService::class)
        );
        $this->assertTrue($res->isRedirect());

        // Astrologer #701 scrubbed & marked deleted
        $astro = DB::table('astrologers')->where('id', 701)->first();
        $this->assertSame(1, (int) $astro->isDelete);
        $this->assertSame(0, (int) $astro->isVerified);
        $this->assertNotNull($astro->deleted_at);
        $this->assertNull($astro->aadharNo);
        $this->assertNull($astro->pancardNo);
        $this->assertNull($astro->accountNumber);
        $this->assertNull($astro->upi);
        $this->assertNull($astro->contactNo);

        // Other astrologer #702 untouched
        $otherAstro = DB::table('astrologers')->where('id', 702)->first();
        $this->assertSame(0, (int) $otherAstro->isDelete);
        $this->assertSame('9844444444', $otherAstro->contactNo);

        // Non-financial purged, financial/bookings preserved
        $this->assertSame(0, DB::table('astrologer_availabilities')->where('astrologerId', 701)->count());
        $this->assertSame(0, DB::table('user_device_details')->where('userId', $this->astroUser->id)->count());
        $this->assertSame(1, DB::table('withdrawrequest')->where('astrologerId', 701)->count());
        $this->assertSame(1, DB::table('callrequest')->where('astrologerId', 701)->count());
        $this->assertSame(1, DB::table('reiki_bookings')->where('astrologer_id', 701)->count());

        // Session invalidated & cannot log in again
        $this->assertNull((new Session())->get('astrotoken'));
        $this->assertFalse(astroauthcheck());
        $loginRes = app(ApiAstrologerController::class)->loginAstrologerVerified(
            Request::create('/api/loginAppAstrologer', 'POST', ['contactNo' => '9833333333'])
        );
        $this->assertSame(400, $loginRes->getStatusCode());

        // Future registration with same mobile allowed
        $this->assertFalse(PhoneAccountLookup::astrologerContactExists('9833333333'));
    }

    public function test_api_delete_endpoints_enforce_ownership_and_prevent_duplicates(): void
    {
        $token = auth('api')->login($this->customerUser);
        $req = Request::create('/api/user/delete', 'POST', ['id' => $this->otherCustomerUser->id]);
        $req->headers->set('Authorization', 'Bearer ' . $token);
        auth('api')->setUser($this->customerUser);

        $res = app(ApiUserController::class)->deleteUser($req);
        $this->assertSame(200, $res->getStatusCode());
        $this->assertSame(0, (int) DB::table('users')->where('id', $this->otherCustomerUser->id)->value('isDelete'));

        // Duplicate call is rejected (401 after JWT/guard logout, or 404 if guard still holds user)
        $dup = app(ApiUserController::class)->deleteUser($req);
        $this->assertTrue(in_array($dup->getStatusCode(), [401, 404], true));

        // Astrologer API delete enforces ownership and fixes syntax bug
        $astroToken = auth('api')->login($this->astroUser);
        $aReq = Request::create('/api/astrologer/delete', 'POST', ['id' => 702]);
        $aReq->headers->set('Authorization', 'Bearer ' . $astroToken);
        auth('api')->setUser($this->astroUser);

        $aRes = app(ApiAstrologerController::class)->deleteAstrologer($aReq);
        $this->assertSame(200, $aRes->getStatusCode());
        $this->assertSame(0, (int) DB::table('astrologers')->where('id', 702)->value('isDelete'));
    }

    public function test_dual_role_deletion_preserves_other_active_role(): void
    {
        // 1. Delete Astrologer role on dualRoleUser -> Customer role MUST remain active
        $res = app(AccountDeletionService::class)->deleteAstrologer(703, $this->dualRoleUser->id);
        $this->assertTrue($res['success']);
        $this->assertTrue($res['dual_role_preserved']);

        $this->assertSame(1, (int) DB::table('astrologers')->where('id', 703)->value('isDelete'));
        $this->assertSame(0, DB::table('user_roles')->where('userId', $this->dualRoleUser->id)->where('roleId', 2)->count());
        $this->assertSame(1, DB::table('user_roles')->where('userId', $this->dualRoleUser->id)->where('roleId', 3)->count());
        $this->assertSame(0, (int) DB::table('users')->where('id', $this->dualRoleUser->id)->value('isDelete'));
        $this->assertNotNull(PhoneAccountLookup::findCustomerByContactNo('9855555555'));

        // 2. Now add a new dual-role user and delete Customer role -> Astrologer role MUST remain active
        $dual2 = User::create(['name' => 'Dual 2', 'contactNo' => '9866666666', 'password' => Hash::make('secret')]);
        DB::table('user_roles')->insert([
            ['userId' => $dual2->id, 'roleId' => 2],
            ['userId' => $dual2->id, 'roleId' => 3],
        ]);
        DB::table('astrologers')->insert([
            'id' => 704,
            'userId' => $dual2->id,
            'name' => 'Dual Astro 2',
            'contactNo' => '9866666666',
            'isVerified' => 1,
            'isDelete' => 0,
        ]);

        $res2 = app(AccountDeletionService::class)->deleteCustomer($dual2->id);
        $this->assertTrue($res2['success']);
        $this->assertTrue($res2['dual_role_preserved']);
        $this->assertSame(0, DB::table('user_roles')->where('userId', $dual2->id)->where('roleId', 3)->count());
        $this->assertSame(1, DB::table('user_roles')->where('userId', $dual2->id)->where('roleId', 2)->count());
        $this->assertSame(0, (int) DB::table('users')->where('id', $dual2->id)->value('isDelete'));
        $this->assertTrue(PhoneAccountLookup::astrologerContactExists('9866666666'));
    }

    public function test_ui_confirmation_popups_and_footers_in_all_auth_states(): void
    {
        $myAccount = file_get_contents(resource_path('views/frontend/pages/my-account.blade.php'));
        $this->assertStringContainsString('Are you sure you want to permanently delete your account?', $myAccount);
        $this->assertStringContainsString('Yes, Delete My Account', $myAccount);
        $this->assertStringContainsString('Cancel', $myAccount);
        $this->assertStringContainsString("route('front.customerDeleteAccount')", $myAccount);

        $astroProfile = file_get_contents(resource_path('views/frontend/astrologers/pages/profileupdate.blade.php'));
        $this->assertStringContainsString('Are you sure you want to permanently delete your account?', $astroProfile);
        $this->assertStringContainsString('Yes, Delete My Account', $astroProfile);
        $this->assertStringContainsString('Cancel', $astroProfile);
        $this->assertStringContainsString("route('front.astrologerDeleteAccount')", $astroProfile);

        // Customer footer rendered in logged-out, customer-logged-in, and astrologer-logged-in states
        foreach (['logged_out', 'customer', 'astrologer'] as $state) {
            $session = new Session();
            $session->remove('token');
            $session->remove('astrotoken');
            if ($state === 'customer') {
                $session->set('token', auth('api')->login($this->customerUser));
            } elseif ($state === 'astrologer') {
                $session->set('astrotoken', auth('api')->login($this->astroUser));
            }
            $session->save();

            $customerFooter = view('frontend.layout.footer', ['footerPages' => collect([]), 'appname' => 'Astroremedys'])->render();
            $this->assertStringContainsString(url('/privacy-policy'), $customerFooter);
            $this->assertStringNotContainsString('Delete Account', $customerFooter);

            $astroFooter = view('frontend.astrologers.layout.footer', ['appname' => 'Astroremedys'])->render();
            $this->assertStringContainsString(url('/privacy-policy'), $astroFooter);
            $this->assertStringNotContainsString('Delete Account', $astroFooter);
        }
    }
}
