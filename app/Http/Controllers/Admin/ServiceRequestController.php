<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** All repair requests; unclaimed ones (often regions without a service center) need the admin. */
class ServiceRequestController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter');

        $items = ServiceRequest::with(['company:id,name,brand', 'product:id,model_number', 'region.translations'])
            ->when($filter === 'unclaimed', fn ($q) => $q->whereNull('company_id'))
            ->when(array_key_exists($filter, ServiceRequest::STATUSES), fn ($q) => $q->where('status', $filter))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $stats = [
            'total' => ServiceRequest::count(),
            'week' => ServiceRequest::where('created_at', '>=', now()->subDays(7))->count(),
            'unclaimed' => ServiceRequest::whereNull('company_id')->count(),
            'serials' => ServiceRequest::whereNotNull('serial')->count(),
            'known' => ServiceRequest::where('serial_known', true)->count(),
        ];

        return view('admin.service.index', compact('items', 'stats', 'filter'));
    }

    public function receipt(ServiceRequest $service): StreamedResponse
    {
        abort_unless($service->receipt_path, 404);

        return Storage::disk('local')->response($service->receipt_path);
    }
}
