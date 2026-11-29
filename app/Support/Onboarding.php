<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * First-login tour + menu hints for each panel (admin, producer, dealer cabinet).
 *
 * A step points at a menu item by route (the tour highlights that sidebar link and the same
 * item gets a hint dot for the first HINT_VISITS visits), or has no route (centered card).
 * Steps whose link the user can't see (e.g. owner-only items for a manager) are skipped in the browser.
 * Texts live in ui_translations, group "tour": {panel}_{key}_title / {panel}_{key}_text.
 *
 * users.ui_state = {"tour": {"admin": true}, "visits": {"admin": 2}, "hints": ["admin.leads", ...]}
 */
class Onboarding
{
    public const HINT_VISITS = 3;

    private const PANELS = [
        'marketplace' => [
            ['key' => 'welcome'],
            ['key' => 'dashboard',   'route' => 'marketplace.dashboard'],
            ['key' => 'assortiment', 'route' => 'marketplace.assortiment.index'],
            ['key' => 'leads',       'route' => 'marketplace.leads.index'],
            ['key' => 'service',     'route' => 'marketplace.service.index'],
            ['key' => 'company',     'route' => 'marketplace.company.show'],
            ['key' => 'team',        'route' => 'marketplace.team.index'],
            ['key' => 'profile',     'route' => 'profile.edit'],
        ],
        'producer' => [
            ['key' => 'welcome'],
            ['key' => 'dashboard', 'route' => 'producer.dashboard'],
            ['key' => 'serials',   'route' => 'producer.serials.index'],
            ['key' => 'import',    'route' => 'producer.serials.import'],
            ['key' => 'partners',  'route' => 'producer.partners.index'],
            ['key' => 'profile',   'route' => 'profile.edit'],
        ],
        'admin' => [
            ['key' => 'welcome'],
            ['key' => 'pending',    'route' => 'admin.companies.pending'],
            ['key' => 'companies',  'route' => 'admin.companies.index'],
            ['key' => 'products',   'route' => 'admin.products.index'],
            ['key' => 'categories', 'route' => 'admin.categories.index'],
            ['key' => 'leads',      'route' => 'admin.leads.index'],
            ['key' => 'terms',      'route' => 'admin.terms.index'],
            ['key' => 'settings',   'route' => 'admin.settings.edit'],
            ['key' => 'translations', 'route' => 'admin.translations.index'],
        ],
    ];

    public static function panels(): array
    {
        return array_keys(self::PANELS);
    }

    /** Everything the browser needs for one panel: steps with texts and links, and what to show now. */
    public static function config(User $user, string $panel): array
    {
        $state = $user->ui_state ?? [];
        $visits = (int) ($state['visits'][$panel] ?? 0);
        $seen = $state['hints'] ?? [];

        $steps = collect(self::PANELS[$panel] ?? [])
            ->filter(fn ($s) => !isset($s['route']) || Route::has($s['route']))
            ->map(fn ($s) => [
                'key'   => "{$panel}.{$s['key']}",
                'href'  => isset($s['route']) ? route($s['route']) : null,
                'title' => __("tour.{$panel}_{$s['key']}_title"),
                'text'  => __("tour.{$panel}_{$s['key']}_text"),
            ])->values();

        $tourDone = (bool) ($state['tour'][$panel] ?? false);

        return [
            'panel'    => $panel,
            'endpoint' => route('onboarding.state'),
            'tour'     => !$tourDone,
            'visits'   => $visits,
            'steps'    => $steps->all(),
            // Hints only after the tour, for the first visits, and only for items not opened yet.
            'hints'    => $tourDone && $visits <= self::HINT_VISITS
                ? $steps->filter(fn ($s) => $s['href'] && !in_array($s['key'], $seen, true))->values()->all()
                : [],
            'labels'   => [
                'next' => __('tour.next'), 'back' => __('tour.back'), 'skip' => __('tour.skip'),
                'done' => __('tour.done'), 'of' => __('tour.of'), 'new' => __('tour.new'),
            ],
        ];
    }

    /** Applies one browser event to the user's state. */
    public static function apply(User $user, string $action, string $panel, ?string $key = null): void
    {
        $state = $user->ui_state ?? [];

        match ($action) {
            'tour_done' => $state['tour'][$panel] = true,
            'visit'     => $state['visits'][$panel] = (int) ($state['visits'][$panel] ?? 0) + 1,
            'hint_seen' => $key && str_starts_with($key, "{$panel}.")
                ? $state['hints'] = array_values(array_unique([...($state['hints'] ?? []), $key]))
                : null,
            'reset'     => $state = self::resetPanel($state, $panel),
        };

        $user->forceFill(['ui_state' => $state])->save();
    }

    private static function resetPanel(array $state, string $panel): array
    {
        unset($state['tour'][$panel], $state['visits'][$panel]);
        $state['hints'] = array_values(array_filter($state['hints'] ?? [], fn ($k) => !str_starts_with($k, "{$panel}.")));

        return $state;
    }

    /** Panel that belongs to a role (null for roles without a panel). */
    public static function panelFor(User $user): ?string
    {
        return match ($user->role) {
            'admin'         => 'admin',
            'producer'      => 'producer',
            'owner', 'user' => 'marketplace',
            default         => null,
        };
    }
}
