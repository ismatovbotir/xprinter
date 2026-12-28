<?php

namespace App\Support;

use App\Http\Controllers\DevRoleSwitchController;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * An admin looking at the site as another user (role switcher). Only the admin is real: nothing done
 * as the other user is saved (see EmulationReadOnly). On APP_ENV=local switching stays a real login, for testing.
 */
class Emulation
{
    /** Judged by the session key alone: if the admin account is gone, the session must stay read-only. */
    public static function active(): bool
    {
        $adminId = session(DevRoleSwitchController::IMPERSONATOR_KEY);

        return $adminId && Auth::check() && Auth::id() !== $adminId && ! app()->environment('local');
    }

    /** Back to the admin's own account; if it no longer exists, the session ends. */
    public static function stop(Request $request): RedirectResponse
    {
        $admin = DevRoleSwitchController::realAdmin();

        if (! $admin) {
            // Not logout(): that would also change the emulated user's "remember me" token.
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        }

        Auth::login($admin);
        $request->session()->regenerate();
        $request->session()->forget([DevRoleSwitchController::IMPERSONATOR_KEY, 'lang']);

        return redirect($admin->redirectPath());
    }
}
