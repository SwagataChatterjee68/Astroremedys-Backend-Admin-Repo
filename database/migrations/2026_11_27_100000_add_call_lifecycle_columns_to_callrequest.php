<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('callrequest')) {
            if (DB::getDriverName() === 'mysql') {
                // Remove ON UPDATE CURRENT_TIMESTAMP from created_at only; preserve normal updated_at behaviour.
                DB::statement('ALTER TABLE `callrequest` MODIFY COLUMN `created_at` datetime DEFAULT NULL');
            }

            Schema::table('callrequest', function (Blueprint $table) {
                if (!Schema::hasColumn('callrequest', 'requested_at')) {
                    $table->timestamp('requested_at')->nullable()->after('callStatus');
                }
                if (!Schema::hasColumn('callrequest', 'accepted_at')) {
                    $table->timestamp('accepted_at')->nullable()->after('requested_at');
                }
                if (!Schema::hasColumn('callrequest', 'call_started_at')) {
                    $table->timestamp('call_started_at')->nullable()->after('accepted_at');
                }
                if (!Schema::hasColumn('callrequest', 'call_ended_at')) {
                    $table->timestamp('call_ended_at')->nullable()->after('call_started_at');
                }
                if (!Schema::hasColumn('callrequest', 'duration_seconds')) {
                    $table->unsignedInteger('duration_seconds')->default(0)->after('call_ended_at');
                }
                if (!Schema::hasColumn('callrequest', 'rate_per_minute')) {
                    $table->decimal('rate_per_minute', 10, 2)->default(0)->after('duration_seconds');
                }
                if (!Schema::hasColumn('callrequest', 'termination_reason')) {
                    $table->string('termination_reason', 64)->nullable()->after('rate_per_minute');
                }
                if (!Schema::hasColumn('callrequest', 'ended_by')) {
                    $table->string('ended_by', 32)->nullable()->after('termination_reason');
                }
                if (!Schema::hasColumn('callrequest', 'billed_minutes')) {
                    $table->unsignedInteger('billed_minutes')->default(0)->after('ended_by');
                }
                if (!Schema::hasColumn('callrequest', 'last_billed_at')) {
                    $table->timestamp('last_billed_at')->nullable()->after('billed_minutes');
                }
            });
        }

        if (!Schema::hasTable('call_billing_ledger')) {
            Schema::create('call_billing_ledger', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('callId');
                $table->unsignedBigInteger('userId');
                $table->unsignedBigInteger('astrologerId');
                $table->unsignedInteger('minute_number');
                $table->decimal('amount', 12, 2)->default(0);
                $table->decimal('astrologer_amount', 12, 2)->default(0);
                $table->decimal('admin_amount', 12, 2)->default(0);
                $table->timestamps();

                $table->unique(['callId', 'minute_number'], 'call_billing_ledger_call_minute_unique');
                $table->index('userId');
                $table->index('astrologerId');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('call_billing_ledger');

        if (Schema::hasTable('callrequest')) {
            Schema::table('callrequest', function (Blueprint $table) {
                $cols = [
                    'requested_at', 'accepted_at', 'call_started_at', 'call_ended_at',
                    'duration_seconds', 'rate_per_minute', 'termination_reason',
                    'ended_by', 'billed_minutes', 'last_billed_at',
                ];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('callrequest', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
