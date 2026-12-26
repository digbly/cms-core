<?php

namespace Digbly\Core\Auth\Http\Controllers\Web;

use Digbly\Core\Auth\Http\Requests\RegisterRequest;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth::auth.register', [
            'title' => __('admin_auth.register.title'),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = DB::transaction(function () use ($request): User {
            $user = new User;
            $user->fill($request->safe()->all());
            $user->save();

            return $user;
        });

        event(new Registered($user));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
