<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\TransientToken;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    // password.confirm is throttled; clear limiter state so earlier tests in
    // the shared-process suite do not push these requests into a 429.
    Cache::flush();
});

/*
|--------------------------------------------------------------------------
| Privacy "make account private" dangerzone round-trip
|--------------------------------------------------------------------------
|
| The privacy API requires the current password in the request. A prior
| sudo session must not authorize the operation by itself. The legacy sudo
| screen still supports safe return URLs for its remaining callers.
|
*/

it('rejects a privacy request without a password even with a confirmed session', function () {
    $user = User::factory()->create();
    $user->refresh();
    $confirmedAt = time();
    $origin = config('app.url');
    $port = parse_url($origin, PHP_URL_PORT);
    config(['sanctum.stateful' => [parse_url($origin, PHP_URL_HOST).($port ? ':'.$port : '')]]);

    $response = $this->actingAs($user, 'web')
        ->withHeader('Origin', $origin)
        ->withSession(['auth.password_confirmed_at' => $confirmedAt, 'sudoMode' => $confirmedAt])
        ->postJson('/api/v1.2/settings/privacy/private', [
            'mode' => 'remove-all',
            'duration' => 60,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $request = $response->baseRequest;
    expect($request->hasSession())->toBeTrue()
        ->and($request->attributes->get('sanctum'))->toBeTrue()
        ->and($request->user()->id)->toBe($user->id)
        ->and($request->user()->token())->toBeInstanceOf(TransientToken::class)
        ->and($request->session()->get('auth.password_confirmed_at'))->toBe($confirmedAt)
        ->and($request->session()->get('sudoMode'))->toBe($confirmedAt);

    expect((bool) $user->profile->fresh()->is_private)->toBeFalse();
});

it('honors a same-origin redirect param through the password confirmation round-trip', function () {
    $user = User::factory()->create(['password' => Hash::make('secret-password')]);
    $user->refresh();

    // Visiting the sudo screen with a redirect param records the intended URL.
    $this->actingAs($user)
        ->get(route('password.confirm', ['redirect' => '/settings/privacy']))
        ->assertOk();

    // Confirming the password returns the user to that intended URL.
    $this->actingAs($user)
        ->post(route('password.confirm'), ['password' => 'secret-password'])
        ->assertRedirect('/settings/privacy');
});

it('ignores an off-site redirect param to prevent open redirects', function () {
    $user = User::factory()->create(['password' => Hash::make('secret-password')]);
    $user->refresh();

    $this->actingAs($user)
        ->get(route('password.confirm', ['redirect' => 'https://evil.test/phish']))
        ->assertOk();

    // The off-site URL must not become the intended redirect.
    $this->actingAs($user)
        ->post(route('password.confirm'), ['password' => 'secret-password'])
        ->assertRedirect();

    expect(session('url.intended'))->not->toBe('https://evil.test/phish');
});
