<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around the Telegram Bot API. Every call is best-effort: a
 * missing/invalid token or a network failure is logged, never thrown — a
 * broken bot config must not turn into a 500 on the webhook endpoint.
 */
class TelegramBotService
{
    private ?string $token;

    public function __construct()
    {
        $this->token = config('services.telegram.bot_token');
    }

    /** The site has a bot, even if Telegram doesn't answer at the moment. */
    public function isAvailable(): bool
    {
        return $this->isConfigured() || filled(config('services.telegram.bot_username'));
    }

    public function isConfigured(): bool
    {
        return (bool) $this->token && $this->token !== 'YOUR_TELEGRAM_BOT_TOKEN';
    }

    /** Bot username without "@": from .env, otherwise asked from Telegram once a day. Null if there is no working bot. */
    public function username(): ?string
    {
        if ($name = config('services.telegram.bot_username')) {
            return ltrim($name, '@');
        }
        if (! $this->isConfigured()) {
            return null;
        }

        // Keyed by token, so a new bot is picked up at once. A failure is remembered briefly to keep pages fast.
        $key = 'tg-bot-username:'.md5($this->token);
        $cached = Cache::get($key);
        if ($cached === null) {
            $cached = rescue(fn () => Http::connectTimeout(2)->timeout(3)
                ->get("https://api.telegram.org/bot{$this->token}/getMe")->json('result.username'), report: false) ?: '';
            Cache::put($key, $cached, $cached !== '' ? now()->addDay() : now()->addMinutes(5));
        }

        return $cached ?: null;
    }

    public function sendMessage(int|string $chatId, string $text, array $extra = []): void
    {
        $this->call('sendMessage', array_merge([
            'chat_id' => $chatId,
            'text'    => $text,
            'parse_mode' => 'HTML',
        ], $extra));
    }

    /**
     * Plain text written by a person or the assistant. Telegram refuses the whole message when it has a stray "<"
     * or is longer than 4096 characters, and the reader would simply get no answer.
     */
    public function sendText(int|string $chatId, string $text): void
    {
        foreach (mb_str_split($text, 3800) as $part) {
            $this->sendMessage($chatId, htmlspecialchars($part, ENT_NOQUOTES));
        }
    }

    /** Asks the user to share their own phone number via Telegram's native contact button. */
    /** Shows "typing…" in the chat while a slow reply (e.g. the chatbot) is being prepared. */
    public function sendTyping(int|string $chatId): void
    {
        $this->call('sendChatAction', ['chat_id' => $chatId, 'action' => 'typing']);
    }

    public function requestContact(int|string $chatId, string $text, string $buttonText = "📱 Telefon raqamni ulashish"): void
    {
        $this->sendMessage($chatId, $text, [
            'reply_markup' => json_encode([
                'keyboard' => [[
                    ['text' => $buttonText, 'request_contact' => true],
                ]],
                'resize_keyboard'   => true,
                'one_time_keyboard' => true,
            ]),
        ]);
    }

    /** Confirms an inline button press, so Telegram stops showing it as loading. */
    public function answerCallback(string $callbackId): void
    {
        $this->call('answerCallbackQuery', ['callback_query_id' => $callbackId]);
    }

    /** Replaces a sent message; its inline buttons disappear. */
    public function editMessage(int|string $chatId, int $messageId, string $text): void
    {
        $this->call('editMessageText', ['chat_id' => $chatId, 'message_id' => $messageId, 'text' => $text, 'parse_mode' => 'HTML']);
    }

    /** Reply keyboard of plain text buttons; $rows = [['A', 'B'], ['C']]. */
    public function sendKeyboard(int|string $chatId, string $text, array $rows): void
    {
        $this->sendMessage($chatId, $text, [
            'reply_markup' => json_encode([
                'keyboard' => array_map(fn ($row) => array_map(fn ($t) => ['text' => $t], $row), $rows),
                'resize_keyboard' => true,
                'one_time_keyboard' => true,
            ]),
        ]);
    }

