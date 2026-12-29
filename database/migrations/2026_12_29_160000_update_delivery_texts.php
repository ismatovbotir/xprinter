<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Delivery is within 24 hours everywhere in Uzbekistan, not only in Tashkent. Texts changed by hand in /admin/translations stay. */
return new class extends Migration
{
    private const TEXTS = [
        'badge_delivery' => [
            ['24 soat ichida yetkazib berish', 'O\'zbekiston bo\'ylab 24 soatda yetkazib berish'],
            ['Доставка в течение 24 часов', 'Доставка по Узбекистану за 24 часа'],
            ['Delivery within 24 hours', 'Delivery across Uzbekistan within 24 hours'],
        ],
        'stat_delivery' => [
            ['Toshkentda yetkazib berish', 'O\'zbekiston bo\'ylab yetkazib berish'],
            ['Доставка по Ташкенту', 'Доставка по Узбекистану'],
            ['Delivery in Tashkent', 'Delivery across Uzbekistan'],
        ],
        'card3_text' => [
            ['Toshkentda 24 soat ichida, regionlarga 3–7 kun ichida — sizga eng yaqin distribyutor orqali yetkazib beriladi.', 'O\'zbekistonning istalgan hududiga 24 soat ichida, sizga eng yaqin diler orqali.'],
            ['В Ташкенте — за 24 часа, в регионы — за 3–7 дней, через ближайшего к вам дистрибьютора.', 'За 24 часа в любой регион Узбекистана, через ближайшего к вам дилера.'],
            ['Within 24 hours in Tashkent, 3–7 days to the regions — delivered via the distributor closest to you.', 'Within 24 hours to any region of Uzbekistan, from the dealer closest to you.'],
        ],
        'delivery_val' => [
            ['1 kun', '24 soat'],
            ['1 день', '24 часа'],
            ['1 day', '24 hours'],
        ],
        'delivery_label' => [
            ['Toshkent bo\'yicha yetkazish', 'O\'zbekiston bo\'ylab yetkazish'],
            ['Доставка по Ташкенту', 'Доставка по Узбекистану'],
            ['Delivery in Tashkent', 'Delivery across Uzbekistan'],
        ],
    ];

    public function up(): void
    {
        foreach (self::TEXTS as $key => $pairs) {
            foreach ($pairs as [$old, $new]) {
                DB::table('ui_translations')->where('key', $key)->where('value', $old)->update(['value' => $new]);
            }
        }

        Cache::forget('ui_translations');
    }

    public function down(): void {}
};
