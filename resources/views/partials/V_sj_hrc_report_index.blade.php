@php
    $hasAdvancedFilters = filled($filters['supplier_id'] ?? null)
        || filled($filters['arrival_from'] ?? null)
        || filled($filters['arrival_to'] ?? null);
    $canEditBatches = auth()->user()->canPerformModuleAction('laporan-penerimaan-sj-hrc', 'update');
    $canDeleteBatches = auth()->user()->canPerformModuleAction('laporan-penerimaan-sj-hrc', 'delete');
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="mb-1 text-sm font-medium text-primary">Penerimaan material</p>
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Laporan SJ-HRC</h1>
            <p class="mt-1 text-sm text-muted-foreground">Tinjau penerimaan per batch atau kelompokkan menurut surat jalan.</p>
        </div>
        <div class="dropdown" data-dropdown>
            <button type="button" class="btn btn-primary" data-dropdown-trigger aria-expanded="false">
                <i data-lucide="download"></i> Export
                <i data-lucide="chevron-down" class="h-4 w-4"></i>
            </button>
            <div class="dropdown-content end" style="min-width: 13rem;">
                <a href="{{ route('sj-hrc.report.export-pdf', request()->query()) }}" class="dropdown-item">
                    <i data-lucide="file-text"></i> Export PDF SJ
                </a>
                <a href="{{ route('sj-hrc.report.export', request()->query()) }}" class="dropdown-item">
                    <i data-lucide="file-spreadsheet"></i> Export Data Excel
                </a>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-500/20 bg-emerald-500/10 p-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-destructive/20 bg-destructive/10 p-3 text-sm text-destructive">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="flex flex-wrap gap-2" role="group" aria-label="Pilih tampilan laporan">
        <a href="{{ route('sj-hrc.report.index', array_merge(request()->except('page'), ['mode' => 'batch'])) }}"
           @class(['btn btn-primary' => $mode === 'batch', 'btn btn-outline' => $mode !== 'batch'])
           @if ($mode === 'batch') aria-current="page" @endif>
            Per Batch
        </a>
        <a href="{{ route('sj-hrc.report.index', array_merge(request()->except('page'), ['mode' => 'receipt'])) }}"
           @class(['btn btn-primary' => $mode === 'receipt', 'btn btn-outline' => $mode !== 'receipt'])
           @if ($mode === 'receipt') aria-current="page" @endif>
            Per Surat Jalan
        </a>
    </div>

    <form method="GET" action="{{ route('sj-hrc.report.index') }}" class="card">
        <input type="hidden" name="mode" value="{{ $mode }}">
        <div class="card-content space-y-3 p-4">
            <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                <label class="form-item min-w-0 flex-1 text-sm font-medium">
                    Pencarian cepat
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="No. surat jalan, supplier, atau batch" maxlength="100" class="input w-full">
                </label>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="search"></i> Cari
                    </button>
                    <a href="{{ route('sj-hrc.report.index', ['mode' => $mode]) }}" class="btn btn-outline">Reset</a>
                    <button type="button" data-filter-toggle aria-controls="sj-hrc-report-filter-panel"
                            aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}" class="btn btn-outline">
                        <i data-lucide="sliders-horizontal"></i> Filter
                        @if ($hasAdvancedFilters)
                            <span class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">Aktif</span>
                        @endif
                    </button>
                </div>
                <div id="sj-hrc-report-filter-panel" data-filter-panel class="sj-hrc-filter-panel sm:col-span-2"
                     @unless ($hasAdvancedFilters) hidden @endunless>
                    <div>
                        <h2 class="text-sm font-semibold">Filter lanjutan</h2>
                        <p class="mt-1 text-xs text-muted-foreground">Saring supplier dan rentang tanggal kedatangan.</p>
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

    @if ($mode === 'batch')
        <section class="card">
            <div class="card-content overflow-x-auto p-0">
                <table class="w-full min-w-[1100px] text-left text-sm">
                    <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">No. Surat Jalan</th>
                            <th class="px-4 py-3">Supplier</th>
                            <th class="px-4 py-3">Batch</th>
                            <th class="px-4 py-3">Ukuran</th>
                            <th class="px-4 py-3">Weight</th>
                            <th class="px-4 py-3">Diinput oleh</th>
                            <th class="px-4 py-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($items as $item)
                            @php($receipt = $item->receipt)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3">{{ $receipt->arrival_date->format('d M Y') }}</td>
                                <td class="px-4 py-3 font-medium">{{ $receipt->document_number }}</td>
                                <td class="px-4 py-3">{{ $receipt->supplier?->company_name ?? '—' }}</td>
                                <td class="px-4 py-3 font-semibold">{{ $item->batch }}</td>
                                <td class="whitespace-nowrap px-4 py-3">{{ $item->size_a }} × {{ $item->size_b }}</td>
                                <td class="px-4 py-3">{{ $item->weight }}</td>
                                <td class="px-4 py-3">{{ $receipt->creator?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-end">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <a href="{{ route('sj-hrc.report.receipts.show', $receipt) }}"
                                           class="btn btn-outline h-8 px-2.5 text-xs">Lihat SJ</a>
                                        @if ($receipt->images->isNotEmpty())
                                            <a href="{{ route('sj-hrc.report.receipts.pdf', $receipt) }}"
                                               class="btn btn-outline h-8 px-2.5 text-xs">PDF</a>
                                        @endif
                                        @if ($canEditBatches)
                                            <button type="button" data-report-item-edit
                                                    data-update-url="{{ route('sj-hrc.report.items.update', $item) }}"
                                                    data-batch="{{ $item->batch }}"
                                                    data-size-a="{{ $item->size_a }}"
                                                    data-size-b="{{ $item->size_b }}"
                                                    data-weight="{{ $item->weight }}"
                                                    class="btn btn-outline h-8 px-2.5 text-xs">Edit</button>
                                        @endif
                                        @if ($canDeleteBatches)
                                            <form method="POST" action="{{ route('sj-hrc.report.items.destroy', $item) }}"
                                                  data-ajax-form data-confirm="Arsipkan batch {{ $item->batch }} dari surat jalan {{ $receipt->document_number }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-destructive h-8 px-2.5 text-xs">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                    Tidak ada batch yang cocok dengan pencarian atau filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted-foreground">
                Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} batch
            </p>
            {{ $items->links() }}
        </div>
    @else
        <section class="space-y-3">
            @forelse ($receipts as $receipt)
                <details class="card group">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-4 p-4">
                        <div class="min-w-0">
                            <p class="truncate font-semibold">{{ $receipt->document_number }}</p>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ $receipt->supplier?->company_name ?? '—' }} · {{ $receipt->arrival_date->format('d M Y') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3 text-sm text-muted-foreground">
                            <span>{{ $receipt->items->count() }} batch</span>
                            <span>{{ $receipt->images->count() }} scan</span>
                            <i data-lucide="chevron-down" class="size-4 transition group-open:rotate-180"></i>
                        </div>
                    </summary>
                    <div class="space-y-4 border-t border-border p-4">
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('sj-hrc.report.receipts.show', $receipt) }}" class="btn btn-outline btn-sm">
                                <i data-lucide="scan-eye"></i> Lihat surat jalan
                            </a>
                            @if ($receipt->images->isNotEmpty())
                                <a href="{{ route('sj-hrc.report.receipts.pdf', $receipt) }}" class="btn btn-outline btn-sm">
                                    <i data-lucide="file-down"></i> Unduh PDF
                                </a>
                            @endif
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[760px] text-left text-sm">
                                <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                                    <tr>
                                        <th class="px-3 py-2">No.</th>
                                        <th class="px-3 py-2">Batch</th>
                                        <th class="px-3 py-2">Ukuran</th>
                                        <th class="px-3 py-2">Weight</th>
                                        <th class="px-3 py-2 text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border">
                                    @forelse ($receipt->items as $item)
                                        <tr>
                                            <td class="px-3 py-2">{{ $loop->iteration }}</td>
                                            <td class="px-3 py-2 font-semibold">{{ $item->batch }}</td>
                                            <td class="px-3 py-2">{{ $item->size_a }} × {{ $item->size_b }}</td>
                                            <td class="px-3 py-2">{{ $item->weight }}</td>
                                            <td class="px-3 py-2 text-end">
                                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                    @if ($canEditBatches)
                                                        <button type="button" data-report-item-edit
                                                                data-update-url="{{ route('sj-hrc.report.items.update', $item) }}"
                                                                data-batch="{{ $item->batch }}"
                                                                data-size-a="{{ $item->size_a }}"
                                                                data-size-b="{{ $item->size_b }}"
                                                                data-weight="{{ $item->weight }}"
                                                                class="btn btn-outline h-8 px-2.5 text-xs">Edit</button>
                                                    @endif
                                                    @if ($canDeleteBatches)
                                                        <form method="POST" action="{{ route('sj-hrc.report.items.destroy', $item) }}"
                                                              data-ajax-form data-confirm="Arsipkan batch {{ $item->batch }} dari surat jalan {{ $receipt->document_number }}?">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-destructive h-8 px-2.5 text-xs">Hapus</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-3 py-5 text-center text-muted-foreground">Tidak ada batch aktif.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>
            @empty
                <div class="card p-8 text-center text-sm text-muted-foreground">
                    Tidak ada surat jalan yang cocok dengan pencarian atau filter.
                </div>
            @endforelse
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted-foreground">
                Menampilkan {{ $receipts->firstItem() ?? 0 }}–{{ $receipts->lastItem() ?? 0 }} dari {{ $receipts->total() }} surat jalan
            </p>
            {{ $receipts->links() }}
        </div>
    @endif

    @if ($canEditBatches)
        <dialog data-report-edit-dialog class="dialog" aria-labelledby="sj-hrc-report-edit-title">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-primary">Ubah rincian</p>
                    <h2 id="sj-hrc-report-edit-title" class="dialog-title">Edit batch</h2>
                    <p class="dialog-desc">Perubahan hanya berlaku pada batch ini.</p>
                </div>
                <button type="button" data-dialog-close class="btn btn-ghost btn-icon" aria-label="Tutup form edit">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <form method="POST" data-report-edit-form class="mt-5 space-y-4">
                @csrf
                @method('PUT')
                <label class="form-item text-sm font-medium">
                    Batch
                    <input type="text" name="batch" required maxlength="100" class="input w-full">
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="form-item text-sm font-medium">
                        Ukuran A
                        <input type="text" name="size_a" required maxlength="50" class="input w-full">
                    </label>
                    <label class="form-item text-sm font-medium">
                        Ukuran B
                        <input type="text" name="size_b" required maxlength="50" class="input w-full">
                    </label>
                </div>
                <label class="form-item text-sm font-medium">
                    Weight
                    <input type="text" name="weight" required maxlength="50" class="input w-full">
                </label>
                <div class="dialog-footer">
                    <button type="button" data-dialog-close class="btn btn-outline">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                </div>
            </form>
        </dialog>
    @endif
</div>

@include('partials.V_sj_hrc_image_viewer')

@push('scripts')
    @vite('resources/js/sj-hrc-module.js')
@endpush
