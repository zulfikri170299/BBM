<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictPimpinanToDashboard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isPimpinan() || $request->routeIs('dashboard', 'pimpinan.dashboard', 'logout')) {
            return $next($request);
        }

        abort_unless($request->isMethodSafe(), 403);

        return redirect()->route('pimpinan.dashboard');
    }
}
