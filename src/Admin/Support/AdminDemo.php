<?php

namespace Digbly\Core\Admin\Support;

use Illuminate\Http\Request;

/**
 * Resolve whether the current admin account runs in read-only demo mode.
 *
 * The mode is active when the authenticated user's email matches the
 * configured `ADMIN_DEMO_EMAIL` value.
 */
class AdminDemo
{
    public static function enabled(?Request $request = null): bool
    {
        $email = strtolower(trim((string) config('admin.demo_email', '')));

        if ($email === '') {
            return false;
        }

        $request ??= request();
        $user = $request->user('web');

        return $user !== null
            && strcasecmp(trim((string) ($user->email ?? '')), $email) === 0;
    }
}
