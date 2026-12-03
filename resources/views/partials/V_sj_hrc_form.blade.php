@php
    $formItems = old('items', $items);
    $isEditing = $receipt !== null;
@endphp

<div class="sj-hrc-form mx-auto max-w-5xl space-y-5" data-sj-hrc-form data-existing-image-count="{{ $isEditing ? $receipt->images->count() : 0 }}">
    <div>
        <a href="{{ route('sj-hrc.index') }}" class="text-sm text-primary hover:underline">Kembali ke daftar</a>
        <h1 class="mt-2 text-2xl font-bold tracking-tight">{{ $isEditing ? 'Edit' : 'Input' }} Penerimaan SJ-HRC</h1>
        <p class="mt-1 text-sm text-muted-foreground">Lengkapi informasi surat jalan, rincian setiap batch, lalu foto atau pilih halaman dokumen.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-destructive/20 bg-destructive/10 p-3 text-sm text-destructive">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ $formAction }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @if ($formMethod === 'PUT')
            @method('PUT')
        @endif

        <section class="card">
            <div class="card-header flex flex-row items-start gap-3">
                <span class="sj-hrc-step-number" aria-hidden="true">01</span>
                <div>
                    <h2 class="card-title text-base">Informasi surat jalan</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Pilih supplier dan lengkapi data kedatangan.</p>
                </div>
            </div>
            <div class="card-content grid gap-4 md:grid-cols-3">
                <label for="sj-hrc-supplier" class="form-item min-w-0 text-sm font-medium">
                    Supplier <span class="text-destructive">*</span>
                    <select id="sj-hrc-supplier" name="supplier_id" required class="select w-full">
                        <option value="">Pilih supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $receipt?->supplier_id) === (string) $supplier->id)>
                                {{ $supplier->company_name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label for="sj-hrc-document-number" class="form-item min-w-0 text-sm font-medium">
                    No. Dokumen / Surat Jalan <span class="text-destructive">*</span>
                    <input id="sj-hrc-document-number" type="text" name="document_number" required maxlength="100"
                           value="{{ old('document_number', $receipt?->document_number) }}" placeholder="Masukkan nomor surat jalan"
                           class="input w-full">
                    <p class="mt-1 text-xs text-muted-foreground">Nomor harus unik untuk supplier yang dipilih.</p>
                </label>
                <label for="sj-hrc-arrival-date" class="form-item min-w-0 text-sm font-medium">
                    Tanggal Kedatangan <span class="text-destructive">*</span>
                    <input id="sj-hrc-arrival-date" type="date" name="arrival_date" required
                           value="{{ old('arrival_date', $receipt?->arrival_date?->format('Y-m-d')) }}" class="input w-full">
                </label>
            </div>
        </section>

        <section class="card">
            <div class="card-header flex flex-wrap flex-row items-center justify-between gap-3">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="sj-hrc-step-number" aria-hidden="true">02</span>
                    <div>
                        <h2 class="card-title text-base">Rincian batch</h2>
                        <p class="mt-1 text-sm text-muted-foreground">Ukuran A dan B dicatat terpisah, bukan dikalikan.</p>
                    </div>
                </div>
                <button type="button" class="btn btn-outline btn-sm" data-add-item>
                    <i data-lucide="plus"></i> Tambah batch
                </button>
            </div>
            <div data-item-rows class="card-content space-y-3">
                @foreach ($formItems as $index => $item)
                    <article data-item-row class="sj-hrc-batch-row rounded-xl border border-border bg-background p-4">
                        <div class="mb-4 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span data-row-number class="grid size-8 place-items-center rounded-full bg-muted text-sm font-semibold text-foreground">{{ $loop->iteration }}</span>
                                <h3 data-row-title class="text-sm font-semibold">Batch {{ $loop->iteration }}</h3>
                            </div>
                            <button type="button" class="btn btn-destructive-soft btn-sm" data-remove-item
                                    aria-label="Hapus batch {{ $loop->iteration }}">Hapus</button>
                        </div>
                        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item['id'] ?? '' }}">
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <label class="form-item text-sm font-medium">
                                Batch <span class="text-destructive">*</span>
                                <input type="text" name="items[{{ $index }}][batch]" required maxlength="100"
                                       value="{{ $item['batch'] ?? '' }}" placeholder="Contoh: B-001"
                                       data-row-input="Batch" class="input w-full">
                            </label>
                            <label class="form-item text-sm font-medium">
                                Ukuran A <span class="text-destructive">*</span>
                                <input type="text" name="items[{{ $index }}][size_a]" required maxlength="50"
                                       value="{{ $item['size_a'] ?? '' }}" placeholder="Masukkan ukuran A"
                                       data-row-input="Ukuran A" class="input w-full">
                            </label>
                            <label class="form-item text-sm font-medium">
                                Ukuran B <span class="text-destructive">*</span>
                                <input type="text" name="items[{{ $index }}][size_b]" required maxlength="50"
                                       value="{{ $item['size_b'] ?? '' }}" placeholder="Masukkan ukuran B"
                                       data-row-input="Ukuran B" class="input w-full">
                            </label>
                            <label class="form-item text-sm font-medium">
                                Weight <span class="text-destructive">*</span>
                                <input type="text" name="items[{{ $index }}][weight]" required maxlength="50"
                                       value="{{ $item['weight'] ?? '' }}" placeholder="Masukkan berat"
                                       data-row-input="Weight" class="input w-full">
                            </label>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        @if ($isEditing && $receipt->images->isNotEmpty())
            <section class="card">
                <div class="card-header">
                    <h2 class="card-title text-base">Halaman scan tersimpan</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Halaman baru akan ditambahkan; gambar lama tidak ditimpa.</p>
                </div>
                <div class="card-content grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($receipt->images as $image)
                        <div class="overflow-hidden rounded-xl border border-border">
                            <button type="button" data-image-zoom data-image-url="{{ route('sj-hrc.images.show', $image) }}"
                                    data-image-alt="Halaman scan {{ $image->page_number }}"
                                    class="group relative block w-full bg-muted/30 p-2 text-start">
                                <img src="{{ route('sj-hrc.images.show', $image) }}" alt="Halaman scan {{ $image->page_number }}"
                                     class="max-h-64 w-full rounded-lg object-contain transition group-hover:opacity-90">
                                <span class="mt-2 block text-xs text-muted-foreground">Klik untuk memperbesar</span>
                            </button>
                            <span class="block border-t border-border px-3 py-2 text-sm font-medium">Halaman {{ $image->page_number }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="card">
            <div class="card-header flex flex-row items-start gap-3">
                <span class="sj-hrc-step-number" aria-hidden="true">03</span>
                <div>
                    <h2 class="card-title text-base">Foto atau pilih surat jalan</h2>
                    <p class="mt-1 text-sm text-muted-foreground">Maksimal 10 halaman. Foto lama tetap tersimpan saat edit.</p>
                </div>
            </div>
            <div class="card-content space-y-4">
                <div class="flex flex-wrap gap-2">
                    <button type="button" data-photo-source-open class="btn btn-primary">
                        <i data-lucide="image-plus"></i> Tambah foto
                    </button>
                </div>
                <input id="sj-hrc-images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp"
                       multiple tabindex="-1" aria-hidden="true" class="sr-only">
                <p id="sj-hrc-image-help" class="text-xs text-muted-foreground">Format yang didukung: JPG, PNG, atau WEBP. Periksa pratinjau sebelum disimpan.</p>
                <p id="sj-hrc-image-status" data-scan-status role="status" aria-live="polite" class="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">
                    {{ $isEditing ? 'Foto baru bersifat opsional; halaman tersimpan tidak akan ditimpa.' : 'Tambahkan minimal satu halaman surat jalan.' }}
                </p>
                <div data-scan-empty class="sj-hrc-scan-empty grid min-h-36 justify-items-center gap-2 rounded-xl border border-dashed border-border p-6 text-center text-sm text-muted-foreground">
                    <span class="grid size-10 place-items-center rounded-full bg-primary/10 text-primary">
                        <i data-lucide="image-plus" class="size-5"></i>
                    </span>
                    <span class="font-medium text-foreground">Belum ada foto yang dipilih</span>
                    <span class="text-xs">Pratinjau halaman akan muncul di sini.</span>
                </div>
                <div data-scan-previews class="sj-hrc-scan-previews grid gap-3 sm:grid-cols-2 lg:grid-cols-3"></div>
            </div>
        </section>

        <div class="sj-hrc-form-actions flex flex-wrap justify-end gap-2">
            <a href="{{ route('sj-hrc.index') }}" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $isEditing ? 'Simpan perubahan' : 'Simpan penerimaan' }}</button>
        </div>
    </form>
