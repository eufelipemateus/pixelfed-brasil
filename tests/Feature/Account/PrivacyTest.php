<?php

use App\Models\Follower;
use App\Models\Profile;
use App\Models\Status;
use App\Models\User;
use App\Models\UserFilter;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Account Privacy Tests
|--------------------------------------------------------------------------
*/

describe('private profiles', function () {
    it('hides statuses from non-followers on private profile', function () {
        $user = User::factory()->create();
        $user->refresh();
        $private = User::factory()->create();
        $private->refresh();
        $private->profile->update(['is_private' => true]);

        Status::factory()->create([
            'profile_id' => $private->profile_id,
            'type' => 'photo',
            'scope' => 'private',
            'visibility' => 'private',
        ]);

        Passport::actingAs($user, ['read']);

        $this->getJson("/api/v1/accounts/{$private->profile_id}/statuses")
            ->assertOk()
            ->assertExactJson([]);
    });

    it('shows statuses to followers of a private profile', function () {
        $user = User::factory()->create();
        $user->refresh();
        $private = User::factory()->create();
        $private->refresh();
        $private->profile->update(['is_private' => true]);

        $status = Status::factory()->create([
            'profile_id' => $private->profile_id,
            'type' => 'photo',
            'scope' => 'private',
            'visibility' => 'private',
        ]);

        Follower::create([
            'profile_id' => $user->profile_id,
            'following_id' => $private->profile_id,
        ]);

        Passport::actingAs($user, ['read']);

        $this->getJson("/api/v1/accounts/{$private->profile_id}/statuses")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', (string) $status->id);
    });
});

describe('blocked users', function () {
    it('returns empty when viewing a profile that blocked you', function (string $version, string $morphType) {
        $user = User::factory()->create();
        $user->refresh();
        $blocker = User::factory()->create();
        $blocker->refresh();

        Status::factory()->count(3)->create([
            'profile_id' => $blocker->profile_id,
            'type' => 'photo',
            'scope' => 'public',
        ]);

        // Blocker blocks the user
        UserFilter::create([
            'user_id' => $blocker->profile_id,
            'filterable_id' => $user->profile_id,
            'filterable_type' => $morphType,
            'filter_type' => 'block',
        ]);

        Passport::actingAs($user, ['read']);

        $this->getJson("/api/{$version}/accounts/{$blocker->profile_id}/statuses")
            ->assertOk()
            ->assertExactJson([]);
    })->with(['v1', 'v1.2'])->with([Profile::class, 'App\Profile']);

    it('returns empty when viewing a profile you blocked', function (string $version, string $morphType) {
        $viewer = User::factory()->create();
        $viewer->refresh();
        $author = User::factory()->create();
        $author->refresh();

        Status::factory()->photo()->create(['profile_id' => $author->profile_id]);

        UserFilter::create([
            'user_id' => $viewer->profile_id,
            'filterable_id' => $author->profile_id,
            'filterable_type' => $morphType,
            'filter_type' => 'block',
        ]);

        Passport::actingAs($viewer, ['read']);

        $this->getJson("/api/{$version}/accounts/{$author->profile_id}/statuses")
            ->assertOk()
            ->assertExactJson([]);
    })->with(['v1', 'v1.2'])->with([Profile::class, 'App\Profile']);

    it('keeps public posts visible when the blocks concern a third account', function (string $version) {
        $viewer = User::factory()->create();
        $viewer->refresh();
        $author = User::factory()->create();
        $author->refresh();
        $third = User::factory()->create();
        $third->refresh();
        $status = Status::factory()->photo()->create(['profile_id' => $author->profile_id]);

        foreach ([$viewer, $author] as $blocker) {
            UserFilter::create([
                'user_id' => $blocker->profile_id,
                'filterable_id' => $third->profile_id,
                'filterable_type' => Profile::class,
                'filter_type' => 'block',
            ]);
        }

        Passport::actingAs($viewer, ['read']);

        $this->getJson("/api/{$version}/accounts/{$author->profile_id}/statuses")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', (string) $status->id);
    })->with(['v1', 'v1.2']);

    it('does not treat muting a profile as blocking its posts', function () {
        $viewer = User::factory()->create();
        $viewer->refresh();
        $author = User::factory()->create();
        $author->refresh();
        $status = Status::factory()->photo()->create(['profile_id' => $author->profile_id]);

        UserFilter::create([
            'user_id' => $viewer->profile_id,
            'filterable_id' => $author->profile_id,
            'filterable_type' => Profile::class,
            'filter_type' => 'mute',
        ]);

        Passport::actingAs($viewer, ['read']);

        $this->getJson("/api/v1/accounts/{$author->profile_id}/statuses")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', (string) $status->id);
    });

    it('keeps the owners private posts visible when they have blocked another account', function () {
        $owner = User::factory()->create();
        $owner->refresh();
        $other = User::factory()->create();
        $other->refresh();
        $status = Status::factory()->private()->photo()->create(['profile_id' => $owner->profile_id]);

        UserFilter::create([
            'user_id' => $owner->profile_id,
            'filterable_id' => $other->profile_id,
            'filterable_type' => Profile::class,
            'filter_type' => 'block',
        ]);

        Passport::actingAs($owner, ['read']);

        $this->getJson("/api/v1/accounts/{$owner->profile_id}/statuses")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', (string) $status->id)
            ->assertJsonPath('0.visibility', 'private');
    });
});

describe('privacy settings', function () {
    it('toggles account privacy to private', function () {
        $user = User::factory()->create();
        $user->refresh();

        Passport::actingAs($user, ['write']);

        $this->putJson('/api/v1.2/settings/privacy', [
            'is_private' => true,
        ])
            ->assertOk()
            ->assertJsonPath('is_private', true);

        $user->profile->refresh();
        expect((bool) $user->profile->is_private)->toBeTrue();
    });

    it('toggles account privacy to public', function () {
        $user = User::factory()->create();
        $user->refresh();
        $user->profile->update(['is_private' => true]);

        Passport::actingAs($user, ['write']);

        $this->putJson('/api/v1.2/settings/privacy', ['is_private' => false])
            ->assertOk()
            ->assertJsonPath('is_private', false);

        $user->profile->refresh();
        expect((bool) $user->profile->is_private)->toBeFalse();
    });
});
