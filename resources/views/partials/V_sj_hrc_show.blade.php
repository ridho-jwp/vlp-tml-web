<div class="sj-hrc-detail-page mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('sj-hrc.index') }}" class="text-sm text-primary hover:underline">Kembali ke daftar</a>
            <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-primary">Detail penerimaan</p>
            <h1 class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-3xl">Surat Jalan {{ $receipt->document_number }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">Tinjau supplier, rincian batch, dan halaman scan dokumen.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('sj-hrc.index') }}" class="btn btn-outline">Tutup detail</a>
            @if (auth()->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'update'))
                <a href="{{ route('sj-hrc.edit', $receipt) }}" class="btn btn-primary">Edit penerimaan</a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-500/20 bg-emerald-500/10 p-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <article class="card sj-hrc-summary-card"><div class="card-content p-4">
            <p class="text-xs font-medium text-muted-foreground">Supplier</p>
            <p class="mt-1 font-semibold">{{ $receipt->supplier?->company_name ?? '—' }}</p>
        </div></article>
        <article class="card sj-hrc-summary-card"><div class="card-content p-4">
            <p class="text-xs font-medium text-muted-foreground">Tanggal kedatangan</p>
            <p class="mt-1 font-semibold">{{ $receipt->arrival_date->format('d M Y') }}</p>
        </div></article>
        <article class="card sj-hrc-summary-card"><div class="card-content p-4">
            <p class="text-xs font-medium text-muted-foreground">Jumlah batch</p>
            <p class="mt-1 font-semibold">{{ $receipt->items->count() }} baris</p>
        </div></article>
        <article class="card sj-hrc-summary-card"><div class="card-content p-4">
            <p class="text-xs font-medium text-muted-foreground">Halaman scan</p>
            <p class="mt-1 font-semibold">{{ $receipt->images->count() }} halaman</p>
        </div></article>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title text-base">Rincian batch</h2>
            <p class="mt-1 text-sm text-muted-foreground">Ukuran ditampilkan sebagai A × B, bukan hasil perkalian.</p>
        </div>
        <div class="card-content grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($receipt->items as $item)
                <article class="sj-hrc-detail-batch rounded-xl border border-border bg-background p-4">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-muted text-sm font-semibold">{{ $loop->iteration }}</span>
                        <span class="truncate text-sm font-semibold">{{ $item->batch }}</span>
                    </div>
                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">Ukuran</dt>
                            <dd class="mt-1 font-medium">{{ $item->size_a }} × {{ $item->size_b }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Weight</dt>
                            <dd class="mt-1 font-medium">{{ $item->weight }}</dd>
                        </div>
                    </dl>
                </article>
            @empty
                <p class="text-sm text-muted-foreground">Belum ada rincian batch.</p>
            @endforelse
        </div>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title text-base">Foto surat jalan</h2>
            <p class="mt-1 text-sm text-muted-foreground">Klik foto untuk memperbesar.</p>
        </div>
        <div class="card-content grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($receipt->images as $image)
                <div class="sj-hrc-detail-image overflow-hidden rounded-xl border border-border">
                    <button type="button" data-image-zoom data-image-url="{{ route('sj-hrc.images.show', $image) }}"
                            data-image-alt="Halaman scan {{ $image->page_number }}"
                            class="group block w-full bg-muted/30 p-2 text-start">
                        <img src="{{ route('sj-hrc.images.show', $image) }}"
                             alt="Halaman scan {{ $image->page_number }}"
                             loading="lazy"
                             class="h-64 w-full rounded-lg object-contain transition group-hover:opacity-90">
                        <span class="mt-2 block text-xs text-muted-foreground">Klik untuk memperbesar</span>
                    </button>
                    <span class="block border-t border-border px-3 py-2 text-sm font-medium">Halaman {{ $image->page_number }}</span>
                </div>
            @empty
                <p class="text-sm text-muted-foreground">Belum ada foto surat jalan.</p>
            @endforelse
        </div>
    </section>
</div>

@include('partials.V_sj_hrc_image_viewer')

@push('scripts')
    @vite('resources/js/sj-hrc-module.js')
@endpush
