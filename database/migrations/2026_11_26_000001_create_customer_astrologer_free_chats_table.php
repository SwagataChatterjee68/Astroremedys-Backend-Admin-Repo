<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per customer + astrologer pair whose 5-minute free chat has been used.
 * Rows are never deleted or reset. Not back-filled from old chats.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customer_astrologer_free_chats')) {
            return;
        }

        Schema::create('customer_astrologer_free_chats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');          // customer users.id
            $table->unsignedBigInteger('astrologer_id');    // astrologers.id
            $table->unsignedBigInteger('chat_request_id')->nullable(); // chatrequest.id that used the trial
            $table->dateTime('used_at');
            $table->timestamps();

            $table->unique(['user_id', 'astrologer_id'], 'cafc_user_astrologer_unique');
            $table->index('chat_request_id', 'cafc_chat_request_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_astrologer_free_chats');
    }
};
