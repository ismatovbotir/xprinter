<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Only "with VAT" is ever shown; texts edited by an admin are left alone. */
return new class extends Migration
{
    private const HELP = [
        'NDS (QQS) holatingizga qarab, mahsulot narxlari QQS bilan yoki QQSsiz ko\'rsatiladi.'
            => 'Admin NDS (QQS) holatingizni tasdiqlagach, mahsulot narxlari QQS bilan ko\'rsatiladi.',
        'В зависимости от статуса плательщика НДС цены товаров показываются с НДС или без.'
            => 'После того как администратор подтвердит статус плательщика НДС, цены товаров показываются с НДС.',
        'Depending on your VAT payer status, product prices are shown with or without VAT.'
            => 'Once an admin confirms your VAT payer status, product prices are shown with VAT.',
    ];

    public function up(): void
    {
        DB::table('ui_translations')->where('group', 'offers')->where('key', 'without_vat')->delete();
        DB::table('ui_translations')->where('group', 'company')->where('key', 'vat_non_payer')->delete();

        foreach (self::HELP as $old => $new) {
            foreach (DB::table('help_article_translations')->where('content', 'like', '%'.$old.'%')->get(['id', 'content']) as $row) {
                DB::table('help_article_translations')->where('id', $row->id)->update(['content' => str_replace($old, $new, $row->content)]);
            }
        }
    }

    public function down(): void {}
};
