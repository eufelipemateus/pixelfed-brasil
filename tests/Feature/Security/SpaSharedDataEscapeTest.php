<?php

use App\Models\User;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(LazilyRefreshDatabase::class);

it('keeps profile data inside the SPA script and exposes translation availability', function () {
    config([
        'exp.spa' => true,
        'pixelfed.translation.enabled' => true,
        'pixelfed.translation.users_limited' => false,
    ]);

    $user = User::factory()->create();
    $user->refresh();

    $closingScript = '</script><script>alert(1)</script>';
    Cache::put(AccountService::CACHE_KEY.$user->profile_id, [
        'username' => $user->username,
        'name' => $closingScript,
    ], 60);

    $this->actingAs($user)
        ->get('/i/web')
        ->assertOk()
        ->assertSee('can_translate: true', false)
        ->assertSee('\u003C\/script\u003E', false)
        ->assertDontSee($closingScript, false);
});
