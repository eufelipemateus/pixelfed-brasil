<?php

use App\Models\User;
use App\Models\UserSetting;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

it('updates one email preference without resetting the others', function () {
    $user = User::factory()->create();
    $user->refresh();
    Passport::actingAs($user, ['read', 'write']);

    $settings = UserSetting::firstOrCreate(['user_id' => $user->id]);
    $settings->send_email_new_follower = true;
    $settings->send_email_on_like = true;
    $settings->save();
    Cache::put(AccountService::CACHE_PF_ACCT_SETTINGS_KEY.$user->profile_id, ['stale' => true]);

    $this->putJson('/api/v1.2/settings/notifications', ['send_email_on_like' => false])
        ->assertOk()
        ->assertJsonPath('send_email_on_like', false)
        ->assertJsonPath('send_email_new_follower', true);

    expect((bool) $settings->fresh()->send_email_on_like)->toBeFalse()
        ->and((bool) $settings->fresh()->send_email_new_follower)->toBeTrue()
        ->and(Cache::has(AccountService::CACHE_PF_ACCT_SETTINGS_KEY.$user->profile_id))->toBeFalse();
});

it('validates email preferences as booleans', function () {
    $user = User::factory()->create();
    $user->refresh();
    Passport::actingAs($user, ['read', 'write']);

    $this->putJson('/api/v1.2/settings/notifications', ['send_email_on_dm' => 'sometimes'])
        ->assertStatus(422);
});
