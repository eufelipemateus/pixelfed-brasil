<?php

use App\Models\StaffRole;
use App\Models\User;
use App\Services\Admin\StaffService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Admin Access Security Tests
|--------------------------------------------------------------------------
|
| These tests verify that users without staff permissions cannot access
| admin functionality through web or API routes, and that staff remain
| limited by their granted areas and API scopes.
|
*/

describe('web admin routes deny non-admin users', function () {
    it('blocks non-admin from admin dashboard', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();

        $this->actingAs($user)
            ->withSession(['sudoMode' => time()])
            ->get('/i/admin/dashboard')
            ->assertRedirect(config('app.url'));
    });

    it('blocks non-admin from admin users page', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();

        $this->actingAs($user)
            ->withSession(['sudoMode' => time()])
            ->get('/i/admin/users/1')
            ->assertRedirect(config('app.url'));
    });

    it('blocks non-admin from admin reports', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();

        $this->actingAs($user)
            ->withSession(['sudoMode' => time()])
            ->get('/i/admin/reports')
            ->assertRedirect(config('app.url'));
    });

    it('blocks non-admin from admin settings', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();

        $this->actingAs($user)
            ->withSession(['sudoMode' => time()])
            ->get('/i/admin/settings')
            ->assertRedirect(config('app.url'));
    });

    it('blocks non-admin from admin instances', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();

        $this->actingAs($user)
            ->withSession(['sudoMode' => time()])
            ->get('/i/admin/servers')
            ->assertRedirect(config('app.url'));
    });

    it('blocks non-admin from curated onboarding', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();

        $this->actingAs($user)
            ->withSession(['sudoMode' => time()])
            ->get('/i/admin/onboarding')
            ->assertRedirect(config('app.url'));
    });
});

describe('API admin routes deny non-admin users', function () {
    it('blocks non-admin from admin stats API', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();
        Passport::actingAs($user, ['admin:read']);

        $this->getJson('/api/v1.2/admin/overview')
            ->assertForbidden();
    });

    it('blocks non-admin from admin users list API', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();
        Passport::actingAs($user, ['admin:read']);

        $this->getJson('/api/v1.2/admin/users')
            ->assertForbidden();
    });

    it('blocks non-admin from admin config API', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();
        Passport::actingAs($user, ['admin:read']);

        $this->getJson('/api/v1.2/admin/settings')
            ->assertForbidden();
    });

    it('blocks non-admin from admin instances API', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();
        Passport::actingAs($user, ['admin:read']);

        $this->getJson('/api/v1.2/admin/servers')
            ->assertForbidden();
    });

    it('blocks non-admin from admin reports API', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();
        Passport::actingAs($user, ['admin:read']);

        $this->getJson('/api/v1.2/admin/reports')
            ->assertForbidden();
    });

    it('blocks non-admin from v1 admin domain blocks', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();
        Passport::actingAs($user, ['admin:read']);

        $this->getJson('/api/v1/admin/domain_blocks')
            ->assertForbidden();
    });

    it('blocks non-admin from internal admin API', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();

        Passport::actingAs($user, ['admin:read']);

        $this->getJson('/api/v1.2/admin/counts')->assertForbidden();
    });

    it('blocks non-admin from admin settings fetch', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();

        Passport::actingAs($user, ['admin:read']);

        $this->getJson('/api/v1.2/admin/settings')->assertForbidden();
    });
});

describe('admin write operations deny non-admin users', function () {
    it('blocks non-admin from admin user actions', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();
        Passport::actingAs($user, ['admin:write']);

        $target = User::factory()->create(['is_admin' => false])->refresh();
        $this->postJson('/api/v1.2/admin/users/'.$target->id.'/action', ['action' => 'suspend'])
            ->assertForbidden();
        expect($target->fresh()->status)->toBeNull();

        $this->postJson('/api/v1/admin/domain_blocks', [
            'domain' => 'evil.example.com',
        ])->assertForbidden();
    });

    it('blocks non-admin from deleting domain blocks', function () {
        $user = User::factory()->create(['is_admin' => false]);
        $user->refresh();
        Passport::actingAs($user, ['admin:write']);

        $this->deleteJson('/api/v1/admin/domain_blocks/1')
            ->assertForbidden();
    });
});

