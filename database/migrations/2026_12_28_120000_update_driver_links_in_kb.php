<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Articles still sent readers to "Drivers & files" on the model page; drivers now have one page of their own. */
return new class extends Migration
{
    private const TEXTS = [
        'Har bir model sahifasida <strong>«Drayverlar va fayllar»</strong> bo\'limi bor.' => 'Drayverlar <a href="/support/drivers">«Drayverlar va utilitalar»</a> sahifasida.',
        'На странице каждой модели есть раздел <strong>«Драйверы и файлы»</strong>.' => 'Драйверы собраны на странице <a href="/support/drivers">«Драйверы и утилиты»</a>.',
        'Every model page has a <strong>Drivers &amp; files</strong> section.' => 'Drivers are on the <a href="/support/drivers">Drivers and utilities</a> page.',
        'Drayverni model sahifasidan yuklab oling' => 'Drayverni «Drayverlar va utilitalar» sahifasidan yuklab oling',
        'Model sahifasidagi <strong>«Drayverlar va fayllar»</strong> bo\'limidan' => '<a href="/support/drivers">«Drayverlar va utilitalar»</a> sahifasidan',
        'На странице модели в разделе <strong>«Драйверы и файлы»</strong>' => 'На странице <a href="/support/drivers">«Драйверы и утилиты»</a>',
        'Download the driver from the model page' => 'Download the driver from the Drivers and utilities page',
        'from the model page\'s <strong>Drivers &amp; files</strong> section' => 'from the <a href="/support/drivers">Drivers and utilities</a> page',
        'Download the Windows driver from the model page and' => 'Download the Windows driver from the <a href="/support/drivers">Drivers and utilities</a> page and',
        'model sahifasidagi «Drayverlar va fayllar» bo\'limida (<em>Utility</em> turi)' => '<a href="/support/drivers">«Drayverlar va utilitalar»</a> sahifasida',
        'лежит на странице модели в «Драйверы и файлы» (тип <em>Utility</em>)' => 'лежит на странице <a href="/support/drivers">«Драйверы и утилиты»</a>',
        'found on the model page under Drivers &amp; files (type <em>Utility</em>)' => 'found on the <a href="/support/drivers">Drivers and utilities</a> page',
        '(bepul, model sahifasida)' => '(bepul, <a href="/support/drivers">yuklab olish</a>)',
        '(бесплатно, на странице модели)' => '(бесплатно, <a href="/support/drivers">скачать</a>)',
        '(free, on the model page)' => '(free, <a href="/support/drivers">download</a>)',
    ];

    public function up(): void
    {
        foreach (DB::table('kb_article_translations')->get(['id', 'excerpt', 'body']) as $row) {
            $new = ['excerpt' => strtr((string) $row->excerpt, self::TEXTS), 'body' => strtr((string) $row->body, self::TEXTS)];
            if ($new['excerpt'] !== (string) $row->excerpt || $new['body'] !== (string) $row->body) {
                DB::table('kb_article_translations')->where('id', $row->id)->update($new);
            }
        }
    }

    public function down(): void
    {
        // The old wording pointed to a section that no longer exists.
    }
};