</div>

<template id="sj-hrc-item-template">
    <article data-item-row class="sj-hrc-batch-row rounded-xl border border-border bg-background p-4">
        <div class="mb-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span data-row-number class="grid size-8 place-items-center rounded-full bg-muted text-sm font-semibold text-foreground"></span>
                <h3 data-row-title class="text-sm font-semibold"></h3>
            </div>
            <button type="button" class="btn btn-destructive-soft btn-sm" data-remove-item>Hapus</button>
        </div>
        <input type="hidden" name="items[__INDEX__][id]" value="">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="form-item text-sm font-medium">
                Batch <span class="text-destructive">*</span>
                <input type="text" name="items[__INDEX__][batch]" required maxlength="100" placeholder="Contoh: B-001" data-row-input="Batch" class="input w-full">
            </label>
            <label class="form-item text-sm font-medium">
                Ukuran A <span class="text-destructive">*</span>
                <input type="text" name="items[__INDEX__][size_a]" required maxlength="50" placeholder="Masukkan ukuran A" data-row-input="Ukuran A" class="input w-full">
            </label>
            <label class="form-item text-sm font-medium">
                Ukuran B <span class="text-destructive">*</span>
                <input type="text" name="items[__INDEX__][size_b]" required maxlength="50" placeholder="Masukkan ukuran B" data-row-input="Ukuran B" class="input w-full">
            </label>
            <label class="form-item text-sm font-medium">
                Weight <span class="text-destructive">*</span>
                <input type="text" name="items[__INDEX__][weight]" required maxlength="50" placeholder="Masukkan berat" data-row-input="Weight" class="input w-full">
            </label>
        </div>
    </article>
