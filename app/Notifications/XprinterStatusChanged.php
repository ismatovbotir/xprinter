<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\CompanyCertificate;
use Illuminate\Notifications\Messages\MailMessage;

/** To the owner: the super admin changed the Xprinter status or attached a certificate. */
class XprinterStatusChanged extends BaseNotification
{
    public function __construct(public Company $company, public ?CompanyCertificate $certificate = null) {}

    private function text(): string
    {
        return $this->certificate
            ? __('certificates.note_new', ['title' => $this->certificate->title])
            : __('certificates.note_status', ['status' => __('certificates.status_'.$this->company->manufacturer_status)]);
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
