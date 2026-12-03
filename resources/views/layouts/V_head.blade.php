{{-- ==========================================================================
     v_head — dipakai oleh semua layout (v_template, v_auth, v_blank)
     Tailwind CSS v4 dimuat lewat CDN, jadi TIDAK perlu `npm run dev`.
     ========================================================================== --}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#fff">
<title>@yield('title', 'Dashboard') | {{ config('app.name', 'Admin') }}</title>

<link rel="icon" type="image/png" href="{{ asset('images/logobg-ic.png') }}">

{{-- Font --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Manrope:wght@200..800&display=swap" rel="stylesheet">

{{-- Cegah "flash" tema terang saat halaman dimuat --}}
<script>
  (function () {
    try {
      var t = localStorage.getItem('theme') || 'system';
      var d = t === 'dark' || (t === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
      var h = document.documentElement;
      if (d) h.classList.add('dark');
      h.classList.add('font-' + (localStorage.getItem('font') || 'inter'));
      h.dir = localStorage.getItem('dir') || 'ltr';
    } catch (e) {}
  })();
</script>

{{-- 1) CSS tema & komponen (HARUS sebelum Tailwind CDN) --}}
<link rel="stylesheet" href="{{ asset('template/css/theme.css') }}">

{{-- 2) Tailwind CSS v4 (browser build) --}}
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4.1.11"></script>
@verbatim
<style type="text/tailwindcss">
  @custom-variant dark (&:is(.dark *));

  @theme inline {
    --font-inter: 'Inter', 'sans-serif';
    --font-manrope: 'Manrope', 'sans-serif';
    --radius-sm: calc(var(--radius) - 4px);
    --radius-md: calc(var(--radius) - 2px);
    --radius-lg: var(--radius);
    --radius-xl: calc(var(--radius) + 4px);
    --color-background: var(--background);
    --color-foreground: var(--foreground);
    --color-card: var(--card);
    --color-card-foreground: var(--card-foreground);
    --color-popover: var(--popover);
    --color-popover-foreground: var(--popover-foreground);
    --color-primary: var(--primary);
    --color-primary-foreground: var(--primary-foreground);
    --color-secondary: var(--secondary);
    --color-secondary-foreground: var(--secondary-foreground);
    --color-muted: var(--muted);
    --color-muted-foreground: var(--muted-foreground);
    --color-accent: var(--accent);
    --color-accent-foreground: var(--accent-foreground);
    --color-destructive: var(--destructive);
    --color-border: var(--border);
    --color-input: var(--input);
    --color-ring: var(--ring);
    --color-chart-1: var(--chart-1);
    --color-chart-2: var(--chart-2);
    --color-chart-3: var(--chart-3);
    --color-chart-4: var(--chart-4);
    --color-chart-5: var(--chart-5);
    --color-sidebar: var(--sidebar);
    --color-sidebar-foreground: var(--sidebar-foreground);
    --color-sidebar-primary: var(--sidebar-primary);
    --color-sidebar-primary-foreground: var(--sidebar-primary-foreground);
    --color-sidebar-accent: var(--sidebar-accent);
    --color-sidebar-accent-foreground: var(--sidebar-accent-foreground);
    --color-sidebar-border: var(--sidebar-border);
    --color-sidebar-ring: var(--sidebar-ring);
  }
</style>
@endverbatim

{{-- 3) Ikon (Lucide) --}}
<script src="https://cdn.jsdelivr.net/npm/lucide@0.469.0/dist/umd/lucide.min.js"></script>

@stack('styles')
