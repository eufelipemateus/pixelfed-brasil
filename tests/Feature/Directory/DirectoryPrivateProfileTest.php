<?php

use App\Models\Media;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Public directory excludes private profiles
|--------------------------------------------------------------------------
|
| The landing API lists featured local creators. Private accounts must never
| appear, even if they remain featured and is_suggestable is (stale) true.
|
*/

beforeEach(function () {
    config(['instance.landing.layout' => 'gallery']);
    config(['instance.enable_cc' => false]);
});

it('excludes private suggestable profiles from featured creators', function () {
    $publicUser = User::factory()->create();
    $publicUser->refresh();
    $publicProfile = $publicUser->profile;
    $publicProfile->is_private = false;
    $publicProfile->is_suggestable = true;
    $publicProfile->save();

    $privateUser = User::factory()->create();
    $privateUser->refresh();
    $privateProfile = $privateUser->profile;
    $privateProfile->is_private = true;
    $privateProfile->is_suggestable = true; // stale bug state
    $privateProfile->save();

    foreach ([$publicProfile, $privateProfile] as $profile) {
        $status = Status::factory()->photo()->create(['profile_id' => $profile->id]);
        Media::create([
            'status_id' => $status->id,
            'profile_id' => $profile->id,
            'user_id' => $profile->user_id,
            'media_path' => 'public/m/_v2/'.$profile->id.'/'.$status->id.'.jpg',
            'mime' => 'image/jpeg',
            'order' => 1,
        ]);
    }

    config(['instance.landing.featured_creators' => json_encode([$publicProfile->id, $privateProfile->id])]);

    $res = $this->getJson('/api/v1.2/public/landing')
        ->assertOk()
        ->json('creators');

    $ids = collect($res)->pluck('account.id')->map(fn ($id) => (string) $id)->all();

    expect($ids)->toContain((string) $publicProfile->id);
    expect($ids)->not->toContain((string) $privateProfile->id);
});

it('clears is_suggestable when an account goes private', function () {
    $user = User::factory()->create();
    $user->refresh();
    $profile = $user->profile;
    $profile->is_suggestable = true;
    $profile->save();

    Passport::actingAs($user, ['write']);

    $this->postJson('/api/v1.2/settings/privacy/private', ['mode' => 'keep-all', 'password' => 'password'])
        ->assertOk();

    $fresh = $profile->fresh();
    expect((bool) $fresh->is_private)->toBeTrue();
    expect((bool) $fresh->is_suggestable)->toBeFalse();
});

it('hides a cached creator and their photos from guests immediately after they go private', function (string $layout) {
    Queue::fake();
    $owner = User::factory()->create();
    $owner->refresh();
    $publicUser = User::factory()->create();
    $publicUser->refresh();
    $ownerStatusIds = [];

    foreach ([$owner, $publicUser] as $user) {
        foreach (range(1, 3) as $i) {
            $status = Status::factory()->photo()->create(['profile_id' => $user->profile_id]);
            Media::create([
                'status_id' => $status->id,
                'profile_id' => $user->profile_id,
                'user_id' => $user->id,
                'media_path' => 'public/m/_v2/'.$user->profile_id.'/'.$status->id.'.jpg',
                'mime' => 'image/jpeg',
                'order' => 1,
            ]);

            if ($user->id === $owner->id) {
                $ownerStatusIds[] = (string) $status->id;
            }
        }
    }

    config([
        'instance.landing.layout' => $layout,
        'instance.landing.featured_creators' => json_encode([$owner->profile_id, $publicUser->profile_id]),
    ]);

    $this->getJson('/api/v1.2/public/landing')
        ->assertOk()
        ->assertJsonCount(2, 'creators')
        ->assertJsonPath('creators.0.account.id', (string) $owner->profile_id)
        ->assertJsonCount($layout === 'spotlight' ? 2 : 0, 'creators.0.more');

    Passport::actingAs($owner, ['write']);
    $this->postJson('/api/v1.2/settings/privacy/private', ['mode' => 'keep-all', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('is_private', true);

    Auth::forgetGuards();
    $this->assertGuest('api');
    $this->assertGuest('web');

    $response = $this->getJson('/api/v1.2/public/landing')
        ->assertOk()
        ->assertJsonCount(1, 'creators')
        ->assertJsonPath('creators.0.account.id', (string) $publicUser->profile_id)
        ->assertJsonMissing(['id' => (string) $owner->profile_id]);

    foreach ($ownerStatusIds as $id) {
        $response->assertJsonMissing(['id' => $id]);
    }

    if ($layout === 'spotlight') {
        $response->assertJsonPath('spotlight', (string) $publicUser->profile_id);
    }

    if ($layout === 'feed') {
        $response->assertJsonCount(3, 'featured');
    }
})->with(['gallery', 'feed', 'spotlight']);
