<?php

use App\Models\PublicPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated user can access search', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/search')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('social/Search'));
});

test('search requires at least 2 characters', function () {
    $user   = User::factory()->create();
    $target = User::factory()->create(['name' => 'Vladimir']);

    $this->actingAs($user)
        ->get('/search?q=V')
        ->assertInertia(fn ($page) => $page
            ->component('social/Search')
            ->has('users', 0)
        );
});

test('search finds users by name', function () {
    $user   = User::factory()->create();
    $target = User::factory()->create(['name' => 'Vladimir Petrov']);

    $this->actingAs($user)
        ->get('/search?q=Vladimir')
        ->assertInertia(fn ($page) => $page
            ->component('social/Search')
            ->has('users', 1)
            ->where('users.0.name', 'Vladimir Petrov')
        );
});

test('search finds users by username', function () {
    $user   = User::factory()->create();
    $target = User::factory()->create(['username' => 'vlad_dev']);

    $this->actingAs($user)
        ->get('/search?q=vlad')
        ->assertInertia(fn ($page) => $page
            ->component('social/Search')
            ->has('users', 1)
        );
});

test('search excludes the authenticated user from results', function () {
    $user = User::factory()->create(['name' => 'TestUser Alpha']);

    $this->actingAs($user)
        ->get('/search?q=TestUser')
        ->assertInertia(fn ($page) => $page
            ->component('social/Search')
            ->has('users', 0)
        );
});

test('search finds public pages by name', function () {
    $user  = User::factory()->create();
    $admin = User::factory()->create();

    PublicPage::create([
        'admin_id' => $admin->id,
        'name'     => 'Laravel Community',
        'slug'     => 'laravel-community-abc',
    ]);

    $this->actingAs($user)
        ->get('/search?q=Laravel')
        ->assertInertia(fn ($page) => $page
            ->component('social/Search')
            ->has('pages', 1)
            ->where('pages.0.name', 'Laravel Community')
        );
});

test('search returns empty results for unmatched query', function () {
    $user = User::factory()->create();
    User::factory()->create(['name' => 'Alice Smith']);

    $this->actingAs($user)
        ->get('/search?q=zzznomatch')
        ->assertInertia(fn ($page) => $page
            ->component('social/Search')
            ->has('users', 0)
            ->has('pages', 0)
        );
});

test('search query is passed back to component', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/search?q=hello')
        ->assertInertia(fn ($page) => $page
            ->where('query', 'hello')
        );
});

test('guest is redirected from search', function () {
    $this->get('/search')->assertRedirect('/login');
});
