<?php

namespace App\Http\Controllers\Producer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\ServiceRequest;
use App\Services\SerialImport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SerialController extends Controller
{
    public function index(Request $request)
    {
        $query = ProductSerial::with('product.translation')
            ->latest()->orderByDesc('id');

        if ($search = ServiceRequest::normalizeSerial($request->string('q')->toString())) {
            $query->where('serial_number', 'like', '%'.addcslashes($search, '%_\\').'%');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        $serials  = $query->paginate(50)->withQueryString();
        $products = Product::printers()->with('translation')->orderBy('model_number')->get();

        return view('producer.serials.index', compact('serials', 'products'));
    }

    public function import()
    {
        $products = Product::printers()->with('translation')->orderBy('model_number')->get();
        return view('producer.serials.import', compact('products'));
    }

    public function store(Request $request, SerialImport $import)
    {
        $data = $request->validate([
            'product_id' => ['required', Rule::in(Product::printers()->pluck('id'))],
            'csv'        => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [], ['product_id' => __('producer.model'), 'csv' => __('producer.file')]);

        $result = $import->run(Product::findOrFail($data['product_id']), $request->file('csv')->get());

        $notes = array_values(array_filter([
            $result['other'] ? __('producer.import_other', ['list' => $this->sample($result['other'])]) : null,
            $result['invalid'] ? __('producer.import_invalid', ['list' => $this->sample($result['invalid'])]) : null,
        ]));

        if (! $result['created'] && ! $result['skipped'] && ! $result['other']) {
            return back()->withErrors(['csv' => [__('producer.import_empty'), ...$notes]])->withInput();
        }

        return redirect()->route('producer.serials.index', ['product_id' => $data['product_id']])
            ->with('success', __('producer.import_done', ['created' => $result['created'], 'skipped' => $result['skipped']]))
            ->with('error', $notes ? implode(' ', $notes) : null);
    }

    /** The first ten numbers, then "and N more". */
    private function sample(array $serials): string
    {
        $more = count($serials) - 10;

        return implode(', ', array_slice($serials, 0, 10)).($more > 0 ? ' '.__('producer.and_more', ['count' => $more]) : '');
    }
}
