<?php

use App\Models\User;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config(['cache.default' => 'array', 'instance.restricted.enabled' => false]);
    Redis::spy();
});

it('sends the New and Popular labels to account clients with their colors', function () {
    Cache::flush();

    $user = User::factory()->create()->refresh();
    $profile = $user->profile;

    expect(AccountService::get($profile->id)['label'])->toMatchArray([
        'label' => 'New',
        'background_color' => '#dcfce7',
        'text_color' => '#15803d',
    ]);
    $this->getJson('/api/v1.2/profiles/'.$user->username)
        ->assertOk()
        ->assertJsonPath('account.label.label', 'New');

    $profile->update(['is_popular' => true]);
    AccountService::del($profile->id);

    expect(AccountService::get($profile->id)['label'])->toMatchArray([
        'label' => 'Popular',
        'background_color' => '#FEF9C3',
        'text_color' => '#CA8A04',
    ]);
    $this->getJson('/api/v1.2/profiles/'.$user->username)
        ->assertOk()
        ->assertJsonPath('account.label.label', 'Popular');

    $profile->update(['is_popular' => false, 'created_at' => now()->subDays(8)]);
    AccountService::del($profile->id);

    expect(AccountService::get($profile->id)['label'])->toBeNull();
});

it('keeps the Admin label ahead of Popular', function () {
    Cache::flush();

    $admin = User::factory()->admin()->create()->refresh();
    $admin->profile->update(['is_popular' => true]);

    expect(AccountService::get($admin->profile_id)['label']['label'])->toBe('Admin');
});
