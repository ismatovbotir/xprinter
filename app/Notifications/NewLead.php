<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Notifications\Messages\MailMessage;

/** A buyer contacted this dealer, or a region request was assigned to them. */
class NewLead extends BaseNotification
{
    public function __construct(public Lead $lead) {}

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->lead->loadMissing('product', 'address.city.translations');

        return (new MailMessage)
            ->subject(__('notify.lead_title').": {$l->name}".($l->product ? " — {$l->model()}" : ''))
            ->greeting(__('notify.lead_title'))
            ->line(__('notify.name', ['v' => $l->name]))
            ->line(__('notify.phone', ['v' => $l->phone]))
            ->when($l->product, fn ($m) => $m->line(__('notify.model', ['v' => $l->model()])))
            ->when($l->address, fn ($m) => $m->line(__('notify.location', ['v' => $l->address->label()])))
            ->when($l->message, fn ($m) => $m->line(__('notify.message', ['v' => $l->message])))
            ->action(__('notify.lead_open'), route('marketplace.leads.show', $l))
            ->line(__('notify.lead_fast'));
    }

    public function toTelegram(object $notifiable): string
    {
        $l = $this->lead->loadMissing('product', 'address.city.translations');

        return '🔔 '.__('notify.lead_title')."\n\n{$l->name}\n{$l->phone}"
            .($l->product ? "\n".__('notify.model', ['v' => $l->model()]) : '')
            .($l->address ? "\n".__('notify.location', ['v' => $l->address->label()]) : '')
            .($l->message ? "\n\n".mb_substr($l->message, 0, 500) : '')
            ."\n\n".route('marketplace.leads.show', $l);
    }
}
