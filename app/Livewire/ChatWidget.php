<?php

namespace App\Livewire;

use App\Models\AiSetting;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Region;
use App\Services\Chatbot\ChatbotService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Floating site chat. A guest types the question, then leaves a name and phone to get the answer; the browser
 * keeps only an opaque token cookie, so next visit starts with "Hello, {name}".
 * History lives in the visitor's session only.
 */
class ChatWidget extends Component
{
    private const SESSION_KEY = 'chatbot.web';
    private const MAX_HISTORY = 20;
    public const MAX_LENGTH = 500;

    /** Locked: the client must not inject history (it is sent to the model). Session is the source of truth. */
    #[Locked]
    public array $messages = [];

    public string $input = '';

    #[Locked]
    public bool $pending = false;

    /** The guest's question waits in $input while the contact form is shown. */
    #[Locked]
    public bool $asking = false;

    /** First name shown in the greeting; null = contact still unknown. */
    #[Locked]
    public ?string $customerName = null;

    // Contact form
    public ?int $regionId = null;
    public string $firstName = '';
    public string $phone = '';
    public bool $consent = false;

    /** Just saved: its cookie reaches us only with the next request. */
    private ?Customer $saved = null;

    public function mount(): void
    {
        $this->messages = session(self::SESSION_KEY, []);

        if ($user = auth()->user()) {
            $this->customerName = $user->name;
        } elseif ($customer = $this->customer()) {
            $this->customerName = $customer->first_name;
        }
    }

    /** Signed-in users (dealers, admins) skip the form; guests are identified by the cookie token. */
    private function customer(): ?Customer
    {
        return $this->saved ?? once(fn () => Customer::findByToken(request()->cookie(Customer::COOKIE)));
    }

    private function needsContact(): bool
    {
        return ! auth()->check() && ! $this->customer();
    }

    private function uzbekistanId(): ?int
    {
        return Cache::remember('country_uz_id', 3600, fn () => Country::where('code', 'UZ')->value('id'));
    }

    /** Name and phone are enough for the answer; the region, if given, puts nearby dealers first. */
    public function saveContact(): void
    {
        $this->validate([
            'regionId' => ['nullable', 'integer', Rule::exists('regions', 'id')->where('country_id', $this->uzbekistanId())],
            'firstName' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'consent' => ['accepted'],
        ], [], [
            'regionId' => __('chat.region'), 'firstName' => __('chat.first_name'),
            'phone' => __('chat.phone'), 'consent' => __('chat.consent_short'),
        ]);

        // A number of another country has to start with "+".
        $isUz = Customer::validUzPhone($phone = Customer::normalizePhone($this->phone));
        if (! $isUz && ! preg_match('/^\+(?!998)\d{8,15}$/', str_starts_with(trim($this->phone), '+') ? $phone : '')) {
            $this->addError('phone', __('chat.phone_invalid'));

            return;
        }

        // Cap form submissions per IP (fake contacts / spam).
        $key = 'chat-contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('phone', __('chat.too_many'));

            return;
        }
        RateLimiter::hit($key, 3600);

        // One row per phone: a returning person updates their own record.
        $customer = Customer::firstOrNew(['phone' => $phone]);
        $customer->fill([
            'first_name' => Str::limit(trim(strip_tags($this->firstName)), 100, ''),
            'country_id' => $isUz ? $this->uzbekistanId() : $customer->country_id,
            'region_id' => $this->regionId ?: $customer->region_id,
            'lang' => app()->getLocale(),
            'consent_at' => now(),
            'last_seen_at' => now(),
        ]);
        if (! $customer->exists) {
            $customer->source = 'web';
        }
        $customer->save();

        Cookie::queue(Cookie::make(Customer::COOKIE, $customer->issueToken(), Customer::COOKIE_MINUTES,
            null, null, null, true, false, 'lax'));

        $this->saved = $customer;
        $this->customerName = $customer->first_name;
        $this->asking = false;
        $this->reset('firstName', 'phone', 'consent');

