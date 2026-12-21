<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController as ApiAstrologerController;
use App\Http\Controllers\frontend\Astrologer\AstrologerController as WebAstrologerController;
use App\Models\AstrologerModel\Astrologer;
use App\Models\UserModel\User;
use App\Support\PhoneAccountLookup;
use App\Support\PhoneNumberNormalizer;
use App\Support\ProfileUniquenessLock;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Session\Session;
use Tests\TestCase;

class AstrologerProfileSecurityAndNormalizationTest extends TestCase
{
    private User $userA;
    private User $userB;
    private Astrologer $astroA;
    private Astrologer $astroB;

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

        $this->createSchema();

        $this->userA = User::create([
            'name' => 'Astro A',
            'email' => 'astroa@example.com',
            'contactNo' => '9811111111',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);
        $this->userB = User::create([
            'name' => 'Astro B',
            'email' => 'astrob@example.com',
            'contactNo' => '9822222222',
            'countryCode' => '+91',
            'password' => Hash::make('secret'),
        ]);

        DB::table('user_roles')->insert([
            ['userId' => $this->userA->id, 'roleId' => 2],
            ['userId' => $this->userB->id, 'roleId' => 2],
        ]);

        DB::table('astrologers')->insert([
            [
                'id' => 101,
                'userId' => $this->userA->id,
                'name' => 'Astro A',
                'slug' => 'astro-a',
                'email' => 'astroa@example.com',
                'contactNo' => '9811111111',
                'bankName' => 'HDFC',
                'accountNumber' => '111100001111',
                'upi' => 'astroa@hdfcbank',
                'pancardNo' => 'AAAAA1111A',
                'aadharNo' => '111122223333',
                'isDelete' => 0,
            ],
            [
                'id' => 102,
                'userId' => $this->userB->id,
                'name' => 'Astro B',
                'slug' => 'astro-b',
                'email' => 'astrob@example.com',
                'contactNo' => '9822222222',
                'bankName' => 'ICICI',
                'accountNumber' => '222200002222',
                'upi' => 'astrob@okicici',
                'pancardNo' => 'BBBBB2222B',
                'aadharNo' => '444455556666',
                'isDelete' => 0,
            ],
        ]);

        $this->astroA = Astrologer::find(101);
        $this->astroB = Astrologer::find(102);

        DB::table('skills')->insert(['id' => 1, 'name' => 'Vedic']);
        DB::table('languages')->insert(['id' => 1, 'languageName' => 'Hindi']);
        DB::table('astrologer_categories')->insert(['id' => 1, 'name' => 'Love']);
    }

