<?php

namespace Database\Seeders;

use App\Models\M_Permission;
use App\Models\M_Role;
use App\Models\M_Supplier;
use App\Models\M_User;
use App\Models\M_UserPermissionAction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superadminRole = M_Role::firstOrCreate(
            ['slug' => 'superadmin'],
            ['name' => 'Superadmin', 'role_type' => M_Role::TYPE_SUPERADMIN]
        );
        $adminRole = M_Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Admin', 'role_type' => M_Role::TYPE_ADMIN]
        );
        $mitraRole = M_Role::firstOrCreate(
            ['slug' => 'mitrakerja'],
            ['name' => 'Mitra Kerja', 'role_type' => M_Role::TYPE_MITRAKERJA]
        );
        $dashboardPermission = M_Permission::firstOrCreate(
            ['slug' => 'dashboard'],
            ['name' => 'Dashboard']
        );
        $sjHrcPermission = M_Permission::firstOrCreate(
            ['slug' => 'input-penerimaan-sj-hrc-tml'],
            ['name' => 'Input Penerimaan SJ-HRC TML']
        );

        if ($dashboardPermission->wasRecentlyCreated || $adminRole->wasRecentlyCreated) {
            $adminRole->permissions()->syncWithoutDetaching([$dashboardPermission->id]);
        }

        if ($dashboardPermission->wasRecentlyCreated || $mitraRole->wasRecentlyCreated) {
            $mitraRole->permissions()->syncWithoutDetaching([$dashboardPermission->id]);
        }
        $mitraRole->permissions()->syncWithoutDetaching([$sjHrcPermission->id]);

        M_User::firstOrCreate(
            ['email' => 'superadmin@demo.com'],
            [
                'role_id' => $superadminRole->id,
                'name' => 'Super Admin',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );

        M_User::firstOrCreate(
            ['email' => 'admin@demo.com'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Admin Operasional',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );

        $mitraUser = M_User::firstOrCreate(
            ['email' => 'supplier@demo.com'],
            [
                'role_id' => $mitraRole->id,
                'name' => 'Mitra Kerja Utama',
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]
        );

        M_Supplier::firstOrCreate(
            ['company_name' => 'PT Mitra Kerja Utama'],
            [
                'phone' => '081234567890',
                'address' => 'Jakarta',
            ]
        );

        M_UserPermissionAction::firstOrCreate(
            [
                'user_id' => $mitraUser->id,
                'permission_id' => $sjHrcPermission->id,
            ],
            [
                'can_create' => true,
                'can_update' => false,
                'can_delete' => false,
            ]
        );
    }
}
