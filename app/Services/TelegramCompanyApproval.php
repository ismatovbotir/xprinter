<?php

namespace App\Services;

use App\Models\Company;
use App\Models\User;

/**
 * The "approve" button under a company application in the admin's Telegram chat.
 * Only the admin's own private chat is accepted. Rejecting needs a reason, so it stays in the panel.
 */
class TelegramCompanyApproval
{
    public function __construct(private TelegramBotService $bot) {}

    /** The INN is part of the button: an application resent for another legal entity needs its own message. */
    public static function callbackData(Company $company): string
    {
        return "co:ok:{$company->id}:{$company->inn}";
    }

    public function button(array $callback): void
    {
        $chatId = $callback['message']['chat']['id'] ?? null;
        $messageId = $callback['message']['message_id'] ?? null;
        $fromId = $callback['from']['id'] ?? null;
        [, $action, $id, $inn] = array_pad(explode(':', (string) ($callback['data'] ?? '')), 4, null);

        if (isset($callback['id'])) {
            $this->bot->answerCallback($callback['id']);   // stops the button's loading state
        }
        if (! $messageId || ! $chatId || $chatId !== $fromId || $action !== 'ok' || ! $id) {
            return;
        }
        $admin = User::where('telegram_chat_id', (string) $chatId)->where('role', 'admin')->first();
        if (! $admin) {
            return;
        }

        $company = Company::find($id);
        $name = htmlspecialchars((string) $company?->displayName(), ENT_NOQUOTES);
        $link = $company ? "\n\n".route('admin.companies.show', $company) : '';

        if ($company?->isApproved()) {
            $text = "✅ «{$name}» allaqachon tasdiqlangan.";
        } elseif (! $company || ! $company->isPending() || $company->inn !== $inn) {
            $text = "Bu ariza o'zgargan yoki endi kutilmayapti. Panelda ko'ring.";
        } else {
            auth()->setUser($admin);   // the audit log records who approved
            $company->approve();
            $text = "✅ «{$name}» tasdiqlandi (INN: {$company->inn}). Egasiga xabar yuborildi.";
        }

        $this->bot->editMessage($chatId, $messageId, $text.$link);
    }
}
