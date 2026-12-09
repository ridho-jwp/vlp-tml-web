<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $exists = DB::table('permissions')->where('slug', 'superadmin.storage')->exists();

        if (! $exists) {
            DB::table('permissions')->insert([
                'name' => 'Kelola Penyimpanan',
                'slug' => 'superadmin.storage',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->where('slug', 'superadmin.storage')->delete();
    }
};
