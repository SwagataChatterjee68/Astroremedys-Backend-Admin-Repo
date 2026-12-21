<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cashback_settings')) {
            Schema::table('cashback_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('cashback_settings', 'min_order_amount')) {
                    $table->decimal('min_order_amount', 12, 2)->default(500.00)->after('percentage');
                }
            });

            DB::table('cashback_settings')
                ->whereNull('min_order_amount')
                ->update(['min_order_amount' => 500.00]);
        }

        if (Schema::hasTable('cashback_setting_audits')) {
            Schema::table('cashback_setting_audits', function (Blueprint $table) {
                if (!Schema::hasColumn('cashback_setting_audits', 'old_min_amount')) {
                    $table->decimal('old_min_amount', 12, 2)->nullable()->after('new_percentage');
                }
                if (!Schema::hasColumn('cashback_setting_audits', 'new_min_amount')) {
                    $table->decimal('new_min_amount', 12, 2)->nullable()->after('old_min_amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cashback_setting_audits')) {
            Schema::table('cashback_setting_audits', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('cashback_setting_audits', 'old_min_amount') ? 'old_min_amount' : null,
                    Schema::hasColumn('cashback_setting_audits', 'new_min_amount') ? 'new_min_amount' : null,
                ]));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('cashback_settings')) {
            Schema::table('cashback_settings', function (Blueprint $table) {
                if (Schema::hasColumn('cashback_settings', 'min_order_amount')) {
                    $table->dropColumn('min_order_amount');
                }
            });
        }
    }
};

