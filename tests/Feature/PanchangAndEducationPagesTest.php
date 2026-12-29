<?php

namespace Tests\Feature;

use App\Models\ReportPurchase;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Website pages /panchang and /astro-education, and buying a ready-made PDF there. */
class PanchangAndEducationPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        HomeAndShopPagesTest::schema();
        HomeAndShopPagesTest::seedBasics();
        DB::table('systemflag')->insert(['name' => 'jyotishamAPI', 'value' => 'key']);
        foreach ([
            'courses' => 'name,image,course_price',
            'course_orders' => 'astrologerId,course_id',
            'report_products' => 'title,description,price,pdf_file_path,image',
            'report_plans' => 'title,report_type,plan,price,image,pdf_file,description',
            'report_types' => 'title',
            'user_reports' => 'userId,reportType,reportFile,comments,astrologerId,reportRate',
            'report_purchases' => 'user_id,report_product_id,amount_paid,payment_status',
            'wallettransaction' => 'userId,amount,isCredit,orderId,transactionType',
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns, $table) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    in_array($c, ['userId', 'user_id', 'report_product_id', 'reportType']) ? $t->integer($c)->nullable() : $t->text($c)->nullable();
                }
                $t->integer($table === 'report_products' ? 'is_active' : 'isActive')->default(1);
                $t->integer('isDelete')->default(0);
                $t->timestamps();
            });
        }
        Schema::table('user_wallets', fn (Blueprint $t) => $t->integer('modifiedBy')->nullable());
        DB::table('report_products')->insert([
            ['id' => 5, 'title' => 'Clove Remedies', 'price' => '50', 'pdf_file_path' => '["public/storage/one.pdf"]'],
            ['id' => 6, 'title' => 'Vastu Bundle', 'price' => '80', 'pdf_file_path' => '["public/storage/a.pdf","public/storage/b.pdf"]'],
            ['id' => 7, 'title' => 'Milan Guide', 'price' => '80', 'pdf_file_path' => null],
        ]);
        Cache::flush();
        Http::preventStrayRequests();
    }

    private function login(float $balance): void
    {
        DB::table('users')->insert(['id' => 9, 'name' => 'Asha', 'contactNo' => '9000000009']);
        DB::table('user_wallets')->insert(['userId' => 9, 'amount' => $balance]);
        (new \Symfony\Component\HttpFoundation\Session\Session())->set('token', \Tymon\JWTAuth\Facades\JWTAuth::fromUser(User::find(9)));
    }

    protected function tearDown(): void
    {
        unset($_SESSION['_sf2_attributes']);
        parent::tearDown();
    }

    private function panchang(): array
    {
        return ['status' => 200, 'response' => [
            'tithi' => ['name' => 'Dashami'], 'nakshatra' => ['name' => 'Swati'], 'yoga' => ['name' => 'Sukarma'],
            'karana' => ['name' => 'Vishti'], 'rasi' => ['name' => 'Libra'],
            'advanced_details' => ['sun_rise' => '7:15:28 AM', 'masa' => ['paksha' => 'Krishna']],
        ]];
    }

    public function test_panchang_is_shown_even_when_the_place_lookup_is_down_and_is_reused(): void
    {
        Http::fake(['ip-api.com/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('down'), '*' => Http::response($this->panchang())]);
        Cache::put('keep', 'me');

        foreach ([1, 2] as $visit) {
            $this->withServerVariables(['REMOTE_ADDR' => '49.37.1.2'])->get('/panchang')->assertOk()->assertSee('Dashami')->assertSee('7:15:28 AM');
        }

        // One provider call for both visits (the failed lookup is not counted); other cached data survives
        Http::assertSentCount(1);
        $this->assertSame('me', Cache::get('keep'));
    }

    public function test_panchang_uses_the_given_place_and_date(): void
    {
        Http::fake(['*' => Http::response($this->panchang())]);
        $this->get('/panchang?panchangDate=2027-01-02&latitude=22.57&longitude=88.36&timezone=5.5')->assertOk()->assertSee('Swati');
        Http::assertSent(fn ($r) => str_contains(urldecode($r->url()), 'date=02/01/2027') && str_contains($r->url(), 'latitude=22.57') && str_contains($r->url(), 'tz=5.5'));

        $this->get('/panchang?panchangDate=nonsense')->assertRedirect(route('front.getPanchang'));
        $this->get('/panchang?panchangDate[]=x')->assertRedirect(route('front.getPanchang'));
    }

    public function test_calendar_has_the_right_days_without_the_php_calendar_extension(): void
    {
        // The live server does not have ext-calendar
        foreach (['frontend/pages', 'frontend/astrologers/pages'] as $dir) {
            $this->assertStringNotContainsString('cal_days_in_month', file_get_contents(resource_path("views/$dir/panchang.blade.php")));
        }
        Http::fake(['*' => Http::response($this->panchang())]);
        $this->get('/panchang?panchangDate=2028-02-10')->assertOk()->assertSee('panchangDate=2028-02-29')->assertDontSee('panchangDate=2028-02-30');
    }

    public function test_panchang_shows_a_message_when_the_provider_fails(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Subscription inactive'], 402)]);
        $this->get('/panchang')->assertOk()->assertSee('No Panchang Found');
    }

    public function test_education_page_opens_and_hides_the_address_of_unpaid_pdfs(): void
    {
        $html = $this->get('/astro-education')->assertOk()->assertSee('Clove Remedies')->assertSee('Vastu Bundle')->getContent();
        $this->assertStringNotContainsString('one.pdf', $html);
        $this->assertStringNotContainsString('a.pdf', $html);
    }

    public function test_bought_pdf_is_charged_once_and_opens(): void
    {
        $this->login(200);
        $buy = fn ($id) => $this->postJson(route('front.orderReportPlan'), ['plan_id' => 'product_' . $id]);

        $this->assertStringEndsWith('one.pdf', $buy(5)->assertOk()->json('pdf_file'));
        $buy(5)->assertStatus(400);
        $this->assertNull($buy(6)->assertOk()->json('pdf_file'));
        $this->assertEquals(70, DB::table('user_wallets')->value('amount'));
        $this->assertSame(2, ReportPurchase::count());
        $this->assertSame(2, DB::table('wallettransaction')->count());

        $html = $this->get('/astro-education')->assertOk()->getContent();
        $this->assertStringContainsString('one.pdf', $html);

        Http::fake(['*' => Http::response([])]);
        $this->get(route('front.getMyReport'))->assertOk()->assertSee('Clove Remedies')->assertSee('one.pdf')
            ->assertSee('View 2 PDFs')->assertSee('a.pdf')->assertSee('b.pdf');
    }

    public function test_nothing_is_saved_when_the_wallet_is_short(): void
    {
        $this->login(10);
        $this->postJson(route('front.orderReportPlan'), ['plan_id' => 'product_5'])->assertStatus(400)->assertJson(['insufficient_wallet' => true]);
        $this->assertEquals(10, DB::table('user_wallets')->value('amount'));
        $this->assertSame(0, ReportPurchase::count());
    }
}
