<?php

use App\Models\Chat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Index ──────────────────────────────────────────────────────────────────

test('user can view their chat list', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/chats')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('social/Chats'));
});

test('guest is redirected from chats', function () {
    $this->get('/chats')->assertRedirect('/login');
});

// ── Create private chat ────────────────────────────────────────────────────

test('user can create a private chat', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA)
        ->post('/chats', [
            'type'     => 'private',
            'user_ids' => [$userB->id],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('chats', ['type' => 'private', 'created_by' => $userA->id]);
});

test('creating duplicate private chat redirects to existing one', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    // Create first chat
    $this->actingAs($userA)
        ->post('/chats', ['type' => 'private', 'user_ids' => [$userB->id]]);

    $firstChat = Chat::where('type', 'private')->first();
    expect($firstChat)->not->toBeNull();

    // Create again — should redirect to existing
    $response = $this->actingAs($userA)
        ->post('/chats', ['type' => 'private', 'user_ids' => [$userB->id]]);

    $response->assertRedirect("/chats/{$firstChat->id}");
    expect(Chat::where('type', 'private')->count())->toBe(1);
});

test('user cannot create private chat with themselves', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/chats', [
            'type'     => 'private',
            'user_ids' => [$user->id],
        ])
        ->assertStatus(422);
});

// ── Create group chat ──────────────────────────────────────────────────────

test('user can create a group chat with a name', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();
    $userC = User::factory()->create();

    $this->actingAs($userA)
        ->post('/chats', [
            'type'     => 'group',
            'name'     => 'Dev Team',
            'user_ids' => [$userB->id, $userC->id],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('chats', ['type' => 'group', 'name' => 'Dev Team']);
});

test('group chat requires a name', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $this->actingAs($userA)
        ->post('/chats', [
            'type'     => 'group',
            'name'     => '',
            'user_ids' => [$userB->id],
        ])
        ->assertSessionHasErrors('name');
});

// ── Show chat ──────────────────────────────────────────────────────────────

test('participant can view a chat', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $chat = Chat::create(['type' => 'private', 'created_by' => $userA->id]);
    $chat->participants()->attach([$userA->id, $userB->id], ['joined_at' => now()]);

    $this->actingAs($userA)
        ->get("/chats/{$chat->id}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('social/ChatDetail'));
});

test('non-participant cannot view a chat', function () {
    $userA    = User::factory()->create();
    $userB    = User::factory()->create();
    $outsider = User::factory()->create();

    $chat = Chat::create(['type' => 'private', 'created_by' => $userA->id]);
    $chat->participants()->attach([$userA->id, $userB->id], ['joined_at' => now()]);

    $this->actingAs($outsider)
        ->get("/chats/{$chat->id}")
        ->assertStatus(403);
});

// ── Send message ───────────────────────────────────────────────────────────

test('participant can send a message', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $chat = Chat::create(['type' => 'private', 'created_by' => $userA->id]);
    $chat->participants()->attach([$userA->id, $userB->id], ['joined_at' => now()]);

    $this->actingAs($userA)
        ->post("/chats/{$chat->id}/messages", ['body' => 'Hello!'])
        ->assertRedirect();

    $this->assertDatabaseHas('messages', [
        'chat_id' => $chat->id,
        'user_id' => $userA->id,
        'body'    => 'Hello!',
    ]);
});

test('non-participant cannot send a message', function () {
    $userA    = User::factory()->create();
    $userB    = User::factory()->create();
    $outsider = User::factory()->create();

    $chat = Chat::create(['type' => 'private', 'created_by' => $userA->id]);
    $chat->participants()->attach([$userA->id, $userB->id], ['joined_at' => now()]);

    $this->actingAs($outsider)
        ->post("/chats/{$chat->id}/messages", ['body' => 'Hack!'])
        ->assertStatus(403);
});

test('message body is required when no file', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    $chat = Chat::create(['type' => 'private', 'created_by' => $userA->id]);
    $chat->participants()->attach([$userA->id, $userB->id], ['joined_at' => now()]);

    $this->actingAs($userA)
        ->post("/chats/{$chat->id}/messages", ['body' => ''])
        ->assertSessionHasErrors('body');
});
