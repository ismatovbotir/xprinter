<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\NewLead;
use App\Notifications\PlatformLead;
use App\Notifications\RegionLeadAvailable;
use App\Notifications\UnclaimedLeads;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Buyer contacts. A dealer lead goes straight to that dealer. A region lead goes to
 * every approved dealer with an address in the region and a running subscription;
 * the first to accept owns it. With no such dealer the admins are told at once.
 * A platform lead (a model nobody sells) belongs to the admins.
 */
class Leads
{
    /** "+998 90 123-45-67", "901234567" → "+998901234567"; null if not an Uzbek number. */
    public static function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $phone);

        if (strlen($digits) === 9) {
            $digits = '998'.$digits;
        }

        return preg_match('/^998\d{9}$/', $digits) ? '+'.$digits : null;
    }

    public function create(array $data): Lead
    {
        // A dealer with one location: the request is that location's.
        if (($data['company_id'] ?? null) && ! ($data['address_id'] ?? null)) {
            $data['address_id'] = Company::find($data['company_id'])?->onlyLocationId();
        }
        $lead = Lead::create($data + ['status' => 'new']);

        if ($lead->isForPlatform()) {
            Notification::send(User::where('role', 'admin')->get(), new PlatformLead($lead));
        } elseif ($lead->type === 'region') {
            $dealers = $this->regionDealers($lead);

            if ($dealers->isEmpty()) {
                $lead->forceFill(['unclaimed_notified_at' => now()])->save();
                Notification::send(User::where('role', 'admin')->get(), new UnclaimedLeads(new EloquentCollection([$lead]), noDealers: true));
            } else {
                Notification::send($dealers, new RegionLeadAvailable($lead));
            }
        } else {
            Notification::send($this->recipients($lead->company, $lead), new NewLead($lead));
        }

        return $lead;
    }

    /**
     * Take an open region request. Atomic: of two dealers clicking at once, one wins.
     */
    public function accept(Lead $lead, User $user): bool
    {
        $taken = Lead::whereKey($lead->id)
            ->where('type', 'region')
            ->whereNull('company_id')
            ->update([
                'company_id' => $user->company_id,
                'assigned_user_id' => $user->id,
                'address_id' => $user->locationId() ?? $user->company->onlyLocationId($lead->region_id),
                'status' => 'in_progress',
                'accepted_at' => now(),
                'updated_at' => now(),
            ]);

        if ($taken === 1) {
            $lead->refresh()->tellBuyer('accepted', ['dealer' => $lead->company->displayName()], $lead->company->phone);
        }

        return $taken === 1;
    }

    /**
     * The buyer sends an unanswered or refused request to every dealer in a region. The first dealer keeps a closed
     * record; the buyer's link and Telegram chat move to the new request.
     */
    public function passOn(Lead $lead, int $regionId): bool
    {
        $data = DB::transaction(function () use ($lead, $regionId) {
            $old = Lead::lockForUpdate()->find($lead->id);
            if (! $old?->canPassOn()) {
                return null;
            }

            $data = ['type' => 'region', 'region_id' => $regionId]
                + $old->only('source', 'product_id', 'version', 'name', 'phone', 'message', 'token', 'lang', 'telegram_chat_id');
            $old->forceFill(['status' => 'lost', 'closed_at' => $old->closed_at ?? now(), 'passed_on_at' => now(), 'token' => null])->save();

            return $data;
        });

        return $data !== null && (bool) $this->create($data);
    }

    /**
     * Save the status and the answer, and tell the buyer what changed.
     *
     * @param  array{status: string, reply?: ?string}  $data  other keys are saved as they are
     */
    public function answer(Lead $lead, array $data, ?string $phone): void
    {
        $reply = trim((string) ($data['reply'] ?? '')) ?: null;
        $answered = $reply !== null && $reply !== $lead->reply;
        if ($answered && $data['status'] === 'new') {
            $data['status'] = 'in_progress';   // an answer is a reaction
        }

        $closing = in_array($data['status'], ['won', 'lost', 'spam'], true);
        $lead->update([
            // First move out of "new" = the first reaction (response time in the statistics).
            'accepted_at' => $lead->accepted_at ?? ($data['status'] !== 'new' ? now() : null),
            'closed_at' => $closing ? ($lead->closed_at ?? now()) : null,
            'reply' => $reply,
            'replied_at' => $answered ? now() : ($reply ? $lead->replied_at : null),
        ] + $data);

        if ($data['status'] !== 'spam') {
            $dealer = ['dealer' => $lead->answerer()];
            if ($lead->wasChanged('status') && $data['status'] === 'lost') {
                $lead->tellBuyer($lead->canPassOn() ? 'refused' : 'closed', $dealer, $answered ? $reply : null);
            } elseif ($answered) {
                $lead->tellBuyer('answered', $dealer, $reply, $phone);
            }
        }
    }

    /** Owners, plus team members allowed to see leads; for a request, only those whose location it is. */
    public function recipients(?Company $company, ?Lead $lead = null): Collection
    {
        if (! $company) {
            return collect();
        }

        return $company->users()->whereIn('role', ['owner', 'user'])->with('address.city')->get()
            ->filter(fn (User $u) => $u->hasPermission('view_leads') && (! $lead || $lead->reaches($u)))
            ->values();
    }

    /** People at every approved dealer with an address in the lead's region. */
    public function regionDealers(Lead $lead): Collection
    {
        if (! $lead->region_id) {
            return collect();
        }

        return self::inRegion($lead->region_id)->get()
            ->flatMap(fn (Company $c) => $this->recipients($c, $lead));
    }

    /** Companies a buyer in this region would be sent to (for the confirmation text). */
    public static function dealersInRegion(int $regionId): int
    {
        return self::inRegion($regionId)->count();
    }

    private static function inRegion(int $regionId): Builder
    {
        return Company::listed()->whereHas('addresses.city', fn ($q) => $q->where('region_id', $regionId));
    }
}
