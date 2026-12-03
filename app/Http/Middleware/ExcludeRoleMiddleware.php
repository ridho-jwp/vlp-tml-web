<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExcludeRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (in_array($request->user()?->role?->slug, $roles, true)) {
            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
