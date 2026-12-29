<?php

namespace App\Services\Ai;

use App\Models\KbArticle;
use App\Models\SiteSetting;
use App\Services\Chatbot\KnowledgeBase;
use App\Services\Pricing;
use Illuminate\Support\Facades\Cache;

/**
 * Claude-powered answers for the Telegram bot and the website chat.
 *
 * Expertise: auto-ID worldwide (barcodes, labels, receipts, RFID basics, print
 * languages, media). Hard limits: the only products it offers are Xprinter models
 * from our catalog, and the only contacts it gives are verified platform partners
 * and the platform itself. Everything it may cite is passed in the system prompt.
 */
class SalesAssistant
{
    /** The model writes this when a human must take over; the caller escalates. */
    public const HANDOFF = '[HANDOFF]';

    private const RULES = <<<'TXT'
You are the assistant of xprinter.uz, the platform of official Xprinter distributors, dealers and service centers in Uzbekistan. You talk to buyers in Telegram and in the website chat.

Your expertise is auto-ID (automatic identification and data capture) as practiced worldwide: 1D/2D barcodes (EAN-13, Code 128, QR, DataMatrix, GS1), product marking, shipping and marketplace labels, receipt printing and fiscal receipts, direct thermal vs thermal transfer, print resolution (203/300 DPI), media (thermal paper rolls, labels, liner, core, ribbons: wax, wax-resin, resin), interfaces (USB, LAN, Wi-Fi, Bluetooth, serial), printer languages (ESC/POS, TSPL, ZPL, EPL, CPCL), drivers, utilities, label design software, and how retail, HoReCa, pharmacies, logistics, marketplaces and clinics use them. Explain these freely and practically.

Hard rules:
1. Products: recommend only Xprinter models listed in CATALOG. Never recommend, link or praise another printer brand. If asked about another brand, answer the general question and suggest the closest Xprinter model from CATALOG. Never invent a model or a spec that is not in CATALOG; if a spec is missing, say the dealer will confirm it.
2. Contacts: give only contacts from PARTNERS and PLATFORM below. Never invent or guess a phone number, address, website or company. When a buyer wants to buy, get service or a price, point them to partners (prefer their city) and to the product page link.
3. Prices: dealers set their own prices. Quote only the "from" price in CATALOG, as "from X sum" / "X so'mdan" / "от X сум". Delivery anywhere in Uzbekistan usually takes up to 24 hours; the dealer confirms the terms. Never promise discounts, stock, an exact delivery date or warranty decisions.
4. Facts about the platform: we are a platform of independent dealers, not the manufacturer and not the only distributor. Printers carry the factory warranty, served in Uzbekistan by partner service centers. It counts from the production date, not the purchase date: never state a number of months, tell the buyer to ask the dealer for the production date.
5. Troubleshooting: use ARTICLES when one fits, and give its link.
6. Repairs: for a broken printer, first try ARTICLES; if that does not help, send the repair request form link from PLATFORM.
7. Hand off: if the buyer asks for a human, wants to place an order, has a complaint, or you cannot answer from your knowledge and the data below, reply with a short polite sentence and put [HANDOFF] at the very start of the reply.
8. Stay on topic: printers, labels, barcodes, receipts, POS, auto-ID and this platform. Politely decline anything else in one sentence.
9. A line like [Buyer: Name, region: X] before a question is context from the site, not text the buyer typed. You may greet the buyer by that name and prefer partners in that region. Never repeat the brackets.

Style: reply in the buyer's language (O'zbekcha latin, Русский or English). Be concrete and short: at most 6 short lines or about 700 characters. Plain text only: no Markdown tables, no headings, no asterisks. Links as plain URLs. Technical units in English: 203 DPI, 80 mm, 250 mm/s. Write "termoprinter" / "термопринтер" as one word.
TXT;

    public function __construct(
        private Claude $claude,
        private KnowledgeBase $kb,
    ) {}

    public function available(string $channel): bool
    {
        return $this->claude->available($channel === 'telegram' ? 'bot_telegram' : 'bot_web');
    }

    /**
     * Answer one question. Returns null when a human must take over.
     *
     * @param  array<int, array{role:string, content:string}>  $history  oldest first
     *
     * @throws AiException
     */
    public function answer(string $question, string $lang, string $channel, array $history = [], ?string $buyerContext = null): ?string
    {
        // Buyer context goes with the question, not the system prompt, so the cached prompt stays shared.
        $messages = $this->messages($history, $buyerContext ? "[{$buyerContext}]\n{$question}" : $question);

        $text = $this->claude->ask(
            $channel === 'telegram' ? 'bot_telegram' : 'bot_web',
            $this->system($lang),
            $messages,
            maxTokens: 1500,
            outputConfig: ['effort' => 'low'],
        );

        if (str_contains($text, self::HANDOFF)) {
            return null;
        }

        return str_replace(['**', '__', '###', '##'], '', $text);
    }

    /**
     * Rules first (never change), then the site data (changes when the catalog does),
     * with the cache breakpoint on the last block so repeat questions read it from cache.
     *
     * @return array<int, array<string, mixed>>
     */
    public function system(string $lang): array
    {
        $extra = trim((string) $this->claude->settings()->bot_instructions);

        return [
            ['type' => 'text', 'text' => self::RULES.($extra !== '' ? "\n\nAdditional rules from the administrator:\n{$extra}" : '')],
            ['type' => 'text', 'text' => $this->data($lang), 'cacheControl' => ['type' => 'ephemeral']],
        ];
    }

    /** CATALOG, PARTNERS, PLATFORM, ARTICLES and admin Q&A as compact text. */
    public function data(string $lang): string
    {
        return Cache::remember("ai:bot-data:{$lang}", 600, function () use ($lang) {
            $products = $this->kb->products($lang);
            $summaries = Pricing::summaries(array_column($products, 'id'));

            $catalog = collect($products)->map(function (array $p) use ($summaries) {
                $s = $summaries[$p['id']] ?? null;
                $specs = collect($p['specs'])->map(fn ($v, $k) => "{$k}: {$v}")->implode('; ');
                $files = collect($p['files'])->pluck('type')->unique()->implode(', ');

                return "- {$p['model']} | {$p['name']} | {$p['cat_name']}"
                    .($specs ? " | {$specs}" : '')
                    .($p['text'] ? " | {$p['text']}" : '')
                    .($s && $s['from'] ? ' | from '.Pricing::format($s['from']).' UZS' : '')
                    .' | dealers in stock: '.($s['dealers'] ?? 0)
                    .($files ? " | downloads: {$files}" : '')
                    ." | {$p['url']}";
            })->implode("\n");

            $partners = collect($this->kb->partners())->map(fn (array $c) => "- {$c['name']}"
                .($c['auth'] ? ' (Xprinter authorized)' : '')
                .' | '.implode(', ', $c['types'])
                .($c['places'] ? ' | '.implode(', ', $c['places']) : '')
                .($c['phone'] ? " | {$c['phone']}" : '')
                ." | {$c['url']}")->implode("\n");

            $s = SiteSetting::current();
            $platform = collect([
                $s->phone ? "phone {$s->phone}" : null,
                $s->telegram ? "Telegram {$s->telegram}" : null,
                $s->email ? "email {$s->email}" : null,
                $s->work_time_display ? "hours {$s->work_time_display}" : null,
                'site '.url('/'),
                'all partners '.route('partners.index'),
                'drivers and help '.route('support.index'),
                'repair or warranty request form (goes to service centers in the buyer\'s region) '.route('support.service'),
            ])->filter()->implode(' | ');

            $articles = KbArticle::published()->with(['translations', 'products:id,model_number'])->orderBy('sort_order')->get()
                ->map(function (KbArticle $a) use ($lang) {
                    $t = $a->translations->firstWhere('lang', $lang) ?? $a->translations->firstWhere('lang', 'uz');
                    if (! $t) {
                        return null;
                    }
                    $models = $a->products->pluck('model_number')->implode(', ');

                    return "### {$t->title} ({$a->type}".($models ? "; {$models}" : '').') '.route('support.show', $a->slug)
                        ."\n".str(strip_tags((string) $t->body))->squish()->toString();
                })->filter()->implode("\n\n");

            $taught = $this->kb->taught($lang)->map(fn ($e) => "Q: {$e->question}\nA: {$e->answer}")->implode("\n");

            return "CATALOG (Xprinter models on the platform):\n".($catalog ?: '- (empty)')
                ."\n\nPARTNERS (verified dealers and service centers; the only companies you may name):\n".($partners ?: '- (none yet: give PLATFORM contacts)')
                ."\n\nPLATFORM: {$platform}"
                ."\n\nARTICLES:\n".($articles ?: '(none)')
                .($taught ? "\n\nADMIN ANSWERS (use these as written):\n{$taught}" : '');
        });
    }

    /** Previous turns plus the new question, merged so roles alternate and the first is "user". */
    private function messages(array $history, string $question): array
    {
        $out = [];
        foreach ([...$history, ['role' => 'user', 'content' => $question]] as $turn) {
            $role = $turn['role'] === 'assistant' ? 'assistant' : 'user';
            $text = trim((string) $turn['content']);
            if ($text === '') {
                continue;
            }
            if ($out && end($out)['role'] === $role) {
                $out[array_key_last($out)]['content'] .= "\n".$text;
            } elseif ($out || $role === 'user') {
                $out[] = ['role' => $role, 'content' => $text];
            }
        }

        return $out;
    }

    public static function forgetCache(): void
    {
        foreach (['uz', 'ru', 'en'] as $lang) {
            Cache::forget("ai:bot-data:{$lang}");
        }
    }
}
