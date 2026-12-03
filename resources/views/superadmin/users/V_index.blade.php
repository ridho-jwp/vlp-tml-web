@extends('layouts.V_master')

@section('title', 'Kelola User')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="mb-1 text-sm font-medium text-primary">Manajemen akun</p>
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Kelola User</h1>
            <p class="mt-1 text-sm text-muted-foreground">Atur akun dan aktifkan modul yang telah diizinkan untuk role masing-masing.</p>
        </div>
        <button type="button" onclick="openAddModal()" class="btn btn-primary">
            <i data-lucide="user-plus"></i> Tambah user
        </button>
    </div>

    @if (session('success'))
        <div role="status" data-ajax-toast data-toast-type="success" class="rounded-lg border border-emerald-500/20 bg-emerald-500/10 p-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" data-ajax-toast data-toast-type="error" class="rounded-lg border border-destructive/20 bg-destructive/10 p-3 text-sm text-destructive">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="card">
        <div class="card-content overflow-x-auto p-0">
            <table class="w-full min-w-[800px] text-left text-sm">
                <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Modul aktif</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($users as $user)
                        @php
                            $availableModules = $user->role?->permissions ?? collect();
                            $activeModules = $availableModules->filter(
                                fn ($permission) => $permission->slug === 'dashboard'
                                    || $user->module_access === null
                                    || in_array($permission->slug, $user->module_access, true)
                            );
                            $userModuleActions = $user->permissionActions
                                ->keyBy(fn ($action) => $action->permission?->slug)
                                ->map(fn ($action) => [
                                    'create' => $action->can_create,
                                    'update' => $action->can_update,
                                    'delete' => $action->can_delete,
                                ]);
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-muted-foreground">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded bg-muted px-2 py-0.5 text-xs font-medium">{{ $user->role?->name }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($user->role?->slug === 'superadmin')
                                    <span class="rounded-full bg-primary/10 px-2 py-1 text-xs font-medium text-primary">Akses penuh</span>
                                @else
                                    <span class="font-medium">{{ $activeModules->count() }}</span>
                                    <span class="text-muted-foreground">/ {{ $availableModules->count() }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($user->is_active)
                                    <span class="rounded-full bg-emerald-500/10 px-2 py-1 text-xs font-medium text-emerald-600">Aktif</span>
                                @else
                                    <span class="rounded-full bg-destructive/10 px-2 py-1 text-xs font-medium text-destructive">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button"
                                            onclick='openEditModal(@json($user->id), @json($user->name), @json($user->email), @json($user->role_id), @json($user->is_active), @json($user->module_access), @json($userModuleActions))'
                                            class="btn btn-outline h-8 px-3 text-xs">Ubah</button>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('superadmin.users.destroy', $user) }}" data-ajax-form data-confirm="Hapus user ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-destructive h-8 px-3 text-xs">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-muted-foreground">Belum ada user.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $users->links() }}</div>
</div>

