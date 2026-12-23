<?php

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function ausUser(string $username, array $profile = [], array $attrs = []): User
{
    $user = User::factory()->create(['username' => $username]);
    $user->refresh();

    if ($profile) {
        Profile::whereKey($user->profile_id)->update($profile);
    }

    if ($attrs) {
        User::whereKey($user->id)->update($attrs);
    }

    return $user->refresh();
}

function ausSearch($test, string $q, bool $trashed = false): array
{
    $admin = User::where('username', 'searchadmin')->first()
        ?? User::factory()->admin()->create(['username' => 'searchadmin']);
    $admin->refresh();

    $query = ['q' => $q];
    if ($trashed) {
        $query['trashed'] = '1';
    }

    actingAsAdminApi($admin);

    $users = $test->getJson('/api/v1.2/admin/users?'.http_build_query($query))
        ->assertOk()->json('data');

    return collect($users)->pluck('username')->reject(fn ($u) => $u === 'searchadmin')->sort()->values()->all();
}

it('matches bios containing the term when there is no wildcard', function () {
    ausUser('spammerone', ['bio' => 'Cheap followers, DM me on t.me/cheapfollows']);
    ausUser('spammertwo', ['bio' => 'T.ME/casino deals']);
    ausUser('photographer', ['bio' => 'Landscape photos from Alberta']);

    expect(ausSearch($this, 'bio:t.me'))->toBe(['spammerone', 'spammertwo']);
});

it('anchors bio patterns that use a wildcard', function () {
    ausUser('starts', ['bio' => 'join t.me/deals']);
    ausUser('middle', ['bio' => 'please join t.me/deals']);

    expect(ausSearch($this, 'bio:join*'))->toBe(['starts']);
});

it('treats percent and underscore as literal characters', function () {
    ausUser('underscore', ['bio' => 'tg: t.me/cheap_deals']);
    ausUser('lookalike', ['bio' => 'tg: t.me/cheapXdeals']);

    expect(ausSearch($this, 'bio:cheap_deals'))->toBe(['underscore']);
    expect(ausSearch($this, 'bio:100%'))->toBe([]);
});

it('matches websites exactly when there is no wildcard', function () {
    ausUser('exactsite', ['website' => 'https://t.me/foo']);
    ausUser('longersite', ['website' => 'https://t.me/foobar']);

    expect(ausSearch($this, 'website:https://t.me/foo'))->toBe(['exactsite']);
});

it('matches websites with wildcards', function () {
    ausUser('sitea', ['website' => 'https://t.me/foo']);
    ausUser('siteb', ['website' => 'http://t.me/bar']);
    ausUser('sitec', ['website' => 'https://pixelfed.org']);

    expect(ausSearch($this, 'website:*t.me*'))->toBe(['sitea', 'siteb']);
});

it('still searches usernames by default', function () {
    ausUser('casinobot', ['bio' => 'nothing here']);
    ausUser('photographer', ['bio' => 'casino']);

    expect(ausSearch($this, 'casino'))->toBe(['casinobot']);
});

it('keeps the search applied when showing deleted accounts', function () {
    ausUser('deletedspam', ['bio' => 't.me/spam'], ['status' => 'deleted']);
    ausUser('queuedspam', ['bio' => 't.me/spam'], ['status' => 'delete']);
    ausUser('pendingspam', ['bio' => 't.me/spam'], ['delete_after' => now()->addMonth()]);
    ausUser('activespam', ['bio' => 't.me/spam']);
    ausUser('suspendedspam', ['bio' => 't.me/spam'], ['status' => 'suspended']);
    ausUser('deletedother', ['bio' => 'just photos'], ['delete_after' => now()->addMonth()]);
    ausUser('removedother', ['bio' => 'just photos'], ['status' => 'deleted']);

    expect(ausSearch($this, 'bio:t.me', true))->toBe(['deletedspam', 'pendingspam', 'queuedspam']);
});

it('keeps the default account states when trashed is false', function () {
    ausUser('activephoto');
    ausUser('disabledphoto', [], ['status' => 'disabled']);
    ausUser('suspendedphoto', [], ['status' => 'suspended']);
    ausUser('deletedphoto', [], ['status' => 'deleted']);
    ausUser('queuedphoto', [], ['status' => 'delete']);

    expect(ausSearch($this, 'photo'))->toBe(['activephoto', 'disabledphoto', 'suspendedphoto']);

    $this->getJson('/api/v1.2/admin/users?q=photo&trashed=0')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('meta.total', 3);
});

it('combines trashed searches with network country and account filters', function () {
    ausUser('deletedmatch', [], ['status' => 'deleted', 'signup_asn' => 14061, 'signup_country' => 'US']);
    ausUser('pendingmatch', [], ['delete_after' => now()->addDay(), 'signup_asn' => 14061, 'signup_country' => 'US']);
    ausUser('othernetwork', [], ['status' => 'deleted', 'signup_asn' => 64500, 'signup_country' => 'US']);
    ausUser('othercountry', [], ['delete_after' => now()->addDay(), 'signup_asn' => 14061, 'signup_country' => 'BR']);
    ausUser('activematch', [], ['signup_asn' => 14061, 'signup_country' => 'US']);
    ausUser('suspendedpending', [], ['status' => 'suspended', 'delete_after' => now()->addDay()]);
    ausUser('suspendedactive', [], ['status' => 'suspended']);
    actingAsAdminApi();

    $data = $this->getJson('/api/v1.2/admin/users?trashed=1&network=14061&country=us')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->json('data');

    expect(collect($data)->pluck('username')->sort()->values()->all())->toBe(['deletedmatch', 'pendingmatch']);

    $this->getJson('/api/v1.2/admin/users?trashed=1&filter=suspended')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.username', 'suspendedpending');
});

it('applies the trashed search to account exports too', function () {
    ausUser('deletedmatch', ['bio' => 't.me/spam'], ['status' => 'deleted']);
    ausUser('pendingmatch', ['bio' => 't.me/spam'], ['delete_after' => now()->addDay()]);
    ausUser('activematch', ['bio' => 't.me/spam']);
    ausUser('deletedother', ['bio' => 'just photos'], ['status' => 'deleted']);
    actingAsAdminApi();

    $response = $this->get('/api/v1.2/admin/users/export?trashed=1&q=bio:t.me')->assertOk();
    $rows = collect(explode("\n", trim($response->streamedContent())))
        ->skip(1)
        ->map(fn ($row) => str_getcsv($row, ',', '"', '')[1])
        ->sort()->values()->all();

    expect($rows)->toBe(['deletedmatch', 'pendingmatch']);
});

it('rejects invalid trashed filters', function (string $path) {
    actingAsAdminApi();

    $this->getJson($path.'?trashed=invalid')->assertUnprocessable()->assertJsonValidationErrors('trashed');
})->with(['/api/v1.2/admin/users', '/api/v1.2/admin/users/export']);

it('shows a scheduled deletion in both the user list and detail', function () {
    $pending = ausUser('pendingphoto', [], ['delete_after' => now()->addDay()]);
    actingAsAdminApi();

    $this->getJson('/api/v1.2/admin/users?q=pendingphoto')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.status', 'deleting');

    $this->getJson('/api/v1.2/admin/users/'.$pending->id)
        ->assertOk()
        ->assertJsonPath('status', 'deleting');
});
