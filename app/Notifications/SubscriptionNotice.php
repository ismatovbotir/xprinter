<?php

namespace App\Notifications;

use App\Models\SiteSetting;
use App\Notifications\Channels\TelegramChannel;
use App\Services\Pricing;
use Illuminate\Notifications\Messages\MailMessage;

/** To the owner: the paid (or free) period ends soon, has ended, a bill was issued or a payment was recorded. */
class SubscriptionNotice extends BaseNotification
{
    /**
     * @param  'ending'|'expired'|'paid'|'invoice'  $event
     * @param  array{number: string, months: int, sum: string}|array{}  $invoice
     */
    public function __construct(public string $event, public string $date, public int $days = 0, public array $invoice = []) {}

    /** Telegram if linked, otherwise email. */
    public function via(object $notifiable): array
    {
        return $notifiable->telegram_chat_id ? [TelegramChannel::class] : parent::via($notifiable);
    }

    private function title(): string
    {
        return $this->event === 'ending' && $this->days === 0
            ? __('subscription_notice.today_title')
            : __("subscription_notice.{$this->event}_title", ['days' => $this->days, 'date' => $this->date] + $this->invoice);
    }

    /** @return string[] */
    private function lines(): array
    {
        if ($this->event === 'paid') {
            return [__('subscription_notice.paid_body')];
        }

        $phone = SiteSetting::current()->phone;
        $contact = $phone ? __('subscription_notice.contact', ['phone' => $phone]) : null;

        if ($this->event === 'invoice') {
            return array_filter([__('subscription_notice.invoice_body', ['date' => $this->date] + $this->invoice), $contact]);
        }

        return array_filter([
            __("subscription_notice.{$this->event}_body", ['date' => $this->date]),
            __('subscription_notice.price', ['price' => Pricing::format(SiteSetting::current()->subscriptionPrice())]),
            $this->invoice ? __('subscription_notice.invoice_ready', $this->invoice) : null,
            $contact,
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title())->lines($this->lines())
            ->action(__('notify.open_cabinet'), route('marketplace.billing.index'));
    }

    public function toTelegram(object $notifiable): string
    {
        return ['ending' => '⏳', 'expired' => '⛔️', 'paid' => '✅', 'invoice' => '🧾'][$this->event].' '.$this->title()
            ."\n\n".implode("\n", $this->lines())."\n\n".route('marketplace.billing.index');
    }
}
