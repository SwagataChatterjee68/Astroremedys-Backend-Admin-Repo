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
        Schema::create('consultation_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('astrologer_id');
            $table->unsignedBigInteger('consultation_service_id');
            $table->date('booking_date');
            $table->time('booking_time');
            $table->decimal('total_amount', 8, 2);
            $table->string('coupon_code')->nullable();
            $table->string('payment_method')->nullable()->comment('wallet or gateway');
            $table->string('status')->default('pending')->comment('pending, confirmed, completed, cancelled');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consultation_bookings');
    }
};
