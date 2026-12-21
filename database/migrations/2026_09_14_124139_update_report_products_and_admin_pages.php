<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('report_products', function (Blueprint $table) {
            $table->text('description')->nullable()->after('title');
            $table->longText('pdf_file_path')->nullable()->change();
        });

        // Convert existing string pdf_file_path to JSON array for backwards compatibility
        $products = DB::table('report_products')->get();
        foreach ($products as $product) {
            if (!empty($product->pdf_file_path) && !is_array(json_decode($product->pdf_file_path, true))) {
                DB::table('report_products')
                    ->where('id', $product->id)
                    ->update(['pdf_file_path' => json_encode([$product->pdf_file_path])]);
            }
        }

        DB::table('adminpages')->where('pageName', 'Report Products')->update(['pageName' => 'Remedies Report']);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('adminpages')->where('pageName', 'Remedies Report')->update(['pageName' => 'Report Products']);

        // Convert JSON array back to first string element if possible
        $products = DB::table('report_products')->get();
        foreach ($products as $product) {
            if (!empty($product->pdf_file_path)) {
                $paths = json_decode($product->pdf_file_path, true);
                if (is_array($paths) && count($paths) > 0) {
                    DB::table('report_products')
                        ->where('id', $product->id)
                        ->update(['pdf_file_path' => $paths[0]]);
                }
            }
        }

        Schema::table('report_products', function (Blueprint $table) {
            $table->string('pdf_file_path')->nullable()->change();
            $table->dropColumn('description');
        });
    }
};
