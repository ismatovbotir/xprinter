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
        $names = $r->region?->translations;

        return __("services.kinds.{$r->kind}").' · '.$r->modelLabel().' · '.(($names?->firstWhere('lang', app()->getLocale()) ?? $names?->firstWhere('lang', 'uz'))?->name ?? '');
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = __('notify.service_title', ['code' => $this->request->code]);

        return (new MailMessage)
            ->subject("{$title}: {$this->summary()}")
            ->greeting($title)
            ->line($this->summary())
            ->line(__('notify.service_problem', ['v' => mb_substr($this->request->problem, 0, 500)]))
            ->action(__('notify.accept'), route('marketplace.service.show', $this->request))
            ->line(__('notify.service_first'));
    }

    public function toTelegram(object $notifiable): string
    {
        return '🛠 '.__('notify.service_title', ['code' => $this->request->code])."\n{$this->summary()}\n\n"
            .mb_substr($this->request->problem, 0, 400)
            ."\n\n".__('notify.service_first')."\n".route('marketplace.service.show', $this->request);
    }
}
