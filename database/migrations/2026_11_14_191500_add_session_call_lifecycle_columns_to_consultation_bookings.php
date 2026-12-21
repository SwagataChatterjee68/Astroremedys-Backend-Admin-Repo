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
        Schema::table('consultation_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('consultation_bookings', 'channel_name')) {
                $table->string('channel_name')->nullable()->after('session_channel');
            }
            if (!Schema::hasColumn('consultation_bookings', 'call_initiated_at')) {
                $table->timestamp('call_initiated_at')->nullable()->after('channel_name');
            }
            if (!Schema::hasColumn('consultation_bookings', 'call_accepted_at')) {
                $table->timestamp('call_accepted_at')->nullable()->after('call_initiated_at');
            }
            if (!Schema::hasColumn('consultation_bookings', 'customer_joined_at')) {
                $table->timestamp('customer_joined_at')->nullable()->after('call_accepted_at');
            }
            if (!Schema::hasColumn('consultation_bookings', 'astrologer_joined_at')) {
                $table->timestamp('astrologer_joined_at')->nullable()->after('customer_joined_at');
            }
            if (!Schema::hasColumn('consultation_bookings', 'call_attempts_count')) {
                $table->unsignedInteger('call_attempts_count')->default(0)->after('astrologer_joined_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('consultation_bookings', function (Blueprint $table) {
            $cols = [
                'channel_name',
                'call_initiated_at',
                'call_accepted_at',
                'customer_joined_at',
                'astrologer_joined_at',
                'call_attempts_count'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('consultation_bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
