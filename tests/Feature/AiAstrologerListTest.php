<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The home screen's AI list is answered without the server calling itself. */
class AiAstrologerListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');
        foreach ([
            'systemflag' => ['name', 'value'], 'astro_ai_banners' => ['image_url', 'image', 'is_active', 'display_order'],
            'aiastrologers' => ['name', 'image', 'primary_skill', 'all_skills', 'astrologerCategoryId', 'chat_charge', 'type', 'is_active', 'slug'],
            'skills' => ['name'], 'astrologer_categories' => ['name'], 'user_wallets' => ['userId', 'amount'],
        ] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $c) {
                    $t->string($c)->nullable();
                }
                $t->timestamps();
            });
        }
        DB::table('systemflag')->insert([['name' => 'currencySymbol', 'value' => '₹'], ['name' => 'FirstFreeChat', 'value' => '0']]);
        DB::table('aiastrologers')->insert(['name' => 'Astro AI', 'primary_skill' => '1', 'all_skills' => '1', 'astrologerCategoryId' => '1']);
        Http::fake();
    }

    public function test_list_is_returned_without_any_http_call(): void
    {
        $response = app(\App\Http\Controllers\API\AiAstrologer\ApiAiAstrologerController::class)->aiAstrologerList();
        $this->assertSame(200, $response->status(), $response->content());
        $this->assertSame('Astro AI', $response->getData(true)['recordList'][0]['name']);
        $this->assertSame('₹', $response->getData(true)['currency']['value']);
        Http::assertNothingSent();
    }

    public function test_a_failure_is_a_plain_json_error(): void
    {
        Schema::drop('aiastrologers');
        $response = app(\App\Http\Controllers\API\AiAstrologer\ApiAiAstrologerController::class)->aiAstrologerList();
        $this->assertSame(500, $response->status());
        $this->assertStringNotContainsString('SQL', $response->content());
    }
}
