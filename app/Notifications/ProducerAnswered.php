<?php

namespace App\Notifications;

use App\Models\ProducerMessage;
use Illuminate\Notifications\Messages\MailMessage;

/** To the manufacturer's representative: the platform answered their message. */
class ProducerAnswered extends BaseNotification
{
    public function __construct(public ProducerMessage $message) {}

    private function title(): string
    {
        return __('producer_messages.answered', ['subject' => $this->message->subject]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title())->line($this->message->reply)
            ->action(__('notify.open_cabinet'), route('producer.messages.index'));
    }

    public function toTelegram(object $notifiable): string
    {
        return "{$this->title()}\n\n{$this->message->reply}\n\n".route('producer.messages.index');
    }
}
