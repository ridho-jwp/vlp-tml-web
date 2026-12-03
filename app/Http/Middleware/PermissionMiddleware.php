<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $permissionSlug, ?string $action = null): Response
    {
        $user = Auth::user();

        if (! $user || ! $user->is_active) {
            abort(403, 'Akses ditolak.');
        }

        if (! $user->hasModuleAccess($permissionSlug)) {
            abort(403, 'Anda tidak memiliki akses ke modul ini.');
        }

        if ($action !== null && ! $user->canPerformModuleAction($permissionSlug, $action)) {
            abort(403, 'Anda tidak memiliki izin untuk tindakan ini.');
        }

        return $next($request);
    }
}