</template>

<dialog id="sj-hrc-photo-source-dialog" data-photo-source-dialog class="dialog sj-hrc-photo-source-dialog" aria-labelledby="sj-hrc-photo-source-title">
    <div class="dialog-header">
        <p class="text-xs font-semibold uppercase tracking-wide text-primary">Foto surat jalan</p>
        <h2 id="sj-hrc-photo-source-title" class="dialog-title">Pilih sumber foto</h2>
        <p class="dialog-desc">Gunakan kamera sekarang atau pilih foto yang sudah ada di perangkat.</p>
    </div>
    <div class="grid gap-3 sm:grid-cols-2">
        <button type="button" data-photo-source-camera class="sj-hrc-source-option">
            <i data-lucide="camera"></i>
            <span class="text-start">
                <span class="block font-semibold">Buka kamera</span>
                <span class="mt-1 block text-xs text-muted-foreground">Ambil foto surat jalan langsung.</span>
            </span>
        </button>
        <button type="button" data-photo-source-file class="sj-hrc-source-option">
            <i data-lucide="images"></i>
            <span class="text-start">
                <span class="block font-semibold">Pilih dari perangkat</span>
                <span class="mt-1 block text-xs text-muted-foreground">Pilih satu atau beberapa foto.</span>
            </span>
        </button>
    </div>
    <div class="dialog-footer">
        <button type="button" data-photo-source-cancel class="btn btn-outline">Batal</button>
    </div>
</dialog>

