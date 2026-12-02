<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Messages\MailMessage;

/** Admin approved or rejected the company, or changed its VAT status. */
class CompanyStatusChanged extends BaseNotification
{
    /** @param 'approved'|'rejected'|'vat'|'service_approved'|'service_rejected' $event */
    public function __construct(public Company $company, public string $event) {}

    private function text(): array
    {
        $name = $this->company->displayName();

        return match ($this->event) {
            'approved' => ["«{$name}» tasdiqlandi",
                "Kompaniyangiz platformada tasdiqlandi. Endi assortiment va narxlarni qo'shing: xaridorlar sizni katalogda ko'radi."],
            'rejected' => ["«{$name}» rad etildi",
                'Kompaniya arizasi rad etildi.'.($this->company->admin_note ? " Sabab: {$this->company->admin_note}" : '')
                ." Ma'lumotlarni to'g'rilab, qayta yuborishingiz mumkin."],
            'service_approved' => ["«{$name}» servis markazi sifatida tasdiqlandi",
                "Endi hududingizdagi ta'mirlash va kafolat so'rovlari sizga keladi."],
            'service_rejected' => ["«{$name}»: servis markazi so'rovi rad etildi",
                "Savollar bo'lsa, administrator bilan bog'laning."],
            default => ["«{$name}»: QQS holati o'zgardi",
                'Yangi QQS holati: '.($this->company->vat_status === 'payer' ? "QQS to'lovchi — saytda narxlaringiz QQS bilan ko'rsatiladi." : "QQS to'lamaydi — narxlar QQSsiz ko'rsatiladi.")],
        };
    }

    private function url(): string
    {
        return $this->event === 'rejected' ? route('marketplace.pending') : route('marketplace.dashboard');
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$subject, $body] = $this->text();

        return (new MailMessage)->subject($subject)->line($body)->action('Kabinetni ochish', $this->url());
    }

    public function toTelegram(object $notifiable): string
    {
        [$subject, $body] = $this->text();

        return "{$subject}\n\n{$body}\n\n{$this->url()}";
    }
}
