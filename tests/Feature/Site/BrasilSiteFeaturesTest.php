<?php

use App\Services\SessionService;
use AndreasElia\Analytics\Http\Middleware\Analytics;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->withoutVite();
    $this->withoutMiddleware(Analytics::class);
    config([
        'pixelfed.domain.app' => 'pixelfed.com.br',
        'instance.limit_users_active.enabled' => true,
    ]);
    Cache::forget(SessionService::CACHE_KEY);
});

it('shows the active session count and localized Brasil content on the about page', function () {
    SessionService::setActiveSession('test-session', 123);

    $this->get('/site/about')
        ->assertOk()
        ->assertSee('data-online-users="1"', false)
        ->assertSee('data-online-enabled="1"', false)
        ->assertSee('data-brasil-about=', false)
        ->assertSee('Pixelfed Brasil');
});

it('renders the donation page with its current layout and support link', function () {
    $this->get('/site/donate')
        ->assertOk()
        ->assertSee('https://apoia.se/pixelfedbrasil')
        ->assertSee(__('site.donate_title'));
});
