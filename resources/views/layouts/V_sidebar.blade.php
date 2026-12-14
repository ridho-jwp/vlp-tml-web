{{-- ==========================================================================
     v_sidebar — menu samping. Ubah menu di array $navGroups di bawah ini.
       icon  : nama ikon Lucide (https://lucide.dev/icons)
       url   : path (pakai url()), 'items' => submenu
       badge : teks kecil di kanan menu
     ========================================================================== --}}
@php
    $sbUser = auth()->user();
    $role = $sbUser?->role;
    $roleSlug = $role?->slug ?? 'admin';
    $roleType = $roleSlug === 'superadmin' ? 'superadmin' : ($role?->role_type ?? 'admin');
    $dashboardPath = match ($roleType) {
        'superadmin' => '/superadmin/dashboard',
        'vendor' => '/vendor/dashboard',
        default => '/admin/dashboard',
    };
    $sjHrcModuleSlug = 'input-penerimaan-sj-hrc-tml';
    $canUseSjHrcModule = $sbUser !== null
        && ! $sbUser->hasRole('superadmin')
        && $sbUser->hasModuleAccess($sjHrcModuleSlug);
    $sjHrcReportSlug = 'laporan-penerimaan-sj-hrc';
    $canUseSjHrcReport = $sbUser !== null
        && ! $sbUser->hasRole('superadmin')
        && $sbUser->hasModuleAccess($sjHrcReportSlug);
    $sjHrcValidationSlug = 'validasi-sj-hrc';
    $canUseSjHrcValidation = $sbUser !== null
        && ! $sbUser->hasRole('superadmin')
        && $sbUser->hasModuleAccess($sjHrcValidationSlug);
    $sjHrcMenuItem = [
        'title' => 'SJ-HRC',
        'url' => '/sj-hrc',
        'icon' => 'file-plus-2',
    ];
    $sjHrcReportMenuItem = [
        'title' => 'Laporan SJ-HRC',
        'url' => '/sj-hrc/report',
        'icon' => 'clipboard-list',
    ];
    $sjHrcValidationMenuItem = [
        'title' => 'Validasi SJ-HRC',
        'url' => '/sj-hrc/validation',
        'icon' => 'check-square',
    ];

    $teams = [
        ['name' => 'VLP-TML', 'icon' => 'command', 'plan' => $role?->name ?? ucfirst($roleSlug)],
    ];

    $navGroups = match ($roleType) {
        'superadmin' => [
            ['title' => 'Menu Utama', 'items' => [
                ['title' => 'Dashboard',     'url' => '/superadmin/dashboard', 'icon' => 'layout-dashboard'],
                ['title' => 'Kelola User',   'url' => '/superadmin/users',     'icon' => 'users'],
                ['title' => 'Log Aktivitas', 'url' => '/superadmin/logs',      'icon' => 'history'],
                ['title' => 'Master Data',   'url' => '/superadmin/master',    'icon' => 'database'],
                ['title' => 'Kelola Penyimpanan', 'url' => '/superadmin/storage', 'icon' => 'hard-drive'],
            ]],
        ],
        'admin' => [
            ['title' => 'Menu Utama', 'items' => [
                ['title' => 'Dashboard', 'url' => '/admin/dashboard', 'icon' => 'layout-dashboard'],
                ...($canUseSjHrcModule ? [$sjHrcMenuItem] : []),
                ...($canUseSjHrcReport ? [$sjHrcReportMenuItem] : []),
                ...($canUseSjHrcValidation ? [$sjHrcValidationMenuItem] : []),
            ]],
        ],
        'vendor' => [
            ['title' => 'Menu Utama', 'items' => [
                ['title' => 'Dashboard', 'url' => '/vendor/dashboard', 'icon' => 'layout-dashboard'],
                ...($canUseSjHrcModule ? [$sjHrcMenuItem] : []),
                ...($canUseSjHrcReport ? [$sjHrcReportMenuItem] : []),
                ...($canUseSjHrcValidation ? [$sjHrcValidationMenuItem] : []),
            ]],
        ],
        default => ($canUseSjHrcModule || $canUseSjHrcReport)
            ? [['title' => 'Menu Utama', 'items' => [
                ...($canUseSjHrcModule ? [$sjHrcMenuItem] : []),
                ...($canUseSjHrcReport ? [$sjHrcReportMenuItem] : []),
                ...($canUseSjHrcValidation ? [$sjHrcValidationMenuItem] : []),
            ]]]
            : [],
    };

    // aktif jika path sama persis (atau sub-path untuk menu bukan root)
    $isActive = function (?string $url) {
        if (!$url) return false;
        $p = trim($url, '/');
        return $p === '' ? request()->is('/') : request()->is($p);
    };

    $sbName  = $sbUser->name  ?? 'satnaing';
    $sbMail  = $sbUser->email ?? 'satnaingdev@gmail.com';
    $sbInit  = strtoupper(mb_substr($sbName, 0, 2));
@endphp

<aside class="sb" data-slot="sidebar">
    <div class="sb-gap"></div>
    <div class="sb-container">
        <div class="sb-inner">

            {{-- ===== Header: link langsung ke dashboard ===== --}}
            <div class="sb-header">
                <ul class="sb-menu"><li class="sb-item">
                    <a href="{{ url($dashboardPath) }}" class="sb-btn sb-btn-lg" data-tip="VLP-TML">
                        <div class="flex aspect-square size-8 shrink-0 items-center justify-center rounded-lg bg-background border border-border">
                            <img src="{{ asset('images/logobg-ic.png') }}" alt="Logo VLP-TML" class="size-6 object-contain">
                        </div>
                        <div class="grid flex-1 text-start text-sm leading-tight sb-hide-collapsed">
                            <span class="truncate font-semibold">VLP-TML</span>
                            <span class="truncate text-xs">{{ $role?->name ?? ucfirst($roleSlug) }}</span>
                        </div>
                    </a>
                </li></ul>
            </div>

            {{-- ===== Content: menu ===== --}}
            <div class="sb-content">
                @foreach ($navGroups as $group)
                    <div class="sb-group">
                        <div class="sb-group-label">{{ $group['title'] }}</div>
                        <ul class="sb-menu">
                            @foreach ($group['items'] as $item)
                                @if (empty($item['items']))
                                    {{-- menu tunggal --}}
                                    <li class="sb-item">
                                        <a href="{{ url($item['url']) }}" class="sb-btn"
                                           data-active="{{ $isActive($item['url']) ? 'true' : 'false' }}"
                                           data-tip="{{ $item['title'] }}"
                                           data-nav-link="{{ $item['title'] }}" data-nav-group="{{ $group['title'] }}" data-nav-icon="{{ $item['icon'] ?? 'arrow-right' }}">
                                            @isset($item['icon'])<i data-lucide="{{ $item['icon'] }}"></i>@endisset
                                            <span>{{ $item['title'] }}</span>
                                            @isset($item['badge'])<span class="sb-badge">{{ $item['badge'] }}</span>@endisset
                                        </a>
                                    </li>
                                @else
                                    {{-- menu dengan submenu --}}
                                    @php $open = collect($item['items'])->contains(fn ($s) => $isActive($s['url'])); @endphp
                                    <li class="sb-item" data-collapsible data-state="{{ $open ? 'open' : 'closed' }}" data-title="{{ $item['title'] }}">
                                        <button type="button" class="sb-btn" data-collapsible-trigger data-tip="{{ $item['title'] }}"
                                                data-active="false">
                                            @isset($item['icon'])<i data-lucide="{{ $item['icon'] }}"></i>@endisset
                                            <span>{{ $item['title'] }}</span>
                                            <i data-lucide="chevron-right" class="chev ms-auto"></i>
                                        </button>
                                        <div class="collapsible-content sb-sub-wrap"><div>
                                            <ul class="sb-sub">
                                                @foreach ($item['items'] as $sub)
                                                    <li class="sb-item">
                                                        <a href="{{ url($sub['url']) }}" class="sb-btn"
                                                           data-active="{{ $isActive($sub['url']) ? 'true' : 'false' }}"
                                                           data-nav-link="{{ $sub['title'] }}" data-nav-group="{{ $group['title'] }} · {{ $item['title'] }}" data-nav-icon="{{ $sub['icon'] ?? 'arrow-right' }}">
                                                            @isset($sub['icon'])<i data-lucide="{{ $sub['icon'] }}"></i>@endisset
                                                            <span>{{ $sub['title'] }}</span>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div></div>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            {{-- ===== Footer: user ===== --}}
            <div class="sb-footer">
                <ul class="sb-menu"><li class="sb-item">
                    <div class="dropdown block w-full">
                        <button type="button" class="sb-btn sb-btn-lg" data-dropdown-trigger data-tip="{{ $sbName }}">
                            <span class="avatar avatar-lg size-8 rounded-lg">{{ $sbInit }}</span>
                            <div class="grid flex-1 text-start text-sm leading-tight sb-hide-collapsed">
                                <span class="truncate font-semibold">{{ $sbName }}</span>
                                <span class="truncate text-xs">{{ $sbMail }}</span>
                            </div>
                            <i data-lucide="chevrons-up-down" class="ms-auto"></i>
                        </button>
                        <div class="dropdown-content start top rounded-lg" style="min-width:14rem">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <span class="avatar avatar-lg size-8 rounded-lg">{{ $sbInit }}</span>
                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <span class="truncate font-semibold">{{ $sbName }}</span>
                                    <span class="truncate text-xs">{{ $sbMail }}</span>
                                </div>
                            </div>
                            <div class="dropdown-sep"></div>
                            <a class="dropdown-item" href="{{ route('account.edit') }}"><i data-lucide="badge-check"></i> Account</a>
                            <div class="dropdown-sep"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item destructive w-full text-start"><i data-lucide="log-out"></i> Sign out</button>
                            </form>
                        </div>
                    </div>
                </li></ul>
            </div>

            <button type="button" class="sb-rail" aria-label="Toggle Sidebar" title="Toggle Sidebar" data-sidebar-toggle></button>
        </div>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // hover auto-expand saat sidebar collapsed + indikator mode
    var shell = document.getElementById('app-shell');
    var sidebar = document.querySelector('.sb-container') || document.querySelector('aside.sb');
    var modeDot = document.getElementById('sidebar-mode-dot');
    var toggleBtn = document.getElementById('sidebar-toggle-btn');
    var hoverExpanded = false;

    function syncSidebarModeIndicator() {
        if (!shell || !modeDot || !toggleBtn) return;
        var isCollapsed = shell.getAttribute('data-state') === 'collapsed';
        modeDot.className = isCollapsed
            ? 'absolute -end-0.5 -top-0.5 size-2 rounded-full bg-emerald-500 ring-2 ring-background transition-colors'
            : 'absolute -end-0.5 -top-0.5 size-2 rounded-full bg-muted-foreground/40 ring-2 ring-background transition-colors';
        toggleBtn.title = isCollapsed ? 'Mode Auto-Hover (Collapsed)' : 'Mode Standby (Expanded)';
    }

    if (shell && sidebar) {
        syncSidebarModeIndicator();
        new MutationObserver(syncSidebarModeIndicator).observe(shell, { attributes: true, attributeFilter: ['data-state'] });

        sidebar.addEventListener('mouseenter', function () {
            if (shell.getAttribute('data-state') === 'collapsed') {
                hoverExpanded = true;
                shell.setAttribute('data-state', 'expanded');
            }
        });
        sidebar.addEventListener('mouseleave', function () {
            if (hoverExpanded) {
                hoverExpanded = false;
                shell.setAttribute('data-state', 'collapsed');
            }
        });
    }
});
</script>
