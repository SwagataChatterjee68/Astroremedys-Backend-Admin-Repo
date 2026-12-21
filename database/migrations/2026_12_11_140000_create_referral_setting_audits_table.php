<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('referral_setting_audits')) {
            Schema::create('referral_setting_audits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('admin_name', 120)->nullable();
                $table->boolean('old_is_active')->nullable();
                $table->boolean('new_is_active');
                $table->decimal('old_amount', 10, 2)->nullable();
                $table->decimal('new_amount', 10, 2);
                $table->integer('old_max_user_limit')->nullable();
                $table->integer('new_max_user_limit');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_setting_audits');
    }
};

