<?php

use App\Models\Report;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Report Tests
|--------------------------------------------------------------------------
*/

describe('report submission', function () {
    it('creates a report for a status', function () {
        $user = User::factory()->create();
        $user->refresh();
        $other = User::factory()->create();
        $other->refresh();
        $status = Status::factory()->create([
            'profile_id' => $other->profile_id,
            'type' => 'photo',
        ]);

        Passport::actingAs($user, ['write']);

        $this->postJson('/api/v1.1/report', [
            'report_type' => 'spam',
            'object_type' => 'post',
            'object_id' => $status->id,
            'message' => 'This is spam content',
        ])
            ->assertOk();

        $this->assertDatabaseHas('reports', [
            'profile_id' => $user->profile_id,
            'object_id' => $status->id,
            'object_type' => Status::class,
            'type' => 'spam',
            'message' => 'This is spam content',
        ]);
    });

    it('rejects report with invalid type', function () {
        $user = User::factory()->create();
        $user->refresh();

        Passport::actingAs($user, ['write']);

        $this->postJson('/api/v1.1/report', [
            'report_type' => 'invalid_type',
            'object_type' => 'post',
            'object_id' => 1,
        ])
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'ERROR_INVALID_PARAMS');

        expect(Report::count())->toBe(0);
    });

    it('validates required fields', function () {
        $user = User::factory()->create();
        $user->refresh();

        Passport::actingAs($user, ['write']);

        $this->postJson('/api/v1.1/report', [])
            ->assertStatus(400)
            ->assertJsonPath('error_code', 'ERROR_INVALID_PARAMS');

        expect(Report::count())->toBe(0);
    });

    it('requires authentication', function () {
        $this->postJson('/api/v1.1/report', [
            'report_type' => 'spam',
            'object_type' => 'post',
            'object_id' => 1,
        ])->assertUnauthorized();

        expect(Report::count())->toBe(0);
    });
});
