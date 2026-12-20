<?php

namespace Tests\Feature;

use App\Enums\StatusEnums;
use App\Models\Profile;
use App\Services\ActivityPubDeliveryService;
use App\Services\Federation\OutboxService;
use App\Services\InstanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class ProfileStatusEnumTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('profiles')) {
            Schema::create('profiles', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('username')->unique();
                $table->string('name')->nullable();
                $table->string('domain')->nullable();
                $table->string('remote_url')->nullable();
                $table->boolean('is_private')->default(false);
                $table->unsignedInteger('status_count')->default(0);
                $table->unsignedInteger('following_count')->default(0);
                $table->unsignedInteger('followers_count')->default(0);
                $table->text('private_key')->nullable();
                $table->text('public_key')->nullable();
                $table->string('status')->nullable();
                $table->unsignedBigInteger('moved_to_profile_id')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('statuses')) {
            Schema::create('statuses', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('profile_id');
                $table->string('scope')->default('public');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('avatars')) {
            Schema::create('avatars', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->unsignedBigInteger('profile_id');
                $table->string('media_path')->nullable();
                $table->string('remote_url')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function test_status_constants_match_nullable_database_values(): void
    {
        $profile = $this->createProfile([
            'status' => null,
            'private_key' => 'test-private-key',
        ]);

        $this->assertSame(StatusEnums::ACTIVE, $profile->fresh()->status);
        $this->assertSame('banned', StatusEnums::BANNED);

        foreach ([StatusEnums::DISABLED, StatusEnums::SUSPENDED, StatusEnums::DELETE_QUEUE, StatusEnums::DELETED, StatusEnums::BANNED, StatusEnums::ACTIVE] as $status) {
            $profile->status = $status;
            $profile->save();

            $this->assertSame($status, $profile->fresh()->status);
            $this->assertSame($status, $profile->fresh()->getRawOriginal('status'));
        }
    }

    public function test_upstream_guards_accept_the_local_status_constants(): void
    {
        $profile = $this->createProfile(['status' => null]);

        $this->assertTrue(StatusEnums::isActive($profile->fresh()->status));
        $this->assertTrue(StatusEnums::isActive(StatusEnums::ACTIVE));
        $this->assertFalse(StatusEnums::isActive(StatusEnums::SUSPENDED));
    }

    public function test_active_local_profile_can_queue_activitypub_delivery(): void
    {
        config(['app.env' => 'testing']);
        $profile = $this->createProfile([
            'status' => null,
            'private_key' => 'test-private-key',
        ]);
        Cache::put('helpers:url:public-ips:'.hash('xxh128', 'remote.example'), ['203.0.113.40'], 3600);
        Cache::put(InstanceService::CACHE_KEY_BANNED_DOMAINS, [], 3600);

        $this->assertNull(ActivityPubDeliveryService::queue()
            ->from($profile)
            ->to('https://remote.example/inbox')
            ->payload(['type' => 'Follow'])
            ->send());
    }

    public function test_inactive_local_profiles_cannot_queue_activitypub_delivery(): void
    {
        foreach ([StatusEnums::DISABLED, StatusEnums::SUSPENDED, StatusEnums::DELETE_QUEUE, StatusEnums::DELETED, StatusEnums::BANNED] as $status) {
            $profile = $this->createProfile([
                'status' => $status,
                'private_key' => 'test-private-key',
            ]);

            try {
                ActivityPubDeliveryService::queue()->from($profile)->to('https://example.com/inbox')->payload(['type' => 'Follow'])->send();
                $this->fail("{$status} profile was allowed to deliver");
            } catch (InvalidArgumentException $exception) {
                $this->assertSame('Inactive profiles cannot sign outgoing ActivityPub deliveries.', $exception->getMessage());
            }
        }
    }

    public function test_active_profile_outbox_does_not_enter_blocked_account_validation(): void
    {
        config([
            'instance.enable_cc' => false,
            'federation.activitypub.enabled' => true,
            'federation.activitypub.outbox' => true,
        ]);
        $profile = $this->createProfile(['status' => null]);

        $outbox = OutboxService::collection($profile, 0);

        $this->assertSame('OrderedCollection', $outbox['type']);
    }

    public function test_webfinger_accepts_active_profile_and_rejects_inactive_profiles(): void
    {
        config(['federation.webfinger.enabled' => true, 'pixelfed.domain.app' => 'pixelfed.test']);
        $active = $this->createProfile(['username' => 'active_user', 'status' => null]);

        $this->getJson(route('well-known.webfinger', ['resource' => 'https://pixelfed.test/users/'.$active->username]))
            ->assertOk();

        foreach ([StatusEnums::DISABLED, StatusEnums::SUSPENDED, StatusEnums::DELETE_QUEUE, StatusEnums::DELETED, StatusEnums::BANNED] as $index => $status) {
            $profile = $this->createProfile(['username' => 'blocked_'.$index, 'status' => $status]);
            $this->getJson(route('well-known.webfinger', ['resource' => 'https://pixelfed.test/users/'.$profile->username]))
                ->assertStatus(400);
        }
    }

    private function createProfile(array $attributes = []): Profile
    {
        return Profile::create(array_merge([
            'username' => 'status_'.str()->random(12),
            'domain' => null,
            'is_private' => false,
            'status_count' => 0,
            'following_count' => 0,
            'followers_count' => 0,
        ], $attributes));
    }
}
