<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Authenticated Route Smoke Tests
|--------------------------------------------------------------------------
|
| These tests verify that routes requiring authentication return expected
| status codes for logged-in users. They catch broken views, missing
| controllers, and auth middleware regressions.
|
*/

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->user->refresh();
    $this->profile = $this->user->profile;
});

test('authenticated user homepage serves the spa', function () {
    $this->actingAs($this->user)
        ->get('/')
        ->assertOk()
        ->assertViewIs('webui');
});

test('settings home page loads for authenticated user', function () {
    $this->actingAs($this->user)
        ->get('/settings')
        ->assertStatus(200);
});

test('settings privacy page loads', function () {
    $this->actingAs($this->user)
        ->get('/settings/privacy')
        ->assertStatus(200);
});

test('settings developers page requires password confirmation', function () {
    $this->actingAs($this->user)
        ->get('/settings/developers')
        ->assertRedirect(route('password.confirm'));
});

test('settings security page loads after password confirmation', function () {
    $this->actingAs($this->user)
        ->withSession(['sudoMode' => time()])
        ->get('/settings/security')
        ->assertStatus(200);
});

test('discover page loads for authenticated user', function () {
    $this->actingAs($this->user)
        ->get('/discover')
        ->assertStatus(200);
});

test('notifications page loads', function () {
    $this->actingAs($this->user)
        ->get('/notifications')
        ->assertStatus(200);
});

test('compose page loads', function () {
    $this->actingAs($this->user)
        ->get('/compose')
        ->assertStatus(200);
});

test('oauth clients endpoint requires password confirmation', function () {
    $this->actingAs($this->user)
        ->getJson('/oauth/clients')
        ->assertStatus(423)
        ->assertJsonPath('message', 'Password confirmation required.');
});

test('settings developers page loads after password confirmation', function () {
    $this->actingAs($this->user)
        ->withSession(['sudoMode' => time()])
        ->get('/settings/developers')
        ->assertStatus(200);
});

test('oauth clients endpoint works for authenticated user', function () {
    $this->actingAs($this->user, 'web')
        ->withSession(['sudoMode' => time()])
        ->getJson('/oauth/clients')
        ->assertOk();
});

test('oauth personal access tokens endpoint works', function () {
    $this->actingAs($this->user, 'web')
        ->withSession(['sudoMode' => time()])
        ->getJson('/oauth/personal-access-tokens')
        ->assertOk();
});

test('direct messages page loads', function () {
    $this->actingAs($this->user)
        ->get('/messages')
        ->assertStatus(200);
});

test('unauthenticated user cannot access settings', function () {
    $this->get('/settings')
        ->assertRedirect('/login');
});

test('unauthenticated user cannot access compose', function () {
    $this->get('/compose')
        ->assertRedirect('/login');
});
