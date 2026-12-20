<?php

use App\Models\ConfigCache;
use App\Models\User;
use App\Services\ConfigCacheService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Redis;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

function storedCloudStorage(): ?string
{
    return ConfigCache::whereK('pixelfed.cloud_storage')->value('v');
}

beforeEach(function () {
    Redis::spy();
    config(['instance.enable_cc' => true, 'filesystems.cloud' => 's3']);
    ConfigCacheService::put('pixelfed.cloud_storage', false);
    $admin = User::factory()->admin()->create();
    $admin->refresh();
    Passport::actingAs($admin, ['admin:read', 'admin:write']);
});

it('does not enable cloud storage when credentials are missing', function () {
    config(['filesystems.disks.s3.key' => null, 'filesystems.disks.s3.secret' => null]);

    $this->putJson('/api/v1.2/admin/settings', ['storage' => ['primary' => 'cloud']])->assertStatus(422);

    expect(filter_var(storedCloudStorage(), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
});

it('enables cloud storage when credentials are configured', function () {
    ConfigCacheService::put('filesystems.disks.s3.key', 'AKIAKEY');
    ConfigCacheService::put('filesystems.disks.s3.secret', 'shhh-secret');

    $this->putJson('/api/v1.2/admin/settings', ['storage' => ['primary' => 'cloud']])->assertOk();

    expect(filter_var(storedCloudStorage(), FILTER_VALIDATE_BOOLEAN))->toBeTrue();
});

it('disables cloud storage when switching to local', function () {
    ConfigCacheService::put('pixelfed.cloud_storage', true);

    $this->putJson('/api/v1.2/admin/settings', ['storage' => ['primary' => 'local']])->assertOk();

    expect(filter_var(storedCloudStorage(), FILTER_VALIDATE_BOOLEAN))->toBeFalse();
});
