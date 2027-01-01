<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\ServiceRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Repair requests for service centers (companies with business type "service"). */
class ServiceController extends Controller
{
    private function company()
    {
        $user = auth()->user();
        abort_unless($user->company?->isServiceCenter() && $user->hasPermission('manage_service'), 403);

        return $user->company;
    }

    /** Ours, or still open in one of our regions. */
    private function visible(ServiceRequest $request): bool
    {
        $this->company();

        return $this->mine($request)
            || ($request->isOpen() && ServiceRequest::openFor(auth()->user())->whereKey($request->id)->exists());
    }

    /** The company's request, and for an employee of a location: that location's or given to them. */
    private function mine(ServiceRequest $request): bool
    {
        return ServiceRequest::visibleTo(auth()->user())->whereKey($request->id)->exists();
    }

    public function index(Request $request): View
    {
        $company = $this->company();
        $status = array_key_exists($request->query('status'), ServiceRequest::STATUSES) ? $request->query('status') : null;

        $items = ServiceRequest::visibleTo($request->user())
            ->with(['product', 'assignedUser', 'address.city.translations'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when(! $status && ! $request->boolean('all'), fn ($q) => $q->whereNotIn('status', ServiceRequest::CLOSED))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $open = ServiceRequest::openFor($request->user())->with(['product', 'region.translations'])->latest()->limit(20)->get();
        $counts = ServiceRequest::visibleTo($request->user())
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('marketplace.service.index', compact('items', 'open', 'counts', 'status'));
    }

    public function show(ServiceRequest $service): View
    {
        abort_unless($this->visible($service), 404);

        $service->load(['product.category', 'region.translations', 'assignedUser', 'boughtFrom', 'address.city.translations']);
        $isOpen = $service->isOpen();
        $team = $this->team($service);

        return view('marketplace.service.show', ['item' => $service, 'isOpen' => $isOpen, 'team' => $team]);
    }

    public function accept(ServiceRequest $service, ServiceRequests $requests): RedirectResponse
    {
        $company = $this->company();

        if (! ServiceRequest::openFor(auth()->user())->whereKey($service->id)->exists() || ! $requests->accept($service, auth()->user())) {
            return redirect()->route('marketplace.service.index')
                ->with('error', __('cabinet.service_taken'));
        }

        return redirect()->route('marketplace.service.show', $service)
            ->with('success', __('cabinet.service_yours'));
    }

    public function update(Request $request, ServiceRequest $service): RedirectResponse
    {
        $company = $this->company();
        abort_unless($this->mine($service), 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ServiceRequest::STATUSES))],
            'warranty' => ['required', Rule::in(array_keys(ServiceRequest::WARRANTY))],
            'assigned_user_id' => ['nullable', Rule::in($this->team($service)->pluck('id')->push($service->assigned_user_id)->filter()->all())],
            'center_note' => ['nullable', 'string', 'max:2000'],
            'reply' => ['nullable', 'string', 'max:1000'],
        ], [], ['reply' => __('track.reply')]);

        $data['reply'] = trim((string) ($data['reply'] ?? '')) ?: null;
        $answered = $data['reply'] !== null && $data['reply'] !== $service->reply;
        $data['replied_at'] = $answered ? now() : ($data['reply'] ? $service->replied_at : null);

        // Given to an employee of a location, a request without one becomes that location's.
        $data['address_id'] = $service->address_id ?? User::find($data['assigned_user_id'] ?? null)?->locationId();

        $closing = in_array($data['status'], ServiceRequest::CLOSED, true);
        $service->update($data + ['closed_at' => $closing ? ($service->closed_at ?? now()) : null]);

        if ($answered || $service->wasChanged('status')) {
            $service->tellBuyer('service_status', ['status' => $service->buyerStatus($service->lang)], $answered ? $data['reply'] : null);
        }

        return redirect()->route('marketplace.service.show', $service)->with('success', __('cabinet.saved'));
    }

    /** Owner and employees who may work on this request. */
    private function team(ServiceRequest $request): \Illuminate\Support\Collection
    {
        return $this->company()->users()->whereIn('role', ['owner', 'user'])->with('address.city')->get()
            ->filter(fn (User $u) => $u->hasPermission('manage_service') && (! $request->address_id || $u->coversLocation($request->address_id)))->values();
    }

    /** The receipt is personal data: private disk, only for the center that took the request. */
    public function receipt(ServiceRequest $service): StreamedResponse
    {
        abort_unless($this->company() && $this->mine($service) && $service->receipt_path, 404);

        return Storage::disk('local')->response($service->receipt_path);
    }
}
