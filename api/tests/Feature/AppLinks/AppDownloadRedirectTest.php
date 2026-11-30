<?php

namespace Tests\Feature\AppLinks;

use Tests\TestCase;

class AppDownloadRedirectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app_links.android' => 'https://play.google.com/store/apps/details?id=com.example.app',
            'app_links.ios' => 'https://apps.apple.com/app/id123',
        ]);
    }

    public function test_redirects_android_users_to_play_store(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8)')
            ->get('/app')
            ->assertRedirect('https://play.google.com/store/apps/details?id=com.example.app');
    }

    public function test_redirects_iphone_users_to_app_store(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)')
            ->get('/app')
            ->assertRedirect('https://apps.apple.com/app/id123');
    }

    public function test_explicit_platform_ignores_user_agent(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)')
            ->get('/app/android')
            ->assertRedirect('https://play.google.com/store/apps/details?id=com.example.app');
    }

    public function test_iphone_falls_back_to_android_link_without_ios_link(): void
    {
        config(['app_links.ios' => null]);

        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)')
            ->get('/app')
            ->assertRedirect('https://play.google.com/store/apps/details?id=com.example.app');
    }
}
