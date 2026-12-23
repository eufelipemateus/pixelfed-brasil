<?php

use App\Models\Media;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Labs settings must not touch the Privacy "Show on Directory" preference
|--------------------------------------------------------------------------
|
| The Labs form previously carried dead profile_suggestions handling whose
| else-branch forced profiles.is_suggestable = false on every save, silently
| reverting the user's Privacy directory opt-in. Dark mode (the only live
| control) is now handled elsewhere, so Labs no longer writes to the profile.
|
*/

beforeEach(function () {
    config(['instance.landing.layout' => 'gallery']);
    config(['instance.enable_cc' => false]);
});

it('does not clear is_suggestable when following the labs redirect and saving accessibility', function () {
    $user = User::factory()->create();
    $user->refresh();

    $profile = $user->profile;
    $profile->is_suggestable = true;
    $profile->save();

    expect((bool) $profile->fresh()->is_suggestable)->toBeTrue();

    $this->actingAs($user)
        ->get('/settings/labs')
        ->assertRedirect('/settings');

    Passport::actingAs($user, ['read', 'write']);
    $this->putJson('/api/v1.2/settings/accessibility', ['reduce_motion' => true])
        ->assertOk()->assertJsonPath('reduce_motion', true);

    expect((bool) $profile->fresh()->is_suggestable)
        ->toBeTrue('saving accessibility must not revert the Privacy directory opt-in');
});

it('keeps the featured profile on the guest landing page after an accessibility save', function () {
    $user = User::factory()->create();
    $user->refresh();

    $profile = $user->profile;
    $profile->is_private = false;
    $profile->is_suggestable = true;
    $profile->save();

    $status = Status::factory()->photo()->create(['profile_id' => $profile->id]);
    Media::create([
        'status_id' => $status->id,
        'profile_id' => $profile->id,
        'user_id' => $user->id,
        'media_path' => 'public/m/_v2/'.$profile->id.'/'.$status->id.'.jpg',
        'mime' => 'image/jpeg',
        'order' => 1,
    ]);
    config(['instance.landing.featured_creators' => json_encode([$profile->id])]);

    $before = $this->getJson('/api/v1.2/public/landing')->assertOk()->json('creators');
    $idsBefore = collect($before)->pluck('account.id')->map(fn ($id) => (string) $id)->all();
    expect($idsBefore)->toContain((string) $profile->id);

    Passport::actingAs($user, ['write']);
    $this->putJson('/api/v1.2/settings/accessibility', ['reduce_motion' => true])
        ->assertOk()->assertJsonPath('reduce_motion', true);

    expect((bool) $profile->fresh()->is_suggestable)->toBeTrue();
    // Recompute the public listing so a warm response cannot mask a regression.
    Cache::forget('pf:public:landing:creators:v2:1:'.md5((string) $profile->id));
    auth('api')->forgetUser();
    auth()->shouldUse('web');

    $after = $this->getJson('/api/v1.2/public/landing')->assertOk()->json('creators');
    $idsAfter = collect($after)->pluck('account.id')->map(fn ($id) => (string) $id)->all();
    expect($idsAfter)->toContain((string) $profile->id);
});
