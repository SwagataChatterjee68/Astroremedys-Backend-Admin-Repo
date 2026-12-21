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
            if (!Schema::hasColumn('consultation_bookings', 'duration')) {
                $table->unsignedInteger('duration')->nullable()->after('booking_time');
            }
            if (!Schema::hasColumn('consultation_bookings', 'end_time')) {
                $table->time('end_time')->nullable()->after('duration');
            }
            if (!Schema::hasColumn('consultation_bookings', 'amount')) {
                $table->decimal('amount', 8, 2)->nullable()->after('end_time');
            }
            if (!Schema::hasColumn('consultation_bookings', 'gst')) {
                $table->decimal('gst', 8, 2)->nullable()->after('amount');
            }
            if (!Schema::hasColumn('consultation_bookings', 'coupon_discount')) {
                $table->decimal('coupon_discount', 8, 2)->default(0)->after('gst');
            }
            if (!Schema::hasColumn('consultation_bookings', 'payment_status')) {
                $table->string('payment_status', 50)->default('pending')->after('payment_id');
            }
            if (!Schema::hasColumn('consultation_bookings', 'practitioner_acceptance')) {
                $table->string('practitioner_acceptance', 50)->default('pending')->after('status');
            }
            if (!Schema::hasColumn('consultation_bookings', 'accepted_at')) {
                $table->timestamp('accepted_at')->nullable()->after('practitioner_acceptance');
            }
            if (!Schema::hasColumn('consultation_bookings', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('accepted_at');
            }
            if (!Schema::hasColumn('consultation_bookings', 'session_status')) {
                $table->string('session_status', 50)->default('not_started')->after('rejection_reason');
            }
            if (!Schema::hasColumn('consultation_bookings', 'session_start_time')) {
                $table->timestamp('session_start_time')->nullable()->after('session_status');
            }
            if (!Schema::hasColumn('consultation_bookings', 'session_end_time')) {
                $table->timestamp('session_end_time')->nullable()->after('session_start_time');
            }
            if (!Schema::hasColumn('consultation_bookings', 'actual_duration')) {
                $table->unsignedInteger('actual_duration')->nullable()->after('session_end_time');
            }
            if (!Schema::hasColumn('consultation_bookings', 'session_channel')) {
                $table->string('session_channel', 255)->nullable()->after('actual_duration');
            }
            if (!Schema::hasColumn('consultation_bookings', 'cancelled_by')) {
                $table->string('cancelled_by', 50)->nullable()->after('session_channel');
            }
            if (!Schema::hasColumn('consultation_bookings', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('cancelled_by');
            }
            if (!Schema::hasColumn('consultation_bookings', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('cancellation_reason');
            }
            if (!Schema::hasColumn('consultation_bookings', 'refund_amount')) {
                $table->decimal('refund_amount', 8, 2)->default(0)->after('cancelled_at');
            }
            if (!Schema::hasColumn('consultation_bookings', 'refund_status')) {
                $table->string('refund_status', 50)->default('not_applicable')->after('refund_amount');
            }
            if (!Schema::hasColumn('consultation_bookings', 'refund_method')) {
                $table->string('refund_method', 50)->nullable()->after('refund_status');
            }
            if (!Schema::hasColumn('consultation_bookings', 'refund_txn_id')) {
                $table->string('refund_txn_id', 255)->nullable()->after('refund_method');
            }
            if (!Schema::hasColumn('consultation_bookings', 'commission_percentage')) {
                $table->decimal('commission_percentage', 5, 2)->nullable()->after('refund_txn_id');
            }
            if (!Schema::hasColumn('consultation_bookings', 'commission_amount')) {
                $table->decimal('commission_amount', 8, 2)->nullable()->after('commission_percentage');
            }
            if (!Schema::hasColumn('consultation_bookings', 'astrologer_earning')) {
                $table->decimal('astrologer_earning', 8, 2)->nullable()->after('commission_amount');
            }
            if (!Schema::hasColumn('consultation_bookings', 'settlement_status')) {
                $table->string('settlement_status', 50)->default('pending')->after('astrologer_earning');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('consultation_bookings', function (Blueprint $table) {
            $columns = [
                'duration', 'end_time', 'amount', 'gst', 'coupon_discount',
                'payment_status', 'practitioner_acceptance', 'accepted_at', 'rejection_reason',
                'session_status', 'session_start_time', 'session_end_time', 'actual_duration',
                'session_channel', 'cancelled_by', 'cancellation_reason', 'cancelled_at',
                'refund_amount', 'refund_status', 'refund_method', 'refund_txn_id',
                'commission_percentage', 'commission_amount', 'astrologer_earning', 'settlement_status'
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('consultation_bookings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

