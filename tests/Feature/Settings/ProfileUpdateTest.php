<?php

use App\Mail\PasswordChange;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Settings Profile Update Tests
|--------------------------------------------------------------------------
*/

describe('profile update', function () {
    it('updates the display name', function () {
        $user = User::factory()->create();
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->patchJson('/api/v1/accounts/update_credentials', [
            'display_name' => 'New Display Name',
        ])
            ->assertOk();

        $user->profile->refresh();
        expect($user->profile->name)->toBe('New Display Name');
    });

    it('updates the bio', function () {
        $user = User::factory()->create();
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->patchJson('/api/v1/accounts/update_credentials', [
            'note' => 'This is my updated bio',
        ])
            ->assertOk();

        $user->profile->refresh();
        expect($user->profile->bio)->toContain('This is my updated bio');
    });

    it('rejects a bio exceeding max length', function () {
        $user = User::factory()->create();
        $user->refresh();
        Passport::actingAs($user, ['write']);
        $maxLen = config('pixelfed.max_bio_length', 125);

        $this->patchJson('/api/v1/accounts/update_credentials', [
            'note' => str_repeat('a', $maxLen + 10),
        ])
            ->assertUnprocessable()->assertJsonValidationErrors('note');
    });

    it('rejects an invalid website URL', function () {
        $user = User::factory()->create();
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->putJson('/api/v1.2/settings/links', [
            'fields' => [],
            'website' => 'not-a-url',
        ])
            ->assertUnprocessable()->assertJsonValidationErrors('website');
    });

    it('accepts a valid website URL', function () {
        $user = User::factory()->create();
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->putJson('/api/v1.2/settings/links', [
            'fields' => [],
            'website' => 'https://example.com',
        ])
            ->assertOk();

        $user->profile->refresh();
        expect($user->profile->website)->toBe('https://example.com');
    });
});

describe('password change', function () {
    it('changes password with correct current password', function () {
        Mail::fake();

        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->postJson('/api/v1.2/settings/password', [
            'current_password' => 'old-password',
            'password' => 'new-secure-pass-123',
            'password_confirmation' => 'new-secure-pass-123',
        ])
            ->assertOk();

        $user->refresh();
        expect(Hash::check('new-secure-pass-123', $user->password))->toBeTrue();

        Mail::assertSent(PasswordChange::class);
    });

    it('rejects password change with wrong current password', function () {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->postJson('/api/v1.2/settings/password', [
            'current_password' => 'wrong-password',
            'password' => 'new-secure-pass-123',
            'password_confirmation' => 'new-secure-pass-123',
        ])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $user->refresh();
        expect(Hash::check('old-password', $user->password))->toBeTrue();
    });

    it('rejects password change when new password is same as current', function () {
        $user = User::factory()->create([
            'password' => Hash::make('same-password'),
        ]);
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->postJson('/api/v1.2/settings/password', [
            'current_password' => 'same-password',
            'password' => 'same-password',
            'password_confirmation' => 'same-password',
        ])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    });

    it('rejects password shorter than minimum length', function () {
        $user = User::factory()->create([
            'password' => Hash::make('old-password'),
        ]);
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->postJson('/api/v1.2/settings/password', [
            'current_password' => 'old-password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
    });

    it('requires the current password to change the password', function () {
        $user = User::factory()->create();
        $user->refresh();
        Passport::actingAs($user, ['read', 'write', 'security:write']);

        $this->postJson('/api/v1.2/settings/password', [
            'password' => 'new-secure-pass-123',
            'password_confirmation' => 'new-secure-pass-123',
        ])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
    });
});
