<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Files are now only drivers and tools; product documents are the browser-built PDF. Texts already stored in the
 * database follow. The help article about attaching files to a product is switched off, not deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ui = [
            'sub' => ['uz' => 'Xprinter printeringiz uchun drayver va utilitalarni yuklab oling.', 'ru' => 'Скачайте драйверы и утилиты для вашего принтера Xprinter.', 'en' => 'Download drivers and tools for your Xprinter printer.'],
            'meta_description' => ['uz' => 'Xprinter printerlari uchun drayver va utilitalar: Windows, macOS, Linux, Android. Bepul yuklab oling.', 'ru' => 'Драйверы и утилиты для принтеров Xprinter: Windows, macOS, Linux, Android. Скачать бесплатно.', 'en' => 'Drivers and tools for Xprinter printers: Windows, macOS, Linux, Android. Free download.'],
            'model_meta' => ['uz' => ':model uchun drayver va utilitalarni yuklab oling (Windows, macOS, Linux, Android).', 'ru' => 'Скачать драйвер и утилиты для :model (Windows, macOS, Linux, Android).', 'en' => 'Download the driver and tools for :model (Windows, macOS, Linux, Android).'],
            'tile_desc' => ['uz' => 'Chek va etiketka printerlari uchun drayver va utilitalar.', 'ru' => 'Драйверы и утилиты для принтеров чеков и этикеток.', 'en' => 'Drivers and tools for receipt and label printers.'],
        ];
        foreach ($ui as $key => $texts) {
            foreach ($texts as $lang => $value) {
                DB::table('ui_translations')->where(['group' => 'drivers', 'key' => $key, 'lang' => $lang])->update(['value' => $value]);
            }
        }

        DB::table('help_articles')->where('slug', 'attaching-files-to-a-product')->update(['is_active' => false]);

        $help = [
            'uz' => ['title' => 'Fayllar', 'content' => 'Har bir yozuv — bitta drayver yoki utilita (printer turi va OS bo\'yicha). U shu turdagi barcha modellarda avtomatik ko\'rinadi. Yangi versiya chiqsa, faqat faylni almashtiring.'],
            'ru' => ['title' => 'Файлы', 'content' => 'Каждая запись — один драйвер или утилита (по типу принтера и ОС). Она автоматически показывается у всех моделей этого типа. Когда выйдет новая версия, просто замените файл.'],
            'en' => ['title' => 'File library', 'content' => 'Each entry is one driver or tool (by printer type and OS). It appears automatically on every model of that type. When a new version comes out, just replace the file.'],
        ];
        $id = DB::table('help_articles')->where('slug', 'file-library')->value('id');
        foreach ($id ? $help : [] as $lang => $text) {
            DB::table('help_article_translations')->where(['help_article_id' => $id, 'lang' => $lang])->update($text);
        }

        Cache::forget('ui_translations');
    }

    public function down(): void
    {
        DB::table('help_articles')->where('slug', 'attaching-files-to-a-product')->update(['is_active' => true]);
    }
};
