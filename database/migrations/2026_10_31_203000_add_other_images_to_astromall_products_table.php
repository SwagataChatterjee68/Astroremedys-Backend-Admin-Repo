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
        if (Schema::hasTable('astromall_products') && !Schema::hasColumn('astromall_products', 'other_images')) {
            Schema::table('astromall_products', function (Blueprint $table) {
                $table->longText('other_images')->nullable()->after('productImage');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('astromall_products') && Schema::hasColumn('astromall_products', 'other_images')) {
            Schema::table('astromall_products', function (Blueprint $table) {
                $table->dropColumn('other_images');
            });
        }
    }
};

