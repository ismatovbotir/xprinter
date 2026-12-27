@extends('layouts.admin')
@php $editing = $driver->exists; $selectedOs = old('os', $driver->os ?? []); @endphp
@section('title', $editing ? 'Drayverni tahrirlash' : "Drayver qo'shish")

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ $editing ? $driver->name : "Drayver qo'shish" }}</div>
        <div class="page-subtitle">Yangi fayl eskisini almashtiradi. Mijozlar uni doim shu nom bilan yuklab oladi.</div>
    </div>
    <a href="{{ route('admin.drivers.index') }}" class="btn btn-ghost">← Ro'yxatga qaytish</a>
</div>

<form method="POST" action="{{ $editing ? route('admin.drivers.update', $driver) : route('admin.drivers.store') }}" enctype="multipart/form-data">
    @csrf
    @if($editing) @method('PUT') @endif

    @include('admin.ai._generate', ['form' => 'driver', 'placeholder' => "Ixtiyoriy: qaysi modellar uchun, nimaga kerak", 'context' => ['name', 'kind', 'printer_type', 'version', 'os']])

    <div class="card mb-5">
        <div class="flex flex-col gap-4 p-5">
            <div class="form-group">
                <label class="form-label" for="name">Nomi (yuklab olinadigan fayl nomi) *</label>
                <input id="name" type="text" name="name" required maxlength="150" class="form-input" value="{{ old('name', $driver->name) }}" placeholder="Xprinter Receipt Driver Windows">
                @error('name')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <div class="form-group">
                    <label class="form-label" for="kind">Turi *</label>
                    <select id="kind" name="kind" class="form-input" required>
                        @foreach(\App\Models\File::KINDS as $kind)
                        <option value="{{ $kind }}" @selected(old('kind', $driver->kind) === $kind)>{{ __('driver_types.kind_'.$kind) }}</option>
                        @endforeach
                    </select>
                    @error('kind')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="printer_type">Printer turi *</label>
                    <select id="printer_type" name="printer_type" class="form-input" required>
                        @foreach(\App\Models\File::PRINTER_TYPES as $type)
                        <option value="{{ $type }}" @selected(old('printer_type', $driver->printer_type) === $type)>{{ __('driver_types.'.$type) }}</option>
                        @endforeach
                    </select>
                    @error('printer_type')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label" for="version">Versiya</label>
                    <input id="version" type="text" name="version" maxlength="50" class="form-input" value="{{ old('version', $driver->version) }}" placeholder="7.77">
                    @error('version')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="form-group">
                <span class="form-label">Operatsion tizim *</span>
                <div class="flex flex-wrap gap-x-5 gap-y-2">
                    @foreach(\App\Models\File::OS as $value => $label)
                    <label class="inline-flex cursor-pointer items-center gap-1.5 text-[13px]">
                        <input type="checkbox" name="os[]" value="{{ $value }}" @checked(in_array($value, (array) $selectedOs, true))> {{ $label }}
                    </label>
                    @endforeach
                </div>
                @error('os')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                @error('os.*')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Tavsifi</label>
                <textarea id="description" name="description" rows="2" maxlength="2000" class="form-input">{{ old('description', $driver->description) }}</textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="file">{{ $driver->file_path ? 'Yangi fayl (eskisi o\'chiriladi)' : 'Fayl (keyinroq ham yuklash mumkin)' }}</label>
                @if($driver->file_path)
                <div class="mb-2 text-[13px] text-muted">Hozirgi fayl: <a href="{{ $driver->url }}" class="text-blue" download="{{ $driver->file_name }}">{{ $driver->file_name }}</a> ({{ $driver->size_formatted }}, {{ $driver->file_updated_at?->format('d.m.Y') }})</div>
                @endif
                <input id="file" type="file" name="file" class="form-input" accept=".{{ implode(',.', \App\Http\Controllers\Admin\DriverController::EXTENSIONS) }}">
                @error('file')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="mt-1 text-[11px] text-muted">Maksimal {{ $maxMb }} MB. EXE, MSI, ZIP, DMG, PKG, DEB, APK va boshqalar.</div>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">{{ $editing ? 'Saqlash' : "Qo'shish" }}</button>
</form>
@endsection
