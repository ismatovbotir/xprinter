<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Messages\MailMessage;

/** Dealer asked to be listed as a service center — goes to admins for review. */
class ServiceCenterRequested extends BaseNotification
{
    public function __construct(public Company $company) {}

    private function subject(): string
    {
        return "«{$this->company->displayName()}» servis markazi bo'lishni so'radi";
    }

    private function url(): string
    {
        return route('admin.companies.show', $this->company);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject())
            ->line("Kompaniya ta'mirlash va kafolat so'rovlarini qabul qilish uchun servis markazi turini so'radi. Tekshirib, tasdiqlang yoki rad eting.")
            ->action("Kompaniyani ochish", $this->url());
    }

    public function toTelegram(object $notifiable): string
    {
        return $this->subject()."\n\n".$this->url();
    }
}
