<?php

use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PasswordResetLinkController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\SessionController;
use App\Http\Controllers\Api\V1\TwoFactorChallengeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->away(config('app.frontend_url')));

// These API routes sign users in and out, so they always need the session and CSRF protection of the web group.
Route::prefix('api/v1')->name('api.v1.')->group(function () {
    Route::post('session', [SessionController::class, 'store'])->name('session.store');
    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor-challenge.store');
    Route::put('two-factor-challenge', [TwoFactorChallengeController::class, 'update'])->name('two-factor-challenge.update');
    Route::delete('session', [SessionController::class, 'destroy'])->middleware('auth')->name('session.destroy');
    Route::post('registration', [RegistrationController::class, 'store'])->middleware('throttle:guest-forms')->name('registration.store');
    Route::post('password-reset-link', [PasswordResetLinkController::class, 'store'])->middleware('throttle:guest-forms')->name('password-reset-link.store');
    Route::post('password-reset', [PasswordResetController::class, 'store'])->middleware('throttle:guest-forms')->name('password-reset.store');
});
