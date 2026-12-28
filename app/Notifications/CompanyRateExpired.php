<?php

namespace App\Notifications;

use App\Services\Pricing;
use Illuminate\Notifications\Messages\MailMessage;

/** The company's own USD rate has expired; sent once per period. */
class CompanyRateExpired extends BaseNotification
{
    public function __construct(public int $rate) {}

    /** Telegram if linked, otherwise email. */
    public function via(object $notifiable): array
    {
        return $this->telegramOrMail($notifiable);
    }

    private function body(): string
    {
        $global = Pricing::usdRate();

        return __('rate.expired_body', ['rate' => Pricing::format($this->rate)])
            .($global ? ' '.__('rate.expired_global', ['rate' => Pricing::format($global)]) : '');
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject(__('rate.expired_title'))
            ->line($this->body())
            ->action(__('rate.update'), route('marketplace.rate.edit'));
    }

    public function toTelegram(object $notifiable): string
    {
        return '💱 '.__('rate.expired_title')."\n\n".$this->body()."\n\n".__('rate.update').': '.route('marketplace.rate.edit');
    }
}
