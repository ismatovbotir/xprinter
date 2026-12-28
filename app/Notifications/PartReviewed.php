<?php

namespace App\Notifications;

use App\Models\PartRequest;
use Illuminate\Notifications\Messages\MailMessage;

/** The admin published or declined a part suggested by this user. */
class PartReviewed extends BaseNotification
{
    /** @param bool $listed the part is already in the dealer's assortment with the price from the request */
    public function __construct(public PartRequest $part, public bool $listed = false) {}

    /** @return array{0: string, 1: string} */
    private function text(): array
    {
        if ($this->part->status === 'rejected') {
            return [__('part_flow.note_rejected', ['name' => $this->part->name]), __('notify.reason', ['v' => $this->part->reason])];
        }

        return [
            __('part_flow.note_approved', ['name' => $this->part->name]),
            __('part_flow.'.($this->part->company_id === null ? 'note_published' : ($this->listed ? 'note_listed' : 'note_add_price'))),
        ];
    }

    private function url(): string
    {
        return route($this->part->company_id === null ? 'producer.messages.index' : 'marketplace.parts.index');
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$subject, $body] = $this->text();

        return (new MailMessage)->subject($subject)->line($body)->action(__('notify.open_cabinet'), $this->url());
    }

    public function toTelegram(object $notifiable): string
    {
        [$subject, $body] = $this->text();

        return "{$subject}\n\n{$body}\n\n{$this->url()}";
    }
}
