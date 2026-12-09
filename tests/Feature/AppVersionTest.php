<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppVersionTest extends TestCase
{
    public function test_the_login_page_receives_the_app_version(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('appVersion', config('app.version')));
    }

    public function test_the_shared_version_follows_the_config(): void
    {
        config(['app.version' => '9.8.7.6']);

        $this->get(route('login'))
            ->assertInertia(fn (Assert $page) => $page->where('appVersion', '9.8.7.6'));
    }
}
