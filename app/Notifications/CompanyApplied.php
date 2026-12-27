<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/** A dealer finished onboarding: admins check the INN, confirm VAT and approve or reject. */
class CompanyApplied extends BaseNotification
{
    public function __construct(public Company $company, public User $owner, public bool $again = false) {}

    private function subject(): string
    {
        return ($this->again ? 'Qayta yuborilgan' : 'Yangi')." kompaniya arizasi: «{$this->company->displayName()}»";
    }

    /** @return string[] */
    private function lines(): array
    {
        $c = $this->company;

        return array_filter([
            "Rasmiy nomi: {$c->name}",
            "INN: {$c->inn}",
            'Egasi: '.trim("{$this->owner->name} {$this->owner->last_name}"),
            'Telefon: '.($this->owner->phone ?: $c->phone),
            $c->vat_claimed ? 'QQS (diler aytgani): '.($c->vat_claimed === 'payer' ? "to'lovchi" : "to'lovchi emas") : null,
            ($c->registry_data['active'] ?? null) === false ? '⚠️ Reyestrda kompaniya faol emas' : null,
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject($this->subject());
        foreach ($this->lines() as $line) {
            $mail->line($line);
        }

        return $mail->action("Ko'rib chiqish", route('admin.companies.show', $this->company));
    }

    public function toTelegram(object $notifiable): string
    {
        return "🏢 {$this->subject()}\n\n".implode("\n", $this->lines())."\n\n".route('admin.companies.show', $this->company);
    }
}
