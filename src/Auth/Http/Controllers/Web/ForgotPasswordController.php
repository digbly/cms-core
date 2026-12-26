<?php

namespace Digbly\Core\Auth\Http\Controllers\Web;

use Digbly\Core\Auth\Http\Requests\ForgotPasswordRequest;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function show(): View
    {
        return view('auth::auth.forgot-password', [
            'title' => __('admin_auth.forgotPassword.title'),
        ]);
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = Password::sendResetLink($request->only('email'));

        if ($status !== Password::RESET_LINK_SENT) {
            return back()->withInput()->withErrors(['email' => __($status)]);
        }

        return back()->with('success', __($status));
    }
}
