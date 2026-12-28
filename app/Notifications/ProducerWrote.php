<?php

namespace App\Notifications;

use App\Models\ProducerMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

/** To the admins: the manufacturer's representative wrote. */
class ProducerWrote extends BaseNotification
{
    public function __construct(public ProducerMessage $message) {}

    private function title(): string
    {
        return 'Xprinter vakilidan xabar: '.$this->message->subject;
    }

    private function kind(): string
    {
        return ProducerMessage::TYPES[$this->message->type].($this->message->file ? ' · fayl bor' : '');
    }

    private function url(): string
    {
        return route('admin.producer-messages.show', $this->message);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title())->line($this->kind())
            ->line(Str::limit($this->message->body, 1000))->action("Xabarni ochish", $this->url());
    }

    public function toTelegram(object $notifiable): string
    {
        return "🏭 {$this->title()}\n{$this->kind()}\n\n".Str::limit($this->message->body, 1000)."\n\n{$this->url()}";
    }
}
