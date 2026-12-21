<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_wallets')) {
            Schema::table('user_wallets', function (Blueprint $table) {
                if (!Schema::hasColumn('user_wallets', 'customer_funded_balance')) {
                    $table->decimal('customer_funded_balance', 12, 2)->default(0)->after('amount');
                }
                if (!Schema::hasColumn('user_wallets', 'cashback_balance')) {
                    $table->decimal('cashback_balance', 12, 2)->default(0)->after('customer_funded_balance');
                }
                if (!Schema::hasColumn('user_wallets', 'pending_cashback_recovery')) {
                    $table->decimal('pending_cashback_recovery', 12, 2)->default(0)->after('cashback_balance');
                }
            });

            DB::statement('UPDATE user_wallets SET customer_funded_balance = COALESCE(amount, 0), cashback_balance = 0 WHERE customer_funded_balance = 0 AND cashback_balance = 0 AND COALESCE(amount, 0) > 0');
        }

        if (!Schema::hasTable('wallet_ledger')) {
            Schema::create('wallet_ledger', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('transaction_ref', 128)->unique();
                $table->string('transaction_type', 64)->index();
                $table->string('direction', 16); // credit | debit
                $table->string('funding_source', 32); // customer | cashback
                $table->decimal('amount', 12, 2);
                $table->decimal('balance_before', 12, 2);
                $table->decimal('balance_after', 12, 2);
                $table->string('service_type', 64)->nullable()->index();
                $table->unsignedBigInteger('reference_id')->nullable()->index();
                $table->string('description', 255)->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at'], 'wallet_ledger_user_created_idx');
            });
        }

        if (!Schema::hasTable('cashback_transactions')) {
            Schema::create('cashback_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('service_type', 64)->index();
                $table->unsignedBigInteger('reference_id')->index();
                $table->decimal('eligible_amount', 12, 2);
                $table->decimal('cashback_percentage', 5, 2);
                $table->decimal('cashback_amount', 12, 2);
                $table->decimal('reversed_amount', 12, 2)->default(0);
                $table->string('status', 32)->default('credited')->index(); // credited | partially_reversed | reversed
                $table->string('idempotency_key', 128)->unique();
                $table->timestamp('credited_at')->nullable();
                $table->timestamp('reversed_at')->nullable();
                $table->timestamps();

                $table->index(['service_type', 'reference_id'], 'cashback_tx_service_ref_idx');
            });
        }

        if (!Schema::hasTable('cashback_settings')) {
            Schema::create('cashback_settings', function (Blueprint $table) {
                $table->id();
                $table->string('service_key', 64)->unique();
                $table->string('service_label', 128);
                $table->boolean('is_enabled')->default(false);
                $table->decimal('percentage', 5, 2)->default(20.00);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });

            $now = now();
            DB::table('cashback_settings')->insert([
                ['service_key' => 'astro_shop', 'service_label' => 'Astro Shop', 'is_enabled' => false, 'percentage' => 20.00, 'created_at' => $now, 'updated_at' => $now],
                ['service_key' => 'puja', 'service_label' => 'Puja', 'is_enabled' => false, 'percentage' => 20.00, 'created_at' => $now, 'updated_at' => $now],
                ['service_key' => 'reiki', 'service_label' => 'Expert Reiki', 'is_enabled' => false, 'percentage' => 20.00, 'created_at' => $now, 'updated_at' => $now],
                ['service_key' => 'consultation', 'service_label' => 'Consultation with Expert', 'is_enabled' => false, 'percentage' => 20.00, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (!Schema::hasTable('cashback_setting_audits')) {
            Schema::create('cashback_setting_audits', function (Blueprint $table) {
                $table->id();
                $table->string('service_key', 64)->index();
                $table->boolean('old_enabled')->nullable();
                $table->boolean('new_enabled');
                $table->decimal('old_percentage', 5, 2)->nullable();
                $table->decimal('new_percentage', 5, 2);
                $table->unsignedBigInteger('changed_by')->nullable();
                $table->string('changed_by_name', 128)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cashback_setting_audits');
        Schema::dropIfExists('cashback_settings');
        Schema::dropIfExists('cashback_transactions');
        Schema::dropIfExists('wallet_ledger');

        if (Schema::hasTable('user_wallets')) {
            Schema::table('user_wallets', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('user_wallets', 'customer_funded_balance') ? 'customer_funded_balance' : null,
                    Schema::hasColumn('user_wallets', 'cashback_balance') ? 'cashback_balance' : null,
                    Schema::hasColumn('user_wallets', 'pending_cashback_recovery') ? 'pending_cashback_recovery' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

