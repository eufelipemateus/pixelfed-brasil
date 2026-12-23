<?php

use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Passport\Passport;

uses(LazilyRefreshDatabase::class);

it('does not render stored caption markup in parent or reply permalink metadata', function () {
    $user = User::factory()->create();
    $user->refresh();

    $parent = Status::factory()->create([
        'profile_id' => $user->profile_id,
        'caption' => '</script><script>alert(3)</script><img src=x onerror=alert(1)>parent text',
    ]);

    $reply = Status::factory()->create([
        'profile_id' => $user->profile_id,
        'type' => 'reply',
        'in_reply_to_id' => $parent->id,
        'in_reply_to_profile_id' => $user->profile_id,
        'caption' => '<svg onload=alert(2)>reply text',
    ]);

    foreach ([[$parent, 'parent text'], [$reply, 'reply text']] as [$status, $text]) {
        $this->get('/p/'.$user->username.'/'.$status->id)
            ->assertOk()
            ->assertViewIs('webui')
            ->assertSee($text)
            ->assertDontSee('</script><script>alert(3)', false)
            ->assertDontSee('<img src=x onerror', false)
            ->assertDontSee('<svg onload', false);

        // The SPA fetches text and rich content as JSON, not an inline script.
        $this->getJson('/api/v1.2/public/statuses/'.$status->id.'?_pe=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonPath('id', (string) $status->id)
            ->assertJsonPath('content_text', $status->caption);
    }
});

it('sanitizes submitted comment markup before returning it to the SPA', function () {
    $user = User::factory()->create();
    $user->refresh();
    $parent = Status::factory()->create(['profile_id' => $user->profile_id]);

    Passport::actingAs($user, ['write', 'read']);

    $created = $this->postJson('/api/v1/statuses', [
        'in_reply_to_id' => $parent->id,
        'status' => '</script><script>alert(3)</script><img src=x onerror=alert(1)><svg onload=alert(2)>reply text',
    ])->assertOk();

    $replyId = $created->json('id');

    $this->assertDatabaseHas('statuses', [
        'id' => $replyId,
        'in_reply_to_id' => $parent->id,
        'profile_id' => $user->profile_id,
        'caption' => 'alert(3)reply text',
    ]);

    $comments = $this->getJson('/api/v1.2/statuses/'.$parent->id.'/comments')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $replyId);

    foreach ([$created->json('content'), $comments->json('data.0.content')] as $content) {
        expect($content)->toContain('reply text');
        foreach (['<script', '<img', '<svg', 'onerror=', 'onload='] as $markup) {
            expect($content)->not->toContain($markup);
        }
    }
});
