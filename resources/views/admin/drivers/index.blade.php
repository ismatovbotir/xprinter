@extends('layouts.admin')
@section('title', 'Fayllar')

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">Fayllar <x-help-icon section="admin.files" /></div>
        <div class="page-subtitle">Drayver va utilitalar: printer turi va operatsion tizim bo'yicha. Yangi versiya chiqsa, faqat faylni almashtiring: nomi va havolasi o'zgarmaydi.</div>
    </div>
    <a href="{{ route('admin.drivers.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Drayver qo'shish
    </a>
</div>

<div class="card">
    @if($drivers->isEmpty())
    <div class="px-6 py-16 text-center text-muted">
        <div class="mb-1 text-[15px] font-semibold text-ink-soft">Drayverlar yo'q</div>
        <div class="mb-5 text-[13px]">Masalan: «Xprinter Receipt Driver Windows»</div>
        <a href="{{ route('admin.drivers.create') }}" class="btn btn-primary">Drayver qo'shish</a>
    </div>
    @else
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nomi</th><th>Turi</th><th>Printer</th><th>OS</th><th>Fayl</th><th>Yuklab olingan</th><th></th></tr></thead>
            <tbody>
                @foreach($drivers as $driver)
                <tr>
                    <td>
                        <div class="text-sm font-semibold text-ink">{{ $driver->name }}</div>
                        @if($driver->version)<div class="text-xs text-muted">v{{ ltrim($driver->version, 'vV') }}</div>@endif
                    </td>
                    <td class="text-[13px]">{{ __('driver_types.kind_'.$driver->kind) }}</td>
                    <td class="text-[13px]">{{ __('driver_types.'.$driver->printer_type) }}</td>
                    <td class="text-[13px]">{{ implode(', ', $driver->osLabels()) }}</td>
                    <td class="text-[13px]">
                        @if($driver->file_path)
                            <a href="{{ $driver->url }}" class="text-blue" download="{{ $driver->file_name }}">{{ strtoupper($driver->file_type) }}, {{ $driver->size_formatted }}</a>
                            <div class="text-xs text-muted">{{ $driver->file_updated_at?->format('d.m.Y') }}</div>
                            <form method="POST" action="{{ route('admin.drivers.file.destroy', $driver) }}" data-confirm="{{ $driver->name }}: fayl serverdan o'chirilsinmi? Yozuv qoladi, lekin yangi fayl yuklanguncha saytda ko'rinmaydi.">
                                @csrf @method('DELETE')
                                <button type="submit" class="cursor-pointer border-0 bg-transparent p-0 text-left text-xs text-muted underline">Faqat faylni o'chirish</button>
                            </form>
                        @else
                            <a href="{{ route('admin.drivers.edit', $driver) }}" class="font-semibold text-blue">Fayl yuklash →</a>
                            <div class="text-xs text-muted">Saytda ko'rinmaydi</div>
                        @endif
                    </td>
                    <td class="font-mono text-[13px] text-muted">{{ $driver->download_count }}</td>
                    <td>
                        <div class="flex gap-1.5">
                            <a href="{{ route('admin.drivers.edit', $driver) }}" class="action-btn" title="Tahrirlash / faylni almashtirish">
                                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </a>
                            <form method="POST" action="{{ route('admin.drivers.destroy', $driver) }}" data-confirm="{{ $driver->name }} yozuvi va fayli butunlay o'chirilsinmi?">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn danger" title="Yozuvni fayli bilan o'chirish">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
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
@endsection
