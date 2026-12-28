<?php

namespace Tests\Feature;

use App\Http\Controllers\API\User\KundaliController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The Ashtakavarga answer has the tables that the app and website show, whichever provider answers. */
class AshtakvargaTableTest extends TestCase
{
    private const SIGNS = ['aries', 'taurus', 'gemini', 'cancer', 'leo', 'virgo', 'libra', 'scorpio', 'sagittarius', 'capricorn', 'aquarius', 'pisces'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'services.jyotisham.api_key' => 'test']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        foreach (['kundalis' => ['birthDate', 'birthTime', 'latitude', 'longitude', 'timezone'], 'systemflag' => ['name', 'value']] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $c) {
                    $t->string($c)->nullable();
                }
                $t->timestamps();
            });
        }
        DB::table('systemflag')->insert(array_map(fn ($name) => ['name' => $name, 'value' => 'test'], ['jyotishamAPI', 'astrologyApiToken', 'astrologyApiUserId', 'astrologyApiKey', 'astrologyAPI']));
        DB::table('kundalis')->insert(['id' => 7, 'birthDate' => '2002-11-21', 'birthTime' => '20:30:00', 'latitude' => '22.5', 'longitude' => '88.2', 'timezone' => '5.5']);
        config(['services.astrologyapi.token' => 'test', 'services.astrology_api.token' => 'test']);
    }

    private function answer(array $providers, array $extra = []): array
    {
        Http::preventStrayRequests();
        Http::fake(fn ($request) => $providers[basename(strtok($request->url(), '?'))] ?? Http::response('', 500));

        // The language is part of the session key: answers must not be shared between tests.
        return json_decode(app(KundaliController::class)->getAstakvargaKundali(new Request(['id' => 7, 'language' => $this->name()] + $extra))->content(), true);
    }

    private function bySign(array $signs): array
    {
        $points = [];
        foreach ($signs as $i => $sign) {
            $points[$sign] = ['sun' => $i, 'moon' => 1, 'mars' => 1, 'mercury' => 1, 'jupiter' => 1, 'venus' => 1, 'saturn' => 2, 'ascendant' => 0, 'total' => $i + 7];
        }

        return ['ashtak_points' => $points];
    }

    public function test_points_by_sign_become_the_table_the_app_shows(): void
    {
        $data = $this->answer([
            'sarvashtak' => Http::response($this->bySign(self::SIGNS)),
            'binnashtakvarga' => Http::response(['status' => 200, 'response' => ['sun' => range(0, 11), 'ascendant' => range(0, 11), 'Total' => range(0, 11)]]),
        ]);

        $table = $data['ashtakvarga']['response'];
        $this->assertSame(['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'], $table['ashtakvarga_order']);
        $this->assertCount(7, $table['ashtakvarga_points']);
        $this->assertSame(range(0, 11), $table['ashtakvarga_points'][0]);
        $this->assertSame(array_fill(0, 12, 2), $table['ashtakvarga_points'][6]);
        $this->assertSame(range(7, 18), $table['ashtakvarga_total']);
        $this->assertArrayHasKey('ashtak_points', $table); // the PDF report uses it
        $this->assertSame(['Ascendant' => range(0, 11), 'Sun' => range(0, 11), 'Total' => range(0, 11)], $data['binnashtakvarga']['response']);
    }

    public function test_the_first_table_is_shown_when_the_second_is_unavailable(): void
    {
        $data = $this->answer(['sarvashtak' => Http::response($this->bySign(self::SIGNS))]);

        $this->assertSame(200, $data['status']);
        $this->assertCount(7, $data['ashtakvarga']['response']['ashtakvarga_points']);
        $this->assertSame([], $data['binnashtakvarga']['response']);
    }

    public function test_incomplete_points_are_not_filled_with_zeros(): void
    {
        $data = $this->answer(['sarvashtak' => Http::response($this->bySign(['aries']))]);

        $this->assertArrayNotHasKey('ashtakvarga_points', $data['ashtakvarga']['response']);
    }
}
