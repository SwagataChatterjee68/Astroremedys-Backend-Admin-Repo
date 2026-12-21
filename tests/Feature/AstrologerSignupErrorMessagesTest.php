<?php

namespace Tests\Feature;

use App\Http\Controllers\API\Astrologer\AstrologerController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Astrologer sign-up: every failure returns a clear message + error_code. In-memory SQLite only; SMS gateway faked.
 * Tables are built from production's column names (all nullable) so registration runs unchanged.
 */
class AstrologerSignupErrorMessagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            $this->fail('SAFETY: tests must run on in-memory SQLite');
        }
        Http::preventStrayRequests(); // nothing may reach a real SMS gateway

        $columns = json_decode(file_get_contents(__DIR__ . '/../schema_columns.json'), true);
        foreach ($columns as $table => $spec) {
            Schema::create($table, function (Blueprint $t) use ($spec) {
                $t->id();
                foreach ($spec['cols'] as $c) {
                    $col = $t->text($c)->nullable();
                    if (array_key_exists($c, $spec['defaults'])) {
                        $col->default($spec['defaults'][$c]); // production column default (e.g. isDelete = 0)
                    }
                }
            });
        }
        // Same uniqueness as production (one row per astrologer + service).
        DB::statement('CREATE UNIQUE INDEX uq_acs ON astrologer_consultation_services (astrologer_id, consultation_service_id)');
        DB::statement('CREATE UNIQUE INDEX uq_ap ON astrologer_pujas (astrologer_id, puja_id)');
        DB::statement('CREATE UNIQUE INDEX uq_ars ON astrologer_reiki_services (astrologer_id, reiki_service_id)');
        Schema::create('pages', function (Blueprint $t) { $t->id(); $t->string('title')->nullable(); $t->boolean('isActive')->default(1); });

        DB::table('astrologer_types')->insert([
            ['id' => 1, 'name' => 'Vedic Astrology', 'isActive' => 1],
            ['id' => 11, 'name' => 'Wristwatch Analysis', 'isActive' => 1],
            ['id' => 12, 'name' => 'Signature Analysis', 'isActive' => 1],
            ['id' => 30, 'name' => 'Retired Service', 'isActive' => 0],
        ]);
        DB::table('reiki_services')->insert([['id' => 1, 'title' => 'Reiki Healing', 'isActive' => 1], ['id' => 2, 'title' => 'Old Reiki', 'isActive' => 0]]);
        DB::table('pujas')->insert(['id' => 20, 'puja_title' => 'Navagraha Puja']);
        DB::table('skills')->insert(['id' => 1, 'name' => 'Vedic']);
        DB::table('languages')->insert(['id' => 1, 'languageName' => 'Hindi']);
        DB::table('astrologer_categories')->insert(['id' => 1, 'name' => 'Love']);
        foreach (['msg91AuthKey' => 'fake-sms-key', 'msg91SendOtpTemplateId' => '12345', 'professionTitle' => 'Astrologer', 'AppName' => 'Test'] as $n => $v) {
            DB::table('systemflag')->insert(['name' => $n, 'value' => $v]);
        }
    }

    private function form(array $over = []): array
    {
        return array_merge([
            'name' => 'Pandit Test', 'email' => 'pandit.test@example.com', 'contactNo' => '9811111111', 'countryCode' => '+91',
            'gender' => 'Male', 'birthDate' => '1980-01-01', 'dailyContribution' => '4', 'languageKnown' => [['id' => 1]],
            'astrologerCategoryId' => [['id' => 1]], 'astrologer_type' => [['id' => 1]], 'whatsappNo' => '9811111111',
            'aadharNo' => '123412341234', 'pancardNo' => 'ABCDE1234F', 'ifscCode' => 'SBIN0000001', 'bankBranch' => 'Main',
            'bankName' => 'SBI', 'accountNumber' => '1234567890',
            'services_json' => json_encode(['consultations' => [['consultation_service_id' => 11, 'price' => 10, 'duration' => 10, 'duration_unit' => 'Minutes']]]),
        ], $over);
    }

    private function register(array $form)
    {
        $res = app(AstrologerController::class)->addAstrologer(Request::create('/api/astrologer/add', 'POST', $form));
        return [$res->getStatusCode(), json_decode($res->getContent(), true)];
    }

    private function services(array $groups): string
    {
        return json_encode($groups);
    }

    private function assertNothingSaved(): void
    {
        $this->assertSame(0, DB::table('users')->count(), 'no user row');
        $this->assertSame(0, DB::table('astrologers')->count(), 'no astrologer row');
        $this->assertSame(0, DB::table('astrologer_consultation_services')->count());
    }

    // ================================================================== registration

    public function test_valid_registration_still_succeeds(): void
    {
        [$status, $body] = $this->register($this->form());
        $this->assertSame(200, $status, json_encode($body));
        $this->assertSame('Astrologer add sucessfully', $body['message']);
        $this->assertSame(1, DB::table('astrologers')->count());
        $this->assertSame([11], DB::table('astrologer_consultation_services')->pluck('consultation_service_id')->map(fn ($v) => (int) $v)->all());
    }

    public function test_todays_failure_same_consultation_twice_gets_a_clear_message(): void
    {
        $entry = ['consultation_service_id' => 11, 'price' => 10, 'duration' => 10, 'duration_unit' => 'Minutes'];
        [$status, $body] = $this->register($this->form(['services_json' => $this->services(['consultations' => [$entry, $entry]])]));

        $this->assertSame(400, $status);
        $this->assertSame(false, $body['success']);
        $this->assertSame('DUPLICATE_SERVICE', $body['error_code']);
        $this->assertSame('You selected "Wristwatch Analysis" twice. Please remove one and try again.', $body['message']);
        $this->assertSame('"Wristwatch Analysis" is selected more than once.', $body['errors']['services.consultations']);
        $this->assertStringNotContainsString('SQLSTATE', json_encode($body));
        $this->assertNothingSaved();
    }

    public function test_october_failure_same_puja_twice_gets_a_clear_message(): void
    {
        $p = ['puja_id' => 20, 'price' => 500, 'duration' => 60];
        [$status, $body] = $this->register($this->form(['services_json' => $this->services(['pujas' => [$p, $p]])]));
        $this->assertSame([400, 'DUPLICATE_SERVICE', 'You selected "Navagraha Puja" twice. Please remove one and try again.'], [$status, $body['error_code'], $body['message']]);
        $this->assertNothingSaved();
    }

    public function test_every_service_problem_has_its_own_message(): void
    {
        $c = fn (array $over) => ['consultations' => [array_merge(['consultation_service_id' => 11, 'price' => 10, 'duration' => 10], $over)]];
        $cases = [
            'unknown service' => [$this->services($c(['consultation_service_id' => 999])), 'SERVICE_NOT_AVAILABLE', '"#999" is no longer available. Please choose another consultation service.'],
            'inactive service' => [$this->services($c(['consultation_service_id' => 30])), 'SERVICE_NOT_AVAILABLE', '"Retired Service" is no longer available. Please choose another consultation service.'],
            'inactive reiki' => [$this->services(['reiki' => [['reiki_service_id' => 2, 'price' => 100]]]), 'SERVICE_NOT_AVAILABLE', '"Old Reiki" is no longer available. Please choose another Reiki service.'],
            'missing id' => [$this->services(['consultations' => [['price' => 10]]]), 'SERVICES_INVALID', 'One of your selected consultation services is missing. Please select your services again.'],
            'not json' => ['{bad json', 'SERVICES_INVALID', 'Your selected services could not be read. Please select your services again.'],
            'price missing' => [$this->services($c(['price' => null])), 'SERVICE_PRICE_MISSING', 'Please enter a valid price for "Wristwatch Analysis".'],
            'price text' => [$this->services($c(['price' => 'abc'])), 'SERVICE_PRICE_MISSING', 'Please enter a valid price for "Wristwatch Analysis".'],
            'price negative' => [$this->services($c(['price' => -5])), 'SERVICE_PRICE_MISSING', 'Please enter a valid price for "Wristwatch Analysis".'],
            'price too large' => [$this->services($c(['price' => 1000000])), 'SERVICE_PRICE_MISSING', 'Please enter a valid price for "Wristwatch Analysis".'],
            'duration zero' => [$this->services($c(['duration' => 0])), 'SERVICE_DURATION_INVALID', 'Please enter a valid duration for "Wristwatch Analysis".'],
            'duration decimal' => [$this->services($c(['duration' => '1.5'])), 'SERVICE_DURATION_INVALID', 'Please enter a valid duration for "Wristwatch Analysis".'],
        ];
        foreach ($cases as $label => [$json, $code, $message]) {
            [$status, $body] = $this->register($this->form(['services_json' => $json]));
            $this->assertSame([400, $code, $message], [$status, $body['error_code'] ?? null, $body['message'] ?? null], $label);
        }
        $this->assertNothingSaved();

        // allowed: price 0, no duration, several different services
        [$status] = $this->register($this->form(['services_json' => $this->services(['consultations' => [
            ['consultation_service_id' => 11, 'price' => 0], ['consultation_service_id' => 12, 'price' => 20, 'duration' => 15]]])]));
        $this->assertSame(200, $status);
    }

    public function test_form_field_errors_are_readable_and_keep_the_old_error_map(): void
    {
        [$status, $body] = $this->register($this->form(['pancardNo' => null]));
        $this->assertSame([400, 'FIELD_REQUIRED', 'Please enter your PAN card number.'], [$status, $body['error_code'], $body['message']]);
        $this->assertSame('Please enter your PAN card number.', $body['errors']['pancardNo']);
        $this->assertSame('Please enter your PAN card number.', $body['error']['pancardNo'], 'legacy "error" map kept for current apps');

        [, $body] = $this->register($this->form(['contactNo' => '98111111112']));
        $this->assertSame(['FIELD_INVALID', 'Please enter a valid 10-digit mobile number.'], [$body['error_code'], $body['message']]);

        [, $body] = $this->register($this->form(['astrologer_type' => null]));
        $this->assertSame('Please select at least one astrologer type.', $body['message']);
        $this->assertNothingSaved();

        // already registered email / mobile
        $this->register($this->form());
        [, $body] = $this->register($this->form(['contactNo' => '9822222222']));
        $this->assertSame(['EMAIL_ALREADY_REGISTERED', 'This email is already registered. Use another email or log in.'], [$body['error_code'], $body['message']]);
        [, $body] = $this->register($this->form(['email' => 'other@example.com']));
        $this->assertSame(['MOBILE_ALREADY_REGISTERED', 'This mobile number is already registered. Please log in instead.'], [$body['error_code'], $body['message']]);
        $this->assertSame(1, DB::table('astrologers')->count());
    }

    public function test_unexpected_error_hides_technical_details_and_gives_a_reference(): void
    {
        DB::statement("CREATE TRIGGER fail_roles BEFORE INSERT ON user_roles BEGIN SELECT RAISE(ABORT, 'simulated database failure'); END;");
        Log::spy();
        [$status, $body] = $this->register($this->form());

        $this->assertSame([500, 'SERVER_ERROR'], [$status, $body['error_code']]);
        $this->assertMatchesRegularExpression('/^Something went wrong on our side\. Please try again in a few minutes\. \(Ref: [A-Z0-9]{6}\)$/', $body['message']);
        $this->assertSame(6, strlen($body['reference']));
        $this->assertStringNotContainsString('simulated database failure', json_encode($body));
        $this->assertStringNotContainsString('SQLSTATE', json_encode($body));
        Log::shouldHaveReceived('error')->withArgs(fn ($msg, $ctx) => $msg === 'Astrologer registration failed' && $ctx['ref'] === $body['reference'] && str_contains($ctx['error'], 'simulated database failure'));
        $this->assertNothingSaved();
    }

    // ================================================================== OTP (sign-up)

    private function otp(array $over = [])
    {
        return $this->postJson('/api/checkContactNoExistForUser', array_merge(['contactNo' => '9833333333', 'countryCode' => '+91', 'fromApp' => 'astrologer', 'type' => 'register'], $over));
    }

    public function test_otp_sent_successfully_keeps_the_existing_response(): void
    {
        Http::fake(['*fast2sms.com*' => Http::response(['return' => true, 'request_id' => 'x'], 200)]);
        $this->otp()->assertOk()->assertJsonPath('message', 'Contact Number is Not Registered')->assertJsonPath('status', 200);
        Http::assertSentCount(1);
    }

    public function test_otp_failures_have_clear_messages(): void
    {
        Log::spy();
        // provider refuses (e.g. low balance): friendly message, provider reason only in the log
        Http::fake(['*fast2sms.com*' => Http::response(['return' => false, 'status_code' => 412, 'message' => 'Insufficient balance'], 200)]);
        $res = $this->otp()->assertStatus(400)->assertJsonPath('error_code', 'OTP_SEND_FAILED')
            ->assertJsonPath('message', "We couldn't send the OTP right now. Please try again in a few minutes.");
        $this->assertArrayNotHasKey('data', $res->json(), 'provider response no longer sent to the app');
        Log::shouldHaveReceived('warning')->withArgs(fn ($msg, $ctx = []) => $msg === 'OTP SMS rejected by gateway' && ($ctx['gateway_message'] ?? null) === 'Insufficient balance' && ($ctx['gateway_status_code'] ?? null) === 412);

        // resend limit
        $this->otp()->assertStatus(429)->assertJsonPath('error_code', 'OTP_SEND_LIMIT')->assertJsonPath('message', 'Please wait 30 seconds before requesting another OTP.');

        // non-Indian number: refused before any SMS is attempted
        Http::fake(); // record only
        $this->otp(['contactNo' => '2025550123', 'countryCode' => '+1'])->assertStatus(400)->assertJsonPath('error_code', 'OTP_SMS_UNSUPPORTED_COUNTRY')
            ->assertJsonPath('message', 'OTP by SMS is available for Indian mobile numbers only.');
    }

    public function test_otp_network_error_and_missing_configuration(): void
    {
        Http::fake(['*fast2sms.com*' => fn () => throw new ConnectionException('timed out')]);
        $res = $this->otp()->assertStatus(400)->assertJsonPath('error_code', 'OTP_SEND_FAILED');
        $this->assertArrayNotHasKey('error', $res->json(), 'cURL text no longer sent to the app');

        DB::table('systemflag')->where('name', 'msg91AuthKey')->update(['value' => '']);
        $this->otp(['contactNo' => '9844444444'])->assertStatus(400)->assertJsonPath('error_code', 'OTP_SEND_FAILED');
    }

    public function test_otp_already_registered_mobile_has_a_code(): void
    {
        $this->register($this->form());
        Http::fake();
        $this->otp(['contactNo' => '9811111111'])->assertStatus(400)->assertJsonPath('error_code', 'MOBILE_ALREADY_REGISTERED')
            ->assertJsonPath('message', 'This Mobile number is already registered');
        Http::assertNothingSent();
    }

    public function test_resend_otp_failures(): void
    {
        Http::fake(['*fast2sms.com*' => Http::response(['return' => false, 'message' => 'DLT template not approved'], 200)]);
        $this->postJson('/api/resendOtp', ['contactNo' => '9855555555'])->assertStatus(400)->assertJsonPath('error_code', 'OTP_SEND_FAILED');
        $this->postJson('/api/resendOtp', [])->assertStatus(400)->assertJsonPath('error_code', 'FIELD_REQUIRED')->assertJsonPath('message', 'Please enter your mobile number.');
    }
}
