<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('settings')) {
            return;
        }

        DB::table('settings')->updateOrInsert(
            ['key' => 'allow_registration'],
            [
                'value' => '0',
                'group' => 'system',
                'type' => 'boolean',
                'label' => 'Izinkan Registrasi Baru',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        // Public registration stays disabled intentionally; re-enable via settings if needed.
    }
};
