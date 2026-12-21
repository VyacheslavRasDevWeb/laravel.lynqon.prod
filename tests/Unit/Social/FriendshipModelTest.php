<?php

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('isPending returns true for pending status', function () {
    $friendship = new Friendship(['status' => 'pending']);
    expect($friendship->isPending())->toBeTrue();
});

test('isPending returns false for accepted status', function () {
    $friendship = new Friendship(['status' => 'accepted']);
    expect($friendship->isPending())->toBeFalse();
});

test('isAccepted returns true for accepted status', function () {
    $friendship = new Friendship(['status' => 'accepted']);
    expect($friendship->isAccepted())->toBeTrue();
});

test('isAccepted returns false for pending status', function () {
    $friendship = new Friendship(['status' => 'pending']);
    expect($friendship->isAccepted())->toBeFalse();
});

test('isFriendWith returns false when no friendship exists', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    expect($userA->isFriendWith($userB))->toBeFalse();
});

test('isFriendWith returns false for pending friendship', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Friendship::create([
        'sender_id'   => $userA->id,
        'receiver_id' => $userB->id,
        'status'      => 'pending',
    ]);

    expect($userA->isFriendWith($userB))->toBeFalse();
    expect($userB->isFriendWith($userA))->toBeFalse();
});

test('isFriendWith returns true for accepted friendship (both directions)', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Friendship::create([
        'sender_id'   => $userA->id,
        'receiver_id' => $userB->id,
        'status'      => 'accepted',
    ]);

    expect($userA->isFriendWith($userB))->toBeTrue();
    expect($userB->isFriendWith($userA))->toBeTrue();
});

test('hasPendingRequestTo returns true when outgoing pending exists', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Friendship::create([
        'sender_id'   => $userA->id,
        'receiver_id' => $userB->id,
        'status'      => 'pending',
    ]);

    expect($userA->hasPendingRequestTo($userB))->toBeTrue();
    expect($userB->hasPendingRequestTo($userA))->toBeFalse();
});

test('hasReceivedRequestFrom returns true when incoming pending exists', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Friendship::create([
        'sender_id'   => $userA->id,
        'receiver_id' => $userB->id,
        'status'      => 'pending',
    ]);

    expect($userB->hasReceivedRequestFrom($userA))->toBeTrue();
    expect($userA->hasReceivedRequestFrom($userB))->toBeFalse();
});

test('getAvatarUrlAttribute returns null when no avatar', function () {
    $user = User::factory()->create(['avatar' => null]);
    expect($user->avatar_url)->toBeNull();
});

test('getAvatarUrlAttribute returns storage url when avatar set', function () {
    $user = User::factory()->create(['avatar' => 'avatars/test.jpg']);
    expect($user->avatar_url)->toContain('storage/avatars/test.jpg');
});
