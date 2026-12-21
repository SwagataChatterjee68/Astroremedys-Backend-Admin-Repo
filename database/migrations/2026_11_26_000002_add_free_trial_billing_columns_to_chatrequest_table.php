<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Server-side billing state for normal chats. All columns are nullable or defaulted, so existing rows and the
 * legacy code path are unaffected.
 */
return new class extends Migration
{
    private array $columns = [
        'active_started_at', 'free_seconds', 'free_trial_applied', 'free_ends_at',
        'rate_snapshot', 'billed_seconds', 'billing_status', 'billed_at',
    ];

    public function up(): void
    {
        if (Schema::hasColumn('chatrequest', 'billing_status')) {
            return;
        }

        Schema::table('chatrequest', function (Blueprint $table) {
            $table->dateTime('active_started_at')->nullable();             // set once, when the customer confirms
            $table->unsignedInteger('free_seconds')->default(0);           // 300 or 0
            $table->boolean('free_trial_applied')->default(false);
            $table->dateTime('free_ends_at')->nullable();
            $table->decimal('rate_snapshot', 10, 2)->nullable();           // per-minute chat rate fixed at start
            $table->unsignedInteger('billed_seconds')->nullable();         // paid seconds billed at the end
            $table->string('billing_status', 20)->nullable();              // null (legacy) | pending | billed
            $table->dateTime('billed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('chatrequest', function (Blueprint $table) {
            $table->dropColumn($this->columns);
        });
    }
};
