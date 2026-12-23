<?php

use App\Enums\StatusEnums;
use App\Jobs\DeletePipeline\DeleteAccountPipeline;
use App\Models\User;
use App\Services\RegistrationBlockService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

it('allows an active account to request permanent deletion through the API', function () {
    config(['pixelfed.account_deletion' => true]);
    Queue::fake();

    $user = User::factory()->create()->refresh();
    expect($user->profile->status)->toBe(StatusEnums::ACTIVE);
    Passport::actingAs($user, ['write', 'security:write']);

    $this->postJson('/api/v2.1/account/remove/permanent', [
        'current_password' => 'password',
    ])->assertOk()->assertJson(['message' => 'Account deleted']);

    expect($user->fresh()->status)->toBe(StatusEnums::DELETE_QUEUE);
    expect($user->profile->fresh()->status)->toBe(StatusEnums::DELETE_QUEUE);
    Queue::assertPushed(DeleteAccountPipeline::class);
});

it('rejects permanent deletion for an inactive profile', function () {
    config(['pixelfed.account_deletion' => true]);
    Queue::fake();

    $user = User::factory()->create()->refresh();
    $user->profile->update(['status' => StatusEnums::SUSPENDED]);
    Passport::actingAs($user, ['write', 'security:write']);

    $this->postJson('/api/v2.1/account/remove/permanent', [
        'current_password' => 'password',
    ])->assertStatus(400);

    Queue::assertNotPushed(DeleteAccountPipeline::class);
});

it('shows the linked user status in the profile diagnostic command', function () {
    $user = User::factory()->create()->refresh();

    $this->artisan('status:profile', ['id' => (string) $user->profile_id])
        ->assertSuccessful();
});

it('shows enum statuses when scanning blocked registrations', function () {
    RegistrationBlockService::store('ip', 'exact', '203.0.113.8');
    User::factory()->create(['app_register_ip' => '203.0.113.8']);
    User::factory()->create([
        'app_register_ip' => '203.0.113.8',
        'status' => StatusEnums::SUSPENDED,
    ]);

    expect(Artisan::call('admin:registration-blocks', ['action' => 'scan', '--days' => 0]))->toBe(0);
    expect(Artisan::output())->toContain('active', 'suspended');
});

it('serializes user and profile statuses as database values', function () {
    $user = User::factory()->create()->refresh();

    foreach ([$user, $user->profile] as $model) {
        $model->makeVisible('status');

        foreach ([StatusEnums::ACTIVE, StatusEnums::SUSPENDED] as $status) {
            $model->status = $status;
            $model->save();
            $model->refresh();

            expect($model->status)->toBe($status);
            expect($model->toArray()['status'])->toBe($status->value());
            expect(json_decode(json_encode($model), true)['status'])->toBe($status->value());
        }
    }
});
