<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $existingPermission = DB::table('permissions')->where('slug', 'dashboard')->first();

        if ($existingPermission) {
            return;
        }

        $now = now();
        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'Dashboard',
            'slug' => 'dashboard',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roleIds = DB::table('roles')
            ->whereIn('slug', ['admin', 'supplier'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            DB::table('role_permissions')->insertOrIgnore([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    public function down(): void
    {
        // Keep reference data on rollback because it may already be assigned to roles.
    }
};
