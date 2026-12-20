<?php

use App\Models\AutospamCustomTokens;
use App\Models\Instance;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $admin = User::factory()->admin()->create();
    $admin->refresh();
    Passport::actingAs($admin, ['admin:read', 'admin:write']);
});

describe('admin server restrictions', function () {
    it('rejects a server without a restriction', function () {
        $this->postJson('/api/v1.2/admin/servers', [
            'domain' => 'flags.example',
            'blocked' => false,
            'unlisted' => false,
            'sensitive' => false,
        ])->assertStatus(422);

        expect(Instance::whereDomain('flags.example')->exists())->toBeFalse();
    });

    it('stores boolean restriction flags', function () {
        $this->postJson('/api/v1.2/admin/servers', [
            'domain' => 'banned.example',
            'blocked' => true,
            'sensitive' => 1,
            'unlisted' => '1',
        ])->assertCreated();

        $instance = Instance::whereDomain('banned.example')->firstOrFail();
        expect((int) $instance->banned)->toBe(1);
        expect((int) $instance->auto_cw)->toBe(1);
        expect((int) $instance->unlisted)->toBe(1);
    });
});

describe('autospam custom tokens', function () {
    it('requires explicit weight and active values', function () {
        $this->postJson('/api/v1.2/admin/autospam/words', [
            'token' => 'free-money',
            'category' => 'spam',
        ])->assertStatus(422);

        expect(AutospamCustomTokens::whereToken('free-money')->exists())->toBeFalse();
    });

    it('rejects a non numeric weight', function () {
        $this->postJson('/api/v1.2/admin/autospam/words', [
            'token' => 'bad-weight',
            'weight' => ['1'],
            'category' => 'spam',
            'active' => true,
        ])->assertStatus(422);
    });
});
