<?php

use App\Models\Friendship;
use App\Models\Post;
use App\Models\PublicPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated user can view feed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/feed')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('social/Feed'));
});

test('feed does NOT include own posts (only friends and subscribed pages)', function () {
    $user = User::factory()->create();

    Post::create(['user_id' => $user->id, 'content' => 'Own public post',  'is_public' => true]);
    Post::create(['user_id' => $user->id, 'content' => 'Own private post', 'is_public' => false]);

    $this->actingAs($user)
        ->get('/feed')
        ->assertInertia(fn ($page) => $page
            ->component('social/Feed')
            ->has('posts.data', 0)
        );
});

test('feed includes accepted friends public posts', function () {
    $user   = User::factory()->create();
    $friend = User::factory()->create();

    Friendship::create([
        'sender_id'   => $user->id,
        'receiver_id' => $friend->id,
        'status'      => 'accepted',
    ]);

    Post::create(['user_id' => $friend->id, 'content' => 'Friend post', 'is_public' => true]);

    $this->actingAs($user)
        ->get('/feed')
        ->assertInertia(fn ($page) => $page
            ->component('social/Feed')
            ->has('posts.data', 1)
        );
});

test('feed does NOT include friends private posts', function () {
    $user   = User::factory()->create();
    $friend = User::factory()->create();

    Friendship::create([
        'sender_id'   => $user->id,
        'receiver_id' => $friend->id,
        'status'      => 'accepted',
    ]);

    Post::create(['user_id' => $friend->id, 'content' => 'Friend private', 'is_public' => false]);

    $this->actingAs($user)
        ->get('/feed')
        ->assertInertia(fn ($page) => $page
            ->component('social/Feed')
            ->has('posts.data', 0)
        );
});

test('feed does NOT include posts from non-friends', function () {
    $user      = User::factory()->create();
    $stranger  = User::factory()->create();

    Post::create(['user_id' => $stranger->id, 'content' => 'Stranger post', 'is_public' => true]);

    $this->actingAs($user)
        ->get('/feed')
        ->assertInertia(fn ($page) => $page
            ->component('social/Feed')
            ->has('posts.data', 0)
        );
});

test('feed does NOT include posts from pending friendship', function () {
    $user    = User::factory()->create();
    $pending = User::factory()->create();

    Friendship::create([
        'sender_id'   => $user->id,
        'receiver_id' => $pending->id,
        'status'      => 'pending',
    ]);

    Post::create(['user_id' => $pending->id, 'content' => 'Pending post', 'is_public' => true]);

    $this->actingAs($user)
        ->get('/feed')
        ->assertInertia(fn ($page) => $page
            ->component('social/Feed')
            ->has('posts.data', 0)
        );
});

test('feed includes subscribed page posts', function () {
    $user = User::factory()->create();
    $admin = User::factory()->create();

    $page = PublicPage::create([
        'admin_id'    => $admin->id,
        'name'        => 'Test Page',
        'slug'        => 'test-page-abc123',
        'description' => null,
    ]);

    $user->subscriptions()->attach($page->id);

    Post::create([
        'user_id'        => $admin->id,
        'public_page_id' => $page->id,
        'content'        => 'Page post',
        'is_public'      => true,
    ]);

    $this->actingAs($user)
        ->get('/feed')
        ->assertInertia(fn ($page) => $page
            ->component('social/Feed')
            ->has('posts.data', 1)
        );
});

test('feed is paginated at 20 items (friend posts)', function () {
    $user   = User::factory()->create();
    $friend = User::factory()->create();

    Friendship::create([
        'sender_id'   => $user->id,
        'receiver_id' => $friend->id,
        'status'      => 'accepted',
    ]);

    for ($i = 0; $i < 25; $i++) {
        Post::create(['user_id' => $friend->id, 'content' => "Post {$i}", 'is_public' => true]);
    }

    $this->actingAs($user)
        ->get('/feed')
        ->assertInertia(fn ($page) => $page
            ->component('social/Feed')
            ->where('posts.current_page', 1)
            ->where('posts.last_page', 2)
        );
});

test('guest is redirected from feed', function () {
    $this->get('/feed')->assertRedirect('/login');
});
