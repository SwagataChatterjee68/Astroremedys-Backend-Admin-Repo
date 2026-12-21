<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicPrivacyAndDeleteAccountPagesTest extends TestCase
{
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
            'app.debug' => true,
        ]);
        $this->withoutExceptionHandling();

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('value')->nullable();
        });

        DB::table('systemflag')->insert([
            ['name' => 'AppName', 'value' => 'Astroremedys'],
            ['name' => 'AdminLogo', 'value' => 'public/storage/images/AdminLogo1707194841.png'],
            ['name' => 'walletType', 'value' => 'Money'],
            ['name' => 'coinIcon', 'value' => ''],
            ['name' => 'wallet', 'value' => ''],
            ['name' => 'PlayStore', 'value' => 'https://play.google.com'],
            ['name' => 'AppStore', 'value' => 'https://apps.apple.com'],
            ['name' => 'professionTitle', 'value' => 'Astrologer'],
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
            ['name' => 'WebLanguage', 'value' => '["en","hi"]'],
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

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title')->nullable();
            $t->string('slug')->nullable();
            $t->string('type')->nullable();
            $t->text('description')->nullable();
            $t->tinyInteger('isActive')->default(1);
        });

        Schema::create('countries', function (Blueprint $t) {
            $t->id();
            $t->string('iso')->nullable();
            $t->string('name')->nullable();
            $t->string('nicename')->nullable();
            $t->integer('phonecode')->default(91);
        });
    }

    public function test_privacy_policy_page_is_public_and_contains_required_disclosures(): void
    {
        $response = $this->get('/privacy-policy');
        $response->assertStatus(200);

        $html = $response->getContent();

        $this->assertStringContainsString('<title>Privacy Policy - AstroRemedys', $html);
        $this->assertStringContainsString('https://astroremedys.com/privacy-policy', $html);
        $this->assertStringContainsString('https://astroremedys.com/delete-account', $html);
        $this->assertStringContainsString('mailto:astroremedys5@gmail.com', $html);

        // Must cover both Customer and Astrologer apps & verified practices
        $this->assertStringContainsString('AstroRemedys Customer App', $html);
        $this->assertStringContainsString('AstroRemedys Astrologer App', $html);
        $this->assertStringContainsString('Face &amp; Palm Images', $html);
        $this->assertStringContainsString('Audio and video call recordings are not stored', $html);
        $this->assertStringContainsString('Aadhaar', $html);
        $this->assertStringContainsString('Google Gemini', $html);
        $this->assertStringContainsString('Razorpay', $html);
        $this->assertStringContainsString('Children&rsquo;s Privacy', $html);

        // Must NOT contain dummy systemflag placeholders
        $this->assertStringNotContainsString('asddssd@gmail.com', $html);
        $this->assertStringNotContainsString('7485962355', $html);
        $this->assertStringNotContainsString('Dr Vikram Sarabhai Marg', $html);
    }

    public function test_delete_account_page_is_public_and_has_customer_and_astrologer_sections(): void
    {
        $response = $this->get('/delete-account');
        $response->assertStatus(200);

        $html = $response->getContent();

        $this->assertStringContainsString('<title>Delete Account - AstroRemedys', $html);
        $this->assertStringContainsString('https://astroremedys.com/delete-account', $html);
        $this->assertStringContainsString('https://astroremedys.com/privacy-policy', $html);
        $this->assertStringContainsString('mailto:astroremedys5@gmail.com', $html);

        // Two clearly separated sections
        $this->assertStringContainsString('Customer Account Deletion', $html);
        $this->assertStringContainsString('Astrologer Account Deletion', $html);
        $this->assertStringContainsString('Pending Withdrawals, Bookings &amp; Retained Records', $html);

        // No fake deletion form
        $this->assertStringNotContainsString('deleteAccount', $html);

        // Must NOT contain dummy systemflag placeholders
        $this->assertStringNotContainsString('asddssd@gmail.com', $html);
        $this->assertStringNotContainsString('7485962355', $html);
        $this->assertStringNotContainsString('Dr Vikram Sarabhai Marg', $html);
    }

    public function test_routes_resolve_without_wildcard_conflict(): void
    {
        $this->assertSame('front.privacyPolicy', app('router')->getRoutes()->match(request()->create('/privacy-policy', 'GET'))->getName());
        $this->assertSame('front.deleteAccountPage', app('router')->getRoutes()->match(request()->create('/delete-account', 'GET'))->getName());
    }
}
