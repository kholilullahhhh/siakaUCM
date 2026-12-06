<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove duplicate role/menu grants before enforcing uniqueness.
     */
    public function up(): void
    {
        $duplicates = DB::table('role_menu')
            ->select('role_id', 'menu_id', DB::raw('MIN(id) as keep_id'))
            ->groupBy('role_id', 'menu_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            DB::table('role_menu')
                ->where('role_id', $duplicate->role_id)
                ->where('menu_id', $duplicate->menu_id)
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();
        }

        Schema::table('role_menu', function (Blueprint $table) {
            $table->unique(['role_id', 'menu_id'], 'role_menu_role_id_menu_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('role_menu', function (Blueprint $table) {
            $table->dropUnique('role_menu_role_id_menu_id_unique');
        });
    }
};
