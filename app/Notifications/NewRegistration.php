<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/** Someone signed up on the site as a dealer. Before the company application, so admins can call those who stop half-way. */
class NewRegistration extends BaseNotification
{
    public function __construct(public User $user) {}

    /** @return string[] */
    private function lines(): array
    {
        return [
            'Ism: '.trim("{$this->user->name} {$this->user->last_name}"),
            "Telefon: {$this->user->phone}",
            "Email: {$this->user->email}",
            'Til: '.strtoupper((string) $this->user->lang),
            "Keyingi qadam: Telegram botni ulash va kompaniya arizasini yuborish.",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject("Yangi ro'yxatdan o'tish: ".trim("{$this->user->name} {$this->user->last_name}"))
            ->lines($this->lines())->action('Foydalanuvchini ochish', route('admin.users.edit', $this->user));
    }

    public function toTelegram(object $notifiable): string
    {
        return "👤 Yangi ro'yxatdan o'tish\n\n".implode("\n", $this->lines())."\n\n".route('admin.users.edit', $this->user);
    }
}
