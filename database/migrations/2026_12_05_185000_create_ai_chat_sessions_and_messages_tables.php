<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ai_chat_sessions')) {
            Schema::create('ai_chat_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 100)->unique();
                $table->string('session_version', 64);
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('ai_astrologer_id')->index();
                $table->decimal('rate_per_minute', 10, 2)->default(0);
                $table->decimal('initial_wallet', 10, 2)->default(0);
                $table->unsignedInteger('max_seconds')->default(0);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->string('status', 32)->default('active')->index();
                $table->string('termination_reason', 64)->nullable();
                $table->unsignedInteger('billable_seconds')->default(0);
                $table->decimal('deduction', 10, 2)->default(0);
                $table->unsignedBigInteger('history_id')->nullable()->index();
                $table->boolean('is_read_only')->default(false);
                $table->timestamps();

                $table->index(['user_id', 'ai_astrologer_id', 'status'], 'ai_chat_sessions_user_astro_status_idx');
                $table->index(['user_id', 'created_at'], 'ai_chat_sessions_user_created_idx');
            });
        }

        if (!Schema::hasTable('ai_chat_messages')) {
            Schema::create('ai_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 100)->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('ai_astrologer_id')->index();
                $table->string('sender_type', 16); // 'customer' | 'ai'
                $table->longText('message');
                $table->unsignedInteger('sequence_no')->default(1);
                $table->string('status', 32)->default('sent'); // 'sent' | 'completed' | 'failed'
                $table->string('idempotency_key', 128)->nullable();
                $table->string('provider', 64)->nullable();
                $table->string('model', 128)->nullable();
                $table->unsignedInteger('prompt_tokens')->nullable();
                $table->unsignedInteger('output_tokens')->nullable();
                $table->unsignedInteger('total_tokens')->nullable();
                $table->timestamps();

                $table->index(['session_id', 'sequence_no'], 'ai_chat_messages_session_seq_idx');
                $table->unique(
                    ['user_id', 'ai_astrologer_id', 'session_id', 'sender_type', 'idempotency_key'],
                    'ai_chat_messages_idempotency_unique'
                );
            });
        }

        if (Schema::hasTable('ai_chat_histories')) {
            Schema::table('ai_chat_histories', function (Blueprint $table) {
                if (!Schema::hasColumn('ai_chat_histories', 'session_id')) {
                    $table->string('session_id', 100)->nullable()->index()->after('ai_astrologer_id');
                }
                if (!Schema::hasColumn('ai_chat_histories', 'session_status')) {
                    $table->string('session_status', 32)->nullable()->after('deduction');
                }
                if (!Schema::hasColumn('ai_chat_histories', 'termination_reason')) {
                    $table->string('termination_reason', 64)->nullable()->after('session_status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ai_chat_histories')) {
            Schema::table('ai_chat_histories', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('ai_chat_histories', 'session_id') ? 'session_id' : null,
                    Schema::hasColumn('ai_chat_histories', 'session_status') ? 'session_status' : null,
                    Schema::hasColumn('ai_chat_histories', 'termination_reason') ? 'termination_reason' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('ai_chat_messages');
        Schema::dropIfExists('ai_chat_sessions');
    }
};

