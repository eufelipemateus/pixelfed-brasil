<?php

use App\Models\AccountLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Laravel\Passport\Passport;
use PragmaRX\Google2FA\Google2FA;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Removing 2FA must require proof of the second factor
|--------------------------------------------------------------------------
|
| securityTwoFactorUpdate previously disabled 2FA on password/sudo alone, so
| anyone with an authenticated session could permanently remove 2FA without
| the device. Removal now requires a current TOTP code or an unused backup
| code, and writes an audit log entry.
|
*/

beforeEach(function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    config(['instance.enable_cc' => false]);
});

function twoFactorUser(array $backupCodes = ['BACKUPCODEONE12345678901']): User
{
    $google2fa = new Google2FA;
    $secret = $google2fa->generateSecretKey();

    $user = User::factory()->create([
        '2fa_enabled' => true,
        '2fa_secret' => $secret,
        '2fa_backup_codes' => json_encode($backupCodes),
        '2fa_setup_at' => now(),
    ]);
    $user->refresh();

    return $user;
}

it('rejects removal when no code is supplied', function () {
    $user = twoFactorUser();

    Passport::actingAs($user, ['security:write']);
    $this->deleteJson('/api/v1.2/settings/security/two-factor', [])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    $fresh = $user->fresh();
    expect((bool) $fresh->{'2fa_enabled'})->toBeTrue();
    expect($fresh->{'2fa_secret'})->not->toBeNull();
});

it('rejects removal with an invalid code', function () {
    $user = twoFactorUser();

    Passport::actingAs($user, ['security:write']);
    $this->deleteJson('/api/v1.2/settings/security/two-factor', ['code' => str_pad((string) (((int) (new Google2FA)->getCurrentOtp($user->{'2fa_secret'}) + 1) % 1000000), 6, '0', STR_PAD_LEFT)])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    $fresh = $user->fresh();
    expect((bool) $fresh->{'2fa_enabled'})->toBeTrue();
    expect($fresh->{'2fa_secret'})->not->toBeNull();
});

it('removes 2FA with a valid TOTP code and writes an audit log', function () {
    $user = twoFactorUser();
    $code = (new Google2FA)->getCurrentOtp($user->{'2fa_secret'});

    Passport::actingAs($user, ['security:write']);
    $this->deleteJson('/api/v1.2/settings/security/two-factor', ['code' => $code])
        ->assertOk()
        ->assertJsonPath('two_factor.enabled', false)->assertJsonPath('two_factor.recovery_codes_remaining', 0);

    $fresh = $user->fresh();
    expect((bool) $fresh->{'2fa_enabled'})->toBeFalse();
    expect($fresh->{'2fa_secret'})->toBeNull();
    expect($fresh->{'2fa_backup_codes'})->toBeNull();
    expect($fresh->{'2fa_setup_at'})->toBeNull();

    expect(AccountLog::whereUserId($user->id)->whereAction('account.security.2fa.remove')->exists())->toBeTrue();
});

it('removes 2FA with a valid backup code', function () {
    $backup = 'BACKUPCODEONE12345678901';
    $user = twoFactorUser([$backup, 'SECONDBACKUPCODE12345678']);

    Passport::actingAs($user, ['security:write']);
    $this->deleteJson('/api/v1.2/settings/security/two-factor', ['code' => $backup])
        ->assertOk()
        ->assertJsonPath('two_factor.enabled', false)->assertJsonPath('two_factor.recovery_codes_remaining', 0);

    $fresh = $user->fresh();
    expect((bool) $fresh->{'2fa_enabled'})->toBeFalse();
    expect($fresh->{'2fa_secret'})->toBeNull();
});

it('rejects removal without the security write scope', function () {
    $user = twoFactorUser();
    $code = (new Google2FA)->getCurrentOtp($user->{'2fa_secret'});

    Passport::actingAs($user, ['read', 'write', 'security:read']);
    $this->deleteJson('/api/v1.2/settings/security/two-factor', ['code' => $code])
        ->assertForbidden();

    expect((bool) $user->fresh()->{'2fa_enabled'})->toBeTrue();
});
