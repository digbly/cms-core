<?php

namespace Digbly\Core\Auth\Http\Controllers\Web;

use Digbly\Core\Auth\Http\Requests\ChangePasswordRequest;
use Digbly\Core\Auth\Http\Requests\UpdateProfileRequest;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('auth::profile.index', [
            'title' => __('admin_auth.profile.title'),
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatarUrl(),
                'email_verified' => $user->hasVerifiedEmail(),
            ],
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = apply_filters('auth.profile.data', $request->safe()->all(), $user);

        $user->fill(Arr::only($data, 'name'));
        $user->save();

        if ($request->hasFile('avatar')) {
            $user->addMediaFromRequest('avatar')->toMediaCollection('avatar');
        }

        do_action('auth.profile.updated', $user, $data);

        return back()->with('success', __('admin_auth.profile.notices.profileUpdated'));
    }

    public function updatePassword(ChangePasswordRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! Hash::check($request->post('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => __('admin_auth.profile.errors.currentRequired')]);
        }

        $user->forceFill(['password' => $request->post('password')]);
        $user->save();

        // Invalidate sessions on other devices while keeping this one signed in.
        Auth::guard('web')->logoutOtherDevices($request->post('password'));

        return back()->with('success', __('admin_auth.profile.notices.passwordUpdated'));
    }
}
