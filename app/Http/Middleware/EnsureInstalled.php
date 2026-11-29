<?php

namespace App\Http\Middleware;

use App\Support\Installer\InstallationState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (InstallationState::isInstalled() || $request->routeIs('install.*')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(503, 'This application has not been installed yet.');
        }

        return redirect()->route('install.show');
    }
}