<dialog id="sj-hrc-camera-dialog" data-camera-dialog class="dialog sj-hrc-camera" aria-labelledby="sj-hrc-camera-title">
    <div class="dialog-header">
        <h2 id="sj-hrc-camera-title" class="dialog-title">Ambil foto surat jalan</h2>
        <p class="dialog-desc">Pastikan dokumen terlihat utuh dan pencahayaan cukup. Kamera akan ditutup setelah foto diambil.</p>
    </div>
    <div data-camera-placeholder class="grid min-h-48 place-items-center rounded-xl bg-muted p-6 text-center text-sm text-muted-foreground">
        Menghubungkan ke kamera...
    </div>
    <video data-camera-video autoplay playsinline muted class="hidden max-h-[65vh] w-full rounded-xl bg-black object-contain"></video>
    <p data-camera-error role="alert" class="mt-3 hidden rounded-lg bg-destructive/10 p-3 text-sm text-destructive"></p>
    <div class="dialog-footer">
        <button type="button" data-camera-close class="btn btn-outline">Batal</button>
        <button type="button" data-camera-capture class="btn btn-primary" disabled>
            <i data-lucide="camera"></i> Ambil halaman
        </button>
    </div>
</dialog>

<dialog id="sj-hrc-crop-preview-dialog" class="dialog sj-hrc-crop-preview" aria-labelledby="sj-hrc-crop-preview-title">
    <div class="dialog-header">
        <p class="text-xs font-semibold uppercase tracking-wide text-primary">Pratinjau hasil crop</p>
        <h2 id="sj-hrc-crop-preview-title" class="dialog-title">Periksa hasil potongan</h2>
        <p class="dialog-desc">Pastikan seluruh tulisan terlihat sebelum menambahkan halaman ini.</p>
    </div>
    <div class="grid min-h-48 max-h-[60svh] place-items-center overflow-auto rounded-xl bg-muted/40 p-3">
        <button type="button" data-image-zoom data-crop-result-zoom data-image-alt="Pratinjau hasil potongan surat jalan">
            <img data-crop-result-preview alt="Pratinjau hasil potongan surat jalan" class="max-h-[56svh] max-w-full object-contain">
        </button>
    </div>
    <div class="dialog-footer">
        <button type="button" data-preview-cancel class="btn btn-outline">Batal</button>
        <button type="button" data-preview-recrop class="btn btn-outline">Potong ulang</button>
        <button type="button" data-preview-use class="btn btn-primary">Gunakan hasil</button>
    </div>
</dialog>

<dialog id="sj-hrc-manual-crop-dialog" class="dialog max-w-4xl" aria-labelledby="sj-hrc-crop-title">
    <div class="dialog-header">
        <h2 id="sj-hrc-crop-title" class="dialog-title">Atur potongan halaman</h2>
        <p class="dialog-desc">Tarik dari sudut mana pun untuk memilih area. Geser bagian dalam pilihan untuk memindahkannya atau gunakan pegangan sudut untuk mengubah ukuran.</p>
    </div>
    <div data-crop-stage class="relative mx-auto max-h-[65vh] touch-none select-none">
        <img data-crop-image alt="Pratinjau gambar untuk dipotong" draggable="false" class="block max-h-[65vh] max-w-full select-none object-contain">
        <div data-crop-selection aria-hidden="true" class="sj-hrc-crop-selection absolute hidden border-2 border-primary bg-primary/10">
            <span data-crop-handle="nw" class="sj-hrc-crop-handle"></span>
            <span data-crop-handle="ne" class="sj-hrc-crop-handle"></span>
            <span data-crop-handle="sw" class="sj-hrc-crop-handle"></span>
            <span data-crop-handle="se" class="sj-hrc-crop-handle"></span>
        </div>
    </div>
    <p data-crop-error role="alert" class="mt-2 hidden text-sm text-destructive"></p>
    <div class="dialog-footer">
        <button type="button" class="btn btn-outline" data-crop-cancel>Batal</button>
        <button type="button" class="btn btn-primary" data-crop-apply>Gunakan potongan</button>
    </div>
</dialog>

@include('partials.V_sj_hrc_image_viewer')

@push('scripts')
    @vite('resources/js/sj-hrc-module.js')
@endpush
