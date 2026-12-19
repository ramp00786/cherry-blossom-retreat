<?php

use App\Http\Controllers\SiteController;
use App\Http\Middleware\ValidateCsrf;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// The public site needs no session or cookies (lighter, cache-friendly, nothing to steal).
Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, ValidateCsrf::class,
                          EncryptCookies::class, AddQueuedCookiesToResponse::class])->group(function () {
    Route::get('/', [SiteController::class, 'index'])->name('home');
    Route::get('/theme.css', [SiteController::class, 'theme'])->name('theme.css');
});

require __DIR__ . '/admin.php';
