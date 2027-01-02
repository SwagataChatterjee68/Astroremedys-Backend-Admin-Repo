<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PaymentController;
use App\Models\User;
use App\Models\UserModel\Payment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** PDF reports on the website: list, report page, birth details, payment, confirmation. */
class ReportStoreTest extends TestCase
{
    private const DETAILS = ['name' => 'Asha Sharma', 'gender' => 'Female', 'birthDate' => '1996-08-14', 'birthTime' => '07:45',
        'birthPlace' => 'Kolkata, West Bengal', 'email' => 'asha@example.com', 'whatsapp' => '9000000000'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        HomeAndShopPagesTest::schema();
        HomeAndShopPagesTest::seedBasics();
        DB::table('systemflag')->insert(['name' => 'UsdtoInr', 'value' => '85']);
        foreach ([
            'app_home_sections' => 'title,app_route,is_active',
            'courses' => 'name,description,image,course_price',
            'report_products' => 'title,description,price,mrp,pdf_file_path,image,is_active',
            'report_plans' => 'title,report_type,plan,price,mrp,image,pdf_file,description',
            'user_reports' => 'astrologerId,userId,firstName,lastName,contactNo,whatsapp_no,email,gender,birthDate,birthTime,birthPlace,country,occupation,maritalStatus,answerLanguage,partnerName,partnerBirthDate,partnerBirthTime,partnerBirthPlace,comments,reportFile,reportType,countryCode,reportRate,createdBy,modifiedBy',
            'report_purchases' => 'user_id,report_product_id,amount_paid,payment_status',
            'wallettransaction' => 'userId,amount,isCredit,orderId,transactionType,inr_usd_conversion_rate',
            'flaggroup' => 'flagGroupName,parentFlagGroupId',
            'payment' => 'paymentMode,payment_for,paymentReference,inr_usd_conversion_rate,amount,userId,paymentStatus,orderId,cashback_amount,payment_order_info,createdBy,modifiedBy',
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    in_array($c, ['userId', 'user_id', 'report_product_id', 'is_active']) ? $t->integer($c)->nullable() : $t->text($c)->nullable();
                }
                $t->integer('isActive')->default(1);
                $t->integer('isDelete')->default(0);
                $t->timestamps();
            });
        }
        Schema::table('systemflag', fn (Blueprint $t) => $t->integer('flagGroupId')->nullable());
        Schema::table('user_wallets', fn (Blueprint $t) => $t->integer('modifiedBy')->nullable());
        DB::table('app_home_sections')->insert(['id' => 1, 'title' => 'Astrology Courses', 'app_route' => 'course_list', 'is_active' => 0]);
        DB::table('courses')->insert(['name' => 'Vedic Astrology Course', 'course_price' => '999']);
        DB::table('report_plans')->insert([
            ['id' => 6, 'title' => 'Personalized Kundli', 'report_type' => 'kundli', 'plan' => 'Lifetime', 'price' => '51', 'mrp' => '99',
                'description' => '<h1>Kundli</h1><p>Full birth chart.</p><h3>Key features</h3><ul><li><p>Twelve houses</p></li><li>Dasha &amp; yoga</li></ul><p>Closing words.</p>'],
            ['id' => 8, 'title' => 'Match Making Report', 'report_type' => 'matchmaking', 'plan' => 'Lifetime', 'price' => '102', 'mrp' => null, 'description' => ''],
            ['id' => 18, 'title' => 'নাম সংশোধন রিপোর্ট', 'report_type' => 'kundli', 'plan' => '1 Year', 'price' => '51', 'mrp' => null, 'description' => '<h1>নাম (Name Correction Report)</h1>'],
        ]);
        DB::table('report_products')->insert([
            ['id' => 5, 'title' => 'Clove Remedies', 'price' => '50', 'pdf_file_path' => '["public/storage/one.pdf"]', 'is_active' => 1],
            ['id' => 6, 'title' => 'Vastu Bundle', 'price' => '80', 'pdf_file_path' => '["public/storage/a.pdf","public/storage/b.pdf"]', 'is_active' => 1],
        ]);
        DB::table('users')->insert(['id' => 1, 'name' => 'Asha', 'countryCode' => '+91', 'contactNo' => '9111111111']);
        DB::table('users')->insert(['id' => 2, 'name' => 'Ravi', 'countryCode' => '+91', 'contactNo' => '9222222222']);
        Cache::flush();
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        unset($_SESSION['_sf2_attributes']);
        parent::tearDown();
    }

    private function login(int $id = 1, float $balance = 0): void
    {
        DB::table('user_wallets')->updateOrInsert(['userId' => $id], ['amount' => $balance]);
        (new \Symfony\Component\HttpFoundation\Session\Session())->set('token', \Tymon\JWTAuth\Facades\JWTAuth::fromUser(User::find($id)));
    }

    private function balance(): float
    {
        return (float) DB::table('user_wallets')->where('userId', 1)->value('amount');
    }

    public function test_list_shows_reports_and_courses_only_when_they_are_switched_on(): void
    {
        $page = $this->get('/astro-education')->assertOk()->assertSee('5 reports')->assertSee('Personalized Kundli')->assertSee('₹ 51')
            ->assertSee('<del>₹ 99</del>', false)->assertSee('Numerology')->assertDontSee('Vedic Astrology Course')->assertDontSee('one.pdf');
        $this->assertStringContainsString('data-cat="numerology" data-type="kundli"', $page->getContent());

        DB::table('app_home_sections')->update(['is_active' => 1]);
        $this->get('/astro-education')->assertOk()->assertSee('Vedic Astrology Course');
    }

    public function test_the_admin_type_decides_where_a_report_is_listed(): void
    {
        DB::table('report_plans')->insert([
            ['id' => 23, 'title' => 'Partner Kundli Matching', 'report_type' => 'kundli', 'plan' => '1 Year', 'price' => '51'],
            ['id' => 51, 'title' => 'Gemstone Recommendation', 'report_type' => 'kundli', 'plan' => '1 Year', 'price' => '51'],
        ]);
        DB::table('report_products')->insert([
            ['id' => 7, 'title' => 'Magical Remedies with Cloves', 'price' => '50', 'pdf_file_path' => '["public/storage/one.pdf"]', 'is_active' => 1],
            ['id' => 31, 'title' => 'Money Spell', 'price' => '50', 'pdf_file_path' => '["public/storage/one.pdf"]', 'is_active' => 1],
        ]);
        $reports = app(\App\Services\ReportCatalog::class)->all()->keyBy('key');
        $this->assertSame(['plan-8'], $reports->where('type', 'matchmaking')->keys()->all());
        $this->assertSame(['plan-6', 'plan-18', 'plan-23', 'plan-51'], $reports->where('type', 'kundli')->keys()->all());
        // Every ready-made PDF is a remedy, whatever words are in its name, and no Kundli report is among them
        $this->assertSame(['pdf-5', 'pdf-6', 'pdf-7', 'pdf-31'], $reports->where('category', 'remedies')->keys()->all());
        $this->assertSame($reports->where('type', 'remedies')->keys()->all(), $reports->where('category', 'remedies')->keys()->all());
        // A Kundli report about two people still asks for both
        $this->assertSame(['plan-8', 'plan-23'], $reports->where('needsPartner', true)->keys()->all());
    }

    public function test_report_page_uses_the_admin_description(): void
    {
        $this->get('/astro-education/report/plan-6')->assertOk()->assertSee('Twelve houses')->assertSee('Dasha &amp; yoga', false)->assertSee('Closing words.')
            ->assertSee('WhatsApp, within 1 hour')->assertDontSee('Key features');
        $this->get('/astro-education/report/pdf-6')->assertOk()->assertSee('2 PDF files')->assertDontSee('a.pdf')->assertDontSee('birth certificate');
        $this->get('/astro-education/report/plan-999')->assertRedirect(route('front.astroEducation'));
    }

    public function test_steps_need_a_login_and_details(): void
    {
        $this->get('/astro-education/report/plan-6/details')->assertRedirect(route('front.report', ['key' => 'plan-6', 'login' => 1]));
        $this->post('/astro-education/report/plan-6/payment', ['method' => 'wallet'])->assertRedirect();
        $this->login(1, 500);
        $this->get('/astro-education/report/plan-6/payment')->assertRedirect(route('front.reportDetails', 'plan-6'));
        $this->post('/astro-education/report/plan-6/payment', ['method' => 'wallet'])->assertRedirect(route('front.reportDetails', 'plan-6'));
        $this->assertSame(500.0, $this->balance());
        $this->get('/astro-education/report/plan-6/details')->assertOk()->assertSee('Your birth details')->assertDontSee('partnerName');
        $this->get('/astro-education/report/plan-8/details')->assertOk()->assertSee('partnerName');

        $this->post('/astro-education/report/plan-6/details', ['birthTime' => ''] + self::DETAILS)->assertSessionHasErrors('birthTime');
        $this->post('/astro-education/report/plan-8/details', self::DETAILS)->assertSessionHasErrors('partnerName');
        $this->post('/astro-education/report/plan-6/details', ['whatsapp' => 'abc'] + self::DETAILS)->assertSessionHasErrors('whatsapp');
    }

    public function test_personal_report_paid_from_the_wallet(): void
    {
        $this->login(1, 100);
        $this->post('/astro-education/report/plan-6/details', ['birthTime' => '', 'noTime' => 1] + self::DETAILS)->assertRedirect(route('front.reportPayment', 'plan-6'));
        $this->get('/astro-education/report/plan-6/payment')->assertOk()->assertSee('Pay ₹ 51')->assertSee('Your balance');
        $this->post('/astro-education/report/plan-6/payment', ['method' => 'wallet'])->assertRedirect(route('front.reportOrder', 'R1'));

        $this->assertSame(49.0, $this->balance());
        $row = DB::table('user_reports')->first();
        $this->assertSame(['1', 'Asha Sharma', '6', '9000000000', null], [(string) $row->userId, $row->firstName, (string) $row->reportType, $row->whatsapp_no, $row->birthTime]);
        $this->assertStringContainsString('Birth time not known', $row->comments);
        $this->get('/astro-education/order/R1')->assertOk()->assertSee('Thank you, Asha!')->assertSee('Personalized Kundli')->assertSee('+91 9000000000');

        // The same click again finds the open request, so nothing is charged twice
        $this->post('/astro-education/report/plan-6/payment', ['method' => 'wallet'])->assertRedirect(route('front.report', 'plan-6'));
        $this->assertSame(49.0, $this->balance());

        $this->login(2);
        $this->get('/astro-education/order/R1')->assertRedirect(route('front.astroEducation'));
    }

    public function test_requested_and_bought_reports_are_not_sold_again(): void
    {
        $card = fn (string $key) => substr($html = $this->get('/astro-education')->assertOk()->getContent(), $at = strpos($html, 'report/' . $key . '"'), strpos($html, '</article>', $at) - $at);
        $request = fn (array $row) => DB::table('user_reports')->insert($row + ['userId' => 1, 'reportType' => '6', 'astrologerId' => null, 'reportFile' => null]);
        $request([]);
        $request(['reportType' => '8', 'astrologerId' => 4]); // report type 8 asked from an astrologer, not plan 8
        DB::table('report_purchases')->insert([
            ['user_id' => 1, 'report_product_id' => 5, 'amount_paid' => '50', 'payment_status' => 'success'],
            ['user_id' => 1, 'report_product_id' => 6, 'amount_paid' => '80', 'payment_status' => 'failed'],
        ]);

        // Nobody signed in, and another customer: everything is for sale and no file is shown
        $this->assertStringContainsString('>Buy<', $card('plan-6'));
        $this->login(2);
        $this->assertStringContainsString('>Buy<', $card('pdf-5'));
        $this->get('/astro-education/report/pdf-5')->assertSee('Buy now')->assertDontSee('one.pdf');

        $this->login(1, 500);
        $this->assertStringContainsString('Requested', $card('plan-6'));
        $this->assertStringNotContainsString('>Buy<', $card('plan-6'));
        $this->assertStringContainsString('>Buy<', $card('plan-8'));
        $this->assertStringContainsString('one.pdf', $card('pdf-5'));
        $this->assertStringContainsString('>Download<', $card('pdf-5'));
        $this->assertStringContainsString('>Buy<', $card('pdf-6'));
        $this->get('/astro-education/report/plan-6')->assertOk()->assertSee('Requested')->assertDontSee('Buy now');
        $this->get('/astro-education/report/plan-6/details')->assertRedirect(route('front.report', 'plan-6'));

        // The PDF is uploaded: download it, or order again for somebody else
        DB::table('user_reports')->where('reportType', '6')->update(['reportFile' => 'public/storage/mine.pdf']);
        $this->assertStringContainsString('mine.pdf', $card('plan-6'));
        $this->get('/astro-education/report/plan-6')->assertOk()->assertSee('Download PDF')->assertSee('Order again')->assertDontSee('Buy now');
        $this->get('/astro-education/report/plan-6/details')->assertOk();
    }

    public function test_wallet_too_low(): void
    {
        $this->login(1, 10);
        $this->get('/astro-education/report/pdf-5/payment')->assertOk()->assertDontSee('Your balance');
        $this->post('/astro-education/report/pdf-5/payment', ['method' => 'wallet'])->assertRedirect(route('front.reportPayment', 'pdf-5'))->assertSessionHas('report_error');
        $this->assertSame([10.0, 0], [$this->balance(), DB::table('report_purchases')->count()]);
    }

    public function test_online_payment_makes_the_order_and_does_not_fill_the_wallet(): void
    {
        $this->login();
        $this->post('/astro-education/report/plan-6/details', self::DETAILS);
        $this->post('/astro-education/report/plan-6/payment', ['method' => 'upi', 'amount' => 1])->assertRedirect(url('payment') . '?payid=1&method=upi');
        $payment = Payment::find(1);
        $this->assertEquals(51, $payment->amount);

        $this->assertSame(route('front.reportOrder', 'R1'), $this->paid($payment));
        $this->assertSame(['success', 1, 0.0], [$payment->fresh()->paymentStatus, DB::table('user_reports')->count(), $this->balance()]);
        $this->assertSame('07:45', DB::table('user_reports')->value('birthTime'));

        $this->paid($payment);
        $this->assertSame(1, DB::table('user_reports')->count());
    }

    public function test_a_forged_price_buys_nothing(): void
    {
        $this->login();
        $payment = Payment::create(['amount' => 1, 'userId' => 1, 'paymentStatus' => 'pending', 'payment_for' => 'wallet', 'payment_order_info' => ['report_key' => 'pdf-6']]);
        $this->paid($payment);
        $this->assertSame(0, DB::table('report_purchases')->count());
    }

    public function test_ready_made_pdf_opens_after_payment(): void
    {
        $this->login(1, 200);
        $this->get('/astro-education/report/pdf-6/details')->assertRedirect(route('front.reportPayment', 'pdf-6'));
        $this->post('/astro-education/report/pdf-6/payment', ['method' => 'wallet'])->assertRedirect(route('front.reportOrder', 'P1'));
        $this->get('/astro-education/order/P1')->assertOk()->assertSee('a.pdf')->assertSee('b.pdf');
        $this->get('/astro-education/report/pdf-6')->assertOk()->assertSee('Download PDF')->assertSee('/astro-education/order/P1')->assertDontSee('Buy now');
        $this->get('/astro-education/report/pdf-6/payment')->assertRedirect(route('front.report', 'pdf-6'));
        $this->assertSame(120.0, $this->balance());
    }

    public function test_admin_saves_the_actual_price_with_and_without_the_column(): void
    {
        \Illuminate\Support\Facades\Auth::guard('web')->setUser(\App\Models\AdminModel\User::find(1));
        $save = function (string $mrp) {
            $plan = ['filed_id' => 8, 'title' => 'Match', 'report_type' => 'matchmaking', 'plan' => 'Lifetime', 'price' => '102', 'mrp' => $mrp];
            app(\App\Http\Controllers\Admin\ReportPlanController::class)->update(\Illuminate\Http\Request::create('/x', 'POST', $plan));
            app(\App\Http\Controllers\Admin\ReportProductController::class)->update(\Illuminate\Http\Request::create('/x', 'POST', ['title' => 'Clove', 'price' => '50', 'mrp' => $mrp]), 5);
        };
        $save('199');
        $this->assertEquals([199, 199], [DB::table('report_plans')->where('id', 8)->value('mrp'), DB::table('report_products')->where('id', 5)->value('mrp')]);

        // Before the migration the rest is still saved
        Schema::table('report_plans', fn (Blueprint $t) => $t->dropColumn('mrp'));
        Schema::table('report_products', fn (Blueprint $t) => $t->dropColumn('mrp'));
        DB::table('report_plans')->update(['title' => 'old']);
        DB::table('report_products')->update(['title' => 'old']);
        $save('199');
        $this->assertSame(['Match', 'Clove'], [DB::table('report_plans')->where('id', 8)->value('title'), DB::table('report_products')->where('id', 5)->value('title')]);
        $this->get('/astro-education')->assertOk()->assertDontSee('<del>', false);

        (require database_path('migrations/2026_12_31_140000_add_mrp_to_reports.php'))->up();
        $this->assertTrue(Schema::hasColumn('report_plans', 'mrp') && Schema::hasColumn('report_products', 'mrp'));
    }

    private function paid(Payment $payment): string
    {
        return app(PaymentController::class)->payment_Response(['status' => true, 'data' => [
            'pay_id' => $payment->id, 'order_id' => 'ORDS1', 'payment_reference_id' => 'pay_1', 'payment_gateway' => 'razorpay', 'amount' => $payment->amount,
        ]]);
    }
}
