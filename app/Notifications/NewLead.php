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
        $l = $this->lead->loadMissing('product');

        return (new MailMessage)
            ->subject("Yangi so'rov: {$l->name}".($l->product ? " — {$l->product->model_number}" : ''))
            ->greeting("Yangi mijoz so'rovi")
            ->line("Ism: {$l->name}")
            ->line("Telefon: {$l->phone}")
            ->when($l->product, fn ($m) => $m->line("Model: {$l->product->model_number}"))
            ->when($l->message, fn ($m) => $m->line("Xabar: {$l->message}"))
            ->action("So'rovni ochish", route('marketplace.leads.show', $l))
            ->line('Tez javob bergan diler mijozni yutadi.');
    }

    public function toTelegram(object $notifiable): string
    {
        $l = $this->lead->loadMissing('product');

        return "🔔 Yangi so'rov\n\n{$l->name}\n{$l->phone}"
            .($l->product ? "\nModel: {$l->product->model_number}" : '')
            .($l->message ? "\n\n".mb_substr($l->message, 0, 500) : '')
            ."\n\n".route('marketplace.leads.show', $l);
    }
}
