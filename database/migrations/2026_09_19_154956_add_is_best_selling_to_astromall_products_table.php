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
        Schema::table('astromall_products', function (Blueprint $table) {
            $table->boolean('is_best_selling')->default(false)->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('astromall_products', function (Blueprint $table) {
            $table->dropColumn('is_best_selling');
        });
    }
};
