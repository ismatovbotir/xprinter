<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The warranty is the factory's and counts from the production date, so nothing on the site may
 * promise "12 months". Published partnership terms are not touched: dealers accepted that text,
 * the admin publishes a new version instead.
 */
return new class extends Migration
{
    private const TEXTS = [
        '12 oy kafolat, butun mamlakat' => 'Zavod kafolati, butun mamlakat',
        'Гарантия 12 месяцев, доставка' => 'Заводская гарантия, доставка',
        '12-month warranty, nationwide' => 'Factory warranty, nationwide',
        '12 oy rasmiy kafolat' => 'Zavod kafolati',
        '12 месяцев официальной гарантии' => 'Заводская гарантия',
        '12-month official warranty' => 'Factory warranty',
        '12 oy kafolat va servis' => 'Zavod kafolati va servis',
        'Гарантия и сервис 12 месяцев' => 'Заводская гарантия и сервис',
        '12-month warranty & service' => 'Factory warranty & service',
        'Kafolat 12 oy — O\'zbekiston bo\'ylab.' => 'Zavod kafolati O\'zbekiston bo\'ylab amal qiladi.',
        'Гарантия 12 месяцев — по всему Узбекистану.' => 'Заводская гарантия действует по всему Узбекистану.',
        '12-month warranty across Uzbekistan.' => 'The factory warranty is valid across Uzbekistan.',
        'Kafolat 12 oy, sotib olingan sanadan; kafolat holatini servis markazi chek bo\'yicha aniqlaydi.' => 'Zavod kafolati printer ishlab chiqarilgan sanadan hisoblanadi; amal qilishini servis markazi seriya raqami bo\'yicha tekshiradi.',
        'Гарантия 12 месяцев с даты покупки; гарантийность определяет сервис-центр по чеку.' => 'Заводская гарантия считается с даты производства принтера; действует ли она, сервис-центр проверит по серийному номеру.',
        'Warranty is 12 months from purchase; the service center decides it from the receipt.' => 'The factory warranty counts from the printer\'s production date; the service center checks it by serial number.',
        'Chek yoki hisob-fakturani tayyorlab qo\'ying: kafolat shunga qarab aniqlanadi.' => 'Chek yoki hisob-faktura bo\'lsa, tayyorlab qo\'ying: printer qayerdan olingani shundan ko\'rinadi.',
        'Подготовьте чек или счёт-фактуру: по ним определяется гарантия.' => 'Если есть чек или счёт-фактура, подготовьте их: по ним видно, где куплен принтер.',
        'Have the receipt or invoice ready: it decides the warranty.' => 'If you have a receipt or invoice, keep it ready: it shows where the printer was bought.',
        'Rasmiy kafolat O\'zbekistonda' => 'Kafolat, ishlab chiqarilgan sanadan',
        'Официальная гарантия в Узбекистане' => 'Гарантия, с даты производства',
        'Official warranty in Uzbekistan' => 'Warranty, from the production date',
        'murojaat qiling; kafolat 12 oy.' => 'murojaat qiling; zavod kafolati amal qilishini ham tekshirib beradi.',
        '; гарантия 12 месяцев.</p>' => '; там же проверят, действует ли заводская гарантия.</p>',
        '; warranty is 12 months.</p>' => '; they will also check whether the factory warranty still applies.</p>',
        'Servis markazi</a>, kafolat 12 oy.' => 'Servis markaziga</a> murojaat qiling, zavod kafolati amal qilishini ham tekshirib beradi.',
        ', гарантия 12 месяцев.</p>' => ': там же проверят, действует ли заводская гарантия.</p>',
        ', 12-month warranty.</p>' => ': they will also check whether the factory warranty still applies.</p>',
        'printerlariga O\'zbekistonda 12 oy kafolat.' => 'printerlariga O\'zbekistonda zavod kafolati amal qiladi.',
        'действует гарантия 12 месяцев в Узбекистане.' => 'в Узбекистане действует заводская гарантия.',
        'carry a 12-month warranty in Uzbekistan.' => 'carry the factory warranty in Uzbekistan.',
        'Muddat: <strong>12 oy</strong> sotib olingan kundan.' => 'Zavod kafolati printer <strong>ishlab chiqarilgan sanadan</strong> hisoblanadi, sotib olingan kundan emas. Xariddan oldin dilerdan ishlab chiqarilgan sanani so\'rang.',
        'Срок: <strong>12 месяцев</strong> с даты покупки.' => 'Заводская гарантия считается <strong>с даты производства</strong> принтера, а не с даты покупки. Перед покупкой уточните у дилера дату производства.',
        'Term: <strong>12 months</strong> from purchase.' => 'The factory warranty counts <strong>from the printer\'s production date</strong>, not from the purchase date. Ask the dealer for the production date before you buy.',
        'kafolat, гарантия 12 месяцев, warranty' => 'kafolat, zavod kafolati, заводская гарантия, гарантия, factory warranty',
        'O\'zbekiston hududida 12 oylik kafolat beriladi.' => 'O\'zbekiston hududida zavod kafolati beriladi; u ishlab chiqarilgan sanadan hisoblanadi.',
        'действует гарантия 12 месяцев на территории Республики Узбекистан.' => 'действует заводская гарантия на территории Республики Узбекистан; она считается с даты производства.',
        'carry a 12-month warranty within the Republic of Uzbekistan.' => 'carry the factory warranty within the Republic of Uzbekistan; it counts from the production date.',
    ];

    public function up(): void
    {
        $this->rewrite('ui_translations', ['value']);
        $this->rewrite('kb_article_translations', ['title', 'excerpt', 'body']);
        $this->rewrite('kb_articles', ['keywords']);
        $this->rewrite('chatbot_knowledge', ['answer']);
        $this->rewrite('home_contents', ['hero_subtitle', 'about_title', 'about_subtitle']);
        $this->rewrite('partner_term_translations', ['body'],
            DB::table('partner_terms')->whereNull('published_at')->pluck('id')->all());

        foreach (['uz' => ['12 oy', 'Zavod kafolati'], 'ru' => ['12 мес.', 'Заводская'], 'en' => ['12 mo.', 'Factory warranty']] as $lang => [$old, $new]) {
            DB::table('ui_translations')->where(['group' => 'product', 'key' => 'warranty_val', 'lang' => $lang, 'value' => $old])->update(['value' => $new]);
        }
        DB::table('ui_translations')->where(['group' => 'home', 'key' => 'stat_warranty'])->delete();

        // Badges, cards and numbers the admin typed for the home page are kept as JSON.
        foreach (DB::table('home_contents')->get(['id', 'hero_badges', 'about_cards', 'stats']) as $row) {
            $stats = collect(json_decode($row->stats ?: '[]', true))->map(fn ($s) => trim((string) ($s['value'] ?? '')) === '12'
                && preg_match('/kafolat|гаранти|warrant/iu', (string) ($s['label'] ?? '')) ? ['value' => '', 'suffix' => '', 'label' => ''] : $s)->all();
            $new = ['stats' => $stats];
            foreach (['hero_badges', 'about_cards'] as $column) {
                $new[$column] = json_decode($row->$column ?: '[]', true);
                array_walk_recursive($new[$column], function (&$v) {
                    $v = is_string($v) ? strtr($v, self::TEXTS) : $v;
                });
            }
            DB::table('home_contents')->where('id', $row->id)->update(array_map(fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE), $new));
        }
    }

    private function rewrite(string $table, array $columns, ?array $termIds = null): void
    {
        $rows = DB::table($table)->when($termIds !== null, fn ($q) => $q->whereIn('partner_term_id', $termIds))->get(['id', ...$columns]);
        foreach ($rows as $row) {
            $new = [];
            foreach ($columns as $column) {
                $text = strtr((string) $row->$column, self::TEXTS);
                if ($text !== (string) $row->$column) {
                    $new[$column] = $text;
                }
            }
            if ($new) {
                DB::table($table)->where('id', $row->id)->update($new);
            }
        }
    }

    public function down(): void
    {
        // The old wording promised a wrong warranty period.
    }
};
