{{-- Drawer pengaturan tampilan (tema, gaya sidebar, layout, arah teks). Disimpan di localStorage. --}}
@php
    $opt = function ($key, $value, $label, $desc = '') {
        return '<button type="button" data-config="'.$key.'" data-value="'.$value.'" aria-checked="false"
            class="rounded-md border bg-card p-3 text-start text-sm transition hover:bg-accent">
            <div class="font-medium">'.$label.'</div>'.($desc ? '<div class="mt-1 text-xs text-muted-foreground">'.$desc.'</div>' : '').'</button>';
    };
@endphp
<dialog id="config-drawer" class="sheet">
    <div class="flex h-full flex-col">
        <div class="flex items-start justify-between border-b p-4 pb-3">
            <div>
                <h2 class="text-lg font-semibold">Theme Settings</h2>
                <p class="text-sm text-muted-foreground">Adjust the appearance and layout to suit your preferences.</p>
            </div>
            <button type="button" class="btn btn-ghost btn-icon btn-sm" data-dialog-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="flex-1 space-y-6 overflow-y-auto p-4">
            <section class="space-y-2">
                <div class="flex items-center justify-between text-sm font-semibold text-muted-foreground">Theme
                    <button class="btn btn-secondary btn-icon btn-sm size-4 rounded-full" data-config-reset="theme" aria-label="Reset theme"><i data-lucide="rotate-ccw" class="size-3"></i></button></div>
                <div class="grid grid-cols-3 gap-2">{!! $opt('theme', 'light', 'Light') !!}{!! $opt('theme', 'dark', 'Dark') !!}{!! $opt('theme', 'system', 'System') !!}</div>
            </section>
            <section class="space-y-2">
                <div class="flex items-center justify-between text-sm font-semibold text-muted-foreground">Sidebar
                    <button class="btn btn-secondary btn-icon btn-sm size-4 rounded-full" data-config-reset="sidebar" aria-label="Reset sidebar"><i data-lucide="rotate-ccw" class="size-3"></i></button></div>
                <div class="grid grid-cols-3 gap-2">{!! $opt('variant', 'inset', 'Inset') !!}{!! $opt('variant', 'floating', 'Floating') !!}{!! $opt('variant', 'sidebar', 'Sidebar') !!}</div>
            </section>
            <section class="space-y-2">
                <div class="flex items-center justify-between text-sm font-semibold text-muted-foreground">Layout
                    <button class="btn btn-secondary btn-icon btn-sm size-4 rounded-full" data-config-reset="layout" aria-label="Reset layout"><i data-lucide="rotate-ccw" class="size-3"></i></button></div>
                <div class="grid grid-cols-3 gap-2">{!! $opt('collapsible', 'icon', 'Default', 'Icon only') !!}{!! $opt('collapsible', 'offcanvas', 'Compact', 'Hide fully') !!}{!! $opt('collapsible', 'none', 'Full', 'Always open') !!}</div>
            </section>
            <section class="space-y-2">
                <div class="flex items-center justify-between text-sm font-semibold text-muted-foreground">Direction
                    <button class="btn btn-secondary btn-icon btn-sm size-4 rounded-full" data-config-reset="dir" aria-label="Reset direction"><i data-lucide="rotate-ccw" class="size-3"></i></button></div>
                <div class="grid grid-cols-2 gap-2">{!! $opt('dir', 'ltr', 'Left to right') !!}{!! $opt('dir', 'rtl', 'Right to left') !!}</div>
            </section>
        </div>
        <div class="border-t p-4">
            <button type="button" class="btn btn-destructive w-full" id="config-reset-all">Reset All</button>
        </div>
    </div>
</dialog>
<script>
    document.getElementById('config-reset-all').addEventListener('click', function () {
        ['theme', 'sidebar', 'layout', 'dir', 'font'].forEach(function (g) {
            var b = document.querySelector('[data-config-reset="' + g + '"]'); if (b) b.click();
        });
    });
</script>
