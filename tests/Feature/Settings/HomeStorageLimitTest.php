<?php

use App\Models\Media;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Settings home storage-limit computation
|--------------------------------------------------------------------------
|
| /settings/home computed percentUsed by dividing by max_account_size * 1024
| unconditionally. When that config resolved to 0 or '' (a valid .env state,
| especially with account limits disabled) the page threw
| DivisionByZeroError/TypeError and 500'd — even though the view only shows the
| storage bar when enforce_account_limit is on.
|
*/

it('loads settings home when the account-size limit is zero', function () {
    config([
        'pixelfed.enforce_account_limit' => true,
        'pixelfed.max_account_size' => 0,
    ]);

    $user = User::factory()->create();
    $user->refresh();

    Passport::actingAs($user, ['read']);
    $this->getJson('/api/v1.2/settings/account')
        ->assertOk()->assertJsonPath('storage', ['used' => 0, 'limit' => 0, 'percent' => 0]);
});

it('loads settings home when the account-size limit is an empty string', function () {
    config([
        'pixelfed.enforce_account_limit' => true,
        'pixelfed.max_account_size' => '',
    ]);

    $user = User::factory()->create();
    $user->refresh();

    Passport::actingAs($user, ['read']);
    $this->getJson('/api/v1.2/settings/account')
        ->assertOk()->assertJsonPath('storage', ['used' => 0, 'limit' => 0, 'percent' => 0]);
});

it('loads settings home when account limits are disabled', function () {
    config([
        'pixelfed.enforce_account_limit' => false,
        'pixelfed.max_account_size' => 0,
    ]);

    $user = User::factory()->create();
    $user->refresh();

    Passport::actingAs($user, ['read']);
    $this->getJson('/api/v1.2/settings/account')
        ->assertOk()->assertJsonPath('storage', null);
});

it('shows the storage bar with a valid account-size limit', function () {
    config([
        'pixelfed.enforce_account_limit' => true,
        'pixelfed.max_account_size' => 1000000,
    ]);

    $user = User::factory()->create();
    $user->refresh();

    $status = Status::factory()->create(['profile_id' => $user->profile_id]);
    Media::create([
        'profile_id' => $user->profile_id,
        'status_id' => $status->id,
        'user_id' => $user->id,
        'media_path' => 'public/m/_v2/'.$user->profile_id.'/'.$status->id.'.jpg',
        'mime' => 'image/jpeg',
        'size' => 256000000,
        'order' => 1,
    ]);

    Passport::actingAs($user, ['read']);
    $this->getJson('/api/v1.2/settings/account')
        ->assertOk()
        ->assertJsonPath('storage', ['used' => 256000000, 'limit' => 1024000000, 'percent' => 25]);
});
