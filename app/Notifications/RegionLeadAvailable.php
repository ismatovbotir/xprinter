<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Notifications\Messages\MailMessage;

/** A buyer asked for any dealer in this region; the first dealer to accept gets the contact. */
class RegionLeadAvailable extends BaseNotification
{
    public function __construct(public Lead $lead) {}

    private function summary(): string
    {
        $l = $this->lead->loadMissing('product', 'region.translations');
        $names = $l->region?->translations;
        $region = ($names?->firstWhere('lang', app()->getLocale()) ?? $names?->firstWhere('lang', 'uz'))?->name ?? '';

        return trim(($l->product ? "{$l->product->model_number} · " : '').$region, ' ·');
    }

    public function toMail(object $notifiable): MailMessage
    {
        // The buyer's phone is shown only after accepting, so one dealer gets it.
        return (new MailMessage)
            ->subject(__('notify.region_title').": {$this->summary()}")
            ->greeting(__('notify.region_title'))
            ->line($this->summary())
            ->when($this->lead->message, fn ($m) => $m->line(__('notify.message', ['v' => $this->lead->message])))
            ->action(__('notify.accept'), route('marketplace.leads.show', $this->lead))
            ->line(__('notify.region_first'));
    }

    public function toTelegram(object $notifiable): string
    {
        return '📍 '.__('notify.region_title')."\n{$this->summary()}"
            .($this->lead->message ? "\n\n".mb_substr($this->lead->message, 0, 400) : '')
            ."\n\n".__('notify.region_first')."\n".route('marketplace.leads.show', $this->lead);
    }
}
