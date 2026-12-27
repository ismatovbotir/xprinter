{{-- Owner asks an admin to confirm "VAT payer"; shown only while the company is not one. --}}
@if($company->vat_status !== 'payer')
    @if($company->hasPendingVatRequest())
    <div class="mt-2 text-xs text-muted">{{ __('vat_request.waiting', ['date' => $company->vat_requested_at->format('d.m.Y')]) }}</div>
    @elseif(auth()->user()->isOwner())
    <form method="POST" action="{{ route('marketplace.company.vat-request') }}" class="mt-2">
        @csrf
        <button type="submit" class="cursor-pointer border-0 bg-transparent p-0 text-xs font-medium text-blue hover:underline">{{ __('vat_request.ask') }} →</button>
    </form>
    @endif
@endif
