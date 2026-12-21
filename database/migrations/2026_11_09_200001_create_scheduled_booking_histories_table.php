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
        if (!Schema::hasTable('scheduled_booking_histories')) {
            Schema::create('scheduled_booking_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('booking_id')->index();
                $table->string('action', 100);
                $table->string('old_status', 50)->nullable();
                $table->string('new_status', 50)->nullable();
                $table->unsignedBigInteger('performed_by')->nullable();
                $table->string('performed_by_type', 50)->default('system'); // user, astrologer, admin, system
                $table->text('reason')->nullable();
                $table->text('metadata')->nullable();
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
        Schema::dropIfExists('scheduled_booking_histories');
    }
};

