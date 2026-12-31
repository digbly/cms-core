<?php

namespace Digbly\Core\Admin\Http\Middleware;

use Closure;
use Digbly\Core\Admin\Support\AdminDemo;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuse admin mutations while the demo mode is enabled for the request.
 *
 * The admin interface language cookie is a viewing preference, so switching
 * the admin locale stays allowed even though its endpoint uses POST.
 */
class BlockAdminWritesInDemoMode
{
    public function handle(Request $request, Closure $next): Response
    {
        $prefix = trim((string) config('app.admin_prefix', 'admin'), '/');

        if ($prefix === '' || ! ($request->is($prefix) || $request->is($prefix.'/*'))) {
            return $next($request);
        }

        if (! AdminDemo::enabled($request)) {
            return $next($request);
        }

        if ($request->isMethodSafe() || $request->routeIs('admin.locale.update')) {
            return $next($request);
        }

        abort(403);
    }
}
