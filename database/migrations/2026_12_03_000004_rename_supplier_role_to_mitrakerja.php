<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $supplierRole = DB::table('roles')->where('slug', 'supplier')->first();
        $mitraRole = DB::table('roles')->where('slug', 'mitrakerja')->first();

        if ($supplierRole && $mitraRole && $supplierRole->id !== $mitraRole->id) {
            throw new RuntimeException('Role supplier dan mitrakerja sama-sama ada. Satukan role sebelum menjalankan migrasi.');
        }

        if ($supplierRole) {
            DB::table('roles')->where('id', $supplierRole->id)->update([
                'name' => 'Mitra Kerja',
                'slug' => 'mitrakerja',
                'updated_at' => $now,
            ]);
            $roleId = $supplierRole->id;
        } elseif ($mitraRole) {
            DB::table('roles')->where('id', $mitraRole->id)->update([
                'name' => 'Mitra Kerja',
                'updated_at' => $now,
            ]);
            $roleId = $mitraRole->id;
        } else {
            $roleId = DB::table('roles')->insertGetId([
                'name' => 'Mitra Kerja',
                'slug' => 'mitrakerja',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionId = DB::table('permissions')
            ->where('slug', 'input-penerimaan-sj-hrc-tml')
            ->value('id');

        if (! $permissionId) {
            return;
        }

        DB::table('role_permissions')->insertOrIgnore([
            'role_id' => $roleId,
            'permission_id' => $permissionId,
        ]);

        $dashboardPermissionId = DB::table('permissions')
            ->where('slug', 'dashboard')
            ->value('id');

        if ($dashboardPermissionId) {
            DB::table('role_permissions')->insertOrIgnore([
                'role_id' => $roleId,
                'permission_id' => $dashboardPermissionId,
            ]);
        }

        $userIds = DB::table('users')->where('role_id', $roleId)->pluck('id');
        foreach ($userIds as $userId) {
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
        $supplierExists = DB::table('roles')->where('slug', 'supplier')->exists();

        if (! $supplierExists) {
            DB::table('roles')->where('slug', 'mitrakerja')->update([
                'name' => 'Supplier',
                'slug' => 'supplier',
                'updated_at' => now(),
            ]);
        }
    }
};
