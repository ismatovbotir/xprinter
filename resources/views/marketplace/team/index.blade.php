@extends('layouts.marketplace')
@section('title', __('cabinet.team'))
@section('breadcrumb', __('cabinet.team'))

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">{{ __('cabinet.team') }} <x-help-icon section="marketplace.team" /></h1>
        <div class="page-subtitle">{{ __('cabinet.operators_of', ['company' => $company->brand ?? $company->name]) }}</div>
    </div>
    <a href="{{ route('marketplace.team.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        {{ __('cabinet.add_operator') }}
    </a>
</div>

<div class="card">
    @if($operators->isEmpty())
    <div style="padding:48px;text-align:center;color:var(--muted)">
        <svg viewBox="0 0 24 24" style="width:40px;height:40px;stroke:var(--faint);fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round;margin:0 auto 12px;display:block">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
            <line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/>
        </svg>
        {{ __('cabinet.no_operators') }}
    </div>
    @else
    <div class="table-wrap">
        <table class="max-md:min-w-0">
            <thead>
                <tr>
                    <th>{{ __('cabinet.employee') }}</th>
                    <th class="max-md:hidden">Email</th>
                    <th class="max-md:hidden">{{ __('cabinet.permissions') }}</th>
                    <th class="max-md:hidden">{{ __('cabinet.added') }}</th>
                    <th class="w-24"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($operators as $operator)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            <div class="user-avatar" style="width:32px;height:32px;font-size:11px;border-radius:8px">
                                {{ mb_strtoupper(mb_substr($operator->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="font-medium text-ink">{{ trim($operator->name.' '.$operator->last_name) }}</div>
                                @if($operator->phone)<div class="font-mono text-xs text-muted">{{ $operator->phone }}</div>@endif
                                <div class="text-xs text-muted">{{ $operator->address?->label() ?? __('locations.all') }}</div>
                                <div class="break-all text-xs text-muted md:hidden">{{ $operator->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="text-[13px] text-muted max-md:hidden">{{ $operator->email }}</td>
                    <td class="max-md:hidden">
                        <div class="flex flex-wrap gap-1.5">
                            @forelse(array_filter($company->grantablePermissions(), fn ($key) => $operator->hasPermission($key)) as $key)
                            <span class="rounded-md bg-blue-soft px-2 py-0.5 text-xs text-blue-deep">{{ __("cabinet.permission.{$key}") }}</span>
                            @empty
                            <span class="text-muted">—</span>
                            @endforelse
                        </div>
                    </td>
                    <td class="text-[13px] text-muted max-md:hidden">{{ $operator->created_at->format('d.m.Y') }}</td>
                    <td>
                        <div class="flex justify-end gap-2">
                        <a href="{{ route('marketplace.team.edit', $operator) }}" class="action-btn" title="{{ __('staff.edit') }}" aria-label="{{ __('staff.edit') }}">
                            <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                        </a>
                        <form method="POST" action="{{ route('marketplace.team.destroy', $operator) }}"
                              data-confirm="{{ __('cabinet.operator_delete', ['name' => $operator->name]) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="action-btn danger" title="{{ __('cabinet.delete') }}">
                                <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                            </button>
                        </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

{{-- Owner card at the bottom --}}
<div class="card" style="margin-top:16px;padding:16px">
    <div style="display:flex;align-items:center;gap:12px">
        <div class="user-avatar" style="width:40px;height:40px;font-size:14px;border-radius:10px;background:linear-gradient(135deg,var(--blue),var(--cyan))">
            {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
        </div>
        <div>
            <div style="font-weight:600;color:var(--ink);font-size:14px">{{ auth()->user()->name }}</div>
            <div style="font-size:12px;color:var(--muted)">{{ auth()->user()->email }}</div>
        </div>
        <div style="margin-left:auto">
            <span style="font-family:'JetBrains Mono',monospace;font-size:10px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;background:var(--blue-soft);color:var(--blue-deep);padding:4px 10px;border-radius:20px">
                {{ __('cabinet.role_owner') }}
            </span>
        </div>
    </div>
</div>

@endsection
