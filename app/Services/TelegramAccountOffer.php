<?php

namespace App\Services;

use App\Jobs\AskTelegramAccountOwner;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Someone used the bot as a buyer first and then got a cabinet with the same phone number.
 * The bot asks that chat "Is this you?"; only "Yes" links the cabinet. Never linked silently:
 * the number typed in the cabinet is unverified, while the buyer's number was confirmed by Telegram.
 */
class TelegramAccountOffer
{
    private const DECLINED_DAYS = 30;

    // The name typed at sign-up is left out: a stranger could put any text there.
    private const TEXT = [
        'ask' => ['uz' => "Raqamingiz bilan hamkor kabineti ochildi (:email). Bu sizmisiz?\n\n\"Ha\" desangiz, kabinet xabarlari shu yerga keladi.", 'ru' => "На ваш номер открыт кабинет партнёра (:email). Это вы?\n\nЕсли «Да», уведомления кабинета будут приходить сюда.", 'en' => "A partner cabinet was opened with your number (:email). Is this you?\n\nIf you press Yes, cabinet notifications will arrive here."],
        'yes' => ['uz' => '✅ Ha, bu men', 'ru' => '✅ Да, это я', 'en' => "✅ Yes, it's me"],
        'no' => ['uz' => "Yo'q", 'ru' => 'Нет', 'en' => 'No'],
        'linked' => ['uz' => '✅ Kabinet ulandi. Platforma xabarlari endi shu yerga keladi.', 'ru' => '✅ Кабинет подключён. Уведомления платформы будут приходить сюда.', 'en' => '✅ The cabinet is connected. Platform notifications will arrive here.'],
        'declined' => ['uz' => 'Tushunarli, kabinet ulanmadi. Keyinroq uni kabinetdagi QR-kod orqali ulash mumkin.', 'ru' => 'Понятно, кабинет не подключён. Подключить его можно позже по QR-коду в кабинете.', 'en' => 'Understood, the cabinet was not connected. You can connect it later with the QR code in the cabinet.'],
        'stale' => ['uz' => "Bu so'rov endi amal qilmaydi.", 'ru' => 'Этот запрос больше не действует.', 'en' => 'This request is no longer valid.'],
    ];

    public function __construct(private TelegramBotService $bot) {}

    /** Call after an account got its phone number. At most one question a day per chat. */
    public static function send(User $account): void
    {
        $buyer = self::buyerFor($account);

        if ($buyer && ! Cache::has(self::declinedKey($account)) && Cache::add("tg-offer-day:{$buyer->telegram_chat_id}", true, now()->addDay())) {
            AskTelegramAccountOwner::dispatch($account->id);
        }
    }

    public function ask(User $account): void
    {
        $buyer = self::buyerFor($account);
        if (! $buyer) {
            return;   // linked by QR in the meantime
        }

        $lang = $buyer->lang ?: 'uz';
        $this->bot->sendMessage($buyer->telegram_chat_id, strtr($this->t('ask', $lang), [':email' => e(self::maskEmail($account->email))]), [
            'reply_markup' => json_encode(['inline_keyboard' => [[
                ['text' => $this->t('yes', $lang), 'callback_data' => "acc:yes:{$account->id}"],
                ['text' => $this->t('no', $lang), 'callback_data' => "acc:no:{$account->id}"],
            ]]]),
        ]);
    }

    /** /start from a buyer: ask again unless they already said no. */
    public function askPending(User $buyer): void
    {
        if ($buyer->role !== 'client' || ! $buyer->phone) {
            return;
        }

        $account = User::where('phone', $buyer->phone)->whereIn('role', ['owner', 'user'])->whereNull('telegram_chat_id')->latest()->first();
        if ($account && ! Cache::has(self::declinedKey($account))) {
            $this->ask($account);
        }
    }

    /** A press on "acc:yes:<id>" or "acc:no:<id>". The id comes from outside, so the match is checked again. */
    public function button(array $callback): void
    {
        $chatId = $callback['message']['chat']['id'] ?? null;
        $messageId = $callback['message']['message_id'] ?? null;

        if (isset($callback['id'])) {
            $this->bot->answerCallback($callback['id']);
        }
        if (! $messageId || $chatId !== ($callback['from']['id'] ?? null)) {
            return;
        }

        [, $action, $id] = array_pad(explode(':', (string) $callback['data']), 3, null);
        $account = User::find((string) $id);
        $buyer = $account ? self::buyerFor($account) : null;

        if (! $buyer || $buyer->telegram_chat_id !== (string) $chatId) {
            $lang = User::where('telegram_chat_id', (string) $chatId)->value('lang') ?: 'uz';
            $this->bot->editMessage($chatId, $messageId, $this->t('stale', $lang));

            return;
        }

        $lang = $buyer->lang ?: 'uz';
        if ($action === 'yes') {
            TelegramLink::connect($account, $chatId, $account->lang ?: $lang);
            $this->bot->editMessage($chatId, $messageId, $this->t('linked', $lang));
        } else {
            Cache::put(self::declinedKey($account), true, now()->addDays(self::DECLINED_DAYS));
            $this->bot->editMessage($chatId, $messageId, $this->t('declined', $lang));
        }
    }

    /** The buyer whose Telegram-confirmed number equals the number of this not yet linked cabinet account. */
    private static function buyerFor(User $account): ?User
    {
        if (! in_array($account->role, ['owner', 'user'], true) || $account->telegram_chat_id || ! $account->phone) {
            return null;
        }

        return User::where('phone', $account->phone)->where('role', 'client')->whereNotNull('telegram_chat_id')->first();
    }

    /** "bo***@gmail.com": enough to recognise your own address, not enough to learn someone else's. */
    private static function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($name, 0, 2).'***@'.$domain;
    }

    private static function declinedKey(User $account): string
    {
        return "tg-offer-declined:{$account->id}";
    }

    private function t(string $key, string $lang): string
    {
        return self::TEXT[$key][$lang] ?? self::TEXT[$key]['uz'];
    }
}
