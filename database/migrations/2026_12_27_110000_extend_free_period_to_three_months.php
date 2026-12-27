<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Free period: 1 month → 3 months (config/subscription.php). Updates the texts already stored in the database.
 * Published partnership terms are immutable: publish a new version in /admin/terms instead.
 */
return new class extends Migration
{
    private const TEXTS = [
        'Birinchi oy bepul' => 'Birinchi 3 oy bepul',
        'Первый месяц бесплатно' => 'Первые 3 месяца бесплатно',
        'The first month is free' => 'The first 3 months are free',
        'First month free' => 'First 3 months free',
    ];

    public function up(): void
    {
        $this->replace(self::TEXTS);
    }

    public function down(): void
    {
        $this->replace(array_flip(self::TEXTS));
    }

    private function replace(array $texts): void
    {
        foreach (DB::table('ui_translations')->where(['group' => 'partners', 'key' => 'join_text'])->get(['id', 'value']) as $row) {
            DB::table('ui_translations')->where('id', $row->id)->update(['value' => strtr($row->value, $texts)]);
        }

        $drafts = DB::table('partner_terms')->where('status', 'draft')->pluck('id');
        foreach (DB::table('partner_term_translations')->whereIn('partner_term_id', $drafts)->get(['id', 'body']) as $row) {
            DB::table('partner_term_translations')->where('id', $row->id)->update(['body' => strtr($row->body, $texts)]);
        }

        Cache::forget('ui_translations');
    }
};
