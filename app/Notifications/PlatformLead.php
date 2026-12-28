<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Notifications\Messages\MailMessage;

/** A buyer asked about a model that no dealer sells: to the admins, who answer it in the panel. */
class PlatformLead extends BaseNotification
{
    public function __construct(public Lead $lead) {}

    private function title(): string
    {
        return "Sotuvchisi yo'q model bo'yicha so'rov: ".$this->lead->subject();
    }

    /** @return string[] */
    private function lines(): array
    {
        $l = $this->lead->loadMissing('product', 'region.translations');

        return array_values(array_filter([
            $l->name, $l->phone, $l->region?->translations->firstWhere('lang', 'uz')?->name, $l->message ? mb_substr($l->message, 0, 500) : null,
        ]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title())->lines($this->lines())
            ->action("So'rovni ochish", route('admin.leads.show', $this->lead));
    }

    public function toTelegram(object $notifiable): string
    {
        return "🔔 {$this->title()}\n\n".implode("\n", $this->lines())."\n\n".route('admin.leads.show', $this->lead);
    }
}
