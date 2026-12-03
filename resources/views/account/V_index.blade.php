@extends('layouts.V_master')

@section('title', 'Kelola Akun')

@section('content')
<div class="mx-auto max-w-xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Kelola Akun</h1>
        <p class="text-sm text-muted-foreground">Perbarui nama, email, atau password akun Anda.</p>
    </div>

    @if (session('success'))
        <div class="rounded-md bg-emerald-500/10 p-3 text-sm text-emerald-600">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-md bg-destructive/10 p-3 text-sm text-destructive">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="card-content pt-6">
            <form method="POST" action="{{ route('account.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="mb-1 block text-sm font-medium">Nama</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="input w-full">
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="input w-full">
                </div>

                <div class="border-t border-border pt-4">
                    <p class="mb-3 text-xs font-medium text-muted-foreground">Ubah Password (opsional)</p>
                    <div class="space-y-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium">Password Saat Ini</label>
                            <input type="password" name="current_password" class="input w-full" placeholder="Wajib diisi jika ganti password">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">Password Baru</label>
                            <input type="password" name="password" minlength="8" class="input w-full" placeholder="Min. 8 karakter">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" minlength="8" class="input w-full" placeholder="Ulangi password baru">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-full">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</div>
@endsection