    private function createSchema(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('countryCode')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('profile')->nullable();
            $t->string('gender')->nullable();
            $t->string('location')->nullable();
            $t->string('password')->nullable();
            $t->tinyInteger('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->integer('roleId');
        });
        Schema::create('astrologers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            $t->string('name')->nullable();
            $t->string('displayName')->nullable();
            $t->string('slug')->nullable();
            $t->string('email')->nullable();
            $t->string('contactNo')->nullable();
            $t->string('gender')->nullable();
            $t->string('birthDate')->nullable();
            $t->string('primarySkill')->nullable();
            $t->string('allSkill')->nullable();
            $t->string('languageKnown')->nullable();
            $t->string('profileImage')->nullable();
            $t->decimal('charge', 10, 2)->nullable();
            $t->integer('experienceInYears')->nullable();
            $t->string('dailyContribution')->nullable();
            $t->string('hearAboutAstroguru')->nullable();
            $t->string('isWorkingOnAnotherPlatform')->nullable();
            $t->text('whyOnBoard')->nullable();
            $t->string('interviewSuitableTime')->nullable();
            $t->string('currentCity')->nullable();
            $t->string('address')->nullable();
            $t->string('mainSourceOfBusiness')->nullable();
            $t->string('highestQualification')->nullable();
            $t->string('degree')->nullable();
            $t->string('college')->nullable();
            $t->string('learnAstrology')->nullable();
            $t->string('astrologerCategoryId')->nullable();
            $t->string('instaProfileLink')->nullable();
            $t->string('linkedInProfileLink')->nullable();
            $t->string('facebookProfileLink')->nullable();
            $t->string('websiteProfileLink')->nullable();
            $t->string('youtubeChannelLink')->nullable();
            $t->string('isAnyBodyRefer')->nullable();
            $t->decimal('minimumEarning', 10, 2)->nullable();
            $t->decimal('maximumEarning', 10, 2)->nullable();
            $t->text('loginBio')->nullable();
            $t->string('NoofforeignCountriesTravel')->nullable();
            $t->string('currentlyworkingfulltimejob')->nullable();
            $t->string('goodQuality')->nullable();
            $t->string('biggestChallenge')->nullable();
            $t->string('whatwillDo')->nullable();
            $t->decimal('videoCallRate', 10, 2)->nullable();
            $t->decimal('reportRate', 10, 2)->nullable();
            $t->string('nameofplateform')->nullable();
            $t->string('monthlyEarning')->nullable();
            $t->string('referedPerson')->nullable();
            $t->decimal('charge_usd', 10, 2)->nullable();
            $t->decimal('videoCallRate_usd', 10, 2)->nullable();
            $t->decimal('reportRate_usd', 10, 2)->nullable();
            $t->string('whatsappNo')->nullable();
            $t->string('aadharNo')->nullable();
            $t->string('pancardNo')->nullable();
            $t->string('ifscCode')->nullable();
            $t->string('accountType')->nullable();
            $t->string('bankBranch')->nullable();
            $t->string('bankName')->nullable();
            $t->string('accountNumber')->nullable();
            $t->string('accountHolderName')->nullable();
            $t->string('upi')->nullable();
            $t->string('astrologer_type')->nullable();
            $t->tinyInteger('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('astrologer_documents', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('astrologer_availabilities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('astrologerId');
            $t->string('day')->nullable();
            $t->string('fromTime')->nullable();
            $t->string('toTime')->nullable();
            $t->unsignedBigInteger('createdBy')->nullable();
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });
        Schema::create('skills', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('languages', function (Blueprint $t) {
            $t->id();
            $t->string('languageName');
        });
        Schema::create('astrologer_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('astrologer_types', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
    }

    public function test_mobile_normalization_and_upi_validation_rules(): void
    {
        // Valid 10-digit starting with 91 MUST NOT be truncated
        $this->assertSame('9112345678', PhoneNumberNormalizer::normalizeIndianMobile('9112345678'));
        // 12-digit with 91 prefix strips 91
        $this->assertSame('9876543210', PhoneNumberNormalizer::normalizeIndianMobile('919876543210'));
        $this->assertSame('9876543210', PhoneNumberNormalizer::normalizeIndianMobile('+91 9876543210'));
        // 11-digit with leading 0 strips 0
        $this->assertSame('9876543210', PhoneNumberNormalizer::normalizeIndianMobile('09876543210'));
        // Reject invalid starts/lengths
        $this->assertNull(PhoneNumberNormalizer::normalizeIndianMobile('5123456789'));
        $this->assertNull(PhoneNumberNormalizer::normalizeIndianMobile('1234567890'));
        $this->assertNull(PhoneNumberNormalizer::normalizeIndianMobile('98765'));

        // Lookup treats 919811111111 and 09811111111 as duplicate of 9811111111, but 9112345678 is distinct
        $this->assertTrue(PhoneAccountLookup::astrologerContactExists('919811111111'));
        $this->assertTrue(PhoneAccountLookup::astrologerContactExists('09811111111'));
        $this->assertFalse(PhoneAccountLookup::astrologerContactExists('9112345678'));

        // Legitimate Indian VPAs pass
        $this->assertTrue(PhoneNumberNormalizer::isValidUpi('user@okicici'));
        $this->assertTrue(PhoneNumberNormalizer::isValidUpi('9876543210@ybl'));
        $this->assertTrue(PhoneNumberNormalizer::isValidUpi('name.surname@paytm'));
        $this->assertTrue(PhoneNumberNormalizer::isValidUpi('shop_123@hdfcbank'));
        $this->assertTrue(PhoneNumberNormalizer::isValidUpi('user-1@sbi'));

        // Invalid VPAs rejected
        $this->assertFalse(PhoneNumberNormalizer::isValidUpi('not-a-upi'));
        $this->assertFalse(PhoneNumberNormalizer::isValidUpi('user@@sbi'));
        $this->assertFalse(PhoneNumberNormalizer::isValidUpi('user name@okicici'));
        $this->assertFalse(PhoneNumberNormalizer::isValidUpi('@okicici'));
        $this->assertFalse(PhoneNumberNormalizer::isValidUpi('user@'));
    }

    private function validApiPayload(array $overrides = []): array
    {
        return array_merge([
            'id' => $this->astroA->id,
            'userId' => $this->userA->id,
            'name' => 'Astro A Updated',
            'email' => 'astroa@example.com',
            'contactNo' => '919112345678',
            'countryCode' => '+91',
            'gender' => 'Male',
            'birthDate' => '1990-01-01',
            'dailyContribution' => '4',
            'languageKnown' => [['id' => 1]],
            'astrologerCategoryId' => [['id' => 1]],
            'whatsappNo' => '9112345678',
            'aadharNo' => '111122223333',
            'pancardNo' => 'AAAAA1111A',
            'ifscCode' => 'HDFC0000001',
            'bankBranch' => 'Kolkata',
            'bankName' => 'HDFC',
            'accountNumber' => '111100001111',
            'upi' => 'astroa.new@okhdfcbank',
        ], $overrides);
    }

    public function test_api_update_blocks_unauthenticated_and_cross_account_id_manipulation(): void
    {
        $ctrl = app(ApiAstrologerController::class);

        // 1. Unauthenticated request -> 401
        $unauth = $ctrl->updateAstrologer(Request::create('/api/astrologer/update', 'POST', $this->validApiPayload()));
        $this->assertSame(401, $unauth->getStatusCode());

        // 2. Astro A authenticated tries to update Astro B's id/userId & bank/UPI/PAN -> 403, B untouched
        $this->actingAs($this->userA, 'api');
        $crossReq = Request::create('/api/astrologer/update', 'POST', $this->validApiPayload([
            'id' => $this->astroB->id,
            'userId' => $this->userB->id,
            'bankName' => 'HACKED_BANK',
            'accountNumber' => '999999999999',
            'upi' => 'hacker@ybl',
            'pancardNo' => 'HACKP9999H',
        ]));
        $crossRes = $ctrl->updateAstrologer($crossReq);
        $this->assertSame(403, $crossRes->getStatusCode());

        $freshB = Astrologer::find($this->astroB->id);
        $this->assertSame('ICICI', $freshB->bankName);
        $this->assertSame('222200002222', $freshB->accountNumber);
        $this->assertSame('astrob@okicici', $freshB->upi);
        $this->assertSame('BBBBB2222B', $freshB->pancardNo);

        // 3. Own update with 12-digit 919112345678 normalizes to 9112345678 on BOTH users and astrologers
        $ownRes = $ctrl->updateAstrologer(Request::create('/api/astrologer/update', 'POST', $this->validApiPayload()));
        $this->assertSame(200, $ownRes->getStatusCode(), $ownRes->getContent());
        $this->assertSame('9112345678', User::find($this->userA->id)->contactNo);
        $this->assertSame('9112345678', Astrologer::find($this->astroA->id)->contactNo);
        $this->assertSame('astroa.new@okhdfcbank', Astrologer::find($this->astroA->id)->upi);
    }

    public function test_website_profileupdate_auth_ownership_mobile_sync_and_atomic_rollback(): void
    {
        $ctrl = app(WebAstrologerController::class);

        $webPayload = [
            'id' => $this->astroB->id,
            'userId' => $this->userB->id,
            'name' => 'Tampered Name',
            'email' => 'astroa@example.com',
            'contactNo' => '9877777777',
            'dailyContribution' => '4',
            'languageKnown' => [1],
            'primarySkill' => [1],
            'allSkill' => [1],
            'astrologerCategoryId' => [1],
            'whatsappNo' => '9877777777',
            'aadharNo' => '111122223333',
            'pancardNo' => 'AAAAA1111A',
            'ifscCode' => 'HDFC0000001',
            'bankBranch' => 'Kolkata',
            'bankName' => 'HDFC',
            'accountNumber' => '111100001111',
            'upi' => 'astroa@okicici',
        ];

        // 1. Unauthenticated website update -> 401 JSON (or redirect to login for non-JSON), B untouched
        $unauthReq = Request::create('/astrologer/profileupdate', 'POST', $webPayload);
        $unauthReq->headers->set('Accept', 'application/json');
        $unauthRes = $ctrl->updateAstrologer($unauthReq);
        $this->assertSame(401, $unauthRes->getStatusCode());
        $this->assertSame('9822222222', Astrologer::find($this->astroB->id)->contactNo);

        // 2. Authenticate Astro A via JWT session ('astrotoken')
        $tokenA = auth('api')->login($this->userA);
        $session = new Session();
        $session->set('astrotoken', $tokenA);

        // Cross-account ID manipulation -> 403, B untouched
        $crossReq = Request::create('/astrologer/profileupdate', 'POST', $webPayload);
        $crossReq->headers->set('Accept', 'application/json');
        $crossRes = $ctrl->updateAstrologer($crossReq);
        $this->assertSame(403, $crossRes->getStatusCode());
        $this->assertSame('9822222222', User::find($this->userB->id)->contactNo);
        $this->assertSame('9822222222', Astrologer::find($this->astroB->id)->contactNo);

        // 3. Valid own website update with 10-digit '9112345678' keeps all 10 digits on BOTH tables
        $ownPayload = array_merge($webPayload, [
            'id' => $this->astroA->id,
            'userId' => $this->userA->id,
            'name' => 'Astro A Web',
            'contactNo' => '9112345678',
        ]);
        $ownRes = $ctrl->updateAstrologer(Request::create('/astrologer/profileupdate', 'POST', $ownPayload));
        $this->assertSame(302, $ownRes->getStatusCode());
        $this->assertSame('9112345678', User::find($this->userA->id)->contactNo);
        $this->assertSame('9112345678', Astrologer::find($this->astroA->id)->contactNo);

        // 4. Atomic rollback: if astrologers update fails, users.contactNo MUST also roll back
        DB::connection('sqlite')->getPdo()->exec('CREATE TRIGGER fail_astro_update BEFORE UPDATE ON astrologers BEGIN SELECT RAISE(ABORT, "Simulated astrologer failure"); END;');
        $failPayload = array_merge($ownPayload, ['contactNo' => '09899999999']);
        $failRes = $ctrl->updateAstrologer(Request::create('/astrologer/profileupdate', 'POST', $failPayload));
        $this->assertSame(500, $failRes->getStatusCode());
        $this->assertSame('9112345678', User::find($this->userA->id)->contactNo);
        $this->assertSame('9112345678', Astrologer::find($this->astroA->id)->contactNo);
        DB::connection('sqlite')->getPdo()->exec('DROP TRIGGER fail_astro_update;');

        $session->remove('astrotoken');
    }

    public function test_profile_uniqueness_redis_lock_concurrency_behavior(): void
    {
        $redisConn = \Mockery::mock();
        $redisConn->shouldReceive('set')->once()->andReturn(true);
        $redisConn->shouldReceive('eval')->once()->andReturn(1);

        $redisBusy = \Mockery::mock();
        $redisBusy->shouldReceive('set')->once()->andReturn(false);

        Redis::shouldReceive('connection')->with('default')->andReturn($redisConn, $redisConn, $redisBusy);

        // 1. Lock acquired -> executes callback and releases via Lua eval
        $ran = false;
        $out = ProfileUniquenessLock::withLock('astro_contact_9811111111', function () use (&$ran) {
            $ran = true;
            return 'ok';
        });
        $this->assertTrue($ran);
        $this->assertSame('ok', $out);

        // 2. Concurrent lock held by another request (SET NX returns false) -> throws without executing
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Concurrent profile update in progress');
        ProfileUniquenessLock::withLock('astro_contact_9811111111', function () {
            $this->fail('Should not execute while lock is held');
        });
    }

    public function test_legacy_duplicate_astrologers_can_edit_unrelated_fields_and_formatting_only(): void
    {
        // Seed legacy duplicate astrologers #81 and #127 sharing mobile 9833333333 (and #130 on 9844444444)
        $u81 = User::create(['name' => 'Dup 81', 'email' => 'dup81@example.com', 'contactNo' => '9833333333', 'countryCode' => '+91', 'password' => Hash::make('s')]);
        $u127 = User::create(['name' => 'Dup 127', 'email' => 'dup127@example.com', 'contactNo' => '9833333333', 'countryCode' => '+91', 'password' => Hash::make('s')]);
        $u130 = User::create(['name' => 'Dup 130', 'email' => 'dup130@example.com', 'contactNo' => '9844444444', 'countryCode' => '+91', 'password' => Hash::make('s')]);
        $uOther = User::create(['name' => 'Other', 'email' => 'other@example.com', 'contactNo' => '9855555555', 'countryCode' => '+91', 'password' => Hash::make('s')]);

        DB::table('astrologers')->insert([
            ['id' => 81, 'userId' => $u81->id, 'name' => 'Dup 81', 'slug' => 'dup-81', 'email' => 'dup81@example.com', 'contactNo' => '9833333333', 'isDelete' => 0],
            ['id' => 127, 'userId' => $u127->id, 'name' => 'Dup 127', 'slug' => 'dup-127', 'email' => 'dup127@example.com', 'contactNo' => '9833333333', 'isDelete' => 0],
            ['id' => 130, 'userId' => $u130->id, 'name' => 'Dup 130', 'slug' => 'dup-130', 'email' => 'dup130@example.com', 'contactNo' => '9844444444', 'isDelete' => 0],
            ['id' => 131, 'userId' => $uOther->id, 'name' => 'Other', 'slug' => 'other-131', 'email' => 'other@example.com', 'contactNo' => '9855555555', 'isDelete' => 0],
        ]);

        $apiCtrl = app(ApiAstrologerController::class);
        $this->actingAs($u81, 'api');

        // 1. #81 edits unrelated loginBio with unchanged duplicate contactNo -> 200
        $res81 = $apiCtrl->updateAstrologer(Request::create('/api/astrologer/update', 'POST', $this->validApiPayload([
            'id' => 81,
            'userId' => $u81->id,
            'email' => 'dup81@example.com',
            'contactNo' => '9833333333',
            'loginBio' => 'Updated bio for #81',
        ])));
        $this->assertSame(200, $res81->getStatusCode(), $res81->getContent());
        $this->assertSame('Updated bio for #81', Astrologer::find(81)->loginBio);

        // 2. Formatting-only change (+91 9833333333) for #127 does NOT trigger false duplicate error
        $this->actingAs($u127, 'api');
        $res127 = $apiCtrl->updateAstrologer(Request::create('/api/astrologer/update', 'POST', $this->validApiPayload([
            'id' => 127,
            'userId' => $u127->id,
            'email' => 'dup127@example.com',
            'contactNo' => '+91 9833333333',
            'loginBio' => 'Updated bio for #127',
        ])));
        $this->assertSame(200, $res127->getStatusCode(), $res127->getContent());
        $this->assertSame('9833333333', Astrologer::find(127)->contactNo);

        // 3. #81 CANNOT change contactNo to #131's number (9855555555) -> 400
        $this->actingAs($u81, 'api');
        $dupChange = $apiCtrl->updateAstrologer(Request::create('/api/astrologer/update', 'POST', $this->validApiPayload([
            'id' => 81,
            'userId' => $u81->id,
            'email' => 'dup81@example.com',
            'contactNo' => '9855555555',
        ])));
        $this->assertSame(400, $dupChange->getStatusCode());
    }

    public function test_website_legacy_duplicate_astrologer_can_edit_and_cross_account_blocked(): void
    {
        $u81 = User::create(['name' => 'Dup 81', 'email' => 'dup81w@example.com', 'contactNo' => '9833333333', 'countryCode' => '+91', 'password' => Hash::make('s')]);
        $u127 = User::create(['name' => 'Dup 127', 'email' => 'dup127w@example.com', 'contactNo' => '9833333333', 'countryCode' => '+91', 'password' => Hash::make('s')]);
        DB::table('astrologers')->insert([
            ['id' => 81, 'userId' => $u81->id, 'name' => 'Dup 81', 'slug' => 'dup-81w', 'email' => 'dup81w@example.com', 'contactNo' => '9833333333', 'isDelete' => 0],
            ['id' => 127, 'userId' => $u127->id, 'name' => 'Dup 127', 'slug' => 'dup-127w', 'email' => 'dup127w@example.com', 'contactNo' => '9833333333', 'isDelete' => 0],
        ]);

        // Website profileupdate: #127 can edit with existing duplicate (09833333333 formatting), blocked from cross-account #81
        $webCtrl = app(WebAstrologerController::class);
        $token127 = auth('api')->login($u127);
        $session = new Session();
        $session->set('astrotoken', $token127);

        $webOk = $webCtrl->updateAstrologer(Request::create('/astrologer/profileupdate', 'POST', [
            'id' => 127,
            'userId' => $u127->id,
            'name' => 'Dup 127 Web',
            'email' => 'dup127w@example.com',
            'contactNo' => '09833333333',
            'dailyContribution' => '4',
            'languageKnown' => [1],
            'primarySkill' => [1],
            'allSkill' => [1],
            'astrologerCategoryId' => [1],
            'whatsappNo' => '9833333333',
            'aadharNo' => '111122223333',
            'pancardNo' => 'AAAAA1111A',
            'ifscCode' => 'HDFC0000001',
            'bankBranch' => 'Kolkata',
            'bankName' => 'HDFC',
            'accountNumber' => '111100001111',
        ]));
        $this->assertSame(302, $webOk->getStatusCode());
        $this->assertStringNotContainsString('/login', (string) $webOk->headers->get('Location'));
        $this->assertNull(session('errors'), json_encode(session('errors')?->all()));
        $this->assertSame('Dup 127 Web', Astrologer::find(127)->name);

        $crossReq = Request::create('/astrologer/profileupdate', 'POST', [
            'id' => 81,
            'userId' => $u81->id,
            'name' => 'Hack 81',
        ]);
        $crossReq->headers->set('Accept', 'application/json');
        $this->assertSame(403, $webCtrl->updateAstrologer($crossReq)->getStatusCode());

        $session->remove('astrotoken');
    }
}
