<?php

namespace App\Http\Middleware;

use App\Support\Installer\InstallationState;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! InstallationState::isInstalled()) {
            return $next($request);
        }

        return redirect()->route('home');
    }
}
