<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    public function test_admin_hears_about_a_new_registration(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $admin = $this->makeUser('admin', null, ['telegram_chat_id' => '900']);
        $data = ['name' => 'Dilshod', 'last_name' => 'Karimov', 'phone' => '90 123-45-67', 'email' => 'dilshod@example.com',
            'password' => 'Str0ng-pass-91!', 'password_confirmation' => 'Str0ng-pass-91!', 'lang' => 'uz'];

        $this->post('/register', ['phone' => 'x'] + $data)->assertSessionHasErrors('phone');
        \Illuminate\Support\Facades\Notification::assertNothingSent();

        $this->post('/register', $data);
        $user = User::where('email', 'dilshod@example.com')->sole();
        \Illuminate\Support\Facades\Notification::assertSentTo($admin, \App\Notifications\NewRegistration::class, function ($n, $channels) use ($admin, $user) {
            $text = $n->toTelegram($admin);

            return in_array(\App\Notifications\Channels\TelegramChannel::class, $channels, true)
                && str_contains($text, 'Dilshod Karimov') && str_contains($text, '+998901234567') && str_contains($text, route('admin.users.edit', $user))
                && $n->toMail($admin)->actionUrl === route('admin.users.edit', $user);
        });
    }

    public function test_registration_creates_owner_and_sends_to_onboarding(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Dilshod',
            'last_name'             => 'Karimov',
            'phone'                 => '90 123-45-67',
            'email'                 => 'dilshod@example.com',
            'password'              => 'Secret123',
            'password_confirmation' => 'Secret123',
            'lang'                  => 'ru',
        ]);

        $response->assertRedirect('/marketplace/onboarding');

        $user = User::where('email', 'dilshod@example.com')->firstOrFail();
        $this->assertSame('owner', $user->role);
        $this->assertSame('ru', $user->lang);
        $this->assertSame(['Karimov', '+998901234567'], [$user->last_name, $user->phone]);
        $this->assertNull($user->company_id);
    }

    public function test_registration_rejects_weak_password(): void
    {
        $this->post('/register', [
            'name'                  => 'Weak',
            'last_name'             => 'Weak',
            'phone'                 => '901234567',
            'email'                 => 'weak@example.com',
            'password'              => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
    }

    public function test_login_redirects_each_role_to_its_panel(): void
    {
        $cases = [
            [$this->makeAdmin(),                                      '/admin'],
            [$this->makeProducer(),                                   '/producer'],
            [$this->makeOwnerWithCompany(),                           '/marketplace'],
            [$this->makeOwnerWithCompany(['status' => 'pending']),    '/marketplace/pending'],
            [$this->makeUser('owner'),                                '/marketplace/onboarding'],
        ];

        foreach ($cases as [$user, $expected]) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                ->assertRedirect($expected);
            $this->post('/logout');
        }
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $user = $this->makeAdmin();

        $this->post('/login', ['email' => $user->email, 'password' => 'nope-nope'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_home_redirect_follows_role(): void
    {
        $owner = $this->makeOwnerWithCompany();

        $this->actingAs($owner)->get('/home')->assertRedirect('/marketplace');
    }
}
