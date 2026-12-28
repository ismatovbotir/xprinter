<x-emulation-bar />
{{-- One-click role switcher: everyone on APP_ENV=local, only real admins elsewhere. --}}
@if (\App\Http\Controllers\DevRoleSwitchController::canUse())
@php
    $devRoles   = \App\Http\Controllers\DevRoleSwitchController::ROLES;
    $devLocal   = app()->environment('local');
    $devCurrent = auth()->user();
    $devAdmin   = \App\Http\Controllers\DevRoleSwitchController::realAdmin();
    $devAsOther = $devAdmin && $devCurrent && $devAdmin->id !== $devCurrent->id;
    $devUsers   = \App\Models\User::whereIn('role', $devRoles)
        ->when(!$devLocal, fn ($q) => $q->where(fn ($w) => $w->where('role', '!=', 'admin')->orWhere('id', $devAdmin?->id)))   // other admins can't be emulated
        ->orderBy('created_at')
        ->get(['id', 'name', 'email', 'role'])
        ->groupBy('role');
@endphp
<details class="dev-rs">
    <summary title="Dev: switch role">
        <span @class(['dev-rs-dot', 'is-as' => $devAsOther])></span>{{ $devLocal ? 'DEV' : 'ADMIN' }} · {{ $devCurrent?->role ?? 'guest' }}
    </summary>
    <div class="dev-rs-panel">
        @if ($devAsOther)
            <form method="POST" action="{{ route('dev.switch-role') }}" class="dev-rs-row">
                @csrf
                <input type="hidden" name="role" value="admin">
                <button type="submit" name="user_id" value="{{ $devAdmin->id }}" class="dev-rs-role dev-rs-back">↩ {{ $devAdmin->email }}</button>
            </form>
        @endif
        @foreach (array_merge($devRoles, ['guest']) as $devRole)
            <form method="POST" action="{{ route('dev.switch-role') }}" class="dev-rs-row">
                @csrf
                <input type="hidden" name="role" value="{{ $devRole }}">
                <button type="submit" @disabled(!$devLocal && $devRole !== 'guest' && !isset($devUsers[$devRole])) @class(['dev-rs-role', 'is-active' => ($devCurrent?->role ?? 'guest') === $devRole])>
                    {{ $devRole }}
                    @if ($devRole !== 'guest' && !isset($devUsers[$devRole]))
                        <em>{{ $devLocal ? '+ demo' : '— none' }}</em>
                    @elseif ($devRole === 'guest' && !$devLocal)
                        <em>log out</em>
                    @endif
                </button>
                @foreach (($devUsers[$devRole] ?? collect())->take(6) as $devUser)
                    <button type="submit" name="user_id" value="{{ $devUser->id }}"
                            @class(['dev-rs-user', 'is-active' => $devCurrent?->id === $devUser->id])
                            title="{{ $devUser->name }}">{{ $devUser->email }}</button>
                @endforeach
            </form>
        @endforeach
    </div>
</details>
<style>
    .dev-rs { position: fixed; left: 16px; bottom: 16px; z-index: 2147483000; font: 500 12px/1.3 'JetBrains Mono', ui-monospace, monospace; color: #0A1B3D; }
    .dev-rs summary { list-style: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 9999px; background: #0A1B3D; color: #fff; text-transform: uppercase; letter-spacing: .08em; box-shadow: 0 6px 20px rgba(0,40,120,.25); user-select: none; }
    .dev-rs summary::-webkit-details-marker { display: none; }
    .dev-rs-dot { width: 7px; height: 7px; border-radius: 9999px; background: #00C896; }
    .dev-rs-dot.is-as { background: #FFB020; }
    .dev-rs-back { color: #0066FF; }
    .dev-rs button:disabled { opacity: .45; cursor: default; background: none; }
    .dev-rs-panel { position: absolute; left: 0; bottom: 40px; width: 280px; max-height: 70vh; overflow-y: auto; padding: 8px; background: #fff; border: 1px solid #E3EBF5; border-radius: 12px; box-shadow: 0 16px 40px rgba(0,40,120,.16); }
    .dev-rs-row { margin: 0; padding: 4px 0; border-bottom: 1px solid #E3EBF5; }
    .dev-rs-row:last-child { border-bottom: 0; }
    .dev-rs button { display: block; width: 100%; text-align: left; border: 0; background: none; cursor: pointer; border-radius: 6px; font: inherit; color: inherit; }
    .dev-rs button:hover { background: #EAF2FD; }
    .dev-rs-role { padding: 5px 8px; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; }
    .dev-rs-role em { font-style: normal; font-weight: 500; color: #6B7B95; text-transform: none; letter-spacing: 0; margin-left: 4px; }
    .dev-rs-user { padding: 3px 8px 3px 20px; color: #6B7B95; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dev-rs .is-active { color: #0066FF; background: #EAF2FD; }
</style>
@endif
