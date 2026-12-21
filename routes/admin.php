<?php

use App\Http\Controllers\AdminController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
    Route::delete('/posts/{post}', [AdminController::class, 'deletePost'])->name('posts.destroy');
    Route::delete('/pages/{page}', [AdminController::class, 'deletePage'])->name('pages.destroy');
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.destroy');
});
