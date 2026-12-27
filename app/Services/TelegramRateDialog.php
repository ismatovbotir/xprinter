<?php

namespace App\Services;

use App\Models\CompanyProduct;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * An admin answers the daily rate question in the bot: keep, or type a new rate and confirm it.
 * Only the admin's own private chat, linked by a verified phone, is accepted.
 */
class TelegramRateDialog
{
    private const WAIT_MINUTES = 30;

    public function __construct(private TelegramBotService $bot) {}

    /** A button press. Returns quietly for anyone who is not an admin. */
    public function button(array $callback): void
    {
        $chatId = $callback['message']['chat']['id'] ?? null;
        $messageId = $callback['message']['message_id'] ?? null;
        $fromId = $callback['from']['id'] ?? null;
        $data = (string) ($callback['data'] ?? '');

        if (isset($callback['id'])) {
            $this->bot->answerCallback($callback['id']);   // stops the button's loading state
        }
        if (! $messageId || $chatId !== $fromId || ! str_starts_with($data, 'rate:') || ! $admin = $this->admin($chatId)) {
            return;
        }

        [, $action, $value] = array_pad(explode(':', $data), 3, null);

        if ($action === 'edit') {
            Cache::put($this->key($chatId), true, now()->addMinutes(self::WAIT_MINUTES));
            $this->bot->sendMessage($chatId, "Yangi kursni raqam bilan yozing (1 USD necha so'm). Masalan: 12850", $this->buttons([['Bekor qilish', 'rate:cancel']]));

            return;
        }

        Cache::forget($this->key($chatId));

        if ($action === 'set' && $rate = SiteSetting::parseUsdRate($value)) {
            $this->save($admin, $rate);
            $this->bot->editMessage($chatId, $messageId, '✅ Yangi platforma kursi: 1 USD = '.Pricing::format($rate)." so'm. Saytdagi narxlar yangilandi.");
        } elseif ($action === 'keep' && (int) $value === Pricing::usdRate()) {
            $this->save($admin, (int) $value);
            $this->bot->editMessage($chatId, $messageId, "✅ Kurs o'zgarmadi: 1 USD = ".Pricing::format((int) $value)." so'm.");
        } else {
            // Cancelled, or an old "keep" button pressed after the rate had already changed.
            $rate = Pricing::usdRate();
            $this->bot->editMessage($chatId, $messageId, 'Hozirgi platforma kursi: '.($rate ? '1 USD = '.Pricing::format($rate)." so'm." : 'belgilanmagan.'));
        }
    }

    /** Text from an admin who pressed "new rate". False when the text is not for this dialog. */
    public function text(int $chatId, string $text): bool
    {
        if (! Cache::has($this->key($chatId)) || ! $this->admin($chatId)) {
            return false;
        }

        $rate = SiteSetting::parseUsdRate($text);
        if (! $rate) {
            $this->bot->sendMessage($chatId, 'Kurs '.Pricing::format(SiteSetting::USD_RATE_MIN).' dan '.Pricing::format(SiteSetting::USD_RATE_MAX)." gacha butun son bo'lishi kerak. Masalan: 12850",
                $this->buttons([['Bekor qilish', 'rate:cancel']]));

            return true;
        }

        Cache::forget($this->key($chatId));
        $old = Pricing::usdRate();
        $items = CompanyProduct::query()->pricedInUsd()->whereDoesntHave('company.rate')->count();

        $this->bot->sendMessage($chatId, ($old ? Pricing::format($old).' → ' : '').Pricing::format($rate)." so'm\n\nNarxi o'zgaradigan mahsulotlar: {$items}. Tasdiqlaysizmi?",
            $this->buttons([['✅ Tasdiqlash', "rate:set:{$rate}"], ['Bekor qilish', 'rate:cancel']]));

        return true;
    }

    public function forget(int $chatId): void
    {
        Cache::forget($this->key($chatId));
    }

    private function save(User $admin, int $rate): void
    {
        auth()->setUser($admin);   // the audit log records who changed the rate
        SiteSetting::saveUsdRate($rate);
    }

    private function admin(int $chatId): ?User
    {
        return User::where('telegram_chat_id', (string) $chatId)->where('role', 'admin')->first();
    }

    /** @param array<int, array{0: string, 1: string}> $buttons text and callback data, in one row */
    private function buttons(array $buttons): array
    {
        return ['reply_markup' => json_encode(['inline_keyboard' => [
            array_map(fn ($b) => ['text' => $b[0], 'callback_data' => $b[1]], $buttons),
        ]])];
    }

    private function key(int $chatId): string
    {
        return "tg-usd-rate:{$chatId}";
    }
}
