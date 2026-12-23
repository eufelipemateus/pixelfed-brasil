<?php

use App\Models\CuratedRegister;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('keeps applicant supplied text in JSON outside of the admin review page template', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $admin->refresh();

    $record = new CuratedRegister;
    $record->username = 'applicant';
    $record->email = 'applicant@example.com';
    $record->reason_to_join = "Hi {{_c.constructor('alert(document.domain)')()}} please approve me";
    $record->email_verified_at = now();
    $record->save();

    $this->actingAs($admin)
        ->get('/i/admin/onboarding?id='.$record->id)
        ->assertOk()
        ->assertViewIs('webui')
        ->assertDontSee($record->reason_to_join, false)
        ->assertDontSee($record->reason_to_join)
        ->assertDontSee('_c.constructor', false);

    actingAsAdminApi($admin);

    $this->getJson('/api/v1.2/admin/onboarding/'.$record->id)
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertJsonPath('id', (string) $record->id)
        ->assertJsonPath('answer', $record->reason_to_join);
});
