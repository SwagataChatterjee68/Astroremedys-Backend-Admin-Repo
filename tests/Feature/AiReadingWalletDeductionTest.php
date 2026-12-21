<?php

namespace Tests\Feature;

use App\Jobs\ProcessAiReadingJob;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiReadingWalletDeductionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('wallet_ledger');
        Schema::dropIfExists('wallettransaction');
        Schema::dropIfExists('ai_reading_orders');
        Schema::dropIfExists('user_wallets');
        Schema::dropIfExists('systemflag');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('contactNo')->nullable();
            $table->timestamps();
        });

        Schema::create('systemflag', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('value')->nullable();
            $table->timestamps();
        });

        Schema::create('user_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('customer_funded_balance', 12, 2)->default(0);
            $table->decimal('cashback_balance', 12, 2)->default(0);
            $table->decimal('pending_cashback_recovery', 12, 2)->default(0);
            $table->unsignedBigInteger('modifiedBy')->nullable();
            $table->timestamps();
        });

        Schema::create('wallettransaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId');
            $table->decimal('amount', 12, 2);
            $table->tinyInteger('isCredit')->default(0);
            $table->string('transactionType')->nullable();
            $table->timestamps();
        });

        Schema::create('wallet_ledger', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('transaction_ref')->unique();
            $table->string('transaction_type');
            $table->string('direction');
            $table->string('funding_source');
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_before', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('service_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_reading_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('reading_type');
            $table->string('right_hand_image')->nullable();
            $table->string('left_hand_image')->nullable();
            $table->string('face_image')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->unsignedBigInteger('wallet_transaction_id')->nullable();
            $table->string('status')->default('processing');
            $table->timestamps();
        });
    }

    public function test_palm_reading_deducts_split_wallet_and_writes_wallet_ledger(): void
    {
        Bus::fake();

        $user = User::create(['id' => 490, 'name' => 'Test Customer', 'contactNo' => '9999999901']);

        DB::table('systemflag')->insert([
            ['name' => 'isPalmReadingActive', 'value' => '1'],
            ['name' => 'isFaceReadingActive', 'value' => '1'],
            ['name' => 'palmReadingPrice', 'value' => '99'],
            ['name' => 'faceReadingPrice', 'value' => '151'],
        ]);

        DB::table('user_wallets')->insert([
            'userId' => $user->id,
            'amount' => 240,
            'customer_funded_balance' => 200.00,
            'cashback_balance' => 40.00,
            'pending_cashback_recovery' => 0.00,
        ]);

        $response = $this->actingAs($user, 'api')->post('/api/ai-reading/create-order', [
            'reading_type' => 'palm',
            'amount' => 0, // Must be ignored in favor of SystemFlag 99
            'right_hand_image' => UploadedFile::fake()->image('right.jpg'),
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 200,
                'wallet_balance' => 141.0,
            ]);

        $orderId = $response->json('order_id');
        Bus::assertDispatched(ProcessAiReadingJob::class);

        $wallet = DB::table('user_wallets')->where('userId', $user->id)->first();
        $this->assertEquals(141.00, (float) $wallet->amount);
        $this->assertEquals(141.00, (float) $wallet->customer_funded_balance);
        $this->assertEquals(0.00, (float) $wallet->cashback_balance);

        $ledgerRows = DB::table('wallet_ledger')
            ->where('user_id', $user->id)
            ->where('service_type', 'ai_reading')
            ->where('reference_id', $orderId)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $ledgerRows);
        $this->assertSame('cashback', $ledgerRows[0]->funding_source);
        $this->assertEquals(40.00, (float) $ledgerRows[0]->amount);
        $this->assertSame('customer', $ledgerRows[1]->funding_source);
        $this->assertEquals(59.00, (float) $ledgerRows[1]->amount);

        // Clean up uploaded fake image
        $order = DB::table('ai_reading_orders')->where('id', $orderId)->first();
        if ($order && $order->right_hand_image && file_exists(public_path($order->right_hand_image))) {
            @unlink(public_path($order->right_hand_image));
        }

        // Subsequent ₹151 face reading should be rejected since remaining balance is ₹141
        $faceResp = $this->actingAs($user, 'api')->post('/api/ai-reading/create-order', [
            'reading_type' => 'face',
            'face_image' => UploadedFile::fake()->image('face.jpg'),
        ]);

        $faceResp->assertStatus(400)
            ->assertJson([
                'status' => 400,
                'message' => 'Insufficient wallet balance',
                'required_amount' => 151.0,
                'wallet_balance' => 141.0,
            ]);
    }
}

