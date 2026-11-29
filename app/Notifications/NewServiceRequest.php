<?php

namespace App\Notifications;

use App\Models\ServiceRequest;
use Illuminate\Notifications\Messages\MailMessage;

/** A buyer in this service center's region needs repair; first to accept takes it. */
class NewServiceRequest extends BaseNotification
{
    public function __construct(public ServiceRequest $request) {}

    private function summary(): string
    {
        $r = $this->request->loadMissing('product', 'region.translations');

        return $r->modelLabel().' · '.($r->region?->translations->firstWhere('lang', 'uz')?->name ?? '');
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Servis so'rovi {$this->request->code}: {$this->summary()}")
            ->greeting("Viloyatingizda ta'mir so'rovi")
            ->line($this->summary())
            ->line('Muammo: '.mb_substr($this->request->problem, 0, 500))
            ->action('Qabul qilish', route('marketplace.service.show', $this->request))
            ->line('Birinchi qabul qilgan servis markazi mijoz kontaktini oladi.');
    }

    public function toTelegram(object $notifiable): string
    {
        return "🛠 Ta'mir so'rovi {$this->request->code}\n{$this->summary()}\n\n"
            .mb_substr($this->request->problem, 0, 400)
            ."\n\nBirinchi qabul qilgan oladi: ".route('marketplace.service.show', $this->request);
    }
}
