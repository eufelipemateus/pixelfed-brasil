<?php

use App\Models\Profile;
use App\Models\User;
use App\Models\UserFilter;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Account Mute/Block Tests
|--------------------------------------------------------------------------
*/

describe('mute', function () {
    it('mutes another user', function () {
        $user = User::factory()->create();
        $user->refresh();
        $target = User::factory()->create();
        $target->refresh();

        Passport::actingAs($user, ['write']);

        $this->postJson("/api/v1/accounts/{$target->profile_id}/mute")
            ->assertOk()
            ->assertJsonPath('muting', true);

        expect(UserFilter::where('user_id', $user->profile_id)
            ->where('filterable_id', $target->profile_id)
            ->where('filter_type', 'mute')
            ->exists()
        )->toBeTrue();
    });

    it('prevents muting yourself', function () {
        $user = User::factory()->create();
        $user->refresh();

        Passport::actingAs($user, ['write']);

        $this->postJson("/api/v1/accounts/{$user->profile_id}/mute")
            ->assertUnprocessable()
            ->assertJsonPath('error', 'You cannot mute yourself');

        expect(UserFilter::where('user_id', $user->profile_id)->exists())->toBeFalse();
    });

    it('rejects muting a nonexistent account', function () {
        $user = User::factory()->create();
        $user->refresh();

        Passport::actingAs($user, ['write']);

        $this->postJson('/api/v1/accounts/999999999/mute')
            ->assertNotFound();

        expect(UserFilter::where('user_id', $user->profile_id)->exists())->toBeFalse();
    });

    it('unmutes a previously muted user', function () {
        $user = User::factory()->create();
        $user->refresh();
        $target = User::factory()->create();
        $target->refresh();

        UserFilter::create([
            'user_id' => $user->profile_id,
            'filterable_id' => $target->profile_id,
            'filterable_type' => Profile::class,
            'filter_type' => 'mute',
        ]);

        Passport::actingAs($user, ['write']);

        $this->postJson("/api/v1/accounts/{$target->profile_id}/unmute")
            ->assertOk()
            ->assertJsonPath('muting', false);

        expect(UserFilter::where('user_id', $user->profile_id)
            ->where('filterable_id', $target->profile_id)
            ->where('filter_type', 'mute')
            ->exists()
        )->toBeFalse();
    });
});

describe('block', function () {
    it('blocks another user', function () {
        $user = User::factory()->create();
        $user->refresh();
        $target = User::factory()->create();
        $target->refresh();

        Passport::actingAs($user, ['write']);

        $this->postJson("/api/v1/accounts/{$target->profile_id}/block")
            ->assertOk()
            ->assertJsonPath('blocking', true);

        expect(UserFilter::where('user_id', $user->profile_id)
            ->where('filterable_id', $target->profile_id)
            ->where('filter_type', 'block')
            ->exists()
        )->toBeTrue();
    });

    it('prevents blocking yourself', function () {
        $user = User::factory()->create();
        $user->refresh();

        Passport::actingAs($user, ['write']);

        $this->postJson("/api/v1/accounts/{$user->profile_id}/block")
            ->assertStatus(400)
            ->assertJsonPath('error', 'You cannot block yourself');

        expect(UserFilter::where('user_id', $user->profile_id)->exists())->toBeFalse();
    });

    it('prevents blocking an admin', function () {
        $user = User::factory()->create();
        $user->refresh();
        $admin = User::factory()->admin()->create();
        $admin->refresh();

        Passport::actingAs($user, ['write']);

        $this->postJson("/api/v1/accounts/{$admin->profile_id}/block")
            ->assertStatus(400)
            ->assertJsonPath('error', 'You cannot block an admin');

        expect(UserFilter::where('user_id', $user->profile_id)->exists())->toBeFalse();
    });

    it('rejects blocking an account that has migrated', function () {
        $user = User::factory()->create();
        $user->refresh();

        $target = User::factory()->create();
        $target->refresh();
        $destination = User::factory()->create();
        $destination->refresh();
        $target->profile->update(['moved_to_profile_id' => $destination->profile_id]);

        Passport::actingAs($user, ['write']);

        $this->postJson("/api/v1/accounts/{$target->profile_id}/block")
            ->assertUnprocessable()
            ->assertJsonPath('error', 'Cannot block an account that has migrated!');

        expect(UserFilter::where('user_id', $user->profile_id)->exists())->toBeFalse();
    });
});
