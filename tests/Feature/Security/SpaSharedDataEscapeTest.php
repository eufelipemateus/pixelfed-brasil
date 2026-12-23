<?php

use App\Models\User;
use App\Services\AccountService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

it('keeps profile data out of executable SPA markup and exposes translation availability via API', function () {
    config([
        'translation.enabled' => true,
        'instance.enable_cc' => false,
    ]);

    $user = User::factory()->create();
    $user->refresh();

    $closingScript = '</script><script>alert(1)</script>';
    // WebUiMeta strips literal tags before decoding entities. The decoded
    // payload must still be escaped when Blade writes the metadata.
    $encodedScript = htmlspecialchars($closingScript, ENT_QUOTES, 'UTF-8');
    $user->profile->update(['name' => $encodedScript]);
    AccountService::del($user->profile_id);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertViewIs('webui')
        ->assertDontSee($closingScript, false);

    // Profile metadata is rendered by Blade; account data is fetched as JSON.
    $this->get('/@'.$user->username)
        ->assertOk()
        ->assertSee($encodedScript, false)
        ->assertDontSee($closingScript, false);

    Passport::actingAs($user, ['read']);

    $this->getJson('/api/v1/accounts/verify_credentials')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('display_name', $encodedScript);

    $this->getJson('/api/v1.2/translation')
        ->assertOk()
        ->assertJsonPath('enabled', true);
});
