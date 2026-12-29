@extends('layouts.marketplace')
@section('title', __('cabinet.company_profile'))
@section('breadcrumb', __('cabinet.company_profile'))

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">{{ __('cabinet.company_profile') }} <x-help-icon section="marketplace.company" /></h1>
        <div class="page-subtitle">{{ $company->brand ?? $company->name }}</div>
    </div>
</div>

<div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">

    {{-- LEFT COLUMN --}}
    <div class="flex min-w-0 flex-col gap-5">

        {{-- Logo: shown to buyers in the dealer list, on the dealer page and next to the price --}}
        <div class="card flex flex-wrap items-start gap-5 p-5">
            <x-company-logo :company="$company" class="size-24 text-2xl!" />
            <div class="min-w-0 flex-1 basis-60">
                <form method="POST" action="{{ route('marketplace.company.logo.store') }}" enctype="multipart/form-data" class="flex flex-col items-start gap-3">
                    @csrf
                    <label class="text-sm font-bold text-ink" for="company-logo">{{ __('logo.title') }}</label>
                    <p class="m-0 text-[13px] text-muted" id="company-logo-hint">{{ __('logo.hint') }}</p>
                    <input id="company-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" required aria-describedby="company-logo-hint" class="w-full max-w-full text-[13px] text-ink-soft file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-solid file:border-line file:bg-bg-soft file:px-3 file:py-2 file:font-semibold file:text-ink">
                    @error('logo')<div class="invalid-feedback" role="alert">{{ $message }}</div>@enderror
                    <button type="submit" class="btn btn-primary">{{ __($company->logo ? 'logo.replace' : 'logo.upload') }}</button>
                </form>
                @if($company->logo)
                <form method="POST" action="{{ route('marketplace.company.logo.destroy') }}" class="mt-3">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-ghost">{{ __('logo.remove') }}</button>
                </form>
                @endif
            </div>
        </div>

        {{-- Editable info --}}
        <div class="card">
            <div class="card-header">
                <div class="card-title">{{ __('cabinet.basic_info') }}</div>
            </div>
            <form method="POST" action="{{ route('marketplace.company.update') }}" class="flex flex-col gap-4 p-5">
                @csrf @method('PUT')

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="form-group">
                        <label class="form-label" for="company-brand">{{ __('cabinet.brand') }}</label>
                        <input id="company-brand" type="text" name="brand" class="form-input @error('brand') is-invalid @enderror"
                               value="{{ old('brand', $company->brand) }}" placeholder="{{ __('cabinet.brand_ph') }}">
                        @error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="company-phone">{{ __('cabinet.phone') }}</label>
                        <input id="company-phone" type="tel" name="phone" class="form-input @error('phone') is-invalid @enderror"
                               value="{{ old('phone', $company->phone) }}" placeholder="+998 XX XXX XX XX">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">{{ __('cabinet.activity') }}</label>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:4px">
                        @foreach(['retail' => __('cabinet.retail'), 'partner' => __('cabinet.partner'), 'service' => __('cabinet.service_center')] as $val => $label)
                        @php $on = in_array($val, $company->types ?? []) || ($val === 'service' && $company->hasPendingServiceRequest()); @endphp
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:8px 14px;border:1.5px solid var(--line);border-radius:10px;transition:border-color 0.15s,background 0.15s;{{ $on ? 'border-color:var(--blue);background:var(--bg-blue)' : '' }}">
                            <input type="checkbox" name="types[]" value="{{ $val }}"
                                   {{ $on ? 'checked' : '' }}
                                   style="width:15px;height:15px;accent-color:var(--blue)">
                            <span style="font-size:13.5px;font-weight:500;color:var(--ink)">{{ $label }}</span>
                            @if($val === 'service' && $company->hasPendingServiceRequest())
                            <span class="badge badge-pending">{{ __('cabinet.under_review') }}</span>
                            @endif
                        </label>
                        @endforeach
                    </div>
                    <div style="font-size:12px;color:var(--muted);margin-top:8px">
                        {{ __('cabinet.service_note') }}
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end">
                    <button type="submit" class="btn btn-primary">{{ __('cabinet.save') }}</button>
                </div>
            </form>
        </div>

        {{-- Locations live on their own page --}}
        <a href="{{ route('marketplace.locations.index') }}" class="card flex items-center gap-3 p-5 no-underline hover:border-line-hi">
            <span class="text-sm font-bold text-ink">{{ __('locations.title') }}</span>
            <span class="card-count">{{ $company->addresses_count }}</span>
            <span class="ml-auto text-blue" aria-hidden="true">→</span>
        </a>

    </div>

    {{-- RIGHT COLUMN --}}
    <div class="flex min-w-0 flex-col gap-4">

        {{-- Official info (read-only) --}}
        <div class="card" style="padding:20px">
            <div style="font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);margin-bottom:16px">
                {{ __('cabinet.official_info') }}
            </div>
            <div style="display:flex;flex-direction:column;gap:12px">
                <div>
                    <div style="font-size:11px;color:var(--faint);font-weight:500;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">{{ __('cabinet.company_name') }}</div>
                    <div style="font-size:14px;font-weight:600;color:var(--ink)">{{ $company->name ?? '—' }}</div>
                </div>
                <div>
                    <div style="font-size:11px;color:var(--faint);font-weight:500;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">{{ __('cabinet.inn') }}</div>
                    <div style="font-family:'JetBrains Mono',monospace;font-size:14px;font-weight:600;color:var(--ink)">{{ $company->inn ?? '—' }}</div>
                </div>
                <div>
                    <div style="font-size:11px;color:var(--faint);font-weight:500;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">{{ __('cabinet.legal_form') }}</div>
                    <div style="font-size:14px;color:var(--ink-soft)">{{ $company->legal_form ?? '—' }}</div>
                </div>
                <div style="padding-top:8px;border-top:1px solid var(--line)">
                    <div style="font-size:11px;color:var(--faint);font-weight:500;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">{{ __('cabinet.vat_status') }}</div>
                    @if($company->vat_status === 'payer')
                    <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 12px;background:linear-gradient(135deg,#E8F5E9,#C8E6C9);border-radius:20px">
                        <span style="width:6px;height:6px;border-radius:50%;background:#388E3C;display:inline-block"></span>
                        <span style="font-size:12px;font-weight:600;color:#1B5E20">{{ __('cabinet.vat_payer') }}</span>
                    </span>
                    @else
                    @include('marketplace.partials.vat-request')
                    @endif
                </div>
            </div>
        </div>

        {{-- Manufacturer status --}}
        @if($company->manufacturer_status !== 'none')
        <div class="card" style="padding:20px;background:linear-gradient(135deg,var(--blue),var(--cyan));border:none">
            <div style="display:flex;align-items:center;gap:10px">
                <svg viewBox="0 0 24 24" style="width:24px;height:24px;stroke:#fff;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <polyline points="9 12 11 14 15 10"/>
                </svg>
                <div>
                    <div style="font-size:10px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:rgba(255,255,255,0.7)">{{ __('cabinet.by_xprinter') }}</div>
                    <div style="font-size:14px;font-weight:700;color:#fff;margin-top:2px">
                        {{ $company->manufacturer_status === 'authorized_partner' ? 'Authorized Partner' : 'Authorized Distributor' }}
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if($company->certificates->isNotEmpty())
        <div class="card">
            <div class="card-header"><div class="card-title">{{ __('certificates.from_xprinter') }}</div></div>
            @include('partials._certificates', ['certificates' => $company->certificates, 'fileUrl' => fn ($c) => route('marketplace.company.certificates.file', $c)])
        </div>
        @endif

        {{-- Quick links --}}
        <div class="card" style="padding:16px">
            <div style="display:flex;flex-direction:column;gap:8px">
                <a href="{{ route('marketplace.team.index') }}" style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;text-decoration:none;color:var(--ink);transition:background 0.15s" onmouseover="this.style.background='var(--bg-soft)'" onmouseout="this.style.background=''">
                    <svg viewBox="0 0 24 24" style="width:18px;height:18px;stroke:var(--blue);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span style="font-size:13.5px;font-weight:500">{{ __('cabinet.manage_team') }}</span>
                    <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:var(--faint);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;margin-left:auto"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="{{ route('profile.edit') }}" style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;text-decoration:none;color:var(--ink);transition:background 0.15s" onmouseover="this.style.background='var(--bg-soft)'" onmouseout="this.style.background=''">
                    <svg viewBox="0 0 24 24" style="width:18px;height:18px;stroke:var(--blue);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span style="font-size:13.5px;font-weight:500">{{ __('cabinet.my_profile') }}</span>
                    <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:var(--faint);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;margin-left:auto"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>

    </div>
</div>

@endsection
