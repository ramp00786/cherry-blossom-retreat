<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GuideController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\SectionController;
use Illuminate\Support\Facades\Route;

/*
| Admin panel. The path comes from ADMIN_PATH (default "dx4ze9"); there is no
| /admin, no register route, and every page sends no-cache headers.
*/
Route::prefix(config('cms_admin.path'))->name('admin.')->middleware('nocache')->group(function () {

    Route::middleware('admin.guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.submit');
        Route::get('recover', [AuthController::class, 'showRecover'])->name('recover');
        Route::post('recover', [AuthController::class, 'recover'])->name('recover.submit');
        Route::get('reset', [AuthController::class, 'showReset'])->name('reset');
        Route::post('reset', [AuthController::class, 'reset'])->name('reset.submit');
    });
    Route::get('captcha', [AuthController::class, 'captcha'])->middleware('throttle:30,1')->name('captcha');

    Route::middleware(['admin.auth', 'throttle:120,1'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('ping', [AuthController::class, 'ping'])->name('ping');

        Route::get('password', [AccountController::class, 'showPassword'])->name('password');
        Route::post('password', [AccountController::class, 'updatePassword'])->name('password.update');
        Route::get('recovery-codes', [AccountController::class, 'codes'])->name('codes');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('sections/{section}', [SectionController::class, 'edit'])->name('sections.edit');
        Route::post('sections/{section}', [SectionController::class, 'update'])->name('sections.update');
        Route::get('sections/{section}/history', [SectionController::class, 'history'])->name('sections.history');
        Route::post('sections/{section}/history/{revision}', [SectionController::class, 'restore'])->whereNumber('revision')->name('sections.restore');

        Route::get('media', [MediaController::class, 'index'])->name('media');
        Route::get('media/list', [MediaController::class, 'list'])->name('media.list');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::post('media/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::post('media/{media}/delete', [MediaController::class, 'destroy'])->name('media.destroy');

        Route::get('reviews', [ReviewController::class, 'index'])->name('reviews');
        Route::post('reviews', [ReviewController::class, 'store'])->name('reviews.store');
        Route::post('reviews/order', [ReviewController::class, 'reorder'])->name('reviews.reorder');
        Route::post('reviews/{review}', [ReviewController::class, 'update'])->name('reviews.update');
        Route::post('reviews/{review}/delete', [ReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::get('audit', [AuditController::class, 'index'])->name('audit');
        Route::get('audit/{log}', [AuditController::class, 'show'])->whereNumber('log')->name('audit.show');

        Route::get('account', [AccountController::class, 'index'])->name('account');
        Route::post('account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
        Route::post('account/recovery-codes', [AccountController::class, 'regenerateCodes'])->name('account.codes');

        Route::get('guide', [GuideController::class, 'index'])->name('guide');
    });
});
