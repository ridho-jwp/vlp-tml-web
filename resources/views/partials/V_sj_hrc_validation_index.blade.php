@php
    $canUpdateValidation = auth()->user()?->canPerformModuleAction('validasi-sj-hrc', 'update') ?? false;
    $hasAdvancedFilters = filled($filters['supplier_id'] ?? null)
        || filled($filters['arrival_from'] ?? null)
        || filled($filters['arrival_to'] ?? null)
        || filled($filters['validation_status'] ?? null);
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wider text-muted-foreground">SJ HRC</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">Validasi SJ-HRC</h1>
            <p class="mt-1 text-sm text-muted-foreground">Lengkapi nomor surat jalan, validasi data penerimaan, serta export Excel atau PDF.</p>
        </div>
        <div class="dropdown" data-dropdown>
            <button type="button" class="btn btn-primary" data-dropdown-trigger aria-expanded="false">
                <i data-lucide="download"></i> Export
                <i data-lucide="chevron-down" class="h-4 w-4"></i>
            </button>
            <div class="dropdown-content end" style="min-width: 13rem;">
                <a href="{{ route('sj-hrc.validation.export-pdf', request()->query()) }}" class="dropdown-item">
                    <i data-lucide="file-text"></i> Export PDF (ZIP)
                </a>
                <a href="{{ route('sj-hrc.validation.export-photos', request()->query()) }}" class="dropdown-item">
                    <i data-lucide="image"></i> Export Foto (ZIP)
                </a>
                <a href="{{ route('sj-hrc.validation.export', request()->query()) }}" class="dropdown-item">
                    <i data-lucide="file-spreadsheet"></i> Export Data Excel
                </a>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive">
            <ul class="list-disc space-y-1 ps-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('sj-hrc.validation.index') }}" class="card">
        <div class="card-content space-y-4">
            <div class="grid gap-3 sm:grid-cols-[1fr_auto]">
                <input type="text" name="search" data-live-search value="{{ $filters['search'] ?? '' }}"
                       placeholder="Cari nomor surat jalan, supplier, tanggal, atau penginput..." class="input w-full">
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="search"></i> Cari
                    </button>
                    <a href="{{ route('sj-hrc.validation.index') }}" class="btn btn-outline">Reset</a>
                    <button type="button"
                            data-filter-toggle
                            aria-controls="sj-hrc-validation-filter-panel"
                            aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}"
                            class="btn btn-outline">
                        <i data-lucide="sliders-horizontal"></i> Filter
                        @if ($hasAdvancedFilters)
                            <span class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary">Aktif</span>
                        @endif
                    </button>
                </div>
                <div id="sj-hrc-validation-filter-panel" data-filter-panel class="sj-hrc-filter-panel sm:col-span-2"
                     @unless ($hasAdvancedFilters) hidden @endunless>
                    <div>
                        <h2 class="text-sm font-semibold">Filter lanjutan</h2>
                        <p class="mt-1 text-xs text-muted-foreground">Saring supplier, status validasi, dan rentang tanggal kedatangan.</p>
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
                            Status Validasi
                            <select name="validation_status" class="select w-full">
                                <option value="">Semua status</option>
                                <option value="validated" @selected(($filters['validation_status'] ?? '') === 'validated')>Sudah Divalidasi</option>
                                <option value="unvalidated" @selected(($filters['validation_status'] ?? '') === 'unvalidated')>Belum Divalidasi</option>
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
            <table class="w-full min-w-[960px] text-left text-sm">
                <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">No. Surat Jalan</th>
                        <th class="px-4 py-3">Supplier</th>
                        <th class="px-4 py-3">Diinput oleh</th>
                        <th class="px-4 py-3">Status Validasi</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($receipts as $receipt)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $receipt->arrival_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                @if ($canUpdateValidation)
                                    <button type="button"
                                            data-docnum-modal-open
                                            data-update-url="{{ route('sj-hrc.validation.update', $receipt) }}"
                                            data-image-url="{{ $receipt->images->isNotEmpty() ? route('sj-hrc.validation.image', ['receipt' => $receipt, 'v' => $receipt->images->first()?->updated_at?->timestamp]) : '' }}"
                                            data-document-number="{{ $receipt->document_number ?? '' }}"
                                            data-supplier="{{ $receipt->supplier?->company_name ?? '—' }}"
                                            data-arrival-date="{{ $receipt->arrival_date->format('d M Y') }}"
                                            data-creator="{{ $receipt->creator?->name ?? '—' }}"
                                            data-is-validated="{{ $receipt->is_validated ? '1' : '0' }}"
                                            class="group inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-left transition hover:bg-muted">
                                        @if ($receipt->document_number)
                                            <span class="font-medium text-foreground">{{ $receipt->document_number }}</span>
                                        @else
                                            <span class="italic text-muted-foreground">Isi No. SJ...</span>
                                        @endif
                                        <i data-lucide="pencil" class="size-3.5 text-muted-foreground opacity-60 transition group-hover:opacity-100"></i>
                                    </button>
                                @else
                                    <span class="font-medium">{{ $receipt->document_number ?: '—' }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $receipt->supplier?->company_name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $receipt->creator?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($receipt->is_validated)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">
                                        <i data-lucide="check-circle-2" class="size-3.5"></i> Sudah Divalidasi
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-300">
                                        <i data-lucide="clock" class="size-3.5"></i> Belum Divalidasi
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    @if ($canUpdateValidation)
                                        <button type="button"
                                                data-validate-modal-open
                                                data-toggle-url="{{ route('sj-hrc.validation.toggle', $receipt) }}"
                                                data-image-url="{{ $receipt->images->isNotEmpty() ? route('sj-hrc.validation.image', ['receipt' => $receipt, 'v' => $receipt->images->first()?->updated_at?->timestamp]) : '' }}"
                                                data-document-number="{{ $receipt->document_number ?: '—' }}"
                                                data-supplier="{{ $receipt->supplier?->company_name ?? '—' }}"
                                                data-arrival-date="{{ $receipt->arrival_date->format('d M Y') }}"
                                                data-creator="{{ $receipt->creator?->name ?? '—' }}"
                                                data-is-validated="{{ $receipt->is_validated ? '1' : '0' }}"
                                                class="btn btn-sm {{ $receipt->is_validated ? 'btn-outline border-emerald-500/40 text-emerald-600 dark:text-emerald-400' : 'btn-primary' }}"
                                                title="{{ $receipt->is_validated ? 'Sudah divalidasi (klik untuk detail / batalkan)' : 'Validasi surat jalan' }}">
                                            <i data-lucide="{{ $receipt->is_validated ? 'check-check' : 'check' }}" class="size-3.5"></i>
                                        </button>
                                    @endif
                                    @if ($receipt->images->isNotEmpty())
                                        <button type="button"
                                                data-image-zoom
                                                data-image-url="{{ route('sj-hrc.validation.image', ['receipt' => $receipt, 'v' => $receipt->images->first()?->updated_at?->timestamp]) }}"
                                                data-image-alt="Surat Jalan {{ $receipt->document_number ?: '#' . $receipt->id }}"
                                                class="btn btn-outline btn-sm"
                                                title="Lihat foto surat jalan">
                                            <i data-lucide="eye" class="size-3.5"></i>
                                        </button>
                                        <div class="dropdown" data-dropdown>
                                            <button type="button" class="btn btn-outline btn-sm" data-dropdown-trigger aria-expanded="false" title="Download">
                                                <i data-lucide="download" class="size-3.5"></i>
                                            </button>
                                            <div class="dropdown-content end" style="min-width: 10rem;">
                                                <a href="{{ route('sj-hrc.validation.pdf', $receipt) }}" class="dropdown-item">
                                                    <i data-lucide="file-text"></i> PDF
                                                </a>
                                                <a href="{{ route('sj-hrc.validation.photo', $receipt) }}" class="dropdown-item">
                                                    <i data-lucide="image"></i> Foto
                                                </a>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">
                                Belum ada data surat jalan untuk divalidasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($receipts->hasPages())
            <div class="border-t border-border px-4 py-3">
                {{ $receipts->links() }}
            </div>
        @endif
    </section>
</div>
@include('partials.V_sj_hrc_image_viewer')

{{-- Popup 1: Edit No. Surat Jalan --}}
<div id="sj-hrc-docnum-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-2 sm:p-3 backdrop-blur-xs"
     role="dialog"
     aria-modal="true"
     aria-labelledby="docnum-modal-title">
    <div class="grid h-[96vh] w-[98vw] max-w-none overflow-hidden rounded-2xl border border-border bg-background shadow-2xl lg:grid-cols-[1fr_340px]">
        <div class="flex min-h-0 flex-col border-b border-border bg-muted/40 lg:border-b-0 lg:border-e">
            <div class="flex items-center justify-between gap-2 border-b border-border bg-background/80 px-4 py-2 text-xs">
                <span class="font-medium text-muted-foreground">Preview Surat Jalan (scroll untuk membaca)</span>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="docnum-zoom-out" class="btn btn-outline btn-sm h-7 px-2" title="Perkecil">
                        <i data-lucide="zoom-out" class="size-3.5"></i>
                    </button>
                    <span id="docnum-zoom-label" class="min-w-12 text-center font-medium">100%</span>
                    <button type="button" id="docnum-zoom-in" class="btn btn-outline btn-sm h-7 px-2" title="Perbesar">
                        <i data-lucide="zoom-in" class="size-3.5"></i>
                    </button>
                    <button type="button" id="docnum-zoom-reset" class="btn btn-ghost btn-sm h-7 px-2 text-xs">Reset</button>
                </div>
            </div>
            <div class="flex-1 overflow-auto p-4">
                <img id="docnum-modal-image" src="" alt="Preview Surat Jalan" class="hidden h-auto max-w-none rounded-lg shadow-sm" style="width: 100%;">
                <p id="docnum-modal-no-image" class="hidden py-12 text-center text-sm text-muted-foreground">Surat jalan ini belum memiliki foto scan.</p>
            </div>
        </div>

        <div class="flex flex-col justify-between gap-5 overflow-y-auto p-6">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="docnum-modal-title" class="text-lg font-semibold">Edit No. Surat Jalan</h2>
                        <p class="text-xs text-muted-foreground">Cocokkan dan perbaiki nomor surat jalan dengan foto di sebelah kiri.</p>
                    </div>
                    <button type="button" id="docnum-modal-close" class="btn btn-ghost btn-icon size-8" aria-label="Tutup popup">
                        <i data-lucide="x" class="size-4"></i>
                    </button>
                </div>

                <dl class="grid grid-cols-2 gap-3 rounded-xl border border-border bg-muted/25 p-3 text-xs">
                    <div>
                        <dt class="text-muted-foreground">Supplier</dt>
                        <dd id="docnum-modal-supplier" class="mt-0.5 font-medium text-foreground">—</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Tanggal Kedatangan</dt>
                        <dd id="docnum-modal-date" class="mt-0.5 font-medium text-foreground">—</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Diinput oleh</dt>
                        <dd id="docnum-modal-creator" class="mt-0.5 font-medium text-foreground">—</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Status Validasi</dt>
                        <dd id="docnum-modal-status" class="mt-0.5 font-medium">—</dd>
                    </div>
                </dl>

                <form id="docnum-modal-form" method="POST" action="" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <label class="form-item block text-sm font-medium">
                        No. Surat Jalan
                        <input id="docnum-modal-input" type="text" name="document_number" maxlength="100"
                               placeholder="Masukkan nomor surat jalan..." class="input mt-1 w-full">
                    </label>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i data-lucide="save" class="size-4"></i> Simpan No. SJ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Popup 2: Validasi & Anotasi Foto --}}
