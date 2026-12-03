<dialog id="sj-hrc-detail-{{ $receipt->id }}" class="dialog sj-hrc-detail-dialog sj-hrc-detail-view" aria-labelledby="sj-hrc-detail-title-{{ $receipt->id }}">
    <div class="flex items-start justify-between gap-4">
        <div class="dialog-header min-w-0">
            <p class="text-xs font-semibold uppercase tracking-wide text-primary">Detail surat jalan</p>
            <h2 id="sj-hrc-detail-title-{{ $receipt->id }}" class="dialog-title break-words">{{ $receipt->document_number }}</h2>
            <p class="dialog-desc">{{ $receipt->supplier?->company_name ?? 'Supplier tidak tersedia' }}</p>
        </div>
        <button type="button" data-dialog-close class="btn btn-ghost btn-icon shrink-0" aria-label="Tutup detail">
            <i data-lucide="x"></i>
        </button>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-border bg-muted/30 p-4">
            <p class="text-xs font-medium text-muted-foreground">Tanggal kedatangan</p>
            <p class="mt-1 font-semibold">{{ $receipt->arrival_date->format('d M Y') }}</p>
        </div>
        <div class="rounded-xl border border-border bg-muted/30 p-4">
            <p class="text-xs font-medium text-muted-foreground">Diinput oleh</p>
            <p class="mt-1 truncate font-semibold">{{ $receipt->creator?->name ?? '—' }}</p>
        </div>
        <div class="rounded-xl border border-border bg-muted/30 p-4">
            <p class="text-xs font-medium text-muted-foreground">Ringkasan</p>
            <p class="mt-1 font-semibold">{{ $receipt->items->count() }} batch · {{ $receipt->images->count() }} halaman scan</p>
        </div>
    </div>

    <section class="mt-6">
        <h3 class="mb-3 text-sm font-semibold">Rincian batch</h3>
        <div class="grid gap-3 sm:grid-cols-2">
            @forelse ($receipt->items as $item)
                <article class="sj-hrc-detail-batch rounded-xl border border-border p-4">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <span class="rounded-full bg-muted px-2.5 py-1 text-xs font-semibold">Baris {{ $loop->iteration }}</span>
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
                <p class="rounded-lg border border-dashed border-border p-4 text-sm text-muted-foreground">Belum ada rincian batch.</p>
            @endforelse
        </div>
    </section>

    <section class="mt-6">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
            <h3 class="text-sm font-semibold">Foto surat jalan</h3>
            <p class="text-xs text-muted-foreground">Pilih foto untuk memperbesar.</p>
        </div>
        @if ($receipt->images->isNotEmpty())
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($receipt->images as $image)
                    <button type="button" data-image-zoom data-image-url="{{ route('sj-hrc.images.show', $image) }}"
                            data-image-alt="Halaman scan {{ $image->page_number }}"
                            class="sj-hrc-detail-image group overflow-hidden rounded-xl border border-border bg-muted/30 p-2 text-start">
                        <img src="{{ route('sj-hrc.images.show', $image) }}"
                             alt="Halaman scan {{ $image->page_number }}"
                             loading="lazy"
                             class="h-40 w-full rounded-lg object-contain transition group-hover:opacity-90">
                        <span class="mt-2 block text-xs font-medium">Halaman {{ $image->page_number }}</span>
                    </button>
                @endforeach
            </div>
        @else
            <p class="rounded-lg border border-dashed border-border p-4 text-sm text-muted-foreground">Belum ada foto surat jalan.</p>
        @endif
    </section>

    <div class="dialog-footer">
        @if (auth()->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'update'))
            <a href="{{ route('sj-hrc.edit', $receipt) }}" class="btn btn-outline">Edit penerimaan</a>
        @endif
        <button type="button" data-dialog-close class="btn btn-primary">Tutup</button>
    </div>
</dialog>
