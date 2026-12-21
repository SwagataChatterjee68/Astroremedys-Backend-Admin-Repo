<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Astro AI Banners Table
        if (!Schema::hasTable('astro_ai_banners')) {
            Schema::create('astro_ai_banners', function (Blueprint $table) {
                $table->id();
                $table->string('image');
                $table->string('title')->nullable();
                $table->integer('display_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index('is_active');
                $table->index('display_order');
            });
        }

        // 2. Add is_active column to aiastrologers table if missing
        if (Schema::hasTable('aiastrologers') && !Schema::hasColumn('aiastrologers', 'is_active')) {
            Schema::table('aiastrologers', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('system_intruction');
            });
        }

        // 3. Update Admin Pages for AI Counsellor section
        // Update ID 110 (AI Astrologers -> Astro AI Settings)
        DB::table('adminpages')->where('id', 110)->update([
            'pageName' => 'Astro AI Settings',
            'icon' => 'settings',
            'route' => 'admin.astroAiSettings',
            'updated_at' => now(),
        ]);

        // Add Astro AI Chat History under pageGroup 83 (AI Counsellor) if not exists
        $existingHistory = DB::table('adminpages')->where('pageGroup', 83)->where('route', 'admin.astroAiChatHistory')->first();
        if (!$existingHistory) {
            DB::table('adminpages')->insert([
                'pageName' => 'Astro AI Chat History',
                'pageGroup' => 83,
                'icon' => 'message-square',
                'route' => 'admin.astroAiChatHistory',
                'displayOrder' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('astro_ai_banners');
        if (Schema::hasTable('aiastrologers') && Schema::hasColumn('aiastrologers', 'is_active')) {
            Schema::table('aiastrologers', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};

