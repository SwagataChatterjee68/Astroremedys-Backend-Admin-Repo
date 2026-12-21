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
        Schema::table('blogs', function (Blueprint $table) {
            $table->string('title_bn')->nullable()->after('title');
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->string('name_bn')->nullable()->after('name');
        });

        Schema::table('astrology_videos', function (Blueprint $table) {
            $table->string('videoTitle_bn')->nullable()->after('videoTitle');
        });

        Schema::table('app_home_sections', function (Blueprint $table) {
            $table->string('title_bn')->nullable()->after('title');
        });

        Schema::table('systemflag', function (Blueprint $table) {
            $table->string('displayName_bn')->nullable()->after('displayName');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blogs', function (Blueprint $table) {
            $table->dropColumn('title_bn');
        });

        Schema::table('product_categories', function (Blueprint $table) {
            $table->dropColumn('name_bn');
        });

        Schema::table('astrology_videos', function (Blueprint $table) {
            $table->dropColumn('videoTitle_bn');
        });

        Schema::table('app_home_sections', function (Blueprint $table) {
            $table->dropColumn('title_bn');
        });

        Schema::table('systemflag', function (Blueprint $table) {
            $table->dropColumn('displayName_bn');
        });
    }
};
