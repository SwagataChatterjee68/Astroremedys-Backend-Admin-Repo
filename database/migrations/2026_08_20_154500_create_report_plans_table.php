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
        if (!Schema::hasTable('report_plans')) {
            Schema::create('report_plans', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('plan')->comment('e.g. 1 Month, 5 Months, 1 Year, etc.');
                $table->decimal('price', 10, 2)->default(0.00);
                $table->string('image')->nullable();
                $table->text('description')->nullable();
                $table->boolean('isActive')->default(1);
                $table->boolean('isDelete')->default(0);
                $table->timestamps();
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
        Schema::dropIfExists('report_plans');
    }
};
