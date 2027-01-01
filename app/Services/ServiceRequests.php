<?php

namespace App\Services;

use App\Models\Company;
use App\Models\ProductSerial;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\NewServiceRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Service requests (repair, setup, maintenance). Sent to every approved service center with an
 * address in the buyer's region; the first to accept takes it. With no center
 * in the region the platform admin is alerted in Telegram instead.
 */
class ServiceRequests
{
    public function __construct(private TelegramBotService $telegram) {}

    public function create(array $data): ServiceRequest
    {
        $serial = ServiceRequest::normalizeSerial($data['serial'] ?? null);

        $request = ServiceRequest::create([
            ...$data,
            'serial' => $serial,
            'serial_known' => $serial !== null && ProductSerial::where('serial_number', $serial)->exists(),
            'status' => 'new',
        ]);

        $centers = $this->centersInRegion($request->region_id);

        if ($centers->isEmpty()) {
            $this->alertAdmin($request);
        } else {
            Notification::send($centers->flatMap(fn (Company $c) => $this->recipients($c, $request)), new NewServiceRequest($request));
        }

        return $request;
    }

    /** Atomic: of two centers clicking at once, one wins. */
    public function accept(ServiceRequest $request, User $user): bool
    {
        $taken = ServiceRequest::whereKey($request->id)
            ->whereNull('company_id')
            ->update([
                'company_id' => $user->company_id,
                'assigned_user_id' => $user->id,
                'address_id' => $user->locationId() ?? $user->company->onlyLocationId($request->region_id),
                'status' => 'received',
                'accepted_at' => now(),
                'updated_at' => now(),
            ]) === 1;

        if ($taken) {
            $request->refresh()->tellBuyer('service_accepted', ['center' => $request->company->displayName()], $request->company->phone);
        }

        return $taken;
    }

    /** @return Collection<int, Company> */
    public function centersInRegion(?int $regionId): Collection
    {
        if (! $regionId) {
            return collect();
        }

        return Company::where('status', 'approved')
            ->whereJsonContains('types', 'service')
            ->whereHas('addresses.city', fn ($q) => $q->where('region_id', $regionId))
            ->get();
    }

    /** For a request, only the people whose location it is. */
    public function recipients(Company $company, ?ServiceRequest $request = null): Collection
    {
        return $company->users()->whereIn('role', ['owner', 'user'])->with('address.city')->get()
            ->filter(fn (User $u) => $u->hasPermission('manage_service') && (! $request || $request->reaches($u)))
            ->values();
    }

    private function alertAdmin(ServiceRequest $request): void
    {
        $chat = config('services.telegram.chat_id');
        if (! $chat || ! $this->telegram->isConfigured()) {
            return;
        }

        $request->loadMissing('region.translations');
        \App\Jobs\SendTelegramMessage::dispatch((string) $chat,
            "🛠 Servis so'rovi {$request->code}: viloyatda servis markazi yo'q\n\n"
            ."{$request->name}, {$request->phone}\n"
            .'Xizmat: '.ServiceRequest::KINDS[$request->kind]."\n"
            .'Model: '.$request->modelLabel().($request->serial ? " · S/N {$request->serial}" : '')."\n"
            .'Viloyat: '.($request->region?->translations->firstWhere('lang', 'uz')?->name ?? '—')."\n\n"
            .mb_substr($request->problem, 0, 500)."\n\n"
            .route('admin.service.index'));
    }
}
