<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;

/** Region requests that no dealer took: to admins, so the buyer isn't left without an answer. */
class UnclaimedLeads extends BaseNotification
{
    /** @param Collection<int, Lead> $leads */
    public function __construct(public Collection $leads, public bool $noDealers = false) {}

    private function subject(): string
    {
        return $this->noDealers
            ? "Bu viloyatda diler yo'q: yangi xaridor so'rovi"
            : "24 soatdan beri qabul qilinmagan so'rovlar: {$this->leads->count()}";
    }

    /** @return string[] */
    private function lines(): array
    {
        $this->leads->loadMissing('product', 'region.translations');

        return $this->leads->take(10)->map(fn (Lead $l) => "#{$l->id} · ".implode(' · ', array_filter([
            $l->region?->translations->firstWhere('lang', 'uz')?->name,
            $l->product?->model_number,
            $l->name,
            $l->phone,
        ])))->all();
    }

    private function url(): string
    {
        return route('admin.leads.index', ['filter' => 'unclaimed']);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject())->lines($this->lines())->action("So'rovlarni ochish", $this->url());
    }

    public function toTelegram(object $notifiable): string
    {
        return "⏳ {$this->subject()}\n\n".implode("\n", $this->lines())."\n\n".$this->url();
    }
}
