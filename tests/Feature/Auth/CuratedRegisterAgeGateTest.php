<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\MessageBag;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Curated registration age gate must be enforced server-side
|--------------------------------------------------------------------------
|
| Step 1's age verification was client-side only, and a Blade $errors->any()
| short-circuit let a user who first failed step 2 skip the date-of-birth
| prompt entirely. proceed() now validates the date of birth on step 1,
| so a client-supplied age_verified flag cannot bypass the gate.
|
*/

beforeEach(function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    config(['instance.enable_cc' => false]);
    config(['instance.curated_registration.enabled' => true]);
    config(['pixelfed.open_registration' => false]);
    config(['instance.curated_registration.state.fallback_on_closed_reg' => true]);
    config(['instance.curated_registration.state.only_enabled_on_closed_reg' => false]);
    config(['pixelfed.min_registration_age' => 16]);
});

it('rejects step 1 without age verification', function () {
    $this->post('/auth/sign_up', ['step' => 1])
        ->assertRedirect('/auth/sign_up')
        ->assertSessionHasErrors('dob')
        ->assertSessionMissing('cur-step');
});

it('rejects a client age verification flag without a date of birth', function () {
    $this->post('/auth/sign_up', ['step' => 1, 'age_verified' => '1'])
        ->assertRedirect('/auth/sign_up')
        ->assertSessionHasErrors('dob')
        ->assertSessionMissing('cur-step');
});

it('rejects a date of birth below the minimum age despite a client verification flag', function () {
    $this->post('/auth/sign_up', [
        'step' => 1,
        'dob' => now()->subYears(16)->addDay()->toDateString(),
        'age_verified' => '1',
    ])->assertRedirect('/auth/sign_up')
        ->assertSessionHasErrors('dob')
        ->assertSessionMissing('cur-step');
});

it('rejects an invalid date of birth', function () {
    $this->post('/auth/sign_up', ['step' => 1, 'dob' => 'not-a-date'])
        ->assertRedirect('/auth/sign_up')
        ->assertSessionHasErrors('dob')
        ->assertSessionMissing('cur-step');
});

it('advances past step 1 at the minimum age without a client verification flag', function () {
    $this->post('/auth/sign_up', ['step' => 1, 'dob' => now()->subYears(16)->toDateString()])
        ->assertOk()
        ->assertSessionHasNoErrors()
        ->assertSessionHas('cur-step', 1)
        ->assertViewHas('step', 2);
});

it('does not expose an errors-based bypass of the age gate', function () {
    // Simulate the old exploit: a prior request flashed validation errors,
    // then step 1 is submitted with no age verification. It must still fail.
    $this->from('/auth/sign_up')
        ->withSession(['errors' => new MessageBag(['password' => ['bad']])])
        ->post('/auth/sign_up', ['step' => 1])
        ->assertRedirect('/auth/sign_up')
        ->assertSessionHasErrors('dob')
        ->assertSessionMissing('cur-step');
});
