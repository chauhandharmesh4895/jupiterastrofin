<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PasswordController;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Support\Facades\Route;

// Every route here gets the "/api" prefix.

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
    Route::post('forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:6,1')->name('password.email');
    Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');

    Route::middleware(['auth:api', 'active'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('change-password', [PasswordController::class, 'change'])->name('password.change');
    });
});
