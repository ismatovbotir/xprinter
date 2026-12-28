@php($errs = $errors->getBag('certificate'))
<div class="card" id="certificates">
  <div class="card-header"><div class="card-title">Xprinter sertifikatlari</div></div>
  @forelse($company->certificates as $certificate)
  <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-0 border-b border-solid border-line px-5 py-4">
    <div class="min-w-0 flex-1">
      <a href="{{ route('admin.companies.certificates.file', [$company, $certificate]) }}" class="break-words text-sm font-bold text-blue">{{ $certificate->title }}</a>
      <div class="mt-0.5 text-[13px] text-muted">@if($certificate->number)<span class="font-mono">№ {{ $certificate->number }}</span> · @endif{{ $certificate->valid_until ? $certificate->valid_until->format('d.m.Y').' gacha' : 'Muddatsiz' }}</div>
    </div>
    @if($certificate->isExpired())<span class="badge badge-rejected">Muddati o'tgan</span>@endif
    <form method="POST" action="{{ route('admin.companies.certificates.destroy', [$company, $certificate]) }}" onsubmit="return confirm('Sertifikat butunlay o\'chirilsinmi?')">
      @csrf @method('DELETE')
      <button type="submit" class="btn btn-ghost">O'chirish</button>
    </form>
  </div>
  @empty
  <div class="px-5 pt-5 text-sm text-muted">Hali sertifikat yo'q.</div>
  @endforelse

  @if($company->isApproved())
  <form method="POST" action="{{ route('admin.companies.certificates.store', $company) }}" enctype="multipart/form-data" class="grid gap-4 p-5 sm:grid-cols-2">
    @csrf
    @foreach(['title' => ['Nomi', 'text', true], 'number' => ['Raqami (ixtiyoriy)', 'text', false], 'valid_until' => ['Amal qilish muddati (ixtiyoriy)', 'date', false], 'file' => ['Fayl: PDF yoki rasm, 10 MB gacha', 'file', true]] as $field => [$label, $type, $required])
    <div class="form-group min-w-0">
      <label class="form-label" for="cert-{{ $field }}">{{ $label }}</label>
      <input id="cert-{{ $field }}" type="{{ $type }}" name="{{ $field }}" class="form-input" @required($required) @if($type === 'file') accept=".pdf,.jpg,.jpeg,.png,.webp" @else value="{{ old($field) }}" @endif>
      @if($errs->has($field))<div class="form-error">{{ $errs->first($field) }}</div>@endif
    </div>
    @endforeach
    <div class="sm:col-span-2"><button type="submit" class="btn btn-primary">Biriktirish</button></div>
  </form>
  @endif
</div>
