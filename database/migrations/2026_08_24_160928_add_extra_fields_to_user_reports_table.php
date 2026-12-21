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
        Schema::table('user_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('user_reports', 'whatsapp_no')) {
                $table->string('whatsapp_no', 50)->nullable()->after('contactNo');
            }
            if (!Schema::hasColumn('user_reports', 'email')) {
                $table->string('email', 191)->nullable()->after('whatsapp_no');
            }
            if (!Schema::hasColumn('user_reports', 'pincode')) {
                $table->string('pincode', 30)->nullable()->after('birthPlace');
            }
            if (!Schema::hasColumn('user_reports', 'city')) {
                $table->string('city', 100)->nullable()->after('pincode');
            }
            if (!Schema::hasColumn('user_reports', 'state')) {
                $table->string('state', 100)->nullable()->after('city');
            }
            if (!Schema::hasColumn('user_reports', 'country')) {
                $table->string('country', 100)->nullable()->after('state');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_reports', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_no', 'email', 'pincode', 'city', 'state', 'country']);
        });
    }
};
