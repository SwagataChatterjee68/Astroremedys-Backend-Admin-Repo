<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chats', function (Blueprint $table) {
            DB::statement("ALTER TABLE chats MODIFY COLUMN type TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=user,1=astrologer'");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chats', function (Blueprint $table) {
            DB::statement("ALTER TABLE chats MODIFY COLUMN type ENUM('user','astrologer') NOT NULL DEFAULT 'user'");
        });
    }
};
