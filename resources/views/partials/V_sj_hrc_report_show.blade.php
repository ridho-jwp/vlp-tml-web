<div class="sj-hrc-detail-page mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('sj-hrc.report.index') }}" class="text-sm text-primary hover:underline">Kembali ke laporan</a>
            <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-primary">Surat jalan</p>
            <h1 class="mt-1 break-words text-2xl font-bold tracking-tight sm:text-3xl">{{ $receipt->document_number ?: 'Tanpa nomor dokumen' }}</h1>
            <p class="mt-1 text-sm text-muted-foreground">Pratinjau scan penerimaan.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($receipt->images->isNotEmpty())
                <a href="{{ route('sj-hrc.report.receipts.pdf', $receipt) }}" class="btn btn-primary">
                    <i data-lucide="file-down"></i> Unduh PDF
                </a>
            @endif
            <a href="{{ route('sj-hrc.report.index') }}" class="btn btn-outline">Kembali</a>
        </div>
    </div>

    @if ($receipt->images->isEmpty())
        <div role="status" class="rounded-lg border border-amber-500/20 bg-amber-500/10 p-3 text-sm text-amber-800">
            Belum ada scan surat jalan untuk ditampilkan atau diunduh.
        </div>
    @endif

    <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <article class="card sj-hrc-summary-card"><div class="card-content p-4">
            <p class="text-xs font-medium text-muted-foreground">Supplier</p>
            <p class="mt-1 font-semibold">{{ $receipt->supplier?->company_name ?? '—' }}</p>
        </div></article>
        <article class="card sj-hrc-summary-card"><div class="card-content p-4">
            <p class="text-xs font-medium text-muted-foreground">Tanggal kedatangan</p>
            <p class="mt-1 font-semibold">{{ $receipt->arrival_date->format('d/m/Y') }} · {{ $receipt->created_at->copy()->timezone(config('app.business_timezone'))->format('H:i') }} WIB</p>
        </div></article>
        <article class="card sj-hrc-summary-card"><div class="card-content p-4">
            <p class="text-xs font-medium text-muted-foreground">Diinput oleh</p>
            <p class="mt-1 font-semibold">{{ $receipt->creator?->name ?? '—' }}</p>
        </div></article>
    </section>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title text-base">Scan surat jalan</h2>
            <p class="mt-1 text-sm text-muted-foreground">Pilih scan untuk memperbesar. Semua halaman dapat diunduh sebagai satu PDF.</p>
        </div>
        <div class="card-content grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($receipt->images as $image)
                <button type="button" data-image-zoom
                        data-image-url="{{ route('sj-hrc.report.images.show', [$receipt, $image]) }}"
                        data-image-alt="Halaman scan {{ $image->page_number }}"
                        class="sj-hrc-detail-image group overflow-hidden rounded-xl border border-border bg-muted/30 p-2 text-start">
                    <img src="{{ route('sj-hrc.report.images.show', [$receipt, $image]) }}"
                         alt="Halaman scan {{ $image->page_number }}" loading="lazy"
                         class="h-64 w-full rounded-lg object-contain transition group-hover:opacity-90">
                    <span class="mt-2 block text-sm font-medium">Halaman {{ $image->page_number }}</span>
                </button>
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
