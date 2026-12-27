<?php

namespace Digbly\Core\Auth\Http\Controllers\Web;

use Digbly\Core\Auth\Enums\SocialProvider;
use Digbly\Core\Auth\Http\Requests\Web\LoginRequest;
use Digbly\Core\Auth\Traits\HasSafeRedirect;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use HasSafeRedirect;

    public function show(Request $request): View
    {
        return view('auth::auth.login', [
            'title' => 'Sign in',
            'providers' => collect(SocialProvider::configured())
                ->map(fn (SocialProvider $provider): array => [
                    'value' => $provider->value,
                    'label' => $provider->label(),
                ])
                ->values()
                ->all(),
            'redirect' => $this->safeRedirect($request->query('redirect')),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'redirect', 'remember'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        $request->session()->regenerate();

        do_action('auth.login', Auth::guard('web')->user());

        return redirect()->intended($this->safeRedirect($request->input('redirect')) ?? admin_url());
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user !== null) {
            do_action('auth.logout', $user);
        }

        return redirect('/');
    }
}
