@extends('layouts.V_master')

@section('title', 'Kelola Akses Role')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Kelola Akses Role</h1>
            <p class="text-sm text-muted-foreground">Atur modul yang dapat diakses oleh masing-masing role.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-md bg-emerald-500/10 p-3 text-sm text-emerald-600">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-md bg-destructive/10 p-3 text-sm text-destructive">{{ $errors->first() }}</div>
    @endif

    {{-- Checklist Akses per Role --}}
    <div class="grid gap-6 md:grid-cols-2">
        @foreach ($roles as $role)
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title text-base">Role: {{ $role->name }}</h2>
                </div>
                <div class="card-content">
                    <form method="POST" action="{{ route('superadmin.access.sync', $role) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        @forelse ($permissions as $perm)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox"
                                       name="permissions[]"
                                       value="{{ $perm->id }}"
                                       @checked($role->permissions->contains('id', $perm->id))
                                       class="rounded border-border">
                                <span>{{ $perm->name }}</span>
                                <span class="text-xs text-muted-foreground">({{ $perm->slug }})</span>
                            </label>
                        @empty
                            <p class="text-xs text-muted-foreground">Belum ada modul akses yang didaftarkan melalui backend.</p>
                        @endforelse
                        <button type="submit" class="btn btn-primary">Simpan Akses {{ $role->name }}</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
