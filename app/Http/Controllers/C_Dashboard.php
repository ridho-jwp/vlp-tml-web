<?php

namespace App\Http\Controllers;

use App\Models\M_ActivityLog;
use App\Models\M_Role;
use App\Models\M_SjHrcReceipt;
use App\Models\M_SjHrcReceiptImage;
use App\Models\M_Supplier;
use App\Models\M_User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class C_Dashboard extends Controller
{
    public function superadmin(): View
    {
        $totalUsers = M_User::count();
        $activeUsers = M_User::where('is_active', true)->count();
        $totalSuppliers = M_Supplier::count();
        $todayLogs = M_ActivityLog::whereDate('created_at', Carbon::today())->count();

        $rolesData = M_Role::withCount('users')->orderBy('id')->get();
        $roleLabels = $rolesData->pluck('name');
        $roleCounts = $rolesData->pluck('users_count');

        $days = collect(range(6, 0))->map(fn ($i) => Carbon::today()->subDays($i));
        $activityLabels = $days->map(fn ($d) => $d->format('d M'));
        $activityCounts = $days->map(fn ($d) => M_ActivityLog::whereDate('created_at', $d)->count());

        $recentLogs = M_ActivityLog::with('user')->latest()->limit(5)->get();

        return view('superadmin.V_dashboard', compact(
            'totalUsers',
            'activeUsers',
            'totalSuppliers',
            'todayLogs',
            'roleLabels',
            'roleCounts',
            'activityLabels',
            'activityCounts',
            'recentLogs'
        ));
    }

    public function admin(): View
    {
        return view('admin.V_dashboard', $this->receiptDashboard(false));
    }

    public function mitrakerja(): View
    {
        return view('mitrakerja.V_dashboard', $this->receiptDashboard(true));
    }

    private function receiptDashboard(bool $ownRecordsOnly): array
    {
        /** @var M_User|null $user */
        $user = auth()->user();
        $canAccessInputModule = $user?->hasModuleAccess('input-penerimaan-sj-hrc-tml') ?? false;
        $canAccessReportModule = $user?->hasModuleAccess('laporan-penerimaan-sj-hrc') ?? false;
        $canMonitorReceipts = $canAccessInputModule || $canAccessReportModule;
        $receiptIndexRoute = $canAccessInputModule ? 'sj-hrc.index' : 'sj-hrc.report.index';
        $receiptShowRoute = $canAccessInputModule ? 'sj-hrc.show' : 'sj-hrc.report.receipts.show';
        $receiptsQuery = M_SjHrcReceipt::query();
        $dailyPeriods = collect(range(6, 0))
            ->map(fn (int $daysAgo): Carbon => Carbon::today()->subDays($daysAgo));
        $monthlyPeriods = collect(range(11, 0))
            ->map(fn (int $monthsAgo): Carbon => Carbon::now()->startOfMonth()->subMonths($monthsAgo));

        if ($ownRecordsOnly && $user !== null) {
            $receiptsQuery->where('created_by', $user->getKey());
        }

        if (! $canMonitorReceipts) {
            $receiptsQuery->whereRaw('1 = 0');
        }

        $todayReceipts = (clone $receiptsQuery)
            ->whereDate('created_at', Carbon::today())
            ->count();
        $monthReceipts = (clone $receiptsQuery)
            ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->count();
        $totalReceipts = (clone $receiptsQuery)->count();
        $totalScanPages = $canMonitorReceipts
            ? M_SjHrcReceiptImage::query()
                ->whereIn('receipt_id', (clone $receiptsQuery)->select('id'))
                ->count()
            : 0;
        $recentReceipts = $canMonitorReceipts
            ? (clone $receiptsQuery)
                ->with(['supplier', 'creator'])
                ->withCount(['items', 'images'])
                ->latest('created_at')
                ->limit(6)
                ->get()
            : collect();
        $dailyReceiptLabels = $dailyPeriods->map(fn (Carbon $date): string => $date->format('d M'))->all();
        $dailyReceiptCounts = $canMonitorReceipts
            ? $this->countReceiptsByPeriods($receiptsQuery, $dailyPeriods, false)
            : array_fill(0, $dailyPeriods->count(), 0);
        $monthlyReceiptLabels = $monthlyPeriods->map(fn (Carbon $date): string => $date->format('M Y'))->all();
        $monthlyReceiptCounts = $canMonitorReceipts
            ? $this->countReceiptsByPeriods($receiptsQuery, $monthlyPeriods, true)
            : array_fill(0, $monthlyPeriods->count(), 0);

        return compact(
            'canMonitorReceipts',
            'receiptIndexRoute',
            'receiptShowRoute',
            'todayReceipts',
            'monthReceipts',
            'totalReceipts',
            'totalScanPages',
            'recentReceipts',
            'dailyReceiptLabels',
            'dailyReceiptCounts',
            'monthlyReceiptLabels',
            'monthlyReceiptCounts'
        );
    }

    private function countReceiptsByPeriods(Builder $query, Collection $periods, bool $monthly): array
    {
        $expressions = [];
        $bindings = [];

        foreach ($periods as $index => $period) {
            $start = $monthly ? $period->copy()->startOfMonth() : $period->copy()->startOfDay();
            $end = $monthly ? $start->copy()->addMonth() : $start->copy()->addDay();
            $expressions[] = "SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) AS period_{$index}";
            $bindings[] = $start;
            $bindings[] = $end;
        }

        $firstStart = $monthly
            ? $periods->first()->copy()->startOfMonth()
            : $periods->first()->copy()->startOfDay();
        $lastEnd = $monthly
            ? $periods->last()->copy()->startOfMonth()->addMonth()
            : $periods->last()->copy()->startOfDay()->addDay();

        $counts = (clone $query)
            ->where('created_at', '>=', $firstStart)
            ->where('created_at', '<', $lastEnd)
            ->selectRaw(implode(', ', $expressions), $bindings)
            ->first();

        return collect(range(0, $periods->count() - 1))
            ->map(fn (int $index): int => (int) ($counts?->{'period_'.$index} ?? 0))
            ->all();
    }
}
