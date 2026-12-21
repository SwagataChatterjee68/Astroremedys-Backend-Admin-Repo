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
        Schema::create('app_home_sections', function (Blueprint $table) {
            $table->id();
            $table->string('section_group')->nullable();
            $table->string('title')->nullable();
            $table->string('image_path')->nullable();
            $table->string('app_route')->nullable();
            $table->boolean('is_active')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_home_sections');
    }
};