describe('unauthenticated admin access', function () {
    it('redirects unauthenticated users from admin dashboard', function () {
        $this->get('/i/admin/dashboard')->assertRedirect('/login');
    });

    it('returns 401 for unauthenticated admin API requests', function () {
        $this->getJson('/api/v1.2/admin/overview')
            ->assertUnauthorized();
    });

    it('returns 401 for unauthenticated v1 admin API', function () {
        $this->getJson('/api/v1/admin/domain_blocks')
            ->assertUnauthorized();
    });
});

describe('admin access granted to admin users', function () {
    it('allows admin to access dashboard', function () {
        $admin = User::factory()->admin()->create();
        $admin->refresh();

        $this->actingAs($admin)
            ->withSession(['sudoMode' => time()])
            ->get('/i/admin/dashboard')
            ->assertOk();
    });

    it('allows admin to access admin stats API', function () {
        $admin = User::factory()->admin()->create();
        $admin->refresh();
        Passport::actingAs($admin, ['admin:read']);

        $this->getJson('/api/v1.2/admin/overview')
            ->assertOk();
    });

    it('allows admin to access instance stats API when is_admin is a boolean', function () {
        // Postgres hydrates the boolean `is_admin` column to a PHP bool, so
        // the guard must accept `true` and not just the integer 1. Force the
        // boolean here so the test is driver-independent (SQLite hydrates 1).
        $admin = User::factory()->admin()->create();
        $admin->refresh();
        $admin->is_admin = true;
        Passport::actingAs($admin, ['admin:read']);

        $this->getJson('/api/admin/instance/stats')
            ->assertOk();
    });

    it('allows admin to access admin users API', function () {
        $admin = User::factory()->admin()->create();
        $admin->refresh();
        Passport::actingAs($admin, ['admin:read']);

        $this->getJson('/api/v1.2/admin/users')
            ->assertOk();
    });

    it('allows admin to access v1 admin domain blocks', function () {
        $admin = User::factory()->admin()->create();
        $admin->refresh();
        Passport::actingAs($admin, ['admin:read']);

        $this->getJson('/api/v1/admin/domain_blocks')
            ->assertOk();
    });
});

describe('admin API scopes and staff permissions', function () {
    it('requires the read scope even for admins', function () {
        $admin = User::factory()->admin()->create()->refresh();
        Passport::actingAs($admin, ['admin:write']);

        $this->getJson('/api/v1.2/admin/users')->assertForbidden();

        Passport::actingAs($admin, ['admin:read']);
        $this->getJson('/api/v1.2/admin/users')->assertOk();
    });

    it('requires the write scope before changing a user', function () {
        $admin = User::factory()->admin()->create()->refresh();
        $target = User::factory()->create(['email_verified_at' => null])->refresh();
        Passport::actingAs($admin, ['admin:read']);

        $this->postJson('/api/v1.2/admin/users/'.$target->id.'/action', ['action' => 'verify_email'])
            ->assertForbidden();
        expect($target->fresh()->email_verified_at)->toBeNull();

        Passport::actingAs($admin, ['admin:read', 'admin:write']);
        $this->postJson('/api/v1.2/admin/users/'.$target->id.'/action', ['action' => 'verify_email'])
            ->assertOk();
        expect($target->fresh()->email_verified_at)->not->toBeNull();
    });

    it('limits staff to the granted areas even with both API scopes', function () {
        $staff = User::factory()->create(['is_admin' => false])->refresh();
        $role = StaffRole::create(['name' => 'User viewer', 'slug' => 'user-viewer', 'permissions' => ['users.view']]);
        $role->users()->attach($staff);
        StaffService::forget($staff->id);
        Passport::actingAs($staff, ['admin:read', 'admin:write']);

        $target = User::factory()->create(['email_verified_at' => null])->refresh();
        $this->getJson('/api/v1.2/admin/users/'.$target->id)->assertOk();
        $this->getJson('/api/v1.2/admin/settings')->assertForbidden();
        $this->postJson('/api/v1.2/admin/users/'.$target->id.'/action', ['action' => 'verify_email'])
            ->assertForbidden();
        expect($target->fresh()->email_verified_at)->toBeNull();
    });
});
