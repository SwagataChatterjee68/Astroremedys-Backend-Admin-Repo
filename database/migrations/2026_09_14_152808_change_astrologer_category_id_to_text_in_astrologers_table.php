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
        Schema::table('astrologers', function (Blueprint $table) {
            $table->text('astrologerCategoryId')->nullable()->change();
            $table->text('primarySkill')->nullable()->change();
            $table->text('allSkill')->nullable()->change();
            $table->text('languageKnown')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('astrologers', function (Blueprint $table) {
            $table->bigInteger('astrologerCategoryId')->nullable()->change();
            $table->string('primarySkill')->nullable()->change();
            $table->string('allSkill')->nullable()->change();
            $table->string('languageKnown')->nullable()->change();
        });
    }
};
