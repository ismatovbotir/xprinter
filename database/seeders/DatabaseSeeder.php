<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $demo  = app()->environment('local', 'testing');
        $email = env('ADMIN_EMAIL', 'admin@xprinter.uz');

        // Outside local/testing never create an admin with a known password.
        if (!$demo && !env('ADMIN_PASSWORD') && !User::where('email', $email)->exists()) {
            throw new \RuntimeException('Set ADMIN_PASSWORD (and ADMIN_EMAIL) in .env before seeding production.');
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name'     => env('ADMIN_NAME', 'Admin'),
                'role'     => 'admin',
                'lang'     => 'uz',
                'password' => env('ADMIN_PASSWORD', 'changeme'),
            ]
        );

        $this->linkTelegram($admin);

        $this->call(UiTranslationSeeder::class);
        $this->call(UzbekistanSeeder::class);
        $this->call(CatalogSeeder::class);
        $this->call(UnitSeeder::class);             // the catalog sets how many printers a box holds
        $this->call(XprinterCatalogSeeder::class);   // master catalog from xprintertech.com (needs CatalogSeeder's parameters)
        $this->call(TagSeeder::class);            // needs the category tree
        $this->call(LinerlessSeeder::class);        // needs the category tree and the models
        $this->call(WorkEnvironmentSeeder::class);  // kitchen printers; same needs
        $this->call(FactoryParameterSeeder::class); // reads the spec sheets of the models
        $this->call(ProductTextSeeder::class);    // own texts instead of the automatic ones
        $this->call(IconSeeder::class);             // needs all categories and parameters
        if ($demo) {
            $this->call(MarketplaceSeeder::class);   // demo dealer dealer@xprinter.uz / password — never in production
        }
        $this->call(HelpContentSeeder::class);
        $this->call(KbSeeder::class);
        $this->call(PartnerTermsSeeder::class);
    }

    /**
     * The super admin gets Telegram messages from the first day: TELEGRAM_CHAT_ID in .env is their own chat with the bot.
     * A group (negative id) is not recorded: whoever is in it could change the dollar rate as the admin.
     */
    private function linkTelegram(User $admin): void
    {
        $chatId = trim((string) config('services.telegram.chat_id'));

        if ($chatId === '' || $admin->telegram_chat_id) {
            return;
        }
        if (! preg_match('/^[1-9]\d*$/', $chatId)) {
            $this->command?->warn('TELEGRAM_CHAT_ID is not a personal chat, so it is not recorded for the super admin.');

            return;
        }
        if (User::where('telegram_chat_id', $chatId)->exists()) {
            $this->command?->warn('TELEGRAM_CHAT_ID already belongs to another account, so it is not recorded for the super admin.');

            return;
        }

        $admin->update(['telegram_chat_id' => $chatId]);
    }
}
