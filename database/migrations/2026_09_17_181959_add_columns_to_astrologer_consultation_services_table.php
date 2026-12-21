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
        Schema::table('astrologer_consultation_services', function (Blueprint $table) {
            $table->unsignedInteger('duration')->nullable()->after('price');
            $table->string('duration_unit', 20)->default('minutes')->after('duration');
            $table->unique(['astrologer_id', 'consultation_service_id'], 'unique_astro_consultation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('astrologer_consultation_services', function (Blueprint $table) {
            $table->dropUnique('unique_astro_consultation');
            $table->dropColumn(['duration', 'duration_unit']);
        });
    }
};
