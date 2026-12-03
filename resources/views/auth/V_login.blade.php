@extends('layouts.V_auth')

@section('title', 'Login - VLP-TML')

@section('content')
<div class="card overflow-hidden p-0">
    <div class="grid md:grid-cols-2">
        {{-- Panel Kiri: Gambar Full --}}
        <div class="relative min-h-64 bg-muted/40 md:min-h-full">
            <img src="{{ asset('images/global-login.webp') }}"
                 alt="PT Tata Metal Lestari"
                 class="h-full w-full object-cover">
        </div>

        {{-- Panel Kanan: Branding & Form Login --}}
        <div class="flex flex-col justify-center p-6 md:p-8">
            <div class="mb-6 border-b border-border pb-4">
                <h1 class="text-xl font-bold tracking-tight">VLP-TML</h1>
                <p class="text-xs text-muted-foreground">Vendor Logistics Portal - PT Tata Metal Lestari</p>
            </div>

            <div class="mb-5 space-y-1">
                <h2 class="text-lg font-semibold tracking-tight">Sign in</h2>
                <p class="text-sm text-muted-foreground">Masukkan email dan password Anda untuk masuk.</p>
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded-md bg-destructive/10 p-3 text-sm text-destructive">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div class="space-y-2">
                    <label for="email" class="text-sm font-medium">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="input w-full" placeholder="name@example.com">
                </div>

                <div class="space-y-2">
                    <label for="password" class="text-sm font-medium">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required
                               class="input w-full pe-10" placeholder="********">
                        <button type="button" id="toggle-password"
                                aria-label="Tampilkan password"
                                class="absolute inset-y-0 end-0 flex items-center px-3 text-muted-foreground transition-transform duration-150 hover:text-foreground active:scale-90">
                            <i data-lucide="eye" id="icon-eye" class="size-4 transition-opacity duration-150"></i>
                            <i data-lucide="eye-off" id="icon-eye-off" class="hidden size-4 transition-opacity duration-150"></i>
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input id="remember" type="checkbox" name="remember" class="rounded border-border">
                    <label for="remember" class="text-sm text-muted-foreground">Remember me</label>
                </div>

                <button type="submit" class="btn btn-primary w-full">Sign in</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggleBtn = document.getElementById('toggle-password');
    const passwordInput = document.getElementById('password');
    const iconEye = document.getElementById('icon-eye');
    const iconEyeOff = document.getElementById('icon-eye-off');

    if (!toggleBtn || !passwordInput) return;

    toggleBtn.addEventListener('click', function () {
        const isHidden = passwordInput.type === 'password';
        passwordInput.type = isHidden ? 'text' : 'password';
        iconEye.classList.toggle('hidden', isHidden);
        iconEyeOff.classList.toggle('hidden', !isHidden);
    });
});
</script>
@endpush
