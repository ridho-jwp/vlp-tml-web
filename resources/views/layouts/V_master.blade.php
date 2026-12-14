<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.V_head')
</head>
<body>
@php
    $fixed = View::hasSection('fixed');
    $role = auth()->user()?->role;
    $navType = $role?->slug === 'superadmin' ? 'superadmin' : ($role?->role_type ?? 'admin');
    $navView = $navType . '.V_nav';
@endphp

<a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:start-44 focus:top-3 focus:z-[100] focus:rounded-md focus:bg-background focus:px-4 focus:py-2 focus:shadow">Skip to Main</a>

<div id="app-shell" data-state="expanded" data-variant="inset" data-collapsible="icon" data-mobile-open="false">
    @include('layouts.V_sidebar')
    <div id="sb-overlay"></div>

    <div id="sidebar-inset" class="rounded-xl border border-border/60 shadow-sm">
        <div class="flex min-h-0 flex-1 flex-col">
            @includeIf($navView)

            <main id="content" data-layout="{{ $fixed ? 'fixed' : 'auto' }}"
                  class="w-full px-4 py-6">
                @yield('content')
            </main>
        </div>
        @include('layouts.V_footer')
    </div>
</div>

@include('partials.command')
@include('partials.config-drawer')
@include('partials.signout')
@include('partials.V_confirm_dialog')
@include('partials.brand-icons')

@if (session('success'))
    <div id="global-success-toast"
         role="status"
         aria-live="polite"
         class="fixed top-4 right-4 z-50 flex max-w-sm items-center gap-3 rounded-xl border border-emerald-500/30 bg-background/95 px-4 py-3 text-sm font-medium text-emerald-700 shadow-lg backdrop-blur-sm transition-all duration-300 translate-x-full opacity-0 dark:text-emerald-300">
        <i data-lucide="check-circle-2" class="size-5 shrink-0 text-emerald-500"></i>
        <span class="flex-1">{{ session('success') }}</span>
        <button type="button"
                onclick="document.getElementById('global-success-toast')?.remove()"
                class="rounded-md p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                aria-label="Tutup notifikasi">
            <i data-lucide="x" class="size-4"></i>
        </button>
    </div>
    <script>
        (function () {
            const toast = document.getElementById('global-success-toast');
            if (!toast) return;
            requestAnimationFrame(() => {
                toast.classList.remove('translate-x-full', 'opacity-0');
            });
            setTimeout(() => {
                toast.classList.add('translate-x-full', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        })();
    </script>
@endif

<script src="{{ asset('template/js/app.js') }}"></script>
<script>
    (function () {
        let debounceTimer = null;
        document.querySelectorAll('input[data-live-search]').forEach(function (input) {
            input.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                const form = input.closest('form');
                if (!form) return;
                debounceTimer = setTimeout(function () {
                    form.submit();
                }, 400);
            });
        });
    })();
</script>
@stack('scripts')
</body>
</html>
