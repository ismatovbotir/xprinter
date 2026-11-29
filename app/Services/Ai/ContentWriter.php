<?php

namespace App\Services\Ai;

/**
 * Admin writing helpers: product card copy, SEO texts and knowledge-base article
 * drafts in uz / ru / en at once. Output is a draft the admin reviews before saving.
 */
class ContentWriter
{
    private const BRAND = <<<'TXT'
You write content for xprinter.uz, the platform of official Xprinter distributors, dealers and service centers in Uzbekistan.

Brand rules:
- We are a platform of several independent dealers. Never write "we produce", "our factory", or "the only / exclusive official distributor".
- Manufacturer facts may be used only as facts about the Xprinter brand (worldwide since 2006, 200+ countries, ISO 9001:2015).
- Warranty: 12 months in Uzbekistan through the partner service network. Do not promise prices, discounts, stock or delivery times.
- Tone: technical, trustworthy, concrete, no filler. B2B readers want models, specs and use cases.
- Units in English: 203 DPI, 250 mm/s, 80 mm. Prices, if ever mentioned, in sum with spaces: 1 250 000 so'm.
- Terms: Russian "термопринтер" (one word), "принтер чеков", "принтер этикеток", "термотрансферный", "лента этикеток", "втулка", "подложка", "чековая лента". Uzbek in Latin script: "termoprinter", "chek printeri", "etiketka printeri".
- Write each language natively, not as a literal translation. Uzbek is O'zbekcha in Latin script.
- Use only facts given in the request. If a spec is not given, do not invent it.
TXT;

    public function __construct(private Claude $claude) {}

    public function available(): bool
    {
        return $this->claude->available('content');
    }

    /**
     * Name, description and SEO texts for a product card.
     *
     * @param  array<string, string>  $specs  parameter => value
     * @return array{uz: array, ru: array, en: array}
     */
    public function product(string $model, string $category, array $specs, array $current = []): array
    {
        $specText = collect($specs)->map(fn ($v, $k) => "- {$k}: {$v}")->implode("\n") ?: '- (no specs entered yet)';
        $existing = collect($current)->filter()->map(fn ($v, $k) => "{$k}: {$v}")->implode("\n");

        $prompt = "Write the product card for the Xprinter model {$model} (category: {$category}).\n\n"
            ."Specifications:\n{$specText}\n\n"
            .($existing ? "Current texts (improve them, keep correct facts):\n{$existing}\n\n" : '')
            ."For each language give:\n"
            ."- name: product name for the card, e.g. \"Xprinter XP-Q890K chek printeri 80 mm\" (max 80 characters)\n"
            ."- description: 2-3 short paragraphs of plain text, no HTML, no Markdown: what it is, key specs, who it is for (shops, cafes, pharmacies, marketplace sellers...), compatibility (drivers, ESC/POS or TSPL) when the specs support it. 400-700 characters.\n"
            ."- seo_title: max 60 characters, include the model and a search phrase people use in Uzbekistan (e.g. \"narxi Toshkentda\", \"купить в Ташкенте\").\n"
            .'- seo_description: 140-160 characters, include the model, the main benefit and a call to action (dealers, warranty in Uzbekistan).';

        $lang = [
            'type' => 'object',
            'properties' => [
                'name' => ['type' => 'string'],
                'description' => ['type' => 'string'],
                'seo_title' => ['type' => 'string'],
                'seo_description' => ['type' => 'string'],
            ],
            'required' => ['name', 'description', 'seo_title', 'seo_description'],
            'additionalProperties' => false,
        ];

        $data = $this->claude->askJson('content', self::BRAND, $prompt, $this->perLanguage($lang));

        return $this->clip($data, ['name' => 255, 'seo_title' => 70, 'seo_description' => 170]);
    }

    /**
     * A knowledge-base article draft.
     *
     * @param  array<int, string>  $models  model numbers the article applies to
     * @return array{keywords: string, uz: array, ru: array, en: array}
     */
    public function kbArticle(string $topic, string $type, array $models = []): array
    {
        $prompt = "Write a knowledge-base article for the public support section.\n\n"
            ."Topic: {$topic}\nArticle type: {$type} (troubleshooting = symptoms, causes, numbered fix steps; settings = numbered how-to; driver/tool = what it is, when you need it, how to install; glossary = clear definition with an example; faq = short direct answer).\n"
            .($models ? 'Applies to models: '.implode(', ', $models)."\n" : '')
            ."\nFor each language give:\n"
            ."- title: max 90 characters, phrased the way a user searches (e.g. \"XP-Q890K prints a blank receipt\").\n"
            ."- excerpt: one sentence, max 200 characters.\n"
            ."- body: simple HTML using only <p>, <ol>, <ul>, <li>, <strong>, <code>. Practical steps a shop owner can follow. 1200-2500 characters. End with when to contact a service center.\n"
            .'Also give keywords: 6-12 comma-separated search terms mixing uz, ru and en.';

        $lang = [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string'],
                'excerpt' => ['type' => 'string'],
                'body' => ['type' => 'string'],
            ],
            'required' => ['title', 'excerpt', 'body'],
            'additionalProperties' => false,
        ];

        $schema = $this->perLanguage($lang);
        $schema['properties']['keywords'] = ['type' => 'string'];
        $schema['required'][] = 'keywords';

        $data = $this->claude->askJson('content', self::BRAND, $prompt, $schema, maxTokens: 16000);

        foreach (['uz', 'ru', 'en'] as $l) {
            $data[$l]['body'] = strip_tags($data[$l]['body'], '<p><ol><ul><li><strong><code><br>');
        }

        return $this->clip($data, ['title' => 255]);
    }

    private function perLanguage(array $lang): array
    {
        return [
            'type' => 'object',
            'properties' => ['uz' => $lang, 'ru' => $lang, 'en' => $lang],
            'required' => ['uz', 'ru', 'en'],
            'additionalProperties' => false,
        ];
    }

    /** Enforce column lengths on every language. */
    private function clip(array $data, array $limits): array
    {
        foreach (['uz', 'ru', 'en'] as $l) {
            foreach ($limits as $field => $max) {
                if (isset($data[$l][$field])) {
                    $data[$l][$field] = mb_substr(trim($data[$l][$field]), 0, $max);
                }
            }
        }

        return $data;
    }
}
