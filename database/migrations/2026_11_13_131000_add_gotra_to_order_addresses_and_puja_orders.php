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
        if (Schema::hasTable('order_addresses') && !Schema::hasColumn('order_addresses', 'gotra')) {
            Schema::table('order_addresses', function (Blueprint $table) {
                $table->string('gotra', 100)->nullable()->after('name');
            });
        }

        if (Schema::hasTable('puja_orders') && !Schema::hasColumn('puja_orders', 'gotra')) {
            Schema::table('puja_orders', function (Blueprint $table) {
                $table->string('gotra', 100)->nullable()->after('address_name');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'gotra')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('gotra', 100)->nullable()->after('name');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('order_addresses') && Schema::hasColumn('order_addresses', 'gotra')) {
            Schema::table('order_addresses', function (Blueprint $table) {
                $table->dropColumn('gotra');
            });
        }

        if (Schema::hasTable('puja_orders') && Schema::hasColumn('puja_orders', 'gotra')) {
            Schema::table('puja_orders', function (Blueprint $table) {
                $table->dropColumn('gotra');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'gotra')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('gotra');
            });
        }
    }
};

