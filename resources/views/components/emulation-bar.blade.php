{{-- Shown while an admin looks at the site as another user: nothing is saved (App\Support\Emulation). --}}
@if (\App\Support\Emulation::active())
@php($emulated = auth()->user())
<div id="emulation-bar" role="status" @if(session('emulation_blocked')) data-blocked @endif
     class="group fixed bottom-20 left-4 right-4 z-[2147481000] mx-auto flex w-fit max-w-[calc(100%-2rem)] flex-wrap items-center justify-center gap-x-4 gap-y-2 rounded-2xl bg-ink px-5 py-3 text-[14px] font-semibold text-white shadow-card data-[blocked]:bg-blue-deep md:bottom-4">
    <span class="group-data-[blocked]:hidden">{{ __('emulation.viewing', ['name' => $emulated->company?->displayName() ? $emulated->company->displayName().' · '.$emulated->email : $emulated->email]) }}</span>
    <span class="hidden group-data-[blocked]:inline">{{ __('emulation.blocked') }}</span>
    <form method="POST" action="{{ route('logout') }}" class="m-0">
        @csrf
        <button type="submit" class="cursor-pointer rounded-full border-0 bg-white px-4 py-1.5 font-[inherit] text-[13px] font-bold text-blue">{{ __('emulation.stop') }}</button>
    </form>
</div>
<script>
    document.addEventListener('livewire:init', () => Livewire.interceptRequest(({ onError }) => onError(({ response, preventDefault }) => {
        if (response.headers.get('X-Emulation')) {
            preventDefault();
            document.getElementById('emulation-bar').dataset.blocked = '';
        }
    })));
</script>
@endif
