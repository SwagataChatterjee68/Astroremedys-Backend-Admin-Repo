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
        Schema::create('astrologer_pujas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('astrologer_id');
            $table->unsignedBigInteger('puja_id');
            $table->decimal('price', 10, 2)->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->string('duration_unit', 20)->default('minutes');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('astrologer_id')
                ->references('id')
                ->on('astrologers')
                ->onDelete('cascade');

            $table->foreign('puja_id')
                ->references('id')
                ->on('pujas')
                ->onDelete('cascade');

            $table->unique(['astrologer_id', 'puja_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astrologer_pujas');
    }
};
