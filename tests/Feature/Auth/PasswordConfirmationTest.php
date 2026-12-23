<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Password Confirmation (Sudo Mode)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    // password.confirm is throttled; clear limiter state so earlier tests in
    // the shared-process suite do not push these requests into a 429.
    Cache::flush();
});

it('renders the password confirmation page', function () {
    $user = User::factory()->create();
    $user->refresh();

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee(__('Confirm your password'));
});

it('confirms password with correct credentials', function () {
    $user = User::factory()->create([
        'password' => Hash::make('my-password'),
    ]);
    $user->refresh();

    $this->actingAs($user)
        ->post('/i/auth/sudo', [
            'password' => 'my-password',
        ])->assertRedirect()
        ->assertSessionHas('auth.password_confirmed_at');

    $this->actingAs($user)
        ->get('/settings/developers')
        ->assertOk();
});

it('rejects password confirmation with wrong password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('my-password'),
    ]);
    $user->refresh();

    $this->actingAs($user)
        ->post('/i/auth/sudo', [
            'password' => 'wrong-password',
        ])->assertRedirect()
        ->assertSessionHasErrors('password')
        ->assertSessionMissing('auth.password_confirmed_at');
});

it('redirects the protected developer page to password confirmation', function () {
    $user = User::factory()->create()->refresh();

    $this->actingAs($user)
        ->get('/settings/developers')
        ->assertRedirect(route('password.confirm'));
});

it('renders settings pages without password confirmation', function () {
    $user = User::factory()->create();
    $user->refresh();

    $settingsRoutes = [
        '/settings/security',
        '/settings/applications',
        '/settings/data-export',
    ];

    foreach ($settingsRoutes as $route) {
        $this->actingAs($user)
            ->get($route)
            ->assertOk()
            ->assertViewIs('webui');
    }
});

it('requires password confirmation before creating a personal access token', function () {
    $user = User::factory()->create()->refresh();
    config(['instance.oauth.pat_enabled' => true]);

    $this->actingAs($user, 'web')
        ->postJson('/oauth/personal-access-tokens', ['name' => 'my PAT', 'scopes' => ['read']])
        ->assertStatus(423)
        ->assertJson(['message' => 'Password confirmation required.']);

    $this->assertDatabaseCount('oauth_access_tokens', 0);
});

it('rejects data export without a valid password', function (?string $password) {
    $user = User::factory()->create()->refresh();
    Passport::actingAs($user, ['read']);

    $this->postJson('/api/v1.2/settings/export/following', $password === null ? [] : ['password' => $password])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');
})->with(['missing password' => null, 'incorrect password' => 'wrong-password']);

it('allows data export with the correct password', function () {
    $user = User::factory()->create()->refresh();
    Passport::actingAs($user, ['read']);

    $this->postJson('/api/v1.2/settings/export/following', ['password' => 'password'])
        ->assertOk()
        ->assertDownload('pixelfed-following.json')
        ->assertStreamedContent('[]');
});
