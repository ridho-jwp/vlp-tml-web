<section class="card" aria-labelledby="sj-hrc-trend-title">
    <div class="card-header flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 id="sj-hrc-trend-title" class="card-title text-base">Tren penerimaan SJ-HRC</h2>
            <p class="mt-1 text-sm text-muted-foreground">Jumlah surat jalan yang dibuat pada setiap periode.</p>
        </div>
        <div class="flex items-center gap-2">
            <label for="sj-hrc-trend-period" class="text-sm font-medium text-muted-foreground">Periode</label>
            <select
                id="sj-hrc-trend-period"
                class="rounded-lg border border-border bg-background px-3 py-2 text-sm text-foreground shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/40"
            >
                <option value="daily">Harian · 7 hari</option>
                <option value="monthly">Bulanan · 12 bulan</option>
            </select>
        </div>
    </div>
    <div class="card-content">
        <div class="relative h-64 sm:h-80">
            <canvas
                id="sj-hrc-trend-chart"
                role="img"
                aria-label="Grafik jumlah penerimaan SJ-HRC per hari atau per bulan"
            ></canvas>
        </div>
    </div>
</section>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('sj-hrc-trend-chart');
    const periodSelect = document.getElementById('sj-hrc-trend-period');
    if (!(canvas instanceof HTMLCanvasElement) || !(periodSelect instanceof HTMLSelectElement)) {
        throw new Error('Elemen grafik penerimaan SJ-HRC tidak ditemukan.');
    }
    if (typeof Chart === 'undefined') {
        throw new Error('Chart.js gagal dimuat untuk grafik penerimaan SJ-HRC.');
    }

    const isDark = document.documentElement.classList.contains('dark');
    const textColor = isDark ? '#cbd5e1' : '#475569';
    const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(100, 116, 139, 0.14)';
    const barColor = isDark ? 'rgba(96, 165, 250, 0.78)' : 'rgba(37, 99, 235, 0.78)';
    const series = {
        daily: {
            labels: @json($dailyReceiptLabels),
            counts: @json($dailyReceiptCounts),
        },
        monthly: {
            labels: @json($monthlyReceiptLabels),
            counts: @json($monthlyReceiptCounts),
        },
    };
    const selectedSeries = () => series[periodSelect.value];
    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: selectedSeries().labels,
            datasets: [{
                label: 'Jumlah penerimaan',
                data: selectedSeries().counts,
                backgroundColor: barColor,
                borderRadius: 6,
                maxBarThickness: 42,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (context) => `Jumlah penerimaan: ${new Intl.NumberFormat('id-ID').format(context.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: textColor, maxRotation: 0 },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    ticks: { precision: 0, color: textColor },
                },
            },
        },
    });

    periodSelect.addEventListener('change', function () {
        chart.data.labels = selectedSeries().labels;
        chart.data.datasets[0].data = selectedSeries().counts;
        chart.update();
    });
});
</script>
@endpush
