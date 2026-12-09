@php
    $hasAdvancedFilters = filled($filters['supplier_id'] ?? null)
        || filled($filters['arrival_from'] ?? null)
        || filled($filters['arrival_to'] ?? null);
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="mb-1 text-sm font-medium text-primary">Penerimaan material</p>
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Penerimaan SJ-HRC</h1>
            <p class="mt-1 text-sm text-muted-foreground">Cari dan tinjau surat jalan, rincian batch, serta hasil scan.</p>
        </div>
        @if (auth()->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'create'))
            <a href="{{ route('sj-hrc.create') }}" class="btn btn-primary">
                <i data-lucide="plus"></i> Input penerimaan
            </a>
        @endif
    </div>

    @if (session('success'))
        <div
            id="sj-hrc-toast-success"
            role="status"
            class="fixed right-5 top-16 z-50 rounded-lg border border-emerald-400/60 border-l-4 border-l-emerald-500 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-md transition-opacity duration-300"
        >
            {{ session('success') }}
        </div>
        <script>
            setTimeout(function () {
                const el = document.getElementById('sj-hrc-toast-success');
                if (el) {
                    el.style.opacity = '0';
                    setTimeout(function () { el.remove(); }, 300);
                }
            }, 3500);
        </script>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-destructive/20 bg-destructive/10 p-3 text-sm text-destructive">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="GET" action="{{ route('sj-hrc.index') }}" class="card">
        <div class="card-content space-y-3 p-4">
            <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                <label class="form-item min-w-0 flex-1 text-sm font-medium">
                    Cari surat jalan atau supplier
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="Ketik nomor dokumen atau nama supplier" maxlength="100" class="input w-full">
                </label>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="search"></i> Cari
                    </button>
                    <a href="{{ route('sj-hrc.index') }}" class="btn btn-outline">Reset</a>
                    <button type="button" data-filter-toggle aria-controls="sj-hrc-filter-panel"
                            aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}" class="btn btn-outline">
                        <i data-lucide="sliders-horizontal"></i> Filter
                        @if ($hasAdvancedFilters)
                            <span class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">Aktif</span>
                        @endif
                    </button>
                </div>
                <div id="sj-hrc-filter-panel" data-filter-panel class="sj-hrc-filter-panel sm:col-span-2" @unless ($hasAdvancedFilters) hidden @endunless>
                    <div>
                        <h2 class="text-sm font-semibold">Filter lanjutan</h2>
                        <p class="mt-1 text-xs text-muted-foreground">Saring berdasarkan supplier atau tanggal kedatangan.</p>
                    </div>
                    <div class="sj-hrc-filter-fields">
                        <label class="form-item text-sm font-medium">
                            Supplier
                            <select name="supplier_id" class="select w-full">
                                <option value="">Semua supplier</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected((string) ($filters['supplier_id'] ?? '') === (string) $supplier->id)>
                                        {{ $supplier->company_name }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label class="form-item text-sm font-medium">
                            Kedatangan dari
                            <input type="date" name="arrival_from" value="{{ $filters['arrival_from'] ?? '' }}" class="input w-full">
                        </label>
                        <label class="form-item text-sm font-medium">
                            Sampai
                            <input type="date" name="arrival_to" value="{{ $filters['arrival_to'] ?? '' }}" class="input w-full">
                        </label>
                    </div>
                    <div class="sj-hrc-filter-submit">
                        <button type="submit" class="btn btn-primary">
                            <i data-lucide="filter"></i> Terapkan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <section class="card">
        <div class="card-content overflow-x-auto p-0">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3">No. Surat Jalan</th>
                        <th class="px-4 py-3">Supplier</th>
                        <th class="px-4 py-3">Tanggal Kedatangan</th>
                        <th class="px-4 py-3">Baris</th>
                        <th class="px-4 py-3">Halaman Scan</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($receipts as $receipt)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $receipt->document_number }}</td>
                            <td class="px-4 py-3">{{ $receipt->supplier?->company_name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $receipt->arrival_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ $receipt->items->count() }}</td>
                            <td class="px-4 py-3">{{ $receipt->images->count() }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" data-dialog-open="sj-hrc-detail-{{ $receipt->id }}"
                                            aria-label="Lihat detail surat jalan {{ $receipt->document_number }}"
                                            class="btn btn-outline h-8 px-3 text-xs">Lihat</button>
                                    @if (auth()->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'update'))
                                        <a href="{{ route('sj-hrc.edit', $receipt) }}" class="btn btn-outline h-8 px-3 text-xs">Edit</a>
                                    @endif
                                    @if (auth()->user()->canPerformModuleAction('input-penerimaan-sj-hrc-tml', 'delete'))
                                        <form method="POST" action="{{ route('sj-hrc.destroy', $receipt) }}" data-ajax-form data-confirm="Arsipkan penerimaan surat jalan {{ $receipt->document_number }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-destructive h-8 px-3 text-xs">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                Tidak ada penerimaan yang cocok dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted-foreground">
            Menampilkan {{ $receipts->firstItem() ?? 0 }}–{{ $receipts->lastItem() ?? 0 }} dari {{ $receipts->total() }} penerimaan
        </p>
        {{ $receipts->links() }}
    </div>

    @foreach ($receipts as $receipt)
        @include('partials.V_sj_hrc_detail_modal', ['receipt' => $receipt])
    @endforeach
</div>

@include('partials.V_sj_hrc_image_viewer')

@push('scripts')
    @vite('resources/js/sj-hrc-module.js')
@endpush
