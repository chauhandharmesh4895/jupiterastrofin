<?php

use App\Http\Controllers\Admin\AstroPreviewController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ForgotPasswordController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\MailCredentialController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ResetPasswordController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

// Every route here gets the "/admin" prefix and the "admin." name prefix (see bootstrap/app.php).

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('change-password', [ProfileController::class, 'editPassword'])->name('password.edit');
    Route::put('change-password', [ProfileController::class, 'updatePassword'])->name('password.change');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::get('users/{user}/change-password', [UserController::class, 'editPassword'])->name('users.password.edit');
    Route::put('users/{user}/change-password', [UserController::class, 'updatePassword'])->name('users.password.update');
    Route::patch('users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
    Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::prefix('locations')->name('locations.')->group(function () {
        Route::get('countries', [LocationController::class, 'countries'])->name('countries.index');
        Route::get('states', [LocationController::class, 'states'])->name('states.index');
        Route::get('cities', [LocationController::class, 'cities'])->name('cities.index');
        Route::get('state-search', [LocationController::class, 'stateSearch'])->name('state-search');
        Route::get('city-search', [LocationController::class, 'citySearch'])->name('city-search');
    });

    Route::get('astro/preview', [AstroPreviewController::class, 'preview'])->name('astro.preview');
    Route::post('astro/cache-clear', [AstroPreviewController::class, 'clearCache'])->name('astro.cache-clear');

    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('mail-credentials', [MailCredentialController::class, 'edit'])->name('mail-credentials.edit');
    Route::put('mail-credentials', [MailCredentialController::class, 'update'])->name('mail-credentials.update');
});
