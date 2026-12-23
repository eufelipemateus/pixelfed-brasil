<?php

use App\Models\User;
use App\Services\PendingLoginService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Two-Factor Authentication
|--------------------------------------------------------------------------
|
| 2FA uses a pending-login model: valid credentials for a 2FA-enabled user do
| NOT authenticate the session. Instead a pending login (auth.pending) is
| created and the user is sent to the challenge at /login?step=2fa, where a
| code is submitted to POST /login/2fa.
|
*/

it('redirects a 2fa user to the challenge step after valid credentials', function () {
    $user = User::factory()->create([
        '2fa_enabled' => true,
        '2fa_secret' => 'TESTSECRETKEY123',
    ]);
    $user->refresh();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('login', ['step' => PendingLoginService::STEP_2FA]));

    // Credentials verified but the session is NOT yet authenticated.
    $this->assertGuest();

    // A pending 2FA login was recorded.
    expect(session(PendingLoginService::SESSION_KEY.'.step'))
        ->toBe(PendingLoginService::STEP_2FA);
});

it('renders the 2fa challenge page for a pending login', function () {
    $user = User::factory()->create([
        '2fa_enabled' => true,
        '2fa_secret' => 'TESTSECRETKEY123',
    ]);
    $user->refresh();

    $this->withSession([
        PendingLoginService::SESSION_KEY => [
            'user_id' => $user->id,
            'email' => $user->email,
            'remember' => false,
            'step' => PendingLoginService::STEP_2FA,
            'attempts' => 0,
            'expires_at' => now()->addSeconds(PendingLoginService::TTL_SECONDS)->getTimestamp(),
        ],
    ])
        ->get(route('login', ['step' => PendingLoginService::STEP_2FA]))
        ->assertOk();
});

it('starts 2fa setup after confirming the password', function () {
    $user = User::factory()->create();
    $user->refresh();

    Passport::actingAs($user, ['security:write']);

    $response = $this->postJson('/api/v1.2/settings/security/two-factor/setup', ['password' => 'password'])
        ->assertOk()
        ->assertJsonStructure(['secret', 'otpauth_url', 'qr_code']);

    expect($response->json('secret'))->not->toBeEmpty()
        ->and($user->fresh()->{'2fa_secret'})->toBe($response->json('secret'))
        ->and((bool) $user->fresh()->{'2fa_enabled'})->toBeFalse();
});

it('requires a valid password to start 2fa setup', function (?string $password) {
    $user = User::factory()->create();
    $user->refresh();

    Passport::actingAs($user, ['security:write']);

    $this->postJson('/api/v1.2/settings/security/two-factor/setup', $password === null ? [] : ['password' => $password])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password')
        ->assertJsonMissingPath('secret');

    expect($user->fresh()->{'2fa_secret'})->toBeNull()
        ->and((bool) $user->fresh()->{'2fa_enabled'})->toBeFalse();
})->with(['missing password' => null, 'incorrect password' => 'wrong-password']);

it('requires a valid password to access 2fa recovery codes', function (?string $password) {
    $codes = ['existing-recovery-code'];
    $user = User::factory()->create([
        '2fa_enabled' => true,
        '2fa_secret' => 'JBSWY3DPEHPK3PXP',
        '2fa_backup_codes' => json_encode($codes),
    ]);
    $user->refresh();
    Passport::actingAs($user, ['security:write']);

    $this->postJson('/api/v1.2/settings/security/two-factor/recovery-codes', $password === null ? [] : ['password' => $password])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password')
        ->assertJsonMissingPath('backup_codes');

    expect(json_decode($user->fresh()->{'2fa_backup_codes'}, true))->toBe($codes);
})->with(['missing password' => null, 'incorrect password' => 'wrong-password']);

it('returns 2fa recovery codes after confirming the password', function () {
    $codes = ['existing-recovery-code'];
    $user = User::factory()->create([
        '2fa_enabled' => true,
        '2fa_secret' => 'JBSWY3DPEHPK3PXP',
        '2fa_backup_codes' => json_encode($codes),
    ])->refresh();
    Passport::actingAs($user, ['security:write']);

    $this->postJson('/api/v1.2/settings/security/two-factor/recovery-codes', ['password' => 'password'])
        ->assertOk()
        ->assertJsonPath('backup_codes', $codes)
        ->assertJsonPath('two_factor.enabled', true);
});