    public function removeKeyboard(int|string $chatId, string $text): void
    {
        $this->sendMessage($chatId, $text, [
            'reply_markup' => json_encode(['remove_keyboard' => true]),
        ]);
    }

    public function sendWebAppButton(int|string $chatId, string $text, string $buttonText, string $url): void
    {
        $this->sendMessage($chatId, $text, [
            'reply_markup' => json_encode([
                'inline_keyboard' => [[
                    ['text' => $buttonText, 'web_app' => ['url' => $url]],
                ]],
            ]),
        ]);
    }

    public function setWebhook(string $url, ?string $secret = null): array
    {
        $params = ['url' => $url];
        if ($secret) {
            $params['secret_token'] = $secret;
        }

        return $this->call('setWebhook', $params) ?? ['ok' => false, 'description' => 'request failed'];
    }

    /**
     * Verifies data received from a Telegram WebApp (the `Telegram.WebApp.initData`
     * string) using the HMAC check documented at
     * https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app
     *
     * @return array<string,mixed>|null Parsed fields (including decoded 'user') if valid, null otherwise.
     */
    public function validateInitData(string $initData): ?array
    {
        if (!$this->isConfigured() || $initData === '') {
            return null;
        }

        parse_str($initData, $data);

        if (!isset($data['hash'])) {
            return null;
        }

        $hash = $data['hash'];
        unset($data['hash']);
        ksort($data);

        $checkString = collect($data)
            ->map(fn($value, $key) => "{$key}={$value}")
            ->implode("\n");

        $secretKey = hash_hmac('sha256', $this->token, 'WebAppData', true);
        $calculatedHash = hash_hmac('sha256', $checkString, $secretKey);

        if (!hash_equals($calculatedHash, $hash)) {
            return null;
        }

        if (isset($data['user'])) {
            $data['user'] = json_decode($data['user'], true);
        }

        return $data;
    }

    /** Webhook as Telegram has it. Null when Telegram does not answer or refuses the token. */
    public function webhookInfo(): ?array
    {
        $info = $this->isConfigured()
            ? rescue(fn () => Http::timeout(10)->get("https://api.telegram.org/bot{$this->token}/getWebhookInfo")->json('result'), report: false)
            : null;

        return is_array($info) ? $info : null;
    }

    /**
     * Does Telegram deliver people's messages to this site? Asked at most once a minute.
     *
     * @return array{state: string, error: ?string} state: ok / error (in the last hour) / missing / off (no token) / unknown
     */
    public function webhookState(): array
    {
        if (! $this->isConfigured()) {
            return ['state' => 'off', 'error' => null];
        }

        return Cache::remember('tg-webhook-state:'.md5($this->token), 60, function () {
            $info = rescue(fn () => Http::timeout(4)->get("https://api.telegram.org/bot{$this->token}/getWebhookInfo")->json('result'), report: false);
            if (! is_array($info)) {
                return ['state' => 'unknown', 'error' => null];
            }
            if (($info['url'] ?? '') !== route('telegram.webhook')) {
                return ['state' => 'missing', 'error' => null];
            }
            $recent = ($info['last_error_date'] ?? 0) > now()->subHour()->timestamp;

            return ['state' => $recent ? 'error' : 'ok', 'error' => $recent ? TaskMonitor::clean((string) ($info['last_error_message'] ?? '')) : null];
        });
    }

    private function call(string $method, array $params = []): ?array
    {
        if (!$this->isConfigured()) {
            Log::warning("Telegram bot: {$method} skipped — bot token not configured");
            return null;
        }

        try {
            $response = Http::asForm()->post("https://api.telegram.org/bot{$this->token}/{$method}", $params);

            if (!$response->successful()) {
                Log::warning("Telegram bot: {$method} failed", ['response' => $response->body()]);
            }
            if ($method === 'sendMessage') {
                TaskMonitor::telegram($response->successful() ? null : (string) ($response->json('description') ?? "HTTP {$response->status()}"));
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::warning("Telegram bot: {$method} threw", ['message' => $e->getMessage()]);
            if ($method === 'sendMessage') {
                TaskMonitor::telegram($e->getMessage());
            }

            return null;
        }
    }
}
