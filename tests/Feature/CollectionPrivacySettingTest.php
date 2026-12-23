<?php

use App\Models\User;
use App\Services\CollectionService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->refresh();
    Passport::actingAs($this->user, ['read', 'write']);
});

it('reports the collections setting used by the privacy page', function () {
    $this->getJson('/api/v1.2/settings/privacy')
        ->assertOk()
        ->assertJsonPath('can_collect', 'everyone')
        ->assertJsonPath('policies', ['everyone', 'followers', 'nobody']);
});

it('saves the collections setting from the privacy page', function () {
    expect(CollectionService::collectPolicy($this->user->profile_id))->toBe('everyone');

    $this->putJson('/api/v1.2/settings/privacy', ['can_collect' => 'followers'])
        ->assertOk()->assertJsonPath('can_collect', 'followers');

    expect($this->user->settings()->first()->can_collect)->toBe('followers')
        ->and(CollectionService::collectPolicy($this->user->profile_id))->toBe('followers');

    $this->getJson('/api/v1.2/settings/privacy')->assertOk()->assertJsonPath('can_collect', 'followers');
});

it('rejects values that are not a collections policy', function () {
    $this->putJson('/api/v1.2/settings/privacy', ['can_collect' => 'nobody'])
        ->assertOk()->assertJsonPath('can_collect', 'nobody');

    $this->putJson('/api/v1.2/settings/privacy', ['can_collect' => 'anyone'])
        ->assertUnprocessable()->assertJsonValidationErrors('can_collect');

    expect($this->user->settings()->first()->can_collect)->toBe('nobody');
});

it('matches what the API reports', function () {
    $this->putJson('/api/v1.2/settings/privacy', ['can_collect' => 'nobody'])
        ->assertOk()->assertJsonPath('can_collect', 'nobody');

    $this->getJson('/api/v1.2/collections/settings')
        ->assertOk()
        ->assertJsonPath('can_collect', 'nobody');
});
