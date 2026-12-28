<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Only adds two empty columns. Existing products and orders are not changed. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('astromall_products', 'mrp')) {
            Schema::table('astromall_products', function (Blueprint $table) {
                $table->decimal('mrp', 10, 2)->nullable();
            });
        }
        if (!Schema::hasColumn('order_request', 'quantity')) {
            Schema::table('order_request', function (Blueprint $table) {
                $table->unsignedSmallInteger('quantity')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('astromall_products', 'mrp')) {
            Schema::table('astromall_products', fn (Blueprint $table) => $table->dropColumn('mrp'));
        }
        if (Schema::hasColumn('order_request', 'quantity')) {
            Schema::table('order_request', fn (Blueprint $table) => $table->dropColumn('quantity'));
        }
    }
};
