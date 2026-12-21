<?php

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\PublicPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

// ── Create ─────────────────────────────────────────────────────────────────

test('authenticated user can create a post', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/posts', ['content' => 'Hello world!', 'is_public' => true])
        ->assertRedirect();

    $this->assertDatabaseHas('posts', [
        'user_id' => $user->id,
        'content' => 'Hello world!',
    ]);
});

test('post content is required', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/posts', ['content' => ''])
        ->assertSessionHasErrors('content');
});

test('post content cannot exceed 5000 characters', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/posts', ['content' => str_repeat('a', 5001)])
        ->assertSessionHasErrors('content');
});

test('user can attach media to post', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    // Use create() instead of image() to avoid requiring PHP GD extension
    $file = UploadedFile::fake()->create('photo.jpg', 200, 'image/jpeg');

    $this->actingAs($user)
        ->post('/posts', [
            'content' => 'Post with image',
            'media'   => [$file],
        ])
        ->assertRedirect();

    $post = Post::where('user_id', $user->id)->first();
    expect($post)->not->toBeNull();
    expect(PostMedia::where('post_id', $post->id)->count())->toBe(1);
});

test('only page admin can post on behalf of a page', function () {
    $admin    = User::factory()->create();
    $notAdmin = User::factory()->create();

    $page = PublicPage::create([
        'admin_id' => $admin->id,
        'name'     => 'My Page',
        'slug'     => 'my-page-abc',
    ]);

    $this->actingAs($notAdmin)
        ->post('/posts', [
            'content'        => 'Not admin posting',
            'public_page_id' => $page->id,
        ])
        ->assertStatus(403);
});

test('page admin can post to their page', function () {
    $admin = User::factory()->create();
    $page  = PublicPage::create([
        'admin_id' => $admin->id,
        'name'     => 'My Page',
        'slug'     => 'my-page-xyz',
    ]);

    $this->actingAs($admin)
        ->post('/posts', [
            'content'        => 'Admin posting',
            'public_page_id' => $page->id,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('posts', [
        'user_id'        => $admin->id,
        'public_page_id' => $page->id,
    ]);
});

// ── Update ─────────────────────────────────────────────────────────────────

test('post owner can update their post', function () {
    $user = User::factory()->create();
    $post = Post::create(['user_id' => $user->id, 'content' => 'Original', 'is_public' => true]);

    $this->actingAs($user)
        ->patch("/posts/{$post->id}", ['content' => 'Updated content'])
        ->assertRedirect();

    $this->assertDatabaseHas('posts', [
        'id'      => $post->id,
        'content' => 'Updated content',
    ]);
});

test('user cannot update someone elses post', function () {
    $owner   = User::factory()->create();
    $intruder = User::factory()->create();
    $post = Post::create(['user_id' => $owner->id, 'content' => 'Owner post', 'is_public' => true]);

    $this->actingAs($intruder)
        ->patch("/posts/{$post->id}", ['content' => 'Hacked'])
        ->assertStatus(403);
});

// ── Delete ─────────────────────────────────────────────────────────────────

test('post owner can delete their post', function () {
    $user = User::factory()->create();
    $post = Post::create(['user_id' => $user->id, 'content' => 'To delete', 'is_public' => true]);

    $this->actingAs($user)
        ->delete("/posts/{$post->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
});

test('user cannot delete someone elses post', function () {
    $owner    = User::factory()->create();
    $intruder = User::factory()->create();
    $post = Post::create(['user_id' => $owner->id, 'content' => 'Protected', 'is_public' => true]);

    $this->actingAs($intruder)
        ->delete("/posts/{$post->id}")
        ->assertStatus(403);
});

test('page admin can delete a post on their page', function () {
    $admin  = User::factory()->create();
    $author = User::factory()->create();

    $page = PublicPage::create([
        'admin_id' => $admin->id,
        'name'     => 'Admin Page',
        'slug'     => 'admin-page-del',
    ]);

    $post = Post::create([
        'user_id'        => $author->id,
        'public_page_id' => $page->id,
        'content'        => 'Page post',
        'is_public'      => true,
    ]);

    $this->actingAs($admin)
        ->delete("/posts/{$post->id}")
        ->assertRedirect();

    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
});

// ── Auth guard ─────────────────────────────────────────────────────────────

test('guest cannot create post', function () {
    $this->post('/posts', ['content' => 'Guest post'])->assertRedirect('/login');
});
