@extends('layouts.V_master')

@section('title', 'Dashboard Admin')

@section('content')
<div class="space-y-6">
    <header class="rounded-2xl border border-primary/15 bg-gradient-to-br from-primary/10 via-background to-card p-5 sm:p-7">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-primary">Ringkasan operasional</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Dashboard Admin</h1>
                <p class="mt-2 text-sm text-muted-foreground">Selamat datang, {{ auth()->user()->name }}. Pantau penerimaan SJ-HRC terbaru.</p>
            </div>
            @if ($canMonitorReceipts)
                <a href="{{ route($receiptIndexRoute) }}" class="btn btn-primary shrink-0">
                    <i data-lucide="clipboard-list"></i> {{ $receiptIndexRoute === 'sj-hrc.report.index' ? 'Buka laporan' : 'Buka penerimaan' }}
                </a>
            @endif
        </div>
    </header>

    @unless ($canMonitorReceipts)
        <div role="status" class="rounded-xl border border-amber-500/25 bg-amber-500/10 p-4 text-sm text-foreground">
            Akses modul Input atau Laporan SJ-HRC belum aktif untuk akun ini. Aktifkan aksesnya melalui Kelola User untuk melihat data monitoring.
        </div>
    @endunless

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan penerimaan">
        @foreach ([
            ['label' => 'Total penerimaan', 'value' => $totalReceipts, 'icon' => 'files', 'tone' => 'text-primary', 'note' => 'Seluruh data yang dapat dipantau'],
            ['label' => 'Input hari ini', 'value' => $todayReceipts, 'icon' => 'calendar-check', 'tone' => 'text-emerald-600', 'note' => 'Dibuat hari ini'],
            ['label' => 'Input bulan ini', 'value' => $monthReceipts, 'icon' => 'calendar-days', 'tone' => 'text-blue-600', 'note' => 'Dibuat bulan ini'],
            ['label' => 'Halaman scan', 'value' => $totalScanPages, 'icon' => 'scan-text', 'tone' => 'text-violet-600', 'note' => 'Total foto dokumen tersimpan'],
        ] as $stat)
            <article class="card overflow-hidden bg-gradient-to-br from-primary/5 via-card to-card">
                <div class="card-content flex items-start justify-between gap-4 p-5">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-muted-foreground">{{ $stat['label'] }}</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight">{{ number_format($stat['value']) }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ $stat['note'] }}</p>
                    </div>
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-background/80 {{ $stat['tone'] }}">
                        <i data-lucide="{{ $stat['icon'] }}" class="size-5"></i>
                    </span>
                </div>
            </article>
        @endforeach
    </section>

    @if ($canMonitorReceipts)
        @include('partials.V_sj_hrc_dashboard_chart')
    @endif

    <section class="card">
        <div class="card-header flex flex-row flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="card-title text-base">Penerimaan terbaru</h2>
                <p class="mt-1 text-sm text-muted-foreground">Enam data terakhir yang masuk.</p>
            </div>
            @if ($canMonitorReceipts)
                <a href="{{ route($receiptIndexRoute) }}" class="btn btn-outline btn-sm">Lihat semua</a>
            @endif
        </div>
        <div class="card-content overflow-x-auto p-0">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3">No. Surat Jalan</th>
                        <th class="px-4 py-3">Supplier</th>
                        <th class="px-4 py-3">Diinput oleh</th>
                        <th class="px-4 py-3">Tanggal kedatangan</th>
                        <th class="px-4 py-3">Isi</th>
                        <th class="px-4 py-3">Scan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($recentReceipts as $receipt)
                        <tr>
                            <td class="px-4 py-3 font-medium">
                                @if ($canMonitorReceipts)
                                    <a href="{{ route($receiptShowRoute, $receipt) }}" class="text-primary hover:underline">{{ $receipt->document_number }}</a>
                                @else
                                    {{ $receipt->document_number }}
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $receipt->supplier?->company_name ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $receipt->creator?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $receipt->arrival_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">{{ $receipt->items_count }} batch</td>
                            <td class="px-4 py-3">{{ $receipt->images_count }} halaman</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <span class="mx-auto mb-2 grid size-10 place-items-center rounded-full bg-muted text-muted-foreground">
                                    <i data-lucide="inbox" class="size-5"></i>
                                </span>
                                <p class="text-sm font-medium">Belum ada data penerimaan</p>
                                <p class="mt-1 text-xs text-muted-foreground">Data yang diinput akan muncul di sini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
