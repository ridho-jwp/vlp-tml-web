<?php

namespace Tests\Feature;

use App\Models\M_Permission;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_Supplier;
use App\Models\M_User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminMasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_manage_roles_and_supplier_master_data(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $this->get(route('superadmin.master.index'))
            ->assertOk()
            ->assertSee('Vendor')
            ->assertSee('Input Penerimaan SJ-HRC TML')
            ->assertSee('Modul yang diaktifkan')
            ->assertSee('class="dialog master-modal"', false)
            ->assertSee('class="dialog master-modal master-modal-wide"', false)
            ->assertDontSee('Tambah modul')
            ->assertDontSee('Pengaturan Modul per Role');
        $this->get(route('superadmin.users.index'))->assertOk();

        $this->post(route('superadmin.master.roles.store'), [
            'name' => 'Warehouse Manager',
            'role_type' => 'admin',
        ])->assertRedirect();

        $role = M_Role::where('slug', 'warehouse-manager')->firstOrFail();

        $this->put(route('superadmin.master.roles.update', $role), [
            'name' => 'Inventory Manager',
            'role_type' => 'admin',
        ])->assertRedirect();

        $this->assertSame('Inventory Manager', $role->fresh()->name);
        $this->assertSame('warehouse-manager', $role->fresh()->slug);

        $this->post(route('superadmin.master.suppliers.store'), [
            'company_name' => 'PT Contoh Supplier',
            'phone' => '08123456789',
            'address' => 'Jakarta',
        ])->assertRedirect();

        $supplier = M_Supplier::where('company_name', 'PT Contoh Supplier')->firstOrFail();

        $this->put(route('superadmin.master.suppliers.update', $supplier), [
            'company_name' => 'PT Supplier Baru',
            'phone' => '08111111111',
            'address' => 'Bandung',
        ])->assertRedirect();

        $this->assertSame('PT Supplier Baru', $supplier->fresh()->company_name);

        $this->delete(route('superadmin.master.suppliers.destroy', $supplier->fresh()))
            ->assertRedirect();

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_role_form_saves_selected_modules_and_allows_editing_non_superadmin_roles(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $reports = M_Permission::create(['name' => 'Laporan', 'slug' => 'laporan']);
        $orders = M_Permission::create(['name' => 'Pesanan', 'slug' => 'pesanan']);

        $this->post(route('superadmin.master.roles.store'), [
            'name' => 'Warehouse Manager',
            'role_type' => 'admin',
            'permissions' => [$reports->id],
        ])->assertRedirect();

        $role = M_Role::where('slug', 'warehouse-manager')->firstOrFail();
        $this->assertTrue($role->permissions()->whereKey($reports->id)->exists());

        $this->put(route('superadmin.master.roles.update', $role), [
            'name' => 'Inventory Manager',
            'role_type' => 'admin',
            'permissions' => [$orders->id],
        ])->assertRedirect();

        $this->assertSame('Inventory Manager', $role->fresh()->name);
        $this->assertFalse($role->permissions()->whereKey($reports->id)->exists());
        $this->assertTrue($role->permissions()->whereKey($orders->id)->exists());

        $adminRole = M_Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->put(route('superadmin.master.roles.update', $adminRole), [
            'name' => 'Administrator',
            'role_type' => 'admin',
            'permissions' => [$reports->id],
        ])->assertRedirect();

        $this->assertSame('Administrator', $adminRole->fresh()->name);
        $this->assertTrue($adminRole->permissions()->whereKey($reports->id)->exists());
    }

    public function test_custom_role_type_routes_login_and_dashboard_independently_of_role_name(): void
    {
        $dashboard = M_Permission::firstOrCreate(['slug' => 'dashboard'], ['name' => 'Dashboard']);

        foreach ([
            ['name' => 'Admin GRP', 'slug' => 'admingrp'],
            ['name' => 'Admin TML', 'slug' => 'admin-tml'],
        ] as $definition) {
            $role = M_Role::create([
                ...$definition,
                'role_type' => M_Role::TYPE_ADMIN,
            ]);
            $role->permissions()->attach($dashboard->id);
            $user = $this->createUserWithRole($role->slug);

            $this->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'password123',
            ])->assertRedirect(route('admin.dashboard'));

            $this->assertAuthenticatedAs($user);
            $this->get(route('admin.dashboard'))->assertOk();
            $this->post(route('logout'))->assertRedirect(route('login'));
        }
    }

    public function test_vendor_login_redirects_to_vendor_dashboard(): void
    {
        $dashboard = M_Permission::firstOrCreate(['slug' => 'dashboard'], ['name' => 'Dashboard']);
        $vendorRole = M_Role::firstOrCreate(
            ['slug' => 'vendor'],
            ['name' => 'Vendor', 'role_type' => M_Role::TYPE_VENDOR]
        );
        $vendorRole->permissions()->syncWithoutDetaching([$dashboard->id]);
        $vendor = $this->createUserWithRole('vendor');

        $this->post(route('login.post'), [
            'email' => $vendor->email,
            'password' => 'password123',
        ])->assertRedirect(route('vendor.dashboard'));

        $this->assertAuthenticatedAs($vendor);
        $this->get(route('vendor.dashboard'))->assertOk();
    }

    public function test_role_type_can_be_managed_until_role_has_users(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $this->get(route('superadmin.master.index'))
            ->assertOk()
            ->assertSee('Jenis role')
            ->assertSee('name="role_type"', false);

        $this->post(route('superadmin.master.roles.store'), [
            'name' => 'Role Dengan Nama Bebas',
            'role_type' => M_Role::TYPE_ADMIN,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $role = M_Role::where('slug', 'role-dengan-nama-bebas')->firstOrFail();
        $this->assertSame(M_Role::TYPE_ADMIN, $role->role_type);

        $this->put(route('superadmin.master.roles.update', $role), [
            'name' => $role->name,
            'role_type' => M_Role::TYPE_VENDOR,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(M_Role::TYPE_VENDOR, $role->fresh()->role_type);

        $this->createUserWithRole($role->slug);
        $this->put(route('superadmin.master.roles.update', $role), [
            'name' => $role->name,
            'role_type' => M_Role::TYPE_ADMIN,
        ])->assertRedirect()->assertSessionHasErrors('role_type');
        $this->assertSame(M_Role::TYPE_VENDOR, $role->fresh()->role_type);
    }

    public function test_dashboard_module_is_registered_by_migration_without_demo_users(): void
    {
        $this->assertDatabaseHas('permissions', ['slug' => 'dashboard', 'name' => 'Dashboard']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_module_permissions_can_no_longer_be_created_from_a_superadmin_form(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $this->get(route('superadmin.master.index'))
            ->assertOk()
            ->assertDontSee('create-module-dialog')
            ->assertDontSee('Tambah modul');

        $this->post('/superadmin/access/permissions', ['name' => 'Modul Baru'])
            ->assertNotFound();

        $this->assertDatabaseMissing('permissions', ['slug' => 'modul-baru']);
    }

    public function test_role_permissions_are_authoritative_for_module_access(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $role = M_Role::create(['name' => 'Admin Operasional', 'slug' => 'admin-operasional']);
        $permission = M_Permission::create(['name' => 'Laporan', 'slug' => 'laporan']);
        $user = $this->createUserWithRole($role->slug, ['module_access' => ['laporan']]);

        $this->assertFalse($user->fresh()->hasModuleAccess('laporan'));

        $this->put(route('superadmin.access.sync', $role), [
            'permissions' => [$permission->id],
        ])->assertRedirect();

        $this->assertTrue($user->fresh()->hasModuleAccess('laporan'));

        $this->put(route('superadmin.access.sync', $role), [])
            ->assertRedirect();

        $this->assertFalse($user->fresh()->hasModuleAccess('laporan'));
        $this->assertSame(['laporan'], $user->fresh()->module_access);
    }

    public function test_dashboard_permission_middleware_applies_role_toggles(): void
    {
        $role = M_Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $permission = M_Permission::firstOrCreate(['slug' => 'dashboard'], ['name' => 'Dashboard']);
        $role->permissions()->attach($permission);
        $admin = $this->createUserWithRole($role->slug);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $role->permissions()->detach($permission);

        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_dashboard_access_is_role_only_and_not_managed_as_user_actions(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $role = M_Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $dashboard = M_Permission::firstOrCreate(['slug' => 'dashboard'], ['name' => 'Dashboard']);
        $reports = M_Permission::create(['name' => 'Laporan', 'slug' => 'laporan']);
        $role->permissions()->syncWithoutDetaching([$dashboard->id, $reports->id]);

        $this->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertSee('role="switch"', false)
            ->assertSee('class="checkbox"', false)
            ->assertSee('data-module-slug="laporan"', false)
            ->assertDontSee('data-module-slug="dashboard"', false);

        $this->post(route('superadmin.users.store'), [
            'name' => 'Admin Dashboard Saja',
            'email' => 'admin-dashboard@example.test',
            'role_id' => $role->id,
            'password' => 'password123',
            'is_active' => 1,
            'module_access_configured' => 1,
            'module_access' => [],
            'module_actions_configured' => 1,
            'module_actions' => [],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $user = M_User::where('email', 'admin-dashboard@example.test')->firstOrFail();

        $this->assertTrue($user->hasModuleAccess('dashboard'));
        $this->assertFalse($user->hasModuleAccess('laporan'));
        $this->assertDatabaseMissing('user_permission_actions', [
            'user_id' => $user->id,
            'permission_id' => $dashboard->id,
        ]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_user_module_access_can_only_be_a_subset_of_role_access(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $role = M_Role::create(['name' => 'Koordinator', 'slug' => 'koordinator']);
        $reports = M_Permission::create(['name' => 'Laporan', 'slug' => 'laporan']);
        $orders = M_Permission::create(['name' => 'Pesanan', 'slug' => 'pesanan']);
        M_Permission::create(['name' => 'Tagihan', 'slug' => 'tagihan']);
        $role->permissions()->attach([$reports->id, $orders->id]);

        $this->post(route('superadmin.users.store'), [
            'name' => 'User Modul Terbatas',
            'email' => 'limited@example.test',
            'role_id' => $role->id,
            'password' => 'password123',
            'is_active' => 1,
            'module_access_configured' => 1,
            'module_access' => ['laporan'],
            'module_actions_configured' => 1,
            'module_actions' => [],
        ])->assertRedirect();

        $user = M_User::where('email', 'limited@example.test')->firstOrFail();
        $this->assertSame(['laporan'], $user->module_access);
        $this->assertTrue($user->hasModuleAccess('laporan'));
        $this->assertFalse($user->hasModuleAccess('pesanan'));

        $this->put(route('superadmin.users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role_id' => $role->id,
            'is_active' => 1,
            'module_access_configured' => 1,
            'module_actions_configured' => 1,
            'module_actions' => [],
        ])->assertRedirect();

        $this->assertSame([], $user->fresh()->module_access);
        $this->assertFalse($user->fresh()->hasModuleAccess('laporan'));

        $this->post(route('superadmin.users.store'), [
            'name' => 'User Tidak Valid',
            'email' => 'invalid-module@example.test',
            'role_id' => $role->id,
            'password' => 'password123',
            'is_active' => 1,
            'module_access_configured' => 1,
            'module_access' => ['laporan', 'tagihan'],
            'module_actions_configured' => 1,
            'module_actions' => [],
        ])->assertSessionHasErrors('module_access');

        $this->assertDatabaseMissing('users', ['email' => 'invalid-module@example.test']);
    }

    public function test_user_action_grants_respect_explicitly_unchecked_vendor_actions(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $role = M_Role::where('slug', 'vendor')->firstOrFail();
        $permission = M_Permission::firstOrCreate(
            ['slug' => 'input-penerimaan-sj-hrc-tml'],
            ['name' => 'Input Penerimaan SJ-HRC TML']
        );

        $this->post(route('superadmin.users.store'), [
            'name' => 'Vendor Tanpa Aksi',
            'email' => 'vendor-no-action@example.test',
            'role_id' => $role->id,
            'password' => 'password123',
            'is_active' => 1,
            'module_access_configured' => 1,
            'module_access' => ['input-penerimaan-sj-hrc-tml'],
            'module_actions_configured' => 1,
            'module_actions' => [],
        ])->assertRedirect();

        $user = M_User::where('email', 'vendor-no-action@example.test')->firstOrFail();
        $this->assertDatabaseHas('user_permission_actions', [
            'user_id' => $user->id,
            'permission_id' => $permission->id,
            'can_create' => false,
        ]);
    }

    public function test_seeder_grants_dashboard_access_to_admin_and_vendor_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin', 'vendor'] as $slug) {
            $role = M_Role::where('slug', $slug)->firstOrFail();
            $this->assertTrue($role->permissions()->where('permissions.slug', 'dashboard')->exists());
        }

        $adminRole = M_Role::where('slug', 'admin')->firstOrFail();
        $this->assertSame(M_Role::TYPE_ADMIN, $adminRole->role_type);
        $this->assertSame(M_Role::TYPE_VENDOR, M_Role::where('slug', 'vendor')->value('role_type'));
        $this->assertSame(M_Role::TYPE_SUPERADMIN, M_Role::where('slug', 'superadmin')->value('role_type'));
        $adminRole->permissions()->detach(
            M_Permission::where('slug', 'dashboard')->firstOrFail()
        );

        $this->seed(DatabaseSeeder::class);

        $this->assertFalse($adminRole->permissions()->where('permissions.slug', 'dashboard')->exists());
    }

    public function test_only_superadmin_is_protected_and_roles_in_use_cannot_be_deleted(): void
    {
        $this->actingAs($this->createUserWithRole('superadmin'));

        $superadminRole = M_Role::where('slug', 'superadmin')->firstOrFail();
        $this->put(route('superadmin.master.roles.update', $superadminRole), [
            'name' => 'Root Changed',
        ])->assertRedirect()->assertSessionHasErrors();

        $this->delete(route('superadmin.master.roles.destroy', $superadminRole))
            ->assertRedirect()
            ->assertSessionHasErrors();

        $unusedRole = M_Role::create(['name' => 'Role Kosong', 'slug' => 'role-kosong']);
        $this->delete(route('superadmin.master.roles.destroy', $unusedRole))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('roles', ['id' => $unusedRole->id]);

        $roleInUse = M_Role::create(['name' => 'Operator', 'slug' => 'operator']);
        $this->createUserWithRole($roleInUse->slug);

        $this->delete(route('superadmin.master.roles.destroy', $roleInUse))
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('roles', ['id' => $roleInUse->id]);
    }

    public function test_supplier_used_by_a_receipt_cannot_be_deleted(): void
    {
        $superadmin = $this->createUserWithRole('superadmin');
        $this->actingAs($superadmin);
        $supplier = M_Supplier::create(['company_name' => 'PT Terhubung']);
        M_SjHrcReceipt::create([
            'supplier_id' => $supplier->id,
            'created_by' => $superadmin->id,
            'document_number' => 'SJ-TETAP-DIPAKAI',
            'arrival_date' => '2026-12-03',
        ])->delete();

        $this->delete(route('superadmin.master.suppliers.destroy', $supplier))
            ->assertRedirect()
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }

    public function test_non_superadmin_cannot_manage_master_data(): void
    {
        $this->actingAs($this->createUserWithRole('admin'));

        $this->get(route('superadmin.master.index'))->assertForbidden();
        $this->post(route('superadmin.master.roles.store'), ['name' => 'Operator'])
            ->assertForbidden();
    }

    private function createUserWithRole(string $slug, array $attributes = []): M_User
    {
        $roleType = match ($slug) {
            'superadmin' => M_Role::TYPE_SUPERADMIN,
            'vendor' => M_Role::TYPE_VENDOR,
            default => M_Role::TYPE_ADMIN,
        };
        $role = M_Role::firstOrCreate(
            ['slug' => $slug],
            ['name' => str($slug)->headline()->toString(), 'role_type' => $roleType]
        );

        return M_User::create(array_merge([
            'name' => 'Test '.$slug,
            'email' => uniqid($slug.'.', true).'@example.test',
            'password' => 'password123',
            'role_id' => $role->id,
            'is_active' => true,
        ], $attributes));
    }
}
