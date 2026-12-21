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
        Schema::table('puja_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('puja_orders', 'status')) {
                $table->string('status')->default('placed')->after('puja_order_status');
            }
            if (!Schema::hasColumn('puja_orders', 'pandit_acceptance')) {
                $table->string('pandit_acceptance')->default('pending')->after('status');
            }
            if (!Schema::hasColumn('puja_orders', 'pandit_accepted_at')) {
                $table->timestamp('pandit_accepted_at')->nullable()->after('pandit_acceptance');
            }
            if (!Schema::hasColumn('puja_orders', 'pandit_rejection_reason')) {
                $table->text('pandit_rejection_reason')->nullable()->after('pandit_accepted_at');
            }
            if (!Schema::hasColumn('puja_orders', 'actual_start_time')) {
                $table->timestamp('actual_start_time')->nullable()->after('pandit_rejection_reason');
            }
            if (!Schema::hasColumn('puja_orders', 'actual_end_time')) {
                $table->timestamp('actual_end_time')->nullable()->after('actual_start_time');
            }
            if (!Schema::hasColumn('puja_orders', 'cancelled_by')) {
                $table->string('cancelled_by')->nullable()->after('actual_end_time');
            }
            if (!Schema::hasColumn('puja_orders', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('cancelled_by');
            }
            if (!Schema::hasColumn('puja_orders', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('cancellation_reason');
            }
            if (!Schema::hasColumn('puja_orders', 'refund_amount')) {
                $table->decimal('refund_amount', 10, 2)->default(0)->after('cancelled_at');
            }
            if (!Schema::hasColumn('puja_orders', 'refund_method')) {
                $table->string('refund_method')->nullable()->after('refund_amount');
            }
            if (!Schema::hasColumn('puja_orders', 'refund_txn_id')) {
                $table->string('refund_txn_id')->nullable()->after('refund_method');
            }
            if (!Schema::hasColumn('puja_orders', 'completion_photos')) {
                $table->text('completion_photos')->nullable()->after('refund_txn_id');
            }
            if (!Schema::hasColumn('puja_orders', 'completion_videos')) {
                $table->text('completion_videos')->nullable()->after('completion_photos');
            }
            if (!Schema::hasColumn('puja_orders', 'completion_notes')) {
                $table->text('completion_notes')->nullable()->after('completion_videos');
            }
            if (!Schema::hasColumn('puja_orders', 'proof_uploaded_at')) {
                $table->timestamp('proof_uploaded_at')->nullable()->after('completion_notes');
            }
        });

        // Initialize status column based on existing puja_order_status
        \DB::table('puja_orders')->whereNull('status')->orWhere('status', '')->update([
            'status' => \DB::raw("CASE 
                WHEN puja_order_status = 'completed' THEN 'completed' 
                WHEN puja_order_status = 'cancelled' THEN 'cancelled' 
                ELSE 'placed' 
            END")
        ]);

        if (!Schema::hasTable('puja_order_histories')) {
            Schema::create('puja_order_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('puja_order_id')->index();
                $table->string('action');
                $table->string('performed_by_type')->default('system'); // user, astrologer, admin, system
                $table->unsignedBigInteger('performed_by_id')->nullable();
                $table->string('previous_status')->nullable();
                $table->string('new_status')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('puja_order_histories');

        Schema::table('puja_orders', function (Blueprint $table) {
            $cols = [
                'status',
                'pandit_acceptance',
                'pandit_accepted_at',
                'pandit_rejection_reason',
                'actual_start_time',
                'actual_end_time',
                'cancelled_by',
                'cancellation_reason',
                'cancelled_at',
                'refund_amount',
                'refund_method',
                'refund_txn_id',
                'completion_photos',
                'completion_videos',
                'completion_notes',
                'proof_uploaded_at'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('puja_orders', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

