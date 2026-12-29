<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\City;
use App\Models\Parameter;
use Database\Seeders\UzbekistanSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class CabinetLanguageTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    public function test_all_languages_have_the_same_keys(): void
    {
        foreach (['cabinet', 'locations', 'vat_request', 'notify', 'auth', 'passwords', 'rate', 'requests', 'subscription_notice', 'staff', 'steps', 'track', 'part_flow', 'producer', 'front', 'join', 'services', 'parts', 'billing', 'meta', 'telegram_app', 'error_pages', 'logo', 'chat_ask', 'telegram_link'] as $file) {
            $keys = fn ($lang) => array_keys(Arr::dot(require lang_path("{$lang}/{$file}.php")));
            $this->assertSame($keys('uz'), $keys('ru'), $file);
            $this->assertSame($keys('uz'), $keys('en'), $file);
        }
    }

    public function test_cabinet_pages_follow_the_users_language(): void
    {
        $company = $this->makeCompany(['types' => ['retail', 'service']]);
        $pages = ['dashboard', 'assortiment.index', 'assortiment.create', 'parts.index', 'parts.create', 'leads.index', 'service.index', 'company.show', 'locations.index', 'team.index', 'team.create', 'rate.edit'];

        foreach (['ru' => 'Ассортимент', 'en' => 'Assortment', 'uz' => 'Assortiment'] as $lang => $word) {
            $owner = $this->makeUser('owner', $company, ['lang' => $lang]);
            foreach ($pages as $page) {
                $html = $this->actingAs($owner)->get(route("marketplace.{$page}"))->assertOk()->assertSee($word)->getContent();
                $this->assertStringNotContainsString('cabinet.', $html, "{$lang} {$page}: missing translation");
                if ($lang !== 'uz') {
                    $this->assertDoesNotMatchRegularExpression("/Mahsulot|So.rovlar|Kompaniya|Saqlash|Jamoa/", strip_tags($html), "{$lang} {$page}");
                }
            }
            $this->get(route('profile.edit'))->assertOk()->assertSee($word)->assertDontSee('cabinet.');
        }
    }

    public function test_sign_in_pages_and_reset_email_follow_the_language(): void
    {
        Notification::fake();
        $user = $this->makeUser('owner', $this->makeCompany(), ['lang' => 'ru']);
        $this->get(route('lang.switch', 'ru'));

        foreach (['login' => 'Войдите в свой аккаунт', 'register' => 'Регистрация дилера', 'password.request' => 'Восстановление пароля'] as $route => $text) {
            $html = $this->get(route($route))->assertOk()->assertSee($text)->getContent();
            $this->assertDoesNotMatchRegularExpression("/auth\\.[a-z]|Parol|Kirish|Reset Password/", strip_tags(preg_replace('~<(style|script).*?</\\1>~s', '', $html)), $route);
        }
        $this->get(route('password.reset', 'token'))->assertOk()->assertSee('Новый пароль');

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong-one'])
            ->assertSessionHasErrors(['email' => 'Неверный email или пароль.']);

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status', __('passwords.sent', [], 'ru'));
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            app()->setLocale('ru');
            $mail = $notification->toMail($user);

            return $mail->subject === 'Восстановление пароля' && str_contains((string) $mail->render(), 'С уважением');
        });
    }

    public function test_form_errors_are_translated(): void
    {
        $owner = $this->makeUser('owner', $this->makeCompany(), ['lang' => 'ru']);

        $this->actingAs($owner)->post(route('marketplace.team.store'), [])
            ->assertSessionHasErrors(['email' => 'Заполните поле «email».']);
    }

    public function test_seeder_covers_cities_of_every_region_and_can_run_twice(): void
    {
        $this->seed(UzbekistanSeeder::class);
        $count = City::count();
        $this->seed(UzbekistanSeeder::class);

        $this->assertSame($count, City::count());
        $this->assertGreaterThan(130, $count);
        $this->assertSame($count * 3, \App\Models\CityTranslation::count());
    }

    public function test_parameters_menu_lists_and_creates_and_category_page_does_the_matching(): void
    {
        $category = Category::create(['slug' => 'receipt']);
        $category->translations()->create(['lang' => 'uz', 'name' => 'Chek printerlari']);
        $names = ['name_uz' => 'Tiniqlik', 'name_ru' => 'Разрешение', 'name_en' => 'Resolution'];
        $this->actingAs($this->makeAdmin());

        $this->get(route('admin.parameters.create'))->assertOk()->assertDontSee('Chek printerlari');
        $this->post(route('admin.parameters.store'), $names + ['type' => 'integer'])->assertRedirect(route('admin.parameters.edit', Parameter::firstOrFail()));
        $parameter = Parameter::firstOrFail();

        // Values are managed on the parameter's own page.
        $edit = route('admin.parameters.edit', $parameter);
        $this->post(route('admin.parameters.values.store', $parameter), ['value' => 203])->assertRedirect($edit);
        $value = $parameter->values()->firstOrFail();
        $this->put(route('admin.parameters.values.update', [$parameter, $value]), ['value' => 300])->assertRedirect($edit);
        $this->get($edit)->assertOk()->assertSee('value="300"', false);
        $this->get(route('admin.parameters.index'))->assertOk()->assertSee('Tiniqlik')->assertSee('300');
        // From a category page the admin returns to that category.
        $this->post(route('admin.parameters.values.store', $parameter), ['value' => 600, 'category_id' => $category->id])
            ->assertRedirect(route('admin.categories.edit', $category));
        $this->delete(route('admin.parameters.values.destroy', [$parameter, $value]))->assertRedirect($edit);
        $this->assertSame(1, $parameter->values()->count());

        $this->assertSame(0, $parameter->categories()->count());

        $this->post(route('admin.categories.parameters.attach', $category), ['parameter_id' => $parameter->id]);
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee('param-form', false)->assertSee('Tiniqlik');

        // Editing the parameter leaves its categories alone.
        $this->put(route('admin.parameters.update', $parameter), $names + ['type' => 'integer'])->assertRedirect(route('admin.parameters.index'));
        $this->assertSame(1, $parameter->categories()->count());
    }
}
