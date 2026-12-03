<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('permissions')->insertOrIgnore([
            'name' => 'Input Penerimaan SJ-HRC TML',
            'slug' => 'input-penerimaan-sj-hrc-tml',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $permissionId = DB::table('permissions')
            ->where('slug', 'input-penerimaan-sj-hrc-tml')
            ->value('id');
        $supplierRoleId = DB::table('roles')
            ->where('slug', 'supplier')
            ->value('id');

        if (! $permissionId || ! $supplierRoleId) {
            return;
        }

        DB::table('role_permissions')->insertOrIgnore([
            'role_id' => $supplierRoleId,
            'permission_id' => $permissionId,
        ]);

        $supplierUsers = DB::table('users')
            ->where('role_id', $supplierRoleId)
            ->pluck('id');

        foreach ($supplierUsers as $userId) {
            DB::table('user_permission_actions')->insertOrIgnore([
                'user_id' => $userId,
                'permission_id' => $permissionId,
                'can_create' => true,
                'can_update' => false,
                'can_delete' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Keep permission and role assignments to avoid deleting access configuration.
    }
};