        // The question that was waiting for the contact.
        if (trim($this->input) !== '') {
            $this->send();
        }
    }

    /** Back from the contact form to the typed question. */
    public function editQuestion(): void
    {
        $this->asking = false;
    }

    /** "Not you?": forget this browser's contact and history. */
    public function forgetMe(): void
    {
        Cookie::queue(Cookie::forget(Customer::COOKIE));
        session()->forget(self::SESSION_KEY);
        $this->messages = [];
        $this->customerName = null;
        $this->asking = false;
    }

    /** Step 1: show the visitor's message right away, then ask the client to request the answer. */
    public function send(): void
    {
        if ($this->needsContact()) {
            $this->validate(['input' => ['required', 'string', 'max:'.self::MAX_LENGTH]]);
            $this->customerName = null;
            $this->asking = true;

            return;
        }

        $this->validate(['input' => ['required', 'string', 'max:'.self::MAX_LENGTH]]);

        $key = 'chatbot:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->push('assistant', __('chat.slow_down'));

            return;
        }

        if ($this->overDailyLimit()) {
            $this->push('assistant', $this->limitMessage());

            return;
        }

        RateLimiter::hit($key, 60);
        RateLimiter::hit($this->dailyKey(), 86400);

        $this->push('user', trim($this->input));
        $this->input = '';
        $this->pending = true;

        $this->dispatch('chatbot-pending');
    }

    /** Step 2: run the (slow) model and append its reply. */
    public function answer(ChatbotService $chatbot): void
    {
        // Re-read from the session rather than trusting component state, and keep model calls
        // inside the same per-IP budget as sending.
        $messages = session(self::SESSION_KEY, []);
        $last = end($messages);

        if (! $this->pending || ! $last || $last['role'] !== 'user' || mb_strlen($last['content']) > self::MAX_LENGTH
            || $this->needsContact()
            || RateLimiter::tooManyAttempts('chatbot-answer:'.request()->ip(), 10)) {
            $this->pending = false;

            return;
        }

        RateLimiter::hit('chatbot-answer:'.request()->ip(), 60);
        $this->messages = $messages;

        $customer = $this->customer();
        $customer?->forceFill(['last_seen_at' => now(), 'messages_count' => $customer->messages_count + 1])->save();

        $history = array_slice($messages, 0, -1);
        $reply = $chatbot->respond($last['content'], 'web', auth()->user(), $history, $customer, app()->getLocale());

        $this->pending = false;
        $this->push('assistant', $reply->text);
    }

    private function dailyKey(): string
    {
        return 'chatbot-day:'.(auth()->id() ? 'u'.auth()->id() : 'c'.$this->customer()?->id);
    }

    private function overDailyLimit(): bool
    {
        return RateLimiter::tooManyAttempts($this->dailyKey(), max(1, (int) (AiSetting::current()->customer_daily_messages ?? 30)));
    }

    private function limitMessage(): string
    {
        $text = __('chat.limit_reached', ['partners' => route('partners.index')]);
        $tg = $this->telegramUrl();

        return $tg ? $text."\n".__('chat.continue_telegram').': '.$tg : $text;
    }

    /** t.me deep link that lets the Telegram bot recognise this customer without asking again. */
    public function telegramUrl(): ?string
    {
        $bot = app(\App\Services\TelegramBotService::class)->username();
        $customer = $this->customer();

        if (! $bot || ! $customer) {
            return $bot ? 'https://t.me/'.ltrim($bot, '@') : null;
        }

        $code = Cache::remember('tg-link-code:'.$customer->id, now()->addHour(), function () use ($customer) {
            $code = Str::random(24);
            Cache::put('tg-link:'.$code, $customer->id, now()->addHour());

            return $code;
        });

        return 'https://t.me/'.ltrim($bot, '@').'?start=c_'.$code;
    }

    public function clear(): void
    {
        $this->messages = [];
        session()->forget(self::SESSION_KEY);
    }

    /** Escaped text with clickable links and line breaks. */
    public function format(string $text): string
    {
        $html = e(preg_replace('/\*\*(.+?)\*\*/s', '$1', $text));
        $html = preg_replace('~(https?://[^\s<]+[^\s<.,;:!?)])~', '<a href="$1" target="_blank" rel="noopener">$1</a>', $html);

        return nl2br($html);
    }

    private function push(string $role, string $content): void
    {
        $this->messages[] = ['role' => $role, 'content' => $content];
        $this->messages = array_slice($this->messages, -self::MAX_HISTORY);

        session([self::SESSION_KEY => $this->messages]);
    }

    public function render()
    {
        $guest = $this->customerName === null;

        return view('livewire.chat-widget', [
            'needsContact' => $guest && $this->asking,
            'regions' => $guest && $this->asking ? Region::with('translation')->where('country_id', $this->uzbekistanId())->get()
                ->map(fn ($r) => ['id' => $r->id, 'name' => $r->translation?->name])->sortBy('name')->values()->all() : [],
            'telegramUrl' => $guest ? null : $this->telegramUrl(),
        ]);
    }
}
