<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Connects a cabinet account to a Telegram chat. The cabinet shows a one-hour deep link (and its QR);
 * the bot links the chat only after Telegram confirms the phone number saved in the cabinet.
 */
class TelegramLink
{
    private const TTL_MINUTES = 60;

    /** t.me link for this account, or null when the bot is not set up. */
    public static function urlFor(User $user): ?string
    {
        $bot = app(TelegramBotService::class)->username();
        if (! $bot) {
            return null;
        }

        // The same code is reused while it is valid, so reloading the page doesn't break an open QR.
        $code = Cache::remember("tg-user-code:{$user->id}", now()->addMinutes(self::TTL_MINUTES), fn () => Str::random(24));
        Cache::put("tg-user:{$code}", $user->id, now()->addMinutes(self::TTL_MINUTES));

        return 'https://t.me/'.$bot.'?start=u_'.$code;
    }

    public static function userByCode(string $code): ?User
    {
        $id = Cache::get("tg-user:{$code}");

        return $id ? User::find($id) : null;
    }

    public static function samePhone(User $user, string $verifiedPhone): bool
    {
        $saved = self::normalize((string) $user->phone);

        return $saved !== '+' && $saved === self::normalize($verifiedPhone);
    }

    /** One chat belongs to one account: a buyer account made earlier in the bot gives the chat up. */
    public static function connect(User $user, int|string $chatId, string $lang): void
    {
        DB::transaction(function () use ($user, $chatId, $lang) {
            User::where('telegram_chat_id', (string) $chatId)->whereKeyNot($user->id)->update(['telegram_chat_id' => null]);
            $user->update(['telegram_chat_id' => (string) $chatId, 'lang' => $lang]);
        });

        Cache::forget('tg-user:'.Cache::pull("tg-user-code:{$user->id}"));
    }

    public static function qrSvg(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(180, 1), new SvgImageBackEnd)))->writeString($url);

        return substr($svg, strpos($svg, '<svg'));
    }

    private static function normalize(string $phone): string
    {
        return Leads::normalizePhone($phone) ?? '+'.preg_replace('/\D/', '', $phone);
    }
}
