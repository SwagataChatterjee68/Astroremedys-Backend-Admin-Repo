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
        if (!Schema::hasTable('scheduled_slot_reservations')) {
            Schema::create('scheduled_slot_reservations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('astrologer_id')->index();
                $table->date('booking_date')->index();
                $table->time('booking_time');
                $table->time('end_time');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->boolean('is_reiki')->default(0);
                $table->string('token', 100)->unique();
                $table->string('status', 30)->default('reserved'); // reserved, booked, released, expired
                $table->timestamp('expires_at')->index();
                $table->timestamps();

                $table->index(['astrologer_id', 'booking_date', 'booking_time', 'end_time'], 'idx_astro_date_timeslot');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scheduled_slot_reservations');
    }
};

