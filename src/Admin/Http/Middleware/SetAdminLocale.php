<?php

namespace Digbly\Core\Admin\Http\Middleware;

use Closure;
use Digbly\Core\Models\Language;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Apply the interface language picked in the admin topbar.
 *
 * Only the translator is switched: `app()->getLocale()` keeps naming the content
 * locale that translatable models and settings are read from and written to.
 */
class SetAdminLocale
{
    public const COOKIE = 'admin_locale';

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->isAdminPage($request)) {
            $locale = $request->cookie(self::COOKIE);

            // The language may have been removed since the cookie was set.
            if (is_string($locale) && Language::existsCode($locale)) {
                app('translator')->setLocale($locale);
            }
        }

        return $next($request);
    }

    /**
     * Whether the request targets a page rendered with the admin layout.
     */
    protected function isAdminPage(Request $request): bool
    {
        $prefix = trim((string) config('app.admin_prefix', 'admin'), '/');

        return $request->is($prefix, $prefix.'/*', 'profile', 'profile/*');
    }
}
