<?php

use App\Models\Follower;
use App\Models\Status;
use App\Models\User;
use App\Services\FollowerService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Comment on Private Post - Access Control Tests
|--------------------------------------------------------------------------
|
| Ensures that non-followers are denied and followers are allowed to
| comment on private posts via the API used by the SPA.
|
*/

describe('commenting on private posts', function () {
    it('denies non-follower from commenting on a private post', function () {
        $owner = User::factory()->create();
        $owner->refresh();

        $commenter = User::factory()->create();
        $commenter->refresh();

        $status = Status::factory()->private()->create([
            'profile_id' => $owner->profile->id,
        ]);

        Passport::actingAs($commenter, ['write']);

        $this->postJson('/api/v1/statuses', [
            'in_reply_to_id' => $status->id,
            'status' => 'This should be denied',
        ])
            ->assertNotFound();

        $this->assertDatabaseMissing('statuses', ['in_reply_to_id' => $status->id]);
    });

    it('allows a follower to comment on a private post', function () {
        $owner = User::factory()->create();
        $owner->refresh();

        $commenter = User::factory()->create();
        $commenter->refresh();

        Follower::create([
            'profile_id' => $commenter->profile->id,
            'following_id' => $owner->profile->id,
        ]);

        FollowerService::add($commenter->profile->id, $owner->profile->id);

        $status = Status::factory()->private()->create([
            'profile_id' => $owner->profile->id,
        ]);

        Passport::actingAs($commenter, ['write']);

        $this->postJson('/api/v1/statuses', [
            'in_reply_to_id' => $status->id,
            'status' => 'This should be allowed',
        ])
            ->assertOk()
            ->assertJsonPath('in_reply_to_id', (string) $status->id)
            ->assertJsonPath('visibility', 'private');

        $this->assertDatabaseHas('statuses', [
            'in_reply_to_id' => $status->id,
            'profile_id' => $commenter->profile_id,
            'caption' => 'This should be allowed',
            'scope' => 'private',
        ]);
    });

    it('allows the post owner to comment on their own private post', function () {
        $owner = User::factory()->create();
        $owner->refresh();

        $status = Status::factory()->private()->create([
            'profile_id' => $owner->profile->id,
        ]);

        Passport::actingAs($owner, ['write']);

        $this->postJson('/api/v1/statuses', [
            'in_reply_to_id' => $status->id,
            'status' => 'Owner commenting on own post',
        ])
            ->assertOk()
            ->assertJsonPath('in_reply_to_id', (string) $status->id)
            ->assertJsonPath('visibility', 'private');

        $this->assertDatabaseHas('statuses', [
            'in_reply_to_id' => $status->id,
            'profile_id' => $owner->profile_id,
            'caption' => 'Owner commenting on own post',
            'scope' => 'private',
        ]);
    });

    it('denies unauthenticated users from commenting', function () {
        $owner = User::factory()->create();
        $owner->refresh();

        $status = Status::factory()->private()->create([
            'profile_id' => $owner->profile->id,
        ]);

        $this->postJson('/api/v1/statuses', [
            'in_reply_to_id' => $status->id,
            'status' => 'Anonymous comment',
        ])->assertUnauthorized();

        $this->assertDatabaseMissing('statuses', ['in_reply_to_id' => $status->id]);
    });
});
