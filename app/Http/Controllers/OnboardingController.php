<?php

namespace App\Http\Controllers;

use App\Support\Onboarding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Saves tour/hint progress sent by the onboarding script, and lets a user replay the tour. */
class OnboardingController extends Controller
{
    public function state(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['tour_done', 'visit', 'hint_seen'])],
            'panel'  => ['required', Rule::in(Onboarding::panels())],
            'key'    => ['nullable', 'string', 'max:80'],
        ]);

        Onboarding::apply($request->user(), $data['action'], $data['panel'], $data['key'] ?? null);

        return response()->json(['ok' => true]);
    }

    /** "Show the tour again" (profile page): replays the tour and hints for the user's own panel. */
    public function restart(Request $request): RedirectResponse
    {
        $user = $request->user();
        $panel = Onboarding::panelFor($user);
        abort_unless($panel, 404);

        Onboarding::apply($user, 'reset', $panel);

        return redirect($user->redirectPath());
    }
}
