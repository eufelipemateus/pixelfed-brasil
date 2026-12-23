<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Config;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Community guidelines page must not bake layout values into cache
|--------------------------------------------------------------------------
|
| The SPA retrieves a cached page payload through its API. The document must
| still render current instance metadata for every request.
|
*/

it('re-renders the page metadata per request while caching the page payload', function () {
    Page::create([
        'slug' => '/site/kb/community-guidelines',
        'title' => 'Community Guidelines',
        'content' => '<p>Be nice.</p>',
        'active' => true,
    ]);

    // The SPA loads the page payload separately from the document metadata.
    $this->getJson('/api/v1.2/site/pages/community-guidelines')
        ->assertOk()->assertJsonPath('content', '<p>Be nice.</p>');

    Config::set('app.name', 'Warm instance name');
    $this->get(route('help.community-guidelines'))
        ->assertOk()
        ->assertSee('Warm instance name');

    // Instance metadata must not be frozen into the cached page payload.
    Config::set('app.name', 'Fresh instance name');
    $this->get(route('help.community-guidelines'))
        ->assertOk()
        ->assertSee('Fresh instance name')
        ->assertDontSee('Warm instance name');

    $this->getJson('/api/v1.2/site/pages/community-guidelines')
        ->assertOk()->assertJsonPath('content', '<p>Be nice.</p>');
});
