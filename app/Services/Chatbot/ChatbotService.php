<?php

namespace App\Services\Chatbot;

use App\Services\DailyStats;
use App\Models\ChatbotQuestion;
use App\Models\Customer;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Ai\AiException;
use App\Services\Ai\SalesAssistant;
use App\Services\TelegramBotService;

/**
 * Answers client questions (web widget + Telegram). When the admin has switched on
 * the Claude assistant (/admin/ai) it answers first; otherwise, or if the API fails,
 * the rule-based SiteBot answers from site data. When neither knows, the question
 * is saved for the admin and the admin is alerted in Telegram.
 */
class ChatbotService
{
    /** Phrases that mean "let me talk to a human". */
    private const HANDOFF_WORDS = ['operator', 'оператор', 'администратор', 'менеджер', 'odam bilan', 'jonli', 'живой'];

    public function __construct(
        private SiteBot $bot,
        private TelegramBotService $telegram,
        private SalesAssistant $assistant,
    ) {}

    /**
     * @param  array<int, array{role:string, content:string}>  $history  previous turns, oldest first
     * @param  string|null  $preferred  language the person uses the site or the bot in
     */
    public function respond(string $question, string $channel, ?User $user = null, array $history = [], ?Customer $customer = null, ?string $preferred = null): ChatbotReply
    {
        $question = trim($question);
        $lang     = self::detectLang($question, $preferred);

        $answer = $this->wantsHuman($question) ? null : $this->answer($question, $lang, $channel, $history, $customer);

        DailyStats::chat($channel, $answer !== null, $user);

        if ($answer === null) {
            $this->escalate($question, $channel, $lang, $user, $customer);

            return new ChatbotReply($this->unknownMessage($lang, $channel), false, $lang);
        }

        return new ChatbotReply($answer, true, $lang);
    }

    private function answer(string $question, string $lang, string $channel, array $history, ?Customer $customer = null): ?string
    {
        if ($this->assistant->available($channel)) {
            try {
                // null = Claude asked for a human: escalate without a second opinion.
                return $this->assistant->answer($question, $lang, $channel, $history, $this->buyerContext($customer));
            } catch (AiException) {
                // Fall through to the rule-based bot; the failure is logged in ai_usages.
            }
        }

        return $this->bot->answer($question, $lang, $history);
    }

    /** Cyrillic text → ru. Latin text is Uzbek, or English for someone who chose English or clearly writes it. */
    public static function detectLang(string $text, ?string $preferred = null): string
    {
        return match (true) {
            (bool) preg_match('/\p{Cyrillic}/u', $text) => 'ru',
            $preferred === 'en', (bool) preg_match('/\b(the|what|which|where|how|is|are|do you|can you|need|hello|please)\b/i', $text) => 'en',
            default => 'uz',
        };
    }

    private function wantsHuman(string $question): bool
    {
        $q = mb_strtolower($question);

        foreach (self::HANDOFF_WORDS as $word) {
            if (str_contains($q, $word)) {
                return true;
            }
        }

        return false;
    }

    /** Name + region so Claude can greet by name and prefer dealers in the buyer's region. No phone. */
    private function buyerContext(?Customer $customer): ?string
    {
        if (! $customer) {
            return null;
        }

        $region = $customer->region?->translations()->where('lang', 'en')->value('name')
            ?? $customer->region?->translation?->name;

        return 'Buyer: '.$customer->first_name.($region ? ', region: '.$region : '');
    }

    private function escalate(string $question, string $channel, string $lang, ?User $user, ?Customer $customer = null): void
    {
        // Cap unanswered-question records and admin pings per visitor (abuse / spam).
        $key = 'chatbot-escalate:' . ($user?->id ?? ($customer ? 'c'.$customer->id : request()->ip()));
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 5)) {
            return;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($key, 3600);

        $record = ChatbotQuestion::create([
            'user_id'  => $user?->id,
            'channel'  => $channel,
            'lang'     => $lang,
            'question' => mb_substr($question, 0, 2000),
        ]);

        $adminChat = config('services.telegram.chat_id');

        if (!$adminChat) {
            return;
        }

        $who = match (true) {
            (bool) $user => trim($user->name . ' ' . $user->last_name) . ($user->phone ? " ({$user->phone})" : ''),
            (bool) $customer => $customer->fullName() . " ({$customer->phone})"
                . ($customer->region?->translation?->name ? ', ' . $customer->region->translation->name : ''),
            default => 'Mehmon (sayt)',
        };

        \App\Jobs\SendTelegramMessage::dispatch(
            (string) $adminChat,
            "🤖 Bot javob bera olmadi\n\n"
            . "Kimdan: {$who}\nKanal: {$channel}\n\n"
            . "Savol: " . mb_substr($question, 0, 1000) . "\n\n"
            . 'Javob berish va botni o\'rgatish: ' . route('admin.chatbot.questions.show', $record)
        );
    }

    private function unknownMessage(string $lang, string $channel): string
    {
        $s       = SiteSetting::current();
        $contact = collect([$s->phone, $s->telegram])->filter()->implode(' · ');

        if ($lang === 'ru') {
            $text = 'К сожалению, на этот вопрос я пока не могу ответить точно. Я передал его администратору — '
                . ($channel === 'telegram' ? 'ответ придёт сюда в ближайшее время.' : 'он изучит вопрос.');

            return $contact && $channel === 'web' ? "{$text}\nДля быстрого ответа: {$contact}" : $text;
        }

        if ($lang === 'en') {
            $text = 'Sorry, I cannot give an exact answer to this yet. I have passed your question to the administrator: '
                . ($channel === 'telegram' ? 'the answer will arrive here soon.' : 'they will look into it.');

            return $contact && $channel === 'web' ? "{$text}\nFor a faster answer: {$contact}" : $text;
        }

        $text = "Kechirasiz, bu savolga hozircha aniq javob bera olmayman. Savolingizni administratorga yubordim — "
            . ($channel === 'telegram' ? 'tez orada shu yerga javob keladi.' : 'u savolni ko\'rib chiqadi.');

        return $contact && $channel === 'web' ? "{$text}\nTezroq javob uchun: {$contact}" : $text;
    }
}
