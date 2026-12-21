<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('consultation_call_attempts')) {
            Schema::create('consultation_call_attempts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id')->index();
                $table->unsignedInteger('attempt_number')->default(1);
                $table->string('channel_name')->index();
                $table->string('call_type', 20)->default('video'); // audio, video
                $table->string('status', 30)->default('ringing'); // ringing, accepted, rejected, unanswered, connected, ended, failed
                $table->timestamp('initiated_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('customer_joined_at')->nullable();
                $table->timestamp('astrologer_joined_at')->nullable();
                $table->timestamp('connected_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->string('end_reason')->nullable(); // normal_end, timeout, astrologer_rejected, customer_cancelled, etc.
                $table->json('agora_events')->nullable();
                $table->timestamps();

                $table->foreign('booking_id')
                    ->references('id')
                    ->on('consultation_bookings')
                    ->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultation_call_attempts');
    }
};

