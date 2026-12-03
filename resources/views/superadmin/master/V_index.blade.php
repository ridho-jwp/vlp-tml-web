@extends('layouts.V_master')

@section('title', 'Master Data')

@section('content')
<div class="space-y-6">
    <header>
        <p class="mb-1 text-sm font-medium text-primary">Pengaturan sistem</p>
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Kelola Master Data</h1>
        <p class="mt-1 text-sm text-muted-foreground">Kelola role, hak akses modul, dan data supplier.</p>
    </header>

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

    <div data-tabs>
        <nav role="tablist" aria-label="Navigasi master data" class="tabs-list sticky top-16 z-20 w-full overflow-x-auto shadow-sm backdrop-blur sm:w-fit">
            <button id="master-tab-roles" type="button" role="tab" aria-controls="master-panel-roles" aria-selected="true" data-tab-trigger="roles" data-state="active" class="tab-trigger shrink-0">
                <i data-lucide="shield-check"></i> Role & Hak Akses
            </button>
            <button id="master-tab-suppliers" type="button" role="tab" aria-controls="master-panel-suppliers" aria-selected="false" data-tab-trigger="suppliers" data-state="inactive" class="tab-trigger shrink-0">
                <i data-lucide="building-2"></i> Supplier
            </button>
        </nav>

        <section id="master-panel-roles" role="tabpanel" aria-labelledby="master-tab-roles" data-tab-panel="roles" class="mt-6 space-y-6">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="card"><div class="card-content p-5">
                    <p class="text-sm text-muted-foreground">Role terdaftar</p>
                    <p class="mt-1 text-2xl font-semibold">{{ $roles->count() }}</p>
                </div></div>
                <div class="card"><div class="card-content p-5">
                    <p class="text-sm text-muted-foreground">Modul tersedia</p>
                    <p class="mt-1 text-2xl font-semibold">{{ $permissions->count() }}</p>
                </div></div>
                <div class="card"><div class="card-content p-5">
                    <p class="text-sm text-muted-foreground">Hak akses role</p>
                    <p class="mt-1 text-2xl font-semibold">Role + User</p>
                </div></div>
            </div>

            <section class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight">Daftar Role</h2>
                        <p class="text-sm text-muted-foreground">Semua role selain Superadmin dapat diubah dan dihapus.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" data-dialog-open="create-role-dialog" class="btn btn-primary">
                            <i data-lucide="plus"></i> Tambah role
                        </button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-content overflow-x-auto p-0">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th class="px-4 py-3">Nama role</th>
                                    <th class="px-4 py-3">Slug</th>
                                    <th class="px-4 py-3">Jenis</th>
                                    <th class="px-4 py-3">Pengguna</th>
                                    <th class="px-4 py-3">Modul diizinkan</th>
                                    <th class="px-4 py-3 text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @forelse ($roles as $role)
                                    <tr>
                                        <td class="px-4 py-3 font-medium">
                                            {{ $role->name }}
                                            @if ($role->slug === 'superadmin')
                                                <span class="ms-1 rounded bg-muted px-2 py-0.5 text-[11px] text-muted-foreground">Dilindungi</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-mono text-xs text-muted-foreground">{{ $role->slug }}</td>
                                        <td class="px-4 py-3">
                                            {{ $role->role_type === 'mitrakerja' ? 'Mitra Kerja' : ($role->role_type === 'superadmin' ? 'Superadmin' : 'Admin') }}
                                        </td>
                                        <td class="px-4 py-3">{{ $role->users_count }}</td>
                                        <td class="px-4 py-3">{{ $role->slug === 'superadmin' ? 'Penuh' : $role->permissions->count() }}</td>
                                        <td class="px-4 py-3 text-end">
                                            @if ($role->slug !== 'superadmin')
                                                <div class="inline-flex items-center gap-2">
                                                    <button type="button" data-dialog-open="edit-role-{{ $role->id }}" class="btn btn-outline h-8 px-3 text-xs">Ubah</button>
                                                    <form method="POST" action="{{ route('superadmin.master.roles.destroy', $role) }}" data-ajax-form data-confirm="Hapus role ini? Role yang masih digunakan user tidak dapat dihapus.">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-destructive h-8 px-3 text-xs">Hapus</button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="text-xs text-muted-foreground">Role Superadmin dilindungi</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-4 py-8 text-center text-sm text-muted-foreground">Belum ada role.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="text-sm text-muted-foreground">Akses setiap role diatur saat menambah atau mengubah role. Akses user tetap dibatasi oleh modul yang diberikan kepada role-nya.</p>
            </section>
        </section>

        <section id="master-panel-suppliers" role="tabpanel" aria-labelledby="master-tab-suppliers" data-tab-panel="suppliers" class="mt-6 space-y-4" hidden>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight">Master Supplier</h2>
                    <p class="text-sm text-muted-foreground">Kelola nama perusahaan dan informasi kontak supplier.</p>
                </div>
                <button type="button" data-dialog-open="create-supplier-dialog" class="btn btn-primary">
                    <i data-lucide="plus"></i> Tambah supplier
                </button>
            </div>

            <div class="card">
                <div class="card-content overflow-x-auto p-0">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3">Perusahaan</th>
                                <th class="px-4 py-3">Telepon</th>
                                <th class="px-4 py-3">Alamat</th>
                                <th class="px-4 py-3">Penerimaan</th>
                                <th class="px-4 py-3 text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($suppliers as $supplier)
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ $supplier->company_name }}</td>
                                    <td class="px-4 py-3 text-muted-foreground">{{ $supplier->phone ?: '—' }}</td>
                                    <td class="max-w-sm truncate px-4 py-3 text-muted-foreground">{{ $supplier->address ?: 'Alamat belum diisi' }}</td>
                                    <td class="px-4 py-3">{{ $supplier->sj_hrc_receipts_count }}</td>
                                    <td class="px-4 py-3 text-end">
                                        <div class="inline-flex items-center gap-2">
                                            <button type="button" data-dialog-open="edit-supplier-{{ $supplier->id }}" class="btn btn-outline h-8 px-3 text-xs">Ubah</button>
                                            @if ($supplier->sj_hrc_receipts_count === 0)
                                                <form method="POST" action="{{ route('superadmin.master.suppliers.destroy', $supplier) }}" data-ajax-form data-confirm="Hapus data supplier ini?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-destructive h-8 px-3 text-xs">Hapus</button>
                                                </form>
                                            @else
                                                <button type="button" disabled title="Supplier sudah digunakan oleh penerimaan" class="btn btn-outline h-8 cursor-not-allowed px-3 text-xs opacity-50">Hapus</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-sm text-muted-foreground">Belum ada data supplier.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <dialog id="create-role-dialog" class="dialog master-modal master-modal-wide">
        <div class="p-6">
            <div class="dialog-header">
                <h2 class="dialog-title">Tambah Role</h2>
                <p class="dialog-desc">Slug dibuat otomatis dari nama role. Pilih modul yang boleh diakses role ini.</p>
            </div>
            <form method="POST" action="{{ route('superadmin.master.roles.store') }}" data-ajax-form class="space-y-5">
                @csrf
                <div>
                    <label for="new-role-name" class="mb-1 block text-sm font-medium">Nama role</label>
                    <input id="new-role-name" type="text" name="name" required maxlength="100" class="input w-full" autofocus>
                </div>
                <div>
                    <label for="new-role-type" class="mb-1 block text-sm font-medium">Jenis role</label>
                    <select id="new-role-type" name="role_type" required class="select w-full">
                        <option value="admin">Admin — dashboard seluruh data</option>
                        <option value="mitrakerja">Mitra Kerja — dashboard data sendiri</option>
                    </select>
                    <p class="mt-1 text-xs text-muted-foreground">Nama role bebas; jenis ini menentukan dashboard dan cakupan data.</p>
                </div>
                <fieldset class="space-y-3">
                    <legend class="text-sm font-medium">Modul yang diaktifkan</legend>
                    @if ($permissions->isNotEmpty())
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($permissions as $permission)
                                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border p-3 transition hover:bg-muted/40">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission->id }}" class="mt-0.5 rounded border-border accent-primary">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium">{{ $permission->name }}</span>
                                        <span class="block truncate text-xs text-muted-foreground">{{ $permission->slug }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <p class="rounded-lg border border-dashed border-border p-4 text-sm text-muted-foreground">Belum ada modul akses yang didaftarkan melalui backend.</p>
                    @endif
                </fieldset>
                <div class="dialog-footer">
                    <button type="button" data-dialog-close class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah role</button>
                </div>
            </form>
        </div>
    </dialog>

    @foreach ($roles as $role)
        @if ($role->slug !== 'superadmin')
            <dialog id="edit-role-{{ $role->id }}" class="dialog master-modal master-modal-wide">
                <div class="p-6">
                    <div class="dialog-header">
                        <h2 class="dialog-title">Ubah Role: {{ $role->name }}</h2>
                        <p class="dialog-desc">Slug <span class="font-mono">{{ $role->slug }}</span> tetap untuk menjaga relasi dan aturan akses sistem.</p>
                    </div>
                    <form method="POST" action="{{ route('superadmin.master.roles.update', $role) }}" data-ajax-form class="space-y-5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label for="role-name-{{ $role->id }}" class="mb-1 block text-sm font-medium">Nama role</label>
                            <input id="role-name-{{ $role->id }}" type="text" name="name" required maxlength="100" value="{{ $role->name }}" class="input w-full" autofocus>
                        </div>
                        <div>
                            <p class="mb-1 text-sm font-medium">Jenis role</p>
                            @if ($role->users_count > 0)
                                <input type="hidden" name="role_type" value="{{ $role->role_type }}">
                                <div class="rounded-lg border border-border bg-muted/40 px-3 py-2 text-sm">
                                    {{ $role->role_type === 'mitrakerja' ? 'Mitra Kerja — dashboard data sendiri' : 'Admin — dashboard seluruh data' }}
                                </div>
                                <p class="mt-1 text-xs text-muted-foreground">Jenis dikunci karena role sudah digunakan. Pindahkan user ke role lain sebelum mengubah jenisnya.</p>
                            @else
                                <select id="role-type-{{ $role->id }}" name="role_type" required aria-label="Jenis role" class="select w-full">
                                    <option value="admin" @selected($role->role_type === 'admin')>Admin — dashboard seluruh data</option>
                                    <option value="mitrakerja" @selected($role->role_type === 'mitrakerja')>Mitra Kerja — dashboard data sendiri</option>
                                </select>
                                <p class="mt-1 text-xs text-muted-foreground">Jenis role menentukan dashboard dan cakupan data.</p>
                            @endif
                        </div>
                        <fieldset class="space-y-3">
                            <legend class="text-sm font-medium">Modul yang diaktifkan</legend>
                            @if ($permissions->isNotEmpty())
                                <div class="grid gap-2 sm:grid-cols-2">
                                    @foreach ($permissions as $permission)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-border p-3 transition hover:bg-muted/40">
                                            <input type="checkbox"
                                                   name="permissions[]"
                                                   value="{{ $permission->id }}"
                                                   @checked($role->permissions->contains('id', $permission->id))
                                                   class="mt-0.5 rounded border-border accent-primary">
                                            <span class="min-w-0">
                                                <span class="block text-sm font-medium">{{ $permission->name }}</span>
                                                <span class="block truncate text-xs text-muted-foreground">{{ $permission->slug }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <p class="rounded-lg border border-dashed border-border p-4 text-sm text-muted-foreground">Belum ada modul akses yang didaftarkan melalui backend.</p>
                            @endif
                        </fieldset>
                        <div class="dialog-footer">
                            <button type="button" data-dialog-close class="btn btn-outline">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                        </div>
                    </form>
                </div>
            </dialog>
        @endif
    @endforeach

    <dialog id="create-supplier-dialog" class="dialog master-modal">
        <div class="p-6">
            <div class="dialog-header">
                <h2 class="dialog-title">Tambah Supplier</h2>
                <p class="dialog-desc">Masukkan identitas dan informasi kontak perusahaan.</p>
            </div>
            <form method="POST" action="{{ route('superadmin.master.suppliers.store') }}" data-ajax-form class="space-y-4">
                @csrf
                <div>
                    <label for="new-supplier-name" class="mb-1 block text-sm font-medium">Nama perusahaan</label>
                    <input id="new-supplier-name" type="text" name="company_name" required maxlength="255" class="input w-full">
                </div>
                <div>
                    <label for="new-supplier-phone" class="mb-1 block text-sm font-medium">Nomor telepon</label>
                    <input id="new-supplier-phone" type="text" name="phone" maxlength="50" class="input w-full">
                </div>
                <div>
                    <label for="new-supplier-address" class="mb-1 block text-sm font-medium">Alamat</label>
                    <textarea id="new-supplier-address" name="address" maxlength="500" rows="3" class="input w-full"></textarea>
                </div>
                <div class="dialog-footer">
                    <button type="button" data-dialog-close class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan supplier</button>
                </div>
            </form>
        </div>
    </dialog>

    @foreach ($suppliers as $supplier)
        <dialog id="edit-supplier-{{ $supplier->id }}" class="dialog master-modal">
            <div class="p-6">
                <div class="dialog-header">
                    <h2 class="dialog-title">Ubah Supplier</h2>
                    <p class="dialog-desc">Perbarui informasi kontak supplier.</p>
                </div>
                <form method="POST" action="{{ route('superadmin.master.suppliers.update', $supplier) }}" data-ajax-form class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="supplier-name-{{ $supplier->id }}" class="mb-1 block text-sm font-medium">Nama perusahaan</label>
                        <input id="supplier-name-{{ $supplier->id }}" type="text" name="company_name" required maxlength="255" value="{{ $supplier->company_name }}" class="input w-full">
                    </div>
                    <div>
                        <label for="supplier-phone-{{ $supplier->id }}" class="mb-1 block text-sm font-medium">Nomor telepon</label>
                        <input id="supplier-phone-{{ $supplier->id }}" type="text" name="phone" maxlength="50" value="{{ $supplier->phone }}" class="input w-full">
                    </div>
                    <div>
                        <label for="supplier-address-{{ $supplier->id }}" class="mb-1 block text-sm font-medium">Alamat</label>
                        <textarea id="supplier-address-{{ $supplier->id }}" name="address" maxlength="500" rows="3" class="input w-full">{{ $supplier->address }}</textarea>
                    </div>
                    <div class="dialog-footer">
                        <button type="button" data-dialog-close class="btn btn-outline">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                    </div>
                </form>
            </div>
        </dialog>
    @endforeach
</div>
@endsection
