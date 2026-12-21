<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('report_plans')) {
            Schema::table('report_plans', function (Blueprint $table) {
                if (!Schema::hasColumn('report_plans', 'report_type')) {
                    $table->string('report_type')->default('kundli')->after('title')->comment('kundli, matchmaking, remedies, etc.');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('report_plans')) {
            Schema::table('report_plans', function (Blueprint $table) {
                if (Schema::hasColumn('report_plans', 'report_type')) {
                    $table->dropColumn('report_type');
                }
            });
        }
    }
};
