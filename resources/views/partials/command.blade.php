{{-- Command menu (⌘K / Ctrl+K). Daftar menu diambil otomatis dari v_sidebar. --}}
<dialog id="command-dialog" class="dialog !p-0 sm:max-w-lg" style="top:15vh;margin-block:0 auto">
    <div class="flex items-center gap-2 border-b px-3">
        <i data-lucide="search" class="size-4 shrink-0 opacity-50"></i>
        <input autofocus class="flex h-11 w-full bg-transparent py-3 text-sm outline-hidden placeholder:text-muted-foreground"
               placeholder="Type a command or search..." autocomplete="off">
    </div>
    <div id="command-list" class="max-h-[300px] overflow-y-auto overflow-x-hidden"></div>
</dialog>
