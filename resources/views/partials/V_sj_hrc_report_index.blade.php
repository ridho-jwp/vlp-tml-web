@php
    $hasAdvancedFilters = filled($filters['supplier_id'] ?? null)
        || filled($filters['arrival_from'] ?? null)
        || filled($filters['arrival_to'] ?? null);
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="mb-1 text-sm font-medium text-primary">Penerimaan material</p>
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Laporan SJ-HRC</h1>
            <p class="mt-1 text-sm text-muted-foreground">Tinjau penerimaan dan hasil scan per surat jalan.</p>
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

    <form method="GET" action="{{ route('sj-hrc.report.index') }}" class="card">
        <div class="card-content space-y-3 p-4">
            <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                <label class="form-item min-w-0 flex-1 text-sm font-medium">
                    Pencarian cepat
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                           placeholder="No. surat jalan atau supplier" maxlength="100" class="input w-full">
                </label>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="search"></i> Cari
                    </button>
                    <a href="{{ route('sj-hrc.report.index') }}" class="btn btn-outline">Reset</a>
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

    <section class="card">
        <div class="card-content overflow-x-auto p-0">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">No. Surat Jalan</th>
                        <th class="px-4 py-3">Supplier</th>
                        <th class="px-4 py-3">Diinput oleh</th>
                        <th class="px-4 py-3">Halaman scan</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($receipts as $receipt)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $receipt->arrival_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-medium">{{ $receipt->document_number ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $receipt->supplier?->company_name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $receipt->creator?->name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $receipt->images->count() }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    <a href="{{ route('sj-hrc.report.receipts.show', $receipt) }}"
                                       class="btn btn-outline h-8 px-2.5 text-xs">Lihat SJ</a>
                                    @if ($receipt->images->isNotEmpty())
                                        <a href="{{ route('sj-hrc.report.receipts.pdf', $receipt) }}"
                                           class="btn btn-outline h-8 px-2.5 text-xs">PDF</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-muted-foreground">
                                Tidak ada surat jalan yang cocok dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted-foreground">
            Menampilkan {{ $receipts->firstItem() ?? 0 }}–{{ $receipts->lastItem() ?? 0 }} dari {{ $receipts->total() }} surat jalan
        </p>
        {{ $receipts->links() }}
    </div>
</div>

@include('partials.V_sj_hrc_image_viewer')

@push('scripts')
    @vite('resources/js/sj-hrc-module.js')
@endpush
