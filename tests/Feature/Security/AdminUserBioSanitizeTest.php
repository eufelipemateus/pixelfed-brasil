<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Queue::fake();
});

it('sanitizes the bio when an admin edits a user', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->refresh();
    $user = User::factory()->create();
    $user->refresh();

    actingAsAdminApi($admin);

    $this->putJson('/api/v1.2/admin/users/'.$user->id, [
        'name' => 'Test User',
        'bio' => '<img src=x onerror=alert(1)>Hello <b>world</b>',
        'website' => '',
    ])
        ->assertOk()
        ->assertJsonPath('details.bio', 'Hello world');

    $bio = (string) $user->profile->fresh()->bio;

    expect($bio)->not->toContain('<img')
        ->and($bio)->not->toContain('onerror')
        ->and($bio)->not->toContain('<b>')
        ->and($bio)->toContain('Hello world');
});

it('clears the bio when an admin submits it empty', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->refresh();
    $user = User::factory()->create();
    $user->refresh();
    $user->profile->bio = 'Old bio';
    $user->profile->save();

    actingAsAdminApi($admin);

    $this->putJson('/api/v1.2/admin/users/'.$user->id, [
        'name' => 'Test User',
        'bio' => '',
        'website' => '',
    ])
        ->assertOk()
        ->assertJsonPath('details.bio', '');

    expect($user->profile->fresh()->bio)->toBeNull();
});
