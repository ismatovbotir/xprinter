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
        $region = $l->region?->translations->firstWhere('lang', 'uz')?->name ?? '';

        return trim(($l->product ? "{$l->product->model_number} · " : '').$region, ' ·');
    }

    public function toMail(object $notifiable): MailMessage
    {
        // The buyer's phone is shown only after accepting, so one dealer gets it.
        return (new MailMessage)
            ->subject("Viloyatingizda yangi xaridor: {$this->summary()}")
            ->greeting('Viloyatingizdagi xaridor diler qidiryapti')
            ->line($this->summary())
            ->when($this->lead->message, fn ($m) => $m->line("Xabar: {$this->lead->message}"))
            ->action('Qabul qilish', route('marketplace.leads.show', $this->lead))
            ->line('Birinchi qabul qilgan diler mijoz kontaktini oladi.');
    }

    public function toTelegram(object $notifiable): string
    {
        return "📍 Viloyatingizda xaridor diler qidiryapti\n{$this->summary()}"
            .($this->lead->message ? "\n\n".mb_substr($this->lead->message, 0, 400) : '')
            ."\n\nBirinchi qabul qilgan oladi: ".route('marketplace.leads.show', $this->lead);
    }
}
