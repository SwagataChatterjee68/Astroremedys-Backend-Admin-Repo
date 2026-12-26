<?php

namespace Tests\Feature;

use App\Jobs\ProcessAiReadingJob;
use App\Models\User;
use App\Models\UserModel\AiReadingOrder;
use App\Services\AiVisionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class AiReadingReportTest extends TestCase
{
    private string $publicDir;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Creates tables: only ever run against the in-memory database.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        config(['cache.default' => 'array', 'filesystems.r2_enabled' => false]);
        Http::fake();

        $this->publicDir = sys_get_temp_dir() . '/ai_reading_' . uniqid();
        File::makeDirectory($this->publicDir . '/storage/uploads/ai_reading', 0775, true);
        $this->app->usePublicPath($this->publicDir);

        $tables = [
            'users' => ['name', 'contactNo', 'gender', 'birthDate', 'birthPlace', 'countryCode', 'deleted_at'],
            'systemflag' => ['name', 'value'],
            'pages' => ['isActive'],
            'ai_reading_orders' => ['reading_type', 'right_hand_image', 'left_hand_image', 'face_image', 'amount', 'wallet_transaction_id', 'status', 'ai_response_json', 'pdf_url', 'failure_reason'],
            'wallettransaction' => ['userId', 'amount', 'isCredit', 'transactionType', 'transactionId', 'orderId'],
            'wallet_ledger' => ['user_id', 'transaction_ref', 'transaction_type', 'direction', 'funding_source', 'amount', 'balance_before', 'balance_after', 'service_type', 'reference_id', 'description'],
        ];
        foreach ($tables as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach ($columns as $column) {
                    $t->text($column)->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::table('ai_reading_orders', fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->default(1));
        Schema::create('user_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('userId');
            foreach (['amount', 'customer_funded_balance', 'cashback_balance', 'pending_cashback_recovery'] as $column) {
                $t->decimal($column, 12, 2)->default(0);
            }
            $t->unsignedBigInteger('modifiedBy')->nullable();
            $t->timestamps();
        });

        $this->user = User::create(['name' => 'Asha', 'contactNo' => '9800000001']);
        DB::table('user_wallets')->insert(['userId' => 1, 'amount' => 10, 'customer_funded_balance' => 10]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicDir);
        parent::tearDown();
    }

    private function order(array $values = []): AiReadingOrder
    {
        // Like a phone camera: many pixels with noise, several MB
        $path = 'storage/uploads/ai_reading/face.jpg';
        $image = imagecreatetruecolor(2400, 3200);
        for ($i = 0; $i < 60000; $i++) {
            imagefilledrectangle($image, $x = random_int(0, 2400), $y = random_int(0, 3200), $x + 30, $y + 30, random_int(0, 0xFFFFFF));
        }
        imagejpeg($image, $this->publicDir . '/' . $path, 95);

        return AiReadingOrder::create($values + ['user_id' => 1, 'reading_type' => 'face', 'face_image' => $path, 'amount' => 151, 'status' => 'processing']);
    }

    private function age(AiReadingOrder $order, int $minutes): void
    {
        DB::table('ai_reading_orders')->where('id', $order->id)->update(['updated_at' => now()->subMinutes($minutes)]);
    }

    private function vision(int $times)
    {
        $mock = Mockery::mock(AiVisionService::class);
        $mock->shouldReceive('analyzeFace')->times($times)->andReturn([
            'is_valid_face' => true, 'face_overview' => 'Calm and clear – तेज', 'vedic_remedies' => ['Chant daily'],
        ]);

        return $mock;
    }

    private function balance(): float
    {
        return (float) DB::table('user_wallets')->value('amount');
    }

    public function test_report_pdf_is_small_even_with_a_large_photo(): void
    {
        $order = $this->order();
        $photo = filesize($this->publicDir . '/' . $order->face_image);
        $this->assertGreaterThan(1500000, $photo);

        (new ProcessAiReadingJob($order->id))->handle($this->vision(1));

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $file = $this->publicDir . '/storage/reports/' . basename($order->pdf_url);
        $this->assertStringStartsWith('%PDF', file_get_contents($file));
        $this->assertLessThan(700000, filesize($file));
        $this->assertSame($photo, filesize($this->publicDir . '/' . $order->face_image), 'the original photo must not change');
        if ($copy = getenv('KEEP_PDF')) {
            copy($file, $copy);
        }
    }

    public function test_stopped_report_is_restarted_without_a_second_analysis(): void
    {
        Bus::fake();
        $order = $this->order(['ai_response_json' => ['face_overview' => 'Saved']]);
        $url = '/api/ai-reading/order-status/' . $order->id;

        $this->actingAs($this->user, 'api')->getJson($url)->assertOk();
        Bus::assertNotDispatchedAfterResponse(ProcessAiReadingJob::class); // still running normally

        $this->age($order, 6);
        $this->getJson($url)->assertOk()->assertJson(['order_status' => 'processing']);
        $this->getJson('/api/ai-reading/user-reports')->assertOk();
        Bus::assertDispatchedAfterResponseTimes(ProcessAiReadingJob::class, 1);

        (new ProcessAiReadingJob($order->id))->handle($this->vision(0));
        $this->assertSame('completed', $order->refresh()->status);
        $this->assertSame(10.0, $this->balance());
    }

    public function test_report_that_never_finishes_is_refunded_exactly_once(): void
    {
        Bus::fake();
        $order = $this->order();
        for ($i = 0; $i < 4; $i++) {
            $this->age($order, 6);
            $this->actingAs($this->user, 'api')->getJson('/api/ai-reading/user-reports')->assertOk();
        }
        Bus::assertDispatchedAfterResponseTimes(ProcessAiReadingJob::class, 2);
        $this->assertSame('failed', $order->refresh()->status);
        $this->assertSame(161.0, $this->balance());

        // Regenerated by an admin and failing again: already refunded
        $order->update(['status' => 'processing']);
        Cache::put('ai_reading_restarts:' . $order->id, 2);
        $this->age($order, 6);
        $this->getJson('/api/ai-reading/order-status/' . $order->id)->assertOk()->assertJson(['order_status' => 'failed']);
        $this->assertSame(161.0, $this->balance());
        $this->assertSame(1, DB::table('wallettransaction')->count());
    }
}
