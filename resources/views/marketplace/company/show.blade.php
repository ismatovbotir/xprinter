@extends('layouts.marketplace')
@section('title', 'Kompaniya profili')
@section('breadcrumb', 'Kompaniya profili')

@section('content')

<div class="page-header">
    <div>
        <div class="page-title">Kompaniya profili <x-help-icon section="marketplace.company" /></div>
        <div class="page-subtitle">{{ $company->brand ?? $company->name }}</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start">

    {{-- LEFT COLUMN --}}
    <div style="display:flex;flex-direction:column;gap:20px">

        {{-- Editable info --}}
        <div class="card">
            <div class="card-header">
                <div class="card-title">Asosiy ma'lumotlar</div>
            </div>
            <form method="POST" action="{{ route('marketplace.company.update') }}" style="padding:20px;display:flex;flex-direction:column;gap:16px">
                @csrf @method('PUT')

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Brend nomi</label>
                        <input type="text" name="brand" class="form-input @error('brand') is-invalid @enderror"
                               value="{{ old('brand', $company->brand) }}" placeholder="Brend nomini kiriting">
                        @error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Telefon</label>
                        <input type="text" name="phone" class="form-input @error('phone') is-invalid @enderror"
                               value="{{ old('phone', $company->phone) }}" placeholder="+998 XX XXX XX XX">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Faoliyat turi</label>
                    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:4px">
                        @foreach(['retail' => 'Chakana savdo', 'partner' => 'Hamkorlik', 'service' => 'Servis markaz'] as $val => $label)
                        @php $on = in_array($val, $company->types ?? []) || ($val === 'service' && $company->hasPendingServiceRequest()); @endphp
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;padding:8px 14px;border:1.5px solid var(--line);border-radius:10px;transition:border-color 0.15s,background 0.15s;{{ $on ? 'border-color:var(--blue);background:var(--bg-blue)' : '' }}">
                            <input type="checkbox" name="types[]" value="{{ $val }}"
                                   {{ $on ? 'checked' : '' }}
                                   style="width:15px;height:15px;accent-color:var(--blue)">
                            <span style="font-size:13.5px;font-weight:500;color:var(--ink)">{{ $label }}</span>
                            @if($val === 'service' && $company->hasPendingServiceRequest())
                            <span class="badge badge-pending">Tekshiruvda</span>
                            @endif
                        </label>
                        @endforeach
                    </div>
                    <div style="font-size:12px;color:var(--muted);margin-top:8px">
                        Servis markazi turini administrator tasdiqlaydi: tasdiqlangach, hududingizdagi ta'mirlash va kafolat so'rovlari sizga keladi.
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end">
                    <button type="submit" class="btn btn-primary">Saqlash</button>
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
    <div style="display:flex;flex-direction:column;gap:16px">

        {{-- Official info (read-only) --}}
        <div class="card" style="padding:20px">
            <div style="font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);margin-bottom:16px">
                Rasmiy ma'lumotlar
            </div>
            <div style="display:flex;flex-direction:column;gap:12px">
                <div>
                    <div style="font-size:11px;color:var(--faint);font-weight:500;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">Kompaniya nomi</div>
                    <div style="font-size:14px;font-weight:600;color:var(--ink)">{{ $company->name ?? '—' }}</div>
                </div>
                <div>
                    <div style="font-size:11px;color:var(--faint);font-weight:500;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">INN</div>
                    <div style="font-family:'JetBrains Mono',monospace;font-size:14px;font-weight:600;color:var(--ink)">{{ $company->inn ?? '—' }}</div>
                </div>
                <div>
                    <div style="font-size:11px;color:var(--faint);font-weight:500;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:3px">Yuridik shakli</div>
                    <div style="font-size:14px;color:var(--ink-soft)">{{ $company->legal_form ?? '—' }}</div>
                </div>
                <div style="padding-top:8px;border-top:1px solid var(--line)">
                    <div style="font-size:11px;color:var(--faint);font-weight:500;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:6px">NDS holati</div>
                    @if($company->vat_status === 'payer')
                    <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 12px;background:linear-gradient(135deg,#E8F5E9,#C8E6C9);border-radius:20px">
                        <span style="width:6px;height:6px;border-radius:50%;background:#388E3C;display:inline-block"></span>
                        <span style="font-size:12px;font-weight:600;color:#1B5E20">NDS to'lovchi</span>
                    </span>
                    @else
                    <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 12px;background:var(--bg-soft);border-radius:20px">
                        <span style="width:6px;height:6px;border-radius:50%;background:var(--faint);display:inline-block"></span>
                        <span style="font-size:12px;font-weight:600;color:var(--muted)">NDS to'lovchi emas</span>
                    </span>
                    <div style="margin-top:8px">
                        <a href="#" style="font-size:12px;color:var(--blue);text-decoration:none;font-weight:500;display:inline-flex;align-items:center;gap:4px">
                            <svg viewBox="0 0 24 24" style="width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            Tekshiruv so'rash
                        </a>
                    </div>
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
                    <div style="font-size:10px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:rgba(255,255,255,0.7)">Xprinter Group tomonidan</div>
                    <div style="font-size:14px;font-weight:700;color:#fff;margin-top:2px">
                        {{ $company->manufacturer_status === 'authorized_partner' ? 'Authorized Partner' : 'Authorized Distributor' }}
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Quick links --}}
        <div class="card" style="padding:16px">
            <div style="display:flex;flex-direction:column;gap:8px">
                <a href="{{ route('marketplace.team.index') }}" style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;text-decoration:none;color:var(--ink);transition:background 0.15s" onmouseover="this.style.background='var(--bg-soft)'" onmouseout="this.style.background=''">
                    <svg viewBox="0 0 24 24" style="width:18px;height:18px;stroke:var(--blue);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span style="font-size:13.5px;font-weight:500">Jamoa boshqaruvi</span>
                    <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:var(--faint);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;margin-left:auto"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
                <a href="{{ route('profile.edit') }}" style="display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;text-decoration:none;color:var(--ink);transition:background 0.15s" onmouseover="this.style.background='var(--bg-soft)'" onmouseout="this.style.background=''">
                    <svg viewBox="0 0 24 24" style="width:18px;height:18px;stroke:var(--blue);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span style="font-size:13.5px;font-weight:500">Mening profilim</span>
                    <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:var(--faint);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;margin-left:auto"><polyline points="9 18 15 12 9 6"/></svg>
                </a>
            </div>
        </div>

    </div>
</div>

@endsection
