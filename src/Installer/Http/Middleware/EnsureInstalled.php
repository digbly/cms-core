<?php

namespace Digbly\Core\Installer\Http\Middleware;

use Closure;
use Digbly\Core\Installer\EnvFile;
use Digbly\Core\Installer\Installation;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Sends every request to the installer while the application is not
 * installed. Runs globally, before the session and cookie middleware, so the
 * installer still works when the database or application key is missing.
 */
class EnsureInstalled
{
    public function __construct(
        protected Installation $installation,
        protected EnvFile $env,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('installer.enabled', true) || $this->installation->isInstalled()) {
            return $next($request);
        }

        $this->prepareRuntime();

        if ($this->isInstallerRequest($request) || $request->is('up')) {
            return $next($request);
        }

        return redirect()->route('install');
    }

    /**
     * Keep the installer page renderable before the database has been
     * migrated, even when the application stores sessions or cache in it.
     */
    protected function prepareRuntime(): void
    {
        if (config('session.driver') === 'database') {
            config(['session.driver' => 'file']);
        }

        if (config('cache.default') === 'database') {
            config(['cache.default' => 'file']);
        }

        try {
            $this->env->ensureAppKey();
        } catch (Throwable) {
            // The page can still render with the in-memory key; saving the
            // environment is reported again when the installation is submitted.
        }
    }

    protected function isInstallerRequest(Request $request): bool
    {
        $path = trim((string) config('installer.path', 'install'), '/') ?: 'install';

        return $request->is($path, $path.'/*');
    }
}