<div id="sj-hrc-validate-modal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-black/70 p-2 sm:p-3 backdrop-blur-xs"
     role="dialog"
     aria-modal="true"
     aria-labelledby="val-modal-title">
    <div class="grid h-[96vh] w-[98vw] max-w-none overflow-hidden rounded-2xl border border-border bg-background shadow-2xl lg:grid-cols-[1fr_340px]">
        <div class="flex min-h-0 flex-col border-b border-border bg-muted/40 lg:border-b-0 lg:border-e">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-background/80 px-4 py-2 text-xs">
                <div id="val-anno-toolbar-group" class="flex flex-wrap items-center gap-1.5">
                    <button type="button" data-anno-tool="scroll" class="btn btn-primary btn-sm h-7 px-2 text-xs" title="Geser / Scroll">
                        <i data-lucide="hand" class="size-3.5"></i> Geser
                    </button>
                    <button type="button" data-anno-tool="highlighter" class="btn btn-outline btn-sm h-7 px-2 text-xs" title="Stabilo">
                        <i data-lucide="highlighter" class="size-3.5"></i> Stabilo
                    </button>
                    <button type="button" data-anno-tool="pen" class="btn btn-outline btn-sm h-7 px-2 text-xs" title="Pena">
                        <i data-lucide="pen-tool" class="size-3.5"></i> Pena
                    </button>
                    <button type="button" data-anno-tool="text" class="btn btn-outline btn-sm h-7 px-2 text-xs" title="Tambah Catatan Teks">
                        <i data-lucide="type" class="size-3.5"></i> Catatan
                    </button>
                    <div class="mx-1 h-4 w-px bg-border"></div>
                    <button type="button" data-anno-color="#facc15" class="size-5 rounded-full border-2 border-foreground bg-yellow-400" title="Kuning"></button>
                    <button type="button" data-anno-color="#ef4444" class="size-5 rounded-full border border-border bg-red-500" title="Merah"></button>
                    <button type="button" data-anno-color="#2563eb" class="size-5 rounded-full border border-border bg-blue-600" title="Biru"></button>
                    <button type="button" data-anno-color="#22c55e" class="size-5 rounded-full border border-border bg-green-500" title="Hijau"></button>
                    <div class="mx-1 h-4 w-px bg-border"></div>
                    <button type="button" id="val-anno-undo" class="btn btn-ghost btn-sm h-7 px-2 text-xs" title="Undo">
                        <i data-lucide="undo-2" class="size-3.5"></i>
                    </button>
                    <button type="button" id="val-anno-clear" class="btn btn-ghost btn-sm h-7 px-2 text-xs text-destructive" title="Bersihkan Coretan">
                        <i data-lucide="eraser" class="size-3.5"></i>
                    </button>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="val-zoom-out" class="btn btn-outline btn-sm h-7 px-2" title="Perkecil">
                        <i data-lucide="zoom-out" class="size-3.5"></i>
                    </button>
                    <span id="val-zoom-label" class="min-w-12 text-center font-medium">100%</span>
                    <button type="button" id="val-zoom-in" class="btn btn-outline btn-sm h-7 px-2" title="Perbesar">
                        <i data-lucide="zoom-in" class="size-3.5"></i>
                    </button>
                    <button type="button" id="val-zoom-reset" class="btn btn-ghost btn-sm h-7 px-2 text-xs">Reset</button>
                </div>
            </div>
            <div class="flex-1 overflow-auto p-4">
                <div id="val-modal-canvas-wrap" class="relative inline-block hidden" style="width: 100%;">
                    <img id="val-modal-image" src="" alt="Preview Surat Jalan" class="block h-auto w-full max-w-none rounded-lg shadow-sm select-none">
                    <canvas id="val-anno-canvas" class="absolute inset-0 h-full w-full rounded-lg" style="pointer-events: none; touch-action: none;"></canvas>
                    <div id="val-inline-note-box" class="absolute z-20 hidden items-center gap-1 rounded-lg border border-border bg-background/95 p-1 shadow-lg">
                        <input id="val-inline-note-input" type="text" placeholder="Ketik catatan..." class="input h-7 w-44 text-xs">
                        <button type="button" id="val-inline-note-ok" class="btn btn-primary btn-sm h-7 px-2 text-xs" title="Tempel catatan">
                            <i data-lucide="check" class="size-3.5"></i>
                        </button>
                        <button type="button" id="val-inline-note-cancel" class="btn btn-ghost btn-sm h-7 px-2 text-xs" title="Batal">
                            <i data-lucide="x" class="size-3.5"></i>
                        </button>
                    </div>
                </div>
                <p id="val-modal-no-image" class="hidden py-12 text-center text-sm text-muted-foreground">Surat jalan ini belum memiliki foto scan.</p>
            </div>
        </div>

        <div class="flex flex-col justify-between gap-5 overflow-y-auto p-6">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="val-modal-title" class="text-lg font-semibold">Validasi Surat Jalan</h2>
                        <p class="text-xs text-muted-foreground">Tandai atau beri catatan pada foto jika perlu, lalu klik Simpan &amp; Validasi.</p>
                    </div>
                    <button type="button" id="val-modal-close" class="btn btn-ghost btn-icon size-8" aria-label="Tutup popup">
                        <i data-lucide="x" class="size-4"></i>
                    </button>
                </div>

                <dl class="grid grid-cols-2 gap-3 rounded-xl border border-border bg-muted/25 p-3 text-xs">
                    <div class="col-span-2">
                        <dt class="text-muted-foreground">No. Surat Jalan</dt>
                        <dd id="val-modal-docnum" class="mt-0.5 text-sm font-semibold text-foreground">—</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Supplier</dt>
                        <dd id="val-modal-supplier" class="mt-0.5 font-medium text-foreground">—</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Tanggal Kedatangan</dt>
                        <dd id="val-modal-date" class="mt-0.5 font-medium text-foreground">—</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Diinput oleh</dt>
                        <dd id="val-modal-creator" class="mt-0.5 font-medium text-foreground">—</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Status Validasi</dt>
                        <dd id="val-modal-status" class="mt-0.5 font-medium">—</dd>
                    </div>
                </dl>

                <form id="val-modal-toggle-form" method="POST" action="" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="annotated_image" id="val-annotated-image-input" value="">
                    <button id="val-modal-submit-btn" type="submit" class="btn btn-primary w-full">
                        <i data-lucide="check-circle-2" class="size-4"></i> Simpan &amp; Validasi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    @vite('resources/js/sj-hrc-module.js')
    <script>
        (function () {
            // Popup 1: Edit No. Surat Jalan
            const docModal = document.getElementById('sj-hrc-docnum-modal');
            const docCloseBtn = document.getElementById('docnum-modal-close');
            const docImgEl = document.getElementById('docnum-modal-image');
            const docNoImgEl = document.getElementById('docnum-modal-no-image');
            const docForm = document.getElementById('docnum-modal-form');
            const docInput = document.getElementById('docnum-modal-input');
            const docSupplierEl = document.getElementById('docnum-modal-supplier');
            const docDateEl = document.getElementById('docnum-modal-date');
            const docCreatorEl = document.getElementById('docnum-modal-creator');
            const docStatusEl = document.getElementById('docnum-modal-status');
            const docZoomLabel = document.getElementById('docnum-zoom-label');
            let docZoomPercent = 100;

            function applyDocZoom(next) {
                docZoomPercent = Math.min(250, Math.max(50, next));
                if (docImgEl) docImgEl.style.width = docZoomPercent + '%';
                if (docZoomLabel) docZoomLabel.textContent = docZoomPercent + '%';
            }

            function closeDocModal() {
                docModal?.classList.add('hidden');
                docModal?.classList.remove('flex');
                if (docImgEl) docImgEl.src = '';
            }

            document.getElementById('docnum-zoom-out')?.addEventListener('click', () => applyDocZoom(docZoomPercent - 25));
            document.getElementById('docnum-zoom-in')?.addEventListener('click', () => applyDocZoom(docZoomPercent + 25));
            document.getElementById('docnum-zoom-reset')?.addEventListener('click', () => applyDocZoom(100));
            docCloseBtn?.addEventListener('click', closeDocModal);
            docModal?.addEventListener('click', (e) => { if (e.target === docModal) closeDocModal(); });

            document.querySelectorAll('[data-docnum-modal-open]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const imageUrl = btn.getAttribute('data-image-url') || '';
                    const isValidated = btn.getAttribute('data-is-validated') === '1';

                    docForm.action = btn.getAttribute('data-update-url') || '';
                    docInput.value = btn.getAttribute('data-document-number') || '';
                    docSupplierEl.textContent = btn.getAttribute('data-supplier') || '—';
                    docDateEl.textContent = btn.getAttribute('data-arrival-date') || '—';
                    docCreatorEl.textContent = btn.getAttribute('data-creator') || '—';
                    docStatusEl.innerHTML = isValidated
                        ? '<span class="text-emerald-600 dark:text-emerald-400">Sudah Divalidasi</span>'
                        : '<span class="text-amber-600 dark:text-amber-400">Belum Divalidasi</span>';

                    if (imageUrl) {
                        applyDocZoom(100);
                        docImgEl.src = imageUrl;
                        docImgEl.classList.remove('hidden');
                        docNoImgEl.classList.add('hidden');
                    } else {
                        docImgEl.src = '';
                        docImgEl.classList.add('hidden');
                        docNoImgEl.classList.remove('hidden');
                    }

                    docModal.classList.remove('hidden');
                    docModal.classList.add('flex');
                    setTimeout(() => docInput.focus(), 50);
                });
            });

            // Popup 2: Validasi & Anotasi Foto
            const valModal = document.getElementById('sj-hrc-validate-modal');
            if (!valModal) return;

            const closeBtn = document.getElementById('val-modal-close');
            const canvasWrap = document.getElementById('val-modal-canvas-wrap');
            const imgEl = document.getElementById('val-modal-image');
            const annoCanvas = document.getElementById('val-anno-canvas');
            const annoCtx = annoCanvas ? annoCanvas.getContext('2d') : null;
            const annotatedInput = document.getElementById('val-annotated-image-input');
            const noImgEl = document.getElementById('val-modal-no-image');
            const toggleForm = document.getElementById('val-modal-toggle-form');
            const docNumEl = document.getElementById('val-modal-docnum');
            const supplierEl = document.getElementById('val-modal-supplier');
            const dateEl = document.getElementById('val-modal-date');
            const creatorEl = document.getElementById('val-modal-creator');
            const statusEl = document.getElementById('val-modal-status');
            const submitBtn = document.getElementById('val-modal-submit-btn');
            const annoToolbarGroup = document.getElementById('val-anno-toolbar-group');
            const zoomOutBtn = document.getElementById('val-zoom-out');
            const zoomInBtn = document.getElementById('val-zoom-in');
            const zoomResetBtn = document.getElementById('val-zoom-reset');
            const zoomLabel = document.getElementById('val-zoom-label');
            const undoBtn = document.getElementById('val-anno-undo');
            const clearBtn = document.getElementById('val-anno-clear');
            const inlineNoteBox = document.getElementById('val-inline-note-box');
            const inlineNoteInput = document.getElementById('val-inline-note-input');
            const inlineNoteOk = document.getElementById('val-inline-note-ok');
            const inlineNoteCancel = document.getElementById('val-inline-note-cancel');

            let zoomPercent = 100;
            let activeTool = 'scroll';
            let activeColor = '#facc15';
            let strokes = [];
            let currentStroke = null;
            let isDrawing = false;
            let pendingNotePoint = null;

            function applyZoom(next) {
                zoomPercent = Math.min(250, Math.max(50, next));
                if (canvasWrap) canvasWrap.style.width = zoomPercent + '%';
                if (zoomLabel) zoomLabel.textContent = zoomPercent + '%';
            }

            function hideInlineNote() {
                inlineNoteBox?.classList.add('hidden');
                inlineNoteBox?.classList.remove('flex');
                if (inlineNoteInput) inlineNoteInput.value = '';
                pendingNotePoint = null;
            }

            function commitInlineNote() {
                if (!pendingNotePoint || !inlineNoteInput) return;
                const text = inlineNoteInput.value.trim();
                if (text !== '') {
                    strokes.push({
                        type: 'text',
                        color: activeColor,
                        x: pendingNotePoint.x,
                        y: pendingNotePoint.y,
                        text: text,
                    });
                    redrawAnnotations();
                }
                hideInlineNote();
            }

            function setActiveTool(tool) {
                activeTool = tool;
                hideInlineNote();
                document.querySelectorAll('[data-anno-tool]').forEach((btn) => {
                    const isActive = btn.getAttribute('data-anno-tool') === tool;
                    btn.classList.toggle('btn-primary', isActive);
                    btn.classList.toggle('btn-outline', !isActive);
                });
                if (annoCanvas) {
                    annoCanvas.style.pointerEvents = tool === 'scroll' ? 'none' : 'auto';
                    annoCanvas.style.cursor = tool === 'text' ? 'text' : (tool === 'scroll' ? 'default' : 'crosshair');
                }
            }

            function redrawAnnotations() {
                if (!annoCtx || !annoCanvas) return;
                annoCtx.clearRect(0, 0, annoCanvas.width, annoCanvas.height);

                for (const item of strokes) {
                    annoCtx.save();
                    if (item.type === 'text') {
                        const fontSize = Math.max(22, Math.round(annoCanvas.width * 0.022));
                        annoCtx.font = `bold ${fontSize}px sans-serif`;
                        const metrics = annoCtx.measureText(item.text);
                        const padX = Math.round(fontSize * 0.45);
                        const padY = Math.round(fontSize * 0.3);
                        annoCtx.fillStyle = 'rgba(255, 255, 255, 0.88)';
                        annoCtx.fillRect(item.x - padX, item.y - fontSize, metrics.width + padX * 2, fontSize + padY);
                        annoCtx.fillStyle = item.color;
                        annoCtx.fillText(item.text, item.x, item.y);
                    } else if (item.points && item.points.length > 0) {
                        annoCtx.beginPath();
                        annoCtx.lineCap = 'round';
                        annoCtx.lineJoin = 'round';
                        annoCtx.strokeStyle = item.color;
                        if (item.type === 'highlighter') {
                            annoCtx.globalAlpha = 0.35;
                            annoCtx.lineWidth = Math.max(24, annoCanvas.width * 0.025);
                        } else {
                            annoCtx.globalAlpha = 1;
                            annoCtx.lineWidth = Math.max(4, annoCanvas.width * 0.004);
                        }
                        annoCtx.moveTo(item.points[0].x, item.points[0].y);
                        for (let i = 1; i < item.points.length; i++) {
                            annoCtx.lineTo(item.points[i].x, item.points[i].y);
                        }
                        annoCtx.stroke();
                    }
                    annoCtx.restore();
                }
            }

            function getCanvasPoint(e) {
                const rect = annoCanvas.getBoundingClientRect();
                return {
                    x: (e.clientX - rect.left) * (annoCanvas.width / rect.width),
                    y: (e.clientY - rect.top) * (annoCanvas.height / rect.height),
                };
            }

            document.querySelectorAll('[data-anno-tool]').forEach((btn) => {
                btn.addEventListener('click', () => setActiveTool(btn.getAttribute('data-anno-tool') || 'scroll'));
            });

            document.querySelectorAll('[data-anno-color]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    activeColor = btn.getAttribute('data-anno-color') || '#facc15';
                    document.querySelectorAll('[data-anno-color]').forEach((b) => {
                        b.classList.remove('border-2', 'border-foreground');
                        b.classList.add('border', 'border-border');
                    });
                    btn.classList.remove('border', 'border-border');
                    btn.classList.add('border-2', 'border-foreground');
                });
            });

            undoBtn?.addEventListener('click', () => {
                if (strokes.length > 0) {
                    strokes.pop();
                    redrawAnnotations();
                }
            });

            clearBtn?.addEventListener('click', () => {
                strokes = [];
                hideInlineNote();
                redrawAnnotations();
            });

            inlineNoteOk?.addEventListener('click', commitInlineNote);
            inlineNoteCancel?.addEventListener('click', hideInlineNote);
            inlineNoteInput?.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    commitInlineNote();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    hideInlineNote();
                }
            });

            annoCanvas?.addEventListener('pointerdown', (e) => {
                if (activeTool === 'scroll') return;
                const pt = getCanvasPoint(e);
                if (activeTool === 'text') {
                    pendingNotePoint = pt;
                    if (inlineNoteBox && annoCanvas.width > 0 && annoCanvas.height > 0) {
                        const leftPct = Math.min(75, Math.max(2, (pt.x / annoCanvas.width) * 100));
                        const topPct = Math.min(88, Math.max(2, (pt.y / annoCanvas.height) * 100));
                        inlineNoteBox.style.left = leftPct + '%';
                        inlineNoteBox.style.top = topPct + '%';
                        inlineNoteBox.classList.remove('hidden');
                        inlineNoteBox.classList.add('flex');
                        if (inlineNoteInput) {
                            inlineNoteInput.value = '';
                            setTimeout(() => inlineNoteInput.focus(), 20);
                        }
                    }
                    return;
                }
                isDrawing = true;
                annoCanvas.setPointerCapture(e.pointerId);
                currentStroke = { type: activeTool, color: activeColor, points: [pt] };
                strokes.push(currentStroke);
                redrawAnnotations();
            });

            annoCanvas?.addEventListener('pointermove', (e) => {
                if (!isDrawing || !currentStroke) return;
                currentStroke.points.push(getCanvasPoint(e));
                redrawAnnotations();
            });

            function stopDrawing() {
                isDrawing = false;
                currentStroke = null;
            }
            annoCanvas?.addEventListener('pointerup', stopDrawing);
            annoCanvas?.addEventListener('pointercancel', stopDrawing);

            imgEl?.addEventListener('load', () => {
                if (annoCanvas && imgEl.naturalWidth > 0) {
                    annoCanvas.width = imgEl.naturalWidth;
                    annoCanvas.height = imgEl.naturalHeight;
                    strokes = [];
                    redrawAnnotations();
                }
            });

            toggleForm?.addEventListener('submit', () => {
                if (!annotatedInput) return;
                if (strokes.length > 0 && annoCanvas && imgEl.naturalWidth > 0) {
                    const offscreen = document.createElement('canvas');
                    offscreen.width = imgEl.naturalWidth;
                    offscreen.height = imgEl.naturalHeight;
                    const ctx = offscreen.getContext('2d');
                    ctx.drawImage(imgEl, 0, 0, offscreen.width, offscreen.height);
                    ctx.drawImage(annoCanvas, 0, 0, offscreen.width, offscreen.height);
                    annotatedInput.value = offscreen.toDataURL('image/jpeg', 0.92);
                } else {
                    annotatedInput.value = '';
                }
            });

            zoomOutBtn?.addEventListener('click', () => applyZoom(zoomPercent - 25));
            zoomInBtn?.addEventListener('click', () => applyZoom(zoomPercent + 25));
            zoomResetBtn?.addEventListener('click', () => applyZoom(100));

            function closeValModal() {
                valModal.classList.add('hidden');
                valModal.classList.remove('flex');
                hideInlineNote();
                imgEl.src = '';
            }

            document.querySelectorAll('[data-validate-modal-open]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const imageUrl = btn.getAttribute('data-image-url') || '';
                    const isValidated = btn.getAttribute('data-is-validated') === '1';

                    toggleForm.action = btn.getAttribute('data-toggle-url') || '';
                    docNumEl.textContent = btn.getAttribute('data-document-number') || '—';
                    supplierEl.textContent = btn.getAttribute('data-supplier') || '—';
                    dateEl.textContent = btn.getAttribute('data-arrival-date') || '—';
                    creatorEl.textContent = btn.getAttribute('data-creator') || '—';

                    if (isValidated) {
                        if (statusEl) statusEl.innerHTML = '<span class="text-emerald-600 dark:text-emerald-400">Sudah Divalidasi</span>';
                        annoToolbarGroup?.classList.add('hidden');
                        if (submitBtn) {
                            submitBtn.className = 'btn btn-outline w-full border-destructive/40 text-destructive hover:bg-destructive/10';
                            submitBtn.textContent = 'Batalkan Validasi';
                        }
                    } else {
                        if (statusEl) statusEl.innerHTML = '<span class="text-amber-600 dark:text-amber-400">Belum Divalidasi</span>';
                        annoToolbarGroup?.classList.remove('hidden');
                        if (submitBtn) {
                            submitBtn.className = 'btn btn-primary w-full';
                            submitBtn.textContent = 'Simpan & Validasi';
                        }
                    }

                    if (imageUrl) {
                        applyZoom(100);
                        setActiveTool('scroll');
                        strokes = [];
                        hideInlineNote();
                        if (annotatedInput) annotatedInput.value = '';
                        imgEl.src = imageUrl;
                        canvasWrap?.classList.remove('hidden');
                        noImgEl.classList.add('hidden');
                    } else {
                        imgEl.src = '';
                        canvasWrap?.classList.add('hidden');
                        noImgEl.classList.remove('hidden');
                    }

                    valModal.classList.remove('hidden');
                    valModal.classList.add('flex');
                });
            });

            closeBtn?.addEventListener('click', closeValModal);
            valModal.addEventListener('click', (e) => { if (e.target === valModal) closeValModal(); });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (!valModal.classList.contains('hidden')) closeValModal();
                    if (docModal && !docModal.classList.contains('hidden')) closeDocModal();
                }
            });
        })();
    </script>
@endpush
