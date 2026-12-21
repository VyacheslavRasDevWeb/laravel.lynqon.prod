<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FriendshipController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');

    Route::post('/posts', [PostController::class, 'store'])->name('posts.store');
    Route::patch('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');

    Route::get('/friends', [FriendshipController::class, 'index'])->name('friends.index');
    Route::post('/friends', [FriendshipController::class, 'store'])->name('friends.store');
    Route::patch('/friends/{friendship}/accept', [FriendshipController::class, 'accept'])->name('friends.accept');
    Route::delete('/friends/{friendship}/reject', [FriendshipController::class, 'reject'])->name('friends.reject');
    Route::delete('/friends/{user}', [FriendshipController::class, 'destroy'])->name('friends.destroy');

    Route::get('/chats', [ChatController::class, 'index'])->name('chats.index');
    Route::post('/chats', [ChatController::class, 'store'])->name('chats.store');
    Route::get('/chats/{chat}', [ChatController::class, 'show'])->name('chats.show');

    Route::post('/chats/{chat}/participants', [ChatController::class, 'addParticipants'])->name('chats.participants.add');
    Route::delete('/chats/{chat}/participants/{user}', [ChatController::class, 'removeParticipant'])->name('chats.participants.remove');
    Route::post('/chats/{chat}/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');

    Route::get('/pages', [PublicPageController::class, 'index'])->name('pages.index');
    Route::get('/pages/create', [PublicPageController::class, 'create'])->name('pages.create');
    Route::post('/pages', [PublicPageController::class, 'store'])->name('pages.store');
    Route::get('/pages/{page}', [PublicPageController::class, 'show'])->name('pages.show');
    Route::get('/pages/{page}/edit', [PublicPageController::class, 'edit'])->name('pages.edit');
    Route::patch('/pages/{page}', [PublicPageController::class, 'update'])->name('pages.update');
    Route::delete('/pages/{page}', [PublicPageController::class, 'destroy'])->name('pages.destroy');
    Route::post('/pages/{page}/subscribe', [PublicPageController::class, 'subscribe'])->name('pages.subscribe');
    Route::delete('/pages/{page}/subscribe', [PublicPageController::class, 'unsubscribe'])->name('pages.unsubscribe');

    Route::get('/search', [SearchController::class, 'index'])->middleware('throttle:30,1')->name('search.index');

    Route::get('/users/{user}', [UserProfileController::class, 'show'])->name('users.show');
});
