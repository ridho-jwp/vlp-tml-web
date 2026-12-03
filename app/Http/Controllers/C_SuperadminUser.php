<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\M_ActivityLog;
use App\Models\M_Role;
use App\Models\M_User;
use App\Models\M_UserPermissionAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class C_SuperadminUser extends Controller
{
    public function index(): View
    {
        $users = M_User::with(['role.permissions', 'permissionActions.permission'])->latest()->paginate(15);
        $roles = M_Role::with('permissions')->orderBy('id')->get();

        return view('superadmin.users.V_index', compact('users', 'roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $role = M_Role::findOrFail($data['role_id']);

        $user = DB::transaction(function () use ($data, $request, $role): M_User {
            $user = M_User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'role_id' => $data['role_id'],
                'password' => Hash::make($data['password']),
                'is_active' => $request->boolean('is_active', true),
                'module_access' => $data['module_access'],
            ]);

            $this->syncUserActions($user, $role, $data['module_actions']);

            return $user;
        });

        M_ActivityLog::record('create_user', "Menambahkan user {$user->name} ({$user->email})");

        return back()->with('success', 'User berhasil ditambahkan.');
    }

    public function update(UpdateUserRequest $request, M_User $user): RedirectResponse
    {
        $data = $request->validated();

        $role = M_Role::findOrFail($data['role_id']);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $data['role_id'],
            'is_active' => $request->boolean('is_active'),
            'module_access' => $data['module_access'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        DB::transaction(function () use ($user, $payload, $role, $data): void {
            $user->update($payload);
            $this->syncUserActions($user, $role, $data['module_actions']);
        });

        M_ActivityLog::record('update_user', "Memperbarui user {$user->name} ({$user->email})");

        return back()->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(M_User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'Tidak dapat menghapus akun yang sedang digunakan.']);
        }

        $info = "{$user->name} ({$user->email})";
        $user->delete();

        M_ActivityLog::record('delete_user', "Menghapus user {$info}");

        return back()->with('success', 'User berhasil dihapus.');
    }

    private function syncUserActions(M_User $user, M_Role $role, array $moduleActions): void
    {
        $permissions = $role->permissions()
            ->where('permissions.slug', '!=', 'dashboard')
            ->get();
        $permissionIds = $permissions->modelKeys();

        $user->permissionActions()
            ->whereNotIn('permission_id', $permissionIds)
            ->update([
                'can_create' => false,
                'can_update' => false,
                'can_delete' => false,
            ]);

        foreach ($permissions as $permission) {
            $actions = $moduleActions[$permission->slug] ?? [];

            M_UserPermissionAction::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'permission_id' => $permission->id,
                ],
                [
                    'can_create' => (bool) ($actions['create'] ?? false),
                    'can_update' => (bool) ($actions['update'] ?? false),
                    'can_delete' => (bool) ($actions['delete'] ?? false),
                ]
            );
        }
    }
}
