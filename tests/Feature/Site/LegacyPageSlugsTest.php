<?php

use App\Models\ConfigCache;
use App\Models\Page;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

dataset('legacy site page slugs', [
    'terms' => ['terms', '/site/terms', '/terms'],
    'privacy' => ['privacy', '/site/privacy', '/privacy'],
    'community guidelines' => ['community-guidelines', '/site/kb/community-guidelines', '/kb/community-guidelines'],
    'legal notice' => ['legal-notice', '/site/legal-notice', '/legal-notice'],
]);

beforeEach(function () {
    config(['instance.enable_cc' => false]);
});

function assertDefaultSitePage(string $key): void
{
    $response = test()->getJson('/api/v1.2/site/pages/'.$key);

    if ($key === 'legal-notice') {
        $response->assertNotFound();
    } else {
        $response->assertOk()->assertJsonPath('custom', false);
    }
}

it('loads legacy content for public and admin clients', function (string $key, string $canonical, string $legacy) {
    $page = Page::create([
        'slug' => $legacy,
        'title' => 'Legacy title',
        'content' => '<p>Legacy policy body.</p>',
        'active' => true,
    ]);

    $this->getJson('/api/v1.2/site/pages/'.$key)
        ->assertOk()
        ->assertJsonPath('title', 'Legacy title')
        ->assertJsonPath('content', '<p>Legacy policy body.</p>')
        ->assertJsonPath('custom', true);

    actingAsAdminApi();
    $pages = $this->getJson('/api/v1.2/admin/pages')->assertOk()->json('data');
    expect(collect($pages)->firstWhere('key', $key))->toMatchArray([
        'path' => $canonical,
        'title' => 'Legacy title',
        'content' => '<p>Legacy policy body.</p>',
        'status' => 'custom',
    ]);

    expect($page->editUrl())->toBe(url('/i/admin/pages?page='.$key));
})->with('legacy site page slugs');

it('updates a legacy row in place and refreshes its public cache', function (string $key, string $canonical, string $legacy) {
    $page = Page::create([
        'slug' => $legacy,
        'content' => '<p>Legacy policy body.</p>',
        'active' => true,
    ]);
    $this->getJson('/api/v1.2/site/pages/'.$key)->assertOk();

    actingAsAdminApi();
    $this->putJson('/api/v1.2/admin/pages/'.$key, [
        'title' => 'Updated title',
        'content' => '<p>Updated policy body.</p>',
        'active' => true,
    ])->assertOk()
        ->assertJsonPath('status', 'custom')
        ->assertJsonPath('content', '<p>Updated policy body.</p>');

    $this->assertDatabaseHas('pages', [
        'id' => $page->id,
        'slug' => $legacy,
        'title' => 'Updated title',
        'content' => '<p>Updated policy body.</p>',
    ]);
    $this->assertDatabaseMissing('pages', ['slug' => $canonical]);
    $this->getJson('/api/v1.2/site/pages/'.$key)
        ->assertOk()
        ->assertJsonPath('title', 'Updated title')
        ->assertJsonPath('content', '<p>Updated policy body.</p>');

    if ($key === 'legal-notice') {
        expect((bool) ConfigCache::whereK('instance.has_legal_notice')->value('v'))->toBeTrue();
    }
})->with('legacy site page slugs');

it('keeps inactive legacy content available only in the admin editor', function (string $key, string $canonical, string $legacy) {
    Page::create([
        'slug' => $legacy,
        'content' => '<p>Disabled legacy policy.</p>',
        'active' => false,
    ]);

    assertDefaultSitePage($key);

    actingAsAdminApi();
    $pages = $this->getJson('/api/v1.2/admin/pages')->assertOk()->json('data');
    expect(collect($pages)->firstWhere('key', $key))->toMatchArray([
        'content' => '<p>Disabled legacy policy.</p>',
        'status' => 'off',
    ]);
})->with('legacy site page slugs');

it('prefers the canonical row for reads and updates even when disabled', function (string $key, string $canonical, string $legacy, bool $active) {
    $old = Page::create([
        'slug' => $legacy,
        'content' => '<p>Legacy policy body.</p>',
        'active' => true,
    ]);
    $page = Page::create([
        'slug' => $canonical,
        'content' => '<p>Canonical policy body.</p>',
        'active' => $active,
    ]);

    if ($active) {
        $this->getJson('/api/v1.2/site/pages/'.$key)
            ->assertOk()->assertJsonPath('content', '<p>Canonical policy body.</p>');
    } else {
        assertDefaultSitePage($key);
    }

    actingAsAdminApi();
    $pages = $this->getJson('/api/v1.2/admin/pages')->assertOk()->json('data');
    expect(collect($pages)->firstWhere('key', $key))->toMatchArray([
        'content' => '<p>Canonical policy body.</p>',
        'status' => $active ? 'custom' : 'off',
    ]);

    $this->putJson('/api/v1.2/admin/pages/'.$key, [
        'content' => '<p>Updated canonical policy.</p>',
        'active' => $active,
    ])->assertOk()->assertJsonPath('status', $active ? 'custom' : 'off');

    expect($page->fresh()->content)->toBe('<p>Updated canonical policy.</p>')
        ->and($old->fresh()->content)->toBe('<p>Legacy policy body.</p>');

    if ($active) {
        $this->getJson('/api/v1.2/site/pages/'.$key)
            ->assertOk()->assertJsonPath('content', '<p>Updated canonical policy.</p>');
    } else {
        assertDefaultSitePage($key);
    }

    if ($key === 'legal-notice') {
        expect((bool) ConfigCache::whereK('instance.has_legal_notice')->value('v'))->toBe($active);
    }
})->with('legacy site page slugs')->with(['active' => true, 'disabled' => false]);

it('resets both slug variants without exposing the legacy row again', function (string $key, string $canonical, string $legacy, bool $hasCanonical) {
    $unrelated = Page::create([
        'slug' => '/unrelated-page',
        'content' => '<p>Unrelated page.</p>',
        'active' => true,
    ]);
    Page::create([
        'slug' => $legacy,
        'content' => '<p>Legacy policy body.</p>',
        'active' => true,
    ]);

    if ($hasCanonical) {
        Page::create([
            'slug' => $canonical,
            'content' => '<p>Canonical policy body.</p>',
            'active' => true,
        ]);
    }

    $this->getJson('/api/v1.2/site/pages/'.$key)->assertOk();

    actingAsAdminApi();
    $this->deleteJson('/api/v1.2/admin/pages/'.$key)
        ->assertOk()
        ->assertJsonPath('status', $key === 'legal-notice' ? 'none' : 'default');

    $this->assertDatabaseMissing('pages', ['slug' => $legacy]);
    $this->assertDatabaseMissing('pages', ['slug' => $canonical]);
    expect($unrelated->fresh()->content)->toBe('<p>Unrelated page.</p>');
    assertDefaultSitePage($key);

    if ($key === 'legal-notice') {
        expect((bool) ConfigCache::whereK('instance.has_legal_notice')->value('v'))->toBeFalse();
    }
})->with('legacy site page slugs')->with(['legacy only' => false, 'both rows' => true]);
