<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_tags_are_rendered_from_config(): void
    {
        config([
            'services.google.analytics_id'      => 'G-TEST123',
            'services.google.site_verification' => 'google-code',
            'services.yandex.metrica_id'        => '12345678',
            'services.yandex.verification'      => 'yandex-code',
            'services.bing.verification'        => 'bing-code',
        ]);

        $this->get('/about')->assertOk()
            ->assertSee('gtag/js?id=G-TEST123', false)
            ->assertSee('ym(12345678, "init"', false)
            ->assertSee('<meta name="google-site-verification" content="google-code">', false)
            ->assertSee('<meta name="yandex-verification" content="yandex-code">', false)
            ->assertSee('<meta name="msvalidate.01" content="bing-code">', false);
    }

    public function test_nothing_is_rendered_when_not_configured(): void
    {
        config(['services.google' => [], 'services.yandex' => [], 'services.bing' => []]);

        $this->get('/about')->assertOk()
            ->assertDontSee('googletagmanager.com/gtag', false)
            ->assertDontSee('mc.yandex.ru', false)
            ->assertDontSee('google-site-verification', false)
            ->assertDontSee('yandex-verification', false)
            ->assertDontSee('msvalidate.01', false);
    }
}
