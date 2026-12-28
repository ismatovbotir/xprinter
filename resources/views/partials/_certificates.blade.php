{{-- $certificates, $fileUrl (closure), optional $deleteUrl (closure) --}}
<ul class="m-0 list-none p-0">
    @foreach($certificates as $certificate)
    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 border-0 border-b border-solid border-line px-5 py-4 last:border-b-0">
        <div class="min-w-0 flex-1">
            <a href="{{ $fileUrl($certificate) }}" class="break-words text-sm font-bold text-blue">{{ $certificate->title }}</a>
            <div class="mt-0.5 text-[13px] text-muted">
                @if($certificate->number)<span class="font-mono">№ {{ $certificate->number }}</span> · @endif
                {{ $certificate->valid_until ? __('certificates.until', ['date' => $certificate->valid_until->format('d.m.Y')]) : __('certificates.no_end') }}
            </div>
        </div>
        @if($certificate->isExpired())<span class="badge badge-rejected">{{ __('certificates.expired') }}</span>@endif
        @isset($deleteUrl)
        <form method="POST" action="{{ $deleteUrl($certificate) }}" onsubmit="return confirm(@js(__('certificates.confirm')))">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-secondary">{{ __('certificates.remove') }}</button>
        </form>
        @endisset
    </li>
    @endforeach
</ul>
