<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ProfileController;
use App\Jobs\ScrapeHackerNewsJob;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Temporary test route — local environment only, no auth required
if (app()->environment('local')) {
    Route::get('/test/scrape-hn', function () {
        ScrapeHackerNewsJob::dispatch();

        return response()->json([
            'status'  => 'dispatched',
            'job'     => ScrapeHackerNewsJob::class,
            'message' => 'ScrapeHackerNewsJob dispatched successfully.',
        ]);
    });
}

require __DIR__.'/auth.php';
