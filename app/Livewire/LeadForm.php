<?php

namespace App\Livewire;

use App\Models\Address;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Product;
use App\Models\Region;
use App\Services\BuyerRequests;
use App\Services\Leads;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Public "leave a request" form. Target is either one dealer or "any dealer in my
 * region". Every submission becomes a row in `leads` and notifies the dealer(s).
 */
class LeadForm extends Component
{
    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public string $source = 'product_page';

    #[Locked]
    public ?string $fixedCompanyId = null;

    /** @var array<string, string> company id => name, offered in the dealer select */
    #[Locked]
    public array $dealers = [];

    /** Nobody sells this model: the request goes to the platform. */
    #[Locked]
    public bool $platform = false;

    /** The version from the pressed "Request" button: [company id, "USB + LAN"]. */
    #[Locked]
    public ?array $version = null;

    /** @var array<string, array<int, string>> company id => its locations (address id => label) */
    #[Locked]
    public array $places = [];

    public string $target = '';   // company id, or "region"

    public string $addressId = '';   // the chosen dealer's location, asked when it has several

    public string $regionId = '';

    public string $name = '';

    public string $phone = '';

    public string $message = '';

    public string $website = '';  // honeypot: humans never see it

    public ?string $done = null;

    #[Locked]
    public ?string $track = null;     // the buyer's private page of the sent request

    #[Locked]
    public ?string $telegram = null;

    public function mount(?int $productId = null, string $source = 'product_page', ?string $companyId = null, array $dealers = []): void
    {
        $this->productId = $productId;
        $this->source = $source;
        $this->fixedCompanyId = $companyId;
        $this->dealers = $dealers;
        $this->platform = $this->forPlatform();
        $this->target = $companyId ?? ($dealers ? '' : 'region');
        $this->places = Address::whereIn('company_id', $companyId ? [$companyId] : array_keys($dealers))
            ->with('city.translations')->orderBy('id')->get()
            ->groupBy('company_id')->map(fn ($own) => $own->mapWithKeys(fn (Address $a) => [$a->id => $a->label()])->all())->all();
        $this->updatedTarget();
    }

    /** Another dealer: its only location is taken as it is, several are asked. */
    public function updatedTarget(): void
    {
        $own = $this->places[$this->target] ?? [];
        $this->addressId = count($own) === 1 ? (string) array_key_first($own) : '';
    }

    /** @return array<int, string> locations to choose from; empty when there is nothing to ask */
    public function shops(): array
    {
        $own = $this->places[$this->target] ?? [];

        return count($own) > 1 ? $own : [];
    }

    private function forPlatform(): bool
    {
        return $this->productId !== null && ! $this->fixedCompanyId && ! Product::find($this->productId)?->hasSeller();
    }

    /** A "Request" button in the dealer table preselects that dealer; "region" means every dealer of a region. */
    #[On('lead-dealer')]
    public function pick(string $id, ?int $listing = null, ?int $place = null): void
    {
        if ($id === 'region' || isset($this->dealers[$id])) {
            $this->target = $id;
            $this->updatedTarget();
            if ($place && isset($this->places[$id][$place])) {
                $this->addressId = (string) $place;
            }
            $this->done = null;
            $item = $listing ? CompanyProduct::where('company_id', $id)->where('product_id', $this->productId)
                ->with('variantValues.parameter', 'variantValues.parameterValue.translations')->find($listing) : null;
            $this->version = $item?->version() ? [$id, $item->version()] : null;
        }
    }

    /** Only while the same dealer is chosen: another dealer may not have this version. */
    public function chosenVersion(): ?string
    {
        return $this->version && $this->version[0] === $this->target ? $this->version[1] : null;
    }

    public function submit(Leads $leads): void
    {
        $key = 'lead:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('phone', __('leads.too_many'));

            return;
        }

        $data = $this->validate([
            'target' => ['required', 'string'],
            'regionId' => [$this->target === 'region' ? 'required' : 'nullable', 'nullable', 'integer', 'exists:regions,id'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'target' => __('leads.dealer'), 'regionId' => __('leads.region'),
            'name' => __('leads.name'), 'phone' => __('leads.phone'),
        ]);

        $phone = Leads::normalizePhone($data['phone']);
        if (! $phone) {
            $this->addError('phone', __('leads.phone_invalid'));

            return;
        }

        RateLimiter::hit($key, 600);

        // Bots fill every field; pretend it worked and store nothing.
        if ($this->website !== '') {
            $this->done = __('leads.sent_dealer');
            $this->reset('track', 'telegram');

            return;
        }

        if ($this->target === 'region' && $this->forPlatform()) {
            $lead = $leads->create([
                'type' => 'platform', 'source' => $this->source, 'region_id' => (int) $data['regionId'], 'product_id' => $this->productId,
                'name' => $data['name'], 'phone' => $phone, 'message' => $data['message'] ?: null,
            ]);
            $this->done = __('requests.sent_platform');
        } elseif ($this->target === 'region') {
            $lead = $leads->create([
                'type' => 'region', 'source' => $this->source === 'product_page' ? 'product_page' : 'region_form',
                'region_id' => (int) $data['regionId'], 'product_id' => $this->productId,
                'name' => $data['name'], 'phone' => $phone, 'message' => $data['message'] ?: null,
            ]);
            $count = Leads::dealersInRegion((int) $data['regionId']);
            $this->done = $count ? __('leads.sent_region', ['count' => $count]) : __('requests.sent_no_dealers');
        } else {
            $allowed = $this->fixedCompanyId ? [$this->fixedCompanyId] : array_keys($this->dealers);
            $company = in_array($this->target, $allowed, true)
                ? Company::listed()->find($this->target)
                : null;

            if (! $company) {
                $this->addError('target', __('leads.dealer_invalid'));

                return;
            }
            if ($this->shops() && ! isset($this->shops()[$this->addressId])) {
                $this->addError('addressId', __('locations.shop_required'));

                return;
            }

            $lead = $leads->create([
                'type' => 'dealer', 'source' => $this->source, 'company_id' => $company->id,
                'address_id' => isset($this->places[$company->id][$this->addressId]) ? (int) $this->addressId : null,
                'product_id' => $this->productId, 'version' => $this->chosenVersion(),
                'name' => $data['name'], 'phone' => $phone, 'message' => $data['message'] ?: null,
            ]);
            $this->done = __('leads.sent_dealer_named', ['name' => $company->displayName()]);
        }

        BuyerRequests::remember($lead);
        $this->track = $lead->trackUrl();
        $this->telegram = $lead->telegram_chat_id ? null : $lead->telegramUrl();
        $this->reset('name', 'phone', 'message');
    }

    public function render()
    {
        $locale = app()->getLocale();
        $regions = Region::with('translations')->get()
            ->mapWithKeys(fn ($r) => [$r->id => $r->translations->firstWhere('lang', $locale)?->name
                ?? $r->translations->firstWhere('lang', 'uz')?->name ?? "#{$r->id}"])
            ->sort();

        return view('livewire.lead-form', compact('regions'));
    }
}
