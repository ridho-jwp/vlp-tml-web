@extends('layouts.V_master')

@section('title', 'Kelola Penyimpanan')

@php
    $formatBytes = static function (int $bytes): string {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = (int) floor(log($bytes, 1024));
        $pow = min($pow, count($units) - 1);

        return number_format($bytes / (1024 ** $pow), 2).' '.$units[$pow];
    };
@endphp

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Kelola Penyimpanan Gambar</h1>
        <p class="text-sm text-muted-foreground">Pantau kapasitas scan surat jalan di folder project dan pindahkan ke drive lain tanpa memutus tampilan data.</p>
    </div>

    {{-- Notifikasi sukses ditangani oleh toast global di V_master --}}

    @if (session('warning'))
        <div class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-700 dark:text-amber-300">
            {{ session('warning') }}
        </div>
    @endif

    @if (session('info'))
        <div class="rounded-lg border border-blue-500/30 bg-blue-500/10 px-4 py-3 text-sm text-blue-700 dark:text-blue-300">
            {{ session('info') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive">
            <ul class="list-disc space-y-1 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-3">
        <div class="card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Gambar di Folder Project</p>
            <p class="mt-2 text-3xl font-bold">{{ number_format($projectCount) }}</p>
            <p class="mt-1 truncate text-xs text-muted-foreground" title="{{ $projectPath }}">{{ $projectPath }}</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Ukuran Total di Project</p>
            <p class="mt-2 text-3xl font-bold">{{ $formatBytes($projectBytes) }}</p>
            <p class="mt-1 text-xs text-muted-foreground">Siap dipindahkan ke drive tujuan</p>
        </div>

        <div class="card p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">Gambar di Drive Eksternal</p>
            <p class="mt-2 text-3xl font-bold">{{ number_format($externalCount) }}</p>
            <p class="mt-1 text-xs text-muted-foreground">Total {{ $formatBytes($externalBytes) }} (tetap tampil di sistem)</p>
        </div>
    </div>

    <div class="card p-6 space-y-6">
        <div>
            <h2 class="text-lg font-semibold">Pengaturan Path Tujuan</h2>
            <p class="text-sm text-muted-foreground">Contoh untuk Windows Server: <code>D:\lvp-tml-storage\sj-hrc</code></p>
        </div>

        <form method="POST" action="{{ route('superadmin.storage.path') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="target_path" class="mb-1.5 block text-sm font-medium">Path Tujuan Penyimpanan</label>
                <input
                    id="target_path"
                    type="text"
                    name="target_path"
                    value="{{ old('target_path', $setting?->target_path) }}"
                    placeholder="D:\lvp-tml-storage\sj-hrc"
                    class="input w-full max-w-xl"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">
                Simpan Path Tujuan
            </button>
        </form>

        <div class="border-t border-border pt-6">
            <h3 class="text-base font-semibold">Pindahkan Gambar dari Project ke Drive Tujuan</h3>
            <p class="mt-1 text-sm text-muted-foreground">
                Semua gambar yang masih berada di folder project akan disalin ke path tujuan, diverifikasi, lalu dihapus dari folder project.
                Data dan tampilan foto pada surat jalan maupun export PDF tetap berjalan normal.
            </p>

            <form
                id="storage-migrate-form"
                method="POST"
                action="{{ route('superadmin.storage.migrate') }}"
                class="mt-4"
                data-confirm-message="Pindahkan {{ $projectCount }} gambar ({{ $formatBytes($projectBytes) }}) ke {{ $setting?->target_path ?? 'path tujuan' }}?"
            >
                @csrf
                <button
                    type="submit"
                    class="btn btn-destructive"
                    @disabled($projectCount === 0 || empty($setting?->target_path))
                >
                    Pindah {{ number_format($projectCount) }} Gambar Sekarang
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('storage-migrate-form');
        const dialog = document.getElementById('ajax-confirm-dialog');
        if (!form || !dialog) return;

        let confirmed = false;
        const titleEl = document.getElementById('ajax-confirm-title');
        const messageEl = dialog.querySelector('[data-confirm-message]');
        const submitBtn = dialog.querySelector('[data-confirm-submit]');

        form.addEventListener('submit', function (e) {
            if (confirmed) return;
            e.preventDefault();

            if (titleEl) titleEl.textContent = 'Konfirmasi Pindah Penyimpanan';
            if (messageEl) messageEl.textContent = form.getAttribute('data-confirm-message') || '';
            if (submitBtn) submitBtn.textContent = 'Ya, Pindahkan';

            const onConfirm = function () {
                confirmed = true;
                dialog.close();
                submitBtn?.removeEventListener('click', onConfirm);
                form.submit();
            };

            submitBtn?.addEventListener('click', onConfirm, { once: true });
            dialog.showModal();
        });
    })();
</script>
@endpush
