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
 * - APP_ENV=local: anyone can use it and it is a real login (demo accounts are created on demand).
 * - Any other env: only an admin, and only sample accounts: no real user's cabinet can be opened
 *   and nothing is saved (App\Support\Emulation). Every switch is logged.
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

        if ($data['role'] === 'guest') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        }

        if (!app()->environment('local')) {
            return $this->emulate($request, $data['role']);
        }

        $admin = self::realAdmin();
        $query = User::where('role', $data['role']);
        $user  = !empty($data['user_id'])
            ? $query->findOrFail($data['user_id'])
            : ($query->orderBy('created_at')->first() ?? $this->makeDemoUser($data['role']));

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(TwoFactorVerified::SESSION_KEY, true);

        // Remember who is really behind the wheel; forget it once they are back as themselves.
        if ($admin && $admin->id !== $user->id) {
            $request->session()->put(self::IMPERSONATOR_KEY, $admin->id);
        } else {
            $request->session()->forget(self::IMPERSONATOR_KEY);
        }

        return redirect($user->redirectPath());
    }

    private function emulate(Request $request, string $role): RedirectResponse
    {
        abort_if(Auth::user()->hasTwoFactorEnabled() && !$request->session()->get(TwoFactorVerified::SESSION_KEY), 403);

        if ($role === 'admin') {
            Emulation::stop($request);

            return redirect('/admin');
        }

        activity('role_switch')->causedBy(Auth::user())
            ->withProperties(['role' => $role, 'ip' => $request->ip()])
            ->log('admin opened a sample cabinet');

        return redirect(Emulation::start($request, $role));
    }

    /** The admin behind this session: the one who started switching, or the current user if admin. */
    public static function realAdmin(): ?User
    {
        if (Emulation::active()) {
            return Emulation::admin();
        }

        $id = app()->environment('local') ? session(self::IMPERSONATOR_KEY) : null;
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
