<?php

use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config([
        'instance.enable_cc' => false,
        'translation.enabled' => true,
        'translation.source' => 'server',
    ]);
    Http::fake();
});

it('requires authentication for translation preferences', function () {
    $this->getJson('/api/v1.2/translation')->assertUnauthorized();
    $this->putJson('/api/v1.2/translation', ['auto' => 'everywhere'])->assertUnauthorized();
});

it('keeps upstream translation preferences without calling external translation providers', function () {
    $user = User::factory()->create(['language' => 'pt-BR'])->refresh();
    $user->settings->update(['other' => ['enable_reblogs' => false]]);
    Passport::actingAs($user, ['read', 'write']);

    $this->getJson('/api/v1.2/translation')->assertOk()
        ->assertJsonPath('enabled', true)
        ->assertJsonPath('source', 'server')
        ->assertJsonPath('interface', 'pt')
        ->assertJsonPath('auto', 'nowhere');

    $this->putJson('/api/v1.2/translation', [
        'languages' => ['es', 'en', 'es', 'pt'],
        'auto' => 'everywhere',
    ])->assertOk()
        ->assertJsonPath('languages', ['es', 'en'])
        ->assertJsonPath('auto', 'everywhere');

    $this->getJson('/api/v1.2/translation')->assertOk()
        ->assertJsonPath('languages', ['es', 'en'])
        ->assertJsonPath('auto', 'everywhere');

    expect($user->settings->fresh()->other)->toMatchArray([
        'enable_reblogs' => false,
        'translation' => ['languages' => ['es', 'en'], 'auto' => 'everywhere'],
    ]);
    Http::assertNothingSent();
});

it('no longer exposes the local status and bio translation endpoints', function () {
    $user = User::factory()->create()->refresh();
    $status = Status::factory()->create(['profile_id' => $user->profile_id]);
    Passport::actingAs($user, ['read']);

    $this->getJson('/api/v1/statuses/'.$status->id.'/translate')->assertNotFound();
    $this->getJson('/api/v1/accounts/'.$user->profile_id.'/translate')->assertNotFound();

    Http::assertNothingSent();
});

it('honors the upstream switch and model source', function () {
    $user = User::factory()->create()->refresh();
    Passport::actingAs($user, ['read']);
    config(['translation.source' => 'mozilla']);

    $this->getJson('/api/v1.2/translation')->assertOk()
        ->assertJsonPath('enabled', true)
        ->assertJsonPath('source', 'mozilla');
    $this->getJson('/api/v1.2/translation/catalog')->assertNotFound();

    config(['translation.enabled' => false, 'translation.source' => 'server']);
    $this->getJson('/api/v1.2/translation')->assertOk()->assertJsonPath('enabled', false);
    $this->getJson('/api/v1.2/translation/catalog')->assertNotFound();

    Http::assertNothingSent();
});

it('removes the obsolete permission without losing upstream or unrelated preferences', function () {
    $user = User::factory()->create(['language' => 'pt-BR'])->refresh();
    $preferences = [
        'enable_reblogs' => false,
        'translation' => ['languages' => ['es'], 'auto' => 'captions'],
    ];
    $user->settings->update(['other' => $preferences]);

    $migration = require database_path('migrations/2026_12_23_220000_drop_legacy_translation_setting.php');
    $migration->down();
    $user->settings->update(['enable_translate' => true]);

    $migration->up();
    $migration->up();

    expect(Schema::hasColumn('user_settings', 'enable_translate'))->toBeFalse()
        ->and($user->settings->fresh()->other)->toBe($preferences);

    Passport::actingAs($user, ['read']);
    $this->getJson('/api/v1.2/translation')->assertOk()
        ->assertJsonPath('enabled', true)
        ->assertJsonPath('interface', 'pt')
        ->assertJsonPath('languages', ['es'])
        ->assertJsonPath('auto', 'captions');
});
