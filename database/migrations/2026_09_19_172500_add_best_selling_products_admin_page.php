<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('adminpages')
            ->where('route', 'best-selling-products')
            ->exists();

        if ($exists) {
            return;
        }

        $pageId = DB::table('adminpages')->insertGetId([
            'pageName' => 'Best Selling Products',
            'pageGroup' => '4',
            'icon' => 'award',
            'route' => 'best-selling-products',
            'displayOrder' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roleIds = DB::table('rolepages')
            ->where('adminPageId', 6)
            ->pluck('teamRoleId');

        foreach ($roleIds as $teamRoleId) {
            $alreadyAssigned = DB::table('rolepages')
                ->where('teamRoleId', $teamRoleId)
                ->where('adminPageId', $pageId)
                ->exists();

            if (!$alreadyAssigned) {
                DB::table('rolepages')->insert([
                    'teamRoleId' => $teamRoleId,
                    'adminPageId' => $pageId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $page = DB::table('adminpages')
            ->where('route', 'best-selling-products')
            ->first();

        if (!$page) {
            return;
        }

        DB::table('rolepages')->where('adminPageId', $page->id)->delete();
        DB::table('adminpages')->where('id', $page->id)->delete();
    }
};
