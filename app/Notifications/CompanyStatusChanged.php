<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Messages\MailMessage;

/** Admin approved or rejected the company, or changed its VAT status. */
class CompanyStatusChanged extends BaseNotification
{
    /** @param 'approved'|'rejected'|'vat'|'vat_rejected'|'service_approved'|'service_rejected' $event */
    public function __construct(public Company $company, public string $event) {}

    private function text(): array
    {
        $c = $this->company;
        $key = in_array($this->event, ['approved', 'rejected', 'vat_rejected', 'service_approved', 'service_rejected'], true) ? $this->event : 'vat';

        $body = $key === 'vat'
            ? __($c->vat_status === 'payer' ? 'notify.vat_payer' : 'notify.vat_non_payer')
            : __("notify.{$key}_body");
        if ($key === 'rejected' && $c->admin_note) {
            $body .= ' '.__('notify.reason', ['v' => $c->admin_note]);
        }

        return [__("notify.{$key}_title", ['name' => $c->displayName()]), $body];
    }

    private function url(): string
    {
        return $this->event === 'rejected' ? route('marketplace.pending') : route('marketplace.dashboard');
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
