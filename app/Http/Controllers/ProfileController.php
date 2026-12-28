<?php

namespace App\Http\Controllers;

use App\Services\Leads;
use App\Services\TelegramAccountOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = auth()->user();

        $view = match(true) {
            $user->isAdmin()              => 'admin.profile',
            $user->isOwner() || $user->isUser() || $user->isProducer() => 'marketplace.profile',
            default                       => 'profile',
        };

        return view($view, [
            'user' => $user,
            'layout' => $user->isProducer() ? 'layouts.producer' : 'layouts.marketplace',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'lang'      => ['required', 'in:uz,ru,en'],
            'daily_report' => ['sometimes', 'boolean'],
        ]);

        // One format everywhere, so the Telegram bot can match the number.
        if (! empty($data['phone'])) {
            $data['phone'] = Leads::normalizePhone($data['phone']) ?? $data['phone'];
        }

        $user->update($data);
        if ($user->wasChanged('phone')) {
            TelegramAccountOffer::send($user);
        }

        session(['lang' => $data['lang']]);
        app()->setLocale($data['lang']);

        return back()->with('success', __('cabinet.profile_saved'));
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('changePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ], [], [
            'current_password' => __('staff.current_password'),
            'password' => __('staff.new_password'),
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();
        $request->user()->signOutEverywhere($request->session()->getId());

        return back()->with('success', __('staff.password_changed'));
    }
}
