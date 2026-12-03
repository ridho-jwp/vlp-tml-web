<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.V_head')
</head>
<body>
    <div class="mx-auto grid min-h-svh w-full items-center justify-center p-4 sm:p-8">
        <div class="mx-auto w-full max-w-4xl">
            @yield('content')
        </div>
    </div>
    @include('partials.brand-icons')
    <script src="{{ asset('template/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
