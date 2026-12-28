<?php

namespace App\Providers;

use App\Models\SiteSetting;
use App\Models\UiTranslation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->configurePasswordPolicy();
        \App\Services\TaskMonitor::listen();
        $this->respectNotificationSwitches();
        // Our own markup: Laravel's default pagination needs Tailwind, which the public CSS doesn't include.
        Paginator::defaultView('vendor.pagination.xp');
        Paginator::defaultSimpleView('vendor.pagination.xp-simple');
        $this->loadUiTranslations();
        $this->shareSiteSettings();
        $this->flushCatalogFeedOnChange();
    }

    /**
     * The super admin's switches also stop what was queued before and messages of packages (backup results).
     * A password reset is an answer to the person's own request, so it is always sent.
     */
    private function respectNotificationSwitches(): void
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Notifications\Events\NotificationSending::class, fn ($e) => match (true) {
            $e->notification instanceof \Illuminate\Auth\Notifications\ResetPassword => null,
            $e->channel === 'mail' => \App\Models\SiteSetting::notifies('mail') ? null : false,
            $e->channel === \App\Notifications\Channels\TelegramChannel::class => \App\Models\SiteSetting::notifies('telegram') ? null : false,
            default => null,
        });
    }

    /** Catalog caches (public feed, category tree with counts) are rebuilt after any catalog edit. */
    private function flushCatalogFeedOnChange(): void
    {
        $models = [
            \App\Models\Category::class, \App\Models\CategoryTranslation::class,
            \App\Models\Product::class, \App\Models\ProductTranslation::class, \App\Models\ProductPhoto::class,
            \App\Models\ProductParameterValue::class, \App\Models\ParameterTranslation::class, \App\Models\ParameterValueTranslation::class,
        ];
        foreach ($models as $model) {
            $flush = function () {
                \App\Http\Controllers\CatalogFeedController::forget();
                \Illuminate\Support\Facades\Cache::forget('catalog.categories');
            };
            $model::saved($flush);
            $model::deleted($flush);
        }
    }

    /** One password policy for register, team invites, admin-created users and resets. */
    private function configurePasswordPolicy(): void
    {
        Password::defaults(function () {
            $rule = Password::min(8)->letters()->numbers();

            return $this->app->isProduction()
                ? $rule->uncompromised()
                : $rule;
        });
    }

    private function loadUiTranslations(): void
    {
        try {
            $rows = Cache::remember('ui_translations', 3600, fn() => UiTranslation::all());
        } catch (\Throwable) {
            return;
        }

        $byLang = $rows->groupBy('lang');

        foreach ($byLang as $lang => $items) {
            $lines = [];
            foreach ($items as $item) {
                $lines["{$item->group}.{$item->key}"] = $item->value;
            }
            app('translator')->addLines($lines, $lang);
        }
    }

    private function shareSiteSettings(): void
    {
        // Resolved lazily on first render (not at boot), so it also works when the
        // database isn't ready yet at boot time — fresh installs, migrations, tests.
        View::composer('*', function ($view) {
            static $settings;

            try {
                $settings ??= SiteSetting::current();
            } catch (\Throwable) {
                return;
            }

            $view->with('siteSettings', $settings);
        });
    }
}
