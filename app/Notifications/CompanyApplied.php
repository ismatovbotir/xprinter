<?php

namespace App\Notifications;

use App\Models\Company;
use App\Models\User;
use App\Services\TelegramCompanyApproval;
use Illuminate\Notifications\Messages\MailMessage;

/** A dealer finished onboarding: admins see what was sent and the register's answer, and approve in Telegram or in the panel. */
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
        $reg = $c->registry_data ?? [];
        $address = $c->addresses()->oldest('id')->first();

        return array_filter([
            "Rasmiy nomi: {$c->name}",
            ($reg['name'] ?? $c->name) !== $c->name ? "Reyestrdagi nomi: {$reg['name']}" : null,
            $c->brand ? "Brend: {$c->brand}" : null,
            "INN: {$c->inn}",
            ($reg['director'] ?? null) ? "Rahbar: {$reg['director']}" : null,
            $address?->description ? "Manzil: {$address->description}" : null,
            ($reg['region'] ?? null) ? "Hudud (reyestr): {$reg['region']}" : null,
            $address?->location ? "Koordinata: {$address->location}" : null,
            match (true) {
                $c->vat_status === 'payer' => "QQS: to'lovchi (reyestr)",
                $c->vat_claimed === 'payer' => "QQS (diler aytgani): to'lovchi",
                default => null,
            },
            'Egasi: '.trim("{$this->owner->name} {$this->owner->last_name}"),
            'Telefon: '.($this->owner->phone ?: $c->phone),
            $reg ? null : "⚠️ Reyestrdan ma'lumot olinmadi",
            ($reg['active'] ?? null) === false ? '⚠️ Reyestrda kompaniya faol emas' : null,
        ]);
    }

    /** Only "approve": a rejection needs a reason and is written in the panel. */
    public function telegramExtra(): array
    {
        return ['reply_markup' => json_encode(['inline_keyboard' => [
            [['text' => '✅ Tasdiqlash', 'callback_data' => TelegramCompanyApproval::callbackData($this->company)]],
        ]])];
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
