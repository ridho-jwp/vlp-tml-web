@php
    $navUser = auth()->user();
    $userName = $navUser->name ?? 'Mitra Kerja';
    $userMail = $navUser->email ?? '';
    $initials = strtoupper(mb_substr($userName, 0, 2));
    $isSjHrcPage = request()->routeIs('sj-hrc.*');
@endphp
<header class="app-header border-b border-border/60 shadow-xs" data-fixed>
    <div>
        <button type="button" id="sidebar-toggle-btn" class="btn btn-outline btn-icon relative size-7 max-md:scale-125" data-sidebar-toggle aria-label="Toggle Sidebar" title="Mode Standby (Expanded)">
            <i data-lucide="panel-left"></i>
            <span id="sidebar-mode-dot" class="absolute -end-0.5 -top-0.5 size-2 rounded-full bg-muted-foreground/40 ring-2 ring-background transition-colors"></span>
        </button>
        <div class="h-6 w-px shrink-0 bg-border"></div>

        <nav class="hidden items-center gap-4 text-sm font-medium md:flex">
            <a href="{{ $isSjHrcPage ? route('sj-hrc.index') : route('mitrakerja.dashboard') }}" class="text-foreground hover:text-primary">
                {{ $isSjHrcPage ? 'Penerimaan SJ-HRC' : 'Dashboard' }}
            </a>
        </nav>

        <div class="ms-auto flex items-center gap-2">
            <span class="role-badge">Mitra Kerja</span>
            <div class="dropdown">
                <button type="button" class="btn btn-ghost btn-icon size-9 rounded-full" data-dropdown-trigger aria-label="Toggle theme">
                    <i data-lucide="sun" class="size-[1.2rem] dark:hidden"></i>
                    <i data-lucide="moon" class="hidden size-[1.2rem] dark:block"></i>
                </button>
                <div class="dropdown-content end">
                    <button type="button" class="dropdown-item" data-set-theme="light"><span>Light</span></button>
                    <button type="button" class="dropdown-item" data-set-theme="dark"><span>Dark</span></button>
                    <button type="button" class="dropdown-item" data-set-theme="system"><span>System</span></button>
                </div>
            </div>
        </div>
    </div>
</header>
