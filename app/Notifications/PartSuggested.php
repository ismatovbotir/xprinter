<?php

namespace App\Notifications;

use App\Models\PartRequest;
use Illuminate\Notifications\Messages\MailMessage;

/** A dealer or the producer suggested a new spare part: an admin checks and publishes it. */
class PartSuggested extends BaseNotification
{
    public function __construct(public PartRequest $part) {}

    private function subject(): string
    {
        return 'Yangi qism tekshiruvda: '.$this->part->name;
    }

    private function body(): string
    {
        return ($this->part->company?->displayName() ?? 'Xprinter vakili').'. Mos printerlar: '.count($this->part->printer_ids).' ta.';
    }

    private function url(): string
    {
        return route('admin.parts.index');
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject())->line($this->body())->action('Tekshirish', $this->url());
    }

    public function toTelegram(object $notifiable): string
    {
        return "{$this->subject()}\n{$this->body()}\n\n{$this->url()}";
    }
}
