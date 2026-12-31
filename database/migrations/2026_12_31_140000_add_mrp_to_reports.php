<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Only adds one empty column (actual price, shown crossed out) to each report table. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['report_plans', 'report_products'] as $name) {
            if (!Schema::hasColumn($name, 'mrp')) {
                Schema::table($name, fn (Blueprint $table) => $table->decimal('mrp', 10, 2)->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach (['report_plans', 'report_products'] as $name) {
            if (Schema::hasColumn($name, 'mrp')) {
                Schema::table($name, fn (Blueprint $table) => $table->dropColumn('mrp'));
            }
        }
    }
};
