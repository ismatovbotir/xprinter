<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\PartRequest;
use App\Models\Product;
use App\Models\User;
use App\Notifications\PartSuggested;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/** New spare part step by step: section → the part → printers it fits → price (dealers only). An admin publishes it. */
class PartWizard extends Component
{
    use WithFileUploads;

    private const MAX_PENDING = 30;

    #[Locked]
    public int $step = 1;

    public string $categoryId = '';

    public string $name = '';

    public string $article = '';

    public string $note = '';

    public $photo = null;

    /** @var array<int, string|int> */
    public array $fits = [];

    public string $currency = 'uzs';

    public string $retail = '';

    public string $partner = '';

    public string $quantity = '';

    /** Route middleware guards only the first page load, so every update checks again. */
    public function boot(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->isProducer() || ($user->company?->isApproved() && $user->hasPermission('manage_prices'))), 403);
    }

    /** The price is asked only from a dealer whose free period has started: adding the first product needs the owner's consent. */
    #[Computed]
    public function hasPriceStep(): bool
    {
        return (bool) auth()->user()->company?->trial_started_at;
    }

    public function lastStep(): int
    {
        return $this->hasPriceStep ? 4 : 3;
    }

    #[Computed]
    public function sections()
    {
        return Category::whereIn('slug', Category::PART_ROOTS)->with(['translations', 'children.translations'])->orderBy('sort_order')->orderBy('id')->get();
    }

    /** What the catalog already has in this section, so nobody adds it twice. */
    #[Computed]
    public function existing()
    {
        return Product::published()->where('category_id', (int) $this->categoryId)->with('translations')->orderBy('model_number')->get();
    }

    #[Computed]
    public function printerGroups()
    {
        return Product::printerGroups();
    }

    public function choose(int $categoryId): void
    {
        $this->categoryId = (string) $categoryId;
        $this->next();
    }

    public function next(): void
    {
        $this->validateStep($this->step);
        if ($this->step < $this->lastStep()) {
            $this->step++;
        }
    }

    public function back(int $step): void
    {
        $this->step = max(1, min($step, $this->step));
        $this->resetErrorBag();
    }

    public function save(): void
    {
        for ($step = 1; $step <= $this->lastStep(); $step++) {
            $this->validateStep($step);
        }

        $user = auth()->user();
        $mine = PartRequest::where('status', 'pending')
            ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id), fn ($q) => $q->whereNull('company_id'));
        if ($mine->count() >= self::MAX_PENDING) {
            $this->addError('fits', __('part_flow.too_many'));

            return;
        }

        $part = PartRequest::create([
            'company_id' => $user->company_id,
            'user_id' => $user->id,
            'category_id' => (int) $this->categoryId,
            'name' => trim($this->name),
            'article' => trim($this->article) ?: null,
            'note' => trim($this->note) ?: null,
            'photo' => $this->photo->store('products', 'public'),
            'printer_ids' => Product::published()->printers()->whereIn('products.id', array_map('intval', $this->fits))->pluck('id')->all(),
        ] + ($this->hasPriceStep ? [
            'currency' => $this->currency,
            'price_retail' => (int) $this->retail,
            'price_wholesale' => (int) $this->partner,
            'quantity' => $this->quantity === '' ? null : (int) $this->quantity,
        ] : []));

        Notification::send(User::where('role', 'admin')->get(), new PartSuggested($part));
        session()->flash('success', __('part_flow.sent'));
        $this->redirect(route(($user->isProducer() ? 'producer' : 'marketplace').'.parts.index'));
    }

    private function validateStep(int $step): void
    {
        $this->validate(match ($step) {
            1 => ['categoryId' => ['required', Rule::in(Category::partIds())]],
            2 => [
                'name' => ['required', 'string', 'max:255'],
                'article' => ['nullable', 'string', 'max:100'],
                'note' => ['nullable', 'string', 'max:2000'],
                'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            3 => ['fits' => ['required', 'array', 'max:1000', function ($attribute, $value, $fail) {
                if (! Product::published()->printers()->whereIn('products.id', array_map('intval', $value))->exists()) {
                    $fail(__('part_flow.choose_printer'));
                }
            }]],
            4 => [
                'currency' => ['required', 'in:uzs,usd'],
                'retail' => ['required', 'integer', 'min:1', 'max:100000000000'],
                'partner' => ['required', 'integer', 'min:1', 'max:100000000000'],
                'quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            ],
        }, ['fits.required' => __('part_flow.choose_printer')], [
            'name' => __('part_flow.name'), 'article' => __('part_flow.article'), 'note' => __('part_flow.note'), 'photo' => __('part_flow.photo'),
            'retail' => __('cabinet.price_retail'), 'partner' => __('cabinet.price_partner'), 'quantity' => __('cabinet.quantity'),
        ]);
    }

    public function render()
    {
        return view('livewire.part-wizard');
    }
}
