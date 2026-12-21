<?php

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ── Send friend request ────────────────────────────────────────────────────

test('authenticated user can send friend request', function () {
    $sender   = User::factory()->create();
    $receiver = User::factory()->create();

    $this->actingAs($sender)
        ->post('/friends', ['user_id' => $receiver->id])
        ->assertRedirect();

    $this->assertDatabaseHas('friendships', [
        'sender_id'   => $sender->id,
        'receiver_id' => $receiver->id,
        'status'      => 'pending',
    ]);
});

test('user cannot send friend request to themselves', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/friends', ['user_id' => $user->id])
        ->assertStatus(422);
});

test('user cannot send duplicate friend request', function () {
    $sender   = User::factory()->create();
    $receiver = User::factory()->create();

    Friendship::create([
        'sender_id'   => $sender->id,
        'receiver_id' => $receiver->id,
        'status'      => 'pending',
    ]);

    $this->actingAs($sender)
        ->post('/friends', ['user_id' => $receiver->id])
        ->assertStatus(422);
});

test('user cannot send request when friendship already accepted', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Friendship::create([
        'sender_id'   => $userA->id,
        'receiver_id' => $userB->id,
        'status'      => 'accepted',
    ]);

    $this->actingAs($userA)
        ->post('/friends', ['user_id' => $userB->id])
        ->assertStatus(422);
});

// ── Accept / Reject ────────────────────────────────────────────────────────

test('receiver can accept friend request', function () {
    $sender   = User::factory()->create();
    $receiver = User::factory()->create();

    $friendship = Friendship::create([
        'sender_id'   => $sender->id,
        'receiver_id' => $receiver->id,
        'status'      => 'pending',
    ]);

    $this->actingAs($receiver)
        ->patch("/friends/{$friendship->id}/accept")
        ->assertRedirect();

    $this->assertDatabaseHas('friendships', [
        'id'     => $friendship->id,
        'status' => 'accepted',
    ]);
});

test('sender cannot accept their own request', function () {
    $sender   = User::factory()->create();
    $receiver = User::factory()->create();

    $friendship = Friendship::create([
        'sender_id'   => $sender->id,
        'receiver_id' => $receiver->id,
        'status'      => 'pending',
    ]);

    $this->actingAs($sender)
        ->patch("/friends/{$friendship->id}/accept")
        ->assertStatus(403);
});

test('receiver can reject friend request', function () {
    $sender   = User::factory()->create();
    $receiver = User::factory()->create();

    $friendship = Friendship::create([
        'sender_id'   => $sender->id,
        'receiver_id' => $receiver->id,
        'status'      => 'pending',
    ]);

    $this->actingAs($receiver)
        ->delete("/friends/{$friendship->id}/reject")
        ->assertRedirect();

    $this->assertDatabaseMissing('friendships', ['id' => $friendship->id]);
});

test('sender cannot reject their own outgoing request via reject endpoint', function () {
    $sender   = User::factory()->create();
    $receiver = User::factory()->create();

    $friendship = Friendship::create([
        'sender_id'   => $sender->id,
        'receiver_id' => $receiver->id,
        'status'      => 'pending',
    ]);

    $this->actingAs($sender)
        ->delete("/friends/{$friendship->id}/reject")
        ->assertStatus(403);
});

// ── Remove friend ──────────────────────────────────────────────────────────

test('user can remove an accepted friend', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Friendship::create([
        'sender_id'   => $userA->id,
        'receiver_id' => $userB->id,
        'status'      => 'accepted',
    ]);

    $this->actingAs($userA)
        ->delete("/friends/{$userB->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('friendships', [
        'sender_id'   => $userA->id,
        'receiver_id' => $userB->id,
    ]);
});

test('removing friend works bidirectionally', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Friendship::create([
        'sender_id'   => $userB->id,  // B sent to A
        'receiver_id' => $userA->id,
        'status'      => 'accepted',
    ]);

    $this->actingAs($userA)
        ->delete("/friends/{$userB->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('friendships', [
        'sender_id'   => $userB->id,
        'receiver_id' => $userA->id,
    ]);
});

// ── Auth guards ────────────────────────────────────────────────────────────

test('guest cannot access friends routes', function () {
    $this->get('/friends')->assertRedirect('/login');
    $this->post('/friends', ['user_id' => 1])->assertRedirect('/login');
});
