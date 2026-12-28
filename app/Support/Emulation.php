<?php

namespace App\Support;

use App\Models\User;
use App\Services\BuyerRequests;
use App\Services\TelegramBotService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * An admin looking at another role's cabinet with sample data (role switcher outside APP_ENV=local).
 *
 * The admin stays signed in as themselves; no real user's account is ever opened. For each request the sample
 * people and records are created in a transaction (SampleData) and rolled back, so they never exist for
 * anyone else, and nothing done here is saved. Models with HiddenInEmulation show only the sample records.
 */
class Emulation
{
    public const ROLES = ['producer', 'owner', 'user', 'client'];

    private const ROLE_KEY = 'emulation.role';

    private const IDS_KEY = 'emulation.ids';

    private static ?User $admin = null;

    /** Table => ids of the sample records of this request. */
    private static array $ids = [];

    /** The role chosen in the switcher, only while a real admin is signed in. */
    public static function requested(Request $request): ?string
    {
        $role = $request->hasSession() ? $request->session()->get(self::ROLE_KEY) : null;

        return $role && Auth::user()?->role === 'admin' && ! app()->environment('local') ? $role : null;
    }

    public static function start(Request $request, string $role): string
    {
        $request->session()->put(self::ROLE_KEY, $role);
        $request->session()->forget('lang');

        return match ($role) {
            'producer' => '/producer',
            'owner', 'user' => '/marketplace',
            default => '/',
        };
    }

    public static function stop(Request $request): void
    {
        $request->session()->forget([self::ROLE_KEY, 'lang']);
    }

    /** True only inside a request that is being served with sample data. */
    public static function active(): bool
    {
        return self::$admin !== null;
    }

    public static function admin(): ?User
    {
        return self::$admin;
    }

    public static function ids(string $table): array
    {
        return self::$ids[$table] ?? [];
    }

    public static function run(Request $request, string $role, Closure $next): mixed
    {
        $admin = Auth::user();
        $locale = app()->getLocale();
        $config = ['cache.default' => config('cache.default'), 'services.telegram.bot_username' => config('services.telegram.bot_username')];

        // Pages cached now would show the sample dealer to real visitors: use a cache that ends with this request.
        config(['services.telegram.bot_username' => app(TelegramBotService::class)->username()]);
        config(['cache.stores.emulation' => ['driver' => 'array'], 'cache.default' => 'emulation']);
        Cache::forgetDriver('emulation');

        $level = DB::transactionLevel();
        DB::beginTransaction();

        try {
            $sample = new SampleData($request->session()->get(self::IDS_KEY, []));
            $user = $sample->create($role, $request->session()->get('lang') ?? $admin->lang ?? 'uz');
            $request->session()->put(self::IDS_KEY, $sample->ids());
            $request->cookies->set(BuyerRequests::COOKIE, $role === 'client' ? implode(',', SampleData::BUYER_TOKENS) : '');

            self::$admin = $admin;
            self::$ids = $sample->tables();
            Auth::setUser($user);
            app()->setLocale($user->lang);

            return $next($request);
        } finally {
            DB::rollBack($level);
            self::$admin = null;
            self::$ids = [];
            Auth::setUser($admin);
            app()->setLocale($locale);
            config($config);
        }
    }
}
