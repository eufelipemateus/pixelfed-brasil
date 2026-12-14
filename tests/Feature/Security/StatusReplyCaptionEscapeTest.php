<?php

use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    Redis::spy();
});

it('does not render markup stored in captions on the reply permalink page', function () {
    $user = User::factory()->create();
    $user->refresh();

    $parent = Status::factory()->create([
        'profile_id' => $user->profile_id,
        'caption' => '</script><script>alert(3)</script><img src=x onerror=alert(1)>parent text',
    ]);

    $reply = Status::factory()->create([
        'profile_id' => $user->profile_id,
        'in_reply_to_id' => $parent->id,
        'in_reply_to_profile_id' => $user->profile_id,
        'caption' => '<svg onload=alert(2)>reply text',
    ]);

    $this->get('/p/'.$user->username.'/'.$reply->id)
        ->assertOk()
        ->assertSee('parent text')
        ->assertSee('reply text')
        ->assertDontSee('</script><script>alert(3)', false)
        ->assertDontSee('<img src=x onerror', false)
        ->assertDontSee('<svg onload', false);
});
