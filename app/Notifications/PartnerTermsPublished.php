<?php

namespace App\Notifications;

use App\Models\PartnerTerm;
use Illuminate\Notifications\Messages\MailMessage;

/** A new terms version is live: the owner must accept it on next visit to the cabinet. */
class PartnerTermsPublished extends BaseNotification
{
    public function __construct(public PartnerTerm $term) {}

    private function title(): string
    {
        return __('notify.terms_title', ['v' => $this->term->version]);
    }

    private function body(): string
    {
        return ($this->term->changes ? __('notify.terms_changes', ['v' => $this->term->changes])."\n\n" : '').__('notify.terms_body');
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->lines(explode("\n\n", $this->body()))
            ->action(__('notify.terms_open'), route('marketplace.terms.show'));
    }

    public function toTelegram(object $notifiable): string
    {
        return "{$this->title()}\n\n{$this->body()}\n\n".route('marketplace.terms.show');
    }
}
