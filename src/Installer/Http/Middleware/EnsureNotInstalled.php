<?php

namespace Digbly\Core\Installer\Http\Middleware;

use Closure;
use Digbly\Core\Installer\Installation;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the installer unreachable once the application is installed.
 */
class EnsureNotInstalled
{
    public function __construct(
        protected Installation $installation,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->installation->isInstalled()) {
            return redirect(admin_url());
        }

        return $next($request);
    }
}
