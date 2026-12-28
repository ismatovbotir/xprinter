<?php

namespace App\Http\Controllers;

use App\Http\Middleware\TwoFactorVerified;
use App\Models\Company;
use App\Models\User;
use App\Support\Emulation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * One-click role switcher (see <x-dev-role-switcher />).
 *
 * - APP_ENV=local: anyone can use it (demo accounts are created on demand).
 * - Any other env: only a real admin. The admin who started switching is kept in
 *   the session (IMPERSONATOR_KEY) so they can switch back; every switch is logged.
 *   Switching is an emulation: nothing is saved for the other user (App\Support\Emulation).
 */
class DevRoleSwitchController extends Controller
{
    public const ROLES = ['admin', 'producer', 'owner', 'user', 'client'];
    public const IMPERSONATOR_KEY = 'role_switch.impersonator_id';

    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(self::canUse(), 404);

        $data = $request->validate([
            'role'    => ['required', 'in:guest,' . implode(',', self::ROLES)],
            'user_id' => ['nullable', 'string'],
        ]);

        $local = app()->environment('local');
        $admin = self::realAdmin();

        if ($data['role'] === 'guest') {
            // logout() would also change the emulated user's "remember me" token.
            Emulation::active() ? Auth::logoutCurrentDevice() : Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        }

        if (!$local) {
            // The switcher must not be a way around 2FA: the real admin has to have passed their
            // own challenge (checked before the first switch; impersonation starts from that state).
            if (!session(self::IMPERSONATOR_KEY)) {
                abort_if($admin->hasTwoFactorEnabled() && !$request->session()->get(TwoFactorVerified::SESSION_KEY), 403);
            }

            // Never become another admin: "admin" always means yourself.
            if ($data['role'] === 'admin') {
                $data['user_id'] = $admin->id;
            }
        }

        $query = User::where('role', $data['role']);
        $user  = !empty($data['user_id'])
            ? $query->findOrFail($data['user_id'])
            : ($query->orderBy('created_at')->first() ?? ($local ? $this->makeDemoUser($data['role']) : null));

        abort_if(!$user, 404, "No user with role {$data['role']}.");

        if ($admin && !$local) {
            activity('role_switch')->causedBy($admin)->performedOn($user)
                ->withProperties(['role' => $user->role, 'ip' => $request->ip()])
                ->log('admin switched user');
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(TwoFactorVerified::SESSION_KEY, true);
        $request->session()->forget('lang');

        // Remember who is really behind the wheel; forget it once they are back as themselves.
        if ($admin && $admin->id !== $user->id) {
            $request->session()->put(self::IMPERSONATOR_KEY, $admin->id);
        } else {
            $request->session()->forget(self::IMPERSONATOR_KEY);
        }

        return redirect($user->redirectPath());
    }

    /** The admin behind this session: the one who started switching, or the current user if admin. */
    public static function realAdmin(): ?User
    {
        $id = session(self::IMPERSONATOR_KEY);
        if ($id) {
            return User::where('role', 'admin')->find($id);
        }

        $user = auth()->user();

        return $user?->role === 'admin' ? $user : null;
    }

    public static function canUse(): bool
    {
        return app()->environment('local') || self::realAdmin() !== null;
    }

    /** Roles with no account yet (usually `user` and `client`) get a demo one — local only. */
    private function makeDemoUser(string $role): User
    {
        return User::create([
            'name'       => 'Demo ' . Str::ucfirst($role),
            'email'      => "{$role}@dev.local",
            'password'   => 'password',
            'role'       => $role,
            'lang'       => 'uz',
            'company_id' => $role === 'user'
                ? Company::where('status', 'approved')->orderBy('created_at')->value('id')
                : null,
        ]);
    }
}
