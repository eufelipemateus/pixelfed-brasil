<?php

use App\Jobs\InternalPipeline\DesactiveInactiveUserJob;
use App\Models\Notification;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->notificationDispatcher = Notification::getEventDispatcher();
    Notification::unsetEventDispatcher();
});

afterEach(function () {
    Notification::setEventDispatcher($this->notificationDispatcher);
});

it('keeps inactive admins active while deactivating eligible members', function () {
    Mail::fake();

    $adminWithoutActivity = User::factory()->admin()->unverified()->create([
        'created_at' => now()->subDays(61),
        'last_active_at' => null,
    ]);
    $memberWithoutActivity = User::factory()->unverified()->create([
        'created_at' => now()->subDays(61),
        'last_active_at' => null,
    ]);
    $adminWithOldActivity = User::factory()->admin()->create([
        'last_active_at' => now()->subDays(181),
    ]);
    $memberWithOldActivity = User::factory()->create([
        'last_active_at' => now()->subDays(181),
    ]);

    foreach ([$adminWithoutActivity, $memberWithoutActivity, $adminWithOldActivity, $memberWithOldActivity] as $user) {
        $profile = Profile::factory()->create(['user_id' => $user->id, 'username' => $user->username]);
        $user->profile_id = $profile->id;
        $user->save();
    }

    (new DesactiveInactiveUserJob)->handle();

    expect($adminWithoutActivity->fresh()->status)->toBeNull()
        ->and($adminWithoutActivity->fresh()->profile->status)->toBeNull()
        ->and($adminWithOldActivity->fresh()->status)->toBeNull()
        ->and($adminWithOldActivity->fresh()->profile->status)->toBeNull()
        ->and($memberWithoutActivity->fresh()->status)->toBe('disabled')
        ->and($memberWithOldActivity->fresh()->status)->toBe('disabled');
});
