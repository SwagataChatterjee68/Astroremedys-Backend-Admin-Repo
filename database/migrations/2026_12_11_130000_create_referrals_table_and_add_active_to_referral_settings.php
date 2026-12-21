<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('referral_settings') && !Schema::hasColumn('referral_settings', 'is_active')) {
            Schema::table('referral_settings', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('max_user_limit');
            });
        }

        if (!Schema::hasTable('referrals')) {
            Schema::create('referrals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('referrer_user_id');
                $table->unsignedBigInteger('referred_user_id');
                $table->string('referral_code', 64);
                $table->string('status', 32)->default('pending');
                $table->decimal('reward_amount', 10, 2)->default(0);
                $table->unsignedBigInteger('wallet_transaction_id')->nullable();
                $table->string('wallet_ledger_ref', 100)->nullable();
                $table->timestamp('credited_at')->nullable();
                $table->string('failure_reason', 255)->nullable();
                $table->timestamps();

                $table->unique('referred_user_id', 'referrals_referred_user_unique');
                $table->unique('wallet_ledger_ref', 'referrals_wallet_ledger_ref_unique');
                $table->index(['referrer_user_id', 'status'], 'referrals_referrer_status_idx');
                $table->index('referral_code', 'referrals_code_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');

        if (Schema::hasTable('referral_settings') && Schema::hasColumn('referral_settings', 'is_active')) {
            Schema::table('referral_settings', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};

