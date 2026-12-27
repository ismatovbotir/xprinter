<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Messages\MailMessage;

/** Dealer says the company is a VAT payer: only an admin can confirm it. */
class VatCheckRequested extends BaseNotification
{
    public function __construct(public Company $company) {}

    private function subject(): string
    {
        return "«{$this->company->displayName()}» QQS holatini tekshirishni so'radi";
    }

    private function url(): string
    {
        return route('admin.companies.show', $this->company);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject())
            ->line("INN: {$this->company->inn}. Tasdiqlansa, kompaniya narxlari saytda QQS bilan ko'rsatiladi.")
            ->action('Kompaniyani ochish', $this->url());
    }

    public function toTelegram(object $notifiable): string
    {
        return $this->subject()."\nINN: {$this->company->inn}\n\n".$this->url();
    }
}
