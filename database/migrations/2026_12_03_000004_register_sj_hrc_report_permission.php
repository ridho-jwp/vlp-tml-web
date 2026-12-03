<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insertOrIgnore([
            'name' => 'Laporan Penerimaan SJ-HRC',
            'slug' => 'laporan-penerimaan-sj-hrc',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        // Keep the permission record so rollback does not remove access configuration.
    }
};
