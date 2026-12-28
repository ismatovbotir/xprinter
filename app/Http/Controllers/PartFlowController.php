<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\PartRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Spare parts and accessories in the dealer's cabinet and the producer's panel: the catalog list and own suggestions. */
class PartFlowController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->user($request);

        return view('parts.index', [
            'panel' => $user->isProducer() ? 'producer' : 'marketplace',
            'parts' => Product::published()->whereIn('category_id', Category::partIds())->with(['translations', 'category.translations', 'fits'])->orderBy('model_number')->get(),
            'listed' => $user->company?->companyProducts()->pluck('product_id')->flip() ?? collect(),
            'requests' => PartRequest::with('category.translations')
                ->when($user->company_id, fn ($q) => $q->where('company_id', $user->company_id), fn ($q) => $q->whereNull('company_id'))
                ->latest('id')->limit(50)->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('parts.create', ['panel' => $this->user($request)->isProducer() ? 'producer' : 'marketplace']);
    }

    private function user(Request $request): User
    {
        abort_unless($request->user()->isProducer() || $request->user()->hasPermission('manage_prices'), 403);

        return $request->user();
    }
}
