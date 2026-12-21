<?php

use App\Http\Controllers\Social\ProfileSetupController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/profile/setup', [ProfileSetupController::class, 'show'])->name('profile.setup');
    Route::post('/profile/setup', [ProfileSetupController::class, 'store'])->name('profile.setup.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', '/feed')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/social.php';
require __DIR__.'/admin.php';
