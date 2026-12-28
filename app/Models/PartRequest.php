<?php

namespace App\Models;

use App\Notifications\PartReviewed;
use App\Services\Pricing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @property int[] $printer_ids
 * @property string $status pending / approved / rejected
 */
class PartRequest extends Model
{
    use Concerns\HiddenInEmulation;

    protected $fillable = ['company_id', 'user_id', 'category_id', 'name', 'article', 'note', 'photo', 'printer_ids',
        'currency', 'price_retail', 'price_wholesale', 'quantity', 'status', 'reason', 'product_id'];

    protected $casts = ['printer_ids' => 'array', 'price_retail' => 'integer', 'price_wholesale' => 'integer', 'quantity' => 'integer'];

    protected $attributes = ['status' => 'pending'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function printers(): Collection
    {
        return Product::printers()->whereIn('products.id', $this->printer_ids ?? [])->orderBy('model_number')->get();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** The admin has saved the product made from this request: list it for the dealer and tell the author. */
    public function approve(Product $product): void
    {
        $listed = DB::transaction(function () use ($product) {
            $request = self::lockForUpdate()->findOrFail($this->id);
            if (! $request->isPending()) {
                return null;
            }
            $request->update(['status' => 'approved', 'product_id' => $product->id]);

            return $request->addToAssortment($product);
        });

        if ($listed !== null) {
            $this->refresh()->user?->notify(new PartReviewed($this, $listed));
        }
    }

    public function reject(string $reason): void
    {
        if (self::whereKey($this->id)->where('status', 'pending')->update(['status' => 'rejected', 'reason' => $reason])) {
            $this->refresh()->user?->notify(new PartReviewed($this));
        }
    }

    /** Only with a price the rules allow; otherwise the dealer adds the part in the usual way. */
    private function addToAssortment(Product $product): bool
    {
        $company = $this->company;
        $needsChoice = $product->category->parameters()->wherePivot('is_variant', true)->get()->contains(fn ($p) => ! $p->is_tag);

        if (! $company || ! $this->price_retail || ! $company->trial_started_at || ! $company->isApproved() || $needsChoice
            || $company->companyProducts()->where('product_id', $product->id)->exists()
            || Pricing::violatesFloor($product, $this->price_retail, $this->currency, $company->vat_status, $company->rate)) {
            return false;
        }

        $item = $company->companyProducts()->create(['product_id' => $product->id, 'is_available' => true, 'quantity' => $this->quantity]);
        foreach (['retail' => $this->price_retail, 'wholesale' => $this->price_wholesale] as $type => $value) {
            Price::create(['company_product_id' => $item->id, 'type' => $type, 'value' => $value, 'currency' => $this->currency]);
        }

        return true;
    }
}
