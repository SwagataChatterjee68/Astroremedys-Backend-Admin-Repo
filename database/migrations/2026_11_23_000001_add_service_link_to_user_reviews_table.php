<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links a customer review to the completed service transaction it is about.
 *
 * - service_type:           chat | audio_call | video_call | consultation | reiki | puja
 * - service_transaction_id: chatrequest.id | callrequest.id | consultation_bookings.id | puja_orders.id
 *
 * Both columns are nullable: existing customer reviews, admin-added reviews (user_name, no userId) and product
 * reviews keep NULL/NULL. The unique index enforces "one review per transaction" at the database level; MySQL
 * allows any number of (NULL, NULL) rows in a unique index, so legacy rows never collide.
 * No existing column (rating varchar, review varchar(255), ...) is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_reviews', function (Blueprint $table) {
            $table->string('service_type', 20)->nullable()->after('astromallProductId');
            $table->unsignedBigInteger('service_transaction_id')->nullable()->after('service_type');
            $table->unique(['service_type', 'service_transaction_id'], 'user_reviews_service_txn_unique');
        });
    }

    public function down(): void
    {
        Schema::table('user_reviews', function (Blueprint $table) {
            $table->dropUnique('user_reviews_service_txn_unique');
            $table->dropColumn(['service_type', 'service_transaction_id']);
        });
    }
};
