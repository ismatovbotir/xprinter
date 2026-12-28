<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Notifications\Messages\MailMessage;

/** A buyer chose this dealer and nobody has reacted for hours: one reminder per request. */
class LeadWaiting extends BaseNotification
{
    public function __construct(public Lead $lead) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('track.waiting_title', ['name' => $this->lead->name]))
            ->line(__('track.waiting_body', ['hours' => Lead::PASS_ON_HOURS]))
            ->line(__('notify.phone', ['v' => $this->lead->phone]))
            ->action(__('notify.lead_open'), route('marketplace.leads.show', $this->lead));
    }

    public function toTelegram(object $notifiable): string
    {
        return '⏰ '.__('track.waiting_title', ['name' => $this->lead->name])."\n{$this->lead->phone}\n\n"
            .__('track.waiting_body', ['hours' => Lead::PASS_ON_HOURS])."\n\n".route('marketplace.leads.show', $this->lead);
    }
}
