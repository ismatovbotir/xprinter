<?php

namespace App\Http\Controllers;

use App\Jobs\AnswerTelegramMessage;
use App\Models\AiSetting;
use App\Models\ClientMessage;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Region;
use App\Models\User;
use App\Services\BuyerRequests;
use App\Services\TelegramAccountOffer;
use App\Services\TelegramBotService;
use App\Services\TelegramCompanyApproval;
use App\Services\TelegramLink;
use App\Services\TelegramRateDialog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class TelegramWebhookController extends Controller
{
    private const REGISTRATION_TTL_MINUTES = 60 * 24;
    private const ADMIN_TAKEOVER_MINUTES = 30;

    public function __construct(private TelegramBotService $bot, private TelegramRateDialog $rateDialog, private TelegramAccountOffer $accountOffer, private TelegramCompanyApproval $companyApproval) {}

    public function handle(Request $request): Response
    {
        if (!$this->hasValidSecret($request)) {
            abort(403);
        }

        if (is_array($callback = $request->input('callback_query'))) {
            match (strstr((string) ($callback['data'] ?? ''), ':', true)) {
                'acc' => $this->accountOffer->button($callback),
                'co' => $this->companyApproval->button($callback),
                default => $this->rateDialog->button($callback),
            };

            return response()->noContent();
        }

        $message = $request->input('message');

        if (!$message) {
            return response()->noContent();
        }

        $chatId = $message['chat']['id'] ?? null;
        $fromId = $message['from']['id'] ?? null;

        if (!$chatId || !$fromId) {
            return response()->noContent();
        }

        if ($contact = $message['contact'] ?? null) {
            $this->handleContact($chatId, $fromId, $contact);

            return response()->noContent();
        }

        $text = $message['text'] ?? null;
        if (is_string($text) && ($text === '/start' || str_starts_with($text, '/start '))) {
            $this->rateDialog->forget($chatId);
            $this->handleStart($chatId, trim(substr($text, 6)));

            return response()->noContent();
        }

        if ($text = $message['text'] ?? null) {
            $this->handleText($chatId, $text);
        }

        return response()->noContent();
    }

    /** Bot texts per language. Keys used across the registration flow and the menu. */
    private const TEXT = [
        'choose_lang' => ['uz' => "Assalomu alaykum! Tilni tanlang:\nЗдравствуйте! Выберите язык:\nHello! Choose your language:"],
        'ask_name' => ['uz' => 'Ismingizni kiriting:', 'ru' => 'Введите ваше имя:', 'en' => 'Enter your first name:'],
        'ask_surname' => ['uz' => 'Familiyangizni kiriting:', 'ru' => 'Введите вашу фамилию:', 'en' => 'Enter your last name:'],
        'ask_region' => ['uz' => 'Qaysi viloyatdansiz? Hududingizdagi dilerni topishga yordam beramiz:', 'ru' => 'Из какой вы области? Подскажем дилера в вашем регионе:', 'en' => 'Which region are you in? We will suggest a dealer nearby:'],
        'other_country' => ['uz' => '🌍 Boshqa davlat', 'ru' => '🌍 Другая страна', 'en' => '🌍 Other country'],
        'pick_region' => ['uz' => 'Iltimos, pastdagi tugmalardan viloyatni tanlang.', 'ru' => 'Пожалуйста, выберите область кнопкой ниже.', 'en' => 'Please choose your region with the buttons below.'],
        'ask_phone' => ['uz' => 'Rahmat! Endi pastdagi tugma orqali telefon raqamingizni ulashing:', 'ru' => 'Спасибо! Теперь поделитесь номером телефона кнопкой ниже:', 'en' => 'Thank you! Now share your phone number with the button below:'],
        'ask_phone_known' => ['uz' => 'Assalomu alaykum, :name! Davom etish uchun pastdagi tugma orqali telefon raqamingizni ulashing:', 'ru' => 'Здравствуйте, :name! Чтобы продолжить, поделитесь номером телефона кнопкой ниже:', 'en' => 'Hello, :name! To continue, share your phone number with the button below:'],
        'phone_button' => ['uz' => '📱 Telefon raqamni ulashish', 'ru' => '📱 Поделиться номером', 'en' => '📱 Share phone number'],
        'phone_only_button' => ['uz' => 'Iltimos, pastdagi tugma orqali telefon raqamingizni ulashing.', 'ru' => 'Пожалуйста, поделитесь номером кнопкой ниже.', 'en' => 'Please share your number with the button below.'],
        'own_phone_only' => ['uz' => "Iltimos, faqat o'zingizning telefon raqamingizni ulashing.", 'ru' => 'Пожалуйста, поделитесь только своим номером.', 'en' => 'Please share only your own number.'],
        'enter_text' => ['uz' => 'Iltimos, matn kiriting.', 'ru' => 'Пожалуйста, введите текст.', 'en' => 'Please enter text.'],
        'done' => ['uz' => "Rahmat, :name! Ro'yxatdan o'tish yakunlandi.", 'ru' => 'Спасибо, :name! Регистрация завершена.', 'en' => 'Thank you, :name! Registration complete.'],
        'link_ask_phone' => ['uz' => 'Kabinetga kiritgan mobil raqamingizni pastdagi tugma orqali ulashing:', 'ru' => 'Поделитесь кнопкой ниже номером, который вы указали в кабинете:', 'en' => 'Use the button below to share the mobile number you entered in the cabinet:'],
        'link_done' => ['uz' => "Assalomu alaykum, :name! ✅ Hisobingiz Telegram'ga ulandi. Platforma xabarlari endi shu yerga keladi.", 'ru' => 'Здравствуйте, :name! ✅ Ваш аккаунт подключён к Telegram. Уведомления платформы будут приходить сюда.', 'en' => 'Hello, :name! ✅ Your account is connected to Telegram. Platform notifications will arrive here.'],
        'link_pending' => ['uz' => "Kompaniyangiz arizasi ko'rib chiqilmoqda. Natijasini shu yerda xabar qilamiz.", 'ru' => 'Заявка вашей компании на проверке. Сообщим о решении здесь.', 'en' => 'Your company application is under review. We will send the decision here.'],
        'link_company' => ['uz' => 'Endi kabinetga qayting va kompaniyangizni tekshiruvga yuboring.', 'ru' => 'Теперь вернитесь в кабинет и отправьте компанию на проверку.', 'en' => 'Now go back to the cabinet and send your company for approval.'],
        'link_mismatch' => ['uz' => "Bu raqam kabinetdagi raqamga mos kelmadi. Profilingizdagi raqamni tekshiring, so'ng QR-kodni qayta skanerlang.", 'ru' => 'Этот номер не совпадает с номером в кабинете. Проверьте номер в профиле и отсканируйте QR-код ещё раз.', 'en' => 'This number does not match the one in your cabinet. Check the number in your profile, then scan the QR code again.'],
        'link_expired' => ['uz' => 'Havola muddati tugagan. Kabinet sahifasini yangilang va QR-kodni qayta skanerlang.', 'ru' => 'Срок действия ссылки истёк. Обновите страницу кабинета и отсканируйте QR-код ещё раз.', 'en' => 'This link has expired. Refresh the cabinet page and scan the QR code again.'],
        'need_start' => ['uz' => "Ro'yxatdan o'tish uchun /start buyrug'ini yuboring.", 'ru' => 'Чтобы зарегистрироваться, отправьте /start.', 'en' => 'Send /start to register.'],
        'menu' => ['uz' => "Katalogni ko'rish uchun tugmani bosing. Savol yoki so'rovingiz bo'lsa shu yerga yozing — yordamchi javob beradi, kerak bo'lsa administratorga uzatadi.", 'ru' => 'Нажмите кнопку, чтобы открыть каталог. Вопросы пишите прямо сюда — помощник ответит, при необходимости передаст администратору.', 'en' => 'Tap the button to open the catalog. Write your questions here: the assistant answers and passes them to an administrator when needed.'],
        'menu_button' => ['uz' => '🛍 Katalogni ochish', 'ru' => '🛍 Открыть каталог', 'en' => '🛍 Open catalog'],
        'limit' => ['uz' => "Bugungi xabarlar limiti tugadi. Ertaga davom etamiz yoki dilerlar bilan bog'laning: :url", 'ru' => 'Лимит сообщений на сегодня исчерпан. Продолжим завтра, или свяжитесь с дилерами: :url', 'en' => "Today's message limit is reached. Continue tomorrow or contact dealers: :url"],
    ];

    private const LANG_BUTTONS = ["🇺🇿 O'zbekcha" => 'uz', '🇷🇺 Русский' => 'ru', '🇬🇧 English' => 'en'];

    private function t(string $key, string $lang, array $replace = []): string
    {
        $text = self::TEXT[$key][$lang] ?? self::TEXT[$key]['uz'];

        return strtr($text, collect($replace)->mapWithKeys(fn ($v, $k) => [":{$k}" => $v])->all());
    }

    /** @param string $payload deep-link payload: "c_<code>" comes from the site chat (see ChatWidget::telegramUrl). */
    private function handleStart(int $chatId, string $payload = ''): void
    {
        // "u_<code>": the QR code or button from the cabinet (see TelegramLink::urlFor).
        if (str_starts_with($payload, 'u_')) {
            $this->startAccountLink($chatId, TelegramLink::userByCode(substr($payload, 2)));

            return;
        }

        // "r_<token>": the buyer wants updates on a request sent from the site. The secret link is enough, no registration.
        if (str_starts_with($payload, 'r_') && $item = BuyerRequests::find(substr($payload, 2))) {
            $item->update(['telegram_chat_id' => (string) $chatId]);
            $this->bot->sendMessage($chatId, e(__('track.tg.connected', ['number' => $item->number()], $item->lang))."\n\n".$item->trackUrl());

            return;
        }

        $user = User::where('telegram_chat_id', $chatId)->first();

        if ($user) {
            $this->sendMenu($chatId, $user->lang ?: 'uz');
            $this->accountOffer->askPending($user);

            return;
        }

        // Known from the site chat: skip the questions, ask only for the one-tap phone share.
        // The phone typed on the site is unverified, so the chat is linked only after Telegram's contact.
        $customer = preg_match('/^c_[A-Za-z0-9]{24}$/', $payload)
            ? Customer::find(Cache::get('tg-link:'.substr($payload, 2)))
            : null;

        if ($customer) {
            $lang = in_array($customer->lang, ['uz', 'ru', 'en'], true) ? $customer->lang : 'uz';
            $this->putState($chatId, [
                'step' => 'phone', 'lang' => $lang, 'name' => $customer->first_name, 'surname' => $customer->last_name,
                'region_id' => $customer->region_id, 'country_id' => $customer->country_id,
            ]);

            $this->bot->requestContact($chatId, $this->t('ask_phone_known', $lang, ['name' => $customer->first_name]), $this->t('phone_button', $lang));

            return;
        }

        // New person: language → first name → last name → region → phone.
        $this->putState($chatId, ['step' => 'lang']);
        $this->bot->sendKeyboard($chatId, $this->t('choose_lang', 'uz'), [array_keys(self::LANG_BUTTONS)]);
    }

    /** Cabinet account: language → one-tap phone share, which must match the phone in the cabinet. */
    private function startAccountLink(int $chatId, ?User $account): void
    {
        if (! $account) {
            $this->bot->sendMessage($chatId, implode("\n\n", self::TEXT['link_expired']));

            return;
        }

        $this->putState($chatId, ['step' => 'lang', 'account_id' => $account->id]);
        $this->bot->sendKeyboard($chatId, $this->t('choose_lang', 'uz'), [array_keys(self::LANG_BUTTONS)]);
    }

    private function finishAccountLink(int $chatId, User $account, string $phone, string $lang): void
    {
        Cache::forget($this->registrationKey($chatId));

        if (! TelegramLink::samePhone($account, $phone)) {
            $this->bot->removeKeyboard($chatId, $this->t('link_mismatch', $lang));

            return;
        }

        TelegramLink::connect($account, $chatId, $lang);

        $text = $this->t('link_done', $lang, ['name' => e(trim("{$account->name} {$account->last_name}"))]);
        if ($account->isOwner() && $account->company?->isPending()) {
            $text .= "\n\n".$this->t('link_pending', $lang);
        } elseif ($account->isOwner() && ! $account->company) {
            $text .= "\n\n".$this->t('link_company', $lang);
        }
        $this->bot->removeKeyboard($chatId, $text);
    }

    private function handleText(int $chatId, string $text): void
    {
        $state = Cache::get($this->registrationKey($chatId));

        if ($state) {
            $this->handleRegistrationStep($chatId, $state, trim($text));

            return;
        }

        if ($this->rateDialog->text($chatId, $text)) {
            return;
        }

        $user = User::where('telegram_chat_id', $chatId)->first();

        if (!$user) {
            $this->bot->sendMessage($chatId, $this->t('need_start', 'uz'));

            return;
        }

        $message = ClientMessage::create([
            'user_id' => $user->id,
            'sender'  => 'client',
            'body'    => mb_substr($text, 0, 2000),
        ]);

        // Same daily cap as the site chat; the message is still saved for the admin inbox.
        $dayKey = 'chatbot-day:tg'.$user->id;
        if (RateLimiter::tooManyAttempts($dayKey, max(1, (int) (AiSetting::current()->customer_daily_messages ?? 30)))) {
            $this->bot->sendMessage($chatId, $this->t('limit', $user->lang ?: 'uz', ['url' => route('partners.index')]));

            return;
        }
        RateLimiter::hit($dayKey, 86400);

        // An admin is talking to this client right now — stay quiet and let the human answer.
        // The admins themselves always get an answer: nobody else is talking to them.
        $adminActive = ! $user->isAdmin() && ClientMessage::where('user_id', $user->id)
            ->where('sender', 'admin')
            ->where('created_at', '>=', now()->subMinutes(self::ADMIN_TAKEOVER_MINUTES))
            ->exists();

        if (!$adminActive) {
            AnswerTelegramMessage::dispatchSync($user, $message);
        }
    }

    private function handleRegistrationStep(int $chatId, array $state, string $text): void
    {
        $lang = $state['lang'] ?? 'uz';

        if ($text === '') {
            $this->bot->sendMessage($chatId, $this->t('enter_text', $lang));

            return;
        }

        switch ($state['step']) {
            case 'lang':
                $chosen = self::LANG_BUTTONS[$text] ?? (in_array(mb_strtolower($text), ['uz', 'ru', 'en'], true) ? mb_strtolower($text) : null);
                if (! $chosen) {
                    $this->bot->sendKeyboard($chatId, $this->t('choose_lang', 'uz'), [array_keys(self::LANG_BUTTONS)]);

                    return;
                }
                if (isset($state['account_id'])) {
                    $this->putState($chatId, [...$state, 'step' => 'phone', 'lang' => $chosen]);
                    $this->bot->requestContact($chatId, $this->t('link_ask_phone', $chosen), $this->t('phone_button', $chosen));

                    return;
                }
                $this->putState($chatId, ['step' => 'name', 'lang' => $chosen]);
                $this->bot->removeKeyboard($chatId, $this->t('ask_name', $chosen));

                return;

            case 'name':
                $this->putState($chatId, [...$state, 'step' => 'surname', 'name' => mb_substr(strip_tags($text), 0, 100)]);
                $this->bot->sendMessage($chatId, $this->t('ask_surname', $lang));

                return;

            case 'surname':
                $this->putState($chatId, [...$state, 'step' => 'region', 'surname' => mb_substr(strip_tags($text), 0, 100)]);
                $this->askRegion($chatId, $lang);

                return;

            case 'region':
                if ($text === $this->t('other_country', $lang)) {
                    $this->putState($chatId, [...$state, 'step' => 'phone', 'region_id' => null, 'country_id' => null]);
                } else {
                    $region = collect($this->uzRegions($lang))->first(fn ($name) => mb_strtolower($name) === mb_strtolower($text));
                    if ($region === null) {
                        $this->askRegion($chatId, $lang, $this->t('pick_region', $lang));

                        return;
                    }
                    $this->putState($chatId, [...$state, 'step' => 'phone',
                        'region_id' => array_search($region, $this->uzRegions($lang), true),
                        'country_id' => Country::where('code', 'UZ')->value('id')]);
                }
                $this->bot->requestContact($chatId, $this->t('ask_phone', $lang), $this->t('phone_button', $lang));

                return;

            default: // 'phone' — waiting on the contact button, not free text
                $this->bot->requestContact($chatId, $this->t('phone_only_button', $lang), $this->t('phone_button', $lang));
        }
    }

    /** @return array<int, string> region id => name in the given language (Uzbekistan only) */
    private function uzRegions(string $lang): array
    {
        return Cache::remember("tg_regions_{$lang}", 3600, fn () => Region::query()
            ->whereHas('country', fn ($q) => $q->where('code', 'UZ'))
            ->with(['translations' => fn ($q) => $q->whereIn('lang', [$lang, 'uz'])])
            ->get()
            ->mapWithKeys(fn ($r) => [$r->id => ($r->translations->firstWhere('lang', $lang) ?? $r->translations->firstWhere('lang', 'uz'))?->name ?? "#{$r->id}"])
            ->sort()
            ->all());
    }

    private function askRegion(int $chatId, string $lang, ?string $text = null): void
    {
        $rows = array_chunk(array_values($this->uzRegions($lang)), 2);
        $rows[] = [$this->t('other_country', $lang)];

        $this->bot->sendKeyboard($chatId, $text ?? $this->t('ask_region', $lang), $rows);
    }

    private function putState(int $chatId, array $state): void
    {
        Cache::put($this->registrationKey($chatId), $state, now()->addMinutes(self::REGISTRATION_TTL_MINUTES));
    }

    private function handleContact(int $chatId, int $fromId, array $contact): void
    {
        $state = Cache::get($this->registrationKey($chatId), []);
        $lang = $state['lang'] ?? 'uz';

        // Only accept a contact the user shared about themselves — Telegram lets
        // a user forward someone else's saved contact, which must not link that
        // stranger's phone number to this chat.
        if ((int) ($contact['user_id'] ?? 0) !== $fromId) {
            $this->bot->sendMessage($chatId, $this->t('own_phone_only', $lang));

            return;
        }

        $phone = $this->normalizePhone($contact['phone_number']);

        // From the cabinet's QR code, or a dealer who opened the bot without it: Telegram has just
        // confirmed the number, so connect that account instead of creating a second, buyer one.
        $account = isset($state['account_id'])
            ? User::find($state['account_id'])
            : User::where('phone', $phone)->whereIn('role', ['owner', 'user'])->latest()->first();
        if ($account) {
            $this->finishAccountLink($chatId, $account, $phone, $state['lang'] ?? ($account->lang ?: 'uz'));

            return;
        }

        $user  = User::firstOrNew(['phone' => $phone]);
        $name  = $state['name'] ?? ($contact['first_name'] ?? 'Telegram');
        $surname = $state['surname'] ?? ($contact['last_name'] ?? null);

        if (!$user->exists) {
            $user->fill([
                'name'      => $name,
                'last_name' => $surname,
                'role'      => 'client',
                'lang'      => $lang,
                'phone'     => $phone,
                'email'     => "tg{$fromId}@telegram.xprinter.uz",
                'password'  => Str::random(40),
            ]);
        }

        $user->telegram_chat_id = (string) $chatId;
        $user->save();

        // Telegram proved this phone: one customer row per phone, verified and reachable here.
        $customer = Customer::firstOrNew(['phone' => $phone]);
        if (! $customer->exists) {
            $customer->fill(['source' => 'telegram', 'first_name' => $name, 'last_name' => $surname]);
        }
        $customer->fill(array_filter([
            'region_id' => $state['region_id'] ?? null,
            'country_id' => $state['country_id'] ?? null,
        ]) + [
            'lang' => $lang,
            'telegram_chat_id' => (string) $chatId,
            'phone_verified' => true,
            'consent_at' => $customer->consent_at ?? now(),
            'last_seen_at' => now(),
        ])->save();

        Cache::forget($this->registrationKey($chatId));

        $this->bot->removeKeyboard($chatId, $this->t('done', $lang, ['name' => $user->name]));
        $this->sendMenu($chatId, $user->lang ?: $lang);
    }

    private function sendMenu(int $chatId, string $lang = 'uz'): void
    {
        $this->bot->sendWebAppButton($chatId, $this->t('menu', $lang), $this->t('menu_button', $lang), route('telegram.app', ['lang' => $lang]));
    }

    private function registrationKey(int $chatId): string
    {
        return "tg_registration:{$chatId}";
    }

    private function normalizePhone(string $phone): string
    {
        return '+' . ltrim(preg_replace('/\D/', '', $phone), '+');
    }

    private function hasValidSecret(Request $request): bool
    {
        $expected = config('services.telegram.webhook_secret');

        // Fail closed: without a secret anyone could post fake updates (e.g. a forged contact
        // that links someone's phone to the attacker's chat). Only local/testing may skip it.
        if (!$expected) {
            return app()->environment('local', 'testing');
        }

        return hash_equals($expected, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'));
    }
}
