<?php

namespace App\Notifications;

use App\Models\PartnerTerm;
use Illuminate\Notifications\Messages\MailMessage;

/** A new terms version is live: the owner must accept it on next visit to the cabinet. */
class PartnerTermsPublished extends BaseNotification
{
    public function __construct(public PartnerTerm $term) {}

    private function body(): string
    {
        return "Platformada hamkorlik shartlarining yangi versiyasi (v{$this->term->version}) e'lon qilindi."
            .($this->term->changes ? " O'zgarishlar: {$this->term->changes}" : '')
            .' Kabinetdan foydalanishni davom ettirish uchun yangi shartlarni o\'qib, qabul qiling.';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Hamkorlik shartlari yangilandi (v{$this->term->version})")
            ->line($this->body())
            ->action("Shartlarni o'qish", route('marketplace.terms.show'));
    }

    public function toTelegram(object $notifiable): string
    {
        return "Hamkorlik shartlari yangilandi (v{$this->term->version})\n\n{$this->body()}\n\n".route('marketplace.terms.show');
    }
}
