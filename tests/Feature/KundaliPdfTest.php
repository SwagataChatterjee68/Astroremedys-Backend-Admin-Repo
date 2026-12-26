<?php

namespace Tests\Feature;

use App\Models\UserModel\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class KundaliPdfTest extends TestCase
{
    private string $publicDir;
    private array $calls = [];
    private array $pdfData = [];
    private bool $dashaDown = false;
    private bool $doshaDown = false;
    private bool $chartsDown = false;

    protected function setUp(): void
    {
        parent::setUp();

        // Creates tables: only ever run against the in-memory database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        config(['cache.default' => 'array', 'filesystems.r2_enabled' => false, 'jwt.secret' => str_repeat('k', 40)]);
        config(['services.jyotisham.api_key' => 'test']);

        $this->publicDir = sys_get_temp_dir() . '/kundali_pdf_' . uniqid();
        File::makeDirectory($this->publicDir);
        $this->app->usePublicPath($this->publicDir);

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name')->nullable();
            $t->string('contactNo')->nullable();
            $t->integer('isActive')->default(1);
            $t->integer('isDelete')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('systemflag', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('value')->nullable();
        });
        Schema::create('pages', function (Blueprint $t) { // read by a shared view composer
            $t->id();
            $t->integer('isActive')->default(1);
        });
        foreach (['kundalis', 'intakeform'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                foreach (['user_id', 'userId', 'createdBy', 'name', 'gender', 'birthDate', 'birthTime', 'birthPlace', 'latitude', 'longitude', 'timezone'] as $c) {
                    $t->string($c)->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::create('kundali_reports', function (Blueprint $t) {
            $t->id();
            foreach (['kundali_id', 'user_id', 'astrologer_id', 'pdf_url'] as $c) {
                $t->string($c)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->string('userId');
            foreach (['amount', 'customer_funded_balance', 'cashback_balance'] as $c) {
                $t->decimal($c, 12, 2)->default(0);
            }
            $t->string('modifiedBy')->nullable();
            $t->timestamps();
        });
        Schema::create('wallettransaction', function (Blueprint $t) {
            $t->id();
            foreach (['userId', 'amount', 'isCredit', 'transactionType'] as $c) {
                $t->string($c)->nullable();
            }
            $t->timestamps();
        });
        Schema::create('wallet_ledger', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->string('transaction_ref', 128)->unique();
            foreach (['transaction_type', 'direction', 'funding_source', 'amount', 'balance_before', 'balance_after', 'service_type', 'reference_id', 'description'] as $c) {
                $t->string($c)->nullable();
            }
            $t->timestamps();
        });

        DB::table('users')->insert([['id' => 1, 'name' => 'Asha'], ['id' => 2, 'name' => 'Other']]);
        DB::table('user_wallets')->insert(['userId' => 1, 'amount' => 120, 'customer_funded_balance' => 120]);
        DB::table('kundalis')->insert(['id' => 7, 'user_id' => 1, 'createdBy' => 1, 'name' => 'Asha', 'gender' => 'Female', 'birthDate' => '1990-05-14', 'birthTime' => '10:20:00', 'birthPlace' => 'Pune', 'latitude' => '18.5204', 'longitude' => '73.8567', 'timezone' => '5.5']);
        // A different person, entered later in a call/chat form
        DB::table('intakeform')->insert(['userId' => 1, 'name' => 'Ravi', 'birthDate' => '1971-01-02', 'birthTime' => '23:45:00', 'latitude' => '28.6', 'longitude' => '77.2', 'timezone' => '5.5', 'created_at' => now()]);

        Http::preventStrayRequests();
        Http::fake(fn ($request) => $this->provider($request));
        View::composer('pages.kundali-report-pdf', fn ($view) => $this->pdfData = $view->getData()['data']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicDir);
        parent::tearDown();
    }

    private function provider($request)
    {
        $url = strtok($request->url(), '?');
        $this->calls[] = $url . json_encode($request->data());
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"><rect x="5" y="5" width="190" height="190" fill="none" stroke="#000"/><path d="M5 5L195 195M195 5L5 195" stroke="#000"/></svg>';
        $planets = [];
        foreach (['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn', 'Rahu', 'Ketu'] as $i => $name) {
            $planets[] = ['name' => $name, 'full_name' => $name, 'zodiac' => 'Leo', 'house' => $i + 1, 'local_degree' => 12.5, 'nakshatra' => 'Magha', 'zodiac_lord' => 'Sun'];
        }
        $endpoint = basename($url);

        return match (true) {
            str_contains($url, '/chart_image/') => $this->chartsDown ? Http::response('', 500) : Http::response($svg),
            str_contains($url, '/horo_chart_image/') => Http::response(['svg' => $svg]),
            $endpoint === 'planet-details' => Http::response(['status' => 200, 'response' => $planets]),
            $endpoint === 'ascendant-report' => Http::response(['status' => 200, 'response' => [['ascendant' => 'Leo', 'general_prediction' => 'Text']]]),
            in_array($endpoint, ['personal-characteristics', 'panchang'], true) => Http::response(['status' => 200, 'response' => ['x' => 'y']]),
            $endpoint === 'major_vdasha' => $this->dashaDown ? Http::response('', 500) : Http::response([
                ['planet' => 'Sun', 'start' => '14-5-1990 10:20', 'end' => '14-5-1996 10:20'],
                ['planet' => 'Moon', 'start' => '14-5-1996 10:20', 'end' => '14-5-2006 10:20'],
                ['planet' => 'Mars', 'start' => '14-5-2006 10:20', 'end' => '14-5-2013 10:20'],
            ]),
            $endpoint === 'sarvashtak' => Http::response(['ashtak_points' => ['aries' => ['sun' => 4, 'moon' => 5, 'total' => 9]]]),
            $endpoint === 'manglik' => $this->doshaDown ? Http::response('', 500) : Http::response(['is_present' => true, 'percentage_manglik_present' => 40, 'manglik_report' => 'Manglik text']),
            $endpoint === 'kalsarpa_details' => Http::response(['present' => false, 'one_line' => 'No Kaal Sarp']),
            $endpoint === 'pitra_dosha_report' => Http::response(['is_pitri_dosha_present' => false, 'conclusion' => 'No Pitra']),
            $endpoint === 'sadhesati_current_status' => Http::response(['sadhesati_status' => false]),
            default => Http::response('', 404),
        };
    }

    private function buy(array $body = [], int $userId = 1)
    {
        $token = JWTAuth::fromUser(User::find($userId));

        return $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->postJson('/api/get-kundali-report-pdf', $body + ['id' => 7, 'language' => 'en', 'pdf_type' => 'medium']);
    }

    private function balance(): float
    {
        return (float) DB::table('user_wallets')->where('userId', 1)->value('customer_funded_balance');
    }

    public function test_medium_report_requests_each_item_once_and_charges_once(): void
    {
        $response = $this->buy()->assertOk()->assertJson(['status' => 200, 'amount' => 51, 'already_paid' => false]);

        $this->assertCount(count(array_unique($this->calls)), $this->calls, 'duplicate provider requests');
        $this->assertCount(18, $this->calls);
        $this->assertSame(69.0, $this->balance());

        $file = $this->publicDir . '/storage/uploads/' . basename($response->json('pdf_url'));
        $this->assertStringStartsWith('%PDF', file_get_contents($file));
        $this->assertGreaterThan(50000, filesize($file), 'blank PDF');

        // Retry: same PDF, no charge, nothing requested again
        $retry = $this->buy()->assertOk()->assertJson(['already_paid' => true, 'amount' => 0]);
        $this->assertSame($response->json('pdf_url'), $retry->json('pdf_url'));
        $this->assertCount(18, $this->calls);
        $this->assertSame(69.0, $this->balance());
        $this->assertSame(1, DB::table('wallettransaction')->count());

        // File lost: rebuilt without a new charge
        unlink($file);
        $this->buy()->assertOk();
        $this->assertFileExists($file);
        $this->assertSame(69.0, $this->balance());

        // Another size is another purchase, and 69 - 51 leaves too little for a third
        $this->buy(['pdf_type' => 'small'])->assertOk();
        $this->buy(['pdf_type' => 'large'])->assertStatus(400)->assertSee('Insufficient');
        $this->assertSame(18.0, $this->balance());
    }

    public function test_report_uses_the_selected_kundali_and_correct_content(): void
    {
        $this->buy()->assertOk();

        foreach ($this->calls as $call) {
            $this->assertStringNotContainsString('1971', $call);
        }
        $starts = array_map(fn ($rows) => $rows[0]['start_date'] ?? $rows[0]['start'], $this->pdfData['antardashaByPlanet']);
        $this->assertCount(3, array_unique($starts));

        $html = preg_replace('/\s+/', ' ', view('pages.kundali-report-pdf', ['data' => $this->pdfData])->render());
        $this->assertMatchesRegularExpression('#Mangal Dosh:</strong> <span class="badge badge-danger"> Present#', $html);
        $this->assertMatchesRegularExpression('#Kaalsarp Dosh:</strong> <span class="badge badge-success"> Not Present#', $html);
        $this->assertStringContainsString('Aries', $html);
    }

    public function test_hindi_report_is_translated_and_uses_a_hindi_font(): void
    {
        $file = $this->publicDir . '/storage/uploads/' . basename($this->buy(['language' => 'hi'])->assertOk()->json('pdf_url'));
        $pdf = file_get_contents($file);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringContainsString('Mukta', $pdf);

        $html = \App\Support\KundaliHindi::html(view('pages.kundali-report-pdf', ['data' => \App\Support\KundaliHindi::prepare($this->pdfData)])->render());
        $this->assertStringContainsString('राशि:</strong> सिंह', $html);
        foreach (['सूर्य महादशा — अंतर्दशा', 'आपकी कुंडली में मंगल दोष उपस्थित है (40%)।', 'मूल कुंडली एवं ज्योतिषीय विवरण', '14 मई 1990', 'सिंह'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_missing_core_data_is_not_charged_and_a_retry_works(): void
    {
        $this->dashaDown = true;
        $this->buy()->assertStatus(503)->assertSee('not been charged');
        $this->assertSame(120.0, $this->balance());

        $this->dashaDown = false;
        $this->buy()->assertOk();
        $this->assertSame(69.0, $this->balance());
    }

    public function test_unanswered_dosha_is_not_reported_as_absent(): void
    {
        $this->doshaDown = true;
        $this->buy()->assertOk();
        $html = preg_replace('/\s+/', ' ', view('pages.kundali-report-pdf', ['data' => $this->pdfData])->render());
        $this->assertStringContainsString('Mangal Dosh:</strong> <span>Not available', $html);
    }

    public function test_charts_fall_back_to_the_second_provider(): void
    {
        $this->chartsDown = true;
        $this->buy()->assertOk();
        $this->assertCount(count(array_unique($this->calls)), $this->calls);
        $this->assertCount(8, array_filter(array_column($this->pdfData['charts'], 'base64')));
    }

    public function test_paid_pdfs_are_listed_once_for_their_owner_only(): void
    {
        $list = fn (int $userId) => $this->withHeaders(['Authorization' => 'Bearer ' . JWTAuth::fromUser(User::find($userId))])
            ->postJson('/api/my-kundali-pdfs')->assertOk()->json('recordList');

        // Paid partly with cashback: two ledger rows, one purchase
        DB::table('user_wallets')->update(['amount' => 130, 'cashback_balance' => 10]);
        $english = $this->buy()->json('pdf_url');
        $hindi = $this->buy(['language' => 'hi', 'pdf_type' => 'small'])->json('pdf_url');
        $this->assertSame(3, DB::table('wallet_ledger')->count());
        // Old payment without a file reference, and one from before the language was noted
        DB::table('wallet_ledger')->insert([
            ['user_id' => 1, 'transaction_ref' => 'kundali_pdf_7_65a1b2c3:cust', 'direction' => 'debit', 'service_type' => 'kundali_pdf', 'reference_id' => 7, 'description' => 'Kundali PDF'],
            ['user_id' => 1, 'transaction_ref' => 'kundali_pdf_7_' . str_repeat('a', 40) . ':cust', 'direction' => 'debit', 'service_type' => 'kundali_pdf', 'reference_id' => 7, 'description' => 'Kundali PDF (Large - Rs 51) (Recharge/Customer)'],
        ]);

        $pdfs = $list(1);
        $this->assertCount(3, $pdfs);
        $this->assertSame(['large', null], [$pdfs[0]['pdf_type'], $pdfs[0]['language']]);
        $this->assertSame([$hindi, 'small', 'hi', 'Asha'], [$pdfs[1]['pdf_url'], $pdfs[1]['pdf_type'], $pdfs[1]['language'], $pdfs[1]['name']]);
        $this->assertSame([$english, 'medium', 'en'], [$pdfs[2]['pdf_url'], $pdfs[2]['pdf_type'], $pdfs[2]['language']]);

        $this->assertSame([], $list(2));
    }

    public function test_paid_pdf_list_needs_a_login(): void
    {
        $this->postJson('/api/my-kundali-pdfs')->assertStatus(401);
    }

    public function test_other_customers_cannot_buy_or_read_it(): void
    {
        $this->buy([], 2)->assertStatus(404);
        $this->assertSame([], $this->calls);
    }
}
