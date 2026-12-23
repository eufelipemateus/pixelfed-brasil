<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Passport\Passport;
use PragmaRX\Google2FA\Google2FA;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| 2FA setup must not expose backup codes before verification
|--------------------------------------------------------------------------
|
| The setup GET page generated, persisted, and rendered backup codes into the
| HTML before the user proved possession of the authenticator, and regenerated
| them on every refresh (invalidating copied codes). Backup codes are now
| created and returned only after the TOTP code verifies, and are not present
| in the setup page source.
|
*/

beforeEach(function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    config(['instance.enable_cc' => false]);
});

it('does not return or persist backup codes when provisioning the authenticator', function () {
    $user = User::factory()->create(['2fa_enabled' => false]);
    $user->refresh();

    Passport::actingAs($user, ['security:read', 'security:write']);
    $response = $this->postJson('/api/v1.2/settings/security/two-factor/setup', ['password' => 'password'])
        ->assertOk()->assertJsonStructure(['secret', 'otpauth_url', 'qr_code'])->assertJsonMissingPath('backup_codes');

    // A secret is provisioned (needed to add the authenticator)...
    $user->refresh();
    expect($user->{'2fa_secret'})->not->toBeNull();

    // ...but backup codes are not generated until the authenticator is confirmed.
    expect($user->{'2fa_backup_codes'})->toBeNull();

    expect($response->json('secret'))->toBe($user->{'2fa_secret'});

    $this->getJson('/api/v1.2/settings/security')->assertOk()
        ->assertJsonPath('two_factor.enabled', false)
        ->assertJsonPath('two_factor.recovery_codes_remaining', 0)
        ->assertJsonMissingPath('backup_codes');
});

it('generates backup codes only after a valid code is verified', function () {
    $user = User::factory()->create(['2fa_enabled' => false]);
    $user->refresh();

    // Establish a secret as the setup API would.
    $secret = (new Google2FA)->generateSecretKey(32);
    $user->{'2fa_secret'} = $secret;
    $user->save();

    $code = (new Google2FA)->getCurrentOtp($secret);

    Passport::actingAs($user, ['security:write']);
    $json = $this->postJson('/api/v1.2/settings/security/two-factor/confirm', ['code' => $code])
        ->assertOk()
        ->assertJsonPath('two_factor.enabled', true)
        ->json();

    // Codes returned once in the response...
    expect($json['backup_codes'] ?? null)->toBeArray();
    expect(count($json['backup_codes']))->toBeGreaterThan(0);

    // ...and now persisted + 2FA enabled.
    $user->refresh();
    expect((bool) $user->{'2fa_enabled'})->toBeTrue();
    expect($user->{'2fa_backup_codes'})->not->toBeNull();
    expect(json_decode($user->{'2fa_backup_codes'}, true))->toBe($json['backup_codes']);
});

it('does not generate backup codes on an invalid verification', function () {
    $user = User::factory()->create(['2fa_enabled' => false]);
    $user->refresh();

    $user->{'2fa_secret'} = (new Google2FA)->generateSecretKey(32);
    $user->save();

    Passport::actingAs($user, ['security:write']);
    $code = str_pad((string) (((int) (new Google2FA)->getCurrentOtp($user->{'2fa_secret'}) + 1) % 1000000), 6, '0', STR_PAD_LEFT);
    $this->postJson('/api/v1.2/settings/security/two-factor/confirm', ['code' => $code])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    $user->refresh();
    expect((bool) $user->{'2fa_enabled'})->toBeFalse();
    expect($user->{'2fa_backup_codes'})->toBeNull();
});
