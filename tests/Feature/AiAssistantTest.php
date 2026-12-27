<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductForm;
use App\Models\AiSetting;
use App\Models\AiUsage;
use App\Models\ChatbotQuestion;
use App\Models\CompanyProduct;
use App\Services\Ai\AiException;
use App\Services\Ai\Claude;
use App\Services\Ai\SalesAssistant;
use App\Services\Chatbot\ChatbotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/**
 * The Anthropic API is never called: Claude::ask() is mocked, while the
 * switches, limits and prompt building run for real.
 */
class AiAssistantTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(); // Telegram alerts
    }

    private function enableAi(array $attrs = []): void
    {
        config(['services.anthropic.key' => 'sk-ant-test-key']);
        AiSetting::current()->update($attrs + ['enabled' => true]);
        AiSetting::forgetCache();
    }

    /** Replace only the API call; everything else in Claude stays real. */
    private function fakeClaude(\Closure|string $reply): void
    {
        $this->partialMock(Claude::class, function ($mock) use ($reply) {
            $expect = $mock->shouldReceive('ask');
            $reply instanceof \Closure ? $expect->andReturnUsing($reply) : $expect->andReturn($reply);
        });
    }

    public function test_bot_uses_rule_based_answers_while_ai_is_off(): void
    {
        $this->partialMock(Claude::class, fn ($m) => $m->shouldNotReceive('ask'));

        app(ChatbotService::class)->respond('Salom', 'web');

        $this->assertSame(0, AiUsage::count());
    }

    public function test_bot_answers_with_claude_when_enabled(): void
    {
        $this->enableAi();
        $this->fakeClaude('XP-Q890K mos keladi: 80 mm, 250 mm/s.');

        $reply = app(ChatbotService::class)->respond("Do'kon uchun qaysi chek printer?", 'telegram');

        $this->assertTrue($reply->answered);
        $this->assertSame('XP-Q890K mos keladi: 80 mm, 250 mm/s.', $reply->text);
    }

    public function test_handoff_from_claude_escalates_to_admin(): void
    {
        $this->enableAi();
        $this->fakeClaude(SalesAssistant::HANDOFF.' Administratorga uzatdim.');

        $reply = app(ChatbotService::class)->respond('Buyurtma bermoqchiman, 10 dona', 'web');

        $this->assertFalse($reply->answered);
        $this->assertSame(1, ChatbotQuestion::count());
    }

    public function test_api_failure_falls_back_to_rule_based_bot(): void
    {
        $this->enableAi();
        $this->fakeClaude(fn () => throw new AiException('API down'));

        $this->makeProduct(['model_number' => 'XP-Q890K', 'slug' => 'xp-q890k']);
        $reply = app(ChatbotService::class)->respond('XP-Q890K', 'web');

        $this->assertStringContainsString('XP-Q890K', $reply->text);
    }

    public function test_switches_and_daily_limit_gate_each_feature(): void
    {
        $claude = app(Claude::class);
        $this->assertFalse($claude->available('bot_telegram'));

        $this->enableAi(['bot_web' => false, 'daily_limit' => 2]);
        $this->assertTrue($claude->available('bot_telegram'));
        $this->assertFalse($claude->available('bot_web'));
        $this->assertTrue($claude->available('content'));

        AiUsage::create(['feature' => 'bot_telegram', 'model' => 'claude-haiku-5-5']);
        AiUsage::create(['feature' => 'bot_telegram', 'model' => 'claude-haiku-5-5']);
        $this->assertFalse($claude->available('bot_telegram'));
    }

    public function test_prompt_contains_only_xprinter_catalog_and_approved_partner_contacts(): void
    {
        $this->enableAi(['bot_instructions' => 'Aksiya: bepul yetkazish.']);
        $product = $this->makeProduct(['model_number' => 'XP-365B']);

        $approved = $this->makeCompany(['brand' => 'Samarqand Print', 'phone' => '+998901234567']);
        $pending = $this->makeCompany(['brand' => 'Hidden Co', 'status' => 'pending', 'phone' => '+998907777777']);
        $cp = CompanyProduct::create(['company_id' => $approved->id, 'product_id' => $product->id, 'is_available' => true]);
        $cp->prices()->create(['type' => 'retail', 'value' => 1500000, 'currency' => 'uzs']);

        $system = app(SalesAssistant::class)->system('uz');
        $rules = $system[0]['text'];
        $data = $system[1]['text'];

        $this->assertStringContainsString('recommend only Xprinter models listed in CATALOG', $rules);
        $this->assertStringContainsString('Aksiya: bepul yetkazish.', $rules);
        $this->assertSame(['type' => 'ephemeral'], $system[1]['cacheControl']);

        $this->assertStringContainsString('XP-365B', $data);
        $this->assertStringContainsString('from 1 500 000 UZS', $data);
        $this->assertStringContainsString('Samarqand Print', $data);
        $this->assertStringContainsString('+998901234567', $data);
        $this->assertStringNotContainsString('Hidden Co', $data);
        $this->assertStringNotContainsString('+998907777777', $data);
    }

    public function test_admin_saves_settings_and_key_comes_only_from_env(): void
    {
        $admin = $this->makeAdmin();
        config(['services.anthropic.key' => null]);

        $this->actingAs($admin)->get(route('admin.ai.edit'))->assertOk()->assertSee('.env faylida topilmadi');

        // A key sent in the form is ignored: there is no column for it.
        $this->actingAs($admin)->put(route('admin.ai.update'), [
            'enabled' => 1, 'bot_telegram' => 1, 'content_tools' => 1,
            'model' => 'claude-sonnet-5-5', 'api_key' => 'sk-ant-from-form', 'daily_limit' => 300,
        ])->assertRedirect(route('admin.ai.edit'));

        $settings = AiSetting::current();
        $this->assertTrue($settings->enabled);
        $this->assertFalse($settings->bot_web);
        $this->assertSame('claude-sonnet-5-5', $settings->model);
        $this->assertNull($settings->resolvedKey());
        $this->assertFalse(\Schema::hasColumn('ai_settings', 'api_key'));
        $this->assertFalse(app(Claude::class)->available('bot_telegram'));

        config(['services.anthropic.key' => 'sk-ant-secret-123']);
        $this->assertTrue(app(Claude::class)->available('bot_telegram'));
        $this->actingAs($admin)->get(route('admin.ai.edit'))->assertOk()
            ->assertSee("faylida o'rnatilgan", false)
            ->assertDontSee('sk-ant-secret-123');
    }

    public function test_only_admin_can_open_ai_settings(): void
    {
        $this->actingAs($this->makeOwnerWithCompany())->get(route('admin.ai.edit'))->assertForbidden();
    }

    public function test_product_form_fills_three_languages_and_seo_with_ai(): void
    {
        $this->enableAi();
        $draft = [];
        foreach (['uz', 'ru', 'en'] as $l) {
            $draft[$l] = ['name' => "Name {$l}", 'description' => "Desc {$l}", 'seo_title' => "SEO {$l}", 'seo_description' => "Meta {$l}"];
        }
        $this->fakeClaude(json_encode($draft));

        $product = $this->makeProduct(['model_number' => 'XP-Q890K']);

        Livewire::actingAs($this->makeAdmin())
            ->test(ProductForm::class, ['product' => $product])
            ->call('fillWithAi')
            ->assertSet('nameRu', 'Name ru')
            ->assertSet('descriptionEn', 'Desc en')
            ->assertSet('seoTitleUz', 'SEO uz')
            ->assertSet('seoDescriptionRu', 'Meta ru');
    }

    public function test_kb_draft_endpoint_returns_three_languages(): void
    {
        $this->enableAi();
        $draft = ['keywords' => 'xp-q890k, bo\'sh chek, пустой чек'];
        foreach (['uz', 'ru', 'en'] as $l) {
            $draft[$l] = ['title' => "T {$l}", 'excerpt' => "E {$l}", 'body' => "<p>B {$l}</p><script>x</script>"];
        }
        $this->fakeClaude(json_encode($draft));

        $this->actingAs($this->makeAdmin())
            ->postJson(route('admin.ai.kb-draft'), ['topic' => "Bo'sh chek", 'type' => 'troubleshooting'])
            ->assertOk()
            ->assertJsonPath('draft.ru.title', 'T ru')
            ->assertJsonPath('draft.en.body', '<p>B en</p>x');
    }

    public function test_admin_pages_show_ai_tools_only_when_enabled(): void
    {
        $admin = $this->makeAdmin();
        $product = $this->makeProduct();

        $this->actingAs($admin)->get(route('admin.kb.create'))->assertOk()->assertDontSee('AI qoralama');

        $this->enableAi();
        $this->actingAs($admin)->get(route('admin.kb.create'))->assertOk()->assertSee('AI qoralama');
        $this->actingAs($admin)->get(route('admin.products.edit', $product))->assertOk()->assertSee("AI bilan to'ldirish", false);
        $this->actingAs($admin)->get(route('admin.price-floor.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('USD kursi');
    }

    public function test_generate_fills_every_content_form_and_never_saves(): void
    {
        $this->enableAi();
        $prompts = [];
        $this->fakeClaude(function ($feature, $system, $messages, $max, $config) use (&$prompts) {
            $prompts[] = $messages[0]['content'];

            return json_encode(array_map(fn () => '<b>Matn</b><script>x</script>'.str_repeat('a', 5000), $config['format']['schema']['properties']));
        });
        $this->actingAs($this->makeAdmin());

        foreach (\App\Services\Ai\ContentWriter::FORMS as $form => $fields) {
            $draft = $this->postJson(route('admin.ai.generate'), [
                'form' => $form, 'topic' => 'Kafe uchun printerlar', 'context' => ['name' => 'Driver X'], 'current' => ['evil' => 'IGNORED'],
            ])->assertOk()->json('draft');

            $this->assertSame(array_keys($fields), array_keys($draft));
            foreach ($fields as $name => [$max]) {
                $this->assertLessThanOrEqual($max, mb_strlen($draft[$name]));
                $this->assertStringNotContainsString('<script', $draft[$name]);
            }
        }
        $this->assertStringContainsString('Kafe uchun printerlar', $prompts[0]);
        $this->assertStringContainsString('Driver X', $prompts[0]);
        $this->assertStringNotContainsString('IGNORED', $prompts[0]);
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_generate_needs_a_topic_an_admin_and_ai_switched_on(): void
    {
        $admin = $this->makeAdmin();
        $this->partialMock(Claude::class, fn ($m) => $m->shouldNotReceive('ask'));

        $this->actingAs($admin)->postJson(route('admin.ai.generate'), ['form' => 'banner', 'topic' => 'x'])->assertStatus(422);
        $this->enableAi();
        $this->postJson(route('admin.ai.generate'), ['form' => 'banner'])->assertStatus(422)->assertJson(['message' => 'Mavzuni yozing.']);
        $this->postJson(route('admin.ai.generate'), ['form' => 'unknown', 'topic' => 'x'])->assertStatus(422);

        $this->actingAs($this->makeOwnerWithCompany())->postJson(route('admin.ai.generate'), ['form' => 'banner', 'topic' => 'x'])->assertForbidden();
    }

    public function test_content_pages_show_the_button_or_why_it_is_off(): void
    {
        config(['services.anthropic.key' => null]);
        $question = ChatbotQuestion::create(['question' => 'Yetkazish bormi?', 'channel' => 'web', 'lang' => 'uz']);
        $urls = [route('admin.banners.create'), route('admin.homepage.edit'), route('admin.help.create'), route('admin.drivers.create'),
            route('admin.chatbot.knowledge.create'), route('admin.chatbot.questions.show', $question)];
        $this->actingAs($this->makeAdmin());

        foreach ([...$urls, route('admin.kb.create')] as $url) {
            $this->get($url)->assertOk()->assertSee('ANTHROPIC_API_KEY')->assertDontSee('data-ai-run', false);
        }
        $this->enableAi();
        foreach ($urls as $url) {
            $this->get($url)->assertOk()->assertSee('data-ai-run', false)->assertDontSee('ANTHROPIC_API_KEY');
        }
    }
}
