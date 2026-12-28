<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The super admin gives dealer statuses now, not the producer. Texts changed by hand in /admin/translations stay. */
return new class extends Migration
{
    private const TEXTS = [
        'benefit4_text' => [
            ['Vakolatli hamkor va distribyutor maqomini Xprinter vakili beradi.', 'Vakolatli hamkor va distribyutor maqomini platforma administratori beradi.'],
            ['присваивает представитель Xprinter.', 'присваивает администратор платформы.'],
            ['is granted by the Xprinter representative.', 'is granted by the platform administrator.'],
        ],
        'producer_welcome_text' => [
            ["seriya raqamlari va avtorizatsiya holatlari.", "seriya raqamlari va platforma bilan aloqa."],
            ['серийные номера и статусы авторизации.', 'серийные номера и связь с платформой.'],
            ['serial numbers and authorization statuses.', 'serial numbers and messages to the platform.'],
        ],
        'producer_dashboard_text' => [
            ['Dilerlar soni, turlari va seriya', 'Dilerlar soni, viloyatlar va seriya'],
            ['Количество и типы дилеров, статистика', 'Количество дилеров по регионам, статистика'],
            ['Dealer counts and types, serial', 'Dealer counts by region, serial'],
        ],
    ];

    public function up(): void
    {
        foreach (self::TEXTS as $key => $pairs) {
            foreach (DB::table('ui_translations')->where('key', $key)->get(['id', 'value']) as $row) {
                $new = str_replace(array_column($pairs, 0), array_column($pairs, 1), $row->value);
                if ($new !== $row->value) {
                    DB::table('ui_translations')->where('id', $row->id)->update(['value' => $new]);
                }
            }
        }
    }

    public function down(): void {}
};
