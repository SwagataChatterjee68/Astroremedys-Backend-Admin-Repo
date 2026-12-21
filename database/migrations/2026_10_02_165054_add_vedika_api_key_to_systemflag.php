<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Insert the Vedika API key row into systemflag.
     * The old "vedicAstroAPI" row is intentionally left untouched during migration.
     * Replace the placeholder value with your actual Vedika API key via the admin panel.
     */
    public function up(): void
    {
        // Only insert if the row does not already exist, to keep this idempotent.
        $exists = DB::table('systemflag')
            ->where('name', 'vedikaAPI')
            ->exists();

        if (! $exists) {
            DB::table('systemflag')->insert([
                'name'  => 'vedikaAPI',
                'value' => '', // Set your Vedika API key in the admin panel or directly here
            ]);
        }
    }

    /**
     * Remove the Vedika API key row on rollback.
     * The old "vedicAstroAPI" row is not affected.
     */
    public function down(): void
    {
        DB::table('systemflag')
            ->where('name', 'vedikaAPI')
            ->delete();
    }
};

