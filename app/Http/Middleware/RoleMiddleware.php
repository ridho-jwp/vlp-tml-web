<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();

        if (! $user || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun tidak aktif atau sesi berakhir.',
            ]);
        }

        $role = $user->role;
        $hasAllowedRole = $role !== null && collect($roles)->contains(
            fn (string $allowedRole): bool => $allowedRole === 'superadmin'
                ? $role->slug === 'superadmin'
                : $role->slug === $allowedRole || $role->hasType($allowedRole)
        );

        if (! $hasAllowedRole) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
