<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('puja_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('puja_orders', 'payment_status')) {
                $table->string('payment_status', 50)->default('Paid')->nullable()->after('payment_id');
            }
            if (!Schema::hasColumn('puja_orders', 'refund_status')) {
                $table->string('refund_status', 50)->default('Not Applicable')->nullable()->after('refund_amount');
            }
        });

        // Backfill existing orders:
        // Set payment_status to 'Paid' for existing orders with payment_type
        DB::table('puja_orders')
            ->whereNull('payment_status')
            ->orWhere('payment_status', '')
            ->update(['payment_status' => 'Paid']);

        // Set refund_status based on puja_refund_status and refund_amount
        DB::table('puja_orders')
            ->where(function($q) {
                $q->where('puja_refund_status', 1)
                  ->orWhere('puja_refund_status', true)
                  ->orWhere('refund_amount', '>', 0);
            })
            ->update(['refund_status' => 'Refunded']);

        DB::table('puja_orders')
            ->whereNull('refund_status')
            ->orWhere('refund_status', '')
            ->update(['refund_status' => 'Not Applicable']);

        // Fix completion_photos paths in existing orders that were stored without 'public/'
        $ordersWithProofs = DB::table('puja_orders')
            ->whereNotNull('completion_photos')
            ->where('completion_photos', 'like', '%storage/uploads/%')
            ->get();

        foreach ($ordersWithProofs as $o) {
            $raw = $o->completion_photos;
            // If it has "storage/uploads" without "public/storage/uploads"
            if (strpos($raw, 'public/storage/uploads') === false && strpos($raw, 'storage/uploads') !== false) {
                $updated = str_replace('storage/uploads/', 'public/storage/uploads/', $raw);
                DB::table('puja_orders')->where('id', $o->id)->update(['completion_photos' => $updated]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('puja_orders', function (Blueprint $table) {
            if (Schema::hasColumn('puja_orders', 'payment_status')) {
                $table->dropColumn('payment_status');
            }
            if (Schema::hasColumn('puja_orders', 'refund_status')) {
                $table->dropColumn('refund_status');
            }
        });
    }
};

