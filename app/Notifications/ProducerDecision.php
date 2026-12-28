<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\CompanyCertificate;
use Illuminate\Notifications\Messages\MailMessage;

/** To the owner: the manufacturer's representative changed the status or attached a certificate. */
class ProducerDecision extends BaseNotification
{
    public function __construct(public Company $company, public ?CompanyCertificate $certificate = null) {}

    private function text(): string
    {
        return $this->certificate
            ? __('certificates.note_new', ['title' => $this->certificate->title])
            : __('certificates.note_status', ['status' => __('producer.badge_'.$this->company->manufacturer_status)]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->text())->line($this->company->displayName())
            ->action(__('notify.open_cabinet'), route('marketplace.company.show'));
    }

    public function toTelegram(object $notifiable): string
    {
        return "{$this->text()}\n{$this->company->displayName()}\n\n".route('marketplace.company.show');
    }
}
