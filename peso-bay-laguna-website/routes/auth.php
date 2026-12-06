<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\AuthenticateController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;


Route::middleware('guest')->group(function () {

    //----------------- Register -----------------//
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register');

    //----------------- Login -----------------//
    Route::get('/login', [AuthenticateController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticateController::class, 'store'])->name('login');
});

// Password reset routes must be accessible from email links even if the user is already authenticated in the browser
Route::get('/forgot-password', [ResetPasswordController::class, 'requestPass'])->name('password.request');
Route::post('/forgot-password', [ResetPasswordController::class, 'sendEmail'])->name('password.email');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'resetForm'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'resetHandler'])->name('password.update');

Route::middleware('auth')->group(function () {

    //----------------- Log out -----------------//
    Route::post('/logout', [AuthenticateController::class, 'destroy'])->name('logout');

    //----------------- Email Verification -----------------//
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');

    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'handler'])->middleware('signed')->name('verification.verify');

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('verification.send');


});
