<?php

namespace App\Livewire;

use App\Models\Company;
use App\Models\Product;
use App\Models\Region;
use App\Models\ServiceRequest;
use App\Services\BuyerRequests;
use App\Services\Leads;
use App\Services\ServiceRequests;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Public service request: repair, setup or maintenance. Serial and receipt are optional and only for a repair. */
class ServiceRequestForm extends Component
{
    use WithFileUploads;

    /** Short version for the home page: without serial, receipt and purchase details. */
    #[Locked]
    public bool $compact = false;

    public string $kind = 'repair';  // ServiceRequest::KINDS

    public string $productId = '';   // product id, or "other"

    public string $modelText = '';

    public string $serial = '';

    public string $regionId = '';

    public string $problem = '';

    public string $purchaseDate = '';

    public string $boughtFrom = '';  // company id, "other" or ""

    public string $boughtFromText = '';

    public $receipt = null;

    public string $name = '';

    public string $phone = '';

    public string $website = '';     // honeypot

    public ?string $code = null;

    #[Locked]
    public ?string $track = null;     // the buyer's private page of the sent request

    #[Locked]
    public ?string $telegram = null;

    public int $centers = 0;

    public function mount(?string $model = null): void
    {
        if ($model && ($id = Product::published()->where('slug', $model)->value('id'))) {
            $this->productId = (string) $id;
        }
    }

    public function submit(ServiceRequests $service): void
    {
        $key = 'service:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('phone', __('leads.too_many'));

            return;
        }

        // Details of a repair typed before switching to another kind are not needed.
        if ($this->kind !== 'repair') {
            $this->reset('serial', 'purchaseDate', 'boughtFrom', 'boughtFromText', 'receipt');
        }

        $data = $this->validate([
            'kind' => ['required', Rule::in(array_keys(ServiceRequest::KINDS))],
            'productId' => ['required', 'string'],
            'modelText' => [$this->productId === 'other' ? 'required' : 'nullable', 'nullable', 'string', 'max:100'],
            'serial' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-\s\/]+$/'],
            'regionId' => ['required', 'integer', 'exists:regions,id'],
            'problem' => ['required', 'string', 'min:10', 'max:2000'],
            'purchaseDate' => ['nullable', 'date', 'before_or_equal:today', 'after:2015-01-01'],
            'boughtFrom' => ['nullable', 'string'],
            'boughtFromText' => ['nullable', 'string', 'max:150'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
        ], [], [
            'productId' => __('service.model'), 'modelText' => __('service.model'), 'serial' => __('service.serial'),
            'regionId' => __('leads.region'), 'problem' => __('services.need'), 'purchaseDate' => __('service.purchase_date'),
            'receipt' => __('service.receipt'), 'name' => __('leads.name'), 'phone' => __('leads.phone'),
        ]);

        $phone = Leads::normalizePhone($data['phone']);
        if (! $phone) {
            $this->addError('phone', __('leads.phone_invalid'));

            return;
        }

        RateLimiter::hit($key, 600);

        if ($this->website !== '') {
            $this->code = 'S-OK';
            $this->reset('track', 'telegram');

            return;
        }

        $productId = $data['productId'] !== 'other' ? Product::published()->whereKey($data['productId'])->value('id') : null;
        $boughtId = $data['boughtFrom'] && $data['boughtFrom'] !== 'other'
            ? Company::where('status', 'approved')->whereKey($data['boughtFrom'])->value('id')
            : null;

        $request = $service->create([
            'kind' => $data['kind'],
            'product_id' => $productId,
            'model_text' => $productId ? null : ($data['modelText'] ?: null),
            'serial' => $data['serial'] ?: null,
            'region_id' => (int) $data['regionId'],
            'problem' => $data['problem'],
            'purchase_date' => $data['purchaseDate'] ?: null,
            'bought_from_company_id' => $boughtId,
            'bought_from_text' => $boughtId ? null : ($data['boughtFromText'] ?: null),
            'receipt_path' => $this->receipt?->store('service-receipts', 'local'),
            'name' => $data['name'],
            'phone' => $phone,
        ]);

        $this->centers = $service->centersInRegion($request->region_id)->count();
        $this->code = $request->code;
        BuyerRequests::remember($request);
        $this->track = $request->trackUrl();
        $this->telegram = $request->telegram_chat_id ? null : $request->telegramUrl();
        $this->reset('modelText', 'serial', 'problem', 'purchaseDate', 'boughtFrom', 'boughtFromText', 'receipt', 'name', 'phone');
    }

    public function render()
    {
        $locale = app()->getLocale();
        $name = fn ($m) => $m->translations->firstWhere('lang', $locale)?->name ?? $m->translations->firstWhere('lang', 'uz')?->name;

        $products = Product::published()->printers()->with('category.translations')->orderBy('model_number')->get(['id', 'model_number', 'category_id'])
            ->groupBy(fn ($p) => $p->category ? $name($p->category) : '—');

        $regions = Region::with('translations')->get()->mapWithKeys(fn ($r) => [$r->id => $name($r) ?? "#{$r->id}"])->sort();

        $dealers = Company::where('status', 'approved')->get(['id', 'name', 'brand'])
            ->mapWithKeys(fn ($c) => [$c->id => $c->displayName()])->sort();

        return view('livewire.service-request-form', compact('products', 'regions', 'dealers'));
    }
}
