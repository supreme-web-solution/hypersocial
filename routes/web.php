<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PromotionCalendarController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\PromotionTopicController;
use App\Http\Middleware\EnsurePromotionEnabled;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'))->name('home');

Route::middleware(['auth', 'verified', EnsurePromotionEnabled::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('promotion')->name('promotion.')->group(function () {
        Route::get('posts', [PromotionController::class, 'index'])->name('posts.index');
        Route::post('posts', [PromotionController::class, 'store'])->name('posts.store');
        Route::post('posts/bulk', [PromotionController::class, 'bulk'])->name('posts.bulk');
        Route::get('posts/{post}', [PromotionController::class, 'show'])->name('posts.show');
        Route::patch('posts/{post}', [PromotionController::class, 'update'])->name('posts.update');
        Route::delete('posts/{post}', [PromotionController::class, 'destroy'])->name('posts.destroy');
        Route::post('posts/{post}/generate-assets', [PromotionController::class, 'generateAssets'])->name('posts.generate-assets');
        Route::patch('posts/{post}/schedule', [PromotionController::class, 'schedule'])->name('posts.schedule');
        Route::post('posts/{post}/publish', [PromotionController::class, 'publish'])->name('posts.publish');
        Route::post('posts/{post}/duplicate', [PromotionController::class, 'duplicate'])->name('posts.duplicate');

        Route::get('calendar', [PromotionCalendarController::class, 'index'])->name('calendar.index');
        Route::patch('calendar/posts/{post}/move', [PromotionCalendarController::class, 'move'])->name('calendar.move');

        Route::get('topics', [PromotionTopicController::class, 'index'])->name('topics.index');
        Route::post('topics/generate', [PromotionTopicController::class, 'generate'])->name('topics.generate');
        Route::post('scripts/generate', [PromotionController::class, 'generateScript'])->name('scripts.generate');
    });
});

require __DIR__.'/settings.php';
