<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\M_ActivityLog;
use App\Models\M_Permission;
use App\Models\M_Role;
use App\Models\M_Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class C_SuperadminMaster extends Controller
{
    public function index(): View
    {
        $roles = M_Role::withCount('users')->with('permissions')->orderBy('id')->get();
        $permissions = M_Permission::orderBy('name')->get();
        $suppliers = M_Supplier::withCount([
            'sjHrcReceipts as sj_hrc_receipts_count' => fn ($query) => $query->withTrashed(),
        ])->orderBy('company_name')->get();

        return view('superadmin.master.V_index', compact('roles', 'permissions', 'suppliers'));
    }

    public function storeRole(StoreRoleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = DB::transaction(function () use ($data) {
            $role = M_Role::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'role_type' => $data['role_type'],
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);

            return $role;
        });

        M_ActivityLog::record('create_role', "Menambahkan master role {$role->name}");

        return back()->with('success', 'Master role berhasil ditambahkan.');
    }

    public function updateRole(UpdateRoleRequest $request, M_Role $role): RedirectResponse
    {
        if ($role->slug === 'superadmin') {
            return back()->withErrors(['error' => 'Role Superadmin tidak dapat diubah.']);
        }

        $data = $request->validated();
        if ($role->users()->exists() && $role->hasType($data['role_type']) === false) {
            return back()->withErrors([
                'role_type' => 'Jenis role tidak dapat diubah selama masih digunakan oleh user.',
            ]);
        }

        DB::transaction(function () use ($role, $data) {
            $role->update([
                'name' => $data['name'],
                'role_type' => $data['role_type'],
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);
        });

        M_ActivityLog::record('update_role', "Memperbarui master role {$role->name}");

        return back()->with('success', 'Master role berhasil diperbarui.');
    }

    public function destroyRole(M_Role $role): RedirectResponse
    {
        if ($role->slug === 'superadmin') {
            return back()->withErrors(['error' => 'Role Superadmin tidak dapat dihapus.']);
        }

        if ($role->users()->exists()) {
            return back()->withErrors(['error' => 'Role masih digunakan oleh user.']);
        }

        $name = $role->name;
        $role->delete();

        M_ActivityLog::record('delete_role', "Menghapus master role {$name}");

        return back()->with('success', 'Master role berhasil dihapus.');
    }

    public function storeSupplier(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = M_Supplier::create($request->validated());

        M_ActivityLog::record('create_supplier', "Menambahkan master supplier {$supplier->company_name}");

        return back()->with('success', 'Master supplier berhasil ditambahkan.');
    }

    public function updateSupplier(UpdateSupplierRequest $request, M_Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        M_ActivityLog::record('update_supplier', "Memperbarui master supplier {$supplier->company_name}");

        return back()->with('success', 'Master supplier berhasil diperbarui.');
    }

    public function destroySupplier(M_Supplier $supplier): RedirectResponse
    {
        if ($supplier->sjHrcReceipts()->withTrashed()->exists()) {
            return back()->withErrors(['error' => 'Supplier sudah digunakan oleh penerimaan surat jalan.']);
        }

        $name = $supplier->company_name;
        $supplier->delete();

        M_ActivityLog::record('delete_supplier', "Menghapus master supplier {$name}");

        return back()->with('success', 'Master supplier berhasil dihapus.');
    }
}
