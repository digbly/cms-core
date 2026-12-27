<?php

namespace Digbly\Core\Admin\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Middleware\SetAdminLocale;
use Digbly\Core\Http\Controllers\Controller;
use Digbly\Core\Models\Language;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    /**
     * Remember the admin interface language for this browser.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::exists(Language::class, 'code')],
        ]);

        return back()->withCookie(cookie()->forever(SetAdminLocale::COOKIE, $data['locale']));
    }
}
