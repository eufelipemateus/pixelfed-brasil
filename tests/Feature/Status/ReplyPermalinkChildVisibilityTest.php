<?php

use App\Models\Follower;
use App\Models\Status;
use App\Models\User;
use App\Services\FollowerService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Private child replies must not leak on the reply permalink page
|--------------------------------------------------------------------------
|
| /p/{username}/{id} serves the SPA, which loads child replies from
| /api/v1.2/statuses/{id}/comments. A private child's identity, permalink
| and text must be absent for guests and non-followers, and present for
| the child's author and followers.
|
*/

function makeUser(bool $private = false): User
{
    $user = User::factory()->create();
    $user->refresh();
    if ($private) {
        $user->profile->update(['is_private' => true]);
    }

    return $user;
}

function buildThreadWithChild(string $childScope, string $marker, bool $privateAuthor): array
{
    $pOwner = makeUser();
    $p = Status::factory()->create([
        'profile_id' => $pOwner->profile_id,
        'scope' => 'public',
        'type' => 'photo',
    ]);

    $rOwner = makeUser();
    $r = Status::factory()->create([
        'profile_id' => $rOwner->profile_id,
        'scope' => 'public',
        'type' => 'reply',
        'in_reply_to_id' => $p->id,
        'in_reply_to_profile_id' => $pOwner->profile_id,
    ]);

    $cOwner = makeUser($privateAuthor);
    $child = Status::factory()->create([
        'profile_id' => $cOwner->profile_id,
        'scope' => $childScope,
        'visibility' => $childScope,
        'type' => 'reply',
        'in_reply_to_id' => $r->id,
        'in_reply_to_profile_id' => $rOwner->profile_id,
        'caption' => $marker,
        'rendered' => '<p>'.$marker.'</p>',
    ]);

    return compact('rOwner', 'r', 'cOwner', 'child');
}

it('hides a private child reply from a guest', function () {
    $marker = 'secretguest'.uniqid();
    ['rOwner' => $rOwner, 'r' => $r, 'cOwner' => $cOwner, 'child' => $child] = buildThreadWithChild('private', $marker, true);

    $response = $this->get("/p/{$rOwner->profile->username}/{$r->id}");

    $response->assertOk();
    $response->assertDontSee($cOwner->profile->username);
    $response->assertDontSee("/p/{$cOwner->profile->username}/{$child->id}");
    $response->assertDontSee($marker);

    $this->getJson("/api/v1.2/statuses/{$r->id}/comments")
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonMissing(['id' => (string) $child->id])
        ->assertJsonMissing(['username' => $cOwner->username])
        ->assertDontSee($marker, false);
});

it('hides a private child reply from a non-follower', function () {
    $marker = 'secretnonfollow'.uniqid();
    ['rOwner' => $rOwner, 'r' => $r, 'cOwner' => $cOwner, 'child' => $child] = buildThreadWithChild('private', $marker, true);

    $viewer = makeUser();

    $response = $this->actingAs($viewer)->get("/p/{$rOwner->profile->username}/{$r->id}?fs=1");

    $response->assertOk();
    $response->assertDontSee($cOwner->profile->username);
    $response->assertDontSee("/p/{$cOwner->profile->username}/{$child->id}");
    $response->assertDontSee($marker);

    $this->getJson("/api/v1.2/statuses/{$r->id}/comments")
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonMissing(['id' => (string) $child->id])
        ->assertJsonMissing(['username' => $cOwner->username])
        ->assertDontSee($marker, false);
});

it('shows a private child reply to its author', function () {
    $marker = 'secretauthor'.uniqid();
    ['rOwner' => $rOwner, 'r' => $r, 'cOwner' => $cOwner, 'child' => $child] = buildThreadWithChild('private', $marker, true);

    $response = $this->actingAs($cOwner)->get("/p/{$rOwner->profile->username}/{$r->id}?fs=1");

    $response->assertOk()->assertViewIs('webui');

    $this->getJson("/api/v1.2/statuses/{$r->id}/comments")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', (string) $child->id)
        ->assertJsonPath('data.0.account.username', $cOwner->username)
        ->assertJsonPath('data.0.url', $child->url())
        ->assertJsonPath('data.0.content', $marker);
});

it('shows a private child reply to a follower', function () {
    $marker = 'secretfollower'.uniqid();
    ['rOwner' => $rOwner, 'r' => $r, 'cOwner' => $cOwner, 'child' => $child] = buildThreadWithChild('private', $marker, true);

    $viewer = makeUser();
    Follower::create([
        'profile_id' => $viewer->profile_id,
        'following_id' => $cOwner->profile_id,
        'local_profile' => true,
    ]);
    FollowerService::add($viewer->profile_id, $cOwner->profile_id);

    $response = $this->actingAs($viewer)->get("/p/{$rOwner->profile->username}/{$r->id}?fs=1");

    $response->assertOk()->assertViewIs('webui');

    $this->getJson("/api/v1.2/statuses/{$r->id}/comments")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', (string) $child->id)
        ->assertJsonPath('data.0.account.username', $cOwner->username)
        ->assertJsonPath('data.0.url', $child->url())
        ->assertJsonPath('data.0.content', $marker);
});

it('shows a public child reply to a guest', function () {
    $marker = 'publicchild'.uniqid();
    ['rOwner' => $rOwner, 'r' => $r, 'cOwner' => $cOwner, 'child' => $child] = buildThreadWithChild('public', $marker, false);

    $response = $this->get("/p/{$rOwner->profile->username}/{$r->id}");

    $response->assertOk()->assertViewIs('webui');

    $this->getJson("/api/v1.2/statuses/{$r->id}/comments")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', (string) $child->id)
        ->assertJsonPath('data.0.account.username', $cOwner->username)
        ->assertJsonPath('data.0.url', $child->url())
        ->assertJsonPath('data.0.content', $marker);
});
