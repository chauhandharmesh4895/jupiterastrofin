<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BadhuController;
use App\Http\Controllers\Api\V1\CityController;
use App\Http\Controllers\Api\V1\CountryController;
use App\Http\Controllers\Api\V1\DailyFormatController;
use App\Http\Controllers\Api\V1\DailyPredictionController;
use App\Http\Controllers\Api\V1\KpController;
use App\Http\Controllers\Api\V1\LocationSearchController;
use App\Http\Controllers\Api\V1\OutlookController;
use App\Http\Controllers\Api\V1\PanchakController;
use App\Http\Controllers\Api\V1\PasswordController;
use App\Http\Controllers\Api\V1\PositionalController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\StateController;
use Illuminate\Support\Facades\Route;

// Every route here gets the "/api" prefix.

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');
    Route::post('forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:6,1')->name('password.email');
    Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');

    Route::middleware('throttle:locations')->group(function () {
        Route::get('countries', [CountryController::class, 'index'])->name('countries.index');
        Route::get('countries/{id}', [CountryController::class, 'show'])->whereNumber('id')->name('countries.show');
        Route::get('states/{country_id}', [StateController::class, 'index'])->whereNumber('country_id')->name('states.index');
        Route::get('cities/{state_id}', [CityController::class, 'byState'])->whereNumber('state_id')->name('cities.by_state');
        Route::get('cities', [CityController::class, 'search'])->name('cities.search');
        Route::get('city/{id}', [CityController::class, 'show'])->whereNumber('id')->name('cities.show');
        Route::get('locations/search', [LocationSearchController::class, 'index'])->name('locations.search');
    });

    Route::middleware(['auth:api', 'active'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('change-password', [PasswordController::class, 'change'])->name('password.change');

        Route::middleware('throttle:kp')->prefix('kp')->name('kp.')->group(function () {
            Route::get('chart', [KpController::class, 'chart'])->name('chart');
            Route::get('intraday', [KpController::class, 'intraday'])->name('intraday');
            Route::get('intraday-range', [KpController::class, 'intradayRange'])->name('intraday_range');
            Route::get('settings', [KpController::class, 'settings'])->name('settings');
            Route::post('settings', [KpController::class, 'updateSettings'])->name('settings.update');
        });

        Route::middleware('throttle:kp')->group(function () {
            Route::get('panchak', [PanchakController::class, 'index'])->name('panchak.index');
            Route::get('panchak/month', [PanchakController::class, 'month'])->name('panchak.month');
            Route::get('astro/summary', [PanchakController::class, 'summary'])->name('astro.summary');
            Route::get('daily-format', DailyFormatController::class)->name('daily_format.index');
            Route::get('daily-prediction', DailyPredictionController::class)->name('daily_prediction.index');
            Route::get('outlook', OutlookController::class)->name('outlook.index');
            Route::get('positional', PositionalController::class)->name('positional.index');
            Route::get('book-badhu', [BadhuController::class, 'book'])->name('book_badhu.index');
            Route::get('badhu', [BadhuController::class, 'index'])->name('badhu.index');
        });
    });
});
