<?php

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use Illuminate\Notifications\Messages\MailMessage;

/** Yesterday's visits and requests, for the company owner. */
class DealerDailyReport extends BaseNotification
{
    /** @param array $stats see DealerDailyStats::for() */
    public function __construct(public array $stats) {}

    /** One channel is enough for a daily message: Telegram if linked, otherwise email. */
    public function via(object $notifiable): array
    {
        return $notifiable->telegram_chat_id ? [TelegramChannel::class] : parent::via($notifiable);
    }

    /** @return string[] */
    private function lines(): array
    {
        $s = $this->stats;
        $lines = [
            '👁 '.__('notify.report_product_views', ['count' => $s['product_views']]),
            '🏪 '.__('notify.report_page_views', ['count' => $s['page_views']]),
            '📩 '.__('notify.report_leads', ['count' => $s['leads']]),
        ];
        if ($s['waiting']) {
            $lines[] = '⏳ '.__('notify.report_waiting', ['count' => $s['waiting']]);
        }
        if ($s['region_open']) {
            $lines[] = '📍 '.__('notify.report_region', ['count' => $s['region_open']]);
        }

        return $lines;
    }

    /** @return string[] */
    private function top(): array
    {
        return collect($this->stats['top'])->map(fn ($n, $model) => "• {$model}: {$n}")->values()->all();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject(__('notify.report_title', ['date' => $this->stats['date']]));
        foreach ([...$this->lines(), ...($this->top() ? [__('notify.report_top'), ...$this->top()] : [])] as $line) {
            $mail->line($line);
        }

        return $mail->action(__('notify.open_cabinet'), route('marketplace.dashboard'))
            ->line(__('notify.report_off'));
    }

    public function toTelegram(object $notifiable): string
    {
        return '📊 '.__('notify.report_title', ['date' => $this->stats['date']])."\n\n"
            .implode("\n", $this->lines())
            .($this->top() ? "\n\n".__('notify.report_top')."\n".implode("\n", $this->top()) : '')
            ."\n\n".route('marketplace.dashboard');
    }
}