<div id="add-user-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="add-user-title">
    <div class="card max-h-[92vh] w-full max-w-2xl overflow-y-auto">
        <div class="card-header flex flex-row items-start justify-between gap-4">
            <div>
                <h2 id="add-user-title" class="card-title text-base">Tambah User</h2>
                <p class="mt-1 text-sm text-muted-foreground">Hak modul user dibatasi oleh modul yang aktif pada role.</p>
            </div>
            <button type="button" onclick="closeAddModal()" class="btn btn-ghost btn-icon" aria-label="Tutup">✕</button>
        </div>
        <div class="card-content">
            <form method="POST" action="{{ route('superadmin.users.store') }}" data-ajax-form class="space-y-5">
                @csrf
                <input type="hidden" name="module_access_configured" value="1">
                <input type="hidden" name="module_actions_configured" value="1">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="add-name" class="mb-1 block text-sm font-medium">Nama</label>
                        <input id="add-name" type="text" name="name" required maxlength="255" class="input w-full" placeholder="Nama lengkap">
                    </div>
                    <div>
                        <label for="add-email" class="mb-1 block text-sm font-medium">Email</label>
                        <input id="add-email" type="email" name="email" required maxlength="255" class="input w-full" placeholder="email@contoh.com">
                    </div>
                    <div>
                        <label for="add-role" class="mb-1 block text-sm font-medium">Role</label>
                        <select name="role_id" id="add-role" required class="select w-full" onchange="toggleUserRoleFields('add', null)">
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" data-role-type="{{ $role->role_type }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="add-password" class="mb-1 block text-sm font-medium">Password</label>
                        <input id="add-password" type="password" name="password" required minlength="8" class="input w-full" placeholder="Minimal 8 karakter">
                    </div>
                </div>

                <fieldset class="space-y-3 rounded-xl border border-border p-4">
                    <legend class="px-1 text-sm font-semibold">Akses Modul User</legend>
                    <p class="text-xs text-muted-foreground">Modul yang tersedia mengikuti role. Pilihan awal untuk user baru adalah semua modul role tersebut.</p>
                    @foreach ($roles as $role)
                        @php
                            $userManageablePermissions = $role->permissions
                                ->reject(fn ($permission) => $permission->slug === 'dashboard');
                        @endphp
                        <div data-module-access-group="add" data-role-id="{{ $role->id }}" class="hidden space-y-2">
                            @if ($role->slug === 'superadmin')
                                <p class="rounded-lg bg-primary/10 p-3 text-sm text-primary">Superadmin memiliki akses penuh; pilihan modul tidak membatasi akun ini.</p>
                            @elseif ($userManageablePermissions->isEmpty())
                                <p class="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">Tidak ada modul operasional yang dapat diatur per user. Akses Dashboard mengikuti role.</p>
                            @else
                                <div class="space-y-2">
                                    @foreach ($userManageablePermissions as $permission)
                                        <div data-module-access-row class="grid grid-cols-[1fr_auto] items-center gap-4 rounded-xl border border-border bg-card px-4 py-3 transition hover:border-primary/40">
                                            <div class="min-w-0">
                                                <span class="block text-sm font-medium">{{ $permission->name }}</span>
                                                <span class="block truncate text-xs text-muted-foreground">{{ $permission->slug }}</span>
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <input type="checkbox" name="module_access[]" value="{{ $permission->slug }}"
                                                       data-module-access-input data-module-slug="{{ $permission->slug }}" data-module-form="add"
                                                       checked disabled tabindex="-1" aria-hidden="true" class="sr-only">
                                                <span data-module-access-status data-active="true" class="module-access-status">Aktif</span>
                                                <button type="button" role="switch" aria-checked="true"
                                                        aria-label="Akses {{ $permission->name }}" data-module-access-toggle
                                                        disabled class="switch module-access-switch"></button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </fieldset>

                <fieldset class="space-y-3 rounded-xl border border-border p-4">
                    <legend class="px-1 text-sm font-semibold">Izin Aksi User</legend>
                    <p class="text-xs text-muted-foreground">Hak tambah, edit, dan hapus hanya ditampilkan untuk modul operasional yang diaktifkan. Dashboard mengikuti role.</p>
                    @foreach ($roles as $role)
                        @php
                            $userManageablePermissions = $role->permissions
                                ->reject(fn ($permission) => $permission->slug === 'dashboard');
                        @endphp
                        <div data-module-action-group="add" data-role-id="{{ $role->id }}" class="hidden space-y-3">
                            @if ($role->slug === 'superadmin')
                                <p class="rounded-lg bg-primary/10 p-3 text-sm text-primary">Superadmin mengelola akses, bukan menggunakan modul operasional.</p>
                            @elseif ($userManageablePermissions->isEmpty())
                                <p class="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">Dashboard tidak memiliki hak Tambah, Edit, atau Hapus.</p>
                            @else
                                @foreach ($userManageablePermissions as $permission)
                                    @php
                                        $availableActions = $permission->slug === 'laporan-penerimaan-sj-hrc'
                                            ? ['update' => 'Edit', 'delete' => 'Hapus']
                                            : ['create' => 'Tambah', 'update' => 'Edit', 'delete' => 'Hapus'];
                                    @endphp
                                    <div data-module-action-item data-module-slug="{{ $permission->slug }}" class="hidden rounded-xl border border-border bg-card p-4">
                                        <p class="mb-3 text-sm font-semibold">{{ $permission->name }}</p>
                                        <div class="grid gap-2 sm:grid-cols-3">
                                            @foreach ($availableActions as $action => $label)
                                                <label data-module-action-choice class="permission-action-choice flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border px-3 py-2 text-sm">
                                                    <input type="checkbox"
                                                           name="module_actions[{{ $permission->slug }}][{{ $action }}]"
                                                           value="1"
                                                           data-module-action
                                                           data-module-slug="{{ $permission->slug }}"
                                                           data-action="{{ $action }}"
                                                           disabled
                                                           @checked($role->role_type === 'mitrakerja' && $permission->slug === 'input-penerimaan-sj-hrc-tml' && $action === 'create')
                                                           class="checkbox">
                                                    <span class="font-medium">{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @endforeach
                </fieldset>

                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-border px-4 py-3 text-sm">
                    <input type="checkbox" name="is_active" value="1" checked class="checkbox">
                    <span class="font-medium">Akun aktif</span>
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeAddModal()" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah user</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div id="edit-user-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="edit-user-title">
    <div class="card max-h-[92vh] w-full max-w-2xl overflow-y-auto">
        <div class="card-header flex flex-row items-start justify-between gap-4">
            <div>
                <h2 id="edit-user-title" class="card-title text-base">Ubah User</h2>
                <p class="mt-1 text-sm text-muted-foreground">User hanya dapat mengaktifkan modul yang diizinkan oleh role.</p>
            </div>
            <button type="button" onclick="closeEditModal()" class="btn btn-ghost btn-icon" aria-label="Tutup">✕</button>
        </div>
        <div class="card-content">
            <form id="edit-user-form" method="POST" data-ajax-form class="space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="module_access_configured" value="1">
                <input type="hidden" name="module_actions_configured" value="1">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit-name" class="mb-1 block text-sm font-medium">Nama</label>
                        <input type="text" name="name" id="edit-name" required maxlength="255" class="input w-full">
                    </div>
                    <div>
                        <label for="edit-email" class="mb-1 block text-sm font-medium">Email</label>
                        <input type="email" name="email" id="edit-email" required maxlength="255" class="input w-full">
                    </div>
                    <div>
                        <label for="edit-role" class="mb-1 block text-sm font-medium">Role</label>
                        <select name="role_id" id="edit-role" required class="select w-full" onchange="toggleUserRoleFields('edit', null)">
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" data-role-type="{{ $role->role_type }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit-password" class="mb-1 block text-sm font-medium">Password baru</label>
                        <input type="password" name="password" id="edit-password" minlength="8" class="input w-full" placeholder="Kosongkan jika tidak diubah">
                    </div>
                </div>

                <fieldset class="space-y-3 rounded-xl border border-border p-4">
                    <legend class="px-1 text-sm font-semibold">Akses Modul User</legend>
                    <p class="text-xs text-muted-foreground">Matikan modul di sini untuk membatasi user tanpa mengubah hak akses role.</p>
                    @foreach ($roles as $role)
                        @php
                            $userManageablePermissions = $role->permissions
                                ->reject(fn ($permission) => $permission->slug === 'dashboard');
                        @endphp
                        <div data-module-access-group="edit" data-role-id="{{ $role->id }}" class="hidden space-y-2">
                            @if ($role->slug === 'superadmin')
                                <p class="rounded-lg bg-primary/10 p-3 text-sm text-primary">Superadmin memiliki akses penuh; pilihan modul tidak membatasi akun ini.</p>
                            @elseif ($userManageablePermissions->isEmpty())
                                <p class="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">Tidak ada modul operasional yang dapat diatur per user. Akses Dashboard mengikuti role.</p>
                            @else
                                <div class="space-y-2">
                                    @foreach ($userManageablePermissions as $permission)
                                        <div data-module-access-row class="grid grid-cols-[1fr_auto] items-center gap-4 rounded-xl border border-border bg-card px-4 py-3 transition hover:border-primary/40">
                                            <div class="min-w-0">
                                                <span class="block text-sm font-medium">{{ $permission->name }}</span>
                                                <span class="block truncate text-xs text-muted-foreground">{{ $permission->slug }}</span>
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <input type="checkbox" name="module_access[]" value="{{ $permission->slug }}"
                                                       data-module-access-input data-module-slug="{{ $permission->slug }}" data-module-form="edit"
                                                       disabled tabindex="-1" aria-hidden="true" class="sr-only">
                                                <span data-module-access-status data-active="false" class="module-access-status">Nonaktif</span>
                                                <button type="button" role="switch" aria-checked="false"
                                                        aria-label="Akses {{ $permission->name }}" data-module-access-toggle
                                                        disabled class="switch module-access-switch"></button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </fieldset>

                <fieldset class="space-y-3 rounded-xl border border-border p-4">
                    <legend class="px-1 text-sm font-semibold">Izin Aksi User</legend>
                    <p class="text-xs text-muted-foreground">Hak tambah, edit, dan hapus hanya ditampilkan untuk modul operasional yang diaktifkan. Dashboard mengikuti role.</p>
                    @foreach ($roles as $role)
                        @php
                            $userManageablePermissions = $role->permissions
                                ->reject(fn ($permission) => $permission->slug === 'dashboard');
                        @endphp
                        <div data-module-action-group="edit" data-role-id="{{ $role->id }}" class="hidden space-y-3">
                            @if ($role->slug === 'superadmin')
                                <p class="rounded-lg bg-primary/10 p-3 text-sm text-primary">Superadmin mengelola akses, bukan menggunakan modul operasional.</p>
                            @elseif ($userManageablePermissions->isEmpty())
                                <p class="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">Dashboard tidak memiliki hak Tambah, Edit, atau Hapus.</p>
                            @else
                                @foreach ($userManageablePermissions as $permission)
                                    @php
                                        $availableActions = $permission->slug === 'laporan-penerimaan-sj-hrc'
                                            ? ['update' => 'Edit', 'delete' => 'Hapus']
                                            : ['create' => 'Tambah', 'update' => 'Edit', 'delete' => 'Hapus'];
                                    @endphp
                                    <div data-module-action-item data-module-slug="{{ $permission->slug }}" class="hidden rounded-xl border border-border bg-card p-4">
                                        <p class="mb-3 text-sm font-semibold">{{ $permission->name }}</p>
                                        <div class="grid gap-2 sm:grid-cols-3">
                                            @foreach ($availableActions as $action => $label)
                                                <label data-module-action-choice class="permission-action-choice flex min-h-11 cursor-pointer items-center gap-3 rounded-lg border px-3 py-2 text-sm">
                                                    <input type="checkbox"
                                                           name="module_actions[{{ $permission->slug }}][{{ $action }}]"
                                                           value="1"
                                                           data-module-action
                                                           data-module-slug="{{ $permission->slug }}"
                                                           data-action="{{ $action }}"
                                                           disabled
                                                           class="checkbox">
                                                    <span class="font-medium">{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    @endforeach
                </fieldset>

                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-border px-4 py-3 text-sm">
                    <input type="checkbox" name="is_active" id="edit-active" value="1" class="checkbox">
                    <span class="font-medium">Akun aktif</span>
                </label>

                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeEditModal()" class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleUserRoleFields(prefix, selectedModules, selectedActions) {
    const roleSelect = document.getElementById(prefix + '-role');
    if (!roleSelect) return;
    const roleId = String(roleSelect.value);
    const roleType = roleSelect.options[roleSelect.selectedIndex]?.dataset?.roleType;

    document.querySelectorAll('[data-module-access-group="' + prefix + '"]').forEach(group => {
        const active = group.dataset.roleId === roleId;
        group.classList.toggle('hidden', !active);
        group.querySelectorAll('input[data-module-access-input]').forEach(input => {
            input.disabled = !active;
            const row = input.closest('[data-module-access-row]');
            const toggle = row?.querySelector('[data-module-access-toggle]');
            if (toggle) toggle.disabled = !active;
            if (active && selectedModules !== undefined) {
                input.checked = selectedModules === null || selectedModules.includes(input.value);
            }
            syncModuleAccessState(input);
        });
    });

    document.querySelectorAll('[data-module-action-group="' + prefix + '"]').forEach(group => {
        const active = group.dataset.roleId === roleId;
        group.classList.toggle('hidden', !active);
        group.querySelectorAll('input[data-module-action]').forEach(input => {
            if (!active) {
                input.disabled = true;
                return;
            }

            const moduleSlug = input.dataset.moduleSlug;
            const action = input.dataset.action;
            input.checked = selectedActions !== undefined
                ? Boolean(selectedActions?.[moduleSlug]?.[action])
                : roleType === 'mitrakerja'
                    && moduleSlug === 'input-penerimaan-sj-hrc-tml'
                    && action === 'create';
            syncModuleActionChoice(input);
        });
    });

    updateUserActionVisibility(prefix);
}

function updateUserActionVisibility(prefix) {
    const roleSelect = document.getElementById(prefix + '-role');
    if (!roleSelect) return;
    const roleId = String(roleSelect.value);
    const accessGroup = Array.from(document.querySelectorAll('[data-module-access-group="' + prefix + '"]'))
        .find(group => group.dataset.roleId === roleId);
    const enabledModules = new Set(
        Array.from(accessGroup?.querySelectorAll('input[data-module-access-input]:checked') ?? [])
            .map(input => input.dataset.moduleSlug)
    );

    document.querySelectorAll('[data-module-action-group="' + prefix + '"]').forEach(group => {
        const roleActive = group.dataset.roleId === roleId;
        group.classList.toggle('hidden', !roleActive);
        group.querySelectorAll('[data-module-action-item]').forEach(item => {
            const moduleActive = roleActive && enabledModules.has(item.dataset.moduleSlug);
            item.classList.toggle('hidden', !moduleActive);
            item.querySelectorAll('input[data-module-action]').forEach(input => {
                input.disabled = !moduleActive;
                syncModuleActionChoice(input);
            });
        });
    });
}

function syncModuleAccessState(input) {
    const row = input.closest('[data-module-access-row]');
    const toggle = row?.querySelector('[data-module-access-toggle]');
    const status = row?.querySelector('[data-module-access-status]');
    if (toggle) toggle.setAttribute('aria-checked', String(input.checked));
    if (status) {
        status.textContent = input.checked ? 'Aktif' : 'Nonaktif';
        status.dataset.active = String(input.checked);
    }
}

function syncModuleActionChoice(input) {
    input.closest('[data-module-action-choice]')?.classList.toggle('is-checked', input.checked);
}

function resetModuleGroups(prefix, checked) {
    document.querySelectorAll('[data-module-access-group="' + prefix + '"] input[data-module-access-input]').forEach(input => {
        input.checked = checked;
        syncModuleAccessState(input);
    });
}

document.addEventListener('click', event => {
    const toggle = event.target.closest?.('[data-module-access-toggle]');
    if (!toggle || toggle.disabled) return;

    const input = toggle.closest('[data-module-access-row]')?.querySelector('input[data-module-access-input]');
    if (!input || input.disabled) return;

    input.checked = !input.checked;
    syncModuleAccessState(input);
    updateUserActionVisibility(input.dataset.moduleForm);
});

document.addEventListener('change', event => {
    const input = event.target.matches?.('input[data-module-action]') ? event.target : null;
    if (input) syncModuleActionChoice(input);
});

function openAddModal() {
    const form = document.querySelector('#add-user-modal form');
    form.reset();
    resetModuleGroups('add', true);
    toggleUserRoleFields('add', null);
    const modal = document.getElementById('add-user-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeAddModal() {
    const modal = document.getElementById('add-user-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openEditModal(id, name, email, roleId, isActive, moduleAccess, moduleActions) {
    const modal = document.getElementById('edit-user-modal');
    const form = document.getElementById('edit-user-form');
    form.reset();
    form.action = '/superadmin/users/' + id;
    document.getElementById('edit-name').value = name;
    document.getElementById('edit-email').value = email;
    document.getElementById('edit-role').value = roleId;
    document.getElementById('edit-active').checked = isActive;
    resetModuleGroups('edit', false);
    toggleUserRoleFields('edit', Array.isArray(moduleAccess) ? moduleAccess : null, moduleActions || {});
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeEditModal() {
    const modal = document.getElementById('edit-user-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function initializeUserForms() {
    toggleUserRoleFields('add');
    toggleUserRoleFields('edit');
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeUserForms);
} else {
    initializeUserForms();
}
document.addEventListener('ajax:content-updated', initializeUserForms);
</script>
@endpush
