<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Admins see buyers' numbers too, so the form says it. Texts edited by an admin are left alone. */
    private const PRIVACY = [
        'uz' => ['Raqamingizni faqat tanlangan diler ko\'radi.', 'Raqamingizni faqat so\'rovni olgan diler va platforma administratori ko\'radi.'],
        'ru' => ['Ваш номер увидит только выбранный дилер.', 'Ваш номер увидят только дилер, принявший заявку, и администратор платформы.'],
        'en' => ['Only the chosen dealer sees your number.', 'Only the dealer who takes your request and the platform administrator see your number.'],
    ];

    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->timestamp('unclaimed_notified_at')->nullable()->after('closed_at');
        });

        foreach (self::PRIVACY as $lang => [$old, $new]) {
            DB::table('ui_translations')->where(['group' => 'leads', 'key' => 'privacy', 'lang' => $lang, 'value' => $old])->update(['value' => $new]);
        }
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn('unclaimed_notified_at'));
    }
};
