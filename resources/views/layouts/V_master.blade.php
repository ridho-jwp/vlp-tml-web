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

<script src="{{ asset('template/js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
