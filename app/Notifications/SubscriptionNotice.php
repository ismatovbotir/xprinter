<?php

namespace App\Notifications;

use App\Models\SiteSetting;
use App\Notifications\Channels\TelegramChannel;
use App\Services\Pricing;
use Illuminate\Notifications\Messages\MailMessage;

/** To the owner: the paid (or free) period ends soon, has ended, or a payment was recorded. */
class SubscriptionNotice extends BaseNotification
{
    /** @param 'ending'|'expired'|'paid' $event */
    public function __construct(public string $event, public string $date, public int $days = 0) {}

    /** Telegram if linked, otherwise email. */
    public function via(object $notifiable): array
    {
        return $notifiable->telegram_chat_id ? [TelegramChannel::class] : parent::via($notifiable);
    }

    private function title(): string
    {
        return $this->event === 'ending' && $this->days === 0
            ? __('subscription_notice.today_title')
            : __("subscription_notice.{$this->event}_title", ['days' => $this->days, 'date' => $this->date]);
    }

    /** @return string[] */
    private function lines(): array
    {
        if ($this->event === 'paid') {
            return [__('subscription_notice.paid_body')];
        }

        $phone = SiteSetting::current()->phone;

        return array_filter([
            __("subscription_notice.{$this->event}_body", ['date' => $this->date]),
            __('subscription_notice.price', ['price' => Pricing::format(config('subscription.monthly_price'))]),
            $phone ? __('subscription_notice.contact', ['phone' => $phone]) : null,
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title())->lines($this->lines())
            ->action(__('notify.open_cabinet'), route('marketplace.dashboard'));
    }

    public function toTelegram(object $notifiable): string
    {
        return ['ending' => '⏳', 'expired' => '⛔️', 'paid' => '✅'][$this->event].' '.$this->title()
            ."\n\n".implode("\n", $this->lines())."\n\n".route('marketplace.dashboard');
    }
}
