<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('promo_codes')) {
            Schema::create('promo_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->decimal('discount_percentage', 5, 2);
                $table->decimal('max_discount_amount', 10, 2)->nullable();
                $table->decimal('min_order_amount', 10, 2)->default(0);
                $table->unsignedInteger('total_usage_limit')->nullable();
                $table->unsignedInteger('per_user_usage_limit')->default(1);
                $table->json('applicable_services');
                $table->boolean('first_time_only')->default(false);
                $table->dateTime('starts_at');
                $table->dateTime('expires_at');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('promo_code_usages')) {
            Schema::create('promo_code_usages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('promo_code_id');
                $table->unsignedBigInteger('user_id');
                $table->string('service_type', 32);
                $table->unsignedBigInteger('booking_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('payment_reference', 120)->nullable()->index();
                $table->decimal('original_amount', 10, 2);
                $table->decimal('discount_amount', 10, 2);
                $table->decimal('final_amount', 10, 2);
                $table->string('status', 16)->default('RESERVED')->index();
                $table->dateTime('reservation_expires_at')->nullable()->index();
                $table->timestamps();

                $table->foreign('promo_code_id')->references('id')->on('promo_codes')->onDelete('cascade');
                $table->index(['promo_code_id', 'user_id', 'status'], 'promo_usage_code_user_status_idx');
                $table->index(['user_id', 'status'], 'promo_usage_user_status_idx');
                $table->index(['service_type', 'booking_id'], 'promo_usage_service_booking_idx');
                $table->index(['service_type', 'order_id'], 'promo_usage_service_order_idx');
            });
        }

        foreach (['puja_orders', 'order_request', 'consultation_bookings'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    if (!Schema::hasColumn($tableName, 'promo_code_id')) {
                        $table->unsignedBigInteger('promo_code_id')->nullable()->index();
                    }
                    if (!Schema::hasColumn($tableName, 'promo_code')) {
                        $table->string('promo_code', 64)->nullable();
                    }
                    if (!Schema::hasColumn($tableName, 'original_amount')) {
                        $table->decimal('original_amount', 10, 2)->nullable();
                    }
                    if (!Schema::hasColumn($tableName, 'discount_amount')) {
                        $table->decimal('discount_amount', 10, 2)->nullable();
                    }
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['puja_orders', 'order_request', 'consultation_bookings'] as $tableName) {
            if (Schema::hasTable($tableName)) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                    foreach (['promo_code_id', 'promo_code', 'original_amount', 'discount_amount'] as $col) {
                        if (Schema::hasColumn($tableName, $col)) {
                            $table->dropColumn($col);
                        }
                    }
                });
            }
        }

        Schema::dropIfExists('promo_code_usages');
        Schema::dropIfExists('promo_codes');
    }
};

