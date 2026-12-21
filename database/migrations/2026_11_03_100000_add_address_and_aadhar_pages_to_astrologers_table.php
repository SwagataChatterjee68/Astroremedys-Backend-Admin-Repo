<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\AstrologerDocument;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('astrologers', function (Blueprint $table) {
            if (!Schema::hasColumn('astrologers', 'address')) {
                $table->text('address')->nullable()->after('currentCity');
            }
            if (!Schema::hasColumn('astrologers', 'aadhar_card_front_page')) {
                $table->string('aadhar_card_front_page')->nullable()->after('aadhar_card');
            }
            if (!Schema::hasColumn('astrologers', 'aadhar_card_back_page')) {
                $table->string('aadhar_card_back_page')->nullable()->after('aadhar_card_front_page');
            }
            if (!Schema::hasColumn('astrologers', 'aadhar_card_front')) {
                $table->string('aadhar_card_front')->nullable()->after('aadhar_card_back_page');
            }
            if (!Schema::hasColumn('astrologers', 'aadhar_card_back')) {
                $table->string('aadhar_card_back')->nullable()->after('aadhar_card_front');
            }
        });

        // Migrate existing aadhar_card values to front page columns
        try {
            DB::table('astrologers')
                ->whereNotNull('aadhar_card')
                ->where(function($q) {
                    $q->whereNull('aadhar_card_front_page')->orWhere('aadhar_card_front_page', '');
                })
                ->update([
                    'aadhar_card_front_page' => DB::raw('aadhar_card'),
                    'aadhar_card_front' => DB::raw('aadhar_card')
                ]);
        } catch (\Exception $e) {
            // Ignore if columns already populated
        }

        // Setup AstrologerDocument rows for 2-page Aadhar Card
        try {
            if (Schema::hasTable('astrologer_documents')) {
                // If old "Aadhar Card" exists, update to front page
                $oldAadhar = DB::table('astrologer_documents')->where('name', 'Aadhar Card')->first();
                if ($oldAadhar) {
                    DB::table('astrologer_documents')->where('id', $oldAadhar->id)->update([
                        'name' => 'Aadhar Card (Front Page)',
                        'updated_at' => now(),
                    ]);
                } elseif (!DB::table('astrologer_documents')->where('name', 'Aadhar Card (Front Page)')->exists()) {
                    DB::table('astrologer_documents')->insert([
                        'name' => 'Aadhar Card (Front Page)',
                        'type' => 'file',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Add Back Page if not exists
                if (!DB::table('astrologer_documents')->where('name', 'Aadhar Card (Back Page)')->exists()) {
                    DB::table('astrologer_documents')->insert([
                        'name' => 'Aadhar Card (Back Page)',
                        'type' => 'file',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        } catch (\Exception $e) {
            // Ignore table configuration errors
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('astrologers', function (Blueprint $table) {
            $cols = ['address', 'aadhar_card_front_page', 'aadhar_card_back_page', 'aadhar_card_front', 'aadhar_card_back'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('astrologers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

