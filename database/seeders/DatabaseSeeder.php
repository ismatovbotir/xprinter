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

        User::firstOrCreate(
            ['email' => $email],
            [
                'name'     => env('ADMIN_NAME', 'Admin'),
                'role'     => 'admin',
                'lang'     => 'uz',
                'password' => env('ADMIN_PASSWORD', 'changeme'),
            ]
        );

        $this->call(UiTranslationSeeder::class);
        $this->call(UzbekistanSeeder::class);
        $this->call(CatalogSeeder::class);
        $this->call(XprinterCatalogSeeder::class);   // master catalog from xprintertech.com (needs CatalogSeeder's parameters)
        $this->call(ColorSeeder::class);            // needs the category tree
        $this->call(LinerlessSeeder::class);        // needs the category tree and the models
        $this->call(IconSeeder::class);             // needs all categories and parameters
        if ($demo) {
            $this->call(MarketplaceSeeder::class);   // demo dealer dealer@xprinter.uz / password — never in production
        }
        $this->call(HelpContentSeeder::class);
        $this->call(KbSeeder::class);
        $this->call(PartnerTermsSeeder::class);
    }
}
