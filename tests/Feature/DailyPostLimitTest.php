<?php

use App\Models\Status;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('stops another post when the configured daily limit is reached', function () {
    config([
        'pixelfed.limit_daily_posts.enabled' => true,
        'pixelfed.limit_daily_posts.limit' => 1,
        'pixelfed.limit_daily_posts.user_exceptions' => false,
    ]);

    $user = User::factory()->create();
    $user->refresh();

    expect(AccountService::canPost($user))->toBeTrue();

    Status::factory()->create([
        'profile_id' => $user->profile_id,
        'scope' => 'public',
        'type' => 'photo',
    ]);

    expect(AccountService::canPost($user))->toBeFalse();
});
