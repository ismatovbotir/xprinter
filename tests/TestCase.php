<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Notifications are off on a new site; tests expect them on, except those about the switches. */
    protected function setUp(): void
    {
        parent::setUp();

        if (in_array(\Illuminate\Foundation\Testing\RefreshDatabase::class, class_uses_recursive($this), true)) {
            \App\Models\SiteSetting::current()->update(['notify_telegram' => true, 'notify_mail' => true]);
            \App\Models\SiteSetting::forgetCache();
        }
    }
}
