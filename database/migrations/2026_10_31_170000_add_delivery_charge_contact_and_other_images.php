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
        if (Schema::hasTable('astromall_products') && !Schema::hasColumn('astromall_products', 'delivery_charge')) {
            Schema::table('astromall_products', function (Blueprint $table) {
                $table->decimal('delivery_charge', 10, 2)->default(0)->after('usd_amount');
            });
        }

        if (Schema::hasTable('order_request')) {
            Schema::table('order_request', function (Blueprint $table) {
                if (!Schema::hasColumn('order_request', 'delivery_charge')) {
                    $table->decimal('delivery_charge', 10, 2)->default(0)->after('payableAmount');
                }
                if (!Schema::hasColumn('order_request', 'contactNo')) {
                    $table->string('contactNo')->nullable()->after('userId');
                }
            });
        }

        if (Schema::hasTable('astrologers') && !Schema::hasColumn('astrologers', 'other_images')) {
            Schema::table('astrologers', function (Blueprint $table) {
                $table->longText('other_images')->nullable()->after('astro_video');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('astromall_products') && Schema::hasColumn('astromall_products', 'delivery_charge')) {
            Schema::table('astromall_products', function (Blueprint $table) {
                $table->dropColumn('delivery_charge');
            });
        }

        if (Schema::hasTable('order_request')) {
            Schema::table('order_request', function (Blueprint $table) {
                if (Schema::hasColumn('order_request', 'delivery_charge')) {
                    $table->dropColumn('delivery_charge');
                }
                if (Schema::hasColumn('order_request', 'contactNo')) {
                    $table->dropColumn('contactNo');
                }
            });
        }

        if (Schema::hasTable('astrologers') && Schema::hasColumn('astrologers', 'other_images')) {
            Schema::table('astrologers', function (Blueprint $table) {
                $table->dropColumn('other_images');
            });
        }
    }
};

