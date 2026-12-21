<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('chats')) {
            Schema::table('chats', function (Blueprint $table) {
                if (!Schema::hasColumn('chats', 'conversation_id')) {
                    $table->string('conversation_id', 120)->nullable()->after('receiverId')->index('chats_conversation_id_idx');
                }
                if (!Schema::hasColumn('chats', 'chat_request_id')) {
                    $table->unsignedBigInteger('chat_request_id')->nullable()->after('conversation_id')->index('chats_chat_request_id_idx');
                }
                if (!Schema::hasColumn('chats', 'is_intro')) {
                    $table->boolean('is_intro')->default(false)->after('type');
                }
                if (!Schema::hasColumn('chats', 'intro_key')) {
                    $table->string('intro_key', 100)->nullable()->after('is_intro')->unique('chats_intro_key_unique');
                }
            });
        }

        if (Schema::hasTable('intakeform')) {
            Schema::table('intakeform', function (Blueprint $table) {
                if (!Schema::hasColumn('intakeform', 'conversation_id')) {
                    $table->string('conversation_id', 120)->nullable()->after('userId')->index('intakeform_conversation_id_idx');
                }
                if (!Schema::hasColumn('intakeform', 'chat_request_id')) {
                    $table->unsignedBigInteger('chat_request_id')->nullable()->after('conversation_id')->index('intakeform_chat_request_id_idx');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chats')) {
            Schema::table('chats', function (Blueprint $table) {
                foreach (['chats_intro_key_unique', 'chats_chat_request_id_idx', 'chats_conversation_id_idx'] as $idx) {
                    try {
                        $table->dropIndex($idx);
                    } catch (\Throwable $e) {
                    }
                }
                foreach (['intro_key', 'is_intro', 'chat_request_id', 'conversation_id'] as $col) {
                    if (Schema::hasColumn('chats', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('intakeform')) {
            Schema::table('intakeform', function (Blueprint $table) {
                foreach (['intakeform_chat_request_id_idx', 'intakeform_conversation_id_idx'] as $idx) {
                    try {
                        $table->dropIndex($idx);
                    } catch (\Throwable $e) {
                    }
                }
                foreach (['chat_request_id', 'conversation_id'] as $col) {
                    if (Schema::hasColumn('intakeform', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

