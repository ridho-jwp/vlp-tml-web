<?php

namespace App\Http\Controllers;

use App\Http\Requests\SyncRolePermissionsRequest;
use App\Models\M_ActivityLog;
use App\Models\M_Role;
use Illuminate\Http\RedirectResponse;

class C_SuperadminAccess extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('superadmin.master.index');
    }

    public function syncRole(SyncRolePermissionsRequest $request, M_Role $role): RedirectResponse
    {
        if ($role->slug === 'superadmin') {
            return back()->withErrors(['error' => 'Akses Superadmin tidak dapat dibatasi.']);
        }

        $permissionIds = $request->validated()['permissions'] ?? [];
        $role->permissions()->sync($permissionIds);

        M_ActivityLog::record('sync_access', "Memperbarui hak akses role {$role->name}");

        return back()->with('success', "Hak akses role {$role->name} berhasil diperbarui.");
    }
}
