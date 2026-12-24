<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

/*
 | Signup exists only to bootstrap the system: RegisteredUserController makes
 | the route 404 as soon as one account exists. From then on an Admin creates
 | sub-users from User Management.
 |
 | There is no self-service password reset. The sales team shares a single
 | inbox, so an emailed reset link would let one person reset another's
 | password — an Admin does it from User Management instead.
 */
Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1');

    Route::post('employee-login', [AuthenticatedSessionController::class, 'employeeLogin'])
        ->middleware('throttle:15,1')
        ->name('employee.login');

    Route::post('employee-login/set-password', [AuthenticatedSessionController::class, 'setEmployeeFirstPassword'])
        ->middleware('throttle:15,1')
        ->name('employee.login.set_password');

    Route::post('employee-login/reset', [AuthenticatedSessionController::class, 'resetEmployeeLoginStep'])
        ->name('employee.login.reset');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
