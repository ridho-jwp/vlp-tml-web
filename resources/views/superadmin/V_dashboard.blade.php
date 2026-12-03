@extends('layouts.V_master')

@section('title', 'Dashboard Superadmin')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Dashboard Superadmin</h1>
        <p class="text-sm text-muted-foreground">Ringkasan monitoring pengguna, supplier, dan aktivitas sistem.</p>
    </div>

    {{-- Kartu Statistik --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card">
            <div class="card-header pb-2">
                <span class="text-xs font-medium text-muted-foreground">Total User</span>
            </div>
            <div class="card-content">
                <div class="text-2xl font-bold">{{ $totalUsers }}</div>
            </div>
        </div>
        <div class="card">
            <div class="card-header pb-2">
                <span class="text-xs font-medium text-muted-foreground">User Aktif</span>
            </div>
            <div class="card-content">
                <div class="text-2xl font-bold text-emerald-600">{{ $activeUsers }}</div>
            </div>
        </div>
        <div class="card">
            <div class="card-header pb-2">
                <span class="text-xs font-medium text-muted-foreground">Total Supplier</span>
            </div>
            <div class="card-content">
                <div class="text-2xl font-bold">{{ $totalSuppliers }}</div>
            </div>
        </div>
        <div class="card">
            <div class="card-header pb-2">
                <span class="text-xs font-medium text-muted-foreground">Aktivitas Hari Ini</span>
            </div>
            <div class="card-content">
                <div class="text-2xl font-bold">{{ $todayLogs }}</div>
            </div>
        </div>
    </div>

    {{-- Grafik Monitoring --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title text-base">Aktivitas Sistem (7 Hari Terakhir)</h2>
            </div>
            <div class="card-content">
                <canvas id="activityChart" height="110"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title text-base">Distribusi User per Role</h2>
            </div>
            <div class="card-content">
                <canvas id="roleChart" height="220"></canvas>
            </div>
        </div>
    </div>

    {{-- Log Terbaru --}}
    <div class="card">
        <div class="card-header flex flex-row items-center justify-between">
            <h2 class="card-title text-base">5 Aktivitas Terbaru</h2>
            <a href="{{ route('superadmin.logs.index') }}" class="text-xs font-medium text-primary hover:underline">Lihat semua</a>
        </div>
        <div class="card-content overflow-x-auto p-0">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-border bg-muted/40 text-xs uppercase text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2.5">Waktu</th>
                        <th class="px-4 py-2.5">User</th>
                        <th class="px-4 py-2.5">Aksi</th>
                        <th class="px-4 py-2.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($recentLogs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-2.5 text-xs text-muted-foreground">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-2.5 font-medium">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-2.5"><span class="rounded bg-muted px-2 py-0.5 text-xs">{{ $log->action }}</span></td>
                            <td class="px-4 py-2.5">{{ $log->description }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-4 text-center text-xs text-muted-foreground">Belum ada aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const darkMode = document.documentElement.classList.contains('dark');
    const chartTextColor = darkMode ? '#cbd5e1' : '#475569';
    const chartGridColor = darkMode ? 'rgba(148, 163, 184, 0.14)' : 'rgba(100, 116, 139, 0.14)';
    const chartColors = darkMode
        ? ['#94a3b8', '#60a5fa', '#34d399', '#fbbf24']
        : ['#475569', '#2563eb', '#0f766e', '#b45309'];

    const actCtx = document.getElementById('activityChart');
    if (actCtx) {
        new Chart(actCtx, {
            type: 'bar',
            data: {
                labels: @json($activityLabels),
                datasets: [{
                    label: 'Jumlah Aktivitas',
                    data: @json($activityCounts),
                    backgroundColor: chartColors[0],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: chartTextColor } },
                    y: { beginAtZero: true, grid: { color: chartGridColor }, ticks: { precision: 0, color: chartTextColor } }
                }
            }
        });
    }

    const roleCtx = document.getElementById('roleChart');
    if (roleCtx) {
        new Chart(roleCtx, {
            type: 'doughnut',
            data: {
                labels: @json($roleLabels),
                datasets: [{
                    data: @json($roleCounts),
                    backgroundColor: chartColors,
                    borderColor: darkMode ? '#141b2d' : '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: chartTextColor } } }
            }
        });
    }
});
</script>
@endpush
